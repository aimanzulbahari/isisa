<?php

declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/AnalysisController.php';
$view = handleOpkAnalysis();
$f = $view['f'];

$pageTitle   = 'Analisis Pintar';
$pageHeading = 'Analisis Pintar';
$pageIntro   = 'Amaran automatik: laporan lewat atau tidak dihantar, tiket timbang berganda, perbezaan berat dengan fasiliti, kenderaan melebihi kapasiti, semakan tertunggak dan kontrak hampir tamat.';
require dirname(__DIR__) . '/Shared/LayoutTop.php';
?>

<section class="isisa-card p-3 mb-4 opk-no-print animate-in delay-1">
    <form method="get" action="<?= e(routeUrl('waste-contractor-analysis')) ?>" class="table-toolbar flex-wrap">
        <label class="small fw-semibold mb-0" for="aDari">Tempoh rumusan</label>
        <input type="date" id="aDari" name="dari" value="<?= e($f['dari']) ?>" class="form-control toolbar-ctl" style="max-width:170px">
        <span class="text-muted">&ndash;</span>
        <input type="date" name="hingga" value="<?= e($f['hingga']) ?>" class="form-control toolbar-ctl" style="max-width:170px" aria-label="Hingga">
        <input type="hidden" name="sah" value="1">
        <button class="btn btn-primary toolbar-ctl"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Kemas kini</button>
    </form>
</section>

<section class="row g-3 g-lg-4 mb-4" aria-label="Bilangan amaran mengikut keutamaan">
    <?= opkStatCard('bi-exclamation-octagon', (string) ($view['counts']['Tinggi'] ?? 0), 'Keutamaan tinggi', 'Perlu tindakan segera', 1, 'danger') ?>
    <?= opkStatCard('bi-exclamation-triangle', (string) ($view['counts']['Sederhana'] ?? 0), 'Keutamaan sederhana', 'Perlu disemak', 2, 'warning') ?>
    <?= opkStatCard('bi-info-circle', (string) ($view['counts']['Rendah'] ?? 0), 'Keutamaan rendah', 'Untuk makluman', 3) ?>
</section>

<div class="row g-3 g-lg-4 mb-4">
    <div class="col-12 col-xl-7">
        <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-2">
            <h2 class="h6 fw-semibold mb-3">Amaran &amp; Tindakan Susulan</h2>
            <?php if (!$view['findings']): ?><p class="small text-muted mb-0">Tiada isu dikesan. Data kelihatan konsisten.</p><?php endif; ?>
            <ul class="opk-findings">
                <?php foreach ($view['findings'] as $d):
                    $tone = ['Tinggi' => 'danger', 'Sederhana' => 'warning', 'Rendah' => 'info'][$d['tahap']]; ?>
                    <li class="opk-finding f-<?= e(strtolower($d['tahap'])) ?>">
                        <div class="d-flex align-items-center gap-2 mb-1"><span class="badge-status badge-status-<?= $tone ?>"><?= e($d['tahap']) ?></span> <b class="small"><?= e($d['kat']) ?></b></div>
                        <div class="small"><?= $d['mesej'] ?></div>
                        <?php if ($d['pautan']): ?><a class="small" href="<?= e($d['pautan']) ?>">Semak <i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
    <div class="col-12 col-xl-5 d-flex flex-column gap-3 gap-lg-4">
        <section class="isisa-card p-3 p-md-4 animate-in delay-2">
            <h2 class="h6 fw-semibold mb-2">Rumusan Automatik</h2>
            <p class="small mb-1"><?= $view['summary'] ?></p>
            <p class="small text-muted mb-0">Dijana secara automatik daripada laporan disahkan.</p>
        </section>
        <section class="isisa-card p-3 p-md-4 animate-in delay-3">
            <h2 class="h6 fw-semibold mb-2">Rumusan &amp; Cadangan AI</h2>
            <?php if ($view['ai']): ?>
                <div class="alert alert-<?= $view['ai'][0] ? 'info' : 'danger' ?> small opk-ai-text"><?= e($view['ai'][1]) ?></div>
                <?php if ($view['ai'][0]): ?><p class="small text-muted">Dijana oleh model AI (<?= e($view['aiModel']) ?>). Sila semak sebelum digunakan dalam laporan rasmi.</p><?php endif; ?>
            <?php endif; ?>
            <?php if (!$view['aiReady']): ?>
                <p class="small mb-1">Ciri ini menghantar <b>data agregat sahaja</b> (tiada maklumat peribadi) kepada model AI untuk menjana rumusan, pemerhatian dan cadangan tindakan dalam Bahasa Melayu.</p>
                <p class="small text-muted mb-0">Untuk mengaktifkan, isi <code>OPK_AI_API_KEY</code> (dan pilihan <code>OPK_AI_PROVIDER</code>, <code>OPK_AI_MODEL</code>) dalam fail <code>.env</code>.</p>
            <?php else: ?>
                <form method="post" action="<?= e(routeUrl('waste-contractor-analysis', ['dari' => $f['dari'], 'hingga' => $f['hingga'], 'sah' => 1])) ?>">
                    <?= csrfField() ?><button class="btn btn-primary" name="jana_ai" value="1"><i class="bi bi-stars" aria-hidden="true"></i> Jana Rumusan AI</button>
                </form>
            <?php endif; ?>
        </section>
        <section class="isisa-card p-3 p-md-4 animate-in delay-4">
            <h2 class="h6 fw-semibold mb-2">Kaedah Semakan</h2>
            <ul class="small mb-0 ps-3">
                <li><b>Laporan lewat</b> &ndash; melepasi tarikh akhir (Harian +<?= OPK_TEMPOH_HANTAR['Harian'] ?>, Mingguan +<?= OPK_TEMPOH_HANTAR['Mingguan'] ?>, Bulanan +<?= OPK_TEMPOH_HANTAR['Bulanan'] ?> hari) tetapi belum dihantar.</li>
                <li><b>Laporan tidak dihantar</b> &ndash; hari dalam 14 hari lepas yang tiada laporan langsung bagi kontraktor aktif yang berkenderaan.</li>
                <li><b>Tiket berganda</b> &ndash; no. tiket timbang sama dalam lebih daripada satu trip.</li>
                <li><b>Ketepatan laporan</b> &ndash; &ge; 8% trip berbeza &gt; <?= OPK_TOLERANSI_BERAT * 100 ?>% daripada tiket, atau purata beza &ge; 1.5% (90 hari).</li>
                <li><b>Melebihi kapasiti</b> &ndash; berat trip &gt; kapasiti kenderaan berdaftar (30 hari).</li>
                <li><b>Tertunggak semakan</b> &ndash; Dihantar/Disemak melebihi <?= OPK_HARI_TERTUNGGAK ?> hari tanpa tindakan.</li>
                <li><b>Ketepatan masa</b> &ndash; &ge; 10% laporan dihantar lewat (90 hari).</li>
                <li><b>Kontrak</b> &ndash; tamat dalam 60 hari.</li>
            </ul>
        </section>
    </div>
</div>

<?php require dirname(__DIR__) . '/Shared/LayoutBottom.php'; ?>
