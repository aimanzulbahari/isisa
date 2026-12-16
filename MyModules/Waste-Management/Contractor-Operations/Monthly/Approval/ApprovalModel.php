<?php

declare(strict_types=1);

/**
 * Pengesahan Laporan Bulanan JKAKS - akses pangkalan data sahaja.
 */

function opkSaveApproval(string $ym, string $section, string $status, string $note): int
{
    db()->prepare('INSERT INTO opk_bln_pengesahan (bulan, bahagian, status, ulasan, updated_by) VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE status = VALUES(status), ulasan = VALUES(ulasan), updated_by = VALUES(updated_by)')
        ->execute([opkMonthStart($ym), $section, $status, mb_substr($note, 0, 255), currentUserId()]);
    $st = db()->prepare('SELECT pengesahan_id FROM opk_bln_pengesahan WHERE bulan = ? AND bahagian = ?');
    $st->execute([opkMonthStart($ym), $section]);
    return (int) $st->fetchColumn();
}
