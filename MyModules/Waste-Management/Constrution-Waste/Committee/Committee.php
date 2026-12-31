<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see CommitteeController.php)
require_once __DIR__ . '/CommitteeController.php';
$view = handleCwCommittee();
$rep  = $view['report'];
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Laporan Jawatankuasa | Sisa Binaan</title>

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

                <?php $cwBannerPost = routeUrl('waste-construction-committee'); require dirname(__DIR__) . '/Shared/SampleBanner.php'; ?>

                <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="cmTitle">
                    <div class="table-head">
                        <div>
                            <h2 class="h6 fw-semibold mb-1" id="cmTitle">Laporan Sisa Binaan: <?= e($rep['name']) ?></h2>
                            <p class="text-muted small mb-0">Bahagian J, K dan L bagi Mesyuarat Jawatankuasa Kebersihan &amp; Pengindahan Bandar.</p>
                        </div>
                        <form method="get" action="<?= e(routeUrl('waste-construction-committee')) ?>" class="table-toolbar">
                            <label for="cmMonth" class="small fw-semibold">Bulan</label>
                            <select id="cmMonth" name="bulan" class="form-select toolbar-ctl toolbar-select">
                                <?php foreach ($view['options'] as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $value === $rep['month'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-eye" aria-hidden="true"></i><span>Papar</span></button>
                            <a href="<?= e(routeUrl('waste-construction-committee-pdf', ['bulan' => $rep['month']])) ?>" class="btn toolbar-ctl toolbar-ctl-outline" target="_blank" rel="noopener">
                                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i><span>Buka PDF<span class="visually-hidden"> (tab baharu)</span></span>
                            </a>
                        </form>
                    </div>
                    <?php if ($rep['open'] !== []): ?>
                        <div class="alert alert-warning small d-flex align-items-start gap-2 mt-3 mb-0" role="note">
                            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                            <span><strong>Draf.</strong> Belum dikunci: <?= e(implode(', ', $rep['open'])) ?>. Kunci rekod sebelum laporan dibentangkan.</span>
                        </div>
                    <?php endif; ?>
                    <?php if ($rep['noSummary']): ?>
                        <div class="alert alert-warning small d-flex align-items-start gap-2 mt-3 mb-0" role="note">
                            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                            <span><strong>Rumusan PPKP belum ditulis</strong> bagi <?= e($rep['name']) ?>. <a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $rep['month']])) ?>#rumusan">Buka rekod bulan itu</a>.</span>
                        </div>
                    <?php endif; ?>
                    <?php if ($rep['amended'] !== []): ?>
                        <p class="small text-muted mt-3 mb-0">Angka asal telah dipinda: <?= e(implode(', ', $rep['amended'])) ?>. Sebabnya ada dalam sejarah rekod bulan itu.</p>
                    <?php endif; ?>
                </section>

                <?php foreach ($rep['sections'] as $s): ?>
                    <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="cmSec<?= e($s['letter']) ?>">
                        <h3 class="h6 fw-semibold mb-3" id="cmSec<?= e($s['letter']) ?>"><?= e($s['letter']) ?>. <?= e($s['title']) ?></h3>
                        <?= cwMonthTable($rep['record'], $rep['all'], $s['key']) ?>
                        <h4 class="small fw-semibold mt-4 mb-2"><?= e($s['chartTitle']) ?> (tan)</h4>
                        <?= cwChart($s['chart'], 'Carta bar: ' . $s['chartTitle']) ?>
                        <h4 class="small fw-semibold mt-4 mb-2">Jumlah Keseluruhan Mengikut Bulan, <?= e($rep['year']) ?></h4>
                        <?= cwYearTable($rep['all'], $rep['year'], $s['key'], $rep['month']) ?>
                        <?php if ($s['key'] === 'sources' && $rep['areas'] !== null): ?>
                            <h4 class="small fw-semibold mt-4 mb-2">Mengikut Kawasan, <?= e($rep['name']) ?> (daripada fail trip)</h4>
                            <?= cwAreaTable($rep['areas']) ?>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>

                <section class="isisa-card p-3 p-md-4" aria-labelledby="cmSecL">
                    <h3 class="h6 fw-semibold mb-3" id="cmSecL">L. Rumusan PPKP bagi bulan <?= e($rep['name']) ?></h3>
                    <?php if ($rep['summary'] !== null): ?>
                        <?= cwSummaryHtml($rep['summary']) ?>
                        <p class="small text-muted mb-0"><?= e(cwSummaryByline($rep['summary'])) ?></p>
                    <?php elseif ($rep['noSummary']): ?>
                        <p class="small text-muted mb-0">Belum ditulis. PPKP menulis rumusan dalam rekod bulan itu sebelum laporan direkod.</p>
                    <?php else: ?>
                        <p class="small text-muted mb-0">Tiada rumusan dalam rekod yang diimport.</p>
                    <?php endif; ?>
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
