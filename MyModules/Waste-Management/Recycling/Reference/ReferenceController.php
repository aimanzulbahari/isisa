<?php
declare(strict_types=1);

/**
 * ReferenceController: logik "Senarai Rujukan" (Reference.php), Pegawai JKAKS sahaja.
 *
 * Tab:
 *   pengusaha : pengusaha kitar semula (kod, nama, pendaftaran, hubungan, seksyen, aktif)
 *   pusat     : pusat pengumpulan (kod, nama, seksyen, alamat, kapasiti, status operasi)
 *   bahan     : jenis bahan dan faktor CO2 (kg CO2e / kg)
 *   akaun     : pautan akaun pengguna ISISA kepada pengusaha (pengguna itu kemudian melihat rekod syarikatnya sahaja)
 * Padam hanya jika tiada rekod transaksi merujuk; selainnya nyahaktif (pusat: status Tidak Aktif).
 */

require_once dirname(__DIR__) . '/KsData.php';

const KS_REF_TABS = [
    'pengusaha' => ['table' => 'ks_pengusaha', 'pk' => 'pengusaha_id', 'code' => 'kod_pengusaha', 'label' => 'Pengusaha'],
    'pusat'     => ['table' => 'ks_pusat', 'pk' => 'pusat_id', 'code' => 'kod_pusat', 'label' => 'Pusat'],
    'bahan'     => ['table' => 'ks_jenis_bahan', 'pk' => 'bahan_id', 'code' => 'kod_bahan', 'label' => 'Jenis Bahan'],
    'akaun'     => ['table' => 'ks_pengguna_pengusaha', 'pk' => 'users_id', 'code' => '', 'label' => 'Akaun Pengusaha'],
];

