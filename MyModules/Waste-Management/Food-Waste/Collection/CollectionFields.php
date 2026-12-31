<?php
/**
 * The fields of a Kutipan record (URS C2), shared by New/New.php and Edit/Edit.php.
 * Change a field here and both forms change.
 *
 * Needs: $view (premises, vehicles, centres, methods, today, refNo, refHelp),
 *        $val  (function: the value to show for a field) and
 *        $oldPremise (the chosen premise, or null).
 *        Optional: $view['again'] (after "Hantar dan Rekod Lagi": start at the premise).
 */
?>
<!-- Bahagian 1: Premis dan Berat -->
<h3 class="small fw-semibold text-uppercase text-muted mb-3">Premis dan Berat</h3>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <label for="collectionRefNo" class="form-label">ID Rekod</label>
        <input type="text" class="form-control" id="collectionRefNo" value="<?= e($view['refNo']) ?>" readonly aria-describedby="collectionRefNoHelp">
        <div id="collectionRefNoHelp" class="form-text"><?= e($view['refHelp']) ?></div>
    </div>
    <div class="col-12 col-md-8">
        <label for="collectionPremise" class="form-label">Premis</label>
        <select class="form-select" id="collectionPremise" name="premis" required <?= !empty($view['again']) ? 'autofocus' : '' ?>>
            <option value="">Pilih premis</option>
            <?php foreach ($view['premises'] as $ref => $p): ?>
                <option value="<?= e($ref) ?>" <?= $val('premis') === $ref ? 'selected' : '' ?>><?= e($p['name']) ?> · <?= e($p['section']) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Sila pilih premis.</div>
    </div>

    <div class="col-12 col-md-4">
        <label for="collectionWeight" class="form-label">Berat Sisa Makanan</label>
        <div class="input-group has-validation">
            <input type="number" class="form-control" id="collectionWeight" name="berat" value="<?= e($val('berat')) ?>" min="0.01" max="<?= FW_COLLECTION_MAX_KG ?>" step="0.01" inputmode="decimal" placeholder="0.00" required aria-describedby="collectionWeightHelp collectionWeightNote">
            <span class="input-group-text">kg</span>
            <div class="invalid-feedback">Sila masukkan berat antara 0.01 dan <?= number_format(FW_COLLECTION_MAX_KG) ?> kg.</div>
        </div>
        <div id="collectionWeightHelp" class="form-text">Berat bersih, tanpa tong.</div>
        <!-- Skrin kecil: panel Semakan Berat berada di bawah butang Hantar, jadi sebab amaran berat dipaparkan di sini juga (diisi oleh fw-collection-form.js) -->
        <div id="collectionWeightNote" class="small mt-1 d-lg-none" aria-live="polite"></div>
    </div>
    <div class="col-12 col-md-8">
        <div class="form-label" id="collectionMethodLabel">Cara Berat Diperoleh</div>
        <div class="isisa-choice-row" style="--cols: 2" role="radiogroup" aria-labelledby="collectionMethodLabel">
            <?php foreach ($view['methods'] as $code => $label): ?>
                <label class="isisa-radio is-tile" for="collectionMethod<?= e($code) ?>">
                    <input type="radio" name="cara_berat" id="collectionMethod<?= e($code) ?>" value="<?= e($code) ?>" <?= $val('cara_berat', 'WEIGHED') === $code ? 'checked' : '' ?> required>
                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                    <span class="isisa-check-label"><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Bahagian 2: Butiran Lain -->
<h3 class="small fw-semibold text-uppercase text-muted mb-3">Butiran Lain</h3>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <label for="collectionDate" class="form-label">Tarikh Kutipan</label>
        <input type="date" class="form-control" id="collectionDate" name="tarikh_kutipan" value="<?= e($val('tarikh_kutipan', $view['today'])) ?>" max="<?= e($view['today']) ?>" required>
        <div class="invalid-feedback">Sila pilih tarikh kutipan (bukan tarikh akan datang).</div>
        <?php $oldDate = ['id' => 'collectionDate', 'date' => $val('tarikh_kutipan', $view['today']), 'confirmed' => $val('tarikh_lama'), 'today' => $view['today'], 'was' => $view['dateWas'] ?? '']; require dirname(__DIR__) . '/Record/OldDateField.php'; ?>
    </div>
    <div class="col-12 col-md-8">
        <label for="collectionContractor" class="form-label">Kontraktor</label>
        <input type="text" class="form-control" id="collectionContractor" value="<?= e($oldPremise['contractor_name'] ?? '') ?>" placeholder="Ikut premis" readonly aria-describedby="collectionContractorHelp">
        <div id="collectionContractorHelp" class="form-text">Kontraktor premis ini.</div>
    </div>
    <!-- Kenderaan satu baris penuh: no. kenderaan, jenis dan muatan (kg) tidak terpotong -->
    <div class="col-12">
        <label for="collectionVehicle" class="form-label">Kenderaan</label>
        <select class="form-select" id="collectionVehicle" name="kenderaan" required>
            <option value="">Pilih kenderaan</option>
            <?php foreach ($view['vehicles'] as $no => $v): ?>
                <option value="<?= e($no) ?>" data-contractor="<?= e($v['contractor']) ?>" <?= $val('kenderaan') === $no ? 'selected' : '' ?>><?= e($no) ?> · <?= e($v['type']) ?> · <?= e(number_format($v['capacity_kg'])) ?> kg</option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Sila pilih kenderaan.</div>
    </div>

    <div class="col-12 col-md-8">
        <label for="collectionCentre" class="form-label">Dihantar ke Pusat Kompos</label>
        <select class="form-select" id="collectionCentre" name="pusat_kompos" required aria-describedby="collectionCentreHelp">
            <option value="">Pilih pusat kompos</option>
            <?php foreach ($view['centres'] as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $val('pusat_kompos') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Sila pilih pusat kompos.</div>
        <div id="collectionCentreHelp" class="form-text">Diisi daripada premis; boleh diubah.</div>
    </div>
    <div class="col-12 col-md-4">
        <label for="collectionBins" class="form-label">Bilangan Tong (Pilihan)</label>
        <input type="number" class="form-control" id="collectionBins" name="bilangan_tong" value="<?= e($val('bilangan_tong')) ?>" min="0" max="200" step="1" inputmode="numeric">
        <div class="invalid-feedback">Nombor bulat antara 0 dan 200.</div>
    </div>

    <div class="col-12">
        <label for="collectionNote" class="form-label">Catatan</label>
        <textarea class="form-control" id="collectionNote" name="catatan" rows="3" maxlength="1000" aria-describedby="collectionNoteHelp"><?= e($val('catatan')) ?></textarea>
        <div class="invalid-feedback">Berat luar biasa: nyatakan sebab, atau betulkan berat.</div>
        <div id="collectionNoteHelp" class="form-text">Wajib jika berat luar biasa bagi premis ini.</div>
    </div>
</div>
