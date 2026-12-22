<?php
declare(strict_types=1);

/**
 * FwPremiseData: the premises, in the fw_premise table.
 *
 * Rows have the shape the pages were built with: reference_no, name, type, type_other, section,
 * contractor, centre, status, applied_date (codes, not IDs), created_by, created_by_name,
 * created_at, version, first, and _table / _id for Record/RecordPages.php. avg_kg is 0 here;
 * the pages put in the real average (FwCollectionData::averages()).
 *
 * The reference number (PRM-000123, format not final) is given out with the portal's
 * ref_no_counters, like app/api/refNo/programactivityRefNo.php, in the transaction that inserts
 * the premise. The counter never goes below the highest number already in fw_premise, so the
 * sample premises (PRM-000001 to PRM-000019) are never given out again.
 */

require_once dirname(__DIR__) . '/Reference/ReferenceData.php';
require_once dirname(__DIR__) . '/Record/RecordLog.php';

final class FwPremiseData
{
    private const COUNTER = 'ISISA/FW/PRM';   // ref_no_counters.prefix; year 0 = one running number for every year

    /** Premise status (URS C1.8, ref_status codes). code => [label, badge colour] */
    public const STATUSES = [
        'APPLIED'    => ['Dimohon', 'warning'],
        'ACTIVE'     => ['Aktif', 'success'],
        'NOT_ACTIVE' => ['Tidak aktif', 'neutral'],
    ];

    /** Field name => column, for the fields a form can change. */
    private const COLUMNS = [
        'name'         => 'premise_name',
        'type'         => 'ref_fw_premise_type_id',
        'type_other'   => 'premise_type_other',
        'section'      => 'ref_area_section_id',
        'contractor'   => 'contractor_company_id',
        'centre'       => 'facility_id',
        'status'       => 'ref_status_id',
        'applied_date' => 'premise_applied_date',
    ];

    private static ?array $rows = null;

    /** Labels of every premise type, as renamed on "Senarai Rujukan" (also switched-off ones, for old records). */
    public static function typeLabels(): array
    {
        return FwReferenceData::labels('premise_type');
    }

    /** Premise types offered in the form: the active ones, plus $keep (the type of a premise being edited). */
    public static function typeOptions(array $keep = []): array
    {
        return FwReferenceData::active('premise_type', $keep);
    }

    /**
     * Every premise, in reference number order.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function rows(): array
    {
        if (self::$rows === null) {
            $rows = db()->query(
                'SELECT p.fw_premise_id, p.premise_reference_no, p.premise_name, t.ref_fw_premise_type_code AS type,
                        p.premise_type_other, a.ref_area_section_code AS section, c.contractor_company_code AS contractor,
                        f.facility_code AS centre, s.ref_status_code AS status, p.premise_applied_date,
                        p.created_by, u.fullname AS created_by_name, p.created_at, p.updated_at
                 FROM fw_premise p
                 JOIN ref_fw_premise_type t ON t.ref_fw_premise_type_id = p.ref_fw_premise_type_id
                 JOIN ref_area_section a    ON a.ref_area_section_id = p.ref_area_section_id
                 JOIN contractor_company c  ON c.contractor_company_id = p.contractor_company_id
                 JOIN facility f            ON f.facility_id = p.facility_id
                 JOIN ref_status s          ON s.ref_status_id = p.ref_status_id
                 LEFT JOIN users u          ON u.users_id = p.created_by
                 ORDER BY p.premise_reference_no'
            )->fetchAll();

            self::$rows = array_map(static function (array $r): array {
                $name = trim((string) $r['created_by_name']);
                $row  = [
                    'reference_no'    => (string) $r['premise_reference_no'],
                    'name'            => (string) $r['premise_name'],
                    'type'            => (string) $r['type'],
                    'type_other'      => (string) ($r['premise_type_other'] ?? ''),
                    'section'         => (string) $r['section'],
                    'contractor'      => (string) $r['contractor'],
                    'centre'          => (string) $r['centre'],
                    'avg_kg'          => 0.0,
                    'status'          => (string) $r['status'],
                    'applied_date'    => $r['premise_applied_date'] !== null ? (string) $r['premise_applied_date'] : null,
                    'created_by'      => $r['created_by'] !== null ? (int) $r['created_by'] : null,
                    'created_by_name' => $name !== '' && ($name === mb_strtoupper($name) || $name === mb_strtolower($name)) ? properName($name) : $name,
                    'created_at'      => substr((string) $r['created_at'], 0, 16),
                    'version'         => (string) $r['updated_at'],
                    '_table'          => 'fw_premise',
                    '_id'             => (int) $r['fw_premise_id'],
                ];

                return $row + ['first' => $row];
            }, $rows);
        }

        return self::$rows;
    }

    /**
     * One premise by its reference number, or null. 'first' is the premise as it was registered
     * (its changes undone, newest first), for "Perjalanan Rekod".
     */
    public static function find(string $referenceNo): ?array
    {
        $row = array_column(self::rows(), null, 'reference_no')[$referenceNo] ?? null;
        if ($row === null) {
            return null;
        }
        $log   = FwRecordLog::entries('fw_premise', $row['_id']);
        $first = $row;
        foreach (array_reverse($log) as $entry) {
            $first = array_replace($first, array_intersect_key($entry['old'], self::COLUMNS));
        }
        unset($first['first']);

        return array_replace($row, ['first' => $first, 'version' => $row['version'] . '#' . count($log)]);
    }

