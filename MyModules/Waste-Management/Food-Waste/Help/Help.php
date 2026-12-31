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
    ['Ujian kualiti', 'Apabila ada arahan atau peruntukan, sampel kompos dihantar ke makmal. Keputusan, Lulus atau Gagal, dan laporan PDF direkod. Kelembapan dan bahan organik disemak dengan had piawaian MS 1517.', 'waste-food-quality', 'Ujian Kualiti'],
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
    ['Kenapa Kemasukan Harian memberitahu berat saya tidak disimpan?', 'Orang lain sudah merekod premis itu semasa anda mengisi borang. Semak rekod yang disenaraikan. Jika itu kutipan kedua pada hari yang sama, guna Satu Rekod.'],
    ['Bagaimana mencari premis dengan cepat dalam borang?', 'Taip sebahagian nama, seksyen atau ID premis dalam kotak Premis, kemudian pilih daripada senarai. Kontraktor, kenderaan dan pusat kompos diisi sendiri.'],
    ['Kenapa pelayar bertanya sebelum saya meninggalkan halaman?', 'Ada maklumat yang sudah ditaip tetapi belum dihantar. Pilih untuk kekal di halaman jika anda mahu menyimpannya; jika anda keluar, apa yang ditaip akan hilang.'],
    ['Apakah maksud "Sudah 3 hari dalam mesin"?', 'Kompos biasanya siap dalam kira-kira 24 jam. Jika berat kompos keluar belum diisi selepas itu, bilangan hari dipaparkan dan perkara itu masuk ke Maklum Balas Tindakan. Isi berat kompos keluar, atau periksa mesin jika kompos belum siap.'],
    ['Bila sisa perlu dimasukkan ke mesin?', 'Dalam tempoh 2 hari selepas diterima. Selepas itu, sisa yang belum masuk mesin disenaraikan dalam Maklum Balas Tindakan mengikut pusat, kerana sisa melebihi 48 jam mungkin perlu ditolak.'],
    ['Mesin masih berisi, tetapi saya perlu memasukkan sisa baharu. Boleh?', 'Boleh. Sistem memberi amaran sahaja. Jika kompos dahulu sudah siap, isi beratnya dalam rekod itu supaya mesin ditunjukkan kosong semula.'],
    ['Beza penerimaan berubah selepas disahkan. Kenapa?', 'Ada kutipan yang direkod atau disunting selepas penerimaan itu. Perubahan ditunjukkan dalam rekod penerimaan. Jika beza melebihi had, perkara itu masuk ke Maklum Balas Tindakan. Pentadbir boleh menyunting penerimaan untuk membetulkan berat atau menulis penjelasan.'],
    ['Kenapa saya perlu menulis sebab sebelum menyokong atau mengesahkan?', 'Hanya jika semakan automatik menunjukkan perkara yang tidak sepadan, contohnya beza berat tanpa penjelasan. Sebab itu disimpan dalam sejarah rekod.'],
    ['Kenapa saya perlu mengesahkan tarikh?', 'Tarikh itu lebih 30 hari yang lalu, dan selalunya tahun atau bulan tersalah pilih. Tandakan jika tarikh itu memang betul.'],
    ['Bagaimana melihat rekod di sebalik angka laporan?', 'Tekan label di bawah angka, contohnya "Rekod Kutipan Belum Disahkan". Senarai dibuka dengan rekod bagi tempoh laporan itu sahaja.'],
    ['Kenapa premis yang saya daftarkan tiada dalam Rekod Kutipan?', 'Premis baharu bermula sebagai Dimohon dan perlu diluluskan oleh Pentadbir. Selepas diluluskan, statusnya menjadi Aktif dan premis itu boleh dipilih.'],
    ['Berat penerimaan dibetulkan selepas sisa masuk ke mesin. Apa perlu dibuat?', 'Buka rekod Pengkomposan itu dan tekan "Guna Berat Terkini". Sisa dimasukkan dan kadar hasil dikira semula; stok tidak berubah.'],
    ['Kenapa jualan atau agihan bertarikh lama tidak boleh disimpan?', 'Kompos tidak boleh keluar sebelum ia siap. Sistem menyemak stok pusat pada tarikh yang diisi, bukan hari ini sahaja. Semak tarikh itu, atau rekod kompos yang siap dahulu.'],
    ['Apakah maksud "dijanjikan" pada baki stok?', 'Berat kompos untuk permohonan yang sudah Hantar tetapi belum diserahkan. Kompos itu masih dalam baki, jadi tinggalkan secukupnya sebelum menjual atau mengagihkan yang lain.'],
    ['Nama petugas pusat tiada dalam borang Penerimaan?', 'Minta Pentadbir menambah nama itu dalam Senarai Rujukan, di bawah Petugas Pusat.'],
    ['Kenderaan atau mesin baharu tiada dalam borang?', 'Minta Pentadbir menambahnya dalam Senarai Rujukan, di bawah Kenderaan Kontraktor atau Mesin Kompos. Kenderaan hanya ditawarkan kepada kontraktor pemiliknya, dan kapasitinya digunakan untuk menyemak berat kutipan.'],
    ['Jenis premis atau sebab ditolak yang saya perlukan tiada dalam senarai?', 'Pilih "Lain-lain" dan nyatakan. Pentadbir boleh menambah item baharu dalam Senarai Rujukan supaya ia muncul dalam borang.'],
    ['Laporan bulan lalu berubah. Kenapa?', 'Laporan dikira daripada rekod setiap kali dibuka. Jika rekod bulan itu dibetulkan, atau baru ditambah atau disahkan, angkanya turut berubah. Pembetulan yang dibuat selepas bulan itu berakhir disenaraikan di atas laporan.'],
    ['Had semakan diubah. Adakah rekod dan laporan lama berubah?', 'Tidak. Had baharu digunakan untuk rekod bertarikh hari had itu diubah dan seterusnya. Rekod yang lebih lama kekal dinilai dengan had pada masanya.'],
    ['Siapa boleh memuat turun laporan Excel?', 'Pengguna dalaman sahaja (Pentadbir, Penyemak dan Pelulus), kerana fail Excel boleh diubah. Laporan boleh dicetak atau disimpan sebagai PDF.'],
    ['Perkara dalam Maklum Balas Tindakan hilang sendiri. Kenapa?', 'Senarai itu dikira daripada rekod. Apabila puncanya dibetulkan, contohnya penerimaan sudah direkod atau permohonan sudah dihantar, perkara itu tidak lagi perlu disusuli.'],
    ['Perkara yang sudah Selesai muncul semula. Kenapa?', 'Puncanya masih ada dalam rekod selepas 3 hari, contohnya sisa belum dimasukkan ke mesin. Menandakan Selesai tidak membetulkan rekod. Betulkan rekod itu, dan perkara ini hilang sendiri.'],
    ['Bagaimana tarikh sasaran ditentukan?', 'Ia dikira dari hari perkara itu bermula, bukan dari tarikh kutipan. Contohnya, rekod yang dikembalikan hari ini perlu dibetulkan dalam 3 hari dari hari ini.'],
    ['Saya tersilap mengambil atau menyelesaikan perkara. Boleh dibatalkan?', 'Ya. Tekan "Batal Ambil" pada perkara yang anda ambil. Bagi perkara yang sudah selesai, pilih status Selesai dalam tapisan dan tekan "Buka Semula". Hanya orang yang mengambil atau menyelesaikan perkara itu, atau Pentadbir, boleh membatalkannya.'],
];
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Bantuan | Sisa Makanan</title>

    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/food-waste-css/food-waste.css', true)) ?>">
