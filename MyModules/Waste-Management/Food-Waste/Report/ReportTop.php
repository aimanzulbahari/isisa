<?php

declare(strict_types=1);

/**
 * ReportTop: the sample data note and the links between the two reports.
 * Shared by Monthly/Monthly.php and Flow/Flow.php.
 */

$reportPages = ['waste-food-report' => 'Laporan Bulanan', 'waste-food-report-flow' => 'Laporan Aliran'];
?>
<!-- Sementara: data contoh, belum daripada database (lihat Report/ReportModel.php) -->
<div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span><?= e(FW_REPORT_SAMPLE_NOTE) ?></span>
</div>

<nav class="page-tabs-wrapper mb-4" aria-label="Jenis laporan">
    <ul class="nav page-tabs">
        <?php foreach ($reportPages as $route => $label): ?>
            <li class="nav-item">
                <a href="<?= e(routeUrl($route)) ?>" class="nav-link<?= currentRoute() === $route ? ' active' : '' ?>" <?= currentRoute() === $route ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