if (!function_exists('handleKsReference')) {
    /** @return array<string,mixed> */
    function handleKsReference(): array
    {
        $tab  = isset(KS_REF_TABS[$_GET['tab'] ?? '']) ? (string) $_GET['tab'] : 'pengusaha';
        $T    = KS_REF_TABS[$tab];
        $self = routeUrl('waste-recycling-reference', ['tab' => $tab]);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['ks_try'])) {
            ksHandleTry($self);
        }
        ksRequire('ADMIN');
        $db = db();
        $edit = toInt($_GET['edit'] ?? 0);
        $errors = [];
        $seksyen = KsData::seksyenOptions();

        // Bilangan rekod transaksi yang merujuk setiap baris
        $used = [];
        $usage = [
            'pengusaha' => ['SELECT pengusaha_id, COUNT(*) FROM ks_penerimaan GROUP BY pengusaha_id', 'SELECT pengusaha_id, COUNT(*) FROM ks_output WHERE pengusaha_id IS NOT NULL GROUP BY pengusaha_id', 'SELECT pengusaha_id, COUNT(*) FROM ks_kompaun WHERE pengusaha_id IS NOT NULL GROUP BY pengusaha_id'],
            'pusat'     => ['SELECT pusat_id, COUNT(*) FROM ks_penerimaan GROUP BY pusat_id', 'SELECT pusat_id, COUNT(*) FROM ks_output GROUP BY pusat_id'],
            'bahan'     => ['SELECT bahan_id, COUNT(*) FROM ks_penerimaan_item GROUP BY bahan_id', 'SELECT bahan_id, COUNT(*) FROM ks_output GROUP BY bahan_id'],
            'akaun'     => [],
        ][$tab];
        foreach ($usage as $sql) {
            foreach ($db->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR) as $id => $n) {
                $used[$id] = ($used[$id] ?? 0) + (int) $n;
            }
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $id = toInt($_POST['id'] ?? 0);

            if ($tab === 'akaun') {
                ksReferenceAccount($_POST);
                redirect($self, 303);
            }

            if (isset($_POST['padam'])) {
                $st = $db->prepare("SELECT {$T['code']} FROM {$T['table']} WHERE {$T['pk']} = :id");
                $st->execute(['id' => $id]);
                $code = $st->fetchColumn();
                if ($code === false) {
                    setFlash('error', 'Rekod tidak dijumpai.');
                } elseif (!empty($used[$id])) {
                    setFlash('error', "Tidak boleh dipadam kerana digunakan dalam {$used[$id]} rekod. " . ($tab === 'pusat' ? 'Tukar status operasi kepada Tidak Aktif.' : 'Nyahaktifkan sahaja.'));
                } else {
                    try {
                        $db->prepare("DELETE FROM {$T['table']} WHERE {$T['pk']} = :id")->execute(['id' => $id]);
                        audit('DELETED', $T['table'], $id, [$T['code'] => $code], null);
                        setFlash('success', "{$T['label']} {$code} dipadam.");
                    } catch (PDOException $e) {
                        setFlash('error', 'Tidak boleh dipadam kerana masih dirujuk oleh data lain. Nyahaktifkan sahaja.');
                    }
                }
                redirect($self, 303);
            }
            if (isset($_POST['nyahaktif']) && $tab !== 'pusat') {
                $db->prepare("UPDATE {$T['table']} SET aktif = 1 - aktif WHERE {$T['pk']} = :id")->execute(['id' => $id]);
                audit('UPDATED', $T['table'], $id, null, ['aktif' => 'ditukar']);
                setFlash('success', 'Status aktif dikemas kini.');
                redirect($self, 303);
            }

            $code = mb_strtoupper(trim((string) ($_POST['kod'] ?? '')));
            $name = mb_substr(trim((string) ($_POST['nama'] ?? '')), 0, $tab === 'bahan' ? 80 : 150);
            if ($code === '' || !preg_match('/^[A-Z0-9\-]{2,20}$/', $code)) {
                $errors['kod'] = 'Kod wajib diisi (huruf besar, nombor atau "-", 2 hingga 20 aksara).';
            } else {
                $st = $db->prepare("SELECT COUNT(*) FROM {$T['table']} WHERE {$T['code']} = :c AND {$T['pk']} <> :id");
                $st->execute(['c' => $code, 'id' => $id]);
                if ((int) $st->fetchColumn() > 0) {
                    $errors['kod'] = 'Kod ini telah digunakan.';
                }
            }
            if ($name === '') {
                $errors['nama'] = 'Nama wajib diisi.';
            }
            $sek = toInt($_POST['seksyen_id'] ?? 0) ?: null;
            if ($sek !== null && !isset($seksyen[$sek])) {
                $errors['seksyen_id'] = 'Seksyen tidak sah.';
            }
            if ($tab === 'pengusaha') {
                $tel = trim((string) ($_POST['no_telefon'] ?? ''));
                if ($tel !== '' && !preg_match('/^[0-9\-\+ ]{7,20}$/', $tel)) {
                    $errors['no_telefon'] = 'No. telefon tidak sah.';
                }
                $data = ['kod_pengusaha' => $code, 'nama_pengusaha' => $name, 'no_pendaftaran' => mb_substr(trim((string) ($_POST['no_pendaftaran'] ?? '')), 0, 50) ?: null,
                    'pegawai_hubungan' => mb_substr(trim((string) ($_POST['pegawai_hubungan'] ?? '')), 0, 100) ?: null, 'no_telefon' => $tel ?: null, 'seksyen_id' => $sek];
            } elseif ($tab === 'pusat') {
                $cap = ksNumber($_POST['kapasiti_tan'] ?? '');
                if (trim((string) ($_POST['kapasiti_tan'] ?? '')) !== '' && ($cap === null || $cap < 0)) {
                    $errors['kapasiti_tan'] = 'Kapasiti mesti nombor positif.';
                }
                $status = (string) ($_POST['status_operasi'] ?? '');
                if (!in_array($status, ['Beroperasi', 'Ditutup Sementara', 'Tidak Aktif'], true)) {
                    $errors['status_operasi'] = 'Pilih status operasi.';
                }
                $data = ['kod_pusat' => $code, 'nama_pusat' => $name, 'seksyen_id' => $sek, 'alamat' => mb_substr(trim((string) ($_POST['alamat'] ?? '')), 0, 255) ?: null,
                    'no_telefon' => mb_substr(trim((string) ($_POST['no_telefon'] ?? '')), 0, 20) ?: null, 'kapasiti_tan' => $cap, 'status_operasi' => $status];
            } else {
                $factor = ksNumber($_POST['faktor_co2'] ?? '');
                if ($factor === null || $factor < 0 || $factor > 50) {
                    $errors['faktor_co2'] = 'Faktor CO2 mesti antara 0 dan 50 kg CO2e/kg.';
                }
                $data = ['kod_bahan' => $code, 'nama_bahan' => $name, 'faktor_co2' => $factor];
            }

            if ($errors === []) {
                if ($id) {
                    $st = $db->prepare("SELECT * FROM {$T['table']} WHERE {$T['pk']} = :id");
                    $st->execute(['id' => $id]);
                    $old = $st->fetch() ?: [];
                    $set = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($data)));
                    $db->prepare("UPDATE {$T['table']} SET {$set} WHERE {$T['pk']} = :id")->execute($data + ['id' => $id]);
                    audit('UPDATED', $T['table'], $id, array_intersect_key($old, $data), $data);
                } else {
                    $cols = array_keys($data);
                    $db->prepare("INSERT INTO {$T['table']} (" . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')')->execute($data);
                    audit('CREATED', $T['table'], (int) $db->lastInsertId(), null, $data);
                }
                setFlash('success', "{$T['label']} {$code} disimpan.");
                redirect($self, 303);
            }
            $edit = $id;
        }

        // Senarai
        $rows = $tab !== 'akaun' ? [] : ( $db->query('SELECT pp.users_id, u.fullname, u.myID, u.email, r.ref_role_code, rt.ref_role_type_description, g.nama_pengusaha, pp.created_at
                FROM ks_pengguna_pengusaha pp JOIN users u ON u.users_id = pp.users_id JOIN ks_pengusaha g ON g.pengusaha_id = pp.pengusaha_id
                LEFT JOIN ref_role r ON r.ref_role_id = u.ref_role_id LEFT JOIN ref_role_type rt ON rt.ref_role_type_id = u.ref_role_type_id
                ORDER BY g.nama_pengusaha, u.fullname')->fetchAll());
        // Pengusaha/pusat/bahan: FETCH_UNIQUE membuang lajur kunci; masukkan semula
        if ($tab !== 'akaun') {
            $source = match ($tab) { 'pengusaha' => KsData::pengusaha(false), 'pusat' => KsData::pusat(), default => KsData::bahan(false) };
            $rows = [];
            foreach ($source as $pk => $r) {
                $rows[] = [$T['pk'] => $pk] + $r;
            }
        }
        $form = [];
        foreach ($rows as $r) {
            if ($tab !== 'akaun' && (int) $r[$T['pk']] === $edit) {
                $form = $r;
            }
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $form = array_merge($form, array_map('strval', array_filter($_POST, 'is_string')));
            $form[$T['code']] = $_POST['kod'] ?? '';
            $form[['pengusaha' => 'nama_pengusaha', 'pusat' => 'nama_pusat', 'bahan' => 'nama_bahan', 'akaun' => 'nama'][$tab]] = $_POST['nama'] ?? '';
        }

        // Akaun: pengguna yang boleh dipautkan (belum dipautkan, bukan SUPERADMIN)
        $users = [];
        if ($tab === 'akaun') {
            foreach ($db->query("SELECT u.users_id, u.fullname, u.myID, r.ref_role_code FROM users u LEFT JOIN ref_role r ON r.ref_role_id = u.ref_role_id
                WHERE u.users_id NOT IN (SELECT users_id FROM ks_pengguna_pengusaha) AND COALESCE(r.ref_role_code, '') <> 'SUPERADMIN' ORDER BY u.fullname") as $u) {
                $users[$u['users_id']] = $u['fullname'] . ' (' . ($u['ref_role_code'] ?? '—') . ')';
            }
        }

        return [
            'tab'       => $tab,
            'T'         => $T,
            'rows'      => $rows,
            'used'      => $used,
            'form'      => $form,
            'edit'      => $edit,
            'errors'    => $errors,
            'seksyen'   => $seksyen,
            'users'     => $users,
            'pengusaha' => KsData::pengusahaOptions(),
            'flash'     => pullFlash(),
        ];
    }
}

if (!function_exists('ksReferenceAccount')) {
    /** Paut (pautkan) atau buang (nyahpaut) akaun pengguna kepada pengusaha. */
    function ksReferenceAccount(array $post): void
    {
        $db = db();
        $uid = toInt($post['users_id'] ?? 0);
        if (isset($post['nyahpaut'])) {
            $db->prepare('DELETE FROM ks_pengguna_pengusaha WHERE users_id = :u')->execute(['u' => $uid]);
            audit('DELETED', 'ks_pengguna_pengusaha', $uid, ['users_id' => $uid], null);
            setFlash('success', 'Pautan akaun dibuang. Pengguna itu tidak lagi melihat rekod pengusaha.');

            return;
        }
        $gid = toInt($post['pengusaha_id'] ?? 0);
        $st = $db->prepare("SELECT r.ref_role_code FROM users u LEFT JOIN ref_role r ON r.ref_role_id = u.ref_role_id WHERE u.users_id = :u");
        $st->execute(['u' => $uid]);
        $role = $st->fetchColumn();
        if ($role === false || $role === 'SUPERADMIN' || !isset(KsData::pengusahaOptions()[$gid])) {
            setFlash('error', 'Pilih pengguna (bukan Superadmin) dan pengusaha yang aktif.');

            return;
        }
        $db->prepare('INSERT INTO ks_pengguna_pengusaha (users_id, pengusaha_id, created_by) VALUES (:u, :g, :c)
            ON DUPLICATE KEY UPDATE pengusaha_id = VALUES(pengusaha_id)')->execute(['u' => $uid, 'g' => $gid, 'c' => currentUserId()]);
        audit('CREATED', 'ks_pengguna_pengusaha', $uid, null, ['pengusaha_id' => $gid]);
        setFlash('success', 'Akaun dipautkan. Pengguna itu kini melihat dan menghantar rekod pengusaha tersebut sahaja.');
    }
}
