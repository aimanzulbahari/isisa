<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see OverviewController.php)
require_once __DIR__ . '/OverviewController.php';
$view = handleCwOverview();
$r    = $view['r'];
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Ringkasan | Sisa Binaan</title>

    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/construction-waste-css/construction-waste.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>
                <?php require dirname(__DIR__) . '/Shared/FlashAlert.php'; ?>

                <?php $cwBannerPost = routeUrl('waste-construction-overview'); require dirname(__DIR__) . '/Shared/SampleBanner.php'; ?>

                <div class="row g-3 g-lg-4 mb-4">
                    <!-- Dua laporan terkini -->
                    <div class="col-12 col-xl-7">
                        <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ovLatestTitle">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <h2 class="h6 fw-semibold mb-0" id="ovLatestTitle">Laporan Terkini</h2>
                                <a href="<?= e(routeUrl('waste-construction-report')) ?>" class="small">Semua bulan</a>
                            </div>
                            <div class="row g-3">
                                <?php foreach ($view['latest'] as $x): $st = cwStatus($x); ?>
                                    <div class="col-12 col-sm-6">
                                        <div class="border rounded-3 p-3 h-100">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                                <a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $x['month']])) ?>" class="fw-semibold"><?= e(cwMonthName($x['month'])) ?></a>
                                                <span class="badge-status badge-status-<?= e($st['badge']) ?>"><i class="bi bi-circle-fill" aria-hidden="true"></i><?= e($st['name']) ?></span>
                                            </div>
                                            <p class="small text-muted mb-0">
                                                <?php if ($x['step'] === 6): ?>
                                                    <?= e(cwTonnes(cwSum($x, 'types'))) ?> tan, <?= e(cwInt($x['trips'])) ?> trip
                                                <?php else: ?>
                                                    <?= e(cwWaiting($x)) ?>: <?= e(CW_STEPS[$x['step']][0]) ?>
                                                <?php endif; ?>
                                                <?php if ($x['step'] === 0): ?>
                                                    <br><span class="<?= cwOverdue($x) ? 'text-danger fw-medium' : '' ?>">Tarikh akhir <?= e(cwDate(cwDue($x['month']))) ?><?= cwOverdue($x) ? ', lewat ' . cwDays(cwDue($x['month']), date('Y-m-d')) . ' hari' : '' ?></span>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    </div>

                    <!-- Tindakan pengguna ini -->
                    <div class="col-12 col-xl-5">
                        <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ovTodoTitle">
                            <h2 class="h6 fw-semibold mb-3" id="ovTodoTitle">Perlu Tindakan Anda</h2>
                            <?php if ($view['todo'] === []): ?>
                                <p class="small text-muted">Tiada laporan menunggu tindakan anda.</p>
                            <?php else: ?>
                                <ul class="list-unstyled small d-flex flex-column gap-2">
                                    <?php foreach ($view['todo'] as $x): ?>
                                        <li class="d-flex gap-2">
                                            <i class="bi bi-arrow-right-circle text-primary" aria-hidden="true"></i>
                                            <a href="<?= e(routeUrl($x['step'] === 0 ? 'waste-construction-report-submit' : 'waste-construction-report-view', ['bulan' => $x['month']])) ?>"><?= e(cwMonthName($x['month'])) ?>: <?= e(CW_STEPS[$x['step']][0]) ?></a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <?php if ($view['issues'] > 0): ?>
                                <p class="small border-top pt-3 mb-0">
                                    <a href="<?= e(routeUrl('waste-construction-analysis')) ?>#perhatian"><?= e($view['issues']) ?> perkara perlu disusuli</a><?= $view['urgent'] > 0 ? ', ' . e($view['urgent']) . ' berkeutamaan tinggi' : '' ?>.
                                </p>
                            <?php endif; ?>
                        </section>
                    </div>
                </div>

                <!-- Angka satu bulan -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="h6 fw-semibold mb-0">
                        Angka <?= e(cwMonthName($view['month'])) ?>
                        <?php if ($r['step'] !== 6): ?><span class="badge-status badge-status-warning ms-1">Belum dikunci; angka mungkin berubah</span><?php endif; ?>
                    </h2>
                    <form method="get" action="<?= e(routeUrl('waste-construction-overview')) ?>" class="table-toolbar">
                        <label for="ovMonth" class="small fw-semibold">Bulan</label>
                        <select id="ovMonth" name="bulan" class="form-select toolbar-ctl toolbar-select">
                            <?php foreach ($view['options'] as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $value === $view['month'] ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-eye" aria-hidden="true"></i><span>Papar</span></button>
                    </form>
                </div>
                <section class="row g-3 g-lg-4 mb-4" aria-label="Angka <?= e(cwMonthName($view['month'])) ?>">
                    <?php foreach ($view['cards'] as [$icon, $value, $label, $small]): ?>
                        <div class="col-12 col-sm-6 col-xl-4">
                            <div class="isisa-card stat-card d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></div>
                                </div>
                                <div>
                                    <div class="stat-value tabular-nums mb-1"><?= e($value) ?></div>
                                    <div class="stat-label"><?= e($label) ?></div>
                                    <div class="small text-muted mt-1"><?= e($small) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

                <!-- Kawasan (fail trip) dan rumusan PPKP bulan itu -->
                <div class="row g-3 g-lg-4 mb-4">
                    <?php if ($view['areas'] !== null): ?>
                        <div class="col-12 col-xl-7">
                            <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ovAreaTitle">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                    <h2 class="h6 fw-semibold mb-0" id="ovAreaTitle">Mengikut Kawasan</h2>
                                    <a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $view['month'], 'tab' => 'kawasan'])) ?>" class="small">Butiran kawasan</a>
                                </div>
                                <?= cwAreaTable($view['areas']) ?>
                            </section>
                        </div>
                    <?php endif; ?>
                    <div class="col-12<?= $view['areas'] !== null ? ' col-xl-5' : '' ?>">
                        <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ovSumTitle">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <h2 class="h6 fw-semibold mb-0" id="ovSumTitle">Rumusan PPKP</h2>
                                <a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $view['month']])) ?>#rumusan" class="small">Buka rekod</a>
                            </div>
                            <?php if ($view['summary'] !== null): ?>
                                <p class="small mb-2"><?= nl2br(e($view['summary']['text'])) ?></p>
                                <p class="small text-muted mb-0"><?= e(cwSummaryByline($view['summary'])) ?><?= ($view['summary']['issues'] ?? '') !== '' || ($view['summary']['actions'] ?? '') !== '' ? ' Isu dan cadangan tindakan dalam rekod bulan itu.' : '' ?></p>
                            <?php elseif ($r['imported']): ?>
                                <p class="small text-muted mb-0">Tiada rumusan dalam rekod yang diimport.</p>
                            <?php else: ?>
                                <p class="small text-muted mb-0">Belum ditulis. PPKP menulis rumusan selepas menerima laporan, sebelum ia direkod.</p>
                            <?php endif; ?>
                        </section>
                    </div>
                </div>

                <!-- Carta setahun -->
                <section class="isisa-card p-3 p-md-4" aria-labelledby="ovChartTitle">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h2 class="h6 fw-semibold mb-1" id="ovChartTitle">Berat Diterima Mengikut Jenis Sisa, <?= e($view['year']) ?></h2>
                            <p class="small text-muted mb-0">Tan sebulan. Klik bar untuk membuka rekod bulan itu.</p>
                        </div>
                        <a href="<?= e(routeUrl('waste-construction-committee', ['bulan' => $view['month']])) ?>" class="small">Laporan jawatankuasa</a>
                    </div>
                    <?= cwChart($view['chart'], 'Carta bar berat diterima sebulan mengikut jenis sisa, ' . $view['year']) ?>
                    <details class="mt-3">
                        <summary class="small fw-semibold">Lihat sebagai jadual</summary>
                        <div class="mt-2"><?= cwYearTable($view['all'], $view['year'], 'types') ?></div>
                    </details>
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
            <?php foreach ($view['flash'] as $fl): if (in_array($fl['type'], ['error', 'warning', 'success'], true)) continue; ?>
                toastr[<?= json_encode(in_array($fl['type'], ['success', 'error', 'warning', 'info'], true) ? $fl['type'] : 'info') ?>](<?= json_encode((string) $fl['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
