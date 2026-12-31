<?php
declare(strict_types=1);

/**
 * FwCompostingData: the Pengkomposan records (URS C4), in fw_composting and fw_composting_receipt.
 *
 * Each record is the waste of one or more receipts put into one machine (about 24 hours), then
 * the compost that came out, by weight. These records do not go through the supervisors.
 *
 *   fw_composting          one row per record; status COMPOST_PROCESSING to COMPOST_DISTRIBUTION
 *   fw_composting_receipt  the receipts in it, each with its net weight when it went in (receipt_kg).
 *                          A receipt goes into one record only (unique key). The weight stays when the
 *                          receipt is corrected later (F17), until "Guna Berat Terkini" is pressed.
 *
 * New records get a number from ref_no_counters (ISISA/FW/KMP, one running number per year) in the
 * transaction that saves them, with audit('CREATED'). Changes go through update() with the old and
 * new values in the audits table (Record/RecordLog.php).
 */

require_once dirname(__DIR__) . '/Receipt/ReceiptData.php';
require_once dirname(__DIR__) . '/Record/RecordLog.php';

final class FwCompostingData
{
    private const COUNTER = 'ISISA/FW/KMP';

    /** Statuses (C4.7, ref_status). code => [label, badge] */
    public const STATUSES = [
        'COMPOST_PROCESSING'   => ['Sedang Diproses', 'info'],
        'COMPOST_READY'        => ['Siap', 'success'],
        'COMPOST_PACKING'      => ['Pembungkusan', 'neutral'],
        'COMPOST_DISTRIBUTION' => ['Edaran', 'neutral'],
    ];

    /** Fields a change can touch => column ('receipts' and 'receipt_kg' are rows of fw_composting_receipt). */
    private const COLUMNS = [
        'centre'     => 'facility_id',
        'machine'    => 'fw_compost_machine_id',
        'start_date' => 'composting_start_date',
        'end_date'   => 'composting_end_date',
        'input_kg'   => 'composting_input_kg',
        'output_kg'  => 'composting_output_kg',
        'note'       => 'composting_note',
        'status'     => 'ref_status_id',
    ];

    /** Received waste should go into a machine before this many days (waste over 48 hours may be rejected). */
    public const WAITING_DAYS = 2;

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $rows = null;

    public static function forget(): void
    {
        self::$rows = null;
    }

    /**
     * Every machine, active or not, from fw_compost_machine (managed on "Senarai Rujukan").
     *
     * @return array<string,array{centre:string,active:bool,added:bool}> machine code => details
     */
    public static function machines(): array
    {
        return FwReferenceData::records('machine');
    }

    /** Reference yield band in % (fw_setting YIELD_MIN_PCT / YIELD_MAX_PCT, F3). Outside it is a note, not an error. $date = the day the waste went in, '' = the band now. */
    public static function yieldMin(string $date = ''): int
    {
        return FwReferenceData::setting('YIELD_MIN_PCT', $date);
    }

    public static function yieldMax(string $date = ''): int
    {
        return FwReferenceData::setting('YIELD_MAX_PCT', $date);
    }

    /** Net weight of a receipt: received minus rejected (what goes into the machine). */
    public static function net(array $receipt): float
    {
        return round((float) $receipt['received_kg'] - (float) $receipt['rejected_kg'], 2);
    }

