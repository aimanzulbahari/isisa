<?php
// Sidebar for phones and tablets (a Bootstrap offcanvas, shown below the "lg" width).
// Included by src/layout/sidebar.php, which also sets the variables used below
// ($activeRoute, $componentsOpen, $dashboardOpen ...). Do not require this file on its own.
//
// KEEP THE MENU THE SAME AS THE DESKTOP MENU in sidebar.php. Only the collapse ids differ
// (...SubmenuMobile instead of ...SubmenuDesktop), because ids must be unique on a page.
?>
<div
    class="offcanvas offcanvas-start sidebar-offcanvas d-lg-none"
    tabindex="-1"
    id="mobileSidebar"
    aria-labelledby="mobileSidebarLabel">
    <div class="sidebar-brand justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <!-- Gantikan src di bawah dengan laluan aset lokal apabila dipindahkan ke PHP -->
            <img
                src="https://upload.wikimedia.org/wikipedia/commons/e/e9/Shah_Alam_Emblem.svg"
                alt="Logo Majlis Bandaraya Shah Alam">
            <div>
                <div class="sidebar-brand-title" id="mobileSidebarLabel">ISISA</div>
                <div class="sidebar-brand-subtitle">Majlis Bandaraya Shah Alam</div>
            </div>
        </div>
        <button
            type="button"
            class="btn-close shadow-none"
            data-bs-dismiss="offcanvas"
            aria-label="Tutup menu"></button>
    </div>

    <nav class="sidebar-scroll" aria-label="Menu Sisi Mudah Alih">
        <?php if (canSeeAnyMenu('guide')): ?>
            <div class="sidebar-section-title">GUIDE</div>
        <?php endif; ?>
        <?php if (canSeeMenu('guide')): ?>
            <a href="<?= e(routeUrl('guide')) ?>" class="nav-item-link<?= $activeRoute === 'guide' ? ' active' : '' ?>" <?= $activeRoute === 'guide' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-journal-text nav-icon" aria-hidden="true"></i>
                <span>README.md</span>
            </a>
        <?php endif; ?>

        <?php if (canSeeAnyMenu('components', 'dashboard')): ?>
            <div class="sidebar-section-title">UTAMA</div>
        <?php endif; ?>
        <?php if (canSeeMenu('components')): ?>
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#componentsSubmenuMobile"
                role="button"
                aria-expanded="<?= $componentsOpen ? 'true' : 'false' ?>"
                aria-controls="componentsSubmenuMobile">
                <i class="bi bi-layers nav-icon" aria-hidden="true"></i>
                <span>Components</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $componentsOpen ? ' show' : '' ?>" id="componentsSubmenuMobile">
                <ul class="submenu-list">
                    <li>
                        <a href="<?= e(routeUrl('components-main')) ?>" class="submenu-link<?= $activeRoute === 'components-main' ? ' active' : '' ?>" <?= $activeRoute === 'components-main' ? ' aria-current="page"' : '' ?>>Main</a>
                    </li>
                    <li>
                        <a href="<?= e(routeUrl('components-basic')) ?>" class="submenu-link<?= $activeRoute === 'components-basic' ? ' active' : '' ?>" <?= $activeRoute === 'components-basic' ? ' aria-current="page"' : '' ?>>Basic</a>
                    </li>
                    <li>
                        <a href="<?= e(routeUrl('components-form')) ?>" class="submenu-link<?= $activeRoute === 'components-form' ? ' active' : '' ?>" <?= $activeRoute === 'components-form' ? ' aria-current="page"' : '' ?>>Form</a>
                    </li>
                    <li>
                        <a href="<?= e(routeUrl('components-tables')) ?>" class="submenu-link<?= $activeRoute === 'components-tables' ? ' active' : '' ?>" <?= $activeRoute === 'components-tables' ? ' aria-current="page"' : '' ?>>Tables</a>
                    </li>
                    <li>
                        <a href="<?= e(routeUrl('components-cards')) ?>" class="submenu-link<?= $activeRoute === 'components-cards' ? ' active' : '' ?>" <?= $activeRoute === 'components-cards' ? ' aria-current="page"' : '' ?>>Cards</a>
                    </li>
                    <li>
                        <a href="<?= e(routeUrl('components-charts')) ?>" class="submenu-link<?= $activeRoute === 'components-charts' ? ' active' : '' ?>" <?= $activeRoute === 'components-charts' ? ' aria-current="page"' : '' ?>>Charts</a>
                    </li>
                    <li>
                        <a href="<?= e(routeUrl('components-alerts')) ?>" class="submenu-link<?= $activeRoute === 'components-alerts' ? ' active' : '' ?>" <?= $activeRoute === 'components-alerts' ? ' aria-current="page"' : '' ?>>Alerts</a>
                    </li>
                    <li>
                        <a href="<?= e(routeUrl('components-toastr')) ?>" class="submenu-link<?= $activeRoute === 'components-toastr' ? ' active' : '' ?>" <?= $activeRoute === 'components-toastr' ? ' aria-current="page"' : '' ?>>Toastr</a>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
        <?php if (canSeeMenu('dashboard')): ?>
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#dashboardSubmenuMobile"
                role="button"
                aria-expanded="<?= $dashboardOpen ? 'true' : 'false' ?>"
                aria-controls="dashboardSubmenuMobile">
                <i class="bi bi-grid nav-icon" aria-hidden="true"></i>
                <span>Dashboard</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>
            <div class="collapse<?= $dashboardOpen ? ' show' : '' ?>" id="dashboardSubmenuMobile">
                <ul class="submenu-list">
                    <li><a href="<?= e(routeUrl('dashboard-executive')) ?>" class="submenu-link<?= $activeRoute === 'dashboard-executive' ? ' active' : '' ?>" <?= $activeRoute === 'dashboard-executive' ? ' aria-current="page"' : '' ?>>Eksekutif</a></li>
                    <li><a href="<?= e(routeUrl('dashboard-kpi')) ?>" class="submenu-link<?= $activeRoute === 'dashboard-kpi' ? ' active' : '' ?>" <?= $activeRoute === 'dashboard-kpi' ? ' aria-current="page"' : '' ?>>KPI Dan Analitik</a></li>
                    <li><a href="<?= e(routeUrl('dashboard-operation')) ?>" class="submenu-link<?= $activeRoute === 'dashboard-operation' ? ' active' : '' ?>" <?= $activeRoute === 'dashboard-operation' ? ' aria-current="page"' : '' ?>>Operasi Dan Data</a></li>
                    <li><a href="<?= e(routeUrl('dashboard-program')) ?>" class="submenu-link<?= $activeRoute === 'dashboard-program' ? ' active' : '' ?>" <?= $activeRoute === 'dashboard-program' ? ' aria-current="page"' : '' ?>>Program Dan Aktiviti</a></li>
                </ul>
            </div>
        <?php endif; ?>


        <?php if (canSeeAnyMenu('waste-food', 'waste-industrial', 'waste-recycling', 'waste-contractor') || $contractorMenu): ?>
            <div class="sidebar-section-title">PENGURUSAN SISA</div>
        <?php endif; ?>
        <?php if (canSeeMenu('waste-industrial')): ?>
            <!-- Sisa Industri (MyModules/Waste-Management/Industrial-Waste) -->
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#industrialWasteSubmenuMobile"
                role="button"
                aria-expanded="<?= $industrialWasteOpen ? 'true' : 'false' ?>"
                aria-controls="industrialWasteSubmenuMobile">
                <i class="bi bi-buildings nav-icon" aria-hidden="true"></i>
                <span>Sisa Industri</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $industrialWasteOpen ? ' show' : '' ?>" id="industrialWasteSubmenuMobile">
                <ul class="submenu-list">
                    <li><a href="<?= e(routeUrl('waste-industrial-dashboard')) ?>" class="submenu-link<?= $activeRoute === 'waste-industrial-dashboard' ? ' active' : '' ?>" <?= $activeRoute === 'waste-industrial-dashboard' ? ' aria-current="page"' : '' ?>>Dashboard Utama</a></li>
                    <li><a href="<?= e(routeUrl('waste-industrial-form')) ?>" class="submenu-link<?= $activeRoute === 'waste-industrial-form' ? ' active' : '' ?>" <?= $activeRoute === 'waste-industrial-form' ? ' aria-current="page"' : '' ?>>Borang Pelaporan</a></li>
                    <li><a href="<?= e(routeUrl('waste-industrial-records')) ?>" class="submenu-link<?= $activeRoute === 'waste-industrial-records' ? ' active' : '' ?>" <?= $activeRoute === 'waste-industrial-records' ? ' aria-current="page"' : '' ?>>Rekod Laporan</a></li>
                </ul>
            </div>
        <?php endif; ?>
        <?php if (canSeeMenu('waste-recycling')): ?>
            <?php
            // Kitar Semula (MyModules/Waste-Management/Recycling): menu ikut peranan modul (lihat KsRules.php)
            require_once ROOT_PATH . '/MyModules/Waste-Management/Recycling/KsRules.php';
            try {
                $ksMenuKey = ksActor()['key'];
            } catch (Throwable) {
                $ksMenuKey = ''; // Jadual ks_* belum dipasang: jangan runtuhkan halaman lain
            }
            ?>
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#recyclingSubmenuMobile"
                role="button"
                aria-expanded="<?= $recyclingOpen ? 'true' : 'false' ?>"
                aria-controls="recyclingSubmenuMobile">
                <i class="bi bi-recycle nav-icon" aria-hidden="true"></i>
                <span>Kitar Semula</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $recyclingOpen ? ' show' : '' ?>" id="recyclingSubmenuMobile">
                <ul class="submenu-list">
                    <li><a href="<?= e(routeUrl('waste-recycling-overview')) ?>" class="submenu-link<?= $recyclingArea === 'waste-recycling-overview' ? ' active' : '' ?>" <?= $recyclingArea === 'waste-recycling-overview' ? ' aria-current="' . ($activeRoute === 'waste-recycling-overview' ? 'page' : 'true') . '"' : '' ?>>Ringkasan</a></li>
                    <?php if ($ksMenuKey !== 'PENGURUSAN'): ?>
                    <li><a href="<?= e(routeUrl('waste-recycling-receipt')) ?>" class="submenu-link<?= $recyclingArea === 'waste-recycling-receipt' ? ' active' : '' ?>" <?= $recyclingArea === 'waste-recycling-receipt' ? ' aria-current="' . ($activeRoute === 'waste-recycling-receipt' ? 'page' : 'true') . '"' : '' ?>>Penerimaan</a></li>
                    <?php endif; ?>
                    <?php if ($ksMenuKey !== 'PENGURUSAN'): ?>
                    <li><a href="<?= e(routeUrl('waste-recycling-output')) ?>" class="submenu-link<?= $recyclingArea === 'waste-recycling-output' ? ' active' : '' ?>" <?= $recyclingArea === 'waste-recycling-output' ? ' aria-current="' . ($activeRoute === 'waste-recycling-output' ? 'page' : 'true') . '"' : '' ?>>Output &amp; Jualan</a></li>
                    <?php endif; ?>
                    <?php if ($ksMenuKey !== 'PENGURUSAN'): ?>
                    <li><a href="<?= e(routeUrl('waste-recycling-compound')) ?>" class="submenu-link<?= $recyclingArea === 'waste-recycling-compound' ? ' active' : '' ?>" <?= $recyclingArea === 'waste-recycling-compound' ? ' aria-current="' . ($activeRoute === 'waste-recycling-compound' ? 'page' : 'true') . '"' : '' ?>>Kompaun</a></li>
                    <?php endif; ?>
                    <li><a href="<?= e(routeUrl('waste-recycling-report')) ?>" class="submenu-link<?= $recyclingArea === 'waste-recycling-report' ? ' active' : '' ?>" <?= $recyclingArea === 'waste-recycling-report' ? ' aria-current="' . ($activeRoute === 'waste-recycling-report' ? 'page' : 'true') . '"' : '' ?>>Laporan &amp; Prestasi</a></li>
                    <?php if ($ksMenuKey === 'ADMIN'): ?>
                    <li><a href="<?= e(routeUrl('waste-recycling-analysis')) ?>" class="submenu-link<?= $recyclingArea === 'waste-recycling-analysis' ? ' active' : '' ?>" <?= $recyclingArea === 'waste-recycling-analysis' ? ' aria-current="' . ($activeRoute === 'waste-recycling-analysis' ? 'page' : 'true') . '"' : '' ?>>Analisis</a></li>
                    <?php endif; ?>
                    <?php if ($ksMenuKey === 'ADMIN'): ?>
                    <li aria-hidden="true"><hr class="my-2 me-3 opacity-25"></li>
                    <li><a href="<?= e(routeUrl('waste-recycling-waste')) ?>" class="submenu-link small<?= $recyclingArea === 'waste-recycling-waste' ? ' active' : '' ?>" <?= $recyclingArea === 'waste-recycling-waste' ? ' aria-current="' . ($activeRoute === 'waste-recycling-waste' ? 'page' : 'true') . '"' : '' ?>>Sisa Bulanan</a></li>
                    <li><a href="<?= e(routeUrl('waste-recycling-map')) ?>" class="submenu-link small<?= $recyclingArea === 'waste-recycling-map' ? ' active' : '' ?>" <?= $recyclingArea === 'waste-recycling-map' ? ' aria-current="' . ($activeRoute === 'waste-recycling-map' ? 'page' : 'true') . '"' : '' ?>>Lokasi Kitar Semula</a></li>
                    <li><a href="<?= e(routeUrl('waste-recycling-reference')) ?>" class="submenu-link small<?= $recyclingArea === 'waste-recycling-reference' ? ' active' : '' ?>" <?= $recyclingArea === 'waste-recycling-reference' ? ' aria-current="' . ($activeRoute === 'waste-recycling-reference' ? 'page' : 'true') . '"' : '' ?>>Senarai Rujukan</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php if (canSeeMenu('waste-construction')): ?>
            <!-- Sisa Binaan (MyModules/Waste-Management/Constrution-Waste): kumpulan menu dengan halaman modul -->
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#constructionSubmenuMobile"
                role="button"
                aria-expanded="<?= $constructionOpen ? 'true' : 'false' ?>"
                aria-controls="constructionSubmenuMobile">
                <i class="bi bi-bricks nav-icon" aria-hidden="true"></i>
                <span>Sisa Binaan</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $constructionOpen ? ' show' : '' ?>" id="constructionSubmenuMobile">
                <ul class="submenu-list">
                    <li><a href="<?= e(routeUrl('waste-construction-overview')) ?>" class="submenu-link<?= $constructionArea === 'waste-construction-overview' ? ' active' : '' ?>" <?= $constructionArea === 'waste-construction-overview' ? ' aria-current="' . ($activeRoute === 'waste-construction-overview' ? 'page' : 'true') . '"' : '' ?>>Ringkasan</a></li>
                    <li><a href="<?= e(routeUrl('waste-construction-report')) ?>" class="submenu-link<?= $constructionArea === 'waste-construction-report' ? ' active' : '' ?>" <?= $constructionArea === 'waste-construction-report' ? ' aria-current="' . ($activeRoute === 'waste-construction-report' ? 'page' : 'true') . '"' : '' ?>>Laporan Bulanan</a></li>
                    <li><a href="<?= e(routeUrl('waste-construction-reconciliation')) ?>" class="submenu-link<?= $constructionArea === 'waste-construction-reconciliation' ? ' active' : '' ?>" <?= $constructionArea === 'waste-construction-reconciliation' ? ' aria-current="' . ($activeRoute === 'waste-construction-reconciliation' ? 'page' : 'true') . '"' : '' ?>>Rekonsiliasi</a></li>
                    <li><a href="<?= e(routeUrl('waste-construction-committee')) ?>" class="submenu-link<?= $constructionArea === 'waste-construction-committee' ? ' active' : '' ?>" <?= $constructionArea === 'waste-construction-committee' ? ' aria-current="' . ($activeRoute === 'waste-construction-committee' ? 'page' : 'true') . '"' : '' ?>>Laporan Jawatankuasa</a></li>
                    <li><a href="<?= e(routeUrl('waste-construction-analysis')) ?>" class="submenu-link<?= $constructionArea === 'waste-construction-analysis' ? ' active' : '' ?>" <?= $constructionArea === 'waste-construction-analysis' ? ' aria-current="' . ($activeRoute === 'waste-construction-analysis' ? 'page' : 'true') . '"' : '' ?>>Analisis</a></li>
                    <li aria-hidden="true"><hr class="my-2 me-3 opacity-25"></li>
                    <li><a href="<?= e(routeUrl('waste-construction-reference')) ?>" class="submenu-link small<?= $constructionArea === 'waste-construction-reference' ? ' active' : '' ?>" <?= $constructionArea === 'waste-construction-reference' ? ' aria-current="' . ($activeRoute === 'waste-construction-reference' ? 'page' : 'true') . '"' : '' ?>>Senarai Rujukan</a></li>
                    <li><a href="<?= e(routeUrl('waste-construction-help')) ?>" class="submenu-link small<?= $constructionArea === 'waste-construction-help' ? ' active' : '' ?>" <?= $constructionArea === 'waste-construction-help' ? ' aria-current="' . ($activeRoute === 'waste-construction-help' ? 'page' : 'true') . '"' : '' ?>>Bantuan</a></li>
                </ul>
            </div>
        <?php endif; ?>
        <?php if (canSeeMenu('waste-food')): ?>
            <!-- Sisa Makanan (MyModules/Waste-Management/Food-Waste): kumpulan menu dengan halaman modul -->
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#foodWasteSubmenuMobile"
                role="button"
                aria-expanded="<?= $foodWasteOpen ? 'true' : 'false' ?>"
                aria-controls="foodWasteSubmenuMobile">
                <i class="bi bi-basket nav-icon" aria-hidden="true"></i>
                <span>Sisa Makanan</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $foodWasteOpen ? ' show' : '' ?>" id="foodWasteSubmenuMobile">
                <ul class="submenu-list">
                    <li><a href="<?= e(routeUrl('waste-food-premise')) ?>" class="submenu-link<?= $foodWasteArea === 'waste-food-premise' ? ' active' : '' ?>" <?= $foodWasteArea === 'waste-food-premise' ? ' aria-current="' . ($activeRoute === 'waste-food-premise' ? 'page' : 'true') . '"' : '' ?>>Premis</a></li>
                    <li><a href="<?= e(routeUrl('waste-food-collection')) ?>" class="submenu-link<?= $foodWasteArea === 'waste-food-collection' ? ' active' : '' ?>" <?= $foodWasteArea === 'waste-food-collection' ? ' aria-current="' . ($activeRoute === 'waste-food-collection' ? 'page' : 'true') . '"' : '' ?>>Kutipan</a></li>
                    <li><a href="<?= e(routeUrl('waste-food-receipt')) ?>" class="submenu-link<?= $foodWasteArea === 'waste-food-receipt' ? ' active' : '' ?>" <?= $foodWasteArea === 'waste-food-receipt' ? ' aria-current="' . ($activeRoute === 'waste-food-receipt' ? 'page' : 'true') . '"' : '' ?>>Penerimaan</a></li>
                    <li><a href="<?= e(routeUrl('waste-food-review')) ?>" class="submenu-link<?= $foodWasteArea === 'waste-food-review' ? ' active' : '' ?>" <?= $foodWasteArea === 'waste-food-review' ? ' aria-current="' . ($activeRoute === 'waste-food-review' ? 'page' : 'true') . '"' : '' ?>>Semakan</a></li>
                    <li><a href="<?= e(routeUrl('waste-food-composting')) ?>" class="submenu-link<?= $foodWasteArea === 'waste-food-composting' ? ' active' : '' ?>" <?= $foodWasteArea === 'waste-food-composting' ? ' aria-current="' . ($activeRoute === 'waste-food-composting' ? 'page' : 'true') . '"' : '' ?>>Pengkomposan</a></li>
                    <li><a href="<?= e(routeUrl('waste-food-stock')) ?>" class="submenu-link<?= $foodWasteArea === 'waste-food-stock' ? ' active' : '' ?>" <?= $foodWasteArea === 'waste-food-stock' ? ' aria-current="' . ($activeRoute === 'waste-food-stock' ? 'page' : 'true') . '"' : '' ?>>Stok &amp; Agihan</a></li>
                    <li><a href="<?= e(routeUrl('waste-food-report')) ?>" class="submenu-link<?= $foodWasteArea === 'waste-food-report' ? ' active' : '' ?>" <?= $foodWasteArea === 'waste-food-report' ? ' aria-current="' . ($activeRoute === 'waste-food-report' ? 'page' : 'true') . '"' : '' ?>>Laporan</a></li>
                    <li aria-hidden="true"><hr class="my-2 me-3 opacity-25"></li>
                    <li><a href="<?= e(routeUrl('waste-food-help')) ?>" class="submenu-link small<?= $foodWasteArea === 'waste-food-help' ? ' active' : '' ?>" <?= $foodWasteArea === 'waste-food-help' ? ' aria-current="' . ($activeRoute === 'waste-food-help' ? 'page' : 'true') . '"' : '' ?>>Bantuan</a></li>
                    <?php if (isAdmin()): ?>
                    <li><a href="<?= e(routeUrl('waste-food-reference')) ?>" class="submenu-link small<?= $foodWasteArea === 'waste-food-reference' ? ' active' : '' ?>" <?= $foodWasteArea === 'waste-food-reference' ? ' aria-current="' . ($activeRoute === 'waste-food-reference' ? 'page' : 'true') . '"' : '' ?>>Senarai Rujukan</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php if ($contractorMenu): ?>
            <!-- Operasi-Kontraktor (MyModules/Waste-Management/Contractor-Operations): kumpulan menu dengan halaman modul -->
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#contractorSubmenuMobile"
                role="button"
                aria-expanded="<?= $contractorOpen ? 'true' : 'false' ?>"
                aria-controls="contractorSubmenuMobile">
                <i class="bi bi-truck nav-icon" aria-hidden="true"></i>
                <span>Operasi-Kontraktor</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $contractorOpen ? ' show' : '' ?>" id="contractorSubmenuMobile">
                <ul class="submenu-list">
                    <?php foreach ($contractorLinks as $linkRoute => $linkLabel): ?>
                        <li><a href="<?= e(routeUrl($linkRoute)) ?>" class="submenu-link<?= $contractorArea === $linkRoute ? ' active' : '' ?>" <?= $contractorArea === $linkRoute ? ' aria-current="' . ($activeRoute === $linkRoute ? 'page' : 'true') . '"' : '' ?>><?= $linkLabel ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (canSeeAnyMenu('wisma', 'role', 'users')): ?>
            <div class="sidebar-section-title">PENGURUSAN UTAMA</div>
        <?php endif; ?>
        <?php if (canSeeMenu('wisma')): ?>
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#wismaSubmenuMobile"
                role="button"
                aria-expanded="<?= $wismaOpen ? 'true' : 'false' ?>"
                aria-controls="wismaSubmenuMobile">
                <i class="bi bi-building nav-icon" aria-hidden="true"></i>
                <span>Wisma</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $wismaOpen ? ' show' : '' ?>" id="wismaSubmenuMobile">
                <ul class="submenu-list">
                    <li><a href="<?= e(routeUrl('wisma-department')) ?>" class="submenu-link<?= $activeRoute === 'wisma-department' ? ' active' : '' ?>" <?= $activeRoute === 'wisma-department' ? ' aria-current="page"' : '' ?>>Jabatan</a></li>
                    <li><a href="<?= e(routeUrl('wisma-section')) ?>" class="submenu-link<?= $activeRoute === 'wisma-section' ? ' active' : '' ?>" <?= $activeRoute === 'wisma-section' ? ' aria-current="page"' : '' ?>>Seksyen</a></li>
                    <li><a href="<?= e(routeUrl('wisma-division')) ?>" class="submenu-link<?= $activeRoute === 'wisma-division' ? ' active' : '' ?>" <?= $activeRoute === 'wisma-division' ? ' aria-current="page"' : '' ?>>Bahagian</a></li>
                    <li><a href="<?= e(routeUrl('wisma-branch')) ?>" class="submenu-link<?= $activeRoute === 'wisma-branch' ? ' active' : '' ?>" <?= $activeRoute === 'wisma-branch' ? ' aria-current="page"' : '' ?>>Cawangan</a></li>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (canSeeMenu('role')): ?>
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#roleSubmenuMobile"
                role="button"
                aria-expanded="<?= $roleOpen ? 'true' : 'false' ?>"
                aria-controls="roleSubmenuMobile">
                <i class="bi bi-person nav-icon" aria-hidden="true"></i>
                <span>Peranan</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $roleOpen ? ' show' : '' ?>" id="roleSubmenuMobile">
                <ul class="submenu-list">
                    <li><a href="<?= e(routeUrl('role-role')) ?>" class="submenu-link<?= $activeRoute === 'role-role' ? ' active' : '' ?>" <?= $activeRoute === 'role-role' ? ' aria-current="page"' : '' ?>>Peranan</a></li>
                    <li><a href="<?= e(routeUrl('role-type')) ?>" class="submenu-link<?= $activeRoute === 'role-type' ? ' active' : '' ?>" <?= $activeRoute === 'role-type' ? ' aria-current="page"' : '' ?>>Jenis Peranan</a></li>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (canSeeMenu('users')): ?>
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#usersSubmenuMobile"
                role="button"
                aria-expanded="<?= $usersOpen ? 'true' : 'false' ?>"
                aria-controls="usersSubmenuMobile">
                <i class="bi bi-people nav-icon" aria-hidden="true"></i>
                <span>Pengguna</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $usersOpen ? ' show' : '' ?>" id="usersSubmenuMobile">
                <ul class="submenu-list">
                    <li><a href="<?= e(routeUrl('users-users')) ?>" class="submenu-link<?= $activeRoute === 'users-users' ? ' active' : '' ?>" <?= $activeRoute === 'users-users' ? ' aria-current="page"' : '' ?>>Pengguna</a></li>
                    <li><a href="<?= e(routeUrl('users-contractor')) ?>" class="submenu-link<?= $activeRoute === 'users-contractor' ? ' active' : '' ?>" <?= $activeRoute === 'users-contractor' ? ' aria-current="page"' : '' ?>>Kontraktor</a></li>
                    <li><a href="<?= e(routeUrl('users-employee')) ?>" class="submenu-link<?= $activeRoute === 'users-employee' ? ' active' : '' ?>" <?= $activeRoute === 'users-employee' ? ' aria-current="page"' : '' ?>>Kakitangan</a></li>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (canSeeAnyMenu('data-management')): ?>
            <div class="sidebar-section-title">PENGURUSAN DATA</div>
        <?php endif; ?>
        <?php if (canSeeMenu('data-management')): ?>
            <a href="#" class="nav-item-link">
                <i class="bi bi-database-gear nav-icon" aria-hidden="true"></i>
                <span>Sisa Industri</span>
            </a>
            <a href="#" class="nav-item-link">
                <i class="bi bi-database-gear nav-icon" aria-hidden="true"></i>
                <span>Kitar Semula</span>
            </a>
            <a href="#" class="nav-item-link">
                <i class="bi bi-database-gear nav-icon" aria-hidden="true"></i>
                <span>Sisa Binaan</span>
            </a>
            <a href="#" class="nav-item-link">
                <i class="bi bi-database-gear nav-icon" aria-hidden="true"></i>
                <span>Sisa Makanan</span>
            </a>

            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#dataZoneSubmenuMobile"
                role="button"
                aria-expanded="<?= $dataZoneOpen ? 'true' : 'false' ?>"
                aria-controls="dataZoneSubmenuMobile">
                <i class="bi bi-database-gear nav-icon" aria-hidden="true"></i>
                <span>Zon Dan Seksyen</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $dataZoneOpen ? ' show' : '' ?>" id="dataZoneSubmenuMobile">
                <ul class="submenu-list">
                    <li><a href="#" class="submenu-link">Senarai Zon</a></li>
                    <li><a href="#" class="submenu-link">Senarai Seksyen</a></li>
                </ul>
            </div>

            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#dataProgramSubmenuMobile"
                role="button"
                aria-expanded="<?= $dataProgramOpen ? 'true' : 'false' ?>"
                aria-controls="dataProgramSubmenuMobile">
                <i class="bi bi-database-gear nav-icon" aria-hidden="true"></i>
                <span>Program Dan Aktiviti</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $dataProgramOpen ? ' show' : '' ?>" id="dataProgramSubmenuMobile">
                <ul class="submenu-list">
                    <li><a href="<?= e(routeUrl('data-program-category')) ?>" class="submenu-link<?= $activeRoute === 'data-program-category' ? ' active' : '' ?>" <?= $activeRoute === 'data-program-category' ? ' aria-current="page"' : '' ?>>Kategori Program</a></li>
                    <li><a href="<?= e(routeUrl('data-target-group')) ?>" class="submenu-link<?= $activeRoute === 'data-target-group' ? ' active' : '' ?>" <?= $activeRoute === 'data-target-group' ? ' aria-current="page"' : '' ?>>Kumpulan Sasaran</a></li>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (canSeeAnyMenu('helpdesk')): ?>
            <div class="sidebar-section-title">KHIDMAT BANTUAN</div>
        <?php endif; ?>
        <?php if (canSeeMenu('helpdesk')): ?>
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#mejabantuanSubmenuMobile"
                role="button"
                aria-expanded="<?= $mejabantuanOpen ? 'true' : 'false' ?>"
                aria-controls="mejabantuanSubmenuMobile">
                <i class="bi bi-headset nav-icon" aria-hidden="true"></i>
                <span>Meja Bantuan</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $mejabantuanOpen ? ' show' : '' ?>" id="mejabantuanSubmenuMobile">
                <ul class="submenu-list">
                    <li><a href="<?= e(routeUrl('meja-dashboard')) ?>" class="submenu-link<?= $activeRoute === 'meja-dashboard' ? ' active' : '' ?>" <?= $activeRoute === 'meja-dashboard' ? ' aria-current="page"' : '' ?>>Dashboard</a></li>
                    <li><a href="<?= e(routeUrl('meja-list')) ?>" class="submenu-link<?= $activeRoute === 'meja-list' ? ' active' : '' ?>" <?= $activeRoute === 'meja-list' ? ' aria-current="page"' : '' ?>>Senarai Aduan</a></li>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (canSeeAnyMenu('announcement', 'broadcast-program')): ?>
            <div class="sidebar-section-title">HEBAHAN</div>
        <?php endif; ?>
        <?php if (canSeeMenu('announcement')): ?>
            <a href="<?= e(routeUrl('announcement')) ?>" class="nav-item-link<?= $activeRoute === 'announcement' ? ' active' : '' ?>" <?= $activeRoute === 'announcement' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-megaphone nav-icon" aria-hidden="true"></i>
                <span>Pengumuman</span>
            </a>
        <?php endif; ?>
        <?php if (canSeeMenu('broadcast-program')): ?>
            <a
                class="nav-item-link"
                data-bs-toggle="collapse"
                href="#programSubmenuMobile"
                role="button"
                aria-expanded="<?= $programOpen ? 'true' : 'false' ?>"
                aria-controls="programSubmenuMobile">
                <i class="bi bi-calendar-event nav-icon" aria-hidden="true"></i>
                <span>Program Dan Aktiviti</span>
                <i class="bi bi-chevron-down nav-chevron" aria-hidden="true"></i>
            </a>

            <div class="collapse<?= $programOpen ? ' show' : '' ?>" id="programSubmenuMobile">
                <ul class="submenu-list">
                    <?php if (canSeeMenu('broadcast-program-new')): ?>
                        <li><a href="<?= e(routeUrl('broadcast-program-new')) ?>" class="submenu-link<?= $activeRoute === 'broadcast-program-new' ? ' active' : '' ?>" <?= $activeRoute === 'broadcast-program-new' ? ' aria-current="page"' : '' ?>>Daftar Program</a></li>
                    <?php endif; ?>
                    <li><a href="<?= e(routeUrl('broadcast-program')) ?>" class="submenu-link<?= $activeRoute === 'broadcast-program' ? ' active' : '' ?>" <?= $activeRoute === 'broadcast-program' ? ' aria-current="page"' : '' ?>>Senarai Program</a></li>
                    <?php if (canSeeMenu('broadcast-program-holiday')): ?>
                        <li><a href="<?= e(routeUrl('broadcast-program-holiday')) ?>" class="submenu-link<?= $activeRoute === 'broadcast-program-holiday' ? ' active' : '' ?>" <?= $activeRoute === 'broadcast-program-holiday' ? ' aria-current="page"' : '' ?>>Tetapan Cuti Umum</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (canSeeAnyMenu('system-audit', 'system-info', 'system-backup', 'system-maintenance')): ?>
            <div class="sidebar-section-title">TETAPAN SISTEM</div>
        <?php endif; ?>
        <?php if (canSeeMenu('system-audit')): ?>
            <a href="<?= e(routeUrl('system-audit')) ?>" class="nav-item-link<?= $activeRoute === 'system-audit' ? ' active' : '' ?>" <?= $activeRoute === 'system-audit' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-bezier2 nav-icon" aria-hidden="true"></i>
                <span>Jejak Audit</span>
            </a>
        <?php endif; ?>
        <?php if (canSeeMenu('system-info')): ?>
            <a href="<?= e(routeUrl('system-info')) ?>" class="nav-item-link<?= $activeRoute === 'system-info' ? ' active' : '' ?>" <?= $activeRoute === 'system-info' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-shield nav-icon" aria-hidden="true"></i>
                <span>Info Sistem</span>
            </a>
        <?php endif; ?>
        <?php if (canSeeMenu('system-backup')): ?>
            <a href="<?= e(routeUrl('system-backup')) ?>" class="nav-item-link<?= $activeRoute === 'system-backup' ? ' active' : '' ?>" <?= $activeRoute === 'system-backup' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-database nav-icon" aria-hidden="true"></i>
                <span>Backup Data</span>
            </a>
        <?php endif; ?>
        <?php if (canSeeMenu('system-maintenance')): ?>
            <a href="<?= e(routeUrl('system-maintenance')) ?>" class="nav-item-link<?= $activeRoute === 'system-maintenance' ? ' active' : '' ?>" <?= $activeRoute === 'system-maintenance' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-gear nav-icon" aria-hidden="true"></i>
                <span>Penyelengaraan</span>
            </a>
        <?php endif; ?>
    </nav>
</div>