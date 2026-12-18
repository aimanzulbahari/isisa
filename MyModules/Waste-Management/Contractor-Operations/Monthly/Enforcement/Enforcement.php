<?php

declare(strict_types=1);

require_once dirname(__DIR__, 5) . '/core/config/bootstrap.php';
require_once PUBLIC_PATH . '/library/font-library.php';
require_once PUBLIC_PATH . '/library/css-library.php';
require_once PUBLIC_PATH . '/library/js-library.php';

require_once __DIR__ . '/EnforcementController.php';
$view = handleOpkMonthlyEnforcement();
$ym = $view['ym'];
$tab = $view['tab'];
$url = $view['url'];
$err = $view['errors'];
$r = $view['row'];
$lockedText = $view['locked'] ? 'Data penguatkuasaan bulan ini telah disahkan dan dikunci.' : 'Hanya penyemak (penyelia) atau pentadbir boleh merekod tindakan penguatkuasaan.';

$pageTitle   = 'Penguatkuasaan & Operasi';
$pageHeading = 'Tindakan Penguatkuasaan & Operasi, ' . opkMonthLabelFull($ym);
$pageIntro   = 'Operasi penguatkuasaan, notis & kompaun mengikut Akta / UUK, serta pemantauan rumah dan lot kosong.';
require dirname(__DIR__, 2) . '/Shared/LayoutTop.php';
echo opkMonthNav($ym, 'penguatkuasaan');
echo opkApprovalPanel($ym, 'penguatkuasaan');
?>

