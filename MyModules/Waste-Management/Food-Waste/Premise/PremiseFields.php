<?php
/**
 * The fields of a premise (URS C1), shared by New/New.php and Edit/Edit.php.
 * Change a field here and both forms change.
 *
 * Needs: $view (types, sections, contractors, centres, statuses, statusHelp, refNo, refHelp) and
 *        $val  (function: the value to show for a field).
 */
?>
<!-- Bahagian 1: Maklumat Premis -->
<h4 class="small fw-semibold text-uppercase text-muted mb-3">Maklumat Premis</h4>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <label for="premiseRefNo" class="form-label">ID Premis</label>
        <input type="text" class="form-control" id="premiseRefNo" value="<?= e($view['refNo']) ?>" readonly aria-describedby="premiseRefNoHelp">
        <div id="premiseRefNoHelp" class="form-text"><?= e($view['refHelp']) ?></div>
    </div>
    <div class="col-12 col-md-8">
        <label for="premiseName" class="form-label">Nama Premis</label>
        <input type="text" class="form-control" id="premiseName" name="nama_premis" value="<?= e($val('nama_premis')) ?>" placeholder="Contoh: Pasar Seksyen 6 · gerai sayur" maxlength="255" required>
        <div class="invalid-feedback">Sila masukkan nama premis.</div>
    </div>

    <div class="col-12">
        <div class="form-label" id="premiseTypeLabel">Jenis Premis</div>
        <!-- Radio kotak khas (custom-controls.css): menegak pada skrin kecil -->
        <div class="isisa-choice-row" style="--cols: 3" role="radiogroup" aria-labelledby="premiseTypeLabel">
            <?php foreach ($view['types'] as $code => $label): ?>
                <label class="isisa-radio is-tile" for="premiseType<?= e($code) ?>">
                    <input type="radio" name="jenis_premis" id="premiseType<?= e($code) ?>" value="<?= e($code) ?>" <?= $val('jenis_premis') === $code ? 'checked' : '' ?> required <?= $code === 'OTHERS' ? 'data-other-target="premiseTypeOtherWrap"' : '' ?>>
                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                    <span class="isisa-check-label"><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="invalid-feedback" data-group-feedback="jenis_premis">Sila pilih jenis premis.</div>
    </div>
    <!-- "Lain-lain": dipaparkan oleh modules/other-option.js -->
    <div class="col-12 col-md-8 d-none" id="premiseTypeOtherWrap">
        <label for="premiseTypeOther" class="form-label">Jenis Premis Lain (Sila Nyatakan)</label>
        <input type="text" class="form-control" id="premiseTypeOther" name="jenis_lain" value="<?= e($val('jenis_lain')) ?>" placeholder="Contoh: Dapur pusat katering" maxlength="150" required disabled>
        <div class="invalid-feedback">Sila nyatakan jenis premis.</div>
    </div>

    <div class="col-12 col-md-4">
        <label for="premiseSection" class="form-label">Seksyen</label>
        <select class="form-select" id="premiseSection" name="seksyen" required>
            <option value="">Pilih seksyen</option>
            <?php foreach ($view['sections'] as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $val('seksyen') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Sila pilih seksyen.</div>
    </div>
</div>

<!-- Bahagian 2: Kutipan dan Pusat Kompos -->
<h4 class="small fw-semibold text-uppercase text-muted mb-3">Kutipan dan Pusat Kompos</h4>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <label for="premiseContractor" class="form-label">Kontraktor Kutipan</label>
        <select class="form-select" id="premiseContractor" name="kontraktor" required>
            <option value="">Pilih kontraktor</option>
            <?php foreach ($view['contractors'] as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $val('kontraktor') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Sila pilih kontraktor kutipan.</div>
    </div>
    <div class="col-12 col-md-6">
        <label for="premiseCentre" class="form-label">Pusat Kompos</label>
        <select class="form-select" id="premiseCentre" name="pusat_kompos" required aria-describedby="premiseCentreHelp">
            <option value="">Pilih pusat kompos</option>
            <?php foreach ($view['centres'] as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $val('pusat_kompos') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div id="premiseCentreHelp" class="form-text">Pusat lalai bagi rekod kutipan premis ini.</div>
        <div class="invalid-feedback">Sila pilih pusat kompos.</div>
    </div>

    <div class="col-12">
        <div class="form-label" id="premiseStatusLabel">Status</div>
        <div class="isisa-choice-row" style="--cols: 3" role="radiogroup" aria-labelledby="premiseStatusLabel">
            <?php foreach ($view['statuses'] as $code => $label): ?>
                <label class="isisa-radio is-tile" for="premiseStatus<?= e($code) ?>">
                    <input type="radio" name="status" id="premiseStatus<?= e($code) ?>" value="<?= e($code) ?>" <?= $val('status', 'ACTIVE') === $code ? 'checked' : '' ?> required>
                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                    <span class="isisa-check-label"><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="form-text"><?= e($view['statusHelp']) ?></div>
    </div>
</div>
