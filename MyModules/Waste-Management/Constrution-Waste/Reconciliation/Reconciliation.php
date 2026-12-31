<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ReconciliationController.php)
require_once __DIR__ . '/ReconciliationController.php';
$view = handleCwReconciliation();

/** A difference in tonnes: red with an icon when it is not zero. */
$differs = static fn(float $d): string => abs($d) < CW_TOL
    ? '<span class="text-muted">0.00</span>'
    : '<span class="text-danger fw-medium"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> ' . e(cwSigned($d)) . '</span>';
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Rekonsiliasi | Sisa Binaan</title>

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
                <?php require dirname(__DIR__) . '/Shared/FlashAlert.php'; ?>

                <?php $cwBannerPost = routeUrl('waste-construction-reconciliation'); require dirname(__DIR__) . '/Shared/SampleBanner.php'; ?>

                <!-- Perbandingan setiap bulan -->
                <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="rcMonthsTitle">
                    <div class="table-head mb-3">
                        <div>
                            <h2 class="h6 fw-semibold mb-1" id="rcMonthsTitle">Perbandingan Setiap Bulan, <?= e($view['year']) ?></h2>
                            <p class="text-muted small mb-0">Berat ikut jenis sisa sepatutnya sama dengan berat ikut sumber. <?= $view['bad'] > 0 ? e($view['bad']) . ' bulan mempunyai perbezaan.' : 'Semua bulan sepadan.' ?></p>
                        </div>
                        <?php if (count($view['years']) > 1): ?>
                            <form method="get" action="<?= e(routeUrl('waste-construction-reconciliation')) ?>" class="table-toolbar">
                                <label for="rcYear" class="small fw-semibold">Tahun</label>
                                <select id="rcYear" name="tahun" class="form-select toolbar-ctl toolbar-select">
                                    <?php foreach ($view['years'] as $year): ?>
                                        <option value="<?= e($year) ?>" <?= $year === $view['year'] ? 'selected' : '' ?>><?= e($year) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-eye" aria-hidden="true"></i><span>Papar</span></button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-isisa align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Bulan</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-end">Trip</th>
                                    <th scope="col" class="text-end">Ikut jenis (tan)</th>
                                    <th scope="col" class="text-end">Ikut sumber (tan)</th>
                                    <th scope="col" class="text-end">Beza (tan)</th>
                                    <th scope="col" class="text-end">Bahan keluar (tan)</th>
                                </tr>
                            </thead>
                            <tbody class="tabular-nums">
                                <?php foreach ($view['rows'] as $x): $st = cwStatus($x['r']); ?>
                                    <tr>
                                        <th scope="row" class="text-nowrap fw-normal"><a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $x['r']['month']])) ?>" class="fw-semibold"><?= e(cwMonthName($x['r']['month'])) ?></a></th>
                                        <td><span class="badge-status badge-status-<?= e($st['badge']) ?>"><i class="bi bi-circle-fill" aria-hidden="true"></i><?= e($st['name']) ?></span></td>
                                        <td class="text-end"><?= e(cwInt($x['r']['trips'])) ?></td>
                                        <td class="text-end"><?= e(cwTonnes($x['types'])) ?></td>
                                        <td class="text-end"><?= e(cwTonnes($x['sources'])) ?></td>
                                        <td class="text-end text-nowrap"><?= $differs($x['diff']) ?></td>
                                        <td class="text-end"><?= e(cwTonnes($x['materials'])) ?><?= $x['r']['materials_example'] ? ' <span class="small text-muted">(contoh)</span>' : '' ?><?php if ($x['materials_diff'] !== null): ?><div class="small text-nowrap">Beza dengan diterima: <?= $differs($x['materials_diff']) ?></div><?php endif; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="fw-semibold tabular-nums">
                                    <td colspan="2">Jumlah</td>
                                    <td class="text-end"><?= e(cwInt($view['total']['trips'])) ?></td>
                                    <td class="text-end"><?= e(cwTonnes($view['total']['types'])) ?></td>
                                    <td class="text-end"><?= e(cwTonnes($view['total']['sources'])) ?></td>
                                    <td class="text-end text-nowrap"><?= $differs($view['total']['diff']) ?></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <?php if ($view['cancels'] || $view['example']): ?>
                        <ul class="small text-muted mt-3 mb-0 ps-3">
                            <?php if ($view['cancels']): ?><li>Perbezaan antara bulan saling menutup, jadi jumlah setahun tetap sama.</li><?php endif; ?>
                            <?php if ($view['example']): ?><li>Berat bahan keluar masih cadangan; angka bertanda "contoh" ialah rekaan.</li><?php endif; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <!-- Jumlah dicetak dalam kertas jawatankuasa -->
                <?php if ($view['printed'] !== []): ?>
                    <section class="isisa-card p-3 p-md-4" aria-labelledby="rcPrintedTitle">
                        <h2 class="h6 fw-semibold mb-1" id="rcPrintedTitle">Kertas Jawatankuasa <?= e(cwMonthName($view['paperMonth'])) ?> (contoh)</h2>
                        <p class="text-muted small mb-3">Jumlah Januari hingga <?= e(cwMonthName($view['paperMonth'])) ?> yang dicetak dalam kertas, berbanding jumlah rekod dalam sistem. <?= $view['wrong'] > 0 ? e($view['wrong']) . ' jumlah tidak sepadan dan perlu disemak.' : 'Semua sepadan.' ?></p>
                        <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                            <?php foreach ($view['printed'] as $c): ?>
                                <li class="d-flex gap-2">
                                    <i class="bi <?= $c['ok'] ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-danger' ?> mt-1" aria-hidden="true"></i>
                                    <div><span class="visually-hidden"><?= $c['ok'] ? 'Sepadan: ' : 'Tidak sepadan: ' ?></span><span class="fw-semibold"><?= e($c['name']) ?>.</span> <?= e($c['text']) ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>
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
