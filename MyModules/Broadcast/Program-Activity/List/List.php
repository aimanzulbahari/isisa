<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ListController.php): returns the data to show
require_once __DIR__ . '/ListController.php';
$view = handleProgramList();

$stats = $view['stats'];
$pg    = $view['page'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Program Dan Aktiviti</title>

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
        <!-- Sidebar Desktop + Mobile (see src/layout/sidebar.php) -->
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <!-- ======================================================================== MAIN ======================================================================== -->
        <div class="main-container">
            <!-- ====================================================================== HEADER ====================================================================== -->
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <!-- ====================================================================== MAIN CONTENT ====================================================================== -->
            <main class="content-area">
                <!-- BREADCRUMBS -->
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>
                <!-- Tapis mengikut seksyen: di atas kad statistik. Sebahagian daripada borang tapisan #programFilterForm (atribut form=) -->
                <div class="d-flex justify-content-end mb-3 animate-in">
                    <select id="programFilterSection" name="section" form="programFilterForm" class="form-select toolbar-ctl toolbar-select" style="width: 560px; max-width: 100%;" onchange="this.form.submit()" aria-label="Tapis mengikut seksyen">
                        <option value="">Semua Seksyen</option>
                        <?php foreach ($view['sectionOptions'] as $opt): ?>
                            <option value="<?= e($opt['ref_section_id']) ?>" <?= (int) $opt['ref_section_id'] === $view['section'] ? 'selected' : '' ?>><?= e($opt['ref_section_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- 3. 5 Kad Statistik (Grid: 5 lajur desktop, 2 lajur tablet, 1 lajur mobile) -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan Statistik">
                    <!-- Kad 1 -->
                    <div class="col-12 col-sm-6 col-xl animate-in delay-1">
                        <div class="isisa-card stat-card d-flex flex-column">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div class="stat-icon-circle">
                                    <i class="bi bi-folder2-open" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value tabular-nums mb-1"><?= e(number_format($stats['total'])) ?></div>
                                <div class="stat-label">Jumlah Program Dan Aktiviti</div>
                            </div>
                        </div>
                    </div>

                    <!-- Kad 2 -->
                    <div class="col-12 col-sm-6 col-xl animate-in delay-2">
                        <div class="isisa-card stat-card d-flex flex-column">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div class="stat-icon-circle">
                                    <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value tabular-nums mb-1"><?= e(number_format($stats['in_progress'])) ?></div>
                                <div class="stat-label">Permohonan Dalam Proses</div>
                            </div>
                        </div>
                    </div>

                    <!-- Kad 3 -->
                    <div class="col-12 col-sm-6 col-xl animate-in delay-3">
                        <div class="isisa-card stat-card d-flex flex-column">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div class="stat-icon-circle">
                                    <i class="bi bi-x-circle" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value tabular-nums mb-1"><?= e(number_format($stats['not_approved'])) ?></div>
                                <div class="stat-label">Permohonan Tidak Diluluskan</div>
                            </div>
                        </div>
                    </div>

                    <!-- Kad 4 -->
                    <div class="col-12 col-sm-6 col-xl animate-in delay-4">
                        <div class="isisa-card stat-card d-flex flex-column">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div class="stat-icon-circle">
                                    <i class="bi bi-cash-stack" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value tabular-nums mb-1"><?= e(number_format($stats['expenses'], 2)) ?></div>
                                <div class="stat-label">Jumlah Anggaran Perbelanjaan (RM)</div>
                            </div>
                        </div>
                    </div>

                    <!-- Kad 5 -->
                    <div class="col-12 col-sm-6 col-xl animate-in delay-5">
                        <div class="isisa-card stat-card d-flex flex-column">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div class="stat-icon-circle">
                                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value tabular-nums mb-1"><?= e(number_format($stats['approved'])) ?></div>
                                <div class="stat-label">Program Diluluskan</div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 4. Jadual Aktiviti Terkini -->
                <section class="row g-3 g-lg-4">

                    <!-- 5. Kad Jadual Aktiviti Terkini -->
                    <div class="col-12 order-1 animate-in delay-4">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="table-head mb-3">
                                <!-- min-width: tajuk tidak terhimpit oleh bar alat (bar alat yang akan turun baris jika sempit) -->
                                <div class="flex-grow-0" style="min-width: min(330px, 100%);">
                                    <h3 class="h6 fw-semibold mb-1">Senarai Program Dan Aktiviti</h3>
                                    <p class="text-muted small mb-0">Senarai rekod program dan aktiviti yang terkini</p>
                                </div>

                                <!-- Bar Alat: Carian, Tapis & Set Semula (GET: dikendalikan di pelayan) -->
                                <form method="get" id="programFilterForm" action="<?= e(routeUrl('broadcast-program')) ?>" class="table-toolbar flex-grow-1 flex-shrink-1 flex-sm-wrap justify-content-xxl-end" role="search">
                                    <div class="toolbar-search">
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        <input type="search" id="programSearch" name="q" value="<?= e($view['q']) ?>" maxlength="100" class="form-control toolbar-ctl" placeholder="Cari no. rujukan atau nama..." aria-label="Carian rekod">
                                    </div>
                                    <select id="programFilterStatus" name="status" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut status">
                                        <option value="">Semua Status</option>
                                        <?php foreach ($view['statusOptions'] as $opt): ?>
                                            <option value="<?= e($opt['ref_status_id']) ?>" <?= (int) $opt['ref_status_id'] === $view['status'] ? 'selected' : '' ?>><?= e($opt['ref_status_description']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="programFilterCategory" name="category" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut kategori">
                                        <option value="">Semua Kategori</option>
                                        <?php foreach ($view['categoryOptions'] as $opt): ?>
                                            <option value="<?= e($opt['ref_program_type_id']) ?>" <?= (int) $opt['ref_program_type_id'] === $view['category'] ? 'selected' : '' ?>><?= e($opt['ref_program_type_description']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <!-- Cetak Pelaporan: PDF semua program, ikut carian / tapisan yang sedang aktif -->
                                    <a href="<?= e(routeUrl('print-program-all', array_filter(['q' => $view['q'], 'status' => $view['status'], 'category' => $view['category'], 'section' => $view['section']]))) ?>" class="btn toolbar-ctl toolbar-ctl-outline" id="btnPrintReport" target="_blank" rel="noopener">
                                        <i class="bi bi-printer" aria-hidden="true"></i><span>Cetak Pelaporan</span>
                                    </a>
                                    <button type="submit" class="btn btn-primary toolbar-ctl">
                                        <i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span>
                                    </button>
                                    <!-- Butang Set Semula: hanya dipaparkan apabila carian / tapisan sedang aktif -->
                                    <?php if ($view['q'] !== '' || $view['status'] > 0 || $view['category'] > 0 || $view['section'] > 0): ?>
                                        <a href="<?= e(routeUrl('broadcast-program')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span>
                                        </a>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-isisa align-middle">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="width: 60px;">No.</th>
                                            <th scope="col">No. ID Program / Rujukan</th>
                                            <th scope="col">Kategori Program</th>
                                            <th scope="col">Kumpulan Sasaran Dan Peserta</th>
                                            <th scope="col">Tarikh Program</th>
                                            <th scope="col">Masa Mula Dan Masa Tamat</th>
                                            <th scope="col">Status</th>
                                            <th scope="col" class="text-center" style="width: 180px;">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="tabular-nums">
                                        <?php if ($view['rows'] === []): ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-muted py-4">Tiada rekod dijumpai.</td>
                                            </tr>
                                        <?php endif; ?>
                                        <?php foreach ($view['rows'] as $i => $row): ?>
                                            <tr>
                                                <td class="text-muted"><?= e($pg['offset'] + $i + 1) ?></td>
                                                <td>
                                                    <div class="fw-semibold"><?= e($row['ref_no']) ?></div>
                                                    <div class="small text-muted"><?= e(strLimit($row['name'], 50)) ?></div>
                                                </td>
                                                <td>
                                                    <?= e($row['category']) ?>
                                                    <?php if ($row['section'] !== ''): ?>
                                                        <div class="small text-muted"><?= e($row['section']) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= e($row['target']) ?> <span class="text-muted">· <?= e($row['participants']) ?> peserta</span></td>
                                                <td class="text-muted"><?= e($row['date']) ?></td>
                                                <td class="text-muted"><?= e($row['time']) ?></td>
                                                <td>
                                                    <span class="badge-status badge-status-<?= e($row['badge']) ?>">
                                                        <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($row['status']) ?>
                                                    </span>
                                                    <?php if ($row['report_status'] !== ''): ?>
                                                        <div class="mt-1">
                                                            <span class="badge-status badge-status-<?= e($row['report_badge']) ?>">
                                                                <i class="bi bi-file-earmark-check" aria-hidden="true"></i><?= e($row['report_status']) ?>
                                                            </span>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <!-- Lihat: View-Program.php, Kemaskini: Edit.php (kekalkan carian / halaman). Logik Kemaskini belum dibuat -->
                                                    <div class="d-inline-flex gap-1">
                                                        <a href="<?= e(routeUrl('broadcast-program-view', ['id' => $row['id']] + array_filter(['q' => $view['q'], 'status' => $view['status'], 'category' => $view['category'], 'section' => $view['section'], 'page' => $pg['current'] > 1 ? $pg['current'] : 0]))) ?>" class="btn-action" aria-label="Lihat rekod" title="Lihat"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                                        <?php if ($row['can_edit']): // Kemaskini hanya untuk program yang telah diluluskan 
                                                        ?>
                                                            <a href="<?= e(routeUrl('broadcast-program-edit', ['id' => $row['id']] + array_filter(['q' => $view['q'], 'status' => $view['status'], 'category' => $view['category'], 'section' => $view['section'], 'page' => $pg['current'] > 1 ? $pg['current'] : 0]))) ?>" class="btn-action" aria-label="Kemaskini rekod" title="Kemaskini"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                                        <?php endif; ?>
                                                        <a href="<?= e(routeUrl('print-program', ['id' => $row['id']])) ?>" class="btn-action" aria-label="Cetak PDF" title="PDF" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i></a>
                                                        <!-- Sejarah (history log): History-Log.php -->
                                                        <a href="<?= e(routeUrl('broadcast-program-history', ['id' => $row['id']] + array_filter(['q' => $view['q'], 'status' => $view['status'], 'category' => $view['category'], 'section' => $view['section'], 'page' => $pg['current'] > 1 ? $pg['current'] : 0]))) ?>" class="btn-action" aria-label="Sejarah rekod" title="Sejarah"><i class="bi bi-clock-history" aria-hidden="true"></i></a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination (10 rekod setiap halaman, dikira di pelayan) -->
                            <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
                                <div class="small text-muted" aria-live="polite">
                                    Menunjukkan <?= e($pg['from']) ?>–<?= e($pg['to']) ?> daripada <?= e($pg['total']) ?> rekod
                                </div>
                                <?php if ($pg['last'] > 1): // Nombor halaman hanya dipaparkan jika ada lebih daripada satu halaman 
                                ?>
                                    <nav aria-label="Navigasi halaman jadual">
                                        <ul class="pagination pagination-isisa mb-0">
                                            <li class="page-item<?= $pg['has_prev'] ? '' : ' disabled' ?>">
                                                <a class="page-link" href="<?= e(pageUrl(max(1, $pg['current'] - 1))) ?>" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                                            </li>
                                            <?php foreach ($pg['pages'] as $n): ?>
                                                <li class="page-item<?= $n === $pg['current'] ? ' active' : '' ?>">
                                                    <a class="page-link" href="<?= e(pageUrl($n)) ?>" aria-label="Halaman <?= e($n) ?>" <?= $n === $pg['current'] ? 'aria-current="page"' : '' ?>><?= e($n) ?></a>
                                                </li>
                                            <?php endforeach; ?>
                                            <li class="page-item<?= $pg['has_next'] ? '' : ' disabled' ?>">
                                                <a class="page-link" href="<?= e(pageUrl(min($pg['last'], $pg['current'] + 1))) ?>" aria-label="Halaman seterusnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                                            </li>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                </section>
            </main>

            <!-- ======================================================================
           BAHAGIAN 4: FOOTER (Boleh diasingkan kepada includes/footer.php)
           ====================================================================== -->
            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <!-- Butang Kembali ke Atas -->
    <button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <!-- Libraries: jQuery, Bootstrap bundle, Axios, Chart.js, Select2, SweetAlert2, Toastr (see public/library/js-library.php) -->
    <?= jsLibrary('dashboard') ?>
    <!-- Page scripts: type="module" because main.js imports its modules. Must come AFTER the libraries. -->
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>

    <!-- Messages from the server (shown once) -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof toastr !== 'undefined') {
                <?php foreach ($view['flash'] as $f): ?>
                    toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
                <?php endforeach; ?>
            }
        });
    </script>


</body>

</html>