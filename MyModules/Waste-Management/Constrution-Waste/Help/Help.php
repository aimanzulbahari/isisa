<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see HelpController.php)
require_once __DIR__ . '/HelpController.php';
$view = handleCwHelp();

$old  = static fn(string $key): string => is_string($view['old'][$key] ?? null) ? $view['old'][$key] : '';

// Work steps of the module: [title, who, what happens, page route, page name]
$steps = [
    ['Hantar laporan bulanan', 'McSynergy', 'Selepas bulan tamat, muat naik fail trip (helaian "raw data" Excel bulanan) dan laporan PDF. Sistem mengira semua jumlah daripada fail trip dan menunjukkan pratonton sebelum dihantar.', 'waste-construction-report', 'Laporan Bulanan'],
    ['Semak dan rekod', 'PPKP', 'Terima laporan, atau kembalikan dengan catatan. Tulis rumusan untuk jawatankuasa (sistem menyediakan draf daripada angka bulan itu), kemudian rekod dalam sistem.', 'waste-construction-report', 'Laporan Bulanan'],
    ['Semak atau betulkan angka', 'PPKP Kanan', 'Pembetulan memerlukan sebab. Jika ada fail trip, trip dibetulkan satu demi satu dalam tab Senarai Trip. Nilai asal McSynergy kekal dalam sejarah rekod.', 'waste-construction-report', 'Laporan Bulanan'],
    ['Rekonsiliasi', 'PPKP Kanan', 'Sistem membandingkan angka antara satu sama lain dan dengan bulan sebelumnya. Setiap perbezaan perlu dijelaskan.', 'waste-construction-reconciliation', 'Rekonsiliasi'],
    ['Sahkan dan kunci', 'PPKP Kanan', 'Rekod yang dikunci tidak boleh diubah dan digunakan dalam laporan rasmi. Hanya Pentadbir boleh membukanya semula, dengan sebab.', 'waste-construction-report', 'Laporan Bulanan'],
    ['Laporan jawatankuasa', 'Semua', 'Bahagian J dan K dijana daripada rekod, dan bahagian L ialah rumusan PPKP. Sedia untuk dibuka sebagai PDF.', 'waste-construction-committee', 'Laporan Jawatankuasa'],
];

