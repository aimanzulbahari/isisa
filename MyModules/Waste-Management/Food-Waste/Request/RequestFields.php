<?php
/**
 * The fields of a compost request (URS C6), shared by New/New.php and Edit/Edit.php.
 * Change a field here and both forms change.
 *
 * Needs: $view (types, applicants, minDate, refNo, refHelp) and
 *        $val  (function: the value to show for a field).
 */
$type  = $val('jenis_pemohon', 'COMMUNITY_GARDEN');
$type  = array_key_exists($type, $view['types']) ? $type : 'COMMUNITY_GARDEN';
$other = $type === 'OTHERS';
?>
<!-- Bahagian 1: Pemohon -->
<h4 class="small fw-semibold text-uppercase text-muted mb-3">Pemohon</h4>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <label for="requestRefNo" class="form-label">ID Permohonan</label>
        <input type="text" class="form-control" id="requestRefNo" value="<?= e($view['refNo']) ?>" readonly aria-describedby="requestRefNoHelp">
        <div id="requestRefNoHelp" class="form-text"><?= e($view['refHelp']) ?></div>
    </div>
    <div class="col-12 col-md-8">
        <label for="requestName" class="form-label">Nama Pemohon</label>
        <input type="text" class="form-control" id="requestName" name="nama_pemohon" value="<?= e($val('nama_pemohon')) ?>" list="requestNameList" maxlength="255" autocomplete="off" required aria-describedby="requestNameHelp">
        <datalist id="requestNameList">
            <?php foreach ($view['applicants'] as $name): ?>
                <option value="<?= e($name) ?>"></option>
            <?php endforeach; ?>
        </datalist>
        <div class="invalid-feedback">Sila isi nama pemohon.</div>
        <div id="requestNameHelp" class="form-text">Contoh: Kebun komuniti Seksyen 8. Pilih daripada senarai jika pemohon pernah memohon.</div>
    </div>

    <div class="col-12">
        <div class="form-label" id="requestTypeLabel">Jenis Pemohon</div>
        <div class="isisa-choice-row" style="--cols: 4" role="radiogroup" aria-labelledby="requestTypeLabel">
            <?php foreach ($view['types'] as $code => $label): ?>
                <label class="isisa-radio is-tile" for="requestType<?= e($code) ?>">
                    <input type="radio" name="jenis_pemohon" id="requestType<?= e($code) ?>" value="<?= e($code) ?>" <?= $type === $code ? 'checked' : '' ?> required>
                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                    <span class="isisa-check-label"><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="invalid-feedback" data-group-feedback="jenis_pemohon">Sila pilih jenis pemohon.</div>
    </div>

    <!-- Lain-lain sahaja (modules/fw-request-form.js memaparkan dan menyembunyikannya) -->
    <div class="col-12" data-show-for="OTHERS" <?= $other ? '' : 'hidden' ?>>
        <label for="requestTypeOther" class="form-label">Nyatakan Jenis Pemohon</label>
        <input type="text" class="form-control" id="requestTypeOther" name="jenis_lain" value="<?= e($val('jenis_lain')) ?>" maxlength="150" autocomplete="off" required <?= $other ? '' : 'disabled' ?>>
        <div class="invalid-feedback">Nyatakan jenis pemohon.</div>
    </div>
</div>

<!-- Bahagian 2: Permohonan -->
<h4 class="small fw-semibold text-uppercase text-muted mb-3">Permohonan</h4>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <label for="requestQuantity" class="form-label">Kuantiti Dimohon</label>
        <div class="input-group has-validation">
            <input type="number" class="form-control" id="requestQuantity" name="kuantiti" value="<?= e($val('kuantiti')) ?>" min="0.01" max="<?= FW_REQUEST_MAX_KG ?>" step="0.01" inputmode="decimal" placeholder="0.00" required aria-describedby="requestQuantityHelp">
            <span class="input-group-text">kg</span>
            <div class="invalid-feedback">Sila masukkan kuantiti antara 0.01 dan <?= number_format(FW_REQUEST_MAX_KG) ?> kg.</div>
        </div>
        <div id="requestQuantityHelp" class="form-text">Berat sebenar yang diagih ditetapkan semasa permohonan ditanda Selesai.</div>
    </div>
    <div class="col-12 col-md-6">
        <label for="requestNeeded" class="form-label">Tarikh Diperlukan</label>
        <input type="date" class="form-control" id="requestNeeded" name="tarikh_diperlukan" value="<?= e($val('tarikh_diperlukan')) ?>" min="<?= e($view['minDate']) ?>" required>
        <div class="invalid-feedback">Sila pilih tarikh diperlukan (bukan tarikh yang sudah lepas).</div>
    </div>
    <div class="col-12">
        <label for="requestMemo" class="form-label">Memo / Surat (Pilihan)</label>
        <input type="text" class="form-control" id="requestMemo" name="memo" value="<?= e($val('memo')) ?>" maxlength="255" autocomplete="off" aria-describedby="requestMemoHelp">
        <div id="requestMemoHelp" class="form-text">Rujukan atau tajuk memo / surat, jika ada. Muat naik fail PDF akan ditambah apabila pangkalan data siap.</div>
    </div>
    <div class="col-12">
        <label for="requestNote" class="form-label">Catatan (Pilihan)</label>
        <textarea class="form-control" id="requestNote" name="catatan" rows="2" maxlength="1000" aria-describedby="requestNoteHelp"><?= e($val('catatan')) ?></textarea>
        <div id="requestNoteHelp" class="form-text">Contoh: tujuan, nombor telefon wakil, lokasi serahan.</div>
    </div>
</div>
