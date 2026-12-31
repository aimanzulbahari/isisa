<?php
declare(strict_types=1);

/**
 * FwStockData: the Stok & Agihan movements (URS C5), in fw_stock_movement.
 *
 * Stock is kept by weight for each centre, not by batch:
 *   balance = compost out of the machines (fw_composting, added automatically)
 *             + adjustments IN - movements OUT (sales, free distribution, internal use,
 *             adjustments OUT).
 * A movement OUT can never take more than the centre's balance (D4). The pages check it first;
 * create() and update() check it again inside their transaction, with the centre's facility row
 * locked, so that two people saving at the same time cannot both take the last compost.
 *
 * A free distribution made for a compost request is linked to it (fw_compost_request_id). New
 * movements get a number from ref_no_counters (ISISA/FW/STK, one running number per year) in the
 * transaction that saves them, with audit('CREATED'); changes go through update() with the old and
 * new values in the audits table (Record/RecordLog.php).
 */

require_once dirname(__DIR__) . '/Composting/CompostingData.php';

/** A movement would take a centre's stock below zero: found again inside the saving transaction. The message can be shown. */
final class FwStockShortage extends RuntimeException
{
}

final class FwStockData
{
    private const COUNTER = 'ISISA/FW/STK';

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

    /** Fields a change can touch => column. 'note' is the event note, or the reason of an adjustment. */
    private const COLUMNS = [
        'centre'     => 'facility_id',
        'type'       => 'ref_fw_stock_movement_type_id',
        'date'       => 'stock_date',
        'direction'  => 'stock_direction',
        'weight_kg'  => 'stock_weight_kg',
        'recipient'  => 'stock_recipient',
        'sale_rm'    => 'stock_sale_value_rm',
        'receipt_no' => 'stock_receipt_no',
        'note'       => 'stock_event_note',
        'request_no' => 'fw_compost_request_id',
    ];

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $rows = null;

    public static function forget(): void
    {
        self::$rows = null;
        if (class_exists('FwRequestData', false)) {
            FwRequestData::forget();   // its delivered weight and date come from the movement
        }
    }

