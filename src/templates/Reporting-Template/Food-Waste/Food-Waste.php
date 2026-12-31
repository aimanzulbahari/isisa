<?php

declare(strict_types=1);

/**
 * Templat PDF bagi dua laporan Sisa Makanan: Laporan Bulanan (A4) dan Laporan Aliran (A4 melintang).
 *
 * Diisi oleh MyModules/Waste-Management/Food-Waste/Report/Export/ExportController.php (fwReportPdf).
 * Pemboleh ubah: $report (see Report/ReportTables.php), $logo.
 *
 * Gaya sama seperti templat Program-Activity. Susun atur guna <table> dan CSS ringkas (tiada
 * flex / grid) supaya boleh dijana dengan mPDF. Jangan letak "size" di dalam @page.
 */
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title><?= e($report['title']) ?></title>

    <style>
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.4;
            color: #1f2a22;
        }

        /* footer: kaki halaman yang sama pada setiap halaman (htmlpagefooter dalam <body>) */
        @page {
            margin: 12mm;
            footer: html_fwFooter;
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

        .changed {
            margin: 0 0 10px;
            padding: 6px 10px;
            border: 1px solid #e0b562;
            background-color: #fef6e7;
            color: #5c3b06;
            font-size: 8.5pt;
        }

        .changed-title {
            font-weight: bold;
        }

        .changed-item {
            margin-top: 3px;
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
            margin: 14px 0 6px;
            padding: 6px 10px;
            background: #386641;
            color: #ffffff;
            font-size: 9.5pt;
            font-weight: bold;
            page-break-after: avoid;
        }

        .list {
            margin-top: 14px;
        }

        /* Tajuk jadual ialah baris pertama thead, supaya tidak terpisah daripada jadualnya */
        .list thead {
            display: table-header-group;
        }

        .list .heading th {
            padding: 6px 10px;
            border: 1px solid #386641;
            background: #386641;
            color: #ffffff;
            font-size: 9.5pt;
        }

        /* Jadual pendek tidak dipotong kepada dua muka surat (autosize="1": jangan kecilkan tulisan) */
        .keep {
            page-break-inside: avoid;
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

        .list .table-note {
            font-size: 8pt;
            color: #5c6b60;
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

        /* Kaki halaman (htmlpagefooter di bawah): pada setiap halaman, jadi tidak pernah jatuh seorang diri ke halaman baharu */
        .footnote {
            padding-top: 6px;
            border-top: 1px solid #cfd9cc;
            font-size: 7.5pt;
            color: #5c6b60;
            text-align: center;
        }
    </style>
</head>

<body>

    <htmlpagefooter name="fwFooter">
        <div class="footnote">Laporan ini dijana oleh sistem ISISA, Majlis Bandaraya Shah Alam. &nbsp;|&nbsp; Muka surat {PAGENO} daripada {nbpg}</div>
    </htmlpagefooter>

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

    <div class="title"><?= e($report['title']) ?></div>
    <div class="period"><?= e($report['period']) ?></div>
    <?php if (FwReferenceData::sampleNote() !== null): ?><div class="sample"><?= e(FwReferenceData::sampleNote()) ?></div><?php endif; ?>

    <table class="meta">
        <tr>
            <td>Tarikh Dijana : <?= e(date('d/m/Y h:i A')) ?></td>
            <td class="right">Dijana Oleh : <?= e(userDisplayName()) ?></td>
        </tr>
    </table>

    <?php if (($report['changes'] ?? []) !== []): ?>
        <!-- Pembetulan selepas tempoh laporan (sama seperti di skrin, Report/ReportChangesNote.php) -->
        <div class="changed">
            <div class="changed-title"><?= e(FW_REPORT_CHANGED_TITLE) ?></div>
            <div>Jika laporan ini sudah dihantar, bandingkan semula dengan salinan yang dihantar.</div>
            <?php foreach ($report['changes'] as $i => $c): ?>
                <div class="changed-item"><?= $i + 1 ?>. <?= e(fwReportChangeText($c)) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (($report['summary'] ?? '') !== ''): ?>
        <div class="section-title">Rumusan</div>
        <p><?= e($report['summary']) ?></p>
    <?php endif; ?>

    <!-- ==================== JADUAL ==================== -->
    <?php foreach ($report['tables'] as $table): ?>
        <table class="list<?= count($table['rows']) <= 25 ? ' keep' : '' ?>" autosize="1">
            <thead>
                <tr class="heading">
                    <th colspan="<?= count($table['columns']) ?>"><?= e($table['title']) ?></th>
                </tr>
                <tr>
                    <?php foreach ($table['columns'] as [$label, $format]): ?>
                        <th class="<?= $format === 'no' ? 'no' : (fwReportIsNumber($format) ? 'num' : '') ?>"><?= e($label) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($table['rows'] === []): ?>
                    <tr>
                        <td colspan="<?= count($table['columns']) ?>">Tiada rekod.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($table['rows'] as $row): ?>
                    <tr>
                        <?php foreach ($row as $i => $value): ?>
                            <?php $format = $table['columns'][$i][1]; ?>
                            <td class="<?= $format === 'no' ? 'no' : (fwReportIsNumber($format) ? 'num' : '') ?>"><?= e(fwReportCell($value, $format)) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if ($table['total'] !== null && $table['rows'] !== []): ?>
                    <?php
                    [$totalLabel, $totals] = $table['total'];
                    $before = count($table['columns']) - count($totals);
                    ?>
                    <tr class="total">
                        <td colspan="<?= $before ?>"><?= e($totalLabel) ?></td>
                        <?php foreach ($totals as $i => $value): ?>
                            <td class="num"><?= e(fwReportCell($value, $table['columns'][$before + $i][1])) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endif; ?>
                <?php if ($table['note'] !== ''): ?>
                    <tr>
                        <td colspan="<?= count($table['columns']) ?>" class="table-note"><?= e($table['note']) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endforeach; ?>

    <!-- ==================== CARA ANGKA DIKIRA + TANDATANGAN ==================== -->
    <!-- Satu blok yang tidak dipecah: tandatangan tidak terpisah seorang diri di halaman tanpa angka -->
    <table class="keep-together" style="width: 100%; page-break-inside: avoid; border-collapse: collapse;"><tr><td style="padding: 0; border: 0;">
    <div class="section-title">Cara Angka Dikira</div>
    <?php foreach ($report['notes'] as $i => $note): ?>
        <div class="note"><?= $i + 1 ?>. <?= e($note) ?></div>
    <?php endforeach; ?>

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
    </td></tr></table>

</body>

</html>
