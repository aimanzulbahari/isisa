<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Logik halaman (lihat FormController.php): POST menyimpan dan redirect, GET memulangkan data
require_once __DIR__ . '/FormController.php';
$view   = handleKsReceiptForm();
$r      = $view['record'];
$errors = $view['errors'];
$id     = $view['id'];
$fixed  = $view['actor']['key'] === 'PENGUSAHA';

$ksTitle = $id ? 'Sunting ' . ($r['no_rujukan'] ?? 'Penerimaan') : 'Rekod Penerimaan Baharu';
$ksBannerPost = routeUrl('waste-recycling-receipt-form', $id ? ['id' => $id] : []);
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

                <form method="post" enctype="multipart/form-data" action="<?= e(routeUrl('waste-recycling-receipt-form', $id ? ['id' => $id] : [])) ?>" novalidate class="form-isisa">
                    <?= csrfField() ?>

                    <div class="row g-3 g-lg-4">
                        <div class="col-12 col-xl-8 d-flex flex-column gap-3 gap-lg-4">
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="ksInfoTitle">
                                <h3 class="h6 fw-semibold mb-1" id="ksInfoTitle">1. Maklumat Penerimaan</h3>
                                <p class="text-muted small mb-3">Tarikh akhir hantar ialah hari terakhir bulan berikutnya selepas tempoh data. Tarikh dihantar direkod oleh sistem.</p>
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label for="ksFrom" class="form-label">Tempoh Data: Dari <span class="text-danger">*</span></label>
                                        <input type="date" id="ksFrom" name="tarikh" value="<?= e($r['tarikh']) ?>" max="<?= e(date('Y-m-d')) ?>" class="form-control<?= ksInvalid($errors, 'tarikh') ?>" required>
                                        <?= ksError($errors, 'tarikh') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksTo" class="form-label">Tempoh Data: Hingga <span class="text-danger">*</span></label>
                                        <input type="date" id="ksTo" name="tempoh_tamat" value="<?= e($r['tempoh_tamat']) ?>" max="<?= e(date('Y-m-d')) ?>" class="form-control<?= ksInvalid($errors, 'tempoh_tamat') ?>" required>
                                        <?= ksError($errors, 'tempoh_tamat') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksPusat" class="form-label">Pusat Pengumpulan <span class="text-danger">*</span></label>
                                        <select id="ksPusat" name="pusat_id" class="form-select<?= ksInvalid($errors, 'pusat_id') ?>" required><?= ksOptions($view['pusat'], $r['pusat_id']) ?></select>
                                        <?= ksError($errors, 'pusat_id') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksPengusaha" class="form-label">Pengusaha <span class="text-danger">*</span></label>
                                        <select id="ksPengusaha" name="pengusaha_id" class="form-select<?= ksInvalid($errors, 'pengusaha_id') ?>" <?= $fixed ? 'disabled' : 'required' ?>><?= ksOptions($view['pengusaha'], $r['pengusaha_id'], $fixed ? '' : '— Pilih —') ?></select>
                                        <?= ksError($errors, 'pengusaha_id') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksKategori" class="form-label">Kategori Kutipan <span class="text-danger">*</span></label>
                                        <select id="ksKategori" name="kategori_kutipan" class="form-select<?= ksInvalid($errors, 'kategori_kutipan') ?>" required><?= ksOptions(array_combine(array_keys(KS_KATEGORI), array_keys(KS_KATEGORI)), $r['kategori_kutipan']) ?></select>
                                        <?= ksError($errors, 'kategori_kutipan') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksSeksyen" class="form-label">Seksyen / Kawasan Asal Bahan</label>
                                        <select id="ksSeksyen" name="seksyen_id" class="form-select<?= ksInvalid($errors, 'seksyen_id') ?>"><?= ksOptions($view['seksyen'], $r['seksyen_id']) ?></select>
                                        <?= ksError($errors, 'seksyen_id') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksVehicle" class="form-label">No. Kenderaan</label>
                                        <input type="text" id="ksVehicle" name="no_kenderaan" value="<?= e($r['no_kenderaan']) ?>" maxlength="20" class="form-control" placeholder="cth. BMA 1234">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksTicket" class="form-label">No. Tiket Timbang</label>
                                        <input type="text" id="ksTicket" name="no_tiket_timbang" value="<?= e($r['no_tiket_timbang']) ?>" maxlength="40" class="form-control<?= ksInvalid($errors, 'no_tiket_timbang') ?>" placeholder="cth. TT-202611-1234">
                                        <?= ksError($errors, 'no_tiket_timbang') ?>
                                    </div>
                                    <div class="col-12">
                                        <label for="ksAddress" class="form-label">No. Rumah / Alamat <span class="text-muted small">(jika berkaitan)</span></label>
                                        <input type="text" id="ksAddress" name="no_rumah" value="<?= e($r['no_rumah']) ?>" maxlength="150" class="form-control" placeholder="cth. No. 12, Jalan Kenari 7/3">
                                    </div>
                                    <div class="col-12">
                                        <span class="form-label d-block">Penandaan Data</span>
                                        <div class="d-flex flex-wrap gap-3">
                                            <?php foreach (['Sebenar' => 'Sebenar (ditimbang)', 'Anggaran' => 'Anggaran'] as $value => $label): ?>
                                                <label class="form-check d-inline-flex align-items-center gap-2 mb-0">
                                                    <input type="radio" class="form-check-input mt-0" name="jenis_data" value="<?= e($value) ?>" <?= ($r['jenis_data'] ?? 'Sebenar') === $value ? 'checked' : '' ?>>
                                                    <span><?= e($label) ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section class="isisa-card p-3 p-md-4" aria-labelledby="ksItemTitle">
                                <h3 class="h6 fw-semibold mb-1" id="ksItemTitle">2. Berat Mengikut Jenis Bahan</h3>
                                <p class="text-muted small mb-3">Satu baris bagi setiap jenis bahan yang diterima dalam tempoh ini.</p>
                                <?php if (isset($errors['item'])): ?><div class="text-danger small mb-2"><?= e($errors['item']) ?></div><?php endif; ?>
                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-0" data-ks-items>
                                        <thead>
                                            <tr>
                                                <th scope="col">Jenis Bahan <span class="text-danger">*</span></th>
                                                <th scope="col" class="text-end" style="width: 12rem;">Berat Diterima (kg) <span class="text-danger">*</span></th>
                                                <th scope="col" style="width: 3rem;"><span class="visually-hidden">Buang</span></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($view['items'] as $n => $it): $key = 'item' . ($n + 1); ?>
                                                <tr>
                                                    <td>
                                                        <select name="bahan_id[]" class="form-select<?= ksInvalid($errors, $key) ?>" aria-label="Jenis bahan baris <?= $n + 1 ?>"><?= ksOptions($view['bahan'], $it['bahan_id']) ?></select>
                                                        <?= ksError($errors, $key) ?>
                                                    </td>
                                                    <td><input type="number" name="berat_kg[]" value="<?= e($it['kg']) ?>" min="0.1" step="0.1" inputmode="decimal" class="form-control text-end tabular-nums<?= ksInvalid($errors, $key) ?>" aria-label="Berat diterima (kg) baris <?= $n + 1 ?>" data-ks-kg></td>
                                                    <td class="text-center"><button type="button" class="btn-action border-0 text-danger" data-ks-remove aria-label="Buang baris" title="Buang baris"><i class="bi bi-x-lg" aria-hidden="true"></i></button></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="fw-semibold">
                                                <td><button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-ks-add><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Tambah Bahan</span></button></td>
                                                <td class="text-end tabular-nums"><span data-ks-items-total>0.0</span> kg</td>
                                                <td></td>
                                            </tr>
                                        </tfoot>
                                        <template>
                                            <tr>
                                                <td><select name="bahan_id[]" class="form-select" aria-label="Jenis bahan"><?= ksOptions($view['bahan'], '') ?></select></td>
                                                <td><input type="number" name="berat_kg[]" min="0.1" step="0.1" inputmode="decimal" class="form-control text-end tabular-nums" aria-label="Berat diterima (kg)" data-ks-kg></td>
                                                <td class="text-center"><button type="button" class="btn-action border-0 text-danger" data-ks-remove aria-label="Buang baris" title="Buang baris"><i class="bi bi-x-lg" aria-hidden="true"></i></button></td>
                                            </tr>
                                        </template>
                                    </table>
                                </div>
                            </section>
                        </div>

                        <div class="col-12 col-xl-4 d-flex flex-column gap-3 gap-lg-4">
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="ksDocTitle">
                                <h3 class="h6 fw-semibold mb-1" id="ksDocTitle">3. Lampiran</h3>
                                <p class="text-muted small mb-3">Supaya data asal boleh dirujuk semula. JPG, PNG atau PDF, maksimum <?= KS_SAIZ_FAIL / 1048576 ?> MB setiap fail.</p>
                                <?php foreach (KS_JENIS_DOKUMEN as $type => $label): ?>
                                    <div class="mb-3">
                                        <label for="ksDoc<?= e($type) ?>" class="form-label"><?= e($label) ?></label>
                                        <input type="file" id="ksDoc<?= e($type) ?>" name="dok_<?= e($type) ?>[]" accept=".jpg,.jpeg,.png,.pdf" multiple class="form-control">
                                    </div>
                                <?php endforeach; ?>
                                <?php if ($view['docs'] !== []): ?>
                                    <p class="small fw-semibold mb-1">Lampiran sedia ada</p>
                                    <ul class="list-unstyled small mb-0">
                                        <?php foreach ($view['docs'] as $d): ?>
                                            <li><a href="<?= e(routeUrl('waste-recycling-receipt-document', ['id' => $d['dokumen_id']])) ?>" target="_blank" rel="noopener"><?= e($d['nama_asal']) ?></a> <span class="text-muted"><?= e(KS_JENIS_DOKUMEN[$d['jenis']] ?? $d['jenis']) ?></span></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </section>

                            <section class="isisa-card p-3 p-md-4" aria-labelledby="ksNoteTitle">
                                <h3 class="h6 fw-semibold mb-3" id="ksNoteTitle">4. Catatan</h3>
                                <label for="ksNote" class="visually-hidden">Catatan</label>
                                <textarea id="ksNote" name="catatan" rows="4" maxlength="1000" class="form-control"><?= e($r['catatan']) ?></textarea>
                            </section>

                            <section class="isisa-card p-3 p-md-4">
                                <div class="d-flex flex-column gap-2">
                                    <button type="submit" name="hantar" value="1" class="btn btn-primary toolbar-ctl justify-content-center"
                                        data-ks-confirm="Rekod akan dihantar kepada JKAKS untuk pengesahan dan tidak boleh disunting sehingga dikembalikan." data-ks-confirm-title="Hantar rekod?">
                                        <i class="bi bi-send" aria-hidden="true"></i><span>Simpan &amp; Hantar</span>
                                    </button>
                                    <button type="submit" name="draf" value="1" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan Draf</span></button>
                                    <a href="<?= e($id ? routeUrl('waste-recycling-receipt-view', ['id' => $id]) : routeUrl('waste-recycling-receipt')) ?>" class="btn toolbar-ctl justify-content-center">Batal</a>
                                </div>
                            </section>
                        </div>
                    </div>
                </form>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__, 2) . '/Shared/LayoutEnd.php';
