<?php

declare(strict_types=1);

/**
 * Tindakan Penguatkuasaan & Operasi (Laporan Bulanan JKAKS) - akses pangkalan data sahaja.
 */

function opkEnfOperations(string $from, string $to): array
{
    $q = db();
    $order = 'FIELD(jenis_operasi, ' . implode(', ', array_map(fn ($k) => $q->quote($k), OPK_JENIS_OPERASI)) . '), tarikh, operasi_id';
    $st = $q->prepare("SELECT * FROM opk_bln_operasi WHERE tarikh BETWEEN ? AND ? ORDER BY $order");
    $st->execute([$from, $to]);
    return $st->fetchAll();
}

/** Lampiran mengikut operasi_id */
function opkEnfAttachments(array $operationIds): array
{
    if (!$operationIds) {
        return [];
    }
    $ids = array_map('intval', $operationIds);
    $st = db()->prepare('SELECT * FROM opk_bln_lampiran WHERE operasi_id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') ORDER BY lampiran_id');
    $st->execute($ids);
    $out = [];
    foreach ($st as $l) {
        $out[(int) $l['operasi_id']][] = $l;
    }
    return $out;
}

function opkEnfFindOperation(int $id, string $from, string $to): ?array
{
    $st = db()->prepare('SELECT * FROM opk_bln_operasi WHERE operasi_id = ? AND tarikh BETWEEN ? AND ?');
    $st->execute([$id, $from, $to]);
    return $st->fetch() ?: null;
}

function opkEnfSaveOperation(int $id, array $n): int
{
    $cols = array_keys($n);
    if ($id) {
        db()->prepare('UPDATE opk_bln_operasi SET ' . implode(', ', array_map(fn ($c) => "$c = ?", $cols)) . ' WHERE operasi_id = ?')->execute([...array_values($n), $id]);
        return $id;
    }
    db()->prepare('INSERT INTO opk_bln_operasi (' . implode(', ', $cols) . ', created_by) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ', ?)')
        ->execute([...array_values($n), currentUserId()]);
    return (int) db()->lastInsertId();
}

/** Padam operasi (lampiran dipadam oleh CASCADE). Pulangkan senarai fail untuk dipadam. */
function opkEnfDeleteOperation(int $id): array
{
    $st = db()->prepare('SELECT nama_simpan FROM opk_bln_lampiran WHERE operasi_id = ?');
    $st->execute([$id]);
    $files = $st->fetchAll(PDO::FETCH_COLUMN);
    db()->prepare('DELETE FROM opk_bln_operasi WHERE operasi_id = ?')->execute([$id]);
    return $files;
}

function opkEnfAddAttachment(int $operationId, array $f): void
{
    db()->prepare('INSERT INTO opk_bln_lampiran (operasi_id, nama_asal, nama_simpan, mime, saiz_bait, created_by) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$operationId, $f['nama_asal'], $f['nama_simpan'], $f['mime'], $f['saiz'], currentUserId()]);
}

function opkEnfFindAttachment(int $id): ?array
{
    $st = db()->prepare('SELECT l.*, o.tarikh FROM opk_bln_lampiran l JOIN opk_bln_operasi o ON o.operasi_id = l.operasi_id WHERE l.lampiran_id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function opkEnfDeleteAttachment(int $id): void
{
    db()->prepare('DELETE FROM opk_bln_lampiran WHERE lampiran_id = ?')->execute([$id]);
}

function opkEnfPremises(string $from, string $to): array
{
    $st = db()->prepare('SELECT * FROM opk_bln_notis_premis WHERE tarikh BETWEEN ? AND ? ORDER BY tarikh, notis_id');
    $st->execute([$from, $to]);
    return $st->fetchAll();
}

function opkEnfFindPremise(int $id, string $from, string $to): ?array
{
    $st = db()->prepare('SELECT * FROM opk_bln_notis_premis WHERE notis_id = ? AND tarikh BETWEEN ? AND ?');
    $st->execute([$id, $from, $to]);
    return $st->fetch() ?: null;
}

function opkEnfNoticeTaken(string $ref, int $exceptId): bool
{
    $st = db()->prepare('SELECT COUNT(*) FROM opk_bln_notis_premis WHERE no_rujukan = ? AND notis_id <> ?');
    $st->execute([$ref, $exceptId]);
    return (bool) $st->fetchColumn();
}

function opkEnfSavePremise(int $id, array $n): int
{
    $cols = array_keys($n);
    if ($id) {
        db()->prepare('UPDATE opk_bln_notis_premis SET ' . implode(', ', array_map(fn ($c) => "$c = ?", $cols)) . ' WHERE notis_id = ?')->execute([...array_values($n), $id]);
        return $id;
    }
    db()->prepare('INSERT INTO opk_bln_notis_premis (' . implode(', ', $cols) . ', created_by) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ', ?)')
        ->execute([...array_values($n), currentUserId()]);
    return (int) db()->lastInsertId();
}

function opkEnfDeletePremise(int $id): void
{
    db()->prepare('DELETE FROM opk_bln_notis_premis WHERE notis_id = ?')->execute([$id]);
}
