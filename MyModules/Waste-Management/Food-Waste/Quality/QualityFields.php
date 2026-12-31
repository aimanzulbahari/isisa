<?php
/**
 * The fields of a quality test, shared by New/New.php and Edit/Edit.php.
 * Change a field here and both forms change.
 *
 * Needs: $view (centres, outcomes, limits, maxMb, today, refNo, refHelp; report and reportUrl on
 *        the Sunting page) and $val (function: the value to show for a field).
 */
$fwQualityReport = $view['report'] ?? '';
?>
<!-- Bahagian 1: Sampel -->
<h3 class="small fw-semibold text-uppercase text-muted mb-3">Sampel</h3>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <label for="qualityRefNo" class="form-label">ID Rekod</label>
        <input type="text" class="form-control" id="qualityRefNo" value="<?= e($view['refNo']) ?>" readonly aria-describedby="qualityRefNoHelp">
        <div id="qualityRefNoHelp" class="form-text"><?= e($view['refHelp']) ?></div>
    </div>
    <div class="col-12 col-md-8">
        <label for="qualityCentre" class="form-label">Pusat Kompos</label>
        <select class="form-select" id="qualityCentre" name="pusat_kompos" required>
            <option value="">Pilih pusat kompos</option>
            <?php foreach ($view['centres'] as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $val('pusat_kompos') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Sila pilih pusat kompos.</div>
    </div>
    <div class="col-12 col-md-4">
        <label for="qualitySampleDate" class="form-label">Tarikh Sampel</label>
        <input type="date" class="form-control" id="qualitySampleDate" name="tarikh_sampel" value="<?= e($val('tarikh_sampel')) ?>" max="<?= e($view['today']) ?>" required aria-describedby="qualitySampleDateHelp">
        <div class="invalid-feedback">Sila pilih tarikh sampel (bukan tarikh akan datang).</div>
        <div id="qualitySampleDateHelp" class="form-text">Tarikh sampel kompos diambil.</div>
    </div>
    <div class="col-12 col-md-4">
        <label for="qualityResultDate" class="form-label">Tarikh Keputusan</label>
        <input type="date" class="form-control" id="qualityResultDate" name="tarikh_keputusan" value="<?= e($val('tarikh_keputusan', $view['today'])) ?>" max="<?= e($view['today']) ?>" required aria-describedby="qualityResultDateHelp">
        <div class="invalid-feedback">Sila pilih tarikh keputusan (bukan tarikh akan datang).</div>
        <div id="qualityResultDateHelp" class="form-text">Tarikh pada laporan makmal.</div>
    </div>
    <div class="col-12 col-md-4">
        <label for="qualityLab" class="form-label">Makmal</label>
        <input type="text" class="form-control" id="qualityLab" name="makmal" value="<?= e($val('makmal', 'SIRIM')) ?>" maxlength="150" required autocomplete="off">
        <div class="invalid-feedback">Sila nyatakan makmal yang membuat ujian.</div>
    </div>
</div>

<!-- Bahagian 2: Keputusan setiap ujian -->
<h3 class="small fw-semibold text-uppercase text-muted mb-1">Keputusan Ujian</h3>
<p class="form-text mt-0 mb-3">Isi nilai yang ada dalam laporan makmal sahaja. Biarkan kosong jika tidak diuji.</p>
<div class="row g-3 mb-4">
    <?php foreach (FwQualityData::RESULTS as $key => [$label, $unit, $min, $max]): $fwId = 'quality' . str_replace('_', '', ucwords($key, '_')); $fwLimit = $view['limits'][$key]; ?>
        <div class="col-12 col-sm-6 col-md-4">
            <label for="<?= e($fwId) ?>" class="form-label"><?= e($label) ?></label>
            <div class="input-group has-validation">
                <input type="number" class="form-control" id="<?= e($fwId) ?>" name="<?= e($key) ?>" value="<?= e($val($key)) ?>" min="<?= e($min) ?>" max="<?= e($max) ?>" step="0.01" inputmode="decimal" <?= $fwLimit !== '' ? 'aria-describedby="' . e($fwId) . 'Help"' : '' ?>>
                <?php if ($unit !== ''): ?><span class="input-group-text"><?= e($unit) ?></span><?php endif; ?>
                <div class="invalid-feedback">Masukkan nombor antara <?= e(FwQualityData::number((float) $min)) ?> dan <?= e(FwQualityData::number((float) $max)) ?><?= e($unit) ?>.</div>
            </div>
            <?php if ($fwLimit !== ''): ?>
                <div id="<?= e($fwId) ?>Help" class="form-text">Had MS 1517: <?= e(mb_strtolower($fwLimit)) ?>.</div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<!-- Bahagian 3: Lulus atau Gagal -->
<h3 class="small fw-semibold text-uppercase text-muted mb-3">Keputusan</h3>
<div class="mb-4">
    <div class="form-label" id="qualityOutcomeLabel">Keputusan Keseluruhan</div>
    <div class="isisa-choice-row" style="--cols: 2" role="radiogroup" aria-labelledby="qualityOutcomeLabel" aria-describedby="qualityOutcomeHelp">
        <?php foreach ($view['outcomes'] as $code => $label): ?>
            <label class="isisa-radio is-tile" for="qualityOutcome<?= e($code) ?>">
                <input type="radio" name="keputusan" id="qualityOutcome<?= e($code) ?>" value="<?= e($code) ?>" <?= $val('keputusan') === $code ? 'checked' : '' ?> required>
                <span class="isisa-radio-dot" aria-hidden="true"></span>
                <span class="isisa-check-label"><?= e($label) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
    <div class="invalid-feedback" data-group-feedback="keputusan">Sila pilih Lulus atau Gagal.</div>
    <div id="qualityOutcomeHelp" class="form-text">Ikut laporan makmal. Lulus tidak boleh dipilih jika kelembapan atau bahan organik di luar had MS 1517.</div>
</div>

<!-- Bahagian 4: Laporan makmal (PDF, pilihan) -->
<h3 class="small fw-semibold text-uppercase text-muted mb-3">Laporan Makmal (Pilihan)</h3>
<div class="mb-4">
    <?php if ($fwQualityReport !== ''): ?>
        <p class="small mb-2">Laporan sekarang: <a href="<?= e($view['reportUrl']) ?>" class="fw-semibold text-break" target="_blank" rel="noopener"><?= e($fwQualityReport) ?><span class="visually-hidden"> (tab baharu)</span></a></p>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="qualityReportRemove" name="buang_laporan" value="1">
            <label class="form-check-label" for="qualityReportRemove">Buang laporan ini</label>
        </div>
    <?php endif; ?>
    <label for="qualityReport" class="form-label"><?= $fwQualityReport !== '' ? 'Ganti dengan laporan baharu' : 'Laporan makmal' ?></label>
    <input type="file" class="form-control" id="qualityReport" name="laporan" accept="application/pdf,.pdf" aria-describedby="qualityReportHelp">
    <div id="qualityReportHelp" class="form-text">Fail PDF, paling besar <?= e($view['maxMb']) ?> MB.</div>
</div>
<?php unset($fwQualityReport, $fwId, $fwLimit); ?>
