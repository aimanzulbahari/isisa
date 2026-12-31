<?php
/**
 * Error, warning and success messages from the server stay on the page until the user moves on (WCAG 3.3.1, 2.2.1):
 * a toast disappears after a few seconds, and a success message often carries the new record's ID.
 * Info messages still show as toasts. Placed after the breadcrumbs on every page of the module;
 * fw-forms.js moves focus to the first error or warning. A success message is announced (role=status) without moving focus.
 */
$fwAlerts = array_values(array_filter($view['flash'] ?? [], fn ($flash) => in_array($flash['type'] ?? '', ['error', 'warning'], true)));
$fwDone   = array_values(array_filter($view['flash'] ?? [], fn ($flash) => ($flash['type'] ?? '') === 'success'));
// The field a refused save is about (Record/FieldError.php): read once, then forgotten
$fwField  = is_string($_SESSION['fw_error_field'] ?? null) ? $_SESSION['fw_error_field'] : '';
unset($_SESSION['fw_error_field']);
// List dates typed the wrong way round (Record/DateFilter.php swaps them): say so
$fwSwapped = function_exists('fwListDate') && fwListDate('from') !== '' && fwListDate('to') !== '' && fwListDate('from') > fwListDate('to');
?>
<?php if ($fwSwapped): ?>
    <div class="alert alert-info d-flex align-items-start gap-2 mb-3 mb-lg-4" role="status">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span>Tarikh Dari selepas tarikh Hingga, jadi kedua-dua tarikh ditukar: dipaparkan <?= e(date('d/m/Y', strtotime(fwListDate('to')))) ?> hingga <?= e(date('d/m/Y', strtotime(fwListDate('from')))) ?>.</span>
    </div>
<?php endif; ?>
<?php if (is_string($view['monthNote'] ?? null)): ?>
    <!-- Bulan yang diminta tiada laporan: nyatakan bulan yang dipaparkan (Laporan Bulanan) -->
    <div class="alert alert-info d-flex align-items-start gap-2 mb-3 mb-lg-4" role="status">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span><?= e($view['monthNote']) ?></span>
    </div>
<?php endif; ?>
<?php foreach ($fwDone as $fwFlash): ?>
    <div class="alert alert-success alert-dismissible d-flex align-items-start gap-2 mb-3 mb-lg-4" role="status">
        <i class="bi bi-check-circle" aria-hidden="true"></i>
        <span><?= e((string) $fwFlash['message']) ?></span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup mesej"></button>
    </div>
<?php endforeach; ?>
<?php foreach ($fwAlerts as $fwI => $fwFlash): ?>
    <div class="alert alert-<?= $fwFlash['type'] === 'error' ? 'danger' : 'warning' ?> d-flex align-items-start gap-2 mb-3 mb-lg-4" role="alert"<?= $fwI === 0 ? ' id="fwFlashAlert" tabindex="-1"' . ($fwFlash['type'] === 'error' && $fwField !== '' ? ' data-fw-field="' . e($fwField) . '"' : '') : '' ?>>
        <i class="bi <?= $fwFlash['type'] === 'error' ? 'bi-x-circle' : 'bi-exclamation-triangle' ?>" aria-hidden="true"></i>
        <span><?= e((string) $fwFlash['message']) ?></span>
    </div>
<?php endforeach; ?>
<?php unset($fwAlerts, $fwDone, $fwI, $fwFlash, $fwField, $fwSwapped); ?>
