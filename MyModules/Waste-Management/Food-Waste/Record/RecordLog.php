<?php
declare(strict_types=1);

/**
 * FwRecordLog: "Perjalanan Rekod" of the records kept in the database, from the portal's audits
 * table (URS D3). Used by Record/RecordPages.php for every record that has '_table' and '_id'.
 *
 * One change is one audit row, event UPDATED, auditable_type = the table, auditable_id = the ID.
 * old_values / new_values hold the fields that changed, under the names the pages use (name,
 * centre, status, ...) with CODES (PK01, ACTIVE) rather than database IDs, so the history can
 * be read without joins and stays true after a label is renamed. new_values also holds:
 *   _action   EDIT, APPROVE, OUTPUT, ... (how the timeline shows it)
 *   _changes  the changed fields as text, [{label, from, to}], as the user saw them
 *   _note     the note given with the change
 *   _title    "Pentadbir" when an administrator made it
 */

final class FwRecordLog
{
    /** The changes of any record, oldest first. */
    public static function of(array $row): array
    {
        return self::entries((string) $row['_table'], (int) $row['_id']);
    }

    /** Keep one change. Call it inside the transaction that updates the record. */
    public static function add(string $table, int $id, array $entry): void
    {
        // audit() compares values as text: a list (the reject reasons of a receipt) is kept as "A,B",
        // a map (the weight of each receipt in a composting record) as JSON
        $flat = static fn (array $v): array => array_map(static fn (mixed $x): mixed => !is_array($x) ? $x
            : (array_is_list($x) ? implode(',', $x) : json_encode($x, JSON_UNESCAPED_UNICODE)), $v);
        audit('UPDATED', $table, $id, $flat($entry['old']), $flat($entry['values']) + [
            '_action'  => $entry['action'],
            '_changes' => $entry['changes'],
            '_note'    => $entry['note'],
            '_title'   => $entry['title'],
        ]);
    }

    /**
     * The changes of one record, oldest first.
     *
     * @return array<int,array{action:string,values:array<string,mixed>,old:array<string,mixed>,changes:array<int,array{label:string,from:string,to:string}>,note:string,at:string,user_id:int,user_name:string,title:string}>
     */
    public static function entries(string $table, int $id): array
    {
        $stmt = db()->prepare(
            "SELECT a.user_id, a.old_values, a.new_values, a.created_at, u.fullname
             FROM audits a LEFT JOIN users u ON u.users_id = a.user_id
             WHERE a.auditable_type = :t AND a.auditable_id = :id AND a.event = 'UPDATED'
             ORDER BY a.audit_id"
        );
        $stmt->execute(['t' => $table, 'id' => $id]);

        return array_values(array_filter(array_map([self::class, 'entry'], $stmt->fetchAll())));
    }

    /**
     * The changes of every record of a table, in one query: ID => entries, oldest first.
     *
     * @return array<int,array<int,array<string,mixed>>>
     */
    public static function byTable(string $table): array
    {
        $stmt = db()->prepare(
            "SELECT a.auditable_id, a.user_id, a.old_values, a.new_values, a.created_at, u.fullname
             FROM audits a LEFT JOIN users u ON u.users_id = a.user_id
             WHERE a.auditable_type = :t AND a.event = 'UPDATED'
             ORDER BY a.audit_id"
        );
        $stmt->execute(['t' => $table]);
        $out = [];
        foreach ($stmt->fetchAll() as $r) {
            $entry = self::entry($r);
            if ($entry !== null) {
                $out[(int) $r['auditable_id']][] = $entry;
            }
        }

        return $out;
    }

    /**
     * Add 'first' (the record as it was saved, its changes undone newest first, for "Perjalanan
     * Rekod") and 'version' (changes with every save, so that a form opened before is refused).
     *
     * @param array<int,array<string,mixed>> $log    the record's entries, oldest first
     * @param array<string,mixed>            $fields the fields a change can touch (keys)
     */
    public static function history(array $row, array $log, array $fields): array
    {
        $first = $row;
        foreach (array_reverse($log) as $entry) {
            foreach (array_intersect_key($entry['old'], $fields) as $field => $old) {
                // Lists and maps were stored as text (add())
                if (is_array($row[$field] ?? null) && is_string($old)) {
                    $old = str_starts_with($old, '{') ? (json_decode($old, true) ?: []) : ($old === '' ? [] : explode(',', $old));
                }
                $first[$field] = $old;
            }
        }
        unset($first['first']);

        return array_replace($row, ['first' => $first, 'version' => $row['updated_at'] . '#' . count($log)]);
    }

    /** One audits row (user_id, old_values, new_values, created_at, fullname) as an entry, or null for a change made outside these pages. */
    public static function entry(array $r): ?array
    {
        $new = json_decode((string) $r['new_values'], true) ?: [];
        $old = json_decode((string) $r['old_values'], true) ?: [];
        if (!isset($new['_action'])) {
            return null;
        }

        return [
            'action'    => (string) $new['_action'],
            'values'    => array_diff_key($new, array_flip(['_action', '_changes', '_note', '_title'])),
            'old'       => $old,
            'changes'   => is_array($new['_changes'] ?? null) ? $new['_changes'] : [],
            'note'      => (string) ($new['_note'] ?? ''),
            'at'        => substr((string) $r['created_at'], 0, 16),
            'user_id'   => (int) $r['user_id'],
            'user_name' => self::name((string) $r['fullname']),
            'title'     => (string) ($new['_title'] ?? ''),
        ];
    }

    /** A user's name as the pages show it (names typed all in capitals or small letters are tidied). */
    public static function name(string $fullname): string
    {
        $name = trim($fullname);

        return $name !== '' && ($name === mb_strtoupper($name) || $name === mb_strtolower($name)) ? properName($name) : $name;
    }

    /** How many changes a record has had: part of its version, so that an old form is refused. */
    public static function count(string $table, int $id): int
    {
        $stmt = db()->prepare("SELECT COUNT(*) FROM audits WHERE auditable_type = :t AND auditable_id = :id AND event = 'UPDATED'");
        $stmt->execute(['t' => $table, 'id' => $id]);

        return (int) $stmt->fetchColumn();
    }
}
