<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ReferenceController.php)
require_once __DIR__ . '/ReferenceController.php';
$view = handleCwReference();
$old  = $view['old'];
$ro   = $view['mayEdit'] ? '' : ' disabled';

/** A value from the form that was refused, or the value now. */
$val = static fn (string $form, string $field, string $now): string => $old['form'] === $form && is_string($old['post'][$field] ?? null) ? $old['post'][$field] : $now;
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Senarai Rujukan | Sisa Binaan</title>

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

                <?php $cwBannerPost = $view['self']; require dirname(__DIR__) . '/Shared/SampleBanner.php'; ?>

                <?php if (!$view['mayEdit']): ?>
                    <div class="alert alert-info small d-flex align-items-start gap-2 mb-4" role="note">
                        <i class="bi bi-lock" aria-hidden="true"></i>
                        <span>Hanya pentadbir boleh mengubah senarai ini. Anda boleh melihatnya.</span>
                    </div>
                <?php endif; ?>

                <div class="row g-3 g-lg-4">
                    <!-- Had semakan fail trip (cw_setting) -->
                    <div class="col-12 col-lg-8">
                        <form id="had" method="post" action="<?= e($view['self']) ?>" novalidate class="isisa-card p-3 p-md-4 h-100" style="scroll-margin-top: 5rem;">
                            <?= csrfField() ?>
                            <input type="hidden" name="tindakan" value="LIMITS">
                            <h3 class="h6 fw-semibold mb-1">Had Semakan Fail Trip</h3>
                            <p class="text-muted small mb-3">Digunakan semasa fail trip <?= e(CwReport::OPERATOR) ?> dibaca. Perubahan digunakan bagi fail yang dimuat naik selepas ini; bulan yang sudah dihantar tidak berubah.</p>
                            <fieldset class="form-isisa"<?= $ro ?>>
                                <div class="row g-3 mb-3">
                                    <?php foreach ($view['limits'] as $key => ['label' => $label, 'value' => $now, 'min' => $min, 'max' => $max, 'unit' => $unit]): [$default, $help] = CwReference::LIMIT_HELP[$key]; $id = 'had' . str_replace('_', '', ucwords(strtolower($key), '_')); ?>
                                        <div class="col-12 col-md-6">
                                            <label for="<?= e($id) ?>" class="form-label"><?= e($label) ?></label>
                                            <div class="input-group">
                                                <input type="number" class="form-control text-end tabular-nums" id="<?= e($id) ?>" name="had[<?= e($key) ?>]" value="<?= e($old['form'] === 'had' && is_string($old['post']['had'][$key] ?? null) ? $old['post']['had'][$key] : (string) $now) ?>" min="<?= $min ?>" max="<?= $max ?>" step="1" inputmode="numeric" required aria-describedby="<?= e($id) ?>Help">
                                                <span class="input-group-text"><?= e($unit) ?></span>
                                            </div>
                                            <div id="<?= e($id) ?>Help" class="form-text"><?= e($help) ?> Cadangan asal: <?= e(number_format($default)) ?><?= $unit === '%' ? '%' : ' ' . e($unit) ?>.</div>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="col-12">
                                        <label for="hadNota" class="form-label">Sebab Perubahan</label>
                                        <textarea class="form-control" id="hadNota" name="nota" rows="2" maxlength="<?= CW_REF_NOTE_MAX ?>" aria-describedby="hadNotaHelp"><?= e($val('had', 'nota', '')) ?></textarea>
                                        <div id="hadNotaHelp" class="form-text">Wajib, contohnya rujukan mesyuarat atau arahan Ketua Unit.</div>
                                    </div>
                                </div>
                                <?php if ($view['mayEdit']): ?>
                                    <div class="d-flex justify-content-end pt-3 border-top">
                                        <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan Had</span></button>
                                    </div>
                                <?php endif; ?>
                            </fieldset>
                        </form>
                    </div>

                    <!-- Sejarah perubahan (audits) -->
                    <div class="col-12 col-lg-4">
                        <aside class="isisa-card p-3 p-md-4 h-100" aria-labelledby="refLogTitle">
                            <h3 class="h6 fw-semibold mb-1" id="refLogTitle">Sejarah Perubahan</h3>
                            <p class="text-muted small mb-3">Siapa mengubah apa dan bila.</p>
                            <?php if ($view['log'] === []): ?>
                                <p class="small text-muted mb-0">Belum ada perubahan.</p>
                            <?php else: ?>
                                <ol class="list-unstyled small mb-3 d-flex flex-column gap-3">
                                    <?php foreach (array_slice($view['log'], 0, 15) as $entry): ?>
                                        <li>
                                            <div class="text-muted"><?= e(cwDate($entry['at'])) ?>, <?= e(substr($entry['at'], 11, 5)) ?> · <?= e($entry['user_name']) ?></div>
                                            <div><span class="fw-semibold"><?= e(CW_REF_LISTS[$entry['list']] ?? $entry['list']) ?>:</span> <?= e($entry['what']) ?></div>
                                            <?php if (($entry['note'] ?? '') !== ''): ?><div class="text-muted fst-italic">"<?= e($entry['note']) ?>"</div><?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </aside>
                    </div>

                    <!-- Panel kontraktor MBSA (ref_cw_panel_contractor) -->
                    <div class="col-12">
                        <section class="isisa-card p-3 p-md-4" id="senarai-panel" style="scroll-margin-top: 5rem;" aria-labelledby="refPanelTitle">
                            <h3 class="h6 fw-semibold mb-1" id="refPanelTitle">Panel Kontraktor MBSA</h3>
                            <p class="text-muted small mb-3">Trip dari Shah Alam yang menamakan kontraktor ini dalam lajur REMARKS dikira sebagai Panel MBSA. Tulis ejaan lain yang digunakan <?= e(CwReport::OPERATOR) ?>, dipisahkan dengan koma. Nama tanpa "Sdn Bhd", "Enterprise" dan seumpamanya dikenali sendiri. Kontraktor tidak dipadam: yang dikeluarkan daripada panel kekal bagi trip lama dan ditanda jika muncul lagi.</p>
                            <div class="table-responsive">
                                <table class="table table-isisa align-middle mb-3">
                                    <thead>
                                        <tr>
                                            <th scope="col">Kontraktor</th>
                                            <th scope="col">Ejaan Lain dalam REMARKS</th>
                                            <th scope="col" class="text-end">Trip</th>
                                            <th scope="col">Status</th>
                                            <?php if ($view['mayEdit']): ?><th scope="col" class="text-end">Tindakan</th><?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($view['panel'] as $code => [$name, $active]): $formId = 'ref-panel-' . $code; ?>
                                            <tr id="<?= e($formId) ?>" style="scroll-margin-top: 5rem;">
                                                <td>
                                                    <input type="text" class="form-control form-control-sm" style="min-width: 12rem;" form="<?= e($formId) ?>-f" name="nama" value="<?= e($val($formId, 'nama', $name)) ?>" maxlength="<?= CW_REF_NAME_MAX ?>" aria-label="Nama kontraktor <?= e($name) ?>"<?= $ro ?>>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control form-control-sm" style="min-width: 12rem;" form="<?= e($formId) ?>-f" name="ejaan" value="<?= e($val($formId, 'ejaan', implode(', ', CwReference::spellingsOf('panel', $code)))) ?>" placeholder="Tiada" aria-label="Ejaan lain bagi <?= e($name) ?>"<?= $ro ?>>
                                                </td>
                                                <td class="text-end tabular-nums"><?= e(cwInt($view['uses']['panel'][$code] ?? 0)) ?></td>
                                                <td><span class="badge-status badge-status-<?= $active ? 'success' : 'neutral' ?>"><i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= $active ? 'Panel' : 'Bukan lagi panel' ?></span></td>
                                                <?php if ($view['mayEdit']): ?>
                                                    <td class="text-end">
                                                        <div class="d-inline-flex gap-1">
                                                            <form id="<?= e($formId) ?>-f" method="post" action="<?= e($view['self']) ?>">
                                                                <?= csrfField() ?>
                                                                <input type="hidden" name="tindakan" value="SAVE">
                                                                <input type="hidden" name="senarai" value="panel">
                                                                <input type="hidden" name="kod" value="<?= e($code) ?>">
                                                                <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" aria-label="Simpan <?= e($name) ?>"><i class="bi bi-check2" aria-hidden="true"></i><span class="d-none d-md-inline">Simpan</span></button>
                                                            </form>
                                                            <?php if ($code !== 'MBSA'): ?>
                                                                <form method="post" action="<?= e($view['self']) ?>">
                                                                    <?= csrfField() ?>
                                                                    <input type="hidden" name="tindakan" value="TOGGLE">
                                                                    <input type="hidden" name="senarai" value="panel">
                                                                    <input type="hidden" name="kod" value="<?= e($code) ?>">
                                                                    <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" aria-label="<?= $active ? 'Keluarkan daripada panel' : 'Masukkan semula ke dalam panel' ?>: <?= e($name) ?>">
                                                                        <i class="bi <?= $active ? 'bi-person-dash' : 'bi-person-check' ?>" aria-hidden="true"></i><span class="d-none d-md-inline"><?= $active ? 'Keluarkan' : 'Masukkan semula' ?></span>
                                                                    </button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if ($view['mayEdit']): ?>
                                <form method="post" action="<?= e($view['self']) ?>" class="form-isisa border-top pt-3" novalidate>
                                    <?= csrfField() ?>
                                    <input type="hidden" name="tindakan" value="ADD">
                                    <input type="hidden" name="senarai" value="panel">
                                    <h4 class="small fw-semibold mb-2">Tambah Kontraktor Panel</h4>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-12 col-md-5">
                                            <label for="refPanelNew" class="form-label small">Nama</label>
                                            <input type="text" class="form-control" id="refPanelNew" name="nama" value="<?= e($val('senarai-panel', 'nama', '')) ?>" maxlength="<?= CW_REF_NAME_MAX ?>" required>
                                        </div>
                                        <div class="col-12 col-md-5">
                                            <label for="refPanelNewSp" class="form-label small">Ejaan Lain (Pilihan)</label>
                                            <input type="text" class="form-control" id="refPanelNewSp" name="ejaan" value="<?= e($val('senarai-panel', 'ejaan', '')) ?>" placeholder="Contoh: JATI SISA ENT">
                                        </div>
                                        <div class="col-12 col-md-2 d-grid">
                                            <button type="submit" class="btn btn-primary toolbar-ctl justify-content-center"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Tambah</span></button>
                                        </div>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </section>
                    </div>

                    <!-- Kawasan (ref_cw_area) -->
                    <div class="col-12">
                        <section class="isisa-card p-3 p-md-4" id="senarai-areas" style="scroll-margin-top: 5rem;" aria-labelledby="refAreaTitle">
                            <h3 class="h6 fw-semibold mb-1" id="refAreaTitle">Kawasan</h3>
                            <p class="text-muted small mb-3">Kawasan asal sisa, seperti dalam lajur DESTINATION fail trip. Trip dari kawasan di luar Shah Alam dikira "Bukan panel, luar Shah Alam". Tulis ejaan yang digunakan dalam fail, dipisahkan dengan koma. Nama Shah Alam dan Tidak dinyatakan tetap.</p>
                            <div class="table-responsive">
                                <table class="table table-isisa align-middle mb-3">
                                    <thead>
                                        <tr>
                                            <th scope="col">Kawasan</th>
                                            <th scope="col">Dalam Shah Alam</th>
                                            <th scope="col">Ejaan dalam DESTINATION</th>
                                            <th scope="col" class="text-end">Trip</th>
                                            <?php if ($view['mayEdit']): ?><th scope="col" class="text-end">Tindakan</th><?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($view['areas'] as $code => [$name, $inside]): $formId = 'ref-areas-' . $code; $fixed = CwReference::isFixedArea($code); ?>
                                            <tr id="<?= e($formId) ?>" style="scroll-margin-top: 5rem;">
                                                <td>
                                                    <?php if ($fixed): ?>
                                                        <span class="fw-medium"><?= e($name) ?></span>
                                                    <?php else: ?>
                                                        <input type="text" class="form-control form-control-sm" style="min-width: 10rem;" form="<?= e($formId) ?>-f" name="nama" value="<?= e($val($formId, 'nama', $name)) ?>" maxlength="<?= CW_REF_NAME_MAX ?>" aria-label="Nama kawasan <?= e($name) ?>"<?= $ro ?>>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $inside ? 'Ya' : 'Tidak' ?></td>
                                                <td>
                                                    <input type="text" class="form-control form-control-sm" style="min-width: 12rem;" form="<?= e($formId) ?>-f" name="ejaan" value="<?= e($val($formId, 'ejaan', implode(', ', CwReference::spellingsOf('areas', $code)))) ?>" placeholder="Tiada" aria-label="Ejaan bagi <?= e($name) ?>"<?= $ro ?>>
                                                </td>
                                                <td class="text-end tabular-nums"><?= e(cwInt($view['uses']['areas'][$code] ?? 0)) ?></td>
                                                <?php if ($view['mayEdit']): ?>
                                                    <td class="text-end">
                                                        <form id="<?= e($formId) ?>-f" method="post" action="<?= e($view['self']) ?>">
                                                            <?= csrfField() ?>
                                                            <input type="hidden" name="tindakan" value="SAVE">
                                                            <input type="hidden" name="senarai" value="areas">
                                                            <input type="hidden" name="kod" value="<?= e($code) ?>">
                                                            <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" aria-label="Simpan <?= e($name) ?>"><i class="bi bi-check2" aria-hidden="true"></i><span class="d-none d-md-inline">Simpan</span></button>
                                                        </form>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if ($view['mayEdit']): $inNew = $val('senarai-areas', 'dalam', '0') === '1'; ?>
                                <form method="post" action="<?= e($view['self']) ?>" class="form-isisa border-top pt-3" novalidate>
                                    <?= csrfField() ?>
                                    <input type="hidden" name="tindakan" value="ADD">
                                    <input type="hidden" name="senarai" value="areas">
                                    <h4 class="small fw-semibold mb-2">Tambah Kawasan</h4>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-12 col-md-4">
                                            <label for="refAreaNew" class="form-label small">Nama</label>
                                            <input type="text" class="form-control" id="refAreaNew" name="nama" value="<?= e($val('senarai-areas', 'nama', '')) ?>" maxlength="<?= CW_REF_NAME_MAX ?>" required placeholder="Contoh: Klang">
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="refAreaNewSp" class="form-label small">Ejaan dalam Fail (Pilihan)</label>
                                            <input type="text" class="form-control" id="refAreaNewSp" name="ejaan" value="<?= e($val('senarai-areas', 'ejaan', '')) ?>" placeholder="Contoh: KLANG, KLG">
                                        </div>
                                        <div class="col-12 col-md-2">
                                            <fieldset>
                                                <legend class="form-label small mb-1">Dalam Shah Alam?</legend>
                                                <div class="d-flex gap-3 pt-1">
                                                    <label class="small d-inline-flex align-items-center gap-1"><input type="radio" class="form-check-input mt-0" name="dalam" value="0" <?= $inNew ? '' : 'checked' ?>>Tidak</label>
                                                    <label class="small d-inline-flex align-items-center gap-1"><input type="radio" class="form-check-input mt-0" name="dalam" value="1" <?= $inNew ? 'checked' : '' ?>>Ya</label>
                                                </div>
                                            </fieldset>
                                        </div>
                                        <div class="col-12 col-md-2 d-grid">
                                            <button type="submit" class="btn btn-primary toolbar-ctl justify-content-center"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Tambah</span></button>
                                        </div>
                                    </div>
                                    <p class="form-text mb-0 mt-2">"Dalam Shah Alam" tidak boleh diubah selepas kawasan ditambah, kerana ia menentukan sumber setiap trip.</p>
                                </form>
                            <?php endif; ?>
                        </section>
                    </div>

                    <!-- Akaun McSynergy (user_assignment CONTRACTOR -> contractor_company MCS) -->
                    <div class="col-12">
                        <section class="isisa-card p-3 p-md-4" id="akaun-mcs" style="scroll-margin-top: 5rem;" aria-labelledby="refAccountTitle">
                            <h3 class="h6 fw-semibold mb-1" id="refAccountTitle">Akaun <?= e(CwReport::OPERATOR) ?></h3>
                            <p class="text-muted small mb-3">Akaun yang dipaut boleh menghantar laporan bulanan sebagai <?= e(CwReport::OPERATOR) ?>. Senarai ini menunjukkan akaun aktif dengan jenis peranan Kontraktor; akaun baharu dicipta oleh pentadbir sistem dalam Pengurusan Pengguna.</p>
                            <?php if ($view['accounts'] === []): ?>
                                <p class="small text-muted mb-0">Tiada akaun dengan jenis peranan Kontraktor lagi.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th scope="col">Nama</th>
                                                <th scope="col">E-mel</th>
                                                <th scope="col">Status</th>
                                                <?php if ($view['mayEdit']): ?><th scope="col" class="text-end">Tindakan</th><?php endif; ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($view['accounts'] as $userId => $a): ?>
                                                <tr>
                                                    <td><?= e($a['name']) ?></td>
                                                    <td class="text-break"><?= e($a['email']) ?></td>
                                                    <td>
                                                        <?php if ($a['linked']): ?>
                                                            <span class="badge-status badge-status-success"><i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i>Dipaut</span>
                                                        <?php elseif ($a['other'] !== null): ?>
                                                            <span class="badge-status badge-status-neutral"><i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i>Dipaut kepada <?= e($a['other']) ?></span>
                                                        <?php else: ?>
                                                            <span class="badge-status badge-status-neutral"><i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i>Tidak dipaut</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <?php if ($view['mayEdit']): ?>
                                                        <td class="text-end">
                                                            <?php if ($a['other'] === null): ?>
                                                                <form method="post" action="<?= e($view['self']) ?>" class="d-inline">
                                                                    <?= csrfField() ?>
                                                                    <input type="hidden" name="tindakan" value="ACCOUNT">
                                                                    <input type="hidden" name="pengguna" value="<?= (int) $userId ?>">
                                                                    <input type="hidden" name="paut" value="<?= $a['linked'] ? '0' : '1' ?>">
                                                                    <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" aria-label="<?= $a['linked'] ? 'Buang pautan' : 'Paut' ?>: <?= e($a['name']) ?>">
                                                                        <i class="bi <?= $a['linked'] ? 'bi-link-45deg' : 'bi-link' ?>" aria-hidden="true"></i><span class="d-none d-md-inline"><?= $a['linked'] ? 'Buang Pautan' : 'Paut' ?></span>
                                                                    </button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </section>
                    </div>

                    <!-- Jenis sisa: tetap (bahagian J laporan jawatankuasa) -->
                    <div class="col-12">
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="refTypeTitle">
                            <h3 class="h6 fw-semibold mb-1" id="refTypeTitle">Jenis Sisa</h3>
                            <p class="text-muted small mb-3">Baris bahagian J laporan jawatankuasa, jadi senarai ini tetap. Menambah jenis baharu memerlukan perubahan pada laporan jawatankuasa.</p>
                            <div class="table-responsive">
                                <table class="table table-isisa align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="col">Jenis Sisa</th>
                                            <th scope="col">Ejaan dalam Lajur SISA</th>
                                            <th scope="col">Bulan Baharu</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($view['types'] as $code => [$name, $current]): ?>
                                            <tr>
                                                <td><?= e($name) ?></td>
                                                <td class="small"><?= e(implode(', ', $view['typeSpellings'][$code] ?? [])) ?></td>
                                                <td><?= $current ? 'Ya' : 'Tidak (bulan lama sahaja; menunggu jawapan JKAKS)' ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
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
            <?php foreach ($view['flash'] as $fl): ?>
                toastr[<?= json_encode(in_array($fl['type'], ['success', 'error', 'warning', 'info'], true) ? $fl['type'] : 'info') ?>](<?= json_encode((string) $fl['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
