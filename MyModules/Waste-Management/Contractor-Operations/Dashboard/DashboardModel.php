<?php

declare(strict_types=1);

/**
 * Dashboard Operasi - akses pangkalan data sahaja.
 * $ktr = id kontraktor (akaun kontraktor) atau null (semua).
 */

function opkDashStatusCounts(?int $ktr): array
{
    $st = db()->prepare('SELECT status, COUNT(*) FROM opk_laporan' . ($ktr ? ' WHERE kontraktor_id = ?' : '') . ' GROUP BY status');
    $st->execute($ktr ? [$ktr] : []);
    return $st->fetchAll(PDO::FETCH_KEY_PAIR);
}

function opkDashOverdue(?int $ktr): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM opk_laporan WHERE tarikh_dihantar IS NULL AND tarikh_akhir < CURDATE()' . ($ktr ? ' AND kontraktor_id = ?' : ''));
    $st->execute($ktr ? [$ktr] : []);
    return (int) $st->fetchColumn();
}

function opkDashRecent(?int $ktr, int $limit = 6): array
{
    $st = db()->prepare("SELECT l.*, t.nama_kontraktor,
            (SELECT SUM(berat_kutipan_kg) FROM opk_kutipan k WHERE k.laporan_id = l.laporan_id) kutipan
        FROM opk_laporan l JOIN opk_kontraktor t ON t.kontraktor_id = l.kontraktor_id
        WHERE l.status <> 'Draf'" . ($ktr ? ' AND l.kontraktor_id = ?' : '') . '
        ORDER BY COALESCE(l.tarikh_dihantar, l.created_at) DESC LIMIT ' . (int) $limit);
    $st->execute($ktr ? [$ktr] : []);
    return $st->fetchAll();
}

function opkDashYears(?int $ktr): array
{
    $st = db()->prepare('SELECT DISTINCT YEAR(tempoh_tamat) FROM opk_laporan' . ($ktr ? ' WHERE kontraktor_id = ?' : '') . ' ORDER BY 1 DESC');
    $st->execute($ktr ? [$ktr] : []);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/** Laporan yang menunggu tindakan (syarat SQL tetap daripada controller) */
function opkDashTasks(string $condition, ?int $ktr): array
{
    $st = db()->prepare("SELECT l.laporan_id, l.no_rujukan, l.jenis_laporan, l.status, l.tempoh_mula, l.tempoh_tamat, l.tarikh_akhir, l.tarikh_dihantar, t.nama_kontraktor
        FROM opk_laporan l JOIN opk_kontraktor t ON t.kontraktor_id = l.kontraktor_id
        WHERE $condition" . ($ktr ? ' AND l.kontraktor_id = ?' : '') . ' ORDER BY l.tarikh_akhir, l.laporan_id');
    $st->execute($ktr ? [$ktr] : []);
    return $st->fetchAll();
}
