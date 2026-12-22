<?php
/**
 * The fields of a composting record (URS C4), shared by New/New.php and Edit/Edit.php.
 * Change a field here and both forms change.
 *
 * Needs: $view (centres, machines, waiting, receiptHelp, inputKg, today, refNo, refHelp),
 *        $val (function: the value to show for a field) and $chosen (the ticked receipts).
 */
$tickSvg = '<svg viewBox="0 0 24 24"><path d="M5.5 12.5l4.2 4.2L18.5 8"/></svg>';
?>
<!-- Bahagian 1: Sisa masuk -->
<h4 class="small fw-semibold text-uppercase text-muted mb-3">Sisa Masuk</h4>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <label for="compostingRefNo" class="form-label">ID Rekod</label>
        <input type="text" class="form-control" id="compostingRefNo" value="<?= e($view['refNo']) ?>" readonly aria-describedby="compostingRefNoHelp">
        <div id="compostingRefNoHelp" class="form-text"><?= e($view['refHelp']) ?></div>
    </div>
    <div class="col-12 col-md-6">
        <label for="compostingCentre" class="form-label">Pusat Kompos</label>
        <select class="form-select" id="compostingCentre" name="pusat_kompos" required>
            <option value="">Pilih pusat kompos</option>
            <?php foreach ($view['centres'] as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $val('pusat_kompos') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Sila pilih pusat kompos.</div>
    </div>
    <div class="col-12 col-md-6">
        <label for="compostingMachine" class="form-label">Mesin</label>
        <!-- Semua mesin mengikut pusat; modules/fw-composting-form.js menapis mengikut pusat dipilih -->
        <select class="form-select" id="compostingMachine" name="mesin" required aria-describedby="compostingMachineHelp compostingMachineBusy">
            <option value="">Pilih mesin</option>
            <?php foreach ($view['machines'] as $centre => $codes): ?>
                <optgroup label="<?= e($view['centres'][$centre] ?? $centre) ?>">
                    <?php foreach ($codes as $code): ?>
                        <option value="<?= e($code) ?>" <?= $val('mesin') === $code ? 'selected' : '' ?>>Mesin <?= e($code) ?></option>
                    <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
        </select>
        <div id="compostingMachineHelp" class="form-text">Daripada senarai mesin di pusat ini.</div>
        <!-- Amaran sahaja: mesin masih berisi kelompok lain (diisi oleh fw-composting-form.js) -->
        <div id="compostingMachineBusy" class="small text-warning-emphasis" aria-live="polite"></div>
        <div class="invalid-feedback">Sila pilih mesin di pusat ini.</div>
    </div>
    <div class="col-12 col-md-6">
        <label for="compostingStart" class="form-label">Tarikh Mula</label>
        <input type="date" class="form-control" id="compostingStart" name="tarikh_mula" value="<?= e($val('tarikh_mula', $view['today'])) ?>" max="<?= e($view['today']) ?>" required aria-describedby="compostingStartHelp">
        <div class="invalid-feedback" id="compostingStartFeedback">Sila pilih tarikh (bukan tarikh akan datang).</div>
        <div id="compostingStartHelp" class="form-text">Tarikh sisa dimasukkan ke mesin.</div>
    </div>

    <div class="col-12">
        <div class="form-label" id="compostingReceiptLabel">Penerimaan yang Dimasukkan</div>
        <?php if ($view['waiting'] === []): ?>
            <p class="small text-muted mb-0">Tiada penerimaan yang menunggu untuk dimasukkan ke mesin.</p>
        <?php endif; ?>
        <!-- Satu kumpulan bagi setiap pusat; modules/fw-composting-form.js hanya memaparkan pusat yang dipilih -->
        <?php foreach ($view['waiting'] as $centre => $list): ?>
            <div class="mb-3" data-receipt-group="<?= e($centre) ?>">
                <div class="small fw-semibold mb-2" data-group-title><?= e($view['centres'][$centre] ?? $centre) ?></div>
                <div class="isisa-choice-row" style="--cols: 2" role="group" aria-labelledby="compostingReceiptLabel">
                    <?php foreach ($list as $r): ?>
                        <label class="isisa-check is-tile" for="receipt<?= e($r['reference_no']) ?>">
                            <input type="checkbox" name="penerimaan[]" id="receipt<?= e($r['reference_no']) ?>" value="<?= e($r['reference_no']) ?>" <?= in_array($r['reference_no'], $chosen, true) ? 'checked' : '' ?>>
                            <span class="isisa-check-box" aria-hidden="true"><?= $tickSvg ?></span>
                            <span class="isisa-check-label">
                                <span class="d-block fw-semibold"><?= e($r['reference_no']) ?> · <?= e(number_format($r['net_kg'], 2)) ?> kg bersih</span>
                                <span class="d-block small text-muted"><?= e(fwDate('d M Y', $r['date'])) ?> · <?= e($r['contractor_name']) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <p class="small text-muted mb-0 d-none" id="compostingNoReceipt">Tiada penerimaan menunggu di pusat ini. Rekod penerimaan dahulu.</p>
        <div class="invalid-feedback" id="compostingReceiptFeedback">Pilih sekurang-kurangnya satu penerimaan.</div>
        <div class="form-text"><?= e($view['receiptHelp']) ?></div>
    </div>

    <div class="col-12 col-md-6">
        <label for="compostingInput" class="form-label">Sisa Makanan Dimasukkan</label>
        <div class="input-group">
            <input type="text" class="form-control" id="compostingInput" value="<?= $view['inputKg'] > 0 ? e(number_format($view['inputKg'], 2, '.', '')) : '' ?>" readonly aria-describedby="compostingInputHelp">
            <span class="input-group-text">kg</span>
        </div>
        <div id="compostingInputHelp" class="form-text">Jumlah berat bersih penerimaan yang dipilih; tidak boleh diubah.</div>
    </div>
</div>

<!-- Bahagian 2: Kompos keluar -->
<h4 class="small fw-semibold text-uppercase text-muted mb-3">Kompos Keluar</h4>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <label for="compostingOutput" class="form-label">Berat Kompos Keluar (Pilihan)</label>
        <div class="input-group has-validation">
            <input type="number" class="form-control" id="compostingOutput" name="berat_keluar" value="<?= e($val('berat_keluar')) ?>" min="0" max="<?= FW_COMPOSTING_MAX_KG ?>" step="0.01" inputmode="decimal" placeholder="0.00" aria-describedby="compostingOutputHelp">
            <span class="input-group-text">kg</span>
            <div class="invalid-feedback">Tidak boleh melebihi sisa dimasukkan.</div>
        </div>
        <div id="compostingOutputHelp" class="form-text">Kosongkan jika masih dalam mesin (kira-kira 24 jam). Boleh direkod kemudian.</div>
    </div>
    <div class="col-12 col-md-6">
        <label for="compostingEnd" class="form-label">Tarikh Siap</label>
        <input type="date" class="form-control" id="compostingEnd" name="tarikh_siap" value="<?= e($val('tarikh_siap')) ?>" max="<?= e($view['today']) ?>" aria-describedby="compostingEndHelp">
        <div class="invalid-feedback" id="compostingEndFeedback">Sila pilih tarikh siap.</div>
        <div id="compostingEndHelp" class="form-text">Wajib jika berat kompos keluar diisi.</div>
    </div>
    <div class="col-12">
        <label for="compostingNote" class="form-label">Catatan (Pilihan)</label>
        <textarea class="form-control" id="compostingNote" name="catatan" rows="3" maxlength="1000" aria-describedby="compostingNoteHelp"><?= e($val('catatan')) ?></textarea>
        <div id="compostingNoteHelp" class="form-text">Contohnya sebab kadar hasil jauh daripada biasa, atau masalah mesin.</div>
    </div>
</div>
