<?php
declare(strict_types=1);

/**
 * CwSummary: PPKP's summary of McSynergy's monthly report, written for the Jawatankuasa
 * Kebersihan & Pengindahan Bandar meeting ("data cerapan", JKAKS 17 Dec 2026).
 *
 * PPKP writes it in step 2, before recording the report; PPKP Kanan may edit it in step 3. It goes
 * into the committee report as section L. The record keeps it in 'summary':
 *   ['text' => main points, 'issues' => issues seen, 'actions' => proposed actions,
 *    'by' => who wrote it, 'at' => when, 'edits' => times edited after the first save,
 *    'edited_by', 'edited_at' => the last edit, when there was one]
 *
 * The system offers a first draft made from the month's figures, so PPKP edits rather than types.
 * No HTML here.
 */

require_once __DIR__ . '/CwAnalysis.php';
require_once __DIR__ . '/CwTrips.php';

const CW_SUMMARY_MIN      = 40;     // main points, characters
const CW_SUMMARY_MAX      = 2000;
const CW_SUMMARY_PART_MAX = 1500;   // issues and proposed actions, each

/** The sources as they read inside a sentence. */
const CW_SUMMARY_SOURCES = ['PANEL' => 'Panel MBSA', 'SA' => 'bukan panel dalam Shah Alam', 'LUAR' => 'luar Shah Alam'];

if (!function_exists('cwSummaryDraft')) {
    /** The summary of a record, or null when none was written (older records have none). @return array<string,mixed>|null */
    function cwSummaryOf(array $r): ?array
    {
        $s = $r['summary'] ?? null;

        return is_array($s) && ($s['text'] ?? '') !== '' ? $s : null;
    }

    /**
     * Totals by area of a month with a trip file, biggest first, or null when the month has none.
     *
     * @return array{areas:list<array{code:string,name:string,inside:bool,trips:int,kg:int}>,kg:int,panelTrips:int}|null
     */
    function cwTripAreasOf(array $r): ?array
    {
        if (($r['trip_file'] ?? null) === null) {
            return null;
        }
        $trips = CwSampleData::trips($r['month']);
        if ($trips === []) {
            return null;
        }
        $totals = cwTripTotals($trips);
        $areas  = [];
        foreach (CwReference::areas() as $code => [$name, $inside]) {
            if (isset($totals['areas'][$code])) {
                $areas[] = ['code' => $code, 'name' => $name, 'inside' => $inside] + $totals['areas'][$code];
            }
        }
        usort($areas, static fn (array $a, array $b): int => $b['kg'] <=> $a['kg']);

        return ['areas' => $areas, 'kg' => $totals['kg'], 'panelTrips' => $totals['sources']['PANEL']['trips'] ?? 0];
    }

    /** A first draft of the main points, in plain Malay, from the month's figures. */
    function cwSummaryDraft(array $r, array $all): string
    {
        $name    = cwMonthName($r['month']);
        $types   = (float) cwSum($r, 'types');
        $sources = (float) cwSum($r, 'sources');
        $part    = static fn (string $label, array $v, float $whole): string => $label . ' ' . cwTonnes((float) $v[0]) . ' tan (' . cwPercent((float) $v[0], $whole) . ')';

        $text = "Pada bulan {$name}, " . CwSampleData::FACILITY . ' menerima ' . cwTonnes($types) . ' tan sisa binaan daripada ' . cwInt((int) $r['trips']) . ' trip';
        $prevYm = date('Y-m', strtotime($r['month'] . '-01 -1 month'));
        $prev   = $all[$prevYm] ?? null;
        if ($prev !== null && cwHasData($prev) && (float) cwSum($prev, 'types') > 0) {
            $before = (float) cwSum($prev, 'types');
            $change = ($types - $before) / $before * 100;
            $text  .= abs($change) < 0.5
                ? ', hampir sama dengan ' . cwMonthName($prevYm) . ' (' . cwTonnes($before) . ' tan)'
                : ', ' . ($change > 0 ? 'naik ' : 'turun ') . number_format(abs($change), 1) . '% berbanding ' . cwMonthName($prevYm) . ' (' . cwTonnes($before) . ' tan)';
        }
        $text .= '.';

        $byType = [];
        foreach (CwSampleData::TYPES as $code => $label) {
            if ((float) ($r['types'][$code][0] ?? 0) > 0) {
                $byType[] = $part(lcfirst($label), $r['types'][$code], $types);
            }
        }
        $text .= ' Mengikut jenis: ' . cwJoin($byType) . '.';

        $bySource = [];
        foreach (CW_SUMMARY_SOURCES as $code => $label) {
            $bySource[] = $part($label, $r['sources'][$code], $sources);
        }
        $text .= ' Mengikut sumber: ' . cwJoin($bySource) . '.';

        $areas = cwTripAreasOf($r);
        if ($areas !== null) {
            $outside = array_values(array_filter($areas['areas'], static fn (array $a): bool => !$a['inside'] && $a['code'] !== 'TD'));
            if ($outside !== []) {
                $text .= ' Sisa dari luar Shah Alam paling banyak dari ' . $outside[0]['name'] . ' (' . cwTonnes($outside[0]['kg'] / 1000) . ' tan, ' . cwInt($outside[0]['trips']) . ' trip).';
            }
            foreach ($areas['areas'] as $a) {
                if ($a['code'] === 'TD') {
                    $text .= ' Kawasan asal tidak dinyatakan bagi ' . cwInt($a['trips']) . ' trip (' . cwPercent($a['kg'], $areas['kg']) . ' daripada berat).';
                }
            }
            $text .= ' Panel MBSA membuat ' . cwInt($areas['panelTrips']) . ' trip.';
        }

        $soFar = cwYearToMonth($all, $r['month']);
        $text .= ' Jumlah terkumpul ' . substr($r['month'], 0, 4) . ' hingga ' . $name . ': ' . cwTonnes(cwTonnesOf($soFar)) . ' tan daripada ' . cwInt(cwTripsOf($soFar)) . ' trip.';

        return $text;
    }

    /** "Ditulis oleh PPKP, 9 Okt 2026" plus the last edit, if any. */
    function cwSummaryByline(array $s): string
    {
        $line = 'Ditulis oleh ' . $s['by'] . ', ' . cwDate($s['at']);
        if ((int) ($s['edits'] ?? 0) > 0 && isset($s['edited_by'])) {
            $line .= '; dikemas kini oleh ' . $s['edited_by'] . ', ' . cwDate($s['edited_at']);
        }

        return $line . '.';
    }

    /** "a, b dan c". */
    function cwJoin(array $parts): string
    {
        $last = array_pop($parts);

        return $parts === [] ? (string) $last : implode(', ', $parts) . ' dan ' . $last;
    }
}
