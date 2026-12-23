<?php
declare(strict_types=1);

/**
 * AreaTabs: the tabs at the top of a Sisa Makanan page that shares one menu link with another
 * page (to keep the menu short):
 *   - Semakan:       Semakan Rekod | Maklum Balas Tindakan
 *   - Stok & Agihan: Stok & Agihan | Permohonan Kompos
 *   - Pengkomposan:  Pengkomposan | Ujian Kualiti
 *
 * Each tab is a link to its own page (not a script tab), so the address, the back button and
 * the breadcrumbs keep working. Uses the portal's page-tabs style (src/components/nav-tabs.php).
 *
 * Use: $fwTabs = 'review', 'stock' or 'composting' before   require dirname(__DIR__, 2) . '/Record/AreaTabs.php';
 * The current page is found from the active route. Every variable here starts with $fwTab and is
 * unset at the end, because this file runs inside the page's own scope.
 */

require_once __DIR__ . '/../Action/ActionModel.php';

if (!function_exists('fwAreaTabs')) {
    /**
     * The tabs of a group: [route, label, icon, count or null, shorter label for phones].
     *
     * @return array<int,array{0:string,1:string,2:string,3:int|null,4:string}>
     */
    function fwAreaTabs(string $group): array
    {
        if ($group === 'review') {
            $open = count(array_filter(FwActionModel::all(), static fn (array $a): bool => $a['status'] !== 'DONE'));

            return [
                ['waste-food-review', 'Semakan Rekod', 'bi-clipboard-check', null, 'Semakan Rekod'],
                ['waste-food-action', 'Maklum Balas Tindakan', 'bi-flag', $open, 'Tindakan'],
            ];
        }
        if ($group === 'composting') {
            return [
                ['waste-food-composting', 'Pengkomposan', 'bi-flower1', null, 'Pengkomposan'],
                ['waste-food-quality', 'Ujian Kualiti', 'bi-clipboard-data', null, 'Ujian Kualiti'],
            ];
        }
        $waiting = count(array_filter(FwRequestData::rows(), static fn (array $r): bool => $r['status'] === 'REQUEST_NEW'));

        return [
            ['waste-food-stock', 'Stok & Agihan', 'bi-box-seam', null, 'Stok & Agihan'],
            ['waste-food-request', 'Permohonan Kompos', 'bi-inbox', $waiting, 'Permohonan'],
        ];
    }
}

$fwTabsActive = preg_replace('/-(new|view|edit)$/', '', (string) ($activeRoute ?? currentRoute()));
?>
<div class="page-tabs-wrapper mb-4 animate-in delay-1">
    <ul class="nav page-tabs" aria-label="Bahagian halaman">
        <?php foreach (fwAreaTabs($fwTabs ?? 'review') as [$fwTabRoute, $fwTabLabel, $fwTabIcon, $fwTabCount, $fwTabShort]): $fwTabOn = $fwTabRoute === $fwTabsActive; ?>
            <li class="nav-item">
                <a href="<?= e(routeUrl($fwTabRoute)) ?>" class="nav-link d-inline-flex align-items-center gap-2<?= $fwTabOn ? ' active' : '' ?>" <?= $fwTabOn ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= e($fwTabIcon) ?> d-none d-sm-inline" aria-hidden="true"></i><span class="d-none d-sm-inline"><?= e($fwTabLabel) ?></span><span class="d-sm-none"><?= e($fwTabShort) ?></span>
                    <?php if ($fwTabCount): ?><span class="badge rounded-pill text-bg-light border tabular-nums" aria-label="<?= (int) $fwTabCount ?> belum selesai"><?= (int) $fwTabCount ?></span><?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php unset($fwTabs, $fwTabsActive, $fwTabRoute, $fwTabLabel, $fwTabIcon, $fwTabCount, $fwTabShort, $fwTabOn); ?>
