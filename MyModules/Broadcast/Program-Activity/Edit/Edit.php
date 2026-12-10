<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic: buat masa ini guna semula logik Lihat Program (EditController.php menyusul)
require_once dirname(__DIR__) . '/View-Program/ViewProgramController.php';
$view = handleViewProgram();
$program = $view['program'];

// Kemaskini hanya untuk program yang telah diluluskan (sama seperti ikon pensel di Senarai Program)
if ((int) $program['status_id'] !== (int) config('app.status')['APPROVED']) {
    respondError(403, 'Hanya program yang telah diluluskan boleh dikemaskini.');
}

// A value of the program, ready to print inside a field
$val = static fn(string $key): string => e((string) ($program[$key] ?? ''));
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

                    <!-- Pengesahan: Disediakan / Disemak / Disahkan Oleh (UI sahaja, ruang kosong) -->
                    <div class="col-12">
                        <div class="isisa-card p-3 p-md-4">
                            <div class="row g-3 g-md-4">
                                <?php
                                // Disediakan Oleh: pengguna yang mencipta program. Disemak / Disahkan: belum ada data, kekal kosong.
                                $signBlocks = [
                                    'Disediakan Oleh:' => [
                                        'Nama'    => (string) ($program['preparer_name'] ?? ''),
                                        'Jawatan' => (string) ($program['preparer_position'] ?? ''),
                                        'Tarikh'  => formatDate((string) ($program['created_at'] ?? '')),
                                    ],
                                    'Disemak Oleh:'   => ['Nama' => '', 'Jawatan' => '', 'Tarikh' => ''],
                                    'Disahkan Oleh:'  => ['Nama' => '', 'Jawatan' => '', 'Tarikh' => ''],
                                ];
                                ?>
                                <?php foreach ($signBlocks as $signTitle => $signFields): ?>
                                    <div class="col-12 col-md-4">
                                        <div class="fw-semibold mb-3"><?= e($signTitle) ?></div>
                                        <?php foreach ($signFields as $signLabel => $signValue): ?>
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
                        <div class="tab-content animate-in delay-2">
                            <section class="tab-pane active" id="tabMaklumat" role="tabpanel" aria-labelledby="tabMaklumatBtn" tabindex="0">
                                <div class="isisa-card p-3 p-md-4">
                                    <?php
                                    // Nilai "Dirancang" daripada Bahagian A. Nilai "Sebenar" bermula sama (UI sahaja, logik simpan menyusul)
                                    $planDate   = date('Y-m-d', strtotime((string) $program['program_date']));
                                    $planStart  = substr((string) $program['program_time_start'], 0, 5);
                                    $planEnd    = substr((string) $program['program_time_end'], 0, 5);
                                    $planTarget = (int) ($program['participants'] ?? 0);
                                    ?>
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
                                                    <td><input type="date" class="form-control" id="actualDate" value="<?= e($planDate) ?>"></td>
                                                </tr>
                                                <tr>
                                                    <td>Masa Mula Sebenar</td>
                                                    <td class="text-muted"><?= e($planStart) ?></td>
                                                    <td><input type="time" class="form-control" id="actualStartTime" value="<?= e($planStart) ?>"></td>
                                                </tr>
                                                <tr>
                                                    <td>Masa Tamat Sebenar</td>
                                                    <td class="text-muted"><?= e($planEnd) ?></td>
                                                    <td><input type="time" class="form-control" id="actualEndTime" value="<?= e($planEnd) ?>"></td>
                                                </tr>
                                                <tr>
                                                    <td>Lokasi Sebenar</td>
                                                    <td class="text-muted" style="white-space: pre-line;"><?= displayValue($program['program_location']) ?></td>
                                                    <td><textarea class="form-control" id="actualLocation" rows="2"><?= $val('program_location') ?></textarea></td>
                                                </tr>
                                                <tr>
                                                    <td>Status Pelaksanaan</td>
                                                    <td class="text-muted">-</td>
                                                    <td>
                                                        <select class="form-select" id="actualStatus">
                                                            <option value="">Pilih status</option>
                                                            <option>Selesai</option>
                                                            <option>Ditangguhkan</option>
                                                            <option>Dibatalkan</option>
                                                        </select>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td>Jumlah Peserta Sebenar</td>
                                                    <td class="text-muted">Sasaran: <?= e((string) $planTarget) ?></td>
                                                    <td><input type="number" class="form-control" id="actualParticipants" min="0" placeholder="Masukkan jumlah peserta"></td>
                                                </tr>
                                                <tr>
                                                    <td>Perbezaan Sasaran dan Kehadiran</td>
                                                    <td class="text-muted">Dijana secara automatik</td>
                                                    <td><span class="text-muted">-</span></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </section>
                            <section class="tab-pane" id="tabButiran" role="tabpanel" aria-labelledby="tabButiranBtn" tabindex="0">
                                <div class="isisa-card p-3 p-md-4">
                                    <h3 class="h6 fw-semibold mb-3">B2. Butiran Pelaksanaan Program</h3>

                                    <!-- Ringkasan pelaksanaan sebenar -->
                                    <label for="actualSummary" class="form-label fw-medium">Ringkasan pelaksanaan sebenar</label>
                                    <p class="text-muted small mb-2">Nyatakan perjalanan program dari awal hingga tamat. Masukkan input hasil/impak/manfaat daripada program yang dilaksanakan.</p>
                                    <textarea class="form-control mb-4" id="actualSummary" rows="4" placeholder="Taip ringkasan pelaksanaan..."></textarea>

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
                                                <?php if ($view['activities'] === []): ?>
                                                    <tr>
                                                        <td colspan="4" class="text-center text-muted py-3">Tiada aktiviti dalam Bahagian A.</td>
                                                    </tr>
                                                <?php endif; ?>
                                                <?php foreach ($view['activities'] as $i => $text): ?>
                                                    <tr>
                                                        <td class="text-muted"><?= e($i + 1) ?></td>
                                                        <td style="white-space: pre-line;"><?= e($text) ?></td>
                                                        <td>
                                                            <select class="form-select" aria-label="Status pelaksanaan aktiviti <?= e($i + 1) ?>">
                                                                <option>Selesai</option>
                                                                <option>Tidak dilaksanakan</option>
                                                            </select>
                                                        </td>
                                                        <td><input type="text" class="form-control" placeholder="Catatan (jika ada)" aria-label="Catatan aktiviti <?= e($i + 1) ?>"></td>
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
                                                <?php if ($view['agencies'] === []): ?>
                                                    <tr>
                                                        <td colspan="2" class="text-center text-muted py-3">Tiada agensi dalam Bahagian A.</td>
                                                    </tr>
                                                <?php endif; ?>
                                                <?php foreach ($view['agencies'] as $i => $row): ?>
                                                    <tr>
                                                        <td><?= displayValue($row['program_agency_name']) ?></td>
                                                        <td><textarea class="form-control" rows="2" placeholder="Nyatakan penglibatan sebenar" aria-label="Penglibatan sebenar agensi <?= e($i + 1) ?>"></textarea></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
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
                                                    <input type="radio" name="objective_achieved" id="objectiveYes" value="YES">
                                                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                    <span class="isisa-check-label">Ya</span>
                                                </label>
                                                <label class="isisa-radio is-tile" for="objectivePartial">
                                                    <input type="radio" name="objective_achieved" id="objectivePartial" value="PARTIAL">
                                                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                    <span class="isisa-check-label">Sebahagian</span>
                                                </label>
                                                <label class="isisa-radio is-tile" for="objectiveNo">
                                                    <input type="radio" name="objective_achieved" id="objectiveNo" value="NO">
                                                    <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                    <span class="isisa-check-label">Tidak</span>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-12 col-xl-6">
                                            <label class="form-label fw-medium">Pencapaian Sasaran Peserta <span class="text-muted small fw-normal">(dijana secara automatik)</span></label>
                                            <div><span class="badge-status badge-status-neutral" id="participantAchievement">-</span></div>
                                            <div class="text-muted small mt-1">Sasaran: <?= e((string) ($planTarget ?? 0)) ?> peserta. Dikira apabila jumlah peserta sebenar diisi.</div>
                                        </div>
                                    </div>
                                </div>
                            </section>
                            <section class="tab-pane" id="tabGambar" role="tabpanel" aria-labelledby="tabGambarBtn" tabindex="0">
                                <div class="isisa-card p-3 p-md-4">
                                    <h3 class="h6 fw-semibold mb-1">B4. Gambar Dan Bukti Pelaksanaan</h3>
                                    <p class="text-muted small mb-3">Muat naik gambar program. Minimum 6 gambar. Ruang bagi setiap gambar: keterangan dan tarikh / masa (jika diperlukan).</p>

                                    <!-- Muat naik berbilang gambar: input fail sedia ada (see Components-UI/Form), UI sahaja -->
                                    <div class="mb-3">
                                        <label for="programPhotos" class="form-label">Muat Naik Gambar</label>
                                        <input type="file" class="form-control" id="programPhotos" accept=".jpg,.jpeg,.png" multiple>
                                        <div class="form-text">Minimum 6 gambar. JPG atau PNG. Maksimum 5 MB setiap gambar.</div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-medium small">Gambar dimuat naik</span>
                                        <span class="badge-status badge-status-warning">0 / 6 minimum</span>
                                    </div>
                                    <div class="row g-3">
                                        <?php for ($n = 1; $n <= 6; $n++): ?>
                                            <div class="col-12 col-sm-6 col-lg-4">
                                                <div class="border rounded-3 p-2 h-100">
                                                    <div class="rounded-2 d-flex align-items-center justify-content-center mb-2" style="height: 130px; background: #f3f5f3;">
                                                        <i class="bi bi-image text-muted fs-2" aria-hidden="true"></i>
                                                    </div>
                                                    <input type="text" class="form-control mb-2" placeholder="Keterangan gambar <?= e($n) ?>" aria-label="Keterangan gambar <?= e($n) ?>">
                                                    <input type="datetime-local" class="form-control" aria-label="Tarikh dan masa gambar <?= e($n) ?>">
                                                </div>
                                            </div>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </section>
                            <section class="tab-pane" id="tabPengesahan" role="tabpanel" aria-labelledby="tabPengesahanBtn" tabindex="0">
                                <div class="isisa-card p-3 p-md-4">
                                    <?php $reporter = currentUser(); // Pegawai yang log masuk: nama dan jawatan diisi automatik ?>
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
                                            <input type="text" class="form-control" id="reportDate" value="<?= e(date('d/m/Y')) ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="isisa-choice-group" role="group" aria-label="Akuan pegawai pelaksana">
                                        <label class="isisa-check" for="reportDeclaration">
                                            <input type="checkbox" id="reportDeclaration">
                                            <span class="isisa-check-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5.5 12.5l4.2 4.2L18.5 8"/></svg></span>
                                            <span class="isisa-check-label">Akuan: Saya mengesahkan bahawa maklumat yang dikemukakan adalah benar dan tepat.</span>
                                        </label>
                                    </div>
                                </div>
                            </section>
                        </div>
                    </div>

                    <!-- Butang: Kembali dan kelulusan (UI sahaja, logik belum dibuat) -->
                    <div class="col-12">
                        <div class="isisa-card p-3 p-md-4 d-flex flex-column flex-sm-row flex-sm-wrap justify-content-end gap-2">
                            <a href="<?= e(routeUrl('broadcast-program', $view['listQuery'])) ?>" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali Ke Senarai Program</span></a>
                            <button type="button" class="btn btn-primary toolbar-ctl"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar Laporan</span></button>
                            <?php if (hasRole('SUPERADMIN', 'ADMIN')): // Hantar Kepada Penyemak: ADMIN dan SUPERADMIN
                            ?>
                                <button type="button" class="btn toolbar-ctl btn-soft"><i class="bi bi-person-check" aria-hidden="true"></i><span>Hantar Kepada Penyemak</span></button>
                            <?php endif; ?>
                            <?php if (hasRole('SUPERADMIN', 'REVIEWER')): // Hantar Kepada Pelulus: Penyemak (REVIEWER) dan SUPERADMIN 
                            ?>
                                <button type="button" class="btn toolbar-ctl btn-soft"><i class="bi bi-person-check-fill" aria-hidden="true"></i><span>Hantar Kepada Pelulus</span></button>
                            <?php endif; ?>
                            <?php if (hasRole('SUPERADMIN', 'APPROVER')): // Butang keputusan: Pelulus (APPROVER) dan SUPERADMIN 
                            ?>
                                <button type="button" class="btn toolbar-ctl btn-danger-solid"><i class="bi bi-x-circle" aria-hidden="true"></i><span>Tidak Diluluskan</span></button>
                                <button type="button" class="btn btn-primary toolbar-ctl"><i class="bi bi-check-circle" aria-hidden="true"></i><span>Diluluskan</span></button>
                            <?php endif; ?>
                        </div>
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

</body>

</html>