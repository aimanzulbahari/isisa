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
$view = handleFwReceiptList();

$stats    = $view['stats'];
$pg       = $view['page'];
$filtered = $view['q'] !== '' || $view['centre'] !== '' || $view['contractor'] !== '' || $view['status'] !== '' || $view['from'] !== '' || $view['to'] !== '';
$rejPct   = $stats['received_kg'] > 0 ? $stats['rejected_kg'] / $stats['received_kg'] * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Senarai Penerimaan | Sisa Makanan</title>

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

                <!-- Sementara: data contoh, belum daripada database (lihat Receipt/ReceiptSampleData.php) -->
                <div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Data contoh (penerimaan 2 hingga 14 November 2026). Penerimaan yang direkod disimpan dalam sesi sahaja dan hilang apabila log keluar.</span>
                </div>

                <!-- Kad Statistik -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan Statistik">
                    <?php
                    $cards = [
                        ['bi-box-arrow-in-down', number_format($stats['received_kg'], 2), 'Berat Diterima (kg)'],
                        ['bi-x-octagon', number_format($stats['rejected_kg'], 2), 'Berat Ditolak (kg) · ' . number_format($rejPct, 1) . '%'],
                        ['bi-hourglass', number_format($stats['waiting']), 'Kutipan Belum Diterima'],
                        ['bi-hourglass-split', number_format($stats['under_review']), 'Dalam Semakan'],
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

                <!-- Kutipan Belum Diterima: kutipan tanpa rekod penerimaan (pusat + tarikh + kontraktor) -->
                <?php if ($view['waiting'] !== []): ?>
                    <section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-3" aria-labelledby="waitingTitle">
                        <h3 class="h6 fw-semibold mb-1" id="waitingTitle">Kutipan Belum Diterima</h3>
                        <p class="text-muted small mb-3">Kutipan yang sudah direkod oleh kontraktor tetapi belum ada rekod penerimaan di pusat.</p>
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($view['waiting'] as $w): ?>
                                <li class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 py-2 border-top">
                                    <div>
                                        <div class="fw-semibold"><?= e($w['centre_name']) ?> · <?= e($w['contractor_name']) ?></div>
                                        <div class="small text-muted tabular-nums"><?= e(fwDate('d M Y', $w['date'])) ?> · <?= e($w['count']) ?> kutipan · <?= e(number_format($w['kg'], 2)) ?> kg</div>
                                    </div>
                                    <a class="btn toolbar-ctl toolbar-ctl-outline" href="<?= e(routeUrl('waste-food-receipt-new', ['pusat' => $w['centre'], 'kontraktor' => $w['contractor'], 'tarikh' => $w['date']])) ?>">
                                        <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Rekod Penerimaan</span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>

                <!-- Jadual Penerimaan -->
                <section class="row g-3 g-lg-4">
                    <div class="col-12 animate-in delay-4">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="table-head mb-3">
                                <div>
                                    <h3 class="h6 fw-semibold mb-1">Senarai Penerimaan</h3>
                                    <p class="text-muted small mb-0">Berat yang sampai di pusat kompos daripada setiap kontraktor, termasuk yang ditolak</p>
                                </div>

                                <form method="get" action="<?= e(routeUrl('waste-food-receipt')) ?>" class="table-toolbar" role="search">
                                    <div class="toolbar-search">
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        <input type="search" id="receiptSearch" name="q" value="<?= e($view['q']) ?>" maxlength="100" class="form-control toolbar-ctl" placeholder="Cari ID atau no. tiket..." aria-label="Carian penerimaan">
                                    </div>
                                    <select id="receiptFilterCentre" name="centre" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut pusat kompos">
                                        <option value="">Semua Pusat</option>
                                        <?php foreach ($view['centreOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['centre'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="receiptFilterContractor" name="contractor" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut kontraktor">
                                        <option value="">Semua Kontraktor</option>
                                        <?php foreach ($view['contractorOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['contractor'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="receiptFilterStatus" name="status" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut status">
                                        <option value="">Semua Status</option>
                                        <?php foreach ($view['statusOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php $fwDateOf = 'tarikh terima'; require dirname(__DIR__, 2) . '/Record/DateInputs.php'; ?>
                                    <button type="submit" class="btn btn-primary toolbar-ctl">
                                        <i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span>
                                    </button>
                                    <?php if ($filtered): ?>
                                        <a href="<?= e(routeUrl('waste-food-receipt')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= e(routeUrl('waste-food-receipt-new')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                        <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Rekod Penerimaan</span>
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
                                            <th scope="col">Kontraktor / No. Tiket</th>
                                            <th scope="col" class="text-end">Diterima (kg)</th>
                                            <th scope="col" class="text-end">Ditolak (kg)</th>
                                            <th scope="col" class="text-end">Beza Kutipan</th>
                                            <th scope="col">Status</th>
                                            <th scope="col" class="text-center" style="width: 92px;">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="tabular-nums">
                                        <?php if ($view['rows'] === []): ?>
                                            <tr>
                                                <td colspan="9" class="text-center text-muted py-4">Tiada rekod dijumpai.</td>
                                            </tr>
                                        <?php endif; ?>
                                        <?php foreach ($view['rows'] as $i => $row): ?>
                                            <tr>
                                                <td class="fw-no text-muted"><?= e($pg['offset'] + $i + 1) ?></td>
                                                <td class="fw-title">
                                                    <div class="fw-semibold text-nowrap"><?= e($row['ref_no']) ?></div>
                                                    <div class="small text-muted"><?= e($row['date']) ?></div>
                                                </td>
                                                <td data-label="Pusat Kompos"><?= e($row['centre']) ?></td>
                                                <td data-label="Kontraktor / No. Tiket">
                                                    <div><?= e($row['contractor']) ?></div>
                                                    <div class="small text-muted text-nowrap"><?= e($row['ticket'] !== '' ? $row['ticket'] : 'Tiada tiket') ?></div>
                                                </td>
                                                <td class="text-end" data-label="Diterima (kg)"><?= e($row['received']) ?></td>
                                                <td class="text-end" data-label="Ditolak (kg)"><?= e($row['rejected']) ?></td>
                                                <td class="text-end<?= $row['diffOff'] ? ' text-danger fw-semibold' : '' ?>" data-label="Beza Kutipan"><?= e($row['diff']) ?></td>
                                                <td data-label="Status">
                                                    <span class="badge-status badge-status-<?= e($row['badge']) ?>">
                                                        <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($row['status']) ?>
                                                    </span>
                                                    <?php foreach ($row['flags'] as [$tone, $text]): ?>
                                                        <div class="small mt-1 <?= $tone === 'muted' ? 'text-muted' : 'text-' . e($tone === 'warning' ? 'warning-emphasis' : $tone) ?>"><?= e($text) ?></div>
                                                    <?php endforeach; ?>
                                                </td>
                                                <td class="text-center" data-label="Tindakan">
                                                    <div class="d-inline-flex gap-1">
                                                        <a href="<?= e(routeUrl('waste-food-receipt-view', ['id' => $row['ref_no']])) ?>" class="btn-action" aria-label="Lihat penerimaan <?= e($row['ref_no']) ?>" title="Lihat"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                                        <?php if ($row['can_edit']): ?>
                                                            <a href="<?= e(routeUrl('waste-food-receipt-edit', ['id' => $row['ref_no']])) ?>" class="btn-action" aria-label="Sunting penerimaan <?= e($row['ref_no']) ?>" title="Sunting"><i class="bi bi-pencil" aria-hidden="true"></i></a>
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
