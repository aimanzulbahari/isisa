<?php
declare(strict_types=1);

/**
 * FwActionData: what people did about each "Maklum Balas Tindakan" matter (table fw_action), with
 * each change in the audits table.
 *
 * The matters themselves are worked out from the records (Action/ActionModel.php); one row here per
 * matter that somebody took: who took it and when (Dalam tindakan), and who marked it done, when and
 * with what note (Selesai). A matter that came back after being marked done keeps the last note in
 * action_previous_note, with the person and time of that Selesai in action_done_by/action_done_at,
 * so that "taken by mistake" can put it back as it was.
 *
 * Every change checks that the row is still as the page saw it (its version: ID, updated_at and
 * number of changes), so that two people pressing at the same time cannot both take the same matter.
 */

require_once dirname(__DIR__) . '/Reference/ReferenceData.php';
require_once dirname(__DIR__) . '/Record/RecordLog.php';

final class FwActionData
{
    /** @var array<string,array<string,mixed>>|null */
    private static ?array $states = null;

    /**
     * key => state, in the shape the page uses: status, taken_by(_id), taken_at, done_by(_id), done_at,
     * note, count, before (the last Selesai, for a matter taken again after it came back), _version.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function states(): array
    {
        if (self::$states !== null) {
            return self::$states;
        }
        $rows = db()->query(
            'SELECT a.*, t.fullname AS taken_name, d.fullname AS done_name
               FROM fw_action a
               LEFT JOIN users t ON t.users_id = a.users_id
               LEFT JOIN users d ON d.users_id = a.action_done_by'
        )->fetchAll(PDO::FETCH_ASSOC);
        $changes = db()->query("SELECT auditable_id, COUNT(*) FROM audits WHERE auditable_type = 'fw_action' AND event = 'UPDATED' GROUP BY auditable_id")->fetchAll(PDO::FETCH_KEY_PAIR);

        $out = [];
        foreach ($rows as $r) {
            $at    = static fn (?string $d): string => $d === null ? '' : substr($d, 0, 16);
            $done  = ['done_by' => FwRecordLog::name((string) $r['done_name']), 'done_by_id' => $r['action_done_by'] === null ? null : (int) $r['action_done_by'], 'done_at' => $at($r['action_done_at'])];
            $state = [
                'status'      => (string) $r['action_status'],
                'taken_by'    => FwRecordLog::name((string) $r['taken_name']),
                'taken_by_id' => $r['users_id'] === null ? null : (int) $r['users_id'],
                'taken_at'    => $at($r['action_taken_at']),
                'note'        => (string) ($r['action_note'] ?? ''),
                'count'       => (int) $r['action_record_count'],
                '_version'    => self::version($r, (int) ($changes[$r['fw_action_id']] ?? 0)),
            ];
            if ($state['status'] === 'DONE') {
                $state += $done;
            } elseif ($r['action_previous_note'] !== null) {
                $state['before'] = ['status' => 'DONE', 'note' => (string) $r['action_previous_note'], 'count' => (int) $r['action_record_count']] + $done;
            }
            $out[(string) $r['action_alert_key']] = $state;
        }

        return self::$states = $out;
    }

    private static function version(array $row, int $changes): string
    {
        return $row['fw_action_id'] . '#' . $row['updated_at'] . '#' . $changes;
    }

    /**
     * Lock the matter's row and check it is still as the page saw it ($seen: its version, or null
     * when the page saw no row). Returns the row, or null when there is none.
     *
     * @return array<string,mixed>|null|false  false = changed meanwhile
     */
    private static function lock(string $key, ?string $seen): array|null|false
    {
        $stmt = db()->prepare('SELECT * FROM fw_action WHERE action_alert_key = ? FOR UPDATE');
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        $now = $row === null ? null : self::version($row, FwRecordLog::count('fw_action', (int) $row['fw_action_id']));

        return $now === $seen ? $row : false;
    }

    /** The audit shape of a row (short keys, only what matters). */
    private static function audited(array $row): array
    {
        return [
            'alert_key'     => $row['action_alert_key'] ?? null,
            'type'          => $row['action_type'] ?? null,
            'status'        => $row['action_status'] ?? null,
            'taken_by'      => $row['users_id'] ?? null,
            'taken_at'      => $row['action_taken_at'] ?? null,
            'done_by'       => $row['action_done_by'] ?? null,
            'done_at'       => $row['action_done_at'] ?? null,
            'note'          => $row['action_note'] ?? null,
            'count'         => $row['action_record_count'] ?? null,
            'previous_note' => $row['action_previous_note'] ?? null,
        ];
    }

