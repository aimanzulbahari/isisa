<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see HistoryLogController.php)
require_once __DIR__ . '/HistoryLogController.php';
$view    = handleHistoryLog();
$program = $view['program'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Sejarah Program</title>

    <!-- Favicon (see src/components/favicon.php) -->
    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <!-- Font: Inter (local file, see public/library/font-library.php) -->
    <?= fontLibrary('dashboard') ?>
    <!-- Libraries: Bootstrap, Bootstrap Icons, Select2, SweetAlert2, Toastr (see public/library/css-library.php) -->
    <?= cssLibrary('dashboard') ?>
    <!-- Page styles: must come AFTER the libraries so they can override them -->
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <!-- ======================================================================== SIDEBAR ======================================================================== -->
        <!-- Sidebar Desktop + Mobile (sidebar.php already includes src/layout/sidebar-mobile.php) -->
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <!-- ======================================================================== MAIN ======================================================================== -->
        <div class="main-container">
            <!-- ====================================================================== HEADER ====================================================================== -->
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <!-- ====================================================================== MAIN CONTENT ====================================================================== -->
            <main class="content-area">
                <!-- BREADCRUMBS -->
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <section class="row g-3 g-lg-4" aria-label="Sejarah Program">
                    <div class="col-12 animate-in delay-1">
                        <div class="isisa-card p-3 p-md-4">
                            <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-4">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <h3 class="h6 fw-semibold mb-0">Garis Masa Program</h3>
                                        <span class="badge-status badge-status-<?= e($view['badge']) ?>">
                                            <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($view['status']) ?>
                                        </span>
                                    </div>
                                    <p class="text-muted small mb-0">Sejarah aktiviti bagi <?= e($program['program_name']) ?> <strong><?= e($program['program_reference_no']) ?></strong></p>
                                </div>
                                <a href="<?= e(routeUrl('broadcast-program', $view['listQuery'])) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali ke Senarai</span></a>
                            </div>

                            <ol class="timeline">
                                <?php foreach ($view['items'] as $item): ?>
                                    <li class="timeline-item<?= $item['dot'] === 'pending' ? ' timeline-item-pending' : '' ?>">
                                        <span class="timeline-dot timeline-dot-<?= e($item['dot']) ?>"><i class="bi <?= e($item['icon']) ?>" aria-hidden="true"></i></span>
                                        <div class="timeline-content">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-1">
                                                <h4 class="timeline-title"><?= e($item['title']) ?></h4>
                                                <?php if ($item['at'] !== null): ?>
                                                    <time class="timeline-time" datetime="<?= e($item['at']) ?>"><?= e($item['time']) ?></time>
                                                <?php else: ?>
                                                    <span class="timeline-time"><?= e($item['time']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="timeline-desc<?= $item['by'] === null ? ' mb-0' : '' ?>"><?= e($item['desc']) ?></p>
                                            <?php if ($item['by'] !== null): ?>
                                                <span class="timeline-meta"><i class="bi bi-person" aria-hidden="true"></i><?= e($item['by']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </div>
                    </div>
                </section>
            </main>

            <!-- ====================================================================== FOOTER ====================================================================== -->
            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <!-- Butang Kembali ke Atas (see src/components/back-to-top.php) -->
    <?php require SRC_PATH . '/components/back-to-top.php'; ?>

    <!-- Libraries: jQuery, Bootstrap bundle, Axios, Chart.js, Select2, SweetAlert2, Toastr (see public/library/js-library.php) -->
    <?= jsLibrary('dashboard') ?>
    <!-- Page scripts: type="module" because main.js imports its modules. Must come AFTER the libraries. -->
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>

</body>

</html>
