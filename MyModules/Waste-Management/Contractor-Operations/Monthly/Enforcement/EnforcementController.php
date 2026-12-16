<?php

declare(strict_types=1);

/**
 * URS Tindakan Penguatkuasaan dan Operasi:
 *  1. Jenis operasi (bersepadu, task force komersial, OTS, intipan) + lampiran dokumen
 *  2. Tindakan notis mengikut Akta & UUK (graf)                      [Lampiran 5.2.5, ms 23]
 *  3. Penguatkuasaan & pemantauan rumah kosong dan lot kosong         [ms 36]
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkMonthlyViews.php';
require_once __DIR__ . '/EnforcementModel.php';

const OPK_ENF_TABS = ['operasi' => 'Operasi Penguatkuasaan', 'notis' => 'Notis dan Kompaun', 'kosong' => 'Rumah Kosong dan Lot Kosong'];

function handleOpkMonthlyEnforcement(): array
{
    $ym = opkSelectedMonth();
    $b0 = opkMonthStart($ym);
    $b1 = opkMonthEnd($ym);
    $locked = opkMonthLocked($ym, 'penguatkuasaan');
    $canEdit = opkCanFillMonthly() && !$locked;
    $tab = array_key_exists($_GET['tab'] ?? '', OPK_ENF_TABS) ? $_GET['tab'] : 'operasi';
    $edit = toInt($_GET['edit'] ?? 0);
    $url = fn (array $p = []) => routeUrl('waste-contractor-monthly-enforcement', ['tab' => $tab] + $p);

    $errors = [];
    $row = [];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        opkRequire($canEdit, $url(), $locked ? 'Data penguatkuasaan bulan ini telah disahkan dan dikunci.' : 'Hanya penyemak atau pentadbir boleh merekod tindakan penguatkuasaan.');
        $id = toInt($_POST['id'] ?? 0);
        $v = fn (string $k) => trim((string) ($_POST[$k] ?? ''));
        $monthLabel = opkMonthLabelFull($ym);

        if ($tab === 'operasi') {
            if (isset($_POST['padam_lampiran'])) {
                $att = opkEnfFindAttachment(toInt($_POST['padam_lampiran']));
                if ($att && $att['tarikh'] >= $b0 && $att['tarikh'] <= $b1) {
                    opkEnfDeleteAttachment((int) $att['lampiran_id']);
                    opkDeleteStoredFile((string) $att['nama_simpan']);
                    audit('DELETED', 'opk_bln_lampiran', (int) $att['lampiran_id'], ['nama_asal' => $att['nama_asal']], null);
                    setFlash('success', 'Lampiran ' . $att['nama_asal'] . ' dipadam.');
                }
                redirect($url(['edit' => $id]) . '#borang', 303);
            }
            if (isset($_POST['padam']) && $id) {
                $old = opkEnfFindOperation($id, $b0, $b1);
                if ($old) {
                    foreach (opkEnfDeleteOperation($id) as $file) {
                        opkDeleteStoredFile((string) $file);
                    }
                    audit('DELETED', 'opk_bln_operasi', $id, $old, null);
                    setFlash('success', 'Rekod operasi dipadam.');
                }
                redirect($url(), 303);
            }
            $n = ['tarikh' => $v('tarikh'), 'jenis_operasi' => $v('jenis_operasi'), 'lokasi' => mb_substr($v('lokasi'), 0, 255), 'seksyen' => mb_substr($v('seksyen'), 0, 40) ?: null,
                  'bil_notis' => opkNumber($v('bil_notis')) ?? 0, 'bil_kompaun' => opkNumber($v('bil_kompaun')) ?? 0, 'catatan' => mb_substr($v('catatan'), 0, 255) ?: null];
            if (!opkValidDate($n['tarikh'])) {
                $errors['tarikh'] = 'Tarikh tidak sah.';
            } elseif ($n['tarikh'] < $b0 || $n['tarikh'] > $b1) {
                $errors['tarikh'] = 'Tarikh mesti dalam bulan ' . $monthLabel . '.';
            }
            if (!in_array($n['jenis_operasi'], OPK_JENIS_OPERASI, true)) {
                $errors['jenis_operasi'] = 'Pilih jenis operasi.';
            }
            if ($n['lokasi'] === '') {
                $errors['lokasi'] = 'Lokasi wajib diisi.';
            }
            foreach (['bil_notis', 'bil_kompaun'] as $k) {
                if ($n[$k] < 0 || floor($n[$k]) != $n[$k]) {
                    $errors[$k] = 'Mesti nombor bulat 0 atau lebih.';
                }
            }
            if ($id && !$errors && !opkEnfFindOperation($id, $b0, $b1)) {
                $errors['tarikh'] = 'Rekod operasi tidak dijumpai dalam bulan ini.';
            }
            if (!$errors) {
                $n['bil_notis'] = (int) $n['bil_notis'];
                $n['bil_kompaun'] = (int) $n['bil_kompaun'];
                $old = $id ? opkEnfFindOperation($id, $b0, $b1) : null;
                $saved = opkEnfSaveOperation($id, $n);
                audit($id ? 'UPDATED' : 'CREATED', 'opk_bln_operasi', $saved, $old ? array_intersect_key($old, $n) : null, $n);
                [$files, $failed] = opkStoreUploads('lampiran');
                foreach ($files as $f) {
                    opkEnfAddAttachment($saved, $f);
                }
                setFlash('success', 'Rekod operasi disimpan' . ($files ? ' bersama ' . count($files) . ' lampiran' : '') . '.');
                if ($failed) {
                    setFlash('warning', 'Sebahagian lampiran tidak disimpan: ' . implode(' ', $failed));
                }
                redirect($url(), 303);
            }
        }

        if ($tab === 'kosong') {
            if (isset($_POST['padam']) && $id) {
                $old = opkEnfFindPremise($id, $b0, $b1);
                if ($old) {
                    opkEnfDeletePremise($id);
                    audit('DELETED', 'opk_bln_notis_premis', $id, $old, null);
                    setFlash('success', 'Rekod dipadam.');
                }
                redirect($url(), 303);
            }
            $n = ['tarikh' => $v('tarikh'), 'lokasi' => mb_substr($v('lokasi'), 0, 255), 'seksyen' => mb_substr($v('seksyen'), 0, 40) ?: null, 'jenis_premis' => $v('jenis_premis'),
                  'akta' => mb_substr($v('akta'), 0, 100), 'kesalahan' => mb_substr($v('kesalahan'), 0, 255) ?: null, 'tindakan' => $v('tindakan'),
                  'no_rujukan' => mb_substr($v('no_rujukan'), 0, 40) ?: null, 'catatan' => mb_substr($v('catatan'), 0, 255) ?: null];
            if (!opkValidDate($n['tarikh'])) {
                $errors['tarikh'] = 'Tarikh tidak sah.';
            } elseif ($n['tarikh'] < $b0 || $n['tarikh'] > $b1) {
                $errors['tarikh'] = 'Tarikh mesti dalam bulan ' . $monthLabel . '.';
            }
            if ($n['lokasi'] === '') {
                $errors['lokasi'] = 'Lokasi wajib diisi.';
            }
            if (!in_array($n['jenis_premis'], ['Rumah Kosong', 'Lot Kosong'], true)) {
                $errors['jenis_premis'] = 'Pilih jenis premis.';
            }
            if (!in_array($n['tindakan'], ['Notis', 'Notis Amaran', 'Kompaun'], true)) {
                $errors['tindakan'] = 'Pilih tindakan.';
            }
            if ($n['akta'] === '') {
                $errors['akta'] = 'Peruntukan akta wajib diisi.';
            }
            if (!$errors && $n['no_rujukan'] && opkEnfNoticeTaken($n['no_rujukan'], $id)) {
                $errors['no_rujukan'] = 'No. notis / kompaun ini sudah direkodkan.';
            }
            if ($id && !$errors && !opkEnfFindPremise($id, $b0, $b1)) {
                $errors['tarikh'] = 'Rekod tidak dijumpai dalam bulan ini.';
            }
            if (!$errors) {
                $old = $id ? opkEnfFindPremise($id, $b0, $b1) : null;
                $saved = opkEnfSavePremise($id, $n);
                audit($id ? 'UPDATED' : 'CREATED', 'opk_bln_notis_premis', $saved, $old ? array_intersect_key($old, $n) : null, $n);
                setFlash('success', 'Rekod ' . $n['tindakan'] . ' ' . $n['jenis_premis'] . ' disimpan.');
                redirect($url(), 303);
            }
        }
        $edit = $id;
        $row = array_map(fn ($x) => is_scalar($x) ? (string) $x : '', $_POST);
    }

    $view = ['ym' => $ym, 'b0' => $b0, 'b1' => $b1, 'locked' => $locked, 'canEdit' => $canEdit, 'tab' => $tab, 'edit' => $edit,
             'row' => $row, 'errors' => $errors, 'url' => $url];

    if ($tab === 'operasi') {
        $ops = opkEnfOperations($b0, $b1);
        $byType = [];
        foreach ($ops as $x) {
            $byType[$x['jenis_operasi']]['n'] = ($byType[$x['jenis_operasi']]['n'] ?? 0) + 1;
            $byType[$x['jenis_operasi']]['k'] = ($byType[$x['jenis_operasi']]['k'] ?? 0) + (int) $x['bil_kompaun'];
        }
        if ($edit && !$row) {
            foreach ($ops as $x) {
                if ((int) $x['operasi_id'] === $edit) {
                    $view['row'] = $x;
                }
            }
        }
        $view += ['ops' => $ops, 'attachments' => opkEnfAttachments(array_column($ops, 'operasi_id')), 'byType' => $byType];
    } elseif ($tab === 'notis') {
        $act = opkStatistics($ym, 'notis_akta');
        $types = opkStatistics($ym, 'notis_jenis');
        $short = fn (string $s) => preg_replace(['/Undang-Undang Kecil|UUK/', '/\s*\(MBSA\)\s*2007/', '/Pemungutan, Pembuangan dan Pelupusan Sampah Sarap/', '/Pelesenan Tred, Perniagaan dan Perindustrian/'],
            ['UUK', ' 2007', 'Sampah Sarap', 'Pelesenan'], $s);
        $typesUsed = array_values(array_filter($types, fn ($x) => (float) $x['nilai1'] + (float) $x['nilai2'] > 0));
        $view += ['act' => $act, 'unit' => opkStatistics($ym, 'notis_unit'), 'types' => $types, 'chart' => [
            'aktaLabels' => array_map(fn ($x) => $short((string) $x['item']), $act),
            'aktaNotis' => array_map(fn ($x) => (float) $x['nilai1'], $act), 'aktaKompaun' => array_map(fn ($x) => (float) $x['nilai2'], $act),
            'jenisLabels' => array_column($typesUsed, 'item'),
            'jenisNotis' => array_map(fn ($x) => (float) $x['nilai1'], $typesUsed), 'jenisKompaun' => array_map(fn ($x) => (float) $x['nilai2'], $typesUsed),
        ]];
    } else {
        $premises = opkEnfPremises($b0, $b1);
        if ($edit && !$row) {
            foreach ($premises as $x) {
                if ((int) $x['notis_id'] === $edit) {
                    $view['row'] = $x;
                }
            }
        }
        $matrix = [];
        $weeks = [];
        foreach ($premises as $x) {
            $matrix[$x['jenis_premis']][$x['tindakan']] = ($matrix[$x['jenis_premis']][$x['tindakan']] ?? 0) + 1;
            $w = 'Minggu ' . min(5, (int) ceil((int) date('j', strtotime($x['tarikh'])) / 7));
            $k = $x['tindakan'] === 'Kompaun' ? 'K' : 'N';
            $weeks[$w][$k] = ($weeks[$w][$k] ?? 0) + 1;
        }
        ksort($weeks);
        $unitRow = null;
        foreach (opkStatistics($ym, 'notis_unit') as $s) {
            if (str_contains((string) $s['item'], 'Rumah Kosong')) {
                $unitRow = $s;
            }
        }
        $view += ['kosongAct' => opkStatistics($ym, 'kosong_tindakan'), 'kosongClean' => opkStatistics($ym, 'kosong_pembersihan'),
            'premises' => $premises, 'matrix' => $matrix, 'unitRow' => $unitRow, 'chart' => [
            'labels' => array_keys($weeks), 'notis' => array_map(fn ($m) => $m['N'] ?? 0, array_values($weeks)), 'kompaun' => array_map(fn ($m) => $m['K'] ?? 0, array_values($weeks)),
        ]];
    }
    return $view;
}

/** Papar lampiran operasi secara selamat (route waste-contractor-monthly-attachment) */
function opkServeAttachment(): never
{
    $att = opkEnfFindAttachment(toInt($_GET['id'] ?? 0));
    $path = $att ? opkStoredFilePath((string) $att['nama_simpan']) : null;
    if ($att === null || $path === null) {
        respondError(404, 'Lampiran tidak dijumpai.');
    }
    opkSendFile($path, (string) $att['mime'], (string) $att['nama_asal']);
}
