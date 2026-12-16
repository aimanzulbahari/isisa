<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic: handles "Hantar Laporan" (POST) and returns everything the page shows.
// Only an approved program may be opened (see programCanEdit()).
require_once __DIR__ . '/EditController.php';
$view = handleEditProgram();
$program = $view['program'];

// A value of the program, ready to print inside a field
$val = static fn(string $key): string => e((string) ($program[$key] ?? ''));

// Bahagian B. Nilai yang dipaparkan: apa yang baru ditaip (simpanan ditolak), kemudian yang
// sudah disimpan, dan untuk laporan baharu nilai "Dirancang" daripada Bahagian A.
$report = $view['report'];
$old    = $view['old'];
$locked = $view['submitted'];               // laporan sudah dihantar: tidak boleh diubah
$lock   = $locked ? ' disabled' : '';
$field  = static function (string $key, string $column, string $plan = '') use ($old, $report): string {
    if (array_key_exists($key, $old)) {
        return (string) $old[$key];
    }
    return $report !== null ? (string) ($report[$column] ?? '') : $plan;
};

$planDate   = date('Y-m-d', strtotime((string) $program['program_date']));
$planStart  = substr((string) $program['program_time_start'], 0, 5);
$planEnd    = substr((string) $program['program_time_end'], 0, 5);
$planTarget = (int) ($program['participants'] ?? 0);

$actualDate         = $field('actual_date', 'actual_date', $planDate);
$actualStart        = substr($field('actual_time_start', 'actual_time_start', $planStart), 0, 5);
$actualEnd          = substr($field('actual_time_end', 'actual_time_end', $planEnd), 0, 5);
$actualLocation     = $field('actual_location', 'actual_location', (string) $program['program_location']);
$actualStatus       = (int) $field('actual_status', 'ref_status_id');
$actualParticipants = $field('actual_participants', 'actual_participants');
$actualSummary      = $field('actual_summary', 'actual_summary');
$objective          = (int) $field('objective_achieved', 'objective_achieved');
$declared           = (bool) $field('report_declaration', 'report_declaration');

// Dijana secara automatik: jumlah sebenar / jumlah sasaran x 100% (dikira semula semasa menaip, lihat skrip di bawah)
$hasActual   = ctype_digit($actualParticipants);
$achievement = $hasActual && $planTarget > 0 ? (int) round((int) $actualParticipants / $planTarget * 100) : null;

