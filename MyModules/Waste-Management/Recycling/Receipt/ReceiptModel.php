<?php
declare(strict_types=1);

/**
 * KsReceiptModel: query penerimaan bahan kitar semula (senarai, borang dan butiran).
 * Pemilikan rekod (pengusaha melihat rekod syarikatnya sahaja) dikenakan di sini melalui ksOwnSql().
 */

require_once dirname(__DIR__) . '/KsData.php';

final class KsReceiptModel
{
    public const TABLE = 'ks_penerimaan';

    /** Tarikh akhir hantar dalam SQL (sama dengan ksDue() dalam PHP) */
    private const DUE_SQL = "CONCAT(LAST_DAY(DATE_ADD(COALESCE(t.tempoh_tamat, t.tarikh), INTERVAL " . KS_BULAN_TANGGUH . " MONTH)), ' 23:59:59')";

    /** @return array{0:string,1:array} */
    private static function where(array $q): array
    {
        [$own, $p] = ksOwnSql('t');
        $w = [$own];
        if ($q['cari'] !== '') {
            $w[] = '(t.no_rujukan LIKE :c1 OR t.no_tiket_timbang LIKE :c2 OR t.no_kenderaan LIKE :c3 OR g.nama_pengusaha LIKE :c4 OR t.no_rumah LIKE :c5)';
            foreach (['c1', 'c2', 'c3', 'c4', 'c5'] as $k) {
                $p[$k] = '%' . $q['cari'] . '%';
            }
        }
        if ($q['dari'] !== '')    { $w[] = 'COALESCE(t.tempoh_tamat, t.tarikh) >= :dari'; $p['dari'] = $q['dari']; }
        if ($q['hingga'] !== '')  { $w[] = 't.tarikh <= :hingga';            $p['hingga'] = $q['hingga']; }
        if ($q['pusat_id'])       { $w[] = 't.pusat_id = :pusat';            $p['pusat'] = $q['pusat_id']; }
        if ($q['kategori'] !== '') { $w[] = 't.kategori_kutipan = :kat';     $p['kat'] = $q['kategori']; }
        if ($q['pengusaha_id'])   { $w[] = 't.pengusaha_id = :pengusaha';    $p['pengusaha'] = $q['pengusaha_id']; }
        if ($q['status'] !== '')  { $w[] = 't.status = :status';             $p['status'] = $q['status']; }
        if ($q['lewat'])          { $w[] = 'COALESCE(t.tarikh_dihantar, NOW()) > ' . self::DUE_SQL; }

        return [implode(' AND ', $w), $p];
    }

