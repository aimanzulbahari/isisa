<?php
declare(strict_types=1);

/**
 * FwReportModel: the figures of the two Sisa Makanan reports (URS D8, D9).
 *
 *   monthly()  the JKAKS monthly report: one month and the year so far, by source and place
 *   flow()     any dates: collected, received, rejected, into the machine, compost, out
 *
 * Only "Disahkan" collections and receipts are counted (URS D1). Composting records and stock
 * movements are not reviewed by the supervisors, so all of them are counted.
 *
 * Reads the records through the module's data classes (fw_collection, fw_premise, fw_receipt,
 * fw_composting, fw_stock_movement), and the report's sources and zones from ref_fw_premise_type
 * and ref_area_section. The sums are done in PHP: a month of records is a few thousand rows.
 */

require_once dirname(__DIR__) . '/Stock/StockData.php';

final class FwReportModel
{
    /** Sources in the JKAKS monthly report, in its order. */
    public const SOURCES = [
        'A' => 'Kutipan Sisa Makanan Premis Restoran',
        'B' => 'Kutipan Sisa Makanan di Gerai & Pasar Majlis',
        'C' => 'Kutipan Sisa Makanan di Lain-lain Premis',
    ];

    /** A chart of more days than this is drawn by month. */
    private const MAX_CHART_DAYS = 62;

    /** @var array<string,mixed> what was read from the reference tables in this request */
    private static array $lists = [];

    /** Source of a premise type in the monthly report (ref_fw_premise_type.premise_type_report_source). Any other is C. */
    public static function sourceOf(string $premiseType): string
    {
        self::$lists['sources'] ??= db()->query('SELECT ref_fw_premise_type_code, premise_type_report_source FROM ref_fw_premise_type')->fetchAll(PDO::FETCH_KEY_PAIR);

        return self::$lists['sources'][$premiseType] ?? 'C';
    }

    /**
     * Collection zones and their sections (ref_area_section.zone_id), as in the JKAKS monthly report.
     * Review zones follow the compost centre instead (facility.zone_id, Review/ZoneData.php).
     *
     * @return array<string,string[]> zone name => section codes
     */
    public static function zones(): array
    {
        if (!isset(self::$lists['zones'])) {
            $rows = db()->query(
                'SELECT z.zone_name, s.ref_area_section_code
                   FROM ref_area_section s
                   JOIN zone z ON z.zone_id = s.zone_id
                  ORDER BY z.zone_code, CHAR_LENGTH(s.ref_area_section_code), s.ref_area_section_code'
            )->fetchAll(PDO::FETCH_NUM);
            self::$lists['zones'] = [];
            foreach ($rows as [$zone, $section]) {
                self::$lists['zones'][(string) $zone][] = (string) $section;
            }
        }

        return self::$lists['zones'];
    }

    /** Zone of a section, or null when the section is in no zone. */
    public static function zoneOf(string $section): ?string
    {
        foreach (self::zones() as $zone => $sections) {
            if (in_array($section, $sections, true)) {
                return $zone;
            }
        }

        return null;
    }

    /** @return array<string,string> code => name */
    public static function centreOptions(): array
    {
        return FwReferenceData::centres();
    }

    /** Date of the first record (the first month that can be chosen), or null without records. */
    public static function firstDate(): ?string
    {
        $dates = array_merge(
            array_column(FwCollectionData::rows(), 'date'),
            array_filter(array_column(FwCompostingData::rows(), 'end_date'))
        );

        return $dates === [] ? null : min($dates);
    }

    /** Sum of one column, rounded to 2 decimals. */
    private static function kg(array $rows, string $column): float
    {
        return round(array_sum(array_column($rows, $column)), 2);
    }

    private static function verified(array $rows): array
    {
        return array_values(array_filter($rows, static fn (array $r): bool => $r['status'] === 'VERIFIED'));
    }

    /** Records of $rows dated $from to $to, at one centre ('' = all centres). */
    private static function between(array $rows, string $dateColumn, string $from, string $to, string $centre = ''): array
    {
        return array_values(array_filter($rows, static fn (array $r): bool =>
            $r[$dateColumn] !== '' && $r[$dateColumn] >= $from && $r[$dateColumn] <= $to && ($centre === '' || $r['centre'] === $centre)));
    }

