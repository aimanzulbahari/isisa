<?php
/** The fields of a record on a Lihat page. Needs: $view['details'] (label => value). */
?>
<dl class="row g-3 mb-0">
    <?php foreach ($view['details'] as $label => $value): ?>
        <div class="<?= in_array($label, ['Premis', 'Nama Premis', 'Catatan', 'Penjelasan Perbezaan', 'Penerima', 'Nota'], true) ? 'col-12' : 'col-6 col-md-4' ?>">
            <dt class="small text-muted fw-normal"><?= e($label) ?></dt>
            <dd class="mb-0 fw-medium text-break tabular-nums<?= preg_match('/^[A-Z]{2,4}-[\d-]+$/', (string) $value) ? ' text-nowrap' : '' ?>"><?= nl2br(e($value)) ?></dd>
        </div>
    <?php endforeach; ?>
</dl>
