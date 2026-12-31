<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see FlowController.php): returns the data to show
require_once __DIR__ . '/FlowController.php';
$view  = handleFwFlowReport();
$chart = $view['chart'];
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Laporan Aliran | Sisa Makanan</title>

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
                <?php $breadcrumbs = breadcrumbTrail(); array_splice($breadcrumbs, -1, 0, [['label' => 'Laporan', 'route' => 'waste-food-report']]); ?>
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>
                <?php require dirname(__DIR__, 2) . '/Record/FlashAlert.php'; ?>
                <?php require dirname(__DIR__) . '/ReportTop.php'; ?>

                <!-- Pilihan Tempoh dan Pusat -->
                <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="reportTitle">
                    <div class="table-head">
                        <div style="min-width: min(300px, 100%);">
                            <h2 class="h6 fw-semibold mb-1" id="reportTitle">Laporan Aliran Sisa Makanan dan Kompos</h2>
                            <p class="text-muted small mb-0">Daripada kutipan di premis hingga kompos keluar dari pusat, bagi mana-mana tempoh.</p>
                        </div>

                        <div class="d-flex flex-column gap-2">
                            <nav class="d-flex flex-wrap gap-2 justify-content-xxl-end" aria-label="Tempoh pantas">
                                <?php foreach ($view['presets'] as $p): ?>
                                    <?php $chosen = $p['from'] === $view['from'] && $p['to'] === $view['to']; ?>
                                    <a href="<?= e(routeUrl('waste-food-report-flow', ['from' => $p['from'], 'to' => $p['to']] + ($view['centre'] === '' ? [] : ['centre' => $view['centre']]))) ?>" class="btn toolbar-ctl <?= $chosen ? 'btn-primary' : 'toolbar-ctl-outline' ?>" <?= $chosen ? 'aria-current="true"' : '' ?>><?= e($p['label']) ?></a>
                                <?php endforeach; ?>
                            </nav>

                            <form method="get" action="<?= e(routeUrl('waste-food-report-flow')) ?>" class="table-toolbar flex-wrap justify-content-xxl-end">
                                <div class="toolbar-date-group">
                                    <label for="reportFrom" class="small fw-semibold text-nowrap mb-0">Dari</label>
                                    <input type="date" id="reportFrom" name="from" value="<?= e($view['from']) ?>" max="<?= e($view['today']) ?>" class="form-control toolbar-ctl" required <?= $view['error'] !== '' ? 'aria-describedby="reportError"' : '' ?>>
                                </div>
                                <div class="toolbar-date-group">
                                    <label for="reportTo" class="small fw-semibold text-nowrap mb-0">Hingga</label>
                                    <input type="date" id="reportTo" name="to" value="<?= e($view['to']) ?>" max="<?= e($view['today']) ?>" class="form-control toolbar-ctl" required <?= $view['error'] !== '' ? 'aria-describedby="reportError"' : '' ?>>
                                </div>
                                <select id="reportCentre" name="centre" class="form-select toolbar-ctl toolbar-select" aria-label="Pusat kompos">
                                    <option value="">Semua Pusat</option>
                                    <?php foreach ($view['centreOptions'] as $code => $label): ?>
                                        <option value="<?= e($code) ?>" <?= $code === $view['centre'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary toolbar-ctl">
                                    <i class="bi bi-eye" aria-hidden="true"></i><span>Papar</span>
                                </button>
                                <?php if ($view['report'] !== null): ?>
                                    <?php require dirname(__DIR__) . '/ReportButtons.php'; ?>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <?php if ($view['error'] !== ''): ?>
                        <div class="alert alert-danger small mt-3 mb-0" role="alert" id="reportError"><?= e($view['error']) ?></div>
                    <?php endif; ?>
                </section>

                <?php if ($view['report'] !== null): ?>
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

                    <!-- Rumusan dan Carta -->
                    <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="reportSummary">
                        <h3 class="h6 fw-semibold mb-1" id="reportSummary">Rumusan</h3>
                        <p class="small mb-4"><?= e($view['report']['summary']) ?></p>

                        <h3 class="h6 fw-semibold mb-3" id="reportChartTitle">Sisa Makanan Dikutip Mengikut <?= e($chart['by']) ?> (kg)</h3>
                        <!-- Data carta: see modules/charts/fw-collection-bar.js -->
                        <div class="position-relative" style="height: 260px;">
                            <canvas id="fwCollectionChart" role="img" aria-labelledby="reportChartTitle" data-chart="<?= e(json_encode($chart['rows'], JSON_UNESCAPED_UNICODE)) ?>" <?= $view['report']['figures']['total']['collected'] > 0 ? '' : 'data-empty' ?>></canvas>
                        </div>
                        <details class="mt-3">
                            <summary class="small fw-semibold">Lihat carta sebagai jadual</summary>
                            <div class="table-responsive mt-2" role="region" aria-labelledby="reportChartTitle" tabindex="0" style="max-height: 320px;">
                                <table class="table table-isisa mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="col"><?= e($chart['by']) ?></th>
                                            <th scope="col" class="text-end">Dikutip (kg)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="tabular-nums">
                                        <?php foreach ($chart['rows'] as $row): ?>
                                            <tr>
                                                <td><?= e($row['name']) ?></td>
                                                <td class="text-end"><?= e(number_format($row['kg'], 2)) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    </section>

                    <?php require dirname(__DIR__) . '/ReportBody.php'; ?>
                <?php endif; ?>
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
