<?php

declare(strict_types=1);

/**
 * Senarai Laporan Operasi - akses pangkalan data sahaja.
 */

/** Bina klausa WHERE daripada penapis. @return array{0:string,1:array} */
function opkReportListWhere(array $q): array
{
    $w = ['1=1'];
    $p = [];
    if ($q['cari'] !== '') {
        $w[] = '(l.no_rujukan LIKE ? OR EXISTS (SELECT 1 FROM opk_kutipan k WHERE k.laporan_id = l.laporan_id AND k.no_tiket_timbang LIKE ?))';
        $p[] = '%' . $q['cari'] . '%';
        $p[] = '%' . $q['cari'] . '%';
    }
    if ($q['jenis'] !== '') {
        $w[] = 'l.jenis_laporan = ?';
        $p[] = $q['jenis'];
    }
    if ($q['kontraktor_id']) {
        $w[] = 'l.kontraktor_id = ?';
        $p[] = $q['kontraktor_id'];
    }
    if ($q['status'] !== '') {
        $w[] = 'l.status = ?';
        $p[] = $q['status'];
    }
    if ($q['dari'] !== '') {
        $w[] = 'l.tempoh_tamat >= ?';
        $p[] = $q['dari'];
    }
    if ($q['hingga'] !== '') {
        $w[] = 'l.tempoh_mula <= ?';
        $p[] = $q['hingga'];
    }
    if ($q['masa'] === 'lewat') {
        $w[] = "(COALESCE(l.tarikh_dihantar, NOW()) > CONCAT(l.tarikh_akhir, ' 23:59:59'))";
    }
    if ($q['masa'] === 'tepat') {
        $w[] = "(l.tarikh_dihantar IS NOT NULL AND l.tarikh_dihantar <= CONCAT(l.tarikh_akhir, ' 23:59:59'))";
    }
    return [implode(' AND ', $w), $p];
}

function opkReportListCount(array $q): int
{
    [$where, $p] = opkReportListWhere($q);
    $st = db()->prepare("SELECT COUNT(*) FROM opk_laporan l WHERE $where");
    $st->execute($p);
    return (int) $st->fetchColumn();
}

function opkReportListRows(array $q, int $limit, int $offset): array
{
    [$where, $p] = opkReportListWhere($q);
    $st = db()->prepare("SELECT l.*, t.nama_kontraktor, x.n_trip, x.kutipan, x.diterima, x.n_tanpa_tiket, x.kutipan_bertiket,
            (SELECT COUNT(*) FROM opk_dokumen d WHERE d.laporan_id = l.laporan_id) n_dok
        FROM opk_laporan l JOIN opk_kontraktor t ON t.kontraktor_id = l.kontraktor_id
        LEFT JOIN (SELECT laporan_id, COUNT(*) n_trip, SUM(berat_kutipan_kg) kutipan, SUM(berat_diterima_kg) diterima,
                     SUM(berat_diterima_kg IS NULL) n_tanpa_tiket,
                     SUM(IF(berat_diterima_kg IS NOT NULL, berat_kutipan_kg, 0)) kutipan_bertiket
                   FROM opk_kutipan GROUP BY laporan_id) x ON x.laporan_id = l.laporan_id
        WHERE $where ORDER BY l.tempoh_tamat DESC, l.laporan_id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset);
    $st->execute($p);
    return $st->fetchAll();
}

/** Bilangan laporan mengikut status (kad ringkasan) */
function opkReportStatusCounts(?int $kontraktorId): array
{
    $sql = 'SELECT status, COUNT(*) FROM opk_laporan' . ($kontraktorId ? ' WHERE kontraktor_id = ?' : '') . ' GROUP BY status';
    $st = db()->prepare($sql);
    $st->execute($kontraktorId ? [$kontraktorId] : []);
    return $st->fetchAll(PDO::FETCH_KEY_PAIR);
}
