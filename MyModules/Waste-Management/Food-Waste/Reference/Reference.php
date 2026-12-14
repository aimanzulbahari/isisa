<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ReferenceController.php): POST saves and redirects, GET returns the data to show
require_once __DIR__ . '/ReferenceController.php';
$view = handleFwReference();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Senarai Rujukan | Sisa Makanan</title>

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

                <!-- Sementara: perubahan disimpan dalam sesi (lihat Reference/ReferenceSampleData.php) -->
                <div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span class="me-auto">Perubahan di halaman ini disimpan dalam sesi sahaja dan hilang apabila log keluar. Nilai asal ialah cadangan sehingga JKAKS menetapkannya.</span>
                    <?php if ($view['log'] !== []): ?>
                        <form method="post" action="<?= e($view['self']) ?>" class="flex-shrink-0">
                            <?= csrfField() ?>
                            <input type="hidden" name="tindakan" value="RESET">
                            <button type="submit" class="btn btn-sm btn-outline-secondary">Buang semua perubahan</button>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="row g-3 g-lg-4">
                    <!-- Had semakan (jadual fw_setting kelak) -->
                    <div class="col-12 col-lg-8">
                        <form id="had" method="post" action="<?= e($view['self']) ?>" novalidate data-fw-validate class="isisa-card p-3 p-md-4 animate-in delay-1">
                            <?= csrfField() ?>
                            <input type="hidden" name="tindakan" value="SETTINGS">
                            <h3 class="h6 fw-semibold mb-1">Had Semakan</h3>
                            <p class="text-muted small mb-3">Nilai yang digunakan oleh semakan borang dan tanda dalam senarai. Perubahan berkuat kuasa serta-merta.</p>

                            <div class="form-isisa">
                                <div class="row g-3 mb-3">
                                    <?php foreach ($view['settings'] as $key => [$label, $default, $min, $max, $unit, $help]): $id = 'had' . str_replace('_', '', ucwords(strtolower($key), '_')); ?>
                                        <div class="col-12 col-md-6">
                                            <label for="<?= e($id) ?>" class="form-label"><?= e($label) ?></label>
                                            <div class="input-group has-validation">
                                                <input type="number" class="form-control" id="<?= e($id) ?>" name="had[<?= e($key) ?>]" value="<?= e((string) $view['values'][$key]) ?>" min="<?= $min ?>" max="<?= $max ?>" step="1" inputmode="numeric" required aria-describedby="<?= e($id) ?>Help">
                                                <span class="input-group-text"><?= e($unit) ?></span>
                                                <div class="invalid-feedback">Nombor bulat antara <?= $min ?> dan <?= $max ?>.</div>
                                            </div>
                                            <div id="<?= e($id) ?>Help" class="form-text"><?= e($help) ?> Asal: <?= $default ?><?= $unit === '%' ? '%' : ' ' . e($unit) ?>.</div>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="col-12">
                                        <label for="hadNota" class="form-label">Sebab Perubahan</label>
                                        <textarea class="form-control" id="hadNota" name="nota" rows="2" maxlength="<?= FW_REFERENCE_NOTE_MAX ?>" minlength="5" aria-describedby="hadNotaHelp"><?= e($view['note']) ?></textarea>
                                        <div class="invalid-feedback">Sekurang-kurangnya 5 aksara.</div>
                                        <div id="hadNotaHelp" class="form-text">Wajib jika ada had yang diubah, contohnya rujukan mesyuarat atau arahan Ketua Unit.</div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end pt-3 border-top">
                                    <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan Had</span></button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Sejarah perubahan (jadual audits kelak) -->
                    <div class="col-12 col-lg-4">
                        <aside class="isisa-card p-3 p-md-4 animate-in delay-2 h-100" aria-labelledby="refLogTitle">
                            <h3 class="h6 fw-semibold mb-1" id="refLogTitle">Sejarah Perubahan</h3>
                            <p class="text-muted small mb-3">Siapa mengubah apa dan bila.</p>
                            <?php if ($view['log'] === []): ?>
                                <p class="small text-muted mb-0">Belum ada perubahan.</p>
                            <?php else: ?>
                                <ol class="list-unstyled small mb-0 d-flex flex-column gap-3">
                                    <?php foreach (array_slice($view['log'], 0, 15) as $entry): ?>
                                        <li>
                                            <div class="text-muted"><?= e(date('d M Y, H:i', strtotime($entry['at']) ?: time())) ?> · <?= e($entry['user_name']) ?></div>
                                            <div><span class="fw-semibold"><?= e($entry['list'] === 'settings' ? 'Had Semakan' : FwReferenceSampleData::LISTS[$entry['list']][0]) ?>:</span> <?= e($entry['what']) ?></div>
                                            <?php if (($entry['note'] ?? '') !== ''): ?><div class="text-muted fst-italic">"<?= e($entry['note']) ?>"</div><?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </aside>
                    </div>

                    <!-- Senarai pilihan borang (jadual ref_fw_* kelak) -->
                    <?php $delay = 3; foreach ($view['lists'] as $key => $list): $listId = 'senarai-' . $key; ?>
                        <div class="col-12">
                            <section class="isisa-card p-3 p-md-4 animate-in delay-<?= min($delay++, 6) ?> h-100" id="<?= e($listId) ?>" aria-labelledby="<?= e($listId) ?>Title">
                                <h3 class="h6 fw-semibold mb-1" id="<?= e($listId) ?>Title"><?= e($list['title']) ?></h3>
                                <p class="text-muted small mb-3">Pilihan dalam <?= e($list['usedIn']) ?>. Item tidak dipadam: item yang dimatikan tidak lagi ditawarkan, tetapi rekod lama kekal.</p>

                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-3">
                                        <thead>
                                            <tr>
                                                <th scope="col">Nama</th>
                                                <th scope="col" class="text-end" style="width: 70px;">Rekod</th>
                                                <th scope="col" style="width: 100px;">Status</th>
                                                <th scope="col" class="text-end">Tindakan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($list['items'] as $code => $item): $formId = 'ref-' . $key . '-' . $code; ?>
                                                <tr>
                                                    <td>
                                                        <input type="text" class="form-control form-control-sm" style="min-width: 10rem;" form="<?= e($formId) ?>" name="nama" value="<?= e($item['label']) ?>" minlength="2" maxlength="<?= FW_REFERENCE_LABEL_MAX ?>" required aria-label="Nama bagi <?= e($item['label']) ?>">
                                                    </td>
                                                    <td class="text-end tabular-nums"><?= (int) ($list['uses'][$code] ?? 0) ?></td>
                                                    <td>
                                                        <span class="badge-status badge-status-<?= $item['active'] ? 'success' : 'neutral' ?>"><?= $item['active'] ? 'Aktif' : 'Dimatikan' ?></span>
                                                        <?php if ($item['added']): ?><span class="d-block small text-muted">ditambah</span><?php endif; ?>
                                                    </td>
                                                    <td class="text-end">
                                                        <div class="d-inline-flex gap-1">
                                                            <form id="<?= e($formId) ?>" method="post" action="<?= e($view['self']) ?>">
                                                                <?= csrfField() ?>
                                                                <input type="hidden" name="tindakan" value="RENAME">
                                                                <input type="hidden" name="senarai" value="<?= e($key) ?>">
                                                                <input type="hidden" name="kod" value="<?= e($code) ?>">
                                                                <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" title="Simpan nama" aria-label="Simpan nama <?= e($item['label']) ?>"><i class="bi bi-check2" aria-hidden="true"></i><span class="d-none d-md-inline">Simpan</span></button>
                                                            </form>
                                                            <?php if ($code !== 'OTHERS'): ?>
                                                                <form method="post" action="<?= e($view['self']) ?>">
                                                                    <?= csrfField() ?>
                                                                    <input type="hidden" name="tindakan" value="TOGGLE">
                                                                    <input type="hidden" name="senarai" value="<?= e($key) ?>">
                                                                    <input type="hidden" name="kod" value="<?= e($code) ?>">
                                                                    <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" title="<?= $item['active'] ? 'Matikan' : 'Hidupkan' ?>" aria-label="<?= $item['active'] ? 'Matikan' : 'Hidupkan' ?> <?= e($item['label']) ?>">
                                                                        <i class="bi <?= $item['active'] ? 'bi-eye-slash' : 'bi-eye' ?>" aria-hidden="true"></i><span class="d-none d-md-inline"><?= $item['active'] ? 'Matikan' : 'Hidupkan' ?></span>
                                                                    </button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <form method="post" action="<?= e($view['self']) ?>" class="d-flex flex-column flex-sm-row gap-2">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="tindakan" value="ADD">
                                    <input type="hidden" name="senarai" value="<?= e($key) ?>">
                                    <label for="<?= e($listId) ?>New" class="visually-hidden">Nama item baharu bagi <?= e($list['title']) ?></label>
                                    <input type="text" class="form-control" id="<?= e($listId) ?>New" name="nama" value="<?= e($list['newLabel']) ?>" minlength="2" maxlength="<?= FW_REFERENCE_LABEL_MAX ?>" required placeholder="Item baharu">
                                    <button type="submit" class="btn btn-primary toolbar-ctl flex-shrink-0"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Tambah</span></button>
                                </form>
                            </section>
                        </div>
                    <?php endforeach; ?>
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
