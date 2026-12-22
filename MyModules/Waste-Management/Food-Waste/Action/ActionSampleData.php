<?php
declare(strict_types=1);

/**
 * FwActionSampleData: TEMPORARY store of what people did about each "Maklum Balas Tindakan"
 * matter: taken (Dalam tindakan) by whom and when, and marked done (Selesai) with a note.
 *
 * Kept in the session only ($_SESSION); disappears when the user logs out.
 *
 * WHEN THE TABLE IS READY: a table such as fw_action (alert_key, status, user_id, note,
 * taken_at, done_at), with each change in the portal's audits table; then delete this file.
 */
final class FwActionSampleData
{
    private const SESSION_KEY = 'fw_action';

    /** @return array<string,array{status:string,taken_by?:string,taken_by_id?:int,taken_at?:string,done_by?:string,done_by_id?:int,done_at?:string,note?:string,count?:int,before?:array<string,mixed>}> */
    public static function states(): array
    {
        $s = $_SESSION[self::SESSION_KEY] ?? [];

        return is_array($s) ? $s : [];
    }

    /** $before = what was done the last time, for a matter that came back (see FwActionModel::AGAIN_DAYS). */
    public static function take(string $key, string $user, int $userId, ?array $before = null): void
    {
        $_SESSION[self::SESSION_KEY][$key] = ['status' => 'IN_PROGRESS', 'taken_by' => $user, 'taken_by_id' => $userId, 'taken_at' => date('Y-m-d H:i')]
            + ($before === null ? [] : ['before' => $before]);
    }

    /** $count = how many records the matter was about (0 when it does not count them). */
    public static function done(string $key, string $user, int $userId, string $note, int $count = 0): void
    {
        $_SESSION[self::SESSION_KEY][$key] = array_replace(self::states()[$key] ?? [], [
            'status' => 'DONE', 'done_by' => $user, 'done_by_id' => $userId, 'done_at' => date('Y-m-d H:i'), 'note' => $note, 'count' => $count,
        ]);
    }

    /** Taken by mistake: the matter is Baharu again. */
    public static function release(string $key): void
    {
        $before = self::states()[$key]['before'] ?? null;
        unset($_SESSION[self::SESSION_KEY][$key]);
        if ($before !== null) {
            $_SESSION[self::SESSION_KEY][$key] = $before;   // it had come back: keep the last note
        }
    }

    /** Marked done by mistake: Dalam tindakan again, with the same person and the note kept. */
    public static function reopen(string $key): void
    {
        $state = self::states()[$key] ?? [];
        unset($state['done_by'], $state['done_by_id'], $state['done_at']);
        $_SESSION[self::SESSION_KEY][$key] = ['status' => 'IN_PROGRESS'] + $state;
    }
}
