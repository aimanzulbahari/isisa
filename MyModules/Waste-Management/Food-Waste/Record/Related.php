<?php
/**
 * Card with the records linked to this one, on a Lihat page.
 * Needs: $view['relatedTitle'], $view['relatedHelp'] and $view['related'] (id, url, text, stage, badge).
 */
?>
<section class="isisa-card p-3 p-md-4" aria-labelledby="relatedTitle">
    <h3 class="h6 fw-semibold mb-1" id="relatedTitle"><?= e($view['relatedTitle']) ?></h3>
    <p class="text-muted small mb-3"><?= e($view['relatedHelp']) ?></p>
    <?php if ($view['related'] === []): ?>
        <p class="small text-muted mb-0">Belum ada rekod.</p>
    <?php endif; ?>
    <ul class="list-unstyled mb-0">
        <?php foreach ($view['related'] as $r): ?>
            <li class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 border-top">
                <div class="small">
                    <a href="<?= e($r['url']) ?>" class="fw-semibold tabular-nums"><?= e($r['id']) ?></a>
                    <div class="text-muted tabular-nums"><?= e($r['text']) ?></div>
                </div>
                <span class="badge-status badge-status-<?= e($r['badge']) ?>"><i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($r['stage']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
