<?php
declare(strict_types=1);

/**
 * ViewController: logik "Butiran Jualan" (View.php). Tindakan sama seperti penerimaan:
 * hantar, sahkan, pulang (ulasan wajib), padam draf. Slip rasmi untuk dicetak.
 */

require_once dirname(__DIR__) . '/OutputModel.php';

if (!function_exists('handleKsOutputView')) {
    /** @return array<string,mixed> */
    function handleKsOutputView(): array
    {
        $id   = toInt($_GET['id'] ?? 0);
        $self = routeUrl('waste-recycling-output-view', ['id' => $id]);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['ks_try'])) {
            ksHandleTry($self);
        }
        $actor = ksRequire('ADMIN', 'PENGUSAHA');
        $r = KsOutputModel::find($id);
        if ($r === null) {
            setFlash('error', 'Rekod tidak dijumpai.');
            redirect(routeUrl('waste-recycling-output'), 303);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $action = (string) ($_POST['aksi'] ?? '');
            $note = mb_substr(trim((string) ($_POST['ulasan'] ?? '')), 0, 255);
            $ref = (string) $r['no_rujukan'];
            $uid = currentUserId();
            $now = date('Y-m-d H:i:s');
            $done = false;
            if ($action === 'hantar' && ksMayEditRecord($r)
                && KsOutputModel::setStatus($id, $r['status'], ['status' => 'Dihantar', 'dikemaskini_oleh' => $uid, 'tarikh_dihantar' => $r['tarikh_dihantar'] ?: $now, 'ulasan_semakan' => null])) {
                audit('SUBMITTED', KsOutputModel::TABLE, $id, ['status' => $r['status']], ['status' => 'Dihantar']);
                setFlash('success', "Rekod {$ref} dihantar untuk pengesahan JKAKS.");
                $done = true;
            } elseif ($action === 'sahkan' && ksIsAdmin()
                && KsOutputModel::setStatus($id, 'Dihantar', ['status' => 'Disahkan', 'disahkan_oleh' => $uid, 'disahkan_pada' => $now, 'dikemaskini_oleh' => $uid])) {
                audit('VERIFIED', KsOutputModel::TABLE, $id, ['status' => 'Dihantar'], ['status' => 'Disahkan'] + ($note !== '' ? ['catatan_tindakan' => $note] : []));
                setFlash('success', "Rekod {$ref} disahkan.");
                $done = true;
            } elseif ($action === 'pulang' && ksIsAdmin() && $r['status'] === 'Dihantar') {
                if ($note === '') {
                    setFlash('error', 'Nyatakan sebab sebelum mengembalikan rekod.');
                } elseif (KsOutputModel::setStatus($id, 'Dihantar', ['status' => 'Perlu Pembetulan', 'ulasan_semakan' => $note, 'dikemaskini_oleh' => $uid])) {
                    audit('RETURNED', KsOutputModel::TABLE, $id, ['status' => 'Dihantar'], ['status' => 'Perlu Pembetulan', 'ulasan_semakan' => $note]);
                    setFlash('warning', "Rekod {$ref} dikembalikan untuk pembetulan.");
                }
                $done = true;
            } elseif ($action === 'padam' && ksMayEditRecord($r) && $r['status'] === 'Draf' && KsOutputModel::deleteDraft($id)) {
                audit('DELETED', KsOutputModel::TABLE, $id, ['no_rujukan' => $ref, 'status' => 'Draf'], null);
                setFlash('success', "Draf {$ref} dipadam.");
                redirect(routeUrl('waste-recycling-output'), 303);
            }
            if (!$done) {
                setFlash('error', 'Tindakan tidak dibenarkan untuk peranan anda atau status rekod semasa.');
            }
            redirect($self, 303);
        }

        return [
            'actor'     => $actor,
            'r'         => $r,
            'history'   => KsData::history(KsOutputModel::TABLE, $id),
            'mayEdit'   => ksMayEditRecord($r),
            'mayVerify' => ksIsAdmin() && $r['status'] === 'Dihantar',
            'flash'     => pullFlash(),
        ];
    }
}
