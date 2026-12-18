<?php

declare(strict_types=1);

/**
 * Prestasi Kontraktor (Laporan Bulanan JKAKS) - akses pangkalan data sahaja.
 */

/** Kontraktor lantikan aktif untuk dropdown */
function opkPerfContractors(): array
{
    return db()->query('SELECT kontraktor_id, kod_zon, kod_kontraktor, nama_kontraktor, kategori FROM opk_kontraktor
        WHERE kategori IS NOT NULL AND ref_status_id = 1 ORDER BY nama_kontraktor')->fetchAll(PDO::FETCH_UNIQUE);
}

function opkPerfRows(string $monthStart): array
{
    $q = db();
    $order = 'FIELD(jenis_tindakan, ' . implode(', ', array_map(fn ($k) => $q->quote($k), OPK_JENIS_TINDAKAN_PRESTASI)) . '), prestasi_id';
    $st = $q->prepare("SELECT * FROM opk_bln_prestasi WHERE bulan = ? ORDER BY $order");
    $st->execute([$monthStart]);
    return $st->fetchAll();
}

function opkPerfFind(int $id, string $monthStart): ?array
{
    $st = db()->prepare('SELECT * FROM opk_bln_prestasi WHERE prestasi_id = ? AND bulan = ?');
    $st->execute([$id, $monthStart]);
    return $st->fetch() ?: null;
}

function opkPerfSave(int $id, string $monthStart, array $n): int
{
    $cols = array_keys($n);
    if ($id) {
        db()->prepare('UPDATE opk_bln_prestasi SET ' . implode(', ', array_map(fn ($c) => "$c = ?", $cols)) . ' WHERE prestasi_id = ? AND bulan = ?')
            ->execute([...array_values($n), $id, $monthStart]);
        return $id;
    }
    db()->prepare('INSERT INTO opk_bln_prestasi (bulan, ' . implode(', ', $cols) . ', created_by) VALUES (?, ' . implode(', ', array_fill(0, count($cols), '?')) . ', ?)')
        ->execute([$monthStart, ...array_values($n), currentUserId()]);
    return (int) db()->lastInsertId();
}

function opkPerfDelete(int $id, string $monthStart): void
{
    db()->prepare('DELETE FROM opk_bln_prestasi WHERE prestasi_id = ? AND bulan = ?')->execute([$id, $monthStart]);
}
