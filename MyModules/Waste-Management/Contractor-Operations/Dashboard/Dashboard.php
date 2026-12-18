<?php

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/DashboardController.php';
$view = handleOpkDashboard();
$J = $view['J'];

$pageTitle   = 'Dashboard Operasi';
$pageHeading = 'Operasi & Kontraktor';
$pageIntro   = 'Aliran: operator / kontraktor menghantar, penyelia menyemak, pegawai MBSA mengesahkan. Hanya laporan disahkan dikira dalam KPI.';
$pageActions = ($view['canFill'] ? '<a class="btn btn-primary" href="' . e(routeUrl('waste-contractor-report-form')) . '"><i class="bi bi-plus-lg" aria-hidden="true"></i> Hantar laporan operasi</a>' : '')
    . '<a class="btn toolbar-ctl-outline" href="' . e(routeUrl('waste-contractor-report')) . '"><i class="bi bi-list-ul" aria-hidden="true"></i> Senarai laporan</a>';
require dirname(__DIR__) . '/Shared/LayoutTop.php';
?>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xl-7">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-1" aria-labelledby="opkTaskTitle">
            <p class="small text-muted mb-1">Hari ini, <?= e(opkDate(date('Y-m-d'))) ?></p>
            <h2 class="h5 fw-bold mb-3" id="opkTaskTitle"><?= e($view['taskTitle']) ?></h2>
            <ul class="list-unstyled mb-0 opk-list-compact">
                <?php foreach (array_slice($view['tasks'], 0, 6) as $r):
                    $late = !$r['tarikh_dihantar'] && $r['tarikh_akhir'] < date('Y-m-d'); ?>
                    <li class="d-flex align-items-start gap-2">
                        <span class="opk-dot <?= $late || $r['status'] === 'Perlu Pembetulan' ? 'opk-dot-danger' : 'opk-dot-warning' ?> mt-2" aria-hidden="true"></span>
                        <a class="flex-grow-1 text-decoration-none text-reset" href="<?= e(routeUrl('waste-contractor-report-view', ['id' => $r['laporan_id']])) ?>">
                            <span class="fw-semibold d-block"><?= e(($r['no_rujukan'] ?: 'Draf laporan ' . $r['jenis_laporan']) . ', ' . $r['nama_kontraktor']) ?></span>
                            <span class="small text-muted"><?= e($r['jenis_laporan']) ?>, <?= e(opkDate($r['tempoh_mula'])) ?><?= $r['tempoh_mula'] !== $r['tempoh_tamat'] ? ' hingga ' . e(opkDate($r['tempoh_tamat'])) : '' ?>,
                                tarikh akhir <?= e(opkDate($r['tarikh_akhir'])) ?><?= $late ? ', <b class="text-danger">lewat</b>' : '' ?></span>
                        </a>
                        <?= opkStatusBadge($r['status']) ?>
                    </li>
                <?php endforeach; ?>
                <?php if (count($view['tasks']) > 6): ?>
                    <li><a class="small" href="<?= e(routeUrl('waste-contractor-report')) ?>">+ <?= count($view['tasks']) - 6 ?> lagi dalam senarai laporan</a></li>
                <?php elseif (!$view['tasks']): ?>
                    <li class="small text-muted">Senarai kosong. Laporan baharu akan muncul di sini.</li>
                <?php endif; ?>
            </ul>
        </section>
    </div>
    <div class="col-12 col-xl-5">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-2" aria-labelledby="opkKpiTitle">
            <div class="table-head mb-2">
                <div>
                    <h2 class="h6 fw-semibold mb-1" id="opkKpiTitle">Pencapaian KPI kontrak</h2>
                    <p class="small text-muted mb-0"><?= e($view['year']) ?>, laporan disahkan</p>
                </div>
                <a class="small" href="<?= e(routeUrl('waste-contractor-kpi')) ?>">Butiran KPI <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <?php foreach (OPK_LABEL_KPI as $k => $lbl): ?>
                <div class="opk-kpi-row"><span class="small fw-medium"><?= e($lbl) ?></span><?= opkKpiBar($J[$k], $view['avgTarget']) ?></div>
            <?php endforeach; ?>
            <p class="small text-muted mt-2 mb-0">Garisan menegak = sasaran purata kontrak (<?= e(number_format($view['avgTarget'], 0)) ?>%). Ketepatan Laporan: beza berat &le; <?= OPK_TOLERANSI_BERAT * 100 ?>% daripada tiket timbang fasiliti.</p>
        </section>
    </div>
</div>

