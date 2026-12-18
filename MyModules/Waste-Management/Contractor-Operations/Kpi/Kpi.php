<?php

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/KpiController.php';
$view = handleOpkKpi();
$f = $view['f'];
$J = $view['J'];

$pageTitle   = 'KPI & Prestasi';
$pageHeading = 'Laporan Pencapaian KPI Kontrak';
$pageIntro   = opkKpiFilterText($f) . ' · Dijana ' . date('d/m/Y H:i');
require dirname(__DIR__) . '/Shared/LayoutTop.php';
?>

<section class="isisa-card p-3 p-md-4 mb-4 opk-no-print animate-in delay-1">
    <form method="get" action="<?= e(routeUrl('waste-contractor-kpi')) ?>" id="opkKpiFilter" class="row g-2 align-items-end">
        <div class="col-6 col-md-3 col-xl-2">
            <label for="kDari" class="form-label small fw-medium">Dari</label>
            <input type="date" id="kDari" name="dari" value="<?= e($f['dari']) ?>" class="form-control">
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <label for="kHingga" class="form-label small fw-medium">Hingga</label>
            <input type="date" id="kHingga" name="hingga" value="<?= e($f['hingga']) ?>" class="form-control">
        </div>
        <?php if (!$view['own']): ?>
            <div class="col-12 col-md-6 col-xl-3">
                <label for="kKtr" class="form-label small fw-medium">Kontraktor</label>
                <select id="kKtr" name="kontraktor_id" class="form-select"><?= opkOptions($view['filterList'], $f['kontraktor_id'] ?? '', fn ($r) => $r['nama_kontraktor'], 'Semua kontraktor') ?></select>
            </div>
        <?php endif; ?>
        <div class="col-6 col-md-3 col-xl-2">
            <label for="kJenis" class="form-label small fw-medium">Jenis laporan</label>
            <select id="kJenis" name="jenis" class="form-select"><?= opkTextOptions(OPK_JENIS_LAPORAN, $f['jenis'] ?? '', 'Semua jenis') ?></select>
        </div>
        <div class="col-6 col-md-3 col-xl-3 d-flex align-items-center">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="sah" value="1" id="kSah" <?= $f['sah'] ? 'checked' : '' ?>>
                <label class="form-check-label small" for="kSah">Laporan disahkan sahaja</label>
            </div>
        </div>
        <div class="col-12 d-flex flex-wrap gap-2 mt-2">
            <button type="button" class="btn btn-sm btn-soft" data-range="bulan">Bulan ini</button>
            <button type="button" class="btn btn-sm btn-soft" data-range="bulanlepas">Bulan lepas</button>
            <button type="button" class="btn btn-sm btn-soft" data-range="suku">Suku tahun ini</button>
            <button type="button" class="btn btn-sm btn-soft" data-range="tahun">Tahun ini</button>
            <span class="ms-auto d-flex flex-wrap gap-2">
                <button class="btn btn-primary"><i class="bi bi-bar-chart" aria-hidden="true"></i> Jana</button>
                <a class="btn btn-export btn-export-excel" href="<?= e($view['exportUrl']) ?>"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Excel</a>
                <button type="button" class="btn toolbar-ctl-outline" data-opk-print><i class="bi bi-printer" aria-hidden="true"></i> Cetak / PDF</button>
            </span>
        </div>
    </form>
</section>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xl-7">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-2">
            <h2 class="h6 fw-semibold mb-2">Pencapaian KPI Kontrak</h2>
            <?php foreach (OPK_LABEL_KPI as $k => $lbl): ?>
                <div class="opk-kpi-row"><span class="small fw-medium"><?= e($lbl) ?></span><?= opkKpiBar($J[$k], $view['target']) ?></div>
            <?php endforeach; ?>
            <div class="opk-kpi-row"><span class="small fw-bold">KPI Keseluruhan</span><?= opkKpiBar($J['kpi_purata'], $view['target']) ?></div>
            <p class="small text-muted mt-2 mb-0">Sasaran: <?= e(number_format($view['target'], 0)) ?>%. Hijau = capai sasaran, kuning = kurang &le; 10 mata, merah = jauh di bawah sasaran.</p>
        </section>
    </div>
    <div class="col-12 col-xl-5">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-3">
            <h2 class="h6 fw-semibold mb-3">Ringkasan Operasi</h2>
            <dl class="row small mb-0 opk-detail">
                <dt class="col-5">Laporan</dt><dd class="col-7"><?= e(number_format($J['n_laporan'])) ?> (<?= (int) $J['n_tepat_masa'] ?> tepat masa, <?= (int) $J['n_lengkap'] ?> lengkap bukti)</dd>
                <dt class="col-5">Trip kutipan</dt><dd class="col-7"><?= e(number_format($J['n_trip'])) ?> (<?= e(number_format($J['n_bertiket'])) ?> bertiket timbang)</dd>
                <dt class="col-5">Berat kutipan</dt><dd class="col-7"><?= e(opkTan($J['kutipan'])) ?> tan</dd>
                <dt class="col-5">Diterima fasiliti</dt><dd class="col-7"><?= e(opkTan($J['diterima'])) ?> tan</dd>
                <dt class="col-5">Perbezaan</dt><dd class="col-7"><?= e(opkKg($J['beza_kg'])) ?> kg (<?= $J['beza_peratus'] !== null ? e(sprintf('%+.2f%%', $J['beza_peratus'])) : '-' ?>)</dd>
                <dt class="col-5">Jarak perjalanan</dt><dd class="col-7"><?= e(number_format($J['jarak_km'])) ?> km</dd>
            </dl>
        </section>
    </div>
</div>

