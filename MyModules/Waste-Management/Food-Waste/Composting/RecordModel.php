<?php
declare(strict_types=1);

/**
 * FwCompostingRecordModel: data of one composting record, for its Lihat and Sunting pages.
 *
 * TEMPORARY: reads the sample data instead of the database. Keep the method names and return
 * shapes when rewriting them as SQL (fw_composting, fw_composting_receipt, fw_stock_movement;
 * audits for the history).
 */

require_once __DIR__ . '/CompostingSampleData.php';
require_once dirname(__DIR__) . '/Stock/StockSampleData.php';   // the centre's balance
require_once dirname(__DIR__) . '/Record/RecordPages.php';

final class FwCompostingRecordModel
{
    /** One composting record by its ID, or null. */
    public static function find(string $referenceNo): ?array
    {
        return array_column(FwCompostingSampleData::rows(), null, 'reference_no')[$referenceNo] ?? null;
    }

    /**
     * The receipts in this record: each receipt as it is now, plus then_kg (its net weight when it
     * was put into the machine) and now_kg (its net weight now).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function receipts(array $row): array
    {
        $all = array_column(FwReviewModel::all(), null, 'reference_no');
        $out = [];
        foreach ($row['receipts'] as $id) {
            $now   = FwCompostingSampleData::net($all[$id]);
            $out[] = $all[$id] + ['then_kg' => $row['receipt_kg'][$id] ?? $now, 'now_kg' => $now];
        }

        return $out;
    }

    /**
     * The weights to store when a receipt was corrected after its waste went into the machine, or
     * null when nothing differs.
     *
     * @return array{receipt_kg:array<string,float>,input_kg:float}|null
     */
    public static function corrected(array $row): ?array
    {
        $kg = FwCompostingSampleData::correctedKg($row, array_column(FwReceiptSampleData::rows(), null, 'reference_no'));

        return $kg === null ? null : ['receipt_kg' => $kg, 'input_kg' => round(array_sum($kg), 2)];
    }

    /**
     * Records whose compost out this user can fill in now, longest in the machine first.
     * Waste put in today is not ready yet, so it is left out.
     *
     * @return string[] reference numbers
     */
    public static function outputQueue(): array
    {
        $rows = array_filter(FwCompostingSampleData::rows(), static fn (array $r): bool =>
            (FwCompostingSampleData::daysInMachine($r) ?? 0) > 0 && fwCanEdit($r));
        usort($rows, static fn (array $a, array $b): int => [$a['start_date'], $a['reference_no']] <=> [$b['start_date'], $b['reference_no']]);

        return array_map('strval', array_column($rows, 'reference_no'));
    }

    /** Compost left at this record's centre, all records together. */
    public static function balance(array $row): float
    {
        return FwStockSampleData::balances()[$row['centre']]['balance'];
    }

    /**
     * The lowest stock this record's centre ever had (0 or less), with these values for the record.
     *
     * @param array<string,mixed> $values output_kg and end_date
     */
    public static function lowestStock(array $row, array $values = []): float
    {
        $rows = array_map(
            static fn (array $c): array => $c['reference_no'] === $row['reference_no'] ? array_replace($c, $values) : $c,
            FwCompostingSampleData::rows()
        );

        return FwStockSampleData::lowest(FwStockSampleData::daily($rows)[$row['centre']]);
    }
}

if (!function_exists('fwCompostingDetails')) {
    /**
     * The fields of a composting record as text, in the order of its form.
     *
     * @return array<string,string> label => value
     */
    function fwCompostingDetails(array $r): array
    {
        $yield = FwCompostingSampleData::yieldPct($r);

        return [
            'Pusat Kompos'    => FwPremiseSampleData::CENTRES[$r['centre']] ?? '-',
            'Mesin'           => 'Mesin ' . $r['machine'],
            'Tarikh Mula'     => fwReviewDateText($r['start_date']),
            'Penerimaan'      => implode(', ', $r['receipts']),
            'Sisa Dimasukkan' => number_format((float) $r['input_kg'], 2) . ' kg',
            'Kompos Keluar'   => $r['output_kg'] === null ? '-' : number_format((float) $r['output_kg'], 2) . ' kg',
            'Tarikh Siap'     => $r['end_date'] === '' ? '-' : fwReviewDateText($r['end_date']),
            'Kadar Hasil'     => $yield === null ? '-' : number_format($yield, 1) . '%',
            'Status'          => FwCompostingSampleData::STATUSES[$r['status']][0] ?? '-',
            'Catatan'         => $r['note'] !== '' ? (string) $r['note'] : '-',
        ];
    }
}

if (!function_exists('fwCompostingStockCheck')) {
    /**
     * Compost out is in the centre's stock. It cannot be lowered below what has already been sold
     * or given away, and it cannot come out after it was sold or given away.
     *
     * @param  float|null $output the new compost out (null = back in the machine)
     * @param  string     $end    the new date it came out
     * @return string|null the message to show, or null when everything is valid
     */
    function fwCompostingStockCheck(array $row, ?float $output, string $end): ?string
    {
        $less  = (float) ($row['output_kg'] ?? 0) - (float) ($output ?? 0);
        $after = round(FwCompostingRecordModel::balance($row) - $less, 2);
        if ($less <= 0 || $after >= 0) {
            $lowest = FwCompostingRecordModel::lowestStock($row, ['output_kg' => $output, 'end_date' => $end]);

            return $lowest >= 0 || $lowest >= FwCompostingRecordModel::lowestStock($row) ? null
                : sprintf('Tidak boleh disimpan: dengan tarikh siap dan berat ini, stok %s pernah kurang %s kg daripada yang sudah dijual atau diagihkan. Semak tarikh siap, atau betulkan rekod stok dahulu.',
                    FwPremiseSampleData::CENTRES[$row['centre']], number_format(-$lowest, 2));
        }

        return sprintf('Kompos keluar tidak boleh dikurangkan sebanyak itu: stok %s akan kurang %s kg daripada yang sudah dijual atau diagihkan. Betulkan rekod stok dahulu.',
            FwPremiseSampleData::CENTRES[$row['centre']], number_format(-$after, 2));
    }
}