    /**
     * All composting records, oldest number first. receipt_kg = the net weight of each receipt when
     * it was put into the machine.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function rows(): array
    {
        if (self::$rows !== null) {
            return self::$rows;
        }
        $pdo = db();

        $receipts = [];
        foreach ($pdo->query(
            'SELECT cr.fw_composting_id, r.receipt_reference_no, cr.composting_receipt_net_kg
             FROM fw_composting_receipt cr JOIN fw_receipt r ON r.fw_receipt_id = cr.fw_receipt_id
             ORDER BY r.receipt_reference_no'
        ) as $r) {
            $receipts[(int) $r['fw_composting_id']][(string) $r['receipt_reference_no']] = (float) $r['composting_receipt_net_kg'];
        }
        $logs = FwRecordLog::byTable('fw_composting');

        $rows = [];
        foreach ($pdo->query(
            'SELECT k.fw_composting_id, k.composting_reference_no, f.facility_code AS centre, m.machine_code AS machine,
                    k.composting_start_date, k.composting_end_date, k.composting_input_kg, k.composting_output_kg,
                    k.composting_note, s.ref_status_code AS status, k.created_by, u.fullname, k.created_at, k.updated_at
             FROM fw_composting k
             JOIN facility f           ON f.facility_id = k.facility_id
             JOIN fw_compost_machine m ON m.fw_compost_machine_id = k.fw_compost_machine_id
             JOIN ref_status s         ON s.ref_status_id = k.ref_status_id
             LEFT JOIN users u         ON u.users_id = k.created_by
             ORDER BY k.composting_reference_no'
        ) as $r) {
            $id  = (int) $r['fw_composting_id'];
            $kg  = $receipts[$id] ?? [];
            $row = [
                'reference_no'    => (string) $r['composting_reference_no'],
                'centre'          => (string) $r['centre'],
                'machine'         => (string) $r['machine'],
                'start_date'      => (string) $r['composting_start_date'],
                'end_date'        => (string) ($r['composting_end_date'] ?? ''),
                'receipts'        => array_keys($kg),
                'receipt_kg'      => $kg,
                'input_kg'        => (float) $r['composting_input_kg'],
                'output_kg'       => $r['composting_output_kg'] !== null ? (float) $r['composting_output_kg'] : null,
                'note'            => (string) ($r['composting_note'] ?? ''),
                'status'          => (string) $r['status'],
                'created_by'      => $r['created_by'] !== null ? (int) $r['created_by'] : null,
                'created_by_name' => FwRecordLog::name((string) $r['fullname']),
                'created_at'      => substr((string) $r['created_at'], 0, 16),
                'updated_at'      => (string) $r['updated_at'],
                '_table'          => 'fw_composting',
                '_id'             => $id,
            ];
            $rows[] = FwRecordLog::history($row, $logs[$id] ?? [], self::COLUMNS + ['receipts' => 1, 'receipt_kg' => 1]);
        }

        return self::$rows = $rows;
    }

    /**
     * The net weight of each receipt in this record as it is now, or null when it is still what was
     * put into the machine. They differ when a receipt is corrected afterwards.
     *
     * @param  array<string,array<string,mixed>> $receipts receipts by reference number
     * @return array<string,float>|null
     */
    public static function correctedKg(array $row, array $receipts): ?array
    {
        $now     = [];
        $changed = false;
        foreach ($row['receipts'] as $id) {
            $then     = $row['receipt_kg'][$id] ?? null;
            $now[$id] = isset($receipts[$id]) ? self::net($receipts[$id]) : (float) $then;
            $changed  = $changed || ($then !== null && abs($now[$id] - $then) >= 0.005);
        }

        return $changed ? $now : null;
    }

    /** Days since the waste went into the machine, or null when the compost out is recorded. */
    public static function daysInMachine(array $row): ?int
    {
        return $row['output_kg'] !== null ? null : (int) date_diff(date_create((string) $row['start_date']), date_create(date('Y-m-d')))->format('%r%a');
    }

    /** It takes about 24 hours: from the second day, the compost out should have been recorded. */
    public static function machineOverdue(array $row): bool
    {
        return (self::daysInMachine($row) ?? 0) > 1;
    }

    /** Days since this waste was received. */
    public static function waitingDays(string $received): int
    {
        return (int) date_diff(date_create($received), date_create(date('Y-m-d')))->format('%r%a');
    }

    /**
     * When each machine was used. 'end' is '' while the waste is still inside.
     *
     * @param  string $except the record being edited
     * @return array<string,array<int,array{no:string,start:string,end:string}>> machine => batches
     */
    public static function machineBatches(string $except = ''): array
    {
        $out = [];
        foreach (self::rows() as $c) {
            if ($c['reference_no'] !== $except) {
                $out[$c['machine']][] = ['no' => (string) $c['reference_no'], 'start' => (string) $c['start_date'], 'end' => (string) $c['end_date']];
            }
        }

        return $out;
    }

    /**
     * Another batch that was in the same machine at the same time, or null. One still inside comes
     * first. One may go in on the day the other comes out.
     *
     * @param  string $end '' while the waste is still inside
     * @return array{no:string,start:string,end:string}|null
     */
    public static function machineClash(string $machine, string $start, string $end, string $except = ''): ?array
    {
        $found = null;
        foreach (self::machineBatches($except)[$machine] ?? [] as $b) {
            if (($end === '' || $b['start'] < $end) && ($b['end'] === '' || $start < $b['end'])) {
                if ($b['end'] === '') {
                    return $b;
                }
                $found ??= $b;
            }
        }

        return $found;
    }

    /** Yield in % (compost out / waste in), or null while still in the machine. */
    public static function yieldPct(array $row): ?float
    {
        return $row['output_kg'] !== null && $row['input_kg'] > 0 ? $row['output_kg'] / $row['input_kg'] * 100 : null;
    }

    /** Is this yield outside the reference band? Only a reminder, never an error (C4.6). */
    public static function yieldOutside(?float $yield, string $date = ''): bool
    {
        return $yield !== null && ($yield < self::yieldMin($date) || $yield > self::yieldMax($date));
    }

