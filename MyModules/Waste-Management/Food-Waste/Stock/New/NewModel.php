<?php
declare(strict_types=1);

/**
 * FwStockNewModel: data for the "Rekod Jualan / Agihan" page (New.php).
 *
 * TEMPORARY: reads and writes FwStockSampleData (session only) instead of the database.
 * When fw_stock_movement exists, rewrite these methods as SQL with the same names:
 *   - balances() adds compost out per facility (fw_composting) and the fw_stock_movement rows;
 *   - create() inserts fw_stock_movement after checking the balance again INSIDE the same
 *     transaction (SELECT ... FOR UPDATE on the facility's rows), so two people recording at the
 *     same time cannot take the stock below zero; returns the reference number.
 */

require_once dirname(__DIR__) . '/StockSampleData.php';

final class FwStockNewModel
{
    /** @return array<string,string> */
    public static function centreOptions(): array
    {
        return FwPremiseSampleData::CENTRES;
    }

    /** @return array<string,string> */
    public static function typeOptions(): array
    {
        return array_map(static fn (array $t): string => $t[0], FwStockSampleData::TYPES);
    }

    /** @return array<string,string> */
    public static function directionOptions(): array
    {
        return FwStockSampleData::DIRECTIONS;
    }

    /**
     * Names offered for "Penerima": the usual ones plus every recipient recorded before.
     *
     * @return array<int,string>
     */
    public static function recipientOptions(): array
    {
        $names = FwStockSampleData::RECIPIENTS;
        foreach (FwStockSampleData::rows() as $r) {
            if ($r['recipient'] !== '' && !in_array($r['recipient'], $names, true)) {
                $names[] = (string) $r['recipient'];
            }
        }

        return $names;
    }

    /**
     * Stock of each centre. $except = the movement being edited: the stock as if it did not exist.
     *
     * @return array<string,array{in:float,out:float,adjusted:float,balance:float,last:string}>
     */
    public static function balances(string $except = ''): array
    {
        return FwStockSampleData::balances(null, array_filter(
            FwStockSampleData::rows(),
            static fn (array $m): bool => $m['reference_no'] !== $except
        ));
    }

    /**
     * What the page script needs: each centre's stock ($except = the movement being edited).
     *
     * @return array<string,mixed>
     */
    public static function referenceData(string $except = ''): array
    {
        return ['stock' => self::balances($except)];
    }

    public static function previewReferenceNo(): string
    {
        return FwStockSampleData::nextReferenceNo();
    }

    /** Record a stock movement. Returns its reference number. */
    public static function create(array $data): string
    {
        return FwStockSampleData::add($data);
    }
}
