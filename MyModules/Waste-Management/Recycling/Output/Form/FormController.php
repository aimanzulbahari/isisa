<?php
declare(strict_types=1);

/**
 * FormController: logik "Borang Jualan" (Form.php): rekod baharu atau sunting (?id=).
 *
 * Jualan dibayar sebagai satu bil, jadi yang direkod ialah jumlah RM (bukan harga sekilogram).
 * Jika berat melebihi baki bahan di pusat yang belum dijual, pengguna mesti menanda pengesahan.
 * Pengusaha: jualan direkod untuk syarikatnya. Pegawai JKAKS boleh memilih pengusaha (pilihan).
 */

require_once dirname(__DIR__) . '/OutputModel.php';

if (!function_exists('handleKsOutputForm')) {
    /** @return array<string,mixed> */
    function handleKsOutputForm(): array
    {
        $id   = toInt($_GET['id'] ?? 0) ?: null;
        $self = routeUrl('waste-recycling-output-form', $id ? ['id' => $id] : []);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['ks_try'])) {
            ksHandleTry($self);
        }
        $actor = ksRequire('ADMIN', 'PENGUSAHA');

        $bahan = KsData::bahanOptions();
        $pusat = KsData::pusatOptions(true);
        $pengusaha = $actor['key'] === 'PENGUSAHA' ? [$actor['pengusaha_id'] => $actor['pengusaha']] : KsData::pengusahaOptions();
        $record = ['tarikh' => date('Y-m-d'), 'pusat_id' => '', 'bahan_id' => '', 'pengusaha_id' => $actor['pengusaha_id'] ?? '', 'berat_kg' => '',
            'jumlah_rm' => '', 'no_dokumen' => '', 'jenis_data' => 'Sebenar', 'catatan' => '', 'status' => 'Draf', 'no_rujukan' => null, 'ulasan_semakan' => null];

        if ($id !== null) {
            $found = KsOutputModel::find($id);
            if ($found === null) {
                setFlash('error', 'Rekod tidak dijumpai.');
                redirect(routeUrl('waste-recycling-output'), 303);
            }
            if (!ksMayEditRecord($found)) {
                setFlash('error', "Rekod berstatus {$found['status']} tidak boleh disunting.");
                redirect(routeUrl('waste-recycling-output-view', ['id' => $id]), 303);
            }
            $record = $found;
            $pusat[$record['pusat_id']] ??= KsData::pusatOptions()[$record['pusat_id']] ?? '';
            $bahan[$record['bahan_id']] ??= KsData::bahanOptions(false)[$record['bahan_id']] ?? '';
        }

        $stock = KsData::stock((int) $id);
        $errors = [];
        $needConfirm = false;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $in = [
                'tarikh'       => (string) ($_POST['tarikh'] ?? ''),
                'pusat_id'     => toInt($_POST['pusat_id'] ?? 0),
                'bahan_id'     => toInt($_POST['bahan_id'] ?? 0),
                'pengusaha_id' => $actor['key'] === 'PENGUSAHA' ? (int) $actor['pengusaha_id'] : (toInt($_POST['pengusaha_id'] ?? 0) ?: null),
                'berat_kg'     => trim((string) ($_POST['berat_kg'] ?? '')),
                'jumlah_rm'    => trim((string) ($_POST['jumlah_rm'] ?? '')),
                'no_dokumen'   => mb_strtoupper(mb_substr(trim((string) ($_POST['no_dokumen'] ?? '')), 0, 50)),
                'jenis_data'   => ($_POST['jenis_data'] ?? '') === 'Anggaran' ? 'Anggaran' : 'Sebenar',
                'catatan'      => mb_substr(trim((string) ($_POST['catatan'] ?? '')), 0, 1000),
            ];
            $kg = ksNumber($in['berat_kg']);
            $rm = ksNumber($in['jumlah_rm']);

            if (!ksValidDate($in['tarikh'])) {
                $errors['tarikh'] = 'Tarikh tidak sah.';
            } elseif ($in['tarikh'] > date('Y-m-d')) {
                $errors['tarikh'] = 'Tarikh tidak boleh melebihi hari ini.';
            }
            if (!isset($pusat[$in['pusat_id']])) {
                $errors['pusat_id'] = 'Sila pilih pusat.';
            }
            if (!isset($bahan[$in['bahan_id']])) {
                $errors['bahan_id'] = 'Sila pilih jenis bahan.';
            }
            if ($in['pengusaha_id'] !== null && !isset($pengusaha[$in['pengusaha_id']])) {
                $errors['pengusaha_id'] = 'Pengusaha tidak sah.';
            }
            if ($rm === null) {
                $errors['jumlah_rm'] = 'Jumlah nilai jualan (RM) wajib diisi.';
            } elseif ($rm < 0) {
                $errors['jumlah_rm'] = 'Jumlah tidak boleh negatif.';
            } elseif ($rm > 10000000) {
                $errors['jumlah_rm'] = 'Jumlah melebihi had munasabah.';
            }
            if ($kg === null) {
                $errors['berat_kg'] = 'Berat wajib diisi dengan nombor.';
            } elseif ($kg <= 0) {
                $errors['berat_kg'] = 'Berat mesti lebih daripada 0.';
            } elseif ($kg > 500000) {
                $errors['berat_kg'] = 'Berat melebihi had munasabah 500,000 kg.';
            } elseif (!isset($errors['pusat_id']) && !isset($errors['bahan_id'])) {
                $left = $stock[$in['pusat_id']][$in['bahan_id']] ?? 0.0;
                if ($kg > $left + 0.01 && empty($_POST['sahkan_baki'])) {
                    $needConfirm = true;
                    $errors['berat_kg'] = 'Berat melebihi baki bahan di pusat yang belum dijual (' . ksKg(max(0, $left)) . ' kg). Tanda pengesahan di bawah jika berat ini betul.';
                }
            }

            if ($errors === []) {
                $submit = isset($_POST['hantar']);
                $uid = currentUserId();
                $data = ['tarikh' => $in['tarikh'], 'pusat_id' => $in['pusat_id'], 'bahan_id' => $in['bahan_id'], 'pengusaha_id' => $in['pengusaha_id'],
                    'berat_kg' => round((float) $kg, 2), 'jumlah_rm' => round((float) $rm, 2), 'no_dokumen' => $in['no_dokumen'] ?: null,
                    'jenis_data' => $in['jenis_data'], 'catatan' => $in['catatan'] ?: null, 'status' => $submit ? 'Dihantar' : 'Draf'];
                if ($id === null) {
                    $data['dicipta_oleh'] = $uid;
                    $data['tarikh_dihantar'] = $submit ? date('Y-m-d H:i:s') : null;
                } else {
                    $data['dikemaskini_oleh'] = $uid;
                    if ($submit) {
                        $data['ulasan_semakan'] = null;
                        if (empty($record['tarikh_dihantar'])) {
                            $data['tarikh_dihantar'] = date('Y-m-d H:i:s');
                        }
                    }
                }
                try {
                    $newId = KsOutputModel::save($id, $data);
                    $after = KsOutputModel::find($newId);
                    audit($id === null ? 'CREATED' : 'UPDATED', KsOutputModel::TABLE, $newId, $id === null ? null : array_intersect_key($record, $data),
                        $data + ['no_rujukan' => $after['no_rujukan']] + (!empty($_POST['sahkan_baki']) ? ['melebihi_baki_disahkan' => 1] : []));
                    if ($submit) {
                        audit('SUBMITTED', KsOutputModel::TABLE, $newId, null, ['status' => 'Dihantar']);
                    }
                    setFlash('success', "Rekod {$after['no_rujukan']} disimpan" . ($submit ? ' dan dihantar untuk pengesahan JKAKS.' : ' sebagai draf.'));
                    redirect(routeUrl('waste-recycling-output-view', ['id' => $newId]), 303);
                } catch (Throwable $e) {
                    error_log('[KS] Simpan jualan gagal: ' . $e->getMessage());
                    $errors['umum'] = 'Rekod tidak dapat disimpan. Sila cuba lagi.';
                }
            }
            $record = array_merge($record, $in);
        }

        // Baki untuk paparan JavaScript: [pusat][bahan] => kg
        $stockJs = [];
        foreach ($stock as $p => $per) {
            foreach ($per as $b => $kg) {
                $stockJs[$p][$b] = round($kg, 1);
            }
        }

        return [
            'id'          => $id,
            'actor'       => $actor,
            'record'      => $record,
            'errors'      => $errors,
            'needConfirm' => $needConfirm,
            'bahan'       => $bahan,
            'pusat'       => $pusat,
            'pengusaha'   => $pengusaha,
            'stock'       => $stockJs,
            'flash'       => pullFlash(),
        ];
    }
}