<div class="d-flex flex-wrap gap-2 mb-4 opk-no-print" role="tablist" aria-label="Bahagian penguatkuasaan">
    <?php foreach (OPK_ENF_TABS as $k => $lbl): ?>
        <a class="btn <?= $tab === $k ? 'btn-primary' : 'btn-soft' ?>" href="<?= e(routeUrl('waste-contractor-monthly-enforcement', ['tab' => $k])) ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($lbl) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($tab === 'operasi'): ?>
    <section class="row g-3 g-lg-4 mb-4" aria-label="Operasi mengikut jenis">
        <?php $i = 1; foreach (OPK_JENIS_OPERASI as $j): $t = $view['byType'][$j] ?? null; ?>
            <?= opkStatCard('bi-shield-check', (string) ($t['n'] ?? 0), $j, $t ? e(number_format($t['k'])) . ' kompaun' : 'Tiada operasi', $i++) ?>
        <?php endforeach; ?>
    </section>
    <div class="row g-3 g-lg-4 mb-4">
        <div class="col-12 col-xxl-8">
            <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-1">
                <h2 class="h6 fw-semibold mb-3">Senarai operasi, <?= e(opkMonthLabelFull($ym)) ?></h2>
                <div class="table-responsive"><table class="table table-isisa align-middle small">
                    <thead><tr><th>Tarikh</th><th>Jenis operasi</th><th>Lokasi</th><th class="text-end">Notis</th><th class="text-end">Kompaun</th><th>Lampiran</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($view['ops'] as $x): ?>
                            <tr>
                                <td class="text-nowrap"><?= e(opkDate($x['tarikh'])) ?></td>
                                <td><?= e($x['jenis_operasi']) ?></td>
                                <td><?= e($x['lokasi']) ?><?= $x['seksyen'] ? ', Seksyen ' . e($x['seksyen']) : '' ?><?= $x['catatan'] ? '<div class="text-muted">' . e($x['catatan']) . '</div>' : '' ?></td>
                                <td class="text-end tabular-nums"><?= $x['bil_notis'] ? (int) $x['bil_notis'] : '-' ?></td>
                                <td class="text-end tabular-nums"><?= $x['bil_kompaun'] ? (int) $x['bil_kompaun'] : '-' ?></td>
                                <td>
                                    <?php foreach ($view['attachments'][(int) $x['operasi_id']] ?? [] as $l): ?>
                                        <a href="<?= e(routeUrl('waste-contractor-monthly-attachment', ['id' => $l['lampiran_id']])) ?>" target="_blank" rel="noopener"><i class="bi bi-paperclip" aria-hidden="true"></i> <?= e($l['nama_asal']) ?></a><br>
                                    <?php endforeach; ?>
                                    <?= empty($view['attachments'][(int) $x['operasi_id']]) ? '<span class="text-muted">Tiada</span>' : '' ?>
                                </td>
                                <td class="text-end"><?php if ($view['canEdit']): ?><a class="btn-action" href="<?= e($url(['edit' => $x['operasi_id']])) ?>#borang" title="Kemas kini" aria-label="Kemas kini operasi"><i class="bi bi-pencil" aria-hidden="true"></i></a><?php endif; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$view['ops']): ?><tr><td colspan="7" class="text-center text-muted py-4">Tiada operasi direkodkan bagi bulan ini.</td></tr><?php endif; ?>
                    </tbody>
                    <?php if ($view['ops']): ?>
                        <tfoot><tr class="opk-total-row"><td colspan="3">Jumlah (<?= count($view['ops']) ?> operasi)</td>
                            <td class="text-end tabular-nums"><?= (int) array_sum(array_column($view['ops'], 'bil_notis')) ?></td>
                            <td class="text-end tabular-nums"><?= (int) array_sum(array_column($view['ops'], 'bil_kompaun')) ?></td><td colspan="2"></td></tr></tfoot>
                    <?php endif; ?>
                </table></div>
            </section>
        </div>
        <div class="col-12 col-xxl-4">
            <section class="isisa-card p-3 p-md-4 animate-in delay-2" id="borang">
                <?php if (!$view['canEdit']): ?>
                    <h2 class="h6 fw-semibold mb-2">Kemas kini</h2><p class="small text-muted mb-0"><?= e($lockedText) ?></p>
                <?php else: ?>
                    <h2 class="h6 fw-semibold mb-3"><?= $view['edit'] ? 'Kemas kini' : 'Tambah' ?> operasi</h2>
                    <?php if ($err): ?><div class="alert alert-danger small py-2">Sila semak medan bertanda merah.</div><?php endif; ?>
                    <form method="post" enctype="multipart/form-data" action="<?= e($url()) ?>" class="form-isisa" novalidate>
                        <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                        <div class="row g-2">
                            <div class="col-6"><label class="form-label small fw-medium mb-1" for="o_t">Tarikh <span class="text-danger">*</span></label>
                                <input id="o_t" type="date" name="tarikh" min="<?= e($view['b0']) ?>" max="<?= e($view['b1']) ?>" value="<?= e($r['tarikh'] ?? '') ?>" class="form-control form-control-sm<?= isset($err['tarikh']) ? ' is-invalid' : '' ?>"><?= opkFieldError($err, 'tarikh') ?></div>
                            <div class="col-6"><label class="form-label small fw-medium mb-1" for="o_s">Seksyen</label>
                                <input id="o_s" name="seksyen" maxlength="40" value="<?= e($r['seksyen'] ?? '') ?>" placeholder="cth. U12" class="form-control form-control-sm"></div>
                            <div class="col-12"><label class="form-label small fw-medium mb-1" for="o_j">Jenis operasi <span class="text-danger">*</span></label>
                                <select id="o_j" name="jenis_operasi" class="form-select form-select-sm<?= isset($err['jenis_operasi']) ? ' is-invalid' : '' ?>"><?= opkTextOptions(OPK_JENIS_OPERASI, $r['jenis_operasi'] ?? '') ?></select><?= opkFieldError($err, 'jenis_operasi') ?></div>
                            <div class="col-12"><label class="form-label small fw-medium mb-1" for="o_l">Lokasi <span class="text-danger">*</span></label>
                                <input id="o_l" name="lokasi" maxlength="255" value="<?= e($r['lokasi'] ?? '') ?>" class="form-control form-control-sm<?= isset($err['lokasi']) ? ' is-invalid' : '' ?>"><?= opkFieldError($err, 'lokasi') ?></div>
                            <div class="col-6"><label class="form-label small fw-medium mb-1" for="o_n">Bil. notis</label>
                                <input id="o_n" type="number" min="0" step="1" name="bil_notis" value="<?= e($r['bil_notis'] ?? 0) ?>" class="form-control form-control-sm<?= isset($err['bil_notis']) ? ' is-invalid' : '' ?>"><?= opkFieldError($err, 'bil_notis') ?></div>
                            <div class="col-6"><label class="form-label small fw-medium mb-1" for="o_k">Bil. kompaun</label>
                                <input id="o_k" type="number" min="0" step="1" name="bil_kompaun" value="<?= e($r['bil_kompaun'] ?? 0) ?>" class="form-control form-control-sm<?= isset($err['bil_kompaun']) ? ' is-invalid' : '' ?>"><?= opkFieldError($err, 'bil_kompaun') ?></div>
                            <div class="col-12"><label class="form-label small fw-medium mb-1" for="o_c">Catatan</label>
                                <input id="o_c" name="catatan" maxlength="255" value="<?= e($r['catatan'] ?? '') ?>" class="form-control form-control-sm"></div>
                            <div class="col-12"><label class="form-label small fw-medium mb-1" for="o_f">Lampiran dokumen</label>
                                <input id="o_f" type="file" name="lampiran[]" multiple accept=".jpg,.jpeg,.png,.pdf" class="form-control form-control-sm">
                                <div class="form-text">Gambar operasi, laporan atau salinan notis. JPG, PNG atau PDF, maksimum <?= OPK_SAIZ_FAIL_MAKS / 1048576 ?> MB setiap fail.</div></div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-3">
                            <?php if ($view['edit']): ?><a class="btn toolbar-ctl-outline" href="<?= e($url()) ?>">Batal</a><?php endif; ?>
                            <button class="btn btn-primary"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                        </div>
                    </form>
                    <?php if ($view['edit']): ?>
                        <?php if (!empty($view['attachments'][$view['edit']])): ?>
                            <h3 class="small fw-semibold mt-3">Lampiran sedia ada</h3>
                            <ul class="list-unstyled small mb-0">
                                <?php foreach ($view['attachments'][$view['edit']] as $l): ?>
                                    <li class="d-flex align-items-center gap-2 py-1">
                                        <a class="flex-grow-1" href="<?= e(routeUrl('waste-contractor-monthly-attachment', ['id' => $l['lampiran_id']])) ?>" target="_blank" rel="noopener"><?= e($l['nama_asal']) ?></a>
                                        <form method="post" action="<?= e($url()) ?>" class="m-0"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                                            <button class="btn btn-sm btn-danger-soft" name="padam_lampiran" value="<?= (int) $l['lampiran_id'] ?>" data-opk-confirm="Padam lampiran ini?">Padam</button></form>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <form method="post" action="<?= e($url()) ?>" class="mt-3 pt-3 border-top"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                            <button class="btn btn-sm btn-danger-soft w-100" name="padam" value="1" data-opk-confirm="Padam rekod operasi ini berserta lampirannya?"><i class="bi bi-trash" aria-hidden="true"></i> Padam operasi</button></form>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>
    </div>

