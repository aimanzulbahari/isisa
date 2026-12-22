<?php

declare(strict_types=1);

require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/FormController.php';
$view = handleOpkReportForm();
$r = $view['report'];
$err = $view['errors'];
$cancelUrl = $view['id'] ? routeUrl('waste-contractor-report-view', ['id' => $view['id']]) : routeUrl('waste-contractor-report');

$pageTitle   = $view['id'] ? 'Kemas Kini Laporan' : 'Laporan Baharu';
$pageHeading = $view['id'] ? 'Kemas Kini Laporan ' . ($r['no_rujukan'] ?? '') : 'Laporan Operasi Baharu';
$pageIntro   = 'Satu baris bagi setiap perjalanan (trip) kenderaan. Berat diterima diisi mengikut tiket timbang fasiliti untuk perbandingan.';
require dirname(__DIR__, 2) . '/Shared/LayoutTop.php';
?>

<?php if ($err): ?>
    <div class="alert alert-danger d-flex gap-2 animate-in" role="alert">
        <i class="bi bi-exclamation-triangle-fill alert-icon" aria-hidden="true"></i>
        <div><b>Laporan belum lengkap.</b> Sila semak medan bertanda merah. Fail yang dipilih perlu dipilih semula.
            <?= isset($err['umum']) ? '<br>' . e($err['umum']) : '' ?></div>
    </div>
