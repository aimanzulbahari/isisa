<?php

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/ReferenceController.php';
$view = handleOpkReference();
$T = $view['T'];
$tab = $view['tab'];
$pg = $view['pg'];
$active = (int) config('app.status')['ACTIVE'];
$statusBadge = fn (array $x) => (int) $x['ref_status_id'] === $active
    ? '<span class="badge-status badge-status-success">Aktif</span>' : '<span class="badge-status badge-status-neutral">Tidak aktif</span>';
$editLink = fn (array $x) => $view['canManage']
    ? '<a class="btn-action" href="' . e(routeUrl('waste-contractor-reference', ['tab' => $tab, 'edit' => $x[$T['pk']], 'q' => $view['search'] ?: null, 'page' => $pg['current'] > 1 ? $pg['current'] : null])) . '" title="Kemas kini" aria-label="Kemas kini"><i class="bi bi-pencil" aria-hidden="true"></i></a>'
    : '';

$pageTitle   = 'Data Rujukan';
$pageHeading = 'Data Rujukan';
$pageIntro   = 'Kontraktor, kenderaan, laluan, fasiliti penerima dan seksyen yang digunakan dalam laporan operasi dan Laporan Bulanan JKAKS.';
require dirname(__DIR__) . '/Shared/LayoutTop.php';
?>

<div class="page-tabs-wrapper mb-4 animate-in">
    <ul class="nav page-tabs opk-tabs" aria-label="Jenis data rujukan">
        <?php foreach ($view['tabs'] as $k => $label): ?>
            <li class="nav-item"><a class="nav-link<?= $tab === $k ? ' active' : '' ?>" href="<?= e(routeUrl('waste-contractor-reference', ['tab' => $k])) ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
