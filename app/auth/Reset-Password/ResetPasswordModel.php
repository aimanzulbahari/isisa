<?php
declare(strict_types=1);

/**
 * ResetPasswordModel: database queries for the "Set Kata Laluan" page (Reset-Password.php).
 *
 * Only talks to the database. No sessions, redirects or HTML here.
 * Related tables: password_resets, users, sessions.
 */
final class ResetPasswordModel
{
    /**
     * The link that belongs to this token hash, only while it may still be used:
     * not used, not expired, and the account is ACTIVE.
     *
     * @return array{password_reset_id:int,users_id:int}|null
     */
    public static function findValid(string $tokenHash): ?array
    {
        $stmt = db()->prepare(
            'SELECT r.password_reset_id, r.users_id
             FROM password_resets r
             JOIN users u ON u.users_id = r.users_id
             WHERE r.token_hash = :hash AND r.used_at IS NULL AND r.expires_at > :now
               AND u.ref_status_id = :active
             LIMIT 1'
        );
        $stmt->execute(['hash' => $tokenHash, 'now' => date('Y-m-d H:i:s'), 'active' => config('app.status')['ACTIVE']]);

        return $stmt->fetch() ?: null;
    }

    /** Use up the link. False when it was already used (e.g. the form was sent twice). */
    public static function markUsed(int $resetId): bool
    {
        $stmt = db()->prepare(
            'UPDATE password_resets SET used_at = :now WHERE password_reset_id = :id AND used_at IS NULL'
        );
        $stmt->execute(['now' => date('Y-m-d H:i:s'), 'id' => $resetId]);

        return $stmt->rowCount() === 1;
    }

    public static function updatePassword(int $userId, string $passwordHash): void
    {
        db()->prepare('UPDATE users SET password = :password, updated_by = :user WHERE users_id = :id')
            ->execute(['password' => $passwordHash, 'user' => $userId, 'id' => $userId]);
    }

    /** End every login of this user: whoever knew the old password must log in again. */
    public static function deleteSessions(int $userId): void
    {
        db()->prepare('DELETE FROM sessions WHERE user_id = :user')->execute(['user' => $userId]);
    }
}
