<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Logik halaman (lihat ReportController.php)
require_once __DIR__ . '/ReportController.php';
$view = handleKsReport();
$f    = $view['f'];
$L    = $view['L'];
$J    = $L['jumlah'];
$kks  = $L['kks'];
$brief = $view['summaryOnly'];
$admin = $view['actor']['key'] === 'ADMIN';
$own   = $view['actor']['key'] === 'PENGUSAHA';

$ksTitle = 'Laporan & Prestasi';
$ksBannerPost = routeUrl('waste-recycling-report');
require dirname(__DIR__) . '/Shared/LayoutStart.php';
?>

                <!-- Penapis -->
                <section class="isisa-card p-3 p-md-4 mb-4 no-print">
                    <form method="get" action="<?= e(routeUrl('waste-recycling-report')) ?>" class="table-toolbar flex-wrap" aria-label="Penapis laporan">
                        <label class="d-inline-flex align-items-center gap-2 small mb-0">Dari <input type="date" name="dari" value="<?= e($f['dari']) ?>" max="<?= e(date('Y-m-d')) ?>" class="form-control toolbar-ctl"></label>
                        <label class="d-inline-flex align-items-center gap-2 small mb-0">Hingga <input type="date" name="hingga" value="<?= e($f['hingga']) ?>" max="<?= e(date('Y-m-d')) ?>" class="form-control toolbar-ctl"></label>
                        <select name="pusat_id" class="form-select toolbar-ctl toolbar-select" aria-label="Pusat"><?= ksOptions($view['pusat'], $f['pusat_id'] ?? '', 'Semua Pusat') ?></select>
                        <select name="bahan_id" class="form-select toolbar-ctl toolbar-select" aria-label="Bahan"><?= ksOptions($view['bahan'], $f['bahan_id'] ?? '', 'Semua Bahan') ?></select>
                        <?php if (!$brief): ?>
                            <select name="zon" class="form-select toolbar-ctl toolbar-select" aria-label="Zon pusat"><?= ksOptions(array_combine($view['zon'], $view['zon']) ?: [], $f['zon'] ?? '', 'Semua Zon') ?></select>
                            <select name="kategori" class="form-select toolbar-ctl toolbar-select" aria-label="Kategori kutipan"><?= ksOptions(array_combine(array_keys(KS_KATEGORI), array_keys(KS_KATEGORI)), $f['kategori'] ?? '', 'Semua Kategori') ?></select>
                            <?php if (!$own): ?>
                                <select name="pengusaha_id" class="form-select toolbar-ctl toolbar-select" aria-label="Pengusaha"><?= ksOptions($view['pengusaha'], $f['pengusaha_id'] ?? '', 'Semua Pengusaha') ?></select>
                            <?php endif; ?>
                            <label class="form-check d-inline-flex align-items-center gap-2 mb-0 small">
                                <input type="checkbox" class="form-check-input mt-0" name="sah" value="1" <?= $f['sah'] ? 'checked' : '' ?>>
                                <span>Disahkan sahaja</span>
                            </label>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-funnel" aria-hidden="true"></i><span>Papar</span></button>
                        <a href="<?= e($view['excelUrl']) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-file-earmark-excel" aria-hidden="true"></i><span>Excel</span></a>
                        <button type="button" class="btn toolbar-ctl toolbar-ctl-outline" data-ks-print><i class="bi bi-printer" aria-hidden="true"></i><span>Cetak</span></button>
                    </form>
                </section>

                <div class="d-flex align-items-center gap-3 mb-4">
                    <img src="<?= e(asset('img/logo-mbsa.png')) ?>" alt="" width="46" height="45" class="ks-print-only">
                    <div>
                        <h3 class="h5 fw-semibold mb-1">Laporan Pengurusan Kitar Semula</h3>
                        <p class="small text-muted mb-0"><?= e(KsReport::describe($f)) ?>. Dijana <?= e(ksDateTime(date('Y-m-d H:i:s'))) ?>.</p>
                    </div>
                </div>

                <!-- Kategori -->
                <h4 class="h6 fw-semibold mb-3">Jumlah Berat Mengikut Kategori Kutipan <span class="text-muted fw-normal">· keseluruhan <?= e(ksTan($J['terima'])) ?> tan</span></h4>
                <section class="row g-3 mb-4 ks-kategori" aria-label="Berat mengikut kategori">
                    <?php foreach ($L['ikut_kategori'] as $k => $d): if (!isset(KS_KATEGORI[$k]) && !$d['terima']) { continue; } ?>
                        <div class="col-6 col-md-4 col-xl-2">
                            <a href="<?= e(routeUrl('waste-recycling-report', ksReportQuery($f, ['kategori' => $k]))) ?>" class="isisa-card stat-card d-flex flex-column h-100 text-decoration-none text-reset" title="Tapis laporan: <?= e($k) ?>">
                                <div class="stat-label mb-1"><?= e(KS_KATEGORI[$k] ?? $k) ?></div>
                                <div class="stat-value tabular-nums"><?= e(ksTan($d['terima'])) ?> <small class="fs-6 fw-normal">tan</small></div>
                                <div class="small text-muted mt-1"><?= e(number_format($d['n_rekod'])) ?> rekod · <?= e(ksPct($d['terima'], $J['terima'])) ?></div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </section>

                <!-- Hasil -->
                <h4 class="h6 fw-semibold mb-3">Hasil</h4>
                <section class="row g-3 g-lg-4 mb-4" aria-label="Hasil">
                    <div class="col-12 col-md-4">
                        <div class="isisa-card stat-card h-100">
                            <div class="d-flex align-items-start justify-content-between mb-3"><div class="stat-icon-circle"><i class="bi bi-cash-coin" aria-hidden="true"></i></div></div>
                            <div class="stat-value tabular-nums mb-1"><?= e(ksRm($J['nilai'])) ?></div>
                            <div class="stat-label">Hasil jualan</div>
                            <div class="small text-muted mt-1"><?= e(ksTan($J['dijual'])) ?> tan dijual · <?= e(number_format($J['n_jualan'])) ?> bil</div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="isisa-card stat-card h-100">
                            <div class="d-flex align-items-start justify-content-between mb-3"><div class="stat-icon-circle"><i class="bi bi-tree" aria-hidden="true"></i></div></div>
                            <div class="stat-value tabular-nums mb-1"><?= e(number_format($J['co2'], 1)) ?> tCO₂e</div>
                            <div class="stat-label">Pengurangan karbon</div>
                            <div class="small text-muted mt-1">Anggaran, ikut faktor CO₂ setiap bahan</div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="isisa-card stat-card h-100">
                            <div class="d-flex align-items-start justify-content-between mb-3"><div class="stat-icon-circle"><i class="bi bi-recycle" aria-hidden="true"></i></div></div>
                            <?php if ($kks['peratus'] !== null): ?>
                                <div class="stat-value tabular-nums mb-1"><?= e(number_format($kks['peratus'], 1)) ?>%</div>
                                <div class="stat-label">Kadar Kitar Semula (KKS)</div>
                                <div class="small text-muted mt-1"><?= $kks['bulan_ada'] < $kks['bulan_jumlah'] ? 'Berdasarkan ' . e($kks['bulan_ada']) . ' daripada ' . e($kks['bulan_jumlah']) . ' bulan yang ada data sisa' : 'Kitar semula ÷ (kitar semula + sisa ke pelupusan)' ?></div>
                            <?php else: ?>
                                <div class="stat-value text-muted mb-1">—</div>
                                <div class="stat-label">Kadar Kitar Semula (KKS)</div>
                                <div class="small text-muted mt-1"><?= e($kks['sebab']) ?><?php if ($admin): ?> <a href="<?= e(routeUrl('waste-recycling-waste')) ?>" class="no-print">Isi data sisa</a><?php endif; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <?php if (!$brief): ?>
                    <section class="row g-3 g-lg-4 mb-4" aria-label="Operasi">
                        <?php foreach ([['bi-box-arrow-in-down', ksTan($J['terima']) . ' tan', 'Diterima', number_format($J['n_rekod']) . ' rekod penerimaan'], ['bi-boxes', ksTan(max(0, $J['terima'] - $J['dijual'])) . ' tan', 'Baki di pusat', 'Diterima tolak dijual, dalam tempoh ini'], ['bi-clock-history', number_format($J['n_lewat']), 'Dihantar lewat', ksPct($J['n_lewat'], $J['n_rekod']) . ' daripada rekod penerimaan']] as [$icon, $value, $label, $small]): ?>
                            <div class="col-12 col-md-4">
                                <div class="isisa-card stat-card h-100">
                                    <div class="stat-value tabular-nums mb-1" style="font-size: 1.25rem;"><?= e($value) ?></div>
                                    <div class="stat-label"><?= e($label) ?></div>
                                    <div class="small text-muted mt-1"><?= e($small) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>

                <?php if ($L['jualan_tak_ditapis']): ?>
                    <div class="alert alert-info small mb-4">Jualan direkod mengikut pusat dan bahan (satu bil), jadi angka jualan tidak ditapis mengikut kategori kutipan.</div>
                <?php endif; ?>

                <div class="row g-3 g-lg-4 mb-4 ks-print-stack">
                    <div class="col-12 col-xl-6">
                        <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ksMonthTitle">
                            <h3 class="h6 fw-semibold mb-3" id="ksMonthTitle">Graf Bulanan (tan)</h3>
                            <div class="position-relative" style="height: 280px;"><canvas role="img" aria-label="Carta tan diterima dan dijual sebulan. Angka penuh dalam jadual di bawah." data-ks-chart="<?= e(json_encode($view['chart'], JSON_UNESCAPED_UNICODE)) ?>"></canvas></div>
                        </section>
                    </div>
                    <div class="col-12 col-xl-6">
                        <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ksBahanChartTitle">
                            <h3 class="h6 fw-semibold mb-3" id="ksBahanChartTitle">Mengikut Jenis Bahan (tan)</h3>
                            <div class="position-relative" style="height: 280px;"><canvas role="img" aria-label="Carta tan mengikut jenis bahan. Angka penuh dalam jadual di bawah." data-ks-chart="<?= e(json_encode($view['bahanChart'], JSON_UNESCAPED_UNICODE)) ?>"></canvas></div>
                        </section>
                    </div>
                </div>

                <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="ksMkTitle">
                    <h3 class="h6 fw-semibold mb-3" id="ksMkTitle">Jumlah Berat Bulanan Mengikut Kategori (tan)</h3>
                    <div class="table-responsive">
                        <table class="table table-isisa align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Bulan</th>
                                    <?php foreach (array_keys($L['ikut_kategori']) as $k): ?><th scope="col" class="text-end"><?= e(KS_KATEGORI[$k] ?? $k) ?></th><?php endforeach; ?>
                                    <th scope="col" class="text-end">Jumlah</th><th scope="col" class="text-end">Dijual</th><th scope="col" class="text-end">KKS</th>
                                </tr>
                            </thead>
                            <tbody class="tabular-nums">
                                <?php foreach ($L['ikut_bulan_kategori'] as $ym => $perKat): ?>
                                    <tr>
                                        <th scope="row" class="fw-normal"><?= e(ksMonth($ym)) ?></th>
                                        <?php foreach ($perKat as $kg): ?><td class="text-end<?= $kg ? '' : ' text-muted' ?>"><?= e($kg ? ksTan($kg) : '0') ?></td><?php endforeach; ?>
                                        <td class="text-end fw-semibold"><?= e(ksTan($L['ikut_bulan'][$ym]['terima'])) ?></td>
                                        <td class="text-end"><?= e(ksTan($L['ikut_bulan'][$ym]['dijual'])) ?></td>
                                        <td class="text-end"><?= isset($kks['ikut_bulan'][$ym]) ? e(number_format($kks['ikut_bulan'][$ym], 1)) . '%' : '<span class="text-muted">—</span>' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="fw-semibold tabular-nums">
                                    <td>Jumlah</td>
                                    <?php foreach ($L['ikut_kategori'] as $d): ?><td class="text-end"><?= e(ksTan($d['terima'])) ?></td><?php endforeach; ?>
                                    <td class="text-end"><?= e(ksTan($J['terima'])) ?></td><td class="text-end"><?= e(ksTan($J['dijual'])) ?></td>
                                    <td class="text-end"><?= $kks['peratus'] !== null ? e(number_format($kks['peratus'], 1)) . '%' : '—' ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <p class="small text-muted mt-2 mb-0">KKS = berat dikitar semula ÷ (berat dikitar semula + sisa pepejal ke tapak pelupusan) × 100, bagi bulan yang ada data sisa.</p>
                </section>

                <section class="isisa-card p-3 p-md-4 mb-4" aria-labelledby="ksBahanTitle">
                    <h3 class="h6 fw-semibold mb-3" id="ksBahanTitle">Prestasi Mengikut Jenis Bahan</h3>
                    <div class="table-responsive">
                        <table class="table table-isisa align-middle mb-0">
                            <thead><tr><th scope="col">Bahan</th><th scope="col" class="text-end">Diterima (kg)</th><th scope="col" class="text-end">Dijual (kg)</th><th scope="col" class="text-end">Nilai Jualan (RM)</th><th scope="col" class="text-end">CO₂e (tan)</th></tr></thead>
                            <tbody class="tabular-nums">
                                <?php foreach ($L['ikut_bahan'] as $d): if (!$d['terima'] && !$d['dijual']) { continue; } ?>
                                    <tr><th scope="row" class="fw-normal"><?= e($d['nama']) ?></th><td class="text-end"><?= e(ksKg($d['terima'])) ?></td><td class="text-end"><?= e(ksKg($d['dijual'])) ?></td><td class="text-end"><?= e(number_format($d['nilai'], 2)) ?></td><td class="text-end"><?= e(number_format($d['co2'], 2)) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot><tr class="fw-semibold tabular-nums"><td>Jumlah</td><td class="text-end"><?= e(ksKg($J['terima'])) ?></td><td class="text-end"><?= e(ksKg($J['dijual'])) ?></td><td class="text-end"><?= e(number_format($J['nilai'], 2)) ?></td><td class="text-end"><?= e(number_format($J['co2'], 2)) ?></td></tr></tfoot>
                        </table>
                    </div>
                    <p class="small text-muted mt-2 mb-0">Angka karbon ialah anggaran (berat diterima × faktor bahan) sehingga metodologi rasmi diterima pakai.</p>
                </section>

                <?php if (!$brief): ?>
                    <div class="row g-3 g-lg-4 mb-4 ks-print-stack">
                        <div class="col-12 col-xl-6">
                            <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ksPengTitle">
                                <h3 class="h6 fw-semibold mb-3" id="ksPengTitle">Mengikut Pengusaha</h3>
                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-0">
                                        <thead><tr><th scope="col">Pengusaha</th><th scope="col" class="text-end">Rekod</th><th scope="col" class="text-end">Lewat</th><th scope="col" class="text-end">Diterima (kg)</th></tr></thead>
                                        <tbody class="tabular-nums">
                                            <?php if ($L['ikut_pengusaha'] === []): ?><tr><td colspan="4" class="text-center text-muted py-3">Tiada rekod.</td></tr><?php endif; ?>
                                            <?php foreach ($L['ikut_pengusaha'] as $gid => $d): ?>
                                                <tr>
                                                    <th scope="row" class="fw-normal"><a href="<?= e(routeUrl('waste-recycling-receipt', $own ? [] : ['pengusaha_id' => $gid])) ?>"><?= e($d['nama']) ?></a></th>
                                                    <td class="text-end"><?= e(number_format($d['n_rekod'])) ?></td>
                                                    <td class="text-end<?= $d['n_lewat'] ? ' text-danger fw-semibold' : '' ?>"><?= e(number_format($d['n_lewat'])) ?></td>
                                                    <td class="text-end"><?= e(ksKg($d['terima'])) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <p class="small text-muted mt-2 mb-0">Lewat = dihantar selepas hari terakhir bulan berikutnya selepas tempoh data tamat.</p>
                            </section>
                        </div>
                        <div class="col-12 col-xl-6">
                            <section class="isisa-card p-3 p-md-4 h-100" aria-labelledby="ksKatTitle">
                                <h3 class="h6 fw-semibold mb-3" id="ksKatTitle">Mengikut Pusat dan Zon Asal</h3>
                                <div class="table-responsive mb-3">
                                    <table class="table table-isisa align-middle mb-0">
                                        <thead><tr><th scope="col">Pusat</th><th scope="col" class="text-end">Diterima (kg)</th><th scope="col" class="text-end">Dijual (kg)</th><th scope="col" class="text-end">Nilai (RM)</th></tr></thead>
                                        <tbody class="tabular-nums">
                                            <?php foreach ($L['ikut_pusat'] as $pid => $d): ?>
                                                <tr><th scope="row" class="fw-normal"><?= e($L['nama_pusat'][$pid]) ?></th><td class="text-end"><?= e(ksKg($d['terima'])) ?></td><td class="text-end"><?= e(ksKg($d['dijual'])) ?></td><td class="text-end"><?= e(number_format($d['nilai'], 2)) ?></td></tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-0">
                                        <thead><tr><th scope="col">Zon asal bahan</th><th scope="col" class="text-end">Diterima (kg)</th><th scope="col" class="text-end">Bahagian</th></tr></thead>
                                        <tbody class="tabular-nums">
                                            <?php foreach ($L['ikut_zon_asal'] as $z => $kg): ?>
                                                <tr><th scope="row" class="fw-normal"><?= e($z) ?></th><td class="text-end"><?= e(ksKg($kg)) ?></td><td class="text-end"><?= e(ksPct($kg, $J['terima'])) ?></td></tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                        </div>
                    </div>
                <?php endif; ?>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__) . '/Shared/LayoutEnd.php';
