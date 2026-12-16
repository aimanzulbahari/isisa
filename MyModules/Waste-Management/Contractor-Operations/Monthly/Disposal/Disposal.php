<?php

declare(strict_types=1);

require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/DisposalController.php';
$view = handleOpkMonthlyDisposal();
$ym = $view['ym'];
$f = $view['f'];
$url = $view['url'];
$matrix = $view['matrix'];
$err = $view['errors'];
$r = $view['row'];

$pageTitle   = 'Laporan Pelupusan';
$pageHeading = 'Laporan Pelupusan, ' . opkMonthLabelFull($ym);
$pageIntro   = 'Pelupusan sampah (metrik tan) mengikut jenis kontraktor dan jenis sisa.';
require dirname(__DIR__, 2) . '/Shared/LayoutTop.php';
echo opkMonthNav($ym, 'pelupusan', '<a class="btn btn-export btn-export-excel toolbar-ctl" href="' . e($view['exportUrl']) . '"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Ekstrak ke Excel</a>');
echo opkApprovalPanel($ym, 'pelupusan');
?>

<section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan pelupusan">
    <?= opkStatCard('bi-trash3', e(number_format($view['total'], 2)) . ' <small class="fs-6 text-muted">tan</small>', 'Jumlah pelupusan', 'Kumulatif ' . e(number_format($view['totalCum'], 2)) . ' tan', 1) ?>
    <?php $i = 2; foreach (OPK_JENIS_SISA_PELUPUSAN as $j): ?>
        <?= opkStatCard('bi-recycle', e(number_format($view['byWaste'][$j]['berat'], 2)) . ' <small class="fs-6 text-muted">tan</small>', 'Sisa ' . strtolower($j),
            'Kumulatif ' . e(number_format($view['byWaste'][$j]['kum'], 2)) . ' tan · <a href="' . e($url(['sisa' => $j])) . '#senarai">senarai</a>', $i++) ?>
    <?php endforeach; ?>
</section>

<section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-1">
    <h2 class="h6 fw-semibold mb-3">Pelupusan mengikut jenis kontraktor dan jenis sisa (tan)</h2>
    <div class="table-responsive"><table class="table table-isisa align-middle small opk-matrix">
        <thead>
            <tr><th rowspan="2">Jenis kontraktor</th><th rowspan="2" class="text-end">Baris</th>
                <?php foreach (OPK_JENIS_SISA_PELUPUSAN as $j): ?><th class="text-end" colspan="2"><?= e($j) ?></th><?php endforeach; ?></tr>
            <tr><?php foreach (OPK_JENIS_SISA_PELUPUSAN as $j): ?><th class="text-end">Bulan</th><th class="text-end">Kum.</th><?php endforeach; ?></tr>
        </thead>
        <tbody>
            <?php foreach (OPK_KATEGORI_KONTRAKTOR as $k): if (empty($matrix[$k])) { continue; } ?>
                <tr><td><a href="<?= e(routeUrl('waste-contractor-monthly-disposal', ['kategori' => $k])) ?>#senarai"><?= e($k) ?></a><?= in_array($k, OPK_KATEGORI_URS, true) ? '' : ' <span class="text-muted">(lain)</span>' ?></td>
                    <td class="text-end tabular-nums"><?= (int) array_sum(array_column($matrix[$k], 'n')) ?></td>
                    <?php foreach (OPK_JENIS_SISA_PELUPUSAN as $j): $c = $matrix[$k][$j] ?? null; ?>
                        <td class="text-end tabular-nums"><?= $c ? opkFmt($c['berat'], 'tan') : '' ?></td><td class="text-end tabular-nums text-muted"><?= $c ? opkFmt($c['kum'], 'tan') : '' ?></td>
                    <?php endforeach; ?></tr>
            <?php endforeach; ?>
            <?php if (!$matrix): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">Tiada data pelupusan bagi bulan ini.</td></tr>
            <?php else: ?>
                <tr class="opk-total-row"><td>Jumlah</td><td class="text-end tabular-nums"><?= (int) array_sum(array_map(fn ($m) => array_sum(array_column($m, 'n')), $matrix)) ?></td>
                    <?php foreach (OPK_JENIS_SISA_PELUPUSAN as $j): ?><td class="text-end tabular-nums"><?= e(number_format($view['byWaste'][$j]['berat'], 2)) ?></td><td class="text-end tabular-nums"><?= e(number_format($view['byWaste'][$j]['kum'], 2)) ?></td><?php endforeach; ?></tr>
            <?php endif; ?>
        </tbody>
    </table></div>
    <p class="small text-muted mb-0">Jumlah dikira daripada baris kontraktor / zon di bawah. Baris tanpa nilai bulan ini dikira sebagai 0. "(lain)" ialah jenis kontraktor di luar enam jenis utama.</p>
