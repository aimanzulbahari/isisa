<?php

declare(strict_types=1);

/**
 * Templat emel: Lupa Kata Laluan (dihantar oleh ForgotPasswordController.php).
 *
 * Pembolehubah daripada pemanggil. Nilai contoh di bawah hanya untuk pratonton.
 *   $userName   - nama penerima
 *   $resetLink  - pautan tetapan semula kata laluan
 *   $expiryMins - tempoh sah pautan (minit)
 *
 * Nota: emel perlu guna table + gaya sebaris (inline) supaya serasi dengan Gmail/Outlook.
 */

$userName   = $userName   ?? 'Nama Pengguna';
$resetLink  = $resetLink  ?? '#';
$expiryMins = $expiryMins ?? 30;

$esc = static fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tetapan Semula Kata Laluan | ISISA</title>
</head>

<body style="margin:0; padding:0; background-color:#f3f5f3; font-family:'Segoe UI', Arial, Helvetica, sans-serif; color:#1f2937;">

    <!-- Teks pratonton dalam peti masuk (tersembunyi dalam badan emel) -->
    <div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent;">
        Pautan untuk menetapkan semula kata laluan akaun ISISA anda.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f3f5f3;">
        <tr>
            <td align="center" style="padding:32px 16px;">

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;">

                    <!-- Pengepala -->
                    <tr>
                        <td align="center" style="background-color:#386641; border-radius:12px 12px 0 0; padding:28px 24px;">
                            <!-- PNG, bukan SVG: Gmail tidak memaparkan gambar SVG -->
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/e/e9/Shah_Alam_Emblem.svg/120px-Shah_Alam_Emblem.svg.png"
                                alt="MBSA" width="56" style="display:block; margin:0 auto 12px; border:0;">
                            <div style="font-size:20px; font-weight:700; color:#ffffff; letter-spacing:0.5px;">ISISA | MBSA</div>
                            <div style="font-size:13px; color:#d6e6d9; margin-top:4px;">Majlis Bandaraya Shah Alam</div>
                        </td>
                    </tr>

                    <!-- Kandungan -->
                    <tr>
                        <td style="background-color:#ffffff; padding:36px 32px 28px; border-left:1px solid #e5e9e5; border-right:1px solid #e5e9e5;">

                            <h1 style="margin:0 0 16px; font-size:22px; line-height:1.3; color:#1f2937;">Tetapan Semula Kata Laluan</h1>

                            <p style="margin:0 0 12px; font-size:15px; line-height:1.6;">Salam sejahtera <strong><?= $esc($userName) ?></strong>,</p>

                            <p style="margin:0 0 24px; font-size:15px; line-height:1.6; color:#4b5563;">
                                Kami menerima permintaan untuk menetapkan semula kata laluan akaun ISISA anda.
                                Klik butang di bawah untuk memilih kata laluan baharu.
                            </p>

                            <!-- Butang -->
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto 24px;">
                                <tr>
                                    <td align="center" style="background-color:#386641; border-radius:8px;">
                                        <a href="<?= $esc($resetLink) ?>"
                                            style="display:inline-block; padding:13px 32px; font-size:15px; font-weight:600; color:#ffffff; text-decoration:none; border-radius:8px;">
                                            Tetapkan Kata Laluan
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Kotak maklumat tempoh sah -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
                                <tr>
                                    <td style="background-color:#eef4ef; border-left:4px solid #6a994e; border-radius:6px; padding:12px 16px; font-size:13px; line-height:1.6; color:#386641;">
                                        Pautan ini sah selama <strong><?= $esc($expiryMins) ?> minit</strong> sahaja dan hanya boleh digunakan sekali.
                                    </td>
                                </tr>
                            </table>

                            <!-- Pautan alternatif -->
                            <p style="margin:0 0 6px; font-size:13px; line-height:1.6; color:#6b7280;">
                                Jika butang tidak berfungsi, salin dan tampal pautan ini ke pelayar anda:
                            </p>
                            <p style="margin:0 0 24px; font-size:12px; line-height:1.5; word-break:break-all;">
                                <a href="<?= $esc($resetLink) ?>" style="color:#386641;"><?= $esc($resetLink) ?></a>
                            </p>

                            <hr style="border:0; border-top:1px solid #e5e9e5; margin:0 0 20px;">

                            <p style="margin:0; font-size:13px; line-height:1.6; color:#6b7280;">
                                Jika anda tidak membuat permintaan ini, abaikan emel ini. Kata laluan anda tidak akan berubah.
                            </p>
                        </td>
                    </tr>

                    <!-- Pengaki -->
                    <tr>
                        <td align="center" style="background-color:#ffffff; border:1px solid #e5e9e5; border-top:0; border-radius:0 0 12px 12px; padding:0 32px 24px;">
                            <div style="font-size:12px; line-height:1.6; color:#9ca3af; padding-top:16px; border-top:1px solid #f0f2f0;">
                                Ini emel automatik daripada Sistem ISISA. Sila jangan balas emel ini.<br>
                                &copy; <?= date('Y') ?> Majlis Bandaraya Shah Alam. Hak cipta terpelihara.
                            </div>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>

</html>