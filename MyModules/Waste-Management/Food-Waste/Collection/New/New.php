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

// What the user typed before (only after a refused save)
$val = static fn(string $key, string $default = ''): string => (string) ($old[$key] ?? $default);

// Contractor follows the chosen premise (C2.4); shown read-only
$oldPremise = $view['premises'][$val('premis')] ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Rekod Kutipan | Sisa Makanan</title>

    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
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

                <div class="row g-3 g-lg-4">
                    <!-- Borang Rekod Kutipan (URS C2). Semakan pelayan dalam NewController.php; semakan pelayar dalam modules/fw-forms.js -->
                    <div class="col-12 col-lg-8">
                        <form id="fwCollectionForm" method="post" action="<?= e(routeUrl('waste-food-collection-new')) ?>" novalidate data-fw-validate>
                            <?= csrfField() ?>
                            <div class="isisa-card p-3 p-md-4 animate-in delay-1">
                                <div class="mb-3">
                                    <h3 class="h6 fw-semibold mb-1">Rekod Kutipan Sisa Makanan</h3>
                                    <p class="text-muted small mb-0">Pilih premis dan masukkan berat. Kenderaan dan pusat kompos diisi daripada rekod premis. Rekod dihantar terus untuk semakan Penyelia zon.</p>
                                </div>

                                <div class="form-isisa">
                                    <!-- Bahagian 1: Premis dan Berat -->
                                    <h4 class="small fw-semibold text-uppercase text-muted mb-3">Premis dan Berat</h4>
                                    <div class="row g-3 mb-4">
                                        <div class="col-12 col-md-4">
                                            <label for="collectionRefNo" class="form-label">ID Rekod</label>
                                            <input type="text" class="form-control" id="collectionRefNo" value="<?= e($view['refPreview']) ?>" readonly aria-describedby="collectionRefNoHelp">
                                            <div id="collectionRefNoHelp" class="form-text">Dijana oleh sistem semasa disimpan.</div>
                                        </div>
                                        <div class="col-12 col-md-8">
                                            <label for="collectionPremise" class="form-label">Premis</label>
                                            <select class="form-select" id="collectionPremise" name="premis" required>
                                                <option value="">Pilih premis</option>
                                                <?php foreach ($view['premises'] as $ref => $p): ?>
                                                    <option value="<?= e($ref) ?>" <?= $val('premis') === $ref ? 'selected' : '' ?>><?= e($p['name']) ?> · <?= e($p['section']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="invalid-feedback">Sila pilih premis.</div>
                                        </div>

                                        <div class="col-12 col-md-4">
                                            <label for="collectionWeight" class="form-label">Berat Sisa Makanan</label>
                                            <div class="input-group has-validation">
                                                <input type="number" class="form-control" id="collectionWeight" name="berat" value="<?= e($val('berat')) ?>" min="0.01" max="<?= FW_COLLECTION_MAX_KG ?>" step="0.01" inputmode="decimal" placeholder="0.00" required aria-describedby="collectionWeightHelp">
                                                <span class="input-group-text">kg</span>
                                                <div class="invalid-feedback">Sila masukkan berat antara 0.01 dan <?= number_format(FW_COLLECTION_MAX_KG) ?> kg.</div>
                                            </div>
                                            <div id="collectionWeightHelp" class="form-text">Berat bersih, tanpa tong.</div>
                                        </div>
                                        <div class="col-12 col-md-8">
                                            <div class="form-label" id="collectionMethodLabel">Cara Berat Diperoleh</div>
                                            <div class="isisa-choice-row" style="--cols: 2" role="radiogroup" aria-labelledby="collectionMethodLabel">
                                                <?php foreach ($view['methods'] as $code => $label): ?>
                                                    <label class="isisa-radio is-tile" for="collectionMethod<?= e($code) ?>">
                                                        <input type="radio" name="cara_berat" id="collectionMethod<?= e($code) ?>" value="<?= e($code) ?>" <?= $val('cara_berat', 'WEIGHED') === $code ? 'checked' : '' ?> required>
                                                        <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                        <span class="isisa-check-label"><?= e($label) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Bahagian 2: Butiran Lain -->
                                    <h4 class="small fw-semibold text-uppercase text-muted mb-3">Butiran Lain</h4>
                                    <div class="row g-3 mb-4">
                                        <div class="col-12 col-md-4">
                                            <label for="collectionDate" class="form-label">Tarikh Kutipan</label>
                                            <input type="date" class="form-control" id="collectionDate" name="tarikh_kutipan" value="<?= e($val('tarikh_kutipan', $view['today'])) ?>" max="<?= e($view['today']) ?>" required>
                                            <div class="invalid-feedback">Sila pilih tarikh kutipan (bukan tarikh akan datang).</div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="collectionContractor" class="form-label">Kontraktor</label>
                                            <input type="text" class="form-control" id="collectionContractor" value="<?= e($oldPremise['contractor_name'] ?? '') ?>" placeholder="Ikut premis" readonly aria-describedby="collectionContractorHelp">
                                            <div id="collectionContractorHelp" class="form-text">Kontraktor premis ini.</div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="collectionVehicle" class="form-label">Kenderaan</label>
                                            <select class="form-select" id="collectionVehicle" name="kenderaan" required>
                                                <option value="">Pilih kenderaan</option>
                                                <?php foreach ($view['vehicles'] as $no => $v): ?>
                                                    <option value="<?= e($no) ?>" data-contractor="<?= e($v['contractor']) ?>" <?= $val('kenderaan') === $no ? 'selected' : '' ?>><?= e($no) ?> · <?= e($v['type']) ?> · <?= e(number_format($v['capacity_kg'])) ?> kg</option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="invalid-feedback">Sila pilih kenderaan.</div>
                                        </div>

                                        <div class="col-12 col-md-8">
                                            <label for="collectionCentre" class="form-label">Dihantar ke Pusat Kompos</label>
                                            <select class="form-select" id="collectionCentre" name="pusat_kompos" required aria-describedby="collectionCentreHelp">
                                                <option value="">Pilih pusat kompos</option>
                                                <?php foreach ($view['centres'] as $code => $label): ?>
                                                    <option value="<?= e($code) ?>" <?= $val('pusat_kompos') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div id="collectionCentreHelp" class="form-text">Diisi daripada premis; boleh diubah.</div>
                                            <div class="invalid-feedback">Sila pilih pusat kompos.</div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="collectionBins" class="form-label">Bilangan Tong (Pilihan)</label>
                                            <input type="number" class="form-control" id="collectionBins" name="bilangan_tong" value="<?= e($val('bilangan_tong')) ?>" min="0" max="200" step="1" inputmode="numeric">
                                            <div class="invalid-feedback">Nombor bulat antara 0 dan 200.</div>
                                        </div>

                                        <div class="col-12">
                                            <label for="collectionNote" class="form-label">Catatan</label>
                                            <textarea class="form-control" id="collectionNote" name="catatan" rows="3" maxlength="1000" aria-describedby="collectionNoteHelp"><?= e($val('catatan')) ?></textarea>
                                            <div id="collectionNoteHelp" class="form-text">Wajib jika berat luar biasa bagi premis ini.</div>
                                            <div class="invalid-feedback">Berat luar biasa: nyatakan sebab, atau betulkan berat.</div>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                                        <a href="<?= e(routeUrl('waste-food-collection')) ?>" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali ke Senarai</span></a>
                                        <button type="reset" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar</span></button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Semakan Berat: dikemas kini oleh modules/fw-collection-form.js semasa borang diisi -->
                    <div class="col-12 col-lg-4">
                        <aside class="isisa-card p-3 p-md-4 animate-in delay-2" aria-labelledby="collectionCheckTitle">
                            <h3 class="h6 fw-semibold mb-1" id="collectionCheckTitle">Semakan Berat</h3>
                            <p class="text-muted small mb-3">Dibandingkan dengan kutipan premis yang telah disahkan.</p>
                            <div id="collectionCheck" aria-live="polite">
                                <p class="small text-muted mb-0">Pilih premis untuk melihat median kutipannya.</p>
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
            <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
