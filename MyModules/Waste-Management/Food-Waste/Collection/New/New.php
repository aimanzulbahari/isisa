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
$view = handleFwCollectionNew();
$old  = $view['old'];

// What the user typed before (after a refused save), or the date and vehicle to keep after "Hantar dan Rekod Lagi"
$val = static fn(string $key, string $default = ''): string => (string) ($old[$key] ?? $default);

// Contractor follows the chosen premise (C2.4); shown read-only
$oldPremise = $view['premises'][$val('premis')] ?? null;
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Rekod Kutipan | Sisa Makanan</title>

    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/food-waste-css/food-waste.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <!-- ======================================================================== SIDEBAR ======================================================================== -->
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <!-- ======================================================================== MAIN ======================================================================== -->
        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>
                <?php require dirname(__DIR__, 2) . '/Record/FlashAlert.php'; ?>

                <div class="row g-3 g-lg-4">
                    <!-- Borang Rekod Kutipan (URS C2). Semakan pelayan dalam NewController.php; semakan pelayar dalam modules/fw-forms.js -->
                    <div class="col-12 col-lg-8">
                        <form id="fwCollectionForm" method="post" action="<?= e(routeUrl('waste-food-collection-new')) ?>" novalidate data-fw-validate>
                            <?= csrfField() ?>
                            <div class="isisa-card p-3 p-md-4 animate-in delay-1">
                                <div class="mb-3">
                                    <h2 class="h6 fw-semibold mb-1">Rekod Kutipan Sisa Makanan</h2>
                                    <p class="text-muted small mb-0">Pilih premis dan masukkan berat. Kenderaan dan pusat kompos diisi daripada rekod premis. Rekod dihantar terus untuk semakan Penyelia zon.</p>
                                </div>

                                <div class="form-isisa">
                                    <?php require dirname(__DIR__) . '/CollectionFields.php'; ?>

                                    <!-- "Hantar" ditulis dahulu supaya kekunci Enter menghantar seperti biasa; order-last meletakkannya di hujung -->
                                    <div class="d-flex flex-column flex-sm-row flex-sm-wrap justify-content-end gap-2 pt-3 border-top">
                                        <a href="<?= e(routeUrl('waste-food-collection')) ?>" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali ke Senarai</span></a>
                                        <button type="reset" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <button type="submit" class="btn btn-primary toolbar-ctl order-last"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar</span></button>
                                        <button type="submit" name="seterusnya" value="lagi" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Hantar dan Rekod Lagi</span></button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Semakan Berat: dikemas kini oleh modules/fw-collection-form.js semasa borang diisi -->
                    <div class="col-12 col-lg-4">
                        <aside class="isisa-card p-3 p-md-4 animate-in delay-2" aria-labelledby="collectionCheckTitle">
                            <h2 class="h6 fw-semibold mb-1" id="collectionCheckTitle">Semakan Berat</h2>
                            <p class="text-muted small mb-3">Dibandingkan dengan kutipan premis yang telah disahkan.</p>
                            <div id="collectionCheck" data-fw-live>
                                <p class="small text-muted mb-0">Pilih premis untuk melihat berat yang biasa dikutip.</p>
                            </div>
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

    <!-- Data rujukan untuk Semakan Berat (median premis, kenderaan, kutipan sedia ada mengikut tarikh) -->
    <script type="application/json" id="fwCollectionData"><?= json_encode($view['refData'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

    <?= jsLibrary('dashboard') ?>
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <script>
        // Mesej selepas simpan ditolak
        window.addEventListener('load', function() {
            <?php foreach ($view['flash'] as $f): if (in_array($f['type'], ['error', 'warning', 'success'], true)) continue; ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
