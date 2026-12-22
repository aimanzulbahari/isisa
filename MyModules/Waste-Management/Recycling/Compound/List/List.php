<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Logik halaman (lihat ListController.php)
require_once __DIR__ . '/ListController.php';
$view = handleKsCompoundList();
$q    = $view['q'];
$t    = $view['totals'];
$pg   = $view['page'];
$admin = $view['actor']['key'] === 'ADMIN';

$ksTitle = 'Kompaun';
$ksBannerPost = routeUrl('waste-recycling-compound');
require dirname(__DIR__, 2) . '/Shared/LayoutStart.php';
?>

                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan kompaun">
                    <?php
                    $cards = [
                        ['bi-receipt-cutoff', number_format((int) $t['n']), 'Kompaun dikeluarkan', ksRm($t['dikenakan']) . ' dikenakan (tidak termasuk dibatalkan)'],
                        ['bi-cash-coin', ksRm($t['dikutip']), 'Telah dikutip', 'Bayaran yang direkod'],
                        ['bi-hourglass-split', ksRm($t['belum']), 'Belum dibayar', number_format((int) $t['tertunggak']) . ' kompaun tertunggak (lepas tarikh akhir)'],
                    ];
                    foreach ($cards as $i => [$icon, $value, $label, $small]): ?>
                        <div class="col-12 col-md-4 animate-in delay-<?= $i + 1 ?>">
                            <div class="isisa-card stat-card d-flex flex-column h-100">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></div>
                                </div>
                                <div>
                                    <div class="stat-value tabular-nums mb-1"><?= e($value) ?></div>
                                    <div class="stat-label"><?= e($label) ?></div>
                                    <div class="small text-muted mt-1"><?= e($small) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

                <?php if ($view['offences'] !== []): ?>
                    <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="ksOffTitle">
                        <h3 class="h6 fw-semibold mb-3" id="ksOffTitle">Mengikut Kesalahan</h3>
                        <div class="table-responsive">
                            <table class="table table-isisa align-middle mb-0">
                                <thead><tr><th scope="col">Kesalahan</th><th scope="col" class="text-end">Bilangan</th><th scope="col" class="text-end">Dibayar</th><th scope="col" class="text-end">Amaun</th></tr></thead>
                                <tbody class="tabular-nums">
                                    <?php foreach ($view['offences'] as $o): ?>
                                        <tr><th scope="row" class="fw-normal"><?= e($o['kesalahan']) ?></th><td class="text-end"><?= e($o['n']) ?></td><td class="text-end"><?= e($o['n_bayar']) ?></td><td class="text-end"><?= e(ksRm($o['rm'])) ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>

                <section class="isisa-card p-3 p-md-4">
                    <div class="table-head flex-column align-items-stretch mb-3">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                            <div>
                                <h3 class="h6 fw-semibold mb-1">Senarai Kompaun</h3>
                                <p class="text-muted small mb-0">Tempoh bayaran lalai <?= KS_HARI_BAYAR_KOMPAUN ?> hari dari tarikh kesalahan. Senarai kesalahan ialah cadangan awal untuk disahkan JKAKS.</p>
                            </div>
                            <?php if ($admin): ?>
                                <a href="<?= e(routeUrl('waste-recycling-compound-form')) ?>" class="btn btn-primary toolbar-ctl"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Keluarkan Kompaun</span></a>
                            <?php endif; ?>
                        </div>
                        <form method="get" action="<?= e(routeUrl('waste-recycling-compound')) ?>" class="table-toolbar flex-wrap" role="search">
                            <div class="toolbar-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" name="cari" value="<?= e($q['cari']) ?>" maxlength="60" class="form-control toolbar-ctl" placeholder="No. kompaun, nama, lokasi, resit..." aria-label="Carian">
                            </div>
                            <label class="d-inline-flex align-items-center gap-2 small mb-0">Dari <input type="date" name="dari" value="<?= e($q['dari']) ?>" class="form-control toolbar-ctl"></label>
                            <label class="d-inline-flex align-items-center gap-2 small mb-0">Hingga <input type="date" name="hingga" value="<?= e($q['hingga']) ?>" class="form-control toolbar-ctl"></label>
                            <select name="kesalahan" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut kesalahan"><?= ksOptions(array_combine(KS_KESALAHAN, KS_KESALAHAN), $q['kesalahan'], 'Semua Kesalahan') ?></select>
                            <?php if ($admin): ?>
                                <select name="pengusaha_id" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut pengusaha"><?= ksOptions($view['pengusaha'], $q['pengusaha_id'] ?: '', 'Semua Pengusaha') ?></select>
                            <?php endif; ?>
                            <select name="status" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut status"><?= ksOptions(array_combine([...KS_STATUS_KOMPAUN, 'Tertunggak'], [...KS_STATUS_KOMPAUN, 'Tertunggak']), $q['status'], 'Semua Status') ?></select>
                            <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span></button>
                            <?php if ($view['filtered']): ?>
                                <a href="<?= e(routeUrl('waste-recycling-compound')) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></a>
                            <?php endif; ?>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-isisa align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">No. Kompaun</th>
                                    <th scope="col">Tarikh Kesalahan</th>
                                    <th scope="col">Pihak Dikompaun</th>
                                    <th scope="col">Kesalahan</th>
                                    <th scope="col" class="text-end">Amaun</th>
                                    <th scope="col">Tarikh Akhir Bayar</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-center" style="width: 80px;">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="tabular-nums">
                                <?php if ($view['rows'] === []): ?>
                                    <tr><td colspan="8" class="text-center text-muted py-4">Tiada kompaun sepadan dengan tapisan.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($view['rows'] as $k): $url = routeUrl('waste-recycling-compound-view', ['id' => $k['kompaun_id']]); ?>
                                    <tr>
                                        <td class="text-nowrap"><a href="<?= e($url) ?>" class="fw-semibold"><?= e($k['no_kompaun']) ?></a></td>
                                        <td class="small text-nowrap"><?= e(ksDate($k['tarikh_kesalahan'])) ?></td>
                                        <td><?= e($k['nama_pesalah']) ?></td>
                                        <td class="small"><?= e($k['kesalahan']) ?></td>
                                        <td class="text-end"><?= e(ksRm($k['amaun_rm'])) ?></td>
                                        <td class="small text-nowrap"><?= e(ksDate($k['tarikh_akhir_bayar'])) ?></td>
                                        <td><?= ksCompoundBadge($k) ?></td>
                                        <td class="text-center"><a href="<?= e($url) ?>" class="btn-action" aria-label="Lihat <?= e($k['no_kompaun']) ?>" title="Lihat"><i class="bi bi-eye" aria-hidden="true"></i></a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php require dirname(__DIR__, 2) . '/Shared/Pager.php'; ?>
                </section>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__, 2) . '/Shared/LayoutEnd.php';
