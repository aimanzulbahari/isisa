<?php
declare(strict_types=1);

/**
 * FormController: logik "Borang Penerimaan" (Form.php): rekod baharu (?id kosong) atau sunting (?id=).
 *
 * - Pegawai JKAKS memilih pengusaha; pengusaha merekod untuk syarikatnya sahaja.
 * - Hanya rekod Draf atau Perlu Pembetulan milik pengguna boleh disunting.
 * - "Simpan Draf" menyimpan tanpa hantar; "Simpan & Hantar" menukar status kepada Dihantar dan merekod
 *   tarikh_dihantar (kali pertama sahaja, untuk status Lewat).
 * - Lampiran (resit / tiket timbang, laporan asal, lain-lain): JPG, PNG atau PDF, 5 MB setiap fail.
 */

require_once dirname(__DIR__) . '/ReceiptModel.php';

if (!function_exists('handleKsReceiptForm')) {
    /** @return array<string,mixed> */
    function handleKsReceiptForm(): array
    {
        $id   = toInt($_GET['id'] ?? 0) ?: null;
        $self = routeUrl('waste-recycling-receipt-form', $id ? ['id' => $id] : []);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['ks_try'])) {
            ksHandleTry($self);
        }
        $actor = ksRequire('ADMIN', 'PENGUSAHA');

        $bahan     = KsData::bahanOptions();
        $pusat     = KsData::pusatOptions(true);
        $pengusaha = KsData::pengusahaOptions();
        $seksyen   = KsData::seksyenOptions();
        if ($actor['key'] === 'PENGUSAHA') {
            $pengusaha = [$actor['pengusaha_id'] => $actor['pengusaha']];
        }

        $record = [
            'tarikh' => date('Y-m-01'), 'tempoh_tamat' => date('Y-m-d'), 'pusat_id' => '', 'pengusaha_id' => $actor['pengusaha_id'] ?? '',
            'seksyen_id' => '', 'kategori_kutipan' => '', 'no_kenderaan' => '', 'no_tiket_timbang' => '', 'no_rumah' => '',
            'jenis_data' => 'Sebenar', 'catatan' => '', 'status' => 'Draf', 'no_rujukan' => null, 'ulasan_semakan' => null,
        ];
        $items = [['bahan_id' => '', 'kg' => '']];
        $docs  = [];

        if ($id !== null) {
            $found = KsReceiptModel::find($id);
            if ($found === null) {
                setFlash('error', 'Rekod tidak dijumpai.');
                redirect(routeUrl('waste-recycling-receipt'), 303);
            }
            if (!ksMayEditRecord($found)) {
                setFlash('error', "Rekod berstatus {$found['status']} tidak boleh disunting.");
                redirect(routeUrl('waste-recycling-receipt-view', ['id' => $id]), 303);
            }
            $record = $found;
            $record['tempoh_tamat'] = $record['tempoh_tamat'] ?: $record['tarikh'];
            $items = array_map(static fn (array $i): array => ['bahan_id' => $i['bahan_id'], 'kg' => $i['berat_diterima_kg']], KsReceiptModel::items($id)) ?: $items;
            $docs  = KsData::attachments($id);

            // Rekod lama mungkin merujuk data rujukan yang kini tidak aktif: kekalkan supaya boleh disunting
            $allPusat = KsData::pusatOptions();
            $pusat[$record['pusat_id']] ??= $allPusat[$record['pusat_id']] ?? '';
            $allPengusaha = KsData::pengusahaOptions(false);
            $pengusaha[$record['pengusaha_id']] ??= $allPengusaha[$record['pengusaha_id']] ?? '';
            $allBahan = KsData::bahanOptions(false);
            foreach ($items as $i) {
                if (isset($allBahan[$i['bahan_id']])) {
                    $bahan[$i['bahan_id']] ??= $allBahan[$i['bahan_id']];
                }
            }
        }

        $errors = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $in = [
                'tarikh'           => (string) ($_POST['tarikh'] ?? ''),
                'tempoh_tamat'     => (string) ($_POST['tempoh_tamat'] ?? ''),
                'pusat_id'         => toInt($_POST['pusat_id'] ?? 0),
                'pengusaha_id'     => $actor['key'] === 'PENGUSAHA' ? (int) $actor['pengusaha_id'] : toInt($_POST['pengusaha_id'] ?? 0),
                'kategori_kutipan' => (string) ($_POST['kategori_kutipan'] ?? ''),
                'seksyen_id'       => toInt($_POST['seksyen_id'] ?? 0) ?: null,
                'no_kenderaan'     => mb_strtoupper(mb_substr(trim((string) ($_POST['no_kenderaan'] ?? '')), 0, 20)),
                'no_tiket_timbang' => mb_strtoupper(mb_substr(trim((string) ($_POST['no_tiket_timbang'] ?? '')), 0, 40)),
                'no_rumah'         => mb_substr(trim((string) ($_POST['no_rumah'] ?? '')), 0, 150),
                'jenis_data'       => ($_POST['jenis_data'] ?? '') === 'Anggaran' ? 'Anggaran' : 'Sebenar',
                'catatan'          => mb_substr(trim((string) ($_POST['catatan'] ?? '')), 0, 1000),
            ];
            $submit = isset($_POST['hantar']);
            $today  = date('Y-m-d');

            if (!ksValidDate($in['tarikh'])) {
                $errors['tarikh'] = 'Tarikh mula tidak sah.';
            } elseif ($in['tarikh'] > $today) {
                $errors['tarikh'] = 'Tarikh mula tidak boleh melebihi hari ini.';
            }
            if (!ksValidDate($in['tempoh_tamat'])) {
                $errors['tempoh_tamat'] = 'Tarikh tamat tidak sah.';
            } elseif ($in['tempoh_tamat'] > $today) {
                $errors['tempoh_tamat'] = 'Tarikh tamat tidak boleh melebihi hari ini.';
            } elseif (!isset($errors['tarikh']) && $in['tempoh_tamat'] < $in['tarikh']) {
                $errors['tempoh_tamat'] = 'Tarikh tamat mesti pada atau selepas tarikh mula.';
            } elseif (!isset($errors['tarikh']) && (strtotime($in['tempoh_tamat']) - strtotime($in['tarikh'])) / 86400 > 92) {
                $errors['tempoh_tamat'] = 'Tempoh data maksimum 3 bulan bagi satu rekod.';
            }
            if (!isset($pusat[$in['pusat_id']])) {
                $errors['pusat_id'] = 'Sila pilih pusat pengumpulan.';
            }
            if (!isset($pengusaha[$in['pengusaha_id']])) {
                $errors['pengusaha_id'] = 'Sila pilih pengusaha.';
            }
            if (!isset(KS_KATEGORI[$in['kategori_kutipan']])) {
                $errors['kategori_kutipan'] = 'Sila pilih kategori kutipan.';
            }
            if ($in['seksyen_id'] !== null && !isset($seksyen[$in['seksyen_id']])) {
                $errors['seksyen_id'] = 'Seksyen tidak sah.';
            }
            if ($in['no_tiket_timbang'] !== '' && ($dup = KsReceiptModel::ticketUsedBy($in['no_tiket_timbang'], (int) $id)) !== null) {
                $errors['no_tiket_timbang'] = "No. tiket timbang telah digunakan dalam rekod {$dup} (rekod berganda).";
            }

            // Item bahan
            $items = [];
            $clean = [];
            foreach ((array) ($_POST['bahan_id'] ?? []) as $i => $bid) {
                $row = ['bahan_id' => toInt($bid), 'kg' => trim((string) ($_POST['berat_kg'][$i] ?? ''))];
                if (!$row['bahan_id'] && $row['kg'] === '') {
                    continue;
                }
                $items[] = $row;
                $n  = count($items);
                $kg = ksNumber($row['kg']);
                $e  = [];
                if (!isset($bahan[$row['bahan_id']])) {
                    $e[] = 'Pilih jenis bahan.';
                } elseif (isset($clean[$row['bahan_id']])) {
                    $e[] = 'Bahan berulang; gabungkan dalam satu baris.';
                }
                if ($kg === null) {
                    $e[] = 'Berat wajib diisi dengan nombor.';
                } elseif ($kg <= 0) {
                    $e[] = 'Berat mesti lebih daripada 0.';
                } elseif ($kg > 500000) {
                    $e[] = 'Berat melebihi had munasabah 500,000 kg bagi satu rekod.';
                }
                if ($e !== []) {
                    $errors["item{$n}"] = implode(' ', $e);
                } else {
                    $clean[$row['bahan_id']] = round((float) $kg, 2);
                }
            }
            if ($items === []) {
                $errors['item'] = 'Sekurang-kurangnya satu bahan perlu direkodkan.';
                $items = [['bahan_id' => '', 'kg' => '']];
            }

            if ($errors === []) {
                $uid  = currentUserId();
                $data = $in + ['status' => $submit ? 'Dihantar' : 'Draf'];
                foreach (['no_kenderaan', 'no_tiket_timbang', 'no_rumah', 'catatan'] as $k) {
                    $data[$k] = $data[$k] === '' ? null : $data[$k];
                }
                if ($id === null) {
                    $data['dicipta_oleh'] = $uid;
                    $data['tarikh_dihantar'] = $submit ? date('Y-m-d H:i:s') : null;
                } else {
                    $data['dikemaskini_oleh'] = $uid;
                    // Penghantaran pertama dikira untuk status Lewat; hantar semula tidak mengubahnya
                    if ($submit && empty($record['tarikh_dihantar'])) {
                        $data['tarikh_dihantar'] = date('Y-m-d H:i:s');
                    }
                    if ($submit) {
                        $data['ulasan_semakan'] = null;
                    }
                }
                try {
                    $newId = KsReceiptModel::save($id, $data, $clean);
                    $saved = $failed = [];
                    foreach (array_keys(KS_JENIS_DOKUMEN) as $type) {
                        [$ok, $er] = KsData::saveAttachments('dok_' . $type, $newId, $type);
                        $saved  = array_merge($saved, $ok);
                        $failed = array_merge($failed, $er);
                    }
                    $after = KsReceiptModel::find($newId);
                    $audit = ['no_rujukan' => $after['no_rujukan'], 'status' => $data['status'], 'bahan' => count($clean), 'jumlah_kg' => array_sum($clean), 'lampiran_baharu' => count($saved)];
                    audit($id === null ? 'CREATED' : 'UPDATED', KsReceiptModel::TABLE, $newId, $id === null ? null : ['status' => $record['status']], $audit + ($id === null ? [] : ['dikemas_kini' => date('Y-m-d H:i:s')]));
                    if ($submit) {
                        audit('SUBMITTED', KsReceiptModel::TABLE, $newId, null, ['status' => 'Dihantar']);
                    }
                    setFlash('success', "Rekod {$after['no_rujukan']} disimpan" . ($submit ? ' dan dihantar untuk pengesahan JKAKS.' : ' sebagai draf.'));
                    if ($failed !== []) {
                        setFlash('warning', 'Sebahagian lampiran tidak disimpan: ' . implode(' ', $failed));
                    }
                    redirect(routeUrl('waste-recycling-receipt-view', ['id' => $newId]), 303);
                } catch (Throwable $e) {
                    error_log('[KS] Simpan penerimaan gagal: ' . $e->getMessage());
                    $errors['umum'] = 'Rekod tidak dapat disimpan. Sila cuba lagi.';
                }
            }
            $record = array_merge($record, $in);
        }

        return [
            'id'        => $id,
            'actor'     => $actor,
            'record'    => $record,
            'items'     => $items,
            'docs'      => $docs,
            'errors'    => $errors,
            'bahan'     => $bahan,
            'pusat'     => $pusat,
            'pengusaha' => $pengusaha,
            'seksyen'   => $seksyen,
            'flash'     => pullFlash(),
        ];
    }
}
