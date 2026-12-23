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
$view = handleFwQualityList();

$stats    = $view['stats'];
$pg       = $view['page'];
$filtered = $view['q'] !== '' || $view['centre'] !== '' || $view['outcome'] !== '' || $view['from'] !== '' || $view['to'] !== '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Ujian Kualiti | Sisa Makanan</title>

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
                <?php $fwTabs = 'composting'; require dirname(__DIR__, 2) . '/Record/AreaTabs.php'; ?>

                <?php require dirname(__DIR__, 2) . '/Record/SampleNotice.php'; ?>

                <!-- Kad Statistik -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan Statistik">
                    <?php
                    $cards = [
                        ['bi-clipboard-data', (string) $stats['total'], 'Jumlah Ujian'],
                        ['bi-check-circle', (string) $stats['passed'], 'Lulus'],
                        ['bi-x-circle', (string) $stats['failed'], 'Gagal'],
                        ['bi-calendar-check', $stats['last'] !== '' ? $stats['last'] : '-', $stats['last'] !== '' ? 'Sampel Terakhir · ' . $stats['lastAt'] : 'Sampel Terakhir'],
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

                <!-- Jadual Ujian Kualiti -->
                <section class="row g-3 g-lg-4">
                    <div class="col-12 animate-in delay-4">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="table-head mb-3">
                                <div>
                                    <h3 class="h6 fw-semibold mb-1">Ujian Kualiti Kompos</h3>
                                    <p class="text-muted small mb-0">Keputusan makmal bagi sampel kompos. Ujian dibuat apabila ada arahan atau peruntukan, biasanya sekali setahun.</p>
                                </div>

                                <form method="get" action="<?= e(routeUrl('waste-food-quality')) ?>" class="table-toolbar" role="search">
                                    <div class="toolbar-search">
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        <input type="search" id="qualitySearch" name="q" value="<?= e($view['q']) ?>" maxlength="100" class="form-control toolbar-ctl" placeholder="Cari ID atau makmal..." aria-label="Carian ujian kualiti">
                                    </div>
                                    <select id="qualityFilterCentre" name="centre" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut pusat kompos">
                                        <option value="">Semua Pusat</option>
                                        <?php foreach ($view['centreOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['centre'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="qualityFilterOutcome" name="outcome" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut keputusan">
                                        <option value="">Semua Keputusan</option>
                                        <?php foreach ($view['outcomeOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['outcome'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php $fwDateOf = 'tarikh sampel'; require dirname(__DIR__, 2) . '/Record/DateInputs.php'; ?>
                                    <button type="submit" class="btn btn-primary toolbar-ctl">
                                        <i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span>
                                    </button>
                                    <?php if ($filtered): ?>
                                        <a href="<?= e(routeUrl('waste-food-quality')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= e(routeUrl('waste-food-quality-new')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                        <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Rekod Ujian Kualiti</span>
                                    </a>
                                </form>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-isisa table-stack fw-table fw-list align-middle">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="width: 44px;">No.</th>
                                            <th scope="col">ID / Tarikh Sampel</th>
                                            <th scope="col">Pusat Kompos</th>
                                            <th scope="col">Makmal</th>
                                            <th scope="col" class="text-end">Kelembapan</th>
                                            <th scope="col" class="text-end">Bahan Organik</th>
                                            <th scope="col" class="text-end">pH</th>
                                            <th scope="col">Keputusan</th>
                                            <th scope="col" class="text-center" style="width: 92px;">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="tabular-nums">
                                        <?php if ($view['rows'] === []): ?>
                                            <tr>
                                                <td colspan="9" class="text-center text-muted py-4"><?= $filtered ? 'Tiada rekod dijumpai.' : 'Belum ada ujian kualiti direkod.' ?></td>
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
                                                <td data-label="Makmal">
                                                    <div class="text-break"><?= e($row['lab']) ?></div>
                                                    <?php if ($row['report']): ?><div class="small text-muted"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Laporan dilampirkan</div><?php endif; ?>
                                                </td>
                                                <?php foreach (['moisture' => 'Kelembapan', 'organic' => 'Bahan Organik', 'ph' => 'pH'] as $key => $label): [$value, $outside] = $row[$key]; ?>
                                                    <td class="text-end text-nowrap" data-label="<?= e($label) ?>">
                                                        <?php if ($value === ''): ?>
                                                            <span class="text-muted">-</span>
                                                        <?php elseif ($outside): ?>
                                                            <span class="text-danger fw-semibold"><?= e($value) ?></span>
                                                            <div class="small text-danger">Di luar had</div>
                                                        <?php else: ?>
                                                            <?= e($value) ?>
                                                        <?php endif; ?>
                                                    </td>
                                                <?php endforeach; ?>
                                                <td data-label="Keputusan">
                                                    <span class="badge-status badge-status-<?= e($row['badge']) ?>">
                                                        <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($row['outcome']) ?>
                                                    </span>
                                                </td>
                                                <td class="text-center" data-label="Tindakan">
                                                    <div class="d-inline-flex gap-1">
                                                        <a href="<?= e(routeUrl('waste-food-quality-view', ['id' => $row['ref_no']])) ?>" class="btn-action" aria-label="Lihat ujian kualiti <?= e($row['ref_no']) ?>" title="Lihat"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                                        <?php if ($row['can_edit']): ?>
                                                            <a href="<?= e(routeUrl('waste-food-quality-edit', ['id' => $row['ref_no']])) ?>" class="btn-action" aria-label="Sunting ujian kualiti <?= e($row['ref_no']) ?>" title="Sunting"><i class="bi bi-pencil" aria-hidden="true"></i></a>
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
