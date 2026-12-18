<?php

declare(strict_types=1);

/**
 * Maklumat Kontraktor Lantikan (Laporan Bulanan JKAKS) - akses pangkalan data sahaja.
 */

/** @return array{0:string,1:array} */
function opkMcWhere(string $cat, string $search, bool $noTender): array
{
    $w = ['t.kategori IS NOT NULL'];
    $p = [];
    if ($cat !== '') {
        $w[] = 't.kategori = ?';
        $p[] = $cat;
    }
    if ($search !== '') {
        $w[] = '(t.nama_kontraktor LIKE ? OR t.kod_zon LIKE ? OR t.kod_kontraktor LIKE ? OR t.seksyen_liputan LIKE ? OR t.no_kontrak LIKE ?)';
        array_push($p, ...array_fill(0, 5, '%' . $search . '%'));
    }
    if ($noTender) {
        $w[] = "(t.no_kontrak IS NULL OR t.no_kontrak = '')";
    }
    return [implode(' AND ', $w), $p];
}

function opkMcOrder(): string
{
    $q = db();
    return 'FIELD(t.kategori, ' . implode(', ', array_map(fn ($k) => $q->quote($k), OPK_KATEGORI_KONTRAKTOR)) . '), t.kontraktor_id';
}

function opkMcCount(string $cat, string $search, bool $noTender): int
{
    [$w, $p] = opkMcWhere($cat, $search, $noTender);
    $st = db()->prepare("SELECT COUNT(*) FROM opk_kontraktor t WHERE $w");
    $st->execute($p);
    return (int) $st->fetchColumn();
}

function opkMcRows(string $cat, string $search, bool $noTender, ?int $limit = null, int $offset = 0): array
{
    [$w, $p] = opkMcWhere($cat, $search, $noTender);
    $st = db()->prepare("SELECT t.* FROM opk_kontraktor t WHERE $w ORDER BY " . opkMcOrder()
        . ($limit !== null ? ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset : ''));
    $st->execute($p);
    return $st->fetchAll();
}

function opkMcByCategory(): array
{
    return db()->query("SELECT kategori, COUNT(*) n, SUM(no_kontrak IS NULL OR no_kontrak = '') tanpa FROM opk_kontraktor
        WHERE kategori IS NOT NULL AND ref_status_id = 1 GROUP BY kategori")->fetchAll(PDO::FETCH_UNIQUE);
}

function opkMcFind(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM opk_kontraktor WHERE kontraktor_id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function opkMcCodeTaken(string $code, int $exceptId): bool
{
    $st = db()->prepare('SELECT COUNT(*) FROM opk_kontraktor WHERE kod_kontraktor = ? AND kontraktor_id <> ?');
    $st->execute([$code, $exceptId]);
    return (bool) $st->fetchColumn();
}

function opkMcSave(int $id, array $n): int
{
    $cols = array_keys($n);
    if ($id) {
        $n['updated_by'] = currentUserId();
        db()->prepare('UPDATE opk_kontraktor SET ' . implode(', ', array_map(fn ($c) => "$c = ?", array_keys($n))) . ' WHERE kontraktor_id = ?')
            ->execute([...array_values($n), $id]);
        return $id;
    }
    $n['created_by'] = currentUserId();
    $cols = array_keys($n);
    db()->prepare('INSERT INTO opk_kontraktor (' . implode(', ', $cols) . ", jenis) VALUES (" . implode(', ', array_fill(0, count($cols), '?')) . ", 'Kontraktor')")
        ->execute(array_values($n));
    return (int) db()->lastInsertId();
}

function opkMcToggle(int $id): int
{
    $s = config('app.status');
    db()->prepare('UPDATE opk_kontraktor SET ref_status_id = IF(ref_status_id = ?, ?, ?), updated_by = ? WHERE kontraktor_id = ?')
        ->execute([$s['ACTIVE'], $s['NOT_ACTIVE'], $s['ACTIVE'], currentUserId(), $id]);
    return (int) (opkMcFind($id)['ref_status_id'] ?? 0);
}
