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
$view = handleFwStockNew();
$old  = $view['old'];

// What the user typed before (only after a refused save, or from ?pusat=)
$val  = static fn(string $key, string $default = ''): string => is_string($old[$key] ?? null) ? $old[$key] : $default;
$type = $val('jenis', 'FREE_DISTRIBUTION');
$type = array_key_exists($type, $view['types']) ? $type : 'FREE_DISTRIBUTION';
$note = $view['notes'][$type];

// Which parts of the form apply to the chosen type (modules/fw-stock-form.js keeps this in step)
$shows = static fn(string $types): bool => in_array($type, explode(' ', $types), true);
$part  = static fn(string $types): string => 'data-show-for="' . e($types) . '"' . ($shows($types) ? '' : ' hidden');
$off   = static fn(string $types): string => $shows($types) ? '' : 'disabled';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Rekod Jualan / Agihan | Sisa Makanan</title>

    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <div class="row g-3 g-lg-4">
                    <!-- Borang Rekod Jualan / Agihan (URS C5). Semakan pelayan dalam NewController.php; semakan pelayar dalam modules/fw-forms.js dan fw-stock-form.js -->
                    <div class="col-12 col-lg-8">
                        <form id="fwStockForm" method="post" action="<?= e(routeUrl('waste-food-stock-new')) ?>" novalidate data-fw-validate>
                            <?= csrfField() ?>
                            <div class="isisa-card p-3 p-md-4 animate-in delay-1">
                                <div class="mb-3">
                                    <h3 class="h6 fw-semibold mb-1">Rekod Jualan / Agihan</h3>
                                    <p class="text-muted small mb-0">Rekod setiap kali kompos keluar dari stok, mengikut berat. Kompos yang siap daripada Rekod Pengkomposan sudah ditambah ke stok secara automatik. Rekod ini tidak melalui semakan penyelia.</p>
                                </div>

                                <div class="form-isisa">
                                    <!-- Bahagian 1: Pergerakan -->
                                    <h4 class="small fw-semibold text-uppercase text-muted mb-3">Pergerakan</h4>
                                    <div class="row g-3 mb-4">
                                        <div class="col-12 col-md-6">
                                            <label for="stockCentre" class="form-label">Pusat Kompos</label>
                                            <select class="form-select" id="stockCentre" name="pusat_kompos" required>
                                                <option value="">Pilih pusat kompos</option>
                                                <?php foreach ($view['centres'] as $code => $label): ?>
                                                    <option value="<?= e($code) ?>" <?= $val('pusat_kompos') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="invalid-feedback">Sila pilih pusat kompos.</div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="stockRefNo" class="form-label">ID Rekod</label>
                                            <input type="text" class="form-control" id="stockRefNo" value="<?= e($view['refPreview']) ?>" readonly aria-describedby="stockRefNoHelp">
                                            <div id="stockRefNoHelp" class="form-text">Dijana oleh sistem semasa disimpan.</div>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-label" id="stockTypeLabel">Jenis Pergerakan</div>
                                            <div class="isisa-choice-row" style="--cols: 4" role="radiogroup" aria-labelledby="stockTypeLabel">
                                                <?php foreach ($view['types'] as $code => $label): ?>
                                                    <label class="isisa-radio is-tile" for="stockType<?= e($code) ?>">
                                                        <input type="radio" name="jenis" id="stockType<?= e($code) ?>" value="<?= e($code) ?>" <?= $type === $code ? 'checked' : '' ?> required>
                                                        <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                        <span class="isisa-check-label"><?= e($label) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="invalid-feedback" data-group-feedback="jenis">Sila pilih jenis pergerakan.</div>
                                            <div class="form-text">Pelarasan stok hanya untuk membetulkan baki apabila stok sebenar berbeza, contohnya kompos tumpah, rosak atau susut.</div>
                                        </div>

                                        <!-- Pelarasan sahaja -->
                                        <div class="col-12" <?= $part('ADJUSTMENT') ?>>
                                            <div class="form-label" id="stockDirectionLabel">Arah Pelarasan</div>
                                            <div class="isisa-choice-row" style="--cols: 2" role="radiogroup" aria-labelledby="stockDirectionLabel">
                                                <?php foreach ($view['directions'] as $code => $label): ?>
                                                    <label class="isisa-radio is-tile" for="stockDirection<?= e($code) ?>">
                                                        <input type="radio" name="arah" id="stockDirection<?= e($code) ?>" value="<?= e($code) ?>" <?= $val('arah', 'OUT') === $code ? 'checked' : '' ?> required <?= $off('ADJUSTMENT') ?>>
                                                        <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                        <span class="isisa-check-label"><?= e($label) ?> <span class="text-muted">(stok <?= $code === 'IN' ? 'ditambah' : 'dikurangkan' ?>)</span></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="invalid-feedback" data-group-feedback="arah">Sila pilih arah pelarasan.</div>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <label for="stockWeight" class="form-label">Berat</label>
                                            <div class="input-group has-validation">
                                                <input type="number" class="form-control" id="stockWeight" name="berat" value="<?= e($val('berat')) ?>" min="0.01" max="<?= FW_STOCK_MAX_KG ?>" step="0.01" inputmode="decimal" placeholder="0.00" required aria-describedby="stockWeightHelp">
                                                <span class="input-group-text">kg</span>
                                                <div class="invalid-feedback" id="stockWeightFeedback">Sila masukkan berat antara 0.01 dan <?= number_format(FW_STOCK_MAX_KG) ?> kg.</div>
                                            </div>
                                            <div id="stockWeightHelp" class="form-text">Tidak boleh melebihi baki stok pusat.</div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="stockDate" class="form-label">Tarikh</label>
                                            <input type="date" class="form-control" id="stockDate" name="tarikh" value="<?= e($val('tarikh', $view['today'])) ?>" max="<?= e($view['today']) ?>" required>
                                            <div class="invalid-feedback">Sila pilih tarikh (bukan tarikh akan datang).</div>
                                        </div>
                                    </div>

                                    <!-- Bahagian 2: Penerima (bukan bagi pelarasan) -->
                                    <div <?= $part('SALE FREE_DISTRIBUTION INTERNAL_USE') ?>>
                                        <h4 class="small fw-semibold text-uppercase text-muted mb-3">Penerima</h4>
                                        <div class="row g-3 mb-4">
                                            <div class="col-12">
                                                <label for="stockRecipient" class="form-label">Nama / Syarikat Penerima</label>
                                                <input type="text" class="form-control" id="stockRecipient" name="penerima" value="<?= e($val('penerima')) ?>" list="stockRecipientList" maxlength="255" autocomplete="off" required aria-describedby="stockRecipientHelp" <?= $off('SALE FREE_DISTRIBUTION INTERNAL_USE') ?>>
                                                <datalist id="stockRecipientList">
                                                    <?php foreach ($view['recipients'] as $name): ?>
                                                        <option value="<?= e($name) ?>"></option>
                                                    <?php endforeach; ?>
                                                </datalist>
                                                <div id="stockRecipientHelp" class="form-text">Pilih daripada senarai atau taip nama baharu. Contoh: kebun komuniti, MPP, pembeli.</div>
                                                <div class="invalid-feedback">Sila isi nama penerima.</div>
                                            </div>
                                            <!-- Jualan sahaja -->
                                            <div class="col-12 col-md-6" <?= $part('SALE') ?>>
                                                <label for="stockValue" class="form-label">Nilai Jualan</label>
                                                <div class="input-group has-validation">
                                                    <span class="input-group-text">RM</span>
                                                    <input type="number" class="form-control" id="stockValue" name="nilai_jualan" value="<?= e($val('nilai_jualan')) ?>" min="0.01" max="<?= FW_STOCK_MAX_RM ?>" step="0.01" inputmode="decimal" placeholder="0.00" required <?= $off('SALE') ?>>
                                                    <div class="invalid-feedback">Sila masukkan nilai jualan.</div>
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6" <?= $part('SALE') ?>>
                                                <label for="stockReceipt" class="form-label">No. Resit (Pilihan)</label>
                                                <input type="text" class="form-control" id="stockReceipt" name="no_resit" value="<?= e($val('no_resit')) ?>" maxlength="50" autocomplete="off" aria-describedby="stockReceiptHelp" <?= $off('SALE') ?>>
                                                <div id="stockReceiptHelp" class="form-text">Jika ada resit jualan.</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Bahagian 3: Nota acara / sebab pelarasan -->
                                    <div class="row g-3 mb-4">
                                        <div class="col-12">
                                            <label for="stockNote" class="form-label" id="stockNoteLabel"><?= e($note['label']) ?></label>
                                            <textarea class="form-control" id="stockNote" name="nota" rows="2" maxlength="255" aria-describedby="stockNoteHelp" <?= $note['required'] ? 'required' : '' ?>><?= e($val('nota')) ?></textarea>
                                            <div id="stockNoteHelp" class="form-text"><?= e($note['help']) ?></div>
                                            <div class="invalid-feedback" id="stockNoteFeedback"><?= e($note['error']) ?></div>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                                        <a href="<?= e(routeUrl('waste-food-stock')) ?>" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali ke Senarai</span></a>
                                        <button type="reset" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan</span></button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Stok pusat: dikemas kini oleh modules/fw-stock-form.js -->
                    <div class="col-12 col-lg-4">
                        <aside class="isisa-card p-3 p-md-4 animate-in delay-2" aria-labelledby="stockSideTitle">
                            <h3 class="h6 fw-semibold mb-1" id="stockSideTitle">Baki Stok Pusat</h3>
                            <p class="text-muted small mb-3">Mengikut berat, bagi pusat yang dipilih.</p>
                            <div id="stockBalance" aria-live="polite">
                                <p class="small text-muted mb-0">Pilih pusat kompos untuk melihat baki stok.</p>
                            </div>
                            <p class="small text-muted mt-3 mb-0">Baki = kompos siap daripada Rekod Pengkomposan, tolak jualan, agihan dan guna dalaman, campur atau tolak pelarasan. Berat yang melebihi baki tidak boleh disimpan.</p>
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

    <!-- Data rujukan: stok setiap pusat (masuk, keluar, pelarasan, baki) -->
    <script type="application/json" id="fwStockData"><?= json_encode($view['refData'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

    <?= jsLibrary('dashboard') ?>
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <script>
        window.addEventListener('load', function() {
            <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