</head>

<body>

    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>

        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>
                <?php require dirname(__DIR__) . '/Record/FlashAlert.php'; ?>

                <div class="row g-3 g-lg-4">
                    <div class="col-12 col-lg-8 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Aliran kerja modul -->
                        <section class="isisa-card p-3 p-md-4 animate-in delay-1" aria-labelledby="helpStepsTitle">
                            <h2 class="h6 fw-semibold mb-1" id="helpStepsTitle">Cara Modul Ini Berfungsi</h2>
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

                    <div class="col-12 col-lg-4 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Hubungi -->
                        <aside class="isisa-card p-3 p-md-4 animate-in delay-2" aria-labelledby="helpContactTitle">
                            <h2 class="h6 fw-semibold mb-1" id="helpContactTitle">Hubungi</h2>
                            <p class="text-muted small mb-3">Nama, telefon dan e-mel pegawai akan dimasukkan apabila disahkan oleh JKAKS.</p>
                            <dl class="small mb-3">
                                <dt class="fw-semibold">Pegawai bertanggungjawab modul</dt>
                                <dd class="text-muted mb-2">Akan dimaklumkan</dd>
                                <?php foreach ($view['zones'] as $zone): ?>
                                    <dt class="fw-semibold">Penyelia <?= e($zone['name']) ?></dt>
                                    <dd class="text-muted mb-2"><?= e($zone['supervisors'] !== [] ? implode(', ', $zone['supervisors']) : 'Akan dimaklumkan') ?> · <?= e(implode(', ', $zone['centres'])) ?></dd>
                                <?php endforeach; ?>
                            </dl>
                            <address class="small text-muted mb-0">
                                <strong class="fw-semibold text-body">Jabatan Kebersihan Awam dan Kelestarian Sisa</strong><br>
                                Tingkat 4, Wisma MBSA, Persiaran Perbandaran,<br>
                                Seksyen 14, 40000 Shah Alam, Selangor
                            </address>
                        </aside>

                        <!-- Maklum balas -->
                        <section class="isisa-card p-3 p-md-4 animate-in delay-3" id="maklum-balas" aria-labelledby="helpFeedbackTitle">
                            <h2 class="h6 fw-semibold mb-1" id="helpFeedbackTitle">Maklum Balas</h2>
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
                                <button type="submit" class="btn btn-primary toolbar-ctl w-100 justify-content-center"><i class="bi bi-send" aria-hidden="true"></i><span>Hantar Maklum Balas</span></button>
                            </form>

                            <?php if ($view['mine'] !== []): ?>
                                <h3 class="small fw-semibold mt-4 mb-2">Maklum Balas Anda</h3>
                                <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                                    <?php foreach ($view['mine'] as $f): ?>
                                        <li class="border-top pt-2">
                                            <div><span class="fw-medium"><?= e($f['reference_no']) ?></span> · <?= e($view['subjects'][$f['subject']] ?? '') ?> · <span class="text-muted"><?= e(fwDate('d M Y, H:i', $f['at'])) ?></span></div>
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
            <?php foreach ($view['flash'] as $f): if (in_array($f['type'], ['error', 'warning', 'success'], true)) continue; ?>
                toastr[<?= json_encode(in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info') ?>](<?= json_encode((string) $f['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
            <?php endforeach; ?>
        });
    </script>

</body>

</html>
