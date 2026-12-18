<?php

declare(strict_types=1);

require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/ContractorController.php';
$view = handleOpkMonthlyContractor();
if (($_GET['eksport'] ?? '') === 'xlsx') {
    opkMonthlyContractorExport($view['cat'], $view['search'], $view['noTender']);
}
$ym = $view['ym'];
$pg = $view['pg'];
$cat = $view['cat'];
$active = (int) config('app.status')['ACTIVE'];
$q = fn (array $extra = []) => routeUrl('waste-contractor-monthly-contractor', array_filter($extra + ['kategori' => $cat, 'q' => $view['search']], fn ($v) => $v !== '' && $v !== null));

$pageTitle   = 'Maklumat Kontraktor Lantikan';
$pageHeading = 'Maklumat Kontraktor Lantikan';
$pageIntro   = 'Nama syarikat, no. tender / sebut harga, tempoh lantikan, jenis dan zon perkhidmatan.';
require dirname(__DIR__, 2) . '/Shared/LayoutTop.php';
echo opkMonthNav($ym, 'kontraktor');
echo opkApprovalPanel($ym, 'kontraktor');
?>

<div class="d-flex flex-wrap gap-2 mb-3 opk-no-print animate-in" role="list" aria-label="Tapis jenis perkhidmatan">
    <a role="listitem" class="btn btn-sm <?= $cat === '' ? 'btn-primary' : 'btn-soft' ?>" href="<?= e(routeUrl('waste-contractor-monthly-contractor', array_filter(['q' => $view['search']]))) ?>">Semua <b><?= (int) array_sum(array_column($view['byCat'], 'n')) ?></b></a>
    <?php foreach (OPK_KATEGORI_KONTRAKTOR as $k): if (empty($view['byCat'][$k])) { continue; } ?>
        <a role="listitem" class="btn btn-sm <?= $cat === $k ? 'btn-primary' : 'btn-soft' ?>" href="<?= e(routeUrl('waste-contractor-monthly-contractor', array_filter(['kategori' => $k, 'q' => $view['search']]))) ?>"><?= e($k) ?> <b><?= (int) $view['byCat'][$k]['n'] ?></b></a>
    <?php endforeach; ?>
