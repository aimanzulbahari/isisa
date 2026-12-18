<?php

declare(strict_types=1);

/**
 * URS: Maklumat kontraktor lantikan (nama syarikat, no. tender / sebut harga, tempoh lantikan,
 * jenis & zon perkhidmatan). Senarai awal: 264 kontraktor daripada Lampiran 5.2.14 (September 2026).
 * Penyunting: REVIEWER / pentadbir, kecuali selepas bahagian ini disahkan bagi bulan dipilih.
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkMonthlyViews.php';
require_once __DIR__ . '/ContractorModel.php';

const OPK_MC_PER_PAGE = 50;
const OPK_MC_FIELDS = [
    'nama_kontraktor' => ['Nama syarikat', 'text', true], 'kategori' => ['Jenis perkhidmatan', 'select', OPK_KATEGORI_KONTRAKTOR],
    'kod_zon' => ['Zon perkhidmatan (kod)', 'text', false], 'seksyen_liputan' => ['Seksyen / kawasan', 'text', false],
    'jenis_perolehan' => ['Jenis perolehan', 'select', OPK_JENIS_PEROLEHAN], 'no_kontrak' => ['No. tender / sebut harga', 'text', false],
    'tarikh_mula' => ['Lantikan mula', 'date', false], 'tarikh_tamat' => ['Lantikan tamat', 'date', false],
    'kod_kontraktor' => ['Kod rekod (unik)', 'text', true], 'no_ssm' => ['No. SSM', 'text', false],
    'pegawai_hubungan' => ['Pegawai dihubungi', 'text', false], 'no_telefon' => ['No. telefon', 'text', false],
];

function handleOpkMonthlyContractor(): array
{
    $ym = opkSelectedMonth();
    $locked = opkMonthLocked($ym, 'kontraktor');
    $canEdit = opkCanFillMonthly() && !$locked;
    $cat = in_array($_GET['kategori'] ?? '', OPK_KATEGORI_KONTRAKTOR, true) ? $_GET['kategori'] : '';
    $search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60);
    $noTender = !empty($_GET['tanpa_tender']);
    $edit = toInt($_GET['edit'] ?? 0);
    $back = routeUrl('waste-contractor-monthly-contractor', array_filter(['kategori' => $cat, 'q' => $search]));

    $errors = [];
    $row = [];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        opkRequire($canEdit, $back, $locked ? 'Bahagian ini telah disahkan dan dikunci.' : 'Hanya penyemak atau pentadbir boleh mengemas kini maklumat kontraktor.');
        $id = toInt($_POST['id'] ?? 0);
        if (isset($_POST['togol']) && $id) {
            $old = opkMcFind($id);
            $new = opkMcToggle($id);
            audit('STATUS_CHANGED', 'opk_kontraktor', $id, ['ref_status_id' => $old['ref_status_id'] ?? null], ['ref_status_id' => $new]);
            setFlash('success', 'Status aktif dikemas kini.');
            redirect($back, 303);
        }
        $v = fn (string $k) => trim((string) ($_POST[$k] ?? ''));
        $n = [
            'kod_kontraktor' => mb_strtoupper(mb_substr($v('kod_kontraktor'), 0, 20)), 'nama_kontraktor' => mb_substr($v('nama_kontraktor'), 0, 150),
            'kategori' => $v('kategori'), 'kod_zon' => mb_substr($v('kod_zon'), 0, 30) ?: null, 'seksyen_liputan' => mb_substr($v('seksyen_liputan'), 0, 200) ?: null,
            'jenis_perolehan' => $v('jenis_perolehan') ?: null, 'no_kontrak' => mb_substr($v('no_kontrak'), 0, 50) ?: null,
            'tarikh_mula' => $v('tarikh_mula') ?: null, 'tarikh_tamat' => $v('tarikh_tamat') ?: null,
            'no_ssm' => mb_substr($v('no_ssm'), 0, 30) ?: null, 'pegawai_hubungan' => mb_substr($v('pegawai_hubungan'), 0, 100) ?: null,
            'no_telefon' => mb_substr($v('no_telefon'), 0, 20) ?: null,
        ];
        if ($n['kod_kontraktor'] === '') {
            $errors['kod_kontraktor'] = 'Kod wajib diisi.';
        }
        if ($n['nama_kontraktor'] === '') {
            $errors['nama_kontraktor'] = 'Nama syarikat wajib diisi.';
        }
        if (!in_array($n['kategori'], OPK_KATEGORI_KONTRAKTOR, true)) {
            $errors['kategori'] = 'Pilih jenis perkhidmatan.';
        }
        if ($n['jenis_perolehan'] !== null && !in_array($n['jenis_perolehan'], OPK_JENIS_PEROLEHAN, true)) {
            $errors['jenis_perolehan'] = 'Pilihan tidak sah.';
        }
        foreach (['tarikh_mula', 'tarikh_tamat'] as $t) {
            if ($n[$t] !== null && !opkValidDate($n[$t])) {
                $errors[$t] = 'Tarikh tidak sah.';
            }
        }
        if (!$errors && $n['tarikh_mula'] && $n['tarikh_tamat'] && $n['tarikh_tamat'] < $n['tarikh_mula']) {
            $errors['tarikh_tamat'] = 'Tarikh tamat sebelum tarikh mula.';
        }
        if (!isset($errors['kod_kontraktor']) && opkMcCodeTaken($n['kod_kontraktor'], $id)) {
            $errors['kod_kontraktor'] = 'Kod ini telah digunakan.';
        }
        if (!$errors) {
            $n['skop_perkhidmatan'] = $n['kategori'];
            $n['zon_operasi'] = $n['kod_zon'];
            $old = $id ? opkMcFind($id) : null;
            $saved = opkMcSave($id, $n);
            audit($id ? 'UPDATED' : 'CREATED', 'opk_kontraktor', $saved, $old ? array_intersect_key($old, $n) : null, $n);
            setFlash('success', 'Maklumat kontraktor ' . $n['nama_kontraktor'] . ' disimpan.');
            redirect($back, 303);
        }
        $edit = $id;
        $row = array_map(fn ($x) => is_scalar($x) ? (string) $x : '', $_POST);
    }

    $total = opkMcCount($cat, $search, $noTender);
    $pg = paginate($total, currentPage(), OPK_MC_PER_PAGE);
    if ($edit && !$row) {
        $row = opkMcFind($edit) ?? [];
    }
    $byCat = opkMcByCategory();

    return [
        'ym'       => $ym,
        'locked'   => $locked,
        'canEdit'  => $canEdit,
        'cat'      => $cat,
        'search'   => $search,
        'noTender' => $noTender,
        'rows'     => opkMcRows($cat, $search, $noTender, $pg['per_page'], $pg['offset']),
        'pg'       => $pg,
        'byCat'    => $byCat,
        'noTenderTotal' => (int) array_sum(array_column($byCat, 'tanpa')),
        'edit'     => $edit,
        'row'      => $row,
        'errors'   => $errors,
        'exportUrl'=> routeUrl('waste-contractor-monthly-contractor', array_filter(['kategori' => $cat, 'q' => $search, 'tanpa_tender' => $noTender ? 1 : null, 'eksport' => 'xlsx'])),
    ];
}

/** Eksport Excel senarai kontraktor lantikan (?eksport=xlsx) */
function opkMonthlyContractorExport(string $cat, string $search, bool $noTender): never
{
    $rows = [];
    foreach (opkMcRows($cat, $search, $noTender) as $x) {
        $rows[] = [$x['kod_kontraktor'], $x['nama_kontraktor'], $x['kategori'], $x['kod_zon'], $x['seksyen_liputan'], $x['jenis_perolehan'],
            $x['no_kontrak'], $x['tarikh_mula'] ? opkDate($x['tarikh_mula']) : '', $x['tarikh_tamat'] ? opkDate($x['tarikh_tamat']) : '', $x['no_ssm'],
            (int) $x['ref_status_id'] === (int) config('app.status')['ACTIVE'] ? 'Aktif' : 'Tidak aktif'];
    }
    exportXlsx(['Kod', 'Nama Syarikat', 'Jenis Perkhidmatan', 'Zon', 'Seksyen / Kawasan', 'Jenis Perolehan', 'No. Tender / Sebut Harga',
        'Tarikh Mula', 'Tarikh Tamat', 'No. SSM', 'Status'], $rows, 'kontraktor_lantikan_' . date('Ymd') . '.xlsx', 'Kontraktor Lantikan');
}