$status         = config('app.status');
$statusChoices  = [$status['COMPLETED'] => 'Selesai', $status['POSTPONED'] => 'Ditangguhkan', $status['CANCELLED'] => 'Dibatalkan'];
$activityStatus = [$status['COMPLETED'] => 'Selesai', $status['NOT_IMPLEMENTED'] => 'Tidak dilaksanakan'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Kemaskini Program</title>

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
                <!-- Header Bahagian A (gaya sama seperti banner alu-aluan Dashboard) -->
                <section class="welcome-banner mb-4 animate-in delay-1" aria-label="Bahagian A Pendaftaran Dan Perancangan Program">
                    <div class="position-relative" style="z-index: 1;">
                        <h2 class="welcome-title">
                            BAHAGIAN B : PELAKSANAAN PROGRAM
                        </h2>
                        <p class="mb-0 text-white text-opacity-75" style="font-size: 0.925rem;">
                            Diisi Oleh Pegawai Penyelaras Selepas Program Berlangsung
                        </p>
                    </div>
                </section>

                <!-- Tajuk program: nama, status, no. rujukan, tarikh dan masa -->
                <div class="isisa-card p-3 p-md-4 mb-3 mb-lg-4 animate-in delay-1">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h3 class="h5 fw-semibold mb-0"><?= $val('program_name') ?></h3>
                        <span class="badge-status badge-status-<?= e($view['badge']) ?>">
                            <i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($view['status']) ?>
                        </span>
                    </div>
                    <p class="text-muted small mb-0"><?= $val('program_reference_no') ?></p>
                </div>

                <div class="row g-3 g-lg-4 animate-in delay-2">
                    <!-- Accordion maklumat program (Bahagian A): tertutup secara lalai, komponen accordion-isisa (see Components-UI/Main-Components) -->
                    <div class="col-12">
                        <div class="accordion accordion-isisa" id="programInfoAccordion">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#programInfoCollapse" aria-expanded="false" aria-controls="programInfoCollapse">
                                        <span class="flex-grow-1">Maklumat Program (Bahagian A)</span>
                                    </button>
                                </h2>
                                <div id="programInfoCollapse" class="accordion-collapse collapse">
                                    <div class="accordion-body">
                        <div class="row g-3 g-lg-4">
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
                                                    <th scope="col">Agensi</th>
                                                    <th scope="col">Rakan Strategik</th>
                                                    <th scope="col">Peranan</th>
                                                    <th scope="col">Penglibatan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($view['agencies'] as $row): ?>
                                                    <tr>
                                                        <td><?= displayValue($row['program_agency_name']) ?></td>
                                                        <td><?= displayValue($row['program_strategic_partner']) ?></td>
                                                        <td style="white-space: pre-line;"><?= displayValue($row['program_role_description']) ?></td>
                                                        <td style="white-space: pre-line;"><?= displayValue($row['program_involvement']) ?></td>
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

                    <!-- Pengesahan: Disediakan / Disemak / Disahkan Oleh (sama seperti View-Program.php) -->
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
                        </div>
                    </div>

                    <!-- Butang Cetak: laporan PDF program ini -->
                    <div class="col-12 d-flex justify-content-end">
                        <a href="<?= e(routeUrl('print-program', ['id' => toInt($_GET['id'] ?? 0)])) ?>" class="btn toolbar-ctl toolbar-ctl-outline" target="_blank" rel="noopener">
                            <i class="bi bi-printer" aria-hidden="true"></i><span>Cetak Salinan Asal</span>
                        </a>
                    </div>
                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab Bahagian B (kandungan setiap tab menyusul). Skrin kecil: dropdown, skrin md ke atas: tab biasa (see modules/page-tabs.js) -->
                    <div class="col-12">
                        <div class="dropdown page-tabs-dropdown d-md-none animate-in delay-1">
                            <button class="btn toolbar-ctl toolbar-ctl-outline w-100 justify-content-between page-tabs-dropdown-btn" type="button" id="pageTabsDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="d-inline-flex align-items-center gap-2 overflow-hidden"><i class="bi bi-layout-text-sidebar-reverse text-success" aria-hidden="true"></i><span id="pageTabsCurrent" class="text-truncate">Maklumat Sebenar Program</span></span>
                                <i class="bi bi-chevron-down small" aria-hidden="true"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-custom w-100" aria-labelledby="pageTabsDropdownBtn" id="pageTabsMenu">
                                <li><button type="button" class="dropdown-item text-wrap active" data-tab-index="0">Maklumat Sebenar Program</button></li>
                                <li><button type="button" class="dropdown-item text-wrap" data-tab-index="1">Butiran Pelaksanaan Program</button></li>
                                <li><button type="button" class="dropdown-item text-wrap" data-tab-index="2">Pencapaian Dan Keberhasilan Program</button></li>
                                <li><button type="button" class="dropdown-item text-wrap" data-tab-index="3">Gambar Dan Bukti Pelaksanaan</button></li>
                                <li><button type="button" class="dropdown-item text-wrap" data-tab-index="4">Pengesahan Pegawai Pelaksana</button></li>
                            </ul>
                        </div>

                        <div class="page-tabs-wrapper d-none d-md-block animate-in delay-1">
                            <ul class="nav page-tabs" id="pageTabs" role="tablist" aria-label="Tab Bahagian B">
                                <li class="nav-item" role="presentation"><button type="button" class="nav-link active" id="tabMaklumatBtn" aria-controls="tabMaklumat" role="tab" aria-selected="true">Maklumat Sebenar Program</button></li>
                                <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="tabButiranBtn" aria-controls="tabButiran" role="tab" aria-selected="false" tabindex="-1">Butiran Pelaksanaan Program</button></li>
                                <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="tabPencapaianBtn" aria-controls="tabPencapaian" role="tab" aria-selected="false" tabindex="-1">Pencapaian Dan Keberhasilan Program</button></li>
                                <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="tabGambarBtn" aria-controls="tabGambar" role="tab" aria-selected="false" tabindex="-1">Gambar Dan Bukti Pelaksanaan</button></li>
                                <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="tabPengesahanBtn" aria-controls="tabPengesahan" role="tab" aria-selected="false" tabindex="-1">Pengesahan Pegawai Pelaksana</button></li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-12">
                        <?php if ($locked): ?>
                            <div class="alert alert-success d-flex align-items-center gap-2" role="status">
                                <i class="bi bi-lock" aria-hidden="true"></i>
                                <span>Laporan telah dihantar pada <?= e(date('d/m/Y H:i', strtotime((string) $report['submitted_at']))) ?> dan tidak boleh diubah.</span>
                            </div>
                        <?php endif; ?>
                        <form method="post" id="reportForm" enctype="multipart/form-data" novalidate action="<?= e(routeUrl('broadcast-program-edit', ['id' => toInt($_GET['id'] ?? 0)] + $view['listQuery'])) ?>">
                        <?= csrfField() ?>
                        <!-- Butang lalai yang dimatikan: kekunci Enter tidak menghantar laporan -->
                        <button type="submit" disabled hidden></button>
                        <div class="tab-content animate-in delay-2">
                            <section class="tab-pane active" id="tabMaklumat" role="tabpanel" aria-labelledby="tabMaklumatBtn" tabindex="0">
                                <div class="isisa-card p-3 p-md-4">
                                    <h3 class="h6 fw-semibold mb-1">B1. Maklumat Sebenar Program</h3>
                                    <p class="text-muted small mb-3">Maklumat asas daripada Bahagian A dipaparkan secara automatik dan hanya boleh dikemas kini mengikut kebenaran yang ditetapkan.</p>
                                    <div class="table-responsive">
                                        <table class="table table-isisa align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th scope="col" style="width: 26%;">Perkara</th>
                                                    <th scope="col" style="width: 30%;">Dirancang (Bahagian A)</th>
                                                    <th scope="col">Sebenar</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td>Tarikh Pelaksanaan Sebenar</td>
                                                    <td class="text-muted"><?= e(date('d/m/Y', strtotime($planDate))) ?></td>
                                                    <td><input type="date" class="form-control" id="actualDate" name="actual_date" value="<?= e($actualDate) ?>"<?= $lock ?>></td>
                                                </tr>
                                                <tr>
                                                    <td>Masa Mula Sebenar</td>
                                                    <td class="text-muted"><?= e($planStart) ?></td>
                                                    <td><input type="time" class="form-control" id="actualStartTime" name="actual_time_start" value="<?= e($actualStart) ?>"<?= $lock ?>></td>
                                                </tr>
                                                <tr>
                                                    <td>Masa Tamat Sebenar</td>
                                                    <td class="text-muted"><?= e($planEnd) ?></td>
                                                    <td><input type="time" class="form-control" id="actualEndTime" name="actual_time_end" value="<?= e($actualEnd) ?>"<?= $lock ?>></td>
                                                </tr>
                                                <tr>
                                                    <td>Lokasi Sebenar</td>
                                                    <td class="text-muted" style="white-space: pre-line;"><?= displayValue($program['program_location']) ?></td>
                                                    <td><textarea class="form-control" id="actualLocation" name="actual_location" rows="2" maxlength="255"<?= $lock ?>><?= e($actualLocation) ?></textarea></td>
                                                </tr>
                                                <tr>
                                                    <td>Status Pelaksanaan</td>
                                                    <td class="text-muted">-</td>
                                                    <td>
                                                        <select class="form-select" id="actualStatus" name="actual_status" aria-label="Status Pelaksanaan"<?= $lock ?>>
                                                            <option value="">Pilih status</option>
                                                            <?php foreach ($statusChoices as $value => $text): ?>
                                                                <option value="<?= e((string) $value) ?>"<?= $actualStatus === $value ? ' selected' : '' ?>><?= e($text) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td>Jumlah Peserta Sebenar</td>
                                                    <td class="text-muted">Sasaran: <?= e((string) $planTarget) ?></td>
                                                    <td><input type="number" class="form-control" id="actualParticipants" name="actual_participants" min="0" value="<?= e($actualParticipants) ?>" placeholder="Masukkan jumlah peserta"<?= $lock ?>></td>
                                                </tr>
                                                <tr>
                                                    <td>Perbezaan Sasaran dan Kehadiran</td>
                                                    <td class="text-muted">Dijana secara automatik</td>
                                                    <td id="participantPercent"><?= $achievement === null ? '-' : e($achievement . '%') ?></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 mt-3 border-top">
                                        <?php if (!$locked): ?>
                                            <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-tab-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-primary toolbar-ctl" data-tab-next><span>Seterusnya</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                            </section>
                            <section class="tab-pane" id="tabButiran" role="tabpanel" aria-labelledby="tabButiranBtn" tabindex="0">
                                <div class="isisa-card p-3 p-md-4">
                                    <h3 class="h6 fw-semibold mb-3">B2. Butiran Pelaksanaan Program</h3>

                                    <!-- Ringkasan pelaksanaan sebenar -->
                                    <label for="actualSummary" class="form-label fw-medium">Ringkasan pelaksanaan sebenar</label>
                                    <p class="text-muted small mb-2">Nyatakan perjalanan program dari awal hingga tamat. Masukkan input hasil/impak/manfaat daripada program yang dilaksanakan.</p>
                                    <textarea class="form-control mb-4" id="actualSummary" name="actual_summary" rows="4" maxlength="5000" placeholder="Taip ringkasan pelaksanaan..."<?= $lock ?>><?= e($actualSummary) ?></textarea>

                                    <!-- Aktiviti: disenaraikan daripada Bahagian A, pegawai pilih status dan catatan -->
                                    <label class="form-label fw-medium">Aktiviti yang telah dilaksanakan</label>
                                    <div class="table-responsive mb-4">
                                        <table class="table table-isisa align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th scope="col" style="width: 60px;">Bil.</th>
                                                    <th scope="col">Aktiviti</th>
                                                    <th scope="col" style="width: 220px;">Status Pelaksanaan</th>
                                                    <th scope="col">Catatan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if ($view['reportActivities'] === []): ?>
                                                    <tr>
                                                        <td colspan="4" class="text-center text-muted py-3">Tiada aktiviti dalam Bahagian A.</td>
                                                    </tr>
                                                <?php endif; ?>
                                                <?php foreach ($view['reportActivities'] as $i => $row): ?>
                                                    <?php
                                                    $activityId = (int) $row['program_summary_planning_id'];
                                                    $chosen     = (int) ($old['activity'][$activityId]['status'] ?? $row['ref_status_id'] ?? 0);
                                                    $note       = (string) ($old['activity'][$activityId]['note'] ?? $row['activity_note'] ?? '');
                                                    ?>
                                                    <tr>
                                                        <td class="text-muted"><?= e($i + 1) ?></td>
                                                        <td style="white-space: pre-line;"><?= e($row['program_planning_activity']) ?></td>
                                                        <td>
                                                            <select class="form-select" name="activity[<?= e((string) $activityId) ?>][status]" aria-label="Status pelaksanaan aktiviti <?= e($i + 1) ?>"<?= $lock ?>>
                                                                <?php foreach ($activityStatus as $value => $text): ?>
                                                                    <option value="<?= e((string) $value) ?>"<?= $chosen === $value ? ' selected' : '' ?>><?= e($text) ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </td>
                                                        <td><input type="text" class="form-control" name="activity[<?= e((string) $activityId) ?>][note]" value="<?= e($note) ?>" maxlength="1000" placeholder="Catatan (jika ada)" aria-label="Catatan aktiviti <?= e($i + 1) ?>"<?= $lock ?>></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- Penglibatan agensi: disenaraikan daripada Bahagian A -->
                                    <label class="form-label fw-medium">Penglibatan agensi / rakan strategik</label>
                                    <p class="text-muted small mb-2">Nyatakan penglibatan sebenar agensi atau rakan strategik semasa program berlangsung.</p>
                                    <div class="table-responsive">
                                        <table class="table table-isisa align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th scope="col" style="width: 30%;">Agensi</th>
                                                    <th scope="col">Penglibatan Sebenar</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if ($view['reportAgencies'] === []): ?>
                                                    <tr>
                                                        <td colspan="2" class="text-center text-muted py-3">Tiada agensi dalam Bahagian A.</td>
                                                    </tr>
                                                <?php endif; ?>
                                                <?php foreach ($view['reportAgencies'] as $i => $row): ?>
                                                    <?php $agencyId = (int) $row['program_partnership_agency_id']; ?>
                                                    <tr>
                                                        <td><?= displayValue($row['program_agency_name']) ?></td>
                                                        <td><textarea class="form-control" name="agency[<?= e((string) $agencyId) ?>]" rows="2" maxlength="1000" placeholder="Nyatakan penglibatan sebenar" aria-label="Penglibatan sebenar agensi <?= e($i + 1) ?>"<?= $lock ?>><?= e((string) ($old['agency'][$agencyId] ?? $row['actual_involvement'] ?? '')) ?></textarea></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 mt-3 border-top">
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto" data-tab-prev><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali</span></button>
                                        <?php if (!$locked): ?>
                                            <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-tab-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-primary toolbar-ctl" data-tab-next><span>Seterusnya</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                            </section>
                            <section class="tab-pane" id="tabPencapaian" role="tabpanel" aria-labelledby="tabPencapaianBtn" tabindex="0">
                                <div class="isisa-card p-3 p-md-4">
                                    <h3 class="h6 fw-semibold mb-3">B3. Pencapaian Dan Keberhasilan Program</h3>
                                    <div class="row g-3 align-items-center">
                                        <div class="col-12 col-xl-6">
                                            <div class="isisa-choice-title" id="objectiveLabel">Objektif Tercapai</div>
                                            <div class="isisa-choice-row" style="--cols: 3" role="radiogroup" aria-labelledby="objectiveLabel">
                                                <label class="isisa-radio is-tile" for="objectiveYes">
                                                    <input type="radio" name="objective_achieved" id="objectiveYes" value="<?= e((string) $status['YES']) ?>"<?= $objective === $status['YES'] ? ' checked' : '' ?><?= $lock ?>>
                                                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                    <span class="isisa-check-label">Ya</span>
                                                </label>
                                                <label class="isisa-radio is-tile" for="objectivePartial">
                                                    <input type="radio" name="objective_achieved" id="objectivePartial" value="<?= e((string) $status['PARTIAL']) ?>"<?= $objective === $status['PARTIAL'] ? ' checked' : '' ?><?= $lock ?>>
                                                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                    <span class="isisa-check-label">Sebahagian</span>
                                                </label>
                                                <label class="isisa-radio is-tile" for="objectiveNo">
                                                    <input type="radio" name="objective_achieved" id="objectiveNo" value="<?= e((string) $status['NO']) ?>"<?= $objective === $status['NO'] ? ' checked' : '' ?><?= $lock ?>>
                                                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                    <span class="isisa-check-label">Tidak</span>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-xl-6">
                                            <label class="form-label fw-medium">Pencapaian Sasaran Peserta <span class="text-muted small fw-normal">(dijana secara automatik)</span></label>
                                            <div><span class="badge-status badge-status-<?= $achievement === null ? 'neutral' : ($achievement >= 100 ? 'success' : 'warning') ?>" id="participantAchievement"><?= $achievement === null ? '-' : e($achievement . '%') ?></span></div>
                                            <div class="text-muted small mt-1">Sasaran: <?= e((string) $planTarget) ?> peserta. Dikira apabila jumlah peserta sebenar diisi.</div>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 mt-3 border-top">
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto" data-tab-prev><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali</span></button>
                                        <?php if (!$locked): ?>
                                            <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-tab-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-primary toolbar-ctl" data-tab-next><span>Seterusnya</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                            </section>
                            <section class="tab-pane" id="tabGambar" role="tabpanel" aria-labelledby="tabGambarBtn" tabindex="0">
                                <div class="isisa-card p-3 p-md-4">
                                    <h3 class="h6 fw-semibold mb-1">B4. Gambar Dan Bukti Pelaksanaan</h3>
                                    <p class="text-muted small mb-3">Muat naik gambar program. Minimum 6 gambar. Ruang bagi setiap gambar: keterangan dan tarikh / masa (jika diperlukan).</p>

                                    <!-- Setiap ruang ada butang pilih sendiri: disimpan apabila "Hantar Laporan" ditekan -->
                                    <?php if (!$locked): ?>
                                        <div class="form-text mb-3">Tekan Pilih Gambar pada setiap ruang. JPG atau PNG, maksimum 5 MB setiap gambar. Gambar dimuat naik apabila anda menekan Hantar Laporan.</div>
                                    <?php endif; ?>

                                    <?php $photoCount = count($view['reportPhotos']); ?>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-medium small">Gambar dimuat naik</span>
                                        <span class="badge-status badge-status-<?= $photoCount >= PROGRAM_PHOTO_MIN ? 'success' : 'warning' ?>"><?= e($photoCount . ' / ' . PROGRAM_PHOTO_MIN) ?> minimum</span>
                                    </div>
                                    <div class="row g-3" id="photoGrid">
                                        <!-- Gambar laporan yang sudah dihantar (baca sahaja) -->
                                        <?php foreach ($view['reportPhotos'] as $i => $photo): ?>
                                            <?php
                                            $takenAt  = $photo['photo_taken_at'] !== null ? date('Y-m-d\TH:i', strtotime((string) $photo['photo_taken_at'])) : '';
                                            $photoUrl = routeUrl('broadcast-program-photo', ['id' => (int) $photo['program_implementation_photo_id']]);
                                            ?>
                                            <div class="col-12 col-sm-6 col-lg-4">
                                                <div class="border rounded-3 p-2 h-100">
                                                    <a href="<?= e($photoUrl) ?>" target="_blank" rel="noopener" class="d-block mb-2">
                                                        <img src="<?= e($photoUrl) ?>" alt="Gambar <?= e($i + 1) ?>" class="w-100 rounded-2" style="height: 130px; object-fit: cover;">
                                                    </a>
                                                    <input type="text" class="form-control mb-2" value="<?= e((string) ($photo['photo_caption'] ?? '')) ?>" aria-label="Keterangan gambar <?= e($i + 1) ?>" disabled>
                                                    <input type="datetime-local" class="form-control" value="<?= e($takenAt) ?>" aria-label="Tarikh dan masa gambar <?= e($i + 1) ?>" disabled>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>

                                        <!-- Ruang untuk gambar baharu (6 ruang). photos[n], new_caption[n] dan new_taken_at[n] ialah satu ruang -->
                                        <?php for ($n = 0; !$locked && $n < PROGRAM_PHOTO_MIN; $n++): ?>
                                            <div class="col-12 col-sm-6 col-lg-4" data-photo-slot>
                                                <div class="border rounded-3 p-2 h-100">
                                                    <div class="rounded-2 overflow-hidden d-flex align-items-center justify-content-center mb-2" style="height: 130px; background: #f3f5f3;" data-photo-preview>
                                                        <i class="bi bi-image text-muted fs-2" aria-hidden="true"></i>
                                                    </div>
                                                    <input type="file" class="d-none" name="photos[<?= e((string) $n) ?>]" accept=".jpg,.jpeg,.png" data-photo-file>
                                                    <div class="d-flex gap-2 mb-2">
                                                        <button type="button" class="btn btn-sm toolbar-ctl toolbar-ctl-outline flex-grow-1" data-photo-pick><i class="bi bi-upload" aria-hidden="true"></i><span>Pilih Gambar</span></button>
                                                        <button type="button" class="btn btn-sm toolbar-ctl toolbar-ctl-outline d-none" data-photo-clear aria-label="Buang gambar <?= e($n + 1) ?>"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                                                    </div>
                                                    <input type="text" class="form-control mb-2" name="new_caption[<?= e((string) $n) ?>]" maxlength="255" placeholder="Keterangan gambar <?= e($n + 1) ?>" aria-label="Keterangan gambar <?= e($n + 1) ?>">
                                                    <input type="datetime-local" class="form-control" name="new_taken_at[<?= e((string) $n) ?>]" aria-label="Tarikh dan masa gambar <?= e($n + 1) ?>">
                                                </div>
                                            </div>
                                        <?php endfor; ?>
                                    </div>
                                    <?php if (!$locked): ?>
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline mt-3" id="photoAdd"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Tambah Gambar</span></button>
                                    <?php endif; ?>
                                    <?php if ($locked && $photoCount === 0): ?>
                                        <p class="text-muted small mb-0">Tiada gambar dimuat naik.</p>
                                    <?php endif; ?>
                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 mt-3 border-top">
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto" data-tab-prev><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali</span></button>
                                        <?php if (!$locked): ?>
                                            <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-tab-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-primary toolbar-ctl" data-tab-next><span>Seterusnya</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                            </section>
                            <section class="tab-pane" id="tabPengesahan" role="tabpanel" aria-labelledby="tabPengesahanBtn" tabindex="0">
                                <div class="isisa-card p-3 p-md-4">
                                    <?php
                                    // Belum dihantar: pegawai yang log masuk. Sudah dihantar: pegawai yang menghantar.
                                    $reporter   = $locked ? $view['reporter'] : currentUser();
                                    $reportedOn = $locked ? strtotime((string) $report['submitted_at']) : time();
                                    ?>
                                    <h3 class="h6 fw-semibold mb-3">B6. Pengesahan Pegawai Pelaksana</h3>
                                    <div class="row g-3 mb-3">
                                        <div class="col-12 col-md-4">
                                            <label for="reporterName" class="form-label">Nama Pegawai</label>
                                            <input type="text" class="form-control" id="reporterName" value="<?= e((string) ($reporter['fullname'] ?? '')) ?>" readonly>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="reporterPosition" class="form-label">Jawatan</label>
                                            <input type="text" class="form-control" id="reporterPosition" value="<?= e((string) ($reporter['position'] ?? '')) ?>" readonly>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="reportDate" class="form-label">Tarikh Penghantaran Laporan</label>
                                            <input type="text" class="form-control" id="reportDate" value="<?= e(date('d/m/Y', $reportedOn)) ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="isisa-choice-group" role="group" aria-label="Akuan pegawai pelaksana">
                                        <label class="isisa-check" for="reportDeclaration">
                                            <input type="checkbox" id="reportDeclaration" name="report_declaration" value="1"<?= $declared ? ' checked' : '' ?><?= $lock ?>>
                                            <span class="isisa-check-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5.5 12.5l4.2 4.2L18.5 8"/></svg></span>
                                            <span class="isisa-check-label">Akuan: Saya mengesahkan bahawa maklumat yang dikemukakan adalah benar dan tepat.</span>
                                        </label>
                                    </div>
                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 mt-3 border-top">
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto" data-tab-prev><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali</span></button>
                                        <?php if (!$locked): ?>
                                            <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-tab-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <?php endif; ?>
                                        <?php if (!$locked): ?>
                                            <button type="submit" name="action" value="submit_report" class="btn btn-primary toolbar-ctl" data-confirm="submitReport"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar Laporan</span></button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </section>
                        </div>
                        </form>
                    </div>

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
    <!-- Gambar: setiap ruang ada butang pilih sendiri. Papar pratonton dan semak saiz -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const grid = document.getElementById('photoGrid');
            const add  = document.getElementById('photoAdd');
            if (!grid || !add) return;

            const empty    = '<i class="bi bi-image text-muted fs-2" aria-hidden="true"></i>';
            const maxEach  = <?= PROGRAM_PHOTO_BYTES ?>;
            const maxTotal = 35 * 1024 * 1024;
            const maxCount = <?= PROGRAM_PHOTO_MAX ?>;
            const slots    = () => Array.from(grid.querySelectorAll('[data-photo-slot]'));
            const files    = () => slots().map(s => s.querySelector('[data-photo-file]').files[0]).filter(Boolean);

            const addSlot = function () {
                const n = slots().length, label = n + 1;
                const slot = document.createElement('div');
                slot.className = 'col-12 col-sm-6 col-lg-4';
                slot.setAttribute('data-photo-slot', '');
                slot.innerHTML = '<div class="border rounded-3 p-2 h-100">'
                    + '<div class="rounded-2 overflow-hidden d-flex align-items-center justify-content-center mb-2" style="height: 130px; background: #f3f5f3;" data-photo-preview>' + empty + '</div>'
                    + '<input type="file" class="d-none" name="photos[' + n + ']" accept=".jpg,.jpeg,.png" data-photo-file>'
                    + '<div class="d-flex gap-2 mb-2">'
                    + '<button type="button" class="btn btn-sm toolbar-ctl toolbar-ctl-outline flex-grow-1" data-photo-pick><i class="bi bi-upload" aria-hidden="true"></i><span>Pilih Gambar</span></button>'
                    + '<button type="button" class="btn btn-sm toolbar-ctl toolbar-ctl-outline d-none" data-photo-clear aria-label="Buang gambar ' + label + '"><i class="bi bi-x-lg" aria-hidden="true"></i></button>'
                    + '</div>'
                    + '<input type="text" class="form-control mb-2" maxlength="255" name="new_caption[' + n + ']" placeholder="Keterangan gambar ' + label + '" aria-label="Keterangan gambar ' + label + '">'
                    + '<input type="datetime-local" class="form-control" name="new_taken_at[' + n + ']" aria-label="Tarikh dan masa gambar ' + label + '">'
                    + '</div>';
                grid.appendChild(slot);
            };

            // Pratonton ruang: gambar yang dipilih, atau ikon kosong
            const render = function (slot) {
                const file = slot.querySelector('[data-photo-file]').files[0];
                const box  = slot.querySelector('[data-photo-preview]');
                slot.querySelector('[data-photo-clear]').classList.toggle('d-none', !file);
                slot.querySelector('[data-photo-pick] span').textContent = file ? 'Tukar Gambar' : 'Pilih Gambar';
                if (!file) { box.innerHTML = empty; return; }
                const img = document.createElement('img');
                img.onload = () => URL.revokeObjectURL(img.src);
                img.src = URL.createObjectURL(file);
                img.alt = file.name;
                img.className = 'w-100 h-100';
                img.style.objectFit = 'cover';
                box.replaceChildren(img);
            };

            grid.addEventListener('click', function (e) {
                const slot = e.target.closest('[data-photo-slot]');
                if (!slot) return;
                if (e.target.closest('[data-photo-pick]')) slot.querySelector('[data-photo-file]').click();
                if (e.target.closest('[data-photo-clear]')) { slot.querySelector('[data-photo-file]').value = ''; render(slot); }
            });

            grid.addEventListener('change', function (e) {
                if (!e.target.matches('[data-photo-file]')) return;
                const slot = e.target.closest('[data-photo-slot]');
                // PHP menolak keseluruhan borang jika terlalu besar: semak dahulu di sini
                const all = files();
                if (all.some(f => f.size > maxEach) || all.reduce((sum, f) => sum + f.size, 0) > maxTotal) {
                    e.target.value = '';
                    toastr?.error('Maksimum 5 MB setiap gambar dan 35 MB sekali muat naik.');
                }
                render(slot);
            });

            add.addEventListener('click', function () {
                if (slots().length >= maxCount) { toastr?.error('Maksimum ' + maxCount + ' gambar.'); return; }
                addSlot();
                grid.lastElementChild.querySelector('[data-photo-pick]').focus();
            });

            // "Set Semula" mengosongkan pilihan fail: kemas kini paparan dan buang ruang tambahan
            add.closest('.tab-pane').querySelector('[data-tab-reset]')?.addEventListener('click', () => setTimeout(() => {
                slots().forEach((slot, i) => { if (i >= <?= PROGRAM_PHOTO_MIN ?>) slot.remove(); else render(slot); });
            }));
        });
    </script>
    <!-- Semak sebelum "Hantar Laporan": isian dan gambar tidak hilang. Pelayan tetap menyemak semula. -->
    <script>
        // Didaftarkan sebelum popup pengesahan (confirm-dialogs.js), jadi boleh menahannya
        document.addEventListener('DOMContentLoaded', function () {
            const form   = document.getElementById('reportForm');
            const button = form?.querySelector('button[value="submit_report"]');
            if (!button) return;

            // [indeks tab, medan untuk difokus, mesej] bagi masalah pertama, atau null
            const problem = function () {
                const f      = form.elements;
                const done   = f.actual_status.value === '<?= (int) $status['COMPLETED'] ?>';
                const photoInputs = Array.from(document.querySelectorAll('[data-photo-file]'));
                const photos = photoInputs.filter(i => i.files.length).length;

                if (!f.actual_status.value) return [0, f.actual_status, 'Sila pilih Status Pelaksanaan.'];
                if (done) {
                    for (const name of ['actual_date', 'actual_time_start', 'actual_time_end', 'actual_location']) {
                        if (!f[name].value.trim()) return [0, f[name], 'Sila isi tarikh, masa dan lokasi sebenar.'];
                    }
                    if (f.actual_time_end.value <= f.actual_time_start.value) return [0, f.actual_time_end, 'Masa Tamat Sebenar mestilah selepas Masa Mula Sebenar.'];
                    if (!(Number(f.actual_participants.value) >= 1)) return [0, f.actual_participants, 'Sila isi Jumlah Peserta Sebenar.'];
                }
                if (!f.actual_summary.value.trim()) return [1, f.actual_summary, 'Sila isi ringkasan pelaksanaan sebenar.'];
                if (done && !form.querySelector('[name="objective_achieved"]:checked')) return [2, form.querySelector('[name="objective_achieved"]'), 'Sila pilih Objektif Tercapai.'];
                if (done && photos < <?= PROGRAM_PHOTO_MIN ?>) return [3, (photoInputs.find(i => !i.files.length)?.closest('[data-photo-slot]') ?? document).querySelector('[data-photo-pick]'), 'Sila pilih sekurang-kurangnya <?= PROGRAM_PHOTO_MIN ?> gambar (sekarang ' + photos + ').'];
                if (!f.report_declaration.checked) return [4, f.report_declaration, 'Sila tandakan Akuan Pegawai Pelaksana.'];
                return null;
            };

            button.addEventListener('click', function (e) {
                const found = problem();
                if (!found) return; // lengkap: popup "Hantar Laporan?" diteruskan

                e.preventDefault();
                e.stopImmediatePropagation();
                const [tab, field, message] = found;
                document.querySelectorAll('#pageTabs .nav-link')[tab]?.click();
                field.focus();
                toastr?.error('Laporan belum dihantar. ' + message);
            });
        });
    </script>
    <!-- Peratus kehadiran: jumlah sebenar / jumlah sasaran x 100% -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('actualParticipants');
            const cell  = document.getElementById('participantPercent');
            const badge = document.getElementById('participantAchievement');
            const target = <?= $planTarget ?>;
            if (!input || !cell || !badge) return;

            const update = function () {
                const percent = /^\d+$/.test(input.value) && target > 0 ? Math.round(Number(input.value) / target * 100) : null;
                cell.textContent = badge.textContent = percent === null ? '-' : percent + '%';
                badge.className = 'badge-status badge-status-' + (percent === null ? 'neutral' : (percent >= 100 ? 'success' : 'warning'));
            };

            input.addEventListener('input', update);
            // "Set Semula" memulangkan nilai asal: kira semula selepasnya
            input.closest('.tab-pane').querySelector('[data-tab-reset]')?.addEventListener('click', () => setTimeout(update));
        });
    </script>
    <!-- Messages from the server (shown once). Simpanan ditolak: buka tab yang bermasalah -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof toastr !== 'undefined') {
                <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
                <?php endforeach; ?>
            }
            document.querySelectorAll('#pageTabs .nav-link')[<?= (int) ($old['tab'] ?? 0) ?>]?.click();
        });
    </script>

</body>

</html>