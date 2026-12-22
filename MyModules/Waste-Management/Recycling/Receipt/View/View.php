<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Logik halaman (lihat ViewController.php): POST menjalankan tindakan, GET memulangkan data
require_once __DIR__ . '/ViewController.php';
require_once dirname(__DIR__, 2) . '/Shared/Slip.php';
$view = handleKsReceiptView();
$r    = $view['r'];
$id   = (int) $r['penerimaan_id'];

$fields = [
    'Tempoh data'          => e(ksPeriod($r['tarikh'], $r['tempoh_tamat'])),
    'Tarikh akhir hantar'  => e(ksDate($view['due'])),
    'Dihantar'             => ($r['tarikh_dihantar'] ? e(ksDateTime($r['tarikh_dihantar'])) . ' ' : '') . ksSentBadge($r),
    'Pusat pengumpulan'    => e($r['kod_pusat'] . ' – ' . $r['nama_pusat']),
    'Pengusaha'            => e($r['nama_pengusaha']),
    'Kategori kutipan'     => e($r['kategori_kutipan'] ?: '—'),
    'Kawasan asal'         => $r['nama_kawasan'] ? e($r['nama_kawasan'] . ' (' . $r['zon_pentadbiran'] . ')') : '—',
    'No. kenderaan'        => e($r['no_kenderaan'] ?: '—'),
    'No. tiket timbang'    => e($r['no_tiket_timbang'] ?: '—'),
    'No. rumah / alamat'   => e($r['no_rumah'] ?: '—'),
    'Penandaan data'       => e($r['jenis_data']),
    'Catatan'              => nl2br(e($r['catatan'] ?: '—')),
    'Direkod oleh'         => e(($r['dicipta_nama'] ?? '') ?: 'Data contoh') . ', ' . e(ksDateTime($r['dicipta_pada'])),
];
if ($r['status'] === 'Disahkan') {
    $fields['Disahkan oleh'] = e(($r['disahkan_nama'] ?? '') ?: '—') . ($r['disahkan_pada'] ? ', ' . e(ksDateTime($r['disahkan_pada'])) : '');
}

