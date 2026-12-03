<?php

declare(strict_types=1);

/**
 * Templat laporan keseluruhan: semua Program Dan Aktiviti (A4 melintang).
 *
 * Diisi oleh MyModules/Print/PrintController.php (printProgramAll).
 * Pemboleh ubah: $programs, $summary, $period, $filters, $logo.
 *
 * Susun atur guna <table> dan CSS ringkas (tiada flex / grid) supaya boleh dijana
 * sebagai PDF dengan mPDF (see core/helpers/pdfHelpers.php), format 'A4-L'.
 * (Jangan letak "size" di dalam @page: mPDF salah membacanya dan menghasilkan beratus muka surat.)
 * Setiap jadual dipadankan melalui No. Rujukan.
 */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Laporan Keseluruhan Program Dan Aktiviti</title>

    <!-- Favicon (see src/components/favicon.php) -->
    <?php require SRC_PATH . '/components/favicon.php'; ?>

    <style>
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.4;
            color: #1f2a22;
        }

        /* Dipapar di pelayar: kertas A4 melintang di tengah skrin. Semasa cetak / PDF: tiada hiasan */
        @media screen {
            body {
                background: #eef2ec;
                padding: 24px 12px;
            }

            .sheet {
                max-width: 1031px;
                margin: 0 auto;
                padding: 46px;
                background: #ffffff;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.12);
            }
        }

        @page {
            margin: 12mm;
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
            margin: 14px 0 10px;
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Maklumat laporan & angka ringkasan */
        .meta td {
            padding: 0 0 8px;
            font-size: 8.5pt;
            color: #5c6b60;
        }

        .meta .right {
            text-align: right;
        }

        .summary td {
            width: 20%;
            padding: 8px 10px;
            border: 1px solid #cfd9cc;
            background: #f3f7f1;
        }

        .summary .label {
            font-size: 7.5pt;
            color: #5c6b60;
            text-transform: uppercase;
        }

        .summary .value {
            font-size: 13pt;
            font-weight: bold;
            color: #386641;
        }

        /* Tajuk bahagian */
        .section-title {
            margin: 16px 0 6px;
            padding: 6px 10px;
            background: #386641;
            color: #ffffff;
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            page-break-after: avoid;
        }

        /* Jadual senarai (tajuk lajur diulang pada setiap muka surat) */
        .list thead {
            display: table-header-group;
        }

        .list th {
            padding: 5px 6px;
            border: 1px solid #cfd9cc;
            background: #e4ede1;
            font-size: 8pt;
            vertical-align: middle;
        }

        .list td {
            padding: 5px 6px;
            border: 1px solid #cfd9cc;
            font-size: 8.5pt;
        }

        .list .no {
            width: 28px;
            text-align: center;
        }

        .list .num {
            text-align: right;
        }

        .list .total td {
            background: #f3f7f1;
            font-weight: bold;
        }

        /* Ruang tandatangan */
        .sign {
            margin-top: 26px;
        }

        .sign td {
            width: 33.33%;
            padding: 0 22px 0 0;
        }

        .sign .line {
            margin: 42px 0 6px;
            border-bottom: 1px solid #1f2a22;
        }

        .sign .field {
            font-size: 8.5pt;
        }

        .footnote {
            margin-top: 20px;
            padding-top: 8px;
            border-top: 1px solid #cfd9cc;
            font-size: 7.5pt;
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

        <div class="title">Laporan Keseluruhan Program Dan Aktiviti</div>

        <table class="meta">
            <tr>
                <td>Tempoh Laporan : <?= e($period) ?><?= $filters !== '' ? ' &nbsp;&nbsp;|&nbsp;&nbsp; ' . e($filters) : '' ?></td>
                <td class="right">Tarikh Dijana : <?= e(date('d/m/Y h:i A')) ?> &nbsp;&nbsp;|&nbsp;&nbsp; Dijana Oleh : <?= e(userDisplayName()) ?></td>
            </tr>
        </table>

        <table class="summary">
            <tr>
                <td>
                    <div class="label">Jumlah Program Dan Aktiviti</div>
                    <div class="value"><?= e(number_format($summary['total'])) ?></div>
                </td>
                <td>
                    <div class="label">Permohonan Dalam Proses</div>
                    <div class="value"><?= e(number_format($summary['in_progress'])) ?></div>
                </td>
                <td>
                    <div class="label">Permohonan Tidak Diluluskan</div>
                    <div class="value"><?= e(number_format($summary['not_approved'])) ?></div>
                </td>
                <td>
                    <div class="label">Program Diluluskan</div>
                    <div class="value"><?= e(number_format($summary['approved'])) ?></div>
                </td>
                <td>
                    <div class="label">Jumlah Anggaran Perbelanjaan (RM)</div>
                    <div class="value"><?= e(number_format($summary['expenses'], 2)) ?></div>
                </td>
            </tr>
        </table>

        <!-- ==================== A. MAKLUMAT ASAS ==================== -->
        <div class="section-title">A. Senarai Program Dan Aktiviti</div>
        <table class="list">
            <thead>
                <tr>
                    <th class="no">Bil</th>
                    <th style="width: 15%;">No. Rujukan</th>
                    <th style="width: 18%;">Nama Program / Aktiviti</th>
                    <th>Kategori Program</th>
                    <th>Tarikh Program</th>
                    <th>Masa Mula Dan Tamat</th>
                    <th style="width: 15%;">Lokasi Program</th>
                    <th>Bahagian / Unit</th>
                    <th>Pegawai Penyelaras</th>
                    <th>Pegawai Pelaksana</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($programs === []): ?>
                    <tr>
                        <td colspan="10">Tiada rekod.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($programs as $i => $p): ?>
                    <tr>
                        <td class="no"><?= $i + 1 ?></td>
                        <td><?= e($p['ref_no']) ?></td>
                        <td><?= e($p['name']) ?></td>
                        <td><?= e($p['category']) ?></td>
                        <td><?= e($p['date']) ?></td>
                        <td><?= e($p['time']) ?></td>
                        <td><?= nl2brSafe($p['location']) ?></td>
                        <td><?= e($p['division']) ?></td>
                        <td><?= e($p['coordinator']) ?></td>
                        <td><?= e($p['executor']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- ==================== B. SASARAN & PENGURUSAN ==================== -->
        <div class="section-title">B. Sasaran, Peserta Dan Pengurusan Program</div>
        <table class="list">
            <thead>
                <tr>
                    <th class="no">Bil</th>
                    <th style="width: 20%;">No. Rujukan</th>
                    <th>Kumpulan Sasaran</th>
                    <th class="num">Jumlah Peserta</th>
                    <th class="num">Anggaran Perbelanjaan (RM)</th>
                    <th>Sumber Peruntukan</th>
                    <th>Status Kelulusan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($programs as $i => $p): ?>
                    <tr>
                        <td class="no"><?= $i + 1 ?></td>
                        <td><?= e($p['ref_no']) ?></td>
                        <td><?= e($p['target']) ?></td>
                        <td class="num"><?= e(number_format($p['participants'])) ?></td>
                        <td class="num"><?= e($p['expenses'] !== null ? number_format($p['expenses'], 2) : '-') ?></td>
                        <td><?= e($p['allocation']) ?></td>
                        <td><?= e($p['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total">
                    <td colspan="3" class="num">Jumlah Keseluruhan</td>
                    <td class="num"><?= e(number_format($summary['participants'])) ?></td>
                    <td class="num"><?= e(number_format($summary['expenses'], 2)) ?></td>
                    <td colspan="2"></td>
                </tr>
            </tbody>
        </table>

        <!-- ==================== C. AGENSI ==================== -->
        <div class="section-title">C. Agensi Dan Rakan Strategik</div>
        <table class="list">
            <thead>
                <tr>
                    <th class="no">Bil</th>
                    <th style="width: 20%;">No. Rujukan</th>
                    <th>Nama Agensi</th>
                    <th>Rakan Strategik</th>
                    <th style="width: 22%;">Peranan</th>
                    <th style="width: 22%;">Penglibatan</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 0; ?>
                <?php foreach ($programs as $p): ?>
                    <?php foreach ($p['agencies'] as $row): ?>
                        <tr>
                            <td class="no"><?= ++$no ?></td>
                            <td><?= e($p['ref_no']) ?></td>
                            <td><?= e($row['program_agency_name']) ?></td>
                            <td><?= e($row['program_strategic_partner'] ?: '-') ?></td>
                            <td><?= nl2brSafe($row['program_role_description'] ?: '-') ?></td>
                            <td><?= nl2brSafe($row['program_involvement'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <?php if ($no === 0): ?>
                    <tr>
                        <td colspan="6">Tiada rekod.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- ==================== D. OBJEKTIF & RINGKASAN ==================== -->
        <div class="section-title">D. Objektif, Perancangan Dan Pelaksanaan Program</div>
        <table class="list">
            <thead>
                <tr>
                    <th class="no">Bil</th>
                    <th style="width: 20%;">No. Rujukan</th>
                    <th style="width: 25%;">Objektif Program</th>
                    <th style="width: 25%;">Sinopsis / Penerangan Program</th>
                    <th>Pengisian / Aktiviti Yang Dirancang</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($programs === []): ?>
                    <tr>
                        <td colspan="5">Tiada rekod.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($programs as $i => $p): ?>
                    <tr>
                        <td class="no"><?= $i + 1 ?></td>
                        <td><?= e($p['ref_no']) ?></td>
                        <td>
                            <?php foreach ($p['objectives'] as $n => $objective): ?>
                                <?= $n + 1 ?>. <?= nl2brSafe($objective) ?><br>
                            <?php endforeach; ?>
                            <?= $p['objectives'] === [] ? '-' : '' ?>
                        </td>
                        <td><?= nl2brSafe($p['synopsis'] ?: '-') ?></td>
                        <td>
                            <?php foreach ($p['activities'] as $n => $activity): ?>
                                <?= $n + 1 ?>. <?= nl2brSafe($activity) ?><br>
                            <?php endforeach; ?>
                            <?= $p['activities'] === [] ? '-' : '' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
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

        <div class="footnote">Laporan ini dijana oleh sistem ISISA, Majlis Bandaraya Shah Alam.</div>

    </div>
</body>

</html>