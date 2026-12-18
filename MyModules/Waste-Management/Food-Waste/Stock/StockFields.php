<?php
/**
 * The fields of a stock movement (URS C5), shared by New/New.php and Edit/Edit.php.
 * Change a field here and both forms change.
 *
 * Needs: $view (centres, types, directions, recipients, notes, today, refNo, refHelp) and
 *        $val  (function: the value to show for a field).
 */
$type = $val('jenis', 'FREE_DISTRIBUTION');
$type = array_key_exists($type, $view['types']) ? $type : 'FREE_DISTRIBUTION';
$note = $view['notes'][$type];

// Which parts of the form apply to the chosen type (modules/fw-stock-form.js keeps this in step)
$shows = static fn(string $types): bool => in_array($type, explode(' ', $types), true);
$part  = static fn(string $types): string => 'data-show-for="' . e($types) . '"' . ($shows($types) ? '' : ' hidden');
$off   = static fn(string $types): string => $shows($types) ? '' : 'disabled';
?>
<!-- Bahagian 1: Pergerakan -->
<h4 class="small fw-semibold text-uppercase text-muted mb-3">Pergerakan</h4>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <label for="stockRefNo" class="form-label">ID Rekod</label>
        <input type="text" class="form-control" id="stockRefNo" value="<?= e($view['refNo']) ?>" readonly aria-describedby="stockRefNoHelp">
        <div id="stockRefNoHelp" class="form-text"><?= e($view['refHelp']) ?></div>
    </div>
    <div class="col-12 col-md-8">
        <label for="stockCentre" class="form-label">Pusat Kompos</label>
        <select class="form-select" id="stockCentre" name="pusat_kompos" required>
            <option value="">Pilih pusat kompos</option>
            <?php foreach ($view['centres'] as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $val('pusat_kompos') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Sila pilih pusat kompos.</div>
    </div>

    <div class="col-12">
        <div class="form-label" id="stockTypeLabel">Jenis Pergerakan</div>
        <div class="isisa-choice-row" style="--cols: 4" role="radiogroup" aria-labelledby="stockTypeLabel">
            <?php foreach ($view['types'] as $code => $label): ?>
                <label class="isisa-radio is-tile" for="stockType<?= e($code) ?>">
                    <input type="radio" name="jenis" id="stockType<?= e($code) ?>" value="<?= e($code) ?>" <?= $type === $code ? 'checked' : '' ?> required>
                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                    <span class="isisa-check-label"><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="invalid-feedback" data-group-feedback="jenis">Sila pilih jenis pergerakan.</div>
        <div class="form-text">Pelarasan stok hanya untuk membetulkan baki apabila stok sebenar berbeza, contohnya kompos tumpah, rosak atau susut.</div>
    </div>

    <!-- Pelarasan sahaja -->
    <div class="col-12" <?= $part('ADJUSTMENT') ?>>
        <div class="form-label" id="stockDirectionLabel">Arah Pelarasan</div>
        <div class="isisa-choice-row" style="--cols: 2" role="radiogroup" aria-labelledby="stockDirectionLabel">
            <?php foreach ($view['directions'] as $code => $label): ?>
                <label class="isisa-radio is-tile" for="stockDirection<?= e($code) ?>">
                    <input type="radio" name="arah" id="stockDirection<?= e($code) ?>" value="<?= e($code) ?>" <?= $val('arah', 'OUT') === $code ? 'checked' : '' ?> required <?= $off('ADJUSTMENT') ?>>
                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                    <span class="isisa-check-label"><?= e($label) ?> <span class="text-muted">(stok <?= $code === 'IN' ? 'ditambah' : 'dikurangkan' ?>)</span></span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="invalid-feedback" data-group-feedback="arah">Sila pilih arah pelarasan.</div>
    </div>

    <div class="col-12 col-md-6">
        <label for="stockWeight" class="form-label">Berat</label>
        <div class="input-group has-validation">
            <input type="number" class="form-control" id="stockWeight" name="berat" value="<?= e($val('berat')) ?>" min="0.01" max="<?= FW_STOCK_MAX_KG ?>" step="0.01" inputmode="decimal" placeholder="0.00" required aria-describedby="stockWeightHelp">
            <span class="input-group-text">kg</span>
            <div class="invalid-feedback" id="stockWeightFeedback">Sila masukkan berat antara 0.01 dan <?= number_format(FW_STOCK_MAX_KG) ?> kg.</div>
        </div>
        <div id="stockWeightHelp" class="form-text">Tidak boleh melebihi baki stok pusat.</div>
    </div>
    <div class="col-12 col-md-6">
        <label for="stockDate" class="form-label">Tarikh</label>
        <input type="date" class="form-control" id="stockDate" name="tarikh" value="<?= e($val('tarikh', $view['today'])) ?>" max="<?= e($view['today']) ?>" required>
        <div class="invalid-feedback">Sila pilih tarikh (bukan tarikh akan datang).</div>
    </div>
</div>

<!-- Bahagian 2: Penerima (bukan bagi pelarasan) -->
<div <?= $part('SALE FREE_DISTRIBUTION INTERNAL_USE') ?>>
    <h4 class="small fw-semibold text-uppercase text-muted mb-3">Penerima</h4>
    <div class="row g-3 mb-4">
        <div class="col-12">
            <label for="stockRecipient" class="form-label">Nama / Syarikat Penerima</label>
            <input type="text" class="form-control" id="stockRecipient" name="penerima" value="<?= e($val('penerima')) ?>" list="stockRecipientList" maxlength="255" autocomplete="off" required aria-describedby="stockRecipientHelp" <?= $off('SALE FREE_DISTRIBUTION INTERNAL_USE') ?>>
            <datalist id="stockRecipientList">
                <?php foreach ($view['recipients'] as $name): ?>
                    <option value="<?= e($name) ?>"></option>
                <?php endforeach; ?>
            </datalist>
            <div class="invalid-feedback">Sila isi nama penerima.</div>
            <div id="stockRecipientHelp" class="form-text">Pilih daripada senarai atau taip nama baharu. Contoh: kebun komuniti, MPP, pembeli.</div>
        </div>
        <!-- Jualan sahaja -->
        <div class="col-12 col-md-6" <?= $part('SALE') ?>>
            <label for="stockValue" class="form-label">Nilai Jualan</label>
            <div class="input-group has-validation">
                <span class="input-group-text">RM</span>
                <input type="number" class="form-control" id="stockValue" name="nilai_jualan" value="<?= e($val('nilai_jualan')) ?>" min="0.01" max="<?= FW_STOCK_MAX_RM ?>" step="0.01" inputmode="decimal" placeholder="0.00" required <?= $off('SALE') ?>>
                <div class="invalid-feedback">Sila masukkan nilai jualan.</div>
            </div>
        </div>
        <div class="col-12 col-md-6" <?= $part('SALE') ?>>
            <label for="stockReceipt" class="form-label">No. Resit (Pilihan)</label>
            <input type="text" class="form-control" id="stockReceipt" name="no_resit" value="<?= e($val('no_resit')) ?>" maxlength="50" autocomplete="off" aria-describedby="stockReceiptHelp" <?= $off('SALE') ?>>
            <div id="stockReceiptHelp" class="form-text">Jika kosong, jualan ini disenaraikan dalam Maklum Balas Tindakan.</div>
            <div id="stockReceiptSame" class="small text-warning-emphasis" aria-live="polite"></div>
        </div>
    </div>
</div>

<!-- Bahagian 3: Nota acara / sebab pelarasan -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <label for="stockNote" class="form-label" id="stockNoteLabel"><?= e($note['label']) ?></label>
        <textarea class="form-control" id="stockNote" name="nota" rows="2" maxlength="255" aria-describedby="stockNoteHelp" <?= $note['required'] ? 'required' : '' ?>><?= e($val('nota')) ?></textarea>
        <div class="invalid-feedback" id="stockNoteFeedback"><?= e($note['error']) ?></div>
        <div id="stockNoteHelp" class="form-text"><?= e($note['help']) ?></div>
    </div>
</div>
