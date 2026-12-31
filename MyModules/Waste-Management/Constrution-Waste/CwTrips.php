<?php
declare(strict_types=1);

/**
 * CwTrips: the trips of a month, read from McSynergy's trip file. No HTML here.
 *
 * A trip (one row of the file) after reading:
 *   row     the row number in the file (for messages: "Baris 12")
 *   date    Y-m-d
 *   type    waste type code (CwReference::TYPES)
 *   plate   vehicle registration, as written (capitals, single spaces)
 *   kg      weight in kg (whole number)
 *   area    area code (CwReference::areas())
 *   remark  REMARKS as written ('' when empty)
 * and, from cwTripPrepare():
 *   id      TRP-YYYYMM-NNNN, made by the system in date order, then file order
 *   source  PANEL, SA or LUAR (CwReference::SOURCES)
 *   panel   panel contractor code, or null
 *
 * The month's figures (trips and tonnes by type and by source) are worked out from the trips
 * (cwTripFigures), so nobody types them and they always add up.
 *
 * WHEN THE TABLES ARE READY: one row per trip in cw_trip (report month, row, trip id, date, type,
 * plate, weight, area, remark, panel contractor, source), linked to the month's record.
 */

require_once __DIR__ . '/CwReference.php';

if (!function_exists('cwTripDate')) {
    /**
     * A date from the file as Y-m-d, or null. Accepts Y-m-d and d/m/Y (McSynergy's sheet).
     * An Excel date cell is turned into Y-m-d before it gets here, so the month/day order a
     * phone shows (11/14/2026) does not matter.
     */
    function cwTripDate(string $text): ?string
    {
        $text = trim($text);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $text, $m)) {
            [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $text, $m)) {
            [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return null;
        }

        return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
    }
}

if (!function_exists('cwTripFromRow')) {
    /**
     * One row of the file as a trip. $cells: DATE, SISA, PLAT NO., WEIGHT (KG), DESTINATION, REMARKS.
     * Returns the trip and the problems that stop it from being used (empty when none).
     *
     * @return array{trip:?array<string,mixed>,errors:list<string>}
     */
    function cwTripFromRow(array $cells, int $row): array
    {
        $cell = static fn (int $i): string => trim((string) ($cells[$i] ?? ''));
        $errors = [];

        $date = cwTripDate($cell(0));
        if ($date === null) {
            $errors[] = 'Tarikh "' . $cell(0) . '" tidak sah.';
        }
        $type = CwReference::typeOf($cell(1));
        if ($type === null) {
            $errors[] = 'Jenis sisa "' . $cell(1) . '" tidak dikenali.';
        }
        $plate = CwReference::key($cell(2));
        if ($plate === '') {
            $errors[] = 'No. kenderaan kosong.';
        }
        $weight = str_replace([',', ' '], '', $cell(3));
        $kg = preg_match('/^\d{1,6}$/', $weight) === 1 ? (int) $weight : null;
        if ($kg === null) {
            $errors[] = 'Berat "' . $cell(3) . '" ' . match (true) {
                preg_match('/^-\d+(\.\d+)?$/', $weight) === 1 => 'tidak boleh negatif.',
                preg_match('/^\d+\.\d+$/', $weight) === 1   => 'mesti nombor bulat (kg), tanpa titik perpuluhan.',
                preg_match('/^\d+$/', $weight) === 1          => sprintf('di luar julat %s hingga %s kg.', number_format(CwReference::limit('TRIP_KG_MIN')), number_format(CwReference::limit('TRIP_KG_MAX'))),
                default                                        => 'bukan nombor (kg).',
            };
        } elseif ($kg < CwReference::limit('TRIP_KG_MIN') || $kg > CwReference::limit('TRIP_KG_MAX')) {
            $errors[] = sprintf('Berat %s kg di luar julat %s hingga %s kg.', number_format($kg), number_format(CwReference::limit('TRIP_KG_MIN')), number_format(CwReference::limit('TRIP_KG_MAX')));
        }
        $area = CwReference::areaOf($cell(4));
        if ($area === null) {
            $errors[] = 'Kawasan "' . $cell(4) . '" tidak dikenali. Jika betul, minta pentadbir menambahnya di Senarai Rujukan.';
        }

        if ($errors !== []) {
            return ['trip' => null, 'errors' => $errors];
        }

        return ['trip' => ['row' => $row, 'date' => $date, 'type' => $type, 'plate' => $plate, 'kg' => $kg, 'area' => $area, 'remark' => CwReference::key($cell(5))], 'errors' => []];
    }
}

