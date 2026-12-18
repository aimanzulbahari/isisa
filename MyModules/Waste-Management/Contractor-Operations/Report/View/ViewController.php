<?php

declare(strict_types=1);

/**
 * Butiran Laporan Operasi + aliran pengesahan.
 *
 *   Draf -> Dihantar (Kontraktor) -> Disemak (Penyelia / REVIEWER) -> Disahkan (Pegawai MBSA / APPROVER)
 *   Dihantar / Disemak -> Perlu Pembetulan (dipulangkan dengan ulasan) -> Dihantar semula
 *
 * Semakan automatik membantu penyelia: beza berat dengan tiket timbang (> 5%), trip melebihi kapasiti,
 * trip tidak patuh kontrak dan kelengkapan bukti.
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkHelpers.php';
require_once __DIR__ . '/ViewModel.php';

function handleOpkReportView(): array
{
    opkRequireContractorLink();
    $listUrl = routeUrl('waste-contractor-report');
    $id = toInt($_GET['id'] ?? ($_POST['id'] ?? 0));
    $r = $id ? opkReportDetail($id) : null;
    if ($r === null || !opkCanViewReport($r)) {
        setFlash('error', 'Laporan tidak dijumpai.');
        redirect($listUrl, 303);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        opkReportAction($r);
    }

    $trips = opkReportTripDetail($id);
    $docs  = opkReportDocs($id);

    // Semakan automatik
    $sum = ['kutipan' => 0, 'kut_bertiket' => 0, 'diterima' => 0, 'tanpa_tiket' => 0, 'luar_toleransi' => 0, 'lebih_kapasiti' => 0, 'tak_patuh' => 0, 'km' => 0];
    foreach ($trips as &$t) {
        $t['beza']  = $t['berat_diterima_kg'] > 0 ? ($t['berat_kutipan_kg'] - $t['berat_diterima_kg']) / $t['berat_diterima_kg'] : null;
        $t['luar']  = $t['beza'] !== null && abs($t['beza']) > OPK_TOLERANSI_BERAT;
        $t['lebih'] = (float) $t['berat_kutipan_kg'] > (float) $t['kapasiti_kg'];
        $t['patuh'] = !$t['lebih'] && (int) $t['ken_ktr'] === (int) $r['kontraktor_id']
            && (!$t['laluan_id'] || (int) $t['lal_ktr'] === (int) $r['kontraktor_id'])
            && $t['tarikh'] >= $r['tempoh_mula'] && $t['tarikh'] <= $r['tempoh_tamat']
            && (!$r['kontrak_mula'] || $t['tarikh'] >= $r['kontrak_mula']) && (!$r['kontrak_tamat'] || $t['tarikh'] <= $r['kontrak_tamat']);
        $sum['kutipan'] += (float) $t['berat_kutipan_kg'];
        if ($t['berat_diterima_kg'] !== null) {
            $sum['kut_bertiket'] += (float) $t['berat_kutipan_kg'];
            $sum['diterima'] += (float) $t['berat_diterima_kg'];
        }
        if (!$t['no_tiket_timbang'] || $t['berat_diterima_kg'] === null) {
            $sum['tanpa_tiket']++;
        }
        $sum['luar_toleransi'] += (int) $t['luar'];
        $sum['lebih_kapasiti'] += (int) $t['lebih'];
        $sum['tak_patuh'] += (int) !$t['patuh'];
        if ($t['odometer_mula'] !== null && $t['odometer_tamat'] !== null) {
            $sum['km'] += (int) $t['odometer_tamat'] - (int) $t['odometer_mula'];
        }
    }
    unset($t);
    $count = fn (string $type) => count(array_filter($docs, fn ($d) => $d['jenis'] === $type));
    $complete = $count('Tiket Timbang') > 0 && $count('Bukti Bergambar') > 0 && $sum['tanpa_tiket'] === 0;

    $actions = [];
    if (opkCanEditReport($r)) {
        $actions[] = 'hantar';
    }
    if (opkCanReview() && $r['status'] === 'Dihantar') {
        $actions[] = 'semak';
    }
    if (opkCanApprove() && $r['status'] === 'Disemak') {
        $actions[] = 'sahkan';
    }

    $audit = array_map(function (array $a): array {
        $nv = json_decode((string) $a['new_values'], true) ?: [];
        return ['label' => OPK_LABEL_AUDIT[$a['event']] ?? $a['event'], 'masa' => $a['created_at'], 'nama' => $a['fullname'] ?? 'Sistem', 'butiran' => $nv['butiran'] ?? ''];
    }, opkReportAuditTrail($id));

    $diffPct = $sum['diterima'] > 0 ? ($sum['kut_bertiket'] - $sum['diterima']) / $sum['diterima'] * 100 : null;

    return [
        'r'        => $r,
        'trips'    => $trips,
        'docs'     => $docs,
        'sum'      => $sum,
        'diffPct'  => $diffPct,
        'complete' => $complete,
        'actions'  => $actions,
        'canEdit'  => opkCanEditReport($r),
        'audit'    => $audit,
    ];
}

/** Tindakan aliran kerja (POST). Sentiasa PRG ke halaman butiran. */
function opkReportAction(array $r): never
{
    $id = (int) $r['laporan_id'];
    $back = routeUrl('waste-contractor-report-view', ['id' => $id]);
    $action = (string) ($_POST['aksi'] ?? '');
    $note = mb_substr(trim((string) ($_POST['ulasan'] ?? '')), 0, 250);
    $uid = currentUserId();
    $ref = (string) $r['no_rujukan'];

    switch ($action) {
        case 'hantar':
            if (!opkCanEditReport($r)) {
                break;
            }
            if (opkCountTrips($id) === 0) {
                setFlash('error', 'Laporan tanpa rekod kutipan tidak boleh dihantar.');
                redirect($back, 303);
            }
            opkUpdateReportStatus($id, ['status' => 'Dihantar', 'tarikh_dihantar' => 'COALESCE_NOW', 'updated_by' => $uid]);
            opkAudit('SUBMITTED', 'opk_laporan', $id, $ref, 'Dihantar untuk semakan penyelia');
            setFlash('success', "Laporan $ref telah dihantar untuk semakan.");
            redirect($back, 303);

        case 'semak':
            if (!opkCanReview() || $r['status'] !== 'Dihantar') {
                break;
            }
            opkUpdateReportStatus($id, ['status' => 'Disemak', 'disemak_oleh' => $uid, 'disemak_pada' => 'NOW()', 'ulasan_semakan' => null, 'updated_by' => $uid]);
            opkAudit('REVIEWED', 'opk_laporan', $id, $ref, $note ?: 'Maklumat, bukti dan kesahihan disemak');
            setFlash('success', "Laporan $ref telah disemak dan dihantar kepada MBSA untuk pengesahan.");
            redirect($back, 303);

        case 'sahkan':
            if (!opkCanApprove() || $r['status'] !== 'Disemak') {
                break;
            }
            opkUpdateReportStatus($id, ['status' => 'Disahkan', 'disahkan_oleh' => $uid, 'disahkan_pada' => 'NOW()', 'updated_by' => $uid]);
            opkAudit('APPROVED', 'opk_laporan', $id, $ref, $note ?: 'Laporan diterima dan disahkan oleh MBSA');
            setFlash('success', "Laporan $ref telah disahkan dan direkod untuk analisis & KPI.");
            redirect($back, 303);

        case 'pulang':
            $allowed = ($r['status'] === 'Dihantar' && opkCanReview()) || ($r['status'] === 'Disemak' && opkCanApprove());
            if (!$allowed) {
                break;
            }
            if ($note === '') {
                setFlash('error', 'Sila nyatakan ulasan sebelum memulangkan laporan.');
                redirect($back, 303);
            }
            opkUpdateReportStatus($id, ['status' => 'Perlu Pembetulan', 'ulasan_semakan' => $note, 'updated_by' => $uid]);
            opkAudit('RETURNED', 'opk_laporan', $id, $ref, $note);
            setFlash('warning', "Laporan $ref dipulangkan kepada kontraktor untuk pembetulan.");
            redirect($back, 303);

        case 'padam':
            if (!opkCanEditReport($r) || $r['status'] !== 'Draf') {
                break;
            }
            foreach (opkDeleteReport($id) as $file) {
                opkDeleteStoredFile((string) $file);
            }
            opkAudit('DELETED', 'opk_laporan', $id, $ref, 'Draf dipadam');
            setFlash('success', "Draf $ref telah dipadam.");
            redirect(routeUrl('waste-contractor-report'), 303);
    }

    setFlash('error', 'Tindakan tidak dibenarkan untuk peranan atau status laporan semasa.');
    redirect($back, 303);
}
