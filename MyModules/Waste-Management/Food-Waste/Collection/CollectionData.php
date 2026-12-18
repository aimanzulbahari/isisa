<?php
declare(strict_types=1);

/**
 * FwCollectionData: the collections (Kutipan), in the fw_collection table.
 *
 * Rows have the shape the pages were built with, with CODES rather than IDs: reference_no, date,
 * premise, contractor, vehicle, weight_kg, method (WEIGHED / ESTIMATED), bins, centre, note,
 * submitted (Y-m-d), status, supported, created_by, created_by_name, created_at, updated_at,
 * late_days, _table / _id, and edited_by / version / zone from Review/ReviewLog.php.
 *
 * The reference number (KUT-2026-01234, format not final) comes from the portal's
 * ref_no_counters, one running number per year, given out in the transaction that inserts the
 * collection; it never goes below the highest number already in the table. A collection is
 * linked to the receipt of the same contractor, centre and date (fw_receipt_id, see relink()).
 */

require_once dirname(__DIR__) . '/Premise/PremiseData.php';
require_once dirname(__DIR__) . '/Review/ReviewLog.php';
require_once __DIR__ . '/../Receipt/ReceiptData.php';

final class FwCollectionData
{
    private const COUNTER = 'ISISA/FW/KUT';   // ref_no_counters.prefix, with the year

    /** Review status (URS D1, ref_status codes). code => [label, badge colour] */
    public const STATUSES = [
        'UNDER_REVIEW'     => ['Dalam Semakan', 'warning'],
        'NEEDS_CORRECTION' => ['Perlu Pembetulan', 'danger'],
        'VERIFIED'         => ['Disahkan', 'success'],
    ];

    /** How the weight was found (URS C2.7). */
    public const METHODS = ['WEIGHED' => 'Ditimbang', 'ESTIMATED' => 'Anggaran'];

    public const UNUSUAL_MIN = 3;   // UNUSUAL_MIN_COUNT (D4)
    public const UNUSUAL_MAD = 6;   // UNUSUAL_MAD_FACTOR

    /** Field name => column, for the fields a form can set. */
    private const COLUMNS = [
        'date'       => 'collection_date',
        'premise'    => 'fw_premise_id',
        'contractor' => 'contractor_company_id',
        'vehicle'    => 'vehicle_id',
        'weight_kg'  => 'collection_weight_kg',
        'method'     => 'collection_is_estimated',
        'bins'       => 'collection_bin_count',
        'centre'     => 'facility_id',
        'note'       => 'collection_note',
    ];

    private static ?array $rows = null;

    /** Forget what was read, after a change (also the receipts and their history). */
    public static function forget(): void
    {
        self::$rows = null;
        FwReceiptData::forget();
        FwReviewLog::forget();
    }

    /**
     * Every vehicle, active or not, from the vehicle table (managed on "Senarai Rujukan").
     *
     * @return array<string,array{contractor:string,type:string,capacity_kg:int,active:bool,added:bool,id:int}>
     */
    public static function vehicles(): array
    {
        return FwReferenceData::records('vehicle');
    }

    /** Days after the collection date to send the record; later is flagged (COLLECTION_DEADLINE_DAYS, D22). $date = date of the collection, '' = the limit now. */
    public static function deadlineDays(string $date = ''): int
    {
        return FwReferenceData::setting('COLLECTION_DEADLINE_DAYS', $date);
    }

    /** Unusual weight: above / below this multiple of the premise median (UNUSUAL_RATIO). $date = the day the weight was entered, '' = the limit now. */
    public static function unusualRatio(string $date = ''): int
    {
        return FwReferenceData::setting('UNUSUAL_RATIO', $date);
    }

