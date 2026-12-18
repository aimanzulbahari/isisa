<?php
/**
 * "Ya, 14 Nov 2026 betul": shown under a date that is far in the past (see OldDate.php).
 *
 * Needs: $oldDate = [
 *   'id'        => id of the date box ('' when the date cannot be changed on this form),
 *   'date'      => the date shown now,
 *   'confirmed' => the date already ticked as right, or '',
 *   'today'     => today,
 *   'was'       => the date the record already has (Sunting), or '',
 * ]
 */
$oldValid = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $oldDate['date']) && strtotime($oldDate['date']) !== false;
$oldShow  = $oldValid && fwOldDateAsk($oldDate['date'], $oldDate['today'], $oldDate['was']);
?>
<div aria-live="polite" data-fw-old-date="<?= e($oldDate['id']) ?>" data-days="<?= FW_OLD_DATE_DAYS ?>" data-today="<?= e($oldDate['today']) ?>" data-was="<?= e($oldDate['was']) ?>">
    <div class="mt-2" data-old-date-ask <?= $oldShow ? '' : 'hidden' ?>>
        <p class="small text-warning-emphasis mb-0"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> <span data-old-date-text><?= $oldShow ? e(fwDaysAgo($oldDate['date'], $oldDate['today']) . ' hari yang lalu. Semak tahun dan bulan.') : '' ?></span></p>
        <label class="isisa-check">
            <input type="checkbox" name="tarikh_lama" value="<?= $oldShow ? e($oldDate['date']) : '' ?>" required <?= $oldShow ? '' : 'disabled' ?> <?= $oldShow && $oldDate['confirmed'] === $oldDate['date'] ? 'checked' : '' ?>>
            <span class="isisa-check-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5.5 12.5l4.2 4.2L18.5 8"/></svg></span>
            <span class="isisa-check-label" data-old-date-label><?= $oldShow ? e('Ya, ' . fwDate('d M Y', $oldDate['date']) . ' betul') : '' ?></span>
        </label>
        <div class="invalid-feedback" data-group-feedback="tarikh_lama">Tandakan jika tarikh ini betul, atau betulkan tarikh.</div>
    </div>
</div>
