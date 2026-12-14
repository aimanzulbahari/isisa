<?php
declare(strict_types=1);

/**
 * ForgotPasswordModel: database queries for the "Lupa Kata Laluan" page (Forgot-Password.php).
 *
 * Only talks to the database. No sessions, redirects or HTML here.
 * Related tables: users, password_resets.
 */
final class ForgotPasswordModel
{
    /**
     * The ACTIVE account with this email, or null.
     *
     * @return array{users_id:int,fullname:string,email:string}|null
     */
    public static function findActiveByEmail(string $email): ?array
    {
        $stmt = db()->prepare(
            'SELECT users_id, fullname, email FROM users
             WHERE email = :email AND ref_status_id = :active LIMIT 1'
        );
        $stmt->execute(['email' => $email, 'active' => config('app.status')['ACTIVE']]);

        return $stmt->fetch() ?: null;
    }

    /** True when a link was already made for this user in the last $seconds. */
    public static function requestedRecently(int $userId, int $seconds): bool
    {
        // $seconds is our own number (never from the user). Both times come from the database clock.
        $stmt = db()->prepare(
            'SELECT 1 FROM password_resets
             WHERE users_id = :user AND created_at > (NOW() - INTERVAL ' . $seconds . ' SECOND) LIMIT 1'
        );
        $stmt->execute(['user' => $userId]);

        return $stmt->fetchColumn() !== false;
    }

    /** Older links of this user stop working: only the newest one is valid. */
    public static function cancelUnused(int $userId): void
    {
        db()->prepare('UPDATE password_resets SET used_at = :now WHERE users_id = :user AND used_at IS NULL')
            ->execute(['now' => date('Y-m-d H:i:s'), 'user' => $userId]);
    }

    /** Save a new link (only the hash of the token). Returns password_reset_id. */
    public static function create(int $userId, string $tokenHash, string $expiresAt, string $ip): int
    {
        db()->prepare(
            'INSERT INTO password_resets (users_id, token_hash, expires_at, ip_address)
             VALUES (:user, :hash, :expires, :ip)'
        )->execute(['user' => $userId, 'hash' => $tokenHash, 'expires' => $expiresAt, 'ip' => $ip]);

        return (int) db()->lastInsertId();
    }

    /** Remove a link whose email could not be sent, so the user can try again at once. */
    public static function delete(int $resetId): void
    {
        db()->prepare('DELETE FROM password_resets WHERE password_reset_id = :id')->execute(['id' => $resetId]);
    }
}
