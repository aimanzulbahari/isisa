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
$view = handleFwRequestList();

$stats    = $view['stats'];
$pg       = $view['page'];
$filtered = $view['q'] !== '' || $view['status'] !== '' || $view['type'] !== '' || $view['from'] !== '' || $view['to'] !== '';
$kg       = static fn(float $n): string => number_format($n, 2);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Permohonan Kompos | Sisa Makanan</title>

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

                <!-- Sementara: data contoh, belum daripada database (lihat Request/RequestSampleData.php) -->
                <div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Data contoh (permohonan 3 hingga 15 November 2026). Rekod yang dibuat disimpan dalam sesi sahaja dan hilang apabila log keluar.</span>
                </div>

                <!-- Kad Statistik -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan Statistik">
                    <?php
                    $cards = [
                        ['bi-inbox', (string) $stats['new'], 'Mohon · ' . $kg($stats['new_kg']) . ' kg dimohon', 'REQUEST_NEW'],
                        ['bi-truck', (string) $stats['sent'], 'Hantar · ' . $kg($stats['sent_kg']) . ' kg sedang disediakan', 'REQUEST_SENT'],
                        ['bi-check2-circle', (string) $stats['done'], 'Selesai · ' . $kg($stats['done_kg']) . ' kg diagih', 'REQUEST_DONE'],
                        ['bi-people', (string) $stats['applicants'], 'Pemohon (komuniti, kebun, MPP)', ''],
                    ];
                    foreach ($cards as $i => [$icon, $value, $label, $status]): ?>
                        <div class="col-6 col-xl-3 animate-in delay-<?= $i + 1 ?>">
                            <div class="isisa-card stat-card d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle">
                                        <i class="bi <?= e($icon) ?>" aria-hidden="true"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="stat-value tabular-nums mb-1"><?= e($value) ?></div>
                                    <div class="stat-label">
                                        <?php if ($status !== ''): ?>
                                            <a href="<?= e(routeUrl('waste-food-request', ['status' => $status])) ?>"><?= e($label) ?></a>
                                        <?php else: ?>
                                            <?= e($label) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

                <!-- Jadual Permohonan -->
                <section class="row g-3 g-lg-4">
                    <div class="col-12 animate-in delay-3">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="table-head mb-3">
                                <div>
                                    <h3 class="h6 fw-semibold mb-1">Senarai Permohonan</h3>
                                    <p class="text-muted small mb-0">Mohon, kemudian Hantar apabila pusat dipilih, dan Selesai apabila kompos diserahkan. Agihan direkod dalam Stok &amp; Agihan secara automatik.</p>
                                </div>

                                <form method="get" action="<?= e(routeUrl('waste-food-request')) ?>" class="table-toolbar" role="search">
                                    <div class="toolbar-search">
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        <input type="search" id="requestSearch" name="q" value="<?= e($view['q']) ?>" maxlength="100" class="form-control toolbar-ctl" placeholder="Cari pemohon atau ID..." aria-label="Carian permohonan kompos">
                                    </div>
                                    <select id="requestFilterStatus" name="status" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut status">
                                        <option value="">Semua Status</option>
                                        <?php foreach ($view['statusOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="requestFilterType" name="type" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut jenis pemohon">
                                        <option value="">Semua Pemohon</option>
                                        <?php foreach ($view['typeOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['type'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php $fwDateOf = 'tarikh mohon'; require dirname(__DIR__, 2) . '/Record/DateInputs.php'; ?>
                                    <button type="submit" class="btn btn-primary toolbar-ctl">
                                        <i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span>
                                    </button>
                                    <?php if ($filtered): ?>
                                        <a href="<?= e(routeUrl('waste-food-request')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= e(routeUrl('waste-food-request-new')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                        <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Permohonan Baharu</span>
                                    </a>
                                </form>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-isisa table-stack fw-table fw-list align-middle">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="width: 44px;">No.</th>
                                            <th scope="col">ID / Tarikh Mohon</th>
                                            <th scope="col">Pemohon</th>
                                            <th scope="col">Diperlukan</th>
                                            <th scope="col" class="text-end">Kuantiti (kg)</th>
                                            <th scope="col">Pusat / Agihan</th>
                                            <th scope="col">Status</th>
                                            <th scope="col" class="text-center" style="width: 92px;">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="tabular-nums">
                                        <?php if ($view['rows'] === []): ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-muted py-4">Tiada permohonan dijumpai.</td>
                                            </tr>
                                        <?php endif; ?>
                                        <?php foreach ($view['rows'] as $i => $row): ?>
                                            <tr>
                                                <td class="fw-no text-muted"><?= e($pg['offset'] + $i + 1) ?></td>
                                                <td class="fw-title">
                                                    <div class="fw-semibold text-nowrap"><?= e($row['ref_no']) ?></div>
                                                    <div class="small text-muted text-nowrap"><?= e($row['date']) ?></div>
                                                </td>
                                                <td data-label="Pemohon">
                                                    <div><?= e($row['applicant']) ?></div>
                                                    <div class="small text-muted"><?= e($row['type']) ?></div>
                                                    <?php foreach ($row['flags'] as [$tone, $text]): ?>
                                                        <div class="small mt-1 <?= $tone === 'muted' ? 'text-muted fst-italic' : 'text-' . e($tone === 'warning' ? 'warning-emphasis' : $tone) ?>"><?= e($text) ?></div>
                                                    <?php endforeach; ?>
                                                </td>
                                                <td class="text-nowrap" data-label="Diperlukan"><?= e($row['needed']) ?></td>
                                                <td class="text-end" data-label="Kuantiti (kg)"><?= e($row['kg']) ?></td>
                                                <td data-label="Pusat / Agihan">
                                                    <?php if ($row['centre'] === ''): ?>
                                                        <span class="text-muted">-</span>
                                                    <?php else: ?>
                                                        <div><?= e($row['centre']) ?></div>
                                                    <?php endif; ?>
                                                    <?php if ($row['stock_no'] !== ''): ?>
                                                        <a class="small" href="<?= e(routeUrl('waste-food-stock-view', ['id' => $row['stock_no']])) ?>"><?= e($row['stock_no']) ?></a>
                                                    <?php endif; ?>
                                                </td>
                                                <td data-label="Status">
                                                    <span class="badge-status badge-status-<?= e($row['badge']) ?>">
                                                        <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($row['status']) ?>
                                                    </span>
                                                </td>
                                                <td class="text-center" data-label="Tindakan">
                                                    <div class="d-inline-flex gap-1">
                                                        <a href="<?= e(routeUrl('waste-food-request-view', ['id' => $row['ref_no']])) ?>" class="btn-action" aria-label="Lihat permohonan <?= e($row['ref_no']) ?>" title="Lihat"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                                        <?php if ($row['can_edit']): ?>
                                                            <a href="<?= e(routeUrl('waste-food-request-edit', ['id' => $row['ref_no']])) ?>" class="btn-action" aria-label="Sunting permohonan <?= e($row['ref_no']) ?>" title="Sunting"><i class="bi bi-pencil" aria-hidden="true"></i></a>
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
                                    Menunjukkan <?= e($pg['from']) ?>–<?= e($pg['to']) ?> daripada <?= e($pg['total']) ?> permohonan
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