    /**
     * Every collection, oldest first.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function rows(): array
    {
        if (self::$rows !== null) {
            return self::$rows;
        }
        $rows = db()->query(
            'SELECT c.fw_collection_id, c.collection_reference_no, c.collection_date, p.premise_reference_no AS premise,
                    k.contractor_company_code AS contractor, v.vehicle_registration_no AS vehicle, c.collection_weight_kg,
                    c.collection_is_estimated, c.collection_bin_count, f.facility_code AS centre, c.collection_note,
                    c.collection_submitted_at, c.collection_supported_at, s.ref_status_code AS status,
                    c.created_by, u.fullname AS created_by_name, c.created_at, c.updated_at
             FROM fw_collection c
             JOIN fw_premise p         ON p.fw_premise_id = c.fw_premise_id
             JOIN contractor_company k ON k.contractor_company_id = c.contractor_company_id
             JOIN vehicle v            ON v.vehicle_id = c.vehicle_id
             JOIN facility f           ON f.facility_id = c.facility_id
             JOIN ref_status s         ON s.ref_status_id = c.ref_status_id
             LEFT JOIN users u         ON u.users_id = c.created_by
             ORDER BY c.fw_collection_id'
        )->fetchAll();

        return self::$rows = array_map(static function (array $r): array {
            $row = [
                'reference_no'    => (string) $r['collection_reference_no'],
                'date'            => (string) $r['collection_date'],
                'premise'         => (string) $r['premise'],
                'contractor'      => (string) $r['contractor'],
                'vehicle'         => (string) $r['vehicle'],
                'weight_kg'       => (float) $r['collection_weight_kg'],
                'method'          => (int) $r['collection_is_estimated'] === 1 ? 'ESTIMATED' : 'WEIGHED',
                'bins'            => $r['collection_bin_count'] !== null ? (int) $r['collection_bin_count'] : null,
                'centre'          => (string) $r['centre'],
                'note'            => (string) ($r['collection_note'] ?? ''),
                'submitted'       => substr((string) $r['collection_submitted_at'], 0, 10),
                'status'          => (string) $r['status'],
                'supported'       => $r['collection_supported_at'] !== null,
                'created_by'      => $r['created_by'] !== null ? (int) $r['created_by'] : null,
                'created_by_name' => FwRecordLog::name((string) $r['created_by_name']),
                'created_at'      => substr((string) $r['created_at'], 0, 16),
                'updated_at'      => (string) $r['updated_at'],
                '_table'          => 'fw_collection',
                '_id'             => (int) $r['fw_collection_id'],
            ];
            $row = FwReviewLog::apply($row);

            return $row + ['late_days' => self::lateDays($row['date'], $row['submitted'])];
        }, $rows);
    }

    /** Days after the deadline that a record was sent (0 = on time). */
    public static function lateDays(string $date, string $submitted): int
    {
        $days = (int) ((strtotime($submitted) - strtotime($date)) / 86400);

        return max(0, $days - self::deadlineDays($date));
    }

    /**
     * Average weight of the verified collections of each premise (URS C1.7).
     *
     * @return array<string,float> premise => kg
     */
    public static function averages(): array
    {
        $kg = [];
        foreach (self::rows() as $r) {
            if ($r['status'] === 'VERIFIED') {
                $kg[$r['premise']][] = (float) $r['weight_kg'];
            }
        }

        return array_map(static fn (array $w): float => array_sum($w) / count($w), $kg);
    }

    /**
     * Median weight of a premise's verified collections, and the band outside which a new
     * weight is unusual (URS D4), with the limit of the day it was entered ('' = now). Null
     * when there are fewer than UNUSUAL_MIN verified ones.
     *
     * @return array{median:float,high:float,low:float,count:int}|null
     */
    public static function weightBand(string $premise, string $entered = ''): ?array
    {
        $w = array_column(array_filter(self::rows(), static fn (array $r): bool => $r['premise'] === $premise && $r['status'] === 'VERIFIED'), 'weight_kg');
        if (count($w) < self::UNUSUAL_MIN) {
            return null;
        }
        $median = static function (array $a): float {
            sort($a);
            $n = count($a);
            $m = intdiv($n, 2);

            return $n % 2 ? (float) $a[$m] : ($a[$m - 1] + $a[$m]) / 2;
        };
        $med   = $median($w);
        $ratio = self::unusualRatio($entered);
        $mad   = $median(array_map(static fn (float $x): float => abs($x - $med), $w));

        return [
            'median' => $med,
            'high'   => max($med + self::UNUSUAL_MAD * $mad, $med * $ratio),
            'low'    => $med / $ratio,
            'count'  => count($w),
        ];
    }

