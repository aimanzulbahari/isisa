<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 3) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ProgramActivityController.php)
require_once __DIR__ . '/ProgramActivityController.php';
$view = handleProgramDashboard();
$stats = $view['stats'];

// Attribute of a chart canvas: the data as JSON, or "data-empty" (shows "Tiada data")
$chartAttr = static fn (?array $chart): string => $chart === null
    ? 'data-empty'
    : 'data-chart="' . e((string) json_encode($chart, JSON_UNESCAPED_UNICODE)) . '"';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Program &amp; Aktiviti</title>

    <!-- Favicon (see src/components/favicon.php) -->
    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <!-- Font: Inter (local file, see public/library/font-library.php) -->
    <?= fontLibrary('dashboard') ?>
    <!-- Libraries: Bootstrap, Bootstrap Icons, Select2, SweetAlert2, Toastr (see public/library/css-library.php) -->
    <?= cssLibrary('dashboard', 'fullcalendar') ?>
    <!-- Page styles: must come AFTER the libraries so they can override them -->
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <!-- ======================================================================== SIDEBAR ======================================================================== -->
        <!-- Sidebar Desktop + Mobile (see src/layout/sidebar.php) -->
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>
        <!-- ======================================================================== MAIN ======================================================================== -->
        <div class="main-container">
            <!-- ====================================================================== HEADER ====================================================================== -->
            <?php require SRC_PATH . '/layout/header.php'; ?>
            <!-- ====================================================================== MAIN CONTENT ====================================================================== -->
            <main class="content-area">
                <section class="welcome-banner mb-4 animate-in delay-1" aria-label="Alu-aluan Pengguna">
                    <div class="position-relative" style="z-index: 1;">
                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                            <div>
                                <!-- PHP: Nama pengguna di bawah ialah placeholder. Gantikan dengan sesi PHP & lindungi dengan htmlspecialchars($_SESSION['nama'], ENT_QUOTES, 'UTF-8') -->
                                <h2 class="welcome-title">
                                    Kalendar Program Dan Aktiviti
                                </h2>
                                <p class="mb-0 text-white text-opacity-75" style="font-size: 0.925rem;">
                                    Berikut jadual program dan aktiviti yang akan datang.
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Kad Statistik (Grid: 4 lajur desktop, 2 lajur tablet, 1 lajur mobile) -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan Statistik Program">
                    <div class="col-12 col-sm-6 col-xl-3 animate-in delay-1">
                        <div class="isisa-card stat-card d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div class="stat-icon-circle">
                                    <i class="bi bi-calendar-event" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value tabular-nums mb-1"><?= e(number_format($stats['total'])) ?></div>
                                <div class="stat-label">Jumlah Program</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3 animate-in delay-2">
                        <div class="isisa-card stat-card d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div class="stat-icon-circle">
                                    <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value tabular-nums mb-1"><?= e(number_format($stats['upcoming'])) ?></div>
                                <div class="stat-label">Program Akan Datang</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3 animate-in delay-3">
                        <div class="isisa-card stat-card d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div class="stat-icon-circle">
                                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value tabular-nums mb-1"><?= e(number_format($stats['finished'])) ?></div>
                                <div class="stat-label">Program Selesai</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3 animate-in delay-4">
                        <div class="isisa-card stat-card d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div class="stat-icon-circle">
                                    <i class="bi bi-people" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div>
                                <div class="stat-value tabular-nums mb-1"><?= e(number_format($stats['participants'])) ?></div>
                                <div class="stat-label">Jumlah Penyertaan</div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Kalendar Program & Aktiviti (FullCalendar, lihat program-calendar.js) -->
                <section class="row g-3 g-lg-4" aria-label="Kalendar Program Dan Aktiviti">
                    <div class="col-12 col-xl-8 animate-in delay-2">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h3 class="h6 fw-semibold mb-1">Kalendar Program</h3>
                                    <p class="text-muted small mb-0">Paparan bulan, minggu dan senarai bagi program serta aktiviti</p>
                                </div>
                                <!-- Petunjuk warna: sama dengan PROGRAM_COLOR dan HOLIDAY_COLOR dalam program-calendar.js -->
                                <ul class="list-inline small mb-0" aria-label="Petunjuk warna kalendar">
                                    <li class="list-inline-item"><i class="bi bi-circle-fill me-1" style="color: #386641; font-size: 10px;" aria-hidden="true"></i>Program</li>
                                    <li class="list-inline-item"><i class="bi bi-circle-fill me-1" style="color: #c93b3b; font-size: 10px;" aria-hidden="true"></i>Cuti Umum</li>
                                </ul>
                            </div>

                            <!-- Pembungkus meregang sehingga ke bawah kad; kalendar mengisi ruang ini -->
                            <div class="program-calendar-wrap">
                                <div id="programCalendar" class="program-calendar" aria-label="Kalendar Program Dan Aktiviti" data-events="<?= e((string) json_encode($view['events'], JSON_UNESCAPED_UNICODE)) ?>"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Kad Pautan Pantas (sebelah kanan kalendar) -->
                    <div class="col-12 col-xl-4 d-flex flex-column gap-3 gap-lg-4 animate-in delay-3">
                        <div class="isisa-card p-3 p-md-4">
                            <div class="mb-3">
                                <h3 class="h6 fw-semibold mb-1">Pautan Pantas</h3>
                                <p class="text-muted small mb-0">Capaian pantas ke modul yang kerap digunakan</p>
                            </div>
                            <!-- PHP: Gantikan href dengan laluan modul sebenar -->
                            <nav class="d-flex flex-column gap-2" aria-label="Pautan Pantas">
                                <a href="<?= e(routeUrl('broadcast-program')) ?>" class="quick-link">
                                    <span class="quick-link-icon"><i class="bi bi-calendar-event" aria-hidden="true"></i></span>
                                    <span class="quick-link-text">Senarai Program</span>
                                    <i class="bi bi-chevron-right quick-link-arrow" aria-hidden="true"></i>
                                </a>
                                <a href="<?= e(routeUrl('broadcast-program-new')) ?>" class="quick-link">
                                    <span class="quick-link-icon"><i class="bi bi-plus-circle" aria-hidden="true"></i></span>
                                    <span class="quick-link-text">Daftar Program Baharu</span>
                                    <i class="bi bi-chevron-right quick-link-arrow" aria-hidden="true"></i>
                                </a>
                                <a href="<?= e(routeUrl('announcement')) ?>" class="quick-link">
                                    <span class="quick-link-icon"><i class="bi bi-megaphone" aria-hidden="true"></i></span>
                                    <span class="quick-link-text">Pengumuman</span>
                                    <i class="bi bi-chevron-right quick-link-arrow" aria-hidden="true"></i>
                                </a>
                                <a href="#" class="quick-link">
                                    <span class="quick-link-icon"><i class="bi bi-file-earmark-bar-graph" aria-hidden="true"></i></span>
                                    <span class="quick-link-text">Laporan Program</span>
                                    <i class="bi bi-chevron-right quick-link-arrow" aria-hidden="true"></i>
                                </a>
                                <a href="#" class="quick-link">
                                    <span class="quick-link-icon"><i class="bi bi-question-circle" aria-hidden="true"></i></span>
                                    <span class="quick-link-text">Bantuan &amp; Panduan</span>
                                    <i class="bi bi-chevron-right quick-link-arrow" aria-hidden="true"></i>
                                </a>
                            </nav>
                        </div>

                        <!-- Kad Kiraan Detik: program seterusnya (diisi oleh program-calendar.js) -->
                        <div class="isisa-card p-3 p-md-4 countdown-card" id="programCountdown">
                            <div class="mb-3">
                                <h3 class="h6 fw-semibold mb-1">Program Seterusnya</h3>
                                <p class="text-muted small mb-0">Kiraan detik ke program yang akan datang</p>
                            </div>
                            <div class="countdown-event">
                                <span class="event-info-badge" id="countdownCategory">Program</span>
                                <div class="countdown-title" id="countdownTitle">-</div>
                                <div class="countdown-date" id="countdownDate"><i class="bi bi-calendar-event" aria-hidden="true"></i><span>-</span></div>
                            </div>
                            <div class="countdown-grid" role="timer" aria-live="off" aria-label="Kiraan detik">
                                <div class="countdown-box"><span class="countdown-num tabular-nums" id="cdDays">00</span><span class="countdown-unit">Hari</span></div>
                                <div class="countdown-box"><span class="countdown-num tabular-nums" id="cdHours">00</span><span class="countdown-unit">Jam</span></div>
                                <div class="countdown-box"><span class="countdown-num tabular-nums" id="cdMinutes">00</span><span class="countdown-unit">Minit</span></div>
                                <div class="countdown-box"><span class="countdown-num tabular-nums" id="cdSeconds">00</span><span class="countdown-unit">Saat</span></div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Carta -->
                <section class="row g-3 g-lg-4 mt-0" aria-label="Carta Program Dan Aktiviti">
                    <div class="col-12 col-md-6 col-xl-3 animate-in delay-4">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="mb-3">
                                <h3 class="h6 fw-semibold mb-1">Kategori Program</h3>
                                <p class="text-muted small mb-0">Lima kategori dengan program terbanyak</p>
                            </div>
                            <div class="position-relative flex-grow-1" style="min-height: 300px;">
                                <canvas id="isisaHorizontalBar" <?= $chartAttr($view['charts']['category']) ?> aria-label="Carta Bar Mendatar Kategori Program" role="img"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3 animate-in delay-5">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="mb-3">
                                <h3 class="h6 fw-semibold mb-1">Kumpulan Sasaran</h3>
                                <p class="text-muted small mb-0">Jumlah peserta mengikut kumpulan sasaran</p>
                            </div>
                            <div class="position-relative flex-grow-1" style="min-height: 300px;">
                                <canvas id="isisaPolarArea" <?= $chartAttr($view['charts']['target']) ?> aria-label="Carta Polar Area Peserta Mengikut Kumpulan Sasaran" role="img"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3 animate-in delay-5">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="mb-3">
                                <h3 class="h6 fw-semibold mb-1">Jumlah Peserta</h3>
                                <p class="text-muted small mb-0">Peserta mengikut bulan, <?= e((int) date('Y') - 1) ?> dan <?= e(date('Y')) ?></p>
                            </div>
                            <div class="position-relative flex-grow-1" style="min-height: 300px;">
                                <canvas id="isisaRadar" <?= $chartAttr($view['charts']['participant']) ?> aria-label="Carta Radar Peserta Mengikut Bulan" role="img"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6 col-xl-3 animate-in delay-5">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="mb-3">
                                <h3 class="h6 fw-semibold mb-1">Status Permohonan</h3>
                                <p class="text-muted small mb-0">Pecahan program mengikut status kelulusan</p>
                            </div>
                            <div class="position-relative flex-grow-1" style="min-height: 270px;">
                                <canvas id="isisaStatusPie" <?= $chartAttr($view['charts']['status']) ?> aria-label="Carta Pai Status Kelulusan Program" role="img"></canvas>
                            </div>
                        </div>
                    </div>
                </section>
            </main>
            <!-- ======================================================================
           BAHAGIAN 4: FOOTER (Boleh diasingkan kepada includes/footer.php)
           ====================================================================== -->
            <?php require SRC_PATH . '/layout/footer.php'; ?>
        </div>
    </div>

    <!-- Popup Maklumat Program (dibuka bila acara dalam kalendar diklik; diisi oleh program-calendar.js) -->
    <div class="modal fade" id="eventInfoModal" tabindex="-1" aria-labelledby="eventInfoTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border-radius: var(--isisa-radius-lg); border: 1px solid var(--isisa-border);">
                <!-- align-items-start: butang X kekal di penjuru atas walaupun tajuk panjang -->
                <div class="modal-header border-0 pb-0 align-items-start">
                    <div>
                        <span class="event-info-badge" id="eventInfoCategory">Program</span>
                        <h2 class="modal-title h5 fw-bold mt-2" id="eventInfoTitle">Tajuk Program</h2>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <dl class="event-info-list mb-0">
                        <div class="event-info-row">
                            <dt><i class="bi bi-calendar-event" aria-hidden="true"></i><span>Tarikh</span></dt>
                            <dd id="eventInfoDate">-</dd>
                        </div>
                        <div class="event-info-row">
                            <dt><i class="bi bi-clock" aria-hidden="true"></i><span>Masa</span></dt>
                            <dd id="eventInfoTime">-</dd>
                        </div>
                        <div class="event-info-row">
                            <dt><i class="bi bi-geo-alt" aria-hidden="true"></i><span>Lokasi</span></dt>
                            <dd id="eventInfoLocation">-</dd>
                        </div>
                    </dl>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Butang Kembali ke Atas -->
    <button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <!-- Libraries: jQuery, Bootstrap bundle, Axios, Chart.js, Select2, SweetAlert2, Toastr (see public/library/js-library.php) -->
    <?= jsLibrary('dashboard', 'fullcalendar') ?>
    <!-- Page scripts: type="module" because main.js imports its modules. Must come AFTER the libraries. -->
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>


</body>

</html>