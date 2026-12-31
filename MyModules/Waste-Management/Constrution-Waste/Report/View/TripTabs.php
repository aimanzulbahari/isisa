<?php
/**
 * TripTabs: the tabs of a month with a trip file, on "Rekod Bulanan" (View.php), and the content of
 * every tab except Ringkasan (which is View.php's own content).
 *
 * Needs: $view (trips, totals, tab, tripList, panel, mayFixTrip, fixing, postUrl, old), $r, $month.
 * Each tab is a link (?tab=), so the address and the back button keep working.
 */

$cwTab    = $view['tab'];
$cwTotals = $view['totals'];
$cwUrl    = static fn(array $more = []): string => routeUrl('waste-construction-report-view', ['bulan' => $r['month']] + $more);
$cwTan    = static fn(int $kg): string => cwTonnes($kg / 1000);
$cwTypes  = array_map(static fn(array $x): string => $x[0], CwReference::TYPES);
$cwAreas  = array_map(static fn(array $x): string => $x[0], CwReference::areas());
$cwPanels = array_map(static fn(array $x): string => $x[0], CwReference::panel());
$cwFixed  = array_flip(array_column($r['corrections'] ?? [], 'id'));
?>
<div class="page-tabs-wrapper animate-in">
    <ul class="nav page-tabs" aria-label="Bahagian rekod <?= e($month) ?>">
        <?php foreach (CW_VIEW_TABS as $key => [$label, $icon]): $on = $key === $cwTab; ?>
            <li class="nav-item">
                <a href="<?= e($cwUrl($key === 'ringkasan' ? [] : ['tab' => $key])) ?>" class="nav-link d-inline-flex align-items-center gap-2<?= $on ? ' active' : '' ?>" <?= $on ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= e($icon) ?> d-none d-sm-inline" aria-hidden="true"></i><span><?= e($label) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

