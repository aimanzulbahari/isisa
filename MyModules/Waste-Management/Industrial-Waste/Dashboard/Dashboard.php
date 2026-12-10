<?php
declare(strict_types=1);

require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';
require_once dirname(__DIR__) . '/IndustrialWasteController.php';

$view  = handleIndustrialDashboard();
$stats = $view['stats'];
$tab   = $view['tab'];
$sort  = $view['sort'];
$rows  = $view['rows'];
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Dashboard Utama | Sisa Industri (PAKSI)</title>
    <?php require SRC_PATH . '/components/favicon.php'; ?>
    <?= fontLibrary('dashboard') ?>
    <?= cssLibrary('dashboard') ?>
    <link rel="stylesheet" href="<?= e(asset('assets/css/dashboard-css/main.css', true)) ?>">
    <style>
        .paksi-stat-link { text-decoration: none; color: inherit; display: block; height: 100%; }
        .paksi-stat-card { transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease; cursor: pointer; }
        .paksi-stat-card:hover { transform: translateY(-2px); border-color: var(--bs-primary); }
        .paksi-stat-card.is-active { border: 2px solid #2e9e4f !important; box-shadow: 0 4px 14px rgba(46, 158, 79, .18); }
    </style>
</head>
<body>
    <div class="app-wrapper">
        <?php require SRC_PATH . '/layout/sidebar.php'; ?>
        <div class="main-container">
            <?php require SRC_PATH . '/layout/header.php'; ?>

            <main class="content-area">
                <?php require SRC_PATH . '/components/breadcrumbs.php'; ?>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Dashboard Utama — Panel Kontraktor Sisa Industri (PAKSI)</h2>
                        <p class="text-muted small mb-0">
                            <?= $view['isAdmin']
                                ? 'Paparan Staff MBSA: semua kontraktor, industri, dan rekod sisa industri dipaparkan. Klik mana-mana panel di bawah untuk melihat senarai.'
                                : 'Paparan Kontraktor PAKSI: hanya rekod milik akaun anda dipaparkan. Klik mana-mana panel di bawah untuk melihat senarai.' ?>
                        </p>
                    </div>
                    <a href="<?= e(routeUrl('waste-industrial-form')) ?>" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Borang Pelaporan Baharu
                    </a>
                </div>

                <!-- 3 Panel Interaktif -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Panel Statistik Interaktif PAKSI">
                    <div class="col-12 col-md-4">
                        <a class="paksi-stat-link" href="<?= e(routeUrl('waste-industrial-dashboard')) ?>?tab=kontraktor&amp;sort=<?= e($sort) ?>">
                            <div class="isisa-card stat-card paksi-stat-card d-flex flex-column<?= $tab === 'kontraktor' ? ' is-active' : '' ?>">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle"><i class="bi bi-people" aria-hidden="true"></i></div>
                                    <span class="badge bg-primary-subtle text-primary">Klik lihat senarai</span>
                                </div>
                                <div class="stat-value tabular-nums mb-1"><?= number_format($stats['contractors']) ?></div>
                                <div class="stat-label">Jumlah Panel Kontraktor Sisa Industri</div>
                            </div>
                        </a>
                    </div>

                    <div class="col-12 col-md-4">
                        <a class="paksi-stat-link" href="<?= e(routeUrl('waste-industrial-dashboard')) ?>?tab=industri&amp;sort=<?= e($sort) ?>">
                            <div class="isisa-card stat-card paksi-stat-card d-flex flex-column<?= $tab === 'industri' ? ' is-active' : '' ?>">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle"><i class="bi bi-buildings" aria-hidden="true"></i></div>
                                    <span class="badge bg-primary-subtle text-primary">Klik lihat senarai</span>
                                </div>
                                <div class="stat-value tabular-nums mb-1"><?= number_format($stats['industries']) ?></div>
                                <div class="stat-label">Jumlah Industri di bawah Perkhidmatan PAKSI</div>
                            </div>
                        </a>
                    </div>

                    <div class="col-12 col-md-4">
                        <a class="paksi-stat-link" href="<?= e(routeUrl('waste-industrial-dashboard')) ?>?tab=sisa&amp;sort=<?= e($sort) ?>">
                            <div class="isisa-card stat-card paksi-stat-card d-flex flex-column<?= $tab === 'sisa' ? ' is-active' : '' ?>">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle"><i class="bi bi-trash3" aria-hidden="true"></i></div>
                                    <span class="badge bg-success-subtle text-success"><?= number_format($stats['reports']) ?> rekod</span>
                                </div>
                                <div class="stat-value tabular-nums mb-1"><?= number_format($stats['total_tan'], 2) ?> <small class="fs-6 fw-semibold">tan</small></div>
                                <div class="stat-label">Jumlah Sisa Industri (Tan Metrik)</div>
                            </div>
                        </a>
                    </div>
                </section>

                <!-- Senarai Interaktif Mengikut Panel Dipilih -->
                <section class="isisa-card p-3 p-md-4">
                    <div class="table-head mb-3">
                        <div>
                            <h3 class="h6 fw-semibold mb-1">
                                <?php if ($tab === 'kontraktor'): ?>
                                    Senarai Panel Kontraktor Sisa Industri (PAKSI)
                                <?php elseif ($tab === 'industri'): ?>
                                    Senarai Industri di bawah Perkhidmatan PAKSI
                                <?php else: ?>
                                    Senarai Rekod Sisa Industri
                                <?php endif; ?>
                            </h3>
                            <p class="text-muted small mb-0">Susun mengikut Seksyen atau pilih rekod untuk mengisi laporan baharu.</p>
                        </div>

                        <form method="get" action="<?= e(routeUrl('waste-industrial-dashboard')) ?>" class="d-flex gap-2 align-items-center">
                            <input type="hidden" name="tab" value="<?= e($tab) ?>">
                            <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Susun senarai">
                                <option value="seksyen-asc" <?= $sort === 'seksyen-asc' ? 'selected' : '' ?>>Susun: Seksyen (1 → U20)</option>
                                <option value="seksyen-desc" <?= $sort === 'seksyen-desc' ? 'selected' : '' ?>>Susun: Seksyen (U20 → 1)</option>
                                <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Susun: Terkini</option>
                            </select>
                            <a href="<?= e(routeUrl('waste-industrial-records')) ?>" class="btn btn-outline-secondary btn-sm text-nowrap">Semua Rekod</a>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <?php if ($tab === 'kontraktor'): ?>
                                <thead>
                                    <tr>
                                        <th>Kontraktor &amp; SSM</th>
                                        <th>Seksyen &amp; Alamat</th>
                                        <th>Tarikh Lantikan &amp; Sijil</th>
                                        <th>Bil. Lori &amp; No. Plat</th>
                                        <th>Pegawai Pelapor</th>
                                        <th class="text-end">Bil. Kilang</th>
                                        <th>Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($rows === []): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada panel kontraktor PAKSI didaftarkan.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($rows as $k): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold"><?= e((string) $k['nama_kontraktor']) ?></div>
                                                    <div class="small text-muted"><?= e((string) $k['ref_code']) ?> · SSM: <?= e((string) $k['no_ssm']) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info-subtle text-info-emphasis"><?= e((string) $k['seksyen']) ?></span>
                                                    <div class="small text-muted mt-1"><?= e((string) $k['alamat']) ?></div>
                                                </td>
                                                <td>
                                                    <div><?= e((string) $k['tarikh_lantikan_paksi']) ?></div>
                                                    <?php if (!empty($k['sijil_path'])): ?>
                                                        <a class="small" href="<?= e(routeUrl('waste-industrial-attachment')) ?>?type=sijil&amp;id=<?= (int) $k['id'] ?>">
                                                            <i class="bi bi-paperclip"></i> Muat Turun Sijil
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold"><?= (int) $k['bil_lori'] ?> lori</div>
                                                    <div class="small text-muted"><?= e(implode(', ', $k['no_plat_lori'])) ?></div>
                                                </td>
                                                <td>
                                                    <div><?= e((string) $k['nama_pegawai']) ?></div>
                                                    <div class="small text-muted"><?= e((string) $k['no_telefon_pegawai']) ?></div>
                                                </td>
                                                <td class="text-end fw-semibold"><?= (int) $k['bil_kilang'] ?></td>
                                                <td>
                                                    <a class="btn btn-sm btn-outline-primary" href="<?= e(routeUrl('waste-industrial-form')) ?>?contractor_id=<?= (int) $k['id'] ?>">
                                                        Isi Laporan
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            <?php elseif ($tab === 'industri'): ?>
                                <thead>
                                    <tr>
                                        <th>Nama Industri</th>
                                        <th>Seksyen &amp; Alamat</th>
                                        <th>Jenis Perniagaan / Aktiviti</th>
                                        <th>Panel Kontraktor PAKSI</th>
                                        <th>Tarikh Pelaporan</th>
                                        <th>Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($rows === []): ?>
                                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada industri didaftarkan di bawah perkhidmatan PAKSI.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($rows as $ind): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold"><?= e((string) $ind['nama_industri']) ?></div>
                                                    <div class="small text-muted"><?= e((string) $ind['ref_code']) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info-subtle text-info-emphasis"><?= e((string) $ind['seksyen']) ?></span>
                                                    <div class="small text-muted mt-1"><?= e((string) $ind['alamat']) ?></div>
                                                </td>
                                                <td><?= e((string) $ind['jenis_perniagaan']) ?></td>
                                                <td><?= e((string) $ind['nama_kontraktor']) ?></td>
                                                <td><?= e((string) $ind['tarikh_pelaporan']) ?></td>
                                                <td>
                                                    <a class="btn btn-sm btn-outline-primary" href="<?= e(routeUrl('waste-industrial-form')) ?>?industry_id=<?= (int) $ind['id'] ?>">
                                                        Isi Laporan
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            <?php else: ?>
                                <thead>
                                    <tr>
                                        <th>ID &amp; Tarikh</th>
                                        <th>Seksyen</th>
                                        <th>Industri &amp; Kontraktor</th>
                                        <th>Jenis Sisa &amp; Kutipan</th>
                                        <th class="text-end">Kuantiti (Tan)</th>
                                        <th>Tapak Pelupusan</th>
                                        <th>Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($rows === []): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada rekod sisa industri disimpan.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($rows as $r): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold"><?= e((string) $r['ref_code']) ?></div>
                                                    <div class="small text-muted"><?= e((string) $r['tarikh_laporan']) ?></div>
                                                </td>
                                                <td><span class="badge bg-info-subtle text-info-emphasis"><?= e((string) $r['seksyen']) ?></span></td>
                                                <td>
                                                    <div class="fw-semibold"><?= e((string) $r['nama_industri']) ?></div>
                                                    <div class="small text-muted"><?= e((string) $r['nama_kontraktor']) ?></div>
                                                </td>
                                                <td>
                                                    <div><?= e(industrialJenisSisaLabel($r)) ?></div>
                                                    <div class="small text-muted"><?= e((string) $r['kekerapan_kutipan']) ?></div>
                                                </td>
                                                <td class="text-end fw-semibold"><?= number_format((float) $r['kuantiti_tan'], 2) ?></td>
                                                <td><?= e((string) $r['nama_tapak_pelupusan']) ?></td>
                                                <td class="text-nowrap">
                                                    <a class="btn btn-sm btn-outline-success" href="<?= e(routeUrl('waste-industrial-receipt-pdf')) ?>?id=<?= (int) $r['id'] ?>">
                                                        <i class="bi bi-file-earmark-pdf"></i> Resit PDF
                                                    </a>
                                                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(routeUrl('waste-industrial-form')) ?>?edit=<?= (int) $r['id'] ?>">Sunting</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            <?php endif; ?>
                        </table>
                    </div>
                </section>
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