    /** @return array{n:int,kg:float,late:int} */
    public static function totals(array $q): array
    {
        [$where, $p] = self::where($q);
        $st = db()->prepare('SELECT COUNT(*) n, COALESCE(SUM(x.kg), 0) kg, COALESCE(SUM(COALESCE(t.tarikh_dihantar, NOW()) > ' . self::DUE_SQL . '), 0) late
            FROM ks_penerimaan t JOIN ks_pengusaha g ON g.pengusaha_id = t.pengusaha_id
            LEFT JOIN (SELECT penerimaan_id, SUM(berat_diterima_kg) kg FROM ks_penerimaan_item GROUP BY penerimaan_id) x ON x.penerimaan_id = t.penerimaan_id
            WHERE ' . $where);
        $st->execute($p);
        $r = $st->fetch();

        return ['n' => (int) $r['n'], 'kg' => (float) $r['kg'], 'late' => (int) $r['late']];
    }

    /** @return array<int,array<string,mixed>> */
    public static function search(array $q, int $limit, int $offset): array
    {
        [$where, $p] = self::where($q);
        $st = db()->prepare("SELECT t.*, g.nama_pengusaha, pu.nama_pusat, x.kg, x.bahan
            FROM ks_penerimaan t
            JOIN ks_pengusaha g ON g.pengusaha_id = t.pengusaha_id
            JOIN ks_pusat pu ON pu.pusat_id = t.pusat_id
            LEFT JOIN (SELECT i.penerimaan_id, SUM(i.berat_diterima_kg) kg, GROUP_CONCAT(b.nama_bahan ORDER BY b.bahan_id SEPARATOR ', ') bahan
                FROM ks_penerimaan_item i JOIN ks_jenis_bahan b ON b.bahan_id = i.bahan_id GROUP BY i.penerimaan_id) x ON x.penerimaan_id = t.penerimaan_id
            WHERE {$where} ORDER BY t.tarikh DESC, t.penerimaan_id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset);
        $st->execute($p);

        return $st->fetchAll();
    }

    /** Satu rekod dengan nama rujukan, atau null jika tiada / bukan milik pengguna ini */
    public static function find(int $id): ?array
    {
        [$own, $p] = ksOwnSql('t');
        $st = db()->prepare("SELECT t.*, g.nama_pengusaha, g.kod_pengusaha, pu.nama_pusat, pu.kod_pusat, s.nama_kawasan, s.zon_pentadbiran,
                uc.fullname AS dicipta_nama, uk.fullname AS dikemaskini_nama, us.fullname AS disahkan_nama
            FROM ks_penerimaan t
            JOIN ks_pengusaha g ON g.pengusaha_id = t.pengusaha_id
            JOIN ks_pusat pu ON pu.pusat_id = t.pusat_id
            LEFT JOIN ks_seksyen s ON s.seksyen_id = t.seksyen_id
            LEFT JOIN users uc ON uc.users_id = t.dicipta_oleh
            LEFT JOIN users uk ON uk.users_id = t.dikemaskini_oleh
            LEFT JOIN users us ON us.users_id = t.disahkan_oleh
            WHERE t.penerimaan_id = :id AND {$own}");
        $st->execute(['id' => $id] + $p);
        $r = $st->fetch();

        return $r ?: null;
    }

    /** @return array<int,array<string,mixed>> */
    public static function items(int $id): array
    {
        $st = db()->prepare('SELECT i.item_id, i.bahan_id, i.berat_diterima_kg, b.nama_bahan, b.kod_bahan, b.faktor_co2
            FROM ks_penerimaan_item i JOIN ks_jenis_bahan b ON b.bahan_id = i.bahan_id WHERE i.penerimaan_id = :id ORDER BY i.item_id');
        $st->execute(['id' => $id]);

        return $st->fetchAll();
    }

    /** No. tiket timbang sudah digunakan oleh rekod lain? Pulangkan no. rujukan rekod itu. */
    public static function ticketUsedBy(string $ticket, int $exceptId): ?string
    {
        $st = db()->prepare('SELECT no_rujukan FROM ks_penerimaan WHERE no_tiket_timbang = :t AND penerimaan_id <> :id LIMIT 1');
        $st->execute(['t' => $ticket, 'id' => $exceptId]);
        $r = $st->fetchColumn();

        return $r === false ? null : (string) $r;
    }

    /**
     * Simpan rekod baharu atau kemas kini rekod sedia ada, dengan item bahan. Pulangkan ID.
     *
     * @param array<string,mixed> $d     medan ks_penerimaan
     * @param array<int,float>    $items bahan_id => kg
     */
    public static function save(?int $id, array $d, array $items): int
    {
        $db = db();
        $db->beginTransaction();
        try {
            if ($id === null) {
                $cols = array_keys($d);
                $db->prepare('INSERT INTO ks_penerimaan (' . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')')->execute($d);
                $id = (int) $db->lastInsertId();
                $db->prepare('UPDATE ks_penerimaan SET no_rujukan = :r WHERE penerimaan_id = :id')->execute(['r' => ksRef('KS-TRM', $id, (string) $d['tarikh']), 'id' => $id]);
            } else {
                $set = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($d)));
                $db->prepare("UPDATE ks_penerimaan SET {$set} WHERE penerimaan_id = :id")->execute($d + ['id' => $id]);
                $db->prepare('DELETE FROM ks_penerimaan_item WHERE penerimaan_id = :id')->execute(['id' => $id]);
            }
            $ins = $db->prepare('INSERT INTO ks_penerimaan_item (penerimaan_id, bahan_id, berat_diterima_kg) VALUES (:p, :b, :kg)');
            foreach ($items as $bahanId => $kg) {
                $ins->execute(['p' => $id, 'b' => $bahanId, 'kg' => $kg]);
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        return $id;
    }

    /** Tukar status (Hantar / Sahkan / Kembalikan). Hanya jika status semasa masih $from (elak klik berganda). */
    public static function setStatus(int $id, string $from, array $set): bool
    {
        $cols = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($set)));
        $st = db()->prepare("UPDATE ks_penerimaan SET {$cols} WHERE penerimaan_id = :id AND status = :from_status");
        $st->execute($set + ['id' => $id, 'from_status' => $from]);

        return $st->rowCount() > 0;
    }

    /** Padam draf (item dan lampiran dipadam bersama melalui ON DELETE CASCADE; fail dipadam dahulu) */
    public static function deleteDraft(int $id): bool
    {
        foreach (KsData::attachments($id) as $doc) {
            KsData::deleteAttachment($doc);
        }
        $st = db()->prepare("DELETE FROM ks_penerimaan WHERE penerimaan_id = :id AND status = 'Draf'");
        $st->execute(['id' => $id]);

        return $st->rowCount() > 0;
    }
}
