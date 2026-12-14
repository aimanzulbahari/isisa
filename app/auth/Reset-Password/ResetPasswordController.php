<?php
declare(strict_types=1);

/**
 * ResetPasswordController: the logic of the "Set Kata Laluan" page (Reset-Password.php?token=...).
 *
 * Reset-Password.php calls handleResetPassword() once. The function:
 *   - on a normal page view: checks the link; a wrong, used or expired link goes to
 *     "Lupa Kata Laluan" with a message
 *   - on a form submit (POST; inputs "token", "password", "password_confirmation"): saves the
 *     new password, then ALWAYS redirects (Post/Redirect/Get):
 *       success -> Login with a message
 *       failure -> back to this page with the message
 *
 * After a successful reset every login of that user is ended (table: sessions).
 * CSRF is already checked by core/includes/csrf.php.
 * Audit log (auditable_type = users): PASSWORD_RESET. The password is never logged.
 */

require_once __DIR__ . '/ResetPasswordModel.php';

const RESET_PASSWORD_MAX     = 72; // bcrypt ignores anything longer
const RESET_PASSWORD_INVALID = 'Pautan tidak sah atau telah luput. Sila minta pautan baharu.';

if (!function_exists('resetPasswordInvalid')) {
    /** The link cannot be used: send the visitor to ask for a new one. */
    function resetPasswordInvalid(): never
    {
        $_SESSION['forgot_flash'] = ['type' => 'danger', 'message' => RESET_PASSWORD_INVALID, 'old_email' => ''];

        redirect(routeUrl('forgot-password'), 303);
    }
}

if (!function_exists('resetPasswordBack')) {
    /** The new password was refused: keep the message and go back to the same link. */
    function resetPasswordBack(string $token, string $message): never
    {
        $_SESSION['reset_flash'] = ['type' => 'danger', 'message' => $message];

        redirect(routeUrl('reset-password', ['token' => $token]), 303);
    }
}

if (!function_exists('resetPasswordSave')) {
    /** Handle the form POST for a link that is still valid. */
    function resetPasswordSave(array $reset, string $token): never
    {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';   // never trim a password
        $confirm  = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';

        if ($password === '' || $confirm === '') {
            resetPasswordBack($token, 'Sila isi Kata Laluan dan Ulang Kata Laluan.');
        }
        if ($password !== $confirm) {
            resetPasswordBack($token, 'Kata laluan tidak sepadan.');
        }
        if (strlen($password) > RESET_PASSWORD_MAX || validatePasswordStrength($password) !== []) {
            resetPasswordBack($token, 'Kata laluan mesti 8 hingga ' . RESET_PASSWORD_MAX
                . ' aksara dan mengandungi huruf besar, huruf kecil, nombor serta simbol.');
        }

        $userId = (int) $reset['users_id'];
        $pdo    = db();
        try {
            $pdo->beginTransaction();

            if (!ResetPasswordModel::markUsed((int) $reset['password_reset_id'])) {
                $pdo->rollBack();
                resetPasswordInvalid();
            }
            ResetPasswordModel::updatePassword($userId, hashPassword($password));
            ResetPasswordModel::deleteSessions($userId);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[RESET PASSWORD] ' . $e->getMessage());
            resetPasswordBack($token, 'Kata laluan tidak dapat disimpan. Sila cuba lagi.');
        }

        audit('PASSWORD_RESET', 'users', $userId);
        setFlash('success', 'Kata laluan berjaya ditukar. Sila log masuk dengan kata laluan baharu.');
        redirect(routeUrl('login'), 303);
    }
}

if (!function_exists('handleResetPassword')) {
    /**
     * Run the "Set Kata Laluan" page logic.
     *
     * @return array{token:string,type:string,message:string} type/message are '' when there is nothing to show
     */
    function handleResetPassword(): array
    {
        requireGuest();

        $isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        $token  = $isPost ? ($_POST['token'] ?? '') : ($_GET['token'] ?? '');
        $token  = is_string($token) && preg_match('/^[0-9a-f]{64}$/', $token) === 1 ? $token : '';

        $reset = $token !== '' ? ResetPasswordModel::findValid(hash('sha256', $token)) : null;
        if ($reset === null) {
            resetPasswordInvalid();
        }

        if ($isPost) {
            resetPasswordSave($reset, $token);
        }

        $flash = $_SESSION['reset_flash'] ?? [];
        unset($_SESSION['reset_flash']);

        return [
            'token'   => $token,
            'type'    => (string) ($flash['type'] ?? ''),
            'message' => (string) ($flash['message'] ?? ''),
        ];
    }
}
