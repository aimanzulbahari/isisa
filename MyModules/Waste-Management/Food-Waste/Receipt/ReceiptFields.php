<?php
/**
 * The fields of a Penerimaan record (URS C3), shared by New/New.php and Edit/Edit.php.
 * Change a field here and both forms change.
 *
 * Needs: $view (centres, contractors, staff, reasons, today, refNo, refHelp),
 *        $val  (function: the value to show for a field) and
 *        $reasons (the ticked reject reasons).
 *        Optional: $view['last'] (centre and staff filled in from the user's last receipt).
 */
$tickSvg = '<svg viewBox="0 0 24 24"><path d="M5.5 12.5l4.2 4.2L18.5 8"/></svg>';
?>
<!-- Bahagian 1: Penghantaran -->
<h3 class="small fw-semibold text-uppercase text-muted mb-3">Penghantaran</h3>
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <label for="receiptRefNo" class="form-label">ID Rekod</label>
        <input type="text" class="form-control" id="receiptRefNo" value="<?= e($view['refNo']) ?>" readonly aria-describedby="receiptRefNoHelp">
        <div id="receiptRefNoHelp" class="form-text"><?= e($view['refHelp']) ?></div>
    </div>
    <div class="col-12 col-md-8">
        <label for="receiptCentre" class="form-label">Pusat Kompos</label>
        <select class="form-select" id="receiptCentre" name="pusat_kompos" required>
            <option value="">Pilih pusat kompos</option>
            <?php foreach ($view['centres'] as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $val('pusat_kompos') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Sila pilih pusat kompos.</div>
    </div>
    <!-- Separuh lebar: nama kontraktor dan petugas tidak terpotong apabila tanda semakan dipaparkan -->
    <div class="col-12 col-md-6">
        <label for="receiptDate" class="form-label">Tarikh Diterima</label>
        <input type="date" class="form-control" id="receiptDate" name="tarikh_terima" value="<?= e($val('tarikh_terima', $view['today'])) ?>" max="<?= e($view['today']) ?>" required aria-describedby="receiptDateHelp">
        <div class="invalid-feedback">Sila pilih tarikh (bukan tarikh akan datang).</div>
        <div id="receiptDateHelp" class="form-text">Tarikh sahaja; masa tidak direkod.</div>
        <?php $oldDate = ['id' => 'receiptDate', 'date' => $val('tarikh_terima', $view['today']), 'confirmed' => $val('tarikh_lama'), 'today' => $view['today'], 'was' => $view['dateWas'] ?? '']; require dirname(__DIR__) . '/Record/OldDateField.php'; ?>
    </div>
    <div class="col-12 col-md-6">
        <label for="receiptContractor" class="form-label">Kontraktor Penghantar</label>
        <select class="form-select" id="receiptContractor" name="kontraktor" required aria-describedby="receiptContractorHelp">
            <option value="">Pilih kontraktor</option>
            <?php foreach ($view['contractors'] as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $val('kontraktor') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback" id="receiptContractorFeedback">Sila pilih kontraktor.</div>
        <div id="receiptContractorHelp" class="form-text">Satu pusat boleh menerima daripada lebih satu kontraktor.</div>
    </div>
    <div class="col-12 col-md-6">
        <label for="receiptStaff" class="form-label">Diterima Oleh</label>
        <select class="form-select" id="receiptStaff" name="diterima_oleh" required aria-describedby="receiptStaffHelp" <?php if (!empty($view['last'])): ?>data-last-centre="<?= e($view['last']['pusat_kompos']) ?>" data-last-staff="<?= e($view['last']['diterima_oleh']) ?>"<?php endif; ?>>
            <option value="">Pilih petugas</option>
            <?php foreach ($view['staff'] as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $val('diterima_oleh') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="invalid-feedback">Sila pilih petugas.</div>
        <div id="receiptStaffHelp" class="form-text"><?= !empty($view['last']) ? 'Pusat dan petugas diisi daripada rekod terakhir anda; boleh diubah.' : 'Senarai petugas lapangan diurus oleh pentadbir.' ?></div>
    </div>
</div>

<!-- Bahagian 2: Berat -->
<h3 class="small fw-semibold text-uppercase text-muted mb-3">Berat</h3>
<div class="row g-3 mb-4">
    <div class="col-12">
        <label for="receiptTicket" class="form-label">No. Tiket Timbang (Pilihan)</label>
        <input type="text" class="form-control" id="receiptTicket" name="no_tiket" value="<?= e($val('no_tiket')) ?>" maxlength="50" placeholder="Contoh: TT-261116-0101" aria-describedby="receiptTicketHelp">
        <div class="invalid-feedback" id="receiptTicketFeedback">No. tiket timbang ini sudah digunakan.</div>
        <div id="receiptTicketHelp" class="form-text">Daripada slip timbang di pusat. Tiket yang sudah digunakan di pusat ini ditolak.</div>
    </div>

    <div class="col-12 col-md-6">
        <label for="receiptReceived" class="form-label">Berat Diterima</label>
        <div class="input-group has-validation">
            <input type="number" class="form-control" id="receiptReceived" name="berat_terima" value="<?= e($val('berat_terima')) ?>" min="0.01" max="<?= FW_RECEIPT_MAX_KG ?>" step="0.01" inputmode="decimal" placeholder="0.00" required aria-describedby="receiptReceivedHelp">
            <span class="input-group-text">kg</span>
            <div class="invalid-feedback">Sila masukkan berat diterima antara 0.01 dan <?= number_format(FW_RECEIPT_MAX_KG) ?> kg.</div>
        </div>
        <div id="receiptReceivedHelp" class="form-text">Ditimbang di pusat.</div>
    </div>
    <div class="col-12 col-md-6">
        <label for="receiptRejected" class="form-label">Berat Ditolak (Pilihan)</label>
        <div class="input-group has-validation">
            <input type="number" class="form-control" id="receiptRejected" name="berat_tolak" value="<?= e($val('berat_tolak')) ?>" min="0" max="<?= FW_RECEIPT_MAX_KG ?>" step="0.01" inputmode="decimal" placeholder="0.00">
            <span class="input-group-text">kg</span>
            <div class="invalid-feedback">Tidak boleh melebihi berat diterima.</div>
        </div>
    </div>

    <div class="col-12">
        <div class="form-label" id="receiptReasonLabel">Sebab Ditolak</div>
        <div class="isisa-choice-row" style="--cols: 3" role="group" aria-labelledby="receiptReasonLabel">
            <?php foreach ($view['reasons'] as $code => $label): ?>
                <label class="isisa-check is-tile" for="receiptReason<?= e($code) ?>">
                    <input type="checkbox" name="sebab[]" id="receiptReason<?= e($code) ?>" value="<?= e($code) ?>" <?= in_array($code, $reasons, true) ? 'checked' : '' ?> <?= $code === 'OTHERS' ? 'data-other-target="receiptReasonOtherWrap"' : '' ?>>
                    <span class="isisa-check-box" aria-hidden="true"><?= $tickSvg ?></span>
                    <span class="isisa-check-label"><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="invalid-feedback" id="receiptReasonFeedback">Pilih sekurang-kurangnya satu sebab ditolak.</div>
        <div class="form-text">Wajib jika ada berat ditolak. Boleh pilih lebih daripada satu.</div>
    </div>
    <!-- "Lain-lain": dipaparkan oleh modules/other-option.js -->
    <div class="col-12 d-none" id="receiptReasonOtherWrap">
        <label for="receiptReasonOther" class="form-label">Sebab Lain (Sila Nyatakan)</label>
        <input type="text" class="form-control" id="receiptReasonOther" name="sebab_lain" value="<?= e($val('sebab_lain')) ?>" maxlength="255" required disabled>
        <div class="invalid-feedback">Sila nyatakan sebab lain.</div>
    </div>

    <div class="col-12">
        <label for="receiptExplanation" class="form-label">Penjelasan Perbezaan</label>
        <textarea class="form-control" id="receiptExplanation" name="penjelasan" rows="3" maxlength="1000" aria-describedby="receiptExplanationHelp"><?= e($val('penjelasan')) ?></textarea>
        <div class="invalid-feedback">Penjelasan wajib bagi perbezaan ini.</div>
        <div id="receiptExplanationHelp" class="form-text">Wajib jika berat diterima berbeza lebih daripada <?= FwReceiptData::diffPct($view['dateWas'] ?? '') ?>% daripada kutipan kontraktor ini, atau tiada kutipan untuk dipadankan.</div>
    </div>
</div>
