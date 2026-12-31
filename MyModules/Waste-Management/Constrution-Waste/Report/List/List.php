<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ListController.php)
require_once __DIR__ . '/ListController.php';
$view  = handleCwReportList();
$stats = $view['stats'];
$f     = $view['filters'];
$filtered = $f['q'] !== '' || $f['status'] !== '' || $f['tindakan'];
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Laporan Bulanan | Sisa Binaan</title>

    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/construction-waste-css/construction-waste.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>
                <?php require dirname(__DIR__, 2) . '/Shared/FlashAlert.php'; ?>

                <?php $cwBannerPost = routeUrl('waste-construction-report'); require dirname(__DIR__, 2) . '/Shared/SampleBanner.php'; ?>

                <?php if ($stats['overdue'] !== []): ?>
                    <div class="alert alert-danger small d-flex align-items-start gap-2 mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        <span>Laporan belum dihantar selepas tarikh akhir:
                            <?php foreach ($stats['overdue'] as $i => $r): ?><?= $i ? ', ' : '' ?><a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $r['month']])) ?>" class="fw-semibold"><?= e(cwMonthName($r['month'])) ?></a> (akhir <?= e(cwDate(cwDue($r['month']))) ?>)<?php endforeach; ?>.
                        </span>
                    </div>
                <?php endif; ?>

                <!-- Kad Statistik -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan Statistik">
                    <?php
                    $cards = [
                        ['bi-truck', cwTonnes($stats['tonnes']), 'Tan diterima ' . $stats['year'] . ' setakat ini'],
                        ['bi-signpost-split', cwInt($stats['trips']), 'Trip ' . $stats['year'] . ' setakat ini'],
                        ['bi-hourglass-split', (string) $stats['open'], 'Laporan dalam semakan'],
                        ['bi-lock', (string) $stats['locked'], 'Bulan dikunci'],
                    ];
                    foreach ($cards as $i => [$icon, $value, $label]): ?>
                        <div class="col-12 col-sm-6 col-xl-3 animate-in delay-<?= $i + 1 ?>">
                            <div class="isisa-card stat-card d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></div>
                                </div>
                                <div>
                                    <div class="stat-value tabular-nums mb-1"><?= e($value) ?></div>
                                    <div class="stat-label"><?= e($label) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

                <!-- Jadual Laporan Bulanan -->
                <section class="isisa-card p-3 p-md-4 animate-in delay-3">
                    <div class="table-head flex-column align-items-stretch mb-3">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                            <div>
                                <h2 class="h6 fw-semibold mb-1">Laporan Bulanan MRF</h2>
                                <p class="text-muted small mb-0">Satu rekod bagi setiap bulan, dari serahan <?= e(CwReport::OPERATOR) ?> hingga dikunci. Laporan perlu dihantar dalam <?= CwReport::DAYS_TO_SUBMIT ?> hari selepas akhir bulan.</p>
                            </div>
                            <?php if ($view['toSubmit'] !== null): ?>
                                <a href="<?= e(routeUrl('waste-construction-report-submit', ['bulan' => $view['toSubmit']])) ?>" class="btn btn-primary toolbar-ctl">
                                    <i class="bi bi-upload" aria-hidden="true"></i><span>Hantar Laporan <?= e(cwMonthName($view['toSubmit'])) ?></span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <form method="get" action="<?= e(routeUrl('waste-construction-report')) ?>" class="table-toolbar flex-wrap" role="search">
                            <div class="toolbar-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="search" name="q" value="<?= e($f['q']) ?>" maxlength="50" class="form-control toolbar-ctl" placeholder="Cari bulan..." aria-label="Carian bulan">
                            </div>
                            <select name="status" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut status">
                                <option value="">Semua Status</option>
                                <?php foreach ($view['statuses'] as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= $code === $f['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($view['actor']['key'] !== ''): ?>
                                <label class="form-check cw-filter-check d-inline-flex align-items-center gap-2 mb-0 small">
                                    <input type="checkbox" class="form-check-input cw-check mt-0" name="tindakan" value="1" <?= $f['tindakan'] ? 'checked' : '' ?>>
                                    <span>Perlu tindakan saya</span>
                                </label>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span></button>
                            <?php if ($filtered): ?>
                                <a href="<?= e(routeUrl('waste-construction-report')) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <!-- Di telefon setiap bulan menjadi kad (cw-stack-sm); peranan ARIA mengekalkan struktur jadual untuk pembaca skrin -->
                        <table class="table table-isisa align-middle cw-stack-sm" role="table">
                            <thead role="rowgroup">
                                <tr role="row">
                                    <th scope="col" role="columnheader">Bulan</th>
                                    <th scope="col" role="columnheader">Status</th>
                                    <th scope="col" role="columnheader">Langkah Semasa</th>
                                    <th scope="col" role="columnheader" class="text-end">Trip</th>
                                    <th scope="col" role="columnheader" class="text-end">Berat (tan)</th>
                                    <th scope="col" role="columnheader">Dihantar</th>
                                    <th scope="col" role="columnheader" class="text-center cw-col-action">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="tabular-nums" role="rowgroup">
                                <?php if ($view['rows'] === []): ?>
                                    <tr role="row"><td role="cell" colspan="7" class="text-center text-muted py-4">Tiada laporan sepadan dengan tapisan.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($view['rows'] as $r): $url = routeUrl('waste-construction-report-view', ['bulan' => $r['month']]); ?>
                                    <tr role="row">
                                        <td role="cell" data-label="Bulan" class="text-nowrap"><a href="<?= e($url) ?>" class="fw-semibold"><?= e(cwMonthName($r['month'])) ?></a></td>
                                        <td role="cell" data-label="Status">
                                            <span class="badge-status badge-status-<?= e($r['status_info']['badge']) ?>"><i class="bi bi-circle-fill" aria-hidden="true"></i><?= e($r['status_info']['name']) ?></span>
                                            <?php if ($r['amended']): ?><div class="small text-muted mt-1">Dipinda</div><?php endif; ?>
                                        </td>
                                        <td role="cell" data-label="Langkah" class="small"><?= e(cwWaiting($r)) ?></td>
                                        <td role="cell" data-label="Trip" class="text-end"><?= cwHasData($r) ? e(cwInt($r['trips'])) : '—' ?></td>
                                        <td role="cell" data-label="Berat (tan)" class="text-end"><?= e(cwTonnes($r['tonnes'])) ?></td>
                                        <td role="cell" data-label="Dihantar" class="small cw-col-note">
                                            <?php if ($r['imported']): ?>
                                                <span class="text-muted">Diimport</span>
                                            <?php elseif ($r['submitted_at'] !== null && $r['step'] > 0): ?>
                                                <?= e(cwDate($r['submitted_at'])) ?><?php if (cwLate($r)): ?> <span class="text-danger fw-medium">Lewat</span><?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">Akhir <?= e(cwDate(cwDue($r['month']))) ?></span>
                                            <?php endif; ?>
                                            <?php if ($r['flag'] !== ''): ?>
                                                <div class="text-danger mt-1"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> <?= e($r['flag']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td role="cell" data-label="Tindakan" class="text-center">
                                            <a href="<?= e($url) ?>" class="btn-action" aria-label="Lihat laporan <?= e(cwMonthName($r['month'])) ?>" title="Lihat"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="small text-muted mt-3 pt-3 border-top" aria-live="polite">Menunjukkan <?= count($view['rows']) ?> daripada <?= e($view['total']) ?> bulan</div>
                </section>
            </main>

            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <?= jsLibrary('dashboard') ?>
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <script>
        window.addEventListener('load', function() {
            <?php foreach ($view['flash'] as $fl): if (in_array($fl['type'], ['error', 'warning', 'success'], true)) continue; ?>
                toastr[<?= json_encode(in_array($fl['type'], ['success', 'error', 'warning', 'info'], true) ? $fl['type'] : 'info') ?>](<?= json_encode((string) $fl['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