    /** All stock movements, oldest number first. */
    public static function rows(): array
    {
        if (self::$rows !== null) {
            return self::$rows;
        }
        $logs = FwRecordLog::byTable('fw_stock_movement');
        $rows = [];
        foreach (db()->query(
            'SELECT m.fw_stock_movement_id, m.stock_reference_no, f.facility_code AS centre, t.ref_fw_stock_movement_type_code AS type,
                    m.stock_date, m.stock_direction, m.stock_weight_kg, m.stock_recipient, m.stock_sale_value_rm, m.stock_receipt_no,
                    COALESCE(m.stock_adjustment_reason, m.stock_event_note) AS note, q.request_reference_no,
                    m.created_by, u.fullname, m.created_at, m.updated_at
             FROM fw_stock_movement m
             JOIN facility f                   ON f.facility_id = m.facility_id
             JOIN ref_fw_stock_movement_type t ON t.ref_fw_stock_movement_type_id = m.ref_fw_stock_movement_type_id
             LEFT JOIN fw_compost_request q    ON q.fw_compost_request_id = m.fw_compost_request_id
             LEFT JOIN users u                 ON u.users_id = m.created_by
             ORDER BY m.stock_reference_no'
        ) as $r) {
            $id  = (int) $r['fw_stock_movement_id'];
            $row = [
                'reference_no'    => (string) $r['stock_reference_no'],
                'centre'          => (string) $r['centre'],
                'date'            => (string) $r['stock_date'],
                'type'            => (string) $r['type'],
                'direction'       => (string) $r['stock_direction'],
                'weight_kg'       => (float) $r['stock_weight_kg'],
                'recipient'       => (string) ($r['stock_recipient'] ?? ''),
                'sale_rm'         => $r['stock_sale_value_rm'] !== null ? (float) $r['stock_sale_value_rm'] : null,
                'receipt_no'      => (string) ($r['stock_receipt_no'] ?? ''),
                'note'            => (string) ($r['note'] ?? ''),
                'request_no'      => (string) ($r['request_reference_no'] ?? ''),
                'created_by'      => $r['created_by'] !== null ? (int) $r['created_by'] : null,
                'created_by_name' => FwRecordLog::name((string) $r['fullname']),
                'created_at'      => substr((string) $r['created_at'], 0, 16),
                'updated_at'      => (string) $r['updated_at'],
                '_table'          => 'fw_stock_movement',
                '_id'             => $id,
            ];
            $rows[] = FwRecordLog::history($row, $logs[$id] ?? [], self::COLUMNS);
        }

        return self::$rows = $rows;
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
        foreach (array_keys(FwReferenceData::centres()) as $code) {
            $stock[$code] = ['in' => 0.0, 'out' => 0.0, 'adjusted' => 0.0, 'balance' => 0.0, 'last' => ''];
        }

        foreach ($composting ?? FwCompostingData::rows() as $c) {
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

    /**
     * Each centre's balance at the end of every day on which it changed, oldest first.
     *
     * @param array<int,array<string,mixed>>|null $composting composting records (default: all)
     * @param array<int,array<string,mixed>>|null $moves stock movements (default: all)
     * @return array<string,array<int,array{0:string,1:float}>> centre => [[date, balance], ...]
     */
    public static function daily(?array $composting = null, ?array $moves = null): array
    {
        $change = array_fill_keys(array_keys(FwReferenceData::centres()), []);
        foreach ($composting ?? FwCompostingData::rows() as $c) {
            if ($c['output_kg'] !== null && isset($change[$c['centre']])) {
                $change[$c['centre']][$c['end_date']] = ($change[$c['centre']][$c['end_date']] ?? 0.0) + (float) $c['output_kg'];
            }
        }
        foreach ($moves ?? self::rows() as $m) {
            if (isset($change[$m['centre']])) {
                $change[$m['centre']][$m['date']] = ($change[$m['centre']][$m['date']] ?? 0.0) + self::signedKg($m);
            }
        }

        return array_map(static function (array $days): array {
            ksort($days);
            $balance = 0.0;
            $out     = [];
            foreach ($days as $date => $kg) {
                $balance += $kg;
                $out[]    = [(string) $date, round($balance, 2)];
            }

            return $out;
        }, $change);
    }

    /**
     * The most that can leave on $date: the lowest balance from that day on, because compost that
     * left later must still have been there. With '' the lowest balance ever (0 or less).
     *
     * @param array<int,array{0:string,1:float}> $days one centre of daily()
     */
    public static function lowest(array $days, string $date = ''): float
    {
        $start = 0.0;
        $later = [];
        foreach ($days as [$day, $balance]) {
            if ($date !== '' && $day <= $date) {
                $start = $balance;
            } else {
                $later[] = $balance;
            }
        }

        return min([$start, ...$later]);
    }

    /** A receipt number without capitals or spaces, to compare ("R 4417" = "r4417"). */
    public static function receiptKey(string $receiptNo): string
    {
        return mb_strtolower(preg_replace('/\s+/u', '', $receiptNo) ?? '');
    }

    /**
     * The sales recorded under each receipt number. $except = the movement being edited.
     *
     * @return array<string,string[]> receiptKey() => reference numbers
     */
    public static function receipts(string $except = ''): array
    {
        $out = [];
        foreach (self::rows() as $m) {
            $key = self::receiptKey((string) $m['receipt_no']);
            if ($m['type'] === 'SALE' && $key !== '' && $m['reference_no'] !== $except) {
                $out[$key][] = (string) $m['reference_no'];
            }
        }

        return $out;
    }

    /** Other sales with the same receipt number as this movement. */
    public static function sameReceipt(array $move): array
    {
        return $move['type'] === 'SALE' ? (self::receipts((string) $move['reference_no'])[self::receiptKey((string) $move['receipt_no'])] ?? []) : [];
    }

    /** What the next reference number would look like (the real one is given out when saving). */
    public static function nextReferenceNo(): string
    {
        $year = (int) date('Y');

        return sprintf('STK-%d-%04d', $year, FwReferenceData::nextNumber(self::COUNTER, $year, FwReferenceData::highestNumber('fw_stock_movement', 'stock_reference_no', 'STK', $year), false));
    }

    /**
     * The values of the fields as columns (codes become IDs). The note goes to the column of the
     * movement's type: the reason of an adjustment, or the event note of the others.
     *
     * @param array<string,mixed> $row the movement as it is now ([] for a new one)
     */
    private static function columns(array $values, array $row = []): array
    {
        $out = [];
        foreach (array_intersect_key($values, self::COLUMNS) as $field => $value) {
            $out[self::COLUMNS[$field]] = match ($field) {
                'centre'     => FwReferenceData::idOf('centre', (string) $value),
                'type'       => self::typeId((string) $value),
                'request_no' => $value !== '' ? self::requestId((string) $value) : null,
                'recipient', 'receipt_no', 'note' => $value !== '' && $value !== null ? (string) $value : null,
                default      => $value,
            };
        }
        if (isset($values['note']) || isset($values['type'])) {
            $type = (string) ($values['type'] ?? $row['type']);
            $note = (string) ($values['note'] ?? $row['note'] ?? '');
            $out['stock_event_note']        = $type !== 'ADJUSTMENT' && $note !== '' ? $note : null;
            $out['stock_adjustment_reason'] = $type === 'ADJUSTMENT' && $note !== '' ? $note : null;
        }

        return $out;
    }

    private static function typeId(string $code): int
    {
        $stmt = db()->prepare('SELECT ref_fw_stock_movement_type_id FROM ref_fw_stock_movement_type WHERE ref_fw_stock_movement_type_code = ?');
        $stmt->execute([$code]);

        return (int) ($stmt->fetchColumn() ?: throw new InvalidArgumentException('Unknown movement type ' . $code));
    }

    private static function requestId(string $referenceNo): int
    {
        $stmt = db()->prepare('SELECT fw_compost_request_id FROM fw_compost_request WHERE request_reference_no = ?');
        $stmt->execute([$referenceNo]);

        return (int) ($stmt->fetchColumn() ?: throw new InvalidArgumentException('Unknown request ' . $referenceNo));
    }

    /**
     * Lock the centres' facility rows until the transaction ends, and return the lowest balance each
     * ever has, read afresh. Call it before and after writing: see guard().
     *
     * @param  string[] $centres
     * @return array<string,float>
     */
    private static function lowestNow(array $centres): array
    {
        $centres = array_values(array_unique($centres));
        $stmt = db()->prepare(sprintf('SELECT facility_id FROM facility WHERE facility_code IN (%s) FOR UPDATE', implode(', ', array_fill(0, count($centres), '?'))));
        $stmt->execute($centres);
        self::$rows = null;
        FwCompostingData::forget();
        $daily = self::daily();

        return array_combine($centres, array_map(static fn (string $c): float => self::lowest($daily[$c] ?? []), $centres));
    }

    /** Refuse the change when a centre's stock now goes lower than zero (or lower than it already was). */
    private static function guard(array $before): void
    {
        foreach (self::lowestNow(array_keys($before)) as $centre => $after) {
            if ($after < min(0.0, $before[$centre]) - 0.005) {
                throw new FwStockShortage(sprintf('Tidak disimpan: stok %s tidak mencukupi, kerana rekod lain baru sahaja disimpan. Sila semak baki terkini dan cuba lagi.', FwReferenceData::centres()[$centre] ?? $centre));
            }
        }
    }

    /** Record a movement. $data: the fields, plus created_by. Returns its reference number. @throws FwStockShortage */
    public static function create(array $data): string
    {
        $refNo = FwReferenceData::transaction(static function () use ($data): string {
            $before = self::lowestNow([(string) $data['centre']]);
            $year  = (int) date('Y');
            $refNo = sprintf('STK-%d-%04d', $year, FwReferenceData::nextNumber(self::COUNTER, $year, FwReferenceData::highestNumber('fw_stock_movement', 'stock_reference_no', 'STK', $year), true));
            $id    = FwReferenceData::insert('fw_stock_movement', ['stock_reference_no' => $refNo] + self::columns($data) + ['created_by' => $data['created_by'] ?? currentUserId()]);
            audit('CREATED', 'fw_stock_movement', $id, null, ['reference_no' => $refNo] + array_intersect_key($data, self::COLUMNS));
            self::guard($before);

            return $refNo;
        });
        self::forget();

        return $refNo;
    }

    /** Save a change (Record/RecordPages.php, fwRecordSave): UPDATE and its history in one transaction. @throws FwStockShortage */
    public static function update(array $row, array $entry): void
    {
        FwReferenceData::transaction(static function () use ($row, $entry): void {
            $before = self::lowestNow([(string) $row['centre'], (string) ($entry['values']['centre'] ?? $row['centre'])]);
            FwReferenceData::update('fw_stock_movement', 'fw_stock_movement_id', $row['_id'], self::columns($entry['values'], $row));
            FwRecordLog::add('fw_stock_movement', $row['_id'], $entry);
            self::guard($before);
        });
        self::forget();
    }
}
