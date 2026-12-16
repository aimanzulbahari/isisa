<?php

declare(strict_types=1);

/**
 * KPI & Prestasi Kontrak - 4 KPI kontrak mengikut tempoh, kontraktor dan jenis laporan,
 * dengan trend bulanan dan eksport Excel. Pengiraan dalam Shared/OpkHelpers.php (opkKpiData).
 * Tiada pertanyaan pangkalan data sendiri, maka tiada KpiModel.php.
 */
require_once dirname(__DIR__) . '/Shared/OpkHelpers.php';

function handleOpkKpi(): array
{
    opkRequireContractorLink();
    $f = opkKpiFilter($_GET);
    $K = opkKpiData($f);
    $contractors = opkContractors(false);

    if ($f['kontraktor_id']) {
        $target = (float) ($contractors[$f['kontraktor_id']]['sasaran_kpi'] ?? 90);
    } else {
        $t = array_map(fn ($id) => (float) ($contractors[$id]['sasaran_kpi'] ?? 90), array_keys($K['ikut_kontraktor']));
        $target = $t ? array_sum($t) / count($t) : 90.0;
    }
    $query = array_filter(['dari' => $f['dari'], 'hingga' => $f['hingga'], 'kontraktor_id' => $f['kontraktor_id'],
        'jenis' => $f['jenis'], 'sah' => $f['sah'] ? 1 : null]);

    $pc = fn (array $a) => array_map(fn ($v) => $v === null ? null : round($v, 1), $a);
    return [
        'f'           => $f,
        'K'           => $K,
        'J'           => $K['jumlah'],
        'own'         => opkContractorId(),
        'contractors' => $contractors,
        'filterList'  => opkOperatingContractors(),
        'target'      => $target,
        'exportUrl'   => routeUrl('waste-contractor-kpi-excel', $query),
        'chart'       => [
            'labels'   => array_map('opkMonthLabel', array_keys($K['ikut_bulan'])),
            'tepat'    => $pc(array_column($K['ikut_bulan'], 'kpi_tepat')),
            'masa'     => $pc(array_column($K['ikut_bulan'], 'kpi_masa')),
            'bukti'    => $pc(array_column($K['ikut_bulan'], 'kpi_bukti')),
            'patuh'    => $pc(array_column($K['ikut_bulan'], 'kpi_patuh')),
            'kutipan'  => array_map(fn ($v) => round($v['kutipan'] / 1000, 2), array_values($K['ikut_bulan'])),
            'diterima' => array_map(fn ($v) => round($v['diterima'] / 1000, 2), array_values($K['ikut_bulan'])),
        ],
    ];
}

/** Eksport Excel laporan KPI kontrak (route waste-contractor-kpi-excel) */
function opkKpiExcel(): never
{
    opkRequireContractorLink();
    $f = opkKpiFilter($_GET);
    $K = opkKpiData($f);
    $contractors = opkContractors(false);
    $pc = fn ($v) => $v === null ? '' : round($v, 1);
    $row = fn (string $section, string $name, $target, array $v) => [$section, $name, $target,
        $v['n_laporan'], (int) $v['n_trip'], round($v['kutipan']), round($v['diterima']), $pc($v['beza_peratus']),
        $pc($v['kpi_tepat']), $pc($v['kpi_masa']), $pc($v['kpi_bukti']), $pc($v['kpi_patuh']), $pc($v['kpi_purata'])];

    $rows = [['Penapis', opkKpiFilterText($f), '', '', '', '', '', '', '', '', '', '', '']];
    $rows[] = $row('Ringkasan', 'Jumlah', '', $K['jumlah']);
    foreach ($K['ikut_kontraktor'] as $id => $v) {
        $rows[] = $row('Kontraktor', $contractors[$id]['nama_kontraktor'] ?? '-', (float) ($contractors[$id]['sasaran_kpi'] ?? 90), $v);
    }
    foreach ($K['ikut_bulan'] as $ym => $v) {
        $rows[] = $row('Bulan', opkMonthLabel($ym), '', $v);
    }
    $rows[] = ['Nota', 'Dijana ' . date('d/m/Y H:i') . '. Toleransi berat ' . (OPK_TOLERANSI_BERAT * 100) . '%. Laporan dikira mengikut bulan tarikh tamat tempoh.'];

    exportXlsx(
        ['Bahagian', 'Nama / Bulan', 'Sasaran KPI (%)', 'Laporan', 'Trip', 'Kutipan (kg)', 'Diterima Fasiliti (kg)', 'Beza (%)',
         'Ketepatan Laporan (%)', 'Ketepatan Masa (%)', 'Kelengkapan Bukti (%)', 'Pematuhan Kontrak (%)', 'KPI Keseluruhan (%)'],
        $rows,
        'kpi_kontrak_' . str_replace('-', '', $f['dari']) . '_' . str_replace('-', '', $f['hingga']) . '.xlsx',
        'KPI Kontrak'
    );
}