</section>

<?php $cc = $view['catCum']; ?>
<?= opkChartBK('Berat mengikut jenis kontraktor (tan)', array_keys($cc), array_column(array_values($cc), 0), array_column(array_values($cc), 1), 'tan') ?>

<?php if ($view['summary']): ?>
    <section class="isisa-card p-3 p-md-4 mb-4 animate-in">
        <?= opkStatHeader('pelupusan_ringkas', $ym) ?>
        <div class="table-responsive"><table class="table table-isisa align-middle small">
            <thead><tr><th>Aktiviti / unit / zon</th><th class="text-end">Dilaporkan (bulan)</th><th class="text-end">Dilaporkan (kumulatif)</th><th class="text-end">Dikira daripada baris</th><th class="text-end">Beza</th></tr></thead>
            <tbody>
                <?php $group = null; foreach ($view['summary'] as $x):
                    $calc = $view['computed'][$x['kumpulan'] . '|' . $x['item']] ?? $view['computed'][$x['item']] ?? null;
                    $diff = $calc !== null && $x['nilai1'] !== null ? $calc - (float) $x['nilai1'] : null;
                    $isTotal = (bool) preg_match('/^jumlah/i', (string) $x['kumpulan']);
                    $longGroup = strlen((string) $x['kumpulan']) > 2 && !$isTotal;
                    if ($x['kumpulan'] !== $group && $longGroup): ?><tr class="opk-group-row"><th colspan="5"><?= e(opkCleanLabel($x['kumpulan'])) ?></th></tr><?php endif; $group = $x['kumpulan']; ?>
                    <tr class="<?= $isTotal ? 'opk-total-row' : '' ?>">
                        <td class="<?= $longGroup ? 'ps-4' : '' ?>"><?= $isTotal ? e(ucfirst(mb_strtolower((string) $x['kumpulan']))) . ': ' : (!$longGroup && $x['kumpulan'] && !preg_match('/^[A-Z]\.?$/', (string) $x['kumpulan']) ? e($x['kumpulan']) . ': ' : '') ?><?= e(opkCleanLabel($x['item'])) ?></td>
                        <td class="text-end tabular-nums"><?= opkFmt($x['nilai1'], 'tan') ?></td><td class="text-end tabular-nums"><?= opkFmt($x['kumulatif1'], 'tan') ?></td>
                        <td class="text-end tabular-nums"><?= $calc !== null ? e(number_format($calc, 2)) : '' ?></td>
                        <td class="text-end tabular-nums<?= $diff !== null && abs($diff) > 0.005 ? ' text-danger fw-semibold' : '' ?>"><?= $diff === null ? '' : (abs($diff) > 0.005 ? e(sprintf('%+.2f', $diff)) : 'Sepadan') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table></div>
        <p class="small text-muted mb-0">Lajur "Dilaporkan" ialah angka ringkasan seperti dalam laporan mesyuarat. Lajur "Beza" membantu pegawai menyemak sama ada ringkasan sepadan dengan baris kontraktor.</p>
        <div class="mt-3"><?= opkStatChart($view['summary'], 'pelupusan_ringkas', false) ?></div>
    </section>
<?php endif; ?>

<?php foreach ($view['extraStats'] as $tbl => $rows): ?>
    <section class="isisa-card p-3 p-md-4 mb-4 animate-in"><?= opkStatHeader($tbl, $ym) ?><?= opkStatTable($rows, $tbl, $tbl !== 'pelupusan_industri') ?>
        <?php if ($rows): ?><div class="mt-3"><?= opkStatChart($rows, $tbl, false) ?></div><?php endif; ?></section>
