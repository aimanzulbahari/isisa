<?php
declare(strict_types=1);

/**
 * FwReviewLog: what has happened to a Kutipan or Penerimaan record after it was sent, in the
 * database (URS D1 to D3).
 *
 *   SUPPORT, RETURN, VERIFY  the two review levels: a row in fw_review_log, and the record's
 *                            status, *_supported_by/at and *_verified_by/at are updated.
 *   EDIT, ADMIN_EDIT         a correction (before / after "Disahkan"): the record is updated
 *                            and the old and new values go to the audits table (Record/RecordLog.php).
 *   ACKNOWLEDGE              the contractor confirms a receipt (C3.11): receipt_acknowledged_by/at + audits.
 *   MATCH                    the collections a receipt is compared with changed (Collection/ReceiptDiff.php): audits only.
 *
 * Entries have the shape the session log had: action, note, at (Y-m-d H:i), user_id, user_name,
 * title, and for edits values / old / changes; MATCH also has 'from'. A record is found by its
 * reference number: KUT-... is fw_collection, TRM-... is fw_receipt.
 */

require_once dirname(__DIR__) . '/Record/RecordLog.php';
require_once __DIR__ . '/ZoneData.php';

final class FwReviewLog
{
    /** Reference number prefix => [table, ID column, fw_review_log record type, column prefix] */
    private const TABLES = [
        'KUT-' => ['fw_collection', 'fw_collection_id', 'COLLECTION', 'collection'],
        'TRM-' => ['fw_receipt', 'fw_receipt_id', 'RECEIPT', 'receipt'],
    ];

    /** @var array<string,array<int,array<string,mixed>>>|null reference number => entries */
    private static ?array $all = null;

    /** Forget what was read, after a change. */
    public static function forget(): void
    {
        self::$all = null;
    }

    /** @return array{0:string,1:string,2:string,3:string} */
    private static function table(string $referenceNo): array
    {
        $table = self::TABLES[substr($referenceNo, 0, 4)] ?? null;
        if ($table === null) {
            throw new InvalidArgumentException("Bukan rekod Kutipan atau Penerimaan: {$referenceNo}");
        }

        return $table;
    }

