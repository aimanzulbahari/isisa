<?php
declare(strict_types=1);

/**
 * SampleBanner: the "data contoh" notice at the top of every Sisa Binaan page while the sample
 * data is in the database (cw_setting SAMPLE_DATA), and, for SUPERADMIN only, the role to try.
 * Remove the role part with CW_TRY (see CwRules.php). With neither, nothing is shown.
 *
 * Use: $cwBannerPost = URL that handles cuba_sebagai (cwHandleTry), then require.
 * Every variable here starts with $cwBanner and is unset at the end (this runs in the page's scope).
 */

$cwBannerActor  = cwActor();
$cwBannerSample = CwReport::sampleMonths() !== null;
?>
<?php if ($cwBannerSample || isSuperadmin()): ?>
<div class="alert <?= $cwBannerSample ? 'alert-warning' : 'alert-secondary' ?> small d-flex align-items-start gap-2 mb-4" role="note">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <div class="flex-grow-1">
        <?php if ($cwBannerSample): ?>
            <p class="mb-0">Data contoh: semua angka ialah rekaan. Setiap tindakan disimpan terus dan kekal selepas log keluar.</p>
        <?php endif; ?>
        <?php if (isSuperadmin()): ?>
            <form method="post" action="<?= e($cwBannerPost) ?>" class="table-toolbar justify-content-start<?= $cwBannerSample ? ' mt-2' : '' ?>">
                <?= csrfField() ?>
                <label for="cwTry" class="fw-semibold">Cuba halaman ini sebagai</label>
                <select id="cwTry" name="cuba_sebagai" class="form-select toolbar-ctl toolbar-select" style="width: auto; min-width: 170px; max-width: 100%; padding-right: 2.25rem;">
                    <option value="">Pentadbir</option>
                    <?php foreach (CW_TRY as $cwBannerKey => $cwBannerTitle): ?>
                        <option value="<?= e($cwBannerKey) ?>" <?= $cwBannerActor['trying'] && $cwBannerActor['key'] === $cwBannerKey ? 'selected' : '' ?>><?= e($cwBannerTitle) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center">Tukar</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php unset($cwBannerActor, $cwBannerSample, $cwBannerKey, $cwBannerTitle, $cwBannerPost); ?>
