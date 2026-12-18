<?php
declare(strict_types=1);

/**
 * MapController: logik "Lokasi Kitar Semula" (Map.php), Pegawai JKAKS sahaja.
 * Urus lokasi yang dipaparkan pada peta Ringkasan (tambah, ubah, sembunyi / papar, padam).
 * Klik peta untuk mengisi latitud dan longitud.
 */

require_once dirname(__DIR__) . '/KsData.php';

const KS_MAP_PER_PAGE = 25;

if (!function_exists('handleKsMap')) {
    /** @return array<string,mixed> */
    function handleKsMap(): array
    {
        $self = routeUrl('waste-recycling-map');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['ks_try'])) {
            ksHandleTry($self);
        }
        ksRequire('ADMIN');
        $db = db();
        $edit = toInt($_GET['edit'] ?? 0);
        $errors = [];
        $categories = $db->query('SELECT DISTINCT kategori FROM ks_lokasi ORDER BY kategori')->fetchAll(PDO::FETCH_COLUMN);
        $find = static function (int $id) use ($db): ?array {
            $st = $db->prepare('SELECT * FROM ks_lokasi WHERE lokasi_id = :id');
            $st->execute(['id' => $id]);

            return $st->fetch() ?: null;
        };

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $id = toInt($_POST['id'] ?? 0);
            $old = $id ? $find($id) : null;
            if (isset($_POST['padam']) && $old) {
                $db->prepare('DELETE FROM ks_lokasi WHERE lokasi_id = :id')->execute(['id' => $id]);
                audit('DELETED', 'ks_lokasi', $id, ['nama' => $old['nama']], null);
                setFlash('success', "Lokasi {$old['nama']} dipadam.");
                redirect($self, 303);
            }
            if (isset($_POST['nyahaktif']) && $old) {
                $db->prepare('UPDATE ks_lokasi SET aktif = 1 - aktif WHERE lokasi_id = :id')->execute(['id' => $id]);
                audit('UPDATED', 'ks_lokasi', $id, ['aktif' => (int) $old['aktif']], ['aktif' => 1 - (int) $old['aktif']]);
                setFlash('success', (int) $old['aktif'] ? "Lokasi {$old['nama']} disembunyikan daripada peta." : "Lokasi {$old['nama']} dipaparkan semula.");
                redirect(routeUrl('waste-recycling-map', ['edit' => $id]), 303);
            }
            $in = [
                'nama'       => mb_substr(trim((string) ($_POST['nama'] ?? '')), 0, 150),
                'kategori'   => mb_substr(trim((string) (($_POST['kategori'] ?? '') === '__baru' ? ($_POST['kategori_baru'] ?? '') : ($_POST['kategori'] ?? ''))), 0, 80),
                'alamat'     => mb_substr(trim((string) ($_POST['alamat'] ?? '')), 0, 255),
                'keterangan' => mb_substr(trim((string) ($_POST['keterangan'] ?? '')), 0, 2000),
                'lat'        => ksNumber($_POST['lat'] ?? ''),
                'lng'        => ksNumber($_POST['lng'] ?? ''),
            ];
            if ($in['nama'] === '') {
                $errors['nama'] = 'Nama lokasi wajib diisi.';
            }
            if ($in['kategori'] === '') {
                $errors['kategori'] = 'Pilih atau isi kategori.';
            }
            // Had kasar Selangor / Lembah Klang supaya koordinat tidak tersalah (cth. lat dan lng tertukar)
            if ($in['lat'] === null || $in['lat'] < 2.5 || $in['lat'] > 3.9) {
                $errors['lat'] = 'Latitud mesti antara 2.5 dan 3.9 (Selangor). Klik pada peta untuk mengisi.';
            }
            if ($in['lng'] === null || $in['lng'] < 100.8 || $in['lng'] > 102.0) {
                $errors['lng'] = 'Longitud mesti antara 100.8 dan 102.0.';
            }
            if ($errors === []) {
                $data = ['nama' => $in['nama'], 'kategori' => $in['kategori'], 'alamat' => $in['alamat'] ?: null, 'keterangan' => $in['keterangan'] ?: null, 'lat' => $in['lat'], 'lng' => $in['lng']];
                if ($old) {
                    $db->prepare('UPDATE ks_lokasi SET nama = :nama, kategori = :kategori, alamat = :alamat, keterangan = :keterangan, lat = :lat, lng = :lng WHERE lokasi_id = :id')->execute($data + ['id' => $id]);
                    audit('UPDATED', 'ks_lokasi', $id, array_intersect_key($old, $data), $data);
                } else {
                    $db->prepare('INSERT INTO ks_lokasi (nama, kategori, alamat, keterangan, lat, lng) VALUES (:nama, :kategori, :alamat, :keterangan, :lat, :lng)')->execute($data);
                    audit('CREATED', 'ks_lokasi', (int) $db->lastInsertId(), null, $data);
                }
                setFlash('success', "Lokasi {$in['nama']} disimpan dan dipaparkan di peta Ringkasan.");
                redirect($self, 303);
            }
            $edit = $id;
        }

        $q = mb_substr(trim((string) ($_GET['cari'] ?? '')), 0, 60);
        $cat = in_array($_GET['kategori'] ?? '', $categories, true) ? (string) $_GET['kategori'] : '';
        $w = ['1=1'];
        $p = [];
        if ($q !== '') {
            $w[] = '(nama LIKE :q1 OR alamat LIKE :q2 OR keterangan LIKE :q3)';
            $p['q1'] = $p['q2'] = $p['q3'] = "%{$q}%";
        }
        if ($cat !== '') {
            $w[] = 'kategori = :k';
            $p['k'] = $cat;
        }
        $where = implode(' AND ', $w);
        $st = $db->prepare("SELECT COUNT(*) FROM ks_lokasi WHERE {$where}");
        $st->execute($p);
        $pg = paginate((int) $st->fetchColumn(), currentPage(), KS_MAP_PER_PAGE);
        $st = $db->prepare("SELECT * FROM ks_lokasi WHERE {$where} ORDER BY kategori, nama LIMIT " . (int) $pg['per_page'] . ' OFFSET ' . (int) $pg['offset']);
        $st->execute($p);

        $form = ['lokasi_id' => 0, 'nama' => '', 'kategori' => '', 'alamat' => '', 'keterangan' => '', 'lat' => '', 'lng' => '', 'aktif' => 1];
        if ($edit && ($row = $find($edit))) {
            $form = $row;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $form = array_merge($form, array_map('strval', array_intersect_key($_POST, $form)));
        }
        $points = array_map(static fn (array $r): array => ['nama' => $r['nama'], 'kategori' => $r['kategori'], 'alamat' => $r['alamat'], 'keterangan' => $r['keterangan'], 'lat' => (float) $r['lat'], 'lng' => (float) $r['lng']],
            $db->query('SELECT * FROM ks_lokasi WHERE aktif = 1')->fetchAll());

        return [
            'rows'       => $st->fetchAll(),
            'page'       => $pg,
            'q'          => $q,
            'cat'        => $cat,
            'categories' => $categories,
            'form'       => $form,
            'errors'     => $errors,
            'points'     => $points,
            'flash'      => pullFlash(),
        ];
    }
}
