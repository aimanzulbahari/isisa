<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Logik halaman (lihat ViewController.php)
require_once __DIR__ . '/ViewController.php';
require_once dirname(__DIR__, 2) . '/Shared/Slip.php';
$view   = handleKsCompoundView();
$k      = $view['k'];
$pay    = $view['pay'];
$errors = $view['errors'];
$id     = (int) $k['kompaun_id'];

$fields = [
    'Tarikh kesalahan'    => e(ksDate($k['tarikh_kesalahan'])),
    'Pihak dikompaun'     => e($k['nama_pesalah']) . ($k['nama_pengusaha'] ? ' <span class="text-muted">(pengusaha berdaftar)</span>' : ''),
    'No. pendaftaran'     => e($k['no_pendaftaran'] ?: '—'),
    'Lokasi'              => e($k['lokasi'] ?: '—') . ($k['nama_kawasan'] ? ', ' . e($k['nama_kawasan']) : ''),
    'Kesalahan'           => e($k['kesalahan']),
    'Butiran'             => nl2br(e($k['butiran'] ?: '—')),
    'Amaun kompaun'       => '<strong>' . e(ksRm($k['amaun_rm'])) . '</strong>',
    'Tarikh akhir bayar'  => e(ksDate($k['tarikh_akhir_bayar'])),
    'Bayaran'             => $k['status'] === 'Dibayar' ? e(ksRm($k['amaun_dibayar'] ?? $k['amaun_rm'])) . ', ' . e(ksDate($k['tarikh_bayar'])) . ', resit ' . e($k['no_resit']) : '—',
    'Catatan'             => e($k['catatan'] ?: '—'),
    'Dikeluarkan oleh'    => e($k['dikeluarkan_nama'] ?? '—') . ', ' . e(ksDateTime($k['dicipta_pada'])),
];

