<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see NewController.php): POST saves and redirects, GET returns the data to show
require_once __DIR__ . '/NewController.php';
$view = handleFwCompostingNew();
$old  = $view['old'];

// What the user typed before (only after a refused save, or from ?pusat=)
$val    = static fn(string $key, string $default = ''): string => is_string($old[$key] ?? null) ? $old[$key] : $default;
$chosen = is_array($old['penerimaan'] ?? null) ? $old['penerimaan'] : [];
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Rekod Pengkomposan | Sisa Makanan</title>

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

                <div class="row g-3 g-lg-4">
                    <!-- Borang Rekod Pengkomposan (URS C4). Semakan pelayan dalam NewController.php; semakan pelayar dalam modules/fw-forms.js dan fw-composting-form.js -->
                    <div class="col-12 col-lg-8">
                        <form id="fwCompostingForm" method="post" action="<?= e(routeUrl('waste-food-composting-new')) ?>" novalidate data-fw-validate>
                            <?= csrfField() ?>
                            <div class="isisa-card p-3 p-md-4 animate-in delay-1">
                                <div class="mb-3">
                                    <h2 class="h6 fw-semibold mb-1">Rekod Pengkomposan</h2>
                                    <p class="text-muted small mb-0">Pilih penerimaan yang dimasukkan ke mesin. Berat sisa dimasukkan dikira daripada rekod penerimaan dan tidak diisi semula. Kompos yang siap terus ditambah ke stok pusat. Rekod ini tidak melalui semakan penyelia.</p>
                                </div>

                                <div class="form-isisa">
                                    <?php require dirname(__DIR__) . '/CompostingFields.php'; ?>

                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                                        <a href="<?= e(routeUrl('waste-food-composting')) ?>" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali ke Senarai</span></a>
                                        <button type="reset" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan</span></button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Kadar Hasil: dikemas kini oleh modules/fw-composting-form.js -->
                    <div class="col-12 col-lg-4">
                        <aside class="isisa-card p-3 p-md-4 animate-in delay-2" aria-labelledby="compostingYieldTitle">
                            <h2 class="h6 fw-semibold mb-1" id="compostingYieldTitle">Kadar Hasil</h2>
                            <p class="text-muted small mb-3">Berat kompos keluar berbanding sisa dimasukkan.</p>
                            <div id="compostingYield" data-fw-live>
                                <p class="small text-muted mb-0">Pilih penerimaan dan isi berat kompos keluar.</p>
                            </div>
                            <p class="small text-muted mt-3 mb-0">Nota rujukan: purata 2.5 kg sisa makanan menghasilkan 0.8 kg kompos (kira-kira 32%), kerana air hilang semasa proses. Julat <?= FwCompostingData::yieldMin() ?>–<?= FwCompostingData::yieldMax() ?>% ialah peringatan, bukan ralat.</p>
                        </aside>
                    </div>
                </div>
            </main>

            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <!-- Data rujukan: mesin mengikut pusat, penerimaan yang menunggu (pusat, tarikh, berat bersih), julat kadar hasil -->
    <script type="application/json" id="fwCompostingData"><?= json_encode($view['refData'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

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
