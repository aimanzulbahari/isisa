<?php

declare(strict_types=1);

/**
 * URS: Prestasi kontraktor. Jumlah, jenis kesalahan dan penolakan bayaran setiap kontraktor (bulanan).
 * Rujukan laporan: 5.2.16 dan Lampiran 5.2.16.
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkMonthlyViews.php';
require_once __DIR__ . '/PerformanceModel.php';

function handleOpkMonthlyPerformance(): array
{
    $ym = opkSelectedMonth();
    $b0 = opkMonthStart($ym);
    $locked = opkMonthLocked($ym, 'prestasi');
    $canEdit = opkCanFillMonthly() && !$locked;
    $edit = toInt($_GET['edit'] ?? 0);
    $filter = in_array($_GET['tindakan'] ?? '', OPK_JENIS_TINDAKAN_PRESTASI, true) ? $_GET['tindakan'] : '';
    $contractors = opkPerfContractors();
    $back = routeUrl('waste-contractor-monthly-performance');

    $errors = [];
    $row = [];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        opkRequire($canEdit, $back, $locked ? 'Data prestasi bulan ini telah disahkan dan dikunci.' : 'Hanya penyemak atau pentadbir boleh mengisi data prestasi.');
        $id = toInt($_POST['id'] ?? 0);
        if (isset($_POST['padam']) && $id) {
            $old = opkPerfFind($id, $b0);
            if ($old) {
                opkPerfDelete($id, $b0);
                audit('DELETED', 'opk_bln_prestasi', $id, $old, null);
                setFlash('success', 'Rekod prestasi dipadam.');
            }
            redirect($back, 303);
        }
        $v = fn (string $k) => trim((string) ($_POST[$k] ?? ''));
        $kid = toInt($v('kontraktor_id')) ?: null;
        $n = [
            'kategori' => $v('kategori'), 'jenis_tindakan' => $v('jenis_tindakan'), 'kontraktor_id' => $kid,
            'nama_kontraktor' => mb_substr($v('nama_kontraktor'), 0, 150) ?: ($kid && isset($contractors[$kid]) ? $contractors[$kid]['nama_kontraktor'] : null),
            'kod_zon' => mb_substr($v('kod_zon'), 0, 40) ?: ($kid && isset($contractors[$kid]) ? $contractors[$kid]['kod_zon'] : null),
            'jenis_kesalahan' => mb_substr($v('jenis_kesalahan'), 0, 150) ?: null, 'bilangan' => opkNumber($v('bilangan')),
            'potongan_rm' => opkNumber($v('potongan_rm')), 'kumulatif_bil' => opkNumber($v('kumulatif_bil')), 'kumulatif_rm' => opkNumber($v('kumulatif_rm')),
            'catatan' => mb_substr($v('catatan'), 0, 255) ?: null,
        ];
        if (!in_array($n['kategori'], OPK_KATEGORI_PRESTASI, true)) {
            $errors['kategori'] = 'Pilih kategori.';
        }
        if (!in_array($n['jenis_tindakan'], OPK_JENIS_TINDAKAN_PRESTASI, true)) {
            $errors['jenis_tindakan'] = 'Pilih jenis tindakan.';
        }
        if ($kid && !isset($contractors[$kid])) {
            $errors['kontraktor_id'] = 'Kontraktor tidak sah.';
        }
        if ($n['bilangan'] === null || $n['bilangan'] < 0 || floor($n['bilangan']) != $n['bilangan']) {
            $errors['bilangan'] = 'Bilangan mesti nombor bulat 0 atau lebih.';
        }
        foreach (['potongan_rm', 'kumulatif_bil', 'kumulatif_rm'] as $k) {
            if ($n[$k] !== null && $n[$k] < 0) {
                $errors[$k] = 'Tidak boleh negatif.';
            }
        }
        if (!$errors && $n['kumulatif_bil'] !== null && $n['kumulatif_bil'] < $n['bilangan']) {
            $errors['kumulatif_bil'] = 'Kumulatif tidak boleh kurang daripada bilangan bulan ini.';
        }
        if (!$errors && $n['kumulatif_rm'] !== null && $n['potongan_rm'] !== null && $n['kumulatif_rm'] < $n['potongan_rm']) {
            $errors['kumulatif_rm'] = 'Kumulatif tidak boleh kurang daripada potongan bulan ini.';
        }
        if (!$errors) {
            $n['bilangan'] = (int) $n['bilangan'];
            if ($n['kumulatif_bil'] !== null) {
                $n['kumulatif_bil'] = (int) $n['kumulatif_bil'];
            }
            $old = $id ? opkPerfFind($id, $b0) : null;
            $saved = opkPerfSave($id, $b0, $n);
            audit($id ? 'UPDATED' : 'CREATED', 'opk_bln_prestasi', $saved, $old ? array_intersect_key($old, $n) : null, $n + ['bulan' => $ym]);
            setFlash('success', 'Rekod prestasi disimpan.');
            redirect($back, 303);
        }
        $edit = $id;
        $row = array_map(fn ($x) => is_scalar($x) ? (string) $x : '', $_POST);
    }

    $all = opkPerfRows($b0);
    $ntp = [];
    $other = [];
    foreach ($all as $x) {
        if ($x['jenis_tindakan'] === OPK_TINDAKAN_NTP) {
            $k = $x['kategori'];
            $ntp[$k] ??= ['bil' => 0, 'rm' => 0.0, 'kb' => 0, 'krm' => 0.0];
            $ntp[$k]['bil'] += (int) $x['bilangan'];
            $ntp[$k]['rm'] += (float) $x['potongan_rm'];
            $ntp[$k]['kb'] += (int) $x['kumulatif_bil'];
            $ntp[$k]['krm'] += (float) $x['kumulatif_rm'];
        } else {
            $t = $x['jenis_tindakan'];
            $other[$t] ??= ['bil' => 0, 'kb' => 0, 'n' => 0];
            $other[$t]['bil'] += (int) $x['bilangan'];
            $other[$t]['kb'] += (int) $x['kumulatif_bil'];
            $other[$t]['n']++;
        }
    }
    if ($edit && !$row) {
        foreach ($all as $x) {
            if ((int) $x['prestasi_id'] === $edit) {
                $row = $x;
            }
        }
    }
    // Nilai ikut [kategori][jenis_tindakan] untuk jadual KDEB / kontraktor lantikan
    $sel = [];
    $byAction = [];
    foreach ($all as $x) {
        $c = &$sel[$x['kategori']][$x['jenis_tindakan']];
        $c['b'] = ($c['b'] ?? 0) + (int) $x['bilangan'];
        $c['rm'] = ($c['rm'] ?? 0) + (float) $x['potongan_rm'];
        $c['kb'] = ($c['kb'] ?? 0) + (int) $x['kumulatif_bil'];
        $c['krm'] = ($c['krm'] ?? 0) + (float) $x['kumulatif_rm'];
        unset($c);
        $t = $x['jenis_tindakan'];
        $byAction[$t]['b'] = ($byAction[$t]['b'] ?? 0) + (int) $x['bilangan'];
        $byAction[$t]['kb'] = ($byAction[$t]['kb'] ?? 0) + (int) $x['kumulatif_bil'];
    }
    $byAction = array_filter(array_replace(array_fill_keys(OPK_JENIS_TINDAKAN_PRESTASI, null), $byAction));
    $kdeb = array_filter($ntp, fn ($k) => str_starts_with($k, 'KDEB'), ARRAY_FILTER_USE_KEY);

    if (($_GET['eksport'] ?? '') === 'xlsx') {
        $rows = array_map(fn ($x) => [$x['kategori'], $x['jenis_tindakan'], $x['nama_kontraktor'], $x['kod_zon'], $x['jenis_kesalahan'], (int) $x['bilangan'],
            $x['potongan_rm'] === null ? '' : (float) $x['potongan_rm'], $x['kumulatif_bil'] === null ? '' : (int) $x['kumulatif_bil'],
            $x['kumulatif_rm'] === null ? '' : (float) $x['kumulatif_rm'], $x['catatan']], $all);
        exportXlsx(['Kategori', 'Jenis Tindakan', 'Kontraktor', 'Zon', 'Jenis Kesalahan', 'Bilangan (bulan)', 'Potongan RM (bulan)', 'Kumulatif bilangan', 'Kumulatif RM', 'Catatan'],
            $rows, 'prestasi_kontraktor_' . str_replace('-', '', $ym) . '.xlsx', 'Prestasi ' . $ym);
    }

    return [
        'ym'          => $ym,
        'locked'      => $locked,
        'canEdit'     => $canEdit,
        'filter'      => $filter,
        'contractors' => $contractors,
        'records'     => array_values(array_filter($all, fn ($x) => $filter === '' || $x['jenis_tindakan'] === $filter)),
        'ntp'         => $ntp,
        'kdeb'        => $kdeb,
        'appointed'   => array_diff_key($ntp, $kdeb),
        'other'       => $other,
        'edit'        => $edit,
        'row'         => $row,
        'errors'      => $errors,
        'sel'         => $sel,
        'byAction'    => $byAction,
        'chart'       => ['labels' => array_keys($ntp), 'rm' => array_map(fn ($v) => round($v['rm'], 2), array_values($ntp)), 'bil' => array_column(array_values($ntp), 'bil')],
    ];
}
