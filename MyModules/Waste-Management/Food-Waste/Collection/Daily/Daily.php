<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see DailyController.php): POST saves and redirects, GET returns the data to show
require_once __DIR__ . '/DailyController.php';
$view  = handleFwCollectionDaily();
$typed = static fn(string $ref, string $key, string $default = ''): string => is_string($view['typed'][$ref][$key] ?? null) ? $view['typed'][$ref][$key] : $default;
$kg    = static fn(float $v): string => number_format($v, 2);
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Kemasukan Harian | Sisa Makanan</title>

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
                <?php $breadcrumbs = array_map(static fn(array $c): array => $c['label'] === 'Kutipan' ? ['label' => 'Senarai Kutipan'] + $c : $c, breadcrumbTrail()); ?>
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>
                <?php require dirname(__DIR__, 2) . '/Record/FlashAlert.php'; ?>

                <?php require dirname(__DIR__, 2) . '/Record/SampleNotice.php'; ?>

                <!-- Pilih pusingan: tarikh dan kontraktor -->
                <div class="isisa-card p-3 p-md-4 mb-3 mb-lg-4 animate-in delay-1">
                    <div class="mb-3">
                        <h2 class="h6 fw-semibold mb-1">Kemasukan Harian</h2>
                        <p class="text-muted small mb-0">Satu baris bagi setiap premis dalam laluan kontraktor. Taip berat dan tekan Enter untuk ke baris seterusnya. Premis yang tidak dikutip dibiarkan kosong.</p>
                    </div>
                    <form method="get" action="<?= e(routeUrl('waste-food-collection-daily')) ?>" class="table-toolbar">
                        <div class="toolbar-date-group">
                            <label for="dailyDate" class="small fw-semibold text-nowrap mb-0 fw-label-wide">Tarikh Kutipan</label>
                            <input type="date" id="dailyDate" name="tarikh" value="<?= e($view['date']) ?>" max="<?= e($view['today']) ?>" class="form-control toolbar-ctl">
                        </div>
                        <div class="toolbar-date-group">
                            <label for="dailyContractor" class="small fw-semibold text-nowrap mb-0 fw-label-wide">Kontraktor</label>
                            <select id="dailyContractor" name="kontraktor" class="form-select toolbar-ctl toolbar-select fw-select-wide">
                                <?php foreach ($view['contractors'] as $code => $name): ?>
                                    <option value="<?= e($code) ?>" <?= $code === $view['contractor'] ? 'selected' : '' ?>><?= e($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-eye" aria-hidden="true"></i><span>Papar</span></button>
                        <a href="<?= e(routeUrl('waste-food-collection-new')) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Satu Rekod</span></a>
                    </form>
                    <?php if ($view['late'] > 0): ?>
                        <p class="small text-warning-emphasis mt-3 mb-0"><i class="bi bi-clock-history" aria-hidden="true"></i> Rekod bagi tarikh ini akan ditanda lewat (<?= (int) $view['late'] ?> hari selepas tarikh akhir).</p>
                    <?php endif; ?>
                </div>

                <?php if ($view['skipped'] !== []): ?>
                    <!-- Berat yang ditaip tetapi tidak disimpan (fwDailySkipped) -->
                    <div class="alert alert-warning small mb-3 mb-lg-4" role="alert" aria-labelledby="dailySkippedTitle">
                        <p class="fw-semibold mb-2" id="dailySkippedTitle"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Berat ini tidak disimpan</p>
                        <ul class="mb-2 ps-3">
                            <?php foreach ($view['skipped'] as $s): ?>
                                <li>
                                    <?= e($s['premise']) ?>, anda taip <?= e($s['typed']) ?> kg:
                                    <?php if ($s['no'] !== ''): ?>
                                        sudah direkod sebagai <a href="<?= e(routeUrl('waste-food-collection-view', ['id' => $s['no']])) ?>" class="alert-link"><?= e($s['no']) ?></a> (<?= e($s['kg']) ?> kg).
                                    <?php else: ?>
                                        premis ini tidak lagi dalam laluan kontraktor ini.
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="mb-0">Semak rekod yang sudah ada. Jika ini kutipan kedua pada hari yang sama, guna <a href="<?= e(routeUrl('waste-food-collection-new')) ?>" class="alert-link">Satu Rekod</a>.</p>
                    </div>
                <?php endif; ?>

                <!-- Borang pusingan. Semakan pelayan dalam DailyController.php (sama seperti borang Rekod Kutipan); semakan pelayar dalam modules/fw-daily-form.js -->
                <form id="fwDailyForm" method="post" action="<?= e(routeUrl('waste-food-collection-daily')) ?>" novalidate class="form-isisa isisa-card p-3 p-md-4 mb-3 mb-lg-4 animate-in delay-2">
                    <?= csrfField() ?>
                    <input type="hidden" name="tarikh" value="<?= e($view['date']) ?>">
                    <input type="hidden" name="kontraktor" value="<?= e($view['contractor']) ?>">

                    <?php if ($view['todo'] === []): ?>
                        <p class="small text-muted mb-0">Semua premis aktif <?= e($view['contractors'][$view['contractor']]) ?> sudah direkod pada <?= e(fwDate('d M Y', $view['date'])) ?>.</p>
                    <?php else: ?>
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6 col-lg-4">
                                <label for="dailyVehicle" class="form-label">Kenderaan</label>
                                <select id="dailyVehicle" name="kenderaan" class="form-select" required>
                                    <?php foreach ($view['vehicles'] as $no => $v): ?>
                                        <option value="<?= e($no) ?>" data-capacity="<?= (int) $v['capacity_kg'] ?>" <?= $no === $view['vehicle'] ? 'selected' : '' ?>><?= e($no . ' · ' . $v['type'] . ' · ' . number_format($v['capacity_kg']) . ' kg') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <?php $oldDate = ['id' => '', 'date' => $view['date'], 'confirmed' => $view['sure'], 'today' => $view['today'], 'was' => '']; require dirname(__DIR__, 2) . '/Record/OldDateField.php'; ?>
                                <?php if ($view['receipts'] !== []): ?>
                                    <p class="small text-warning-emphasis mt-2 mb-0"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Penerimaan sudah direkod pada tarikh ini (<?= e(implode(', ', array_column($view['receipts'], 'reference_no'))) ?>). Kutipan yang ditambah sekarang akan mengubah beza beratnya.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-isisa table-stack fw-table fw-list fw-entry align-middle mb-3">
                                <thead>
                                    <tr>
                                        <th scope="col" style="min-width: 9.5rem;">Premis</th>
                                        <th scope="col" style="min-width: 6rem;">Pusat Kompos</th>
                                        <th scope="col" class="text-end">Biasanya (kg)</th>
                                        <th scope="col" style="min-width: 7rem;">Berat (kg)</th>
                                        <th scope="col" style="min-width: 8.5rem;">Cara</th>
                                        <th scope="col" style="min-width: 4rem;">Tong</th>
                                        <th scope="col" style="min-width: 8rem;">Catatan</th>
                                        <th scope="col" style="min-width: 8.5rem;">Semakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $first = true; foreach ($view['todo'] as $ref => $p): $band = $p['band']; $error = $view['errors'][$ref] ?? null; $id = 'd' . preg_replace('/\W/', '', (string) $ref); ?>
                                        <tr data-daily-row <?php if ($band !== null): ?>data-high="<?= e((string) $band['high']) ?>" data-low="<?= e((string) $band['low']) ?>" data-median="<?= e((string) $band['median']) ?>"<?php endif; ?> class="<?= $error !== null ? 'table-danger' : '' ?>">
                                            <td class="fw-title">
                                                <div class="fw-medium" id="<?= e($id) ?>Name"><?= e($p['name']) ?></div>
                                                <div class="small text-muted"><?= e($ref . ' · ' . $p['section']) ?></div>
                                            </td>
                                            <td class="small" data-label="Pusat Kompos"><?= e($p['centre_name']) ?></td>
                                            <td class="text-end tabular-nums small text-nowrap" data-label="Biasanya (kg)"><?= $band !== null ? e($kg($band['median'])) : '<span class="text-muted">-</span>' ?></td>
                                            <td data-label="Berat (kg)">
                                                <input type="text" class="form-control form-control-sm tabular-nums" name="baris[<?= e($ref) ?>][berat]" value="<?= e($typed($ref, 'berat')) ?>" inputmode="decimal" maxlength="7" pattern="\d{1,4}(\.\d{1,2})?" placeholder="0.00" data-daily-weight aria-label="Berat (kg) bagi <?= e($p['name']) ?>" aria-describedby="<?= e($id) ?>Check" <?= $first ? 'data-daily-first' : '' ?>>
                                            </td>
                                            <td data-label="Cara">
                                                <select class="form-select form-select-sm" name="baris[<?= e($ref) ?>][cara]" aria-label="Cara berat bagi <?= e($p['name']) ?>">
                                                    <?php foreach ($view['methods'] as $code => $label): ?>
                                                        <option value="<?= e($code) ?>" <?= $typed($ref, 'cara', 'WEIGHED') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td data-label="Tong">
                                                <input type="text" class="form-control form-control-sm tabular-nums" name="baris[<?= e($ref) ?>][tong]" value="<?= e($typed($ref, 'tong')) ?>" inputmode="numeric" maxlength="3" pattern="\d{1,3}" aria-label="Bilangan tong bagi <?= e($p['name']) ?>">
                                            </td>
                                            <td data-label="Catatan">
                                                <input type="text" class="form-control form-control-sm" name="baris[<?= e($ref) ?>][catatan]" value="<?= e($typed($ref, 'catatan')) ?>" maxlength="<?= FW_DAILY_NOTE_MAX ?>" placeholder="Jika perlu" data-daily-note aria-label="Catatan bagi <?= e($p['name']) ?>">
                                            </td>
                                            <td class="small" data-label="Semakan" id="<?= e($id) ?>Check" data-daily-check aria-live="polite">
                                                <?php if ($error !== null): ?>
                                                    <span class="text-danger-emphasis"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> <?= e($error) ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php $first = false; endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pesanan semasa hantar (fw-daily-form.js): kekal sehingga pengguna membetulkannya -->
                        <!-- hidden pada pembalut: kelas d-flex (display !important) akan mengatasi atribut hidden -->
                        <div id="fwDailyError" role="alert" hidden>
                            <div class="alert alert-danger small d-flex align-items-start gap-2 mb-3">
                                <i class="bi bi-x-circle" aria-hidden="true"></i><span data-daily-error-text></span>
                            </div>
                        </div>
                        <p class="small text-muted mb-3" data-daily-total aria-live="polite">0 daripada <?= count($view['todo']) ?> diisi</p>
                        <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                            <a href="<?= e(routeUrl('waste-food-collection')) ?>" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali ke Senarai</span></a>
                            <button type="submit" class="btn btn-primary toolbar-ctl" data-daily-submit><i class="bi bi-send" aria-hidden="true"></i><span>Hantar untuk Semakan</span></button>
                        </div>
                    <?php endif; ?>
                </form>

                <!-- Sudah direkod bagi pusingan ini -->
                <?php if ($view['done'] !== []): ?>
                    <section class="isisa-card p-3 p-md-4 animate-in delay-3" aria-labelledby="dailyDoneTitle">
                        <h2 class="h6 fw-semibold mb-1" id="dailyDoneTitle">Sudah Direkod pada Tarikh Ini</h2>
                        <p class="text-muted small mb-3"><?= count($view['done']) ?> kutipan <?= e($view['contractors'][$view['contractor']]) ?> pada <?= e(fwDate('d M Y', $view['date'])) ?>.</p>
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($view['done'] as $d): ?>
                                <li class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 border-top">
                                    <div class="small">
                                        <a href="<?= e(routeUrl('waste-food-collection-view', ['id' => $d['reference_no']])) ?>" class="fw-semibold tabular-nums"><?= e($d['reference_no']) ?></a>
                                        <div class="text-muted tabular-nums"><?= e($d['premise_name']) ?> · <?= e(number_format($d['weight_kg'], 2)) ?> kg<?= $d['by'] !== '' ? ' · dikutip oleh ' . e($d['by']) : '' ?></div>
                                    </div>
                                    <span class="badge-status badge-status-<?= e($d['status'][1]) ?>"><i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($d['status'][0]) ?></span>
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
            // Start typing at the first weight on a wide screen only: on a phone, focusing on load
            // scrolls past the instructions and may open the keyboard
            var first = document.querySelector('[data-daily-first]');
            if (first && window.matchMedia('(min-width: 768px)').matches) {
                first.focus();
            }
            <?php foreach ($view['flash'] as $f): if (in_array($f['type'], ['error', 'warning', 'success'], true)) continue; ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
