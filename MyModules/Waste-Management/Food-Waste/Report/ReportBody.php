<?php

declare(strict_types=1);

/**
 * ReportBody: the tables and the notes of a report.
 * Shared by Monthly/Monthly.php and Flow/Flow.php. Needs $view['report'] (see ReportTables.php)
 * and $view['waiting'] (records that are not verified yet).
 */
?>
<?php foreach ($view['report']['tables'] as $n => $table): ?>
    <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="reportTable<?= $n ?>">
        <h3 class="h6 fw-semibold mb-3" id="reportTable<?= $n ?>"><?= e($table['title']) ?></h3>
        <div class="table-responsive" role="region" aria-labelledby="reportTable<?= $n ?>" tabindex="0">
            <table class="table table-isisa align-middle mb-0">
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
                    <?php foreach ($table['rows'] as $row): ?>
                        <tr>
                            <?php foreach ($row as $i => $value): ?>
                                <?php $format = $table['columns'][$i][1]; ?>
                                <td <?= $format === 'no' ? 'class="text-muted"' : (fwReportIsNumber($format) ? 'class="text-end text-nowrap"' : '') ?>><?= e(fwReportCell($value, $format)) ?></td>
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
                            <th scope="row" colspan="<?= $before ?>" class="p-3"><?= e($totalLabel) ?></th>
                            <?php foreach ($totals as $i => $value): ?>
                                <td class="text-end text-nowrap p-3"><?= e(fwReportCell($value, $table['columns'][$before + $i][1])) ?></td>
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
    <h3 class="h6 fw-semibold mb-2" id="reportNotes">Cara Angka Dikira</h3>
    <ul class="small text-muted mb-0 ps-3">
        <?php foreach ($view['report']['notes'] as $note): ?>
            <li class="mb-1"><?= e($note) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php if ($view['waiting'] > 0): ?>
        <a href="<?= e(routeUrl('waste-food-review')) ?>" class="btn toolbar-ctl toolbar-ctl-outline mt-3">
            <i class="bi bi-clipboard-check" aria-hidden="true"></i><span>Buka Semakan</span>
        </a>
    <?php endif; ?>
</section>
