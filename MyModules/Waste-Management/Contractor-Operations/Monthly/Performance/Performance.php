<?php

declare(strict_types=1);

require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/PerformanceController.php';
$view = handleOpkMonthlyPerformance();
$ym = $view['ym'];

$err = $view['errors'];
$r = $view['row'];
$self = routeUrl('waste-contractor-monthly-performance');

$pageTitle   = 'Prestasi Kontraktor';
$pageHeading = 'Prestasi Kontraktor, ' . opkMonthLabelFull($ym);
$pageIntro   = 'Notis tindakan pembetulan, notis amaran dan potongan bayaran kontraktor.';
require dirname(__DIR__, 2) . '/Shared/LayoutTop.php';
echo opkMonthNav($ym, 'prestasi', '<a class="btn btn-export btn-export-excel toolbar-ctl" href="' . e(routeUrl('waste-contractor-monthly-performance', ['eksport' => 'xlsx'])) . '"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Excel</a>');
echo opkApprovalPanel($ym, 'prestasi');
?>

<?php
$sel = $view['sel'];
$n0 = fn ($v) => $v ? number_format((float) $v) : '-';
$rm0 = fn ($v) => $v ? number_format((float) $v, 2) : '-';
$bln = opkMonthLabelFull($ym);
$blnShort = explode(' ', $bln)[0];
$appointedAction = function (string $t) use ($sel): array {
    $j = ['b' => 0, 'kb' => 0];
    foreach ($sel as $k => $v) {
        if (!isset(OPK_KATEGORI_PRESTASI_KDEB[$k]) && isset($v[$t])) {
            $j['b'] += $v[$t]['b'];
            $j['kb'] += $v[$t]['kb'];
        }
    }
    return $j;
};
$ntp = $view['ntp'];
?>
<section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-1">
    <h2 class="h6 fw-semibold mb-3">Pemantauan Prestasi Kontraktor Kutipan Sampah dan Pembersihan Awam KDEB Bulan <?= e($bln) ?></h2>
    <h3 class="small fw-semibold mt-2">KDEB Waste Management Sdn Bhd</h3>
    <div class="table-responsive"><table class="table table-isisa align-middle small">
        <thead><tr><th rowspan="2">Bil</th><th rowspan="2">Perkara</th><?php foreach (OPK_KATEGORI_PRESTASI_KDEB as $lbl): ?><th colspan="2" class="text-end"><?= e($lbl) ?></th><?php endforeach; ?></tr>
            <tr><?php foreach (OPK_KATEGORI_PRESTASI_KDEB as $lbl): ?><th class="text-end"><?= e($blnShort) ?></th><th class="text-end">Kumulatif</th><?php endforeach; ?></tr></thead>
        <tbody>
            <tr><td>1</td><td colspan="5"><?= e(OPK_TINDAKAN_NTP) ?> :</td></tr>
            <tr><td></td><td>Bil. NTP</td><?php foreach (OPK_KATEGORI_PRESTASI_KDEB as $k => $lbl): $v = $sel[$k][OPK_TINDAKAN_NTP] ?? []; ?><td class="text-end tabular-nums"><?= $n0($v['b'] ?? 0) ?></td><td class="text-end tabular-nums"><?= $n0($v['kb'] ?? 0) ?></td><?php endforeach; ?></tr>
            <tr><td></td><td>Nilai Potongan (RM)</td><?php foreach (OPK_KATEGORI_PRESTASI_KDEB as $k => $lbl): $v = $sel[$k][OPK_TINDAKAN_NTP] ?? []; ?><td class="text-end tabular-nums"><?= $rm0($v['rm'] ?? 0) ?></td><td class="text-end tabular-nums"><?= $rm0($v['krm'] ?? 0) ?></td><?php endforeach; ?></tr>
            <tr><td>2</td><td>Pengeluaran Notis Amaran</td><?php foreach (OPK_KATEGORI_PRESTASI_KDEB as $k => $lbl): $v = $sel[$k]['Pengeluaran Notis Amaran'] ?? []; ?><td class="text-end tabular-nums"><?= $n0($v['b'] ?? 0) ?></td><td class="text-end tabular-nums"><?= $n0($v['kb'] ?? 0) ?></td><?php endforeach; ?></tr>
        </tbody></table></div>

    <h3 class="small fw-semibold mt-3">Kontraktor Lantikan MBSA</h3>
    <div class="table-responsive"><table class="table table-isisa align-middle small">
        <thead><tr><th rowspan="2">Bil</th><th rowspan="2">Perkara</th><th colspan="2" class="text-end">Bilangan</th><th colspan="2" class="text-end">Jumlah Potongan Bayaran</th></tr>
            <tr><th class="text-end"><?= e($bln) ?></th><th class="text-end">Kumulatif</th><th class="text-end"><?= e($bln) ?></th><th class="text-end">Kumulatif</th></tr></thead>
        <tbody>
            <tr><td>1</td><td colspan="5"><?= e(OPK_TINDAKAN_NTP) ?> :</td></tr>
            <?php $jA = ['b' => 0, 'kb' => 0, 'rm' => 0, 'krm' => 0];
            foreach (OPK_KATEGORI_PRESTASI_LANTIKAN as $k): $v = $sel[$k][OPK_TINDAKAN_NTP] ?? []; foreach ($jA as $c => $_) { $jA[$c] += $v[$c] ?? 0; } ?>
                <tr><td></td><td><?= e($k) ?></td><td class="text-end tabular-nums"><?= $n0($v['b'] ?? 0) ?></td><td class="text-end tabular-nums"><?= $n0($v['kb'] ?? 0) ?></td><td class="text-end tabular-nums"><?= $rm0($v['rm'] ?? 0) ?></td><td class="text-end tabular-nums"><?= $rm0($v['krm'] ?? 0) ?></td></tr>
            <?php endforeach; ?>
            <tr class="opk-total-row"><td></td><td>JUMLAH KESELURUHAN</td><td class="text-end tabular-nums"><?= $n0($jA['b']) ?></td><td class="text-end tabular-nums"><?= $n0($jA['kb']) ?></td><td class="text-end tabular-nums"><?= $rm0($jA['rm']) ?></td><td class="text-end tabular-nums"><?= $rm0($jA['krm']) ?></td></tr>
            <?php foreach (array_slice(OPK_JENIS_TINDAKAN_PRESTASI, 1) as $i => $t): $v = $appointedAction($t); ?>
                <tr><td><?= $i + 2 ?></td><td><a href="<?= e(routeUrl('waste-contractor-monthly-performance', ['tindakan' => $t])) ?>#rekod"><?= e($t) ?></a></td><td class="text-end tabular-nums"><?= $n0($v['b']) ?></td><td class="text-end tabular-nums"><?= $n0($v['kb']) ?></td><td></td><td></td></tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <p class="small text-muted mb-0">"-" bermaksud tiada rekod.</p>
