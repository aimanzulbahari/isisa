<?php

declare(strict_types=1);

/**
 * Butiran Laporan Operasi - akses pangkalan data sahaja.
 */

function opkReportDetail(int $id): ?array
{
    $st = db()->prepare('SELECT l.*, t.nama_kontraktor, t.kod_kontraktor, t.no_kontrak, t.tarikh_mula AS kontrak_mula, t.tarikh_tamat AS kontrak_tamat,
            us.fullname AS nama_penyemak, ua.fullname AS nama_pengesah, uc.fullname AS nama_pencipta
        FROM opk_laporan l JOIN opk_kontraktor t ON t.kontraktor_id = l.kontraktor_id
        LEFT JOIN users us ON us.users_id = l.disemak_oleh
        LEFT JOIN users ua ON ua.users_id = l.disahkan_oleh
        LEFT JOIN users uc ON uc.users_id = l.created_by
        WHERE l.laporan_id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function opkReportTripDetail(int $id): array
{
    $st = db()->prepare('SELECT k.*, v.no_plat, v.kapasiti_kg, v.kontraktor_id AS ken_ktr, la.kod_laluan, la.kontraktor_id AS lal_ktr,
            s.nama_kawasan, f.nama_fasiliti
        FROM opk_kutipan k JOIN opk_kenderaan v ON v.kenderaan_id = k.kenderaan_id
        LEFT JOIN opk_laluan la ON la.laluan_id = k.laluan_id
        LEFT JOIN opk_seksyen s ON s.seksyen_id = k.seksyen_id
        LEFT JOIN opk_fasiliti f ON f.fasiliti_id = k.fasiliti_id
        WHERE k.laporan_id = ? ORDER BY k.tarikh, k.masa_mula, k.kutipan_id');
    $st->execute([$id]);
    return $st->fetchAll();
}

function opkReportDocs(int $id): array
{
    $st = db()->prepare('SELECT * FROM opk_dokumen WHERE laporan_id = ? ORDER BY jenis, dokumen_id');
    $st->execute([$id]);
    return $st->fetchAll();
}

/** Jejak audit laporan (jadual audits portal) */
function opkReportAuditTrail(int $id): array
{
    $st = db()->prepare("SELECT a.event, a.new_values, a.created_at, u.fullname
        FROM audits a LEFT JOIN users u ON u.users_id = a.user_id
        WHERE a.auditable_type = 'opk_laporan' AND a.auditable_id = ? ORDER BY a.created_at, a.audit_id");
    $st->execute([$id]);
    return $st->fetchAll();
}

function opkCountTrips(int $id): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM opk_kutipan WHERE laporan_id = ?');
    $st->execute([$id]);
    return (int) $st->fetchColumn();
}

/** Kemas kini status laporan (aliran kerja). $set = lajur => nilai; nilai NOW() ditulis sebagai SQL. */
function opkUpdateReportStatus(int $id, array $set): void
{
    $cols = [];
    $vals = [];
    foreach ($set as $col => $val) {
        if ($val === 'NOW()') {
            $cols[] = "$col = NOW()";
        } elseif ($val === 'COALESCE_NOW') {
            $cols[] = "$col = COALESCE($col, NOW())";
        } else {
            $cols[] = "$col = ?";
            $vals[] = $val;
        }
    }
    $vals[] = $id;
    db()->prepare('UPDATE opk_laporan SET ' . implode(', ', $cols) . ' WHERE laporan_id = ?')->execute($vals);
}

/** Padam draf (trip & dokumen dipadam oleh CASCADE). Pulangkan senarai fail untuk dipadam. */
function opkDeleteReport(int $id): array
{
    $st = db()->prepare('SELECT nama_simpan FROM opk_dokumen WHERE laporan_id = ?');
    $st->execute([$id]);
    $files = $st->fetchAll(PDO::FETCH_COLUMN);
    db()->prepare('DELETE FROM opk_laporan WHERE laporan_id = ?')->execute([$id]);
    return $files;
}
