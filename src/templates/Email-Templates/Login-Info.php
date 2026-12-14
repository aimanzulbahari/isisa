<?php

declare(strict_types=1);

/**
 * Templat emel: Maklumat Log Masuk (UI sahaja, logik hantar emel belum dibuat).
 *
 * Pembolehubah yang akan diberi oleh pemanggil nanti. Nilai contoh di bawah hanya untuk pratonton.
 *   $userName  - nama penerima
 *   $userId    - ID log masuk (No. Kad Pengenalan)
 *   $password  - kata laluan sementara
 *   $loginLink - pautan ke halaman log masuk
 *
 * Nota: emel perlu guna table + gaya sebaris (inline) supaya serasi dengan Gmail/Outlook.
 */

$userName  = $userName  ?? 'Nama Pengguna';
$userId    = $userId    ?? '000000000000';
$password  = $password  ?? 'KataLaluanContoh';
$loginLink = $loginLink ?? '#';

$esc = static fn(mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maklumat Log Masuk | ISISA</title>
</head>

<body style="margin:0; padding:0; background-color:#f3f5f3; font-family:'Segoe UI', Arial, Helvetica, sans-serif; color:#1f2937;">

    <!-- Teks pratonton dalam peti masuk (tersembunyi dalam badan emel). Jangan letak kata laluan di sini. -->
    <div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent;">
        Maklumat log masuk akaun ISISA anda.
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

                            <h1 style="margin:0 0 16px; font-size:22px; line-height:1.3; color:#1f2937;">Maklumat Log Masuk Anda</h1>

                            <p style="margin:0 0 12px; font-size:15px; line-height:1.6;">Salam sejahtera <strong><?= $esc($userName) ?></strong>,</p>

                            <p style="margin:0 0 24px; font-size:15px; line-height:1.6; color:#4b5563;">
                                Berikut ialah maklumat untuk log masuk ke Sistem ISISA, Jabatan Kesihatan dan Kelestarian Sisa,
                                Majlis Bandaraya Shah Alam.
                            </p>

                            <!-- Kotak maklumat log masuk -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
                                <tr>
                                    <td style="background-color:#eef4ef; border-left:4px solid #6a994e; border-radius:6px; padding:14px 16px; font-size:14px; line-height:1.7; color:#386641;">
                                        <div style="font-size:12px; text-transform:uppercase; letter-spacing:0.5px; color:#5c6b60;">No. Kad Pengenalan</div>
                                        <div style="font-size:17px; font-weight:700; letter-spacing:0.5px; margin-bottom:12px;"><?= $esc($userId) ?></div>
                                        <div style="font-size:12px; text-transform:uppercase; letter-spacing:0.5px; color:#5c6b60;">Kata Laluan</div>
                                        <div style="font-family:Consolas, 'Courier New', monospace; font-size:17px; font-weight:700; word-break:break-all;"><?= $esc($password) ?></div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Butang -->
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto 24px;">
                                <tr>
                                    <td align="center" style="background-color:#386641; border-radius:8px;">
                                        <a href="<?= $esc($loginLink) ?>"
                                            style="display:inline-block; padding:13px 32px; font-size:15px; font-weight:600; color:#ffffff; text-decoration:none; border-radius:8px;">
                                            Log Masuk Sekarang
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Pautan alternatif -->
                            <p style="margin:0 0 6px; font-size:13px; line-height:1.6; color:#6b7280;">
                                Jika butang tidak berfungsi, salin dan tampal pautan ini ke pelayar anda:
                            </p>
                            <p style="margin:0 0 24px; font-size:12px; line-height:1.5; word-break:break-all;">
                                <a href="<?= $esc($loginLink) ?>" style="color:#386641;"><?= $esc($loginLink) ?></a>
                            </p>

                            <!-- Nota keselamatan -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
                                <tr>
                                    <td style="background-color:#fff8e6; border-left:4px solid #e0a800; border-radius:6px; padding:12px 16px; font-size:13px; line-height:1.6; color:#7a5b00;">
                                        Demi keselamatan, sila <strong>tukar kata laluan</strong> selepas log masuk kali pertama
                                        dan padam emel ini. Jangan kongsikan kata laluan anda dengan sesiapa.
                                    </td>
                                </tr>
                            </table>

                            <hr style="border:0; border-top:1px solid #e5e9e5; margin:0 0 20px;">

                            <p style="margin:0; font-size:13px; line-height:1.6; color:#6b7280;">
                                Jika anda tidak sepatutnya menerima emel ini, sila hubungi pentadbir sistem.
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
