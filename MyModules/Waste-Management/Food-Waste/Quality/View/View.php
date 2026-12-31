<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ViewController.php): returns the data to show, or sends the lab report
require_once __DIR__ . '/ViewController.php';
$view = handleFwQualityView();
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($view['id']) ?> | Sisa Makanan</title>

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
                <?php require dirname(__DIR__, 2) . '/Record/FlashAlert.php'; ?>

                <div class="d-flex mb-3">
                    <a href="<?= e($view['listUrl']) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i><span><?= e($view['listName']) ?></span>
                    </a>
                </div>

                <div class="row g-3 g-lg-4">
                    <div class="col-12 col-lg-8 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Maklumat Sampel -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="recordTitle">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                <h2 class="h6 fw-semibold mb-0 tabular-nums" id="recordTitle">Ujian Kualiti <?= e($view['id']) ?></h2>
                                <span class="badge-status badge-status-<?= e($view['badge']) ?>">
                                    <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($view['outcome']) ?>
                                </span>
                            </div>
                            <?php require dirname(__DIR__, 2) . '/Record/Details.php'; ?>
                            <?php if ($view['outside'] !== []): ?>
                                <div class="alert alert-warning small mt-3 mb-0" role="note"><?= e(implode(' dan ', $view['outside'])) ?> di luar had MS 1517.</div>
                            <?php endif; ?>
                        </section>

                        <!-- Keputusan setiap ujian, berbanding had MS 1517 pada tarikh sampel -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="resultsTitle">
                            <h2 class="h6 fw-semibold mb-1" id="resultsTitle">Keputusan Ujian</h2>
                            <p class="text-muted small mb-3">Seperti dalam laporan makmal. Kelembapan dan bahan organik disemak dengan had piawaian MS 1517.</p>
                            <div class="table-responsive">
                                <table class="table table-isisa table-stack fw-table fw-list align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="col">Ujian</th>
                                            <th scope="col" class="text-end">Keputusan</th>
                                            <th scope="col">Had MS 1517</th>
                                            <th scope="col">Semakan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="tabular-nums">
                                        <?php foreach ($view['results'] as $r): ?>
                                            <tr>
                                                <th scope="row" class="fw-title fw-normal"><?= e($r['label']) ?></th>
                                                <td class="text-end" data-label="Keputusan"><?= $r['value'] === '' ? '<span class="text-muted">Tidak diuji</span>' : e($r['value']) ?></td>
                                                <td data-label="Had MS 1517"><?= $r['limit'] === '' ? '<span class="text-muted">Belum ditetapkan</span>' : e($r['limit']) ?></td>
                                                <td data-label="Semakan">
                                                    <?php if ($r['ok'] === true): ?>
                                                        <span class="badge-status badge-status-success"><i class="bi bi-check-lg" aria-hidden="true"></i>Dalam had</span>
                                                    <?php elseif ($r['ok'] === false): ?>
                                                        <span class="badge-status badge-status-danger"><i class="bi bi-exclamation-lg" aria-hidden="true"></i>Di luar had</span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <div class="col-12 col-lg-4 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Laporan makmal (PDF) -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="reportTitle">
                            <h2 class="h6 fw-semibold mb-1" id="reportTitle">Laporan Makmal</h2>
                            <?php if ($view['report'] === ''): ?>
                                <p class="small text-muted mb-0">Tiada laporan dilampirkan.<?= $view['mayEdit'] ? ' Tambah dengan Sunting Rekod.' : '' ?></p>
                            <?php elseif (!$view['reportOk']): ?>
                                <p class="small text-break mb-1"><?= e($view['report']) ?></p>
                                <p class="small text-muted mb-0">Fail ini tiada dalam storan.</p>
                            <?php else: ?>
                                <p class="small text-break mb-3"><?= e($view['report']) ?></p>
                                <a href="<?= e($view['reportUrl']) ?>" class="btn toolbar-ctl toolbar-ctl-outline w-100 justify-content-center" target="_blank" rel="noopener">
                                    <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i><span>Buka Laporan PDF<span class="visually-hidden"> (tab baharu)</span></span>
                                </a>
                            <?php endif; ?>
                        </section>

                        <!-- Tindakan: Sunting sahaja. Disemak semula oleh pelayan -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="actionTitle">
                            <h2 class="h6 fw-semibold mb-1" id="actionTitle">Tindakan</h2>
                            <p class="small mb-0">Ujian kualiti tidak melalui semakan penyelia.</p>
                            <?php require dirname(__DIR__, 2) . '/Record/EditButton.php'; ?>
                            <a class="small d-inline-block mt-3" href="<?= e($view['centreUrl']) ?>">Semua ujian pusat ini</a>
                        </section>

                        <?php require dirname(__DIR__, 2) . '/Record/Timeline.php'; ?>
                    </div>
                </div>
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
            <?php foreach ($view['flash'] as $f): if (in_array($f['type'], ['error', 'warning', 'success'], true)) continue; ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
