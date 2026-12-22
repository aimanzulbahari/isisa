<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Logik halaman (lihat WasteController.php)
require_once __DIR__ . '/WasteController.php';
$view   = handleKsWaste();
$form   = $view['form'];
$errors = $view['errors'];

$ksTitle = 'Sisa Bulanan';
$ksBannerPost = routeUrl('waste-recycling-waste');
require dirname(__DIR__) . '/Shared/LayoutStart.php';
?>

                <div class="row g-3 g-lg-4">
                    <div class="col-12 col-xl-4">
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="ksWasteFormTitle">
                            <h3 class="h6 fw-semibold mb-1" id="ksWasteFormTitle">Isi Sisa Pepejal Sebulan</h3>
                            <p class="small text-muted mb-3">Jumlah sisa pepejal yang dihantar ke tapak pelupusan. Digunakan untuk Kadar Kitar Semula (KKS) dalam Laporan &amp; Prestasi.</p>
                            <form method="post" action="<?= e(routeUrl('waste-recycling-waste')) ?>" novalidate class="form-isisa d-flex flex-column gap-3">
                                <?= csrfField() ?>
                                <div>
                                    <label for="ksMonth" class="form-label">Bulan <span class="text-danger">*</span></label>
                                    <input type="month" id="ksMonth" name="bulan" value="<?= e($form['bulan']) ?>" max="<?= e(date('Y-m')) ?>" class="form-control<?= ksInvalid($errors, 'bulan') ?>" required>
                                    <?= ksError($errors, 'bulan') ?>
                                </div>
                                <div>
                                    <label for="ksTan" class="form-label">Sisa ke Tapak Pelupusan (tan) <span class="text-danger">*</span></label>
                                    <input type="number" id="ksTan" name="sisa_tan" value="<?= e($form['sisa_tan']) ?>" min="0.01" step="0.01" inputmode="decimal" class="form-control text-end tabular-nums<?= ksInvalid($errors, 'sisa_tan') ?>" required>
                                    <?= ksError($errors, 'sisa_tan') ?>
                                </div>
                                <div>
                                    <label for="ksSource" class="form-label">Sumber Data</label>
                                    <input type="text" id="ksSource" name="sumber" value="<?= e($form['sumber']) ?>" maxlength="150" class="form-control" placeholder="cth. Laporan bulanan SWCorp / tapak pelupusan">
                                </div>
                                <button type="submit" class="btn btn-primary toolbar-ctl justify-content-center"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan</span></button>
                            </form>
                        </section>
                    </div>
                    <div class="col-12 col-xl-8">
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="ksWasteListTitle">
                            <h3 class="h6 fw-semibold mb-1" id="ksWasteListTitle">12 Bulan Terakhir</h3>
                            <p class="small text-muted mb-3">KKS = kitar semula (penerimaan disahkan) ÷ (kitar semula + sisa ke pelupusan) × 100.</p>
                            <div class="table-responsive">
                                <table class="table table-isisa align-middle mb-0">
                                    <thead><tr><th scope="col">Bulan</th><th scope="col" class="text-end">Kitar Semula (tan)</th><th scope="col" class="text-end">Sisa ke Pelupusan (tan)</th><th scope="col" class="text-end">KKS</th><th scope="col">Sumber</th><th scope="col" class="text-center" style="width: 90px;">Tindakan</th></tr></thead>
                                    <tbody class="tabular-nums">
                                        <?php foreach ($view['months'] as $ym):
                                            $kg = (float) ($view['recycled'][$ym] ?? 0);
                                            $w  = $view['data'][$ym] ?? null;
                                            $wkg = $w ? (float) $w['sisa_tan'] * 1000 : null; ?>
                                            <tr>
                                                <th scope="row" class="fw-normal"><?= e(ksMonth($ym)) ?></th>
                                                <td class="text-end"><?= e(ksTan($kg)) ?></td>
                                                <td class="text-end"><?= $w ? e(number_format((float) $w['sisa_tan'], 2)) : '<span class="text-muted">Belum diisi</span>' ?></td>
                                                <td class="text-end"><?= $w && ($kg + $wkg) > 0 ? e(number_format($kg / ($kg + $wkg) * 100, 1)) . '%' : '<span class="text-muted">—</span>' ?></td>
                                                <td class="small"><?= e($w['sumber'] ?? '') ?><?php if ($w && $w['fullname']): ?><div class="text-muted"><?= e($w['fullname']) ?>, <?= e(ksDate($w['dikemaskini_pada'])) ?></div><?php endif; ?></td>
                                                <td class="text-center text-nowrap">
                                                    <a href="<?= e(routeUrl('waste-recycling-waste', ['edit' => $ym])) ?>" class="btn-action" aria-label="<?= $w ? 'Ubah' : 'Isi' ?> <?= e(ksMonth($ym)) ?>" title="<?= $w ? 'Ubah' : 'Isi' ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                                    <?php if ($w): ?>
                                                        <form method="post" action="<?= e(routeUrl('waste-recycling-waste')) ?>" class="d-inline">
                                                            <?= csrfField() ?>
                                                            <input type="hidden" name="bulan" value="<?= e($ym) ?>">
                                                            <button type="submit" name="padam" value="1" class="btn-action text-danger border-0" aria-label="Padam <?= e(ksMonth($ym)) ?>" title="Padam"
                                                                data-ks-confirm="Data sisa <?= e(ksMonth($ym, true)) ?> akan dipadam dan KKS bulan itu tidak lagi dikira." data-ks-confirm-title="Padam data sisa?"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </div>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__) . '/Shared/LayoutEnd.php';
