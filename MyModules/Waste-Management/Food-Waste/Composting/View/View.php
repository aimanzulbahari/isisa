<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ViewController.php): POST saves the next step and redirects, GET returns the data to show
require_once __DIR__ . '/ViewController.php';
$view = handleFwCompostingView();
$old  = $view['old'];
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
                        <!-- Maklumat Rekod -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="recordTitle">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                <h2 class="h6 fw-semibold mb-0 tabular-nums" id="recordTitle">Pengkomposan <?= e($view['id']) ?></h2>
                                <span class="badge-status badge-status-<?= e($view['badge']) ?>">
                                    <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($view['status']) ?>
                                </span>
                            </div>
                            <?php require dirname(__DIR__, 2) . '/Record/Details.php'; ?>
                            <?php if ($view['yieldNote'] !== null): ?>
                                <!-- Peringatan, bukan ralat (URS C4.6) -->
                                <div class="alert alert-<?= e($view['yieldNote']['tone']) ?> small mt-3 mb-0" role="note"><?= e($view['yieldNote']['text']) ?></div>
                            <?php endif; ?>
                            <?php if ($view['reweigh'] !== null): ?>
                                <!-- Penerimaan dibetulkan selepas sisa masuk ke mesin -->
                                <div class="alert alert-warning small mt-3 mb-0" id="berat-terkini" style="scroll-margin-top: 5rem;" role="note">
                                    <p class="mb-0"><?= e($view['reweigh']['text']) ?></p>
                                    <?php if ($view['reweigh']['block'] !== null): ?>
                                        <p class="mt-2 mb-0"><?= e($view['reweigh']['block']) ?></p>
                                    <?php elseif ($view['mayEdit']): ?>
                                        <form method="post" action="<?= e($view['postUrl']) ?>" class="mt-2">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="versi" value="<?= e($view['version']) ?>">
                                            <button type="submit" name="tindakan" value="REWEIGH" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-repeat" aria-hidden="true"></i><span>Guna Berat Terkini</span></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </section>

                        <?php require dirname(__DIR__, 2) . '/Record/Related.php'; ?>
                    </div>

                    <div class="col-12 col-lg-4 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Langkah seterusnya (URS C4.5, C4.7) dan Sunting. Disemak semula oleh pelayan -->
                        <section class="isisa-card p-3 p-md-4" id="kompos-keluar" style="scroll-margin-top: 5rem;" aria-labelledby="actionTitle">
                            <?php if ($view['inMachine']): ?>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                    <h2 class="h6 fw-semibold mb-0" id="actionTitle">Kompos Keluar</h2>
                                    <?php if ($view['queue'] !== null && $view['queue']['total'] > 1): $queue = $view['queue']; ?>
                                        <!-- Giliran: mesin yang menunggu berat kompos keluar, paling lama dahulu -->
                                        <nav class="d-flex align-items-center gap-2" aria-label="Giliran mesin menunggu berat">
                                            <span class="small text-muted tabular-nums"><?= e($queue['now']) ?> daripada <?= e($queue['total']) ?></span>
                                            <?php if ($queue['prev'] !== null): ?>
                                                <a href="<?= e($queue['prev']) ?>" class="btn-action" aria-label="Mesin sebelumnya" title="Mesin sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                                            <?php endif; ?>
                                            <?php if ($queue['next'] !== null): ?>
                                                <a href="<?= e($queue['next']) ?>" class="btn-action" aria-label="Mesin seterusnya" title="Mesin seterusnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                                            <?php endif; ?>
                                        </nav>
                                    <?php endif; ?>
                                </div>
                                <p class="small mb-2"><span class="fw-semibold"><?= e($view['centre']) ?></span><br><?= e($view['batch']) ?></p>
                                <?php if ($view['daysLate'] !== null): ?>
                                    <div class="alert alert-warning small py-2 px-3 mb-3" role="note">Sudah <?= e($view['daysLate']) ?> hari dalam mesin. Biasanya siap dalam kira-kira 24 jam.</div>
                                <?php endif; ?>
                                <?php if (!$view['mayEdit']): ?>
                                    <p class="small mb-0">Sisa masih dalam mesin. Berat kompos keluar diisi selepas siap.</p>
                                <?php else: ?>
                                    <p class="text-muted small mb-3">Isi selepas kompos keluar dari mesin. Beratnya terus ditambah ke stok <?= e($view['centre']) ?>.</p>
                                    <form method="post" action="<?= e($view['postUrl']) ?>" class="form-isisa" novalidate data-fw-validate aria-labelledby="actionTitle">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="versi" value="<?= e($view['version']) ?>">
                                        <div class="mb-3">
                                            <label for="outputKg" class="form-label">Berat Kompos Keluar</label>
                                            <div class="input-group has-validation">
                                                <input type="number" class="form-control" id="outputKg" name="berat_keluar" value="<?= e($old['berat_keluar']) ?>" min="0" max="<?= e(number_format($view['inputKg'], 2, '.', '')) ?>" step="0.01" inputmode="decimal" placeholder="0.00" required aria-describedby="outputKgHelp">
                                                <span class="input-group-text">kg</span>
                                                <div class="invalid-feedback">Sila masukkan berat antara 0 dan <?= e(number_format($view['inputKg'], 2)) ?> kg (sisa dimasukkan).</div>
                                            </div>
                                            <div id="outputKgHelp" class="form-text">Julat rujukan: <?= e(number_format($view['bandKg'][0], 2)) ?> hingga <?= e(number_format($view['bandKg'][1], 2)) ?> kg (<?= FwCompostingData::yieldMin($view['startDate']) ?>–<?= FwCompostingData::yieldMax($view['startDate']) ?>% daripada sisa dimasukkan).</div>
                                        </div>
                                        <div class="mb-3">
                                            <label for="outputDate" class="form-label">Tarikh Siap</label>
                                            <input type="date" class="form-control" id="outputDate" name="tarikh_siap" value="<?= e($old['tarikh_siap']) ?>" min="<?= e($view['startDate']) ?>" max="<?= e($view['today']) ?>" required>
                                            <div class="invalid-feedback">Sila pilih tarikh antara tarikh mula dan hari ini.</div>
                                        </div>
                                        <div class="mb-3">
                                            <label for="outputNote" class="form-label">Catatan (Pilihan)</label>
                                            <textarea class="form-control" id="outputNote" name="catatan" rows="2" maxlength="1000" aria-describedby="outputNoteHelp"><?= e($old['catatan']) ?></textarea>
                                            <div id="outputNoteHelp" class="form-text">Contohnya sebab berat di luar julat rujukan.</div>
                                        </div>
                                        <button type="submit" name="tindakan" value="OUTPUT" class="btn btn-primary toolbar-ctl w-100 justify-content-center">
                                            <i class="bi bi-save" aria-hidden="true"></i><span>Simpan Kompos Keluar</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <h2 class="h6 fw-semibold <?= $view['next'] !== null && $view['mayEdit'] ? 'mb-3' : 'mb-1' ?>" id="actionTitle">Langkah Seterusnya</h2>
                                <?php if ($view['next'] === null): ?>
                                    <p class="small mb-0">Semua langkah selesai. Kompos daripada rekod ini dalam edaran.</p>
                                <?php elseif (!$view['mayEdit']): ?>
                                    <p class="small mb-0">Langkah seterusnya: <?= e($view['next']) ?>.</p>
                                <?php else: ?>
                                    <form method="post" action="<?= e($view['postUrl']) ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="versi" value="<?= e($view['version']) ?>">
                                        <button type="submit" name="tindakan" value="NEXT" class="btn btn-primary toolbar-ctl w-100 justify-content-center">
                                            <i class="bi bi-arrow-right" aria-hidden="true"></i><span>Tukar Status kepada <?= e($view['next']) ?></span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <p class="form-text mt-2 mb-0">Kompos ini sudah ditambah ke <a href="<?= e($view['stockUrl']) ?>">stok <?= e($view['centre']) ?></a>.</p>
                            <?php endif; ?>
                            <?php require dirname(__DIR__, 2) . '/Record/EditButton.php'; ?>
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
