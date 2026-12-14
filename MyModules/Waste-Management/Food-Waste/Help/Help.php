<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see HelpController.php): POST saves feedback and redirects, GET returns the data to show
require_once __DIR__ . '/HelpController.php';
$view = handleFwHelp();
$old  = static fn(string $key): string => is_string($view['old'][$key] ?? null) ? $view['old'][$key] : '';

// Work steps of the module: [title, what happens, page route, page name]
$steps = [
    ['Daftar premis', 'Premis yang menghantar sisa makanan didaftarkan bersama kontraktor dan pusat kompos yang menerimanya.', 'waste-food-premise', 'Premis'],
    ['Kutipan', 'Kontraktor merekod berat sisa yang dikutip dari setiap premis. Satu pusingan penuh boleh diisi sekali gus melalui Kemasukan Harian.', 'waste-food-collection', 'Kutipan'],
    ['Penerimaan di pusat', 'Petugas pusat merekod berat diterima dan ditolak bagi setiap kontraktor. Sistem membandingkannya dengan kutipan; beza yang besar perlu dijelaskan.', 'waste-food-receipt', 'Penerimaan'],
    ['Semakan', 'Kutipan dan penerimaan disokong oleh Penyelia Zon, kemudian disahkan oleh Ketua Unit. Laporan rasmi menggunakan rekod yang Disahkan sahaja.', 'waste-food-review', 'Semakan'],
    ['Pengkomposan', 'Penerimaan dimasukkan ke mesin. Berat masuk diambil terus daripada rekod penerimaan; operator merekod berat kompos keluar sahaja.', 'waste-food-composting', 'Pengkomposan'],
    ['Stok dan agihan', 'Kompos siap menambah stok pusat. Jualan, agihan percuma dan guna dalaman direkod mengikut berat.', 'waste-food-stock', 'Stok & Agihan'],
    ['Permohonan kompos', 'Permohonan daripada komuniti, kebun komuniti atau Ahli Majlis direkod, dihantar kepada pusat pembekal, dan agihannya direkod secara automatik apabila selesai.', 'waste-food-request', 'Permohonan Kompos'],
    ['Susulan', 'Perkara yang perlu disusuli (beza berat, rekod tertunggak, permohonan menunggu dan lain-lain) disenaraikan dengan pegawai dan tarikh sasaran.', 'waste-food-action', 'Maklum Balas Tindakan'],
];

