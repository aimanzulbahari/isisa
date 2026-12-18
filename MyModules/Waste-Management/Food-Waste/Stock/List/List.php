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
$view = handleFwStockList();

$stats    = $view['stats'];
$pg       = $view['page'];
$filtered = $view['q'] !== '' || $view['centre'] !== '' || $view['type'] !== '' || $view['from'] !== '' || $view['to'] !== '';
$kg       = static fn(float $n): string => number_format($n, 2);
$signed   = static fn(float $n): string => $n == 0.0 ? '-' : ($n > 0 ? '+' : '−') . number_format(abs($n), 2);
$total    = ['in' => 0.0, 'out' => 0.0, 'adjusted' => 0.0, 'balance' => 0.0];
foreach ($view['byCentre'] as $s) {
    foreach ($total as $k => $_) {
        $total[$k] += $s[$k];
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Stok &amp; Agihan | Sisa Makanan</title>

    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/food-waste-css/food-waste.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <!-- Tab: halaman yang berkongsi satu pautan menu (Record/AreaTabs.php) -->
                <?php $fwTabs = 'stock'; require dirname(__DIR__, 2) . '/Record/AreaTabs.php'; ?>

                <!-- Sementara: data contoh, belum daripada database (lihat Stock/StockSampleData.php) -->
                <div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Data contoh (jualan dan agihan 7 hingga 14 November 2026). Rekod yang dibuat disimpan dalam sesi sahaja dan hilang apabila log keluar.</span>
                </div>

                <!-- Kad Statistik -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan Statistik">
                    <?php
                    $cards = [
                        ['bi-box-seam', $kg($stats['balance']), 'Baki Stok Semua Pusat (kg)'],
                        ['bi-cash-coin', $kg($stats['sold_kg']), 'Dijual (kg) · RM ' . number_format($stats['sold_rm'], 2)],
                        ['bi-gift', $kg($stats['free_kg']), 'Agihan Percuma (kg) · ' . $stats['free_count'] . ' agihan'],
                        ['bi-tree', $kg($stats['internal_kg']), 'Guna Dalaman (kg) · ' . $stats['internal_count'] . ' rekod'],
                    ];
                    foreach ($cards as $i => [$icon, $value, $label]): ?>
                        <div class="col-6 col-xl-3 animate-in delay-<?= $i + 1 ?>">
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

                <!-- Baki Stok Mengikut Pusat (URS C5): dikira, tidak disimpan -->
                <section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-3" aria-labelledby="stockCentreTitle">
                    <h3 class="h6 fw-semibold mb-1" id="stockCentreTitle">Baki Stok Mengikut Pusat</h3>
                    <p class="text-muted small mb-3">Kompos yang siap daripada Rekod Pengkomposan terus ditambah ke stok pusat. Setiap jualan, agihan atau guna dalaman mengurangkannya.</p>
                    <div class="table-responsive">
                        <table class="table table-isisa table-stack fw-table fw-list align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Pusat Kompos</th>
                                    <th scope="col" class="text-end">Kompos Masuk (kg)</th>
                                    <th scope="col" class="text-end">Keluar (kg)</th>
                                    <th scope="col" class="text-end">Pelarasan (kg)</th>
                                    <th scope="col" class="text-end">Baki (kg)</th>
                                    <th scope="col">Pergerakan Terakhir</th>
                                    <th scope="col" class="text-center" style="width: 92px;">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="tabular-nums">
                                <?php foreach ($view['byCentre'] as $s): ?>
                                    <tr>
                                        <th scope="row" class="fw-title fw-normal"><?= e($s['centre_name']) ?></th>
                                        <td class="text-end" data-label="Kompos Masuk (kg)"><?= e($kg($s['in'])) ?></td>
                                        <td class="text-end" data-label="Keluar (kg)"><?= e($kg($s['out'])) ?></td>
                                        <td class="text-end" data-label="Pelarasan (kg)"><?= e($signed($s['adjusted'])) ?></td>
                                        <td class="text-end fw-semibold" data-label="Baki (kg)">
                                            <?= e($kg($s['balance'])) ?>
                                            <?php if ($s['balance'] <= 0): ?><div class="small fw-normal text-muted">Tiada stok</div><?php endif; ?>
                                            <?php if ($s['promised'] > 0): ?><div class="small fw-normal <?= $s['promised'] > $s['balance'] ? 'text-warning-emphasis' : 'text-muted' ?>"><?= e($kg($s['promised'])) ?> dijanjikan</div><?php endif; ?>
                                        </td>
                                        <td class="text-nowrap" data-label="Pergerakan Terakhir"><?= $s['last'] === '' ? '<span class="text-muted">-</span>' : e(fwDate('d M Y', $s['last'])) ?></td>
                                        <td class="text-center" data-label="Tindakan">
                                            <a href="<?= e(routeUrl('waste-food-stock-new', ['pusat' => $s['centre']])) ?>" class="btn-action" aria-label="Rekod jualan atau agihan bagi <?= e($s['centre_name']) ?>" title="Rekod jualan / agihan"><i class="bi bi-plus-lg" aria-hidden="true"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="tabular-nums">
                                <tr class="fw-semibold">
                                    <th scope="row" class="fw-title">Jumlah</th>
                                    <td class="text-end" data-label="Kompos Masuk (kg)"><?= e($kg($total['in'])) ?></td>
                                    <td class="text-end" data-label="Keluar (kg)"><?= e($kg($total['out'])) ?></td>
                                    <td class="text-end" data-label="Pelarasan (kg)"><?= e($signed($total['adjusted'])) ?></td>
                                    <td class="text-end" data-label="Baki (kg)"><?= e($kg($total['balance'])) ?></td>
                                    <td colspan="2" class="fw-no"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                <!-- Jadual Pergerakan Stok -->
                <section class="row g-3 g-lg-4">
                    <div class="col-12 animate-in delay-4">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="table-head mb-3">
                                <div>
                                    <h3 class="h6 fw-semibold mb-1">Pergerakan Stok</h3>
                                    <p class="text-muted small mb-0">Setiap kali kompos keluar dari stok: jualan, agihan percuma, guna dalaman dan pelarasan.</p>
                                </div>

                                <form method="get" action="<?= e(routeUrl('waste-food-stock')) ?>" class="table-toolbar" role="search">
                                    <div class="toolbar-search">
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        <input type="search" id="stockSearch" name="q" value="<?= e($view['q']) ?>" maxlength="100" class="form-control toolbar-ctl" placeholder="Cari penerima, resit atau ID..." aria-label="Carian pergerakan stok">
                                    </div>
                                    <select id="stockFilterCentre" name="centre" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut pusat kompos">
                                        <option value="">Semua Pusat</option>
                                        <?php foreach ($view['centreOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['centre'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="stockFilterType" name="type" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut jenis">
                                        <option value="">Semua Jenis</option>
                                        <?php foreach ($view['typeOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['type'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php $fwDateOf = 'tarikh rekod stok'; require dirname(__DIR__, 2) . '/Record/DateInputs.php'; ?>
                                    <button type="submit" class="btn btn-primary toolbar-ctl">
                                        <i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span>
                                    </button>
                                    <?php if ($filtered): ?>
                                        <a href="<?= e(routeUrl('waste-food-stock')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= e(routeUrl('waste-food-stock-new')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                        <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Rekod Jualan / Agihan</span>
                                    </a>
                                </form>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-isisa table-stack fw-table fw-list align-middle">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="width: 44px;">No.</th>
                                            <th scope="col">ID / Tarikh</th>
                                            <th scope="col">Pusat Kompos</th>
                                            <th scope="col">Jenis</th>
                                            <th scope="col">Penerima / Butiran</th>
                                            <th scope="col" class="text-end">Berat (kg)</th>
                                            <th scope="col" class="text-end">Nilai (RM)</th>
                                            <th scope="col" class="text-center" style="width: 92px;">Tindakan</th>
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
                                                <td class="fw-no text-muted"><?= e($pg['offset'] + $i + 1) ?></td>
                                                <td class="fw-title">
                                                    <div class="fw-semibold text-nowrap"><?= e($row['ref_no']) ?></div>
                                                    <div class="small text-muted text-nowrap"><?= e($row['date']) ?></div>
                                                </td>
                                                <td data-label="Pusat Kompos"><?= e($row['centre']) ?></td>
                                                <td data-label="Jenis">
                                                    <span class="badge-status badge-status-<?= e($row['badge']) ?>">
                                                        <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($row['type']) ?>
                                                    </span>
                                                </td>
                                                <td data-label="Penerima / Butiran">
                                                    <div><?= e($row['recipient']) ?></div>
                                                    <?php if ($row['details'] !== []): ?>
                                                        <div class="small text-muted"><?= e(implode(' · ', $row['details'])) ?></div>
                                                    <?php endif; ?>
                                                    <?php foreach ($row['flags'] as [$tone, $text]): ?>
                                                        <div class="small mt-1 <?= $tone === 'muted' ? 'text-muted fst-italic' : 'text-' . e($tone === 'warning' ? 'warning-emphasis' : $tone) ?>"><?= e($text) ?></div>
                                                    <?php endforeach; ?>
                                                </td>
                                                <td class="text-end text-nowrap" data-label="Berat (kg)"><?= e($row['weight']) ?></td>
                                                <td class="text-end" data-label="Nilai (RM)"><?= $row['value'] === '' ? '<span class="text-muted">-</span>' : e($row['value']) ?></td>
                                                <td class="text-center" data-label="Tindakan">
                                                    <div class="d-inline-flex gap-1">
                                                        <a href="<?= e(routeUrl('waste-food-stock-view', ['id' => $row['ref_no']])) ?>" class="btn-action" aria-label="Lihat rekod stok <?= e($row['ref_no']) ?>" title="Lihat"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                                        <?php if ($row['can_edit']): ?>
                                                            <a href="<?= e(routeUrl('waste-food-stock-edit', ['id' => $row['ref_no']])) ?>" class="btn-action" aria-label="Sunting rekod stok <?= e($row['ref_no']) ?>" title="Sunting"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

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

            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <?= jsLibrary('dashboard') ?>
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <script>
        window.addEventListener('load', function() {
            <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