    /**
     * Every entry of every collection and receipt, oldest first, by reference number.
     * Two queries per request, however many records a page shows.
     */
    private static function all(): array
    {
        if (self::$all !== null) {
            return self::$all;
        }
        $pdo    = db();
        $events = [];

        // Review actions. A level 1 title names the zone of the record's centre; "(cubaan)" marks
        // SUPERADMIN trying a role (Review/ReviewRules.php, fwReviewTryOptions).
        $rows = $pdo->query(
            "SELECT COALESCE(c.collection_reference_no, r.receipt_reference_no) AS ref, COALESCE(fc.facility_code, fr.facility_code) AS centre,
                    l.review_level, l.review_action, l.review_note, l.created_at, l.created_by, u.fullname, ro.ref_role_code AS role,
                    l.fw_review_log_id AS seq
             FROM fw_review_log l
             LEFT JOIN fw_collection c ON l.review_record_type = 'COLLECTION' AND c.fw_collection_id = l.review_record_id
             LEFT JOIN facility fc     ON fc.facility_id = c.facility_id
             LEFT JOIN fw_receipt r    ON l.review_record_type = 'RECEIPT' AND r.fw_receipt_id = l.review_record_id
             LEFT JOIN facility fr     ON fr.facility_id = r.facility_id
             LEFT JOIN users u         ON u.users_id = l.created_by
             LEFT JOIN ref_role ro     ON ro.ref_role_id = u.ref_role_id"
        )->fetchAll();
        foreach ($rows as $r) {
            $title = (int) $r['review_level'] === 2
                ? 'Ketua Unit'
                : 'Penyelia ' . (FwZoneData::name(FwZoneData::zoneOfCentre((string) $r['centre'])) ?: 'Zon');
            $events[(string) $r['ref']][] = [
                'action'    => (string) $r['review_action'],
                'level'     => (int) $r['review_level'],
                'note'      => (string) ($r['review_note'] ?? ''),
                'at'        => substr((string) $r['created_at'], 0, 16),
                'user_id'   => (int) $r['created_by'],
                'user_name' => FwRecordLog::name((string) $r['fullname']),
                'title'     => $title . ($r['role'] === 'SUPERADMIN' ? ' (cubaan)' : ''),
                'values'    => [],
                'old'       => [],
                'changes'   => [],
                '_sort'     => (string) $r['created_at'] . '|1|' . sprintf('%012d', $r['seq']),
            ];
        }

        // Edits, acknowledgements and matches, from audits
        $rows = $pdo->query(
            "SELECT COALESCE(c.collection_reference_no, r.receipt_reference_no) AS ref, a.audit_id,
                    a.user_id, a.old_values, a.new_values, a.created_at, u.fullname
             FROM audits a
             LEFT JOIN fw_collection c ON a.auditable_type = 'fw_collection' AND c.fw_collection_id = a.auditable_id
             LEFT JOIN fw_receipt r    ON a.auditable_type = 'fw_receipt' AND r.fw_receipt_id = a.auditable_id
             LEFT JOIN users u         ON u.users_id = a.user_id
             WHERE a.auditable_type IN ('fw_collection', 'fw_receipt') AND a.event = 'UPDATED'"
        )->fetchAll();
        foreach ($rows as $r) {
            $entry = FwRecordLog::entry($r);
            if ($entry === null || $r['ref'] === null) {
                continue;
            }
            if ($entry['action'] === 'MATCH') {
                $entry['from'] = (string) ($entry['values']['match_from'] ?? '');
                $entry['values'] = [];
            }
            if (isset($entry['values']['reasons']) && !is_array($entry['values']['reasons'])) {
                $entry['values']['reasons'] = array_values(array_filter(explode(',', (string) $entry['values']['reasons'])));
            }
            $events[(string) $r['ref']][] = $entry + ['_sort' => (string) $r['created_at'] . '|2|' . sprintf('%012d', $r['audit_id'])];
        }

        foreach ($events as &$list) {
            usort($list, static fn (array $a, array $b): int => strcmp($a['_sort'], $b['_sort']));
            $list = array_map(static fn (array $e): array => array_diff_key($e, ['_sort' => true]), $list);
        }
        unset($list);

        return self::$all = $events;
    }

    /**
     * What has happened to one record, oldest first.
     *
     * @return array<int,array<string,mixed>> each with action, note, at, user_id, user_name, title, values, old, changes
     */
    public static function log(string $referenceNo): array
    {
        return self::all()[$referenceNo] ?? [];
    }

    /**
     * Put the review details on a record read from the database.
     *
     * Adds: edited_by (users who corrected it before "Disahkan": they cannot review it),
     * supported_by (who gave the support it has now: he / she cannot also verify it), version
     * (changes with every action, so that a form opened before the action is refused) and zone.
     */
    public static function apply(array $row): array
    {
        $log = self::log((string) $row['reference_no']);

        $row['edited_by'] = array_values(array_unique(array_map(
            static fn (array $e): int => (int) $e['user_id'],
            array_filter($log, static fn (array $e): bool => $e['action'] === 'EDIT')
        )));
        $support = array_values(array_filter($log, static fn (array $e): bool => $e['action'] === 'SUPPORT'));
        $row['supported_by'] = $row['supported'] && $support !== [] ? (int) end($support)['user_id'] : null;
        $row['version'] = $row['updated_at'] . '#' . count($log);
        $row['zone']    = FwZoneData::zoneOfCentre((string) $row['centre']);

        return $row;
    }