    /**
     * The JKAKS monthly report. Every row has 'month' (that month) and 'total' (1 January to the
     * end of that month), in kg.
     *
     * @param string $month "2026-11"
     * @return array{
     *   sources:array<string,array{month:float,total:float}>,
     *   zones:array<int,array{zone:string,sections:string[],month:float,total:float}>,
     *   council:array<int,array{name:string,type:string,month:float,total:float}>,
     *   others:array<int,array{name:string,type:string,month:float,total:float}>,
     *   compost:array<int,array{name:string,month:float,total:float}>,
     *   counts:array{verified:int,estimated:int,estimated_kg:float,waiting:int,waiting_kg:float,waiting_before:int}
     * }
     */
    public static function monthly(string $month): array
    {
        $first = $month . '-01';
        $last  = date('Y-m-t', strtotime($first));
        $year  = substr($month, 0, 4) . '-01-01';

        $premises = array_column(FwPremiseData::rows(), null, 'reference_no');
        $all      = self::between(FwCollectionData::rows(), 'date', $year, $last);
        $counted  = self::verified($all);

        // [month, total] of the collections that pass $test
        $sum = static function (callable $test) use ($counted, $first): array {
            $rows = array_filter($counted, $test);

            return [
                'month' => self::kg(array_filter($rows, static fn (array $r): bool => $r['date'] >= $first), 'weight_kg'),
                'total' => self::kg($rows, 'weight_kg'),
            ];
        };
        $sourceOf = static fn (array $r): string => self::sourceOf((string) ($premises[$r['premise']]['type'] ?? ''));

        $sources = [];
        foreach (array_keys(self::SOURCES) as $code) {
            $sources[$code] = $sum(static fn (array $r): bool => $sourceOf($r) === $code);
        }

        // Source A by zone. A section in no zone gets its own row, so that the rows always add up.
        $zones  = [];
        $zoneOf = static fn (array $r): ?string => self::zoneOf((string) ($premises[$r['premise']]['section'] ?? ''));
        foreach (self::zones() as $zone => $sections) {
            $zones[] = ['zone' => $zone, 'sections' => $sections] + $sum(static fn (array $r): bool => $sourceOf($r) === 'A' && $zoneOf($r) === $zone);
        }
        $noZone = $sum(static fn (array $r): bool => $sourceOf($r) === 'A' && $zoneOf($r) === null);
        if ($noZone['total'] > 0) {
            $zones[] = ['zone' => 'Tiada zon', 'sections' => []] + $noZone;
        }

        // Sources B and C by premise: the active ones, and any other that had a collection this year
        $places = ['B' => [], 'C' => []];
        foreach ($premises as $refNo => $p) {
            $source = self::sourceOf((string) $p['type']);
            if ($source === 'A') {
                continue;
            }
            $row = ['name' => (string) $p['name'], 'type' => (string) $p['type']] + $sum(static fn (array $r): bool => $r['premise'] === $refNo);
            if ($p['status'] === 'ACTIVE' || $row['total'] > 0) {
                $places[$source][] = $row;
            }
        }

        // Compost counts on the day it came out of the machine
        $finished = self::between(FwCompostingData::rows(), 'end_date', $year, $last);
        $compost  = [];
        foreach (FwReferenceData::centres() as $code => $name) {
            $rows      = array_filter($finished, static fn (array $c): bool => $c['centre'] === $code && $c['output_kg'] !== null);
            $compost[] = [
                'name'  => $name,
                'month' => self::kg(array_filter($rows, static fn (array $c): bool => $c['end_date'] >= $first), 'output_kg'),
                'total' => self::kg($rows, 'output_kg'),
            ];
        }

        $inMonth   = static fn (array $r): bool => $r['date'] >= $first;
        $estimated = array_filter($counted, static fn (array $r): bool => $inMonth($r) && $r['method'] === 'ESTIMATED');
        $waiting   = array_filter($all, static fn (array $r): bool => $r['status'] !== 'VERIFIED');
        $waitingIn = array_filter($waiting, $inMonth);

        return [
            'sources' => $sources,
            'zones'   => $zones,
            'council' => $places['B'],
            'others'  => $places['C'],
            'compost' => $compost,
            'counts'  => [
                'verified'       => count(array_filter($counted, $inMonth)),
                'estimated'      => count($estimated),
                'estimated_kg'   => self::kg($estimated, 'weight_kg'),
                'waiting'        => count($waitingIn),
                'waiting_kg'     => self::kg($waitingIn, 'weight_kg'),
                'waiting_before' => count($waiting) - count($waitingIn),
                'in_machine'     => self::inMachine($year, $last),
            ],
        ];
    }