if (!function_exists('cwTripSource')) {
    /**
     * The source of a trip and its panel contractor.
     * Shah Alam + a panel name in REMARKS: PANEL. Shah Alam otherwise: SA. Any other area: LUAR.
     *
     * @return array{source:string,panel:?string}
     */
    function cwTripSource(array $t): array
    {
        if (!CwReference::areas()[$t['area']][1]) {
            return ['source' => 'LUAR', 'panel' => null];
        }
        $panel = CwReference::panelOf((string) $t['remark']);

        return ['source' => $panel !== null ? 'PANEL' : 'SA', 'panel' => $panel];
    }
}

if (!function_exists('cwTripPrepare')) {
    /**
     * Sort the trips by date (then file row), number them TRP-YYYYMM-NNNN and add source and panel.
     *
     * @param list<array<string,mixed>> $trips
     * @return list<array<string,mixed>>
     */
    function cwTripPrepare(array $trips, string $ym): array
    {
        usort($trips, static fn (array $a, array $b): int => [$a['date'], $a['row']] <=> [$b['date'], $b['row']]);
        $prefix = 'TRP-' . str_replace('-', '', $ym) . '-';
        foreach ($trips as $i => $t) {
            $trips[$i] = ['id' => $prefix . sprintf('%04d', $i + 1)] + $t + cwTripSource($t);
        }

        return $trips;
    }
}

if (!function_exists('cwTripTotals')) {
    /**
     * Totals of prepared trips, in kg: overall, by type, source, area, panel contractor and day.
     *
     * @return array{trips:int,kg:int,vehicles:int,types:array,sources:array,areas:array,panels:array,days:array}
     */
    function cwTripTotals(array $trips): array
    {
        $out = ['trips' => 0, 'kg' => 0, 'vehicles' => 0, 'types' => [], 'sources' => [], 'areas' => [], 'panels' => [], 'days' => []];
        $add = static function (array &$group, ?string $key, int $kg): void {
            if ($key === null) {
                return;
            }
            $group[$key] ??= ['trips' => 0, 'kg' => 0];
            $group[$key]['trips']++;
            $group[$key]['kg'] += $kg;
        };
        $plates = [];
        foreach ($trips as $t) {
            $out['trips']++;
            $out['kg'] += $t['kg'];
            $plates[$t['plate']] = true;
            $add($out['types'], $t['type'], $t['kg']);
            $add($out['sources'], $t['source'], $t['kg']);
            $add($out['areas'], $t['area'], $t['kg']);
            $add($out['panels'], $t['panel'], $t['kg']);
            $add($out['days'], $t['date'], $t['kg']);
        }
        $out['vehicles'] = count($plates);
        ksort($out['days']);

        return $out;
    }
}

if (!function_exists('cwTripFigures')) {
    /**
     * The month's figures from its trips, in the shape of a monthly record (CwReport):
     * total trips, and [tonnes, trips] by waste type and by source. Every type and source is
     * present (0 when none), so the record's own checks always agree.
     *
     * @return array{trips:int,types:array<string,array{0:float,1:int}>,sources:array<string,array{0:float,1:int}>}
     */
    function cwTripFigures(array $totals): array
    {
        $pick = static function (array $group, array $codes): array {
            $out = [];
            foreach (array_keys($codes) as $code) {
                // 3 decimals = exact to the kg, so totals by type and by source never differ by rounding
                $out[$code] = [round(($group[$code]['kg'] ?? 0) / 1000, 3), $group[$code]['trips'] ?? 0];
            }

            return $out;
        };

        return [
            'trips'   => $totals['trips'],
            'types'   => $pick($totals['types'], CwReference::TYPES),
            'sources' => $pick($totals['sources'], CwReference::SOURCES),
        ];
    }
}
