<?php

declare(strict_types=1);

/**
 * Borang kemas kini jadual statistik bulanan (notis, rumah / lot kosong, logistik, hasil, pelupusan).
 * Kumulatif yang dibiarkan kosong dikira automatik = kumulatif bulan lepas + nilai bulan ini
 * (Januari: kumulatif = nilai bulan ini).
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkMonthlyViews.php';
require_once __DIR__ . '/StatisticsFormModel.php';

function handleOpkStatisticsForm(): array
{
    $table = (string) ($_GET['b'] ?? '');
    if (!isset(OPK_JADUAL_STATISTIK[$table])) {
        redirect(routeUrl('waste-contractor-monthly'), 303);
    }
    [$title, $section, $lbl, , $ref] = OPK_JADUAL_STATISTIK[$table];
    $ym = opkValidMonth($_GET['bulan'] ?? null) ? $_GET['bulan'] : opkSelectedMonth();
    $back = opkSectionUrl($section, ['bulan' => $ym] + ($section === 'penguatkuasaan' ? ['tab' => 'notis'] : []));
    $self = routeUrl('waste-contractor-monthly-statistics-form', ['b' => $table, 'bulan' => $ym]);
    opkRequire(opkCanFillMonthly(), $back, 'Hanya penyemak atau pentadbir boleh mengemas kini data statistik.');
    if (opkMonthLocked($ym, $section)) {
        setFlash('error', 'Data ' . opkMonthLabelFull($ym) . ' telah disahkan dan dikunci.');
        redirect($back, 303);
    }

    $b0 = opkMonthStart($ym);
    $prevYm = date('Y-m', strtotime($b0 . ' -1 month'));
    $rows = opkStatistics($ym, $table);
    $previous = [];
    foreach (opkStatistics($prevYm, $table) as $x) {
        $previous[$x['kumpulan'] . '|' . $x['item']] = $x;
    }
    $hasSecond = $lbl[1] !== null;

    // Salin struktur baris daripada bulan lepas (nilai dikosongkan)
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['salin'])) {
        if (!$rows && $previous) {
            opkStatCopyStructure($b0, $table, $previous);
            audit('CREATED', 'opk_bln_statistik', (int) str_replace('-', '', $ym), null, ['bahagian' => $table, 'salin_daripada' => $prevYm, 'baris' => count($previous)]);
            setFlash('success', count($previous) . ' baris disalin daripada ' . opkMonthLabelFull($prevYm) . '. Sila isi nilai bulan ini.');
        }
        redirect($self, 303);
    }

    $errors = [];
    $input = null;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $input = (array) ($_POST['r'] ?? []);
        $existing = array_column($rows, null, 'statistik_id');
        $ops = [];
        $unique = [];
        foreach ($input as $i => $x) {
            $x = (array) $x;
            $id = toInt($x['id'] ?? 0);
            if ($id && !isset($existing[$id])) {
                continue;
            }
            $item = trim((string) ($x['item'] ?? ''));
            $group = trim((string) ($x['kumpulan'] ?? '')) ?: null;
            $values = [];
            foreach (['nilai1', 'kumulatif1', 'nilai2', 'kumulatif2'] as $k) {
                $t = trim((string) ($x[$k] ?? ''));
                $values[$k] = $t === '' ? null : opkNumber($t);
                if ($t !== '' && ($values[$k] === null || $values[$k] < 0)) {
                    $errors[$i][$k] = 'Nombor tidak sah';
                }
            }
            $empty = $item === '' && !array_filter($values, fn ($v) => $v !== null);
            if (!$id && $empty) {
                continue;
            }
            if (!empty($x['padam'])) {
                $ops[] = ['padam', $id];
                continue;
            }
            if ($item === '') {
                $errors[$i]['item'] = 'Perkara wajib diisi';
            }
            $key = mb_strtolower($group . '|' . $item);
            if ($item !== '' && isset($unique[$key])) {
                $errors[$i]['item'] = 'Perkara berulang dalam kumpulan yang sama';
            }
            $unique[$key] = true;
            // Kumulatif automatik
            $p = $previous[$group . '|' . $item] ?? null;
            foreach ([1, 2] as $n) {
                if ($values["kumulatif$n"] === null && $values["nilai$n"] !== null) {
                    if (substr($ym, 5) === '01') {
                        $values["kumulatif$n"] = $values["nilai$n"];
                    } elseif ($p && $p["kumulatif$n"] !== null) {
                        $values["kumulatif$n"] = (float) $p["kumulatif$n"] + $values["nilai$n"];
                    }
                }
                if ($values["kumulatif$n"] !== null && $values["nilai$n"] !== null && $values["kumulatif$n"] < $values["nilai$n"]) {
                    $errors[$i]["kumulatif$n"] = 'Kurang daripada nilai bulan';
                }
            }
            $ops[] = [$id ? 'kemas' : 'baru', $id, $group ? mb_substr($group, 0, 120) : null, $item, $values, toInt($x['susunan'] ?? ($i + 1)), trim((string) ($x['catatan'] ?? '')) ?: null];
        }
        if (!$errors) {
            try {
                opkStatSaveGrid($b0, $table, $ops, $hasSecond);
            } catch (PDOException $e) {
                if ((string) $e->getCode() === '23000') {
                    setFlash('error', 'Perkara berulang dalam kumpulan yang sama. Sila semak semula.');
                    redirect($self, 303);
                }
                throw $e;
            }
            audit('UPDATED', 'opk_bln_statistik', (int) str_replace('-', '', $ym), null, ['bahagian' => $table, 'bulan' => $ym, 'baris' => count($ops)]);
            setFlash('success', $title . ' bagi ' . opkMonthLabelFull($ym) . ' disimpan.');
            redirect($back, 303);
        }
    }

    $display = $input !== null ? array_values(array_map(fn ($x) => (array) $x, $input)) : array_map(fn ($x) => $x + ['id' => $x['statistik_id']], $rows);
    for ($i = 0; $i < 3; $i++) {
        $display[] = ['id' => 0, 'kumpulan' => '', 'item' => '', 'susunan' => count($display) + 1];
    }

    return [
        'table'     => $table,
        'title'     => $title,
        'ref'       => $ref,
        'lbl'       => $lbl,
        'ym'        => $ym,
        'prevYm'    => $prevYm,
        'hasSecond' => $hasSecond,
        'canCopy'   => !$rows && $previous && $input === null,
        'display'   => $display,
        'errors'    => $errors,
        'back'      => $back,
        'self'      => $self,
    ];
}
