<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see AnalysisController.php)
require_once __DIR__ . '/AnalysisController.php';
$view = handleCwAnalysis();
$c    = $view['choices'];
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Analisis | Sisa Binaan</title>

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

                <?php $cwBannerPost = routeUrl('waste-construction-analysis'); require dirname(__DIR__) . '/Shared/SampleBanner.php'; ?>

                <!-- Pilihan tempoh -->
                <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="anRangeTitle">
                    <h2 class="h6 fw-semibold mb-3" id="anRangeTitle">Tempoh</h2>
                    <form method="get" action="<?= e(routeUrl('waste-construction-analysis')) ?>" class="table-toolbar flex-wrap justify-content-start">
                        <?php foreach (['dari' => 'Dari', 'hingga' => 'Hingga'] as $name => $label): ?>
                            <label for="an<?= e($label) ?>" class="small fw-semibold"><?= e($label) ?></label>
                            <select id="an<?= e($label) ?>" name="<?= e($name) ?>" class="form-select toolbar-ctl toolbar-select">
                                <?php foreach (array_keys($view['all']) as $ym): ?>
                                    <option value="<?= e($ym) ?>" <?= $ym === $c[$name] ? 'selected' : '' ?>><?= e(cwMonthName($ym)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endforeach; ?>
                        <label class="form-check cw-filter-check d-inline-flex align-items-center gap-2 mb-0 small">
                            <input type="checkbox" class="form-check-input cw-check mt-0" name="semua" value="1" <?= $c['semua'] ? 'checked' : '' ?>>
                            <span>Termasuk bulan belum dikunci</span>
                        </label>
                        <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-eye" aria-hidden="true"></i><span>Papar</span></button>
                        <?php if ($view['canCsv'] && $view['used'] !== []): ?>
                            <a href="<?= e(routeUrl('waste-construction-analysis-csv', $view['query'])) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i><span>Muat Turun Data (CSV)</span></a>
                        <?php endif; ?>
                    </form>
                    <nav class="d-flex flex-wrap gap-2 mt-3" aria-label="Tempoh pantas">
                        <?php foreach ($view['presets'] as [$label, $from, $to]): $on = $from === $c['dari'] && $to === $c['hingga']; ?>
                            <a href="<?= e(routeUrl('waste-construction-analysis', ['dari' => $from, 'hingga' => $to] + ($c['semua'] ? ['semua' => '1'] : []))) ?>" class="btn btn-sm <?= $on ? 'btn-primary' : 'btn-outline-secondary' ?>" <?= $on ? 'aria-current="true"' : '' ?>><?= e($label) ?></a>
                        <?php endforeach; ?>
                    </nav>
                </section>

                <?php if ($view['badRange']): ?>
                    <div class="alert alert-danger small mb-4" role="alert">Bulan "Dari" mesti sebelum atau sama dengan bulan "Hingga".</div>
                <?php else: ?>
                    <p class="small text-muted mb-3">
                        <?= count($view['used']) ?> bulan dikira<?= $view['left'] > 0 ? '; ' . e($view['left']) . ' bulan belum dikunci tidak dikira' : '' ?><?= $view['noData'] > 0 ? '; ' . e($view['noData']) . ' bulan belum ada laporan' : '' ?>.
                    </p>

                    <?php if ($view['used'] === []): ?>
                        <section class="isisa-card p-3 p-md-4 mb-4">
                            <p class="small mb-0">Tiada bulan yang dikunci dalam tempoh ini.<?= $view['left'] > 0 ? ' Tandakan "Termasuk bulan belum dikunci" untuk melihat angka sementara.' : '' ?></p>
                        </section>
                    <?php else: ?>
                        <section class="row g-3 g-lg-4 mb-4" aria-label="Jumlah tempoh">
                            <?php foreach ($view['cards'] as [$icon, $value, $label]): ?>
                                <div class="col-12 col-sm-6 col-xl-3">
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

                        <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="anSumTitle">
                            <h2 class="h6 fw-semibold mb-1" id="anSumTitle">Rumusan</h2>
                            <p class="text-muted small mb-3">Dijana terus daripada angka di halaman ini.</p>
                            <ul class="small mb-0 ps-3 d-flex flex-column gap-1">
                                <?php foreach ($view['sentences'] as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
                            </ul>
                        </section>

                        <div class="row g-3 g-lg-4 mb-4">
                            <div class="col-12 col-xl-6">
                                <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="anTypeTitle">
                                    <h2 class="h6 fw-semibold mb-3" id="anTypeTitle">Mengikut Jenis Sisa</h2>
                                    <?= cwShareTable($view['used'], 'types') ?>
                                </section>
                            </div>
                            <div class="col-12 col-xl-6">
                                <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="anSourceTitle">
                                    <h2 class="h6 fw-semibold mb-3" id="anSourceTitle">Mengikut Sumber Sisa</h2>
                                    <?= cwShareTable($view['used'], 'sources') ?>
                                </section>
                            </div>
                            <?php if (array_filter($view['used'], static fn(array $x): bool => cwTripSum($x, 'types') === null || cwTripSum($x, 'sources') === null) !== []): ?>
                            <div class="col-12">
                                <p class="small text-muted mb-0">"—" pada lajur Trip bermaksud bilangan trip ikut jenis atau sumber tidak direkod bagi semua bulan dalam tempoh ini.</p>
                            </div>
                            <?php endif; ?>
                        </div>

                        <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="anAreaTitle">
                            <h2 class="h6 fw-semibold mb-1" id="anAreaTitle">Mengikut Kawasan</h2>
                            <p class="text-muted small mb-3">Daripada fail trip <?= e(CwReport::OPERATOR) ?>, jadi hanya bagi bulan yang dihantar dengan fail trip.</p>
                            <?php if ($view['areaMonths'] === []): ?>
                                <p class="small text-muted mb-0">Tiada bulan dengan fail trip dalam tempoh ini.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th scope="col">Bulan</th>
                                                <?php foreach (CwReference::areas() as [$name]): ?><th scope="col" class="text-end"><?= e($name) ?> (tan)</th><?php endforeach; ?>
                                                <th scope="col" class="text-end">Tidak Dinyatakan (%)</th>
                                                <th scope="col" class="text-end">Trip Panel MBSA</th>
                                            </tr>
                                        </thead>
                                        <tbody class="tabular-nums">
                                            <?php foreach ($view['areaMonths'] as $m): $td = $m['areas']['TD']['kg'] ?? 0; $over = $td / max(1, $m['kg']) * 100 > CwReference::limit('UNSTATED_PCT'); ?>
                                                <tr>
                                                    <th scope="row" class="fw-normal"><a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $m['r']['month'], 'tab' => 'kawasan'])) ?>"><?= e(cwMonthName($m['r']['month'])) ?></a></th>
                                                    <?php foreach (array_keys(CwReference::areas()) as $code): ?><td class="text-end"><?= e(cwTonnes(($m['areas'][$code]['kg'] ?? 0) / 1000)) ?></td><?php endforeach; ?>
                                                    <td class="text-end<?= $over ? ' text-warning-emphasis fw-semibold' : '' ?>"><?= e(cwPercent((float) $td, (float) $m['kg'])) ?></td>
                                                    <td class="text-end"><?= e(cwInt($m['panelTrips'])) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <p class="small text-muted mt-2 mb-0">Shah Alam termasuk panel MBSA dan bukan panel. Peratus tidak dinyatakan melebihi <?= CwReference::limit('UNSTATED_PCT') ?>% ditandakan.</p>
                            <?php endif; ?>
                        </section>

                        <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="anTrendTitle">
                            <h2 class="h6 fw-semibold mb-3" id="anTrendTitle">Perubahan Bulan ke Bulan</h2>
                            <div class="table-responsive">
                                <table class="table table-isisa align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="col">Bulan</th>
                                            <th scope="col" class="text-end">Trip</th>
                                            <th scope="col" class="text-end">Berat (tan)</th>
                                            <th scope="col" class="cw-col-bar"><span class="visually-hidden">Bar berat</span></th>
                                            <th scope="col" class="text-end">Berbanding bulan sebelumnya</th>
                                        </tr>
                                    </thead>
                                    <tbody class="tabular-nums">
                                        <?php foreach ($view['trend'] as $t): ?>
                                            <tr>
                                                <th scope="row" class="fw-normal text-nowrap"><a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $t['r']['month']])) ?>"><?= e(cwMonthName($t['r']['month'])) ?></a><?= $t['r']['step'] !== 6 ? ' *' : '' ?></th>
                                                <td class="text-end"><?= e(cwInt($t['r']['trips'])) ?></td>
                                                <td class="text-end"><?= e(cwTonnes($t['tonnes'])) ?></td>
                                                <td><div aria-hidden="true" class="cw-bar" style="width: <?= e($t['bar']) ?>%;"></div></td>
                                                <td class="text-end"><?= $t['change'] === null ? '—' : ($t['change'] >= 0 ? '+' : '') . number_format($t['change']) . '%' ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if ($c['semua'] && array_filter($view['used'], static fn(array $x): bool => $x['step'] !== 6) !== []): ?>
                                <p class="small text-muted mt-2 mb-0">* Belum dikunci; angka mungkin berubah.</p>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>

                    <section class="isisa-card p-3 p-md-4" id="perhatian" aria-labelledby="anIssueTitle">
                        <h2 class="h6 fw-semibold mb-1" id="anIssueTitle">Perkara Perlu Disusuli</h2>
                        <p class="text-muted small mb-3">Semua bulan dalam tempoh ini, termasuk yang belum dikunci. Yang paling mendesak di atas.</p>
                        <?= cwIssueTable($view['issues']) ?>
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
