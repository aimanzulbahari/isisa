<?php
declare(strict_types=1);

/**
 * OverviewController: the logic of "Ringkasan" (Overview.php), the first page of Sisa Binaan.
 *
 * Shows the two latest monthly reports with their status, what the user has to do now, the
 * number of things to follow up, the figures of one month (choice in the URL: bulan), its weight
 * by area when it has a trip file, PPKP's summary for the committee, and the year's chart.
 */

require_once dirname(__DIR__) . '/Shared/Figures.php';

if (!function_exists('handleCwOverview')) {
    /** @return array<string,mixed> */
    function handleCwOverview(): array
    {
        requireAuth();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            cwHandleTry(routeUrl('waste-construction-overview'));
        }

        $all    = CwReport::all();
        $actor  = cwActor();
        $month  = cwPickMonth($_GET['bulan'] ?? null, $all);
        $r      = $all[$month];
        $year   = substr($month, 0, 4);
        $issues = cwIssues($all, $all);

        // What this user can do now. Reopening a locked month is not a task, so locked months are left out.
        $todo = array_values(array_filter($all, static fn (array $x): bool => $x['step'] < 6 && cwMayAct($x, $actor)));

        $types   = (float) cwSum($r, 'types');
        $sources = (float) cwSum($r, 'sources');
        $inside  = (float) $r['sources']['PANEL'][0] + (float) $r['sources']['SA'][0];
        $soFar   = cwYearToMonth($all, $month);
        $share   = static fn (array $v, float $whole): string => cwPercent((float) $v[0], $whole) . ' daripada berat' . ($v[1] === null ? '' : ', ' . cwInt($v[1]) . ' trip');

        return [
            'all'     => $all,
            'month'   => $month,
            'monthNote' => cwMonthNote($_GET['bulan'] ?? null, $month),
            'r'       => $r,
            'year'    => $year,
            'options' => cwMonthOptions($all),
            'latest'  => array_slice(array_reverse($all), 0, 2),
            'todo'    => $todo,
            'actor'   => $actor,
            'issues'  => count($issues),
            'urgent'  => count(array_filter($issues, static fn (array $i): bool => $i['priority'] === 1)),
            // [icon, value, label, small line]
            'cards'   => [
                ['bi-signpost-split', cwInt($r['trips']), 'Jumlah trip', cwInt(cwTripsOf($soFar)) . " trip terkumpul {$year}"],
                ['bi-truck', cwTonnes($types), 'Tan diterima', cwTonnes(cwTonnesOf($soFar)) . " tan terkumpul {$year}"],
                ['bi-geo-alt', cwTonnes($inside), 'Tan dari Shah Alam', 'Termasuk Panel MBSA ' . cwTonnes((float) $r['sources']['PANEL'][0]) . ' tan'],
                ['bi-box-arrow-in-down-right', cwTonnes((float) $r['sources']['LUAR'][0]), 'Tan dari luar Shah Alam', $share($r['sources']['LUAR'], $sources)],
                ['bi-bricks', cwTonnes((float) $r['types']['PNP'][0]), 'Tan sisa P&P', $share($r['types']['PNP'], $types)],
                ['bi-tree', cwTonnes((float) $r['types']['KAYU'][0]), 'Tan sisa kayu', $share($r['types']['KAYU'], $types)],
            ],
            'areas'   => cwTripAreasOf($r),
            'summary' => cwSummaryOf($r),
            'chart'   => cwChartData($all, $year, 'types'),
            'flash'   => pullFlash(),
        ];
    }
}