</div>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xxl-8">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-1">
            <form method="get" action="<?= e(routeUrl('waste-contractor-monthly-contractor')) ?>" class="table-toolbar flex-wrap mb-3 opk-no-print" role="search">
                <?php if ($cat): ?><input type="hidden" name="kategori" value="<?= e($cat) ?>"><?php endif; ?>
                <div class="toolbar-search flex-grow-1">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="<?= e($view['search']) ?>" maxlength="60" class="form-control toolbar-ctl" placeholder="Cari nama, zon, seksyen atau no. tender" aria-label="Carian kontraktor">
                </div>
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="tanpa_tender" value="1" id="tanpaTender" <?= $view['noTender'] ? 'checked' : '' ?> data-opk-autosubmit>
                    <label class="form-check-label small" for="tanpaTender">Belum ada no. tender</label>
                </div>
                <button class="btn btn-primary toolbar-ctl">Cari</button>
                <a class="btn btn-export btn-export-excel toolbar-ctl" href="<?= e($view['exportUrl']) ?>"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Excel</a>
            </form>
            <p class="small mb-3"><?= e(number_format($pg['total'])) ?> kontraktor<?= $cat ? ', jenis <b>' . e($cat) . '</b>' : '' ?>.
                <?php if ($view['noTenderTotal']): ?><span class="text-danger"><?= (int) $view['noTenderTotal'] ?> belum ada no. tender / sebut harga dan tempoh lantikan.</span><?php endif; ?></p>
            <div class="table-responsive">
                <table class="table table-isisa align-middle small">
                    <thead><tr><th>Zon</th><th>Nama syarikat</th><th>Jenis &amp; kawasan perkhidmatan</th><th>No. tender / sebut harga</th><th>Tempoh lantikan</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($view['rows'] as $x): $ended = $x['tarikh_tamat'] && $x['tarikh_tamat'] < date('Y-m-d'); $on = (int) $x['ref_status_id'] === $active; ?>
                            <tr class="<?= $on ? '' : 'text-muted' ?>">
                                <td class="fw-semibold text-nowrap"><?= e($x['kod_zon'] ?: $x['kod_kontraktor']) ?></td>
                                <td><?= e($x['nama_kontraktor']) ?><?= $on ? '' : ' <span class="badge-status badge-status-neutral">Tidak aktif</span>' ?></td>
                                <td><?= e($x['kategori']) ?><div class="text-muted"><?= e($x['seksyen_liputan']) ?></div></td>
                                <td><?= $x['no_kontrak'] ? e($x['no_kontrak']) . '<div class="text-muted">' . e($x['jenis_perolehan']) . '</div>' : '<span class="badge-status badge-status-warning">Belum diisi</span>' ?></td>
                                <td class="text-nowrap"><?= $x['tarikh_mula'] || $x['tarikh_tamat'] ? e(opkDate($x['tarikh_mula'])) . ' &ndash; ' . e(opkDate($x['tarikh_tamat'])) . ($ended ? ' <span class="badge-status badge-status-danger">Tamat</span>' : '') : '<span class="text-muted">-</span>' ?></td>
                                <td class="text-end"><?php if ($view['canEdit']): ?><a class="btn-action" href="<?= e($q(['page' => $pg['current'] > 1 ? $pg['current'] : null, 'edit' => $x['kontraktor_id']])) ?>#borang" title="Kemas kini" aria-label="Kemas kini <?= e($x['nama_kontraktor']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a><?php endif; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$view['rows']): ?><tr><td colspan="6" class="text-center text-muted py-4">Tiada kontraktor sepadan.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($pg['last'] > 1): ?>
                <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
                    <div class="small text-muted">Paparan <?= e($pg['from']) ?>-<?= e($pg['to']) ?> daripada <?= e(number_format($pg['total'])) ?></div>
                    <?= opkPagination($pg) ?>
                </div>
            <?php endif; ?>
            <p class="small text-muted mt-3 mb-0">Senarai awal dijana daripada laporan pelupusan September 2026. Medan no. tender / sebut harga dan tempoh lantikan perlu dilengkapkan oleh JKAKS.</p>
        </section>
    </div>

    <div class="col-12 col-xxl-4">
        <section class="isisa-card p-3 p-md-4 animate-in delay-2" id="borang">
            <?php if (!$view['canEdit']): ?>
                <h2 class="h6 fw-semibold mb-2">Kemas kini</h2>
                <p class="small text-muted mb-0"><?= $view['locked'] ? 'Maklumat kontraktor bagi ' . e(opkMonthLabelFull($ym)) . ' telah disahkan dan dikunci.' : 'Hanya penyemak (penyelia) atau pentadbir boleh mengemas kini maklumat kontraktor.' ?></p>
            <?php else: $err = $view['errors']; $r = $view['row']; ?>
                <h2 class="h6 fw-semibold mb-3"><?= $view['edit'] ? 'Kemas kini' : 'Tambah' ?> kontraktor lantikan</h2>
                <?php if ($err): ?><div class="alert alert-danger small py-2">Sila semak medan bertanda merah.</div><?php endif; ?>
                <form method="post" action="<?= e($q()) ?>" class="form-isisa" novalidate>
                    <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                    <div class="row g-2">
                        <?php foreach (OPK_MC_FIELDS as $m => [$lbl, $type, $opt]): $v = $r[$m] ?? ($m === 'kategori' ? $cat : ''); ?>
                            <div class="<?= in_array($m, ['nama_kontraktor', 'kategori', 'seksyen_liputan', 'no_kontrak'], true) ? 'col-12' : 'col-6' ?>">
                                <label class="form-label small fw-medium mb-1" for="f_<?= e($m) ?>"><?= e($lbl) ?><?= $opt === true || $m === 'kategori' ? ' <span class="text-danger">*</span>' : '' ?></label>
                                <?php if ($type === 'select'): ?>
                                    <select id="f_<?= e($m) ?>" name="<?= e($m) ?>" class="form-select form-select-sm<?= isset($err[$m]) ? ' is-invalid' : '' ?>"><?= opkTextOptions($opt, $v, $m === 'kategori' ? '-- Pilih --' : '-- Tidak dinyatakan --') ?></select>
                                <?php else: ?>
                                    <input id="f_<?= e($m) ?>" type="<?= e($type) ?>" name="<?= e($m) ?>" value="<?= e($v) ?>" class="form-control form-control-sm<?= isset($err[$m]) ? ' is-invalid' : '' ?>" maxlength="<?= $m === 'kod_kontraktor' ? 20 : ($m === 'seksyen_liputan' ? 200 : 150) ?>">
                                <?php endif; ?>
                                <?= opkFieldError($err, $m) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <?php if ($view['edit']): ?><a class="btn toolbar-ctl-outline" href="<?= e($q()) ?>">Batal</a><?php endif; ?>
                        <button class="btn btn-primary"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                    </div>
                </form>
                <?php if ($view['edit'] && $r): $on = (int) ($r['ref_status_id'] ?? $active) === $active; ?>
                    <form method="post" action="<?= e($q()) ?>" class="mt-3 pt-3 border-top">
                        <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                        <button class="btn btn-sm <?= $on ? 'btn-danger-soft' : 'btn-soft' ?> w-100" name="togol" value="1"><?= $on ? 'Nyahaktifkan' : 'Aktifkan semula' ?></button>
                        <p class="small text-muted mt-2 mb-0">Rekod tidak dipadam supaya laporan lama kekal sah.</p>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require dirname(__DIR__, 2) . '/Shared/LayoutBottom.php'; ?>
