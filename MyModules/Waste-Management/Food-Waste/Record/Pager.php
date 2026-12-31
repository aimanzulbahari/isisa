<?php
/**
 * Pager: the page numbers under a list table. Needs $pg (current, last, pages, has_prev, has_next) and pageUrl().
 * Shows the pages near the current one, plus the first and last page with "..." between, so a far page is one
 * step away. A previous/next that leads nowhere is plain text, not a link.
 *
 * Use: require dirname(__DIR__, 2) . '/Record/Pager.php';
 */
$fwPgFirst = $pg['pages'][0] ?? 1;
$fwPgLast  = $pg['pages'] === [] ? 1 : $pg['pages'][array_key_last($pg['pages'])];
$fwPgLink  = static fn (int $n, int $current): string => '<li class="page-item' . ($n === $current ? ' active' : '') . '"><a class="page-link" href="' . e(pageUrl($n)) . '" aria-label="Halaman ' . $n . '"' . ($n === $current ? ' aria-current="page"' : '') . '>' . $n . '</a></li>';
$fwPgGap   = '<li class="page-item disabled" aria-hidden="true"><span class="page-link">&hellip;</span></li>';
?>
<?php if ($pg['last'] > 1): ?>
    <nav aria-label="Navigasi halaman jadual">
        <ul class="pagination pagination-isisa mb-0">
            <li class="page-item<?= $pg['has_prev'] ? '' : ' disabled' ?>">
                <?php if ($pg['has_prev']): ?><a class="page-link" href="<?= e(pageUrl(max(1, $pg['current'] - 1))) ?>" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a><?php else: ?><span class="page-link" aria-disabled="true"><i class="bi bi-chevron-left" aria-hidden="true"></i><span class="visually-hidden">Halaman sebelumnya</span></span><?php endif; ?>
            </li>
            <?php if ($fwPgFirst > 1): ?>
                <?= $fwPgLink(1, $pg['current']) ?>
                <?= $fwPgFirst > 2 ? $fwPgGap : '' ?>
            <?php endif; ?>
            <?php foreach ($pg['pages'] as $n): ?>
                <?= $fwPgLink((int) $n, (int) $pg['current']) ?>
            <?php endforeach; ?>
            <?php if ($fwPgLast < $pg['last']): ?>
                <?= $fwPgLast < $pg['last'] - 1 ? $fwPgGap : '' ?>
                <?= $fwPgLink((int) $pg['last'], (int) $pg['current']) ?>
            <?php endif; ?>
            <li class="page-item<?= $pg['has_next'] ? '' : ' disabled' ?>">
                <?php if ($pg['has_next']): ?><a class="page-link" href="<?= e(pageUrl(min($pg['last'], $pg['current'] + 1))) ?>" aria-label="Halaman seterusnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php else: ?><span class="page-link" aria-disabled="true"><i class="bi bi-chevron-right" aria-hidden="true"></i><span class="visually-hidden">Halaman seterusnya</span></span><?php endif; ?>
            </li>
        </ul>
    </nav>
<?php endif; ?>
<?php unset($fwPgFirst, $fwPgLast, $fwPgLink, $fwPgGap); ?>
