<?php

declare(strict_types=1);

require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/ListController.php';
$view = handleOpkReportList();
$q = $view['q'];
$pg = $view['pg'];

$pageTitle   = 'Laporan Operasi';
$pageHeading = 'Laporan Operasi';
$pageIntro   = 'Laporan harian, mingguan dan bulanan yang dihantar oleh operator MBSA dan kontraktor kutipan.';
$pageActions = $view['canFill']
    ? '<a class="btn btn-primary" href="' . e(routeUrl('waste-contractor-report-form')) . '"><i class="bi bi-plus-lg" aria-hidden="true"></i> Laporan Baharu</a>'
    : '';
require dirname(__DIR__, 2) . '/Shared/LayoutTop.php';
?>

<section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan status laporan">
    <?= opkStatCard('bi-pencil', number_format((int) (($view['counts']['Draf'] ?? 0) + ($view['counts']['Perlu Pembetulan'] ?? 0))), 'Draf / Perlu pembetulan', '', 1) ?>
    <?= opkStatCard('bi-send', number_format((int) ($view['counts']['Dihantar'] ?? 0)), 'Menunggu semakan', '', 2) ?>
    <?= opkStatCard('bi-clipboard-check', number_format((int) ($view['counts']['Disemak'] ?? 0)), 'Menunggu pengesahan', '', 3) ?>
    <?= opkStatCard('bi-patch-check', number_format((int) ($view['counts']['Disahkan'] ?? 0)), 'Disahkan MBSA', '', 4) ?>
</section>