<?php if ($cwTab === 'trip'): $list = $view['tripList']; $f = $list['filters']; ?>
    <?php if ($view['fixing'] !== null): $t = $view['fixing']; $o = $view['old']['trip'] ?? null; $o = is_array($o) && ($o['id'] ?? '') === $t['id'] ? $o : null; ?>
        <!-- Pembetulan satu trip: sebab wajib, nilai lama disimpan dalam sejarah -->
        <section class="isisa-card p-3 p-md-4 border border-primary" id="betul-trip" aria-labelledby="cwFixTripTitle">
            <h2 class="h6 fw-semibold mb-1" id="cwFixTripTitle">Betulkan Trip <?= e($t['id']) ?></h2>
            <p class="text-muted small mb-3"><?= e(cwDate($t['date'])) ?> · <?= e($t['plate']) ?> · baris <?= (int) $t['row'] ?> dalam <?= e($r['trip_file']['name']) ?>. Ubah yang salah sahaja; sebab wajib dan nilai lama disimpan dalam Sejarah Rekod.</p>
            <form method="post" action="<?= e($view['postUrl']) ?>" class="form-isisa" novalidate>
                <?= csrfField() ?>
                <input type="hidden" name="versi" value="<?= e($r['version']) ?>">
                <input type="hidden" name="tindakan" value="BETUL_TRIP">
                <input type="hidden" name="trip" value="<?= e($t['id']) ?>">
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="cwFixType" class="form-label">Jenis Sisa</label>
                        <select id="cwFixType" name="jenis" class="form-select">
                            <?php foreach ($cwTypes as $code => $name): ?>
                                <option value="<?= e($code) ?>" <?= ($o['type'] ?? $t['type']) === $code ? 'selected' : '' ?>><?= e($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="cwFixArea" class="form-label">Kawasan</label>
                        <select id="cwFixArea" name="kawasan" class="form-select">
                            <?php foreach ($cwAreas as $code => $name): ?>
                                <option value="<?= e($code) ?>" <?= ($o['area'] ?? $t['area']) === $code ? 'selected' : '' ?>><?= e($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="cwFixKg" class="form-label">Berat</label>
                        <div class="input-group">
                            <input type="number" id="cwFixKg" name="berat" value="<?= e((string) ($o['weight'] ?? $t['kg'])) ?>" min="<?= CwReference::limit('TRIP_KG_MIN') ?>" max="<?= CwReference::limit('TRIP_KG_MAX') ?>" step="1" inputmode="numeric" class="form-control text-end tabular-nums">
                            <span class="input-group-text">kg</span>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="cwFixRemark" class="form-label">Syarikat (Pilihan)</label>
                        <input type="text" id="cwFixRemark" name="catatan" value="<?= e((string) ($o['remark'] ?? $t['remark'])) ?>" maxlength="100" class="form-control">
                    </div>
                    <div class="col-12">
                        <label for="cwFixReason" class="form-label">Sebab Pembetulan</label>
                        <textarea id="cwFixReason" name="sebab" rows="2" maxlength="<?= CW_NOTE_MAX ?>" class="form-control" required aria-describedby="cwFixReasonHelp"><?= e((string) ($o['reason'] ?? '')) ?></textarea>
                        <div id="cwFixReasonHelp" class="form-text">Contohnya: berat ditaip 1,840 kg, tiket timbang menunjukkan 1,480 kg.</div>
                    </div>
                    <div class="col-12">
                        <label class="isisa-check">
                            <input type="checkbox" name="padam" value="1" <?= !empty($o['remove']) ? 'checked' : '' ?>>
                            <span class="isisa-check-box" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5.5 12.5l4.2 4.2L18.5 8"/></svg></span>
                            <span class="isisa-check-label">Buang trip ini (contohnya dimasukkan dua kali)</span>
                        </label>
                    </div>
                </div>
                <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 pt-3 border-top">
                    <a href="<?= e($cwUrl(['tab' => 'trip'])) ?>" class="btn toolbar-ctl toolbar-ctl-outline me-sm-auto"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Kembali ke Senarai</span></a>
                    <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-save" aria-hidden="true"></i><span>Simpan Pembetulan</span></button>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section class="isisa-card p-3 p-md-4" aria-labelledby="cwTripListTitle">
        <div class="table-head mb-3">
            <div>
                <h2 class="h6 fw-semibold mb-1" id="cwTripListTitle">Senarai Trip</h2>
                <p class="text-muted small mb-0"><?= e(cwInt(count($view['trips']))) ?> trip daripada <?= e($r['trip_file']['name']) ?><?= $cwFixed !== [] ? ' · ' . count($r['corrections']) . ' pembetulan' : '' ?></p>
            </div>
            <form method="get" action="<?= e(routeUrl('waste-construction-report-view')) ?>" class="table-toolbar" role="search">
                <input type="hidden" name="bulan" value="<?= e($r['month']) ?>">
                <input type="hidden" name="tab" value="trip">
                <div class="toolbar-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="<?= e($f['q']) ?>" maxlength="60" class="form-control toolbar-ctl" placeholder="Cari ID, kenderaan atau syarikat..." aria-label="Carian trip">
                </div>
                <select name="jenis" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut jenis sisa">
                    <option value="">Semua Jenis</option>
                    <?php foreach ($cwTypes as $code => $name): if (!isset($cwTotals['types'][$code])) { continue; } ?>
                        <option value="<?= e($code) ?>" <?= $f['jenis'] === $code ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="sumber" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut sumber">
                    <option value="">Semua Sumber</option>
                    <?php foreach (CwReference::SOURCES as $code => $name): ?>
                        <option value="<?= e($code) ?>" <?= $f['sumber'] === $code ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="kawasan" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut kawasan">
                    <option value="">Semua Kawasan</option>
                    <?php foreach ($cwAreas as $code => $name): ?>
                        <option value="<?= e($code) ?>" <?= $f['kawasan'] === $code ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="tarikh" class="form-select toolbar-ctl toolbar-select" aria-label="Tapis mengikut tarikh">
                    <option value="">Semua Tarikh</option>
                    <?php foreach (array_keys($cwTotals['days']) as $d): ?>
                        <option value="<?= e($d) ?>" <?= $f['tarikh'] === $d ? 'selected' : '' ?>><?= e(cwDate($d)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary toolbar-ctl"><i class="bi bi-funnel" aria-hidden="true"></i><span>Tapis</span></button>
                <?php if (implode('', $f) !== ''): ?>
                    <a href="<?= e($cwUrl(['tab' => 'trip'])) ?>" class="btn toolbar-ctl toolbar-ctl-outline"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i><span>Set Semula</span></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <!-- Di telefon setiap trip menjadi kad (cw-stack-sm); peranan ARIA mengekalkan struktur jadual untuk pembaca skrin -->
            <table class="table table-isisa align-middle mb-0 cw-stack-sm" role="table">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">ID / Tarikh</th>
                        <th scope="col" role="columnheader">Kenderaan</th>
                        <th scope="col" role="columnheader">Jenis</th>
                        <th scope="col" role="columnheader">Kawasan / Sumber</th>
                        <th scope="col" role="columnheader" class="text-end">Berat (kg)</th>
                        <?php if ($view['mayFixTrip']): ?><th scope="col" role="columnheader" class="text-center cw-col-action">Tindakan</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody class="tabular-nums" role="rowgroup">
                    <?php if ($list['rows'] === []): ?>
                        <tr role="row"><td role="cell" colspan="<?= $view['mayFixTrip'] ? 6 : 5 ?>" class="text-center text-muted py-4">Tiada trip dijumpai.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($list['rows'] as $t): ?>
                        <tr role="row">
                            <td role="cell" data-label="ID / Tarikh">
                                <div class="fw-semibold text-nowrap"><?= e($t['id']) ?></div>
                                <div class="small text-muted text-nowrap"><?= e(cwDate($t['date'])) ?> · baris <?= (int) $t['row'] ?></div>
                                <?php if (isset($cwFixed[$t['id']])): ?><span class="badge-status badge-status-info mt-1"><i class="bi bi-circle-fill" aria-hidden="true"></i>Dibetulkan</span><?php endif; ?>
                            </td>
                            <td role="cell" data-label="Kenderaan" class="text-nowrap"><?= e($t['plate']) ?></td>
                            <td role="cell" data-label="Jenis"><?= e($cwTypes[$t['type']]) ?></td>
                            <td role="cell" data-label="Kawasan / Sumber">
                                <div><?= e($cwAreas[$t['area']]) ?></div>
                                <div class="small text-muted"><?= $t['panel'] !== null ? e($cwPanels[$t['panel']]) : e(CwReference::SOURCES[$t['source']]) ?><?= $t['remark'] !== '' && $t['panel'] === null ? ' · ' . e($t['remark']) : '' ?></div>
                            </td>
                            <td role="cell" data-label="Berat (kg)" class="text-end"><?= e(number_format($t['kg'])) ?></td>
                            <?php if ($view['mayFixTrip']): ?>
                                <td role="cell" data-label="Tindakan" class="text-center">
                                    <a href="<?= e($cwUrl(['tab' => 'trip', 'betul_trip' => $t['id']] + array_filter($f) + ($list['page'] > 1 ? ['ms' => $list['page']] : []))) ?>#betul-trip" class="btn-action" aria-label="Betulkan trip <?= e($t['id']) ?>" title="Betulkan"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
            <div class="small text-muted" aria-live="polite">
                <?php if ($list['total'] > 0): ?>Menunjukkan <?= ($list['page'] - 1) * CW_TRIPS_PER_PAGE + 1 ?>–<?= min($list['total'], $list['page'] * CW_TRIPS_PER_PAGE) ?> daripada <?= e(cwInt($list['total'])) ?> trip<?php else: ?>0 trip<?php endif; ?>
            </div>
            <?php if ($list['pages'] > 1): ?>
                <nav aria-label="Navigasi halaman senarai trip">
                    <ul class="pagination pagination-isisa mb-0">
                        <?php $go = static fn(int $p): string => $cwUrl(['tab' => 'trip'] + array_filter($f) + ['ms' => $p]); ?>
                        <li class="page-item<?= $list['page'] > 1 ? '' : ' disabled' ?>"><?php if ($list['page'] > 1): ?><a class="page-link" href="<?= e($go(max(1, $list['page'] - 1))) ?>" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></a><?php else: ?><span class="page-link" aria-disabled="true"><i class="bi bi-chevron-left" aria-hidden="true"></i><span class="visually-hidden">Halaman sebelumnya</span></span><?php endif; ?></li>
                        <?php for ($p = max(1, $list['page'] - 2); $p <= min($list['pages'], $list['page'] + 2); $p++): ?>
                            <li class="page-item<?= $p === $list['page'] ? ' active' : '' ?>"><a class="page-link" href="<?= e($go($p)) ?>" <?= $p === $list['page'] ? 'aria-current="page"' : '' ?>><?= $p ?></a></li>
                        <?php endfor; ?>
                        <li class="page-item<?= $list['page'] < $list['pages'] ? '' : ' disabled' ?>"><?php if ($list['page'] < $list['pages']): ?><a class="page-link" href="<?= e($go(min($list['pages'], $list['page'] + 1))) ?>" aria-label="Halaman seterusnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php else: ?><span class="page-link" aria-disabled="true"><i class="bi bi-chevron-right" aria-hidden="true"></i><span class="visually-hidden">Halaman seterusnya</span></span><?php endif; ?></li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </section>

<?php elseif ($cwTab === 'harian'): $daysIn = (int) date('t', strtotime($r['month'] . '-01')); $perDay = []; foreach ($view['trips'] as $t) { $perDay[$t['date']][$t['type']] = ($perDay[$t['date']][$t['type']] ?? 0) + $t['kg']; } ?>
    <section class="isisa-card p-3 p-md-4" aria-labelledby="cwDailyTitle">
        <h2 class="h6 fw-semibold mb-1" id="cwDailyTitle">Trip Harian, <?= e($month) ?></h2>
        <p class="text-muted small mb-3"><?= e(cwInt(count($cwTotals['days']))) ?> hari ada trip daripada <?= $daysIn ?> hari.</p>
        <div class="table-responsive">
            <table class="table table-isisa align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Tarikh</th>
                        <th scope="col" class="text-end">Trip</th>
                        <?php foreach ($cwTypes as $code => $name): if (!isset($cwTotals['types'][$code])) { continue; } ?><th scope="col" class="text-end"><?= e($name) ?> (kg)</th><?php endforeach; ?>
                        <th scope="col" class="text-end">Jumlah (kg)</th>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    <?php for ($d = 1; $d <= $daysIn; $d++): $date = sprintf('%s-%02d', $r['month'], $d); $day = $cwTotals['days'][$date] ?? null; $dow = (int) date('w', strtotime($date)); ?>
                        <tr<?= $day === null ? ' class="text-muted"' : '' ?>>
                            <td class="text-nowrap"><?= e(cwDate($date)) ?> <span class="small text-muted"><?= ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu'][$dow] ?></span></td>
                            <?php if ($day === null): ?>
                                <td colspan="<?= 2 + count(array_intersect_key($cwTypes, $cwTotals['types'])) ?>" class="text-end small">Tiada trip</td>
                            <?php else: ?>
                                <td class="text-end"><?= e(cwInt($day['trips'])) ?></td>
                                <?php foreach (array_keys($cwTypes) as $code): if (!isset($cwTotals['types'][$code])) { continue; } ?><td class="text-end"><?= e(number_format($perDay[$date][$code] ?? 0)) ?></td><?php endforeach; ?>
                                <td class="text-end fw-medium"><?= e(number_format($day['kg'])) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endfor; ?>
                </tbody>
                <tfoot class="tabular-nums">
                    <tr class="fw-semibold">
                        <th scope="row">Jumlah</th>
                        <td class="text-end"><?= e(cwInt($cwTotals['trips'])) ?></td>
                        <?php foreach (array_keys($cwTypes) as $code): if (!isset($cwTotals['types'][$code])) { continue; } ?><td class="text-end"><?= e(number_format($cwTotals['types'][$code]['kg'])) ?></td><?php endforeach; ?>
                        <td class="text-end"><?= e(number_format($cwTotals['kg'])) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

<?php elseif ($cwTab === 'panel'): $pn = $view['panel']; ?>
    <section class="isisa-card p-3 p-md-4" aria-labelledby="cwPanelTitle">
        <h2 class="h6 fw-semibold mb-1" id="cwPanelTitle">Panel Kontraktor MBSA</h2>
        <p class="text-muted small mb-3">Trip yang menamakan panel MBSA dalam REMARKS. <?= $pn['previous'] !== null ? 'Dibandingkan dengan ' . e($pn['previous']) . '.' : 'Bulan sebelumnya tiada senarai trip, jadi tiada perbandingan.' ?></p>
        <div class="table-responsive">
            <table class="table table-isisa align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Kontraktor</th>
                        <th scope="col" class="text-end">Trip</th>
                        <th scope="col" class="text-end">Berat (kg)</th>
                        <?php if ($pn['previous'] !== null): ?>
                            <th scope="col" class="text-end">Bulan Lepas (kg)</th>
                            <th scope="col" class="text-end">Perubahan (kg)</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    <?php $sumNow = ['trips' => 0, 'kg' => 0]; $sumWas = 0; foreach ($pn['rows'] as $p): $sumNow['trips'] += $p['now']['trips']; $sumNow['kg'] += $p['now']['kg']; $sumWas += $p['was']['kg'] ?? 0; ?>
                        <tr<?= $p['now']['trips'] === 0 ? ' class="text-muted"' : '' ?>>
                            <td><?= e($p['name']) ?><?= !$p['active'] ? ' <span class="badge-status badge-status-neutral ms-1"><i class="bi bi-circle-fill" aria-hidden="true"></i>Bukan lagi panel</span>' : '' ?></td>
                            <td class="text-end"><?= e(cwInt($p['now']['trips'])) ?></td>
                            <td class="text-end"><?= e(number_format($p['now']['kg'])) ?></td>
                            <?php if ($pn['previous'] !== null): $chg = $p['now']['kg'] - $p['was']['kg']; ?>
                                <td class="text-end"><?= e(number_format($p['was']['kg'])) ?></td>
                                <td class="text-end"><?= $chg === 0 ? '—' : ($chg > 0 ? '+' : '−') . e(number_format(abs($chg))) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="tabular-nums">
                    <tr class="fw-semibold">
                        <th scope="row">Jumlah</th>
                        <td class="text-end"><?= e(cwInt($sumNow['trips'])) ?></td>
                        <td class="text-end"><?= e(number_format($sumNow['kg'])) ?></td>
                        <?php if ($pn['previous'] !== null): $chg = $sumNow['kg'] - $sumWas; ?>
                            <td class="text-end"><?= e(number_format($sumWas)) ?></td>
                            <td class="text-end"><?= $chg === 0 ? '—' : ($chg > 0 ? '+' : '−') . e(number_format(abs($chg))) ?></td>
                        <?php endif; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

<?php elseif ($cwTab === 'kawasan'): $byArea = []; foreach ($view['trips'] as $t) { $byArea[$t['area']][$t['type']]['trips'] = ($byArea[$t['area']][$t['type']]['trips'] ?? 0) + 1; $byArea[$t['area']][$t['type']]['kg'] = ($byArea[$t['area']][$t['type']]['kg'] ?? 0) + $t['kg']; } $shownTypes = array_intersect_key($cwTypes, $cwTotals['types']); ?>
    <section class="isisa-card p-3 p-md-4" aria-labelledby="cwAreaTitle">
        <h2 class="h6 fw-semibold mb-1" id="cwAreaTitle">Mengikut Kawasan</h2>
        <p class="text-muted small mb-3">Kawasan asal sisa seperti dalam lajur DESTINATION fail trip. "Tidak dinyatakan" ialah DENY dalam fail.</p>
        <div class="table-responsive">
            <table class="table table-isisa align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Kawasan</th>
                        <?php foreach ($shownTypes as $name): ?><th scope="col" class="text-end"><?= e($name) ?> (trip / kg)</th><?php endforeach; ?>
                        <th scope="col" class="text-end">Jumlah (kg)</th>
                        <th scope="col" class="text-end">Bahagian</th>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    <?php foreach ($cwAreas as $code => $name): $a = $cwTotals['areas'][$code] ?? null; if ($a === null) { continue; } ?>
                        <tr>
                            <td><?= e($name) ?><?= CwReference::areas()[$code][1] ? ' <span class="small text-muted">(panel dan bukan panel)</span>' : '' ?></td>
                            <?php foreach (array_keys($shownTypes) as $type): $x = $byArea[$code][$type] ?? ['trips' => 0, 'kg' => 0]; ?>
                                <td class="text-end"><?= e(cwInt($x['trips'])) ?> / <?= e(number_format($x['kg'])) ?></td>
                            <?php endforeach; ?>
                            <td class="text-end fw-medium"><?= e(number_format($a['kg'])) ?></td>
                            <td class="text-end<?= $code === 'TD' && $a['kg'] / max(1, $cwTotals['kg']) * 100 > CwReference::limit('UNSTATED_PCT') ? ' text-warning-emphasis fw-semibold' : '' ?>"><?= e(number_format($a['kg'] / max(1, $cwTotals['kg']) * 100, 1)) ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="tabular-nums">
                    <tr class="fw-semibold">
                        <th scope="row">Jumlah</th>
                        <?php foreach (array_keys($shownTypes) as $type): ?><td class="text-end"><?= e(cwInt($cwTotals['types'][$type]['trips'])) ?> / <?= e(number_format($cwTotals['types'][$type]['kg'])) ?></td><?php endforeach; ?>
                        <td class="text-end"><?= e(number_format($cwTotals['kg'])) ?></td>
                        <td class="text-end">100.0%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
<?php endif; ?>
