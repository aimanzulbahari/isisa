<?php
declare(strict_types=1);

/**
 * FwStockSampleData: TEMPORARY stand-in for the database of the Stock (Stok & Agihan) pages.
 *
 * Until fw_stock_movement exists (draft in D:\MySISA\db-sisa-makanan), the models read these
 * sample records. Stock is kept by weight for each centre, not by batch (URS C5):
 *   balance = compost out of the machines (fw_composting, added automatically)
 *             + adjustments IN - movements OUT (sales, free distribution, internal use,
 *             adjustments OUT).
 * A movement OUT can never take more than the centre's balance (D4).
 *
 * The sample movements follow the module mockup (8 to 14 Nov 2026), including the two compost
 * requests already completed (MHN-2026-0009 and MHN-2026-0010, URS C6.6), a sale to a company
 * with no receipt number, and one stock adjustment.
 *
 * Records added with the form, and changes to records, are kept in the session only ($_SESSION).
 *
 * WHEN THE TABLE IS READY: rewrite ListModel.php, NewModel.php and RecordModel.php as SQL
 * queries (same method names and return shapes), then delete this file.
 */

require_once dirname(__DIR__) . '/Composting/CompostingSampleData.php';

final class FwStockSampleData
{
    private const SESSION_KEY = 'fw_stock_sample';

    /** Movement types (ref_fw_stock_movement_type, URS C5.2; adjustment F20). code => [label, badge] */
    public const TYPES = [
        'SALE'              => ['Jualan', 'info'],
        'FREE_DISTRIBUTION' => ['Agihan percuma', 'success'],
        'INTERNAL_USE'      => ['Guna dalaman', 'neutral'],
        'ADJUSTMENT'        => ['Pelarasan stok', 'warning'],
    ];

    /** Directions of an adjustment. Other movements are always OUT. */
    public const DIRECTIONS = [
        'OUT' => 'Kurang',
        'IN'  => 'Tambah',
    ];

    /** Recipients offered in the form; any other name can be typed (C5.5). */
    public const RECIPIENTS = [
        'Kebun komuniti Seksyen 8',
        'Kebun komuniti Seksyen 20',
        'Kebun Komuniti Surau Al Husna (Seksyen 20)',
        'Landskap MBSA (guna dalaman)',
        'Program MBSA',
        'Pembeli (jualan semasa acara)',
        'Orang awam',
    ];

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $fixed = null;

    private static function fixedRows(): array
    {
        if (self::$fixed !== null) {
            return self::$fixed;
        }

        $move = static fn (string $centre, string $date, string $type, float $kg, string $recipient, array $extra = []): array => $extra + [
            'centre'     => $centre,
            'date'       => $date,
            'type'       => $type,
            'direction'  => 'OUT',
            'weight_kg'  => $kg,
            'recipient'  => $recipient,
            'sale_rm'    => null,
            'receipt_no' => '',
            'note'       => '',
            'request_no' => '',
        ];

        $rows = [
            $move('PK01', '2026-11-07', 'FREE_DISTRIBUTION', 40.00, 'Kebun komuniti Seksyen 8', ['note' => 'Permohonan kebun komuniti', 'request_no' => 'MHN-2026-0009']),
            $move('PK01', '2026-11-08', 'SALE', 30.00, 'Pembeli (jualan semasa acara)', ['sale_rm' => 150.00, 'receipt_no' => 'R4417', 'note' => 'Hari Tanpa Kenderaan, Dataran MBSA']),
            $move('PK01', '2026-11-08', 'FREE_DISTRIBUTION', 15.00, 'Orang awam', ['note' => 'Hari Tanpa Kenderaan, Dataran MBSA']),
            $move('PK02', '2026-11-09', 'INTERNAL_USE', 25.00, 'Landskap MBSA (guna dalaman)', ['note' => 'Taman Tasik Shah Alam']),
            $move('PK06', '2026-11-10', 'SALE', 50.00, 'Nurseri Hijau Sdn. Bhd.', ['sale_rm' => 250.00]),
            $move('PK03', '2026-11-11', 'FREE_DISTRIBUTION', 20.00, 'Program MBSA', ['note' => 'Program gotong-royong Sungai Buloh']),
            $move('PK03', '2026-11-12', 'FREE_DISTRIBUTION', 25.00, 'Kebun Komuniti Surau Al Husna (Seksyen 20)', ['note' => 'Permohonan kebun komuniti', 'request_no' => 'MHN-2026-0010']),
            $move('PK04', '2026-11-12', 'INTERNAL_USE', 10.00, 'Landskap MBSA (guna dalaman)'),
            $move('PK05', '2026-11-13', 'ADJUSTMENT', 3.50, '', ['note' => 'Kompos basah dan rosak selepas hujan lebat; ditimbang semula.']),
            $move('PK07', '2026-11-13', 'FREE_DISTRIBUTION', 30.00, 'Kebun komuniti Seksyen 20', ['note' => 'Program kebun komuniti Seksyen 20']),
            $move('PK01', '2026-11-14', 'SALE', 12.00, 'Pembeli (jualan semasa acara)', ['sale_rm' => 60.00, 'receipt_no' => 'R4431', 'note' => 'Jualan kaunter']),
        ];

        foreach ($rows as $i => &$row) {
            $row = ['reference_no' => sprintf('STK-2026-%04d', 210 + $i)] + $row;
        }
        unset($row);

        return self::$fixed = $rows;
    }