$ksTitle = (string) $r['no_rujukan'];
$ksBannerPost = routeUrl('waste-recycling-receipt-view', ['id' => $id]);
require dirname(__DIR__, 2) . '/Shared/LayoutStart.php';
?>

                <?= ksSlipHead('Slip Rekod Penerimaan', (string) $r['no_rujukan'], (string) $r['status']) ?>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 no-print">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h3 class="h5 fw-semibold mb-0"><?= e($r['no_rujukan']) ?></h3>
                        <?= ksStatusBadge($r['status']) ?> <?= ksDataBadge($r['jenis_data']) ?>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= e(routeUrl('waste-recycling-receipt')) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Senarai</span></a>
                        <?php if ($view['mayEdit']): ?>
                            <a href="<?= e(routeUrl('waste-recycling-receipt-form', ['id' => $id])) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-pencil" aria-hidden="true"></i><span>Sunting</span></a>
                        <?php endif; ?>
                        <?php if (ksIsAdmin() && ksLate($r)): ?>
                            <a href="<?= e(routeUrl('waste-recycling-compound-form', ['pengusaha_id' => $r['pengusaha_id'], 'kesalahan' => 'Lewat menghantar data / laporan bulanan', 'rujukan' => $r['no_rujukan'] . ' (' . ksPeriod($r['tarikh'], $r['tempoh_tamat']) . ')'])) ?>" class="btn toolbar-ctl toolbar-ctl-outline text-danger"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i><span>Keluarkan Kompaun</span></a>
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
                    <div class="col-12 col-xl-8 d-flex flex-column gap-3 gap-lg-4">
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="ksDetailTitle">
                            <h3 class="h6 fw-semibold mb-3" id="ksDetailTitle">Butiran Rekod</h3>
                            <dl class="row small mb-0">
                                <?php foreach ($fields as $label => $value): ?>
                                    <dt class="col-sm-4 text-muted fw-normal"><?= e($label) ?></dt>
                                    <dd class="col-sm-8"><?= $value ?></dd>
                                <?php endforeach; ?>
                            </dl>
                        </section>

                        <section class="isisa-card p-3 p-md-4" aria-labelledby="ksItemsTitle">
                            <h3 class="h6 fw-semibold mb-3" id="ksItemsTitle">Berat Mengikut Jenis Bahan</h3>
                            <div class="table-responsive">
                                <table class="table table-isisa align-middle mb-0">
                                    <thead><tr><th scope="col">Bahan</th><th scope="col" class="text-end">Diterima (kg)</th><th scope="col" class="text-end">Anggaran CO₂e (kg)</th></tr></thead>
                                    <tbody class="tabular-nums">
                                        <?php foreach ($view['items'] as $i): ?>
                                            <tr>
                                                <th scope="row" class="fw-normal"><?= e($i['nama_bahan']) ?></th>
                                                <td class="text-end"><?= e(ksKg($i['berat_diterima_kg'])) ?></td>
                                                <td class="text-end"><?= e(ksKg((float) $i['berat_diterima_kg'] * (float) $i['faktor_co2'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot><tr class="fw-semibold tabular-nums"><td>Jumlah</td><td class="text-end"><?= e(ksKg($view['total'])) ?></td><td class="text-end"><?= e(ksKg($view['co2'] * 1000)) ?></td></tr></tfoot>
                                </table>
                            </div>
                            <p class="small text-muted mt-2 mb-0">Angka karbon ialah anggaran (berat diterima × faktor bahan) sehingga metodologi rasmi diterima pakai.</p>
                        </section>

                        <section class="isisa-card p-3 p-md-4" aria-labelledby="ksDocsTitle">
                            <h3 class="h6 fw-semibold mb-3" id="ksDocsTitle">Lampiran</h3>
                            <?php if ($view['docs'] === []): ?>
                                <p class="small text-muted mb-0">Tiada lampiran.<?= $view['mayEdit'] ? ' Tambah melalui butang Sunting.' : '' ?></p>
                            <?php else: ?>
                                <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                                    <?php foreach ($view['docs'] as $d): ?>
                                        <li class="d-flex flex-wrap align-items-center gap-2">
                                            <i class="bi <?= $d['mime'] === 'application/pdf' ? 'bi-file-earmark-pdf' : 'bi-file-earmark-image' ?>" aria-hidden="true"></i>
                                            <a href="<?= e(routeUrl('waste-recycling-receipt-document', ['id' => $d['dokumen_id']])) ?>" target="_blank" rel="noopener"><?= e($d['nama_asal']) ?></a>
                                            <span class="text-muted"><?= e(KS_JENIS_DOKUMEN[$d['jenis']] ?? $d['jenis']) ?>, <?= e(number_format(max(1, $d['saiz_bait'] / 1024), 0)) ?> KB, <?= e(ksDate($d['dimuat_naik_pada'])) ?></span>
                                            <?php if ($view['mayEdit']): ?>
                                                <form method="post" class="d-inline no-print">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="dokumen_id" value="<?= e($d['dokumen_id']) ?>">
                                                    <button type="submit" name="aksi" value="padam_lampiran" class="btn btn-link btn-sm text-danger p-0" data-ks-confirm="Lampiran <?= e($d['nama_asal']) ?> akan dipadam." data-ks-confirm-title="Padam lampiran?">Padam</button>
                                                </form>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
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
                                    <textarea id="ksNote" name="ulasan" rows="3" maxlength="255" class="form-control" placeholder="cth. Sila semak semula berat plastik"></textarea>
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

                <?= ksSlipSign(($r['dicipta_nama'] ?? '') ?: $r['nama_pengusaha'], (string) $r['dicipta_pada'], $r['status'] === 'Disahkan' ? ($r['disahkan_nama'] ?? null) : null, $r['status'] === 'Disahkan' ? $r['disahkan_pada'] : null) ?>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__, 2) . '/Shared/LayoutEnd.php';
