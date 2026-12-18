<?php
declare(strict_types=1);

/**
 * FwStockRecordModel: data of one stock movement, for its Lihat and Sunting pages.
 *
 * Reads fw_stock_movement and fw_composting (Stock/StockData.php); the history is in the audits
 * table. Saving an edit checks the balance again inside its transaction, as for a new movement.
 */

require_once __DIR__ . '/StockData.php';
require_once dirname(__DIR__) . '/Record/RecordPages.php';

final class FwStockRecordModel
{
    /** One stock movement by its ID, or null. */
    public static function find(string $referenceNo): ?array
    {
        return array_column(FwStockData::rows(), null, 'reference_no')[$referenceNo] ?? null;
    }

    /**
     * Stock of each centre as it is now, or as it would be when this movement had these new values.
     *
     * @param array<string,mixed>|null $row    the movement to change
     * @param array<string,mixed>      $values its new values
     * @return array<string,array{in:float,out:float,adjusted:float,balance:float,last:string}>
     */
    public static function balances(?array $row = null, array $values = []): array
    {
        return FwStockData::balances(null, self::moves($row, $values));
    }

    /** The same, day by day (FwStockData::daily()). */
    public static function daily(?array $row = null, array $values = []): array
    {
        return FwStockData::daily(null, self::moves($row, $values));
    }

    private static function moves(?array $row, array $values): array
    {
        return array_map(
            static fn (array $m): array => $m['reference_no'] === ($row['reference_no'] ?? null) ? array_replace($m, $values) : $m,
            FwStockData::rows()
        );
    }
}

if (!function_exists('fwStockDetails')) {
    /**
     * The fields of a stock movement as text, in the order of its form.
     *
     * @return array<string,string> label => value
     */
    function fwStockDetails(array $r): array
    {
        $text = static fn (string $s): string => $s !== '' ? $s : '-';

        return [
            'Pusat Kompos'     => FwReferenceData::centres()[$r['centre']] ?? '-',
            'Jenis Pergerakan' => FwStockData::TYPES[$r['type']][0] ?? '-',
            'Arah Pelarasan'   => $r['type'] === 'ADJUSTMENT' ? FwStockData::DIRECTIONS[$r['direction']] : '-',
            'Berat'            => number_format((float) $r['weight_kg'], 2) . ' kg',
            'Tarikh'           => fwReviewDateText($r['date']),
            'Penerima'         => $text((string) $r['recipient']),
            'Nilai Jualan'     => $r['sale_rm'] === null ? '-' : 'RM ' . number_format((float) $r['sale_rm'], 2),
            'No. Resit'        => $text((string) $r['receipt_no']),
            'Nota'             => $text((string) $r['note']),
            'Permohonan'       => $text((string) $r['request_no']),
        ];
    }
}

if (!function_exists('fwStockShown')) {
    /** The fields that apply to this type of movement, for the Lihat page. */
    function fwStockShown(array $r): array
    {
        $hide = match ($r['type']) {
            'ADJUSTMENT' => ['Penerima', 'Nilai Jualan', 'No. Resit'],
            'SALE'       => ['Arah Pelarasan'],
            default      => ['Arah Pelarasan', 'Nilai Jualan', 'No. Resit'],
        };
        if ($r['request_no'] === '') {
            $hide[] = 'Permohonan';
        }

        return array_diff_key(fwStockDetails($r), array_flip($hide));
    }
}
