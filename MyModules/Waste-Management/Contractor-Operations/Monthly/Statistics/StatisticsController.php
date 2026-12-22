<?php

declare(strict_types=1);

/**
 * URS 4: Bantuan logistik inhouse / outsource (5.2.12) dan URS 5: Hasil perkhidmatan berbayar kecuali B (5.2.13).
 * Data daripada opk_bln_statistik (lihat opkStatistics() dalam Shared/OpkMonthlyHelpers.php), maka tiada StatisticsModel.php.
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkMonthlyViews.php';

function handleOpkMonthlyStatistics(): array
{
    $table = in_array($_GET['b'] ?? '', ['logistik', 'hasil'], true) ? $_GET['b'] : 'logistik';
    $ym = opkSelectedMonth();
    $rows = opkStatistics($ym, $table);
    $strip = fn (string $s) => preg_replace('/^[A-Z]\.\s*/', '', $s);

    if ($table === 'hasil') {
        $used = array_values(array_filter($rows, fn ($r) => (float) $r['kumulatif2'] > 0));
        $chart = ['labels' => array_map(fn ($r) => $strip((string) $r['item']), $used), 'bulan' => array_map(fn ($r) => (float) $r['nilai2'], $used),
                  'kumulatif' => array_map(fn ($r) => (float) $r['kumulatif2'], $used)];
    } else {
        $used = array_values(array_filter($rows, fn ($r) => (float) $r['nilai1'] > 0));
        $chart = ['labels' => array_map(fn ($r) => $strip((string) $r['item']), $used), 'bulan' => array_map(fn ($r) => (float) $r['nilai1'], $used)];
    }
    return [
        'table'   => $table,
        'section' => OPK_JADUAL_STATISTIK[$table][1],
        'ym'      => $ym,
        'rows'    => $rows,
        'chart'   => $chart + ['bulanLabel' => opkMonthLabelFull($ym)],
        'revenue' => ['bulan' => (float) opkColumnSum($rows, 'nilai2'), 'kumulatif' => (float) opkColumnSum($rows, 'kumulatif2'), 'permohonan' => (float) opkColumnSum($rows, 'nilai1')],
    ];
}

/** Eksport satu jadual statistik bulanan ke Excel (route waste-contractor-monthly-statistics-excel) */
function opkStatisticsExcel(): never
{
    $table = (string) ($_GET['b'] ?? '');
    if (!isset(OPK_JADUAL_STATISTIK[$table])) {
        respondError(404, 'Jadual tidak dikenali.');
    }
    $ym = opkValidMonth($_GET['bulan'] ?? null) ? $_GET['bulan'] : opkSelectedMonth();
    [$title, $section, $lbl] = OPK_JADUAL_STATISTIK[$table];
    $headers = ['Kumpulan', 'Perkara', $lbl[0] . ' (bulan)', $lbl[0] . ' (kumulatif)'];
    if ($lbl[1] !== null) {
        array_push($headers, $lbl[1] . ' (bulan)', $lbl[1] . ' (kumulatif)');
    }
    $headers[] = 'Catatan';
    $rows = opkStatExportRows(opkStatistics($ym, $table), $table);
    $rows[] = ['Nota', $title . ', ' . opkMonthLabelFull($ym) . '. Status pengesahan: ' . opkApprovalStatus($ym, $section)['status'] . '. Dijana ' . date('d/m/Y H:i') . '.'];
    exportXlsx($headers, $rows, $table . '_' . str_replace('-', '', $ym) . '.xlsx', substr($table, 0, 20) . ' ' . $ym);
}
