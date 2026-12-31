<?php
declare(strict_types=1);

/**
 * FwStockNewModel: data for the "Rekod Jualan / Agihan" page (New.php).
 *
 * Reads and writes through Stock/StockData.php. create() checks the balance again INSIDE its
 * transaction (the facility row locked), so two people recording at the same time cannot take the
 * stock below zero; it then throws FwStockShortage.
 */

require_once dirname(__DIR__) . '/StockData.php';
require_once dirname(__DIR__, 2) . '/Request/RequestData.php';   // compost already promised

final class FwStockNewModel
{
    /** @return array<string,string> */
    public static function centreOptions(): array
    {
        return FwReferenceData::centres();
    }

    /** @return array<string,string> */
    public static function typeOptions(): array
    {
        return array_map(static fn (array $t): string => $t[0], FwStockData::TYPES);
    }

    /** @return array<string,string> */
    public static function directionOptions(): array
    {
        return FwStockData::DIRECTIONS;
    }

    /**
     * Names offered for "Penerima": the usual ones plus every recipient recorded before.
     *
     * @return array<int,string>
     */
    public static function recipientOptions(): array
    {
        $names = FwStockData::RECIPIENTS;
        foreach (FwStockData::rows() as $r) {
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
        return FwStockData::balances(null, array_filter(
            FwStockData::rows(),
            static fn (array $m): bool => $m['reference_no'] !== $except
        ));
    }

    /**
     * Each centre's balance day by day, as FwStockData::daily(). $except as in balances().
     *
     * @return array<string,array<int,array{0:string,1:float}>>
     */
    public static function daily(string $except = ''): array
    {
        return FwStockData::daily(null, array_filter(
            FwStockData::rows(),
            static fn (array $m): bool => $m['reference_no'] !== $except
        ));
    }

    /** Compost each centre has promised to requests that are not handed over yet (kg). */
    public static function promised(): array
    {
        return FwRequestData::promised();
    }

    /**
     * What the page script needs: each centre's stock now and day by day, what is promised, and
     * the receipt numbers already used ($except = the movement being edited).
     *
     * @return array<string,mixed>
     */
    public static function referenceData(string $except = ''): array
    {
        return [
            'stock'    => self::balances($except),
            'days'     => self::daily($except),
            'promised' => self::promised(),
            'receipts' => (object) FwStockData::receipts($except),
        ];
    }

    public static function previewReferenceNo(): string
    {
        return FwStockData::nextReferenceNo();
    }

    /** Record a stock movement. Returns its reference number. */
    public static function create(array $data): string
    {
        return FwStockData::create($data);
    }
}
