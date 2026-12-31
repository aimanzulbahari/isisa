<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see MonthlyController.php): returns the data to show
require_once __DIR__ . '/MonthlyController.php';
$view = handleFwMonthlyReport();
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Laporan Bulanan <?= e($view['report']['period']) ?> | Sisa Makanan</title>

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
                <?php require dirname(__DIR__, 2) . '/Record/FlashAlert.php'; ?>
                <?php require dirname(__DIR__) . '/ReportTop.php'; ?>

                <!-- Pilihan Bulan -->
                <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="reportTitle">
                    <div class="table-head">
                        <div>
                            <h2 class="h6 fw-semibold mb-1" id="reportTitle"><?= e($view['report']['title']) ?>: <?= e($view['report']['period']) ?></h2>
                            <p class="text-muted small mb-0">Mengikut susunan laporan bulanan JKAKS kepada jawatankuasa.</p>
                        </div>

                        <form method="get" action="<?= e(routeUrl('waste-food-report')) ?>" class="table-toolbar">
                            <div class="toolbar-date-group">
                                <label for="reportMonth" class="small fw-semibold text-nowrap mb-0">Bulan</label>
                            <select id="reportMonth" name="month" class="form-select toolbar-ctl toolbar-select">
                                <?php foreach ($view['monthOptions'] as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $value === $view['month'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                            <button type="submit" class="btn btn-primary toolbar-ctl">
                                <i class="bi bi-eye" aria-hidden="true"></i><span>Papar</span>
                            </button>
                            <?php require dirname(__DIR__) . '/ReportButtons.php'; ?>
                        </form>
                    </div>
                </section>

                <?php require dirname(__DIR__) . '/ReportChangesNote.php'; ?>

                <!-- Kad Statistik -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan <?= e($view['report']['period']) ?>">
                    <?php foreach ($view['cards'] as $i => [$icon, $value, $label, $url]): ?>
                        <div class="col-6 col-xl-3 animate-in delay-<?= $i + 1 ?>">
                            <div class="isisa-card stat-card d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle">
                                        <i class="bi <?= e($icon) ?>" aria-hidden="true"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="stat-value tabular-nums mb-1"><?= e($value) ?></div>
                                    <div class="stat-label"><?php if ($url !== ''): ?><a href="<?= e($url) ?>"><?= e($label) ?></a><?php else: ?><?= e($label) ?><?php endif; ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

                <?php require dirname(__DIR__) . '/ReportBody.php'; ?>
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
            <?php foreach ($view['flash'] as $f): if (in_array($f['type'], ['error', 'warning', 'success'], true)) continue; ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
