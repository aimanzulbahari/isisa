<?php

declare(strict_types=1);

/**
 * Analisis Pintar - pertanyaan pangkalan data bagi setiap semakan.
 */

/** 1. Laporan melepasi tarikh akhir tetapi belum dihantar */
function opkAnOverdueReports(): array
{
    return db()->query("SELECT l.laporan_id, l.no_rujukan, l.tarikh_akhir, t.nama_kontraktor FROM opk_laporan l
        JOIN opk_kontraktor t ON t.kontraktor_id = l.kontraktor_id
        WHERE l.tarikh_dihantar IS NULL AND l.tarikh_akhir < CURDATE() ORDER BY l.tarikh_akhir")->fetchAll();
}

/** 2. Tempoh laporan bagi kontraktor dalam julat tarikh */
function opkAnCoverage(int $kontraktorId, string $from, string $to): array
{
    $st = db()->prepare('SELECT tempoh_mula, tempoh_tamat FROM opk_laporan WHERE kontraktor_id = ? AND tempoh_tamat >= ? AND tempoh_mula <= ?');
    $st->execute([$kontraktorId, $from, $to]);
    return $st->fetchAll();
}

/** Kontraktor aktif yang mempunyai kenderaan (dijangka menghantar laporan) */
function opkAnReportingContractors(): array
{
    $out = [];
    foreach (db()->query('SELECT t.* FROM opk_kontraktor t WHERE t.ref_status_id = 1
        AND EXISTS (SELECT 1 FROM opk_kenderaan k WHERE k.kontraktor_id = t.kontraktor_id AND k.ref_status_id = 1) ORDER BY t.kod_kontraktor') as $r) {
        $out[(int) $r['kontraktor_id']] = $r;
    }
    return $out;
}

/** 3. No. tiket timbang berganda */
function opkAnDuplicateTickets(): array
{
    return db()->query("SELECT k.no_tiket_timbang, COUNT(*) n, GROUP_CONCAT(DISTINCT l.no_rujukan SEPARATOR ', ') ruj, MIN(l.laporan_id) id
        FROM opk_kutipan k JOIN opk_laporan l ON l.laporan_id = k.laporan_id
        WHERE k.no_tiket_timbang IS NOT NULL AND k.no_tiket_timbang <> '' GROUP BY k.no_tiket_timbang HAVING n > 1")->fetchAll();
}

/** 4. Perbezaan berat dengan tiket timbang mengikut kontraktor (90 hari) */
function opkAnWeightBias(float $tol): array
{
    $st = db()->prepare('SELECT l.kontraktor_id, COUNT(*) n, SUM(k.berat_kutipan_kg) kut, SUM(k.berat_diterima_kg) ter,
            SUM(ABS(k.berat_kutipan_kg - k.berat_diterima_kg) > ? * k.berat_diterima_kg) n_luar
        FROM opk_kutipan k JOIN opk_laporan l ON l.laporan_id = k.laporan_id
        WHERE k.berat_diterima_kg > 0 AND k.tarikh >= DATE_SUB(CURDATE(), INTERVAL 90 DAY) GROUP BY l.kontraktor_id HAVING n >= 10');
    $st->execute([$tol]);
    return $st->fetchAll();
}

/** 5. Trip melebihi kapasiti kenderaan (30 hari) */
function opkAnOverCapacity(): array
{
    return db()->query('SELECT l.laporan_id, l.no_rujukan, v.no_plat, k.berat_kutipan_kg, v.kapasiti_kg, k.tarikh
        FROM opk_kutipan k JOIN opk_laporan l ON l.laporan_id = k.laporan_id JOIN opk_kenderaan v ON v.kenderaan_id = k.kenderaan_id
        WHERE k.berat_kutipan_kg > v.kapasiti_kg AND k.tarikh >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) ORDER BY k.tarikh DESC')->fetchAll();
}

/** 6. Laporan tertunggak semakan / pengesahan */
function opkAnPendingReview(int $days): array
{
    $st = db()->prepare("SELECT status, COUNT(*) n, MIN(COALESCE(disemak_pada, tarikh_dihantar)) tertua FROM opk_laporan
        WHERE status IN ('Dihantar','Disemak') AND COALESCE(disemak_pada, tarikh_dihantar) < DATE_SUB(NOW(), INTERVAL ? DAY) GROUP BY status");
    $st->execute([$days]);
    return $st->fetchAll();
}

/** 7. Kadar laporan lewat (90 hari) */
function opkAnLateRate(): array
{
    return db()->query("SELECT kontraktor_id, COUNT(*) n, SUM(tarikh_dihantar > CONCAT(tarikh_akhir, ' 23:59:59')) lewat FROM opk_laporan
        WHERE tarikh_dihantar IS NOT NULL AND tempoh_tamat >= DATE_SUB(CURDATE(), INTERVAL 90 DAY) GROUP BY kontraktor_id HAVING n >= 5")->fetchAll();
}
