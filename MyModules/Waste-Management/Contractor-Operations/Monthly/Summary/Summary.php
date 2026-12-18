<?php

declare(strict_types=1);

require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/SummaryController.php';
$view = handleOpkMonthlySummary();
$ym = $view['ym'];

$pageTitle   = 'Laporan Bulanan JKAKS';
$pageHeading = 'Laporan Bulanan JKAKS: ' . opkMonthLabelFull($ym);
$pageIntro   = 'Ringkasan laporan bulanan Jawatankuasa Kebersihan & Pengindahan Bandar.';
$pageActions = '<a class="btn btn-export btn-export-excel" href="' . e(routeUrl('waste-contractor-monthly-disposal-excel', ['bulan' => $ym])) . '"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Ekstrak pelupusan ke Excel</a>';
require dirname(__DIR__, 2) . '/Shared/LayoutTop.php';
echo opkMonthNav($ym, 'ringkasan');
?>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xl-5">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-1" aria-labelledby="opkRingH">
            <p class="small text-muted mb-1"><?= e(opkMonthLabelFull($ym)) ?></p>
            <h2 class="h5 fw-bold mb-2" id="opkRingH"><?= (int) $view['approved'] ?> daripada <?= count(OPK_BAHAGIAN_BULANAN) ?> bahagian telah disahkan</h2>
            <p class="small text-muted mb-3">Pegawai unit mengisi dan menghantar setiap bahagian; pegawai MBSA mengesahkan. Data yang disahkan dikunci.
                Data September disahkan dahulu, kemudian barulah data bulan lain diisi.</p>
            <ul class="list-unstyled mb-0 opk-list-compact">
                <?php foreach (OPK_BAHAGIAN_BULANAN as $k => [$lbl, , , $desc]): $s = $view['status'][$k] ?? 'Draf'; ?>
                    <li class="d-flex align-items-center gap-2">
                        <a class="flex-grow-1 text-decoration-none text-reset" href="<?= e(opkSectionUrl($k)) ?>">
                            <span class="fw-semibold d-block small"><?= e($lbl) ?></span>
                            <span class="small text-muted"><?= e($desc) ?></span>
                        </a>
                        <?= opkApprovalBadge($s) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
    <div class="col-12 col-xl-7">
        <div class="row g-3">
            <?php $i = 1; foreach (OPK_BAHAGIAN_BULANAN as $k => [$lbl]): [$value, $unit, $note, $icon] = $view['figures'][$k]; ?>
                <div class="col-12 col-sm-6 animate-in delay-<?= min(5, $i++) ?>">
                    <a class="isisa-card stat-card h-100 d-flex flex-column text-decoration-none text-reset" href="<?= e(opkSectionUrl($k)) ?>">
                        <div class="d-flex align-items-start justify-content-between mb-2">
                            <div class="stat-icon-circle"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></div>
                            <span class="small text-muted text-end ms-2"><?= e($lbl) ?></span>
                        </div>
                        <div class="stat-value tabular-nums mb-1"><?= e($value) ?></div>
                        <div class="stat-label"><?= e($unit) ?></div>
                        <div class="small text-muted mt-1"><?= e($note) ?></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>


<?php require dirname(__DIR__, 2) . '/Shared/LayoutBottom.php'; ?>
