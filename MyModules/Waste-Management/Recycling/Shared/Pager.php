<?php
declare(strict_types=1);

/**
 * Pager: penomboran halaman di bawah jadual (sama seperti Wisma/Department). Perlukan $pg daripada paginate().
 */
?>
<div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 mt-3 pt-3 border-top no-print">
    <div class="small text-muted" aria-live="polite">
        Menunjukkan <?= e($pg['from']) ?>–<?= e($pg['to']) ?> daripada <?= e(number_format($pg['total'])) ?> rekod
    </div>
    <?php if ($pg['last'] > 1): ?>
        <nav aria-label="Navigasi halaman jadual">
            <ul class="pagination pagination-isisa mb-0">
                <li class="page-item<?= $pg['has_prev'] ? '' : ' disabled' ?>">
                    <a class="page-link" href="<?= e(pageUrl(max(1, $pg['current'] - 1))) ?>" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                </li>
                <?php foreach ($pg['pages'] as $n): ?>
                    <li class="page-item<?= $n === $pg['current'] ? ' active' : '' ?>">
                        <a class="page-link" href="<?= e(pageUrl($n)) ?>" aria-label="Halaman <?= e($n) ?>"<?= $n === $pg['current'] ? ' aria-current="page"' : '' ?>><?= e($n) ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="page-item<?= $pg['has_next'] ? '' : ' disabled' ?>">
                    <a class="page-link" href="<?= e(pageUrl(min($pg['last'], $pg['current'] + 1))) ?>" aria-label="Halaman seterusnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>