    /** The highest number of this year's collections (KUT-2026-01380 => 1380). */
    private static function highestNumber(int $year): int
    {
        $stmt = db()->prepare('SELECT COALESCE(MAX(CAST(SUBSTRING(collection_reference_no, 10) AS UNSIGNED)), 0) FROM fw_collection WHERE collection_reference_no LIKE ?');
        $stmt->execute(["KUT-{$year}-%"]);

        return (int) $stmt->fetchColumn();
    }

    /** What the next reference number would look like (the real one is given out when saving). */
    public static function nextReferenceNo(): string
    {
        $year = (int) date('Y');

        return sprintf('KUT-%d-%05d', $year, FwReferenceData::nextNumber(self::COUNTER, $year, self::highestNumber($year), false));
    }

    /** The values of the fields as columns (codes become IDs). Also used for edits (Review/ReviewLog.php). */
    public static function columns(array $values): array
    {
        $out = [];
        foreach (array_intersect_key($values, self::COLUMNS) as $field => $value) {
            $out[self::COLUMNS[$field]] = match ($field) {
                'premise'    => array_column(FwPremiseData::rows(), '_id', 'reference_no')[(string) $value] ?? throw new RuntimeException("Premis {$value} tiada."),
                'contractor' => FwReferenceData::idOf('contractor', (string) $value),
                'vehicle'    => self::vehicles()[(string) $value]['id'] ?? throw new RuntimeException("Kenderaan {$value} tiada."),
                'centre'     => FwReferenceData::idOf('centre', (string) $value),
                'method'     => $value === 'ESTIMATED' ? 1 : 0,
                'note'       => (string) $value !== '' ? (string) $value : null,
                default      => $value,
            };
        }

        return $out;
    }

    /** Record one collection. $data: the fields, plus created_by. Returns its reference number. */
    public static function create(array $data): string
    {
        return self::createAll([$data])[0];
    }

    /**
     * Record several collections at once (Kemasukan Harian): all of them, or none.
     *
     * @param  array<int,array<string,mixed>> $rows
     * @return string[] their reference numbers
     */
    public static function createAll(array $rows): array
    {
        $pdo   = db();
        $year  = (int) date('Y');
        $today = date('Y-m-d');
        $saved = [];
        $pdo->beginTransaction();
        try {
            foreach ($rows as $data) {
                $refNo = sprintf('KUT-%d-%05d', $year, FwReferenceData::nextNumber(self::COUNTER, $year, self::highestNumber($year), true));
                $cols  = ['collection_reference_no' => $refNo] + self::columns($data) + [
                    'collection_submitted_at' => date('Y-m-d H:i:s'),
                    'collection_is_late'      => self::lateDays((string) $data['date'], $today) > 0 ? 1 : 0,
                    'created_by'              => $data['created_by'] ?? currentUserId(),
                    'ref_status_id'           => FwReferenceData::statusId('UNDER_REVIEW'),   // waits for the zone supervisor (D2)
                ];
                $pdo->prepare(sprintf('INSERT INTO fw_collection (%s) VALUES (%s)', implode(', ', array_keys($cols)), implode(', ', array_fill(0, count($cols), '?'))))
                    ->execute(array_values($cols));
                audit('CREATED', 'fw_collection', (int) $pdo->lastInsertId(), null, ['reference_no' => $refNo] + array_intersect_key($data, self::COLUMNS));
                $saved[] = $refNo;
            }
            self::relink();
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::forget();

        return $saved;
    }

    /**
     * Link every collection to the receipt of the same contractor, centre and date (or to none).
     * Run after a collection or receipt is added or its date, centre or contractor changes.
     */
    public static function relink(): void
    {
        db()->exec(
            'UPDATE fw_collection c
             LEFT JOIN fw_receipt r ON r.contractor_company_id = c.contractor_company_id
                                   AND r.facility_id = c.facility_id AND r.receipt_date = c.collection_date
             SET c.fw_receipt_id = r.fw_receipt_id'
        );
    }
}
