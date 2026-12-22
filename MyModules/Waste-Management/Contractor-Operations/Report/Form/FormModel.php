<?php

declare(strict_types=1);

/**
 * Borang Laporan Operasi - akses pangkalan data sahaja.
 */

function opkFindReport(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM opk_laporan WHERE laporan_id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function opkReportTrips(int $id): array
{
    $st = db()->prepare('SELECT * FROM opk_kutipan WHERE laporan_id = ? ORDER BY tarikh, masa_mula, kutipan_id');
    $st->execute([$id]);
    return $st->fetchAll();
}

function opkReportDocuments(int $id): array
{
    $st = db()->prepare('SELECT * FROM opk_dokumen WHERE laporan_id = ? ORDER BY jenis, dokumen_id');
    $st->execute([$id]);
    return $st->fetchAll();
}

/** No. rujukan laporan lain kontraktor sama yang tempohnya bertindih (elak kiraan berat berganda) */
function opkOverlappingReport(int $kontraktorId, int $exceptId, string $mula, string $tamat): ?string
{
    $st = db()->prepare('SELECT no_rujukan FROM opk_laporan WHERE kontraktor_id = ? AND laporan_id <> ? AND tempoh_mula <= ? AND tempoh_tamat >= ? LIMIT 1');
    $st->execute([$kontraktorId, $exceptId, $tamat, $mula]);
    $r = $st->fetchColumn();
    return $r === false ? null : (string) $r;
}

/** No. rujukan laporan lain yang sudah menggunakan no. tiket timbang ini */
function opkTicketUsedIn(string $ticket, int $exceptId): ?string
{
    $st = db()->prepare('SELECT l.no_rujukan FROM opk_kutipan k JOIN opk_laporan l ON l.laporan_id = k.laporan_id
        WHERE k.no_tiket_timbang = ? AND k.laporan_id <> ? LIMIT 1');
    $st->execute([$ticket, $exceptId]);
    $r = $st->fetchColumn();
    return $r === false ? null : (string) $r;
}

/**
 * Simpan laporan + trip + dokumen dalam satu transaksi.
 * @return array{0:int,1:string} [laporan_id, no_rujukan]
 */
function opkSaveReport(int $id, array $in, array $trips, array $deleteDocs, array $newDocs, bool $submit): array
{
    $db  = db();
    $uid = currentUserId();
    $due = opkDueDate($in['jenis_laporan'], $in['tempoh_tamat']);

    $db->beginTransaction();
    try {
        if ($id) {
            $db->prepare('UPDATE opk_laporan SET jenis_laporan = ?, kontraktor_id = ?, tempoh_mula = ?, tempoh_tamat = ?, tarikh_akhir = ?,
                    ringkasan = ?, updated_by = ? WHERE laporan_id = ?')
               ->execute([$in['jenis_laporan'], $in['kontraktor_id'], $in['tempoh_mula'], $in['tempoh_tamat'], $due, $in['ringkasan'] ?: null, $uid, $id]);
            $db->prepare('DELETE FROM opk_kutipan WHERE laporan_id = ?')->execute([$id]);
        } else {
            $db->prepare('INSERT INTO opk_laporan (jenis_laporan, kontraktor_id, tempoh_mula, tempoh_tamat, tarikh_akhir, ringkasan, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?)')
               ->execute([$in['jenis_laporan'], $in['kontraktor_id'], $in['tempoh_mula'], $in['tempoh_tamat'], $due, $in['ringkasan'] ?: null, $uid]);
            $id = (int) $db->lastInsertId();
        }
        $ref = opkReferenceNo($in['jenis_laporan'], $id, $in['tempoh_mula']);
        $db->prepare('UPDATE opk_laporan SET no_rujukan = ? WHERE laporan_id = ?')->execute([$ref, $id]);

        $st = $db->prepare('INSERT INTO opk_kutipan (laporan_id, tarikh, masa_mula, masa_tamat, kenderaan_id, laluan_id, seksyen_id, jenis_sisa,
                berat_kutipan_kg, fasiliti_id, no_tiket_timbang, berat_diterima_kg, odometer_mula, odometer_tamat, catatan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($trips as $r) {
            $st->execute([
                $id, $r['tarikh'], $r['masa_mula'] ?: null, $r['masa_tamat'] ?: null, (int) $r['kenderaan_id'],
                $r['laluan_id'] ?: null, $r['seksyen_id'] ?: null, $r['jenis_sisa'], opkNumber($r['berat_kutipan_kg']), $r['fasiliti_id'] ?: null,
                $r['no_tiket_timbang'] ?: null, $r['berat_diterima_kg'] === '' ? null : opkNumber($r['berat_diterima_kg']),
                $r['odometer_mula'] === '' ? null : (int) opkNumber($r['odometer_mula']),
                $r['odometer_tamat'] === '' ? null : (int) opkNumber($r['odometer_tamat']),
                mb_substr($r['catatan'], 0, 255) ?: null,
            ]);
        }

        $removed = [];
        foreach ($deleteDocs as $did) {
            $s2 = $db->prepare('SELECT nama_simpan FROM opk_dokumen WHERE dokumen_id = ? AND laporan_id = ?');
            $s2->execute([(int) $did, $id]);
            $file = $s2->fetchColumn();
            if ($file !== false) {
                $db->prepare('DELETE FROM opk_dokumen WHERE dokumen_id = ?')->execute([(int) $did]);
                $removed[] = (string) $file;
            }
        }
        $sd = $db->prepare('INSERT INTO opk_dokumen (laporan_id, jenis, nama_asal, nama_simpan, mime, saiz_bait, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($newDocs as $d) {
            $sd->execute([$id, $d['jenis'], $d['nama_asal'], $d['nama_simpan'], $d['mime'], $d['saiz'], $uid]);
        }

        if ($submit) {
            // Tarikh hantar pertama dikekalkan untuk KPI Ketepatan Masa
            $db->prepare("UPDATE opk_laporan SET status = 'Dihantar', tarikh_dihantar = COALESCE(tarikh_dihantar, NOW()) WHERE laporan_id = ?")->execute([$id]);
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    // Fail fizikal dipadam selepas transaksi berjaya
    foreach ($removed as $file) {
        opkDeleteStoredFile($file);
    }
    return [$id, $ref];
}
