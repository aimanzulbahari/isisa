<?php

declare(strict_types=1);

require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/ViewController.php';
$view = handleOpkReportView();
$r = $view['r'];
$sum = $view['sum'];
$id = (int) $r['laporan_id'];

$pageTitle   = $r['no_rujukan'];
$pageHeading = 'Laporan ' . $r['jenis_laporan'] . ': ' . $r['no_rujukan'];
$pageIntro   = $r['kod_kontraktor'] . ' - ' . $r['nama_kontraktor'];
$pageActions = '<a href="' . e(routeUrl('waste-contractor-report')) . '" class="btn toolbar-ctl-outline"><i class="bi bi-arrow-left" aria-hidden="true"></i> Senarai</a>'
    . ($view['canEdit'] ? '<a class="btn btn-soft" href="' . e(routeUrl('waste-contractor-report-form', ['id' => $id])) . '"><i class="bi bi-pencil" aria-hidden="true"></i> Sunting</a>' : '')
    . '<button type="button" class="btn toolbar-ctl-outline" data-opk-print><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>';
require dirname(__DIR__, 2) . '/Shared/LayoutTop.php';
?>

<?php if ($r['status'] === 'Disahkan'): ?>
    <div class="alert alert-success d-flex gap-2 animate-in" role="status"><i class="bi bi-patch-check-fill alert-icon" aria-hidden="true"></i>
        <div>Laporan ini telah <b>disahkan oleh MBSA</b> dan disimpan sebagai rekod rasmi untuk analisis &amp; KPI.</div></div>
<?php endif; ?>
<?php if ($r['status'] === 'Perlu Pembetulan' && $r['ulasan_semakan']): ?>
    <div class="alert alert-warning d-flex gap-2 animate-in" role="status"><i class="bi bi-arrow-return-left alert-icon" aria-hidden="true"></i>
        <div>Perlu pembetulan: <b><?= e($r['ulasan_semakan']) ?></b></div></div>
<?php endif; ?>

<section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan laporan">
    <?= opkStatCard('bi-truck', e(opkKg($sum['kutipan'])) . ' <small class="fs-6 text-muted">kg</small>', 'Berat kutipan', e(count($view['trips']) . ' trip, ' . number_format($sum['km']) . ' km'), 1) ?>
    <?= opkStatCard('bi-receipt', e(opkKg($sum['diterima'])) . ' <small class="fs-6 text-muted">kg</small>', 'Diterima fasiliti', 'Beza ' . e($view['diffPct'] !== null ? sprintf('%+.2f%%', $view['diffPct']) : '-'), 2) ?>
    <?= opkStatCard('bi-exclamation-triangle', (string) $sum['luar_toleransi'], 'Trip luar toleransi (>' . (OPK_TOLERANSI_BERAT * 100) . '%)', e($sum['tanpa_tiket'] . ' trip tanpa tiket'), 3, $sum['luar_toleransi'] ? 'danger' : '') ?>
    <?= opkStatCard('bi-shield-exclamation', (string) $sum['tak_patuh'], 'Trip tidak patuh kontrak', e($sum['lebih_kapasiti'] . ' melebihi kapasiti'), 4, $sum['tak_patuh'] ? 'warning' : '') ?>
    <?= opkStatCard('bi-folder-check', $view['complete'] ? 'Lengkap' : 'Tidak lengkap', 'Kelengkapan bukti', e(count($view['docs']) . ' fail dilampirkan'), 5, $view['complete'] ? 'success' : 'danger') ?>