// Common questions, answered as the module works today
$faq = [
    ['Bila laporan perlu dihantar?', 'Dalam ' . CwReport::DAYS_TO_SUBMIT . ' hari selepas bulan tamat. Contohnya, laporan November perlu dihantar sebelum atau pada 7 Disember. Laporan lewat masih boleh dihantar, tetapi ditanda lewat.'],
    ['Semakan fail menunjukkan perkara perlu dijelaskan. Bolehkah saya menghantarnya?', 'Boleh, dengan penjelasan. Contohnya trip berulang yang memang dua muatan, atau bahan keluar yang berbeza daripada berat diterima. PPKP akan membaca penjelasan itu.'],
    ['Fail trip saya tidak diterima. Kenapa?', 'Sebabnya disenaraikan mengikut baris, contohnya tarikh di luar bulan atau berat bukan nombor. Betulkan dalam fail dan muat naik semula. Fail yang dilindungi (perlindungan data Microsoft) perlu disimpan semula sebagai salinan biasa atau CSV dahulu.'],
    ['Lajur apa yang perlu ada dalam fail trip?', 'DATE, SISA, PLAT NO., WEIGHT (KG), DESTINATION dan REMARKS (nama syarikat panel), seperti helaian "raw data" McSynergy. Templat kosong boleh dimuat turun pada halaman Hantar Laporan.'],
    ['Nama syarikat atau kawasan dalam fail tidak dikenali. Apa perlu dibuat?', 'Kawasan yang tidak dikenali menyebabkan baris itu ditolak. Nama syarikat yang tidak dikenali tidak menolak fail, tetapi trip itu dikira sebagai bukan panel. Jika nama itu betul, minta pentadbir menambahnya, atau ejaan lainnya, di halaman Senarai Rujukan. Fail yang dimuat naik selepas itu akan mengenalinya.'],
    ['Siapa menetapkan had semakan fail trip?', sprintf('Pentadbir, di halaman Senarai Rujukan, dengan sebab bagi setiap perubahan. Had sekarang: berat satu trip antara %s dan %s kg; berat tanpa kawasan melebihi %d%% perlu dijelaskan; lebih daripada %d trip sehari oleh satu kenderaan perlu dijelaskan.', number_format(CwReference::limit('TRIP_KG_MIN')), number_format(CwReference::limit('TRIP_KG_MAX')), CwReference::limit('UNSTATED_PCT'), CwReference::limit('VEHICLE_DAY_MAX'))],
    ['Satu trip salah. Perlu kembalikan seluruh laporan?', 'Tidak. Sebelum rekonsiliasi, PPKP atau PPKP Kanan boleh membetulkan atau membuang satu trip dalam tab Senarai Trip dengan sebab. Jumlah bulan itu dikira semula dan nilai lama disimpan dalam sejarah rekod. Kembalikan laporan hanya jika banyak trip salah.'],
    ['Laporan saya dikembalikan. Apa yang perlu dibuat?', 'Buka bulan itu, baca catatan PPKP, muat naik fail trip yang dibetulkan dan hantar semula. Fail trip dan PDF yang lama dikekalkan jika anda tidak memuat naik fail baharu.'],
    ['Apa itu rumusan PPKP?', 'Ringkasan laporan McSynergy bulan itu oleh PPKP untuk Mesyuarat Jawatankuasa Kebersihan & Pengindahan Bandar: perkara utama, isu dan cadangan tindakan. Ia ditulis sebelum laporan direkod dan boleh diubah oleh PPKP Kanan semasa semakan.'],
    ['Kenapa angka dalam laporan jawatankuasa bertanda *?', 'Bulan itu belum dikunci, jadi angkanya masih boleh berubah. Kunci rekod sebelum laporan dibentangkan.'],
    ['Kenapa bilangan trip ikut jenis dan sumber kosong bagi sesetengah bulan?', 'Kertas jawatankuasa lama hanya menyatakan jumlah trip sebulan. Sistem membiarkannya kosong, bukan meneka.'],
    ['Apakah maksud "Bahan keluar dari MRF"?', 'Pecahan pengurusan sisa dalam laporan McSynergy: berat batu, besi, kayu dan lain-lain yang dikitar semula, dan sisa yang dihantar ke tapak pelupusan. Ditaip semasa menghantar laporan dan boleh dibiarkan kosong.'],
    ['Siapa boleh memuat turun fail data?', 'Pengguna dalaman MBSA sahaja, melalui halaman Analisis. Laporan jawatankuasa boleh dibuka sebagai PDF.'],
];
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Bantuan | Sisa Binaan</title>

    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/construction-waste-css/construction-waste.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>
                <?php require dirname(__DIR__) . '/Shared/FlashAlert.php'; ?>

                <div class="row g-3 g-lg-4">
                    <div class="col-12 col-xl-8 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Aliran kerja modul -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="helpStepsTitle">
                            <h2 class="h6 fw-semibold mb-1" id="helpStepsTitle">Cara Modul Ini Berfungsi</h2>
                            <p class="text-muted small mb-3">Satu rekod bagi setiap bulan, dari laporan <?= e(CwReport::OPERATOR) ?> hingga laporan jawatankuasa.</p>
                            <ol class="list-unstyled mb-0 d-flex flex-column gap-3">
                                <?php foreach ($steps as $i => [$title, $who, $text, $route, $page]): ?>
                                    <li class="d-flex gap-3">
                                        <span class="stat-icon-circle flex-shrink-0 fw-semibold" aria-hidden="true"><?= $i + 1 ?></span>
                                        <div>
                                            <div class="fw-semibold"><?= e($title) ?> <span class="badge-status badge-status-neutral ms-1"><?= e($who) ?></span></div>
                                            <p class="small text-muted mb-1"><?= e($text) ?></p>
                                            <a href="<?= e(routeUrl($route)) ?>" class="small">Buka <?= e($page) ?></a>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </section>

                        <!-- Soalan lazim -->
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="helpFaqTitle">
                            <h2 class="h6 fw-semibold mb-3" id="helpFaqTitle">Soalan Lazim</h2>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($faq as [$q, $a]): ?>
                                    <details class="border rounded-3 px-3 py-2">
                                        <summary class="fw-medium"><?= e($q) ?></summary>
                                        <p class="small text-muted mt-2 mb-1"><?= e($a) ?></p>
                                    </details>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    </div>

                    <div class="col-12 col-xl-4 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Hubungi -->
                        <aside class="isisa-card p-3 p-md-4" aria-labelledby="helpContactTitle">
                            <h2 class="h6 fw-semibold mb-1" id="helpContactTitle">Hubungi</h2>
                            <p class="text-muted small mb-3">Nama, telefon dan e-mel pegawai akan dimasukkan apabila disahkan oleh JKAKS.</p>
                            <dl class="small mb-3">
                                <dt>Pegawai bertanggungjawab modul</dt>
                                <dd class="text-muted mb-2">Akan dimaklumkan</dd>
                                <dt>Pegawai <?= e(CwReport::OPERATOR) ?></dt>
                                <dd class="text-muted mb-2">Akan dimaklumkan · <?= e(CwReport::facilityName()) ?></dd>
                            </dl>
                            <address class="small mb-0">
                                <strong>Jabatan Kebersihan Awam dan Kelestarian Sisa</strong><br>
                                Tingkat 4, Wisma MBSA, Persiaran Perbandaran,<br>
                                Seksyen 14, 40000 Shah Alam, Selangor
                            </address>
                        </aside>

                        <!-- Maklum balas -->
                        <section class="isisa-card p-3 p-md-4" id="maklum-balas" aria-labelledby="helpFeedbackTitle">
                            <h2 class="h6 fw-semibold mb-1" id="helpFeedbackTitle">Maklum Balas</h2>
                            <p class="text-muted small mb-3">Pertanyaan, masalah atau cadangan tentang modul ini.</p>
                            <!-- Dinyatakan sebelum dihantar: maklum balas belum disimpan dalam pangkalan data (HelpController.php) -->
                            <div class="alert alert-warning small d-flex align-items-start gap-2 mb-3" role="note">
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                                <span>Contoh sahaja: maklum balas belum sampai kepada pegawai. Ia disimpan dalam sesi anda dan hilang apabila log keluar.</span>
                            </div>
                            <form method="post" action="<?= e(routeUrl('waste-construction-help')) ?>" novalidate data-cw-validate class="form-isisa">
                                <?= csrfField() ?>
                                <div class="mb-3">
                                    <label for="feedbackSubject" class="form-label">Jenis</label>
                                    <select id="feedbackSubject" name="perkara" class="form-select" required>
                                        <option value="">Pilih jenis</option>
                                        <?php foreach (CW_FEEDBACK_SUBJECTS as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $old('perkara') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Sila pilih jenis maklum balas.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="feedbackMessage" class="form-label">Mesej</label>
                                    <textarea id="feedbackMessage" name="mesej" class="form-control" rows="4" minlength="<?= CW_FEEDBACK_MIN ?>" maxlength="<?= CW_FEEDBACK_MAX ?>" required aria-describedby="feedbackMessageHelp"><?= e($old('mesej')) ?></textarea>
                                    <div class="invalid-feedback">Antara <?= CW_FEEDBACK_MIN ?> dan <?= CW_FEEDBACK_MAX ?> aksara.</div>
                                    <div id="feedbackMessageHelp" class="form-text">Jika berkaitan laporan tertentu, nyatakan bulannya.</div>
                                </div>
                                <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar Maklum Balas</span></button>
                            </form>

                            <?php if ($view['mine'] !== []): ?>
                                <h3 class="small fw-semibold mt-4 mb-2">Maklum Balas Anda</h3>
                                <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                                    <?php foreach ($view['mine'] as $fb): ?>
                                        <li class="border-top pt-2">
                                            <div><span class="fw-medium"><?= e($fb['reference_no']) ?></span> · <?= e(CW_FEEDBACK_SUBJECTS[$fb['subject']] ?? '') ?> · <span class="text-muted"><?= e(cwDate($fb['at'])) ?>, <?= e(substr($fb['at'], 11, 5)) ?></span></div>
                                            <div class="text-muted text-break"><?= e(mb_strimwidth($fb['message'], 0, 160, '…')) ?></div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <p class="small text-muted mt-2 mb-0">Contoh sahaja: disimpan dalam sesi dan hilang apabila log keluar.</p>
                            <?php endif; ?>
                        </section>
                    </div>
                </div>
            </main>

            <?php require SRC_PATH . '/layout/footer.php'; ?>

        </div>
    </div>

    <button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <?= jsLibrary('dashboard') ?>
    <script type="module" src="<?= e(asset('assets/js/dashboard-js/main.js', true)) ?>"></script>
    <script>
        window.addEventListener('load', function() {
            <?php foreach ($view['flash'] as $fl): if (in_array($fl['type'], ['error', 'warning', 'success'], true)) continue; ?>
                toastr[<?= json_encode(in_array($fl['type'], ['success', 'error', 'warning', 'info'], true) ? $fl['type'] : 'info') ?>](<?= json_encode((string) $fl['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
