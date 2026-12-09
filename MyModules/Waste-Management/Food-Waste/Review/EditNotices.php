<?php
/** Top of every Sunting page: what the reviewer asked for, and what to know before editing. Needs: $view from fwEditView() or fwRecordEditView(). */
?>
<?php if ($view['returned'] !== null): ?>
    <div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note" aria-labelledby="returnedTitle">
        <i class="bi bi-arrow-return-left" aria-hidden="true"></i>
        <div>
            <p class="fw-semibold mb-1" id="returnedTitle">Apa yang perlu dibetulkan</p>
            <p class="text-break mb-1"><?= nl2br(e($view['returned']['note'])) ?></p>
            <p class="mb-0"><?= e($view['returned']['who']) ?>, <?= e(fwReviewDateText($view['returned']['at'])) ?></p>
        </div>
    </div>
<?php endif; ?>
<?php if ($view['notices'] !== []): ?>
    <div class="alert alert-info small d-flex align-items-start gap-2 mb-4" role="note" aria-label="Sebelum menyunting">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
            <?php foreach ($view['notices'] as $notice): ?>
                <li><?= e($notice) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
