<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ViewController.php): returns the data to show
require_once __DIR__ . '/ViewController.php';
$view = handleFwReviewView();

$reviewer = $view['reviewer'];
$queue    = $view['queue'];
$checkLooks = [
    'success' => ['bi-check-lg', 'Baik'],
    'info'    => ['bi-info-lg', 'Makluman'],
    'warning' => ['bi-exclamation-lg', 'Perhatian'],
    'danger'  => ['bi-exclamation-lg', 'Perhatian'],
];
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

                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <a href="<?= e($view['listUrl']) ?>" class="btn toolbar-ctl toolbar-ctl-outline me-auto">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i><span><?= e($view['listName']) ?></span>
                    </a>
                    <?php if ($queue !== null): ?>
                        <!-- Giliran: rekod yang menunggu penyemak ini, paling lama dahulu -->
                        <nav class="d-flex align-items-center gap-2" aria-label="Giliran semakan">
                            <span class="small text-muted tabular-nums">Rekod <?= e($queue['now']) ?> daripada <?= e($queue['total']) ?></span>
                            <?php if ($queue['prev'] !== null): ?>
                                <a href="<?= e($queue['prev']) ?>" class="btn-action" aria-label="Rekod sebelumnya" title="Rekod sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                            <?php endif; ?>
                            <?php if ($queue['next'] !== null): ?>
                                <a href="<?= e($queue['next']) ?>" class="btn-action" aria-label="Rekod seterusnya" title="Rekod seterusnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </div>

                <div class="row g-3 g-lg-4">
                    <div class="col-12 col-lg-8 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Maklumat Rekod -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="recordTitle">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                <div>
                                    <h2 class="h6 fw-semibold mb-1 tabular-nums" id="recordTitle"><?= e($view['type']) ?> <?= e($view['id']) ?></h2>
                                    <p class="text-muted small mb-0"><?= e($view['zone']) ?></p>
                                </div>
                                <span class="badge-status badge-status-<?= e($view['badge']) ?>">
                                    <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($view['stage']) ?>
                                </span>
                            </div>
                            <?php require dirname(__DIR__, 2) . '/Record/Details.php'; ?>
                        </section>

                        <!-- Semakan Automatik (URS D4): membantu penyemak, tidak membuat keputusan -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="checksTitle">
                            <h2 class="h6 fw-semibold mb-3" id="checksTitle">Semakan Automatik</h2>
                            <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                                <?php foreach ($view['checks'] as $check): [$icon, $word] = $checkLooks[$check['tone']]; ?>
                                    <li class="d-flex align-items-start gap-2">
                                        <span class="badge-status badge-status-<?= e($check['tone']) ?> flex-shrink-0"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i><?= e($word) ?></span>
                                        <span class="small pt-1"><?= e($check['text']) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>

                        <!-- Rekod Berkaitan: pusat, tarikh dan kontraktor yang sama -->
                        <?php require dirname(__DIR__, 2) . '/Record/Related.php'; ?>
                    </div>

                    <div class="col-12 col-lg-4 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Tindakan: semak atau sunting. Peraturan dalam ReviewRules.php, disemak semula oleh pelayan -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="actionTitle">
                            <h2 class="h6 fw-semibold mb-1" id="actionTitle">Keputusan Semakan</h2>
                            <?php if ($reviewer['level'] > 0): ?>
                                <p class="text-muted small mb-3">Anda menyemak sebagai <?= e($reviewer['title']) ?><?= $reviewer['trying'] ? ' (cubaan)' : '' ?>.</p>
                            <?php endif; ?>

                            <?php if ($view['block'] !== null): ?>
                                <p class="small mb-0"><?= e($view['block']) ?></p>
                                <?php if ($view['edit'] !== null): ?>
                                    <a href="<?= e($view['edit']['url']) ?>" class="btn toolbar-ctl <?= $view['edit']['main'] ? 'btn-primary' : 'toolbar-ctl-outline' ?> w-100 justify-content-center mt-3" aria-describedby="editHelp">
                                        <i class="bi bi-pencil" aria-hidden="true"></i><span>Sunting Rekod</span>
                                    </a>
                                    <p id="editHelp" class="form-text mt-2 mb-0"><?= e($view['edit']['help']) ?></p>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php $approve = array_key_first(FW_REVIEW_ACTIONS[$reviewer['level']]); ?>
                                <form method="post" action="<?= e($view['postUrl']) ?>" class="form-isisa" novalidate data-fw-validate aria-labelledby="actionTitle">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="versi" value="<?= e($view['version']) ?>">
                                    <?php if ($view['flags'] !== []): ?>
                                        <!-- Ada semakan automatik bertanda merah: rekod masih boleh diterima, tetapi dengan sebab -->
                                        <div class="mb-3">
                                            <div id="approveFlags" class="alert alert-danger small py-2 px-3 mb-3">
                                                <strong>Semak dahulu:</strong>
                                                <ul class="mb-0 ps-3">
                                                    <?php foreach ($view['flags'] as $flag): ?>
                                                        <li><?= e($flag) ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                            <label for="approveNote" class="form-label">Kenapa rekod ini boleh diterima?</label>
                                            <textarea class="form-control" id="approveNote" name="catatan" rows="3" maxlength="<?= FW_REVIEW_NOTE_MAX ?>" required aria-describedby="approveFlags approveNoteHelp"><?= e((string) $view['oldReason']) ?></textarea>
                                            <div class="invalid-feedback">Nyatakan sebab, atau minta pembetulan.</div>
                                            <div id="approveNoteHelp" class="form-text">Sebab ini disimpan dalam Perjalanan Rekod.</div>
                                        </div>
                                    <?php endif; ?>
                                    <button type="submit" name="tindakan" value="<?= e($approve) ?>" class="btn btn-primary toolbar-ctl w-100 justify-content-center" aria-describedby="approveHelp">
                                        <i class="bi bi-check-lg" aria-hidden="true"></i><span><?= e(FW_REVIEW_ACTIONS[$reviewer['level']][$approve]) ?></span>
                                    </button>
                                    <p id="approveHelp" class="form-text mt-2 mb-3">
                                        <?= $reviewer['level'] === 1
                                            ? 'Selepas disokong, rekod dihantar kepada Ketua Unit untuk pengesahan akhir.'
                                            : 'Selepas disahkan, rekod digunakan dalam laporan dan hanya pentadbir boleh mengubahnya.' ?>
                                    </p>
                                </form>

                                <details <?= $view['old'] !== null ? 'open' : '' ?>>
                                    <summary class="btn toolbar-ctl toolbar-ctl-outline w-100 justify-content-center">
                                        <i class="bi bi-arrow-return-left" aria-hidden="true"></i><span>Minta Pembetulan</span>
                                    </summary>
                                    <form method="post" action="<?= e($view['postUrl']) ?>" class="form-isisa mt-3" novalidate data-fw-validate aria-label="Minta pembetulan">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="versi" value="<?= e($view['version']) ?>">
                                        <label for="reviewNote" class="form-label">Apa yang perlu dibetulkan?</label>
                                        <textarea class="form-control" id="reviewNote" name="catatan" rows="4" maxlength="<?= FW_REVIEW_NOTE_MAX ?>" required aria-describedby="reviewNoteHelp"><?= e((string) $view['old']) ?></textarea>
                                        <div class="invalid-feedback">Sila nyatakan apa yang perlu dibetulkan.</div>
                                        <div id="reviewNoteHelp" class="form-text">Catatan ini dipaparkan kepada orang yang merekod.</div>
                                        <button type="submit" name="tindakan" value="RETURN" class="btn btn-primary toolbar-ctl w-100 justify-content-center mt-3">
                                            <i class="bi bi-send" aria-hidden="true"></i><span>Kembalikan dengan Catatan</span>
                                        </button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </section>

                        <?php if ($view['ack'] !== null): $ack = $view['ack']; ?>
                            <!-- Pengakuan Kontraktor (URS C3.11): kontraktor mengesahkan berat yang diterima di pusat. Tidak mengubah semakan. -->
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="ackTitle">
                                <h2 class="h6 fw-semibold mb-1" id="ackTitle">Pengakuan Kontraktor</h2>
                                <?php if ($ack['done']): ?>
                                    <p class="small mb-0 d-flex align-items-start gap-2">
                                        <i class="bi bi-check-circle-fill text-success" aria-hidden="true"></i>
                                        <span><?= e($ack['contractor']) ?> mengakui berat <?= e($ack['weight']) ?> kg yang diterima di pusat.<?php if ($ack['by'] !== null): ?><br><span class="text-muted"><?= e($ack['by']) ?></span><?php endif; ?></span>
                                    </p>
                                <?php else: ?>
                                    <p class="text-muted small mb-3"><?= e($ack['contractor']) ?> perlu mengesahkan berat <?= e($ack['weight']) ?> kg yang diterima di pusat.</p>
                                    <?php if ($ack['block'] === null): ?>
                                        <form method="post" action="<?= e($view['postUrl']) ?>">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="versi" value="<?= e($view['version']) ?>">
                                            <button type="submit" name="tindakan" value="ACKNOWLEDGE" class="btn toolbar-ctl toolbar-ctl-outline w-100 justify-content-center" aria-describedby="ackHelp">
                                                <i class="bi bi-hand-thumbs-up" aria-hidden="true"></i><span>Akui Penerimaan</span>
                                            </button>
                                            <p id="ackHelp" class="form-text mt-2 mb-0">Anda mencuba sebagai <?= e($ack['contractor']) ?>. Pengakuan tidak mengubah semakan rekod ini.</p>
                                        </form>
                                    <?php else: ?>
                                        <p class="small mb-0"><?= e($ack['block']) ?></p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>

                        <!-- Sejarah semakan, kemudian langkah yang belum dibuat -->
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
