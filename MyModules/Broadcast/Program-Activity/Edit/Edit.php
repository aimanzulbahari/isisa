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

// Bahagian B: nilai dan paparan disediakan oleh src/components/program-report-b.php (dikongsi dengan View-Program.php).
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

                                            <!-- Pengesahan: Disediakan / Disemak / Disahkan Oleh (sama seperti View-Program.php) -->
                                            <div class="col-12">
                                                <div class="isisa-card p-3 p-md-4">
                                                    <div class="row g-3 g-md-4">
                                                        <?php
                                                        // Disediakan Oleh: pengguna yang mencipta program. Disemak Oleh: penyemak yang menghantar
                                                        // kepada pelulus. Disahkan Oleh: pelulus yang membuat keputusan. Kosong = belum dibuat.
                                                        $signFields = static fn(?array $signer): array => [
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

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php require SRC_PATH . '/components/program-report-b.php'; ?>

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
        document.addEventListener('DOMContentLoaded', function() {
            const grid = document.getElementById('photoGrid');
            const add = document.getElementById('photoAdd');
            if (!grid || !add) return;

            const empty = '<i class="bi bi-image text-muted fs-2" aria-hidden="true"></i>';
            const maxEach = <?= PROGRAM_PHOTO_BYTES ?>;
            const maxTotal = 35 * 1024 * 1024;
            const maxCount = <?= PROGRAM_PHOTO_MAX ?>;
            const slots = () => Array.from(grid.querySelectorAll('[data-photo-slot]'));
            const saved = () => Array.from(grid.querySelectorAll('[data-saved-photo]')); // disimpan oleh Draf
            const kept = () => saved().filter(c => !c.querySelector('[data-photo-remove-flag]').checked).length;
            const startSlots = slots().length;
            const files = () => slots().map(s => s.querySelector('[data-photo-file]').files[0]).filter(Boolean);

            const addSlot = function() {
                const n = slots().length,
                    label = saved().length + n + 1;
                const slot = document.createElement('div');
                slot.className = 'col-12 col-sm-6 col-lg-4';
                slot.setAttribute('data-photo-slot', '');
                slot.innerHTML = '<div class="border rounded-3 p-2 h-100">' +
                    '<div class="rounded-2 overflow-hidden d-flex align-items-center justify-content-center mb-2" style="height: 130px; background: #f3f5f3;" data-photo-preview>' + empty + '</div>' +
                    '<input type="file" class="d-none" name="photos[' + n + ']" accept=".jpg,.jpeg,.png" data-photo-file>' +
                    '<div class="d-flex gap-2 mb-2">' +
                    '<button type="button" class="btn btn-sm toolbar-ctl toolbar-ctl-outline flex-grow-1" data-photo-pick><i class="bi bi-upload" aria-hidden="true"></i><span>Pilih Gambar</span></button>' +
                    '<button type="button" class="btn btn-sm toolbar-ctl toolbar-ctl-outline d-none" data-photo-clear aria-label="Buang gambar ' + label + '"><i class="bi bi-x-lg" aria-hidden="true"></i></button>' +
                    '</div>' +
                    '<input type="text" class="form-control" maxlength="255" name="new_caption[' + n + ']" placeholder="Keterangan gambar ' + label + '" aria-label="Keterangan gambar ' + label + '">' +
                    '</div>';
                grid.appendChild(slot);
            };

            // Pratonton ruang: gambar yang dipilih, atau ikon kosong
            const render = function(slot) {
                const file = slot.querySelector('[data-photo-file]').files[0];
                const box = slot.querySelector('[data-photo-preview]');
                slot.querySelector('[data-photo-clear]').classList.toggle('d-none', !file);
                slot.querySelector('[data-photo-pick] span').textContent = file ? 'Tukar Gambar' : 'Pilih Gambar';
                if (!file) {
                    box.innerHTML = empty;
                    return;
                }
                const img = document.createElement('img');
                img.onload = () => URL.revokeObjectURL(img.src);
                img.src = URL.createObjectURL(file);
                img.alt = file.name;
                img.className = 'w-100 h-100';
                img.style.objectFit = 'cover';
                box.replaceChildren(img);
            };

            // Gambar tersimpan: "Buang Gambar" hanya menanda; dipadam apabila Draf / Hantar ditekan
            const renderSaved = function(card) {
                const off = card.querySelector('[data-photo-remove-flag]').checked;
                card.querySelector('a').style.opacity = off ? '.3' : '';
                card.querySelector('[data-photo-remove] span').textContent = off ? 'Batal Buang' : 'Buang Gambar';
                card.querySelector('[type="text"]').disabled = off;
            };

            grid.addEventListener('click', function(e) {
                const card = e.target.closest('[data-saved-photo]');
                if (card && e.target.closest('[data-photo-remove]')) {
                    const flag = card.querySelector('[data-photo-remove-flag]');
                    flag.checked = !flag.checked;
                    renderSaved(card);
                    return;
                }
                const slot = e.target.closest('[data-photo-slot]');
                if (!slot) return;
                if (e.target.closest('[data-photo-pick]')) slot.querySelector('[data-photo-file]').click();
                if (e.target.closest('[data-photo-clear]')) {
                    slot.querySelector('[data-photo-file]').value = '';
                    render(slot);
                }
            });

            grid.addEventListener('change', function(e) {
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

            add.addEventListener('click', function() {
                if (kept() + slots().length >= maxCount) {
                    toastr?.error('Maksimum ' + maxCount + ' gambar.');
                    return;
                }
                addSlot();
                grid.lastElementChild.querySelector('[data-photo-pick]').focus();
            });

            // "Set Semula" mengosongkan pilihan fail: kemas kini paparan dan buang ruang tambahan
            add.closest('.tab-pane').querySelector('[data-tab-reset]')?.addEventListener('click', () => setTimeout(() => {
                slots().forEach((slot, i) => {
                    if (i >= startSlots) slot.remove();
                    else render(slot);
                });
                saved().forEach(renderSaved);
            }));
        });
    </script>
    <!-- Semak sebelum "Hantar Laporan": isian dan gambar tidak hilang. Pelayan tetap menyemak semula. -->
    <script>
        // Didaftarkan sebelum popup pengesahan (confirm-dialogs.js), jadi boleh menahannya
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('reportForm');
            const button = form?.querySelector('button[value="submit_report"]');
            if (!button) return;

            // [indeks tab, medan untuk difokus, mesej] bagi masalah pertama, atau null
            const problem = function() {
                const f = form.elements;
                const done = f.actual_status.value === '<?= (int) $status['COMPLETED'] ?>';
                const photoInputs = Array.from(document.querySelectorAll('[data-photo-file]'));
                const savedKept = document.querySelectorAll('[data-saved-photo] [data-photo-remove-flag]:not(:checked)').length;
                const photos = savedKept + photoInputs.filter(i => i.files.length).length;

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
                if (done && photos < <?= PROGRAM_PHOTO_MIN ?>) return [3, (photoInputs.find(i => !i.files.length)?.closest('[data-photo-slot]')?.querySelector('[data-photo-pick]')) ?? document.getElementById('photoAdd'), 'Sila pilih sekurang-kurangnya <?= PROGRAM_PHOTO_MIN ?> gambar (sekarang ' + photos + ').'];
                if (!f.report_declaration.checked) return [4, f.report_declaration, 'Sila tandakan Akuan Pegawai Pelaksana.'];
                return null;
            };

            button.addEventListener('click', function(e) {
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
        document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById('actualParticipants');
            const cell = document.getElementById('participantPercent');
            const badge = document.getElementById('participantAchievement');
            const target = <?= $planTarget ?>;
            if (!input || !cell || !badge) return;

            const update = function() {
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
        document.addEventListener('DOMContentLoaded', function() {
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