<section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-3">
    <h2 class="h6 fw-semibold mb-3">KPI Mengikut Kontraktor</h2>
    <div class="table-responsive">
        <table class="table table-isisa align-middle small">
            <thead>
                <tr><th>Kontraktor</th><th class="text-end">Laporan</th><th class="text-end">Trip</th><th class="text-end">Kutipan (t)</th><th class="text-end">Beza Tiket</th>
                    <?php foreach (OPK_LABEL_KPI as $lbl): ?><th><?= e($lbl) ?></th><?php endforeach; ?><th>Keseluruhan</th></tr>
            </thead>
            <tbody>
                <?php foreach ($view['K']['ikut_kontraktor'] as $kid => $v): $s = (float) ($view['contractors'][$kid]['sasaran_kpi'] ?? 90); ?>
                    <tr>
                        <td><b><?= e($view['contractors'][$kid]['nama_kontraktor'] ?? '-') ?></b><div class="text-muted">Sasaran <?= e(number_format($s, 0)) ?>%</div></td>
                        <td class="text-end tabular-nums"><?= (int) $v['n_laporan'] ?></td>
                        <td class="text-end tabular-nums"><?= e(number_format($v['n_trip'])) ?></td>
                        <td class="text-end tabular-nums"><?= e(opkTan($v['kutipan'], 1)) ?></td>
                        <td class="text-end tabular-nums<?= $v['beza_peratus'] !== null && abs($v['beza_peratus']) > OPK_TOLERANSI_BERAT * 100 ? ' text-danger' : '' ?>"><?= $v['beza_peratus'] !== null ? e(sprintf('%+.2f%%', $v['beza_peratus'])) : '-' ?></td>
                        <?php foreach (array_keys(OPK_LABEL_KPI) as $k): ?><td style="min-width:150px"><?= opkKpiBar($v[$k], $s) ?></td><?php endforeach; ?>
                        <td style="min-width:150px"><?= opkKpiBar($v['kpi_purata'], $s) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$view['K']['ikut_kontraktor']): ?><tr><td colspan="10" class="text-center text-muted py-4">Tiada laporan dalam tempoh ini.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xl-6">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-4">
            <h2 class="h6 fw-semibold mb-3">Trend KPI Bulanan (%)</h2>
            <div class="opk-chart-box"><canvas id="cKpi" role="img" aria-label="Trend KPI bulanan"></canvas></div>
        </section>
    </div>
    <div class="col-12 col-xl-6">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-4">
            <h2 class="h6 fw-semibold mb-3">Kutipan vs Diterima Fasiliti (tan)</h2>
            <div class="opk-chart-box"><canvas id="cBerat" role="img" aria-label="Kutipan berbanding diterima fasiliti"></canvas></div>
        </section>
    </div>
</div>

<section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-5">
    <h2 class="h6 fw-semibold mb-3">Ringkasan Bulanan</h2>
    <div class="table-responsive">
        <table class="table table-isisa align-middle small">
            <thead>
                <tr><th>Bulan</th><th class="text-end">Laporan</th><th class="text-end">Trip</th><th class="text-end">Kutipan (kg)</th><th class="text-end">Diterima (kg)</th><th class="text-end">Beza</th>
                    <?php foreach (OPK_LABEL_KPI as $lbl): ?><th class="text-end"><?= e($lbl) ?></th><?php endforeach; ?></tr>
            </thead>
            <tbody>
                <?php foreach ($view['K']['ikut_bulan'] as $ym => $v): ?>
                    <tr>
                        <td><?= e(opkMonthLabel($ym)) ?></td>
                        <td class="text-end tabular-nums"><?= (int) $v['n_laporan'] ?></td>
                        <td class="text-end tabular-nums"><?= (int) $v['n_trip'] ?></td>
                        <td class="text-end tabular-nums"><?= e(opkKg($v['kutipan'])) ?></td>
                        <td class="text-end tabular-nums"><?= e(opkKg($v['diterima'])) ?></td>
                        <td class="text-end tabular-nums"><?= $v['beza_peratus'] !== null ? e(sprintf('%+.2f%%', $v['beza_peratus'])) : '-' ?></td>
                        <?php foreach (array_keys(OPK_LABEL_KPI) as $k): ?><td class="text-end tabular-nums"><?= $v[$k] !== null ? e(number_format($v[$k], 1)) . '%' : '-' ?></td><?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="small text-muted mb-0">Laporan dikira mengikut bulan tarikh tamat tempoh laporan.</p>
</section>

<?php
$pageScripts = '<script>
window.addEventListener("load", function () {
    const d = ' . json_encode($view['chart']) . ';
    const line = (label, data, color) => ({ label, data, borderColor: color, backgroundColor: color, tension: .3, spanGaps: true });
    new Chart(document.getElementById("cKpi"), {
        type: "line",
        data: { labels: d.labels, datasets: [
            line("Ketepatan Laporan", d.tepat, "#386641"), line("Ketepatan Masa", d.masa, "#1d4e89"),
            line("Kelengkapan Bukti", d.bukti, "#d97706"), line("Pematuhan Kontrak", d.patuh, "#6a994e")
        ]},
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } }, scales: { y: { suggestedMin: 60, max: 100 } } }
    });
    new Chart(document.getElementById("cBerat"), {
        type: "bar",
        data: { labels: d.labels, datasets: [
            { label: "Dilaporkan kontraktor", data: d.kutipan, backgroundColor: "#386641", borderRadius: 4 },
            { label: "Diterima fasiliti", data: d.diterima, backgroundColor: "#a7c957", borderRadius: 4 }
        ]},
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } }, scales: { y: { beginAtZero: true } } }
    });
});
</script>';
require dirname(__DIR__) . '/Shared/LayoutBottom.php';
