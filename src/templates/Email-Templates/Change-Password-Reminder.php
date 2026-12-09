<?php

declare(strict_types=1);

/**
 * Templat emel: Peringatan Tukar Kata Laluan (UI sahaja, logik hantar emel belum dibuat).
 *
 * Pembolehubah yang akan diberi oleh pemanggil nanti. Nilai contoh di bawah hanya untuk pratonton.
 *   $userName    - nama penerima
 *   $changeLink  - pautan ke halaman tukar kata laluan
 *   $daysSince   - bilangan hari sejak kata laluan terakhir ditukar
 *
 * Nota: emel perlu guna table + gaya sebaris (inline) supaya serasi dengan Gmail/Outlook.
 */

$userName   = $userName   ?? 'Nama Pengguna';
$changeLink = $changeLink ?? '#';
$daysSince  = $daysSince  ?? 90;

$esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peringatan Tukar Kata Laluan | ISISA</title>
</head>

<body style="margin:0; padding:0; background-color:#f3f5f3; font-family:'Segoe UI', Arial, Helvetica, sans-serif; color:#1f2937;">

    <!-- Teks pratonton dalam peti masuk (tersembunyi dalam badan emel) -->
    <div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent;">
        Sudah tiba masa untuk menukar kata laluan akaun ISISA anda.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f3f5f3;">
        <tr>
            <td align="center" style="padding:32px 16px;">

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;">

                    <!-- Pengepala -->
                    <tr>
                        <td align="center" style="background-color:#386641; border-radius:12px 12px 0 0; padding:28px 24px;">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/e/e9/Shah_Alam_Emblem.svg"
                                alt="MBSA" width="56" style="display:block; margin:0 auto 12px; border:0;">
                            <div style="font-size:20px; font-weight:700; color:#ffffff; letter-spacing:0.5px;">ISISA | MBSA</div>
                            <div style="font-size:13px; color:#d6e6d9; margin-top:4px;">Majlis Bandaraya Shah Alam</div>
                        </td>
                    </tr>

                    <!-- Kandungan -->
                    <tr>
                        <td style="background-color:#ffffff; padding:36px 32px 28px; border-left:1px solid #e5e9e5; border-right:1px solid #e5e9e5;">

                            <h1 style="margin:0 0 16px; font-size:22px; line-height:1.3; color:#1f2937;">Peringatan Tukar Kata Laluan</h1>

                            <p style="margin:0 0 12px; font-size:15px; line-height:1.6;">Salam sejahtera <strong><?= $esc($userName) ?></strong>,</p>

                            <p style="margin:0 0 24px; font-size:15px; line-height:1.6; color:#4b5563;">
                                Kata laluan akaun ISISA anda tidak ditukar sejak <strong><?= $esc($daysSince) ?> hari</strong> lalu.
                                Demi keselamatan akaun anda, kami sarankan anda menukarnya sekarang.
                            </p>

                            <!-- Butang -->
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto 24px;">
                                <tr>
                                    <td align="center" style="background-color:#386641; border-radius:8px;">
                                        <a href="<?= $esc($changeLink) ?>"
                                            style="display:inline-block; padding:13px 32px; font-size:15px; font-weight:600; color:#ffffff; text-decoration:none; border-radius:8px;">
                                            Tukar Kata Laluan
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Kotak tip keselamatan -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px;">
                                <tr>
                                    <td style="background-color:#eef4ef; border-left:4px solid #6a994e; border-radius:6px; padding:14px 16px; font-size:13px; line-height:1.7; color:#386641;">
                                        <strong>Tip kata laluan yang kukuh:</strong><br>
                                        &bull; Gunakan sekurang-kurangnya 8 aksara<br>
                                        &bull; Gabungkan huruf besar, huruf kecil, nombor dan simbol<br>
                                        &bull; Jangan guna semula kata laluan daripada sistem lain
                                    </td>
                                </tr>
                            </table>

                            <!-- Pautan alternatif -->
                            <p style="margin:0 0 6px; font-size:13px; line-height:1.6; color:#6b7280;">
                                Jika butang tidak berfungsi, salin dan tampal pautan ini ke pelayar anda:
                            </p>
                            <p style="margin:0 0 24px; font-size:12px; line-height:1.5; word-break:break-all;">
                                <a href="<?= $esc($changeLink) ?>" style="color:#386641;"><?= $esc($changeLink) ?></a>
                            </p>

                            <hr style="border:0; border-top:1px solid #e5e9e5; margin:0 0 20px;">

                            <p style="margin:0; font-size:13px; line-height:1.6; color:#6b7280;">
                                Jika anda sudah menukar kata laluan baru-baru ini, sila abaikan emel ini.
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
