<?php

declare(strict_types=1);

/**
 * Borang Laporan Operasi (baharu / sunting) - logik halaman.
 *
 * Kontraktor mengisi maklumat laporan, satu baris bagi setiap trip kutipan, dan memuat naik bukti.
 * "Simpan Draf" menyimpan sahaja; "Hantar Laporan" menyimpan dan menghantar untuk semakan penyelia.
 * Semakan: tempoh mengikut jenis laporan, tiada tempoh bertindih bagi kontraktor sama, kenderaan & laluan
 * milik kontraktor, berat > 0, masa / odometer tidak terbalik, no. tiket timbang unik.
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkHelpers.php';
require_once __DIR__ . '/FormModel.php';

const OPK_TRIP_FIELDS = ['tarikh', 'masa_mula', 'masa_tamat', 'kenderaan_id', 'laluan_id', 'seksyen_id', 'jenis_sisa',
    'berat_kutipan_kg', 'fasiliti_id', 'no_tiket_timbang', 'berat_diterima_kg', 'odometer_mula', 'odometer_tamat', 'catatan'];

function handleOpkReportForm(): array
{
    opkRequireContractorLink();
    $listUrl = routeUrl('waste-contractor-report');
    opkRequire(opkCanFill(), $listUrl, 'Hanya kontraktor atau pentadbir boleh mengisi laporan operasi.');

    $own = opkContractorId();
    $contractors = opkOperatingContractors();
    if ($own === null && isAdmin()) {
        // Pentadbir boleh mengisi bagi pihak mana-mana kontraktor yang aktif dan mempunyai kenderaan
        $contractors = array_filter(opkContractors(), fn ($k) => isset($contractors[(int) $k['kontraktor_id']]));
    }
    $vehicles   = opkVehicles();
    $routes     = opkRoutes();
    $facilities = opkFacilities();
    $sections   = opkSections();

    $emptyTrip = array_fill_keys(OPK_TRIP_FIELDS, '');
    $id = toInt($_GET['id'] ?? 0);
    $report = [
        'jenis_laporan' => 'Harian', 'kontraktor_id' => $own ?? '', 'tempoh_mula' => date('Y-m-d', strtotime('-1 day')),
        'tempoh_tamat' => date('Y-m-d', strtotime('-1 day')), 'ringkasan' => '', 'status' => 'Draf', 'no_rujukan' => null, 'ulasan_semakan' => null,
    ];
    $trips = [$emptyTrip];
    $docs = [];

    if ($id) {
        $found = opkFindReport($id);
        if ($found === null || !opkCanViewReport($found)) {
            setFlash('error', 'Laporan tidak dijumpai.');
            redirect($listUrl, 303);
        }
        if (!opkCanEditReport($found)) {
            setFlash('error', 'Laporan berstatus ' . $found['status'] . ' tidak boleh disunting.');
            redirect(routeUrl('waste-contractor-report-view', ['id' => $id]), 303);
        }
        $report = $found;
        $trips = opkReportTrips($id) ?: $trips;
        foreach ($trips as &$t) {
            $t['masa_mula'] = substr((string) $t['masa_mula'], 0, 5);
            $t['masa_tamat'] = substr((string) $t['masa_tamat'], 0, 5);
            $t = array_map(fn ($v) => $v === null ? '' : (string) $v, $t);
        }
        unset($t);
        $docs = opkReportDocuments($id);
    }

    $errors = [];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $in = [
            'jenis_laporan' => (string) ($_POST['jenis_laporan'] ?? ''),
            'kontraktor_id' => $own ?? toInt($_POST['kontraktor_id'] ?? 0),
            'tempoh_mula'   => (string) ($_POST['tempoh_mula'] ?? ''),
            'tempoh_tamat'  => (string) ($_POST['tempoh_tamat'] ?? ''),
            'ringkasan'     => mb_substr(trim((string) ($_POST['ringkasan'] ?? '')), 0, 2000),
        ];
        $submit = isset($_POST['hantar']);
        [$errors, $trips] = opkValidateReport($id, $in, $contractors, $vehicles, $routes, $facilities, $sections, $emptyTrip);

        if (!$errors) {
            [$newDocs, $fileErrors] = opkCollectUploads();
            try {
                [$id, $ref] = opkSaveReport($id, $in, $trips, array_map('intval', (array) ($_POST['padam_dok'] ?? [])), $newDocs, $submit);
            } catch (Throwable $e) {
                foreach ($newDocs as $d) {
                    opkDeleteStoredFile($d['nama_simpan']);
                }
                error_log('[OPK] Simpan laporan gagal: ' . $e->getMessage());
                $errors['umum'] = 'Ralat semasa menyimpan laporan. Sila cuba lagi.';
            }
            if (!$errors) {
                $kg = array_sum(array_map(fn ($r) => (float) opkNumber($r['berat_kutipan_kg']), $trips));
                opkAudit(toInt($_GET['id'] ?? 0) ? 'UPDATED' : 'CREATED', 'opk_laporan', $id, $ref,
                    count($trips) . ' trip, ' . opkKg($kg) . ' kg' . ($newDocs ? ', ' . count($newDocs) . ' fail' : ''));
                if ($submit) {
                    opkAudit('SUBMITTED', 'opk_laporan', $id, $ref, 'Dihantar untuk semakan penyelia');
                }
                setFlash('success', 'Laporan ' . $ref . ' berjaya disimpan' . ($submit ? ' dan dihantar untuk semakan.' : ' sebagai draf.'));
                if ($fileErrors) {
                    setFlash('warning', 'Sebahagian fail tidak dimuat naik: ' . implode(' ', $fileErrors));
                }
                redirect(routeUrl('waste-contractor-report-view', ['id' => $id]), 303);
            }
        }
        $report = array_merge($report, $in);
    }

    return [
        'id'          => $id,
        'report'      => $report,
        'trips'       => $trips,
        'docs'        => $docs,
        'errors'      => $errors,
        'own'         => $own,
        'contractors' => $contractors,
        'vehicles'    => $vehicles,
        'routes'      => $routes,
        'facilities'  => $facilities,
        'sections'    => $sections,
        // Data untuk JavaScript (tapis kenderaan & laluan mengikut kontraktor)
        'jsVehicles'  => array_map(fn ($v) => ['k' => (int) $v['kontraktor_id'], 'kap' => (float) $v['kapasiti_kg']], $vehicles),
        'jsRoutes'    => array_map(fn ($l) => ['k' => (int) $l['kontraktor_id'], 's' => $l['seksyen_id'], 'j' => $l['jenis_sisa']], $routes),
    ];
}

/**
 * Semak maklumat laporan dan setiap trip.
 * @return array{0: array, 1: array} [ralat, trip yang diisi]
 */
