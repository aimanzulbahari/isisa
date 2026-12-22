<?php

declare(strict_types=1);

// Mulakan sistem (config, sesi, CSRF, helper, middleware)
require_once dirname(__DIR__, 4) . '/core/config/bootstrap.php';

// Logik halaman (lihat ReferenceController.php)
require_once __DIR__ . '/ReferenceController.php';
$view   = handleKsReference();
$tab    = $view['tab'];
$T      = $view['T'];
$form   = $view['form'];
$errors = $view['errors'];
$editing = $form !== [] && !empty($form[$T['pk']]);
$val = static fn (string $k): string => (string) ($form[$k] ?? '');
$nameKey = ['pengusaha' => 'nama_pengusaha', 'pusat' => 'nama_pusat', 'bahan' => 'nama_bahan', 'akaun' => 'nama'][$tab];

$ksTitle = 'Senarai Rujukan';
$ksBannerPost = routeUrl('waste-recycling-reference', ['tab' => $tab]);
require dirname(__DIR__) . '/Shared/LayoutStart.php';
?>

                <div class="page-tabs-wrapper mb-4">
                    <ul class="nav page-tabs flex-wrap" aria-label="Jenis data rujukan">
                        <?php foreach (KS_REF_TABS as $key => $t): ?>
                            <li class="nav-item"><a href="<?= e(routeUrl('waste-recycling-reference', ['tab' => $key])) ?>" class="nav-link<?= $key === $tab ? ' active' : '' ?>"<?= $key === $tab ? ' aria-current="page"' : '' ?>><?= e($t['label']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <?php if ($tab === 'akaun'): ?>
                    <div class="row g-3 g-lg-4">
                        <div class="col-12 col-xl-4">
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="ksAccTitle">
                                <h3 class="h6 fw-semibold mb-1" id="ksAccTitle">Pautkan Akaun kepada Pengusaha</h3>
                                <p class="small text-muted mb-3">Pengguna yang dipautkan hanya melihat dan menghantar rekod pengusaha itu. Cipta akaunnya dahulu di Pengurusan Utama &gt; Pengguna (peranan Pengguna, jenis Kontraktor).</p>
                                <form method="post" action="<?= e(routeUrl('waste-recycling-reference', ['tab' => 'akaun'])) ?>" class="d-flex flex-column gap-3">
                                    <?= csrfField() ?>
                                    <div>
                                        <label for="ksUser" class="form-label">Pengguna <span class="text-danger">*</span></label>
                                        <select id="ksUser" name="users_id" class="form-select" required><?= ksOptions($view['users'], '') ?></select>
                                    </div>
                                    <div>
                                        <label for="ksPeng" class="form-label">Pengusaha <span class="text-danger">*</span></label>
                                        <select id="ksPeng" name="pengusaha_id" class="form-select" required><?= ksOptions($view['pengusaha'], '') ?></select>
                                    </div>
                                    <button type="submit" class="btn btn-primary toolbar-ctl justify-content-center"><i class="bi bi-link-45deg" aria-hidden="true"></i><span>Pautkan</span></button>
                                </form>
                            </section>
                        </div>
                        <div class="col-12 col-xl-8">
                            <section class="isisa-card p-3 p-md-4">
                                <h3 class="h6 fw-semibold mb-3">Akaun Pengusaha</h3>
                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-0">
                                        <thead><tr><th scope="col">Pengguna</th><th scope="col">Peranan</th><th scope="col">Pengusaha</th><th scope="col">Sejak</th><th scope="col" class="text-center">Nyahpaut</th></tr></thead>
                                        <tbody>
                                            <?php if ($view['rows'] === []): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada akaun pengusaha.</td></tr><?php endif; ?>
                                            <?php foreach ($view['rows'] as $r): ?>
                                                <tr>
                                                    <td><?= e($r['fullname']) ?><div class="small text-muted"><?= e($r['email']) ?></div></td>
                                                    <td class="small"><?= e($r['ref_role_code'] ?? '—') ?><?= $r['ref_role_type_description'] ? ', ' . e($r['ref_role_type_description']) : '' ?></td>
                                                    <td><?= e($r['nama_pengusaha']) ?></td>
                                                    <td class="small"><?= e(ksDate($r['created_at'])) ?></td>
                                                    <td class="text-center">
                                                        <form method="post" action="<?= e(routeUrl('waste-recycling-reference', ['tab' => 'akaun'])) ?>" class="d-inline">
                                                            <?= csrfField() ?>
                                                            <input type="hidden" name="users_id" value="<?= e($r['users_id']) ?>">
                                                            <button type="submit" name="nyahpaut" value="1" class="btn-action text-danger border-0" aria-label="Nyahpaut <?= e($r['fullname']) ?>" title="Nyahpaut"
                                                                data-ks-confirm="<?= e($r['fullname']) ?> tidak lagi boleh melihat rekod <?= e($r['nama_pengusaha']) ?>." data-ks-confirm-title="Nyahpaut akaun?"><i class="bi bi-link-45deg" aria-hidden="true"></i></button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row g-3 g-lg-4">
                        <div class="col-12 col-xl-4">
                            <section class="isisa-card p-3 p-md-4" aria-labelledby="ksRefFormTitle">
                                <h3 class="h6 fw-semibold mb-3" id="ksRefFormTitle"><?= $editing ? 'Ubah' : 'Tambah' ?> <?= e($T['label']) ?></h3>
                                <form method="post" action="<?= e(routeUrl('waste-recycling-reference', ['tab' => $tab])) ?>" novalidate class="form-isisa d-flex flex-column gap-3">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id" value="<?= e($editing ? $form[$T['pk']] : 0) ?>">
                                    <div>
                                        <label for="ksCode" class="form-label">Kod <span class="text-danger">*</span></label>
                                        <input type="text" id="ksCode" name="kod" value="<?= e($val($T['code'])) ?>" maxlength="20" class="form-control<?= ksInvalid($errors, 'kod') ?>" placeholder="<?= e(['pengusaha' => 'cth. PGT-009', 'pusat' => 'cth. PKS-05', 'bahan' => 'cth. KRT'][$tab]) ?>" required>
                                        <?= ksError($errors, 'kod') ?>
                                    </div>
                                    <div>
                                        <label for="ksNameIn" class="form-label">Nama <span class="text-danger">*</span></label>
                                        <input type="text" id="ksNameIn" name="nama" value="<?= e($val($nameKey)) ?>" maxlength="150" class="form-control<?= ksInvalid($errors, 'nama') ?>" required>
                                        <?= ksError($errors, 'nama') ?>
                                    </div>
                                    <?php if ($tab === 'pengusaha'): ?>
                                        <div><label for="ksReg" class="form-label">No. Pendaftaran / SSM</label><input type="text" id="ksReg" name="no_pendaftaran" value="<?= e($val('no_pendaftaran')) ?>" maxlength="50" class="form-control"></div>
                                        <div><label for="ksContact" class="form-label">Pegawai Dihubungi</label><input type="text" id="ksContact" name="pegawai_hubungan" value="<?= e($val('pegawai_hubungan')) ?>" maxlength="100" class="form-control"></div>
                                        <div><label for="ksTel" class="form-label">No. Telefon</label><input type="text" id="ksTel" name="no_telefon" value="<?= e($val('no_telefon')) ?>" maxlength="20" class="form-control<?= ksInvalid($errors, 'no_telefon') ?>"><?= ksError($errors, 'no_telefon') ?></div>
                                    <?php elseif ($tab === 'pusat'): ?>
                                        <div><label for="ksAddr" class="form-label">Alamat</label><input type="text" id="ksAddr" name="alamat" value="<?= e($val('alamat')) ?>" maxlength="255" class="form-control"></div>
                                        <div><label for="ksTel" class="form-label">No. Telefon</label><input type="text" id="ksTel" name="no_telefon" value="<?= e($val('no_telefon')) ?>" maxlength="20" class="form-control"></div>
                                        <div><label for="ksCap" class="form-label">Kapasiti (tan)</label><input type="number" id="ksCap" name="kapasiti_tan" value="<?= e($val('kapasiti_tan')) ?>" min="0" step="0.01" class="form-control<?= ksInvalid($errors, 'kapasiti_tan') ?>"><?= ksError($errors, 'kapasiti_tan') ?></div>
                                        <div><label for="ksStat" class="form-label">Status Operasi <span class="text-danger">*</span></label><select id="ksStat" name="status_operasi" class="form-select<?= ksInvalid($errors, 'status_operasi') ?>"><?= ksOptions(['Beroperasi' => 'Beroperasi', 'Ditutup Sementara' => 'Ditutup Sementara', 'Tidak Aktif' => 'Tidak Aktif'], $val('status_operasi') ?: 'Beroperasi', '') ?></select><?= ksError($errors, 'status_operasi') ?></div>
                                    <?php else: ?>
                                        <div><label for="ksCo2" class="form-label">Faktor CO₂ (kg CO₂e / kg) <span class="text-danger">*</span></label><input type="number" id="ksCo2" name="faktor_co2" value="<?= e($val('faktor_co2')) ?>" min="0" max="50" step="0.001" class="form-control<?= ksInvalid($errors, 'faktor_co2') ?>" required><?= ksError($errors, 'faktor_co2') ?></div>
                                    <?php endif; ?>
                                    <?php if ($tab !== 'bahan'): ?>
                                        <div><label for="ksSek" class="form-label">Seksyen</label><select id="ksSek" name="seksyen_id" class="form-select<?= ksInvalid($errors, 'seksyen_id') ?>"><?= ksOptions($view['seksyen'], $val('seksyen_id')) ?></select><?= ksError($errors, 'seksyen_id') ?></div>
                                    <?php endif; ?>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan</span></button>
                                        <?php if ($editing): ?><a href="<?= e(routeUrl('waste-recycling-reference', ['tab' => $tab])) ?>" class="btn toolbar-ctl">Batal</a><?php endif; ?>
                                    </div>
                                </form>
                            </section>
                        </div>
                        <div class="col-12 col-xl-8">
                            <section class="isisa-card p-3 p-md-4">
                                <h3 class="h6 fw-semibold mb-3">Senarai <?= e($T['label']) ?></h3>
                                <div class="table-responsive">
                                    <table class="table table-isisa align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th scope="col">Kod</th><th scope="col">Nama</th>
                                                <?php if ($tab === 'pengusaha'): ?><th scope="col">Hubungan</th><?php elseif ($tab === 'pusat'): ?><th scope="col">Seksyen</th><th scope="col" class="text-end">Kapasiti</th><?php else: ?><th scope="col" class="text-end">Faktor CO₂</th><?php endif; ?>
                                                <th scope="col">Status</th><th scope="col" class="text-end">Digunakan</th><th scope="col" class="text-center" style="width: 120px;">Tindakan</th>
                                            </tr>
                                        </thead>
                                        <tbody class="tabular-nums">
                                            <?php foreach ($view['rows'] as $r): $pk = (int) $r[$T['pk']]; $n = $view['used'][$pk] ?? 0; ?>
                                                <tr>
                                                    <td class="fw-semibold text-nowrap"><?= e($r[$T['code']]) ?></td>
                                                    <td><?= e($r[$nameKey]) ?></td>
                                                    <?php if ($tab === 'pengusaha'): ?>
                                                        <td class="small"><?= e($r['pegawai_hubungan'] ?? '—') ?><div class="text-muted"><?= e($r['no_telefon'] ?? '') ?></div></td>
                                                        <td><?= (int) $r['aktif'] ? ksBadge('Aktif', 'success') : ksBadge('Tidak aktif', 'neutral') ?></td>
                                                    <?php elseif ($tab === 'pusat'): ?>
                                                        <td class="small"><?= e($r['kod_seksyen'] ?? '—') ?></td>
                                                        <td class="text-end"><?= $r['kapasiti_tan'] !== null ? e(number_format((float) $r['kapasiti_tan'], 0)) . ' tan' : '—' ?></td>
                                                        <td><?= ksBadge($r['status_operasi'], ['Beroperasi' => 'success', 'Ditutup Sementara' => 'warning'][$r['status_operasi']] ?? 'neutral') ?></td>
                                                    <?php else: ?>
                                                        <td class="text-end"><?= e(number_format((float) $r['faktor_co2'], 3)) ?></td>
                                                        <td><?= (int) $r['aktif'] ? ksBadge('Aktif', 'success') : ksBadge('Tidak aktif', 'neutral') ?></td>
                                                    <?php endif; ?>
                                                    <td class="text-end"><?= e(number_format($n)) ?></td>
                                                    <td class="text-center text-nowrap">
                                                        <a href="<?= e(routeUrl('waste-recycling-reference', ['tab' => $tab, 'edit' => $pk])) ?>" class="btn-action" aria-label="Ubah <?= e($r[$T['code']]) ?>" title="Ubah"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                                        <form method="post" action="<?= e(routeUrl('waste-recycling-reference', ['tab' => $tab])) ?>" class="d-inline">
                                                            <?= csrfField() ?>
                                                            <input type="hidden" name="id" value="<?= e($pk) ?>">
                                                            <?php if ($tab !== 'pusat'): ?>
                                                                <button type="submit" name="nyahaktif" value="1" class="btn-action border-0" aria-label="<?= (int) $r['aktif'] ? 'Nyahaktif' : 'Aktifkan' ?> <?= e($r[$T['code']]) ?>" title="<?= (int) $r['aktif'] ? 'Nyahaktif' : 'Aktifkan' ?>"><i class="bi <?= (int) $r['aktif'] ? 'bi-toggle-on' : 'bi-toggle-off' ?>" aria-hidden="true"></i></button>
                                                            <?php endif; ?>
                                                            <?php if ($n === 0): ?>
                                                                <button type="submit" name="padam" value="1" class="btn-action text-danger border-0" aria-label="Padam <?= e($r[$T['code']]) ?>" title="Padam" data-ks-confirm="<?= e($r[$T['code']]) ?> akan dipadam secara kekal." data-ks-confirm-title="Padam?"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                                            <?php endif; ?>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php if ($tab === 'bahan'): ?><p class="small text-muted mt-2 mb-0">Faktor CO₂ digunakan untuk anggaran pengurangan karbon (berat diterima × faktor).</p><?php endif; ?>
                            </section>
                        </div>
                    </div>
                <?php endif; ?>

<?php
$ksFlash = $view['flash'];
require dirname(__DIR__) . '/Shared/LayoutEnd.php';
