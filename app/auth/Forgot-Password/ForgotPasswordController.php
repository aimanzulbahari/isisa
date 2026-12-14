<?php
declare(strict_types=1);

/**
 * ForgotPasswordController: the logic of the "Lupa Kata Laluan" page (Forgot-Password.php).
 *
 * Forgot-Password.php calls handleForgotPassword() once. The function:
 *   - on a normal page view: returns the message to show (once)
 *   - on a form submit (POST, input name "email"): makes a reset link, emails it, then ALWAYS
 *     redirects (Post/Redirect/Get)
 *
 * Rules:
 *   - The same message is shown whether or not the email is registered, so strangers cannot
 *     find out which emails have an account.
 *   - Only ACTIVE accounts get a link. One request every 2 minutes per account.
 *   - The link is valid for 30 minutes, once. A new link cancels the older ones.
 *   - The database keeps only the SHA-256 hash of the token.
 *
 * CSRF is already checked by core/includes/csrf.php.
 * Audit log (auditable_type = users): PASSWORD_RESET_REQUESTED.
 */

require_once __DIR__ . '/ForgotPasswordModel.php';

const FORGOT_PASSWORD_MINUTES  = 30;   // the link is valid this long
const FORGOT_PASSWORD_COOLDOWN = 120;  // seconds between two requests of one account

const FORGOT_PASSWORD_DONE = 'Jika emel tersebut berdaftar, pautan tetapan semula kata laluan telah dihantar. Sila semak peti masuk dan spam.';

if (!function_exists('forgotPasswordBack')) {
    /** Keep the message (and, on error, the typed email) and go back to the page. */
    function forgotPasswordBack(string $type, string $message, string $email = ''): never
    {
        $_SESSION['forgot_flash'] = ['type' => $type, 'message' => $message, 'old_email' => $email];

        redirect(routeUrl('forgot-password'), 303);
    }
}

if (!function_exists('forgotPasswordSend')) {
    /** Make a link for this user and email it. Nothing is reported to the visitor. */
    function forgotPasswordSend(array $user): void
    {
        $userId = (int) $user['users_id'];

        if (ForgotPasswordModel::requestedRecently($userId, FORGOT_PASSWORD_COOLDOWN)) {
            return;
        }

        $token = bin2hex(random_bytes(32));

        ForgotPasswordModel::cancelUnused($userId);
        $resetId = ForgotPasswordModel::create(
            $userId,
            hash('sha256', $token),
            date('Y-m-d H:i:s', time() + FORGOT_PASSWORD_MINUTES * 60),
            clientIp()
        );

        $body = renderTemplate('Email-Templates/Forgot-Password.php', [
            'userName'   => $user['fullname'],
            'resetLink'  => routeUrl('reset-password', ['token' => $token]),
            'expiryMins' => FORGOT_PASSWORD_MINUTES,
        ]);
        if (!sendMail((string) $user['email'], 'Tetapan Semula Kata Laluan ISISA', $body, null, (string) $user['fullname'])) {
            ForgotPasswordModel::delete($resetId); // the reason is in storage/logs/mail.log
            return;
        }

        audit('PASSWORD_RESET_REQUESTED', 'users', $userId);
    }
}

if (!function_exists('handleForgotPassword')) {
    /**
     * Run the "Lupa Kata Laluan" page logic.
     *
     * @return array{type:string,message:string,old_email:string} type/message are '' when there is nothing to show
     */
    function handleForgotPassword(): array
    {
        requireGuest();

        // ---------- Normal page view ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $flash = $_SESSION['forgot_flash'] ?? [];
            unset($_SESSION['forgot_flash']);

            return [
                'type'      => (string) ($flash['type'] ?? ''),
                'message'   => (string) ($flash['message'] ?? ''),
                'old_email' => (string) ($flash['old_email'] ?? ''),
            ];
        }

        // ---------- Form submitted ----------
        $email = mb_strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));

        if ($email === '' || mb_strlen($email) > 150 || !isValidEmail($email)) {
            forgotPasswordBack('danger', 'Sila masukkan alamat emel yang sah.', mb_substr($email, 0, 150));
        }

        try {
            $user = ForgotPasswordModel::findActiveByEmail($email);
            if ($user !== null) {
                forgotPasswordSend($user);
            }
        } catch (Throwable $e) {
            // Never tell the visitor what went wrong: that would reveal that the account exists
            error_log('[FORGOT PASSWORD] ' . $e->getMessage());
        }

        forgotPasswordBack('success', FORGOT_PASSWORD_DONE);
    }
}
