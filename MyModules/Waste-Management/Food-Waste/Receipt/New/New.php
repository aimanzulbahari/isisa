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
$view = handleFwReceiptNew();
$old  = $view['old'];

// What the user typed before (only after a refused save, or from ?pusat=&kontraktor=&tarikh=)
$val     = static fn(string $key, string $default = ''): string => is_string($old[$key] ?? null) ? $old[$key] : $default;
$reasons = is_array($old['sebab'] ?? null) ? $old['sebab'] : [];
$tickSvg = '<svg viewBox="0 0 24 24"><path d="M5.5 12.5l4.2 4.2L18.5 8"/></svg>';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Rekod Penerimaan | Sisa Makanan</title>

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
                    <!-- Borang Rekod Penerimaan (URS C3). Semakan pelayan dalam NewController.php; semakan pelayar dalam modules/fw-forms.js dan fw-receipt-form.js -->
                    <div class="col-12 col-lg-8">
                        <form id="fwReceiptForm" method="post" action="<?= e(routeUrl('waste-food-receipt-new')) ?>" novalidate data-fw-validate>
                            <?= csrfField() ?>
                            <div class="isisa-card p-3 p-md-4 animate-in delay-1">
                                <div class="mb-3">
                                    <h3 class="h6 fw-semibold mb-1">Rekod Penerimaan di Pusat Kompos</h3>
                                    <p class="text-muted small mb-0">Satu rekod bagi setiap kontraktor yang menghantar. Berat diterima dibandingkan dengan kutipan kontraktor itu ke pusat ini pada tarikh yang sama. Kontraktor memberi pengakuan selepas rekod dihantar.</p>
                                </div>

                                <div class="form-isisa">
                                    <!-- Bahagian 1: Penghantaran -->
                                    <h4 class="small fw-semibold text-uppercase text-muted mb-3">Penghantaran</h4>
                                    <div class="row g-3 mb-4">
                                        <div class="col-12 col-md-6">
                                            <label for="receiptCentre" class="form-label">Pusat Kompos</label>
                                            <select class="form-select" id="receiptCentre" name="pusat_kompos" required>
                                                <option value="">Pilih pusat kompos</option>
                                                <?php foreach ($view['centres'] as $code => $label): ?>
                                                    <option value="<?= e($code) ?>" <?= $val('pusat_kompos') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="invalid-feedback">Sila pilih pusat kompos.</div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="receiptDate" class="form-label">Tarikh Diterima</label>
                                            <input type="date" class="form-control" id="receiptDate" name="tarikh_terima" value="<?= e($val('tarikh_terima', $view['today'])) ?>" max="<?= e($view['today']) ?>" required aria-describedby="receiptDateHelp">
                                            <div id="receiptDateHelp" class="form-text">Tarikh sahaja; masa tidak direkod.</div>
                                            <div class="invalid-feedback">Sila pilih tarikh (bukan tarikh akan datang).</div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="receiptContractor" class="form-label">Kontraktor Penghantar</label>
                                            <select class="form-select" id="receiptContractor" name="kontraktor" required aria-describedby="receiptContractorHelp">
                                                <option value="">Pilih kontraktor</option>
                                                <?php foreach ($view['contractors'] as $code => $label): ?>
                                                    <option value="<?= e($code) ?>" <?= $val('kontraktor') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div id="receiptContractorHelp" class="form-text">Satu pusat boleh menerima daripada lebih satu kontraktor.</div>
                                            <div class="invalid-feedback" id="receiptContractorFeedback">Sila pilih kontraktor.</div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="receiptStaff" class="form-label">Diterima Oleh</label>
                                            <select class="form-select" id="receiptStaff" name="diterima_oleh" required aria-describedby="receiptStaffHelp">
                                                <option value="">Pilih petugas</option>
                                                <?php foreach ($view['staff'] as $code => $label): ?>
                                                    <option value="<?= e($code) ?>" <?= $val('diterima_oleh') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div id="receiptStaffHelp" class="form-text">Senarai petugas lapangan diurus oleh pentadbir.</div>
                                            <div class="invalid-feedback">Sila pilih petugas.</div>
                                        </div>
                                    </div>

                                    <!-- Bahagian 2: Berat -->
                                    <h4 class="small fw-semibold text-uppercase text-muted mb-3">Berat</h4>
                                    <div class="row g-3 mb-4">
                                        <div class="col-12 col-md-4">
                                            <label for="receiptRefNo" class="form-label">ID Rekod</label>
                                            <input type="text" class="form-control" id="receiptRefNo" value="<?= e($view['refPreview']) ?>" readonly aria-describedby="receiptRefNoHelp">
                                            <div id="receiptRefNoHelp" class="form-text">Dijana oleh sistem semasa disimpan.</div>
                                        </div>
                                        <div class="col-12 col-md-8">
                                            <label for="receiptTicket" class="form-label">No. Tiket Timbang (Pilihan)</label>
                                            <input type="text" class="form-control" id="receiptTicket" name="no_tiket" value="<?= e($val('no_tiket')) ?>" maxlength="50" placeholder="Contoh: TT-261116-0101" aria-describedby="receiptTicketHelp">
                                            <div id="receiptTicketHelp" class="form-text">Daripada slip timbang di pusat. Tiket yang sudah digunakan di pusat ini ditolak.</div>
                                            <div class="invalid-feedback" id="receiptTicketFeedback">No. tiket timbang ini sudah digunakan.</div>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <label for="receiptReceived" class="form-label">Berat Diterima</label>
                                            <div class="input-group has-validation">
                                                <input type="number" class="form-control" id="receiptReceived" name="berat_terima" value="<?= e($val('berat_terima')) ?>" min="0.01" max="<?= FW_RECEIPT_MAX_KG ?>" step="0.01" inputmode="decimal" placeholder="0.00" required aria-describedby="receiptReceivedHelp">
                                                <span class="input-group-text">kg</span>
                                                <div class="invalid-feedback">Sila masukkan berat diterima antara 0.01 dan <?= number_format(FW_RECEIPT_MAX_KG) ?> kg.</div>
                                            </div>
                                            <div id="receiptReceivedHelp" class="form-text">Ditimbang di pusat.</div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="receiptRejected" class="form-label">Berat Ditolak (Pilihan)</label>
                                            <div class="input-group has-validation">
                                                <input type="number" class="form-control" id="receiptRejected" name="berat_tolak" value="<?= e($val('berat_tolak')) ?>" min="0" max="<?= FW_RECEIPT_MAX_KG ?>" step="0.01" inputmode="decimal" placeholder="0.00">
                                                <span class="input-group-text">kg</span>
                                                <div class="invalid-feedback">Tidak boleh melebihi berat diterima.</div>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-label" id="receiptReasonLabel">Sebab Ditolak</div>
                                            <div class="isisa-choice-row" style="--cols: 3" role="group" aria-labelledby="receiptReasonLabel">
                                                <?php foreach ($view['reasons'] as $code => $label): ?>
                                                    <label class="isisa-check is-tile" for="receiptReason<?= e($code) ?>">
                                                        <input type="checkbox" name="sebab[]" id="receiptReason<?= e($code) ?>" value="<?= e($code) ?>" <?= in_array($code, $reasons, true) ? 'checked' : '' ?> <?= $code === 'OTHERS' ? 'data-other-target="receiptReasonOtherWrap"' : '' ?>>
                                                        <span class="isisa-check-box" aria-hidden="true"><?= $tickSvg ?></span>
                                                        <span class="isisa-check-label"><?= e($label) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="form-text">Wajib jika ada berat ditolak. Boleh pilih lebih daripada satu.</div>
                                            <div class="invalid-feedback" id="receiptReasonFeedback">Pilih sekurang-kurangnya satu sebab ditolak.</div>
                                        </div>
                                        <!-- "Lain-lain": dipaparkan oleh modules/other-option.js -->
                                        <div class="col-12 d-none" id="receiptReasonOtherWrap">
                                            <label for="receiptReasonOther" class="form-label">Sebab Lain (Sila Nyatakan)</label>
                                            <input type="text" class="form-control" id="receiptReasonOther" name="sebab_lain" value="<?= e($val('sebab_lain')) ?>" maxlength="255" required disabled>
                                            <div class="invalid-feedback">Sila nyatakan sebab lain.</div>
                                        </div>

                                        <div class="col-12">
                                            <label for="receiptExplanation" class="form-label">Penjelasan Perbezaan</label>
                                            <textarea class="form-control" id="receiptExplanation" name="penjelasan" rows="3" maxlength="1000" aria-describedby="receiptExplanationHelp"><?= e($val('penjelasan')) ?></textarea>
                                            <div id="receiptExplanationHelp" class="form-text">Wajib jika berat diterima berbeza lebih daripada <?= FwReceiptSampleData::DIFF_PCT ?>% daripada kutipan kontraktor ini, atau tiada kutipan untuk dipadankan.</div>
                                            <div class="invalid-feedback">Penjelasan wajib bagi perbezaan ini.</div>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                                        <a href="<?= e(routeUrl('waste-food-receipt')) ?>" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali ke Senarai</span></a>
                                        <button type="reset" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar</span></button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Padanan dengan Kutipan: dikemas kini oleh modules/fw-receipt-form.js -->
                    <div class="col-12 col-lg-4">
                        <aside class="isisa-card p-3 p-md-4 animate-in delay-2" aria-labelledby="receiptMatchTitle">
                            <h3 class="h6 fw-semibold mb-1" id="receiptMatchTitle">Padanan dengan Kutipan</h3>
                            <p class="text-muted small mb-3">Kutipan kontraktor ini ke pusat ini pada tarikh yang sama.</p>
                            <div id="receiptMatch" aria-live="polite">
                                <p class="small text-muted mb-0">Pilih pusat, tarikh dan kontraktor.</p>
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

    <!-- Data rujukan: kutipan mengikut tarikh|pusat|kontraktor, penerimaan dan tiket sedia ada -->
    <script type="application/json" id="fwReceiptData"><?= json_encode($view['refData'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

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
