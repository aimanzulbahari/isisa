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
$view = handleFwPremiseNew();
$old  = $view['old'];

// What the user typed before (only after a refused save)
$val = static fn(string $key, string $default = ''): string => (string) ($old[$key] ?? $default);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Daftar Premis | Sisa Makanan</title>

    <!-- Favicon (see src/components/favicon.php) -->
    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <!-- Font: Inter (local file, see public/library/font-library.php) -->
    <?= fontLibrary('dashboard') ?>
    <!-- Libraries: Bootstrap, Bootstrap Icons, Select2, SweetAlert2, Toastr (see public/library/css-library.php) -->
    <?= cssLibrary('dashboard') ?>
    <!-- Page styles: must come AFTER the libraries so they can override them -->
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <!-- ======================================================================== SIDEBAR ======================================================================== -->
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <!-- ======================================================================== MAIN ======================================================================== -->
        <div class="main-container">
            <!-- ====================================================================== HEADER ====================================================================== -->
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <!-- ====================================================================== MAIN CONTENT ====================================================================== -->
            <main class="content-area">
                <!-- BREADCRUMBS -->
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <!-- Borang Daftar Premis (URS C1). Semakan pelayan dalam NewController.php; semakan pelayar dalam modules/fw-forms.js -->
                <form id="fwPremiseForm" method="post" action="<?= e(routeUrl('waste-food-premise-new')) ?>" novalidate data-fw-validate>
                    <?= csrfField() ?>
                    <div class="isisa-card p-3 p-md-4 animate-in delay-1">
                        <div class="mb-3">
                            <h3 class="h6 fw-semibold mb-1">Daftar Premis</h3>
                            <p class="text-muted small mb-0">Premis baharu dalam program kutipan sisa makanan. Semua medan wajib diisi.</p>
                        </div>

                        <div class="form-isisa">
                            <!-- Bahagian 1: Maklumat Premis -->
                            <h4 class="small fw-semibold text-uppercase text-muted mb-3">Maklumat Premis</h4>
                            <div class="row g-3 mb-4">
                                <div class="col-12 col-md-4">
                                    <label for="premiseRefNo" class="form-label">ID Premis</label>
                                    <input type="text" class="form-control" id="premiseRefNo" value="<?= e($view['refPreview']) ?>" readonly aria-describedby="premiseRefNoHelp">
                                    <div id="premiseRefNoHelp" class="form-text">Dijana oleh sistem semasa disimpan.</div>
                                </div>
                                <div class="col-12 col-md-8">
                                    <label for="premiseName" class="form-label">Nama Premis</label>
                                    <input type="text" class="form-control" id="premiseName" name="nama_premis" value="<?= e($val('nama_premis')) ?>" placeholder="Contoh: Pasar Seksyen 6 · gerai sayur" maxlength="255" required>
                                    <div class="invalid-feedback">Sila masukkan nama premis.</div>
                                </div>

                                <div class="col-12">
                                    <div class="form-label" id="premiseTypeLabel">Jenis Premis</div>
                                    <!-- Radio kotak khas (custom-controls.css): menegak pada skrin kecil -->
                                    <div class="isisa-choice-row" style="--cols: 3" role="radiogroup" aria-labelledby="premiseTypeLabel">
                                        <?php foreach ($view['types'] as $code => $label): ?>
                                            <label class="isisa-radio is-tile" for="premiseType<?= e($code) ?>">
                                                <input type="radio" name="jenis_premis" id="premiseType<?= e($code) ?>" value="<?= e($code) ?>" <?= $val('jenis_premis') === $code ? 'checked' : '' ?> required <?= $code === 'OTHERS' ? 'data-other-target="premiseTypeOtherWrap"' : '' ?>>
                                                <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                <span class="isisa-check-label"><?= e($label) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="invalid-feedback" data-group-feedback="jenis_premis">Sila pilih jenis premis.</div>
                                </div>
                                <!-- "Lain-lain": dipaparkan oleh modules/other-option.js -->
                                <div class="col-12 col-md-8 d-none" id="premiseTypeOtherWrap">
                                    <label for="premiseTypeOther" class="form-label">Jenis Premis Lain (Sila Nyatakan)</label>
                                    <input type="text" class="form-control" id="premiseTypeOther" name="jenis_lain" value="<?= e($val('jenis_lain')) ?>" placeholder="Contoh: Dapur pusat katering" maxlength="150" required disabled>
                                    <div class="invalid-feedback">Sila nyatakan jenis premis.</div>
                                </div>

                                <div class="col-12 col-md-4">
                                    <label for="premiseSection" class="form-label">Seksyen</label>
                                    <select class="form-select" id="premiseSection" name="seksyen" required>
                                        <option value="">Pilih seksyen</option>
                                        <?php foreach ($view['sections'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $val('seksyen') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Sila pilih seksyen.</div>
                                </div>
                            </div>

                            <!-- Bahagian 2: Kutipan dan Pusat Kompos -->
                            <h4 class="small fw-semibold text-uppercase text-muted mb-3">Kutipan dan Pusat Kompos</h4>
                            <div class="row g-3 mb-4">
                                <div class="col-12 col-md-6">
                                    <label for="premiseContractor" class="form-label">Kontraktor Kutipan</label>
                                    <select class="form-select" id="premiseContractor" name="kontraktor" required>
                                        <option value="">Pilih kontraktor</option>
                                        <?php foreach ($view['contractors'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $val('kontraktor') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Sila pilih kontraktor kutipan.</div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="premiseCentre" class="form-label">Pusat Kompos</label>
                                    <select class="form-select" id="premiseCentre" name="pusat_kompos" required aria-describedby="premiseCentreHelp">
                                        <option value="">Pilih pusat kompos</option>
                                        <?php foreach ($view['centres'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $val('pusat_kompos') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div id="premiseCentreHelp" class="form-text">Pusat lalai bagi rekod kutipan premis ini.</div>
                                    <div class="invalid-feedback">Sila pilih pusat kompos.</div>
                                </div>

                                <div class="col-12">
                                    <div class="form-label" id="premiseStatusLabel">Status</div>
                                    <div class="isisa-choice-row" style="--cols: 3" role="radiogroup" aria-labelledby="premiseStatusLabel">
                                        <?php foreach ($view['statuses'] as $code => $label): ?>
                                            <label class="isisa-radio is-tile" for="premiseStatus<?= e($code) ?>">
                                                <input type="radio" name="status" id="premiseStatus<?= e($code) ?>" value="<?= e($code) ?>" <?= $val('status', 'ACTIVE') === $code ? 'checked' : '' ?> required>
                                                <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                <span class="isisa-check-label"><?= e($label) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="form-text">Purata berat kutipan dikira secara automatik daripada kutipan yang disahkan.</div>
                                </div>
                            </div>

                            <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                                <a href="<?= e(routeUrl('waste-food-premise')) ?>" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali ke Senarai</span></a>
                                <button type="reset" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan</span></button>
                            </div>
                        </div>
                    </div>
                </form>
            </main>

            <!-- FOOTER (see src/layout/footer.php) -->
            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <!-- Butang Kembali ke Atas -->
    <button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <!-- Libraries: jQuery, Bootstrap bundle, Axios, Chart.js, Select2, SweetAlert2, Toastr (see public/library/js-library.php) -->
    <?= jsLibrary('dashboard') ?>
    <!-- Page scripts: type="module" because main.js imports its modules. Must come AFTER the libraries. -->
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <script>
        // Mesej selepas simpan ditolak
        window.addEventListener('load', function() {
            <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
