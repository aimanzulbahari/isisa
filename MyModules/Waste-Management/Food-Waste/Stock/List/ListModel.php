<?php
declare(strict_types=1);

/**
 * FwStockListModel: data for the "Stok & Agihan" page (List.php).
 *
 * TEMPORARY: reads FwStockSampleData instead of the database (fw_stock_movement is still a
 * draft). Keep the method names and return shapes when rewriting them as SQL.
 *
 * Future tables: fw_stock_movement, ref_fw_stock_movement_type, fw_composting (compost out
 * adds to the stock), fw_compost_request, facility.
 */

require_once dirname(__DIR__) . '/StockSampleData.php';
require_once dirname(__DIR__, 2) . '/Request/RequestSampleData.php';   // compost already promised

final class FwStockListModel
{
    /** @return array<string,string> */
    public static function typeOptions(): array
    {
        return array_map(static fn (array $t): string => $t[0], FwStockSampleData::TYPES);
    }

    /** @return array<string,string> */
    public static function centreOptions(): array
    {
        return FwPremiseSampleData::CENTRES;
    }

    /** Movements that match the search and filters. $from / $to compare the date (Y-m-d or ''). */
    private static function filtered(string $q, string $centre, string $type, string $from, string $to): array
    {
        $q = mb_strtolower($q);

        return array_values(array_filter(
            FwStockSampleData::rows(),
            static fn (array $r): bool =>
                fwInDates((string) $r['date'], $from, $to)
                && ($centre === '' || $r['centre'] === $centre)
                && ($type === '' || $r['type'] === $type)
                && ($q === '' || str_contains(mb_strtolower(implode(' ', [
                    $r['reference_no'], $r['recipient'], $r['receipt_no'], $r['note'], $r['request_no'],
                ])), $q))
        ));
    }

    public static function count(string $q, string $centre, string $type, string $from, string $to): int
    {
        return count(self::filtered($q, $centre, $type, $from, $to));
    }

    /**
     * One page of movements, newest first, with the centre name and other sales with the same receipt.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function search(string $q, string $centre, string $type, string $from, string $to, int $limit, int $offset): array
    {
        $rows = self::filtered($q, $centre, $type, $from, $to);
        usort($rows, static fn (array $a, array $b): int => [$b['date'], $b['reference_no']] <=> [$a['date'], $a['reference_no']]);

        return array_map(static fn (array $r): array => $r + [
            'centre_name'  => FwPremiseSampleData::CENTRES[$r['centre']] ?? '-',
            'same_receipt' => FwStockSampleData::sameReceipt($r),
        ], array_slice($rows, $offset, $limit));
    }

    /**
     * Stock of every centre (SQL later: compost out per facility from fw_composting, plus and
     * minus fw_stock_movement per facility).
     *
     * @return array<int,array{centre:string,centre_name:string,in:float,out:float,adjusted:float,balance:float,last:string,promised:float}>
     */
    public static function byCentre(): array
    {
        $out      = [];
        $promised = FwRequestSampleData::promised();
        foreach (FwStockSampleData::balances() as $code => $s) {
            $out[] = ['centre' => $code, 'centre_name' => FwPremiseSampleData::CENTRES[$code] ?? '-', 'promised' => $promised[$code]] + $s;
        }

        return $out;
    }

    /**
     * Numbers for the statistic cards (all centres, all dates).
     *
     * @return array{balance:float,in:float,out:float,sold_kg:float,sold_rm:float,free_kg:float,free_count:int,internal_kg:float,internal_count:int}
     */
    public static function stats(): array
    {
        $rows  = FwStockSampleData::rows();
        $ofType = static fn (string $type): array => array_filter($rows, static fn (array $r): bool => $r['type'] === $type);
        $kg    = static fn (array $list): float => round(array_sum(array_column($list, 'weight_kg')), 2);
        $total = ['balance' => 0.0, 'in' => 0.0, 'out' => 0.0];
        foreach (FwStockSampleData::balances() as $s) {
            $total['balance'] += $s['balance'];
            $total['in']      += $s['in'];
            $total['out']     += $s['out'];
        }

        return [
            'balance'        => round($total['balance'], 2),
            'in'             => round($total['in'], 2),
            'out'            => round($total['out'], 2),
            'sold_kg'        => $kg($ofType('SALE')),
            'sold_rm'        => round(array_sum(array_map(static fn (array $r): float => (float) $r['sale_rm'], $ofType('SALE'))), 2),
            'free_kg'        => $kg($ofType('FREE_DISTRIBUTION')),
            'free_count'     => count($ofType('FREE_DISTRIBUTION')),
            'internal_kg'    => $kg($ofType('INTERNAL_USE')),
            'internal_count' => count($ofType('INTERNAL_USE')),
        ];
    }
}