    /** The fixed sample movements only (without the ones recorded in this session). */
    public static function sampleOnly(): array
    {
        return self::fixedRows();
    }

    /**
     * All stock movements: the sample ones, then the ones recorded in this session, with the
     * changes of this session applied.
     */
    public static function rows(): array
    {
        $added = $_SESSION[self::SESSION_KEY] ?? [];

        return array_map([FwRecordSampleData::class, 'apply'], array_merge(self::fixedRows(), is_array($added) ? $added : []));
    }

    /** Signed weight: + for an adjustment IN, - for everything that leaves the stock. */
    public static function signedKg(array $move): float
    {
        return $move['direction'] === 'IN' ? (float) $move['weight_kg'] : -(float) $move['weight_kg'];
    }

    /**
     * Stock of each centre, by weight.
     *   in       compost out of the machines (finished composting records)
     *   out      sales, free distribution and internal use
     *   adjusted adjustments (+ added, - removed)
     *   balance  in - out + adjusted
     *   last     date of the latest movement or finished compost ('' if none)
     *
     * $upTo limits everything to that date (used to check the sample data); '' means all.
     *
     * @param array<int,array<string,mixed>>|null $composting composting records (default: all)
     * @param array<int,array<string,mixed>>|null $moves stock movements (default: all)
     * @return array<string,array{in:float,out:float,adjusted:float,balance:float,last:string}>
     */
    public static function balances(?array $composting = null, ?array $moves = null, string $upTo = ''): array
    {
        $stock = [];
        foreach (array_keys(FwPremiseSampleData::CENTRES) as $code) {
            $stock[$code] = ['in' => 0.0, 'out' => 0.0, 'adjusted' => 0.0, 'balance' => 0.0, 'last' => ''];
        }

        foreach ($composting ?? FwCompostingSampleData::rows() as $c) {
            if ($c['output_kg'] === null || !isset($stock[$c['centre']]) || ($upTo !== '' && $c['end_date'] > $upTo)) {
                continue;
            }
            $stock[$c['centre']]['in']  += (float) $c['output_kg'];
            $stock[$c['centre']]['last'] = max($stock[$c['centre']]['last'], (string) $c['end_date']);
        }

        foreach ($moves ?? self::rows() as $m) {
            if (!isset($stock[$m['centre']]) || ($upTo !== '' && $m['date'] > $upTo)) {
                continue;
            }
            if ($m['type'] === 'ADJUSTMENT') {
                $stock[$m['centre']]['adjusted'] += self::signedKg($m);
            } else {
                $stock[$m['centre']]['out'] += (float) $m['weight_kg'];
            }
            $stock[$m['centre']]['last'] = max($stock[$m['centre']]['last'], (string) $m['date']);
        }

        foreach ($stock as &$s) {
            $s['in']       = round($s['in'], 2);
            $s['out']      = round($s['out'], 2);
            $s['adjusted'] = round($s['adjusted'], 2);
            $s['balance']  = round($s['in'] - $s['out'] + $s['adjusted'], 2);
        }
        unset($s);

        return $stock;
    }

    public static function nextReferenceNo(): string
    {
        $max = 0;
        foreach (self::rows() as $row) {
            $max = max($max, (int) substr((string) $row['reference_no'], 9));
        }

        return sprintf('STK-%s-%04d', date('Y'), $max + 1);
    }

    /** Keep a new movement in the session. Returns its reference number. */
    public static function add(array $data): string
    {
        $refNo = self::nextReferenceNo();
        $_SESSION[self::SESSION_KEY][] = $data + ['reference_no' => $refNo];

        return $refNo;
    }
}
