<?php
declare(strict_types=1);

/**
 * DateInputs: the "Dari / Hingga" boxes inside the filter form of a list. Needs $view['from'] and
 * $view['to'] (see DateFilter.php).
 *
 * Use: $fwDateOf = 'tarikh terima';   require dirname(__DIR__, 2) . '/Record/DateInputs.php';
 * $fwDateOf names the date that is compared, for screen readers.
 */
?>
<!-- Label dan kotak dikumpul supaya tidak terpisah apabila bar alat membalut -->
<div class="d-flex flex-column flex-sm-row gap-2" role="group" aria-label="Tapis mengikut <?= e($fwDateOf) ?>">
    <div class="toolbar-date-group">
        <label for="filterFrom" class="small fw-semibold text-nowrap mb-0">Dari</label>
        <input type="date" id="filterFrom" name="from" value="<?= e($view['from']) ?>" class="form-control toolbar-ctl">
    </div>
    <div class="toolbar-date-group">
        <label for="filterTo" class="small fw-semibold text-nowrap mb-0">Hingga</label>
        <input type="date" id="filterTo" name="to" value="<?= e($view['to']) ?>" class="form-control toolbar-ctl">
    </div>
</div>
<?php unset($fwDateOf); ?>
