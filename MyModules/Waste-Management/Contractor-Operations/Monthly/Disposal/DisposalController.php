<?php

declare(strict_types=1);

/**
 * Laporan pelupusan sampah (metrik tan) mengikut jenis kontraktor dan jenis sisa
 * (domestik, pembersihan, binaan, industri), dengan ekstrak Excel.
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkMonthlyViews.php';
require_once __DIR__ . '/DisposalModel.php';

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Penapis daripada $_GET */
function opkDispFilter(): array
{
    return [
        'kategori' => in_array($_GET['kategori'] ?? '', OPK_KATEGORI_KONTRAKTOR, true) ? $_GET['kategori'] : '',
        'sisa'     => in_array($_GET['sisa'] ?? '', OPK_JENIS_SISA_PELUPUSAN, true) ? $_GET['sisa'] : '',
        'q'        => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60),
    ];
}

function handleOpkMonthlyDisposal(): array
{
    $ym = opkSelectedMonth();
    $b0 = opkMonthStart($ym);
    $locked = opkMonthLocked($ym, 'pelupusan');
    $canEdit = opkCanFillMonthly() && !$locked;
    $f = opkDispFilter();
    $edit = toInt($_GET['edit'] ?? 0);
    $url = fn (array $extra = []) => routeUrl('waste-contractor-monthly-disposal', array_filter($extra + $f, fn ($v) => $v !== '' && $v !== null));
    $contractors = opkDispContractors();

    $errors = [];
    $row = [];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        opkRequire($canEdit, $url(), $locked ? 'Data pelupusan bulan ini telah disahkan dan dikunci.' : 'Hanya penyemak atau pentadbir boleh mengisi data pelupusan.');
        $id = toInt($_POST['id'] ?? 0);
        if (isset($_POST['padam']) && $id) {
            $old = opkDispFind($id, $b0);
            if ($old) {
                opkDispDelete($id, $b0);
                audit('DELETED', 'opk_bln_pelupusan', $id, $old, null);
                setFlash('success', 'Baris pelupusan dipadam.');
            }
            redirect($url(), 303);
        }
        $v = fn (string $k) => trim((string) ($_POST[$k] ?? ''));
        $kid = toInt($v('kontraktor_id')) ?: null;
        $n = [
            'kategori' => $v('kategori'), 'sub_kategori' => mb_substr($v('sub_kategori'), 0, 60) ?: null, 'jenis_sisa' => $v('jenis_sisa'), 'kontraktor_id' => $kid,
            'nama_kontraktor' => mb_substr($v('nama_kontraktor'), 0, 150) ?: ($kid && isset($contractors[$kid]) ? $contractors[$kid]['nama_kontraktor'] : ''),
            'kod_zon' => mb_substr($v('kod_zon'), 0, 40) ?: ($kid && isset($contractors[$kid]) ? $contractors[$kid]['kod_zon'] : null),
            'kawasan' => mb_substr($v('kawasan'), 0, 200) ?: null, 'berat_tan' => $v('berat_tan') === '' ? null : opkNumber($v('berat_tan')),
            'kumulatif_tan' => $v('kumulatif_tan') === '' ? null : opkNumber($v('kumulatif_tan')), 'catatan' => mb_substr($v('catatan'), 0, 255) ?: null,
        ];
        if (!in_array($n['kategori'], OPK_KATEGORI_KONTRAKTOR, true)) {
            $errors['kategori'] = 'Pilih jenis kontraktor.';
        }
        if (!in_array($n['jenis_sisa'], OPK_JENIS_SISA_PELUPUSAN, true)) {
            $errors['jenis_sisa'] = 'Pilih jenis sisa.';
        }
        if ($kid && !isset($contractors[$kid])) {
            $errors['kontraktor_id'] = 'Kontraktor tidak sah.';
        }
        if ($n['nama_kontraktor'] === '') {
            $errors['nama_kontraktor'] = 'Pilih kontraktor atau isi nama.';
        }
        foreach (['berat_tan', 'kumulatif_tan'] as $k) {
            if ($v($k) !== '' && ($n[$k] === null || $n[$k] < 0)) {
                $errors[$k] = 'Mesti nombor 0 atau lebih.';
            }
        }
        if (!$errors && $n['berat_tan'] !== null && $n['kumulatif_tan'] !== null && $n['kumulatif_tan'] < $n['berat_tan']) {
            $errors['kumulatif_tan'] = 'Kumulatif tidak boleh kurang daripada berat bulan ini.';
        }
        if (!$errors) {
            $old = $id ? opkDispFind($id, $b0) : null;
            $saved = opkDispSave($id, $b0, $n);
            audit($id ? 'UPDATED' : 'CREATED', 'opk_bln_pelupusan', $saved, $old ? array_intersect_key($old, $n) : null, $n + ['bulan' => $ym]);
            setFlash('success', 'Rekod pelupusan ' . $n['nama_kontraktor'] . ' disimpan.');
            redirect($url(), 303);
        }
        $edit = $id;
        $row = array_map(fn ($x) => is_scalar($x) ? (string) $x : '', $_POST);
    }

    $matrix = [];
    $byWaste = array_fill_keys(OPK_JENIS_SISA_PELUPUSAN, ['berat' => 0.0, 'kum' => 0.0]);
    foreach (opkDispMatrix($b0) as $x) {
        $matrix[$x['kategori']][$x['jenis_sisa']] = $x;
        $byWaste[$x['jenis_sisa']]['berat'] += (float) $x['berat'];
        $byWaste[$x['jenis_sisa']]['kum'] += (float) $x['kum'];
    }
    $total = array_sum(array_column($byWaste, 'berat'));
    if ($edit && !$row) {
        $row = opkDispFind($edit, $b0) ?? [];
    }

    // Semakan silang ringkasan laporan dengan baris kontraktor
    $summary = opkStatistics($ym, 'pelupusan_ringkas');
    $extraStats = [];
    foreach (['pelupusan_pek_jenis', 'pelupusan_pek_sumber', 'pelupusan_industri'] as $t) {
        $extraStats[$t] = opkStatistics($ym, $t);
    }
    $computed = [
        'Pembersihan Persiaran' => isset($matrix['Jalan Persiaran']['Pembersihan']) ? (float) $matrix['Jalan Persiaran']['Pembersihan']['berat'] : null,
        'Pembersihan Awam (Kawasan, Longkang Besar dan Gerai / Pasar)' => array_sum(array_map(fn ($k) => (float) ($matrix[$k]['Pembersihan']['berat'] ?? 0), ['Gerai / Pasar', 'Longkang Besar', 'Pembersihan Kawasan'])),
        'D. KDEBWM|Sampah Domestik' => isset($matrix['KDEB']['Domestik']) ? (float) $matrix['KDEB']['Domestik']['berat'] : null,
        'D. KDEBWM|Pembersihan Awam' => isset($matrix['KDEB']['Pembersihan']) ? (float) $matrix['KDEB']['Pembersihan']['berat'] : null,
        'i) Worldwide Landfill (Pelupusan)' => $summary ? opkDispPanelRoro($b0) : null,
        'JUMLAH KESELURUHAN|Semua' => $total,
    ];
    $byCat = [];
    foreach (OPK_KATEGORI_KONTRAKTOR as $k) {
        if (!empty($matrix[$k])) {
            $byCat[$k] = round(array_sum(array_map(fn ($c) => (float) $c['berat'], $matrix[$k])), 2);
        }
    }

    $catCum = [];
    foreach ($matrix ?? [] as $k => $m) {
        $catCum[$k] = [array_sum(array_column($m, 'berat')), array_sum(array_column($m, 'kum'))];
    }
    return [
        'extraStats'  => $extraStats,
        'catCum'      => $catCum,
        'ym'          => $ym,
        'locked'      => $locked,
        'canEdit'     => $canEdit,
        'f'           => $f,
        'url'         => $url,
        'contractors' => $contractors,
        'matrix'      => $matrix,
        'byWaste'     => $byWaste,
        'total'       => $total,
        'totalCum'    => array_sum(array_column($byWaste, 'kum')),
        'rows'        => opkDispRows($b0, $f['kategori'], $f['sisa'], $f['q']),
        'summary'     => $summary,
        'computed'    => $computed,
        'edit'        => $edit,
        'row'         => $row,
        'errors'      => $errors,
        'exportUrl'   => routeUrl('waste-contractor-monthly-disposal-excel', array_filter($f + ['bulan' => $ym])),
        'chart'       => ['katLabels' => array_keys($byCat), 'katData' => array_values($byCat),
                          'sisaLabels' => array_keys($byWaste), 'sisaData' => array_map(fn ($v) => round($v['berat'], 2), array_values($byWaste))],
    ];
}

