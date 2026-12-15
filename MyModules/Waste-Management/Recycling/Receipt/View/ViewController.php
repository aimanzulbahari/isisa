<?php
declare(strict_types=1);

/**
 * ViewController: logik "Butiran Penerimaan" (View.php) dan muat turun lampiran.
 *
 * Paparan: maklumat rekod, berat ikut bahan (dengan anggaran CO2), lampiran, sejarah (jadual audits),
 * dan slip rasmi untuk dicetak (A4).
 * POST aksi:
 *   hantar  (pengusaha / JKAKS, rekod Draf atau Perlu Pembetulan miliknya)
 *   sahkan  (JKAKS, rekod Dihantar)
 *   pulang  (JKAKS, rekod Dihantar, ulasan wajib) -> Perlu Pembetulan
 *   padam   (rekod Draf miliknya)
 *   padam_lampiran (pemilik, semasa rekod boleh disunting)
 */

require_once dirname(__DIR__) . '/ReceiptModel.php';

if (!function_exists('handleKsReceiptView')) {
    /** @return array<string,mixed> */
    function handleKsReceiptView(): array
    {
        $id   = toInt($_GET['id'] ?? 0);
        $self = routeUrl('waste-recycling-receipt-view', ['id' => $id]);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['ks_try'])) {
            ksHandleTry($self);
        }
        $actor = ksRequire('ADMIN', 'PENGUSAHA');
        $r = KsReceiptModel::find($id);
        if ($r === null) {
            setFlash('error', 'Rekod tidak dijumpai.');
            redirect(routeUrl('waste-recycling-receipt'), 303);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            ksReceiptAction($r, (string) ($_POST['aksi'] ?? ''), mb_substr(trim((string) ($_POST['ulasan'] ?? '')), 0, 255));
            redirect($self, 303);
        }

        $items = KsReceiptModel::items($id);
        $total = array_sum(array_map(static fn (array $i): float => (float) $i['berat_diterima_kg'], $items));
        $co2   = array_sum(array_map(static fn (array $i): float => (float) $i['berat_diterima_kg'] * (float) $i['faktor_co2'] / 1000, $items));

        return [
            'actor'   => $actor,
            'r'       => $r,
            'items'   => $items,
            'total'   => $total,
            'co2'     => $co2,
            'docs'    => KsData::attachments($id),
            'history' => KsData::history(KsReceiptModel::TABLE, $id),
            'due'     => ksDue($r['tempoh_tamat'] ?: $r['tarikh']),
            'mayEdit' => ksMayEditRecord($r),
            'mayVerify' => ksIsAdmin() && $r['status'] === 'Dihantar',
            'flash'   => pullFlash(),
        ];
    }
}

if (!function_exists('ksReceiptAction')) {
    /** Jalankan satu tindakan aliran kerja dan tetapkan mesej flash. */
    function ksReceiptAction(array $r, string $action, string $note): void
    {
        $id  = (int) $r['penerimaan_id'];
        $ref = (string) $r['no_rujukan'];
        $uid = currentUserId();
        $now = date('Y-m-d H:i:s');

        switch ($action) {
            case 'hantar':
                if (ksMayEditRecord($r) && KsReceiptModel::setStatus($id, $r['status'], ['status' => 'Dihantar', 'dikemaskini_oleh' => $uid, 'tarikh_dihantar' => $r['tarikh_dihantar'] ?: $now, 'ulasan_semakan' => null])) {
                    audit('SUBMITTED', KsReceiptModel::TABLE, $id, ['status' => $r['status']], ['status' => 'Dihantar']);
                    setFlash('success', "Rekod {$ref} dihantar untuk pengesahan JKAKS.");

                    return;
                }
                break;

            case 'sahkan':
                if (ksIsAdmin() && KsReceiptModel::setStatus($id, 'Dihantar', ['status' => 'Disahkan', 'disahkan_oleh' => $uid, 'disahkan_pada' => $now, 'dikemaskini_oleh' => $uid])) {
                    audit('VERIFIED', KsReceiptModel::TABLE, $id, ['status' => 'Dihantar'], ['status' => 'Disahkan'] + ($note !== '' ? ['catatan_tindakan' => $note] : []));
                    setFlash('success', "Rekod {$ref} disahkan. Rekod kini dikira dalam laporan rasmi.");

                    return;
                }
                break;

            case 'pulang':
                if (ksIsAdmin() && $r['status'] === 'Dihantar' && $note === '') {
                    setFlash('error', 'Nyatakan sebab sebelum mengembalikan rekod kepada pengusaha.');

                    return;
                }
                if (ksIsAdmin() && KsReceiptModel::setStatus($id, 'Dihantar', ['status' => 'Perlu Pembetulan', 'ulasan_semakan' => $note, 'dikemaskini_oleh' => $uid])) {
                    audit('RETURNED', KsReceiptModel::TABLE, $id, ['status' => 'Dihantar'], ['status' => 'Perlu Pembetulan', 'ulasan_semakan' => $note]);
                    setFlash('warning', "Rekod {$ref} dikembalikan kepada pengusaha untuk pembetulan.");

                    return;
                }
                break;

            case 'padam':
                if (ksMayEditRecord($r) && $r['status'] === 'Draf' && KsReceiptModel::deleteDraft($id)) {
                    audit('DELETED', KsReceiptModel::TABLE, $id, ['no_rujukan' => $ref, 'status' => 'Draf'], null);
                    setFlash('success', "Draf {$ref} dipadam.");
                    redirect(routeUrl('waste-recycling-receipt'), 303);
                }
                break;

            case 'padam_lampiran':
                $docId = toInt($_POST['dokumen_id'] ?? 0);
                foreach (KsData::attachments($id) as $doc) {
                    if ((int) $doc['dokumen_id'] === $docId && ksMayEditRecord($r)) {
                        KsData::deleteAttachment($doc);
                        audit('UPDATED', KsReceiptModel::TABLE, $id, ['lampiran' => $doc['nama_asal']], ['lampiran' => 'dipadam']);
                        setFlash('success', "Lampiran {$doc['nama_asal']} dipadam.");

                        return;
                    }
                }
                break;
        }
        setFlash('error', 'Tindakan tidak dibenarkan untuk peranan anda atau status rekod semasa.');
    }
}

if (!function_exists('ksReceiptDocument')) {
    /** GET ?id=dokumen_id: hantar lampiran kepada pelayar (hanya jika pengguna boleh melihat rekodnya). */
    function ksReceiptDocument(): never
    {
        ksRequire('ADMIN', 'PENGUSAHA');
        $st = db()->prepare('SELECT * FROM ks_dokumen WHERE dokumen_id = :id');
        $st->execute(['id' => toInt($_GET['id'] ?? 0)]);
        $doc = $st->fetch();
        if (!$doc || KsReceiptModel::find((int) $doc['penerimaan_id']) === null) {
            respondError(404, 'Lampiran tidak dijumpai.');
        }
        $base = realpath(UPLOAD_PATH . '/' . KS_FOLDER_FAIL);
        $path = realpath(UPLOAD_PATH . '/' . KS_FOLDER_FAIL . '/' . $doc['nama_simpan']);
        if ($base === false || $path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
            respondError(404, 'Fail lampiran tiada di pelayan.');
        }
        $mime = in_array($doc['mime'], KS_JENIS_FAIL, true) ? $doc['mime'] : 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: inline; filename="' . str_replace(['"', "\r", "\n"], '', basename((string) $doc['nama_asal'])) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}