</section>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xl-7">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-1">
            <h2 class="h6 fw-semibold mb-3">Maklumat Laporan</h2>
            <dl class="row small mb-0 opk-detail">
                <dt class="col-sm-4">No. Rujukan</dt><dd class="col-sm-8 fw-semibold"><?= e($r['no_rujukan']) ?></dd>
                <dt class="col-sm-4">Jenis Laporan</dt><dd class="col-sm-8"><?= e($r['jenis_laporan']) ?></dd>
                <dt class="col-sm-4">Operator / Kontraktor</dt><dd class="col-sm-8"><?= e($r['kod_kontraktor'] . ' - ' . $r['nama_kontraktor']) ?> <span class="text-muted">(<?= e($r['no_kontrak'] ?: '-') ?>)</span></dd>
                <dt class="col-sm-4">Tempoh</dt><dd class="col-sm-8"><?= e(opkDate($r['tempoh_mula'])) ?><?= $r['tempoh_mula'] !== $r['tempoh_tamat'] ? ' hingga ' . e(opkDate($r['tempoh_tamat'])) : '' ?></dd>
                <dt class="col-sm-4">Tarikh Akhir Hantar</dt><dd class="col-sm-8"><?= e(opkDate($r['tarikh_akhir'])) ?></dd>
                <dt class="col-sm-4">Dihantar Pada</dt><dd class="col-sm-8"><?= e(opkDateTime($r['tarikh_dihantar'])) ?> <?= opkTimeliness($r) ?></dd>
                <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= opkStatusBadge($r['status']) ?></dd>
                <dt class="col-sm-4">Disemak</dt><dd class="col-sm-8"><?= $r['disemak_pada'] ? e(($r['nama_penyemak'] ?? '-') . ', ' . opkDateTime($r['disemak_pada'])) : '-' ?></dd>
                <dt class="col-sm-4">Disahkan</dt><dd class="col-sm-8"><?= $r['disahkan_pada'] ? e(($r['nama_pengesah'] ?? '-') . ', ' . opkDateTime($r['disahkan_pada'])) : '-' ?></dd>
                <dt class="col-sm-4">Ringkasan</dt><dd class="col-sm-8"><?= nl2br(e($r['ringkasan'] ?: '-')) ?></dd>
            </dl>
        </section>
    </div>
    <div class="col-12 col-xl-5 d-flex flex-column gap-3 gap-lg-4">
        <section class="isisa-card p-3 p-md-4 animate-in delay-2 opk-no-print">
            <h2 class="h6 fw-semibold mb-3">Tindakan</h2>
            <?php if ($view['actions']): ?>
                <form method="post" action="<?= e(routeUrl('waste-contractor-report-view', ['id' => $id])) ?>" class="d-grid gap-2">
                    <?= csrfField() ?><input type="hidden" name="id" value="<?= $id ?>">
                    <?php if (in_array('hantar', $view['actions'], true)): ?>
                        <button class="btn btn-primary" name="aksi" value="hantar"><i class="bi bi-send" aria-hidden="true"></i> Hantar Laporan</button>
                        <?php if ($r['status'] === 'Draf'): ?>
                            <button class="btn btn-danger-soft" name="aksi" value="padam" data-opk-confirm="Padam draf laporan ini? Tindakan ini tidak boleh dibatalkan."><i class="bi bi-trash" aria-hidden="true"></i> Padam Draf</button>
                        <?php endif; ?>
                    <?php else: ?>
                        <label class="small fw-medium" for="ulasan">Ulasan semakan (wajib jika dipulangkan)</label>
                        <textarea name="ulasan" id="ulasan" rows="2" maxlength="250" class="form-control" placeholder="cth: Lampirkan tiket timbang trip 3"></textarea>
                        <?php if (in_array('semak', $view['actions'], true)): ?>
                            <button class="btn btn-primary" name="aksi" value="semak"><i class="bi bi-clipboard-check" aria-hidden="true"></i> Sahkan Semakan (Penyelia)</button>
                        <?php else: ?>
                            <button class="btn btn-primary" name="aksi" value="sahkan" data-opk-confirm="Sahkan dan terima laporan ini sebagai rekod rasmi MBSA?"><i class="bi bi-patch-check" aria-hidden="true"></i> Sahkan Laporan (MBSA)</button>
                        <?php endif; ?>
                        <button class="btn btn-soft" name="aksi" value="pulang"><i class="bi bi-arrow-return-left" aria-hidden="true"></i> Pulangkan untuk Pembetulan</button>
                    <?php endif; ?>
                </form>
            <?php else: ?>
                <p class="small text-muted mb-0"><?= e(['Dihantar' => 'Menunggu semakan penyelia.', 'Disemak' => 'Menunggu pengesahan pegawai MBSA.',
                    'Disahkan' => 'Tiada tindakan - laporan telah disahkan.'][$r['status']] ?? 'Peranan anda tidak mempunyai tindakan bagi laporan ini.') ?></p>
            <?php endif; ?>
            <?php $u = ['Draf' => 0, 'Perlu Pembetulan' => 0, 'Dihantar' => 1, 'Disemak' => 2, 'Disahkan' => 3]; ?>
            <ol class="opk-workflow mt-3 mb-0" aria-label="Aliran pengesahan">
                <?php foreach (['Dihantar' => 'Dihantar', 'Disemak' => 'Disemak Penyelia', 'Disahkan' => 'Disahkan MBSA'] as $s => $lbl): ?>
                    <li class="<?= $u[$r['status']] >= $u[$s] ? 'on' : '' ?>"><?= e($lbl) ?></li>
                <?php endforeach; ?>
            </ol>
        </section>
        <section class="isisa-card p-3 p-md-4 animate-in delay-3">
            <h2 class="h6 fw-semibold mb-3">Bukti &amp; Dokumen</h2>
            <?php if (!$view['docs']): ?><p class="small text-muted mb-0">Tiada dokumen dilampirkan.</p><?php endif; ?>
            <div class="opk-doc-gallery">
                <?php foreach ($view['docs'] as $d): $url = routeUrl('waste-contractor-report-document', ['id' => $d['dokumen_id']]); ?>
                    <a class="opk-doc-item" href="<?= e($url) ?>" target="_blank" rel="noopener" title="<?= e($d['nama_asal']) ?>">
                        <?php if (str_starts_with((string) $d['mime'], 'image/')): ?>
                            <img src="<?= e($url) ?>" alt="<?= e($d['jenis']) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="opk-doc-pdf"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> PDF</span>
                        <?php endif; ?>
                        <span class="small"><?= e($d['jenis']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</div>

<section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-3">
    <div class="table-head mb-3">
        <div>
            <h2 class="h6 fw-semibold mb-1">Rekod Kutipan &amp; Perbandingan dengan Fasiliti</h2>
            <p class="small text-muted mb-0">Beza = (berat kontraktor &minus; berat tiket timbang) &divide; berat tiket. Baris berwarna perlu perhatian penyelia.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-isisa align-middle small">
            <thead>
                <tr><th>#</th><th>Tarikh / Masa</th><th>Kenderaan</th><th>Laluan / Lokasi</th><th>Jenis</th><th class="text-end">Kutipan (kg)</th>
                    <th>Fasiliti / Tiket</th><th class="text-end">Diterima (kg)</th><th class="text-end">Beza</th><th class="text-end">km</th><th>Semakan</th></tr>
            </thead>
            <tbody>
                <?php foreach ($view['trips'] as $n => $t): ?>
                    <tr class="<?= $t['luar'] || !$t['patuh'] ? 'opk-row-flag' : '' ?>">
                        <td><?= $n + 1 ?></td>
                        <td class="text-nowrap"><?= e(opkDate($t['tarikh'])) ?><div class="text-muted"><?= e(substr((string) $t['masa_mula'], 0, 5)) ?><?= $t['masa_tamat'] ? '&ndash;' . e(substr((string) $t['masa_tamat'], 0, 5)) : '' ?></div></td>
                        <td><?= e($t['no_plat']) ?><div class="text-muted">kapasiti <?= e(opkKg($t['kapasiti_kg'])) ?></div></td>
                        <td><?= e($t['kod_laluan'] ?? '-') ?><div class="text-muted"><?= e($t['nama_kawasan'] ?? '') ?></div></td>
                        <td><?= e($t['jenis_sisa']) ?></td>
                        <td class="text-end tabular-nums"><?= e(opkKg($t['berat_kutipan_kg'])) ?></td>
                        <td><?= e($t['nama_fasiliti'] ?? '-') ?><div class="text-muted"><?= e($t['no_tiket_timbang'] ?: 'tiada tiket') ?></div></td>
                        <td class="text-end tabular-nums"><?= $t['berat_diterima_kg'] !== null ? e(opkKg($t['berat_diterima_kg'])) : '-' ?></td>
                        <td class="text-end tabular-nums<?= $t['luar'] ? ' text-danger fw-semibold' : '' ?>"><?= $t['beza'] !== null ? e(sprintf('%+.1f%%', $t['beza'] * 100)) : '-' ?></td>
                        <td class="text-end tabular-nums"><?= $t['odometer_tamat'] !== null && $t['odometer_mula'] !== null ? (int) $t['odometer_tamat'] - (int) $t['odometer_mula'] : '-' ?></td>
                        <td>
                            <?= $t['luar'] ? '<span class="badge-status badge-status-danger">Beza &gt; ' . (OPK_TOLERANSI_BERAT * 100) . '%</span> ' : '' ?>
                            <?= $t['lebih'] ? '<span class="badge-status badge-status-warning">Lebih kapasiti</span> ' : '' ?>
                            <?= !$t['patuh'] && !$t['lebih'] ? '<span class="badge-status badge-status-warning">Tidak patuh</span> ' : '' ?>
                            <?= !$t['no_tiket_timbang'] ? '<span class="badge-status badge-status-neutral">Tiada tiket</span> ' : '' ?>
                            <?= !$t['luar'] && $t['patuh'] && $t['no_tiket_timbang'] ? '<span class="badge-status badge-status-success">OK</span>' : '' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="opk-total-row"><th colspan="5">Jumlah</th><th class="text-end tabular-nums"><?= e(opkKg($sum['kutipan'])) ?></th><th></th>
                    <th class="text-end tabular-nums"><?= e(opkKg($sum['diterima'])) ?></th>
                    <th class="text-end tabular-nums"><?= $view['diffPct'] !== null ? e(sprintf('%+.1f%%', $view['diffPct'])) : '-' ?></th>
                    <th class="text-end tabular-nums"><?= e(number_format($sum['km'])) ?></th><th></th></tr>
            </tfoot>
        </table>
    </div>
</section>

<section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-4">
    <h2 class="h6 fw-semibold mb-3">Jejak Audit</h2>
    <?php if (!$view['audit']): ?>
        <p class="small text-muted mb-0">Tiada log audit (data contoh diimport terus).</p>
    <?php else: ?>
        <div class="timeline">
            <?php foreach ($view['audit'] as $a): ?>
                <div class="timeline-item">
                    <span class="timeline-dot timeline-dot-success" aria-hidden="true"></span>
                    <div class="timeline-content">
                        <div class="timeline-title"><?= e($a['label']) ?></div>
                        <div class="timeline-meta small text-muted"><?= e(opkDateTime($a['masa'])) ?> · <?= e($a['nama']) ?></div>
                        <?php if ($a['butiran'] !== ''): ?><div class="timeline-desc small"><?= e($a['butiran']) ?></div><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require dirname(__DIR__, 2) . '/Shared/LayoutBottom.php'; ?>
