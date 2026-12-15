<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Logik halaman (lihat OverviewController.php)
require_once __DIR__ . '/OverviewController.php';
$view = handleKsOverview();
$L    = $view['L'];
$J    = $L['jumlah'];
$a    = $view['actor'];
$summaryOnly = $a['key'] === 'PENGURUSAN';
$maxBahan = max(array_column($view['bahan'], 'terima') ?: [0]) ?: 1;

$ksTitle = 'Ringkasan';
$ksBannerPost = routeUrl('waste-recycling-overview');
$ksCss = ['leaflet'];
$ksJs  = ['leaflet'];
require dirname(__DIR__) . '/Shared/LayoutStart.php';
?>

                <?php if (!$summaryOnly): ?>
                    <!-- Tugasan -->
                    <section class="isisa-card p-3 p-md-4 mb-4 animate-in" aria-labelledby="ksTaskTitle">
                        <div class="row g-3 g-lg-4 align-items-start">
                            <div class="col-12 col-lg-5">
                                <p class="small text-muted mb-1">Hari ini, <?= e(ksDate(date('Y-m-d'))) ?></p>
                                <h3 class="h5 fw-semibold mb-2" id="ksTaskTitle"><?= $view['waiting'] ? count($view['waiting']) . ' ' . e($view['waitText'][0]) : e($view['waitText'][1]) ?></h3>
                                <p class="small text-muted mb-3">
                                    <?php if ($a['key'] === 'ADMIN'): ?>Rekod hanya dikira dalam laporan rasmi selepas anda mengesahkannya.
                                    <?php else: ?>Betulkan rekod yang dikembalikan, kemudian hantar semula untuk pengesahan JKAKS.<?php endif; ?>
                                </p>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="<?= e(routeUrl('waste-recycling-receipt-form')) ?>" class="btn btn-primary toolbar-ctl"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Rekod Penerimaan</span></a>
                                    <a href="<?= e(routeUrl('waste-recycling-output-form')) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-receipt" aria-hidden="true"></i><span>Rekod Jualan</span></a>
                                </div>
                            </div>
                            <div class="col-12 col-lg-7">
                                <?php if ($view['waiting'] === []): ?>
                                    <p class="small text-muted mb-0 border rounded-3 p-3">Senarai kosong. Rekod baharu akan muncul di sini.</p>
                                <?php else: ?>
                                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                                        <?php foreach (array_slice($view['waiting'], 0, 6) as $w): ?>
                                            <li class="d-flex gap-2 align-items-start">
                                                <i class="bi bi-arrow-right-circle <?= $view['waitStatus'] === 'Perlu Pembetulan' ? 'text-danger' : 'text-primary' ?>" aria-hidden="true"></i>
                                                <a href="<?= e($w['url']) ?>"><span class="fw-semibold"><?= e($w['no_rujukan']) ?></span> <span class="text-muted">· <?= e($w['label']) ?>, <?= e(ksDate($w['tarikh'])) ?></span></a>
                                            </li>
                                        <?php endforeach; ?>
                                        <?php if (count($view['waiting']) > 6): ?>
                                            <li><a href="<?= e(routeUrl('waste-recycling-receipt', ['status' => $view['waitStatus']])) ?>">+ <?= count($view['waiting']) - 6 ?> lagi</a></li>
                                        <?php endif; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- Angka tahun -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h3 class="h6 fw-semibold mb-0">Tahun <?= e($view['year']) ?>, data disahkan</h3>
                    <form method="get" action="<?= e(routeUrl('waste-recycling-overview')) ?>" class="table-toolbar">
                        <label for="ksYear" class="small fw-semibold">Tahun</label>
                        <select id="ksYear" name="tahun" class="form-select toolbar-ctl toolbar-select" data-ks-autosubmit>
                            <?php foreach ($view['years'] as $y): ?>
                                <option value="<?= e($y) ?>" <?= $y === $view['year'] ? 'selected' : '' ?>><?= e($y) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button type="submit" class="btn btn-primary toolbar-ctl">Papar</button></noscript>
                    </form>
                </div>
                <section class="row g-3 g-lg-4 mb-4" aria-label="Angka tahun <?= e($view['year']) ?>">
                    <?php
                    $cards = [
                        ['bi-box-arrow-in-down', ksTan($J['terima']) . ' tan', 'Diterima', number_format($J['n_rekod']) . ' rekod penerimaan'],
                        ['bi-cash-coin', ksRm($J['nilai']), 'Nilai jualan', ksTan($J['dijual']) . ' tan dijual, ' . number_format($J['n_jualan']) . ' bil'],
                        $summaryOnly
                            ? ['bi-boxes', ksTan(max(0, $J['terima'] - $J['dijual'])) . ' tan', 'Baki di pusat', 'Diterima tolak dijual']
                            : ['bi-clock-history', number_format($J['n_lewat']), 'Dihantar lewat', ksPct($J['n_lewat'], $J['n_rekod']) . ' daripada ' . number_format($J['n_rekod']) . ' rekod'],
                        ['bi-tree', number_format($J['co2'], 1) . ' tCO₂e', 'Pengurangan karbon', 'Anggaran, tertakluk metodologi'],
                    ];
                    foreach ($cards as $i => [$icon, $value, $label, $small]): ?>
                        <div class="col-12 col-sm-6 col-xl-3 animate-in delay-<?= $i + 1 ?>">
                            <div class="isisa-card stat-card d-flex flex-column h-100">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></div>
                                </div>
                                <div>
                                    <div class="stat-value tabular-nums mb-1"><?= e($value) ?></div>
                                    <div class="stat-label"><?= e($label) ?></div>
                                    <div class="small text-muted mt-1"><?= e($small) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

                <!-- Peta -->
                <section class="isisa-card p-3 p-md-4 mb-4 ks-map-wrap" aria-labelledby="ksMapTitle">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                        <div>
                            <h3 class="h6 fw-semibold mb-1" id="ksMapTitle">♻ Shah Alam Recycling Map</h3>
                            <p class="small text-muted mb-0"><?= count($view['points']) ?> lokasi kitar semula. Klik kategori untuk sembunyi atau papar; klik penanda untuk butiran.</p>
                        </div>
                        <?php if ($a['key'] === 'ADMIN'): ?>
                            <a href="<?= e(routeUrl('waste-recycling-map')) ?>" class="small">Urus lokasi</a>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-3 ks-map-legend" role="group" aria-label="Kategori lokasi">
                        <?php foreach ($view['categories'] as $cat => $n): ?>
                            <button type="button" class="btn btn-light border d-inline-flex align-items-center gap-2" data-ks-map-filter="<?= e($cat) ?>" aria-pressed="true">
                                <span class="ks-dot" style="background: <?= e($view['colours'][$cat]) ?>;" aria-hidden="true"></span><?= e($cat) ?> <span class="text-muted"><?= $n ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="ks-map" role="region" aria-label="Peta lokasi kitar semula Shah Alam"
                        data-ks-map="<?= e(json_encode($view['points'], JSON_UNESCAPED_UNICODE)) ?>"
                        data-ks-colours="<?= e(json_encode($view['colours'], JSON_UNESCAPED_UNICODE)) ?>"></div>
                </section>

                <div class="row g-3 g-lg-4 mb-4">
                    <!-- Graf Bulanan -->
                    <div class="col-12 col-xl-7">
                        <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ksChartTitle">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div>
                                    <h3 class="h6 fw-semibold mb-1" id="ksChartTitle">Graf Bulanan, <?= e($view['year']) ?></h3>
                                    <p class="small text-muted mb-0">Tan diterima dan dijual sebulan (data disahkan).</p>
                                </div>
                                <a href="<?= e(routeUrl('waste-recycling-report')) ?>" class="small">Laporan penuh</a>
                            </div>
                            <div class="position-relative" style="height: 300px;">
                                <canvas role="img" aria-label="Carta bar tan diterima dan dijual sebulan, <?= e($view['year']) ?>. Angka penuh ada dalam jadual." data-ks-chart="<?= e(json_encode($view['chart'], JSON_UNESCAPED_UNICODE)) ?>"></canvas>
                            </div>
                            <details class="mt-3">
                                <summary class="small fw-semibold">Lihat sebagai jadual</summary>
                                <div class="table-responsive mt-2">
                                    <table class="table table-isisa align-middle mb-0">
                                        <thead><tr><th scope="col">Bulan</th><th scope="col" class="text-end">Diterima (tan)</th><th scope="col" class="text-end">Dijual (tan)</th><th scope="col" class="text-end">Nilai jualan</th></tr></thead>
                                        <tbody class="tabular-nums">
                                            <?php foreach ($L['ikut_bulan'] as $ym => $m): ?>
                                                <tr><th scope="row" class="fw-normal"><?= e(ksMonth($ym)) ?></th><td class="text-end"><?= e(ksTan($m['terima'])) ?></td><td class="text-end"><?= e(ksTan($m['dijual'])) ?></td><td class="text-end"><?= e(ksRm($m['nilai'])) ?></td></tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        </section>
                    </div>

                    <!-- Bahan -->
                    <div class="col-12 col-xl-5">
                        <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ksBahanTitle">
                            <h3 class="h6 fw-semibold mb-1" id="ksBahanTitle">Diterima Mengikut Bahan</h3>
                            <p class="small text-muted mb-3">Tan dan bahagian daripada jumlah, <?= e($view['year']) ?>.</p>
                            <?php if ($view['bahan'] === []): ?>
                                <p class="small text-muted mb-0">Tiada data disahkan bagi <?= e($view['year']) ?>.</p>
                            <?php else: ?>
                                <ul class="list-unstyled d-flex flex-column gap-3 mb-0">
                                    <?php foreach ($view['bahan'] as $b): ?>
                                        <li>
                                            <div class="d-flex justify-content-between small mb-1">
                                                <span class="fw-medium"><?= e($b['nama']) ?></span>
                                                <span class="tabular-nums"><?= e(ksTan($b['terima'])) ?> tan <span class="text-muted"><?= e(ksPct($b['terima'], $J['terima'], 0)) ?></span></span>
                                            </div>
                                            <div class="progress" style="height: 6px;" role="presentation">
                                                <div class="progress-bar bg-success" style="width: <?= round($b['terima'] / $maxBahan * 100, 1) ?>%;"></div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </section>
                    </div>
                </div>

                <?php if (!$summaryOnly): ?>
                    <!-- Penerimaan terkini -->
                    <section class="isisa-card p-3 p-md-4" aria-labelledby="ksLatestTitle">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h3 class="h6 fw-semibold mb-0" id="ksLatestTitle">Penerimaan Terkini</h3>
                            <a href="<?= e(routeUrl('waste-recycling-receipt')) ?>" class="small">Semua penerimaan</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-isisa align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">No. Rujukan</th>
                                        <th scope="col">Tempoh Data</th>
                                        <th scope="col">Pengusaha</th>
                                        <th scope="col">Pusat</th>
                                        <th scope="col" class="text-end">Berat (kg)</th>
                                        <th scope="col">Penghantaran</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="tabular-nums">
                                    <?php if ($view['latest'] === []): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada penerimaan.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($view['latest'] as $r): ?>
                                        <tr>
                                            <td class="text-nowrap"><a href="<?= e(routeUrl('waste-recycling-receipt-view', ['id' => $r['penerimaan_id']])) ?>" class="fw-semibold"><?= e($r['no_rujukan']) ?></a></td>
                                            <td class="small"><?= e(ksPeriod($r['tarikh'], $r['tempoh_tamat'])) ?></td>
                                            <td><?= e($r['nama_pengusaha']) ?></td>
                                            <td><?= e($r['nama_pusat']) ?></td>
                                            <td class="text-end"><?= e(ksKg($r['berat'])) ?></td>
                                            <td><?= ksSentBadge($r) ?></td>
                                            <td><?= ksStatusBadge($r['status']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__) . '/Shared/LayoutEnd.php';
