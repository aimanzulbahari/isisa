<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ViewController.php): POST approves and redirects, GET returns the data to show
require_once __DIR__ . '/ViewController.php';
$view = handleFwPremiseView();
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
                        <!-- Maklumat Premis -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="recordTitle">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                <h2 class="h6 fw-semibold mb-0 tabular-nums" id="recordTitle">Premis <?= e($view['id']) ?></h2>
                                <span class="badge-status badge-status-<?= e($view['badge']) ?>">
                                    <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($view['status']) ?>
                                </span>
                            </div>
                            <?php require dirname(__DIR__, 2) . '/Record/Details.php'; ?>
                        </section>

                        <?php require dirname(__DIR__, 2) . '/Record/Related.php'; ?>
                    </div>

                    <div class="col-12 col-lg-4 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Tindakan: kelulusan permohonan (URS C1.8) dan Sunting. Disemak semula oleh pelayan -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="actionTitle">
                            <h2 class="h6 fw-semibold mb-1" id="actionTitle">Tindakan</h2>
                            <?php if (!$view['applied']): ?>
                                <p class="small mb-0"><?= $view['active'] ? 'Premis ini aktif dan boleh dipilih dalam Rekod Kutipan.' : 'Premis ini tidak aktif dan tidak boleh dipilih dalam Rekod Kutipan.' ?></p>
                            <?php elseif ($view['approveBlock'] !== null): ?>
                                <p class="small mb-0"><?= e($view['approveBlock']) ?></p>
                            <?php else: ?>
                                <p class="small mb-3">Premis ini memohon menyertai kutipan sisa makanan. Semak maklumatnya sebelum meluluskan.</p>
                                <form method="post" action="<?= e($view['postUrl']) ?>">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="versi" value="<?= e($view['version']) ?>">
                                    <button type="submit" name="tindakan" value="APPROVE" class="btn btn-primary toolbar-ctl w-100 justify-content-center" aria-describedby="approveHelp">
                                        <i class="bi bi-check-lg" aria-hidden="true"></i><span>Luluskan Permohonan</span>
                                    </button>
                                </form>
                                <p id="approveHelp" class="form-text mt-2 mb-0">Status bertukar kepada Aktif dan kutipan boleh direkod. Jika tidak diluluskan, pilih Sunting Rekod, tukar status kepada Tidak aktif dan tulis sebabnya.</p>
                            <?php endif; ?>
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
