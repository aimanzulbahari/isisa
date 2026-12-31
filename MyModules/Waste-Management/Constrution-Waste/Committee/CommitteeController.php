<?php
declare(strict_types=1);

/**
 * CommitteeController: the logic of "Laporan Jawatankuasa" (Committee.php) and its PDF.
 *
 * The same two sections as the paper for the Jawatankuasa Kebersihan & Pengindahan Bandar:
 *   J: waste received by type, K: by source. Each has a chart, the month and the year so far.
 *   K also shows the weight by area when the month has McSynergy's trip file.
 *   L: PPKP's summary of the month (CwSummary.php).
 * A report that contains a month that is not locked, or a month without PPKP's summary, is a draft.
 *
 * PDF: /Waste-Management/Construction-Waste/Committee/Pdf?bulan=2026-10 (see routes/web.php)
 * Template: src/templates/Reporting-Template/Construction-Waste/Construction-Waste.php
 * Audit log (table: audits, auditable_type = cw_report): PRINTED.
 */

require_once dirname(__DIR__) . '/Shared/Figures.php';

const CW_SAMPLE_NOTE = 'DATA CONTOH: semua angka dalam laporan ini ialah rekaan, bukan data sebenar.';

if (!function_exists('handleCwCommittee')) {
    /** @return array<string,mixed> */
    function cwCommitteeReport(string $month, array $all): array
    {
        $year     = substr($month, 0, 4);
        $name     = cwMonthName($month);
        $used     = array_values(cwYearToMonth($all, $month));
        $sections = [];
        foreach ([
            'types'   => ['J', 'Laporan pelupusan sisa binaan (tan metrik) di Pusat Ekonomi Kitaran Seksyen U1 bagi bulan ' . $name, 'Berat diterima sebulan mengikut jenis sisa, ' . $year],
            'sources' => ['K', 'Laporan sumber penerimaan sisa binaan di Pusat Ekonomi Kitaran Seksyen U1 bagi bulan ' . $name, 'Berat diterima sebulan mengikut sumber sisa, ' . $year],
        ] as $key => [$letter, $title, $chartTitle]) {
            $sections[] = ['key' => $key, 'letter' => $letter, 'title' => $title, 'chartTitle' => $chartTitle, 'chart' => cwChartData($all, $year, $key, $month)];
        }

        return [
            'month'    => $month,
            'name'     => $name,
            'year'     => $year,
            'record'   => $all[$month],
            'all'      => $all,
            'open'     => array_map(static fn (array $r): string => cwMonthName($r['month']) . ' (' . cwStatus($r)['name'] . ')', array_values(array_filter($used, static fn (array $r): bool => $r['step'] !== 6))),
            'amended'  => array_map(static fn (array $r): string => cwMonthName($r['month']), array_values(array_filter($used, static fn (array $r): bool => $r['amended']))),
            'sections' => $sections,
            'areas'    => cwTripAreasOf($all[$month]),
            'summary'  => cwSummaryOf($all[$month]),
            // A month sent through the system needs PPKP's summary before it goes to the committee
            'noSummary' => cwSummaryOf($all[$month]) === null && !$all[$month]['imported'],
        ];
    }

    /** @return array<string,mixed> */
    function handleCwCommittee(): array
    {
        requireAuth();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            cwHandleTry(routeUrl('waste-construction-committee'));
        }
        $all   = CwReport::all();
        $month = cwPickMonth($_GET['bulan'] ?? null, $all);

        return ['report' => cwCommitteeReport($month, $all), 'options' => cwMonthOptions($all), 'monthNote' => cwMonthNote($_GET['bulan'] ?? null, $month), 'flash' => pullFlash()];
    }

    /** The chart as a plain SVG, because a PDF has no JavaScript. */
    function cwChartSvg(array $chart): string
    {
        [$w, $h, $left, $top, $bottom] = [680, 190, 48, 10, 24];
        $plotW = $w - $left - 6;
        $plotH = $h - $top - $bottom;
        $n     = static fn (float $v): string => number_format($v, 1, '.', '');
        $sums  = [];
        foreach (array_keys($chart['labels']) as $i) {
            $sums[] = array_sum(array_map(static fn (array $s): float => (float) $s['data'][$i], $chart['series']));
        }
        $step = max($sums) > 1500 ? 500 : 250;   // one grid line for each step
        $grid = max(2, (int) ceil(max($sums) / $step));
        $max  = $step * $grid;
        $y    = static fn (float $v): float => $top + $plotH - $v / $max * $plotH;
        $text = static fn (float $x, float $at, string $t, string $anchor): string => '<text x="' . $n($x) . '" y="' . $n($at) . '" font-family="Arial" font-size="10" fill="#5c6b60" text-anchor="' . $anchor . '">' . e($t) . '</text>';

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
        for ($i = 0; $i <= $grid; $i++) {
            $v    = $step * $i;
            $svg .= '<line x1="' . $left . '" x2="' . ($w - 6) . '" y1="' . $n($y($v)) . '" y2="' . $n($y($v)) . '" stroke="#dfe6dc" stroke-width="0.7"/>' . $text($left - 6, $y($v) + 3.5, number_format($v), 'end');
        }
        $band = $plotW / 12;
        foreach ($chart['labels'] as $i => $label) {
            $x    = $left + $band * $i + $band / 2;
            $from = 0.0;
            foreach ($chart['series'] as $s) {
                $val = (float) $s['data'][$i];
                if ($val > 0) {
                    $svg .= '<rect x="' . $n($x - 14) . '" y="' . $n($y($from + $val)) . '" width="28" height="' . $n($val / $max * $plotH) . '" fill="' . $s['colour'] . '" stroke="#ffffff" stroke-width="0.8"/>';
                    $from += $val;
                }
            }
            $svg .= $text($x, $h - 8, $label, 'middle');
        }

        return $svg . '</svg>';
    }

    /** Show the PDF in the browser tab. */
    function cwCommitteePdf(): never
    {
        requireAuth();
        $all   = CwReport::all();
        $month = cwPickMonth($_GET['bulan'] ?? null, $all);
        $logo  = PUBLIC_PATH . '/favicon/favicon.svg';   // the MBSA emblem, as in MyModules/Print
        $html  = renderTemplate('Reporting-Template/Construction-Waste/Construction-Waste.php', [
            'report' => cwCommitteeReport($month, $all),
            'logo'   => is_file($logo) ? $logo : null,
        ]);
        audit('PRINTED', 'cw_report', 0, null, ['report' => 'committee', 'month' => $month]);

        // mPDF raises harmless PHP warnings. Our error handler would turn them into a crash,
        // so only real errors are reported while the PDF is being made (as in PrintController.php).
        $level = error_reporting(E_ERROR | E_PARSE);
        try {
            generatePdf($html, 'laporan-jawatankuasa-sisa-binaan-' . $month . '.pdf', 'inline', ['format' => 'A4']);
        } finally {
            error_reporting($level);
        }
        exit;
    }
}
