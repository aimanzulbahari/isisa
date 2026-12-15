<?php
declare(strict_types=1);

/**
 * KsOutputModel: query Output & Jualan (bahan yang dijual kepada MBSA, satu bil bagi pusat + bahan).
 */

require_once dirname(__DIR__) . '/KsData.php';

final class KsOutputModel
{
    public const TABLE = 'ks_output';

    /** @return array{0:string,1:array} */
    private static function where(array $q): array
    {
        [$own, $p] = ksOwnSql('o');
        $w = [$own];
        if ($q['cari'] !== '')    { $w[] = '(o.no_rujukan LIKE :c1 OR o.no_dokumen LIKE :c2)'; $p['c1'] = $p['c2'] = '%' . $q['cari'] . '%'; }
        if ($q['dari'] !== '')    { $w[] = 'o.tarikh >= :dari';       $p['dari'] = $q['dari']; }
        if ($q['hingga'] !== '')  { $w[] = 'o.tarikh <= :hingga';     $p['hingga'] = $q['hingga']; }
        if ($q['pusat_id'])       { $w[] = 'o.pusat_id = :pusat';     $p['pusat'] = $q['pusat_id']; }
        if ($q['bahan_id'])       { $w[] = 'o.bahan_id = :bahan';     $p['bahan'] = $q['bahan_id']; }
        if ($q['status'] !== '')  { $w[] = 'o.status = :status';      $p['status'] = $q['status']; }

        return [implode(' AND ', $w), $p];
    }

    /** @return array{n:int,kg:float,rm:float} */
    public static function totals(array $q): array
    {
        [$where, $p] = self::where($q);
        $st = db()->prepare("SELECT COUNT(*) n, COALESCE(SUM(o.berat_kg), 0) kg, COALESCE(SUM(o.jumlah_rm), 0) rm FROM ks_output o WHERE {$where}");
        $st->execute($p);
        $r = $st->fetch();

        return ['n' => (int) $r['n'], 'kg' => (float) $r['kg'], 'rm' => (float) $r['rm']];
    }

    /** @return array<int,array<string,mixed>> */
    public static function search(array $q, int $limit, int $offset): array
    {
        [$where, $p] = self::where($q);
        $st = db()->prepare("SELECT o.*, pu.nama_pusat, b.nama_bahan, g.nama_pengusaha FROM ks_output o
            JOIN ks_pusat pu ON pu.pusat_id = o.pusat_id JOIN ks_jenis_bahan b ON b.bahan_id = o.bahan_id
            LEFT JOIN ks_pengusaha g ON g.pengusaha_id = o.pengusaha_id
            WHERE {$where} ORDER BY o.tarikh DESC, o.output_id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset);
        $st->execute($p);

        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        [$own, $p] = ksOwnSql('o');
        $st = db()->prepare("SELECT o.*, pu.nama_pusat, pu.kod_pusat, b.nama_bahan, g.nama_pengusaha,
                uc.fullname AS dicipta_nama, us.fullname AS disahkan_nama
            FROM ks_output o JOIN ks_pusat pu ON pu.pusat_id = o.pusat_id JOIN ks_jenis_bahan b ON b.bahan_id = o.bahan_id
            LEFT JOIN ks_pengusaha g ON g.pengusaha_id = o.pengusaha_id
            LEFT JOIN users uc ON uc.users_id = o.dicipta_oleh
            LEFT JOIN users us ON us.users_id = o.disahkan_oleh
            WHERE o.output_id = :id AND {$own}");
        $st->execute(['id' => $id] + $p);
        $r = $st->fetch();

        return $r ?: null;
    }

    public static function save(?int $id, array $d): int
    {
        $db = db();
        if ($id === null) {
            $cols = array_keys($d);
            $db->prepare('INSERT INTO ks_output (' . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')')->execute($d);
            $id = (int) $db->lastInsertId();
            $db->prepare('UPDATE ks_output SET no_rujukan = :r WHERE output_id = :id')->execute(['r' => ksRef('KS-OUT', $id, (string) $d['tarikh']), 'id' => $id]);

            return $id;
        }
        $set = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($d)));
        $db->prepare("UPDATE ks_output SET {$set} WHERE output_id = :id")->execute($d + ['id' => $id]);

        return $id;
    }

    public static function setStatus(int $id, string $from, array $set): bool
    {
        $cols = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($set)));
        $st = db()->prepare("UPDATE ks_output SET {$cols} WHERE output_id = :id AND status = :from_status");
        $st->execute($set + ['id' => $id, 'from_status' => $from]);

        return $st->rowCount() > 0;
    }

    public static function deleteDraft(int $id): bool
    {
        $st = db()->prepare("DELETE FROM ks_output WHERE output_id = :id AND status = 'Draf'");
        $st->execute(['id' => $id]);

        return $st->rowCount() > 0;
    }
}
