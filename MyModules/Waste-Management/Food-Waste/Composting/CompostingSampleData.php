<?php
declare(strict_types=1);

/**
 * FwCompostingSampleData: TEMPORARY stand-in for the database of the Composting (Pengkomposan) pages.
 *
 * Until fw_composting, fw_composting_receipt and fw_compost_machine exist (draft in
 * D:\MySISA\db-sisa-makanan), the models read these sample records. They are made as in the
 * module mockup: each day, the receipts at a centre go into one of its machines (about 24 hours),
 * and the compost that comes out is recorded by weight. Records do not go through the
 * supervisors (URS C4).
 *
 * Built in on purpose: 13 Nov is still in the machines (no compost out yet), 14 Nov's receipts
 * are not in a machine yet ("Penerimaan belum dimasukkan ke mesin"), Pasar Seksyen 16 on 11 Nov
 * gave an unusually low yield with no note, and Pusat Kompos Zon C on 10 Nov a high one with a note.
 *
 * Records added with the form, and changes to records, are kept in the session only ($_SESSION).
 *
 * WHEN THE TABLES ARE READY: rewrite ListModel.php, NewModel.php and RecordModel.php as SQL
 * queries (same method names and return shapes), then delete this file.
 */

require_once dirname(__DIR__) . '/Receipt/ReceiptSampleData.php';

final class FwCompostingSampleData
{
    private const SESSION_KEY = 'fw_composting_sample';

    /** Statuses (C4.7, ref_status). code => [label, badge] */
    public const STATUSES = [
        'COMPOST_PROCESSING'   => ['Sedang Diproses', 'info'],
        'COMPOST_READY'        => ['Siap', 'success'],
        'COMPOST_PACKING'      => ['Pembungkusan', 'neutral'],
        'COMPOST_DISTRIBUTION' => ['Edaran', 'neutral'],
    ];

    /** Machines at each centre (future table fw_compost_machine). Real list comes from JKAKS (F2). */
    public const MACHINES = [
        'PK01' => ['M01', 'M02'],
        'PK02' => ['M03'],
        'PK03' => ['M04'],
        'PK04' => ['M05'],
        'PK05' => ['M06'],
        'PK06' => ['M07'],
        'PK07' => ['M08'],
        'PK08' => ['M09'],
        'PK09' => ['M10'],
    ];

    /**
     * Every machine, with the changes made on "Senarai Rujukan" (MACHINES are the starting list).
     *
     * @return array<string,array{centre:string,active:bool,added:bool}> machine code => details
     */
    public static function machines(): array
    {
        $defaults = [];
        foreach (self::MACHINES as $centre => $codes) {
            foreach ($codes as $code) {
                $defaults[$code] = ['centre' => $centre];
            }
        }

        return FwReferenceSampleData::records('machine', $defaults);
    }

    /** Reference yield band in % (fw_setting YIELD_MIN_PCT / YIELD_MAX_PCT, F3). Outside it is a note, not an error. $date = the day the waste went in, '' = the band now. */
    public static function yieldMin(string $date = ''): int
    {
        return FwReferenceSampleData::setting('YIELD_MIN_PCT', $date);
    }

    public static function yieldMax(string $date = ''): int
    {
        return FwReferenceSampleData::setting('YIELD_MAX_PCT', $date);
    }

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $fixed = null;

    /** Net weight of a receipt: received minus rejected (what goes into the machine). */
    public static function net(array $receipt): float
    {
        return round((float) $receipt['received_kg'] - (float) $receipt['rejected_kg'], 2);
    }

    private static function fixedRows(): array
    {
        if (self::$fixed !== null) {
            return self::$fixed;
        }

        // Group the sample receipts by centre + date (receipts of 14 Nov stay out: not in a machine yet)
        $groups = [];
        foreach (FwReceiptSampleData::sampleOnly() as $r) {
            if ($r['date'] >= '2026-11-14' || $r['status'] === 'NEEDS_CORRECTION') {
                continue;
            }
            $groups[$r['date'] . '|' . $r['centre']][] = $r;
        }
        ksort($groups);

        mt_srand(20261118);
        $between = static fn (float $a, float $b): float => $a + mt_rand() / mt_getrandmax() * ($b - $a);

        $rows = [];
        $seq  = 101;
        foreach ($groups as $key => $receipts) {
            [$day, $centre] = explode('|', $key);
            $machines = self::MACHINES[$centre] ?? ['M00'];
            $input    = round(array_sum(array_map([self::class, 'net'], $receipts)), 2);

            $yield = $between(0.27, 0.36);
            $note  = '';
            if ($centre === 'PK02' && $day === '2026-11-11') {
                $yield = 0.14;   // unusually low, no note: flagged in the list
            } elseif ($centre === 'PK06' && $day === '2026-11-10') {
                $yield = 0.45;
                $note  = 'Sisa sayur dan buah lebih kering; ditimbang semula oleh petugas.';
            }
            $processing = $day === '2026-11-13';

            $rows[] = [
                'reference_no' => sprintf('KMP-2026-%04d', $seq++),
                'centre'       => $centre,
                'machine'      => $machines[(int) substr($day, 8, 2) % count($machines)],
                'start_date'   => $day,
                'end_date'     => $processing ? '' : date('Y-m-d', strtotime($day . ' +1 day')),
                'receipts'     => array_column($receipts, 'reference_no'),
                'receipt_kg'   => array_combine(array_column($receipts, 'reference_no'), array_map([self::class, 'net'], $receipts)),
                'input_kg'     => $input,
                'output_kg'    => $processing ? null : round($input * $yield, 2),
                'note'         => $note,
                'status'       => match (true) {
                    $processing          => 'COMPOST_PROCESSING',
                    $day <= '2026-11-05' => 'COMPOST_DISTRIBUTION',
                    $day <= '2026-11-08' => 'COMPOST_PACKING',
                    default              => 'COMPOST_READY',
                },
            ];
        }
        mt_srand();

        return self::$fixed = $rows;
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

    /** The fixed sample records only (without the ones recorded in this session). */
    public static function sampleOnly(): array
    {
        return self::fixedRows();
    }

    /**
     * All composting records: the sample ones, then the ones recorded in this session, with the
     * changes of this session applied. receipt_kg = the net weight of each receipt when it was
     * put into the machine (future fw_composting_receipt; it stays when the receipt is corrected
     * later, F17, until somebody presses "Guna Berat Terkini" on the record page).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function rows(): array
    {
        $added = $_SESSION[self::SESSION_KEY] ?? [];

        return array_map(
            static fn (array $r): array => FwRecordSampleData::apply($r + ['receipt_kg' => []]),
            array_merge(self::fixedRows(), is_array($added) ? $added : [])
        );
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

    /** Received waste should go into a machine before this many days (waste over 48 hours may be rejected). */
    public const WAITING_DAYS = 2;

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
        foreach (FwReceiptSampleData::rows() as $r) {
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

    public static function nextReferenceNo(): string
    {
        $max = 0;
        foreach (self::rows() as $row) {
            $max = max($max, (int) substr((string) $row['reference_no'], 9));
        }

        return sprintf('KMP-%s-%04d', date('Y'), $max + 1);
    }

    /** Keep a new composting record in the session. Returns its reference number. */
    public static function add(array $data): string
    {
        $refNo = self::nextReferenceNo();
        $_SESSION[self::SESSION_KEY][] = $data + ['reference_no' => $refNo];

        return $refNo;
    }
}
