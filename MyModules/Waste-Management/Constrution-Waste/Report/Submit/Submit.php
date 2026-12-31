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
$cur    = $view['current'];
$rev    = $view['review'];
$fail   = $view['fail'];
$warns  = $view['warnings'];
$self   = routeUrl('waste-construction-report-submit', ['bulan' => $r['month']]);
$tan    = static fn(int $kg): string => cwTonnes($kg / 1000);

/** Input classes and the server message under it. */
$bad = static fn(string $key): string => isset($errors[$key]) ? ' is-invalid' : '';
$msg = static fn(string $key): string => isset($errors[$key]) ? '<div class="invalid-feedback d-block" id="cwErr-' . e($key) . '">' . e($errors[$key]) . '</div>' : '';
/** The message read with its field (WCAG 3.3.1): aria-invalid and aria-describedby only while the server refused it. */
$aria = static fn(string $key, string $help = ''): string => ($desc = trim((isset($errors[$key]) ? 'cwErr-' . $key . ' ' : '') . $help)) === ''
    ? '' : ' aria-describedby="' . e($desc) . '"' . (isset($errors[$key]) ? ' aria-invalid="true"' : '');
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Hantar Laporan <?= e($month) ?> | Sisa Binaan</title>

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

                <?php if ($r['returned'] && $r['note'] !== ''): ?>
                    <div class="alert alert-danger small d-flex align-items-start gap-2 mb-4" role="note">
                        <i class="bi bi-arrow-return-left" aria-hidden="true"></i>
                        <span><strong>Dikembalikan untuk pembetulan:</strong> <?= e($r['note']) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Two forms: the trip file is read on its own (MUAT_NAIK); the rest is sent with HANTAR or DRAF. Fields join their form with form="..." -->
                <form id="cwUploadForm" method="post" enctype="multipart/form-data" action="<?= e($self) ?>" novalidate data-cw-upload>
                    <?= csrfField() ?>
                </form>
                <form id="cwSendForm" method="post" enctype="multipart/form-data" action="<?= e($self) ?>" novalidate class="form-isisa" data-cw-submit data-received="<?= $rev !== null ? e(number_format($rev['totals']['kg'] / 1000, 3, '.', '')) : '' ?>" data-tol="<?= CW_TOL ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="versi" value="<?= e($r['version']) ?>">
                </form>

                <div class="row g-3 g-lg-4 form-isisa">
                    <div class="col-12 col-xl-8 d-flex flex-column gap-3 gap-lg-4">
                        <!-- 1. Fail trip -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="cwTripTitle">
                            <h2 class="h6 fw-semibold mb-1" id="cwTripTitle">1. Fail Trip <?= e($month) ?></h2>
                            <p class="text-muted small mb-3">Satu baris bagi setiap trip, seperti helaian "raw data" dalam Excel bulanan McSynergy. Lajur: DATE, SISA, PLAT NO., WEIGHT (KG), DESTINATION dan REMARKS. Semua jumlah dikira daripada fail ini. Tarikh akhir <?= e(cwDate($view['due'])) ?><?= $view['overdue'] ? ' (sudah lepas)' : '' ?>.</p>

                            <?php if ($cur['file'] !== null): ?>
                                <div class="d-flex align-items-start gap-2 p-3 mb-3 rounded-3 border">
                                    <i class="bi bi-file-earmark-spreadsheet fs-5 text-success" aria-hidden="true"></i>
                                    <div class="small">
                                        <div class="fw-semibold text-break"><?= e($cur['file']['name']) ?></div>
                                        <div class="text-muted"><?= e(cwInt($cur['file']['count'])) ?> trip · <?= e($tan($rev['totals']['kg'])) ?> tan · <?= $cur['file']['sheet'] !== 'CSV' && $cur['file']['sheet'] !== '' ? 'helaian "' . e($cur['file']['sheet']) . '" · ' : '' ?>dimuat naik <?= e(cwDate($cur['file']['at'])) ?></div>
                                        <div class="<?= $cur['pending'] ? 'text-warning-emphasis' : 'text-muted' ?>"><?= $cur['pending'] ? 'Belum disimpan: hantar laporan atau simpan draf untuk menyimpannya.' : ($r['returned'] ? 'Fail yang dihantar sebelum ini. Muat naik fail baharu jika trip perlu dibetulkan.' : 'Disimpan bersama draf ini.') ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($fail !== null): ?>
                                <div class="alert alert-danger small mb-3" role="alert">
                                    <p class="fw-semibold mb-1"><?= e($fail['name']) ?> tidak diterima</p>
                                    <?php if (isset($fail['error'])): ?>
                                        <p class="mb-0"><?= e($fail['error']) ?></p>
                                    <?php else: ?>
                                        <p class="mb-2"><?= e(cwInt($fail['count'])) ?> masalah dalam <?= e(cwInt($fail['rows'])) ?> baris. Betulkan dalam fail, kemudian muat naik semula. Tiada apa-apa disimpan.</p>
                                        <div class="table-responsive bg-white rounded-2 cw-scroll-short" data-cw-label="Senarai masalah fail trip">
                                            <table class="table table-sm align-middle mb-0">
                                                <thead><tr><th scope="col" class="cw-col-row">Baris</th><th scope="col">Masalah</th></tr></thead>
                                                <tbody class="tabular-nums">
                                                    <?php foreach ($fail['errors'] as $er): ?>
                                                        <tr><td><?= $er['row'] > 0 ? (int) $er['row'] : '-' ?></td><td><?= e($er['text']) ?></td></tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <?php if ($fail['count'] > count($fail['errors'])): ?><p class="mt-2 mb-0">Dan <?= e(cwInt($fail['count'] - count($fail['errors']))) ?> masalah lagi.</p><?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <input type="hidden" name="tindakan" value="MUAT_NAIK" form="cwUploadForm">
                            <label for="cwTripFile" class="form-label"><?= $cur['file'] !== null ? 'Tukar Fail Trip' : 'Fail Trip' ?></label>
                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <input type="file" id="cwTripFile" name="fail_trip" form="cwUploadForm" accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv" class="form-control" aria-describedby="cwTripFileHelp" required>
                                <button type="submit" form="cwUploadForm" class="btn btn-primary toolbar-ctl flex-shrink-0 justify-content-center"><i class="bi bi-upload" aria-hidden="true"></i><span>Muat Naik dan Semak</span></button>
                            </div>
                            <div id="cwTripFileError" class="invalid-feedback d-block-when-shown" hidden>Pilih fail trip (Excel atau CSV) dahulu.</div>
                            <div id="cwTripFileHelp" class="form-text">Excel (.xlsx, .xls) atau CSV, maksimum <?= CW_TRIP_FILE_MAX_BYTES / 1048576 ?> MB. Fail dengan helaian lain atau tajuk di atas lajur juga boleh dibaca.</div>
                            <div class="d-flex flex-wrap gap-3 small mt-2">
                                <a href="<?= e(routeUrl('waste-construction-report-submit', ['bulan' => $r['month'], 'muat_turun' => 'templat'])) ?>"><i class="bi bi-download" aria-hidden="true"></i> Muat turun templat (CSV)</a>
                                <?php if ($cur['pending']): ?>
                                    <button type="submit" form="cwDiscardForm" class="btn btn-link btn-sm p-0 small align-baseline">Buang fail baharu</button>
                                <?php endif; ?>
                            </div>
                            <?php if ($cur['pending']): ?>
                                <form id="cwDiscardForm" method="post" action="<?= e($self) ?>" class="d-none"><?= csrfField() ?><input type="hidden" name="tindakan" value="BUANG"></form>
                            <?php endif; ?>
                        </section>

                        <?php if ($rev !== null): $tot = $rev['totals']; ?>
                            <!-- Pratonton: dikira daripada fail -->
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="cwPreviewTitle">
                                <h2 class="h6 fw-semibold mb-1" id="cwPreviewTitle">Pratonton</h2>
                                <p class="text-muted small mb-3">Dikira daripada fail trip. Bandingkan dengan laporan PDF McSynergy sebelum menghantar.</p>
                                <dl class="row g-3 mb-3">
                                    <?php foreach ([['Trip', cwInt($tot['trips'])], ['Berat diterima', $tan($tot['kg']) . ' tan'], ['Kenderaan', cwInt($tot['vehicles'])], ['Hari ada trip', cwInt(count($tot['days']))]] as [$label, $value]): ?>
                                        <div class="col-6 col-md-3">
                                            <dt class="small text-muted fw-normal"><?= e($label) ?></dt>
                                            <dd class="mb-0 fw-semibold tabular-nums"><?= e($value) ?></dd>
                                        </div>
                                    <?php endforeach; ?>
                                </dl>
                                <div class="row g-3">
                                    <?php
                                    $groups = [
                                        ['Mengikut Jenis Sisa', 'Jenis', $tot['types'], array_map(static fn(array $x): string => $x[0], CwReference::TYPES)],
                                        ['Mengikut Sumber', 'Sumber', $tot['sources'], CwReference::SOURCES],
                                        ['Mengikut Kawasan', 'Kawasan', $tot['areas'], array_map(static fn(array $x): string => $x[0], CwReference::areas())],
                                        ['Panel MBSA', 'Kontraktor', $tot['panels'], array_map(static fn(array $x): string => $x[0], CwReference::panel())],
                                    ];
                                    foreach ($groups as [$title, $head, $group, $names]): ?>
                                        <div class="col-12 col-md-6 col-xl-12 col-xxl-6">
                                            <h3 class="small fw-semibold mb-2"><?= e($title) ?></h3>
                                            <?php if ($group === []): ?>
                                                <p class="small text-muted mb-0">Tiada.</p>
                                            <?php else: ?>
                                                <div class="table-responsive">
                                                    <table class="table table-isisa table-sm align-middle mb-0">
                                                        <thead><tr><th scope="col"><?= e($head) ?></th><th scope="col" class="text-end">Trip</th><th scope="col" class="text-end">Berat (tan)</th></tr></thead>
                                                        <tbody class="tabular-nums">
                                                            <?php foreach ($names as $code => $name): if (!isset($group[$code])) { continue; } ?>
                                                                <tr><td><?= e($name) ?></td><td class="text-end"><?= e(cwInt($group[$code]['trips'])) ?></td><td class="text-end"><?= e($tan($group[$code]['kg'])) ?></td></tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </section>

                            <!-- 2. Laporan PDF -->
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="cwPdfTitle">
                                <h2 class="h6 fw-semibold mb-1" id="cwPdfTitle">2. Laporan Bulanan PDF</h2>
                                <p class="text-muted small mb-3">Laporan PDF yang sama seperti dihantar kepada MBSA.</p>
                                <label for="cwPdf" class="form-label">Laporan PDF</label>
                                <?php $cwPdfAgain = !isset($errors['lampiran']) ? (string) ($raw['pdf_again'] ?? '') : ''; ?>
                                <input type="file" id="cwPdf" name="lampiran" form="cwSendForm" accept="application/pdf,.pdf" class="form-control<?= $bad('lampiran') ?>"<?= $aria('lampiran', ($cwPdfAgain !== '' ? 'cwPdfAgain ' : '') . 'cwPdfHelp') ?>>
                                <?= $msg('lampiran') ?>
                                <?php if ($cwPdfAgain !== ''): ?>
                                    <div id="cwPdfAgain" class="form-text text-warning-emphasis"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Fail <?= e($cwPdfAgain) ?> belum disimpan kerana borang belum lengkap. Sila pilih fail itu semula.</div>
                                <?php endif; ?>
                                <div id="cwPdfHelp" class="form-text">Maksimum 20 MB.<?php if ($r['attachment'] !== null): ?> Fail sedia ada: <?= e($r['attachment']['name']) ?> (dikekalkan jika tiada fail baharu).<?php endif; ?></div>
                            </section>

                            <!-- 3. Bahan keluar dari MRF (ditaip: tiada dalam fail trip). Telefon: kaedah di bawah nama bahan supaya kotak berat cukup lebar -->
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="cwMatTitle">
                                <h2 class="h6 fw-semibold mb-1" id="cwMatTitle">3. Bahan Keluar dari MRF <span class="badge-status badge-status-neutral ms-1">Pilihan</span></h2>
                                <p class="text-muted small mb-3">Pecahan pengurusan sisa dalam laporan PDF. Biarkan kosong jika tiada.</p>
                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-0" data-cw-group="bahan">
                                        <thead>
                                            <tr>
                                                <th scope="col">Bahan</th>
                                                <th scope="col" class="d-none d-md-table-cell">Kaedah</th>
                                                <th scope="col" class="text-end cw-col-tonnes">Berat (tan)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (CwReport::MATERIALS as $code => [$name, $recovered]): ?>
                                                <tr>
                                                    <th scope="row" class="fw-normal"><?= e($name) ?><div class="small text-muted d-md-none"><?= $recovered ? 'Kitar semula' : 'Tapak pelupusan' ?></div></th>
                                                    <td class="small text-muted d-none d-md-table-cell"><?= $recovered ? 'Kitar semula' : 'Tapak pelupusan' ?></td>
                                                    <td>
                                                        <input type="number" id="cwMat-<?= e($code) ?>" name="bahan[<?= e($code) ?>]" form="cwSendForm" value="<?= e($raw['materials'][$code] ?? '') ?>" min="0" step="0.01" inputmode="decimal" class="form-control text-end tabular-nums<?= $bad("bahan_{$code}") ?>"<?= $aria("bahan_{$code}") ?> aria-label="<?= e($name) ?>: berat (tan)" data-cw-tonnes>
                                                        <?= $msg("bahan_{$code}") ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="fw-semibold">
                                                <th scope="row">Jumlah <span class="fw-normal text-muted small" data-cw-mat-note role="status"></span></th>
                                                <td class="d-none d-md-table-cell"></td>
                                                <td class="text-end tabular-nums" data-cw-sum="tonnes">-</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </section>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-xl-4">
                        <aside class="isisa-card p-3 p-md-4 cw-send-panel" aria-labelledby="cwSendTitle">
                            <h2 class="h6 fw-semibold mb-1" id="cwSendTitle">Semakan dan Hantar</h2>
                            <?php if ($rev === null): ?>
                                <p class="small text-muted mb-0">Muat naik fail trip untuk melihat semakan. Laporan boleh dihantar selepas fail diterima.</p>
                            <?php else: ?>
                                <p class="text-muted small mb-3"><?= $warns === [] ? 'Tiada perkara yang perlu dijelaskan.' : count($warns) . ' perkara perlu dijelaskan sebelum dihantar. Laporan tidak disekat; PPKP akan membaca penjelasan anda.' ?></p>
                                <?php if ($warns !== []): ?>
                                    <ul class="list-unstyled d-flex flex-column gap-2 small mb-3">
                                        <?php foreach ($warns as $w): ?>
                                            <li class="d-flex align-items-start gap-2">
                                                <i class="bi bi-exclamation-triangle-fill text-warning-emphasis" aria-hidden="true"></i>
                                                <span><span class="fw-semibold"><?= e($w['title']) ?>.</span> <?= e($w['text']) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <?php if ($rev['notes'] !== []): ?>
                                    <details class="small mb-3">
                                        <summary class="fw-semibold">Untuk makluman (<?= count($rev['notes']) ?>)</summary>
                                        <ul class="text-muted ps-3 mt-2 mb-0">
                                            <?php foreach ($rev['notes'] as $n): ?><li class="mb-1"><?= e($n) ?></li><?php endforeach; ?>
                                        </ul>
                                    </details>
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label for="cwExplain" class="form-label">Penjelasan<?= $warns === [] ? ' (Pilihan)' : '' ?></label>
                                    <textarea id="cwExplain" name="penjelasan" form="cwSendForm" rows="4" maxlength="<?= CW_NOTE_MAX ?>" class="form-control<?= $bad('penjelasan') ?>"<?= $aria('penjelasan', 'cwExplainHelp') ?>><?= e($raw['explanation']) ?></textarea>
                                    <?= $msg('penjelasan') ?>
                                    <div id="cwExplainHelp" class="form-text"><?= $warns === [] ? 'Catatan untuk PPKP, jika ada.' : 'Wajib: jelaskan setiap perkara di atas, contohnya trip berulang memang dua muatan.' ?></div>
                                </div>

                                <div class="form-check mb-3">
                                    <input type="checkbox" class="form-check-input cw-check<?= $bad('akuan') ?>"<?= $aria('akuan') ?> id="cwDeclare" name="akuan" value="1" form="cwSendForm" <?= $raw['declare'] ? 'checked' : '' ?>>
                                    <label for="cwDeclare" class="form-check-label small">Saya mengesahkan fail trip dan laporan PDF ini ialah laporan <?= e(CwReport::OPERATOR) ?> bagi <?= e($month) ?>.</label>
                                    <?= $msg('akuan') ?>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" form="cwSendForm" name="tindakan" value="HANTAR" class="btn btn-primary toolbar-ctl justify-content-center"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar Laporan</span></button>
                                    <button type="submit" form="cwSendForm" name="tindakan" value="DRAF" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan Draf</span></button>
                                </div>
                            <?php endif; ?>
                            <a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $r['month']])) ?>" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center w-100 mt-2">Batal</a>
                        </aside>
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
            <?php foreach ($view['flash'] as $fl): if (in_array($fl['type'], ['error', 'warning', 'success'], true)) continue; ?>
                toastr[<?= json_encode(in_array($fl['type'], ['success', 'error', 'warning', 'info'], true) ? $fl['type'] : 'info') ?>](<?= json_encode((string) $fl['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