<section class="isisa-card p-3 p-md-4 mb-4 animate-in delay-2" aria-labelledby="opkListTitle">
    <div class="table-head mb-3">
        <div>
            <h2 class="h6 fw-semibold mb-1" id="opkListTitle">Senarai laporan</h2>
            <p class="small text-muted mb-0"><?= number_format($pg['total']) ?> laporan<?= $pg['total'] ? ', paparan ' . $pg['from'] . '-' . $pg['to'] : '' ?></p>
        </div>
    </div>

    <form method="get" action="<?= e(routeUrl('waste-contractor-report')) ?>" class="row g-2 mb-3 opk-no-print" role="search">
        <div class="col-12 col-md-6 col-xl-3">
            <label class="visually-hidden" for="fCari">Carian</label>
            <input type="search" id="fCari" name="cari" value="<?= e($q['cari']) ?>" maxlength="60" class="form-control" placeholder="No. rujukan / no. tiket timbang">
        </div>
        <div class="col-6 col-md-3 col-xl-2">
            <label class="visually-hidden" for="fJenis">Jenis</label>
            <select id="fJenis" name="jenis" class="form-select"><?= opkTextOptions(OPK_JENIS_LAPORAN, $q['jenis'], 'Semua jenis') ?></select>
        </div>
        <?php if (!$view['own']): ?>
            <div class="col-6 col-md-3 col-xl-2">
                <label class="visually-hidden" for="fKtr">Kontraktor</label>
                <select id="fKtr" name="kontraktor_id" class="form-select"><?= opkOptions($view['contractors'], $q['kontraktor_id'] ?: '', fn ($r) => $r['nama_kontraktor'], 'Semua kontraktor') ?></select>
            </div>
        <?php endif; ?>
        <div class="col-6 col-md-3 col-xl-2">
            <label class="visually-hidden" for="fStatus">Status</label>
            <select id="fStatus" name="status" class="form-select"><?= opkTextOptions(OPK_STATUS_LAPORAN, $q['status'], 'Semua status') ?></select>
        </div>
        <div class="col-6 col-md-3 col-xl-1">
            <label class="visually-hidden" for="fMasa">Ketepatan masa</label>
            <select id="fMasa" name="masa" class="form-select"><?= opkOptions(['tepat' => 'Tepat masa', 'lewat' => 'Lewat'], $q['masa'], fn ($r) => $r, 'Masa') ?></select>
        </div>
        <div class="col-6 col-md-3 col-xl-1">
            <label class="visually-hidden" for="fDari">Dari</label>
            <input type="date" id="fDari" name="dari" value="<?= e($q['dari']) ?>" class="form-control" title="Tempoh dari">
        </div>
        <div class="col-6 col-md-3 col-xl-1">
            <label class="visually-hidden" for="fHingga">Hingga</label>
            <input type="date" id="fHingga" name="hingga" value="<?= e($q['hingga']) ?>" class="form-control" title="Tempoh hingga">
        </div>
        <div class="col-12 col-md-6 col-xl d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel" aria-hidden="true"></i> Tapis</button>
            <a href="<?= e(routeUrl('waste-contractor-report')) ?>" class="btn toolbar-ctl-outline flex-fill">Set semula</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-isisa align-middle">
            <thead>
                <tr>
                    <th>No. Rujukan</th><th>Jenis</th><th>Kontraktor</th><th>Tempoh</th><th class="text-end">Trip</th>
                    <th class="text-end">Kutipan (kg)</th><th class="text-end">Beza Tiket</th><th>Bukti</th><th>Masa</th><th>Status</th><th class="text-end">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$view['rows']): ?>
                    <tr><td colspan="11" class="text-center text-muted py-4">Tiada laporan ditemui.</td></tr>
                <?php endif; ?>
                <?php foreach ($view['rows'] as $r):
                    $beza = $r['diterima'] > 0 ? ($r['kutipan_bertiket'] - $r['diterima']) / $r['diterima'] * 100 : null; ?>
                    <tr>
                        <td><a class="fw-semibold" href="<?= e(routeUrl('waste-contractor-report-view', ['id' => $r['laporan_id']])) ?>"><?= e($r['no_rujukan']) ?></a></td>
                        <td><?= e($r['jenis_laporan']) ?></td>
                        <td class="small"><?= e($r['nama_kontraktor']) ?></td>
                        <td class="small text-nowrap"><?= e(opkDate($r['tempoh_mula'])) ?><?= $r['tempoh_mula'] !== $r['tempoh_tamat'] ? '<br>&ndash; ' . e(opkDate($r['tempoh_tamat'])) : '' ?></td>
                        <td class="text-end tabular-nums"><?= (int) $r['n_trip'] ?></td>
                        <td class="text-end tabular-nums"><?= e(opkKg($r['kutipan'])) ?></td>
                        <td class="text-end tabular-nums<?= $beza !== null && abs($beza) > OPK_TOLERANSI_BERAT * 100 ? ' text-danger fw-semibold' : '' ?>"><?= $beza !== null ? e(sprintf('%+.1f%%', $beza)) : '-' ?></td>
                        <td>
                            <?= $r['n_dok'] ? '<span class="badge-status badge-status-neutral">' . (int) $r['n_dok'] . ' fail</span>' : '<span class="badge-status badge-status-danger">Tiada</span>' ?>
                            <?= $r['n_tanpa_tiket'] ? '<div class="small text-danger">' . (int) $r['n_tanpa_tiket'] . ' trip tanpa tiket</div>' : '' ?>
                        </td>
                        <td><?= opkTimeliness($r) ?></td>
                        <td><?= opkStatusBadge($r['status']) ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn-action" href="<?= e(routeUrl('waste-contractor-report-view', ['id' => $r['laporan_id']])) ?>" title="Lihat" aria-label="Lihat laporan <?= e($r['no_rujukan']) ?>"><i class="bi bi-eye" aria-hidden="true"></i></a>
                            <?php if (opkCanEditReport($r)): ?>
                                <a class="btn-action" href="<?= e(routeUrl('waste-contractor-report-form', ['id' => $r['laporan_id']])) ?>" title="Kemas kini" aria-label="Kemas kini laporan <?= e($r['no_rujukan']) ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pg['last'] > 1): ?>
        <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
            <div class="small text-muted">Paparan <?= e($pg['from']) ?>-<?= e($pg['to']) ?> daripada <?= e(number_format($pg['total'])) ?></div>
            <?= opkPagination($pg) ?>
        </div>
    <?php endif; ?>
</section>

<?php require dirname(__DIR__, 2) . '/Shared/LayoutBottom.php'; ?>
