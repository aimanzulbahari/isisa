<?php

declare(strict_types=1);

/**
 * ReportTop: the links between the two reports (as tabs) and the sample data note.
 * Shared by Monthly/Monthly.php and Flow/Flow.php.
 */

$reportPages = ['waste-food-report' => ['Laporan Bulanan', 'bi-calendar3'], 'waste-food-report-flow' => ['Laporan Aliran', 'bi-diagram-3']];
?>
<nav class="page-tabs-wrapper mb-4 animate-in delay-1" aria-label="Jenis laporan">
    <ul class="nav page-tabs">
        <?php foreach ($reportPages as $route => [$label, $icon]): ?>
            <li class="nav-item">
                <a href="<?= e(routeUrl($route)) ?>" class="nav-link d-inline-flex align-items-center gap-2<?= currentRoute() === $route ? ' active' : '' ?>" <?= currentRoute() === $route ? 'aria-current="page"' : '' ?>><i class="bi <?= e($icon) ?> d-none d-sm-inline" aria-hidden="true"></i><span><?= e($label) ?></span></a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>

<!-- Sementara: data contoh, belum daripada database (lihat Report/ReportModel.php) -->
<div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span><?= e(FW_REPORT_SAMPLE_NOTE) ?></span>
</div>
