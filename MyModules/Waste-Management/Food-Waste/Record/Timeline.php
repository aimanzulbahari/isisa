<?php
/** Card "Perjalanan Rekod" on a Lihat page. Needs: $view['timeline'] from fwTimelineDone() and fwTimelineWaiting(). */
?>
<section class="isisa-card p-3 p-md-4" aria-labelledby="historyTitle">
    <h3 class="h6 fw-semibold mb-3" id="historyTitle">Perjalanan Rekod</h3>
    <ol class="timeline">
        <?php foreach ($view['timeline'] as $t): ?>
            <li class="timeline-item<?= $t['state'] === 'current' ? ' timeline-item-current' : '' ?>" <?= $t['state'] === 'current' ? 'aria-current="step"' : '' ?>>
                <span class="timeline-dot timeline-dot-<?= e($t['dot']) ?>"><i class="bi <?= e($t['icon']) ?>" aria-hidden="true"></i></span>
                <div class="timeline-content">
                    <h4 class="timeline-title"><?= e($t['title']) ?></h4>
                    <?php if ($t['at'] !== ''): ?>
                        <time class="timeline-time" datetime="<?= e($t['at']) ?>"><?= e($t['time']) ?></time>
                    <?php elseif ($t['time'] !== ''): ?>
                        <span class="timeline-time"><?= e($t['time']) ?></span>
                    <?php endif; ?>
                    <?php if ($t['who'] !== ''): ?>
                        <div class="small text-muted text-break"><?= e($t['who']) ?></div>
                    <?php endif; ?>
                    <?php if ($t['changes'] !== []): ?>
                        <ul class="list-unstyled small mt-1 mb-0">
                            <?php foreach ($t['changes'] as $c): ?>
                                <li class="text-break tabular-nums">
                                    <?= e($c['label']) ?>: <del class="text-muted"><?= e($c['from']) ?></del>
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i><span class="visually-hidden">ditukar kepada</span>
                                    <ins class="fw-semibold text-decoration-none"><?= e($c['to']) ?></ins>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if ($t['note'] !== ''): ?>
                        <p class="small text-break mt-1 mb-0"><?= nl2br(e($t['note'])) ?></p>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
