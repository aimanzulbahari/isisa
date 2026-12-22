<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Logik halaman (lihat ListController.php): POST memadam draf, GET memulangkan data
require_once __DIR__ . '/ListController.php';
$view = handleKsReceiptList();
$q    = $view['q'];
$t    = $view['totals'];
$pg   = $view['page'];
$own  = $view['actor']['key'] === 'PENGUSAHA';

$ksTitle = 'Penerimaan';
$ksBannerPost = routeUrl('waste-recycling-receipt');
require dirname(__DIR__, 2) . '/Shared/LayoutStart.php';
?>

                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan tapisan">
                    <?php
                    $cards = [
                        ['bi-journal-text', number_format($t['n']), 'Rekod penerimaan'],
                        ['bi-box-arrow-in-down', ksTan($t['kg']) . ' tan', 'Berat diterima (' . ksKg($t['kg']) . ' kg)'],
                        ['bi-clock-history', number_format($t['late']), 'Dihantar lewat atau belum dihantar selepas tarikh akhir'],
                    ];
                    foreach ($cards as $i => [$icon, $value, $label]): ?>
                        <div class="col-12 col-md-4 animate-in delay-<?= $i + 1 ?>">
                            <div class="isisa-card stat-card d-flex flex-column h-100">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></div>
                                </div>
                                <div>
                                    <div class="stat-value tabular-nums mb-1"><?= e($value) ?></div>
                                    <div class="stat-label"><?= e($label) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

                <section class="isisa-card p-3 p-md-4 animate-in delay-3">
                    <div class="table-head flex-column align-items-stretch mb-3">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                            <div>
                                <h3 class="h6 fw-semibold mb-1">Penerimaan Bahan Kitar Semula</h3>
                                <p class="text-muted small mb-0">Bahan yang diterima di pusat pengumpulan daripada pengusaha, mengikut tempoh data. Data mesti dihantar sebelum hari terakhir bulan berikutnya.</p>
                            </div>
                            <a href="<?= e(routeUrl('waste-recycling-receipt-form')) ?>" class="btn btn-primary toolbar-ctl">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i><span>Rekod Baharu</span>
                            </a>
                        </div>

                        <form method="get" action="<?= e(routeUrl('waste-recycling-receipt')) ?>" class="table-toolbar flex-wrap" role="search">
                            <div class="toolbar-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" name="cari" value="<?= e($q['cari']) ?>" maxlength="60" class="form-control toolbar-ctl" placeholder="No. rujukan, tiket, kenderaan, pengusaha..." aria-label="Carian">
                            </div>
                            <label class="d-inline-flex align-items-center gap-2 small mb-0">Dari <input type="date" name="dari" value="<?= e($q['dari']) ?>" class="form-control toolbar-ctl"></label>
                            <label class="d-inline-flex align-items-center gap-2 small mb-0">Hingga <input type="date" name="hingga" value="<?= e($q['hingga']) ?>" class="form-control toolbar-ctl"></label>
                            <select name="pusat_id" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut pusat"><?= ksOptions($view['pusat'], $q['pusat_id'] ?: '', 'Semua Pusat') ?></select>
                            <select name="kategori" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut kategori kutipan"><?= ksOptions(array_combine(array_keys(KS_KATEGORI), array_keys(KS_KATEGORI)), $q['kategori'], 'Semua Kategori') ?></select>
                            <?php if (!$own): ?>
                                <select name="pengusaha_id" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut pengusaha"><?= ksOptions($view['pengusaha'], $q['pengusaha_id'] ?: '', 'Semua Pengusaha') ?></select>
                            <?php endif; ?>
                            <select name="status" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut status"><?= ksOptions(array_combine(KS_STATUS, KS_STATUS), $q['status'], 'Semua Status') ?></select>
                            <label class="form-check d-inline-flex align-items-center gap-2 mb-0 small">
                                <input type="checkbox" class="form-check-input mt-0" name="lewat" value="1" <?= $q['lewat'] ? 'checked' : '' ?>>
                                <span>Lewat sahaja</span>
                            </label>
                            <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span></button>
                            <?php if ($view['filtered']): ?>
                                <a href="<?= e(routeUrl('waste-recycling-receipt')) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-isisa align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">No. Rujukan</th>
                                    <th scope="col">Tempoh Data</th>
                                    <th scope="col">Pengusaha</th>
                                    <th scope="col">Pusat</th>
                                    <th scope="col">Bahan</th>
                                    <th scope="col" class="text-end">Diterima (kg)</th>
                                    <th scope="col">Penghantaran</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-center" style="width: 110px;">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="tabular-nums">
                                <?php if ($view['rows'] === []): ?>
                                    <tr><td colspan="9" class="text-center text-muted py-4">Tiada rekod sepadan dengan tapisan.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($view['rows'] as $r): $url = routeUrl('waste-recycling-receipt-view', ['id' => $r['penerimaan_id']]); ?>
                                    <tr>
                                        <td class="text-nowrap">
                                            <a href="<?= e($url) ?>" class="fw-semibold"><?= e($r['no_rujukan']) ?></a>
                                            <?php if ($r['no_tiket_timbang']): ?><div class="small text-muted">Tiket <?= e($r['no_tiket_timbang']) ?></div><?php endif; ?>
                                        </td>
                                        <td class="small"><?= e(ksPeriod($r['tarikh'], $r['tempoh_tamat'])) ?></td>
                                        <td><?= e($r['nama_pengusaha']) ?><div class="small text-muted"><?= e($r['kategori_kutipan'] ?? '—') ?></div></td>
                                        <td><?= e($r['nama_pusat']) ?></td>
                                        <td class="small"><?= e($r['bahan'] ?? '—') ?></td>
                                        <td class="text-end"><?= e(ksKg($r['kg'])) ?></td>
                                        <td><?= ksSentBadge($r) ?></td>
                                        <td><?= ksStatusBadge($r['status']) ?> <?= ksDataBadge($r['jenis_data']) ?></td>
                                        <td class="text-center text-nowrap">
                                            <a href="<?= e($url) ?>" class="btn-action" aria-label="Lihat <?= e($r['no_rujukan']) ?>" title="Lihat"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                            <?php if (ksMayEditRecord($r)): ?>
                                                <a href="<?= e(routeUrl('waste-recycling-receipt-form', ['id' => $r['penerimaan_id']])) ?>" class="btn-action" aria-label="Sunting <?= e($r['no_rujukan']) ?>" title="Sunting"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                            <?php endif; ?>
                                            <?php if (ksMayEditRecord($r) && $r['status'] === 'Draf'): ?>
                                                <form method="post" class="d-inline">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="id" value="<?= e($r['penerimaan_id']) ?>">
                                                    <button type="submit" name="aksi" value="padam" class="btn-action text-danger border-0" aria-label="Padam draf <?= e($r['no_rujukan']) ?>" title="Padam draf"
                                                        data-ks-confirm="Draf <?= e($r['no_rujukan']) ?> akan dipadam secara kekal." data-ks-confirm-title="Padam draf?"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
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
