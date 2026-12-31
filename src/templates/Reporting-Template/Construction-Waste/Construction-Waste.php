<?php

declare(strict_types=1);

/**
 * Templat PDF (A4) bagi Laporan Jawatankuasa Sisa Binaan: bahagian J (jenis sisa), K (sumber sisa,
 * dengan pecahan kawasan jika ada fail trip) dan L (rumusan PPKP).
 *
 * Diisi oleh MyModules/Waste-Management/Constrution-Waste/Committee/CommitteeController.php (cwCommitteePdf).
 * Pemboleh ubah: $report (see cwCommitteeReport), $logo.
 *
 * Gaya sama seperti templat Food-Waste. Susun atur guna <table> dan CSS ringkas (tiada flex / grid)
 * supaya boleh dijana dengan mPDF. Jangan letak "size" di dalam @page.
 */
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Laporan Sisa Binaan <?= e($report['name']) ?></title>

    <style>
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.4;
            color: #1f2a22;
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

        .letterhead {
            border-bottom: 3px solid #386641;
        }

        .letterhead td {
            padding: 0 0 10px;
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
            margin: 14px 0 2px;
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        .period {
            margin: 0 0 10px;
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
        }

        .sample {
            margin: 0 0 10px;
            padding: 6px 10px;
            border: 1px solid #b45309;
            color: #8a3d05;
            font-size: 8.5pt;
            font-weight: bold;
            text-align: center;
        }

        .meta td {
            padding: 0 0 8px;
            font-size: 8.5pt;
            color: #5c6b60;
        }

        .meta .right {
            text-align: right;
        }

        .section-title {
            margin: 8px 0 6px;
            padding: 6px 10px;
            background: #386641;
            color: #ffffff;
            font-size: 9.5pt;
            font-weight: bold;
            page-break-after: avoid;
        }

        /* Jadual pendek tidak dipotong kepada dua muka surat (autosize="1": jangan kecilkan tulisan) */
        .keep {
            page-break-inside: avoid;
        }

        /* Jadual daripada Constrution-Waste/Shared/Figures.php (kelas yang sama seperti halaman) */
        .table-isisa th {
            padding: 3px 6px;
            border: 1px solid #cfd9cc;
            background: #e4ede1;
            font-size: 8pt;
            vertical-align: middle;
        }

        .table-isisa td,
        .table-isisa tbody th {
            padding: 3px 6px;
            border: 1px solid #cfd9cc;
            background: #ffffff;
            font-size: 8.5pt;
            font-weight: normal;
        }

        .table-isisa tfoot td {
            background: #f3f7f1;
            font-weight: bold;
        }

        .table-isisa th.text-end,
        .table-isisa td.text-end {
            text-align: right;
        }

        .sub-title {
            margin: 9px 0 3px;
            font-size: 9pt;
            font-weight: bold;
            page-break-after: avoid;
        }

        .legend {
            margin: 2px 0 0;
            font-size: 8pt;
            text-align: center;
        }

        .section {
            page-break-before: always;
        }

        .summary h4 {
            margin: 8px 0 2px;
            font-size: 9pt;
        }

        .summary p {
            margin: 0 0 6px;
            text-align: justify;
        }

        .note {
            margin: 4px 0 0;
            font-size: 8pt;
            color: #5c6b60;
        }

        .sign {
            margin-top: 26px;
            page-break-inside: avoid;
        }

        /* Garis tandatangan ialah sempadan sel: mPDF tidak melukis sempadan <div> di dalam sel */
        .sign td {
            width: 30%;
            padding: 0;
            font-size: 8.5pt;
        }

        .sign .gap {
            width: 5%;
        }

        .sign .line {
            height: 48px;
            border-bottom: 1px solid #1f2a22;
        }

        .sign .fields {
            padding-top: 6px;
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

    <!-- ==================== KEPALA LAPORAN ==================== -->
    <table class="letterhead">
        <tr>
            <?php if ($logo !== null): ?>
                <td style="width: 78px;"><img src="<?= e($logo) ?>" alt="Logo MBSA" style="width: 62px;"></td>
            <?php endif; ?>
            <td>
                <div class="org-name">Majlis Bandaraya Shah Alam</div>
                <div class="org-sub">Jabatan Kebersihan Awam &amp; Kelestarian Sisa</div>
                <div class="org-sub">Informasi Sisa Shah Alam (ISISA)</div>
            </td>
        </tr>
    </table>

    <div class="title">Laporan Penerimaan Sisa Binaan</div>
    <div class="period"><?= e($report['name']) ?></div>
    <?php if (CwReport::sampleMonths() !== null): ?>
        <div class="sample"><?= e(CW_SAMPLE_NOTE) ?></div>
    <?php endif; ?>
    <?php if ($report['open'] !== []): ?>
        <div class="sample">DRAF. Belum dikunci: <?= e(implode(', ', $report['open'])) ?>.</div>
    <?php endif; ?>
    <?php if ($report['noSummary']): ?>
        <div class="sample">DRAF. Rumusan PPKP belum ditulis.</div>
    <?php endif; ?>

    <table class="meta">
        <tr>
            <td>Tarikh Dijana : <?= e(date('d/m/Y h:i A')) ?></td>
            <td class="right">Dijana Oleh : <?= e(userDisplayName()) ?></td>
        </tr>
    </table>

    <?php foreach ($report['sections'] as $i => $s): ?>
        <div<?= $i > 0 ? ' class="section"' : '' ?>>
            <div class="section-title"><?= e($s['letter']) ?>. <?= e($s['title']) ?></div>
            <?= cwMonthTable($report['record'], $report['all'], $s['key']) ?>

            <div class="sub-title"><?= e($s['chartTitle']) ?> (tan)</div>
            <?= cwChartSvg($s['chart']) ?>
            <div class="legend">
                <?php foreach ($s['chart']['series'] as $x): ?>
                    <span style="background: <?= e($x['colour']) ?>; color: <?= e($x['colour']) ?>;">&nbsp;&nbsp;&nbsp;</span>&nbsp;<?= e($x['name']) ?>&nbsp;&nbsp;&nbsp;&nbsp;
                <?php endforeach; ?>
            </div>

            <div class="sub-title">Jumlah Keseluruhan Mengikut Bulan, <?= e($report['year']) ?></div>
            <?= cwYearTable($report['all'], $report['year'], $s['key'], $report['month'], false) ?>
            <?php if ($report['open'] !== []): ?>
                <div class="note">* Belum dikunci; angka mungkin berubah.</div>
            <?php endif; ?>
            <?php if ($s['key'] === 'sources' && $report['areas'] !== null): ?>
                <div class="sub-title">Mengikut Kawasan, <?= e($report['name']) ?> (daripada fail trip)</div>
                <?= cwAreaTable($report['areas']) ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <!-- ==================== L. RUMUSAN PPKP ==================== -->
    <div class="section-title" style="margin-top: 14px;">L. Rumusan PPKP bagi bulan <?= e($report['name']) ?></div>
    <div class="summary">
        <?php if ($report['summary'] !== null): ?>
            <?= cwSummaryHtml($report['summary'], 'h4', '', '') ?>
            <div class="note"><?= e(cwSummaryByline($report['summary'])) ?></div>
        <?php else: ?>
            <p><?= $report['noSummary'] ? 'Belum ditulis.' : 'Tiada rumusan dalam rekod yang diimport.' ?></p>
        <?php endif; ?>
    </div>
    <?php if ($report['amended'] !== []): ?>
        <div class="note">Angka asal telah dipinda: <?= e(implode(', ', $report['amended'])) ?>.</div>
    <?php endif; ?>

    <!-- ==================== TANDATANGAN ==================== -->
    <?php $signers = ['Disediakan Oleh', 'Disemak Oleh', 'Disahkan Oleh']; ?>
    <table class="sign">
        <tr>
            <?php foreach ($signers as $i => $label): ?>
                <?= $i > 0 ? '<td class="gap"></td>' : '' ?>
                <td><strong><?= e($label) ?>:</strong></td>
            <?php endforeach; ?>
        </tr>
        <tr>
            <?php foreach ($signers as $i => $label): ?>
                <?= $i > 0 ? '<td class="gap"></td>' : '' ?>
                <td class="line"></td>
            <?php endforeach; ?>
        </tr>
        <tr>
            <?php foreach ($signers as $i => $label): ?>
                <?= $i > 0 ? '<td class="gap"></td>' : '' ?>
                <td class="fields">Nama : <br>Jawatan : <br>Tarikh : </td>
            <?php endforeach; ?>
        </tr>
    </table>

    <div class="footnote">Laporan ini dijana oleh sistem ISISA, Majlis Bandaraya Shah Alam.</div>

</body>

</html>
