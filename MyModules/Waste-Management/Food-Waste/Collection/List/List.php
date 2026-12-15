<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ListController.php): returns the data to show
require_once __DIR__ . '/ListController.php';
$view = handleFwCollectionList();

$stats    = $view['stats'];
$pg       = $view['page'];
$filtered = $view['q'] !== '' || $view['status'] !== '' || $view['centre'] !== '' || $view['from'] !== '' || $view['to'] !== '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Senarai Kutipan | Sisa Makanan</title>

    <!-- Favicon (see src/components/favicon.php) -->
    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <!-- Font: Inter (local file, see public/library/font-library.php) -->
    <?= fontLibrary('dashboard') ?>
    <!-- Libraries: Bootstrap, Bootstrap Icons, Select2, SweetAlert2, Toastr (see public/library/css-library.php) -->
    <?= cssLibrary('dashboard') ?>
    <!-- Page styles: must come AFTER the libraries so they can override them -->
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <!-- ======================================================================== SIDEBAR ======================================================================== -->
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <!-- ======================================================================== MAIN ======================================================================== -->
        <div class="main-container">
            <!-- ====================================================================== HEADER ====================================================================== -->
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <!-- ====================================================================== MAIN CONTENT ====================================================================== -->
            <main class="content-area">
                <!-- BREADCRUMBS -->
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <!-- Sementara: data contoh, belum daripada database (lihat Collection/CollectionSampleData.php) -->
                <div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Data contoh (kutipan 2 hingga 14 November 2026). Kutipan yang direkod disimpan dalam sesi sahaja dan hilang apabila log keluar.</span>
                </div>

                <!-- Kad Statistik (Grid: 4 lajur desktop, 2 lajur tablet, 1 lajur mobile) -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan Statistik">
                    <?php
                    $cards = [
                        ['bi-truck', number_format($stats['total']), 'Jumlah Rekod Kutipan'],
                        ['bi-box-seam', number_format($stats['weight_kg'], 1), 'Jumlah Berat Dikutip (kg)'],
                        ['bi-hourglass-split', number_format($stats['under_review']), 'Dalam Semakan'],
                        ['bi-exclamation-triangle', number_format($stats['needs_correction']), 'Perlu Pembetulan'],
                    ];
                    foreach ($cards as $i => [$icon, $value, $label]): ?>
                        <div class="col-12 col-sm-6 col-xl-3 animate-in delay-<?= $i + 1 ?>">
                            <div class="isisa-card stat-card d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle">
                                        <i class="bi <?= e($icon) ?>" aria-hidden="true"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="stat-value tabular-nums mb-1"><?= e($value) ?></div>
                                    <div class="stat-label"><?= e($label) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

                <!-- Jadual Kutipan -->
                <section class="row g-3 g-lg-4">
                    <div class="col-12 animate-in delay-4">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="table-head mb-3">
                                <div>
                                    <h3 class="h6 fw-semibold mb-1">Senarai Kutipan</h3>
                                    <p class="text-muted small mb-0">Kutipan sisa makanan oleh kontraktor, terkini dahulu</p>
                                </div>

                                <!-- Bar Alat: Carian, Tapis & Set Semula (GET: dikendalikan di pelayan) -->
                                <form method="get" action="<?= e(routeUrl('waste-food-collection')) ?>" class="table-toolbar" role="search">
                                    <div class="toolbar-search">
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        <input type="search" id="collectionSearch" name="q" value="<?= e($view['q']) ?>" maxlength="100" class="form-control toolbar-ctl" placeholder="Cari ID atau nama premis..." aria-label="Carian kutipan">
                                    </div>
                                    <select id="collectionFilterStatus" name="status" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut status">
                                        <option value="">Semua Status</option>
                                        <?php foreach ($view['statusOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="collectionFilterCentre" name="centre" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut pusat kompos">
                                        <option value="">Semua Pusat</option>
                                        <?php foreach ($view['centreOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['centre'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <!-- Julat tarikh: label kelihatan (seperti Laporan Aliran); label dan kotak dikumpul supaya tidak terpisah apabila bar alat membalut -->
                                    <div class="toolbar-date-group">
                                        <label for="collectionFrom" class="small fw-semibold text-nowrap mb-0">Dari</label>
                                        <input type="date" id="collectionFrom" name="from" value="<?= e($view['from']) ?>" class="form-control toolbar-ctl">
                                    </div>
                                    <div class="toolbar-date-group">
                                        <label for="collectionTo" class="small fw-semibold text-nowrap mb-0">Hingga</label>
                                        <input type="date" id="collectionTo" name="to" value="<?= e($view['to']) ?>" class="form-control toolbar-ctl">
                                    </div>
                                    <button type="submit" class="btn btn-primary toolbar-ctl">
                                        <i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span>
                                    </button>
                                    <?php if ($filtered): ?>
                                        <a href="<?= e(routeUrl('waste-food-collection')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= e(routeUrl('waste-food-collection-daily')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                        <i class="bi bi-list-check" aria-hidden="true"></i><span>Kemasukan Harian</span>
                                    </a>
                                    <a href="<?= e(routeUrl('waste-food-collection-new')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                        <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Rekod Kutipan</span>
                                    </a>
                                </form>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-isisa align-middle">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="width: 60px;">No.</th>
                                            <th scope="col">ID / Tarikh</th>
                                            <th scope="col">Premis</th>
                                            <th scope="col">Kontraktor / Kenderaan</th>
                                            <th scope="col" class="text-end">Berat (kg)</th>
                                            <th scope="col">Pusat Kompos</th>
                                            <th scope="col">Status</th>
                                            <th scope="col" class="text-center" style="width: 110px;">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="tabular-nums">
                                        <?php if ($view['rows'] === []): ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-muted py-4">Tiada rekod dijumpai.</td>
                                            </tr>
                                        <?php endif; ?>
                                        <?php foreach ($view['rows'] as $i => $row): ?>
                                            <tr>
                                                <td class="text-muted"><?= e($pg['offset'] + $i + 1) ?></td>
                                                <td>
                                                    <div class="fw-semibold text-nowrap"><?= e($row['ref_no']) ?></div>
                                                    <div class="small text-muted"><?= e($row['date']) ?></div>
                                                </td>
                                                <td>
                                                    <div><?= e(strLimit($row['premise'], 40)) ?></div>
                                                    <div class="small text-muted"><?= e($row['section']) ?></div>
                                                </td>
                                                <td>
                                                    <div><?= e($row['contractor']) ?></div>
                                                    <div class="small text-muted"><?= e($row['vehicle']) ?></div>
                                                </td>
                                                <td class="text-end">
                                                    <div><?= e($row['weight']) ?></div>
                                                    <?php if ($row['estimated'] !== ''): ?>
                                                        <div class="small text-muted"><?= e($row['estimated']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= e($row['centre']) ?></td>
                                                <td>
                                                    <span class="badge-status badge-status-<?= e($row['badge']) ?>">
                                                        <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($row['status']) ?>
                                                    </span>
                                                    <?php if ($row['late'] !== ''): ?>
                                                        <div class="small text-danger mt-1"><?= e($row['late']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-inline-flex gap-1">
                                                        <a href="<?= e(routeUrl('waste-food-collection-view', ['id' => $row['ref_no']])) ?>" class="btn-action" aria-label="Lihat kutipan <?= e($row['ref_no']) ?>" title="Lihat"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                                        <?php if ($row['can_edit']): ?>
                                                            <a href="<?= e(routeUrl('waste-food-collection-edit', ['id' => $row['ref_no']])) ?>" class="btn-action" aria-label="Sunting kutipan <?= e($row['ref_no']) ?>" title="Sunting"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination (10 rekod setiap halaman, dikira di pelayan) -->
                            <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
                                <div class="small text-muted" aria-live="polite">
                                    Menunjukkan <?= e($pg['from']) ?>–<?= e($pg['to']) ?> daripada <?= e($pg['total']) ?> rekod
                                </div>
                                <?php if ($pg['last'] > 1): ?>
                                    <nav aria-label="Navigasi halaman jadual">
                                        <ul class="pagination pagination-isisa mb-0">
                                            <li class="page-item<?= $pg['has_prev'] ? '' : ' disabled' ?>">
                                                <a class="page-link" href="<?= e(pageUrl(max(1, $pg['current'] - 1))) ?>" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                                            </li>
                                            <?php foreach ($pg['pages'] as $n): ?>
                                                <li class="page-item<?= $n === $pg['current'] ? ' active' : '' ?>">
                                                    <a class="page-link" href="<?= e(pageUrl($n)) ?>" aria-label="Halaman <?= e($n) ?>" <?= $n === $pg['current'] ? 'aria-current="page"' : '' ?>><?= e($n) ?></a>
                                                </li>
                                            <?php endforeach; ?>
                                            <li class="page-item<?= $pg['has_next'] ? '' : ' disabled' ?>">
                                                <a class="page-link" href="<?= e(pageUrl(min($pg['last'], $pg['current'] + 1))) ?>" aria-label="Halaman seterusnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                                            </li>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>
            </main>

            <!-- FOOTER (see src/layout/footer.php) -->
            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <!-- Butang Kembali ke Atas -->
    <button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <?= jsLibrary('dashboard') ?>
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <script>
        // Mesej selepas simpan (contoh: kutipan berjaya direkod)
        window.addEventListener('load', function() {
            <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
