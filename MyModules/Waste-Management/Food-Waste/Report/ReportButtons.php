<?php

declare(strict_types=1);

/**
 * ReportButtons: the PDF and Excel links of a report. They use the choices that are shown on
 * the page ($view['exportQuery']). Shared by Monthly/Monthly.php and Flow/Flow.php.
 */
?>
<a href="<?= e(routeUrl('waste-food-report-pdf', $view['exportQuery'])) ?>" class="btn toolbar-ctl toolbar-ctl-outline" target="_blank" rel="noopener">
    <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i><span>Buka PDF<span class="visually-hidden"> (tab baharu)</span></span>
</a>
<?php if ($view['canExcel']): ?>
    <a href="<?= e(routeUrl('waste-food-report-excel', $view['exportQuery'])) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
        <i class="bi bi-file-earmark-excel" aria-hidden="true"></i><span>Muat Turun Excel</span>
    </a>
<?php endif; ?>
