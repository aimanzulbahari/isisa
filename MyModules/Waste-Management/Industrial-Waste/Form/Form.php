<?php
declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';
require_once dirname(__DIR__) . '/IndustrialWasteController.php';

$view       = handleIndustrialForm();
$editReport = $view['editReport'];
$isEdit     = $editReport !== null;

$contractorsMap = [];
foreach ($view['contractors'] as $c) {
    $contractorsMap[(int) $c['id']] = $c;
}
$industriesMap = [];
foreach ($view['industries'] as $i) {
    $industriesMap[(int) $i['id']] = $i;
}

$selCId = $view['prefillContractorId'];
$selIId = $view['prefillIndustryId'];
$selC   = $contractorsMap[$selCId] ?? null;
$selI   = $industriesMap[$selIId] ?? null;
$today  = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $isEdit ? 'Sunting Pelaporan' : 'Borang Pelaporan' ?> | Sisa Industri (PAKSI)</title>
    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
</head>
<body>
    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>
        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">
                            <?= $isEdit ? 'Sunting Pelaporan Sisa Industri (' . e((string) $editReport['ref_code']) . ')' : 'Borang Pelaporan Sisa Industri (PAKSI)' ?>
                        </h2>
                        <p class="text-muted small mb-0">Lengkapkan ketiga-tiga bahagian dalam satu borang bersepadu dan klik hantar.</p>
                    </div>
                    <a href="<?= e(routeUrl('waste-industrial-records')) ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Rekod
                    </a>
                </div>

                <?php if ($view['errors'] !== []): ?>
                    <div class="alert alert-danger" role="alert">
                        <strong>Sila semak ralat berikut:</strong>
                        <ul class="mb-0 mt-1">
                            <?php foreach ($view['errors'] as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(routeUrl('waste-industrial-form')) ?>" enctype="multipart/form-data" id="paksiPhpForm">
                    <?= csrfField() ?>
                    <input type="hidden" name="edit_report_id" value="<?= $isEdit ? (int) $editReport['id'] : 0 ?>">
                    <input type="hidden" name="existing_sijil_nama" id="existingSijilNama" value="<?= e((string) ($selC['sijil_nama'] ?? '')) ?>">
                    <input type="hidden" name="existing_sijil_path" id="existingSijilPath" value="<?= e((string) ($selC['sijil_path'] ?? '')) ?>">

                    <!-- BAHAGIAN 1: MAKLUMAT KONTRAKTOR -->
                    <section class="isisa-card p-3 p-md-4 mb-4" id="form-section-1">
                        <div class="d-flex align-items-center gap-2 border-bottom pb-3 mb-3">
                            <span class="badge bg-success-subtle text-success-emphasis px-3 py-2">Bahagian 1</span>
                            <div>
                                <h3 class="h6 fw-bold mb-0">Maklumat Kontraktor PAKSI</h3>
                                <small class="text-muted">Pilih kontraktor sedia ada untuk isi automatik, atau daftar kontraktor baharu.</small>
                            </div>
                        </div>

                        <div class="p-3 rounded bg-body-tertiary border mb-3">
                            <label for="contractorPick" class="form-label fw-semibold mb-1">Panel Kontraktor PAKSI (Sedia Ada / Baharu)</label>
                            <select name="contractor_pick" id="contractorPick" class="form-select">
                                <option value="0">+ Daftar Kontraktor Baharu</option>
                                <?php foreach ($view['contractors'] as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $selCId ? 'selected' : '' ?>>
                                        <?= e((string) $c['nama_kontraktor']) ?> (<?= e((string) $c['seksyen']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="kNama" class="form-label fw-semibold">Nama Kontraktor <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="k_nama" id="kNama" value="<?= e((string) ($selC['nama_kontraktor'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="kSeksyen" class="form-label fw-semibold">Seksyen <span class="text-danger">*</span></label>
                                <select class="form-select" name="k_seksyen" id="kSeksyen" required>
                                    <option value="">-- Pilih Seksyen --</option>
                                    <?php foreach ($view['seksyenList'] as $s): ?>
                                        <option value="<?= e($s) ?>" <?= ($selC['seksyen'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="kAlamat" class="form-label fw-semibold">Alamat Penuh Kontraktor <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="k_alamat" id="kAlamat" value="<?= e((string) ($selC['alamat'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="kTarikhLantikan" class="form-label fw-semibold">Tarikh Lantikan PAKSI <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="k_tarikh_lantikan" id="kTarikhLantikan" value="<?= e((string) ($selC['tarikh_lantikan_paksi'] ?? $today)) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="kSijilFile" class="form-label fw-semibold">Lampiran Sijil Lantikan PAKSI (PDF / Imej)</label>
                                <input type="file" class="form-control" name="k_sijil_file" id="kSijilFile" accept=".pdf,image/*">
                                <div class="form-text" id="kSijilHint">
                                    <?= !empty($selC['sijil_nama']) ? 'Fail semasa: ' . e((string) $selC['sijil_nama']) : 'Tiada fail dilampirkan (pilihan, had 5MB).' ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="kNoFail" class="form-label fw-semibold">No. Pendaftaran Fail <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="k_no_fail" id="kNoFail" value="<?= e((string) ($selC['no_pendaftaran_fail'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="kNoLesenIndustri" class="form-label fw-semibold">No. Lesen Industri <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="k_no_lesen_industri" id="kNoLesenIndustri" value="<?= e((string) ($selC['no_lesen_industri'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="kNoLesenSampah" class="form-label fw-semibold">No. Lesen Buang Sampah <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="k_no_lesen_sampah" id="kNoLesenSampah" value="<?= e((string) ($selC['no_lesen_buang_sampah'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="kNoSSM" class="form-label fw-semibold">No. SSM <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="k_no_ssm" id="kNoSSM" value="<?= e((string) ($selC['no_ssm'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="kBilLori" class="form-label fw-semibold">Bil. Lori <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="k_bil_lori" id="kBilLori" min="1" step="1" value="<?= (int) ($selC['bil_lori'] ?? 1) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="kBilKilang" class="form-label fw-semibold">Bil. Kilang di bawah Perkhidmatan <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" name="k_bil_kilang" id="kBilKilang" min="0" step="1" value="<?= (int) ($selC['bil_kilang'] ?? 0) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="kPegawai" class="form-label fw-semibold">Nama Pegawai Pelapor <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="k_pegawai" id="kPegawai" value="<?= e((string) ($selC['nama_pegawai'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label for="kTelefon" class="form-label fw-semibold">No. Telefon Pegawai <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" name="k_telefon" id="kTelefon" value="<?= e((string) ($selC['no_telefon_pegawai'] ?? '')) ?>" required>
                            </div>
                        </div>

                        <div class="mt-3 p-3 rounded bg-body-tertiary border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-semibold mb-0">No. Plat Lori <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="addPlateBtn">+ Tambah Slot Lori</button>
                            </div>
                            <div class="row g-2" id="plateSlotsContainer"></div>
                        </div>
                    </section>

                    <!-- BAHAGIAN 2: MAKLUMAT INDUSTRI -->
                    <section class="isisa-card p-3 p-md-4 mb-4" id="form-section-2">
                        <div class="d-flex align-items-center gap-2 border-bottom pb-3 mb-3">
                            <span class="badge bg-success-subtle text-success-emphasis px-3 py-2">Bahagian 2</span>
                            <div>
                                <h3 class="h6 fw-bold mb-0">Maklumat Industri di bawah Perkhidmatan PAKSI</h3>
                                <small class="text-muted">Pilih industri sedia ada di bawah kontraktor atau daftar industri baharu.</small>
                            </div>
                        </div>

                        <div class="p-3 rounded bg-body-tertiary border mb-3">
                            <label for="industryPick" class="form-label fw-semibold mb-1">Senarai Industri di bawah Kontraktor (Sedia Ada / Baharu)</label>
                            <select name="industry_pick" id="industryPick" class="form-select">
                                <option value="0">+ Daftar Industri Baharu</option>
                            </select>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="iNama" class="form-label fw-semibold">Nama Industri <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="i_nama" id="iNama" value="<?= e((string) ($selI['nama_industri'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="iSeksyen" class="form-label fw-semibold">Seksyen <span class="text-danger">*</span></label>
                                <select class="form-select" name="i_seksyen" id="iSeksyen" required>
                                    <option value="">-- Pilih Seksyen --</option>
                                    <?php foreach ($view['seksyenList'] as $s): ?>
                                        <option value="<?= e($s) ?>" <?= ($selI['seksyen'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="iAlamat" class="form-label fw-semibold">Alamat Penuh Industri <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="i_alamat" id="iAlamat" value="<?= e((string) ($selI['alamat'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-5">
                                <label for="iTarikhPelaporan" class="form-label fw-semibold">Tarikh Pelaporan <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="i_tarikh_pelaporan" id="iTarikhPelaporan" value="<?= e((string) ($editReport['tarikh_laporan'] ?? $selI['tarikh_pelaporan'] ?? $today)) ?>" required>
                            </div>
                            <div class="col-md-7">
                                <label for="iJenisPerniagaan" class="form-label fw-semibold">Jenis Perniagaan / Aktiviti <span class="text-danger">*</span></label>
                                <select class="form-select" name="i_jenis_perniagaan" id="iJenisPerniagaan" required>
                                    <option value="">-- Pilih Jenis Perniagaan / Aktiviti --</option>
                                    <?php foreach ($view['jenisPerniagaanList'] as $jp): ?>
                                        <option value="<?= e($jp) ?>" <?= ($selI['jenis_perniagaan'] ?? '') === $jp ? 'selected' : '' ?>><?= e($jp) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </section>

                    <!-- BAHAGIAN 3: JENIS DAN KUANTITI SISA INDUSTRI -->
                    <section class="isisa-card p-3 p-md-4 mb-4" id="form-section-3">
                        <div class="d-flex align-items-center gap-2 border-bottom pb-3 mb-3">
                            <span class="badge bg-success-subtle text-success-emphasis px-3 py-2">Bahagian 3</span>
                            <div>
                                <h3 class="h6 fw-bold mb-0">Jenis dan Kuantiti Sisa Industri</h3>
                                <small class="text-muted">Rekod jenis sisa, kuantiti dalam Tan Metrik, kekerapan kutipan, tapak pelupusan, dan resit.</small>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="sJenisSisa" class="form-label fw-semibold">Jenis Sisa Industri <span class="text-danger">*</span></label>
                                <select class="form-select" name="s_jenis_sisa" id="sJenisSisa" required>
                                    <option value="">-- Pilih Jenis Sisa --</option>
                                    <?php foreach ($view['jenisSisaList'] as $js): ?>
                                        <option value="<?= e($js) ?>" <?= ($editReport['jenis_sisa'] ?? '') === $js ? 'selected' : '' ?>><?= e($js) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 <?= ($editReport['jenis_sisa'] ?? '') === 'Lain-lain' ? '' : 'd-none' ?>" id="sJenisSisaLainWrap">
                                <label for="sJenisSisaLain" class="form-label fw-semibold">Nyatakan Jenis Sisa (Lain-lain) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="s_jenis_sisa_lain" id="sJenisSisaLain" value="<?= e((string) ($editReport['jenis_sisa_lain'] ?? '')) ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="sKuantitiTan" class="form-label fw-semibold">Jumlah Kuantiti <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="s_kuantiti_tan" id="sKuantitiTan" min="0.01" step="0.01" value="<?= $isEdit ? e((string) $editReport['kuantiti_tan']) : '' ?>" placeholder="0.00" required>
                                    <span class="input-group-text">Tan Metrik</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="sKekerapanKutipan" class="form-label fw-semibold">Kekerapan Kutipan <span class="text-danger">*</span></label>
                                <select class="form-select" name="s_kekerapan_kutipan" id="sKekerapanKutipan" required>
                                    <?php foreach ($view['kekerapanList'] as $kk): ?>
                                        <option value="<?= e($kk) ?>" <?= ($editReport['kekerapan_kutipan'] ?? 'Bulanan') === $kk ? 'selected' : '' ?>><?= e($kk) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="sNamaTapak" class="form-label fw-semibold">Nama Tapak Pelupusan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="s_nama_tapak" id="sNamaTapak" value="<?= e((string) ($editReport['nama_tapak_pelupusan'] ?? '')) ?>" required>
                            </div>
                            <div class="col-12">
                                <label for="sAlamatTapak" class="form-label fw-semibold">Alamat Tapak Pelupusan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="s_alamat_tapak" id="sAlamatTapak" value="<?= e((string) ($editReport['alamat_tapak_pelupusan'] ?? '')) ?>" required>
                            </div>
                            <div class="col-12">
                                <label for="sCatatan" class="form-label fw-semibold">Catatan Tambahan</label>
                                <input type="text" class="form-control" name="s_catatan" id="sCatatan" value="<?= e((string) ($editReport['catatan'] ?? '')) ?>" placeholder="Pilihan...">
                            </div>
                        </div>

                        <div class="mt-3 p-3 rounded bg-body-tertiary border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <label class="form-label fw-semibold mb-0">Maklumat Resit Pelupusan <span class="text-danger">*</span></label>
                                    <div class="form-text mt-0">No. Resit, Tarikh, dan lampiran (pilihan). Klik tambah untuk lebih daripada satu resit.</div>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="addReceiptBtn">+ Tambah Resit</button>
                            </div>
                            <div id="receiptSlotsContainer" class="d-flex flex-column gap-2"></div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <a href="<?= e(routeUrl('waste-industrial-records')) ?>" class="btn btn-outline-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check2-circle me-1"></i> <?= $isEdit ? 'Kemas Kini Pelaporan' : 'Hantar & Simpan Pelaporan' ?>
                            </button>
                        </div>
                    </section>
                </form>
            </main>

            <?php require SRC_PATH . '/layout/footer.php'; ?>
        </div>
    </div>

    <script>
        window.PAKSI_FORM_BOOT = <?= json_encode([
            'contractors'   => $view['contractors'],
            'industries'    => $view['industries'],
            'selectedCId'   => $selCId,
            'selectedIId'   => $selIId,
            'initialPlates' => $selC['no_plat_lori'] ?? [''],
            'initialReceipts' => $editReport['receipts'] ?? [['no_resit' => '', 'tarikh_resit' => $today, 'file_nama' => '', 'file_path' => '']],
            'today'         => $today,
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    </script>
    <?= jsLibrary('dashboard') ?>
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <script src="<?= e(asset('assets/js/industrial-waste-js/form.js', true)) ?>"></script>
</body>
</html>