    /**
     * Which composting record each receipt went into (a receipt goes into one record only).
     *
     * @return array<string,string> receipt reference_no => composting reference_no
     */
    public static function usedReceipts(): array
    {
        $used = [];
        foreach (self::rows() as $c) {
            foreach ($c['receipts'] as $trm) {
                $used[$trm] = (string) $c['reference_no'];
            }
        }

        return $used;
    }

    /**
     * Receipts not in a machine yet (URS C4.4), newest first. A receipt sent back for
     * correction cannot be used until it is fixed, and one that was rejected in full has nothing
     * to put in a machine. Each row gets its net weight.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function waitingReceipts(): array
    {
        $used = self::usedReceipts();
        $out  = [];
        foreach (FwReceiptData::rows() as $r) {
            if (!isset($used[$r['reference_no']]) && $r['status'] !== 'NEEDS_CORRECTION') {
                $net = self::net($r);
                if ($net > 0) {
                    $out[] = $r + ['net_kg' => $net];
                }
            }
        }
        usort($out, static fn (array $a, array $b): int => [$b['date'], $a['reference_no']] <=> [$a['date'], $b['reference_no']]);

        return $out;
    }

    /** What the next reference number would look like (the real one is given out when saving). */
    public static function nextReferenceNo(): string
    {
        $year = (int) date('Y');

        return sprintf('KMP-%d-%04d', $year, FwReferenceData::nextNumber(self::COUNTER, $year, FwReferenceData::highestNumber('fw_composting', 'composting_reference_no', 'KMP', $year), false));
    }

    /** The values of the fields as columns (codes become IDs). */
    private static function columns(array $values): array
    {
        $out = [];
        foreach (array_intersect_key($values, self::COLUMNS) as $field => $value) {
            $out[self::COLUMNS[$field]] = match ($field) {
                'centre'   => FwReferenceData::idOf('centre', (string) $value),
                'machine'  => FwReferenceData::records('machine')[(string) $value]['id'] ?? throw new InvalidArgumentException('Unknown machine ' . $value),
                'status'   => FwReferenceData::statusId((string) $value),
                'end_date', 'note' => $value !== '' && $value !== null ? (string) $value : null,
                default    => $value,
            };
        }

        return $out;
    }

    /** Put the receipts of a record: receipt reference number => net weight when it went in. */
    private static function saveReceipts(int $id, array $receiptKg): void
    {
        $pdo = db();
        $pdo->prepare('DELETE FROM fw_composting_receipt WHERE fw_composting_id = ?')->execute([$id]);
        $find = $pdo->prepare('SELECT fw_receipt_id FROM fw_receipt WHERE receipt_reference_no = ?');
        foreach ($receiptKg as $refNo => $kg) {
            $find->execute([(string) $refNo]);
            $receiptId = $find->fetchColumn();
            if ($receiptId === false) {
                throw new InvalidArgumentException('Unknown receipt ' . $refNo);
            }
            FwReferenceData::insert('fw_composting_receipt', ['fw_composting_id' => $id, 'fw_receipt_id' => (int) $receiptId, 'composting_receipt_net_kg' => $kg, 'created_by' => currentUserId()]);
        }
    }

    /** Record a composting batch. $data: the fields, plus created_by. Returns its reference number. */
    public static function create(array $data): string
    {
        $refNo = FwReferenceData::transaction(static function () use ($data): string {
            $year  = (int) date('Y');
            $refNo = sprintf('KMP-%d-%04d', $year, FwReferenceData::nextNumber(self::COUNTER, $year, FwReferenceData::highestNumber('fw_composting', 'composting_reference_no', 'KMP', $year), true));
            $id    = FwReferenceData::insert('fw_composting', ['composting_reference_no' => $refNo] + self::columns($data) + ['created_by' => $data['created_by'] ?? currentUserId()]);
            self::saveReceipts($id, (array) $data['receipt_kg']);
            $fields = array_intersect_key($data, self::COLUMNS);
            audit('CREATED', 'fw_composting', $id, null, ['reference_no' => $refNo] + $fields + [
                'receipts'   => implode(',', (array) $data['receipts']),
                'receipt_kg' => json_encode($data['receipt_kg']),
            ]);

            return $refNo;
        });
        self::forget();

        return $refNo;
    }

    /** Save a change (Record/RecordPages.php, fwRecordSave): UPDATE and its history in one transaction. */
    public static function update(array $row, array $entry): void
    {
        FwReferenceData::transaction(static function () use ($row, $entry): void {
            FwReferenceData::update('fw_composting', 'fw_composting_id', $row['_id'], self::columns($entry['values']));
            if (isset($entry['values']['receipt_kg'])) {
                self::saveReceipts($row['_id'], (array) $entry['values']['receipt_kg']);
            }
            FwRecordLog::add('fw_composting', $row['_id'], $entry);
        });
        self::forget();
    }
}
