<?php
declare(strict_types=1);

/**
 * ReconciliationController: the logic of "Rekonsiliasi" (Reconciliation.php).
 *
 * Compares the figures of every month of one year (choice in the URL: tahun):
 *   - tonnes by waste type against tonnes by source
 *   - tonnes that left the MRF (when given) against tonnes received
 *   - the totals the system adds up against the totals printed in the committee paper
 * Nothing is changed here; a month is corrected on its own page.
 */

require_once dirname(__DIR__) . '/Shared/Figures.php';

if (!function_exists('handleCwReconciliation')) {
    /** Totals as printed in the committee paper against the records. @return list<array{ok:bool,name:string,text:string}> */
    function cwPrintedChecks(array $all, array $printed): array
    {
        $months  = cwYearToMonth($all, $printed['month']);
        $trips   = cwTripsOf($months);
        $out     = [];
        foreach (['types', 'sources'] as $key) {
            $p      = $printed[$key];
            $tonnes = cwTonnesOf($months, $key);
            $gap    = $p['trips'] - $trips;
            $okW    = abs($tonnes - $p['tonnes']) < CW_TOL;
            $out[]  = ['ok' => $gap === 0, 'name' => $p['name'] . ', jumlah trip',
                'text' => 'Dicetak ' . cwInt($p['trips']) . '; jumlah rekod ' . cwInt($trips) . ($gap === 0 ? '.' : ' (beza ' . ($gap > 0 ? '+' : '') . cwInt($gap) . ').')];
            $out[]  = ['ok' => $okW, 'name' => $p['name'] . ', jumlah berat',
                'text' => 'Dicetak ' . cwTonnes($p['tonnes']) . ' tan; jumlah rekod ' . cwTonnes($tonnes) . ' tan' . ($okW ? '.' : ' (beza ' . cwSigned($p['tonnes'] - $tonnes) . ' tan).')];
        }

        return $out;
    }

    /** @return array<string,mixed> */
    function handleCwReconciliation(): array
    {
        requireAuth();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            cwHandleTry(routeUrl('waste-construction-reconciliation'));
        }

        $all   = CwReport::all();
        $have  = cwWithData($all);
        $years = array_values(array_unique(array_map(static fn (string $ym): string => substr($ym, 0, 4), array_keys($have))));
        $year  = is_string($_GET['tahun'] ?? null) && in_array($_GET['tahun'], $years, true) ? $_GET['tahun'] : (string) end($years);

        $rows = [];
        foreach ($have as $r) {
            if (substr($r['month'], 0, 4) !== $year) {
                continue;
            }
            $types   = (float) cwSum($r, 'types');
            $sources = (float) cwSum($r, 'sources');
            $left    = cwMaterialSum($r);
            $diff    = round($types - $sources, 2);
            $gap     = $left === null ? null : round($left - $types, 2);
            $rows[]  = [
                'r' => $r, 'types' => $types, 'sources' => $sources, 'diff' => $diff, 'materials' => $left, 'materials_diff' => $gap,
                'bad' => abs($diff) >= CW_TOL || ($gap !== null && abs($gap) >= CW_TOL),
            ];
        }
        $months  = array_column($rows, 'r');
        $diff    = round(cwTonnesOf($months, 'types') - cwTonnesOf($months, 'sources'), 2);
        $paper   = CwReport::printedPaper();   // only the sample data has one
        $printed = $paper !== null && substr($paper['month'], 0, 4) === $year ? cwPrintedChecks($all, $paper) : [];

        return [
            'years'   => $years,
            'year'    => $year,
            'rows'    => $rows,
            'bad'     => count(array_filter($rows, static fn (array $x): bool => $x['bad'])),
            'total'   => ['trips' => cwTripsOf($months), 'types' => cwTonnesOf($months, 'types'), 'sources' => cwTonnesOf($months, 'sources'), 'diff' => $diff],
            // Some months differ but the year does not: the differences cancel each other
            'cancels' => abs($diff) < CW_TOL && array_filter($rows, static fn (array $x): bool => abs($x['diff']) >= CW_TOL) !== [],
            'example' => array_filter($months, static fn (array $r): bool => $r['materials_example']) !== [],
            'printed' => $printed,
            'paperMonth' => $paper['month'] ?? null,
            'wrong'   => count(array_filter($printed, static fn (array $c): bool => !$c['ok'])),
            'flash'   => pullFlash(),
        ];
    }
}
