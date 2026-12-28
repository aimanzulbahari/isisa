<?php

declare(strict_types=1);

/**
 * Bahagian B (tab B1 hingga B6): dikongsi oleh Edit.php (borang) dan View-Program.php (baca sahaja).
 *
 * Perlu sebelum di-include:
 *   $view      data halaman: program, report, reportActivities, reportAgencies, reportPhotos,
 *              submitted, reporter, old, listQuery (lihat handleEditProgram() / handleViewProgram())
 *   $readOnly  (pilihan, lalai false) true = paparan sahaja: tiada borang, semua medan dikunci
 *
 * Menyediakan juga pemboleh ubah yang digunakan oleh skrip Edit.php: $locked, $report, $status, $planTarget ...
 */
$readOnly = $readOnly ?? false;
$program  = $view['program'];

// Bahagian B. Nilai yang dipaparkan: apa yang baru ditaip (simpanan ditolak), kemudian yang
// sudah disimpan, dan untuk laporan baharu nilai "Dirancang" daripada Bahagian A.
$report = $view['report'];
$old    = $view['old'];
$locked = $readOnly || $view['submitted'];  // laporan sudah dihantar (atau paparan sahaja): tidak boleh diubah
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
    <?php if ($readOnly): ?>
        <div id="reportForm">
        <?php else: ?>
            <form method="post" id="reportForm" enctype="multipart/form-data" novalidate action="<?= e(routeUrl('broadcast-program-edit', ['id' => toInt($_GET['id'] ?? 0)] + $view['listQuery'])) ?>">
                <?= csrfField() ?>
                <!-- Butang lalai yang dimatikan: kekunci Enter tidak menghantar laporan -->
                <button type="submit" disabled hidden></button>
            <?php endif; ?>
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
                                        <td><input type="date" class="form-control" id="actualDate" name="actual_date" value="<?= e($actualDate) ?>" <?= $lock ?>></td>
                                    </tr>
                                    <tr>
                                        <td>Masa Mula Sebenar</td>
                                        <td class="text-muted"><?= e($planStart) ?></td>
                                        <td><input type="time" class="form-control" id="actualStartTime" name="actual_time_start" value="<?= e($actualStart) ?>" <?= $lock ?>></td>
                                    </tr>
                                    <tr>
                                        <td>Masa Tamat Sebenar</td>
                                        <td class="text-muted"><?= e($planEnd) ?></td>
                                        <td><input type="time" class="form-control" id="actualEndTime" name="actual_time_end" value="<?= e($actualEnd) ?>" <?= $lock ?>></td>
                                    </tr>
                                    <tr>
                                        <td>Lokasi Sebenar</td>
                                        <td class="text-muted" style="white-space: pre-line;"><?= displayValue($program['program_location']) ?></td>
                                        <td><textarea class="form-control" id="actualLocation" name="actual_location" rows="2" maxlength="255" <?= $lock ?>><?= e($actualLocation) ?></textarea></td>
                                    </tr>
                                    <tr>
                                        <td>Status Pelaksanaan</td>
                                        <td class="text-muted">-</td>
                                        <td>
                                            <select class="form-select" id="actualStatus" name="actual_status" aria-label="Status Pelaksanaan" <?= $lock ?>>
                                                <option value="">Pilih status</option>
                                                <?php foreach ($statusChoices as $value => $text): ?>
                                                    <option value="<?= e((string) $value) ?>" <?= $actualStatus === $value ? ' selected' : '' ?>><?= e($text) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Jumlah Peserta Sebenar</td>
                                        <td class="text-muted">Sasaran: <?= e((string) $planTarget) ?></td>
                                        <td><input type="number" class="form-control" id="actualParticipants" name="actual_participants" min="0" value="<?= e($actualParticipants) ?>" placeholder="Masukkan jumlah peserta" <?= $lock ?>></td>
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
                        <textarea class="form-control mb-4" id="actualSummary" name="actual_summary" rows="4" maxlength="5000" placeholder="Taip ringkasan pelaksanaan..." <?= $lock ?>><?= e($actualSummary) ?></textarea>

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
                                                <select class="form-select" name="activity[<?= e((string) $activityId) ?>][status]" aria-label="Status pelaksanaan aktiviti <?= e($i + 1) ?>" <?= $lock ?>>
                                                    <?php foreach ($activityStatus as $value => $text): ?>
                                                        <option value="<?= e((string) $value) ?>" <?= $chosen === $value ? ' selected' : '' ?>><?= e($text) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control" name="activity[<?= e((string) $activityId) ?>][note]" value="<?= e($note) ?>" maxlength="1000" placeholder="Catatan (jika ada)" aria-label="Catatan aktiviti <?= e($i + 1) ?>" <?= $lock ?>></td>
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
                                    <?php // Laporan baharu: Penglibatan Sebenar diisi awal daripada "Peranan" (Bahagian A, A3), boleh diubah ?>
                                    <?php foreach ($view['reportAgencies'] as $i => $row): ?>
                                        <?php $agencyId = (int) $row['program_partnership_agency_id']; ?>
                                        <tr>
                                            <td><?= displayValue($row['program_agency_name']) ?></td>
                                            <td><textarea class="form-control" name="agency[<?= e((string) $agencyId) ?>]" rows="2" maxlength="1000" placeholder="Nyatakan penglibatan sebenar" aria-label="Penglibatan sebenar agensi <?= e($i + 1) ?>" <?= $lock ?>><?= e((string) ($old['agency'][$agencyId] ?? $row['actual_involvement'] ?? ($locked ? '' : $row['program_role_description']) ?? '')) ?></textarea></td>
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
                                        <input type="radio" name="objective_achieved" id="objectiveYes" value="<?= e((string) $status['YES']) ?>" <?= $objective === $status['YES'] ? ' checked' : '' ?><?= $lock ?>>
                                        <span class="isisa-radio-dot" aria-hidden="true"></span>
                                        <span class="isisa-check-label">Ya</span>
                                    </label>
                                    <label class="isisa-radio is-tile" for="objectivePartial">
                                        <input type="radio" name="objective_achieved" id="objectivePartial" value="<?= e((string) $status['PARTIAL']) ?>" <?= $objective === $status['PARTIAL'] ? ' checked' : '' ?><?= $lock ?>>
                                        <span class="isisa-radio-dot" aria-hidden="true"></span>
                                        <span class="isisa-check-label">Sebahagian</span>
                                    </label>
                                    <label class="isisa-radio is-tile" for="objectiveNo">
                                        <input type="radio" name="objective_achieved" id="objectiveNo" value="<?= e((string) $status['NO']) ?>" <?= $objective === $status['NO'] ? ' checked' : '' ?><?= $lock ?>>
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
                        <p class="text-muted small mb-3">Muat naik gambar program. Minimum 6 gambar. Ruang bagi setiap gambar: keterangan (jika diperlukan).</p>

                        <!-- Setiap ruang ada butang pilih sendiri: disimpan apabila "Draf" atau "Hantar Laporan" ditekan -->
                        <?php if (!$locked): ?>
                            <div class="form-text mb-3">Tekan Pilih Gambar pada setiap ruang. JPG atau PNG, maksimum 5 MB setiap gambar. Gambar dimuat naik apabila anda menekan Draf atau Hantar Laporan.</div>
                        <?php endif; ?>

                        <?php $photoCount = count($view['reportPhotos']); ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-medium small">Gambar dimuat naik</span>
                            <span class="badge-status badge-status-<?= $photoCount >= PROGRAM_PHOTO_MIN ? 'success' : 'warning' ?>"><?= e($photoCount . ' / ' . PROGRAM_PHOTO_MIN) ?> minimum</span>
                        </div>
                        <div class="row g-3" id="photoGrid">
                            <!-- Gambar yang sudah disimpan: baca sahaja selepas dihantar; semasa draf boleh diubah atau dibuang -->
                            <?php foreach ($view['reportPhotos'] as $i => $photo): ?>
                                <?php
                                $photoUrl = routeUrl('broadcast-program-photo', ['id' => (int) $photo['program_implementation_photo_id']]);
                                ?>
                                <div class="col-12 col-sm-6 col-lg-4"<?= $locked ? '' : ' data-saved-photo' ?>>
                                    <div class="border rounded-3 p-2 h-100">
                                        <a href="<?= e($photoUrl) ?>" target="_blank" rel="noopener" class="d-block mb-2">
                                            <img src="<?= e($photoUrl) ?>" alt="Gambar <?= e($i + 1) ?>" class="w-100 rounded-2" style="height: 130px; object-fit: cover;">
                                        </a>
                                        <?php if ($locked): ?>
                                            <input type="text" class="form-control" value="<?= e((string) ($photo['photo_caption'] ?? '')) ?>" aria-label="Keterangan gambar <?= e($i + 1) ?>" disabled>
                                        <?php else: ?>
                                            <?php $photoId = (int) $photo['program_implementation_photo_id']; ?>
                                            <input type="checkbox" class="d-none" name="photo[<?= e((string) $photoId) ?>][remove]" value="1" data-photo-remove-flag>
                                            <button type="button" class="btn btn-sm toolbar-ctl toolbar-ctl-outline w-100 mb-2" data-photo-remove><i class="bi bi-x-lg" aria-hidden="true"></i><span>Buang Gambar</span></button>
                                            <input type="text" class="form-control" name="photo[<?= e((string) $photoId) ?>][caption]" maxlength="255" value="<?= e((string) ($photo['photo_caption'] ?? '')) ?>" placeholder="Keterangan gambar <?= e($i + 1) ?>" aria-label="Keterangan gambar <?= e($i + 1) ?>">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <!-- Ruang untuk gambar baharu (cukupkan 6). photos[n] dan new_caption[n] ialah satu ruang -->
                            <?php for ($n = 0; !$locked && $n < PROGRAM_PHOTO_MIN - $photoCount; $n++): ?>
                                <div class="col-12 col-sm-6 col-lg-4" data-photo-slot>
                                    <div class="border rounded-3 p-2 h-100">
                                        <div class="rounded-2 overflow-hidden d-flex align-items-center justify-content-center mb-2" style="height: 130px; background: #f3f5f3;" data-photo-preview>
                                            <i class="bi bi-image text-muted fs-2" aria-hidden="true"></i>
                                        </div>
                                        <input type="file" class="d-none" name="photos[<?= e((string) $n) ?>]" accept=".jpg,.jpeg,.png" data-photo-file>
                                        <div class="d-flex gap-2 mb-2">
                                            <button type="button" class="btn btn-sm toolbar-ctl toolbar-ctl-outline flex-grow-1" data-photo-pick><i class="bi bi-upload" aria-hidden="true"></i><span>Pilih Gambar</span></button>
                                            <button type="button" class="btn btn-sm toolbar-ctl toolbar-ctl-outline d-none" data-photo-clear aria-label="Buang gambar <?= e($photoCount + $n + 1) ?>"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                                        </div>
                                        <input type="text" class="form-control" name="new_caption[<?= e((string) $n) ?>]" maxlength="255" placeholder="Keterangan gambar <?= e($photoCount + $n + 1) ?>" aria-label="Keterangan gambar <?= e($photoCount + $n + 1) ?>">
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
                                <input type="checkbox" id="reportDeclaration" name="report_declaration" value="1" <?= $declared ? ' checked' : '' ?><?= $lock ?>>
                                <span class="isisa-check-box" aria-hidden="true"><svg viewBox="0 0 24 24">
                                        <path d="M5.5 12.5l4.2 4.2L18.5 8" />
                                    </svg></span>
                                <span class="isisa-check-label">Akuan: Saya mengesahkan bahawa maklumat yang dikemukakan adalah benar dan tepat.</span>
                            </label>
                        </div>
                        <!-- Disediakan (penghantar laporan) / Disemak (Reviewer) / Diluluskan (Approver). Kosong = belum dibuat -->
                        <div class="row g-3 g-md-4 pt-3 mt-3 border-top">
                            <?php foreach (['Disediakan Oleh:' => $view['reporter'] ?? null, 'Disemak Oleh:' => $view['reportReviewer'] ?? null,
                                        'Diluluskan Oleh:' => $view['reportApprover'] ?? null] as $signTitle => $signer): ?>
                                    <?php
                                    // Draf / belum dihantar: ketiga-tiga ruang kosong
                                    $signer = $view['submitted'] ? $signer : null;
                                    $signValues = [
                                        'Nama'    => (string) ($signer['fullname'] ?? ''),
                                        'Jawatan' => (string) ($signer['position'] ?? ''),
                                        'Tarikh'  => $signer !== null ? formatDate((string) $signer['created_at']) : '',
                                    ];
                                    ?>
                                <div class="col-12 col-md-4">
                                    <div class="fw-semibold mb-3"><?= e($signTitle) ?></div>
                                    <?php foreach ($signValues as $signLabel => $signValue): ?>
                                        <div class="d-flex align-items-end gap-2 mb-3">
                                            <span class="text-muted small flex-shrink-0" style="width: 64px;"><?= e($signLabel) ?></span>
                                            <span class="text-muted small">:</span>
                                            <span class="flex-grow-1 border-bottom small" style="min-height: 1.4rem;"><?= e($signValue) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 mt-3 border-top">
                            <button type="button" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto" data-tab-prev><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali</span></button>
                            <?php if (!$locked): ?>
                                <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-tab-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                            <?php endif; ?>
                            <?php // Laporan Disemak: REVIEWER dan SUPERADMIN, paparan View-Program sahaja, selepas laporan dihantar (belum disemak)
                            if ($readOnly && hasRole('SUPERADMIN', 'REVIEWER') && $view['reportStatusId'] === (int) config('app.status')['REPORT_UPDATED']): ?>
                                <form method="post" id="reviewReportForm" action="<?= e(routeUrl('broadcast-program-view', ['id' => toInt($_GET['id'] ?? 0)] + $view['listQuery'])) ?>">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="review_report">
                                    <button type="button" class="btn btn-primary toolbar-ctl w-100" data-confirm="reviewReport"><i class="bi bi-person-check" aria-hidden="true"></i><span>Laporan Disemak</span></button>
                                </form>
                            <?php endif; ?>
                            <?php // Pelaporan Diluluskan: APPROVER dan SUPERADMIN, paparan View-Program sahaja, selepas laporan disemak
                            if ($readOnly && hasRole('SUPERADMIN', 'APPROVER') && $view['reportStatusId'] === (int) config('app.status')['REPORT_REVIEW']): ?>
                                <form method="post" id="approveReportForm" action="<?= e(routeUrl('broadcast-program-view', ['id' => toInt($_GET['id'] ?? 0)] + $view['listQuery'])) ?>">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="approve_report">
                                    <button type="button" class="btn btn-primary toolbar-ctl w-100" data-confirm="approveReport"><i class="bi bi-file-earmark-check" aria-hidden="true"></i><span>Pelaporan Diluluskan</span></button>
                                </form>
                            <?php endif; ?>
                            <?php if (!$locked): ?>
                                <button type="submit" name="action" value="save_draft" class="btn toolbar-ctl toolbar-ctl-outline" id="btnDraftReport"><i class="bi bi-floppy" aria-hidden="true"></i><span>Draf</span></button>
                                <button type="submit" name="action" value="submit_report" class="btn btn-primary toolbar-ctl" data-confirm="submitReport"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar Laporan</span></button>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            </div>
            <?php if ($readOnly): ?>
        </div><?php else: ?></form><?php endif; ?>

</div>