function opkValidateReport(int $id, array $in, array $contractors, array $vehicles, array $routes, array $facilities, array $sections, array $emptyTrip): array
{
    $errors = [];
    if (!in_array($in['jenis_laporan'], OPK_JENIS_LAPORAN, true)) {
        $errors['jenis_laporan'] = 'Pilih jenis laporan.';
    }
    if (!isset($contractors[$in['kontraktor_id']])) {
        $errors['kontraktor_id'] = 'Pilih kontraktor / operator.';
    }
    $okPeriod = opkValidDate($in['tempoh_mula']) && opkValidDate($in['tempoh_tamat']);
    if (!$okPeriod) {
        $errors['tempoh'] = 'Tempoh laporan tidak sah.';
    } elseif ($in['tempoh_tamat'] < $in['tempoh_mula']) {
        $errors['tempoh'] = 'Tarikh tamat tidak boleh sebelum tarikh mula.';
    } elseif ($in['tempoh_tamat'] > date('Y-m-d')) {
        $errors['tempoh'] = 'Laporan hanya boleh dibuat untuk tempoh yang telah berlalu.';
    } elseif (!isset($errors['jenis_laporan'])) {
        $days = (strtotime($in['tempoh_tamat']) - strtotime($in['tempoh_mula'])) / 86400 + 1;
        if ($in['jenis_laporan'] === 'Harian' && $days != 1) {
            $errors['tempoh'] = 'Laporan harian mesti untuk satu hari sahaja.';
        }
        if ($in['jenis_laporan'] === 'Mingguan' && $days > 7) {
            $errors['tempoh'] = 'Laporan mingguan tidak boleh melebihi 7 hari.';
        }
        if ($in['jenis_laporan'] === 'Bulanan' && substr($in['tempoh_mula'], 0, 7) !== substr($in['tempoh_tamat'], 0, 7)) {
            $errors['tempoh'] = 'Laporan bulanan mesti dalam bulan yang sama.';
        }
    }
    // Elak laporan bertindih bagi kontraktor yang sama (elak kiraan berat berganda)
    if (!$errors && ($dup = opkOverlappingReport($in['kontraktor_id'], $id, $in['tempoh_mula'], $in['tempoh_tamat'])) !== null) {
        $errors['tempoh'] = 'Tempoh ini bertindih dengan laporan ' . $dup . ' bagi kontraktor yang sama (elak kiraan berganda).';
    }

    $trips = [];
    $ticketsInForm = [];
    foreach ((array) ($_POST['t_tarikh'] ?? []) as $i => $unused) {
        $r = [];
        foreach (array_keys($emptyTrip) as $k) {
            $r[$k] = trim((string) (((array) ($_POST['t_' . $k] ?? []))[$i] ?? ''));
        }
        $r['no_tiket_timbang'] = mb_strtoupper(mb_substr($r['no_tiket_timbang'], 0, 40));
        if (implode('', array_diff_key($r, ['masa_mula' => 1, 'masa_tamat' => 1])) === '') {
            continue; // baris kosong
        }
        $trips[] = $r;
        $n = count($trips);
        $e = [];
        if (!opkValidDate($r['tarikh'])) {
            $e[] = 'Tarikh kutipan tidak sah.';
        } elseif ($okPeriod && ($r['tarikh'] < $in['tempoh_mula'] || $r['tarikh'] > $in['tempoh_tamat'])) {
            $e[] = 'Tarikh kutipan di luar tempoh laporan.';
        }
        foreach (['masa_mula', 'masa_tamat'] as $m) {
            if ($r[$m] !== '' && !preg_match('/^\d{2}:\d{2}$/', $r[$m])) {
                $e[] = 'Format masa tidak sah.';
            }
        }
        if ($r['masa_mula'] !== '' && $r['masa_tamat'] !== '' && $r['masa_tamat'] < $r['masa_mula']) {
            $e[] = 'Masa tamat sebelum masa mula.';
        }
        $v = $vehicles[(int) $r['kenderaan_id']] ?? null;
        if (!$v) {
            $e[] = 'Pilih kenderaan.';
        } elseif ((int) $v['kontraktor_id'] !== $in['kontraktor_id']) {
            $e[] = 'Kenderaan ' . $v['no_plat'] . ' tidak berdaftar di bawah kontraktor ini.';
        }
        if ($r['laluan_id'] !== '') {
            $l = $routes[(int) $r['laluan_id']] ?? null;
            if (!$l) {
                $e[] = 'Laluan tidak sah.';
            } elseif ((int) $l['kontraktor_id'] !== $in['kontraktor_id']) {
                $e[] = 'Laluan ' . $l['kod_laluan'] . ' bukan milik kontraktor ini.';
            }
        }
        if ($r['seksyen_id'] !== '' && !isset($sections[(int) $r['seksyen_id']])) {
            $e[] = 'Lokasi tidak sah.';
        }
        if (!in_array($r['jenis_sisa'], OPK_JENIS_SISA, true)) {
            $e[] = 'Pilih jenis sisa.';
        }
        $kg = opkNumber($r['berat_kutipan_kg']);
        if ($kg === null) {
            $e[] = 'Berat kutipan wajib diisi.';
        } elseif ($kg <= 0) {
            $e[] = 'Berat kutipan mesti lebih daripada 0 (tidak boleh negatif).';
        } elseif ($kg > 50000) {
            $e[] = 'Berat kutipan melebihi had munasabah 50,000 kg bagi satu trip.';
        }
        if ($r['berat_diterima_kg'] !== '') {
            $d = opkNumber($r['berat_diterima_kg']);
            if ($d === null || $d < 0) {
                $e[] = 'Berat diterima fasiliti tidak sah.';
            }
            if ($r['no_tiket_timbang'] === '') {
                $e[] = 'Berat diterima perlu disertakan no. tiket timbang.';
            }
        }
        if ($r['fasiliti_id'] !== '' && !isset($facilities[(int) $r['fasiliti_id']])) {
            $e[] = 'Fasiliti tidak sah.';
        }
        if ($r['no_tiket_timbang'] !== '') {
            if (in_array($r['no_tiket_timbang'], $ticketsInForm, true)) {
                $e[] = 'No. tiket timbang berulang dalam laporan ini.';
            }
            $ticketsInForm[] = $r['no_tiket_timbang'];
            if (($used = opkTicketUsedIn($r['no_tiket_timbang'], $id)) !== null) {
                $e[] = 'No. tiket ' . $r['no_tiket_timbang'] . ' telah digunakan dalam laporan ' . $used . '.';
            }
        }
        $o1 = $r['odometer_mula'] === '' ? null : opkNumber($r['odometer_mula']);
        $o2 = $r['odometer_tamat'] === '' ? null : opkNumber($r['odometer_tamat']);
        if (($r['odometer_mula'] !== '' && ($o1 === null || $o1 < 0)) || ($r['odometer_tamat'] !== '' && ($o2 === null || $o2 < 0))) {
            $e[] = 'Bacaan odometer tidak sah.';
        } elseif ($o1 !== null && $o2 !== null && $o2 < $o1) {
            $e[] = 'Odometer tamat lebih kecil daripada odometer mula.';
        }
        if ($e) {
            $errors['trip' . $n] = $e;
        }
    }
    if (!$trips) {
        $errors['trip'] = 'Sekurang-kurangnya satu rekod kutipan (trip) perlu diisi.';
        $trips = [$emptyTrip];
    }
    return [$errors, $trips];
}

/** Simpan semua fail yang dimuat naik (bukti, tiket, sokongan). @return array{0: array, 1: string[]} */
function opkCollectUploads(): array
{
    $docs = [];
    $errors = [];
    foreach (OPK_JENIS_DOKUMEN as $field => $type) {
        [$ok, $err] = opkStoreUploads('dok_' . $field);
        foreach ($ok as $d) {
            $docs[] = $d + ['jenis' => $type];
        }
        $errors = array_merge($errors, $err);
    }
    return [$docs, $errors];
}
