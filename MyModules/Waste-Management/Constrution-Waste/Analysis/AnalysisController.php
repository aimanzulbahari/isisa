<?php
declare(strict_types=1);

/**
 * AnalysisController: the logic of "Analisis" (Analysis.php) and its data file.
 *
 * The user picks a range of months (dari, hingga). Only locked months are counted, unless
 * "Termasuk bulan belum dikunci" (semua=1) is ticked; the page says how many were left out.
 * Shows a summary in plain sentences (made from the figures, no AI), totals, shares by type and
 * source, the change from month to month, and the things to follow up.
 *
 * Data file (CSV, opens in Excel): /Waste-Management/Construction-Waste/Analysis/Csv with the same
 * choices, for MBSA roles only. Audit log: EXPORTED, auditable_type = cw_report.
 */

require_once dirname(__DIR__) . '/Shared/Figures.php';

/** Who may download the data file (cwActor keys): not McSynergy. */
const CW_CSV_ACTORS = ['PPKP', 'PPKPK', 'ADMIN'];

if (!function_exists('handleCwAnalysis')) {
    /** Quick ranges: key => [label, from, to], kept inside the months that exist. */
    function cwPresets(array $all): array
    {
        $months = array_keys($all);
        $first  = $months[0];
        $last   = (string) end($months);
        $data   = array_keys(cwWithData($all));
        $recent = (string) end($data);
        $year   = substr($last, 0, 4);
        $q      = intdiv((int) substr($last, 5, 2) - 1, 3) * 3 + 1;

        return [
            'terkini' => ['Bulan terkini', $recent, $recent],
            '3bulan'  => ['3 bulan terakhir', max($first, date('Y-m', strtotime($recent . '-01 -2 months'))), $recent],
            'suku'    => ['Suku tahun terkini', max($first, sprintf('%s-%02d', $year, $q)), $last],
            'tahun'   => ['Tahun ' . $year, max($first, $year . '-01'), $last],
        ];
    }

    /** @return array{dari:string,hingga:string,semua:bool} the choices in the URL */
    function cwAnalysisChoices(array $all): array
    {
        [, $from, $to] = cwPresets($all)['tahun'];
        $pick = static fn (string $key, string $default): string => is_string($_GET[$key] ?? null) && isset($all[$_GET[$key]]) ? $_GET[$key] : $default;

        return ['dari' => $pick('dari', $from), 'hingga' => $pick('hingga', $to), 'semua' => ($_GET['semua'] ?? '') === '1'];
    }

    /** A note when a month in the URL was replaced (no figures, or not a month); null when both were used. */
    function cwAnalysisNote(array $choices): ?string
    {
        $asked = [];
        foreach (['dari', 'hingga'] as $key) {
            $value = $_GET[$key] ?? null;
            if (is_string($value) && $value !== '' && $value !== $choices[$key]) {
                $asked[] = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) === 1 ? cwMonthName($value) : '"' . $value . '"';
            }
        }
        if ($asked === []) {
            return null;
        }

        return sprintf('Tiada angka bagi %s. Dipaparkan: %s hingga %s.', implode(' dan ', $asked), cwMonthName($choices['dari']), cwMonthName($choices['hingga']));
    }

    /** The months that are counted. @return list<array<string,mixed>> */
    function cwCounted(array $all, string $from, string $to, bool $withOpen): array
    {
        return array_values(array_filter(cwWithData($all), static fn (array $r): bool => $r['month'] >= $from && $r['month'] <= $to && ($withOpen || $r['step'] === 6)));
    }

    /** Plain sentences made from the figures. @return list<string> */
    function cwSentences(array $used, array $all, bool $withOpen): array
    {
        $tonnes  = cwTonnesOf($used);
        $trips   = cwInt(cwTripsOf($used));
        $n       = count($used);
        $first   = $used[0]['month'];
        $last    = $used[$n - 1]['month'];
        $types   = cwTotals($used, 'types');
        $sources = cwTotals($used, 'sources');
        arsort($types);
        $top = (string) array_key_first($types);

        $out = [$n === 1
            ? 'Pada ' . cwMonthName($first) . ', MRF menerima ' . cwTonnes($tonnes) . " tan sisa binaan dalam {$trips} trip."
            : 'Dari ' . cwMonthName($first) . ' hingga ' . cwMonthName($last) . ', MRF menerima ' . cwTonnes($tonnes) . " tan sisa binaan dalam {$trips} trip, purata " . number_format($tonnes / $n) . ' tan sebulan.'];
        $out[] = CwReport::TYPES[$top] . ' ialah ' . cwPercent($types[$top], $tonnes) . ' daripada berat. Sisa dari luar Shah Alam ialah ' . cwPercent($sources['LUAR'], array_sum($sources)) . '.';

        if ($n > 1) {
            $sorted = $used;
            usort($sorted, static fn (array $a, array $b): int => cwSum($b, 'types') <=> cwSum($a, 'types'));
            $low   = $sorted[$n - 1];
            $out[] = 'Bulan tertinggi ialah ' . cwMonthName($sorted[0]['month']) . ' (' . cwTonnes(cwSum($sorted[0], 'types')) . ' tan) dan terendah ' . cwMonthName($low['month']) . ' (' . cwTonnes(cwSum($low, 'types')) . ' tan).';
        }

        // The same number of months just before, only when every one of them is counted too
        $span   = ((int) substr($last, 0, 4) - (int) substr($first, 0, 4)) * 12 + (int) substr($last, 5, 2) - (int) substr($first, 5, 2) + 1;
        $prevTo = date('Y-m', strtotime($first . '-01 -1 month'));
        $prevFr = date('Y-m', strtotime($first . "-01 -{$span} months"));
        $prev   = cwCounted($all, $prevFr, $prevTo, $withOpen);
        $before = cwTonnesOf($prev);
        if ($n === $span && count($prev) === $span && $before > 0) {
            $out[] = 'Berbanding ' . cwMonthName($prevFr) . ($span > 1 ? ' hingga ' . cwMonthName($prevTo) : '') . ', berat ' . ($tonnes >= $before ? 'naik ' : 'turun ') . number_format(abs($tonnes / $before - 1) * 100) . '%.';
        } else {
            $out[] = 'Tiada data lengkap bagi tempoh sebelumnya untuk dibandingkan.';
        }

        return $out;
    }

    /** @return array<string,mixed> */
    function handleCwAnalysis(): array
    {
        requireAuth();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            cwHandleTry(routeUrl('waste-construction-analysis'));
        }

        $all     = CwReport::all();
        $choices = cwAnalysisChoices($all);
        ['dari' => $from, 'hingga' => $to, 'semua' => $withOpen] = $choices;
        $inRange = array_filter($all, static fn (array $r): bool => $r['month'] >= $from && $r['month'] <= $to);
        $used    = cwCounted($all, $from, $to, $withOpen);
        $have    = count(cwWithData($inRange));

        // Month to month; compared only when the row before is the calendar month before
        $trend = [];
        $max   = $used === [] ? 0.0 : max(array_map(static fn (array $r): float => (float) cwSum($r, 'types'), $used));
        foreach ($used as $i => $r) {
            $tonnes  = (float) cwSum($r, 'types');
            $before  = $i > 0 && CwReport::nextMonth($used[$i - 1]['month']) === $r['month'] ? (float) cwSum($used[$i - 1], 'types') : 0.0;
            $trend[] = ['r' => $r, 'tonnes' => $tonnes, 'bar' => $max > 0 ? round($tonnes / $max * 100, 1) : 0, 'change' => $before > 0 ? ($tonnes / $before - 1) * 100 : null];
        }
        $sources = cwTotals($used, 'sources');

        // Weight by area, only for the months sent with a trip file
        $areaMonths = [];
        foreach ($used as $r) {
            $areas = cwTripAreasOf($r);
            if ($areas !== null) {
                $areaMonths[] = ['r' => $r, 'areas' => array_column($areas['areas'], null, 'code'), 'kg' => $areas['kg'], 'panelTrips' => $areas['panelTrips']];
            }
        }

        return [
            'all'       => $all,
            'choices'   => $choices,
            'query'     => ['dari' => $from, 'hingga' => $to] + ($withOpen ? ['semua' => '1'] : []),
            'presets'   => cwPresets($all),
            'badRange'  => $from > $to,
            'monthNote' => cwAnalysisNote($choices),
            'used'      => $used,
            'left'      => $have - count($used),
            'noData'    => count($inRange) - $have,
            'sentences' => $used === [] ? [] : cwSentences($used, $all, $withOpen),
            'cards'     => $used === [] ? [] : [
                ['bi-signpost-split', cwInt(cwTripsOf($used)), 'Jumlah trip'],
                ['bi-truck', cwTonnes(cwTonnesOf($used)), 'Tan diterima'],
                ['bi-calendar3', number_format(cwTonnesOf($used) / count($used)), 'Purata tan sebulan'],
                ['bi-box-arrow-in-down-right', cwPercent($sources['LUAR'], array_sum($sources)), 'Dari luar Shah Alam'],
            ],
            'trend'     => $trend,
            'areaMonths' => $areaMonths,
            'issues'    => cwIssues($all, $inRange),
            'canCsv'    => in_array(cwActor()['key'], CW_CSV_ACTORS, true),
            'flash'     => pullFlash(),
        ];
    }

    /** Totals of the counted months by type or source. Trips only when every month has them. */
    function cwShareTable(array $used, string $key): string
    {
        $totals = cwTotals($used, $key);
        $sum    = round(array_sum($totals), 2);
        $trips  = array_fill_keys(array_keys($totals), 0);
        foreach ($used as $r) {
            foreach ($r[$key] as $code => [, $t]) {
                $trips[$code] = $trips[$code] === null || $t === null ? null : $trips[$code] + (int) $t;
            }
        }
        $html = '<div class="table-responsive" data-cw-label="' . e('Jadual mengikut ' . mb_strtolower(CW_BREAKDOWN_HEAD[$key])) . '"><table class="table table-isisa align-middle mb-0"><thead><tr><th scope="col">' . e(CW_BREAKDOWN_HEAD[$key]) . '</th><th scope="col" class="text-end">Trip</th><th scope="col" class="text-end">Berat (tan)</th><th scope="col" class="text-end">Bahagian</th></tr></thead><tbody class="tabular-nums">';
        foreach (cwBreakdown($key) as $code => $name) {
            $html .= '<tr><th scope="row" class="fw-normal">' . e($name) . '</th><td class="text-end">' . e(cwInt($trips[$code])) . '</td><td class="text-end">' . e(cwTonnes($totals[$code])) . '</td><td class="text-end">' . cwPercent($totals[$code], $sum) . '</td></tr>';
        }

        return $html . '</tbody><tfoot><tr class="fw-semibold tabular-nums"><td>Jumlah</td><td class="text-end">' . e(cwInt(cwTripsOf($used))) . '</td><td class="text-end">' . e(cwTonnes($sum)) . '</td><td></td></tr></tfoot></table></div>';
    }

    /** Send the counted months as a CSV file. */
    function cwAnalysisCsv(): never
    {
        requireAuth();
        if (!in_array(cwActor()['key'], CW_CSV_ACTORS, true)) {
            respondError(403, 'Fail data hanya untuk kegunaan dalaman MBSA.');
        }
        $all     = CwReport::all();
        $choices = cwAnalysisChoices($all);
        $note    = cwAnalysisNote($choices);
        if ($note !== null) {
            respondError(400, $note); // no file for months that were not asked for
        }
        $used    = cwCounted($all, $choices['dari'], $choices['hingga'], $choices['semua']);
        audit('EXPORTED', 'cw_report', 0, null, ['report' => 'analysis'] + $choices);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sisa-binaan-' . $choices['dari'] . '-' . $choices['hingga'] . '.csv"');
        header('Cache-Control: max-age=0');

        $tan  = static fn (string $name): string => $name . ' (tan)';
        $num  = static fn (?float $v): string => number_format((float) $v, 2, '.', '');
        $cell = static fn (array $v): string => $num((float) $v[0]);
        $f    = fopen('php://output', 'wb');
        fwrite($f, "\xEF\xBB\xBF");   // so Excel reads the file as UTF-8
        fputcsv($f, ['Bulan', 'Status', 'Trip', ...array_map($tan, array_values(CwReport::TYPES)), 'Jumlah ikut jenis (tan)', ...array_map($tan, array_values(CwReport::SOURCES)), 'Jumlah ikut sumber (tan)'], ',', '"', '');
        foreach ($used as $r) {
            fputcsv($f, [$r['month'], cwStatus($r)['name'], $r['trips'], ...array_map($cell, array_values($r['types'])), $num(cwSum($r, 'types')), ...array_map($cell, array_values($r['sources'])), $num(cwSum($r, 'sources'))], ',', '"', '');
        }
        fclose($f);
        exit;
    }
}
