<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ViewController.php): returns the data to show
require_once __DIR__ . '/ViewController.php';
$view = handleFwStockView();
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($view['id']) ?> | Sisa Makanan</title>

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

                <div class="d-flex mb-3">
                    <a href="<?= e($view['listUrl']) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i><span><?= e($view['listName']) ?></span>
                    </a>
                </div>

                <div class="row g-3 g-lg-4">
                    <div class="col-12 col-lg-8 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Maklumat Rekod -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="recordTitle">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                <h2 class="h6 fw-semibold mb-0 tabular-nums" id="recordTitle">Rekod Stok <?= e($view['id']) ?></h2>
                                <span class="badge-status badge-status-<?= e($view['badge']) ?>">
                                    <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($view['type']) ?>
                                </span>
                            </div>
                            <?php require dirname(__DIR__, 2) . '/Record/Details.php'; ?>
                            <?php if ($view['noReceipt']): ?>
                                <div class="alert alert-info small mt-3 mb-0" role="note">Jualan ini tiada no. resit. Jika ada resit, tambah nombornya dengan Sunting Rekod.</div>
                            <?php endif; ?>
                            <?php if ($view['sameReceipt'] !== []): ?>
                                <div class="alert alert-warning small mt-3 mb-0" role="note">No. resit ini juga digunakan dalam
                                    <?php foreach ($view['sameReceipt'] as $i => $s): ?><?= $i > 0 ? ', ' : '' ?><a href="<?= e($s['url']) ?>" class="fw-semibold tabular-nums text-nowrap"><?= e($s['id']) ?></a><?php endforeach; ?>.
                                    Semak jika jualan ini direkod dua kali.</div>
                            <?php endif; ?>
                            <?php if ($view['requestUrl'] !== ''): ?>
                                <p class="small mt-3 mb-0">Dibuat daripada permohonan <a href="<?= e($view['requestUrl']) ?>" class="fw-semibold tabular-nums text-nowrap"><?= e($view['requestNo']) ?></a>.</p>
                            <?php endif; ?>
                        </section>

                        <!-- Baki stok pusat sekarang, semua rekod -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="stockTitle">
                            <h2 class="h6 fw-semibold mb-1" id="stockTitle">Baki Stok <?= e($view['centre']) ?></h2>
                            <p class="text-muted small mb-3">Sekarang, selepas semua rekod pusat ini.</p>
                            <div class="stat-value tabular-nums mb-2"><?= e($view['balance']) ?></div>
                            <dl class="row g-3 mb-3">
                                <?php foreach ($view['stock'] as $label => $value): ?>
                                    <div class="col-6 col-md-4">
                                        <dt class="small text-muted fw-normal"><?= e($label) ?></dt>
                                        <dd class="mb-0 fw-medium tabular-nums"><?= e($value) ?></dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>
                            <a class="small" href="<?= e($view['centreUrl']) ?>">Semua rekod stok pusat ini</a>
                        </section>
                    </div>

                    <div class="col-12 col-lg-4 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Tindakan: Sunting sahaja. Disemak semula oleh pelayan -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="actionTitle">
                            <h2 class="h6 fw-semibold mb-1" id="actionTitle">Tindakan</h2>
                            <p class="small mb-0">Rekod stok tidak melalui semakan penyelia.</p>
                            <?php require dirname(__DIR__, 2) . '/Record/EditButton.php'; ?>
                        </section>

                        <?php require dirname(__DIR__, 2) . '/Record/Timeline.php'; ?>
                    </div>
                </div>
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
