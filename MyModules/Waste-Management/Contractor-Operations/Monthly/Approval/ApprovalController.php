<?php

declare(strict_types=1);

/**
 * Aliran pengesahan data Laporan Bulanan JKAKS (route POST waste-contractor-monthly-approval):
 *   Draf -> Menunggu Pengesahan (REVIEWER / pentadbir) -> Disahkan / Perlu Pembetulan (APPROVER / pentadbir)
 *   Disahkan -> Draf ("Buka semula", APPROVER / pentadbir)
 * Data bahagian yang disahkan dikunci daripada suntingan.
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkMonthlyHelpers.php';
require_once __DIR__ . '/ApprovalModel.php';

function opkMonthlyApproval(): never
{
    $ym = (string) ($_POST['bulan'] ?? '');
    $section = (string) ($_POST['bahagian'] ?? '');
    $action = (string) ($_POST['tindakan'] ?? '');
    $note = trim((string) ($_POST['ulasan'] ?? ''));
    $back = opkSafeMonthlyBack((string) ($_POST['balik'] ?? ''));

    if (!opkValidMonth($ym) || !isset(OPK_BAHAGIAN_BULANAN[$section])) {
        setFlash('error', 'Permintaan tidak sah.');
        redirect(routeUrl('waste-contractor-monthly'), 303);
    }

    $current = opkApprovalStatus($ym, $section)['status'];
    $new = null;
    switch ($action) {
        case 'hantar':
            opkRequire(opkCanFillMonthly(), $back);
            if (in_array($current, ['Draf', 'Perlu Pembetulan'], true)) {
                $new = 'Menunggu Pengesahan';
            }
            $note = $note ?: 'Dihantar untuk pengesahan';
            break;
        case 'sahkan':
            opkRequire(opkCanApproveMonthly(), $back);
            if ($current === 'Menunggu Pengesahan') {
                $new = 'Disahkan';
            }
            $note = $note ?: 'Disahkan oleh ' . (currentUser()['fullname'] ?? 'pegawai');
            break;
        case 'pulang':
            opkRequire(opkCanApproveMonthly(), $back);
            if ($note === '') {
                setFlash('error', 'Sila nyatakan ulasan apabila memulangkan data untuk pembetulan.');
                redirect($back, 303);
            }
            if ($current === 'Menunggu Pengesahan') {
                $new = 'Perlu Pembetulan';
            }
            break;
        case 'buka':
            opkRequire(opkCanApproveMonthly(), $back);
            if ($current === 'Disahkan') {
                $new = 'Draf';
            }
            $note = $note ?: 'Dibuka semula untuk suntingan';
            break;
    }
    if ($new === null) {
        setFlash('error', 'Tindakan tidak sah bagi status semasa (' . $current . ').');
        redirect($back, 303);
    }

    $id = opkSaveApproval($ym, $section, $new, $note);
    audit('STATUS_CHANGED', 'opk_bln_pengesahan', $id, ['status' => $current], ['bulan' => $ym, 'bahagian' => $section, 'status' => $new, 'ulasan' => $note]);
    setFlash('success', OPK_BAHAGIAN_BULANAN[$section][0] . ' ' . opkMonthLabelFull($ym) . ': status kini ' . $new . '.');
    redirect($back, 303);
}

/** Hanya benarkan pautan balik ke halaman Laporan Bulanan dalam portal ini. */
function opkSafeMonthlyBack(string $back): string
{
    $default = routeUrl('waste-contractor-monthly');
    $path = (string) parse_url($back, PHP_URL_PATH);
    $query = (string) parse_url($back, PHP_URL_QUERY);
    $base = rtrim((string) parse_url(routeUrl('waste-contractor-monthly'), PHP_URL_PATH), '/');
    if ($back === '' || parse_url($back, PHP_URL_HOST) !== null || str_contains($back, '//') || str_contains($path, '..')
        || stripos($path, $base) !== 0) {
        return $default;
    }
    return $path . ($query !== '' ? '?' . $query : '');
}