<?php endforeach; ?>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xxl-8">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in" id="senarai">
            <form method="get" action="<?= e(routeUrl('waste-contractor-monthly-disposal')) ?>" class="row g-2 mb-3 opk-no-print">
                <div class="col-12 col-md-4"><select name="kategori" class="form-select form-select-sm" aria-label="Jenis kontraktor"><?= opkTextOptions(OPK_KATEGORI_KONTRAKTOR, $f['kategori'], 'Semua jenis kontraktor') ?></select></div>
                <div class="col-6 col-md-3"><select name="sisa" class="form-select form-select-sm" aria-label="Jenis sisa"><?= opkTextOptions(OPK_JENIS_SISA_PELUPUSAN, $f['sisa'], 'Semua jenis sisa') ?></select></div>
                <div class="col-6 col-md-3"><input type="search" name="q" value="<?= e($f['q']) ?>" maxlength="60" class="form-control form-control-sm" placeholder="Kontraktor, zon, kawasan" aria-label="Carian"></div>
                <div class="col-12 col-md-2 d-flex gap-2"><button class="btn btn-sm btn-primary flex-fill">Tapis</button>
                    <?php if ($f['kategori'] || $f['sisa'] || $f['q']): ?><a class="btn btn-sm toolbar-ctl-outline" href="<?= e(routeUrl('waste-contractor-monthly-disposal')) ?>#senarai" title="Kosongkan">&times;</a><?php endif; ?></div>
            </form>
            <p class="small mb-2"><?= count($view['rows']) ?> baris, <?= e(number_format(array_sum(array_map(fn ($x) => (float) $x['berat_tan'], $view['rows'])), 2)) ?> tan bulan ini.</p>
            <div class="table-responsive"><table class="table table-isisa align-middle small">
                <thead><tr><th>Zon</th><th>Kontraktor</th><th>Kawasan</th><th>Sisa</th><th class="text-end">Bulan (tan)</th><th class="text-end">Kumulatif (tan)</th><th></th></tr></thead>
                <tbody>
                    <?php $grp = null; foreach ($view['rows'] as $x): $g = $x['kategori'] . ($x['sub_kategori'] ? ' · ' . $x['sub_kategori'] : '');
                        if ($g !== $grp): ?><tr class="opk-group-row"><th colspan="7"><?= e($g) ?></th></tr><?php endif; $grp = $g; ?>
                        <tr><td class="fw-semibold"><?= e($x['kod_zon']) ?></td><td><?= e($x['nama_kontraktor']) ?><?= $x['catatan'] ? '<div class="text-muted">' . e($x['catatan']) . '</div>' : '' ?></td>
                            <td><?= e($x['kawasan']) ?></td><td><?= e($x['jenis_sisa']) ?></td>
                            <td class="text-end tabular-nums"><?= opkFmt($x['berat_tan'], 'tan') ?></td><td class="text-end tabular-nums"><?= opkFmt($x['kumulatif_tan'], 'tan') ?></td>
                            <td class="text-end"><?php if ($view['canEdit']): ?><a class="btn-action" href="<?= e($url(['edit' => $x['pelupusan_id']])) ?>#borang" title="Kemas kini" aria-label="Kemas kini baris"><i class="bi bi-pencil" aria-hidden="true"></i></a><?php endif; ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$view['rows']): ?><tr><td colspan="7" class="text-center text-muted py-4">Tiada baris sepadan.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </section>
    </div>
    <div class="col-12 col-xxl-4">
        <section class="isisa-card p-3 p-md-4 animate-in" id="borang">
            <?php if (!$view['canEdit']): ?>
                <h2 class="h6 fw-semibold mb-2">Kemas kini</h2>
                <p class="small text-muted mb-0"><?= $view['locked'] ? 'Data pelupusan bulan ini telah disahkan dan dikunci.' : 'Hanya penyemak (penyelia) atau pentadbir boleh mengisi data pelupusan.' ?></p>
            <?php else: ?>
                <h2 class="h6 fw-semibold mb-3"><?= $view['edit'] ? 'Kemas kini' : 'Tambah' ?> baris pelupusan</h2>
                <?php if ($err): ?><div class="alert alert-danger small py-2">Sila semak medan bertanda merah.</div><?php endif; ?>
                <form method="post" action="<?= e($url()) ?>" class="form-isisa" novalidate>
                    <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                    <div class="row g-2">
                        <div class="col-12"><label class="form-label small fw-medium mb-1" for="p_k">Jenis kontraktor <span class="text-danger">*</span></label>
                            <select id="p_k" name="kategori" class="form-select form-select-sm<?= isset($err['kategori']) ? ' is-invalid' : '' ?>"><?= opkTextOptions(OPK_KATEGORI_KONTRAKTOR, $r['kategori'] ?? $f['kategori']) ?></select><?= opkFieldError($err, 'kategori') ?></div>
                        <div class="col-6"><label class="form-label small fw-medium mb-1" for="p_sk">Sub-kategori</label>
                            <input id="p_sk" name="sub_kategori" maxlength="60" value="<?= e($r['sub_kategori'] ?? '') ?>" placeholder="cth. Pangsapuri Kos Rendah" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small fw-medium mb-1" for="p_s">Jenis sisa <span class="text-danger">*</span></label>
                            <select id="p_s" name="jenis_sisa" class="form-select form-select-sm<?= isset($err['jenis_sisa']) ? ' is-invalid' : '' ?>"><?= opkTextOptions(OPK_JENIS_SISA_PELUPUSAN, $r['jenis_sisa'] ?? $f['sisa']) ?></select><?= opkFieldError($err, 'jenis_sisa') ?></div>
                        <div class="col-12"><label class="form-label small fw-medium mb-1" for="p_c">Kontraktor</label>
                            <select id="p_c" name="kontraktor_id" class="form-select form-select-sm<?= isset($err['kontraktor_id']) ? ' is-invalid' : '' ?>"><?= opkOptions($view['contractors'], $r['kontraktor_id'] ?? '', fn ($k) => $k['nama_kontraktor'] . ' (' . ($k['kod_zon'] ?: $k['kod_kontraktor']) . ')', '-- Tiada / isi nama --') ?></select><?= opkFieldError($err, 'kontraktor_id') ?></div>
                        <div class="col-12"><label class="form-label small fw-medium mb-1" for="p_n">Nama seperti dilaporkan</label>
                            <input id="p_n" name="nama_kontraktor" maxlength="150" value="<?= e($r['nama_kontraktor'] ?? '') ?>" class="form-control form-control-sm<?= isset($err['nama_kontraktor']) ? ' is-invalid' : '' ?>"><?= opkFieldError($err, 'nama_kontraktor') ?></div>
                        <div class="col-6"><label class="form-label small fw-medium mb-1" for="p_z">Zon</label><input id="p_z" name="kod_zon" maxlength="40" value="<?= e($r['kod_zon'] ?? '') ?>" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small fw-medium mb-1" for="p_a">Kawasan / seksyen</label><input id="p_a" name="kawasan" maxlength="200" value="<?= e($r['kawasan'] ?? '') ?>" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small fw-medium mb-1" for="p_b">Berat bulan (tan)</label>
                            <input id="p_b" type="number" step="0.01" min="0" name="berat_tan" value="<?= e($r['berat_tan'] ?? '') ?>" class="form-control form-control-sm<?= isset($err['berat_tan']) ? ' is-invalid' : '' ?>"><?= opkFieldError($err, 'berat_tan') ?></div>
                        <div class="col-6"><label class="form-label small fw-medium mb-1" for="p_kt">Kumulatif (tan)</label>
                            <input id="p_kt" type="number" step="0.01" min="0" name="kumulatif_tan" value="<?= e($r['kumulatif_tan'] ?? '') ?>" class="form-control form-control-sm<?= isset($err['kumulatif_tan']) ? ' is-invalid' : '' ?>"><?= opkFieldError($err, 'kumulatif_tan') ?></div>
                        <div class="col-12"><label class="form-label small fw-medium mb-1" for="p_ct">Catatan</label><input id="p_ct" name="catatan" maxlength="255" value="<?= e($r['catatan'] ?? '') ?>" class="form-control form-control-sm"></div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <?php if ($view['edit']): ?><a class="btn toolbar-ctl-outline" href="<?= e($url()) ?>">Batal</a><?php endif; ?>
                        <button class="btn btn-primary"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                    </div>
                </form>
                <?php if ($view['edit']): ?>
                    <form method="post" action="<?= e($url()) ?>" class="mt-3 pt-3 border-top"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                        <button class="btn btn-sm btn-danger-soft w-100" name="padam" value="1" data-opk-confirm="Padam baris pelupusan ini?"><i class="bi bi-trash" aria-hidden="true"></i> Padam baris</button></form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php
require dirname(__DIR__, 2) . '/Shared/LayoutBottom.php';
