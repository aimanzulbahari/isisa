<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see NewController.php): POST saves and redirects, GET returns the data to show
require_once __DIR__ . '/NewController.php';
$view = handleNewProgram();
$old  = $view['old'];

// What the user typed before (only after a refused save)
$val = static fn(string $key): string => (string) ($old[$key] ?? '');
// The rows of a popup table, as JSON for modules/popup-table.js
$rows = static fn(string $key): string => e(json_encode($old[$key] ?? [], JSON_UNESCAPED_UNICODE));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Daftar Program</title>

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
                            BAHAGIAN A : PENDAFTARAN DAN PERANCANGAN PROGRAM
                        </h2>
                        <p class="mb-0 text-white text-opacity-75" style="font-size: 0.925rem;">
                            Diisi Oleh Pegawai Penyelaras Sebelum Program Dilaksanakan
                        </p>
                    </div>
                </section>

                <div class="dropdown page-tabs-dropdown d-md-none mb-4 animate-in delay-1">
                    <button class="btn toolbar-ctl toolbar-ctl-outline w-100 justify-content-between page-tabs-dropdown-btn" type="button" id="pageTabsDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="d-inline-flex align-items-center gap-2 overflow-hidden"><i class="bi bi-layout-text-sidebar-reverse text-success" aria-hidden="true"></i><span id="pageTabsCurrent" class="text-truncate">Maklumat Asas Program</span></span>
                        <i class="bi bi-chevron-down small" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-custom w-100" aria-labelledby="pageTabsDropdownBtn" id="pageTabsMenu">
                        <li><button type="button" class="dropdown-item text-wrap active" data-tab-index="0">Maklumat Asas Program</button></li>
                        <li><button type="button" class="dropdown-item text-wrap" data-tab-index="1">Sasaran Dan Penglibatan Peserta</button></li>
                        <li><button type="button" class="dropdown-item text-wrap" data-tab-index="2">Agensi Dan Rakan Strategik</button></li>
                        <li><button type="button" class="dropdown-item text-wrap" data-tab-index="3">Objektif Program</button></li>
                        <li><button type="button" class="dropdown-item text-wrap" data-tab-index="4">Ringkasan Perancangan Dan Pelaksanaan Program</button></li>
                        <li><button type="button" class="dropdown-item text-wrap" data-tab-index="5">Maklumat Pengurusan Program (Pilihan)</button></li>
                    </ul>
                </div>

                <!-- Skrin md ke atas: tab biasa -->
                <div class="page-tabs-wrapper d-none d-md-block mb-4 animate-in delay-1">
                    <ul class="nav page-tabs" id="pageTabs" role="tablist" aria-label="Tab halaman">
                        <li class="nav-item" role="presentation"><button type="button" class="nav-link active" id="tabAsasBtn" aria-controls="tabAsas" role="tab" aria-selected="true">Maklumat Asas Program</button></li>
                        <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="tabSasaranBtn" aria-controls="tabSasaran" role="tab" aria-selected="false" tabindex="-1">Sasaran Dan Penglibatan Peserta</button></li>
                        <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="tabAgensiBtn" aria-controls="tabAgensi" role="tab" aria-selected="false" tabindex="-1">Agensi Dan Rakan Strategik</button></li>
                        <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="tabObjektifBtn" aria-controls="tabObjektif" role="tab" aria-selected="false" tabindex="-1">Objektif Program</button></li>
                        <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="tabRingkasanBtn" aria-controls="tabRingkasan" role="tab" aria-selected="false" tabindex="-1">Ringkasan Perancangan Dan Pelaksanaan Program</button></li>
                        <li class="nav-item" role="presentation"><button type="button" class="nav-link" id="tabPengurusanBtn" aria-controls="tabPengurusan" role="tab" aria-selected="false" tabindex="-1">Maklumat Pengurusan Program (Pilihan)</button></li>
                    </ul>
                </div>
                <!-- Section mengikut tab (see modules/page-tabs.js: aria-controls pada tab = id section) -->
                <!-- Satu borang untuk semua section: butang "Hantar" menyimpan kesemuanya sekali -->
                <form id="programForm" method="post" action="<?= e(routeUrl('broadcast-program-new')) ?>" novalidate>
                    <?= csrfField() ?>
                    <div class="tab-content animate-in delay-2">

                        <!-- Section 1: Maklumat Asas Program -->
                        <section class="tab-pane active" id="tabAsas" role="tabpanel" aria-labelledby="tabAsasBtn" tabindex="0">
                            <div class="isisa-card p-3 p-md-4">
                                <div class="mb-3">
                                    <h3 class="h6 fw-semibold mb-1">A1 .Maklumat Asas Program</h3>
                                    <p class="text-muted small mb-0">Butiran utama mengenai program</p>
                                </div>
                                <div class="form-isisa" id="formAsas">
                                    <div class="row g-3 mb-4">
                                        <!-- Selebar penuh pada skrin sederhana supaya nombor rujukan yang panjang tidak terpotong -->
                                        <div class="col-12 col-xl-4">
                                            <label for="programRefNo" class="form-label">ID Program / No. Rujukan Program</label>
                                            <!-- Pratonton nombor seterusnya (berubah ikut kategori). Nombor sebenar diberi semasa disimpan. -->
                                            <input type="text" class="form-control" id="programRefNo" value="<?= e($view['refPreview'][(int) $val('kategori_program')] ?? $view['refPreview'][0]) ?>" data-empty="<?= e($view['refPreview'][0]) ?>" readonly>
                                        </div>
                                        <div class="col-12 col-xl-8">
                                            <label for="programName" class="form-label">Nama Program / Aktiviti</label>
                                            <input type="text" class="form-control" id="programName" name="nama_program" value="<?= e($val('nama_program')) ?>" placeholder="Masukkan nama program / aktiviti" maxlength="255" required>
                                        </div>
                                        <div class="col-12">
                                            <label for="programCategory" class="form-label">Kategori Program</label>
                                            <select class="form-select" id="programCategory" name="kategori_program" required>
                                                <option value="" selected disabled>Pilih kategori program</option>
                                                <?php foreach ($view['categories'] as $opt): ?>
                                                    <option value="<?= e($opt['ref_program_type_id']) ?>" data-ref-no="<?= e($view['refPreview'][(int) $opt['ref_program_type_id']]) ?>" <?= $val('kategori_program') === (string) $opt['ref_program_type_id'] ? 'selected' : '' ?>><?= e($opt['ref_program_type_description']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="programDate" class="form-label">Tarikh Program</label>
                                            <input type="date" class="form-control" id="programDate" name="tarikh_program" value="<?= e($val('tarikh_program')) ?>" required>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label for="programStartTime" class="form-label">Masa Mula</label>
                                            <input type="time" class="form-control" id="programStartTime" name="masa_mula" value="<?= e($val('masa_mula')) ?>" required>
                                        </div>
                                        <div class="col-12 col-sm-6 col-md-4">
                                            <label for="programEndTime" class="form-label">Masa Tamat</label>
                                            <input type="time" class="form-control" id="programEndTime" name="masa_tamat" value="<?= e($val('masa_tamat')) ?>" required>
                                        </div>
                                        <div class="col-12">
                                            <label for="programLocation" class="form-label">Lokasi Program</label>
                                            <textarea class="form-control" id="programLocation" name="lokasi_program" rows="3" placeholder="Masukkan lokasi program" maxlength="255" required><?= e($val('lokasi_program')) ?></textarea>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="programUnit" class="form-label">Bahagian / Unit Bertanggungjawab</label>
                                            <select class="form-select" id="programUnit" name="bahagian_unit">
                                                <option value="">Pilih bahagian / unit</option>
                                                <?php foreach ($view['sections'] as $opt): ?>
                                                    <option value="<?= e($opt['ref_section_id']) ?>" <?= (int) $opt['ref_section_id'] === (int) $val('bahagian_unit') ? 'selected' : '' ?>><?= e($opt['ref_section_name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="programCoordinator" class="form-label">Pegawai Penyelaras</label>
                                            <input type="text" class="form-control" id="programCoordinator" name="pegawai_penyelaras" value="<?= e($val('pegawai_penyelaras')) ?>" placeholder="Masukkan nama pegawai penyelaras" maxlength="150">
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="programExecutor" class="form-label">Pegawai Pelaksana</label>
                                            <input type="text" class="form-control" id="programExecutor" name="pegawai_pelaksana" value="<?= e($val('pegawai_pelaksana')) ?>" placeholder="Masukkan nama pegawai pelaksana" maxlength="150">
                                        </div>
                                    </div>
                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-section-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <button type="button" class="btn btn-primary toolbar-ctl" data-tab-next><span>Seterusnya</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Section 2: Sasaran Dan Penglibatan Peserta -->
                        <section class="tab-pane" id="tabSasaran" role="tabpanel" aria-labelledby="tabSasaranBtn" tabindex="0">
                            <div class="isisa-card p-3 p-md-4">
                                <div class="mb-3">
                                    <h3 class="h6 fw-semibold mb-1">A2. Sasaran Dan Penglibatan Peserta</h3>
                                    <p class="text-muted small mb-0">Kumpulan sasaran dan penyertaan peserta</p>
                                </div>
                                <div class="form-isisa" id="formSasaran">
                                    <div class="row g-3 mb-4">
                                        <div class="col-12">
                                            <fieldset>
                                                <legend class="form-label">Kumpulan Sasaran</legend>
                                                <!-- Radio kotak khas (custom-controls.css): 3 lajur, menegak pada skrin kecil -->
                                                <div class="isisa-choice-row" style="--cols: 3">
                                                    <?php // Pilihan "Lain-Lain" (kod OTHERS) membuka medan teks, see modules/other-option.js 
                                                    ?>
                                                    <?php foreach ($view['targetGroups'] as $opt): $id = (int) $opt['ref_target_group_id']; ?>
                                                        <label class="isisa-radio is-tile" for="targetGroup<?= $id ?>">
                                                            <input type="radio" name="kumpulan_sasaran" id="targetGroup<?= $id ?>" value="<?= $id ?>" <?= $val('kumpulan_sasaran') === (string) $id ? 'checked' : '' ?> <?= $opt['ref_target_group_code'] === 'OTHERS' ? 'data-other-target="targetGroupOtherWrap"' : '' ?> required>
                                                            <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                            <span class="isisa-check-label"><?= e($opt['ref_target_group_description']) ?></span>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                            </fieldset>
                                        </div>
                                        <div class="col-12 d-none" id="targetGroupOtherWrap">
                                            <label for="targetGroupOther" class="form-label">Lain-lain (Sila Nyatakan)</label>
                                            <input type="text" class="form-control" id="targetGroupOther" name="kumpulan_sasaran_lain" value="<?= e($val('kumpulan_sasaran_lain')) ?>" placeholder="Nyatakan kumpulan sasaran" maxlength="255" required disabled>
                                        </div>
                                        <div class="col-12 col-md-12">
                                            <label for="participantTotal" class="form-label">Jumlah Peserta</label>
                                            <input type="number" class="form-control" id="participantTotal" name="jumlah_peserta" value="<?= e($val('jumlah_peserta')) ?>" placeholder="cth: 100" min="1" max="1000000" step="1" inputmode="numeric" required>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto" data-tab-prev><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali</span></button>
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-section-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <button type="button" class="btn btn-primary toolbar-ctl" data-tab-next><span>Seterusnya</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Section 3: Agensi Dan Rakan Strategik -->
                        <section class="tab-pane" id="tabAgensi" role="tabpanel" aria-labelledby="tabAgensiBtn" tabindex="0">
                            <div class="isisa-card p-3 p-md-4">
                                <!-- Tajuk di kiri, butang di kanan (menegak pada skrin kecil) -->
                                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-3">
                                    <div>
                                        <h3 class="h6 fw-semibold mb-1">A3. Agensi Dan Rakan Strategik</h3>
                                        <p class="text-muted small mb-0">Agensi dan rakan yang terlibat dalam program</p>
                                    </div>
                                    <div class="table-toolbar">
                                        <button type="button" class="btn btn-primary toolbar-ctl" data-bs-toggle="modal" data-bs-target="#agencyModal"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Tambah Data</span></button>
                                    </div>
                                </div>
                                <div class="form-isisa" id="formAgensi">
                                    <!-- Baris ditambah oleh JavaScript, see modules/popup-table.js -->
                                    <div class="table-responsive mb-2">
                                        <table class="table table-isisa align-middle" id="agencyTable">
                                            <thead>
                                                <tr>
                                                    <th scope="col" style="width: 60px;">Bil</th>
                                                    <th scope="col">Nama Agensi</th>
                                                    <th scope="col">Rakan Strategik</th>
                                                    <th scope="col">Peranan</th>
                                                    <th scope="col">Penglibatan</th>
                                                    <th scope="col" class="text-center" style="width: 90px;">Tindakan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr data-empty-row>
                                                    <td colspan="6" class="text-center text-muted py-4">Tiada data. Klik "Tambah Data" untuk menambah.</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <!-- Nota kaki jadual -->
                                    <p class="text-muted small mb-4"><i class="bi bi-info-circle me-1" aria-hidden="true"></i><strong>Fungsi Sistem :</strong> Membolehkan pegawai menambah lebih daripada satu agensi atau rakan strategik.</p>

                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto" data-tab-prev><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali</span></button>
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-section-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <button type="button" class="btn btn-primary toolbar-ctl" data-tab-next><span>Seterusnya</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Section 4: Objektif Program -->
                        <section class="tab-pane" id="tabObjektif" role="tabpanel" aria-labelledby="tabObjektifBtn" tabindex="0">
                            <div class="isisa-card p-3 p-md-4">
                                <!-- Tajuk di kiri, butang di kanan (menegak pada skrin kecil) -->
                                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-3">
                                    <div>
                                        <h3 class="h6 fw-semibold mb-1">A4. Objektif Program</h3>
                                        <p class="text-muted small mb-0">Matlamat yang ingin dicapai melalui program</p>
                                    </div>
                                    <div class="table-toolbar">
                                        <button type="button" class="btn btn-primary toolbar-ctl" data-bs-toggle="modal" data-bs-target="#objectiveModal"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Tambah Data</span></button>
                                    </div>
                                </div>
                                <div class="form-isisa" id="formObjektif">
                                    <!-- Baris ditambah oleh JavaScript, see modules/popup-table.js -->
                                    <div class="table-responsive mb-2">
                                        <table class="table table-isisa align-middle" id="objectiveTable">
                                            <thead>
                                                <tr>
                                                    <th scope="col" style="width: 60px;">Bil</th>
                                                    <th scope="col">Objektif Program</th>
                                                    <th scope="col" class="text-center" style="width: 90px;">Tindakan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr data-empty-row>
                                                    <td colspan="3" class="text-center text-muted py-4">Tiada data. Klik "Tambah Data" untuk menambah.</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <p class="text-muted small mb-4"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Maksimum <?= PROGRAM_OBJECTIVE_MAX ?> objektif.</p>

                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto" data-tab-prev><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali</span></button>
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-section-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <button type="button" class="btn btn-primary toolbar-ctl" data-tab-next><span>Seterusnya</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Section 5: Ringkasan Perancangan Dan Pelaksanaan Program -->
                        <section class="tab-pane" id="tabRingkasan" role="tabpanel" aria-labelledby="tabRingkasanBtn" tabindex="0">
                            <div class="isisa-card p-3 p-md-4">
                                <div class="mb-3">
                                    <h3 class="h6 fw-semibold mb-1">A5. Ringkasan Perancangan Dan Pelaksanaan Program</h3>
                                    <p class="text-muted small mb-0">Rumusan perancangan dan pelaksanaan program</p>
                                </div>
                                <div class="form-isisa" id="formRingkasan">
                                    <div class="mb-4">
                                        <label for="programSynopsis" class="form-label">Sinopsis / Penerangan Program</label>
                                        <input type="text" class="form-control" id="programSynopsis" name="sinopsis_program" value="<?= e($val('sinopsis_program')) ?>" placeholder="Masukkan sinopsis / penerangan program" maxlength="1000">
                                    </div>

                                    <!-- Tajuk di kiri, butang di kanan (menegak pada skrin kecil) -->
                                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-3 pt-3 border-top">
                                        <h4 class="h6 fw-semibold mb-0">Pengisian / Aktiviti Yang Dirancang</h4>
                                        <div class="table-toolbar">
                                            <button type="button" class="btn btn-primary toolbar-ctl" data-bs-toggle="modal" data-bs-target="#plannedActivityModal"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Tambah Data</span></button>
                                        </div>
                                    </div>

                                    <!-- Baris ditambah oleh JavaScript, see modules/popup-table.js -->
                                    <div class="table-responsive mb-4">
                                        <table class="table table-isisa align-middle" id="plannedActivityTable">
                                            <thead>
                                                <tr>
                                                    <th scope="col" style="width: 60px;">Bil</th>
                                                    <th scope="col">Pengisian / Aktiviti Yang Dirancang</th>
                                                    <th scope="col" class="text-center" style="width: 90px;">Tindakan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr data-empty-row>
                                                    <td colspan="3" class="text-center text-muted py-4">Tiada data. Klik "Tambah Data" untuk menambah.</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto" data-tab-prev><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali</span></button>
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-section-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <button type="button" class="btn btn-primary toolbar-ctl" data-tab-next><span>Seterusnya</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- Section 6: Maklumat Pengurusan Program (Pilihan) -->
                        <section class="tab-pane" id="tabPengurusan" role="tabpanel" aria-labelledby="tabPengurusanBtn" tabindex="0">
                            <div class="isisa-card p-3 p-md-4">
                                <div class="mb-3">
                                    <h3 class="h6 fw-semibold mb-1">A6. Maklumat Pengurusan Program (Pilihan)</h3>
                                    <p class="text-muted small mb-0">Maklumat tambahan pengurusan program</p>
                                </div>
                                <div class="form-isisa" id="formPengurusan">
                                    <div class="row g-3 mb-4">
                                        <div class="col-12 col-md-6">
                                            <label for="budgetAmount" class="form-label">Anggaran Perbelanjaan (RM)</label>
                                            <div class="input-group">
                                                <span class="input-group-text">RM</span>
                                                <input type="number" class="form-control" id="budgetAmount" name="anggaran_perbelanjaan" value="<?= e($val('anggaran_perbelanjaan')) ?>" placeholder="0.00" min="0" step="0.01" inputmode="decimal">
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label for="budgetSource" class="form-label">Sumber Peruntukan</label>
                                            <input type="text" class="form-control" id="budgetSource" name="sumber_peruntukan" value="<?= e($val('sumber_peruntukan')) ?>" placeholder="Masukkan sumber peruntukan" maxlength="255">
                                        </div>
                                        <div class="col-12">
                                            <div class="form-label" id="approvalStatusLabel">Status Kelulusan</div>
                                            <!-- Radio kotak khas (custom-controls.css): menegak pada skrin kecil -->
                                            <div class="isisa-choice-row" style="--cols: 3" role="radiogroup" aria-labelledby="approvalStatusLabel">
                                                <?php // Program baharu sentiasa "Dalam Proses": pilihan lain dikunci (hanya boleh diubah semasa kelulusan)
                                                $inProgressId = (int) config('app.status')['IN_PROGRESS']; ?>
                                                <?php foreach ($view['approvalStatuses'] as $value => $label): ?>
                                                    <?php $isDefault = (int) $value === $inProgressId; ?>
                                                    <label class="isisa-radio is-tile" for="approvalStatus<?= $value ?>">
                                                        <input type="radio" name="status_kelulusan" id="approvalStatus<?= $value ?>" value="<?= $value ?>" <?= $isDefault ? 'checked' : 'disabled' ?>>
                                                        <span class="isisa-radio-dot" aria-hidden="true"></span>
                                                        <span class="isisa-check-label"><?= e($label) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto" data-tab-prev><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali</span></button>
                                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-section-reset><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></button>
                                        <button type="submit" class="btn btn-primary toolbar-ctl" id="btnSubmitProgram"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar</span></button>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>
                </form>
            </main>

            <!-- ====================================================================== FOOTER ====================================================================== -->
            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <!-- Modal Tambah Agensi Dan Rakan Strategik (see modules/popup-table.js) -->
    <div class="modal fade" id="agencyModal" tabindex="-1" aria-labelledby="agencyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content form-isisa needs-validation" id="agencyForm" data-popup-table="agencyTable" data-row-name="agensi" data-rows="<?= $rows('agensi') ?>" data-max-rows="<?= PROGRAM_ROWS_MAX ?>" novalidate style="border-radius: var(--isisa-radius-lg); border: 1px solid var(--isisa-border);">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h5 fw-bold" id="agencyModalLabel">Tambah Data</h2>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="agencyName" class="form-label">Nama Agensi</label>
                        <input type="text" class="form-control" id="agencyName" name="nama_agensi" placeholder="Masukkan nama agensi" maxlength="255" required>
                        <div class="invalid-feedback">Sila masukkan nama agensi.</div>
                    </div>
                    <div class="mb-3">
                        <label for="agencyPartner" class="form-label">Rakan Strategik</label>
                        <input type="text" class="form-control" id="agencyPartner" name="rakan_strategik" placeholder="Masukkan rakan strategik" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label for="agencyRole" class="form-label">Peranan</label>
                        <textarea class="form-control" id="agencyRole" name="peranan" rows="3" placeholder="Terangkan peranan" maxlength="1000"></textarea>
                    </div>
                    <div>
                        <label for="agencyInvolvement" class="form-label">Penglibatan</label>
                        <textarea class="form-control" id="agencyInvolvement" name="penglibatan" rows="3" placeholder="Terangkan penglibatan" maxlength="1000"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah Objektif Program (see modules/popup-table.js) -->
    <div class="modal fade" id="objectiveModal" tabindex="-1" aria-labelledby="objectiveModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content form-isisa needs-validation" id="objectiveForm" data-popup-table="objectiveTable" data-row-name="objektif" data-rows="<?= $rows('objektif') ?>" data-max-rows="<?= PROGRAM_OBJECTIVE_MAX ?>" novalidate style="border-radius: var(--isisa-radius-lg); border: 1px solid var(--isisa-border);">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h5 fw-bold" id="objectiveModalLabel">Tambah Data</h2>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <label for="objectiveText" class="form-label">Objektif Program</label>
                    <textarea class="form-control" id="objectiveText" name="objektif_program" rows="4" placeholder="Tulis objektif program" maxlength="1000" required></textarea>
                    <div class="invalid-feedback">Sila masukkan objektif program.</div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah Pengisian / Aktiviti Yang Dirancang (see modules/popup-table.js) -->
    <div class="modal fade" id="plannedActivityModal" tabindex="-1" aria-labelledby="plannedActivityModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content form-isisa needs-validation" id="plannedActivityForm" data-popup-table="plannedActivityTable" data-row-name="aktiviti" data-rows="<?= $rows('aktiviti') ?>" data-max-rows="<?= PROGRAM_ROWS_MAX ?>" novalidate style="border-radius: var(--isisa-radius-lg); border: 1px solid var(--isisa-border);">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title h5 fw-bold" id="plannedActivityModalLabel">Tambah Data</h2>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <label for="plannedActivityText" class="form-label">Pengisian / Aktiviti Yang Dirancang</label>
                    <textarea class="form-control" id="plannedActivityText" name="pengisian_aktiviti" rows="4" placeholder="Tulis pengisian / aktiviti yang dirancang" maxlength="1000" required></textarea>
                    <div class="invalid-feedback">Sila masukkan pengisian / aktiviti yang dirancang.</div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Butang Kembali ke Atas (see src/components/back-to-top.php) -->
    <?php require SRC_PATH . '/components/back-to-top.php'; ?>

    <!-- Libraries: jQuery, Bootstrap bundle, Axios, Chart.js, Select2, SweetAlert2, Toastr (see public/library/js-library.php) -->
    <?= jsLibrary('dashboard') ?>
    <!-- Page scripts: type="module" because main.js imports its modules. Must come AFTER the libraries. -->
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <script>
        // "load" berlaku selepas main.js menyediakan tab
        window.addEventListener('load', function() {
            <?php if (!empty($old['tab'])): ?>
                // Simpan ditolak: buka tab yang bermasalah
                document.getElementById(<?= json_encode('tab' . $old['tab'] . 'Btn') ?>).click();
            <?php endif; ?>
            <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>