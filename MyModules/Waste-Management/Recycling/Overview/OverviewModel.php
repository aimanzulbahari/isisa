<?php
declare(strict_types=1);

/**
 * KsOverviewModel: query halaman Ringkasan Kitar Semula.
 */

require_once dirname(__DIR__) . '/KsReport.php';

final class KsOverviewModel
{
    /** @return int[] tahun yang ada data penerimaan, terbaru dahulu (sekurang-kurangnya tahun ini) */
    public static function years(): array
    {
        $years = array_map('intval', db()->query('SELECT DISTINCT YEAR(tarikh) FROM ks_penerimaan ORDER BY 1 DESC')->fetchAll(PDO::FETCH_COLUMN));
        if (!in_array((int) date('Y'), $years, true)) {
            array_unshift($years, (int) date('Y'));
        }

        return $years;
    }

    /**
     * Penerimaan dan jualan berstatus $status yang boleh dilihat oleh pengguna ini, paling lama dahulu.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function waiting(string $status): array
    {
        $out = [];
        foreach (['ks_penerimaan' => ['penerimaan_id', 'Penerimaan', 'waste-recycling-receipt-view'], 'ks_output' => ['output_id', 'Jualan', 'waste-recycling-output-view']] as $table => [$pk, $label, $route]) {
            [$own, $p] = ksOwnSql('x');
            $st = db()->prepare("SELECT x.{$pk} AS id, x.no_rujukan, x.tarikh FROM {$table} x WHERE x.status = :status AND {$own} ORDER BY x.tarikh, x.{$pk}");
            $st->execute(['status' => $status] + $p);
            foreach ($st as $r) {
                $out[] = $r + ['label' => $label, 'url' => routeUrl($route, ['id' => $r['id']])];
            }
        }
        usort($out, static fn (array $a, array $b): int => strcmp($a['tarikh'], $b['tarikh']));

        return $out;
    }

    /** @return array<int,array<string,mixed>> 6 penerimaan terkini */
    public static function latest(): array
    {
        [$own, $p] = ksOwnSql('t');
        $st = db()->prepare("SELECT t.penerimaan_id, t.no_rujukan, t.tarikh, t.tempoh_tamat, t.tarikh_dihantar, t.status, g.nama_pengusaha, pu.nama_pusat,
                (SELECT SUM(i.berat_diterima_kg) FROM ks_penerimaan_item i WHERE i.penerimaan_id = t.penerimaan_id) AS berat
            FROM ks_penerimaan t JOIN ks_pengusaha g ON g.pengusaha_id = t.pengusaha_id JOIN ks_pusat pu ON pu.pusat_id = t.pusat_id
            WHERE {$own} ORDER BY t.dicipta_pada DESC, t.penerimaan_id DESC LIMIT 6");
        $st->execute($p);

        return $st->fetchAll();
    }

    /** @return array<int,array<string,mixed>> lokasi aktif untuk peta, dikumpul ikut kategori */
    public static function locations(): array
    {
        $rows = db()->query('SELECT nama, kategori, alamat, keterangan, lat, lng FROM ks_lokasi WHERE aktif = 1
            ORDER BY (SELECT MIN(x.lokasi_id) FROM ks_lokasi x WHERE x.kategori = ks_lokasi.kategori), nama')->fetchAll();

        return array_map(static fn (array $r): array => ['lat' => (float) $r['lat'], 'lng' => (float) $r['lng']] + $r, $rows);
    }
}
