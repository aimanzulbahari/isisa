<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ViewController.php): POST saves the next step and redirects, GET returns the data to show
require_once __DIR__ . '/ViewController.php';
$view = handleFwRequestView();
$old  = $view['old'];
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
                        <!-- Maklumat Permohonan -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="recordTitle">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                <h2 class="h6 fw-semibold mb-0 tabular-nums" id="recordTitle">Permohonan <?= e($view['id']) ?></h2>
                                <span class="badge-status badge-status-<?= e($view['badge']) ?>">
                                    <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($view['statusName']) ?>
                                </span>
                            </div>
                            <?php require dirname(__DIR__, 2) . '/Record/Details.php'; ?>
                            <?php if ($view['late']): ?>
                                <div class="alert alert-warning small mt-3 mb-0" role="note">Tarikh diperlukan sudah lepas dan permohonan belum selesai.</div>
                            <?php endif; ?>
                            <?php if ($view['short'] !== ''): ?>
                                <div class="alert alert-warning small mt-3 mb-0" role="note"><?= e($view['short']) ?></div>
                            <?php endif; ?>
                            <?php if ($view['stockUrl'] !== ''): ?>
                                <p class="small mt-3 mb-0">Agihan percuma: <a href="<?= e($view['stockUrl']) ?>" class="fw-semibold tabular-nums text-nowrap"><?= e($view['stockNo']) ?></a> dalam Stok &amp; Agihan.</p>
                            <?php endif; ?>
                        </section>

                        <?php require dirname(__DIR__, 2) . '/Record/Related.php'; ?>
                    </div>

                    <div class="col-12 col-lg-4 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Langkah seterusnya: Hantar atau Selesai. Disemak semula oleh pelayan (ViewController.php) -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="actionTitle">
                            <h2 class="h6 fw-semibold <?= $view['status'] !== 'REQUEST_DONE' && $view['mayAct'] ? 'mb-3' : 'mb-1' ?>" id="actionTitle">Tindakan</h2>

                            <?php if ($view['status'] === 'REQUEST_DONE'): ?>
                                <p class="small mb-0"><i class="bi bi-check2-circle text-success" aria-hidden="true"></i> Selesai. Jika berat agihan salah, betulkan rekod agihan dalam Stok &amp; Agihan. Permohonan ini turut dikemas kini.</p>
                            <?php elseif (!$view['mayAct']): ?>
                                <p class="small mb-0">Hanya orang yang merekod atau pentadbir boleh mengemas kini status permohonan ini.</p>
                            <?php elseif ($view['status'] === 'REQUEST_NEW'): ?>
                                <form method="post" action="<?= e($view['postUrl']) ?>" class="form-isisa" novalidate data-fw-validate>
                                    <?= csrfField() ?>
                                    <input type="hidden" name="versi" value="<?= e($view['version']) ?>">
                                    <input type="hidden" name="tindakan" value="SEND">
                                    <div class="mb-3">
                                        <label for="sendCentre" class="form-label">Pusat Pembekal</label>
                                        <select class="form-select" id="sendCentre" name="pusat_kompos" required aria-describedby="sendCentreHelp">
                                            <option value="">Pilih pusat kompos</option>
                                            <?php foreach ($view['centres'] as $code => $label): ?>
                                                <option value="<?= e($code) ?>" <?= $old['pusat_kompos'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">Sila pilih pusat kompos.</div>
                                        <div id="sendCentreHelp" class="form-text">Pusat yang akan menyediakan dan menghantar kompos. Berat di sebelah nama pusat ialah baki yang boleh diberi, selepas ditolak kompos yang dijanjikan kepada permohonan lain.</div>
                                    </div>
                                    <button type="submit" class="btn btn-primary toolbar-ctl w-100 justify-content-center"><i class="bi bi-truck" aria-hidden="true"></i><span>Tandakan Hantar</span></button>
                                </form>
                            <?php else: ?>
                                <form method="post" action="<?= e($view['postUrl']) ?>" class="form-isisa" novalidate data-fw-validate>
                                    <?= csrfField() ?>
                                    <input type="hidden" name="versi" value="<?= e($view['version']) ?>">
                                    <input type="hidden" name="tindakan" value="DONE">
                                    <div class="mb-3">
                                        <label for="doneCentre" class="form-label">Pusat Pembekal</label>
                                        <select class="form-select" id="doneCentre" name="pusat_kompos" required>
                                            <?php foreach ($view['centres'] as $code => $label): ?>
                                                <option value="<?= e($code) ?>" <?= $old['pusat_kompos'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="doneWeight" class="form-label">Berat Diserahkan</label>
                                        <div class="input-group has-validation">
                                            <input type="number" class="form-control" id="doneWeight" name="berat_diagih" value="<?= e($old['berat_diagih']) ?>" min="0.01" max="<?= FW_REQUEST_MAX_KG ?>" step="0.01" inputmode="decimal" required aria-describedby="doneWeightHelp">
                                            <span class="input-group-text">kg</span>
                                            <div class="invalid-feedback">Sila masukkan berat yang diserahkan.</div>
                                        </div>
                                        <div id="doneWeightHelp" class="form-text">Tidak boleh melebihi baki stok pusat.</div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="doneDate" class="form-label">Tarikh Diserahkan</label>
                                        <input type="date" class="form-control" id="doneDate" name="tarikh_diagih" value="<?= e($old['tarikh_diagih']) ?>" min="<?= e($view['minDate']) ?>" max="<?= e($view['today']) ?>" required>
                                        <div class="invalid-feedback">Sila pilih tarikh antara tarikh mohon dan hari ini.</div>
                                    </div>
                                    <button type="submit" class="btn btn-primary toolbar-ctl w-100 justify-content-center"><i class="bi bi-check2-circle" aria-hidden="true"></i><span>Tandakan Selesai</span></button>
                                    <p class="form-text mt-2 mb-0">Agihan percuma direkod dalam Stok &amp; Agihan dan baki stok pusat dikurangkan.</p>
                                </form>
                            <?php endif; ?>

                            <?php if ($view['status'] !== 'REQUEST_DONE'): ?>
                                <?php require dirname(__DIR__, 2) . '/Record/EditButton.php'; ?>
                            <?php endif; ?>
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