</section>

<div class="row g-3 g-lg-4">
    <div class="col-12 col-xl-6"><?= opkChartBK('Potongan bayaran NTP (RM)', array_keys($ntp), array_column(array_values($ntp), 'rm'), array_column(array_values($ntp), 'krm'), 'RM') ?></div>
    <div class="col-12 col-xl-6"><?= opkChartBK('Bilangan NTP mengikut kategori', array_keys($ntp), array_column(array_values($ntp), 'bil'), array_column(array_values($ntp), 'kb')) ?></div>
</div>
<?= opkChartBK('Bilangan tindakan mengikut jenis', array_keys($view['byAction']), array_column(array_values($view['byAction']), 'b'), array_column(array_values($view['byAction']), 'kb')) ?>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xxl-8">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-3" id="rekod">
            <div class="table-head mb-3">
                <h2 class="h6 fw-semibold mb-0">Rekod prestasi<?= $view['filter'] ? ' · ' . e($view['filter']) : '' ?></h2>
                <?php if ($view['filter']): ?><a class="btn btn-sm btn-soft" href="<?= e($self) ?>#rekod">Papar semua</a><?php endif; ?>
            </div>
            <div class="table-responsive"><table class="table table-isisa align-middle small">
                <thead><tr><th>Kategori / tindakan</th><th>Kontraktor</th><th>Jenis kesalahan</th><th class="text-end">Bil.</th><th class="text-end">Potongan (RM)</th><th>Catatan</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($view['records'] as $x): ?>
                        <tr>
                            <td><b><?= e($x['jenis_tindakan']) ?></b><div class="text-muted"><?= e($x['kategori']) ?></div></td>
                            <td><?= e($x['nama_kontraktor'] ?: '-') ?><div class="text-muted"><?= e($x['kod_zon']) ?><?= $x['nama_kontraktor'] && !$x['kontraktor_id'] ? ' · belum dipautkan' : '' ?></div></td>
                            <td><?= $x['jenis_kesalahan'] ? e($x['jenis_kesalahan']) : '<span class="text-muted">-</span>' ?></td>
                            <td class="text-end tabular-nums"><?= e(number_format((int) $x['bilangan'])) ?></td>
                            <td class="text-end tabular-nums"><?= $x['potongan_rm'] !== null ? e(number_format((float) $x['potongan_rm'], 2)) : '-' ?></td>
                            <td class="text-muted"><?= e($x['catatan']) ?></td>
                            <td class="text-end"><?php if ($view['canEdit']): ?><a class="btn-action" href="<?= e(routeUrl('waste-contractor-monthly-performance', ['edit' => $x['prestasi_id']])) ?>#borang" title="Kemas kini" aria-label="Kemas kini rekod"><i class="bi bi-pencil" aria-hidden="true"></i></a><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$view['records']): ?><tr><td colspan="7" class="text-center text-muted py-4">Tiada rekod bagi bulan ini.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </section>
    </div>
    <div class="col-12 col-xxl-4">
        <section class="isisa-card p-3 p-md-4 animate-in delay-4" id="borang">
            <?php if (!$view['canEdit']): ?>
                <h2 class="h6 fw-semibold mb-2">Kemas kini</h2>
                <p class="small text-muted mb-0"><?= $view['locked'] ? 'Data prestasi bulan ini telah disahkan dan dikunci.' : 'Hanya penyemak (penyelia) atau pentadbir boleh mengisi data prestasi.' ?></p>
            <?php else: ?>
                <h2 class="h6 fw-semibold mb-1"><?= $view['edit'] ? 'Kemas kini' : 'Tambah' ?> rekod prestasi</h2>
                <p class="small text-muted">Satu rekod bagi setiap kontraktor dan jenis kesalahan, atau satu rekod jumlah bagi setiap kategori.</p>
                <?php if ($err): ?><div class="alert alert-danger small py-2">Sila semak medan bertanda merah.</div><?php endif; ?>
                <form method="post" action="<?= e($self) ?>" class="form-isisa" novalidate>
                    <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                    <div class="row g-2">
                        <div class="col-12"><label class="form-label small fw-medium mb-1" for="f_kat">Kategori <span class="text-danger">*</span></label>
                            <select id="f_kat" name="kategori" class="form-select form-select-sm<?= isset($err['kategori']) ? ' is-invalid' : '' ?>"><?= opkTextOptions(OPK_KATEGORI_PRESTASI, $r['kategori'] ?? '') ?></select><?= opkFieldError($err, 'kategori') ?></div>
                        <div class="col-12"><label class="form-label small fw-medium mb-1" for="f_tin">Jenis tindakan <span class="text-danger">*</span></label>
                            <select id="f_tin" name="jenis_tindakan" class="form-select form-select-sm<?= isset($err['jenis_tindakan']) ? ' is-invalid' : '' ?>"><?= opkTextOptions(OPK_JENIS_TINDAKAN_PRESTASI, $r['jenis_tindakan'] ?? 'NTP') ?></select><?= opkFieldError($err, 'jenis_tindakan') ?></div>
                        <div class="col-12"><label class="form-label small fw-medium mb-1" for="f_ktr">Kontraktor (jika rekod individu)</label>
                            <select id="f_ktr" name="kontraktor_id" class="form-select form-select-sm<?= isset($err['kontraktor_id']) ? ' is-invalid' : '' ?>"><?= opkOptions($view['contractors'], $r['kontraktor_id'] ?? '', fn ($k) => $k['nama_kontraktor'] . ' (' . ($k['kod_zon'] ?: $k['kod_kontraktor']) . ')', '-- Jumlah kategori / tiada --') ?></select><?= opkFieldError($err, 'kontraktor_id') ?></div>
                        <div class="col-12"><label class="form-label small fw-medium mb-1" for="f_nama">Nama seperti dilaporkan</label><input id="f_nama" name="nama_kontraktor" class="form-control form-control-sm" value="<?= e($r['nama_kontraktor'] ?? '') ?>" maxlength="150"></div>
                        <div class="col-6"><label class="form-label small fw-medium mb-1" for="f_zon">Zon / seksyen</label><input id="f_zon" name="kod_zon" class="form-control form-control-sm" value="<?= e($r['kod_zon'] ?? '') ?>" maxlength="40"></div>
                        <div class="col-6"><label class="form-label small fw-medium mb-1" for="f_kes">Jenis kesalahan</label><input id="f_kes" name="jenis_kesalahan" class="form-control form-control-sm" value="<?= e($r['jenis_kesalahan'] ?? '') ?>" maxlength="150" placeholder="cth. Sampah tidak dikutip"></div>
                        <?php foreach (['bilangan' => ['Bilangan', '1', true], 'potongan_rm' => ['Potongan (RM)', '0.01', false], 'kumulatif_bil' => ['Kumulatif bil.', '1', false], 'kumulatif_rm' => ['Kumulatif (RM)', '0.01', false]] as $m => [$lbl, $step, $req]): ?>
                            <div class="col-6"><label class="form-label small fw-medium mb-1" for="f_<?= $m ?>"><?= e($lbl) ?><?= $req ? ' <span class="text-danger">*</span>' : '' ?></label>
                                <input id="f_<?= $m ?>" type="number" min="0" step="<?= $step ?>" name="<?= $m ?>" class="form-control form-control-sm<?= isset($err[$m]) ? ' is-invalid' : '' ?>" value="<?= e($r[$m] ?? '') ?>"><?= opkFieldError($err, $m) ?></div>
                        <?php endforeach; ?>
                        <div class="col-12"><label class="form-label small fw-medium mb-1" for="f_cat">Catatan</label><input id="f_cat" name="catatan" class="form-control form-control-sm" value="<?= e($r['catatan'] ?? '') ?>" maxlength="255"></div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <?php if ($view['edit']): ?><a class="btn toolbar-ctl-outline" href="<?= e($self) ?>">Batal</a><?php endif; ?>
                        <button class="btn btn-primary"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                    </div>
                </form>
                <?php if ($view['edit']): ?>
                    <form method="post" action="<?= e($self) ?>" class="mt-3 pt-3 border-top"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                        <button class="btn btn-sm btn-danger-soft w-100" name="padam" value="1" data-opk-confirm="Padam rekod prestasi ini?"><i class="bi bi-trash" aria-hidden="true"></i> Padam rekod</button></form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php
require dirname(__DIR__, 2) . '/Shared/LayoutBottom.php';
