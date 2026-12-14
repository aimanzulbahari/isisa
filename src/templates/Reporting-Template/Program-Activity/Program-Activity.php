<?php

declare(strict_types=1);

/**
 * Templat laporan: satu Program Dan Aktiviti (A4 menegak).
 *
 * Diisi oleh MyModules/Print/PrintController.php (printProgram).
 * Pemboleh ubah: $program (see printReportData()), $logo (laluan fail logo atau null).
 *
 * Susun atur guna <table> dan CSS ringkas (tiada flex / grid) supaya boleh dijana
 * sebagai PDF dengan mPDF (see core/helpers/pdfHelpers.php).
 */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Laporan Program Dan Aktiviti</title>

    <!-- Favicon (see src/components/favicon.php) -->
    <?php require SRC_PATH . '/components/favicon.php'; ?>

    <style>
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            color: #1f2a22;
        }

        /* Dipapar di pelayar: kertas A4 di tengah skrin. Semasa cetak / PDF: tiada hiasan */
        @media screen {
            body {
                background: #eef2ec;
                padding: 24px 12px;
            }

            .sheet {
                max-width: 794px;
                margin: 0 auto;
                padding: 56px;
                background: #ffffff;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.12);
            }
        }

        @page {
            margin: 15mm;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td,
        th {
            vertical-align: top;
            text-align: left;
        }

        /* Kepala laporan */
        .letterhead {
            border-bottom: 3px solid #386641;
        }

        .letterhead td {
            padding: 0 0 10px;
            vertical-align: middle;
        }

        .logo-box {
            width: 62px;
            border: 1px dashed #b8c4bb;
        }

        .logo-box td {
            height: 60px;
            padding: 0;
            color: #7a877d;
            font-size: 8pt;
            text-align: center;
            vertical-align: middle;
        }

        .org-name {
            font-size: 13pt;
            font-weight: bold;
            color: #386641;
            text-transform: uppercase;
        }

        .org-sub {
            font-size: 9pt;
            color: #5c6b60;
        }

        .title {
            margin: 16px 0 12px;
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Ringkasan di atas: no. rujukan, status, tarikh jana */
        .summary td {
            width: 33.33%;
            padding: 8px 10px;
            border: 1px solid #cfd9cc;
            background: #f3f7f1;
        }

        .summary .label {
            font-size: 8pt;
            color: #5c6b60;
            text-transform: uppercase;
        }

        .summary .value {
            font-weight: bold;
        }

        /* Tajuk bahagian */
        .section-title {
            margin: 18px 0 6px;
            padding: 6px 10px;
            background: #386641;
            color: #ffffff;
            font-size: 10pt;
            font-weight: bold;
            text-transform: uppercase;
            page-break-after: avoid;
        }

        .sub-title {
            margin: 10px 0 4px;
            font-weight: bold;
            color: #386641;
            page-break-after: avoid;
        }

        /* Maklumat: label di kiri, nilai di kanan */
        .info td {
            padding: 6px 10px;
            border: 1px solid #cfd9cc;
        }

        .info td.label {
            width: 32%;
            background: #f3f7f1;
            font-weight: bold;
        }

        /* Jadual senarai */
        .list th {
            padding: 6px 8px;
            border: 1px solid #cfd9cc;
            background: #e4ede1;
            font-size: 9pt;
        }

        .list td {
            padding: 6px 8px;
            border: 1px solid #cfd9cc;
        }

        .list .no {
            width: 36px;
            text-align: center;
        }

        .paragraph {
            padding: 8px 10px;
            border: 1px solid #cfd9cc;
            min-height: 48px;
        }

        /* Ruang tandatangan */
        .sign {
            margin-top: 30px;
        }

        .sign td {
            width: 33.33%;
            padding: 0 18px 0 0;
        }

        .sign .line {
            margin: 46px 0 6px;
            border-bottom: 1px solid #1f2a22;
        }

        .sign .field {
            font-size: 9pt;
        }

        .footnote {
            margin-top: 24px;
            padding-top: 8px;
            border-top: 1px solid #cfd9cc;
            font-size: 8pt;
            color: #5c6b60;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="sheet">

        <!-- ==================== KEPALA LAPORAN ==================== -->
        <table class="letterhead">
            <tr>
                <td style="width: 78px;">
                    <?php if ($logo !== null): ?>
                        <img src="<?= e($logo) ?>" alt="Logo agensi" style="width: 62px;">
                    <?php else: ?>
                        <table class="logo-box">
                            <tr>
                                <td>LOGO</td>
                            </tr>
                        </table>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="org-name">Majlis Bandaraya Shah Alam</div>
                    <div class="org-sub">Jabatan Kebersihan Awam &amp; Kelestarian Sisa</div>
                    <div class="org-sub">Informasi Sisa Shah Alam (ISISA)</div>
                </td>
            </tr>
        </table>

        <div class="title">Laporan Program Dan Aktiviti</div>

        <table class="summary">
            <tr>
                <td>
                    <div class="label">No. Rujukan Program</div>
                    <div class="value"><?= e($program['ref_no']) ?></div>
                </td>
                <td>
                    <div class="label">Status Kelulusan</div>
                    <div class="value"><?= e($program['status']) ?></div>
                </td>
                <td>
                    <div class="label">Tarikh Laporan Dijana</div>
                    <div class="value"><?= e(date('d/m/Y h:i A')) ?></div>
                </td>
            </tr>
        </table>

        <!-- ==================== 1. MAKLUMAT ASAS ==================== -->
        <div class="section-title">1. Maklumat Asas Program</div>
        <table class="info">
            <tr>
                <td class="label">Nama Program / Aktiviti</td>
                <td><?= e($program['name']) ?></td>
            </tr>
            <tr>
                <td class="label">Kategori Program</td>
                <td><?= e($program['category']) ?></td>
            </tr>
            <tr>
                <td class="label">Tarikh Program</td>
                <td><?= e($program['date']) ?></td>
            </tr>
            <tr>
                <td class="label">Masa Mula Dan Masa Tamat</td>
                <td><?= e($program['time']) ?></td>
            </tr>
            <tr>
                <td class="label">Lokasi Program</td>
                <td><?= nl2brSafe($program['location']) ?></td>
            </tr>
            <tr>
                <td class="label">Bahagian / Unit Bertanggungjawab</td>
                <td><?= e($program['division']) ?></td>
            </tr>
            <tr>
                <td class="label">Pegawai Penyelaras</td>
                <td><?= e($program['coordinator']) ?></td>
            </tr>
            <tr>
                <td class="label">Pegawai Pelaksana</td>
                <td><?= e($program['executor']) ?></td>
            </tr>
        </table>

        <!-- ==================== 2. SASARAN ==================== -->
        <div class="section-title">2. Sasaran Dan Penglibatan Peserta</div>
        <table class="info">
            <tr>
                <td class="label">Kumpulan Sasaran</td>
                <td><?= e($program['target']) ?></td>
            </tr>
            <tr>
                <td class="label">Jumlah Peserta</td>
                <td><?= e(number_format($program['participants'])) ?></td>
            </tr>
        </table>

        <!-- ==================== 3. AGENSI ==================== -->
        <div class="section-title">3. Agensi Dan Rakan Strategik</div>
        <table class="list">
            <thead>
                <tr>
                    <th class="no">Bil</th>
                    <th>Nama Agensi</th>
                    <th>Rakan Strategik</th>
                    <th>Peranan</th>
                    <th>Penglibatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($program['agencies'] === []): ?>
                    <tr>
                        <td class="no">-</td>
                        <td>-</td>
                        <td>-</td>
                        <td>-</td>
                        <td>-</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($program['agencies'] as $i => $row): ?>
                    <tr>
                        <td class="no"><?= $i + 1 ?></td>
                        <td><?= e($row['program_agency_name']) ?></td>
                        <td><?= e($row['program_strategic_partner'] ?: '-') ?></td>
                        <td><?= nl2brSafe($row['program_role_description'] ?: '-') ?></td>
                        <td><?= nl2brSafe($row['program_involvement'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ==================== 4. OBJEKTIF (maksimum 3) ==================== -->
        <div class="section-title">4. Objektif Program</div>
        <table class="list">
            <thead>
                <tr>
                    <th class="no">Bil</th>
                    <th>Objektif Program</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($program['objectives'] === []): ?>
                    <tr>
                        <td class="no">-</td>
                        <td>-</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($program['objectives'] as $i => $objective): ?>
                    <tr>
                        <td class="no"><?= $i + 1 ?></td>
                        <td><?= nl2brSafe($objective) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ==================== 5. RINGKASAN ==================== -->
        <div class="section-title">5. Ringkasan Perancangan Dan Pelaksanaan Program</div>
        <div class="sub-title">Sinopsis / Penerangan Program</div>
        <div class="paragraph"><?= nl2brSafe($program['synopsis'] ?: '-') ?></div>

        <div class="sub-title">Pengisian / Aktiviti Yang Dirancang</div>
        <table class="list">
            <thead>
                <tr>
                    <th class="no">Bil</th>
                    <th>Pengisian / Aktiviti Yang Dirancang</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($program['activities'] === []): ?>
                    <tr>
                        <td class="no">-</td>
                        <td>-</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($program['activities'] as $i => $activity): ?>
                    <tr>
                        <td class="no"><?= $i + 1 ?></td>
                        <td><?= nl2brSafe($activity) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ==================== 6. PENGURUSAN ==================== -->
        <div class="section-title">6. Maklumat Pengurusan Program</div>
        <table class="info">
            <tr>
                <td class="label">Anggaran Perbelanjaan (RM)</td>
                <td><?= e($program['expenses'] !== null ? number_format($program['expenses'], 2) : '-') ?></td>
            </tr>
            <tr>
                <td class="label">Sumber Peruntukan</td>
                <td><?= e($program['allocation']) ?></td>
            </tr>
            <tr>
                <td class="label">Status Kelulusan</td>
                <td><?= e($program['status']) ?></td>
            </tr>
        </table>

        <!-- ==================== TANDATANGAN ==================== -->
        <table class="sign">
            <tr>
                <td>
                    <strong>Disediakan Oleh:</strong>
                    <div class="line"></div>
                    <div class="field">Nama : <?= e($program['preparer_name']) ?></div>
                    <div class="field">Jawatan : <?= e($program['preparer_position']) ?></div>
                    <div class="field">Tarikh : <?= e($program['preparer_date']) ?></div>
                </td>
                <td>
                    <strong>Disemak Oleh:</strong>
                    <div class="line"></div>
                    <div class="field">Nama : <?= e($program['reviewer_name'] ?? '') ?></div>
                    <div class="field">Jawatan : <?= e($program['reviewer_position'] ?? '') ?></div>
                    <div class="field">Tarikh : <?= e($program['reviewer_date'] ?? '') ?></div>
                </td>
                <td>
                    <strong>Disahkan Oleh:</strong>
                    <div class="line"></div>
                    <div class="field">Nama : <?= e($program['approver_name'] ?? '') ?></div>
                    <div class="field">Jawatan : <?= e($program['approver_position'] ?? '') ?></div>
                    <div class="field">Tarikh : <?= e($program['approver_date'] ?? '') ?></div>
                </td>
            </tr>
        </table>

        <div class="footnote">Laporan ini dijana oleh sistem ISISA, Majlis Bandaraya Shah Alam.</div>

    </div>
</body>

</html>