$ksTitle = 'Kompaun ' . $k['no_kompaun'];
$ksBannerPost = routeUrl('waste-recycling-compound-view', ['id' => $id]);
require dirname(__DIR__, 2) . '/Shared/LayoutStart.php';
?>

                <?= ksSlipHead('Notis Kompaun', (string) $k['no_kompaun'], (string) $k['status']) ?>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 no-print">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h3 class="h5 fw-semibold mb-0"><?= e($k['no_kompaun']) ?></h3>
                        <?= ksCompoundBadge($k) ?>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= e(routeUrl('waste-recycling-compound')) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Senarai</span></a>
                        <?php if ($view['admin'] && $k['status'] === 'Belum dibayar'): ?>
                            <a href="<?= e(routeUrl('waste-recycling-compound-form', ['id' => $id])) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-pencil" aria-hidden="true"></i><span>Sunting</span></a>
                        <?php endif; ?>
                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-ks-print><i class="bi bi-printer" aria-hidden="true"></i><span>Cetak</span></button>
                    </div>
                </div>

                <div class="row g-3 g-lg-4 ks-print-stack">
                    <div class="col-12 col-xl-8">
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="ksDetailTitle">
                            <h3 class="h6 fw-semibold mb-3" id="ksDetailTitle">Butiran Kompaun</h3>
                            <dl class="row small mb-0">
                                <?php foreach ($fields as $label => $value): ?>
                                    <dt class="col-sm-4 text-muted fw-normal"><?= e($label) ?></dt>
                                    <dd class="col-sm-8"><?= $value ?></dd>
                                <?php endforeach; ?>
                            </dl>
                        </section>
                    </div>
                    <div class="col-12 col-xl-4 d-flex flex-column gap-3 gap-lg-4">
                        <?php if ($view['admin']): ?>
                            <?php if ($k['status'] === 'Belum dibayar'): ?>
                                <section class="isisa-card p-3 p-md-4 no-print" aria-labelledby="ksPayTitle">
                                    <h3 class="h6 fw-semibold mb-3" id="ksPayTitle">Rekod Bayaran</h3>
                                    <form method="post" class="d-flex flex-column gap-2" novalidate>
                                        <?= csrfField() ?>
                                        <label for="ksPayDate" class="form-label small mb-0">Tarikh bayaran</label>
                                        <input type="date" id="ksPayDate" name="tarikh_bayar" value="<?= e($pay['tarikh_bayar']) ?>" max="<?= e(date('Y-m-d')) ?>" class="form-control<?= ksInvalid($errors, 'tarikh_bayar') ?>">
                                        <?= ksError($errors, 'tarikh_bayar') ?>
                                        <label for="ksPayRm" class="form-label small mb-0">Amaun dibayar (RM)</label>
                                        <input type="number" id="ksPayRm" name="amaun_dibayar" value="<?= e($pay['amaun_dibayar']) ?>" min="0.01" step="0.01" class="form-control text-end<?= ksInvalid($errors, 'amaun_dibayar') ?>">
                                        <?= ksError($errors, 'amaun_dibayar') ?>
                                        <label for="ksPayRef" class="form-label small mb-0">No. resit</label>
                                        <input type="text" id="ksPayRef" name="no_resit" value="<?= e($pay['no_resit']) ?>" maxlength="40" class="form-control<?= ksInvalid($errors, 'no_resit') ?>">
                                        <?= ksError($errors, 'no_resit') ?>
                                        <button type="submit" name="aksi" value="bayar" class="btn btn-primary toolbar-ctl justify-content-center"><i class="bi bi-cash" aria-hidden="true"></i><span>Rekod Bayaran</span></button>
                                    </form>
                                </section>
                                <section class="isisa-card p-3 p-md-4 no-print" aria-labelledby="ksCancelTitle">
                                    <h3 class="h6 fw-semibold mb-3" id="ksCancelTitle">Batal atau Padam</h3>
                                    <form method="post" class="d-flex flex-column gap-2" novalidate>
                                        <?= csrfField() ?>
                                        <label for="ksReason" class="form-label small mb-0">Sebab pembatalan</label>
                                        <input type="text" id="ksReason" name="sebab" maxlength="200" class="form-control<?= ksInvalid($errors, 'sebab') ?>">
                                        <?= ksError($errors, 'sebab') ?>
                                        <button type="submit" name="aksi" value="batal" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center"><i class="bi bi-x-circle" aria-hidden="true"></i><span>Batalkan Kompaun</span></button>
                                        <button type="submit" name="aksi" value="padam" class="btn toolbar-ctl toolbar-ctl-outline text-danger justify-content-center"
                                            data-ks-confirm="Kompaun yang dikeluarkan tersilap akan dipadam secara kekal." data-ks-confirm-title="Padam kompaun?"><i class="bi bi-trash" aria-hidden="true"></i><span>Padam (tersilap keluar)</span></button>
                                    </form>
                                </section>
                            <?php elseif ($k['status'] === 'Dibayar'): ?>
                                <section class="isisa-card p-3 p-md-4 no-print">
                                    <form method="post">
                                        <?= csrfField() ?>
                                        <button type="submit" name="aksi" value="batal_bayaran" class="btn toolbar-ctl toolbar-ctl-outline w-100 justify-content-center"
                                            data-ks-confirm="Rekod bayaran akan dibuang dan kompaun kembali Belum dibayar." data-ks-confirm-title="Batal rekod bayaran?"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Batal Rekod Bayaran</span></button>
                                    </form>
                                </section>
                            <?php endif; ?>
                        <?php endif; ?>
                        <section class="isisa-card p-3 p-md-4 no-print" aria-labelledby="ksHistoryTitle">
                            <h3 class="h6 fw-semibold mb-3" id="ksHistoryTitle">Sejarah</h3>
                            <?= ksHistoryHtml($view['history']) ?>
                        </section>
                    </div>
                </div>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__, 2) . '/Shared/LayoutEnd.php';
