<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Logik halaman (lihat FormController.php)
require_once __DIR__ . '/FormController.php';
$view   = handleKsOutputForm();
$r      = $view['record'];
$errors = $view['errors'];
$id     = $view['id'];
$fixed  = $view['actor']['key'] === 'PENGUSAHA';

$ksTitle = $id ? 'Sunting ' . ($r['no_rujukan'] ?? 'Jualan') : 'Rekod Jualan Baharu';
$ksBannerPost = routeUrl('waste-recycling-output-form', $id ? ['id' => $id] : []);
require dirname(__DIR__, 2) . '/Shared/LayoutStart.php';
?>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger small d-flex align-items-start gap-2 mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        <span><strong>Borang belum lengkap.</strong> Sila semak medan bertanda merah.<?= isset($errors['umum']) ? ' ' . e($errors['umum']) : '' ?></span>
                    </div>
                <?php endif; ?>
                <?php if (($r['status'] ?? '') === 'Perlu Pembetulan'): ?>
                    <div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
                        <i class="bi bi-arrow-return-left" aria-hidden="true"></i>
                        <span><strong>Dikembalikan untuk pembetulan<?= !empty($r['ulasan_semakan']) ? ':' : '.' ?></strong> <?= e($r['ulasan_semakan'] ?? '') ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(routeUrl('waste-recycling-output-form', $id ? ['id' => $id] : [])) ?>" novalidate class="form-isisa" data-ks-stock="<?= e(json_encode($view['stock'])) ?>">
                    <?= csrfField() ?>
                    <div class="row g-3 g-lg-4">
                        <div class="col-12 col-xl-8">
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="ksSaleTitle">
                                <h3 class="h6 fw-semibold mb-1" id="ksSaleTitle">Maklumat Jualan</h3>
                                <p class="text-muted small mb-3">Jualan kepada MBSA dibayar sebagai satu bil. Masukkan jumlah RM bil, bukan harga sekilogram.</p>
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label for="ksDate" class="form-label">Tarikh Jualan <span class="text-danger">*</span></label>
                                        <input type="date" id="ksDate" name="tarikh" value="<?= e($r['tarikh']) ?>" max="<?= e(date('Y-m-d')) ?>" class="form-control<?= ksInvalid($errors, 'tarikh') ?>" required>
                                        <?= ksError($errors, 'tarikh') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksDoc" class="form-label">No. Bil / Invois</label>
                                        <input type="text" id="ksDoc" name="no_dokumen" value="<?= e($r['no_dokumen']) ?>" maxlength="50" class="form-control">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksPusat" class="form-label">Pusat <span class="text-danger">*</span></label>
                                        <select id="ksPusat" name="pusat_id" class="form-select<?= ksInvalid($errors, 'pusat_id') ?>" required><?= ksOptions($view['pusat'], $r['pusat_id']) ?></select>
                                        <?= ksError($errors, 'pusat_id') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksBahan" class="form-label">Jenis Bahan <span class="text-danger">*</span></label>
                                        <select id="ksBahan" name="bahan_id" class="form-select<?= ksInvalid($errors, 'bahan_id') ?>" required><?= ksOptions($view['bahan'], $r['bahan_id']) ?></select>
                                        <?= ksError($errors, 'bahan_id') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksKg" class="form-label">Berat Dijual (kg) <span class="text-danger">*</span></label>
                                        <input type="number" id="ksKg" name="berat_kg" value="<?= e($r['berat_kg']) ?>" min="0.1" step="0.1" inputmode="decimal" class="form-control text-end tabular-nums<?= ksInvalid($errors, 'berat_kg') ?>" required aria-describedby="ksStockOut">
                                        <?= ksError($errors, 'berat_kg') ?>
                                        <div id="ksStockOut" class="form-text" data-ks-stock-out aria-live="polite"></div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksRm" class="form-label">Jumlah Nilai Jualan (RM) <span class="text-danger">*</span></label>
                                        <input type="number" id="ksRm" name="jumlah_rm" value="<?= e($r['jumlah_rm']) ?>" min="0" step="0.01" inputmode="decimal" class="form-control text-end tabular-nums<?= ksInvalid($errors, 'jumlah_rm') ?>" required>
                                        <?= ksError($errors, 'jumlah_rm') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksPengusaha" class="form-label">Pengusaha <?= $fixed ? '' : '<span class="text-muted small">(pilihan)</span>' ?></label>
                                        <select id="ksPengusaha" name="pengusaha_id" class="form-select<?= ksInvalid($errors, 'pengusaha_id') ?>" <?= $fixed ? 'disabled' : '' ?>><?= ksOptions($view['pengusaha'], $r['pengusaha_id'], $fixed ? '' : '— Tiada (direkod oleh JKAKS) —') ?></select>
                                        <?= ksError($errors, 'pengusaha_id') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <span class="form-label d-block">Penandaan Data</span>
                                        <div class="d-flex flex-wrap gap-3">
                                            <?php foreach (['Sebenar' => 'Sebenar', 'Anggaran' => 'Anggaran'] as $value => $label): ?>
                                                <label class="form-check d-inline-flex align-items-center gap-2 mb-0">
                                                    <input type="radio" class="form-check-input mt-0" name="jenis_data" value="<?= e($value) ?>" <?= ($r['jenis_data'] ?? 'Sebenar') === $value ? 'checked' : '' ?>>
                                                    <span><?= e($label) ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php if ($view['needConfirm']): ?>
                                        <div class="col-12">
                                            <label class="form-check d-inline-flex align-items-start gap-2 mb-0">
                                                <input type="checkbox" class="form-check-input mt-1" name="sahkan_baki" value="1">
                                                <span>Saya sahkan berat ini betul walaupun melebihi baki yang direkod (cth. penerimaan belum dimasukkan).</span>
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                    <div class="col-12">
                                        <label for="ksNote" class="form-label">Catatan</label>
                                        <textarea id="ksNote" name="catatan" rows="3" maxlength="1000" class="form-control"><?= e($r['catatan']) ?></textarea>
                                    </div>
                                </div>
                            </section>
                        </div>
                        <div class="col-12 col-xl-4">
                            <section class="isisa-card p-3 p-md-4">
                                <div class="d-flex flex-column gap-2">
                                    <button type="submit" name="hantar" value="1" class="btn btn-primary toolbar-ctl justify-content-center"
                                        data-ks-confirm="Rekod akan dihantar kepada JKAKS untuk pengesahan." data-ks-confirm-title="Hantar rekod?"><i class="bi bi-send" aria-hidden="true"></i><span>Simpan &amp; Hantar</span></button>
                                    <button type="submit" name="draf" value="1" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan Draf</span></button>
                                    <a href="<?= e($id ? routeUrl('waste-recycling-output-view', ['id' => $id]) : routeUrl('waste-recycling-output')) ?>" class="btn toolbar-ctl justify-content-center">Batal</a>
                                </div>
                            </section>
                        </div>
                    </div>
                </form>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__, 2) . '/Shared/LayoutEnd.php';
