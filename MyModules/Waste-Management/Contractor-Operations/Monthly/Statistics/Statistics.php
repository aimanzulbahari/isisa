<?php

declare(strict_types=1);

require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/StatisticsController.php';
$view = handleOpkMonthlyStatistics();
$ym = $view['ym'];
$table = $view['table'];
$section = $view['section'];

$pageTitle   = OPK_BAHAGIAN_BULANAN[$section][0];
$pageHeading = OPK_BAHAGIAN_BULANAN[$section][0] . ', ' . opkMonthLabelFull($ym);
$pageIntro   = $table === 'hasil' ? 'Hasil perkhidmatan berbayar kecuali B.' : 'Bantuan logistik inhouse / outsource jabatan.';
require dirname(__DIR__, 2) . '/Shared/LayoutTop.php';
echo opkMonthNav($ym, $section);
echo opkApprovalPanel($ym, $section);
?>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xl-7">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-1">
            <?= opkStatHeader($table, $ym) ?>
            <?= opkStatTable($view['rows'], $table, $table === 'hasil') ?>
            <div class="mt-3"><?= opkStatChart($view['rows'], $table, false) ?></div>
            <p class="small text-muted mt-3 mb-0"><?= $table === 'hasil'
                ? 'Item B (Perkhidmatan Sewaan RORO Panel Sisa Binaan) dikecualikan. Ia dilaporkan berasingan dalam laporan (Kawalan &amp; Penguatkuasaan Sisa Binaan).'
                : 'Jumlah tidak dipaparkan kerana unit setiap baris berbeza (permohonan, tong, lokasi).' ?></p>
        </section>
    </div>
    <div class="col-12 col-xl-5">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-2">
            <?php if ($table === 'hasil'): ?>
                <h2 class="h6 fw-semibold mb-3">Hasil mengikut perkhidmatan (RM)</h2>
                <div class="opk-chart-box"><canvas id="cStat" role="img" aria-label="Graf hasil perkhidmatan berbayar"></canvas></div>
                <dl class="row small mt-3 mb-0 opk-detail">
                    <dt class="col-6">Hasil <?= e(opkMonthLabelFull($ym)) ?></dt><dd class="col-6 fw-bold">RM<?= e(number_format($view['revenue']['bulan'], 2)) ?></dd>
                    <dt class="col-6">Hasil kumulatif</dt><dd class="col-6">RM<?= e(number_format($view['revenue']['kumulatif'], 2)) ?></dd>
                    <dt class="col-6">Permohonan bulan ini</dt><dd class="col-6"><?= e(number_format($view['revenue']['permohonan'])) ?></dd>
                </dl>
            <?php else: ?>
                <h2 class="h6 fw-semibold mb-3">Aktiviti logistik bulan ini</h2>
                <div class="opk-chart-box"><canvas id="cStat" role="img" aria-label="Graf aktiviti logistik bulan ini"></canvas></div>
                <p class="small text-muted mt-2 mb-0">Hanya baris yang ada aktiviti pada bulan ini dipaparkan dalam graf.</p>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php
$pageScripts = '<script>
window.addEventListener("load", function () {
    const d = ' . json_encode($view['chart'], JSON_UNESCAPED_UNICODE) . ';
    const sets = [{ label: d.bulanLabel, data: d.bulan, backgroundColor: "#386641", borderRadius: 4 }];
    if (d.kumulatif) sets.push({ label: "Kumulatif", data: d.kumulatif, backgroundColor: "#a7c957", borderRadius: 4 });
    new Chart(document.getElementById("cStat"), { type: "bar", data: { labels: d.labels, datasets: sets },
        options: { responsive: true, maintainAspectRatio: false, indexAxis: "y", plugins: { legend: { display: !!d.kumulatif, position: "bottom" } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } } });
});
</script>';
require dirname(__DIR__, 2) . '/Shared/LayoutBottom.php';
