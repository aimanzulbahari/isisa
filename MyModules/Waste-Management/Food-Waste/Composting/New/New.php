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
$tickSvg = '<svg viewBox="0 0 24 24"><path d="M5.5 12.5l4.2 4.2L18.5 8"/></svg>';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Rekod Pengkomposan | Sisa Makanan</title>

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
                    <!-- Borang Rekod Pengkomposan (URS C4). Semakan pelayan dalam NewController.php; semakan pelayar dalam modules/fw-forms.js dan fw-composting-form.js -->
                    <div class="col-12 col-lg-8">
                        <form id="fwCompostingForm" method="post" action="<?= e(routeUrl('waste-food-composting-new')) ?>" novalidate data-fw-validate>
                            <?= csrfField() ?>
                            <div class="isisa-card p-3 p-md-4 animate-in delay-1">
                                <div class="mb-3">
                                    <h3 class="h6 fw-semibold mb-1">Rekod Pengkomposan</h3>
                                    <p class="text-muted small mb-0">Pilih penerimaan yang dimasukkan ke mesin. Berat sisa dimasukkan dikira daripada rekod penerimaan dan tidak diisi semula. Kompos yang siap terus ditambah ke stok pusat. Rekod ini tidak melalui semakan penyelia.</p>
                                </div>

                                <div class="form-isisa">
                                    <!-- Bahagian 1: Sisa masuk -->
                                    <h4 class="small fw-semibold text-uppercase text-muted mb-3">Sisa Masuk</h4>
                                    <div class="row g-3 mb-4">
                                        <div class="col-12 col-md-6">
                                            <label for="compostingCentre" class="form-label">Pusat Kompos</label>
                                            <select class="form-select" id="compostingCentre" name="pusat_kompos" required>
                                                <option value="">Pilih pusat kompos</option>
                                                <?php foreach ($view['centres'] as $code => $label): ?>
                                                    <option value="<?= e($code) ?>" <?= $val('pusat_kompos') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="invalid-feedback">Sila pilih pusat kompos.</div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="compostingMachine" class="form-label">Mesin</label>
                                            <!-- Semua mesin mengikut pusat; modules/fw-composting-form.js menapis mengikut pusat dipilih -->
                                            <select class="form-select" id="compostingMachine" name="mesin" required aria-describedby="compostingMachineHelp">
                                                <option value="">Pilih mesin</option>
                                                <?php foreach ($view['machines'] as $centre => $codes): ?>
                                                    <optgroup label="<?= e($view['centres'][$centre] ?? $centre) ?>">
                                                        <?php foreach ($codes as $code): ?>
                                                            <option value="<?= e($code) ?>" <?= $val('mesin') === $code ? 'selected' : '' ?>>Mesin <?= e($code) ?></option>
                                                        <?php endforeach; ?>
                                                    </optgroup>
                                                <?php endforeach; ?>
                                            </select>
                                            <div id="compostingMachineHelp" class="form-text">Daripada senarai mesin di pusat ini.</div>
                                            <div class="invalid-feedback">Sila pilih mesin di pusat ini.</div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="compostingStart" class="form-label">Tarikh Mula</label>
                                            <input type="date" class="form-control" id="compostingStart" name="tarikh_mula" value="<?= e($val('tarikh_mula', $view['today'])) ?>" max="<?= e($view['today']) ?>" required aria-describedby="compostingStartHelp">
                                            <div id="compostingStartHelp" class="form-text">Tarikh sisa dimasukkan ke mesin.</div>
                                            <div class="invalid-feedback" id="compostingStartFeedback">Sila pilih tarikh (bukan tarikh akan datang).</div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="compostingRefNo" class="form-label">ID Rekod</label>
                                            <input type="text" class="form-control" id="compostingRefNo" value="<?= e($view['refPreview']) ?>" readonly aria-describedby="compostingRefNoHelp">
                                            <div id="compostingRefNoHelp" class="form-text">Dijana oleh sistem semasa disimpan.</div>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-label" id="compostingReceiptLabel">Penerimaan yang Dimasukkan</div>
                                            <?php if ($view['waiting'] === []): ?>
                                                <p class="small text-muted mb-0">Tiada penerimaan yang menunggu untuk dimasukkan ke mesin.</p>
                                            <?php endif; ?>
                                            <!-- Satu kumpulan bagi setiap pusat; modules/fw-composting-form.js hanya memaparkan pusat yang dipilih -->
                                            <?php foreach ($view['waiting'] as $centre => $list): ?>
                                                <div class="mb-3" data-receipt-group="<?= e($centre) ?>">
                                                    <div class="small fw-semibold mb-2" data-group-title><?= e($view['centres'][$centre] ?? $centre) ?></div>
                                                    <div class="isisa-choice-row" style="--cols: 2" role="group" aria-labelledby="compostingReceiptLabel">
                                                        <?php foreach ($list as $r): ?>
                                                            <label class="isisa-check is-tile" for="receipt<?= e($r['reference_no']) ?>">
                                                                <input type="checkbox" name="penerimaan[]" id="receipt<?= e($r['reference_no']) ?>" value="<?= e($r['reference_no']) ?>" <?= in_array($r['reference_no'], $chosen, true) ? 'checked' : '' ?>>
                                                                <span class="isisa-check-box" aria-hidden="true"><?= $tickSvg ?></span>
                                                                <span class="isisa-check-label">
                                                                    <span class="d-block fw-semibold"><?= e($r['reference_no']) ?> · <?= e(number_format($r['net_kg'], 2)) ?> kg bersih</span>
                                                                    <span class="d-block small text-muted"><?= e(date('d M Y', strtotime($r['date']))) ?> · <?= e($r['contractor_name']) ?></span>
                                                                </span>
                                                            </label>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                            <p class="small text-muted mb-0 d-none" id="compostingNoReceipt">Tiada penerimaan menunggu di pusat ini. Rekod penerimaan dahulu.</p>
                                            <div class="form-text">Penerimaan di pusat ini yang belum dimasukkan ke mana-mana mesin. Satu penerimaan hanya boleh dimasukkan sekali.</div>
                                            <div class="invalid-feedback" id="compostingReceiptFeedback">Pilih sekurang-kurangnya satu penerimaan.</div>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <label for="compostingInput" class="form-label">Sisa Makanan Dimasukkan</label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" id="compostingInput" value="<?= $view['inputKg'] > 0 ? e(number_format($view['inputKg'], 2, '.', '')) : '' ?>" readonly aria-describedby="compostingInputHelp">
                                                <span class="input-group-text">kg</span>
                                            </div>
                                            <div id="compostingInputHelp" class="form-text">Jumlah berat bersih penerimaan yang dipilih; tidak boleh diubah.</div>
                                        </div>
                                    </div>

                                    <!-- Bahagian 2: Kompos keluar -->
                                    <h4 class="small fw-semibold text-uppercase text-muted mb-3">Kompos Keluar</h4>
                                    <div class="row g-3 mb-4">
                                        <div class="col-12 col-md-6">
                                            <label for="compostingOutput" class="form-label">Berat Kompos Keluar (Pilihan)</label>
                                            <div class="input-group has-validation">
                                                <input type="number" class="form-control" id="compostingOutput" name="berat_keluar" value="<?= e($val('berat_keluar')) ?>" min="0" max="<?= FW_COMPOSTING_MAX_KG ?>" step="0.01" inputmode="decimal" placeholder="0.00" aria-describedby="compostingOutputHelp">
                                                <span class="input-group-text">kg</span>
                                                <div class="invalid-feedback">Tidak boleh melebihi sisa dimasukkan.</div>
                                            </div>
                                            <div id="compostingOutputHelp" class="form-text">Kosongkan jika masih dalam mesin (kira-kira 24 jam). Boleh direkod kemudian.</div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="compostingEnd" class="form-label">Tarikh Siap</label>
                                            <input type="date" class="form-control" id="compostingEnd" name="tarikh_siap" value="<?= e($val('tarikh_siap')) ?>" max="<?= e($view['today']) ?>" aria-describedby="compostingEndHelp">
                                            <div id="compostingEndHelp" class="form-text">Wajib jika berat kompos keluar diisi.</div>
                                            <div class="invalid-feedback" id="compostingEndFeedback">Sila pilih tarikh siap.</div>
                                        </div>
                                        <div class="col-12">
                                            <label for="compostingNote" class="form-label">Catatan (Pilihan)</label>
                                            <textarea class="form-control" id="compostingNote" name="catatan" rows="3" maxlength="1000" aria-describedby="compostingNoteHelp"><?= e($val('catatan')) ?></textarea>
                                            <div id="compostingNoteHelp" class="form-text">Contohnya sebab kadar hasil jauh daripada biasa, atau masalah mesin.</div>
                                        </div>
                                    </div>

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
                            <h3 class="h6 fw-semibold mb-1" id="compostingYieldTitle">Kadar Hasil</h3>
                            <p class="text-muted small mb-3">Berat kompos keluar berbanding sisa dimasukkan.</p>
                            <div id="compostingYield" aria-live="polite">
                                <p class="small text-muted mb-0">Pilih penerimaan dan isi berat kompos keluar.</p>
                            </div>
                            <p class="small text-muted mt-3 mb-0">Nota rujukan: purata 2.5 kg sisa makanan menghasilkan 0.8 kg kompos (kira-kira 32%), kerana air hilang semasa proses. Julat <?= FwCompostingSampleData::YIELD_MIN ?>–<?= FwCompostingSampleData::YIELD_MAX ?>% ialah peringatan, bukan ralat.</p>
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
            <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