<section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan tahun <?= e($view['year']) ?>">
    <?= opkStatCard('bi-file-earmark-check', e(number_format($J['n_laporan'])), 'Laporan disahkan ' . $view['year'], e(number_format($J['n_trip']) . ' trip, ' . opkTan($J['kutipan']) . ' tan dikutip'), 1) ?>
    <?= opkStatCard('bi-speedometer2', $J['kpi_purata'] !== null ? e(number_format($J['kpi_purata'], 1)) . '<small class="fs-6">%</small>' : '-', 'KPI purata', 'Sasaran purata ' . e(number_format($view['avgTarget'], 0)) . '%', 2) ?>
    <?= opkStatCard('bi-hourglass-split', e(number_format((int) ($view['status']['Dihantar'] ?? 0))), 'Menunggu semakan', 'Laporan dihantar, belum disemak', 3) ?>
    <?= opkStatCard('bi-clipboard-check', e(number_format((int) ($view['status']['Disemak'] ?? 0))), 'Menunggu pengesahan', 'Sudah disemak penyelia', 4) ?>
    <?= opkStatCard('bi-alarm', e(number_format($view['overdue'])), 'Lewat belum dihantar', 'Melepasi tarikh akhir', 5, $view['overdue'] ? 'danger' : '') ?>
</section>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xl-7">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-2">
            <div class="table-head mb-3">
                <h2 class="h6 fw-semibold mb-0">Kutipan berbanding diterima fasiliti (tan)</h2>
                <form method="get" action="<?= e(routeUrl('waste-contractor-dashboard')) ?>">
                    <label for="pilihTahun" class="visually-hidden">Tahun</label>
                    <select id="pilihTahun" name="tahun" class="form-select form-select-sm toolbar-ctl toolbar-select" data-opk-autosubmit>
                        <?php foreach ($view['years'] as $t): ?><option <?= $t === $view['year'] ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="opk-chart-box"><canvas id="cBerat" aria-label="Carta kutipan berbanding diterima fasiliti, tan" role="img"></canvas></div>
        </section>
    </div>
    <div class="col-12 col-xl-5">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-3">
            <div class="table-head mb-3">
                <h2 class="h6 fw-semibold mb-0">KPI keseluruhan mengikut kontraktor</h2>
                <a class="small" href="<?= e(routeUrl('waste-contractor-kpi')) ?>">Butiran</a>
            </div>
            <div class="table-responsive">
                <table class="table table-isisa align-middle small mb-0">
                    <thead><tr><th>Kontraktor</th><th class="text-end">Laporan</th><th>KPI purata</th></tr></thead>
                    <tbody>
                        <?php foreach ($view['K']['ikut_kontraktor'] as $kid => $v): ?>
                            <tr>
                                <td><a href="<?= e(routeUrl('waste-contractor-kpi', ['kontraktor_id' => $kid, 'dari' => $view['K']['penapis']['dari'], 'hingga' => $view['K']['penapis']['hingga'], 'sah' => 1])) ?>"><?= e($view['contractors'][$kid]['nama_kontraktor'] ?? '-') ?></a></td>
                                <td class="text-end tabular-nums"><?= (int) $v['n_laporan'] ?></td>
                                <td style="min-width:180px"><?= opkKpiBar($v['kpi_purata'], (float) ($view['contractors'][$kid]['sasaran_kpi'] ?? 90)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$view['K']['ikut_kontraktor']): ?><tr><td colspan="3" class="text-center text-muted py-4">Tiada laporan disahkan.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-4">
    <div class="table-head mb-3">
        <h2 class="h6 fw-semibold mb-0">Laporan terkini</h2>
        <a class="small" href="<?= e(routeUrl('waste-contractor-report')) ?>">Semua laporan</a>
    </div>
    <div class="table-responsive">
        <table class="table table-isisa align-middle small mb-0">
            <thead><tr><th>No. rujukan</th><th>Jenis</th><th>Kontraktor</th><th>Tempoh</th><th class="text-end">Kutipan (kg)</th><th>Masa</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($view['recent'] as $r): ?>
                    <tr>
                        <td><a class="fw-semibold" href="<?= e(routeUrl('waste-contractor-report-view', ['id' => $r['laporan_id']])) ?>"><?= e($r['no_rujukan']) ?></a></td>
                        <td><?= e($r['jenis_laporan']) ?></td>
                        <td><?= e($r['nama_kontraktor']) ?></td>
                        <td class="text-nowrap"><?= e(opkDate($r['tempoh_mula'])) ?><?= $r['tempoh_mula'] !== $r['tempoh_tamat'] ? ' &ndash; ' . e(opkDate($r['tempoh_tamat'])) : '' ?></td>
                        <td class="text-end tabular-nums"><?= e(opkKg($r['kutipan'])) ?></td>
                        <td><?= opkTimeliness($r) ?></td>
                        <td><?= opkStatusBadge($r['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$view['recent']): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada laporan dihantar.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
$pageScripts = '<script>
window.addEventListener("load", function () {
    const d = ' . json_encode($view['chart']) . ';
    new Chart(document.getElementById("cBerat"), {
        type: "bar",
        data: { labels: d.labels, datasets: [
            { label: "Dilaporkan kontraktor", data: d.kutipan, backgroundColor: "#386641", borderRadius: 4 },
            { label: "Diterima fasiliti (tiket)", data: d.diterima, backgroundColor: "#a7c957", borderRadius: 4 }
        ]},
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } },
            scales: { x: { grid: { display: false } }, y: { beginAtZero: true, title: { display: true, text: "tan" } } } }
    });
});
</script>';
require dirname(__DIR__) . '/Shared/LayoutBottom.php';
