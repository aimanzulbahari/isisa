<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ListController.php): returns the data to show
require_once __DIR__ . '/ListController.php';
$view = handleFwReviewList();

$reviewer = $view['reviewer'];
$pg       = $view['page'];
$filtered = $view['q'] !== '' || $view['type'] !== '' || $view['stage'] !== '' || $view['zone'] !== '';
$defaultStage = $reviewer['level'] > 0 ? 'Menunggu Anda' : 'Semua Menunggu';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Semakan | Sisa Makanan</title>

    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/food-waste-css/food-waste.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <!-- Tab: halaman yang berkongsi satu pautan menu (Record/AreaTabs.php) -->
                <?php $fwTabs = 'review'; require dirname(__DIR__, 2) . '/Record/AreaTabs.php'; ?>

                <?php $fwSampleNote = FwReferenceData::sampleNote(); ?>
                <?php if ($fwSampleNote !== null || $view['tryOptions'] !== []): ?>
                <div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <div class="flex-grow-1">
                        <?php if ($fwSampleNote !== null): ?><p class="mb-0"><?= e($fwSampleNote) ?></p><?php endif; ?>

                        <?php if ($view['tryOptions'] !== []): ?>
                            <!-- Sementara: Superadmin mencuba peranan penyemak (lihat fwReviewTryOptions dalam ReviewRules.php) -->
                            <form method="post" action="<?= e(routeUrl('waste-food-review')) ?>" class="table-toolbar justify-content-start mt-2" data-fw-no-warn>
                                <?= csrfField() ?>
                                <label for="reviewTry" class="fw-semibold">Cuba halaman ini sebagai</label>
                                <select id="reviewTry" name="cuba_sebagai" class="form-select toolbar-ctl toolbar-select">
                                    <option value="">Lihat sahaja</option>
                                    <?php foreach ($view['tryOptions'] as $code => [, , $title]): ?>
                                        <option value="<?= e($code) ?>" <?= $code === $view['try'] ? 'selected' : '' ?>><?= e($title) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center">Tukar</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($reviewer['level'] === 1 && $reviewer['zone'] === null): ?>
                    <div class="alert alert-danger small mb-4" role="alert">Akaun anda belum dipautkan dengan mana-mana zon, jadi tiada rekod dipaparkan. Sila hubungi pentadbir.</div>
                <?php endif; ?>

                <!-- Kad Statistik -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan Statistik">
                    <?php
                    $icons = ['L1' => 'bi-hourglass-top', 'L2' => 'bi-hourglass-split', 'NEEDS_CORRECTION' => 'bi-arrow-return-left', 'VERIFIED' => 'bi-check2-circle'];
                    $n = 0;
                    foreach ($view['counts'] as $code => $count): $n++; ?>
                        <div class="col-6 col-xl-3 animate-in delay-<?= $n ?>">
                            <div class="isisa-card stat-card d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle">
                                        <i class="bi <?= e($icons[$code]) ?>" aria-hidden="true"></i>
                                    </div>
                                </div>
                                <div>
                                    <div class="stat-value tabular-nums mb-1"><?= e(number_format($count)) ?></div>
                                    <div class="stat-label"><?= e($view['stageOptions'][$code]) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

                <!-- Jadual Semakan -->
                <section class="row g-3 g-lg-4">
                    <div class="col-12 animate-in delay-4">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="table-head mb-3">
                                <div>
                                    <h3 class="h6 fw-semibold mb-1" id="reviewTableTitle">Rekod untuk Disemak</h3>
                                    <p class="text-muted small mb-0">Disokong oleh penyelia zon, kemudian disahkan oleh Ketua Unit. Rekod paling lama dahulu.</p>
                                </div>

                                <form method="get" action="<?= e(routeUrl('waste-food-review')) ?>" class="table-toolbar" role="search">
                                    <div class="toolbar-search">
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        <input type="search" id="reviewSearch" name="q" value="<?= e($view['q']) ?>" maxlength="100" class="form-control toolbar-ctl" placeholder="Cari ID, premis atau pusat..." aria-label="Carian rekod semakan">
                                    </div>
                                    <select id="reviewFilterStage" name="stage" class="form-select toolbar-ctl toolbar-select" style="min-width: 200px;" aria-label="Tapis mengikut peringkat semakan">
                                        <option value=""><?= e($defaultStage) ?></option>
                                        <?php foreach ($view['stageOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['stage'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="reviewFilterType" name="type" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut jenis rekod">
                                        <option value="">Semua Jenis</option>
                                        <?php foreach ($view['typeOptions'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['type'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($view['zoneOptions'] !== []): ?>
                                        <select id="reviewFilterZone" name="zone" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut zon">
                                            <option value="">Semua Zon</option>
                                            <?php foreach ($view['zoneOptions'] as $code => $label): ?>
                                                <option value="<?= e($code) ?>" <?= $code === $view['zone'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                    <button type="submit" class="btn toolbar-ctl <?= $view['queue'] !== [] ? 'toolbar-ctl-outline' : 'btn-primary' ?>">
                                        <i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span>
                                    </button>
                                    <?php if ($filtered): ?>
                                        <a href="<?= e(routeUrl('waste-food-review')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($view['queue'] !== []): ?>
                                        <a href="<?= e(routeUrl('waste-food-review-view', ['id' => $view['queue'][0]])) ?>" class="btn btn-primary toolbar-ctl">
                                            <i class="bi bi-play-fill" aria-hidden="true"></i><span>Mula Menyemak (<?= e(count($view['queue'])) ?>)</span>
                                        </a>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <div class="table-responsive" role="region" aria-labelledby="reviewTableTitle" tabindex="0">
                                <table class="table table-isisa table-stack fw-table fw-list align-middle">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="width: 44px;">No.</th>
                                            <th scope="col">ID / Tarikh</th>
                                            <th scope="col">Premis / Pusat</th>
                                            <th scope="col" class="text-end">Berat (kg)</th>
                                            <th scope="col">Perlu Perhatian</th>
                                            <th scope="col">Status</th>
                                            <th scope="col" class="text-center" style="width: 92px;">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="tabular-nums">
                                        <?php if ($view['rows'] === []): ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-4"><?= $filtered || $reviewer['level'] === 0 ? 'Tiada rekod dijumpai.' : 'Tiada rekod menunggu anda.' ?></td>
                                            </tr>
                                        <?php endif; ?>
                                        <?php foreach ($view['rows'] as $i => $row): ?>
                                            <tr>
                                                <td class="fw-no text-muted"><?= e($pg['offset'] + $i + 1) ?></td>
                                                <td class="fw-title">
                                                    <div class="fw-semibold text-nowrap"><?= e($row['ref_no']) ?></div>
                                                    <div class="small text-muted text-nowrap"><?= e($row['type']) ?> · <?= e($row['date']) ?></div>
                                                </td>
                                                <td data-label="Premis / Pusat">
                                                    <div><?= e($row['place']) ?></div>
                                                    <div class="small text-muted"><?= e($row['contractor']) ?> · <span class="text-nowrap"><?= e($row['zone']) ?></span></div>
                                                </td>
                                                <td class="text-end" data-label="Berat (kg)"><?= e($row['weight']) ?></td>
                                                <td style="min-width: 180px;" data-label="Perlu Perhatian">
                                                    <?php if ($row['issues'] === []): ?>
                                                        <span class="text-muted">Tiada</span>
                                                    <?php endif; ?>
                                                    <?php foreach ($row['issues'] as $issue): ?>
                                                        <div class="small d-flex gap-2">
                                                            <i class="bi bi-exclamation-triangle-fill text-danger" aria-hidden="true"></i><span><?= e($issue['text']) ?></span>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </td>
                                                <td data-label="Status">
                                                    <span class="badge-status badge-status-<?= e($row['badge']) ?>">
                                                        <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($row['stage']) ?>
                                                    </span>
                                                </td>
                                                <td class="text-center" data-label="Tindakan">
                                                    <?php if ($row['canReview']): ?>
                                                        <a href="<?= e(routeUrl('waste-food-review-view', ['id' => $row['ref_no']])) ?>" class="btn toolbar-ctl toolbar-ctl-outline" aria-label="Semak <?= e($row['ref_no']) ?>">
                                                            <i class="bi bi-clipboard-check" aria-hidden="true"></i><span>Semak</span>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="<?= e(routeUrl('waste-food-review-view', ['id' => $row['ref_no']])) ?>" class="btn-action" aria-label="Lihat rekod <?= e($row['ref_no']) ?>" title="Lihat"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
                                <div class="small text-muted" aria-live="polite">
                                    Menunjukkan <?= e($pg['from']) ?>–<?= e($pg['to']) ?> daripada <?= e($pg['total']) ?> rekod
                                </div>
                                <?php if ($pg['last'] > 1): ?>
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
            <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
