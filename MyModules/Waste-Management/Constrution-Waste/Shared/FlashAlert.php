<?php
/**
 * Error, warning and success messages from the server stay on the page until the user moves on (WCAG 3.3.1, 2.2.1):
 * a toast disappears after a few seconds. Info messages still show as toasts. A success message is announced
 * (role=status) without moving focus.
 * Placed after the breadcrumbs on every page of the module. cw-submit-form.js (initCwFlashAlert) moves
 * the box next to the form the page was sent back to (#anchor), marks the field named in
 * $_SESSION['cw_error_field'] and moves focus to the message.
 */
$cwAlerts = array_values(array_filter($view['flash'] ?? [], fn ($flash) => in_array($flash['type'] ?? '', ['error', 'warning'], true)));
$cwErrorField = is_string($_SESSION['cw_error_field'] ?? null) ? $_SESSION['cw_error_field'] : '';
unset($_SESSION['cw_error_field']);
$cwDone = array_values(array_filter($view['flash'] ?? [], fn ($flash) => ($flash['type'] ?? '') === 'success'));
?>
<?php if ($cwDone !== []): ?>
    <!-- cw-submit-form.js memindahkan kotak ini ke bahagian #anchor (jika ada) dan memfokusnya supaya dibaca -->
    <div id="cwFlashDone">
        <?php foreach ($cwDone as $cwI => $cwFlash): ?>
            <div class="alert alert-success alert-dismissible d-flex align-items-start gap-2 mb-3" role="status"<?= $cwI === 0 ? ' id="cwDoneAlert" tabindex="-1"' : '' ?>>
                <i class="bi bi-check-circle" aria-hidden="true"></i>
                <span><?= e((string) $cwFlash['message']) ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup mesej"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if (is_string($view['monthNote'] ?? null)): ?>
    <!-- Bulan yang diminta tiada angka: nyatakan bulan yang dipaparkan (Overview, Committee) -->
    <div class="alert alert-info d-flex align-items-start gap-2 mb-3" role="status">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span><?= e($view['monthNote']) ?></span>
    </div>
<?php endif; ?>
<?php if ($cwAlerts !== []): ?>
    <div id="cwFlashAlerts"<?= $cwErrorField !== '' ? ' data-cw-field="' . e($cwErrorField) . '"' : '' ?>>
        <?php foreach ($cwAlerts as $cwI => $cwFlash): ?>
            <div class="alert alert-<?= $cwFlash['type'] === 'error' ? 'danger' : 'warning' ?> d-flex align-items-start gap-2 mb-3" role="alert"<?= $cwI === 0 ? ' id="cwFlashAlert" tabindex="-1"' : '' ?>>
                <i class="bi <?= $cwFlash['type'] === 'error' ? 'bi-x-circle' : 'bi-exclamation-triangle' ?>" aria-hidden="true"></i>
                <div>
                    <span><?= e((string) $cwFlash['message']) ?></span>
                    <?php if ($cwI === 0 && $cwFlash['type'] === 'error' && !empty($view['errorLinks'])): ?>
                        <!-- Pautan ke setiap kotak yang ditanda (Hantar Laporan) -->
                        <ul class="mb-0 mt-1 ps-3">
                            <?php foreach ($view['errorLinks'] as $cwLink): ?>
                                <li><a href="#<?= e($cwLink['id']) ?>" class="alert-link" data-cw-goto><?= e($cwLink['label']) ?></a>: <?= e($cwLink['message']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php unset($cwAlerts, $cwDone, $cwI, $cwFlash, $cwErrorField, $cwLink); ?>
