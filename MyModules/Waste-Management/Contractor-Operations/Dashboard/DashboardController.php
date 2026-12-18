<?php

declare(strict_types=1);

/**
 * Dashboard Operasi & Kontraktor - tugasan mengikut peranan, KPI tahunan, carta berat dan laporan terkini.
 * Hanya laporan disahkan dikira dalam KPI.
 */
require_once dirname(__DIR__) . '/Shared/OpkHelpers.php';
require_once __DIR__ . '/DashboardModel.php';

function handleOpkDashboard(): array
{
    opkRequireContractorLink();
    $own = opkContractorId();

    $years = opkDashYears($own) ?: [(int) date('Y')];
    $year = toInt($_GET['tahun'] ?? date('Y'));
    if (!in_array($year, $years, true) && $year !== (int) date('Y')) {
        $year = (int) date('Y');
    }
    if (!in_array($year, $years, true)) {
        array_unshift($years, $year);
    }

    $f = opkKpiFilter(['dari' => "$year-01-01", 'hingga' => min("$year-12-31", date('Y-m-d')), 'sah' => 1]);
    $K = opkKpiData($f);
    $contractors = opkContractors(false);

    // Laporan yang menunggu tindakan peranan semasa
    [$condition, $titleSome, $titleNone] = match (true) {
        $own !== null           => ["l.status IN ('Draf','Perlu Pembetulan')", 'laporan perlu dihantar atau dibetulkan', 'Semua laporan sudah dihantar'],
        hasRole('REVIEWER')     => ["l.status = 'Dihantar'", 'laporan menunggu semakan anda', 'Tiada laporan menunggu semakan'],
        hasRole('APPROVER')     => ["l.status = 'Disemak'", 'laporan menunggu pengesahan anda', 'Tiada laporan menunggu pengesahan'],
        default                 => ["l.status IN ('Dihantar','Disemak')", 'laporan menunggu semakan atau pengesahan', 'Tiada laporan tertunggak'],
    };
    $tasks = opkDashTasks($condition, $own);

    // Sasaran purata kontraktor yang mempunyai laporan (bukan semua 264 kontraktor lantikan JKAKS)
    $targets = array_map(fn ($id) => (float) ($contractors[$id]['sasaran_kpi'] ?? 90), array_keys($K['ikut_kontraktor']));
    $avgTarget = $targets ? array_sum($targets) / count($targets) : 90.0;

    return [
        'own'        => $own,
        'year'       => $year,
        'years'      => $years,
        'K'          => $K,
        'J'          => $K['jumlah'],
        'contractors'=> $contractors,
        'status'     => opkDashStatusCounts($own),
        'overdue'    => opkDashOverdue($own),
        'recent'     => opkDashRecent($own),
        'tasks'      => $tasks,
        'taskTitle'  => $tasks ? count($tasks) . ' ' . $titleSome : $titleNone,
        'avgTarget'  => $avgTarget,
        'canFill'    => opkCanFill(),
        'chart'      => [
            'labels'   => array_map('opkMonthLabel', array_keys($K['ikut_bulan'])),
            'kutipan'  => array_map(fn ($v) => round($v['kutipan'] / 1000, 2), array_values($K['ikut_bulan'])),
            'diterima' => array_map(fn ($v) => round($v['diterima'] / 1000, 2), array_values($K['ikut_bulan'])),
        ],
    ];
}
