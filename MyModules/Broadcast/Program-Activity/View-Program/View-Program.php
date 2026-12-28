<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ViewProgramController.php)
require_once __DIR__ . '/ViewProgramController.php';
$view = handleViewProgram();
$program = $view['program'];

// A value of the program, ready to print inside a field
$val = static fn(string $key): string => e((string) ($program[$key] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Lihat Program</title>

    <!-- Favicon (see src/components/favicon.php) -->
    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <!-- Font: Inter (local file, see public/library/font-library.php) -->
    <?= fontLibrary('dashboard') ?>
    <!-- Libraries: Bootstrap, Bootstrap Icons, Select2, SweetAlert2, Toastr (see public/library/css-library.php) -->
    <?= cssLibrary('dashboard') ?>
    <!-- Page styles: must come AFTER the libraries so they can override them -->
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <!-- ======================================================================== SIDEBAR ======================================================================== -->
        <!-- Sidebar Desktop + Mobile (sidebar.php already includes src/layout/sidebar-mobile.php) -->
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <!-- ======================================================================== MAIN ======================================================================== -->
        <div class="main-container">
            <!-- ====================================================================== HEADER ====================================================================== -->
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <!-- ====================================================================== MAIN CONTENT ====================================================================== -->
            <main class="content-area">
                <!-- BREADCRUMBS -->
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <!-- Tajuk program: nama, status, no. rujukan, tarikh dan masa -->
                <div class="isisa-card p-3 p-md-4 mb-3 mb-lg-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 animate-in delay-1">
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h3 class="h5 fw-semibold mb-0"><?= $val('program_name') ?></h3>
                            <span class="badge-status badge-status-<?= e($view['badge']) ?>">
                                <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($view['status']) ?>
                            </span>
                        </div>
                        <p class="text-muted small mb-0"><?= $val('program_reference_no') ?></p>
                    </div>
                    <!-- Butang Cetak: laporan PDF program ini -->
                    <a href="<?= e(routeUrl('print-program', ['id' => toInt($_GET['id'] ?? 0)])) ?>" class="btn toolbar-ctl toolbar-ctl-outline flex-shrink-0" target="_blank" rel="noopener">
                        <i class="bi bi-printer" aria-hidden="true"></i><span>Cetak Salinan Asal</span>
                    </a>
                </div>

                <div class="row g-3 g-lg-4 animate-in delay-2">
                    <!-- Lajur kiri: maklumat program -->
                    <div class="col-12 col-lg-8">
                        <div class="isisa-card p-3 p-md-4 h-100">
                            <h3 class="h6 fw-semibold mb-3">Maklumat Program</h3>
                            <dl class="row mb-0">
                                <dt class="col-sm-4 text-muted fw-medium small">Kategori</dt>
                                <dd class="col-sm-8"><?= displayValue($program['category_name']) ?></dd>
                                <dt class="col-sm-4 text-muted fw-medium small">Bahagian / Unit</dt>
                                <dd class="col-sm-8"><?= displayValue($program['program_division_responsibility']) ?></dd>
                                <dt class="col-sm-4 text-muted fw-medium small">Pegawai Penyelaras</dt>
                                <dd class="col-sm-8"><?= displayValue($program['program_officer_coordinator']) ?></dd>
                                <dt class="col-sm-4 text-muted fw-medium small">Pegawai Pelaksana</dt>
                                <dd class="col-sm-8"><?= displayValue($program['program_officer_executor']) ?></dd>
                                <dt class="col-sm-4 text-muted fw-medium small">Sinopsis</dt>
                                <dd class="col-sm-8" style="white-space: pre-line;"><?= displayValue($view['synopsis']) ?></dd>
                                <dt class="col-sm-4 text-muted fw-medium small">Objektif</dt>
                                <dd class="col-sm-8">
                                    <?php if ($view['objectives'] === []): ?>
                                        <span class="text-muted">Tiada</span>
                                    <?php else: ?>
                                        <ol class="ps-3 mb-0">
                                            <?php foreach ($view['objectives'] as $text): ?>
                                                <li style="white-space: pre-line;"><?= e($text) ?></li>
                                            <?php endforeach; ?>
                                        </ol>
                                    <?php endif; ?>
                                </dd>
                                <dt class="col-sm-4 text-muted fw-medium small">Pengisian / Aktiviti</dt>
                                <dd class="col-sm-8">
                                    <?php if ($view['activities'] === []): ?>
                                        <span class="text-muted">Tiada</span>
                                    <?php else: ?>
                                        <ol class="ps-3 mb-0">
                                            <?php foreach ($view['activities'] as $text): ?>
                                                <li style="white-space: pre-line;"><?= e($text) ?></li>
                                            <?php endforeach; ?>
                                        </ol>
                                    <?php endif; ?>
                                </dd>
                            </dl>

                            <div class="mt-4 pt-3 border-top">
                                <h4 class="h6 fw-semibold mb-3">Agensi Kerjasama</h4>
                            <?php if ($view['agencies'] === []): ?>
                                <span class="text-muted">Tiada</span>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th scope="col">Nama Agensi / Rakan Strategik</th>
                                                <th scope="col">Peranan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($view['agencies'] as $row): ?>
                                                <tr>
                                                    <td><?= displayValue($row['program_agency_name']) ?></td>
                                                    <td style="white-space: pre-line;"><?= displayValue($row['program_role_description']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Lajur kanan: pengurusan, lokasi dan sasaran -->
                    <div class="col-12 col-lg-4 d-flex flex-column gap-3 gap-lg-4">
                        <div class="isisa-card p-3 p-md-4">
                            <h3 class="h6 fw-semibold mb-3">Pengurusan</h3>
                            <div class="text-muted small mb-1">Anggaran Perbelanjaan</div>
                            <div class="fs-5 fw-semibold tabular-nums mb-3"><?= $program['expenses'] !== null ? 'RM ' . e(number_format((float) $program['expenses'], 2)) : '-' ?></div>
                            <div class="text-muted small mb-1">Sumber Peruntukan</div>
                            <div><?= displayValue($program['allocation']) ?></div>
                        </div>

                        <div class="isisa-card p-3 p-md-4">
                            <h3 class="h6 fw-semibold mb-3">Lokasi</h3>
                            <div style="white-space: pre-line;"><i class="bi bi-geo-alt text-muted me-2" aria-hidden="true"></i><?= displayValue($program['program_location']) ?></div>
                        </div>

                        <div class="isisa-card p-3 p-md-4">
                            <h3 class="h6 fw-semibold mb-3">Sasaran</h3>
                            <?php
                            $groupName = '-';
                            foreach ($view['targetGroups'] as $opt) {
                                if ((int) $opt['ref_target_group_id'] === (int) $program['target_group_id']) {
                                    $groupName = (string) $opt['ref_target_group_description'];
                                }
                            }
                            if ((string) $program['target_group_other'] !== '') {
                                $groupName .= ' (' . $program['target_group_other'] . ')';
                            }
                            ?>
                            <div class="text-muted small mb-1">Kumpulan Sasaran</div>
                            <div class="mb-3"><?= e($groupName) ?></div>
                            <div class="text-muted small mb-1">Jumlah Peserta</div>
                            <div class="fs-5 fw-semibold tabular-nums mb-3"><?= e((string) ($program['participants'] ?? '-')) ?></div>
                            <div class="text-muted small mb-1">Tarikh</div>
                            <div class="mb-3"><i class="bi bi-calendar-event text-muted me-2" aria-hidden="true"></i><?= e(date('d M Y', strtotime((string) $program['program_date']))) ?></div>
                            <div class="text-muted small mb-1">Masa</div>
                            <div><i class="bi bi-clock text-muted me-2" aria-hidden="true"></i><?= $val('program_time_start') ?> &ndash; <?= $val('program_time_end') ?></div>
                        </div>
                    </div>

                    <!-- Pengesahan: Disediakan / Disemak / Disahkan Oleh (UI sahaja, ruang kosong) -->
                    <div class="col-12">
                        <div class="isisa-card p-3 p-md-4">
                            <div class="row g-3 g-md-4">
                                <?php
                                // Disediakan Oleh: pengguna yang mencipta program. Disemak Oleh: penyemak yang menghantar
                                // kepada pelulus. Disahkan Oleh: pelulus yang membuat keputusan. Kosong = belum dibuat.
                                $signFields = static fn (?array $signer): array => [
                                    'Nama'    => (string) ($signer['fullname'] ?? ''),
                                    'Jawatan' => (string) ($signer['position'] ?? ''),
                                    'Tarikh'  => $signer !== null ? formatDate((string) $signer['created_at']) : '',
                                ];
                                $signBlocks = [
                                    'Disediakan Oleh:' => $signFields([
                                        'fullname'   => $program['preparer_name'] ?? '',
                                        'position'   => $program['preparer_position'] ?? '',
                                        'created_at' => $program['created_at'] ?? '',
                                    ]),
                                    'Disemak Oleh:'   => $signFields($view['reviewer']),
                                    'Disahkan Oleh:'  => $signFields($view['approver']),
                                ];
                                ?>
                                <?php foreach ($signBlocks as $signTitle => $signRows): ?>
                                    <div class="col-12 col-md-4">
                                        <div class="fw-semibold mb-3"><?= e($signTitle) ?></div>
                                        <?php foreach ($signRows as $signLabel => $signValue): ?>
                                            <div class="d-flex align-items-end gap-2 mb-3">
                                                <span class="text-muted small flex-shrink-0" style="width: 64px;"><?= e($signLabel) ?></span>
                                                <span class="text-muted small">:</span>
                                                <span class="flex-grow-1 border-bottom small" style="min-height: 1.4rem;"><?= e($signValue) ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <!-- Butang kelulusan program (dipaparkan mengikut role dan status) -->
                            <?php $canDecide = hasRole('SUPERADMIN', 'APPROVER') && (int) $program['status_id'] === (int) config('app.status')['SENT_TO_APPROVER']; ?>
                            <?php if ($view['canSendReviewer'] || $view['canSendApprover'] || $canDecide): ?>
                                <div class="d-flex flex-column flex-sm-row flex-sm-wrap justify-content-end gap-2 pt-3 border-top">
                                <?php // Hantar Kepada Penyemak: ADMIN / SUPERADMIN, "Dalam Proses" (bukan program daftaran Penyemak)
                                if ($view['canSendReviewer']): ?>
                                    <form method="post" id="sendReviewerForm" action="<?= e(routeUrl('broadcast-program-view', ['id' => toInt($_GET['id'] ?? 0)] + $view['listQuery'])) ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="send_reviewer">
                                        <button type="button" class="btn toolbar-ctl btn-soft w-100" data-confirm="sendReviewer"><i class="bi bi-person-check" aria-hidden="true"></i><span>Hantar Kepada Penyemak</span></button>
                                    </form>
                                <?php endif; ?>
                                <?php // Hantar Kepada Pelulus: REVIEWER / SUPERADMIN, "Hantar Kepada Penyemak", atau terus
                                // dari "Dalam Proses" bagi program yang didaftarkan oleh Penyemak
                                if ($view['canSendApprover']): ?>
                                    <form method="post" id="sendApproverForm" action="<?= e(routeUrl('broadcast-program-view', ['id' => toInt($_GET['id'] ?? 0)] + $view['listQuery'])) ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="send_approver">
                                        <button type="button" class="btn toolbar-ctl btn-soft w-100" data-confirm="sendApprover"><i class="bi bi-person-check-fill" aria-hidden="true"></i><span>Hantar Kepada Pelulus</span></button>
                                    </form>
                                <?php endif; ?>
                                <?php // Butang keputusan: Pelulus (APPROVER) dan SUPERADMIN, hanya semasa "Hantar Kepada Pelulus"
                                if (hasRole('SUPERADMIN', 'APPROVER') && (int) $program['status_id'] === (int) config('app.status')['SENT_TO_APPROVER']):
                                    $decisionUrl = routeUrl('broadcast-program-view', ['id' => toInt($_GET['id'] ?? 0)] + $view['listQuery']); ?>
                                    <form method="post" id="rejectForm" action="<?= e($decisionUrl) ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="reject">
                                        <button type="button" class="btn toolbar-ctl btn-danger-solid w-100" data-confirm="rejectProgram"><i class="bi bi-x-circle" aria-hidden="true"></i><span>Tidak Diluluskan</span></button>
                                    </form>
                                    <form method="post" id="approveForm" action="<?= e($decisionUrl) ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="approve">
                                        <button type="button" class="btn btn-primary toolbar-ctl w-100" data-confirm="approveProgram"><i class="bi bi-check-circle" aria-hidden="true"></i><span>Diluluskan</span></button>
                                    </form>
                                <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Bahagian B: laporan pelaksanaan (baca sahaja), susun atur sama seperti Edit.php (src/components/program-report-b.php).
                         Hanya dipaparkan apabila status laporan ialah Laporan Dikemaskini, Laporan Disemak atau Laporan Diluluskan. -->
                    <?php if (in_array($view['reportStatusId'], [(int) config('app.status')['REPORT_UPDATED'], (int) config('app.status')['REPORT_REVIEW'], (int) config('app.status')['REPORT_APPROVED']], true)): ?>
                        <div class="col-12">
                            <section class="welcome-banner animate-in delay-1" aria-label="Bahagian B Pelaksanaan Program">
                                <div class="position-relative" style="z-index: 1;">
                                    <h2 class="welcome-title">
                                        BAHAGIAN B : PELAKSANAAN PROGRAM
                                    </h2>
                                    <p class="mb-0 text-white text-opacity-75" style="font-size: 0.925rem;">
                                        Diisi Oleh Pegawai Penyelaras Selepas Program Berlangsung
                                    </p>
                                </div>
                            </section>
                        </div>
                        <?php $readOnly = true; require SRC_PATH . '/components/program-report-b.php'; ?>
                    <?php endif; ?>

                </div>
            </main>

            <!-- ====================================================================== FOOTER ====================================================================== -->
            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <!-- Butang Kembali ke Atas (see src/components/back-to-top.php) -->
    <?php require SRC_PATH . '/components/back-to-top.php'; ?>

    <!-- Libraries: jQuery, Bootstrap bundle, Axios, Chart.js, Select2, SweetAlert2, Toastr (see public/library/js-library.php) -->
    <?= jsLibrary('dashboard') ?>
    <!-- Page scripts: type="module" because main.js imports its modules. Must come AFTER the libraries. -->
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>

    <!-- Messages from the server (shown once) -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof toastr !== 'undefined') {
                <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
                <?php endforeach; ?>
            }
        });
    </script>

</body>

</html>
