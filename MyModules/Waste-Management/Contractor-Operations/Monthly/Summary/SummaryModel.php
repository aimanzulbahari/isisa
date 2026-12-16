<?php

declare(strict_types=1);

/**
 * Ringkasan Laporan Bulanan JKAKS - akses pangkalan data sahaja.
 */

function opkSumQuery(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}

/** Angka utama setiap bahagian bagi bulan $ym */
function opkMonthlyFigures(string $ym): array
{
    $b0 = opkMonthStart($ym);
    $b1 = opkMonthEnd($ym);
    return [
        'nKtr'        => (int) opkSumQuery('SELECT COUNT(*) FROM opk_kontraktor WHERE ref_status_id = 1 AND kategori IS NOT NULL')->fetchColumn(),
        'nKtrNoTender'=> (int) opkSumQuery("SELECT COUNT(*) FROM opk_kontraktor WHERE ref_status_id = 1 AND kategori IS NOT NULL AND (no_kontrak IS NULL OR no_kontrak = '')")->fetchColumn(),
        'ntp'         => opkSumQuery("SELECT COALESCE(SUM(bilangan),0) n, COALESCE(SUM(potongan_rm),0) rm FROM opk_bln_prestasi WHERE bulan = ? AND jenis_tindakan = ?", [$b0, OPK_TINDAKAN_NTP])->fetch(),
        'notis'       => opkSumQuery("SELECT COALESCE(SUM(nilai1),0) n, COALESCE(SUM(nilai2),0) k FROM opk_bln_statistik WHERE bulan = ? AND bahagian = 'notis_akta'", [$b0])->fetch(),
        'nOps'        => (int) opkSumQuery('SELECT COUNT(*) FROM opk_bln_operasi WHERE tarikh BETWEEN ? AND ?', [$b0, $b1])->fetchColumn(),
        'nKosong'     => (int) opkSumQuery('SELECT COUNT(*) FROM opk_bln_notis_premis WHERE tarikh BETWEEN ? AND ?', [$b0, $b1])->fetchColumn(),
        'logistik'    => (float) opkSumQuery("SELECT COALESCE(SUM(nilai1),0) FROM opk_bln_statistik WHERE bulan = ? AND bahagian = 'logistik' AND kumpulan IS NULL", [$b0])->fetchColumn(),
        'tong'        => (float) opkSumQuery("SELECT COALESCE(SUM(nilai1),0) FROM opk_bln_statistik WHERE bulan = ? AND bahagian = 'logistik' AND kumpulan LIKE 'C.%'", [$b0])->fetchColumn(),
        'hasil'       => opkSumQuery("SELECT COALESCE(SUM(nilai1),0) n, COALESCE(SUM(nilai2),0) rm FROM opk_bln_statistik WHERE bulan = ? AND bahagian = 'hasil'", [$b0])->fetch(),
        'lupus'       => opkSumQuery('SELECT COALESCE(SUM(berat_tan),0) t, COUNT(*) n FROM opk_bln_pelupusan WHERE bulan = ?', [$b0])->fetch(),
        'lupusLapor'  => opkSumQuery("SELECT nilai1 FROM opk_bln_statistik WHERE bulan = ? AND bahagian = 'pelupusan_ringkas' AND kumpulan = 'JUMLAH KESELURUHAN' AND item = 'Semua'", [$b0])->fetchColumn(),
    ];
}
