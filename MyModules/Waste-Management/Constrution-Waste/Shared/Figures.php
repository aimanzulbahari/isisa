<?php
declare(strict_types=1);

/**
 * Figures: the figure tables and the chart of the Sisa Binaan pages, as HTML.
 * Used by the month page, Ringkasan, Laporan Jawatankuasa and its PDF, so all show the same thing.
 */

require_once dirname(__DIR__) . '/CwSummary.php';

const CW_BREAKDOWN_HEAD = ['types' => 'Jenis sisa', 'sources' => 'Sumber sisa'];

if (!function_exists('cwMonthTable')) {
    /** Weight by area from the trip file (see cwTripAreasOf), biggest first. Unstated area last. */
    function cwAreaTable(array $areas): string
    {
        $rows = $areas['areas'];
        usort($rows, static fn (array $a, array $b): int => [$a['code'] === 'TD', -$a['kg']] <=> [$b['code'] === 'TD', -$b['kg']]);
        $html  = '<div class="table-responsive" data-cw-label="Jadual mengikut kawasan"><table class="table table-isisa align-middle mb-0"><thead><tr><th scope="col">Kawasan</th>'
            . '<th scope="col" class="text-end">Trip</th><th scope="col" class="text-end">Berat (tan)</th><th scope="col" class="text-end">Bahagian</th></tr></thead><tbody class="tabular-nums">';
        $trips = 0;
        foreach ($rows as $a) {
            $trips += $a['trips'];
            $html  .= '<tr><th scope="row" class="fw-normal">' . e($a['name']) . ($a['inside'] ? ' (panel dan bukan panel)' : '') . '</th><td class="text-end">' . e(cwInt($a['trips'])) . '</td>'
                . '<td class="text-end">' . e(cwTonnes($a['kg'] / 1000)) . '</td><td class="text-end">' . cwPercent((float) $a['kg'], (float) $areas['kg']) . '</td></tr>';
        }

        return $html . '</tbody><tfoot><tr class="fw-semibold tabular-nums"><td>Jumlah</td><td class="text-end">' . e(cwInt($trips)) . '</td><td class="text-end">' . e(cwTonnes($areas['kg'] / 1000)) . '</td><td></td></tr></tfoot></table></div>';
    }

    /** PPKP's summary (see CwSummary.php): main points, then issues and proposed actions when written. */
    function cwSummaryHtml(array $s, string $headTag = 'h4', string $headClass = 'small fw-semibold mb-1', string $textClass = 'small mb-3'): string
    {
        $html = '';
        foreach (['text' => 'Perkara Utama', 'issues' => 'Isu dan Pemerhatian', 'actions' => 'Cadangan Tindakan'] as $key => $label) {
            if (($s[$key] ?? '') === '') {
                continue;
            }
            $html .= '<' . $headTag . ' class="' . e($headClass) . '">' . e($label) . '</' . $headTag . '>'
                . '<p class="' . e($textClass) . '">' . nl2br(e($s[$key])) . '</p>';
        }

        return $html;
    }


    /**
     * One month by type or source: trips, tonnes, share and the year so far.
     * When a figure was corrected, McSynergy's original is shown under the name.
     */
    function cwMonthTable(array $r, array $all, string $key): string
    {
        $total = (float) cwSum($r, $key);
        $cum   = cwTotals(cwYearToMonth($all, $r['month']), $key);
        $html  = '<div class="table-responsive" data-cw-label="' . e('Jadual mengikut ' . mb_strtolower(CW_BREAKDOWN_HEAD[$key])) . '"><table class="table table-isisa align-middle mb-0"><thead><tr><th scope="col">' . e(CW_BREAKDOWN_HEAD[$key]) . '</th>'
            . '<th scope="col" class="text-end">Trip</th><th scope="col" class="text-end">Berat (tan)</th><th scope="col" class="text-end">Bahagian</th>'
            . '<th scope="col" class="text-end">Terkumpul ' . e(substr($r['month'], 0, 4)) . ' (tan)</th></tr></thead><tbody class="tabular-nums">';
        foreach (cwBreakdown($key) as $code => $name) {
            [$w, $t] = $r[$key][$code];
            $orig = $r['original'][$key][$code] ?? null;
            $was  = '';
            if ($orig !== null && (abs((float) $orig[0] - (float) $w) >= CW_TOL || $orig[1] !== $t)) {
                $was = '<div class="small text-muted">asal: ' . e(cwInt($orig[1])) . ' trip, ' . e(cwTonnes((float) $orig[0])) . ' tan</div>';
            }
            $html .= '<tr><th scope="row" class="fw-normal">' . e($name) . $was . '</th><td class="text-end">' . e(cwInt($t)) . '</td><td class="text-end">' . e(cwTonnes((float) $w)) . '</td>'
                . '<td class="text-end">' . cwPercent((float) $w, $total) . '</td><td class="text-end">' . e(cwTonnes($cum[$code])) . '</td></tr>';
        }

        return $html . '</tbody><tfoot><tr class="fw-semibold tabular-nums"><td>Jumlah</td><td class="text-end">' . e(cwInt(cwTripSum($r, $key) ?? $r['trips'])) . '</td><td class="text-end">' . e(cwTonnes($total))
            . '</td><td></td><td class="text-end">' . e(cwTonnes(round(array_sum($cum), 2))) . '</td></tr></tfoot></table></div>';
    }

    /** A whole year, one row per month, by type or source. Months after $upto and months without a report stay empty. */
    function cwYearTable(array $all, string $year, string $key, string $upto = '9999-12', bool $links = true): string
    {
        $list  = cwBreakdown($key);
        $html  = '<div class="table-responsive" data-cw-label="' . e(isset(CW_BREAKDOWN_HEAD[$key]) ? 'Jadual bulanan mengikut ' . mb_strtolower(CW_BREAKDOWN_HEAD[$key]) : 'Jadual bulanan') . '"><table class="table table-isisa align-middle mb-0 cw-year-table"><thead><tr><th scope="col">Bulan</th><th scope="col" class="text-end">Trip</th>';
        foreach ($list as $name) {
            $html .= '<th scope="col" class="text-end">' . e($name) . ' (tan)</th>';
        }
        $html .= '<th scope="col" class="text-end">Jumlah (tan)</th></tr></thead><tbody class="tabular-nums">';

        $used = [];
        for ($m = 1; $m <= 12; $m++) {
            $ym = sprintf('%s-%02d', $year, $m);
            $r  = $all[$ym] ?? null;
            if ($r === null || $ym > $upto || !cwHasData($r)) {
                $html .= '<tr><th scope="row" class="fw-normal text-muted">' . e(CW_MONTHS[$m - 1]) . '</th>' . str_repeat('<td class="text-end text-muted">—</td>', count($list) + 2) . '</tr>';
                continue;
            }
            $used[] = $r;
            $label  = $links ? '<a href="' . e(routeUrl('waste-construction-report-view', ['bulan' => $ym])) . '">' . e(CW_MONTHS[$m - 1]) . '</a>' : e(CW_MONTHS[$m - 1]);
            $html  .= '<tr><th scope="row" class="fw-normal">' . $label . ($r['step'] !== 6 ? ' *' : '') . ($r['amended'] ? ' <span class="small text-muted">(dipinda)</span>' : '') . '</th><td class="text-end">' . e(cwInt($r['trips'])) . '</td>';
            foreach (array_keys($list) as $code) {
                $html .= '<td class="text-end">' . e(cwTonnes((float) $r[$key][$code][0])) . '</td>';
            }
            $html .= '<td class="text-end">' . e(cwTonnes(cwSum($r, $key))) . '</td></tr>';
        }

        $html .= '</tbody><tfoot><tr class="fw-semibold tabular-nums"><td>Jumlah</td><td class="text-end">' . e(cwInt(cwTripsOf($used))) . '</td>';
        foreach (cwTotals($used, $key) as $t) {
            $html .= '<td class="text-end">' . e(cwTonnes($t)) . '</td>';
        }

        return $html . '<td class="text-end">' . e(cwTonnes(cwTonnesOf($used, $key))) . '</td></tr></tfoot></table></div>';
    }

    /** The stacked bar chart of a year (drawn by charts/cw-stacked-bar.js). Always put cwYearTable() near it. */
    function cwChart(array $chart, string $label): string
    {
        $json = json_encode($chart, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return '<div class="position-relative cw-chart-box"><canvas role="img" aria-label="' . e($label) . '. Angka penuh ada dalam jadual." data-cw-chart="' . e($json) . '"></canvas></div>'
            . (in_array(false, $chart['locked'], true) ? '<p class="small text-muted mt-2 mb-0">* Belum dikunci; angka mungkin berubah.</p>' : '');
    }

    /** The follow-up list (cwIssues) as a table. */
    function cwIssueTable(array $issues): string
    {
        if ($issues === []) {
            return '<p class="small text-muted mb-0">Tiada perkara yang perlu disusuli.</p>';
        }
        $html = '<div class="table-responsive" data-cw-label="Jadual isu dan tindakan"><table class="table table-isisa align-middle mb-0"><thead><tr><th scope="col">Keutamaan</th><th scope="col" class="cw-col-issue">Perkara</th><th scope="col">Tindakan oleh</th></tr></thead><tbody>';
        foreach ($issues as $i) {
            [$label, $badge] = CW_PRIORITY[$i['priority']];
            $html .= '<tr><td><span class="badge-status badge-status-' . $badge . '">' . $label . '</span></td><td><a href="' . e($i['url']) . '">' . e($i['text']) . '</a></td><td class="text-nowrap">' . e($i['who']) . '</td></tr>';
        }

        return $html . '</tbody></table></div>';
    }
}
