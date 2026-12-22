<?php

declare(strict_types=1);

/**
 * Borang Statistik Bulanan - akses pangkalan data sahaja.
 */

/** Salin struktur baris (kumpulan, perkara, susunan) daripada bulan lepas */
function opkStatCopyStructure(string $monthStart, string $table, array $previous): void
{
    $ins = db()->prepare('INSERT INTO opk_bln_statistik (bulan, bahagian, kumpulan, item, susunan) VALUES (?, ?, ?, ?, ?)');
    foreach ($previous as $x) {
        $ins->execute([$monthStart, $table, $x['kumpulan'], $x['item'], $x['susunan']]);
    }
}

/**
 * Simpan perubahan grid dalam satu transaksi.
 * $ops: ['padam', id] | ['kemas'|'baru', id, kumpulan, item, nilai[], susunan, catatan]
 */
function opkStatSaveGrid(string $monthStart, string $table, array $ops, bool $hasSecond): void
{
    $db = db();
    $db->beginTransaction();
    try {
        $up = $db->prepare('UPDATE opk_bln_statistik SET kumpulan = ?, item = ?, nilai1 = ?, kumulatif1 = ?, nilai2 = ?, kumulatif2 = ?, susunan = ?, catatan = ?
            WHERE statistik_id = ? AND bulan = ? AND bahagian = ?');
        $ins = $db->prepare('INSERT INTO opk_bln_statistik (kumpulan, item, nilai1, kumulatif1, nilai2, kumulatif2, susunan, catatan, bulan, bahagian)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $del = $db->prepare('DELETE FROM opk_bln_statistik WHERE statistik_id = ? AND bulan = ? AND bahagian = ?');
        foreach ($ops as $s) {
            if ($s[0] === 'padam') {
                $del->execute([$s[1], $monthStart, $table]);
            }
        }
        foreach ($ops as $s) {
            if ($s[0] === 'padam') {
                continue;
            }
            [$kind, $id, $group, $item, $n, $order, $note] = $s;
            $p = [$group, mb_substr($item, 0, 200), $n['nilai1'], $n['kumulatif1'], $hasSecond ? $n['nilai2'] : null, $hasSecond ? $n['kumulatif2'] : null,
                $order, $note ? mb_substr($note, 0, 255) : null];
            $kind === 'kemas' ? $up->execute([...$p, $id, $monthStart, $table]) : $ins->execute([...$p, $monthStart, $table]);
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}