<?php elseif ($tab === 'notis'): ?>
    <?php foreach (['notis_akta' => 'act', 'notis_unit' => 'unit', 'notis_jenis' => 'types'] as $tbl => $key): ?>
        <section class="isisa-card p-3 p-md-4 mb-4 animate-in"><?= opkStatHeader($tbl, $ym) ?><?= opkStatTable($view[$key], $tbl) ?>
            <div class="mt-3"><?= opkStatChart($view[$key], $tbl, false) ?></div></section>
    <?php endforeach; ?>

<?php else: $matrix = $view['matrix']; ?>
    <?php foreach (['kosong_tindakan' => 'kosongAct', 'kosong_pembersihan' => 'kosongClean'] as $tbl => $key): ?>
        <section class="isisa-card p-3 p-md-4 mb-4 animate-in"><?= opkStatHeader($tbl, $ym) ?><?= opkStatTable($view[$key], $tbl) ?>
            <div class="mt-3"><?= opkStatChart($view[$key], $tbl, false) ?></div></section>
    <?php endforeach; ?>
    <div class="row g-3 g-lg-4 mb-4">
        <div class="col-12 col-xl-6">
            <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-1">
                <h2 class="h6 fw-semibold mb-3">Ringkasan tindakan rumah &amp; lot kosong</h2>
                <div class="table-responsive"><table class="table table-isisa align-middle small">
                    <thead><tr><th>Jenis premis</th><th class="text-end">Notis</th><th class="text-end">Notis amaran</th><th class="text-end">Kompaun</th><th class="text-end">Jumlah</th></tr></thead>
                    <tbody>
                        <?php foreach (['Rumah Kosong', 'Lot Kosong'] as $jp): $m = $matrix[$jp] ?? []; ?>
                            <tr><td><?= e($jp) ?></td><td class="text-end tabular-nums"><?= (int) ($m['Notis'] ?? 0) ?></td><td class="text-end tabular-nums"><?= (int) ($m['Notis Amaran'] ?? 0) ?></td>
                                <td class="text-end tabular-nums"><?= (int) ($m['Kompaun'] ?? 0) ?></td><td class="text-end tabular-nums fw-bold"><?= (int) array_sum($m) ?></td></tr>
                        <?php endforeach; ?>
                        <tr class="opk-total-row"><td>Jumlah</td>
                            <?php foreach (['Notis', 'Notis Amaran', 'Kompaun'] as $t): ?><td class="text-end tabular-nums"><?= (int) array_sum(array_map(fn ($m) => $m[$t] ?? 0, $matrix)) ?></td><?php endforeach; ?>
                            <td class="text-end tabular-nums"><?= count($view['premises']) ?></td></tr>
                    </tbody>
                </table></div>
                <?php if ($view['unitRow']):
                    $nRec = array_sum(array_map(fn ($m) => ($m['Notis'] ?? 0) + ($m['Notis Amaran'] ?? 0), $matrix));
                    $kRec = array_sum(array_map(fn ($m) => $m['Kompaun'] ?? 0, $matrix));
                    $match = (int) $view['unitRow']['nilai1'] === $nRec && (int) $view['unitRow']['nilai2'] === $kRec; ?>
                    <p class="small mb-0 <?= $match ? 'text-muted' : 'text-danger' ?>">Semakan silang dengan laporan (Unit Kawalan Kebersihan Lot / Rumah Kosong):
                        <?= (int) $view['unitRow']['nilai1'] ?> notis, <?= (int) $view['unitRow']['nilai2'] ?> kompaun. <?= $match ? 'Sepadan dengan rekod.' : 'Tidak sepadan dengan rekod (' . $nRec . ' notis, ' . $kRec . ' kompaun).' ?></p>
                <?php endif; ?>
            </section>
        </div>
        <div class="col-12 col-xl-6">
            <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-2"><h2 class="h6 fw-semibold mb-3">Tindakan mengikut minggu</h2>
                <div class="opk-chart-box"><canvas id="cKosong" role="img" aria-label="Graf tindakan rumah dan lot kosong mengikut minggu"></canvas></div></section>
        </div>
    </div>
    <div class="row g-3 g-lg-4 mb-4">
        <div class="col-12 col-xxl-8">
            <section class="isisa-card p-3 p-md-4 h-100 animate-in delay-3">
                <h2 class="h6 fw-semibold mb-3">Senarai notis &amp; kompaun, <?= e(opkMonthLabelFull($ym)) ?></h2>
                <div class="table-responsive"><table class="table table-isisa align-middle small">
                    <thead><tr><th>Tarikh</th><th>Lokasi / premis</th><th>Kesalahan / akta</th><th>Tindakan</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($view['premises'] as $x): ?>
                            <tr><td class="text-nowrap"><?= e(opkDate($x['tarikh'])) ?></td><td><?= e($x['lokasi']) ?><div class="text-muted"><?= e($x['jenis_premis']) ?></div></td>
                                <td><?= e($x['kesalahan'] ?: $x['akta']) ?></td>
                                <td><span class="badge-status badge-status-<?= $x['tindakan'] === 'Kompaun' ? 'warning' : 'info' ?>"><?= e($x['tindakan']) ?></span><div class="text-muted"><?= e($x['no_rujukan']) ?></div></td>
                                <td class="text-end"><?php if ($view['canEdit']): ?><a class="btn-action" href="<?= e($url(['edit' => $x['notis_id']])) ?>#borang" title="Kemas kini" aria-label="Kemas kini rekod"><i class="bi bi-pencil" aria-hidden="true"></i></a><?php endif; ?></td></tr>
                        <?php endforeach; ?>
                        <?php if (!$view['premises']): ?><tr><td colspan="5" class="text-center text-muted py-4">Tiada rekod bagi bulan ini.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </section>
        </div>
        <div class="col-12 col-xxl-4">
            <section class="isisa-card p-3 p-md-4 animate-in delay-4" id="borang">
                <?php if (!$view['canEdit']): ?>
                    <h2 class="h6 fw-semibold mb-2">Kemas kini</h2><p class="small text-muted mb-0"><?= e($lockedText) ?></p>
                <?php else: ?>
                    <h2 class="h6 fw-semibold mb-3"><?= $view['edit'] ? 'Kemas kini' : 'Tambah' ?> notis / kompaun</h2>
                    <?php if ($err): ?><div class="alert alert-danger small py-2">Sila semak medan bertanda merah.</div><?php endif; ?>
                    <form method="post" action="<?= e($url()) ?>" class="form-isisa" novalidate>
                        <?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                        <div class="row g-2">
                            <div class="col-6"><label class="form-label small fw-medium mb-1" for="k_t">Tarikh <span class="text-danger">*</span></label>
                                <input id="k_t" type="date" name="tarikh" min="<?= e($view['b0']) ?>" max="<?= e($view['b1']) ?>" value="<?= e($r['tarikh'] ?? '') ?>" class="form-control form-control-sm<?= isset($err['tarikh']) ? ' is-invalid' : '' ?>"><?= opkFieldError($err, 'tarikh') ?></div>
                            <div class="col-6"><label class="form-label small fw-medium mb-1" for="k_s">Seksyen</label>
                                <input id="k_s" name="seksyen" maxlength="40" value="<?= e($r['seksyen'] ?? '') ?>" class="form-control form-control-sm"></div>
                            <div class="col-12"><label class="form-label small fw-medium mb-1" for="k_l">Lokasi / premis <span class="text-danger">*</span></label>
                                <input id="k_l" name="lokasi" maxlength="255" value="<?= e($r['lokasi'] ?? '') ?>" placeholder="cth. No.1, Jln 12/4, Seksyen 12" class="form-control form-control-sm<?= isset($err['lokasi']) ? ' is-invalid' : '' ?>"><?= opkFieldError($err, 'lokasi') ?></div>
                            <div class="col-6"><label class="form-label small fw-medium mb-1" for="k_p">Jenis premis <span class="text-danger">*</span></label>
                                <select id="k_p" name="jenis_premis" class="form-select form-select-sm<?= isset($err['jenis_premis']) ? ' is-invalid' : '' ?>"><?= opkTextOptions(['Rumah Kosong', 'Lot Kosong'], $r['jenis_premis'] ?? '') ?></select><?= opkFieldError($err, 'jenis_premis') ?></div>
                            <div class="col-6"><label class="form-label small fw-medium mb-1" for="k_tn">Tindakan <span class="text-danger">*</span></label>
                                <select id="k_tn" name="tindakan" class="form-select form-select-sm<?= isset($err['tindakan']) ? ' is-invalid' : '' ?>"><?= opkTextOptions(['Notis', 'Notis Amaran', 'Kompaun'], $r['tindakan'] ?? '') ?></select><?= opkFieldError($err, 'tindakan') ?></div>
                            <div class="col-12"><label class="form-label small fw-medium mb-1" for="k_a">Peruntukan akta <span class="text-danger">*</span></label>
                                <input id="k_a" name="akta" list="senaraiAkta" maxlength="100" value="<?= e($r['akta'] ?? '') ?>" class="form-control form-control-sm<?= isset($err['akta']) ? ' is-invalid' : '' ?>">
                                <datalist id="senaraiAkta"><option value="Seksyen 74 AKT 1976"><option value="Seksyen 109 AKT 1976"></datalist><?= opkFieldError($err, 'akta') ?></div>
                            <div class="col-12"><label class="form-label small fw-medium mb-1" for="k_k">Butiran kesalahan</label>
                                <input id="k_k" name="kesalahan" maxlength="255" value="<?= e($r['kesalahan'] ?? '') ?>" placeholder="cth. Engkar arahan notis (20260700014)" class="form-control form-control-sm"></div>
                            <div class="col-12"><label class="form-label small fw-medium mb-1" for="k_n">No. notis / kompaun</label>
                                <input id="k_n" name="no_rujukan" maxlength="40" value="<?= e($r['no_rujukan'] ?? '') ?>" class="form-control form-control-sm<?= isset($err['no_rujukan']) ? ' is-invalid' : '' ?>"><?= opkFieldError($err, 'no_rujukan') ?></div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-3">
                            <?php if ($view['edit']): ?><a class="btn toolbar-ctl-outline" href="<?= e($url()) ?>">Batal</a><?php endif; ?>
                            <button class="btn btn-primary"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                        </div>
                    </form>
                    <?php if ($view['edit']): ?>
                        <form method="post" action="<?= e($url()) ?>" class="mt-3 pt-3 border-top"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $view['edit'] ?>">
                            <button class="btn btn-sm btn-danger-soft w-100" name="padam" value="1" data-opk-confirm="Padam rekod ini?"><i class="bi bi-trash" aria-hidden="true"></i> Padam rekod</button></form>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>
    </div>
    <?php $pageScripts = '<script>
    window.addEventListener("load", function () {
        const d = ' . json_encode($view['chart'], JSON_UNESCAPED_UNICODE) . ';
        new Chart(document.getElementById("cKosong"), { type: "bar", data: { labels: d.labels, datasets: [
            { label: "Notis / notis amaran", data: d.notis, backgroundColor: "#386641", borderRadius: 4 },
            { label: "Kompaun", data: d.kompaun, backgroundColor: "#d97706", borderRadius: 4 } ] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } },
                scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } } } });
    });
    </script>'; ?>
<?php endif; ?>

<?php require dirname(__DIR__, 2) . '/Shared/LayoutBottom.php'; ?>
