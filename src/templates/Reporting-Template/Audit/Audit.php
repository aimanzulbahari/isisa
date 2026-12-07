<?php
declare(strict_types=1);

/**
 * Templat laporan: Jejak Audit (UI sahaja, A4 melintang).
 *
 * Susun atur guna <table> dan CSS ringkas (tiada flex / grid) supaya boleh dijana
 * sebagai PDF dengan mPDF (see core/helpers/pdfHelpers.php), format 'A4-L'.
 * (Jangan letak "size" di dalam @page: mPDF salah membacanya dan menghasilkan beratus muka surat.)
 *
 * PHP: Semua tanda "-" ialah ruang data. Gantikan dengan nilai dari pangkalan data
 *      menggunakan e() apabila logik laporan dibuat. $logo (pilihan) = laluan fail logo.
 */
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Laporan Jejak Audit</title>

    <!-- Favicon (see src/components/favicon.php) -->
    <?php require SRC_PATH . '/components/favicon.php'; ?>

    <style>
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 9pt; line-height: 1.4; color: #1f2a22; }

        /* Dipapar di pelayar: kertas A4 melintang di tengah skrin. Semasa cetak / PDF: tiada hiasan */
        @media screen {
            body { background: #eef2ec; padding: 24px 12px; }
            .sheet { max-width: 1031px; margin: 0 auto; padding: 46px; background: #ffffff; box-shadow: 0 4px 18px rgba(0, 0, 0, 0.12); }
        }
        @page { margin: 12mm; }

        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; }

        /* Kepala laporan */
        .letterhead { border-bottom: 3px solid #386641; }
        .letterhead td { padding: 0 0 10px; vertical-align: middle; }
        .org-name { font-size: 13pt; font-weight: bold; color: #386641; text-transform: uppercase; }
        .org-sub { font-size: 9pt; color: #5c6b60; }

        .title { margin: 14px 0 10px; text-align: center; font-size: 13pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }

        /* Maklumat laporan & angka ringkasan */
        .meta td { padding: 0 0 8px; font-size: 8.5pt; color: #5c6b60; }
        .meta .right { text-align: right; }
        .summary td { width: 25%; padding: 8px 10px; border: 1px solid #cfd9cc; background: #f3f7f1; }
        .summary .label { font-size: 7.5pt; color: #5c6b60; text-transform: uppercase; }
        .summary .value { font-size: 13pt; font-weight: bold; color: #386641; }

        /* Tajuk bahagian */
        .section-title { margin: 16px 0 6px; padding: 6px 10px; background: #386641; color: #ffffff; font-size: 9.5pt; font-weight: bold; text-transform: uppercase; page-break-after: avoid; }

        /* Tapisan yang digunakan */
        .filters td { width: 20%; padding: 5px 8px; border: 1px solid #cfd9cc; font-size: 8.5pt; }
        .filters .label { font-size: 7.5pt; color: #5c6b60; text-transform: uppercase; }

        /* Jadual rekod (tajuk lajur diulang pada setiap muka surat) */
        .list thead { display: table-header-group; }
        .list th { padding: 5px 6px; border: 1px solid #cfd9cc; background: #e4ede1; font-size: 8pt; vertical-align: middle; }
        .list td { padding: 5px 6px; border: 1px solid #cfd9cc; font-size: 8pt; }
        .list .no { width: 28px; text-align: center; }
        .muted { color: #5c6b60; font-size: 7.5pt; }

        /* Ruang tandatangan */
        .sign { margin-top: 26px; }
        .sign td { width: 33.33%; padding: 0 22px 0 0; }
        .sign .line { margin: 42px 0 6px; border-bottom: 1px solid #1f2a22; }
        .sign .field { font-size: 8.5pt; }

        .footnote { margin-top: 20px; padding-top: 8px; border-top: 1px solid #cfd9cc; font-size: 7.5pt; color: #5c6b60; text-align: center; }
    </style>
</head>

<body>
    <div class="sheet">

        <!-- ==================== KEPALA LAPORAN ==================== -->
        <table class="letterhead">
            <tr>
                <td style="width: 78px;">
                    <img src="<?= e($logo ?? asset('favicon/favicon.svg')) ?>" alt="Logo Majlis Bandaraya Shah Alam" style="width: 62px;">
                </td>
                <td>
                    <div class="org-name">Majlis Bandaraya Shah Alam</div>
                    <div class="org-sub">Jabatan Kebersihan Awam &amp; Kelestarian Sisa</div>
                    <div class="org-sub">Informasi Sisa Shah Alam (ISISA)</div>
                </td>
            </tr>
        </table>

        <div class="title">Laporan Jejak Audit</div>

        <table class="meta">
            <tr>
                <td>Tempoh Laporan : -</td>
                <td class="right">Tarikh Dijana : - &nbsp;&nbsp;|&nbsp;&nbsp; Dijana Oleh : -</td>
            </tr>
        </table>

        <table class="summary">
            <tr>
                <td><div class="label">Jumlah Log</div><div class="value">-</div></td>
                <td><div class="label">Log Hari Ini</div><div class="value">-</div></td>
                <td><div class="label">Pengguna Aktif Hari Ini</div><div class="value">-</div></td>
                <td><div class="label">Aktiviti Terakhir</div><div class="value">-</div></td>
            </tr>
        </table>

        <!-- ==================== TAPISAN ==================== -->
        <div class="section-title">Tapisan Laporan</div>
        <table class="filters">
            <tr>
                <td><div class="label">Carian</div>-</td>
                <td><div class="label">Tindakan</div>-</td>
                <td><div class="label">Jadual</div>-</td>
                <td><div class="label">Dari Tarikh</div>-</td>
                <td><div class="label">Hingga Tarikh</div>-</td>
            </tr>
        </table>

        <!-- ==================== SENARAI REKOD ==================== -->
        <div class="section-title">Senarai Jejak Audit</div>
        <table class="list">
            <thead>
                <tr>
                    <th class="no">Bil</th>
                    <th style="width: 11%;">Tarikh &amp; Masa</th>
                    <th style="width: 15%;">Pengguna</th>
                    <th style="width: 11%;">Tindakan</th>
                    <th style="width: 13%;">Jadual / ID</th>
                    <th style="width: 10%;">Alamat IP</th>
                    <th style="width: 19%;">Nilai Lama</th>
                    <th>Nilai Baharu</th>
                </tr>
            </thead>
            <tbody>
                <!-- PHP: Gelung foreach bagi setiap rekod audit -->
                <tr>
                    <td class="no">1</td>
                    <td>-</td>
                    <td>-<div class="muted">No. KP : -</div></td>
                    <td>-</td>
                    <td>-</td>
                    <td>-</td>
                    <td>-</td>
                    <td>-</td>
                </tr>
            </tbody>
        </table>

        <!-- ==================== TANDATANGAN ==================== -->
        <table class="sign">
            <tr>
                <td>
                    <strong>Disediakan Oleh:</strong>
                    <div class="line"></div>
                    <div class="field">Nama : </div>
                    <div class="field">Jawatan : </div>
                    <div class="field">Tarikh : </div>
                </td>
                <td>
                    <strong>Disemak Oleh:</strong>
                    <div class="line"></div>
                    <div class="field">Nama : </div>
                    <div class="field">Jawatan : </div>
                    <div class="field">Tarikh : </div>
                </td>
                <td>
                    <strong>Disahkan Oleh:</strong>
                    <div class="line"></div>
                    <div class="field">Nama : </div>
                    <div class="field">Jawatan : </div>
                    <div class="field">Tarikh : </div>
                </td>
            </tr>
        </table>

        <div class="footnote">SULIT &mdash; Laporan ini dijana oleh sistem ISISA, Majlis Bandaraya Shah Alam.</div>

    </div>
</body>

</html>
