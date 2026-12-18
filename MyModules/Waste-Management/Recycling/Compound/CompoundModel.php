<?php
declare(strict_types=1);

/**
 * KsCompoundModel: query kompaun Kitar Semula. Pengusaha hanya melihat kompaun syarikatnya.
 */

require_once dirname(__DIR__) . '/KsData.php';

final class KsCompoundModel
{
    public const TABLE = 'ks_kompaun';

    /** @return array{0:string,1:array} */
    private static function where(array $q): array
    {
        [$own, $p] = ksOwnSql('k');
        $w = [$own];
        if ($q['cari'] !== '') {
            $w[] = '(k.no_kompaun LIKE :c1 OR k.nama_pesalah LIKE :c2 OR k.lokasi LIKE :c3 OR k.no_resit LIKE :c4)';
            $p['c1'] = $p['c2'] = $p['c3'] = $p['c4'] = '%' . $q['cari'] . '%';
        }
        if ($q['dari'] !== '')      { $w[] = 'k.tarikh_kesalahan >= :dari';   $p['dari'] = $q['dari']; }
        if ($q['hingga'] !== '')    { $w[] = 'k.tarikh_kesalahan <= :hingga'; $p['hingga'] = $q['hingga']; }
        if ($q['kesalahan'] !== '') { $w[] = 'k.kesalahan = :kes';            $p['kes'] = $q['kesalahan']; }
        if ($q['pengusaha_id'])     { $w[] = 'k.pengusaha_id = :pengusaha';   $p['pengusaha'] = $q['pengusaha_id']; }
        if ($q['status'] === 'Tertunggak') {
            $w[] = "k.status = 'Belum dibayar' AND k.tarikh_akhir_bayar < CURDATE()";
        } elseif ($q['status'] !== '') {
            $w[] = 'k.status = :status';
            $p['status'] = $q['status'];
        }

        return [implode(' AND ', $w), $p];
    }

    public static function totals(array $q): array
    {
        [$where, $p] = self::where($q);
        $st = db()->prepare("SELECT COUNT(*) n,
                COALESCE(SUM(CASE WHEN k.status <> 'Dibatalkan' THEN k.amaun_rm END), 0) dikenakan,
                COALESCE(SUM(CASE WHEN k.status = 'Dibayar' THEN COALESCE(k.amaun_dibayar, k.amaun_rm) END), 0) dikutip,
                COALESCE(SUM(CASE WHEN k.status = 'Belum dibayar' THEN k.amaun_rm END), 0) belum,
                COALESCE(SUM(k.status = 'Belum dibayar' AND k.tarikh_akhir_bayar < CURDATE()), 0) tertunggak
            FROM ks_kompaun k WHERE {$where}");
        $st->execute($p);

        return $st->fetch();
    }

    /** @return array<int,array<string,mixed>> kompaun ikut kesalahan */
    public static function byOffence(array $q): array
    {
        [$where, $p] = self::where($q);
        $st = db()->prepare("SELECT k.kesalahan, COUNT(*) n, COALESCE(SUM(k.amaun_rm), 0) rm, SUM(k.status = 'Dibayar') n_bayar
            FROM ks_kompaun k WHERE {$where} AND k.status <> 'Dibatalkan' GROUP BY k.kesalahan ORDER BY n DESC");
        $st->execute($p);

        return $st->fetchAll();
    }

    public static function search(array $q, int $limit, int $offset): array
    {
        [$where, $p] = self::where($q);
        $st = db()->prepare("SELECT k.* FROM ks_kompaun k WHERE {$where} ORDER BY k.tarikh_kesalahan DESC, k.kompaun_id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset);
        $st->execute($p);

        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        [$own, $p] = ksOwnSql('k');
        $st = db()->prepare("SELECT k.*, g.nama_pengusaha, s.nama_kawasan, s.zon_pentadbiran, u.fullname AS dikeluarkan_nama
            FROM ks_kompaun k LEFT JOIN ks_pengusaha g ON g.pengusaha_id = k.pengusaha_id
            LEFT JOIN ks_seksyen s ON s.seksyen_id = k.seksyen_id LEFT JOIN users u ON u.users_id = k.dikeluarkan_oleh
            WHERE k.kompaun_id = :id AND {$own}");
        $st->execute(['id' => $id] + $p);
        $r = $st->fetch();

        return $r ?: null;
    }

    public static function numberUsed(string $no, int $exceptId): bool
    {
        $st = db()->prepare('SELECT COUNT(*) FROM ks_kompaun WHERE no_kompaun = :no AND kompaun_id <> :id');
        $st->execute(['no' => $no, 'id' => $exceptId]);

        return (int) $st->fetchColumn() > 0;
    }

    public static function save(?int $id, array $d): int
    {
        $db = db();
        if ($id === null) {
            $auto = ($d['no_kompaun'] ?? '') === '';
            if ($auto) {
                $d['no_kompaun'] = 'SEMENTARA-' . bin2hex(random_bytes(6));
            }
            $cols = array_keys($d);
            $db->prepare('INSERT INTO ks_kompaun (' . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')')->execute($d);
            $id = (int) $db->lastInsertId();
            if ($auto) {
                $db->prepare('UPDATE ks_kompaun SET no_kompaun = :n WHERE kompaun_id = :id')->execute(['n' => ksRef('KMP-KS', $id, (string) $d['tarikh_kesalahan']), 'id' => $id]);
            }

            return $id;
        }
        $set = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($d)));
        $db->prepare("UPDATE ks_kompaun SET {$set} WHERE kompaun_id = :id")->execute($d + ['id' => $id]);

        return $id;
    }

    public static function update(int $id, string $fromStatus, array $set): bool
    {
        $cols = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($set)));
        $st = db()->prepare("UPDATE ks_kompaun SET {$cols} WHERE kompaun_id = :id AND status = :from_status");
        $st->execute($set + ['id' => $id, 'from_status' => $fromStatus]);

        return $st->rowCount() > 0;
    }

    public static function delete(int $id): bool
    {
        $st = db()->prepare("DELETE FROM ks_kompaun WHERE kompaun_id = :id AND status <> 'Dibayar'");
        $st->execute(['id' => $id]);

        return $st->rowCount() > 0;
    }
}
