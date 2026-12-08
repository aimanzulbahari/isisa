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
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($view['id']) ?> | Sisa Makanan</title>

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
                                    <h3 class="h6 fw-semibold mb-1 tabular-nums" id="recordTitle"><?= e($view['type']) ?> <?= e($view['id']) ?></h3>
                                    <p class="text-muted small mb-0"><?= e($view['zone']) ?></p>
                                </div>
                                <span class="badge-status badge-status-<?= e($view['badge']) ?>">
                                    <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($view['stage']) ?>
                                </span>
                            </div>
                            <dl class="row g-3 mb-0">
                                <?php foreach ($view['details'] as $label => $value): ?>
                                    <div class="<?= in_array($label, ['Premis', 'Catatan', 'Penjelasan Perbezaan'], true) ? 'col-12' : 'col-6 col-md-4' ?>">
                                        <dt class="small text-muted fw-normal"><?= e($label) ?></dt>
                                        <dd class="mb-0 fw-medium text-break tabular-nums"><?= nl2br(e($value)) ?></dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>
                        </section>

                        <!-- Semakan Automatik (URS D4): membantu penyemak, tidak membuat keputusan -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="checksTitle">
                            <h3 class="h6 fw-semibold mb-3" id="checksTitle">Semakan Automatik</h3>
                            <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                                <?php foreach ($view['checks'] as $check): [$icon, $word] = $checkLooks[$check['tone']]; ?>
                                    <li class="d-flex flex-column flex-sm-row align-items-start gap-1 gap-sm-2">
                                        <span class="badge-status badge-status-<?= e($check['tone']) ?> flex-shrink-0"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i><?= e($word) ?></span>
                                        <span class="small pt-sm-1"><?= e($check['text']) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>

                        <!-- Rekod Berkaitan: pusat, tarikh dan kontraktor yang sama -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="relatedTitle">
                            <h3 class="h6 fw-semibold mb-1" id="relatedTitle"><?= e($view['relatedTitle']) ?></h3>
                            <p class="text-muted small mb-2">Kontraktor, pusat dan tarikh yang sama.</p>
                            <?php if ($view['related'] === []): ?>
                                <p class="small mb-0">Belum ada rekod.</p>
                            <?php endif; ?>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($view['related'] as $r): ?>
                                    <li class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 border-top">
                                        <div class="small">
                                            <a href="<?= e($r['url']) ?>" class="fw-semibold tabular-nums"><?= e($r['id']) ?></a>
                                            <div class="text-muted"><?= e($r['name']) ?> · <span class="tabular-nums"><?= e($r['weight']) ?> kg</span></div>
                                        </div>
                                        <span class="badge-status badge-status-<?= e($r['badge']) ?>"><?= e($r['stage']) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    </div>

                    <div class="col-12 col-lg-4 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Tindakan: semak atau sunting. Peraturan dalam ReviewRules.php, disemak semula oleh pelayan -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="actionTitle">
                            <h3 class="h6 fw-semibold mb-1" id="actionTitle">Keputusan Semakan</h3>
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
                                <form method="post" action="<?= e($view['postUrl']) ?>" aria-labelledby="actionTitle">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="versi" value="<?= e($view['version']) ?>">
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

                        <!-- Sejarah semakan, kemudian langkah yang belum dibuat -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="historyTitle">
                            <h3 class="h6 fw-semibold mb-3" id="historyTitle">Perjalanan Rekod</h3>
                            <ol class="timeline">
                                <?php foreach ($view['timeline'] as $t): ?>
                                    <li class="timeline-item<?= $t['state'] === 'current' ? ' timeline-item-current' : '' ?>" <?= $t['state'] === 'current' ? 'aria-current="step"' : '' ?>>
                                        <span class="timeline-dot timeline-dot-<?= e($t['dot']) ?>"><i class="bi <?= e($t['icon']) ?>" aria-hidden="true"></i></span>
                                        <div class="timeline-content">
                                            <h4 class="timeline-title"><?= e($t['title']) ?></h4>
                                            <?php if ($t['at'] !== ''): ?>
                                                <time class="timeline-time" datetime="<?= e($t['at']) ?>"><?= e($t['time']) ?></time>
                                            <?php elseif ($t['time'] !== ''): ?>
                                                <span class="timeline-time"><?= e($t['time']) ?></span>
                                            <?php endif; ?>
                                            <?php if ($t['who'] !== ''): ?>
                                                <div class="small text-muted text-break"><?= e($t['who']) ?></div>
                                            <?php endif; ?>
                                            <?php if ($t['changes'] !== []): ?>
                                                <ul class="list-unstyled small mt-1 mb-0">
                                                    <?php foreach ($t['changes'] as $c): ?>
                                                        <li class="text-break tabular-nums">
                                                            <?= e($c['label']) ?>: <del class="text-muted"><?= e($c['from']) ?></del>
                                                            <i class="bi bi-arrow-right" aria-hidden="true"></i><span class="visually-hidden">ditukar kepada</span>
                                                            <ins class="fw-semibold text-decoration-none"><?= e($c['to']) ?></ins>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                            <?php if ($t['note'] !== ''): ?>
                                                <p class="small text-break mt-1 mb-0"><?= nl2br(e($t['note'])) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </section>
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
            <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
