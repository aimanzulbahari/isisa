<?php

declare(strict_types=1);

/**
 * Data Rujukan - akses pangkalan data sahaja.
 * Nama jadual & lajur datang daripada konfigurasi tetap dalam ReferenceController.php (senarai putih),
 * tidak sekali-kali daripada input pengguna.
 */

function opkRefCount(array $T, string $search): int
{
    [$where, $p] = opkRefSearch($T, $search);
    $st = db()->prepare("SELECT COUNT(*) FROM {$T['jadual']} x $where");
    $st->execute($p);
    return (int) $st->fetchColumn();
}

/** @return array{0:string,1:array} */
function opkRefSearch(array $T, string $search): array
{
    if ($search === '') {
        return ['', []];
    }
    $cols = $T['cari'];
    return ['WHERE (' . implode(' OR ', array_map(fn ($c) => "x.$c LIKE ?", $cols)) . ')', array_fill(0, count($cols), '%' . $search . '%')];
}

function opkRefRows(array $T, string $search, int $limit, int $offset): array
{
    [$where, $p] = opkRefSearch($T, $search);
    $st = db()->prepare(str_replace('{where}', $where, $T['senarai']) . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset);
    $st->execute($p);
    return $st->fetchAll();
}

function opkRefFind(array $T, int $id): ?array
{
    $st = db()->prepare("SELECT * FROM {$T['jadual']} WHERE {$T['pk']} = ?");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function opkRefCodeTaken(array $T, string $code, int $exceptId): bool
{
    $st = db()->prepare("SELECT COUNT(*) FROM {$T['jadual']} WHERE {$T['kod']} = ? AND {$T['pk']} <> ?");
    $st->execute([$code, $exceptId]);
    return (bool) $st->fetchColumn();
}

/** Akaun portal peranan USERS yang boleh dipautkan kepada kontraktor */
function opkRefContractorAccounts(): array
{
    $out = [];
    foreach (db()->query("SELECT u.users_id, u.fullname, u.email FROM users u JOIN ref_role r ON r.ref_role_id = u.ref_role_id
        WHERE r.ref_role_code = 'USERS' ORDER BY u.fullname") as $r) {
        $out[(int) $r['users_id']] = $r;
    }
    return $out;
}

/** Akaun USERS sudah dipautkan kepada kontraktor lain? */
function opkRefAccountLinked(int $usersId, int $exceptId): ?string
{
    $st = db()->prepare('SELECT nama_kontraktor FROM opk_kontraktor WHERE users_id = ? AND kontraktor_id <> ? LIMIT 1');
    $st->execute([$usersId, $exceptId]);
    $r = $st->fetchColumn();
    return $r === false ? null : (string) $r;
}

function opkRefInsert(array $T, array $values): int
{
    $values['created_by'] = currentUserId();
    $cols = array_keys($values);
    db()->prepare("INSERT INTO {$T['jadual']} (" . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')
        ->execute(array_values($values));
    return (int) db()->lastInsertId();
}

function opkRefUpdate(array $T, int $id, array $values): void
{
    $values['updated_by'] = currentUserId();
    db()->prepare("UPDATE {$T['jadual']} SET " . implode(', ', array_map(fn ($c) => "$c = ?", array_keys($values))) . " WHERE {$T['pk']} = ?")
        ->execute([...array_values($values), $id]);
}

function opkRefToggle(array $T, int $id): int
{
    $s = config('app.status');
    db()->prepare("UPDATE {$T['jadual']} SET ref_status_id = IF(ref_status_id = ?, ?, ?), updated_by = ? WHERE {$T['pk']} = ?")
        ->execute([$s['ACTIVE'], $s['NOT_ACTIVE'], $s['ACTIVE'], currentUserId(), $id]);
    $st = db()->prepare("SELECT ref_status_id FROM {$T['jadual']} WHERE {$T['pk']} = ?");
    $st->execute([$id]);
    return (int) $st->fetchColumn();
}
