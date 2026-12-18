<?php

declare(strict_types=1);

require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/StatisticsFormController.php';
$view = handleOpkStatisticsForm();
$lbl = $view['lbl'];
$cols = $view['hasSecond'] ? ['nilai1', 'kumulatif1', 'nilai2', 'kumulatif2'] : ['nilai1', 'kumulatif1'];
$fmtVal = fn ($v) => $v !== null && $v !== '' && is_numeric($v) ? (floor((float) $v) == (float) $v ? (string) (int) $v : (string) $v) : (string) ($v ?? '');

$pageTitle   = 'Kemas Kini Statistik';
$pageHeading = $view['title'] . ', ' . opkMonthLabelFull($view['ym']);
$pageIntro   = 'Biarkan kumulatif kosong untuk dikira automatik daripada ' . opkMonthLabelFull($view['prevYm']) . '.';
$pageActions = '<a class="btn toolbar-ctl-outline" href="' . e($view['back']) . '"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali</a>';
require dirname(__DIR__, 2) . '/Shared/LayoutTop.php';
?>

<section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-1">
    <?php if ($view['canCopy']): ?>
        <form method="post" action="<?= e($view['self']) ?>" class="alert alert-info d-flex flex-wrap align-items-center gap-2">
            <?= csrfField() ?><i class="bi bi-info-circle alert-icon" aria-hidden="true"></i>
            <span>Tiada data bagi bulan ini.</span>
            <button class="btn btn-sm btn-primary" name="salin" value="1">Salin senarai perkara daripada <?= e(opkMonthLabelFull($view['prevYm'])) ?></button>
        </form>
    <?php endif; ?>
    <?php if ($view['errors']): ?><div class="alert alert-danger small py-2">Sila semak sel bertanda merah.</div><?php endif; ?>
    <form method="post" action="<?= e($view['self']) ?>" novalidate>
        <?= csrfField() ?>
        <div class="table-responsive">
            <table class="table table-isisa align-middle small">
                <thead><tr><th style="width:80px">Susunan</th><th>Kumpulan</th><th>Perkara</th>
                    <th class="text-end"><?= e($lbl[0]) ?><br>bulan</th><th class="text-end"><?= e($lbl[0]) ?><br>kumulatif</th>
                    <?php if ($view['hasSecond']): ?><th class="text-end"><?= e($lbl[1]) ?><br>bulan</th><th class="text-end"><?= e($lbl[1]) ?><br>kumulatif</th><?php endif; ?>
                    <th>Catatan</th><th>Padam</th></tr></thead>
                <tbody>
                    <?php foreach ($view['display'] as $i => $x): $er = $view['errors'][$i] ?? []; ?>
                        <tr>
                            <td><input type="hidden" name="r[<?= $i ?>][id]" value="<?= (int) ($x['id'] ?? 0) ?>">
                                <input class="form-control form-control-sm" type="number" name="r[<?= $i ?>][susunan]" value="<?= e($x['susunan'] ?? $i + 1) ?>" aria-label="Susunan"></td>
                            <td><input class="form-control form-control-sm" style="min-width:150px" name="r[<?= $i ?>][kumpulan]" value="<?= e($x['kumpulan'] ?? '') ?>" maxlength="120" aria-label="Kumpulan"></td>
                            <td><input class="form-control form-control-sm<?= isset($er['item']) ? ' is-invalid' : '' ?>" style="min-width:220px" name="r[<?= $i ?>][item]" value="<?= e($x['item'] ?? '') ?>" maxlength="200" aria-label="Perkara"<?= isset($er['item']) ? ' title="' . e($er['item']) . '"' : '' ?>></td>
                            <?php foreach ($cols as $k): ?>
                                <td><input class="form-control form-control-sm opk-stat-input<?= isset($er[$k]) ? ' is-invalid' : '' ?>" inputmode="decimal" name="r[<?= $i ?>][<?= $k ?>]" value="<?= e($fmtVal($x[$k] ?? null)) ?>" aria-label="<?= e($k) ?>"<?= isset($er[$k]) ? ' title="' . e($er[$k]) . '"' : '' ?>></td>
                            <?php endforeach; ?>
                            <td><input class="form-control form-control-sm" style="min-width:140px" name="r[<?= $i ?>][catatan]" value="<?= e($x['catatan'] ?? '') ?>" maxlength="255" aria-label="Catatan"></td>
                            <td class="text-center"><?php if (!empty($x['id'])): ?><input class="form-check-input" type="checkbox" name="r[<?= $i ?>][padam]" value="1" <?= !empty($x['padam']) ? 'checked' : '' ?> aria-label="Padam baris"><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="small text-muted">Tiga baris kosong disediakan untuk perkara baharu. Simpan dahulu jika perlu baris tambahan.</p>
        <div class="d-flex justify-content-end gap-2">
            <a class="btn toolbar-ctl-outline" href="<?= e($view['back']) ?>">Batal</a>
            <button class="btn btn-primary"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
        </div>
    </form>
</section>

<?php require dirname(__DIR__, 2) . '/Shared/LayoutBottom.php'; ?>
