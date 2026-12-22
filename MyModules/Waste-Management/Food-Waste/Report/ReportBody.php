<?php

declare(strict_types=1);

/**
 * ReportBody: the tables and the notes of a report.
 * Shared by Monthly/Monthly.php and Flow/Flow.php. Needs $view['report'] (see ReportTables.php)
 * $view['waiting'] (records that are not verified yet) and $view['waitingLinks'] ([number, what,
 * address of the list] for this period).
 */
?>
<?php foreach ($view['report']['tables'] as $n => $table): ?>
    <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="reportTable<?= $n ?>">
        <h3 class="h6 fw-semibold mb-3" id="reportTable<?= $n ?>"><?= e($table['title']) ?></h3>
        <div class="table-responsive" role="region" aria-labelledby="reportTable<?= $n ?>" tabindex="0">
            <table class="table table-isisa fw-report align-middle mb-0">
                <thead>
                    <tr>
                        <?php foreach ($table['columns'] as [$label, $format]): ?>
                            <th scope="col" <?= $format === 'no' ? 'style="width: 60px;"' : (fwReportIsNumber($format) ? 'class="text-end text-wrap"' : 'style="min-width: 9rem;"') ?>><?= e($label) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    <?php if ($table['rows'] === []): ?>
                        <tr>
                            <td colspan="<?= count($table['columns']) ?>" class="text-center text-muted py-4">Tiada rekod.</td>
                        </tr>
                    <?php endif; ?>
                    <?php $titleCol = $table['columns'][0][1] === 'no' ? 1 : 0;   // the cell that names the row: the card title on phones ?>
                    <?php foreach ($table['rows'] as $row): ?>
                        <tr>
                            <?php foreach ($row as $i => $value): ?>
                                <?php [$label, $format] = $table['columns'][$i]; ?>
                                <?php if ($i === $titleCol): ?>
                                    <td class="fw-title"><?php if ($titleCol === 1): ?><span class="d-md-none"><?= e(fwReportCell($row[0], 'no')) ?> </span><?php endif; ?><?= e(fwReportCell($value, $format)) ?></td>
                                <?php else: ?>
                                    <td class="<?= $format === 'no' ? 'text-muted fw-no' : (fwReportIsNumber($format) ? 'text-end text-nowrap' : '') ?>" data-label="<?= e($label) ?>"><?= e(fwReportCell($value, $format)) ?></td>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($table['total'] !== null && $table['rows'] !== []): ?>
                    <?php
                    [$totalLabel, $totals] = $table['total'];
                    $before = count($table['columns']) - count($totals);
                    ?>
                    <tfoot class="tabular-nums">
                        <tr class="fw-semibold">
                            <th scope="row" colspan="<?= $before ?>" class="fw-title"><?= e($totalLabel) ?></th>
                            <?php foreach ($totals as $i => $value): ?>
                                <td class="text-end text-nowrap" data-label="<?= e($table['columns'][$before + $i][0]) ?>"><?= e(fwReportCell($value, $table['columns'][$before + $i][1])) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    </tfoot>
                <?php endif; ?>
            </table>
        </div>
        <?php if ($table['note'] !== ''): ?>
            <p class="small text-muted mt-3 mb-0"><?= e($table['note']) ?></p>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<section class="isisa-card p-3 p-md-4" aria-labelledby="reportNotes">
    <h3 class="h6 fw-semibold mb-3" id="reportNotes">Cara Angka Dikira</h3>
    <ul class="small text-muted mb-0 ps-3">
        <?php foreach ($view['report']['notes'] as $note): ?>
            <li class="mb-1"><?= e($note) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php if ($view['waiting'] > 0): ?>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <?php foreach ($view['waitingLinks'] as [$count, $label, $url]): ?>
                <?php if ($count > 0): ?>
                    <a href="<?= e($url) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                        <i class="bi bi-list-ul" aria-hidden="true"></i><span>Lihat <?= e(number_format($count)) ?> <?= e($label) ?></span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
            <a href="<?= e(routeUrl('waste-food-review')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                <i class="bi bi-clipboard-check" aria-hidden="true"></i><span>Buka Semakan</span>
            </a>
        </div>
    <?php endif; ?>
</section>
