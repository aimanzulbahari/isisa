<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Logik halaman (lihat FormController.php)
require_once __DIR__ . '/FormController.php';
$view   = handleKsCompoundForm();
$r      = $view['record'];
$errors = $view['errors'];
$id     = $view['id'];

$ksTitle = $id ? 'Sunting Kompaun ' . $r['no_kompaun'] : 'Keluarkan Kompaun';
$ksBannerPost = routeUrl('waste-recycling-compound-form', $id ? ['id' => $id] : []);
require dirname(__DIR__, 2) . '/Shared/LayoutStart.php';
?>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger small d-flex align-items-start gap-2 mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        <span><strong>Borang belum lengkap.</strong> Sila semak medan bertanda merah.</span>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(routeUrl('waste-recycling-compound-form', $id ? ['id' => $id] : [])) ?>" novalidate class="form-isisa">
                    <?= csrfField() ?>
                    <div class="row g-3 g-lg-4">
                        <div class="col-12 col-xl-8">
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="ksCmpTitle">
                                <h3 class="h6 fw-semibold mb-3" id="ksCmpTitle">Maklumat Kompaun</h3>
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label for="ksNo" class="form-label">No. Kompaun</label>
                                        <input type="text" id="ksNo" name="no_kompaun" value="<?= e($r['no_kompaun']) ?>" maxlength="30" class="form-control<?= ksInvalid($errors, 'no_kompaun') ?>" placeholder="Kosongkan untuk dijana sistem">
                                        <?= ksError($errors, 'no_kompaun') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksDate" class="form-label">Tarikh Kesalahan <span class="text-danger">*</span></label>
                                        <input type="date" id="ksDate" name="tarikh_kesalahan" value="<?= e($r['tarikh_kesalahan']) ?>" max="<?= e(date('Y-m-d')) ?>" class="form-control<?= ksInvalid($errors, 'tarikh_kesalahan') ?>" required>
                                        <?= ksError($errors, 'tarikh_kesalahan') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksPengusaha" class="form-label">Pengusaha <span class="text-muted small">(jika berkaitan)</span></label>
                                        <select id="ksPengusaha" name="pengusaha_id" class="form-select<?= ksInvalid($errors, 'pengusaha_id') ?>"><?= ksOptions($view['pengusaha'], $r['pengusaha_id'], '— Bukan pengusaha berdaftar —') ?></select>
                                        <?= ksError($errors, 'pengusaha_id') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksName" class="form-label">Nama Pihak Dikompaun <span class="text-danger">*</span></label>
                                        <input type="text" id="ksName" name="nama_pesalah" value="<?= e($r['nama_pesalah']) ?>" maxlength="150" class="form-control<?= ksInvalid($errors, 'nama_pesalah') ?>" placeholder="Diisi automatik jika pengusaha dipilih">
                                        <?= ksError($errors, 'nama_pesalah') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksReg" class="form-label">No. Pendaftaran / SSM / Kenderaan</label>
                                        <input type="text" id="ksReg" name="no_pendaftaran" value="<?= e($r['no_pendaftaran']) ?>" maxlength="40" class="form-control">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksSeksyen" class="form-label">Seksyen</label>
                                        <select id="ksSeksyen" name="seksyen_id" class="form-select"><?= ksOptions($view['seksyen'], $r['seksyen_id']) ?></select>
                                    </div>
                                    <div class="col-12">
                                        <label for="ksLoc" class="form-label">Lokasi Kesalahan</label>
                                        <input type="text" id="ksLoc" name="lokasi" value="<?= e($r['lokasi']) ?>" maxlength="200" class="form-control">
                                    </div>
                                    <div class="col-12">
                                        <label for="ksOff" class="form-label">Kesalahan <span class="text-danger">*</span></label>
                                        <select id="ksOff" name="kesalahan" class="form-select<?= ksInvalid($errors, 'kesalahan') ?>" required><?= ksOptions(array_combine(KS_KESALAHAN, KS_KESALAHAN), $r['kesalahan']) ?></select>
                                        <?= ksError($errors, 'kesalahan') ?>
                                    </div>
                                    <div class="col-12">
                                        <label for="ksDetail" class="form-label">Butiran Kesalahan</label>
                                        <textarea id="ksDetail" name="butiran" rows="3" maxlength="2000" class="form-control<?= ksInvalid($errors, 'butiran') ?>"><?= e($r['butiran']) ?></textarea>
                                        <?= ksError($errors, 'butiran') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksRm" class="form-label">Amaun Kompaun (RM) <span class="text-danger">*</span></label>
                                        <input type="number" id="ksRm" name="amaun_rm" value="<?= e($r['amaun_rm']) ?>" min="0.01" step="0.01" inputmode="decimal" class="form-control text-end tabular-nums<?= ksInvalid($errors, 'amaun_rm') ?>" required>
                                        <?= ksError($errors, 'amaun_rm') ?>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="ksDue" class="form-label">Tarikh Akhir Bayaran <span class="text-danger">*</span></label>
                                        <input type="date" id="ksDue" name="tarikh_akhir_bayar" value="<?= e($r['tarikh_akhir_bayar']) ?>" class="form-control<?= ksInvalid($errors, 'tarikh_akhir_bayar') ?>" required>
                                        <?= ksError($errors, 'tarikh_akhir_bayar') ?>
                                    </div>
                                    <div class="col-12">
                                        <label for="ksNote" class="form-label">Catatan</label>
                                        <input type="text" id="ksNote" name="catatan" value="<?= e($r['catatan']) ?>" maxlength="255" class="form-control">
                                    </div>
                                </div>
                            </section>
                        </div>
                        <div class="col-12 col-xl-4">
                            <section class="isisa-card p-3 p-md-4">
                                <div class="d-flex flex-column gap-2">
                                    <button type="submit" class="btn btn-primary toolbar-ctl justify-content-center"><i class="bi bi-save" aria-hidden="true"></i><span><?= $id ? 'Simpan Perubahan' : 'Keluarkan Kompaun' ?></span></button>
                                    <a href="<?= e($id ? routeUrl('waste-recycling-compound-view', ['id' => $id]) : routeUrl('waste-recycling-compound')) ?>" class="btn toolbar-ctl justify-content-center">Batal</a>
                                </div>
                            </section>
                        </div>
                    </div>
                </form>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__, 2) . '/Shared/LayoutEnd.php';
