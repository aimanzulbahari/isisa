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

    /** @return array<string,array{status:string,taken_by?:string,taken_at?:string,done_by?:string,done_at?:string,note?:string}> */
    public static function states(): array
    {
        $s = $_SESSION[self::SESSION_KEY] ?? [];

        return is_array($s) ? $s : [];
    }

    public static function take(string $key, string $user): void
    {
        $_SESSION[self::SESSION_KEY][$key] = ['status' => 'IN_PROGRESS', 'taken_by' => $user, 'taken_at' => date('Y-m-d H:i')];
    }

    public static function done(string $key, string $user, string $note): void
    {
        $_SESSION[self::SESSION_KEY][$key] = array_replace(self::states()[$key] ?? [], [
            'status' => 'DONE', 'done_by' => $user, 'done_at' => date('Y-m-d H:i'), 'note' => $note,
        ]);
    }
}
