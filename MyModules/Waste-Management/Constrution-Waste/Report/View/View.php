<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ViewController.php): POST saves the next step and redirects, GET returns the data to show
require_once __DIR__ . '/ViewController.php';
$view  = handleCwReportView();
$r     = $view['r'];
$st    = $view['status'];
$old   = $view['old'];
$month = cwMonthName($r['month']);
$step  = $r['step'];

/** A list of check results. */
$checkList = static function (array $items, array $explain = []): string {
    $html = '<ul class="list-unstyled small mb-0 d-flex flex-column gap-2">';
    foreach ($items as $c) {
        // Status dalam teks juga (pembaca skrin), bukan ikon dan warna sahaja (WCAG 1.4.1, 1.1.1)
        [$icon, $tone, $said] = match ($c['ok']) {
            true    => ['bi-check-circle-fill', 'text-success', 'Lulus'],
            false   => ['bi-exclamation-circle-fill', 'text-danger', 'Tidak lulus'],
            'note'  => ['bi-info-circle-fill', 'text-warning-emphasis', 'Makluman'],
            default => ['bi-dash-circle', 'text-muted', 'Tidak disemak'],
        };
        $html .= '<li class="d-flex gap-2"><i class="bi ' . $icon . ' ' . $tone . ' mt-1" aria-hidden="true"></i><div><span class="visually-hidden">' . $said . ': </span><span class="fw-semibold">' . e($c['name']) . '.</span> ' . e($c['text']);
        if (isset($c['code'], $explain[$c['code']]) && $explain[$c['code']] !== '') {
            $html .= '<div class="text-muted fst-italic mt-1">Penjelasan: ' . e($explain[$c['code']]) . '</div>';
        }
        $html .= '</div></li>';
    }

    return $html . '</ul>';
};

/** A return form inside <details> (steps 1 and 3). */
$returnForm = static function () use ($view, $r, $old): string {
    return '<details class="mt-3"><summary class="small fw-semibold">Kembalikan kepada ' . e(CwReport::OPERATOR) . '</summary>'
        . '<form method="post" action="' . e($view['postUrl']) . '" class="mt-2" novalidate data-cw-validate>' . csrfField()
        . '<input type="hidden" name="versi" value="' . e($r['version']) . '"><input type="hidden" name="tindakan" value="KEMBALI">'
        . '<label for="cwReturnNote" class="form-label small">Apa yang perlu dibetulkan?</label>'
        . '<textarea id="cwReturnNote" name="catatan_kembali" rows="3" maxlength="' . CW_NOTE_MAX . '" class="form-control mb-2" minlength="' . CW_REASON_MIN . '" required>' . e((string) ($old['catatan_kembali'] ?? '')) . '</textarea>'
        . '<div class="invalid-feedback mb-2">' . e(sprintf('Apa yang perlu dibetulkan mesti antara %d dan %d aksara.', CW_REASON_MIN, CW_NOTE_MAX)) . '</div>'
        . '<button type="submit" class="btn toolbar-ctl toolbar-ctl-outline w-100 justify-content-center"><i class="bi bi-arrow-return-left" aria-hidden="true"></i><span>Kembalikan</span></button></form></details>';
};

/** The way to correct trips (steps 1 to 3 of a month with a trip file): the Senarai Trip tab. */
$tripFixLink = static function () use ($view, $r): string {
    if (!$view['mayFixTrip']) {
        return '';
    }

    return '<a href="' . e(routeUrl('waste-construction-report-view', ['bulan' => $r['month'], 'tab' => 'trip'])) . '" class="btn toolbar-ctl toolbar-ctl-outline w-100 justify-content-center mt-2"><i class="bi bi-pencil" aria-hidden="true"></i><span>Betulkan Trip</span></a>'
        . '<p class="form-text mt-2 mb-0">Pilih trip dalam Senarai Trip. Sebab wajib dan jumlah dikira semula.</p>';
};

