<?php

declare(strict_types=1);

/**
 * ReportChangesNote: says that the figures changed after the period of the report ended.
 * Shared by Monthly/Monthly.php and Flow/Flow.php. Needs $view['changes'] (fwReportChanges()).
 */
?>
<?php if ($view['changes'] !== []): ?>
    <div class="alert alert-warning small mb-4" role="note" aria-labelledby="reportChangedTitle">
        <p class="fw-semibold mb-1" id="reportChangedTitle"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> <?= e(FW_REPORT_CHANGED_TITLE) ?></p>
        <p class="mb-2">Jika laporan ini sudah dihantar, bandingkan semula dengan salinan yang dihantar.</p>
        <details>
            <summary class="fw-semibold">Lihat <?= count($view['changes']) ?> pembetulan</summary>
            <ul class="mt-2 mb-0 ps-3">
                <?php foreach ($view['changes'] as $c): ?>
                    <li class="mb-1">
                        <a href="<?= e($c['url']) ?>" class="alert-link"><?= e($c['id']) ?></a><?= $c['date'] !== '' ? ' (' . e(fwReportDate($c['date'])) . ')' : '' ?>: <?= e($c['changes']) ?>.
                        <span class="d-block"><?= e($c['who']) ?>, <?= e(fwDate('d M Y, H:i', $c['at'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </details>
    </div>
<?php endif; ?>