    /** Write $cols to the matter's row (insert it when there is none), with its audit. */
    private static function write(string $key, ?array $row, array $cols): void
    {
        if ($row === null) {
            $id = FwReferenceData::insert('fw_action', $cols + ['action_alert_key' => $key, 'created_by' => currentUserId()]);
            audit('CREATED', 'fw_action', $id, null, self::audited($cols + ['action_alert_key' => $key]));
        } else {
            FwReferenceData::update('fw_action', 'fw_action_id', (int) $row['fw_action_id'], $cols);
            audit('UPDATED', 'fw_action', (int) $row['fw_action_id'], self::audited($row), self::audited(array_replace($row, $cols)));
        }
        self::$states = null;
    }

    /** Run $work on the locked row; false when the row changed since the page was opened. */
    private static function change(string $key, ?string $seen, callable $work): bool
    {
        return FwReferenceData::transaction(static function () use ($key, $seen, $work): bool {
            $row = self::lock($key, $seen);
            if ($row === false) {
                return false;
            }
            $work($row);

            return true;
        });
    }

    /** Baharu -> Dalam tindakan. $before = the last Selesai, for a matter that came back. */
    public static function take(string $key, string $type, int $userId, ?array $before, ?string $seen): bool
    {
        return self::change($key, $seen, static function (?array $row) use ($key, $type, $userId, $before): void {
            self::write($key, $row, [
                'action_type'          => $type,
                'action_status'        => 'IN_PROGRESS',
                'users_id'             => $userId,
                'action_taken_at'      => date('Y-m-d H:i:s'),
                'action_done_by'       => $before['done_by_id'] ?? null,
                'action_done_at'       => ($before['done_at'] ?? '') === '' ? null : $before['done_at'] . ':00',
                'action_note'          => null,
                'action_record_count'  => (int) ($before['count'] ?? 0),
                'action_previous_note' => $before['note'] ?? null,
            ]);
        });
    }

    /** Dalam tindakan -> Selesai. $count = how many records the matter was about (0 when it does not count them). */
    public static function done(string $key, int $userId, string $note, int $count, ?string $seen): bool
    {
        return self::change($key, $seen, static function (?array $row) use ($key, $userId, $note, $count): void {
            self::write($key, $row, [
                'action_status'        => 'DONE',
                'action_done_by'       => $userId,
                'action_done_at'       => date('Y-m-d H:i:s'),
                'action_note'          => $note,
                'action_record_count'  => $count,
                'action_previous_note' => null,
            ]);
        });
    }

    /** Taken by mistake: Baharu again, or, for a matter that had come back, Selesai as it was. */
    public static function release(string $key, ?string $seen): bool
    {
        return self::change($key, $seen, static function (?array $row) use ($key): void {
            if ($row === null) {
                return;
            }
            if ($row['action_previous_note'] === null) {
                db()->prepare('DELETE FROM fw_action WHERE fw_action_id = ?')->execute([$row['fw_action_id']]);
                audit('DELETED', 'fw_action', (int) $row['fw_action_id'], self::audited($row), null);
                self::$states = null;

                return;
            }
            // Who had taken it before: the old values of the change that took it again
            $stmt = db()->prepare("SELECT old_values FROM audits WHERE auditable_type = 'fw_action' AND auditable_id = ? AND event = 'UPDATED' ORDER BY audit_id DESC LIMIT 1");
            $stmt->execute([$row['fw_action_id']]);
            $old = json_decode((string) $stmt->fetchColumn(), true);
            self::write($key, $row, [
                'action_status'        => 'DONE',
                'users_id'             => is_array($old) && isset($old['taken_by']) ? (int) $old['taken_by'] : $row['action_done_by'],
                'action_taken_at'      => is_array($old) && isset($old['taken_at']) ? $old['taken_at'] : $row['action_done_at'],
                'action_note'          => $row['action_previous_note'],
                'action_previous_note' => null,
            ]);
        });
    }

    /** Marked done by mistake: Dalam tindakan again, with the same person and the note kept. */
    public static function reopen(string $key, ?string $seen): bool
    {
        return self::change($key, $seen, static function (?array $row) use ($key): void {
            if ($row !== null) {
                self::write($key, $row, ['action_status' => 'IN_PROGRESS', 'action_done_by' => null, 'action_done_at' => null]);
            }
        });
    }

    /** Read the rows again next time (after a change). */
    public static function forget(): void
    {
        self::$states = null;
    }
}
