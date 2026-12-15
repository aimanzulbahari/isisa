<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Logik halaman (lihat AnalysisController.php)
require_once __DIR__ . '/AnalysisController.php';
$view = handleKsAnalysis();
$f    = $view['f'];
$c    = $view['count'];
$badge = ['Tinggi' => 'danger', 'Sederhana' => 'warning', 'Rendah' => 'info'];

$ksTitle = 'Analisis';
$ksBannerPost = routeUrl('waste-recycling-analysis');
require dirname(__DIR__) . '/Shared/LayoutStart.php';
?>

                <section class="row g-3 g-lg-4 mb-4" aria-label="Bilangan perkara mengikut keutamaan">
                    <?php foreach ([['Tinggi', 'bi-exclamation-octagon', 'Perlu tindakan segera'], ['Sederhana', 'bi-exclamation-triangle', 'Perlu disemak'], ['Rendah', 'bi-info-circle', 'Untuk makluman']] as $i => [$level, $icon, $small]): ?>
                        <div class="col-12 col-md-4 animate-in delay-<?= $i + 1 ?>">
                            <div class="isisa-card stat-card h-100">
                                <div class="d-flex align-items-start justify-content-between mb-3"><div class="stat-icon-circle"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></div></div>
                                <div class="stat-value tabular-nums mb-1"><?= e($c[$level] ?? 0) ?></div>
                                <div class="stat-label">Keutamaan <?= e($level) ?></div>
                                <div class="small text-muted mt-1"><?= e($small) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

                <div class="row g-3 g-lg-4">
                    <div class="col-12 col-xl-7">
                        <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ksFindTitle" id="perhatian">
                            <h3 class="h6 fw-semibold mb-1" id="ksFindTitle">Perkara Perlu Disusuli</h3>
                            <p class="small text-muted mb-3">Semakan automatik ke atas semua rekod (statistik median dan MAD serta peraturan data). Tidak memerlukan internet.</p>
                            <?php if ($view['findings'] === []): ?>
                                <p class="small text-muted mb-0">Tiada perkara dikesan. Data kelihatan konsisten.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-0">
                                        <thead><tr><th scope="col">Keutamaan</th><th scope="col">Perkara</th><th scope="col" class="text-center">Semak</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($view['findings'] as $d): ?>
                                                <tr>
                                                    <td class="text-nowrap align-top"><?= ksBadge($d['level'], $badge[$d['level']]) ?></td>
                                                    <td class="small"><div class="fw-semibold"><?= e($d['category']) ?></div><?= e($d['text']) ?></td>
                                                    <td class="text-center align-top"><?php if ($d['url']): ?><a href="<?= e($d['url']) ?>" class="btn-action" aria-label="Semak: <?= e($d['category']) ?>" title="Semak"><i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php endif; ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </section>
                    </div>
                    <div class="col-12 col-xl-5">
                        <section class="isisa-card p-3 p-md-4" aria-labelledby="ksSumTitle">
                            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                <h3 class="h6 fw-semibold mb-0" id="ksSumTitle">Rumusan Automatik</h3>
                            </div>
                            <form method="get" action="<?= e(routeUrl('waste-recycling-analysis')) ?>" class="table-toolbar flex-wrap mb-3">
                                <label class="d-inline-flex align-items-center gap-2 small mb-0">Dari <input type="date" name="dari" value="<?= e($f['dari']) ?>" class="form-control toolbar-ctl"></label>
                                <label class="d-inline-flex align-items-center gap-2 small mb-0">Hingga <input type="date" name="hingga" value="<?= e($f['hingga']) ?>" class="form-control toolbar-ctl"></label>
                                <input type="hidden" name="sah" value="1">
                                <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-arrow-repeat" aria-hidden="true"></i><span>Kemas Kini</span></button>
                            </form>
                            <p class="mb-2"><?= e($view['summary']) ?></p>
                            <p class="small text-muted mb-0">Dijana daripada data disahkan sahaja.</p>
                        </section>
                    </div>
                </div>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__) . '/Shared/LayoutEnd.php';
