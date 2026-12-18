<?php
declare(strict_types=1);

/**
 * TryBanner: SUPERADMIN sahaja: pilih peranan untuk mencuba halaman Kitar Semula (Pegawai JKAKS, Pengusaha,
 * Pengurusan Atasan). Pengguna lain melihat nama peranan mereka dalam modul ini jika mereka pengusaha.
 *
 * Guna: $ksBannerPost = URL halaman yang memanggil ksHandleTry() untuk POST cuba_sebagai, kemudian require.
 * Semua pemboleh ubah di sini bermula dengan $ksBanner dan dibuang di akhir (fail ini berjalan dalam skop halaman).
 */

$ksBannerActor = ksActor();
?>
<?php if (isSuperadmin()): ?>
    <div class="alert alert-<?= $ksBannerActor['trying'] ? 'warning' : 'light border' ?> small d-flex align-items-start gap-2 mb-4 no-print" role="note">
        <i class="bi bi-person-badge" aria-hidden="true"></i>
        <div class="flex-grow-1">
            <?php if ($ksBannerActor['trying']): ?>
                <p class="mb-0">Anda sedang mencuba modul ini sebagai <strong><?= e($ksBannerActor['title']) ?></strong><?= $ksBannerActor['pengusaha'] !== '' && $ksBannerActor['key'] === 'PENGUSAHA' ? ' (' . e($ksBannerActor['pengusaha']) . ')' : '' ?>. Tindakan yang dibuat disimpan sebagai rekod sebenar.</p>
            <?php endif; ?>
            <form method="post" action="<?= e($ksBannerPost) ?>" class="table-toolbar justify-content-start<?= $ksBannerActor['trying'] ? ' mt-2' : '' ?>">
                <?= csrfField() ?>
                <label for="ksTry" class="fw-semibold">Cuba modul Kitar Semula sebagai</label>
                <select id="ksTry" name="cuba_sebagai" class="form-select toolbar-ctl toolbar-select">
                    <option value="">Pegawai JKAKS</option>
                    <?php foreach (KS_TRY as $ksBannerKey => $ksBannerTitle): ?>
                        <option value="<?= e($ksBannerKey) ?>" <?= $ksBannerActor['trying'] && $ksBannerActor['key'] === $ksBannerKey ? 'selected' : '' ?>><?= e($ksBannerTitle) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" name="ks_try" value="1" class="btn toolbar-ctl toolbar-ctl-outline justify-content-center">Tukar</button>
            </form>
        </div>
    </div>
<?php elseif ($ksBannerActor['key'] === 'PENGUSAHA'): ?>
    <p class="small text-muted mb-3 no-print"><i class="bi bi-building" aria-hidden="true"></i> Anda log masuk sebagai pengusaha <strong><?= e($ksBannerActor['pengusaha']) ?></strong>. Hanya rekod syarikat anda dipaparkan.</p>
<?php endif; ?>
<?php unset($ksBannerActor, $ksBannerKey, $ksBannerTitle, $ksBannerPost); ?>
