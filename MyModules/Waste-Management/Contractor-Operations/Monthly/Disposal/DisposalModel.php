<?php

declare(strict_types=1);

/**
 * Laporan Pelupusan (Laporan Bulanan JKAKS) - akses pangkalan data sahaja.
 */

function opkDispContractors(): array
{
    return db()->query('SELECT kontraktor_id, kod_zon, kod_kontraktor, nama_kontraktor, kategori FROM opk_kontraktor
        WHERE kategori IS NOT NULL ORDER BY kategori, nama_kontraktor')->fetchAll(PDO::FETCH_UNIQUE);
}

function opkDispOrder(): string
{
    $q = db();
    return 'FIELD(kategori, ' . implode(', ', array_map(fn ($k) => $q->quote($k), OPK_KATEGORI_KONTRAKTOR)) . '), sub_kategori, susunan';
}

/** Kategori x jenis sisa (semua baris bulan ini) */
function opkDispMatrix(string $monthStart): array
{
    $st = db()->prepare('SELECT kategori, jenis_sisa, COUNT(*) n, SUM(berat_tan) berat, SUM(kumulatif_tan) kum FROM opk_bln_pelupusan WHERE bulan = ? GROUP BY kategori, jenis_sisa');
    $st->execute([$monthStart]);
    return $st->fetchAll();
}

function opkDispRows(string $monthStart, string $cat, string $waste, string $search): array
{
    $w = ['bulan = ?'];
    $p = [$monthStart];
    if ($cat !== '') {
        $w[] = 'kategori = ?';
        $p[] = $cat;
    }
    if ($waste !== '') {
        $w[] = 'jenis_sisa = ?';
        $p[] = $waste;
    }
    if ($search !== '') {
        $w[] = '(nama_kontraktor LIKE ? OR kod_zon LIKE ? OR kawasan LIKE ?)';
        array_push($p, '%' . $search . '%', '%' . $search . '%', '%' . $search . '%');
    }
    $st = db()->prepare('SELECT * FROM opk_bln_pelupusan WHERE ' . implode(' AND ', $w) . ' ORDER BY ' . opkDispOrder());
    $st->execute($p);
    return $st->fetchAll();
}

function opkDispFind(int $id, string $monthStart): ?array
{
    $st = db()->prepare('SELECT * FROM opk_bln_pelupusan WHERE pelupusan_id = ? AND bulan = ?');
    $st->execute([$id, $monthStart]);
    return $st->fetch() ?: null;
}

function opkDispPanelRoro(string $monthStart): float
{
    $st = db()->prepare("SELECT COALESCE(SUM(berat_tan), 0) FROM opk_bln_pelupusan WHERE sub_kategori = 'Panel RORO' AND bulan = ?");
    $st->execute([$monthStart]);
    return (float) $st->fetchColumn();
}

function opkDispSave(int $id, string $monthStart, array $n): int
{
    $cols = array_keys($n);
    if ($id) {
        db()->prepare('UPDATE opk_bln_pelupusan SET ' . implode(', ', array_map(fn ($c) => "$c = ?", $cols)) . ' WHERE pelupusan_id = ? AND bulan = ?')
            ->execute([...array_values($n), $id, $monthStart]);
        return $id;
    }
    $st = db()->prepare('SELECT COALESCE(MAX(susunan), 0) + 1 FROM opk_bln_pelupusan WHERE bulan = ?');
    $st->execute([$monthStart]);
    $order = (int) $st->fetchColumn();
    db()->prepare('INSERT INTO opk_bln_pelupusan (bulan, susunan, ' . implode(', ', $cols) . ') VALUES (?, ?, ' . implode(', ', array_fill(0, count($cols), '?')) . ')')
        ->execute([$monthStart, $order, ...array_values($n)]);
    return (int) db()->lastInsertId();
}

function opkDispDelete(int $id, string $monthStart): void
{
    db()->prepare('DELETE FROM opk_bln_pelupusan WHERE pelupusan_id = ? AND bulan = ?')->execute([$id, $monthStart]);
}
