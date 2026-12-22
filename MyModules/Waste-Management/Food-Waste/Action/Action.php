<?php

declare(strict_types=1);

// Start the system (config, session, CSRF, helpers, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Library loaders for the third-party fonts, CSS and JS in /public
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

// Page logic (see ActionController.php): POST saves and redirects, GET returns the data to show
require_once __DIR__ . '/ActionController.php';
$view = handleFwAction();

$stats    = $view['stats'];
$pg       = $view['page'];
$filtered = $view['q'] !== '' || $view['priority'] !== '' || $view['type'] !== '' || $view['status'] !== '';
$short    = static fn(string $d): string => fwDate('d M Y', $d);
$hidden   = static function (array $back): string {
    $html = '';
    foreach ($back as $k => $v) {
        $html .= '<input type="hidden" name="kembali[' . e((string) $k) . ']" value="' . e((string) $v) . '">';
    }

    return $html;
};
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Maklum Balas Tindakan | Sisa Makanan</title>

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

                <!-- Tab: halaman yang berkongsi satu pautan menu (Record/AreaTabs.php) -->
                <?php $fwTabs = 'review'; require dirname(__DIR__) . '/Record/AreaTabs.php'; ?>

                <!-- Sementara: data contoh, belum daripada database (lihat Action/ActionModel.php) -->
                <div class="alert alert-warning small d-flex align-items-start gap-2 mb-4" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <span>Data contoh. Senarai ini dikira daripada rekod setiap kali halaman dibuka; tindakan yang ditanda disimpan dalam sesi sahaja dan hilang apabila log keluar.</span>
                </div>

                <!-- Kad Statistik -->
                <section class="row g-3 g-lg-4 mb-4" aria-label="Ringkasan Statistik">
                    <?php
                    $cards = [
                        ['bi-exclamation-octagon', $stats['HIGH'], 'Keutamaan tinggi · perlu tindakan segera', ['priority' => 'HIGH']],
                        ['bi-exclamation-triangle', $stats['MEDIUM'], 'Keutamaan sederhana · perlu disemak', ['priority' => 'MEDIUM']],
                        ['bi-info-circle', $stats['LOW'], 'Keutamaan rendah · untuk makluman', ['priority' => 'LOW']],
                        ['bi-alarm', $stats['late'], 'Lewat · melepasi tarikh sasaran', ['status' => 'LATE']],
                    ];
                    foreach ($cards as $i => [$icon, $value, $label, $params]): ?>
                        <div class="col-6 col-xl-3 animate-in delay-<?= $i + 1 ?>">
                            <div class="isisa-card stat-card d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="stat-icon-circle"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i></div>
                                </div>
                                <div>
                                    <div class="stat-value tabular-nums mb-1"><?= (int) $value ?></div>
                                    <div class="stat-label"><a href="<?= e(routeUrl('waste-food-action', $params)) ?>"><?= e($label) ?></a></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>

                <!-- Jadual perkara -->
                <section class="row g-3 g-lg-4">
                    <div class="col-12 animate-in delay-3">
                        <div class="isisa-card p-3 p-md-4 h-100 d-flex flex-column">
                            <div class="mb-3">
                                <div class="mb-3">
                                    <h3 class="h6 fw-semibold mb-1">Perkara untuk Disusuli</h3>
                                    <p class="text-muted small mb-0">Setiap perkara dengan pegawai bertanggungjawab dan tarikh sasaran. Perkara hilang sendiri apabila puncanya dibetulkan.</p>
                                </div>

                                <form method="get" action="<?= e(routeUrl('waste-food-action')) ?>" class="table-toolbar" role="search">
                                    <div class="toolbar-search">
                                        <i class="bi bi-search" aria-hidden="true"></i>
                                        <input type="search" id="actionSearch" name="q" value="<?= e($view['q']) ?>" maxlength="100" class="form-control toolbar-ctl" placeholder="Cari ID, pusat, premis atau pegawai..." aria-label="Carian perkara">
                                    </div>
                                    <select id="actionFilterPriority" name="priority" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut keutamaan">
                                        <option value="">Semua Keutamaan</option>
                                        <?php foreach (FwActionModel::PRIORITIES as $code => [$label]): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['priority'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="actionFilterType" name="type" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut jenis">
                                        <option value="">Semua Jenis</option>
                                        <?php foreach (FwActionModel::TYPES as $code => [$label]): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['type'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select id="actionFilterStatus" name="status" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut status">
                                        <?php foreach (['' => 'Belum Selesai', 'MINE' => 'Tindakan Saya', 'LATE' => 'Lewat Sahaja', 'NEW' => 'Baharu', 'IN_PROGRESS' => 'Dalam Tindakan', 'DONE' => 'Selesai', 'ALL' => 'Semua'] as $code => $label): ?>
                                            <option value="<?= e($code) ?>" <?= $code === $view['status'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span></button>
                                    <?php if ($filtered): ?>
                                        <a href="<?= e(routeUrl('waste-food-action')) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></a>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-isisa table-stack fw-table fw-list align-middle">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="width: 96px;">Keutamaan</th>
                                            <th scope="col" style="min-width: 16rem;">Perkara</th>
                                            <th scope="col">Pegawai Bertanggungjawab</th>
                                            <th scope="col" style="width: 104px;">Tarikh Sasaran</th>
                                            <th scope="col" style="width: 120px;">Status</th>
                                            <th scope="col" style="min-width: 11rem;">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($view['rows'] === []): ?>
                                            <tr><td colspan="6" class="text-center text-muted py-4">Tiada perkara yang sepadan.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($view['rows'] as $a): [$priName, $priBadge] = FwActionModel::PRIORITIES[$a['priority']]; [$stName, $stBadge] = FwActionModel::STATUSES[$a['status']]; $st = $a['state'] ?? []; $fid = 'act' . substr(md5($a['key']), 0, 10); ?>
                                            <tr>
                                                <td data-label="Keutamaan"><span class="badge-status badge-status-<?= e($priBadge) ?>"><i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($priName) ?></span></td>
                                                <td class="fw-title">
                                                    <a href="<?= e($a['url']) ?>" class="fw-medium"><?= e($a['title']) ?></a>
                                                    <div class="small text-muted"><?= e($a['type_name']) ?> · <?= e($a['detail']) ?></div>
                                                    <?php if ($a['before'] !== null): ?>
                                                        <div class="small text-warning-emphasis mt-1"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Ditandakan selesai pada <?= e($short(substr((string) $a['before']['done_at'], 0, 10))) ?> oleh <?= e($a['before']['done_by']) ?> (<?= e($a['before']['note']) ?>), tetapi puncanya masih ada.</div>
                                                    <?php endif; ?>
                                                </td>
                                                <td data-label="Pegawai"><?= e($a['officer']) ?></td>
                                                <td class="text-nowrap" data-label="Tarikh Sasaran">
                                                    <?= e($short($a['target'])) ?>
                                                    <?php if ($a['late']): ?><span class="d-block small text-warning-emphasis mt-1">Lewat</span><?php endif; ?>
                                                </td>
                                                <td data-label="Status">
                                                    <span class="badge-status badge-status-<?= e($stBadge) ?>"><i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i><?= e($stName) ?></span>
                                                    <?php if ($a['status'] === 'IN_PROGRESS'): ?>
                                                        <div class="small text-muted mt-1"><?= e($st['taken_by'] ?? '') ?>, <?= e(fwDate('d M, H:i', $st['taken_at'] ?? 'now')) ?></div>
                                                    <?php elseif ($a['status'] === 'DONE'): ?>
                                                        <div class="small text-muted mt-1"><?= e($st['done_by'] ?? '') ?>, <?= e(fwDate('d M, H:i', $st['done_at'] ?? 'now')) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="fw-full" data-label="Tindakan">
                                                    <?php if ($a['status'] === 'NEW'): ?>
                                                        <form method="post" action="<?= e(routeUrl('waste-food-action')) ?>">
                                                            <?= csrfField() ?><?= $hidden($view['back']) ?>
                                                            <input type="hidden" name="kunci" value="<?= e($a['key']) ?>">
                                                            <input type="hidden" name="tindakan" value="TAKE">
                                                            <button type="submit" class="btn btn-sm btn-primary toolbar-ctl"><i class="bi bi-hand-index" aria-hidden="true"></i><span>Ambil Tindakan</span></button>
                                                        </form>
                                                    <?php elseif ($a['status'] === 'IN_PROGRESS' && !fwActionMayFinish($a)): ?>
                                                        <span class="small text-muted">Diuruskan oleh <?= e($st['taken_by'] ?? '') ?>.</span>
                                                    <?php elseif ($a['status'] === 'IN_PROGRESS'): ?>
                                                        <form method="post" action="<?= e(routeUrl('waste-food-action')) ?>" class="d-flex flex-column gap-1">
                                                            <?= csrfField() ?><?= $hidden($view['back']) ?>
                                                            <input type="hidden" name="kunci" value="<?= e($a['key']) ?>">
                                                            <input type="hidden" name="tindakan" value="DONE">
                                                            <label for="<?= e($fid) ?>" class="visually-hidden">Tindakan yang diambil bagi <?= e($a['title']) ?></label>
                                                            <input type="text" id="<?= e($fid) ?>" name="nota" class="form-control form-control-sm" minlength="5" maxlength="<?= FW_ACTION_NOTE_MAX ?>" value="<?= e($st['note'] ?? '') ?>" required placeholder="Tindakan yang diambil">
                                                            <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline align-self-start"><i class="bi bi-check2-circle" aria-hidden="true"></i><span>Tandakan Selesai</span></button>
                                                        </form>
                                                        <form method="post" action="<?= e(routeUrl('waste-food-action')) ?>" class="mt-1">
                                                            <?= csrfField() ?><?= $hidden($view['back']) ?>
                                                            <input type="hidden" name="kunci" value="<?= e($a['key']) ?>">
                                                            <input type="hidden" name="tindakan" value="RELEASE">
                                                            <button type="submit" class="btn btn-sm btn-link px-0" aria-label="Batal ambil: <?= e($a['title']) ?>">Batal Ambil</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="small"><?= e($st['note'] ?? '') ?></span>
                                                        <?php if ($a['again_on'] !== ''): ?>
                                                            <div class="small text-muted mt-1">Dibuka semula pada <?= e($short($a['again_on'])) ?> jika puncanya masih ada.</div>
                                                        <?php endif; ?>
                                                        <?php if (fwActionMayUndo($a)): ?>
                                                            <form method="post" action="<?= e(routeUrl('waste-food-action')) ?>" class="mt-1">
                                                                <?= csrfField() ?><?= $hidden($view['back']) ?>
                                                                <input type="hidden" name="kunci" value="<?= e($a['key']) ?>">
                                                                <input type="hidden" name="tindakan" value="REOPEN">
                                                                <button type="submit" class="btn btn-sm toolbar-ctl toolbar-ctl-outline" aria-label="Buka semula: <?= e($a['title']) ?>"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Buka Semula</span></button>
                                                            </form>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
                                <div class="small text-muted" aria-live="polite">
                                    Menunjukkan <?= e($pg['from']) ?>–<?= e($pg['to']) ?> daripada <?= e($pg['total']) ?> perkara
                                </div>
                                <?php if ($pg['last'] > 1): ?>
                                    <nav aria-label="Navigasi halaman jadual">
                                        <ul class="pagination pagination-isisa mb-0">
                                            <li class="page-item<?= $pg['has_prev'] ? '' : ' disabled' ?>">
                                                <a class="page-link" href="<?= e(pageUrl(max(1, $pg['current'] - 1))) ?>" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                                            </li>
                                            <?php foreach ($pg['pages'] as $n): ?>
                                                <li class="page-item<?= $n === $pg['current'] ? ' active' : '' ?>">
                                                    <a class="page-link" href="<?= e(pageUrl($n)) ?>" aria-label="Halaman <?= e($n) ?>" <?= $n === $pg['current'] ? 'aria-current="page"' : '' ?>><?= e($n) ?></a>
                                                </li>
                                            <?php endforeach; ?>
                                            <li class="page-item<?= $pg['has_next'] ? '' : ' disabled' ?>">
                                                <a class="page-link" href="<?= e(pageUrl(min($pg['last'], $pg['current'] + 1))) ?>" aria-label="Halaman seterusnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                                            </li>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            </div>
                        </div>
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
