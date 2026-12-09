<?php
/** Bottom of every Sunting form: the required note and the buttons. Needs: $view from fwEditView() or fwRecordEditView(). */
?>
<input type="hidden" name="versi" value="<?= e($view['version']) ?>">

<h4 class="small fw-semibold text-uppercase text-muted mb-3">Nota Pembetulan</h4>
<div class="mb-4">
    <label for="editNote" class="form-label">Apa yang diubah, dan mengapa?</label>
    <textarea class="form-control" id="editNote" name="nota_pembetulan" rows="3" maxlength="<?= FW_REVIEW_NOTE_MAX ?>" required aria-describedby="editNoteHelp"><?= e($view['note']) ?></textarea>
    <div class="invalid-feedback">Sila nyatakan apa yang diubah dan sebabnya.</div>
    <div id="editNoteHelp" class="form-text"><?= e($view['noteHelp']) ?></div>
</div>

<div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
    <a href="<?= e($view['backUrl']) ?>" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto"><i class="bi bi-x-lg" aria-hidden="true"></i><span>Batal</span></a>
    <!-- Pautan, bukan type="reset": selepas simpan ditolak, reset hanya memulangkan nilai yang ditolak -->
    <a href="<?= e($view['postUrl']) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></a>
    <button type="submit" class="btn btn-primary toolbar-ctl">
        <?php if ($view['resend']): ?>
            <i class="bi bi-send" aria-hidden="true"></i><span>Simpan dan Hantar Semula</span>
        <?php else: ?>
            <i class="bi bi-check-lg" aria-hidden="true"></i><span>Simpan Perubahan</span>
        <?php endif; ?>
    </button>
</div>
