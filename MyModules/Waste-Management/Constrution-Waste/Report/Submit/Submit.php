<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see SubmitController.php): POST saves and redirects, GET returns the data to show
require_once __DIR__ . '/SubmitController.php';
$view   = handleCwReportSubmit();
$r      = $view['record'];
$raw    = $view['raw'];
$errors = $view['errors'];
$month  = cwMonthName($r['month']);

/** Input classes and the server message under it. */
$bad = static fn(string $key): string => isset($errors[$key]) ? ' is-invalid' : '';
$msg = static fn(string $key): string => isset($errors[$key]) ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>' : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Hantar Laporan <?= e($month) ?> | Sisa Binaan</title>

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

                <?php $cwBannerPost = routeUrl('waste-construction-report'); require dirname(__DIR__, 2) . '/Shared/SampleBanner.php'; ?>

                <?php if ($r['returned'] && $r['note'] !== ''): ?>
                    <div class="alert alert-danger small d-flex align-items-start gap-2 mb-4" role="note">
                        <i class="bi bi-arrow-return-left" aria-hidden="true"></i>
                        <span><strong>Dikembalikan untuk pembetulan:</strong> <?= e($r['note']) ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" action="<?= e(routeUrl('waste-construction-report-submit', ['bulan' => $r['month']])) ?>" novalidate class="form-isisa" id="cwSubmitForm" data-cw-submit data-tol="<?= CW_TOL ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="versi" value="<?= e($r['version']) ?>">

                    <div class="row g-3 g-lg-4">
                        <div class="col-12 col-xl-8 d-flex flex-column gap-3 gap-lg-4">
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="cwFileTitle">
                                <h3 class="h6 fw-semibold mb-1" id="cwFileTitle">1. Laporan Bulanan <?= e($month) ?></h3>
                                <p class="text-muted small mb-3">Tarikh akhir <?= e(cwDate($view['due'])) ?><?= $view['overdue'] ? ' (sudah lepas)' : '' ?>. Lampirkan laporan PDF yang sama seperti dihantar kepada MBSA.</p>
                                <label for="cwPdf" class="form-label">Laporan PDF</label>
                                <input type="file" id="cwPdf" name="lampiran" accept="application/pdf,.pdf" class="form-control<?= $bad('lampiran') ?>" aria-describedby="cwPdfHelp">
                                <?= $msg('lampiran') ?>
                                <div id="cwPdfHelp" class="form-text">Maksimum 20 MB.<?php if ($r['attachment'] !== null): ?> Fail sedia ada: <?= e($r['attachment']['name']) ?> (dikekalkan jika tiada fail baharu).<?php endif; ?></div>
                            </section>

                            <section class="isisa-card p-3 p-md-4" aria-labelledby="cwFigTitle">
                                <h3 class="h6 fw-semibold mb-1" id="cwFigTitle">2. Angka Laporan</h3>
                                <p class="text-muted small mb-3">Salin angka daripada laporan PDF. Isi 0 jika tiada.</p>
                                <div class="mb-3" style="max-width: 16rem;">
                                    <label for="cwTrips" class="form-label">Jumlah Trip Sebulan</label>
                                    <input type="number" id="cwTrips" name="jumlah_trip" value="<?= e($raw['trips']) ?>" min="0" max="<?= CW_TRIPS_MAX ?>" step="1" inputmode="numeric" class="form-control<?= $bad('jumlah_trip') ?>" data-cw-total>
                                    <?= $msg('jumlah_trip') ?>
                                </div>

                                <?php foreach (['types' => ['jenis', 'Mengikut Jenis Sisa', 'Jenis sisa', CwSampleData::TYPES], 'sources' => ['sumber', 'Mengikut Sumber Sisa', 'Sumber sisa', CwSampleData::SOURCES]] as $key => [$field, $title, $head, $list]): ?>
                                    <h4 class="small fw-semibold mt-3 mb-2"><?= e($title) ?></h4>
                                    <div class="table-responsive">
                                        <table class="table table-isisa align-middle mb-0" data-cw-group="<?= e($field) ?>">
                                            <thead>
                                                <tr>
                                                    <th scope="col"><?= e($head) ?></th>
                                                    <th scope="col" class="text-end" style="width: 9rem;">Trip</th>
                                                    <th scope="col" class="text-end" style="width: 11rem;">Berat (tan)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($list as $code => $name): ?>
                                                    <tr>
                                                        <th scope="row" class="fw-normal"><?= e($name) ?></th>
                                                        <td>
                                                            <input type="number" name="<?= e($field) ?>[<?= e($code) ?>][trip]" value="<?= e($raw[$key][$code]['trip']) ?>" min="0" step="1" inputmode="numeric" class="form-control text-end tabular-nums<?= $bad("{$field}_{$code}_trip") ?>" aria-label="<?= e($name) ?>: trip" data-cw-trip>
                                                            <?= $msg("{$field}_{$code}_trip") ?>
                                                        </td>
                                                        <td>
                                                            <input type="number" name="<?= e($field) ?>[<?= e($code) ?>][tan]" value="<?= e($raw[$key][$code]['tan']) ?>" min="0" step="0.01" inputmode="decimal" class="form-control text-end tabular-nums<?= $bad("{$field}_{$code}_tan") ?>" aria-label="<?= e($name) ?>: berat (tan)" data-cw-tonnes>
                                                            <?= $msg("{$field}_{$code}_tan") ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                            <tfoot>
                                                <tr class="fw-semibold">
                                                    <td>Jumlah</td>
                                                    <td class="text-end tabular-nums" data-cw-sum="trip">—</td>
                                                    <td class="text-end tabular-nums" data-cw-sum="tonnes">—</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                <?php endforeach; ?>
                            </section>

                            <section class="isisa-card p-3 p-md-4" aria-labelledby="cwMatTitle">
                                <h3 class="h6 fw-semibold mb-1" id="cwMatTitle">3. Bahan Keluar dari MRF <span class="badge-status badge-status-neutral ms-1">Cadangan</span></h3>
                                <p class="text-muted small mb-3">Berat yang keluar dari MRF mengikut bahan. Biarkan kosong jika tiada.</p>
                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-0" data-cw-group="bahan">
                                        <thead>
                                            <tr>
                                                <th scope="col">Bahan</th>
                                                <th scope="col">Kategori</th>
                                                <th scope="col" class="text-end" style="width: 11rem;">Berat (tan)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (CwSampleData::MATERIALS as $code => [$name, $recovered]): ?>
                                                <tr>
                                                    <th scope="row" class="fw-normal"><?= e($name) ?></th>
                                                    <td class="small text-muted"><?= $recovered ? 'Dipulihkan' : 'Dilupuskan' ?></td>
                                                    <td>
                                                        <input type="number" name="bahan[<?= e($code) ?>]" value="<?= e($raw['materials'][$code]) ?>" min="0" step="0.01" inputmode="decimal" class="form-control text-end tabular-nums<?= $bad("bahan_{$code}") ?>" aria-label="<?= e($name) ?>: berat (tan)" data-cw-tonnes>
                                                        <?= $msg("bahan_{$code}") ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="fw-semibold">
                                                <td colspan="2">Jumlah</td>
                                                <td class="text-end tabular-nums" data-cw-sum="tonnes">—</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </section>
                        </div>

                        <div class="col-12 col-xl-4">
                            <aside class="isisa-card p-3 p-md-4 position-sticky" style="top: 1rem;" aria-labelledby="cwCheckTitle">
                                <h3 class="h6 fw-semibold mb-2" id="cwCheckTitle">Semakan Jumlah</h3>
                                <div class="small mb-3" data-cw-live aria-live="polite">Isi angka untuk melihat semakan.</div>

                                <div class="mb-3" data-cw-explain <?= isset($errors['penjelasan']) || $raw['explanation'] !== '' ? '' : 'hidden' ?>>
                                    <label for="cwExplain" class="form-label">Penjelasan Perbezaan</label>
                                    <textarea id="cwExplain" name="penjelasan" rows="4" maxlength="<?= CW_NOTE_MAX ?>" class="form-control<?= $bad('penjelasan') ?>" aria-describedby="cwExplainHelp"><?= e($raw['explanation']) ?></textarea>
                                    <?= $msg('penjelasan') ?>
                                    <div id="cwExplainHelp" class="form-text">Wajib jika jumlah tidak sepadan. Laporan masih boleh dihantar; PPKP akan membaca penjelasan ini.</div>
                                </div>

                                <div class="form-check mb-3">
                                    <input type="checkbox" class="form-check-input<?= $bad('akuan') ?>" id="cwDeclare" name="akuan" value="1" <?= $raw['declare'] ? 'checked' : '' ?>>
                                    <label for="cwDeclare" class="form-check-label small">Saya mengesahkan angka dalam borang ini sama dengan laporan PDF.</label>
                                    <?= $msg('akuan') ?>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary toolbar-ctl justify-content-center"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar Laporan</span></button>
                                    <button type="submit" name="simpan_draf" value="1" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan Draf</span></button>
                                    <a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $r['month']])) ?>" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center">Batal</a>
                                </div>
                            </aside>
                        </div>
                    </div>
                </form>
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
            <?php foreach ($view['flash'] as $fl): ?>
                toastr[<?= json_encode(in_array($fl['type'], ['success', 'error', 'warning', 'info'], true) ? $fl['type'] : 'info') ?>](<?= json_encode((string) $fl['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