/** A one-button step form. */
$stepButton = static function (string $action, string $icon, string $label) use ($view, $r): string {
    return '<form method="post" action="' . e($view['postUrl']) . '">' . csrfField()
        . '<input type="hidden" name="versi" value="' . e($r['version']) . '"><input type="hidden" name="tindakan" value="' . e($action) . '">'
        . '<button type="submit" class="btn btn-primary toolbar-ctl w-100 justify-content-center"><i class="bi ' . e($icon) . '" aria-hidden="true"></i><span>' . e($label) . '</span></button></form>';
};
?>
<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($month) ?> | Sisa Binaan</title>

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
                <?php $breadcrumbs = breadcrumbTrail(); $breadcrumbs[count($breadcrumbs) - 1]['label'] = $month; require SRC_PATH . '/components/breadcrumbs.php'; ?>
                <?php require dirname(__DIR__, 2) . '/Shared/FlashAlert.php'; ?>

                <?php $cwBannerPost = $view['postUrl']; require dirname(__DIR__, 2) . '/Shared/SampleBanner.php'; ?>

                <div class="d-flex mb-3">
                    <a href="<?= e(routeUrl('waste-construction-report')) ?>" class="btn toolbar-ctl toolbar-ctl-outline">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i><span>Laporan Bulanan</span>
                    </a>
                </div>

                <div class="row g-3 g-lg-4">
                    <div class="col-12 col-xl-8 d-flex flex-column gap-3 gap-lg-4">
                        <?php if (!$view['hasData']): ?>
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="cwEmptyTitle">
                                <h2 class="h6 fw-semibold mb-2" id="cwEmptyTitle">Laporan <?= e($month) ?></h2>
                                <p class="small mb-2"><?= e($st['name']) ?>. Tarikh akhir <?= e(cwDate(cwDue($r['month']))) ?><?= cwOverdue($r) ? ', sudah lepas' : '' ?>.</p>
                                <?php if ($r['returned'] && $r['note'] !== ''): ?>
                                    <p class="small mb-0"><span class="fw-semibold">Perlu dibetulkan:</span> <?= e($r['note']) ?></p>
                                <?php endif; ?>
                            </section>
                        <?php else: ?>

                            <?php if ($view['trips'] !== []): require __DIR__ . '/TripTabs.php'; endif; ?>
                            <?php if ($view['tab'] === 'ringkasan'): ?>

                            <?php if ($view['correcting']): $b = $old['betul'] ?? null; ?>
                                <!-- Pembetulan oleh PPKP Kanan (langkah 3): sebab wajib, nilai asal dikekalkan -->
                                <section class="isisa-card p-3 p-md-4 border border-primary" id="pembetulan" aria-labelledby="cwFixTitle">
                                    <h2 class="h6 fw-semibold mb-1" id="cwFixTitle">Pembetulan Angka</h2>
                                    <p class="text-muted small mb-3">Ubah angka yang salah sahaja. Sebab wajib; nilai lama dan baharu direkod dalam sejarah.</p>
                                    <form method="post" action="<?= e($view['postUrl']) ?>" class="form-isisa" novalidate data-cw-validate>
                                        <?= csrfField() ?>
                                        <input type="hidden" name="versi" value="<?= e($r['version']) ?>">
                                        <input type="hidden" name="tindakan" value="BETUL">
                                        <div class="table-responsive">
                                            <table class="table table-isisa align-middle mb-3">
                                                <thead><tr><th scope="col">Jenis / Sumber</th><th scope="col" class="text-end cw-col-trips">Trip</th><th scope="col" class="text-end cw-col-tonnes">Berat (tan)</th></tr></thead>
                                                <tbody>
                                                    <?php foreach (['types' => ['jenis', CwReport::TYPES], 'sources' => ['sumber', CwReport::SOURCES]] as $key => [$field, $list]): ?>
                                                        <?php foreach ($list as $code => $name): [$w, $t] = $r[$key][$code]; ?>
                                                            <tr>
                                                                <th scope="row" class="fw-normal"><?= e($name) ?></th>
                                                                <td><input type="number" name="<?= e($field) ?>[<?= e($code) ?>][trip]" value="<?= e((string) ($b[$field][$code]['trip'] ?? ($t ?? ''))) ?>" min="0" step="1" class="form-control text-end tabular-nums" aria-label="<?= e($name) ?>: trip"></td>
                                                                <td><input type="number" name="<?= e($field) ?>[<?= e($code) ?>][tan]" value="<?= e((string) ($b[$field][$code]['tan'] ?? number_format((float) $w, 2, '.', ''))) ?>" min="0" step="0.01" class="form-control text-end tabular-nums" aria-label="<?= e($name) ?>: berat (tan)"></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <label for="cwFixReason" class="form-label">Sebab Pembetulan</label>
                                        <textarea id="cwFixReason" name="sebab" rows="2" maxlength="<?= CW_NOTE_MAX ?>" class="form-control mb-3" minlength="<?= CW_REASON_MIN ?>" required><?= e((string) ($b['sebab'] ?? '')) ?></textarea>
                                        <div class="invalid-feedback mb-3"><?= e(sprintf('Sebab pembetulan mesti antara %d dan %d aksara.', CW_REASON_MIN, CW_NOTE_MAX)) ?></div>
                                        <div class="d-flex flex-wrap gap-2">
                                            <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan Pembetulan</span></button>
                                            <a href="<?= e($view['postUrl']) ?>" class="btn toolbar-ctl toolbar-ctl-outline">Batal</a>
                                        </div>
                                    </form>
                                </section>
                            <?php endif; ?>

                            <section class="isisa-card p-3 p-md-4" aria-labelledby="cwChecksTitle">
                                <h2 class="h6 fw-semibold mb-3" id="cwChecksTitle">Semakan Semasa Serahan</h2>
                                <?= $checkList($view['checks']) ?>
                                <?php if ($r['explanation'] !== ''): ?>
                                    <div class="alert alert-light border small mt-3 mb-0"><span class="fw-semibold">Penjelasan <?= e(CwReport::OPERATOR) ?>:</span> <?= e($r['explanation']) ?></div>
                                <?php endif; ?>
                            </section>

                            <?php if ($r['recon'] !== null): ?>
                                <section class="isisa-card p-3 p-md-4" aria-labelledby="cwReconTitle">
                                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                                        <h2 class="h6 fw-semibold mb-0" id="cwReconTitle">Rekonsiliasi</h2>
                                        <span class="small text-muted">Dijalankan <?= e(cwDate($r['recon']['at'])) ?>, <?= e(substr($r['recon']['at'], 11, 5)) ?></span>
                                    </div>
                                    <?= $checkList($r['recon']['items'], $r['recon']['explain']) ?>
                                </section>
                            <?php endif; ?>

                            <section class="isisa-card p-3 p-md-4" aria-labelledby="cwTypeTitle">
                                <h2 class="h6 fw-semibold mb-3" id="cwTypeTitle">Penerimaan Mengikut Jenis Sisa</h2>
                                <?= cwMonthTable($r, $view['all'], 'types') ?>
                            </section>

                            <section class="isisa-card p-3 p-md-4" aria-labelledby="cwSourceTitle">
                                <h2 class="h6 fw-semibold mb-3" id="cwSourceTitle">Penerimaan Mengikut Sumber Sisa</h2>
                                <?= cwMonthTable($r, $view['all'], 'sources') ?>
                            </section>

                            <?php if ($r['materials'] !== null): $mt = (float) cwMaterialSum($r); ?>
                                <section class="isisa-card p-3 p-md-4" aria-labelledby="cwMatTitle">
                                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                                        <h2 class="h6 fw-semibold mb-0" id="cwMatTitle">Bahan Keluar dari MRF</h2>
                                        <?php if ($r['materials_example']): ?><span class="small text-muted">Angka contoh, bukan data sebenar</span><?php endif; ?>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-isisa align-middle mb-0">
                                            <thead><tr><th scope="col">Bahan</th><th scope="col">Kategori</th><th scope="col" class="text-end">Berat (tan)</th><th scope="col" class="text-end">Bahagian</th></tr></thead>
                                            <tbody class="tabular-nums">
                                                <?php foreach (CwReport::MATERIALS as $code => [$name, $recovered]): $w = (float) ($r['materials'][$code] ?? 0); ?>
                                                    <tr><th scope="row" class="fw-normal"><?= e($name) ?></th><td class="small text-muted"><?= $recovered ? 'Dipulihkan' : 'Dilupuskan' ?></td><td class="text-end"><?= e(cwTonnes($w)) ?></td><td class="text-end"><?= $mt > 0 ? number_format($w / $mt * 100) . '%' : '—' ?></td></tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                            <tfoot><tr class="fw-semibold tabular-nums"><td colspan="2">Jumlah</td><td class="text-end"><?= e(cwTonnes($mt)) ?></td><td></td></tr></tfoot>
                                        </table>
                                    </div>
                                </section>
                            <?php endif; ?>

                            <?php $sum = $view['summary']; $sOld = isset($old['rumusan']) ? $old : null; ?>
                            <section class="isisa-card p-3 p-md-4" id="rumusan" aria-labelledby="cwSumTitle">
                                <h2 class="h6 fw-semibold mb-1" id="cwSumTitle">Rumusan PPKP untuk Jawatankuasa</h2>
                                <p class="text-muted small mb-3">Ringkasan laporan <?= e(CwReport::OPERATOR) ?> bulan ini oleh PPKP, untuk Mesyuarat Jawatankuasa Kebersihan &amp; Pengindahan Bandar. Ia dimuatkan dalam laporan jawatankuasa sebagai bahagian L.</p>
                                <?php if ($sum !== null): ?>
                                    <?= cwSummaryHtml($sum, 'h3') ?>
                                    <p class="small text-muted mb-0"><?= e(cwSummaryByline($sum)) ?><?= (int) ($sum['edits'] ?? 0) > 0 ? ' Perubahan dalam Sejarah Rekod.' : '' ?></p>
                                <?php elseif ($r['imported']): ?>
                                    <p class="small text-muted mb-0">Tiada rumusan dalam rekod yang diimport.</p>
                                <?php elseif ($step < 2): ?>
                                    <p class="small text-muted mb-0">PPKP menulis rumusan selepas laporan diterima.</p>
                                <?php elseif (!$view['maySummary']): ?>
                                    <p class="small text-muted mb-0">Rumusan belum ditulis.</p>
                                <?php endif; ?>

                                <?php if ($view['maySummary']): $fromDraft = $sum === null && $sOld === null; ?>
                                    <details class="<?= $sum !== null ? 'border-top pt-3 mt-3' : '' ?>" <?= $sum === null || $sOld !== null || ($_GET['rumusan'] ?? '') === '1' ? 'open' : '' ?>>
                                        <summary class="small fw-semibold"><?= $sum === null ? 'Tulis Rumusan' : 'Ubah Rumusan' ?></summary>
                                        <form method="post" action="<?= e($view['postUrl']) ?>" class="form-isisa mt-3" novalidate>
                                            <?= csrfField() ?>
                                            <input type="hidden" name="versi" value="<?= e($r['version']) ?>">
                                            <input type="hidden" name="tindakan" value="RUMUSAN">
                                            <div class="mb-3">
                                                <label for="cwSumText" class="form-label">Perkara Utama</label>
                                                <textarea id="cwSumText" name="rumusan" rows="7" maxlength="<?= CW_SUMMARY_MAX ?>" class="form-control" required aria-describedby="cwSumTextHelp"><?= e((string) ($sOld['rumusan'] ?? $sum['text'] ?? $view['summaryDraft'])) ?></textarea>
                                                <div id="cwSumTextHelp" class="form-text"><?= $fromDraft ? 'Draf awal disediakan oleh sistem daripada angka bulan ini. Semak, ubah dan tambah apa yang perlu diketahui jawatankuasa. ' : '' ?><?= CW_SUMMARY_MIN ?> hingga <?= number_format(CW_SUMMARY_MAX) ?> aksara.</div>
                                            </div>
                                            <div class="mb-3">
                                                <label for="cwSumIssues" class="form-label">Isu dan Pemerhatian (Pilihan)</label>
                                                <textarea id="cwSumIssues" name="isu" rows="3" maxlength="<?= CW_SUMMARY_PART_MAX ?>" class="form-control" placeholder="Contoh: kawasan asal tidak dinyatakan bagi banyak trip."><?= e((string) ($sOld['isu'] ?? $sum['issues'] ?? '')) ?></textarea>
                                            </div>
                                            <div class="mb-3">
                                                <label for="cwSumActions" class="form-label">Cadangan Tindakan (Pilihan)</label>
                                                <textarea id="cwSumActions" name="cadangan" rows="3" maxlength="<?= CW_SUMMARY_PART_MAX ?>" class="form-control" placeholder="Contoh: minta McSynergy menyatakan kawasan asal bagi setiap trip."><?= e((string) ($sOld['cadangan'] ?? $sum['actions'] ?? '')) ?></textarea>
                                            </div>
                                            <div class="d-flex justify-content-end pt-3 border-top">
                                                <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan Rumusan</span></button>
                                            </div>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </section>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-xl-4 d-flex flex-column gap-3 gap-lg-4">
                        <!-- Status, langkah dan tindakan. Disemak semula oleh pelayan (ViewController.php) -->
                        <section class="isisa-card p-3 p-md-4" id="tindakan" aria-labelledby="cwStatusTitle">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                <h2 class="h6 fw-semibold mb-0" id="cwStatusTitle"><?= e($month) ?></h2>
                                <span class="badge-status badge-status-<?= e($st['badge']) ?>"><i class="bi bi-circle-fill" aria-hidden="true"></i><?= e($st['name']) ?></span>
                            </div>
                            <p class="small text-muted mb-3"><?= e(cwWaiting($r)) ?><?= $r['amended'] ? ' · Dipinda' : '' ?></p>

                            <ol class="list-unstyled small d-flex flex-column gap-2 mb-3" aria-label="Langkah laporan">
                                <?php foreach (CW_STEPS as $i => [$title, $who]): $done = $i < $step; $now = $i === $step; ?>
                                    <li class="d-flex gap-2<?= $done || $now ? '' : ' text-muted' ?>" <?= $now ? 'aria-current="step"' : '' ?>>
                                        <i class="bi <?= $done ? 'bi-check-circle-fill text-success' : ($now ? 'bi-arrow-right-circle-fill text-primary' : 'bi-circle') ?> mt-1" aria-hidden="true"></i>
                                        <div>
                                            <span class="visually-hidden"><?= $done ? 'Selesai: ' : ($now ? 'Langkah semasa: ' : 'Belum: ') ?></span>
                                            <div class="<?= $now ? 'fw-semibold' : '' ?>"><?= $i === 0 && $r['returned'] && $now ? 'Dikembalikan untuk pembetulan' : ($i === 5 && $now && $r['verified'] ? 'Disahkan; menunggu kunci' : e($title)) ?></div>
                                            <div class="text-muted"><?= e($who) ?></div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                                <li class="d-flex gap-2<?= $step === 6 ? '' : ' text-muted' ?>">
                                    <i class="bi <?= $step === 6 ? 'bi-lock-fill text-success' : 'bi-lock' ?> mt-1" aria-hidden="true"></i>
                                    <div class="<?= $step === 6 ? 'fw-semibold' : '' ?>"><span class="visually-hidden"><?= $step === 6 ? 'Selesai: ' : 'Belum: ' ?></span>Dikunci</div>
                                </li>
                            </ol>

                            <div class="border-top pt-3">
                                <?php if (!$view['mayAct']): ?>
                                    <?php if ($step === 6): ?>
                                        <p class="small mb-0"><i class="bi bi-lock" aria-hidden="true"></i> Dikunci. Rekod digunakan dalam laporan jawatankuasa dan tidak boleh diubah. Hanya pentadbir boleh membukanya semula.</p>
                                    <?php elseif ($step === 0 && !cwMonthEnded($r['month'])): ?>
                                        <p class="small mb-0">Laporan boleh dihantar selepas bulan ini tamat.</p>
                                    <?php else: ?>
                                        <p class="small mb-0"><?= e(cwWaiting($r)) ?>: <?= e(CW_STEPS[$step][0]) ?>.</p>
                                    <?php endif; ?>

                                <?php elseif ($step === 0): ?>
                                    <a href="<?= e($view['submitUrl']) ?>" class="btn btn-primary toolbar-ctl w-100 justify-content-center"><i class="bi bi-upload" aria-hidden="true"></i><span><?= $r['returned'] ? 'Betulkan dan Hantar Semula' : ($r['draft'] ? 'Sambung Draf' : 'Hantar Laporan') ?></span></a>

                                <?php elseif ($step === 1): ?>
                                    <p class="small">Semak keputusan semakan, penjelasan dan laporan PDF, kemudian terima atau kembalikan.</p>
                                    <?= $stepButton('TERIMA', 'bi-check2', 'Terima Laporan') ?>
                                    <?= $tripFixLink() ?>
                                    <?= $returnForm() ?>

                                <?php elseif ($step === 2): ?>
                                    <?php if ($view['summary'] === null): ?>
                                        <p class="small">Tulis rumusan PPKP untuk jawatankuasa dahulu. Sistem menyediakan draf daripada angka bulan ini.</p>
                                        <a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $r['month']])) ?>#rumusan" class="btn btn-primary toolbar-ctl w-100 justify-content-center"><i class="bi bi-pencil-square" aria-hidden="true"></i><span>Tulis Rumusan</span></a>
                                    <?php else: ?>
                                        <p class="small">Rumusan sudah ditulis. Rekod laporan dalam sistem untuk disemak oleh PPKP Kanan.</p>
                                        <?= $stepButton('REKOD', 'bi-database-check', 'Rekod dalam Sistem') ?>
                                    <?php endif; ?>
                                    <?= $tripFixLink() ?>

                                <?php elseif ($step === 3): ?>
                                    <p class="small">Semak angka dan rumusan PPKP (boleh diubah). Pembetulan memerlukan sebab dan nilai asal <?= e(CwReport::OPERATOR) ?> dikekalkan.</p>
                                    <?= $stepButton('SEMAK', 'bi-check2-square', 'Semakan Selesai') ?>
                                    <?php if ($view['trips'] !== []): ?>
                                        <?= $tripFixLink() ?>
                                    <?php else: ?>
                                        <a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $r['month'], 'betul' => 1])) ?>#pembetulan" class="btn toolbar-ctl toolbar-ctl-outline w-100 justify-content-center mt-2"><i class="bi bi-pencil" aria-hidden="true"></i><span>Buat Pembetulan</span></a>
                                    <?php endif; ?>
                                    <?= $returnForm() ?>

                                <?php elseif ($step === 4): ?>
                                    <p class="small">Sistem menyemak angka bulan ini, bahan keluar dari MRF, jumlah terkumpul dan perbandingan dengan bulan biasa.</p>
                                    <?= $stepButton('REKON', 'bi-arrow-left-right', 'Jalankan Rekonsiliasi') ?>

                                <?php elseif ($step === 5 && !$r['verified']): $failed = array_filter($r['recon']['items'] ?? [], static fn(array $c): bool => $c['ok'] === false); ?>
                                    <form method="post" action="<?= e($view['postUrl']) ?>" novalidate data-cw-validate>
                                        <?= csrfField() ?>
                                        <input type="hidden" name="versi" value="<?= e($r['version']) ?>">
                                        <input type="hidden" name="tindakan" value="SAH">
                                        <?php if ($failed === []): ?>
                                            <p class="small">Semua semakan rekonsiliasi lulus.</p>
                                        <?php else: ?>
                                            <p class="small"><?= count($failed) ?> semakan tidak lulus. Tulis penjelasan bagi setiap satu sebelum mengesahkan.</p>
                                            <?php foreach ($failed as $c): ?>
                                                <label for="cwExplain<?= e($c['code']) ?>" class="form-label small fw-semibold"><?= e($c['name']) ?></label>
                                                <textarea id="cwExplain<?= e($c['code']) ?>" name="penjelasan[<?= e($c['code']) ?>]" rows="2" maxlength="<?= CW_NOTE_MAX ?>" class="form-control mb-2" minlength="<?= CW_REASON_MIN ?>" required><?= e((string) ($old['penjelasan'][$c['code']] ?? '')) ?></textarea>
                                                <div class="invalid-feedback mb-2"><?= e(sprintf('Penjelasan mesti antara %d dan %d aksara.', CW_REASON_MIN, CW_NOTE_MAX)) ?></div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <button type="submit" class="btn btn-primary toolbar-ctl w-100 justify-content-center"><i class="bi bi-patch-check" aria-hidden="true"></i><span>Sahkan Rekod</span></button>
                                    </form>

                                <?php elseif ($step === 5): ?>
                                    <p class="small">Disahkan. Mengunci rekod menjadikannya muktamad untuk laporan jawatankuasa.</p>
                                    <?= $stepButton('KUNCI', 'bi-lock', 'Kunci Rekod') ?>

                                <?php else: ?>
                                    <p class="small"><i class="bi bi-lock" aria-hidden="true"></i> Dikunci. Sebagai pentadbir, anda boleh membukanya semula dengan sebab; PPKP Kanan perlu menyemaknya semula.</p>
                                    <details>
                                        <summary class="small fw-semibold">Buka Semula Rekod</summary>
                                        <form method="post" action="<?= e($view['postUrl']) ?>" class="mt-2" novalidate data-cw-validate>
                                            <?= csrfField() ?>
                                            <input type="hidden" name="versi" value="<?= e($r['version']) ?>">
                                            <input type="hidden" name="tindakan" value="BUKA">
                                            <label for="cwReopen" class="form-label small">Sebab dibuka semula</label>
                                            <textarea id="cwReopen" name="sebab_buka" rows="3" maxlength="<?= CW_NOTE_MAX ?>" class="form-control mb-2" minlength="<?= CW_REASON_MIN ?>" required><?= e((string) ($old['sebab_buka'] ?? '')) ?></textarea>
                                            <div class="invalid-feedback mb-2"><?= e(sprintf('Sebab dibuka semula mesti antara %d dan %d aksara.', CW_REASON_MIN, CW_NOTE_MAX)) ?></div>
                                            <button type="submit" class="btn toolbar-ctl toolbar-ctl-outline w-100 justify-content-center"><i class="bi bi-unlock" aria-hidden="true"></i><span>Buka Semula</span></button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </div>
                        </section>

                        <?php if ($view['hasData']): ?>
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="cwInfoTitle">
                                <h2 class="h6 fw-semibold mb-3" id="cwInfoTitle">Butiran</h2>
                                <dl class="row small mb-0">
                                    <dt class="col-5 fw-normal text-muted">Tarikh akhir</dt><dd class="col-7"><?= e(cwDate(cwDue($r['month']))) ?></dd>
                                    <dt class="col-5 fw-normal text-muted">Dihantar</dt><dd class="col-7"><?= $r['imported'] ? 'Diimport' : e(cwDate($r['submitted_at'])) . (cwLate($r) ? ' <span class="text-danger fw-medium">Lewat</span>' : '') ?></dd>
                                    <dt class="col-5 fw-normal text-muted">Jumlah trip</dt><dd class="col-7 tabular-nums"><?= e(cwInt($r['trips'])) ?></dd>
                                    <dt class="col-5 fw-normal text-muted">Berat diterima</dt><dd class="col-7 tabular-nums"><?= e(cwTonnes(cwSum($r, 'types'))) ?> tan</dd>
                                    <dt class="col-5 fw-normal text-muted">Kemudahan</dt><dd class="col-7"><?= e(CwReport::facilityName()) ?></dd>
                                    <?php if (($r['trip_file'] ?? null) !== null): ?>
                                        <dt class="col-5 fw-normal text-muted">Fail trip</dt><dd class="col-7 text-break"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> <?= e($r['trip_file']['name']) ?> <span class="text-muted">(<?= e(cwInt($r['trip_file']['count'])) ?> trip)</span></dd>
                                    <?php elseif (cwHasData($r)): ?>
                                        <dt class="col-5 fw-normal text-muted">Fail trip</dt><dd class="col-7 text-muted">Tiada (angka bulanan sahaja)</dd>
                                    <?php endif; ?>
                                    <?php if ($r['attachment'] !== null): ?>
                                        <dt class="col-5 fw-normal text-muted">Laporan PDF</dt><dd class="col-7 text-break mb-0"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                                            <?php if ($r['attachment']['size'] !== null): ?><a href="<?= e(routeUrl('waste-construction-report-view', ['bulan' => $r['month'], 'pdf' => 1])) ?>" target="_blank" rel="noopener"><?= e($r['attachment']['name']) ?><span class="visually-hidden"> (tab baharu)</span></a> <span class="text-muted">(<?= e($r['attachment']['size'] >= 1048576 ? number_format($r['attachment']['size'] / 1048576, 1) . ' MB' : number_format(max(1, (int) round($r['attachment']['size'] / 1024))) . ' KB') ?>)</span>
                                            <?php else: ?><?= e($r['attachment']['name']) ?> <span class="text-muted">(rekod contoh: tiada fail)</span><?php endif; ?></dd>
                                    <?php endif; ?>
                                </dl>
                            </section>
                        <?php endif; ?>

                        <section class="isisa-card p-3 p-md-4" aria-labelledby="cwLogTitle">
                            <h2 class="h6 fw-semibold mb-3" id="cwLogTitle">Sejarah Rekod</h2>
                            <?php if ($r['log'] === []): ?>
                                <p class="small text-muted mb-0">Belum ada tindakan.</p>
                            <?php else: ?>
                                <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                                    <?php foreach (array_reverse($r['log']) as $l): ?>
                                        <li class="border-start border-2 ps-2">
                                            <div class="text-break"><?= e($l['what']) ?></div>
                                            <div class="text-muted"><?= e($l['who']) ?><?= $l['at'] !== '' ? ' · ' . e(cwDate($l['at'])) . ', ' . e(substr($l['at'], 11, 5)) : '' ?></div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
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
