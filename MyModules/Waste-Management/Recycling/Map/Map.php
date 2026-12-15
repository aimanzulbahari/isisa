<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Logik halaman (lihat MapController.php)
require_once __DIR__ . '/MapController.php';
$view   = handleKsMap();
$form   = $view['form'];
$errors = $view['errors'];
$pg     = $view['page'];
$isNew  = !(int) $form['lokasi_id'];
$catSel = in_array($form['kategori'], $view['categories'], true) || $form['kategori'] === '' ? $form['kategori'] : '__baru';

$ksTitle = 'Lokasi Kitar Semula';
$ksBannerPost = routeUrl('waste-recycling-map');
$ksCss = ['leaflet'];
$ksJs  = ['leaflet'];
require dirname(__DIR__) . '/Shared/LayoutStart.php';
?>

                <div class="row g-3 g-lg-4 mb-4">
                    <div class="col-12 col-xl-5">
                        <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ksLocFormTitle">
                            <h3 class="h6 fw-semibold mb-1" id="ksLocFormTitle"><?= $isNew ? 'Tambah Lokasi' : 'Ubah Lokasi' ?></h3>
                            <p class="small text-muted mb-3">Klik pada peta untuk mengisi latitud dan longitud.</p>
                            <form method="post" action="<?= e(routeUrl('waste-recycling-map')) ?>" novalidate class="form-isisa d-flex flex-column gap-3">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= e($form['lokasi_id']) ?>">
                                <div>
                                    <label for="ksName" class="form-label">Nama Lokasi <span class="text-danger">*</span></label>
                                    <input type="text" id="ksName" name="nama" value="<?= e($form['nama']) ?>" maxlength="150" class="form-control<?= ksInvalid($errors, 'nama') ?>" required>
                                    <?= ksError($errors, 'nama') ?>
                                </div>
                                <div class="row g-2">
                                    <div class="col-12 col-sm-6">
                                        <label for="ksCat" class="form-label">Kategori <span class="text-danger">*</span></label>
                                        <select id="ksCat" name="kategori" class="form-select<?= ksInvalid($errors, 'kategori') ?>"><?= ksOptions(array_combine($view['categories'], $view['categories']) + ['__baru' => 'Kategori baharu…'], $catSel) ?></select>
                                        <?= ksError($errors, 'kategori') ?>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label for="ksCatNew" class="form-label">Kategori Baharu</label>
                                        <input type="text" id="ksCatNew" name="kategori_baru" value="<?= e($catSel === '__baru' ? $form['kategori'] : '') ?>" maxlength="80" class="form-control" placeholder="Jika pilih Kategori baharu">
                                    </div>
                                </div>
                                <div>
                                    <label for="ksAddr" class="form-label">Alamat</label>
                                    <input type="text" id="ksAddr" name="alamat" value="<?= e($form['alamat']) ?>" maxlength="255" class="form-control">
                                </div>
                                <div>
                                    <label for="ksDesc" class="form-label">Keterangan / Hubungan</label>
                                    <textarea id="ksDesc" name="keterangan" rows="3" maxlength="2000" class="form-control"><?= e($form['keterangan']) ?></textarea>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label for="ksLat" class="form-label">Latitud <span class="text-danger">*</span></label>
                                        <input type="text" id="ksLat" name="lat" value="<?= e($form['lat']) ?>" inputmode="decimal" class="form-control tabular-nums<?= ksInvalid($errors, 'lat') ?>" required>
                                        <?= ksError($errors, 'lat') ?>
                                    </div>
                                    <div class="col-6">
                                        <label for="ksLng" class="form-label">Longitud <span class="text-danger">*</span></label>
                                        <input type="text" id="ksLng" name="lng" value="<?= e($form['lng']) ?>" inputmode="decimal" class="form-control tabular-nums<?= ksInvalid($errors, 'lng') ?>" required>
                                        <?= ksError($errors, 'lng') ?>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan</span></button>
                                    <?php if (!$isNew): ?>
                                        <button type="submit" name="nyahaktif" value="1" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi <?= (int) $form['aktif'] ? 'bi-eye-slash' : 'bi-eye' ?>" aria-hidden="true"></i><span><?= (int) $form['aktif'] ? 'Sembunyi dari Peta' : 'Papar di Peta' ?></span></button>
                                        <button type="submit" name="padam" value="1" class="btn toolbar-ctl toolbar-ctl-outline text-danger" data-ks-confirm="Lokasi ini akan dipadam secara kekal." data-ks-confirm-title="Padam lokasi?"><i class="bi bi-trash" aria-hidden="true"></i><span>Padam</span></button>
                                        <a href="<?= e(routeUrl('waste-recycling-map')) ?>" class="btn toolbar-ctl">Batal</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </section>
                    </div>
                    <div class="col-12 col-xl-7">
                        <section class="isisa-card p-3 p-md-4 h-100 ks-map-wrap" aria-label="Peta">
                            <div class="ks-map" style="height: 100%; min-height: 420px;" role="region" aria-label="Peta lokasi; klik untuk memilih koordinat" data-ks-pick
                                data-ks-map="<?= e(json_encode($view['points'], JSON_UNESCAPED_UNICODE)) ?>"></div>
                        </section>
                    </div>
                </div>

                <section class="isisa-card p-3 p-md-4">
                    <div class="table-head flex-column align-items-stretch mb-3">
                        <h3 class="h6 fw-semibold mb-0">Senarai Lokasi</h3>
                        <form method="get" action="<?= e(routeUrl('waste-recycling-map')) ?>" class="table-toolbar flex-wrap" role="search">
                            <div class="toolbar-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" name="cari" value="<?= e($view['q']) ?>" maxlength="60" class="form-control toolbar-ctl" placeholder="Nama, alamat, keterangan..." aria-label="Carian">
                            </div>
                            <select name="kategori" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut kategori"><?= ksOptions(array_combine($view['categories'], $view['categories']), $view['cat'], 'Semua Kategori') ?></select>
                            <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span></button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-isisa align-middle">
                            <thead><tr><th scope="col">Nama</th><th scope="col">Kategori</th><th scope="col">Alamat</th><th scope="col">Peta</th><th scope="col" class="text-center" style="width: 70px;">Ubah</th></tr></thead>
                            <tbody>
                                <?php if ($view['rows'] === []): ?><tr><td colspan="5" class="text-center text-muted py-4">Tiada lokasi.</td></tr><?php endif; ?>
                                <?php foreach ($view['rows'] as $r): ?>
                                    <tr>
                                        <td class="fw-medium"><?= e($r['nama']) ?></td>
                                        <td class="small"><?= e($r['kategori']) ?></td>
                                        <td class="small"><?= e($r['alamat'] ?? '—') ?></td>
                                        <td><?= (int) $r['aktif'] ? ksBadge('Dipaparkan', 'success') : ksBadge('Disembunyikan', 'neutral') ?></td>
                                        <td class="text-center"><a href="<?= e(routeUrl('waste-recycling-map', ['edit' => $r['lokasi_id']])) ?>" class="btn-action" aria-label="Ubah <?= e($r['nama']) ?>" title="Ubah"><i class="bi bi-pencil" aria-hidden="true"></i></a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php require dirname(__DIR__) . '/Shared/Pager.php'; ?>
                </section>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__) . '/Shared/LayoutEnd.php';