    /** The highest number in fw_premise (PRM-000019 => 19). */
    private static function highestNumber(): int
    {
        return (int) db()->query("SELECT COALESCE(MAX(CAST(SUBSTRING(premise_reference_no, 5) AS UNSIGNED)), 0) FROM fw_premise WHERE premise_reference_no LIKE 'PRM-%'")->fetchColumn();
    }

    /** What the next reference number would look like (the real one is given out when saving). */
    public static function nextReferenceNo(): string
    {
        $stmt = db()->prepare('SELECT last_no FROM ref_no_counters WHERE prefix = ? AND year = 0');
        $stmt->execute([self::COUNTER]);

        return sprintf('PRM-%06d', max((int) $stmt->fetchColumn(), self::highestNumber()) + 1);
    }

    /** The values of the fields as columns (codes become IDs). */
    private static function columns(array $values): array
    {
        $out = [];
        foreach (array_intersect_key($values, self::COLUMNS) as $field => $value) {
            $out[self::COLUMNS[$field]] = match ($field) {
                'type'       => FwReferenceData::itemId('premise_type', (string) $value),
                'section'    => FwReferenceData::idOf('section', (string) $value),
                'contractor' => FwReferenceData::idOf('contractor', (string) $value),
                'centre'     => FwReferenceData::idOf('centre', (string) $value),
                'status'     => FwReferenceData::statusId((string) $value),
                'type_other' => $value !== '' ? (string) $value : null,
                default      => $value,
            };
        }

        return $out;
    }

    /** Register a premise. $data: the fields, plus created_by. Returns its reference number. */
    public static function create(array $data): string
    {
        $values = $data + ['applied_date' => $data['status'] === 'APPLIED' ? date('Y-m-d') : null];
        $pdo    = db();
        $pdo->beginTransaction();
        try {
            $highest = self::highestNumber();
            $pdo->prepare(
                'INSERT INTO ref_no_counters (prefix, year, last_no) VALUES (?, 0, LAST_INSERT_ID(? + 1))
                 ON DUPLICATE KEY UPDATE last_no = LAST_INSERT_ID(GREATEST(last_no, ?) + 1)'
            )->execute([self::COUNTER, $highest, $highest]);
            $refNo = sprintf('PRM-%06d', (int) $pdo->lastInsertId());

            $cols = ['premise_reference_no' => $refNo] + self::columns($values) + ['created_by' => $data['created_by'] ?? currentUserId()];
            $pdo->prepare(sprintf('INSERT INTO fw_premise (%s) VALUES (%s)', implode(', ', array_keys($cols)), implode(', ', array_fill(0, count($cols), '?'))))
                ->execute(array_values($cols));
            audit('CREATED', 'fw_premise', (int) $pdo->lastInsertId(), null, ['reference_no' => $refNo] + array_intersect_key($values, self::COLUMNS));
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::$rows = null;

        return $refNo;
    }

    /** Save a change that passed every check, with its history entry (Record/RecordPages.php). */
    public static function update(array $row, array $entry): void
    {
        $cols = self::columns($entry['values']);
        // Joins the transaction of Record/RecordPages.php fwRecordSaveEdit() (beginning a second
        // one made every premise edit fail with "There is already an active transaction")
        FwReferenceData::transaction(static function (PDO $pdo) use ($row, $entry, $cols): void {
            if ($cols !== []) {
                $pdo->prepare(sprintf('UPDATE fw_premise SET %s, updated_by = ? WHERE fw_premise_id = ?', implode(', ', array_map(static fn (string $c): string => "{$c} = ?", array_keys($cols)))))
                    ->execute([...array_values($cols), currentUserId(), $row['_id']]);
            }
            FwRecordLog::add('fw_premise', $row['_id'], $entry);
        });
        self::$rows = null;
    }
}