</div>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xxl-8">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-1">
            <div class="table-head mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">Senarai <?= e($T['label']) ?></h2>
                    <p class="small text-muted mb-0"><?= e(number_format($pg['total'])) ?> rekod</p>
                </div>
                <form method="get" action="<?= e(routeUrl('waste-contractor-reference')) ?>" class="table-toolbar" role="search">
                    <input type="hidden" name="tab" value="<?= e($tab) ?>">
                    <div class="toolbar-search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" name="q" value="<?= e($view['search']) ?>" maxlength="60" class="form-control toolbar-ctl" placeholder="Cari..." aria-label="Carian rekod">
                    </div>
                    <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-search" aria-hidden="true"></i></button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-isisa align-middle small">
                    <?php if ($tab === 'kontraktor'): ?>
                        <thead><tr><th>Kod</th><th>Nama</th><th>Kategori / Kontrak</th><th>Tempoh Kontrak</th><th class="text-end">Kenderaan</th><th class="text-end">Sasaran</th><th>Akaun Portal</th><th>Status</th><th></th></tr></thead>
                        <tbody><?php foreach ($view['rows'] as $x): ?>
                            <tr>
                                <td class="fw-semibold text-nowrap"><?= e($x['kod_kontraktor']) ?></td>
                                <td><?= e($x['nama_kontraktor']) ?><div class="text-muted"><?= e($x['jenis']) ?><?= $x['seksyen_liputan'] ? ', ' . e($x['seksyen_liputan']) : ($x['zon_operasi'] ? ', ' . e($x['zon_operasi']) : '') ?></div></td>
                                <td><?= e($x['kategori'] ?: '-') ?><div class="text-muted"><?= e($x['no_kontrak'] ?: '') ?><?= $x['jenis_perolehan'] ? ' (' . e($x['jenis_perolehan']) . ')' : '' ?></div></td>
                                <td class="text-nowrap"><?= $x['tarikh_mula'] || $x['tarikh_tamat'] ? e(opkDate($x['tarikh_mula'])) . ' &ndash; ' . e(opkDate($x['tarikh_tamat'])) : '<span class="text-muted">-</span>' ?></td>
                                <td class="text-end tabular-nums"><?= (int) $x['n_ken'] ?></td>
                                <td class="text-end tabular-nums"><?= e(number_format((float) $x['sasaran_kpi'], 0)) ?>%</td>
                                <td><?= $x['nama_akaun'] ? e($x['nama_akaun']) : '<span class="text-muted">-</span>' ?></td>
                                <td><?= $statusBadge($x) ?></td>
                                <td class="text-end"><?= $editLink($x) ?></td>
                            </tr>
                        <?php endforeach; ?></tbody>
                    <?php elseif ($tab === 'kenderaan'): ?>
                        <thead><tr><th>No. Plat</th><th>Kontraktor</th><th>Jenis</th><th class="text-end">Kapasiti (kg)</th><th>Status</th><th></th></tr></thead>
                        <tbody><?php foreach ($view['rows'] as $x): ?>
                            <tr><td class="fw-semibold"><?= e($x['no_plat']) ?></td><td><?= e($x['nama_kontraktor']) ?></td><td><?= e($x['jenis']) ?></td>
                                <td class="text-end tabular-nums"><?= e(opkKg($x['kapasiti_kg'])) ?></td><td><?= $statusBadge($x) ?></td><td class="text-end"><?= $editLink($x) ?></td></tr>
                        <?php endforeach; ?></tbody>
                    <?php elseif ($tab === 'laluan'): ?>
                        <thead><tr><th>Kod</th><th>Laluan</th><th>Kontraktor</th><th>Jenis Sisa</th><th>Kekerapan</th><th>Status</th><th></th></tr></thead>
                        <tbody><?php foreach ($view['rows'] as $x): ?>
                            <tr><td class="fw-semibold"><?= e($x['kod_laluan']) ?></td><td><?= e($x['nama_laluan']) ?><div class="text-muted"><?= e($x['nama_kawasan'] ?? '') ?></div></td>
                                <td><?= e($x['nama_kontraktor']) ?></td><td><?= e($x['jenis_sisa']) ?></td><td><?= e($x['kekerapan']) ?></td><td><?= $statusBadge($x) ?></td><td class="text-end"><?= $editLink($x) ?></td></tr>
                        <?php endforeach; ?></tbody>
                    <?php elseif ($tab === 'fasiliti'): ?>
                        <thead><tr><th>Kod</th><th>Nama Fasiliti</th><th>Jenis</th><th>Status</th><th></th></tr></thead>
                        <tbody><?php foreach ($view['rows'] as $x): ?>
                            <tr><td class="fw-semibold"><?= e($x['kod_fasiliti']) ?></td><td><?= e($x['nama_fasiliti']) ?></td><td><?= e($x['jenis']) ?></td><td><?= $statusBadge($x) ?></td><td class="text-end"><?= $editLink($x) ?></td></tr>
                        <?php endforeach; ?></tbody>
                    <?php else: ?>
                        <thead><tr><th>Kod</th><th>Nama Kawasan</th><th>Zon Pentadbiran</th><th>Status</th><th></th></tr></thead>
                        <tbody><?php foreach ($view['rows'] as $x): ?>
                            <tr><td class="fw-semibold"><?= e($x['kod_seksyen']) ?></td><td><?= e($x['nama_kawasan']) ?></td><td><?= e($x['zon_pentadbiran']) ?></td><td><?= $statusBadge($x) ?></td><td class="text-end"><?= $editLink($x) ?></td></tr>
                        <?php endforeach; ?></tbody>
                    <?php endif; ?>
                    <?php if (!$view['rows']): ?><tbody><tr><td colspan="9" class="text-center text-muted py-4">Tiada rekod ditemui.</td></tr></tbody><?php endif; ?>
                </table>
            </div>
            <?php if ($pg['last'] > 1): ?>
                <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
                    <div class="small text-muted">Paparan <?= e($pg['from']) ?>-<?= e($pg['to']) ?> daripada <?= e(number_format($pg['total'])) ?></div>
                    <?= opkPagination($pg) ?>
                </div>
            <?php endif; ?>
            <?php if ($tab === 'kontraktor'): ?>
                <p class="small text-muted mt-3 mb-0">Kontraktor yang dipautkan kepada akaun portal (peranan <b>Pengguna</b>) boleh log masuk untuk mengisi dan menghantar laporan operasinya sendiri.
                    Jadual <code>opk_kontraktor</code> juga digunakan oleh Laporan Bulanan JKAKS (264 kontraktor lantikan).</p>
            <?php elseif ($tab === 'seksyen'): ?>
                <p class="small text-muted mt-3 mb-0">Zon pentadbiran ialah data contoh dan perlu disahkan dengan JKAKS.</p>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-12 col-xxl-4">
        <section class="isisa-card p-3 p-md-4 animate-in delay-2">
            <?php if (!$view['canManage']): ?>
                <h2 class="h6 fw-semibold mb-2">Kemas Kini</h2>
                <p class="small text-muted mb-0">Hanya pentadbir (Admin / Superadmin) boleh menambah atau mengubah data rujukan.</p>
            <?php else: $err = $view['errors']; $r = $view['row']; ?>
                <h2 class="h6 fw-semibold mb-3"><?= $view['edit'] ? 'Kemas kini' : 'Tambah' ?> <?= e($T['label']) ?></h2>
                <?php if ($err): ?><div class="alert alert-danger small py-2">Sila semak medan bertanda merah.</div><?php endif; ?>
                <form method="post" action="<?= e(routeUrl('waste-contractor-reference', ['tab' => $tab])) ?>" class="form-isisa" novalidate>
                    <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                    <div class="row g-2">
                        <?php foreach ($T['medan'] as $m => [$lbl, $type, $opt]):
                            $v = $r[$m] ?? ($m === 'sasaran_kpi' ? 90 : '');
                            $required = $opt === true || ($type === 'select' && !in_array($m, OPK_REF_OPTIONAL_SELECT, true));
                            $wide = in_array($type, ['select', 'email'], true) || in_array($m, ['nama_kontraktor', 'nama_laluan', 'nama_fasiliti', 'nama_kawasan', 'skop_perkhidmatan', 'seksyen_liputan'], true); ?>
                            <div class="<?= $wide ? 'col-12' : 'col-6' ?>">
                                <label class="form-label small fw-medium mb-1" for="f_<?= e($m) ?>"><?= e($lbl) ?><?= $required ? ' <span class="text-danger">*</span>' : '' ?></label>
                                <?php if ($type === 'select'): ?>
                                    <select name="<?= e($m) ?>" id="f_<?= e($m) ?>" class="form-select form-select-sm<?= isset($err[$m]) ? ' is-invalid' : '' ?>"><?= opkOptions(($view['options'])($opt), $v, fn ($x) => $x, $required ? '-- Pilih --' : '-- Tiada --') ?></select>
                                <?php else: ?>
                                    <input type="<?= $type === 'num' ? 'number' : ($type === 'date' ? 'date' : ($type === 'email' ? 'email' : 'text')) ?>" name="<?= e($m) ?>" id="f_<?= e($m) ?>"
                                           value="<?= e($v) ?>" class="form-control form-control-sm<?= isset($err[$m]) ? ' is-invalid' : '' ?>" <?= $type === 'num' ? 'min="0" step="any"' : 'maxlength="' . ($m === 'seksyen_liputan' ? 200 : 150) . '"' ?>>
                                <?php endif; ?>
                                <?= opkFieldError($err, $m) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <?php if ($view['edit']): ?><a class="btn toolbar-ctl-outline" href="<?= e(routeUrl('waste-contractor-reference', ['tab' => $tab])) ?>">Batal</a><?php endif; ?>
                        <button class="btn btn-primary"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                    </div>
                </form>
                <?php if ($view['edit'] && $r): ?>
                    <form method="post" action="<?= e(routeUrl('waste-contractor-reference', ['tab' => $tab])) ?>" class="mt-3 pt-3 border-top">
                        <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                        <?php $isActive = (int) ($r['ref_status_id'] ?? $active) === $active; ?>
                        <button class="btn btn-sm <?= $isActive ? 'btn-danger-soft' : 'btn-soft' ?> w-100" name="togol" value="1"
                            <?= $isActive ? 'data-opk-confirm="Nyahaktifkan rekod ini? Rekod tidak lagi dipaparkan dalam borang baharu."' : '' ?>><?= $isActive ? 'Nyahaktifkan' : 'Aktifkan semula' ?></button>
                        <p class="small text-muted mt-2 mb-0">Rekod tidak dipadam supaya laporan lama kekal sah.</p>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require dirname(__DIR__) . '/Shared/LayoutBottom.php'; ?>
