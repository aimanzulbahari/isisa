<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Logik halaman (lihat ViewController.php)
require_once __DIR__ . '/ViewController.php';
require_once dirname(__DIR__, 2) . '/Shared/Slip.php';
$view = handleKsOutputView();
$r    = $view['r'];
$id   = (int) $r['output_id'];

$fields = [
    'Tarikh jualan'       => e(ksDate($r['tarikh'])),
    'Pusat'               => e($r['kod_pusat'] . ' – ' . $r['nama_pusat']),
    'Bahan'               => e($r['nama_bahan']),
    'Berat dijual'        => '<strong>' . e(ksKg($r['berat_kg'])) . ' kg</strong>',
    'Jumlah nilai jualan' => '<strong>' . e(ksRm($r['jumlah_rm'])) . '</strong>',
    'No. bil / invois'    => e($r['no_dokumen'] ?: '—'),
    'Pengusaha'           => e($r['nama_pengusaha'] ?: 'Direkod oleh JKAKS'),
    'Penandaan data'      => e($r['jenis_data']),
    'Catatan'             => nl2br(e($r['catatan'] ?: '—')),
    'Direkod oleh'        => e(($r['dicipta_nama'] ?? '') ?: 'Data contoh') . ', ' . e(ksDateTime($r['dicipta_pada'])),
];
if ($r['status'] === 'Disahkan') {
    $fields['Disahkan oleh'] = e(($r['disahkan_nama'] ?? '') ?: '—') . ($r['disahkan_pada'] ? ', ' . e(ksDateTime($r['disahkan_pada'])) : '');
}

$ksTitle = (string) $r['no_rujukan'];
$ksBannerPost = routeUrl('waste-recycling-output-view', ['id' => $id]);
require dirname(__DIR__, 2) . '/Shared/LayoutStart.php';
?>

                <?= ksSlipHead('Slip Rekod Jualan', (string) $r['no_rujukan'], (string) $r['status']) ?>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 no-print">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h3 class="h5 fw-semibold mb-0"><?= e($r['no_rujukan']) ?></h3>
                        <?= ksStatusBadge($r['status']) ?> <?= ksDataBadge($r['jenis_data']) ?>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= e(routeUrl('waste-recycling-output')) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Senarai</span></a>
                        <?php if ($view['mayEdit']): ?>
                            <a href="<?= e(routeUrl('waste-recycling-output-form', ['id' => $id])) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-pencil" aria-hidden="true"></i><span>Sunting</span></a>
                        <?php endif; ?>
                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-ks-print><i class="bi bi-printer" aria-hidden="true"></i><span>Cetak</span></button>
                    </div>
                </div>

                <?php if ($r['status'] === 'Perlu Pembetulan' && $r['ulasan_semakan']): ?>
                    <div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
                        <i class="bi bi-arrow-return-left" aria-hidden="true"></i>
                        <span><strong>Dikembalikan untuk pembetulan:</strong> <?= e($r['ulasan_semakan']) ?></span>
                    </div>
                <?php endif; ?>

                <div class="row g-3 g-lg-4 ks-print-stack">
                    <div class="col-12 col-xl-8">
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="ksDetailTitle">
                            <h3 class="h6 fw-semibold mb-3" id="ksDetailTitle">Butiran Jualan</h3>
                            <dl class="row small mb-0">
                                <?php foreach ($fields as $label => $value): ?>
                                    <dt class="col-sm-4 text-muted fw-normal"><?= e($label) ?></dt>
                                    <dd class="col-sm-8"><?= $value ?></dd>
                                <?php endforeach; ?>
                            </dl>
                        </section>
                    </div>
                    <div class="col-12 col-xl-4 d-flex flex-column gap-3 gap-lg-4">
                        <section class="isisa-card p-3 p-md-4 no-print" aria-labelledby="ksActionTitle">
                            <h3 class="h6 fw-semibold mb-3" id="ksActionTitle">Tindakan</h3>
                            <?php if ($view['mayEdit']): ?>
                                <form method="post" class="d-flex flex-column gap-2">
                                    <?= csrfField() ?>
                                    <button type="submit" name="aksi" value="hantar" class="btn btn-primary toolbar-ctl justify-content-center"
                                        data-ks-confirm="Rekod akan dihantar kepada JKAKS untuk pengesahan." data-ks-confirm-title="Hantar rekod?"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar untuk Pengesahan</span></button>
                                    <?php if ($r['status'] === 'Draf'): ?>
                                        <button type="submit" name="aksi" value="padam" class="btn toolbar-ctl toolbar-ctl-outline text-danger justify-content-center"
                                            data-ks-confirm="Draf ini akan dipadam secara kekal." data-ks-confirm-title="Padam draf?"><i class="bi bi-trash" aria-hidden="true"></i><span>Padam Draf</span></button>
                                    <?php endif; ?>
                                </form>
                            <?php elseif ($view['mayVerify']): ?>
                                <form method="post" class="d-flex flex-column gap-2">
                                    <?= csrfField() ?>
                                    <label for="ksNote" class="form-label small mb-0">Catatan semakan <span class="text-muted">(wajib jika dikembalikan)</span></label>
                                    <textarea id="ksNote" name="ulasan" rows="3" maxlength="255" class="form-control"></textarea>
                                    <button type="submit" name="aksi" value="sahkan" class="btn btn-primary toolbar-ctl justify-content-center"
                                        data-ks-confirm="Rekod akan disahkan dan dikira dalam laporan rasmi." data-ks-confirm-title="Sahkan rekod?"><i class="bi bi-check2-circle" aria-hidden="true"></i><span>Sahkan</span></button>
                                    <button type="submit" name="aksi" value="pulang" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center"><i class="bi bi-arrow-return-left" aria-hidden="true"></i><span>Kembalikan untuk Pembetulan</span></button>
                                </form>
                            <?php else: ?>
                                <p class="small text-muted mb-0">
                                    <?php if ($r['status'] === 'Dihantar'): ?>Menunggu pengesahan Pegawai JKAKS.
                                    <?php elseif ($r['status'] === 'Disahkan'): ?>Rekod telah disahkan dan dikira dalam laporan rasmi.
                                    <?php else: ?>Peranan anda tiada tindakan bagi rekod ini.<?php endif; ?>
                                </p>
                            <?php endif; ?>
                        </section>
                        <section class="isisa-card p-3 p-md-4 no-print" aria-labelledby="ksHistoryTitle">
                            <h3 class="h6 fw-semibold mb-3" id="ksHistoryTitle">Sejarah Rekod</h3>
                            <?= ksHistoryHtml($view['history']) ?>
                        </section>
                    </div>
                </div>

                <?= ksSlipSign(($r['dicipta_nama'] ?? '') ?: (string) ($r['nama_pengusaha'] ?? ''), (string) $r['dicipta_pada'], $r['status'] === 'Disahkan' ? ($r['disahkan_nama'] ?? null) : null, $r['status'] === 'Disahkan' ? $r['disahkan_pada'] : null) ?>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__, 2) . '/Shared/LayoutEnd.php';
