<?php

declare(strict_types=1);

/**
 * Papar dokumen bukti laporan secara selamat (storage/ disekat daripada akses terus).
 * Akaun kontraktor hanya boleh membuka dokumen laporan kontraktornya.
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkHelpers.php';

function opkServeDocument(): never
{
    $st = db()->prepare('SELECT d.*, l.kontraktor_id FROM opk_dokumen d JOIN opk_laporan l ON l.laporan_id = d.laporan_id WHERE d.dokumen_id = ?');
    $st->execute([toInt($_GET['id'] ?? 0)]);
    $d = $st->fetch();
    if (!$d || !opkCanViewReport($d)) {
        respondError(404, 'Dokumen tidak dijumpai.');
    }
    $path = opkStoredFilePath((string) $d['nama_simpan']);
    if ($path === null) {
        respondError(404, 'Fail dokumen tidak dijumpai di pelayan.');
    }
    opkSendFile($path, (string) $d['mime'], (string) $d['nama_asal']);
}