// Common questions, answered as the module works today
$faq = [
    ['Bagaimana jika tiada timbangan di premis?', 'Pilih "Anggaran" sebagai cara berat. Rekod itu ditanda supaya boleh diasingkan daripada berat yang ditimbang dalam laporan.'],
    ['Kenapa saya perlu menjelaskan beza berat?', 'Supaya angka kutipan dan penerimaan boleh dipercayai sebelum digunakan dalam laporan dan pembayaran. Had beza ditetapkan oleh Pentadbir dalam Senarai Rujukan.'],
    ['Bolehkah rekod diubah selepas dihantar?', 'Ya, oleh orang yang merekodnya, selagi belum Disahkan. Rekod yang diubah disemak semula dari awal. Selepas Disahkan, hanya Pentadbir boleh mengubahnya, dan setiap perubahan disimpan dalam sejarah rekod.'],
    ['Kenapa sebahagian berat saya ditanda "luar biasa"?', 'Berat itu jauh berbeza daripada berat biasa premis tersebut. Semak semula berat, atau tulis sebabnya dalam Catatan (contohnya hari pasar besar).'],
    ['Dalam Kemasukan Harian, kenapa tiada rekod disimpan?', 'Jika ada baris yang salah, tiada baris disimpan supaya pusingan tidak tersimpan separuh. Betulkan baris yang bertanda merah dan hantar semula; apa yang telah ditaip dikekalkan.'],
    ['Jenis premis atau sebab ditolak yang saya perlukan tiada dalam senarai?', 'Pilih "Lain-lain" dan nyatakan. Pentadbir boleh menambah item baharu dalam Senarai Rujukan supaya ia muncul dalam borang.'],
    ['Siapa boleh memuat turun laporan Excel?', 'Pengguna dalaman sahaja (Pentadbir, Penyemak dan Pelulus), kerana fail Excel boleh diubah. Laporan boleh dicetak atau disimpan sebagai PDF.'],
    ['Perkara dalam Maklum Balas Tindakan hilang sendiri. Kenapa?', 'Senarai itu dikira daripada rekod. Apabila puncanya dibetulkan, contohnya penerimaan sudah direkod atau permohonan sudah dihantar, perkara itu tidak lagi perlu disusuli.'],
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Bantuan | Sisa Makanan</title>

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

                <div class="row g-3 g-lg-4">
                    <div class="col-12 col-xl-8 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Aliran kerja modul -->
                        <section class="isisa-card p-3 p-md-4 animate-in delay-1" aria-labelledby="helpStepsTitle">
                            <h3 class="h6 fw-semibold mb-1" id="helpStepsTitle">Cara Modul Ini Berfungsi</h3>
                            <p class="text-muted small mb-3">Langkah kerja dari premis hingga kompos sampai kepada penerima.</p>
                            <ol class="list-unstyled mb-0 d-flex flex-column gap-3">
                                <?php foreach ($steps as $i => [$title, $text, $route, $page]): ?>
                                    <li class="d-flex gap-3">
                                        <span class="stat-icon-circle flex-shrink-0 fw-semibold" aria-hidden="true"><?= $i + 1 ?></span>
                                        <div>
                                            <div class="fw-semibold"><?= e($title) ?></div>
                                            <p class="small text-muted mb-1"><?= e($text) ?></p>
                                            <a href="<?= e(routeUrl($route)) ?>" class="small">Buka <?= e($page) ?></a>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        </section>

                        <!-- Soalan lazim -->
                        <section class="isisa-card p-3 p-md-4 animate-in delay-2" aria-labelledby="helpFaqTitle">
                            <h3 class="h6 fw-semibold mb-3" id="helpFaqTitle">Soalan Lazim</h3>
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
                        <aside class="isisa-card p-3 p-md-4 animate-in delay-2" aria-labelledby="helpContactTitle">
                            <h3 class="h6 fw-semibold mb-1" id="helpContactTitle">Hubungi</h3>
                            <p class="text-muted small mb-3">Nama, telefon dan e-mel pegawai akan dimasukkan apabila disahkan oleh JKAKS.</p>
                            <dl class="small mb-3">
                                <dt>Pegawai bertanggungjawab modul</dt>
                                <dd class="text-muted mb-2">Akan dimaklumkan</dd>
                                <?php foreach ($view['zones'] as $zone): ?>
                                    <dt>Penyelia <?= e($zone['name']) ?></dt>
                                    <dd class="text-muted mb-2">Akan dimaklumkan · <?= e(implode(', ', $zone['centres'])) ?></dd>
                                <?php endforeach; ?>
                            </dl>
                            <address class="small mb-0">
                                <strong>Jabatan Kebersihan Awam dan Kelestarian Sisa</strong><br>
                                Tingkat 4, Wisma MBSA, Persiaran Perbandaran,<br>
                                Seksyen 14, 40000 Shah Alam, Selangor
                            </address>
                        </aside>

                        <!-- Maklum balas -->
                        <section class="isisa-card p-3 p-md-4 animate-in delay-3" id="maklum-balas" aria-labelledby="helpFeedbackTitle">
                            <h3 class="h6 fw-semibold mb-1" id="helpFeedbackTitle">Maklum Balas</h3>
                            <p class="text-muted small mb-3">Pertanyaan, masalah atau cadangan tentang modul ini.</p>
                            <form method="post" action="<?= e(routeUrl('waste-food-help')) ?>" novalidate data-fw-validate class="form-isisa">
                                <?= csrfField() ?>
                                <div class="mb-3">
                                    <label for="feedbackSubject" class="form-label">Jenis</label>
                                    <select id="feedbackSubject" name="perkara" class="form-select" required>
                                        <option value="">Pilih jenis</option>
                                        <?php foreach ($view['subjects'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $old('perkara') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Sila pilih jenis maklum balas.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="feedbackMessage" class="form-label">Mesej</label>
                                    <textarea id="feedbackMessage" name="mesej" class="form-control" rows="4" minlength="<?= FW_FEEDBACK_MIN ?>" maxlength="<?= FW_FEEDBACK_MAX ?>" required aria-describedby="feedbackMessageHelp"><?= e($old('mesej')) ?></textarea>
                                    <div class="invalid-feedback">Antara <?= FW_FEEDBACK_MIN ?> dan <?= FW_FEEDBACK_MAX ?> aksara.</div>
                                    <div id="feedbackMessageHelp" class="form-text">Jika berkaitan rekod tertentu, sertakan ID rekod (contohnya KUT-2026-01234).</div>
                                </div>
                                <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar Maklum Balas</span></button>
                            </form>

                            <?php if ($view['mine'] !== []): ?>
                                <h4 class="small fw-semibold mt-4 mb-2">Maklum Balas Anda</h4>
                                <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                                    <?php foreach ($view['mine'] as $f): ?>
                                        <li class="border-top pt-2">
                                            <div><span class="fw-medium"><?= e($f['reference_no']) ?></span> · <?= e($view['subjects'][$f['subject']] ?? '') ?> · <span class="text-muted"><?= e(date('d M Y, H:i', strtotime($f['at']))) ?></span></div>
                                            <div class="text-muted text-break"><?= e(mb_strimwidth($f['message'], 0, 160, '…')) ?></div>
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
            <?php foreach ($view['flash'] as $f): ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
