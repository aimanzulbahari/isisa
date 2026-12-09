<?php
declare(strict_types=1);

/**
 * Mail helpers: send an email through SMTP (Gmail) with PHPMailer.
 *
 * Settings come from .env (MAIL_*), read by core/config/app.php ('app.mail').
 * Gmail: MAIL_HOST=smtp.gmail.com, MAIL_PORT=587, MAIL_ENCRYPTION=tls, MAIL_USERNAME = the Gmail
 * address, MAIL_PASSWORD = a Google "App Password" (16 letters, NOT the normal Google password).
 * Gmail always sends as the logged-in account, so MAIL_FROM_ADDRESS should be the same address.
 *
 * Example:
 *   sendMail('user@example.com', 'Subject', renderTemplate('Email-Templates/Forgot-Password.php', [...]));
 */

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

if (!function_exists('mailIsConfigured')) {
    /** True when the SMTP host, username and password are all filled in. */
    function mailIsConfigured(): bool
    {
        $mail = (array) config('app.mail');
        return ($mail['host'] ?? '') !== '' && ($mail['username'] ?? '') !== '' && ($mail['password'] ?? '') !== '';
    }
}

if (!function_exists('sendMail')) {
    /**
     * Send one HTML email. Returns true when the SMTP server accepted it.
     *
     * Never throws and never shows the SMTP error to the user: the reason is written to
     * storage/logs/mail.log (without the password). Pass $textBody for mail apps that do not show HTML.
     */
    function sendMail(string $to, string $subject, string $htmlBody, ?string $textBody = null, ?string $toName = null): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            mailLog('Invalid recipient address');
            return false;
        }
        if (!mailIsConfigured()) {
            mailLog('MAIL_* is not set in .env');
            return false;
        }

        $cfg  = (array) config('app.mail');
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = (string) $cfg['host'];
            $mail->Port       = (int) $cfg['port'];
            $mail->SMTPAuth   = true;
            $mail->Username   = (string) $cfg['username'];
            $mail->Password   = (string) $cfg['password'];
            $mail->SMTPSecure = match (strtolower((string) $cfg['encryption'])) {
                'ssl'   => PHPMailer::ENCRYPTION_SMTPS,
                'tls'   => PHPMailer::ENCRYPTION_STARTTLS,
                default => '',
            };
            $mail->SMTPAutoTLS = $mail->SMTPSecure !== '';
            $mail->Timeout     = 15;
            $mail->CharSet     = PHPMailer::CHARSET_UTF8;

            $from = (string) ($cfg['from'] !== '' ? $cfg['from'] : $cfg['username']);
            $mail->setFrom($from, (string) $cfg['from_name']);
            $mail->addAddress($to, (string) $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody ?? trim(html_entity_decode(strip_tags(
                preg_replace('/<(style|head)\b.*?<\/\1>/is', '', $htmlBody) ?? $htmlBody
            ), ENT_QUOTES, 'UTF-8'));

            $mail->send();
            return true;
        } catch (MailException | Throwable $e) {
            mailLog('Send failed: ' . $e->getMessage() . ' | ' . $mail->ErrorInfo);
            return false;
        }
    }
}

if (!function_exists('mailLog')) {
    /** Write one line to storage/logs/mail.log (the SMTP password is never part of it). */
    function mailLog(string $message): void
    {
        $dir = STORAGE_PATH . '/logs';
        if (!is_dir($dir)) {
            return;
        }
        $message = str_replace((string) config('app.mail.password'), '***', $message);
        @file_put_contents($dir . '/mail.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
