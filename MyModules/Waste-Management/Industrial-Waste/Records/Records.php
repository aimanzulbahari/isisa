<?php
declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';
require_once dirname(__DIR__) . '/IndustrialWasteController.php';

$view = handleIndustrialRecords();
$rows = $view['rows'];
$pg   = $view['page'];

$exportQuery = http_build_query([
    'q'       => $view['q'],
    'seksyen' => $view['seksyen'],
    'sort'    => $view['sort'],
]);
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Rekod Laporan | Sisa Industri (PAKSI)</title>
    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
</head>
<body>
    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>
        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <section class="isisa-card p-3 p-md-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-1">Rekod Laporan Sisa Industri (PAKSI)</h2>
                            <p class="text-muted small mb-0">
                                <?= $view['isAdmin']
                                    ? 'Paparan penuh Staff MBSA: susun mengikut Seksyen, eksport PDF/CSV, atau pilih berbilang rekod untuk muat turun resit PDF.'
                                    : 'Paparan Kontraktor PAKSI: hanya rekod pelaporan milik syarikat anda dipaparkan.' ?>
                            </p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($view['isAdmin']): ?>
                                <button type="submit" form="multiReceiptForm" class="btn btn-success btn-sm" id="multiReceiptBtn" disabled>
                                    <i class="bi bi-file-earmark-arrow-down me-1"></i> Muat Turun Resit Terpilih (<span id="selectedCount">0</span>)
                                </button>
                            <?php endif; ?>
                            <a href="<?= e(routeUrl('waste-industrial-export-pdf')) ?>?<?= e($exportQuery) ?>" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-file-earmark-pdf me-1"></i> Eksport PDF
                            </a>
                            <a href="<?= e(routeUrl('waste-industrial-export-csv')) ?>?<?= e($exportQuery) ?>" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-filetype-csv me-1"></i> Eksport CSV
                            </a>
                            <a href="<?= e(routeUrl('waste-industrial-form')) ?>" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus-lg me-1"></i> Laporan Baharu
                            </a>
                        </div>
                    </div>

                    <!-- Bar Carian, Tapis Seksyen & Susunan -->
                    <form method="get" action="<?= e(routeUrl('waste-industrial-records')) ?>" class="row g-2 mb-3">
                        <div class="col-md-5">
                            <input type="search" name="q" value="<?= e($view['q']) ?>" class="form-control form-control-sm" placeholder="Cari ID, industri, kontraktor, jenis sisa, atau no. resit...">
                        </div>
                        <div class="col-md-3">
                            <select name="seksyen" class="form-select form-select-sm" aria-label="Tapis Seksyen">
                                <option value="">Semua Seksyen</option>
                                <?php foreach ($view['seksyenList'] as $s): ?>
                                    <option value="<?= e($s) ?>" <?= $view['seksyen'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="sort" class="form-select form-select-sm" aria-label="Susun Rekod">
                                <option value="seksyen-asc" <?= $view['sort'] === 'seksyen-asc' ? 'selected' : '' ?>>Susun: Seksyen (1 → U20)</option>
                                <option value="seksyen-desc" <?= $view['sort'] === 'seksyen-desc' ? 'selected' : '' ?>>Susun: Seksyen (U20 → 1)</option>
                                <option value="tarikh-desc" <?= $view['sort'] === 'tarikh-desc' ? 'selected' : '' ?>>Susun: Tarikh Terkini</option>
                                <option value="kuantiti-desc" <?= $view['sort'] === 'kuantiti-desc' ? 'selected' : '' ?>>Susun: Kuantiti Tertinggi</option>
                            </select>
                        </div>
                        <div class="col-md-1 d-grid">
                            <button type="submit" class="btn btn-primary btn-sm">Tapis</button>
                        </div>
                    </form>

                    <!-- Borang Pukal Resit PDF (Khusus Staff MBSA) -->
                    <form method="post" action="<?= e(routeUrl('waste-industrial-receipt-pdf')) ?>" id="multiReceiptForm">
                        <?= csrfField() ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <?php if ($view['isAdmin']): ?>
                                            <th style="width:36px;" class="text-center">
                                                <input type="checkbox" class="form-check-input" id="selectAllReceipts" aria-label="Pilih semua rekod">
                                            </th>
                                        <?php endif; ?>
                                        <th>ID &amp; Tarikh</th>
                                        <th>Seksyen</th>
                                        <th>Industri &amp; Kontraktor PAKSI</th>
                                        <th>Jenis Sisa &amp; Kutipan</th>
                                        <th class="text-end">Kuantiti (Tan)</th>
                                        <th>Tapak Pelupusan</th>
                                        <th>Resit</th>
                                        <th>Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($rows === []): ?>
                                        <tr>
                                            <td colspan="<?= $view['isAdmin'] ? 9 : 8 ?>" class="text-center text-muted py-4">
                                                Belum ada rekod laporan sisa industri, atau tiada rekod sepadan dengan carian anda.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($rows as $r):
                                            $rcList  = $r['receipts'] ?? [];
                                            $rcCount = count($rcList);
                                            $firstNo = $rcCount > 0 ? (string) $rcList[0]['no_resit'] : '-';
                                        ?>
                                            <tr>
                                                <?php if ($view['isAdmin']): ?>
                                                    <td class="text-center">
                                                        <input type="checkbox" class="form-check-input row-receipt-check" name="report_ids[]" value="<?= (int) $r['id'] ?>" aria-label="Pilih <?= e((string) $r['ref_code']) ?>">
                                                    </td>
                                                <?php endif; ?>
                                                <td>
                                                    <div class="fw-semibold"><?= e((string) $r['ref_code']) ?></div>
                                                    <div class="small text-muted"><?= e((string) $r['tarikh_laporan']) ?></div>
                                                </td>
                                                <td><span class="badge bg-info-subtle text-info-emphasis"><?= e((string) $r['seksyen']) ?></span></td>
                                                <td>
                                                    <div class="fw-semibold"><?= e((string) $r['nama_industri']) ?></div>
                                                    <div class="small text-muted"><?= e((string) $r['nama_kontraktor']) ?></div>
                                                </td>
                                                <td>
                                                    <div><?= e(industrialJenisSisaLabel($r)) ?></div>
                                                    <div class="small text-muted">Kutipan: <?= e((string) $r['kekerapan_kutipan']) ?></div>
                                                </td>
                                                <td class="text-end fw-semibold"><?= number_format((float) $r['kuantiti_tan'], 2) ?></td>
                                                <td>
                                                    <div class="fw-semibold"><?= e((string) $r['nama_tapak_pelupusan']) ?></div>
                                                    <div class="small text-muted"><?= e((string) $r['alamat_tapak_pelupusan']) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-success-subtle text-success-emphasis"><?= $rcCount ?> resit</span>
                                                    <div class="small text-muted"><?= e($firstNo) ?><?= $rcCount > 1 ? ' +' . ($rcCount - 1) : '' ?></div>
                                                </td>
                                                <td class="text-nowrap">
                                                    <a class="btn btn-sm btn-outline-success" href="<?= e(routeUrl('waste-industrial-receipt-pdf')) ?>?id=<?= (int) $r['id'] ?>" title="Jana Resit PDF">
                                                        <i class="bi bi-file-earmark-pdf"></i> Resit PDF
                                                    </a>
                                                    <a class="btn btn-sm btn-outline-primary" href="<?= e(routeUrl('waste-industrial-form')) ?>?edit=<?= (int) $r['id'] ?>">Sunting</a>
                                                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete-report" data-delete-id="<?= (int) $r['id'] ?>" data-delete-ref="<?= e((string) $r['ref_code']) ?>">Padam</button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>

                    <!-- Borang Tersembunyi untuk Padam Rekod (POST + CSRF) -->
                    <form method="post" action="<?= e(routeUrl('waste-industrial-records')) ?>" id="deleteReportForm" class="d-none">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="report_id" id="deleteReportId" value="0">
                    </form>

                    <!-- Pagination -->
                    <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
                        <div class="small text-muted">
                            Menunjukkan <?= e((string) $pg['from']) ?>–<?= e((string) $pg['to']) ?> daripada <?= e((string) $pg['total']) ?> rekod
                        </div>
                        <?php if ($pg['last'] > 1): ?>
                            <nav aria-label="Navigasi halaman jadual">
                                <ul class="pagination pagination-isisa mb-0">
                                    <li class="page-item<?= $pg['has_prev'] ? '' : ' disabled' ?>">
                                        <a class="page-link" href="<?= e(pageUrl(max(1, $pg['current'] - 1))) ?>"><i class="bi bi-chevron-left"></i></a>
                                    </li>
                                    <?php foreach ($pg['pages'] as $n): ?>
                                        <li class="page-item<?= $n === $pg['current'] ? ' active' : '' ?>">
                                            <a class="page-link" href="<?= e(pageUrl($n)) ?>"><?= e((string) $n) ?></a>
                                        </li>
                                    <?php endforeach; ?>
                                    <li class="page-item<?= $pg['has_next'] ? '' : ' disabled' ?>">
                                        <a class="page-link" href="<?= e(pageUrl(min($pg['last'], $pg['current'] + 1))) ?>"><i class="bi bi-chevron-right"></i></a>
                                    </li>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </div>
                </section>
            </main>

            <?php require SRC_PATH . '/layout/footer.php'; ?>
        </div>
    </div>

    <?= jsLibrary('dashboard') ?>
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <script src="<?= e(asset('assets/js/industrial-waste-js/form.js', true)) ?>"></script>
    <script>
        window.addEventListener('load', function() {
            <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>
</body>
</html>
