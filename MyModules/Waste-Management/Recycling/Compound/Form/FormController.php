<?php
declare(strict_types=1);

/**
 * FormController: logik "Borang Kompaun" (Form.php): keluarkan kompaun baharu atau sunting (?id=, Belum dibayar sahaja).
 * Pegawai JKAKS sahaja. Boleh diisi awal daripada rekod penerimaan lewat (?pengusaha_id=&kesalahan=&rujukan=).
 * No. kompaun kosong = dijana sistem (KMP-KS-YYYYMM-00001).
 */

require_once dirname(__DIR__) . '/CompoundModel.php';

if (!function_exists('handleKsCompoundForm')) {
    /** @return array<string,mixed> */
    function handleKsCompoundForm(): array
    {
        $id = toInt($_GET['id'] ?? 0) ?: null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['ks_try'])) {
            ksHandleTry(routeUrl('waste-recycling-compound'));
        }
        $actor = ksRequire('ADMIN');
        $pengusahaRows = KsData::pengusaha(false);
        $pengusaha = KsData::pengusahaOptions(false);
        $seksyen = KsData::seksyenOptions();

        $record = ['no_kompaun' => '', 'tarikh_kesalahan' => date('Y-m-d'), 'pengusaha_id' => '', 'nama_pesalah' => '', 'no_pendaftaran' => '',
            'lokasi' => '', 'seksyen_id' => '', 'kesalahan' => '', 'butiran' => '', 'amaun_rm' => '',
            'tarikh_akhir_bayar' => date('Y-m-d', strtotime('+' . KS_HARI_BAYAR_KOMPAUN . ' days')), 'catatan' => ''];
        if ($id !== null) {
            $found = KsCompoundModel::find($id);
            if ($found === null) {
                setFlash('error', 'Kompaun tidak dijumpai.');
                redirect(routeUrl('waste-recycling-compound'), 303);
            }
            if ($found['status'] !== 'Belum dibayar') {
                setFlash('error', "Kompaun berstatus {$found['status']} tidak boleh disunting.");
                redirect(routeUrl('waste-recycling-compound-view', ['id' => $id]), 303);
            }
            $record = $found;
        } else {
            $gid = toInt($_GET['pengusaha_id'] ?? 0);
            if (isset($pengusahaRows[$gid])) {
                $record['pengusaha_id'] = $gid;
                $record['nama_pesalah'] = $pengusahaRows[$gid]['nama_pengusaha'];
                $record['no_pendaftaran'] = (string) ($pengusahaRows[$gid]['no_pendaftaran'] ?? '');
            }
            if (in_array($_GET['kesalahan'] ?? '', KS_KESALAHAN, true)) {
                $record['kesalahan'] = (string) $_GET['kesalahan'];
            }
            if (!empty($_GET['rujukan'])) {
                $record['butiran'] = 'Rujukan rekod: ' . mb_substr(trim((string) $_GET['rujukan']), 0, 80);
            }
        }

        $errors = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $in = [
                'no_kompaun'         => mb_strtoupper(trim((string) ($_POST['no_kompaun'] ?? ''))),
                'tarikh_kesalahan'   => (string) ($_POST['tarikh_kesalahan'] ?? ''),
                'pengusaha_id'       => toInt($_POST['pengusaha_id'] ?? 0) ?: null,
                'nama_pesalah'       => mb_substr(trim((string) ($_POST['nama_pesalah'] ?? '')), 0, 150),
                'no_pendaftaran'     => mb_strtoupper(mb_substr(trim((string) ($_POST['no_pendaftaran'] ?? '')), 0, 40)),
                'lokasi'             => mb_substr(trim((string) ($_POST['lokasi'] ?? '')), 0, 200),
                'seksyen_id'         => toInt($_POST['seksyen_id'] ?? 0) ?: null,
                'kesalahan'          => (string) ($_POST['kesalahan'] ?? ''),
                'butiran'            => mb_substr(trim((string) ($_POST['butiran'] ?? '')), 0, 2000),
                'amaun_rm'           => trim((string) ($_POST['amaun_rm'] ?? '')),
                'tarikh_akhir_bayar' => (string) ($_POST['tarikh_akhir_bayar'] ?? ''),
                'catatan'            => mb_substr(trim((string) ($_POST['catatan'] ?? '')), 0, 255),
            ];
            if ($in['pengusaha_id'] !== null && !isset($pengusaha[$in['pengusaha_id']])) {
                $errors['pengusaha_id'] = 'Pengusaha tidak sah.';
            } elseif ($in['pengusaha_id'] !== null && $in['nama_pesalah'] === '') {
                $in['nama_pesalah'] = $pengusaha[$in['pengusaha_id']];
            }
            if ($in['no_kompaun'] !== '' && !preg_match('/^[A-Z0-9\/\-]{3,30}$/', $in['no_kompaun'])) {
                $errors['no_kompaun'] = 'Gunakan huruf, nombor, "-" atau "/" sahaja (3 hingga 30 aksara).';
            } elseif ($in['no_kompaun'] !== '' && KsCompoundModel::numberUsed($in['no_kompaun'], (int) $id)) {
                $errors['no_kompaun'] = 'No. kompaun ini telah digunakan.';
            }
            if (!ksValidDate($in['tarikh_kesalahan'])) {
                $errors['tarikh_kesalahan'] = 'Tarikh tidak sah.';
            } elseif ($in['tarikh_kesalahan'] > date('Y-m-d')) {
                $errors['tarikh_kesalahan'] = 'Tarikh tidak boleh melebihi hari ini.';
            }
            if ($in['nama_pesalah'] === '') {
                $errors['nama_pesalah'] = 'Pilih pengusaha atau isi nama pihak yang dikompaun.';
            }
            if (!in_array($in['kesalahan'], KS_KESALAHAN, true)) {
                $errors['kesalahan'] = 'Pilih jenis kesalahan.';
            } elseif ($in['kesalahan'] === 'Lain-lain' && $in['butiran'] === '') {
                $errors['butiran'] = 'Terangkan kesalahan bagi "Lain-lain".';
            }
            $rm = ksNumber($in['amaun_rm']);
            if ($rm === null) {
                $errors['amaun_rm'] = 'Amaun kompaun wajib diisi.';
            } elseif ($rm <= 0) {
                $errors['amaun_rm'] = 'Amaun mesti lebih daripada 0.';
            } elseif ($rm > 100000) {
                $errors['amaun_rm'] = 'Amaun melebihi had munasabah RM100,000.';
            }
            if (!ksValidDate($in['tarikh_akhir_bayar'])) {
                $errors['tarikh_akhir_bayar'] = 'Tarikh tidak sah.';
            } elseif (ksValidDate($in['tarikh_kesalahan']) && $in['tarikh_akhir_bayar'] < $in['tarikh_kesalahan']) {
                $errors['tarikh_akhir_bayar'] = 'Tarikh akhir bayaran mesti selepas tarikh kesalahan.';
            }
            if ($in['seksyen_id'] !== null && !isset($seksyen[$in['seksyen_id']])) {
                $in['seksyen_id'] = null;
            }

            if ($errors === []) {
                $data = $in;
                $data['amaun_rm'] = round((float) $rm, 2);
                foreach (['no_pendaftaran', 'lokasi', 'butiran', 'catatan'] as $k) {
                    $data[$k] = $data[$k] === '' ? null : $data[$k];
                }
                if ($id === null) {
                    $data['dikeluarkan_oleh'] = currentUserId();
                } elseif ($data['no_kompaun'] === '') {
                    $data['no_kompaun'] = $record['no_kompaun'];
                }
                $newId = KsCompoundModel::save($id, $data);
                $after = KsCompoundModel::find($newId);
                audit($id === null ? 'CREATED' : 'UPDATED', KsCompoundModel::TABLE, $newId, $id === null ? null : array_intersect_key($record, $data), $data + ['no_kompaun' => $after['no_kompaun']]);
                setFlash('success', "Kompaun {$after['no_kompaun']} " . ($id === null ? 'dikeluarkan.' : 'dikemas kini.'));
                redirect(routeUrl('waste-recycling-compound-view', ['id' => $newId]), 303);
            }
            $record = array_merge($record, $in);
        }

        return [
            'id'        => $id,
            'record'    => $record,
            'errors'    => $errors,
            'pengusaha' => $pengusaha,
            'seksyen'   => $seksyen,
            'flash'     => pullFlash(),
        ];
    }
}