    /**
     * The flow report: waste and compost from $from to $to, at one centre ('' = all centres).
     *
     * Dates used: collection and receipt date; the day the waste went into the machine; the day
     * the compost came out; the day of the stock movement (adjustments are left out).
     * yield compares the compost with the waste of the same machine records.
     * received_diff compares each receipt with its own collections, in %.
     *
     * @return array{
     *   centres:array<int,array<string,mixed>>,
     *   contractors:array<int,array<string,mixed>>,
     *   types:array<int,array{name:string,records:int,collected:float}>,
     *   total:array<string,mixed>,
     *   series:array{by:string,rows:array<string,float>},
     *   counts:array{collections:int,estimated:int,estimated_kg:float,waiting_collections:int,waiting_receipts:int,late:int}
     * }
     */
    public static function flow(string $from, string $to, string $centre = ''): array
    {
        $allCollections = self::between(FwCollectionData::rows(), 'date', $from, $to, $centre);
        $allReceipts    = self::between(FwReceiptData::rows(), 'date', $from, $to, $centre);
        $collections    = self::verified($allCollections);
        $receipts       = self::verified($allReceipts);
        $started        = self::between(FwCompostingData::rows(), 'start_date', $from, $to, $centre);
        $finished       = array_filter(self::between(FwCompostingData::rows(), 'end_date', $from, $to, $centre), static fn (array $c): bool => $c['output_kg'] !== null);
        $moves          = array_filter(self::between(FwStockData::rows(), 'date', $from, $to, $centre), static fn (array $m): bool => $m['type'] !== 'ADJUSTMENT');

        // One line of the flow, from the records that pass $test
        $line = static function (callable $test) use ($collections, $receipts, $started, $finished, $moves): array {
            $done   = array_filter($finished, $test);
            $input  = self::kg($done, 'input_kg');
            $output = self::kg($done, 'output_kg');

            return [
                'collected' => self::kg(array_filter($collections, $test), 'weight_kg'),
                'received'  => self::kg(array_filter($receipts, $test), 'received_kg'),
                'rejected'  => self::kg(array_filter($receipts, $test), 'rejected_kg'),
                'input'     => self::kg(array_filter($started, $test), 'input_kg'),
                'output'    => $output,
                'yield'     => $input > 0 ? $output / $input * 100 : null,
                'out'       => self::kg(array_filter($moves, $test), 'weight_kg'),
            ];
        };

        $centres = [];
        foreach (FwReferenceData::centres() as $code => $name) {
            if ($centre === '' || $centre === $code) {
                $centres[] = ['name' => $name] + $line(static fn (array $r): bool => $r['centre'] === $code);
            }
        }

        $contractors = [];
        foreach (FwReferenceData::contractors() as $code => $name) {
            $is      = static fn (array $r): bool => $r['contractor'] === $code;
            $records = array_filter($allCollections, $is);
            if ($records === []) {
                continue;
            }
            // Receipts without any collection have nothing to be compared with
            $matched = array_filter($receipts, static fn (array $r): bool => $is($r) && $r['collected_kg'] > 0);
            $base    = self::kg($matched, 'collected_kg');
            $contractors[] = [
                'name'          => $name,
                'records'       => count($records),
                'late'          => count(array_filter($records, static fn (array $r): bool => $r['late_days'] > 0)),
                'collected'     => self::kg(array_filter($collections, $is), 'weight_kg'),
                'received'      => self::kg(array_filter($receipts, $is), 'received_kg'),
                'received_diff' => $base > 0 ? (self::kg($matched, 'received_kg') - $base) / $base * 100 : null,
            ];
        }

        $typeOf = array_column(FwPremiseData::rows(), 'type', 'reference_no');
        $types  = [];
        foreach (FwPremiseData::typeLabels() as $code => $name) {
            $rows = array_filter($collections, static fn (array $r): bool => ($typeOf[$r['premise']] ?? '') === $code);
            if ($rows !== []) {
                $types[] = ['name' => $name, 'records' => count($rows), 'collected' => self::kg($rows, 'weight_kg')];
            }
        }

        $estimated = array_filter($collections, static fn (array $r): bool => $r['method'] === 'ESTIMATED');

        return [
            'centres'     => $centres,
            'contractors' => $contractors,
            'types'       => $types,
            'total'       => $line(static fn (): bool => true),
            'series'      => self::series($collections, $from, $to),
            'counts'      => [
                'collections'         => count($collections),
                'estimated'           => count($estimated),
                'estimated_kg'        => self::kg($estimated, 'weight_kg'),
                'waiting_collections' => count($allCollections) - count($collections),
                'waiting_receipts'    => count($allReceipts) - count($receipts),
                'late'                => count(array_filter($allCollections, static fn (array $r): bool => $r['late_days'] > 0)),
                'in_machine'          => self::inMachine($from, $to, $centre),
            ],
        ];
    }

    /** Machine records started in this period whose compost is not recorded yet, so it is in no report. */
    private static function inMachine(string $from, string $to, string $centre = ''): int
    {
        return count(array_filter(
            self::between(FwCompostingData::rows(), 'start_date', $from, $to, $centre),
            static fn (array $c): bool => $c['output_kg'] === null
        ));
    }

    /**
     * Collected weight of every day (or every month, for a long period), zero included.
     *
     * @return array{by:string,rows:array<string,float>} rows: "2026-11-02" or "2026-11" => kg
     */
    private static function series(array $collections, string $from, string $to): array
    {
        $start  = new DateTimeImmutable($from);
        $end    = new DateTimeImmutable($to);
        $byDay  = (int) $start->diff($end)->days + 1 <= self::MAX_CHART_DAYS;
        $format = $byDay ? 'Y-m-d' : 'Y-m';

        $rows = [];
        for ($d = $byDay ? $start : $start->modify('first day of this month'); $d <= $end; $d = $d->modify($byDay ? '+1 day' : '+1 month')) {
            $rows[$d->format($format)] = 0.0;
        }
        foreach ($collections as $c) {
            $key        = substr((string) $c['date'], 0, $byDay ? 10 : 7);
            $rows[$key] = round($rows[$key] + $c['weight_kg'], 2);
        }

        return ['by' => $byDay ? 'day' : 'month', 'rows' => $rows];
    }
}
