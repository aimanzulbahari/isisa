<?php
declare(strict_types=1);

/**
 * SampleBanner: the "data contoh" notice at the top of every Sisa Binaan page, with (SUPERADMIN
 * only) the role to try and a reset button. Remove the role part with CW_TRY (see CwRules.php).
 *
 * Use: $cwBannerPost = URL that handles cuba_sebagai / set_semula (cwHandleTry), then require.
 * Every variable here starts with $cwBanner and is unset at the end (this runs in the page's scope).
 */

$cwBannerActor = cwActor();
?>
<div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <div class="flex-grow-1">
        <p class="mb-0">Data contoh: semua angka ialah rekaan. Tindakan yang dibuat disimpan dalam sesi sahaja dan hilang apabila log keluar.</p>
        <?php if (isSuperadmin()): ?>
            <form method="post" action="<?= e($cwBannerPost) ?>" class="table-toolbar justify-content-start mt-2">
                <?= csrfField() ?>
                <label for="cwTry" class="fw-semibold">Cuba halaman ini sebagai</label>
                <select id="cwTry" name="cuba_sebagai" class="form-select toolbar-ctl toolbar-select">
                    <option value="">Pentadbir</option>
                    <?php foreach (CW_TRY as $cwBannerKey => $cwBannerTitle): ?>
                        <option value="<?= e($cwBannerKey) ?>" <?= $cwBannerActor['trying'] && $cwBannerActor['key'] === $cwBannerKey ? 'selected' : '' ?>><?= e($cwBannerTitle) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center">Tukar</button>
                <button type="submit" name="set_semula" value="1" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula Data Contoh</span></button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php unset($cwBannerActor, $cwBannerKey, $cwBannerTitle, $cwBannerPost); ?>
