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
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Senarai Rujukan | Sisa Makanan</title>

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
                <?php require dirname(__DIR__) . '/Record/FlashAlert.php'; ?>

                <div class="alert alert-info small d-flex align-items-start gap-2 mb-4" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Nilai asal had ialah cadangan sehingga JKAKS menetapkannya. Setiap perubahan di halaman ini direkod bersama nama dan masa.</span>
                </div>

                <div class="row g-3 g-lg-4">
                    <!-- Had semakan (jadual fw_setting) -->
                    <div class="col-12 col-lg-8">
                        <form id="had" method="post" action="<?= e($view['self']) ?>" novalidate data-fw-validate class="isisa-card p-3 p-md-4 animate-in delay-1">
                            <?= csrfField() ?>
                            <input type="hidden" name="tindakan" value="SETTINGS">
                            <h2 class="h6 fw-semibold mb-1">Had Semakan</h2>
                            <p class="text-muted small mb-3">Nilai yang digunakan oleh semakan borang dan tanda dalam senarai. Had baharu digunakan untuk rekod bertarikh hari ini dan seterusnya. Rekod dan laporan lama kekal dengan had lama.</p>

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
                        <aside class="isisa-card p-3 p-md-4 animate-in delay-2" aria-labelledby="refLogTitle">
                            <h2 class="h6 fw-semibold mb-1" id="refLogTitle">Sejarah Perubahan</h2>
                            <p class="text-muted small mb-3">Siapa mengubah apa dan bila.</p>
                            <?php if ($view['log'] === []): ?>
                                <p class="small text-muted mb-0">Belum ada perubahan.</p>
                            <?php else: ?>
                                <ol class="list-unstyled small mb-0 d-flex flex-column gap-3">
                                    <?php foreach (array_slice($view['log'], 0, 15) as $entry): ?>
                                        <li>
                                            <div class="text-muted"><?= e(fwDate('d M Y, H:i', $entry['at'])) ?> · <?= e($entry['user_name']) ?></div>
                                            <div><span class="fw-semibold"><?= e(FwReferenceData::title($entry['list'])) ?>:</span> <?= e($entry['what']) ?></div>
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
                                <h2 class="h6 fw-semibold mb-1" id="<?= e($listId) ?>Title"><?= e($list['title']) ?></h2>
                                <p class="text-muted small mb-3">Pilihan dalam <?= e($list['usedIn']) ?>. Item tidak dipadam: item yang dimatikan tidak lagi ditawarkan, tetapi rekod lama kekal.<?= $list['advice'] !== '' ? ' ' . e($list['advice']) : '' ?></p>

                                <div class="table-responsive form-isisa">
                                    <table class="table table-isisa table-stack fw-table fw-list align-middle mb-3">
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
                                                    <td class="fw-title">
                                                        <input type="text" class="form-control form-control-sm" style="min-width: 10rem;" form="<?= e($formId) ?>" name="nama" value="<?= e($item['label']) ?>" minlength="2" maxlength="<?= FW_REFERENCE_LABEL_MAX ?>" required aria-label="Nama bagi <?= e($item['label']) ?>">
                                                    </td>
                                                    <td class="text-end tabular-nums" data-label="Rekod"><?= (int) ($list['uses'][$code] ?? 0) ?></td>
                                                    <td data-label="Status">
                                                        <span class="badge-status badge-status-<?= $item['active'] ? 'success' : 'neutral' ?>"><i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= $item['active'] ? 'Aktif' : 'Dimatikan' ?></span>
                                                        <?php if ($item['added']): ?><span class="d-block small text-muted">ditambah</span><?php endif; ?>
                                                    </td>
                                                    <td class="text-end fw-full" data-label="Tindakan">
                                                        <div class="d-inline-flex gap-1">
                                                            <form id="<?= e($formId) ?>" method="post" action="<?= e($view['self']) ?>">
                                                                <?= csrfField() ?>
                                                                <input type="hidden" name="tindakan" value="RENAME">
                                                                <input type="hidden" name="senarai" value="<?= e($key) ?>">
                                                                <input type="hidden" name="kod" value="<?= e($code) ?>">
                                                                <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" title="Simpan nama" aria-label="Simpan nama <?= e($item['label']) ?>"><i class="bi bi-check2" aria-hidden="true"></i><span>Simpan</span></button>
                                                            </form>
                                                            <?php if ($code !== 'OTHERS'): ?>
                                                                <form method="post" action="<?= e($view['self']) ?>">
                                                                    <?= csrfField() ?>
                                                                    <input type="hidden" name="tindakan" value="TOGGLE">
                                                                    <input type="hidden" name="senarai" value="<?= e($key) ?>">
                                                                    <input type="hidden" name="kod" value="<?= e($code) ?>">
                                                                    <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" title="<?= $item['active'] ? 'Matikan' : 'Hidupkan' ?>" aria-label="<?= $item['active'] ? 'Matikan' : 'Hidupkan' ?> <?= e($item['label']) ?>">
                                                                        <i class="bi <?= $item['active'] ? 'bi-eye-slash' : 'bi-eye' ?>" aria-hidden="true"></i><span><?= $item['active'] ? 'Matikan' : 'Hidupkan' ?></span>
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

                                <form method="post" action="<?= e($view['self']) ?>" class="form-isisa d-flex flex-column flex-sm-row gap-2">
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

                    <!-- Kenderaan dan mesin (jadual vehicle dan fw_compost_machine kelak): ada maklumat selain nama -->
                    <?php foreach ($view['records'] as $kind => $rec): $listId = 'senarai-' . $kind; $isVehicle = $kind === 'vehicle'; $add = $rec['old']; ?>
                        <div class="col-12">
                            <section class="isisa-card p-3 p-md-4 animate-in delay-<?= min($delay++, 6) ?>" id="<?= e($listId) ?>" aria-labelledby="<?= e($listId) ?>Title">
                                <h2 class="h6 fw-semibold mb-1" id="<?= e($listId) ?>Title"><?= e($rec['title']) ?></h2>
                                <p class="text-muted small mb-3">Pilihan dalam <?= e($rec['usedIn']) ?>. <?= e($rec['advice']) ?></p>

                                <div class="table-responsive form-isisa">
                                    <table class="table table-isisa table-stack fw-table fw-list align-middle mb-3">
                                        <thead>
                                            <tr>
                                                <th scope="col"><?= $isVehicle ? 'No. Pendaftaran' : 'Mesin' ?></th>
                                                <th scope="col"><?= $isVehicle ? 'Kontraktor' : 'Pusat Kompos' ?></th>
                                                <?php if ($isVehicle): ?>
                                                    <th scope="col">Jenis</th>
                                                    <th scope="col" style="width: 110px;">Kapasiti (kg)</th>
                                                <?php endif; ?>
                                                <th scope="col" class="text-end" style="width: 70px;">Rekod</th>
                                                <th scope="col" style="width: 100px;">Status</th>
                                                <th scope="col" class="text-end">Tindakan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($rec['items'] as $code => $item): $formId = 'ref-' . $kind . '-' . preg_replace('/[^A-Za-z0-9]/', '', (string) $code); ?>
                                                <tr>
                                                    <td class="fw-title tabular-nums"><?= e((string) $code) ?></td>
                                                    <td data-label="<?= $isVehicle ? 'Kontraktor' : 'Pusat Kompos' ?>"><?= e($isVehicle ? ($view['contractors'][$item['contractor']] ?? $item['contractor']) : ($view['centres'][$item['centre']] ?? $item['centre'])) ?></td>
                                                    <?php if ($isVehicle): ?>
                                                        <td data-label="Jenis">
                                                            <input type="text" class="form-control form-control-sm" style="min-width: 6.5rem;" form="<?= e($formId) ?>" name="jenis" value="<?= e((string) $item['type']) ?>" minlength="2" maxlength="50" required aria-label="Jenis kenderaan <?= e((string) $code) ?>">
                                                        </td>
                                                        <td data-label="Kapasiti (kg)">
                                                            <input type="number" class="form-control form-control-sm tabular-nums" form="<?= e($formId) ?>" name="kapasiti" value="<?= (int) $item['capacity_kg'] ?>" min="<?= $view['capacity'][0] ?>" max="<?= $view['capacity'][1] ?>" step="1" inputmode="numeric" required aria-label="Kapasiti <?= e((string) $code) ?> dalam kg">
                                                        </td>
                                                    <?php endif; ?>
                                                    <td class="text-end tabular-nums" data-label="Rekod"><?= (int) ($rec['uses'][$code] ?? 0) ?></td>
                                                    <td data-label="Status">
                                                        <span class="badge-status badge-status-<?= $item['active'] ? 'success' : 'neutral' ?>"><i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= $item['active'] ? 'Aktif' : 'Dimatikan' ?></span>
                                                        <?php if ($item['added']): ?><span class="d-block small text-muted">ditambah</span><?php endif; ?>
                                                    </td>
                                                    <td class="text-end fw-full" data-label="Tindakan">
                                                        <div class="d-inline-flex gap-1">
                                                            <?php if ($isVehicle): ?>
                                                                <form id="<?= e($formId) ?>" method="post" action="<?= e($view['self']) ?>">
                                                                    <?= csrfField() ?>
                                                                    <input type="hidden" name="tindakan" value="EDIT_RECORD">
                                                                    <input type="hidden" name="jenis_rekod" value="<?= e($kind) ?>">
                                                                    <input type="hidden" name="kod" value="<?= e((string) $code) ?>">
                                                                    <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" title="Simpan" aria-label="Simpan <?= e((string) $code) ?>"><i class="bi bi-check2" aria-hidden="true"></i><span>Simpan</span></button>
                                                                </form>
                                                            <?php endif; ?>
                                                            <form method="post" action="<?= e($view['self']) ?>">
                                                                <?= csrfField() ?>
                                                                <input type="hidden" name="tindakan" value="TOGGLE_RECORD">
                                                                <input type="hidden" name="jenis_rekod" value="<?= e($kind) ?>">
                                                                <input type="hidden" name="kod" value="<?= e((string) $code) ?>">
                                                                <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" title="<?= $item['active'] ? 'Matikan' : 'Hidupkan' ?>" aria-label="<?= $item['active'] ? 'Matikan' : 'Hidupkan' ?> <?= e((string) $code) ?>">
                                                                    <i class="bi <?= $item['active'] ? 'bi-eye-slash' : 'bi-eye' ?>" aria-hidden="true"></i><span><?= $item['active'] ? 'Matikan' : 'Hidupkan' ?></span>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <form method="post" action="<?= e($view['self']) ?>" class="form-isisa row g-2 align-items-end">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="tindakan" value="ADD_RECORD">
                                    <input type="hidden" name="jenis_rekod" value="<?= e($kind) ?>">
                                    <div class="col-12 col-sm-6 <?= $isVehicle ? 'col-lg-3' : 'col-lg-4' ?>">
                                        <label for="<?= e($listId) ?>Code" class="form-label"><?= $isVehicle ? 'No. Pendaftaran' : 'Kod Mesin' ?></label>
                                        <input type="text" class="form-control" id="<?= e($listId) ?>Code" name="kod" value="<?= e((string) ($add['kod'] ?? '')) ?>" maxlength="12" required placeholder="<?= $isVehicle ? 'Contoh: BPK 4821' : 'Contoh: M11' ?>" autocapitalize="characters">
                                    </div>
                                    <?php if ($isVehicle): ?>
                                        <div class="col-12 col-sm-6 col-lg-3">
                                            <label for="<?= e($listId) ?>Owner" class="form-label">Kontraktor</label>
                                            <select class="form-select" id="<?= e($listId) ?>Owner" name="pemilik" required>
                                                <option value="">Pilih kontraktor</option>
                                                <?php foreach ($view['contractors'] as $c => $label): ?>
                                                    <option value="<?= e($c) ?>" <?= ($add['pemilik'] ?? '') === $c ? 'selected' : '' ?>><?= e($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-12 col-sm-6 col-lg-2">
                                            <label for="<?= e($listId) ?>Type" class="form-label">Jenis</label>
                                            <input type="text" class="form-control" id="<?= e($listId) ?>Type" name="jenis" value="<?= e((string) ($add['jenis'] ?? '')) ?>" minlength="2" maxlength="50" required placeholder="Contoh: Lori tong">
                                        </div>
                                        <div class="col-12 col-sm-6 col-lg-2">
                                            <label for="<?= e($listId) ?>Capacity" class="form-label">Kapasiti</label>
                                            <div class="input-group">
                                                <input type="number" class="form-control" id="<?= e($listId) ?>Capacity" name="kapasiti" value="<?= e((string) ($add['kapasiti'] ?? '')) ?>" min="<?= $view['capacity'][0] ?>" max="<?= $view['capacity'][1] ?>" step="1" inputmode="numeric" required>
                                                <span class="input-group-text">kg</span>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="col-12 col-sm-6 col-lg-5">
                                            <label for="<?= e($listId) ?>Centre" class="form-label">Pusat Kompos</label>
                                            <select class="form-select" id="<?= e($listId) ?>Centre" name="pusat" required>
                                                <option value="">Pilih pusat kompos</option>
                                                <?php foreach ($view['centres'] as $c => $label): ?>
                                                    <option value="<?= e($c) ?>" <?= ($add['pusat'] ?? '') === $c ? 'selected' : '' ?>><?= e($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    <?php endif; ?>
                                    <div class="col-12 <?= $isVehicle ? 'col-lg-2' : 'col-lg-3' ?>">
                                        <button type="submit" class="btn btn-primary toolbar-ctl w-100 justify-content-center"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Tambah</span></button>
                                    </div>
                                </form>
                            </section>
                        </div>
                    <?php endforeach; ?>

                    <!-- Penyelia zon (jadual user_assignment): zon yang disemak oleh setiap akaun Penyemak -->
                    <div class="col-12">
                        <section class="isisa-card p-3 p-md-4 animate-in delay-6" id="penyelia-zon" aria-labelledby="penyeliaZonTitle">
                            <h2 class="h6 fw-semibold mb-1" id="penyeliaZonTitle">Penyelia Zon</h2>
                            <p class="text-muted small mb-3">Setiap akaun Penyemak menyemak rekod satu zon sahaja: rekod yang dihantar ke pusat kompos dalam zon itu. Akaun yang belum diberi zon tidak boleh menyokong apa-apa rekod. Akaun baharu dibuat oleh pentadbir portal dengan peranan Penyemak.</p>
                            <?php if ($view['supervisors'] === []): ?>
                                <p class="small text-muted mb-0">Belum ada akaun Penyemak yang aktif.</p>
                            <?php else: ?>
                                <div class="table-responsive form-isisa">
                                    <table class="table table-isisa table-stack fw-table fw-list align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th scope="col">Nama</th>
                                                <th scope="col">E-mel</th>
                                                <th scope="col" style="min-width: 14rem;">Zon</th>
                                                <th scope="col" class="text-end">Tindakan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($view['supervisors'] as $userId => $person): $formId = 'ref-supervisor-' . (int) $userId; ?>
                                                <tr>
                                                    <td class="fw-title"><?= e($person['name']) ?></td>
                                                    <td data-label="E-mel" class="text-break"><?= e($person['email'] !== '' ? $person['email'] : '-') ?></td>
                                                    <td data-label="Zon">
                                                        <select class="form-select form-select-sm" form="<?= e($formId) ?>" name="zon" aria-label="Zon bagi <?= e($person['name']) ?>">
                                                            <option value="">Belum diberi zon</option>
                                                            <?php foreach ($view['zoneOptions'] as $code => $name): ?>
                                                                <option value="<?= e($code) ?>" <?= $person['zone'] === $code ? 'selected' : '' ?>><?= e($name) ?><?= isset($view['zoneCentres'][$code]) ? ' (' . e($view['zoneCentres'][$code]) . ')' : '' ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                    <td class="text-end fw-full" data-label="Tindakan">
                                                        <form id="<?= e($formId) ?>" method="post" action="<?= e($view['self']) ?>">
                                                            <?= csrfField() ?>
                                                            <input type="hidden" name="tindakan" value="SUPERVISOR">
                                                            <input type="hidden" name="pengguna" value="<?= (int) $userId ?>">
                                                            <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" title="Simpan" aria-label="Simpan zon <?= e($person['name']) ?>"><i class="bi bi-check2" aria-hidden="true"></i><span>Simpan</span></button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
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
            <?php foreach ($view['flash'] as $f): if (in_array($f['type'], ['error', 'warning', 'success'], true)) continue; ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