/**
 * Ekstrak laporan pelupusan ke Excel (route waste-contractor-monthly-disposal-excel).
 * Helaian 1: ringkasan jenis kontraktor x jenis sisa. Helaian 2: senarai terperinci setiap kontraktor / zon.
 */
function opkDisposalExcel(): never
{
    $ym = opkValidMonth($_GET['bulan'] ?? null) ? $_GET['bulan'] : opkSelectedMonth();
    $f = opkDispFilter();
    $rows = opkDispRows(opkMonthStart($ym), $f['kategori'], $f['sisa'], $f['q']);
    $n2 = fn ($v) => $v === null ? '' : round((float) $v, 2);

    $matrix = [];
    foreach ($rows as $r) {
        $m = &$matrix[$r['kategori']];
        $m['n'] = ($m['n'] ?? 0) + 1;
        $m[$r['jenis_sisa']]['b'] = ($m[$r['jenis_sisa']]['b'] ?? 0) + (float) $r['berat_tan'];
        $m[$r['jenis_sisa']]['k'] = ($m[$r['jenis_sisa']]['k'] ?? 0) + (float) $r['kumulatif_tan'];
        unset($m);
    }
    $head1 = ['Jenis Kontraktor', 'Bil. Baris'];
    foreach (OPK_JENIS_SISA_PELUPUSAN as $j) {
        array_push($head1, "$j - Bulan (tan)", "$j - Kumulatif (tan)");
    }
    array_push($head1, 'Jumlah Bulan (tan)', 'Jumlah Kumulatif (tan)');
    $sheet1 = [];
    $sum = ['n' => 0];
    foreach (OPK_KATEGORI_KONTRAKTOR as $k) {
        if (empty($matrix[$k])) {
            continue;
        }
        $line = [$k, $matrix[$k]['n']];
        $tb = $tk = 0.0;
        foreach (OPK_JENIS_SISA_PELUPUSAN as $j) {
            $b = $matrix[$k][$j]['b'] ?? null;
            $kk = $matrix[$k][$j]['k'] ?? null;
            array_push($line, $n2($b), $n2($kk));
            $tb += (float) $b;
            $tk += (float) $kk;
            $sum[$j]['b'] = ($sum[$j]['b'] ?? 0) + (float) $b;
            $sum[$j]['k'] = ($sum[$j]['k'] ?? 0) + (float) $kk;
        }
        array_push($line, $n2($tb), $n2($tk));
        $sum['n'] += $matrix[$k]['n'];
        $sheet1[] = $line;
    }
    $line = ['JUMLAH', $sum['n']];
    $tb = $tk = 0.0;
    foreach (OPK_JENIS_SISA_PELUPUSAN as $j) {
        array_push($line, $n2($sum[$j]['b'] ?? 0), $n2($sum[$j]['k'] ?? 0));
        $tb += $sum[$j]['b'] ?? 0;
        $tk += $sum[$j]['k'] ?? 0;
    }
    array_push($line, $n2($tb), $n2($tk));
    $sheet1[] = $line;
    $sheet1[] = [];
    $sheet1[] = ['Bulan: ' . opkMonthLabelFull($ym) . '. Status pengesahan: ' . opkApprovalStatus($ym, 'pelupusan')['status'] . '. Dijana ' . date('d/m/Y H:i') . '.'];
    $sheet1[] = ['Penapis: ' . ($f['kategori'] ?: 'Semua jenis kontraktor') . ', ' . ($f['sisa'] ?: 'semua jenis sisa') . ($f['q'] !== '' ? ', carian "' . $f['q'] . '"' : '')];

    $head2 = ['Bil', 'Jenis Kontraktor', 'Sub-kategori', 'Jenis Sisa', 'Zon', 'Nama Kontraktor', 'Kawasan / Seksyen', 'Berat Bulan (tan)', 'Kumulatif (tan)', 'Catatan'];
    $sheet2 = [];
    foreach ($rows as $i => $r) {
        $sheet2[] = [$i + 1, $r['kategori'], $r['sub_kategori'], $r['jenis_sisa'], $r['kod_zon'], $r['nama_kontraktor'], $r['kawasan'], $n2($r['berat_tan']), $n2($r['kumulatif_tan']), $r['catatan']];
    }
    $sheet2[] = ['', '', '', '', '', 'JUMLAH', '', $n2(array_sum(array_map(fn ($r) => (float) $r['berat_tan'], $rows))), $n2(array_sum(array_map(fn ($r) => (float) $r['kumulatif_tan'], $rows))), ''];

    $book = new Spreadsheet();
    opkFillSheet($book->getActiveSheet(), 'Ringkasan', $head1, $sheet1);
    opkFillSheet($book->createSheet(), 'Terperinci', $head2, $sheet2);
    $book->setActiveSheetIndex(0);

    $name = 'pelupusan_' . str_replace('-', '', $ym) . ($f['kategori'] ? '_' . preg_replace('/\W+/', '', strtolower($f['kategori'])) : '') . ($f['sisa'] ? '_' . strtolower($f['sisa']) : '') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($book))->save('php://output');
    $book->disconnectWorksheets();
    exit;
}

/** Isi satu helaian: tajuk tebal & berwarna, nombor sebagai nombor, teks sebagai TEKS (elak formula injection). */
function opkFillSheet(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $title, array $headers, array $rows): void
{
    $sheet->setTitle($title);
    foreach (array_values($headers) as $c => $h) {
        $sheet->setCellValueExplicit([$c + 1, 1], (string) $h, DataType::TYPE_STRING);
    }
    $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, count($headers)));
    $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
    $sheet->getStyle("A1:{$last}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E9ECEF');
    $sheet->freezePane('A2');
    foreach (array_values($rows) as $r => $row) {
        foreach (array_values($row) as $c => $v) {
            if (is_int($v) || is_float($v)) {
                $sheet->setCellValueExplicit([$c + 1, $r + 2], $v, DataType::TYPE_NUMERIC);
            } else {
                $sheet->setCellValueExplicit([$c + 1, $r + 2], (string) ($v ?? ''), DataType::TYPE_STRING);
            }
        }
    }
    for ($i = 1; $i <= count($headers); $i++) {
        $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
    }
}
