<?php
declare(strict_types=1);

/**
 * CwAnalysis: numbers worked out from many months, shared by Ringkasan, Rekonsiliasi, Laporan
 * Jawatankuasa, Analisis and the month page. No HTML here (see Shared/Figures.php).
 */

require_once __DIR__ . '/CwRules.php';

/** A report still in review this many days after it was sent is listed for follow-up (MY CHOICE, to confirm). */
const CW_REVIEW_DAYS = 14;

/** priority => [label, badge] */
const CW_PRIORITY = [1 => ['Tinggi', 'danger'], 2 => ['Sederhana', 'warning'], 3 => ['Rendah', 'neutral']];

/**
 * Chart colours in the order of the types / sources. Each is at least 3:1 against white (WCAG 1.4.11) and
 * the three stay apart for colour-blind readers (smallest OKLab difference 23 under protan, deutan and tritan
 * simulation). Used by the page chart (cw-stacked-bar.js) and the committee PDF (cwChartSvg).
 */
const CW_COLOURS = ['#0d6cf2', '#df7920', '#124937'];

if (!function_exists('cwWithData')) {
    /** The months that have figures. @return array<string,array<string,mixed>> */
    function cwWithData(array $all): array
    {
        return array_filter($all, 'cwHasData');
    }

    /** The list for a breakdown: 'types' or 'sources'. @return array<string,string> */
    function cwBreakdown(string $key): array
    {
        return $key === 'types' ? CwReport::TYPES : CwReport::SOURCES;
    }

    function cwDays(string $from, string $to): int
    {
        return (int) round((strtotime(substr($to, 0, 10)) - strtotime(substr($from, 0, 10))) / 86400);
    }

    /** "+3.00", "-0.28" or "0.00". */
    function cwSigned(float $n): string
    {
        $n = round($n, 2);

        return abs($n) < CW_TOL ? '0.00' : ($n > 0 ? '+' : '') . number_format($n, 2);
    }

    function cwPercent(float $part, float $whole): string
    {
        // One decimal place (user's decision, 30 Dec 2026): whole numbers made a column add up to 101%
        return $whole > 0 ? number_format($part / $whole * 100, 1) . '%' : '—';
    }

    /** The month from the URL when it has figures, else the latest month that has. */
    function cwPickMonth(mixed $input, array $all): string
    {
        $have = array_keys(cwWithData($all));

        return is_string($input) && in_array($input, $have, true) ? $input : (string) end($have);
    }

    /** A note when the month asked for is not the one shown (no figures yet, or not a month); null when it is. */
    function cwMonthNote(mixed $input, string $month): ?string
    {
        if (!is_string($input) || $input === '' || $input === $month) {
            return null;
        }

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $input) === 1
            ? sprintf('Tiada angka bagi %s lagi. Dipaparkan: %s.', cwMonthName($input), cwMonthName($month))
            : sprintf('Bulan tidak dikenali. Dipaparkan: %s.', cwMonthName($month));
    }

    /** Months with figures for a select, newest first. @return array<string,string> */
    function cwMonthOptions(array $all): array
    {
        $out = [];
        foreach (array_reverse(array_keys(cwWithData($all))) as $ym) {
            $out[$ym] = cwMonthName($ym);
        }

        return $out;
    }

    /** Months of the year of $month, from January up to $month, that have figures. */
    function cwYearToMonth(array $all, string $month): array
    {
        return array_filter(cwWithData($all), static fn (array $r): bool => substr($r['month'], 0, 4) === substr($month, 0, 4) && $r['month'] <= $month);
    }

    /** Total tonnes of some months, by type or source: code => tonnes. @return array<string,float> */
    function cwTotals(array $months, string $key): array
    {
        $out = array_fill_keys(array_keys(cwBreakdown($key)), 0.0);
        foreach ($months as $r) {
            foreach ($r[$key] as $code => [$tonnes]) {
                $out[$code] += (float) $tonnes;
            }
        }

        return array_map(static fn (float $t): float => round($t, 2), $out);
    }

    function cwTonnesOf(array $months, string $key = 'types'): float
    {
        return round(array_sum(array_map(static fn (array $r): float => (float) cwSum($r, $key), $months)), 2);
    }

    function cwTripsOf(array $months): int
    {
        return (int) array_sum(array_column($months, 'trips'));
    }

    /**
     * Data of a stacked bar chart, January to December of one year (see charts/cw-stacked-bar.js).
     * Months after $upto are left empty (the committee report of a month stops at that month).
     */
    function cwChartData(array $all, string $year, string $key, string $upto = '9999-12'): array
    {
        $chart = ['labels' => [], 'names' => [], 'urls' => [], 'locked' => [], 'series' => []];
        foreach (array_values(cwBreakdown($key)) as $i => $name) {
            $chart['series'][$i] = ['name' => $name, 'colour' => CW_COLOURS[$i], 'data' => []];
        }
        for ($m = 1; $m <= 12; $m++) {
            $ym  = sprintf('%s-%02d', $year, $m);
            $r   = $all[$ym] ?? null;
            $has = $r !== null && $ym <= $upto && cwHasData($r);
            $chart['labels'][] = CW_MONTHS_SHORT[$m - 1] . ($has && $r['step'] !== 6 ? '*' : '');
            $chart['names'][]  = cwMonthName($ym);
            $chart['urls'][]   = $has ? routeUrl('waste-construction-report-view', ['bulan' => $ym]) : null;
            $chart['locked'][] = !$has || $r['step'] === 6;
            foreach (array_keys(cwBreakdown($key)) as $i => $code) {
                $chart['series'][$i]['data'][] = $has ? (float) $r[$key][$code][0] : null;
            }
        }

        return $chart;
    }

    /**
     * Things to follow up in some months, most urgent first.
     *
     * @param array $all every month (the trend needs the earlier ones), $list the months to look at
     * @return list<array{priority:int,text:string,who:string,url:string}>
     */
    function cwIssues(array $all, array $list): array
    {
        $today = date('Y-m-d');
        $out   = [];
        $noTrips = [];
        foreach ($list as $r) {
            $name = cwMonthName($r['month']);
            $url  = routeUrl('waste-construction-report-view', ['bulan' => $r['month']]);
            $add  = static function (int $priority, string $text, string $who) use (&$out, $name, $url): void {
                $out[] = ['priority' => $priority, 'text' => $name . ': ' . $text, 'who' => $who, 'url' => $url];
            };

            if ($r['step'] === 0 && $r['returned']) {
                $add(1, 'dikembalikan untuk pembetulan', CwReport::OPERATOR);
            } elseif (cwOverdue($r)) {
                $add(1, 'laporan belum dihantar, tarikh akhir ' . cwDate(cwDue($r['month'])), CwReport::OPERATOR);
            }
            if (!cwHasData($r)) {
                continue;
            }

            $who   = $r['step'] === 6 ? 'PPKP Kanan' : CW_STEPS[$r['step']][1];
            $types = (float) cwSum($r, 'types');
            $diff  = round($types - (float) cwSum($r, 'sources'), 2);
            if (abs($diff) >= CW_TOL) {
                $add(1, 'berat ikut jenis dan ikut sumber berbeza ' . cwSigned($diff) . ' tan', $who);
            }
            $material = cwMaterialSum($r);
            if ($material !== null && abs($material - $types) >= CW_TOL) {
                $add(1, 'bahan keluar dari MRF berbeza ' . cwSigned($material - $types) . ' tan daripada berat diterima' . ($r['materials_example'] ? ' (angka contoh)' : ''), $who);
            }
            if (cwLate($r)) {
                $add(2, 'laporan dihantar lewat ' . cwDays(cwDue($r['month']), $r['submitted_at']) . ' hari', CwReport::OPERATOR);
            }
            if ($r['step'] === 5 && $r['verified']) {
                $add(2, 'sudah disahkan tetapi belum dikunci', 'PPKP Kanan');
            } elseif ($r['step'] < 6 && $r['submitted_at'] !== null && cwDays($r['submitted_at'], $today) > CW_REVIEW_DAYS) {
                $add(2, 'dalam semakan selama ' . cwDays($r['submitted_at'], $today) . ' hari', $who);
            }
            foreach (cwReconChecks($r, $all) as $c) {
                if ($c['code'] === 'TREND' && $c['ok'] === 'note') {
                    $add(3, 'berat jauh berbeza daripada bulan biasa', $who);
                }
            }
            if (cwTripSum($r, 'types') === null || cwTripSum($r, 'sources') === null) {
                $noTrips[] = $r;
            }
        }

        // Months without trips by type and source are one line, not one line each
        if ($noTrips !== []) {
            $first = $noTrips[0]['month'];
            $last  = end($noTrips)['month'];
            $one   = count($noTrips) === 1;
            $out[] = ['priority' => 3, 'who' => CwReport::OPERATOR,
                'text' => ($one ? cwMonthName($first) : cwMonthName($first) . ' hingga ' . cwMonthName($last) . ' (' . count($noTrips) . ' bulan)') . ': tiada bilangan trip ikut jenis dan sumber',
                'url'  => $one ? routeUrl('waste-construction-report-view', ['bulan' => $first]) : routeUrl('waste-construction-report')];
        }
        usort($out, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        return $out;
    }
}
