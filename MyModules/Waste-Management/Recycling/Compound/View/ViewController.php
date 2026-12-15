<?php
declare(strict_types=1);

/**
 * ViewController: logik "Butiran Kompaun" (View.php).
 * POST aksi (Pegawai JKAKS sahaja): bayar (rekod bayaran), batal (sebab wajib), batal_bayaran (pembetulan), padam (belum dibayar).
 */

require_once dirname(__DIR__) . '/CompoundModel.php';

if (!function_exists('handleKsCompoundView')) {
    /** @return array<string,mixed> */
    function handleKsCompoundView(): array
    {
        $id   = toInt($_GET['id'] ?? 0);
        $self = routeUrl('waste-recycling-compound-view', ['id' => $id]);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['ks_try'])) {
            ksHandleTry($self);
        }
        ksRequire('ADMIN', 'PENGUSAHA');
        $k = KsCompoundModel::find($id);
        if ($k === null) {
            setFlash('error', 'Kompaun tidak dijumpai.');
            redirect(routeUrl('waste-recycling-compound'), 303);
        }

        $pay = ['tarikh_bayar' => date('Y-m-d'), 'amaun_dibayar' => $k['amaun_rm'], 'no_resit' => ''];
        $errors = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!ksIsAdmin()) {
                respondError(403, 'Hanya Pegawai JKAKS boleh mengurus kompaun.');
            }
            $action = (string) ($_POST['aksi'] ?? '');
            $no = (string) $k['no_kompaun'];
            if ($action === 'bayar' && $k['status'] === 'Belum dibayar') {
                $pay = ['tarikh_bayar' => (string) ($_POST['tarikh_bayar'] ?? ''), 'amaun_dibayar' => trim((string) ($_POST['amaun_dibayar'] ?? '')), 'no_resit' => mb_strtoupper(mb_substr(trim((string) ($_POST['no_resit'] ?? '')), 0, 40))];
                $rm = ksNumber($pay['amaun_dibayar']);
                if (!ksValidDate($pay['tarikh_bayar'])) {
                    $errors['tarikh_bayar'] = 'Tarikh tidak sah.';
                } elseif ($pay['tarikh_bayar'] > date('Y-m-d')) {
                    $errors['tarikh_bayar'] = 'Tarikh tidak boleh melebihi hari ini.';
                } elseif ($pay['tarikh_bayar'] < $k['tarikh_kesalahan']) {
                    $errors['tarikh_bayar'] = 'Tarikh bayaran sebelum tarikh kesalahan.';
                }
                if ($rm === null || $rm <= 0) {
                    $errors['amaun_dibayar'] = 'Amaun dibayar wajib diisi.';
                } elseif ($rm > (float) $k['amaun_rm']) {
                    $errors['amaun_dibayar'] = 'Amaun dibayar melebihi amaun kompaun.';
                }
                if ($pay['no_resit'] === '') {
                    $errors['no_resit'] = 'No. resit wajib diisi.';
                }
                if ($errors === [] && KsCompoundModel::update($id, 'Belum dibayar', ['status' => 'Dibayar', 'tarikh_bayar' => $pay['tarikh_bayar'], 'amaun_dibayar' => round((float) $rm, 2), 'no_resit' => $pay['no_resit']])) {
                    audit('PAID', KsCompoundModel::TABLE, $id, ['status' => 'Belum dibayar'], ['status' => 'Dibayar', 'amaun_dibayar' => round((float) $rm, 2), 'no_resit' => $pay['no_resit']]);
                    setFlash('success', "Bayaran kompaun {$no} direkod.");
                    redirect($self, 303);
                }
            } elseif ($action === 'batal' && $k['status'] === 'Belum dibayar') {
                $reason = mb_substr(trim((string) ($_POST['sebab'] ?? '')), 0, 200);
                if ($reason === '') {
                    $errors['sebab'] = 'Nyatakan sebab pembatalan.';
                } elseif (KsCompoundModel::update($id, 'Belum dibayar', ['status' => 'Dibatalkan', 'catatan' => mb_substr('Dibatalkan: ' . $reason, 0, 255)])) {
                    audit('CANCELLED', KsCompoundModel::TABLE, $id, ['status' => 'Belum dibayar'], ['status' => 'Dibatalkan', 'catatan_tindakan' => $reason]);
                    setFlash('success', "Kompaun {$no} dibatalkan.");
                    redirect($self, 303);
                }
            } elseif ($action === 'batal_bayaran' && $k['status'] === 'Dibayar') {
                KsCompoundModel::update($id, 'Dibayar', ['status' => 'Belum dibayar', 'tarikh_bayar' => null, 'amaun_dibayar' => null, 'no_resit' => null]);
                audit('UPDATED', KsCompoundModel::TABLE, $id, ['status' => 'Dibayar', 'no_resit' => $k['no_resit']], ['status' => 'Belum dibayar', 'no_resit' => null]);
                setFlash('warning', 'Rekod bayaran dibatalkan. Kompaun kembali berstatus Belum dibayar.');
                redirect($self, 303);
            } elseif ($action === 'padam' && $k['status'] !== 'Dibayar' && KsCompoundModel::delete($id)) {
                audit('DELETED', KsCompoundModel::TABLE, $id, ['no_kompaun' => $no, 'status' => $k['status']], null);
                setFlash('success', "Kompaun {$no} dipadam.");
                redirect(routeUrl('waste-recycling-compound'), 303);
            } else {
                setFlash('error', 'Tindakan tidak dibenarkan untuk status kompaun semasa.');
                redirect($self, 303);
            }
        }

        return [
            'k'       => $k,
            'pay'     => $pay,
            'errors'  => $errors,
            'admin'   => ksIsAdmin(),
            'history' => KsData::history(KsCompoundModel::TABLE, $id),
            'flash'   => pullFlash(),
        ];
    }
}