    /**
     * Keep one action and change the record to match, in one transaction (or inside the caller's).
     * $entry: action, note, user_id, title; level for review actions; values / old / changes for
     * edits; from / changes for MATCH.
     */
    public static function add(string $referenceNo, array $entry): void
    {
        [$table, $idCol, $type, $col] = self::table($referenceNo);
        $pdo  = db();
        $stmt = $pdo->prepare("SELECT {$idCol} FROM {$table} WHERE {$col}_reference_no = ?");
        $stmt->execute([$referenceNo]);
        $id = (int) $stmt->fetchColumn();
        if ($id === 0) {
            throw new RuntimeException("Rekod {$referenceNo} tiada.");
        }
        $userId = (int) ($entry['user_id'] ?? currentUserId());

        $own = !$pdo->inTransaction();
        if ($own) {
            $pdo->beginTransaction();
        }
        try {
            $set = static function (array $cols) use ($pdo, $table, $idCol, $id, $userId): void {
                $cols['updated_by'] = $userId;
                $pdo->prepare(sprintf('UPDATE %s SET %s WHERE %s = ?', $table, implode(', ', array_map(static fn (string $c): string => "{$c} = ?", array_keys($cols))), $idCol))
                    ->execute([...array_values($cols), $id]);
            };
            $now = date('Y-m-d H:i:s');

            switch ($entry['action']) {
                case 'SUPPORT':
                    $set(["{$col}_supported_by" => $userId, "{$col}_supported_at" => $now]);
                    break;
                case 'VERIFY':
                    $set(['ref_status_id' => FwReferenceData::statusId('VERIFIED'), "{$col}_verified_by" => $userId, "{$col}_verified_at" => $now]);
                    break;
                case 'RETURN':
                    $set(['ref_status_id' => FwReferenceData::statusId('NEEDS_CORRECTION'), "{$col}_supported_by" => null, "{$col}_supported_at" => null]);
                    break;
                case 'EDIT':          // before "Disahkan": reviewed again from level 1 (D3)
                case 'ADMIN_EDIT':    // after "Disahkan", by the administrator: stays "Disahkan" (D3)
                    $cols = $type === 'COLLECTION' ? FwCollectionData::columns($entry['values']) : FwReceiptData::columns($entry['values'], $id);
                    if ($entry['action'] === 'EDIT') {
                        $cols += ['ref_status_id' => FwReferenceData::statusId('UNDER_REVIEW'), "{$col}_supported_by" => null, "{$col}_supported_at" => null];
                    }
                    if ($cols !== []) {
                        $set($cols);
                    }
                    FwRecordLog::add($table, $id, $entry + ['old' => [], 'changes' => [], 'title' => '']);
                    break;
                case 'ACKNOWLEDGE':   // review unchanged
                    $set(['receipt_acknowledged_by' => $userId, 'receipt_acknowledged_at' => $now]);
                    FwRecordLog::add($table, $id, ['values' => ['acknowledged' => true], 'old' => ['acknowledged' => false], 'changes' => []] + $entry + ['title' => '']);
                    break;
                case 'MATCH':         // nothing in the receipt itself changed
                    FwRecordLog::add($table, $id, ['values' => ['match_from' => (string) ($entry['from'] ?? '')], 'old' => []] + $entry + ['changes' => [], 'title' => '']);
                    break;
                default:
                    throw new InvalidArgumentException('Tindakan tidak dikenali: ' . $entry['action']);
            }
            if (in_array($entry['action'], ['SUPPORT', 'RETURN', 'VERIFY'], true)) {
                $pdo->prepare('INSERT INTO fw_review_log (review_record_type, review_record_id, review_level, review_action, review_note, created_by) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$type, $id, (int) $entry['level'], $entry['action'], ($entry['note'] ?? '') !== '' ? $entry['note'] : null, $userId]);
            }
            if (in_array($entry['action'], ['EDIT', 'ADMIN_EDIT'], true)) {
                FwCollectionData::relink();   // the date, centre or contractor may have changed
            }
            if ($own) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($own) {
                $pdo->rollBack();
            }
            throw $e;
        }
        FwCollectionData::forget();
    }
}