<?php endif; ?>
<?php if (($r['status'] ?? '') === 'Perlu Pembetulan'): ?>
    <div class="alert alert-warning d-flex gap-2 animate-in" role="alert">
        <i class="bi bi-arrow-return-left alert-icon" aria-hidden="true"></i>
        <div>Laporan ini dipulangkan untuk pembetulan<?= !empty($r['ulasan_semakan']) ? ': <b>' . e($r['ulasan_semakan']) . '</b>' : '.' ?></div>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="form-isisa" id="opkReportForm" novalidate
      action="<?= e(routeUrl('waste-contractor-report-form', $view['id'] ? ['id' => $view['id']] : [])) ?>"
      data-ken="<?= e(json_encode($view['jsVehicles'])) ?>" data-lal="<?= e(json_encode($view['jsRoutes'])) ?>"
      data-tempoh="<?= e(json_encode(OPK_TEMPOH_HANTAR)) ?>" data-toleransi="<?= e(OPK_TOLERANSI_BERAT) ?>">
    <?= csrfField() ?>

    <section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-1">
        <h2 class="h6 fw-semibold mb-3">A. Maklumat Laporan</h2>
        <div class="isisa-choice-group d-flex flex-wrap gap-2 mb-1" role="radiogroup" aria-label="Jenis laporan">
            <?php foreach (OPK_JENIS_LAPORAN as $j): ?>
                <input type="radio" class="btn-check" name="jenis_laporan" id="jenis<?= e($j) ?>" value="<?= e($j) ?>" <?= $r['jenis_laporan'] === $j ? 'checked' : '' ?>>
                <label class="btn toolbar-ctl-outline" for="jenis<?= e($j) ?>"><?= e($j) ?></label>
            <?php endforeach; ?>
        </div>
        <?= opkFieldError($err, 'jenis_laporan') ?>
        <div class="row g-3 mt-1">
            <div class="col-12 col-lg-6">
                <label for="selKtr" class="form-label fw-medium small">Operator / Kontraktor <span class="text-danger">*</span></label>
                <select name="kontraktor_id" id="selKtr" class="form-select<?= isset($err['kontraktor_id']) ? ' is-invalid' : '' ?>" <?= $view['own'] ? 'disabled' : '' ?>>
                    <?= opkOptions($view['contractors'], $r['kontraktor_id'], fn ($k) => $k['kod_kontraktor'] . ' - ' . $k['nama_kontraktor'], $view['own'] ? '' : '-- Pilih --') ?>
                </select>
                <?= opkFieldError($err, 'kontraktor_id') ?>
            </div>
            <div class="col-6 col-lg-3">
                <label for="tMula" class="form-label fw-medium small">Tempoh Mula <span class="text-danger">*</span></label>
                <input type="date" name="tempoh_mula" id="tMula" class="form-control<?= isset($err['tempoh']) ? ' is-invalid' : '' ?>" value="<?= e($r['tempoh_mula']) ?>" max="<?= e(date('Y-m-d')) ?>">
            </div>
            <div class="col-6 col-lg-3">
                <label for="tTamat" class="form-label fw-medium small">Tempoh Tamat <span class="text-danger">*</span></label>
                <input type="date" name="tempoh_tamat" id="tTamat" class="form-control<?= isset($err['tempoh']) ? ' is-invalid' : '' ?>" value="<?= e($r['tempoh_tamat']) ?>" max="<?= e(date('Y-m-d')) ?>">
                <div class="form-text" id="hintAkhir"></div>
            </div>
            <div class="col-12"><?= opkFieldError($err, 'tempoh') ?></div>
        </div>
    </section>

    <section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-2">
        <h2 class="h6 fw-semibold mb-1">B. Maklumat Kutipan, Kenderaan &amp; Laluan</h2>
        <p class="small text-muted mb-3">Pilih laluan untuk mengisi lokasi dan jenis sisa secara automatik. Trip baharu menyalin tarikh, kenderaan dan laluan trip sebelumnya.</p>
        <?= opkFieldError($err, 'trip') ?>
        <div id="senaraiTrip">
            <?php foreach ($view['trips'] as $n => $t): ?>
                <div class="opk-trip-card">
                    <div class="opk-trip-head">
                        <b>Trip <span class="trip-no"><?= $n + 1 ?></span></b>
                        <span class="trip-sum small text-muted"></span>
                        <button type="button" class="btn-action buang-trip ms-auto" title="Buang trip" aria-label="Buang trip"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                    </div>
                    <?= opkFieldError($err, 'trip' . ($n + 1)) ?>
                    <div class="opk-trip-grid">
                        <label class="small">Tarikh *<input type="date" name="t_tarikh[]" class="form-control form-control-sm" value="<?= e($t['tarikh']) ?>"></label>
                        <label class="small">Masa mula<input type="time" name="t_masa_mula[]" class="form-control form-control-sm" value="<?= e($t['masa_mula']) ?>"></label>
                        <label class="small">Masa tamat<input type="time" name="t_masa_tamat[]" class="form-control form-control-sm" value="<?= e($t['masa_tamat']) ?>"></label>
                        <label class="small">No. kenderaan *<select name="t_kenderaan_id[]" class="form-select form-select-sm selKen"><?= opkOptions($view['vehicles'], $t['kenderaan_id'], fn ($v) => $v['no_plat'] . ' (' . $v['jenis'] . ', ' . opkKg($v['kapasiti_kg']) . ' kg)') ?></select></label>
                        <label class="small">Laluan<select name="t_laluan_id[]" class="form-select form-select-sm selLal"><?= opkOptions($view['routes'], $t['laluan_id'], fn ($l) => $l['kod_laluan'] . ' - ' . $l['nama_laluan'], '-- Tiada / khas --') ?></select></label>
                        <label class="small">Lokasi (seksyen)<select name="t_seksyen_id[]" class="form-select form-select-sm selSek"><?= opkOptions($view['sections'], $t['seksyen_id'], fn ($s) => $s['nama_kawasan']) ?></select></label>
                        <label class="small">Jenis sisa *<select name="t_jenis_sisa[]" class="form-select form-select-sm selJenis"><?= opkTextOptions(OPK_JENIS_SISA, $t['jenis_sisa']) ?></select></label>
                        <label class="small">Berat kutipan (kg) *<input type="number" name="t_berat_kutipan_kg[]" class="form-control form-control-sm wKutip" value="<?= e($t['berat_kutipan_kg']) ?>" min="1" step="any"></label>
                        <label class="small">Fasiliti penerima<select name="t_fasiliti_id[]" class="form-select form-select-sm selFas"><?= opkOptions($view['facilities'], $t['fasiliti_id'], fn ($x) => $x['nama_fasiliti']) ?></select></label>
                        <label class="small">No. tiket timbang<input type="text" name="t_no_tiket_timbang[]" class="form-control form-control-sm" value="<?= e($t['no_tiket_timbang']) ?>" maxlength="40"></label>
                        <label class="small">Berat diterima fasiliti (kg)<input type="number" name="t_berat_diterima_kg[]" class="form-control form-control-sm wTerima" value="<?= e($t['berat_diterima_kg']) ?>" min="0" step="any"></label>
                        <label class="small">Odometer mula (km)<input type="number" name="t_odometer_mula[]" class="form-control form-control-sm" value="<?= e($t['odometer_mula']) ?>" min="0"></label>
                        <label class="small">Odometer tamat (km)<input type="number" name="t_odometer_tamat[]" class="form-control form-control-sm" value="<?= e($t['odometer_tamat']) ?>" min="0"></label>
                        <label class="small opk-span2">Catatan<input type="text" name="t_catatan[]" class="form-control form-control-sm" value="<?= e($t['catatan']) ?>" maxlength="255"></label>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
            <button type="button" class="btn toolbar-ctl-outline" id="tambahTrip"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah trip</button>
            <span class="small">Jumlah kutipan: <b id="jumKutip" class="tabular-nums">0</b> kg · Diterima fasiliti: <b id="jumTerima" class="tabular-nums">0</b> kg · Beza: <b id="jumBeza" class="tabular-nums">-</b></span>
        </div>
    </section>

    <section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-3">
        <h2 class="h6 fw-semibold mb-1">C. Bukti &amp; Dokumen</h2>
        <p class="small text-muted mb-3">JPG, PNG atau PDF, maksimum <?= e(OPK_SAIZ_FAIL_MAKS / 1048576) ?> MB setiap fail. Laporan dikira <b>lengkap</b> jika ada sekurang-kurangnya satu tiket timbang dan satu bukti bergambar.</p>
        <div class="row g-3">
            <?php foreach (OPK_JENIS_DOKUMEN as $field => $label): ?>
                <div class="col-12 col-md-4">
                    <label class="opk-upload-box w-100">
                        <span class="fw-semibold small d-block mb-1"><?= e($label) ?></span>
                        <input type="file" name="dok_<?= e($field) ?>[]" multiple class="form-control form-control-sm" accept="<?= $field === 'bukti' ? 'image/jpeg,image/png' : '.jpg,.jpeg,.png,.pdf' ?>">
                        <span class="small text-muted file-list d-block mt-1">Tiada fail dipilih</span>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($view['docs']): ?>
            <h3 class="small fw-semibold mt-4 mb-2">Dokumen sedia ada</h3>
            <ul class="list-unstyled mb-0 opk-doc-list">
                <?php foreach ($view['docs'] as $d): ?>
                    <li class="d-flex flex-wrap align-items-center gap-2 py-1">
                        <a href="<?= e(routeUrl('waste-contractor-report-document', ['id' => $d['dokumen_id']])) ?>" target="_blank" rel="noopener"><?= e($d['nama_asal']) ?></a>
                        <span class="badge-status badge-status-neutral"><?= e($d['jenis']) ?></span>
                        <label class="form-check-label small"><input type="checkbox" class="form-check-input me-1" name="padam_dok[]" value="<?= (int) $d['dokumen_id'] ?>"> padam</label>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <div class="mt-4">
            <label for="ringkasan" class="form-label fw-medium small">Ringkasan / Catatan Laporan</label>
            <textarea name="ringkasan" id="ringkasan" rows="2" maxlength="2000" class="form-control"><?= e($r['ringkasan']) ?></textarea>
        </div>
        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
            <a class="btn toolbar-ctl-outline" href="<?= e($cancelUrl) ?>">Batal</a>
            <button class="btn btn-soft" name="draf" value="1"><i class="bi bi-save" aria-hidden="true"></i> Simpan Draf</button>
            <button class="btn btn-primary" name="hantar" value="1"><i class="bi bi-send" aria-hidden="true"></i> Hantar Laporan</button>
        </div>
    </section>
</form>

<?php require dirname(__DIR__, 2) . '/Shared/LayoutBottom.php'; ?>
