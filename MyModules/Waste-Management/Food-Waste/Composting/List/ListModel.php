<?php
declare(strict_types=1);

/**
 * FwCompostingListModel: data for the "Senarai Pengkomposan" page (List.php).
 *
 * Records come from fw_composting and fw_composting_receipt (Composting/CompostingData.php).
 */

require_once dirname(__DIR__) . '/CompostingData.php';

final class FwCompostingListModel
{
    /** @return array<string,string> */
    public static function statusOptions(): array
    {
        return array_map(static fn (array $s): string => $s[0], FwCompostingData::STATUSES);
    }

    /** @return array<string,string> */
    public static function centreOptions(): array
    {
        return FwReferenceData::centres();
    }

    /** Records that match the search and filters. $from / $to compare the start date (Y-m-d or ''). */
    private static function filtered(string $q, string $centre, string $status, string $from, string $to): array
    {
        $q = mb_strtolower($q);

        return array_values(array_filter(
            FwCompostingData::rows(),
            static fn (array $r): bool =>
                fwInDates((string) $r['start_date'], $from, $to)
                && ($centre === '' || $r['centre'] === $centre)
                && ($status === '' || $r['status'] === $status)
                && ($q === ''
                    || str_contains(mb_strtolower((string) $r['reference_no']), $q)
                    || str_contains(mb_strtolower((string) $r['machine']), $q))
        ));
    }

    public static function count(string $q, string $centre, string $status, string $from, string $to): int
    {
        return count(self::filtered($q, $centre, $status, $from, $to));
    }

    /**
     * One page of records, newest start date first, with the centre name.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function search(string $q, string $centre, string $status, string $from, string $to, int $limit, int $offset): array
    {
        $rows = self::filtered($q, $centre, $status, $from, $to);
        usort($rows, static fn (array $a, array $b): int => [$b['start_date'], $b['reference_no']] <=> [$a['start_date'], $a['reference_no']]);

        return array_map(static fn (array $r): array => $r + [
            'centre_name' => FwReferenceData::centres()[$r['centre']] ?? '-',
        ], array_slice($rows, $offset, $limit));
    }

    /**
     * Receipts not in a machine yet, totalled per centre (SQL later: fw_receipt LEFT JOIN
     * fw_composting_receipt ... WHERE fw_composting_id IS NULL GROUP BY facility_id).
     *
     * @return array<int,array{centre:string,centre_name:string,count:int,kg:float,oldest:string}>
     */
    public static function waitingByCentre(): array
    {
        $groups = [];
        foreach (FwCompostingData::waitingReceipts() as $r) {
            $groups[$r['centre']] ??= ['centre' => $r['centre'], 'centre_name' => FwReferenceData::centres()[$r['centre']] ?? '-', 'count' => 0, 'kg' => 0.0, 'oldest' => $r['date']];
            $groups[$r['centre']]['count']++;
            $groups[$r['centre']]['kg'] += $r['net_kg'];
            $groups[$r['centre']]['oldest'] = min($groups[$r['centre']]['oldest'], $r['date']);
        }
        ksort($groups);

        return array_values($groups);
    }

    /**
     * Numbers for the statistic cards (all records).
     *
     * @return array{processing:int,overdue:int,input_kg:float,output_kg:float,yield_pct:?float}
     */
    public static function stats(): array
    {
        $rows = FwCompostingData::rows();
        $done = array_filter($rows, static fn (array $r): bool => $r['output_kg'] !== null);
        $in   = array_sum(array_column($done, 'input_kg'));
        $out  = array_sum(array_column($done, 'output_kg'));

        return [
            'processing' => count(array_filter($rows, static fn (array $r): bool => $r['status'] === 'COMPOST_PROCESSING')),
            'overdue'    => count(array_filter($rows, [FwCompostingData::class, 'machineOverdue'])),
            'input_kg'   => array_sum(array_column($rows, 'input_kg')),
            'output_kg'  => $out,
            'yield_pct'  => $in > 0 ? $out / $in * 100 : null,
        ];
    }
}
