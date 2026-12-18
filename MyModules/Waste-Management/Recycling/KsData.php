<?php
declare(strict_types=1);

/**
 * KsData: data rujukan dan fungsi data yang dikongsi oleh halaman Kitar Semula.
 * Query sahaja (prepared statement). Tiada HTML.
 */

require_once __DIR__ . '/KsRules.php';

final class KsData
{
    /** @return array<int,array<string,mixed>> bahan_id => baris */
    public static function bahan(bool $activeOnly = true): array
    {
        return db()->query('SELECT bahan_id, kod_bahan, nama_bahan, faktor_co2, aktif FROM ks_jenis_bahan'
            . ($activeOnly ? ' WHERE aktif = 1' : '') . ' ORDER BY bahan_id')->fetchAll(PDO::FETCH_UNIQUE);
    }

    /** @return array<int,array<string,mixed>> pusat_id => baris (dengan seksyen dan zon) */
    public static function pusat(): array
    {
        return db()->query('SELECT p.pusat_id, p.kod_pusat, p.nama_pusat, p.seksyen_id, p.alamat, p.no_telefon, p.kapasiti_tan, p.status_operasi,
                s.kod_seksyen, s.zon_pentadbiran
            FROM ks_pusat p LEFT JOIN ks_seksyen s ON s.seksyen_id = p.seksyen_id ORDER BY p.kod_pusat')->fetchAll(PDO::FETCH_UNIQUE);
    }

    /** @return array<int,array<string,mixed>> pengusaha_id => baris */
    public static function pengusaha(bool $activeOnly = true): array
    {
        return db()->query('SELECT p.pengusaha_id, p.kod_pengusaha, p.nama_pengusaha, p.no_pendaftaran, p.pegawai_hubungan, p.no_telefon, p.seksyen_id, p.aktif,
                s.kod_seksyen
            FROM ks_pengusaha p LEFT JOIN ks_seksyen s ON s.seksyen_id = p.seksyen_id'
            . ($activeOnly ? ' WHERE p.aktif = 1' : '') . ' ORDER BY p.nama_pengusaha')->fetchAll(PDO::FETCH_UNIQUE);
    }

    /** @return array<int,array<string,mixed>> seksyen_id => baris */
    public static function seksyen(): array
    {
        return db()->query('SELECT seksyen_id, kod_seksyen, nama_kawasan, zon_pentadbiran FROM ks_seksyen ORDER BY zon_pentadbiran, kod_seksyen')->fetchAll(PDO::FETCH_UNIQUE);
    }

    /** @return string[] */
    public static function zon(): array
    {
        return db()->query('SELECT DISTINCT zon_pentadbiran FROM ks_seksyen ORDER BY 1')->fetchAll(PDO::FETCH_COLUMN);
    }

    /* ---------- Senarai untuk <select> (nilai => label) ---------- */

    public static function bahanOptions(bool $activeOnly = true): array
    {
        return array_map(static fn (array $b): string => $b['nama_bahan'], self::bahan($activeOnly));
    }

    public static function pusatOptions(bool $operatingOnly = false): array
    {
        $out = [];
        foreach (self::pusat() as $id => $p) {
            if (!$operatingOnly || $p['status_operasi'] === 'Beroperasi') {
                $out[$id] = $p['kod_pusat'] . ' – ' . $p['nama_pusat'];
            }
        }

        return $out;
    }

    public static function pengusahaOptions(bool $activeOnly = true): array
    {
        return array_map(static fn (array $p): string => $p['nama_pengusaha'], self::pengusaha($activeOnly));
    }

    public static function seksyenOptions(): array
    {
        return array_map(static fn (array $s): string => $s['nama_kawasan'] . ' (' . $s['zon_pentadbiran'] . ')', self::seksyen());
    }

    /**
     * Baki bahan di pusat yang belum dijual (rekod bukan Draf): berat diterima - berat dijual.
     * $exceptOutput: abaikan jualan ini (semasa menyunting).
     *
     * @return array<int,array<int,float>> [pusat_id][bahan_id] => kg
     */
    public static function stock(int $exceptOutput = 0): array
    {
        $out = [];
        $q = db()->query("SELECT t.pusat_id, i.bahan_id, SUM(i.berat_diterima_kg) kg
            FROM ks_penerimaan t JOIN ks_penerimaan_item i ON i.penerimaan_id = t.penerimaan_id
            WHERE t.status <> 'Draf' GROUP BY t.pusat_id, i.bahan_id");
        foreach ($q as $r) {
            $out[(int) $r['pusat_id']][(int) $r['bahan_id']] = (float) $r['kg'];
        }
        $st = db()->prepare("SELECT pusat_id, bahan_id, SUM(berat_kg) kg FROM ks_output
            WHERE status <> 'Draf' AND output_id <> :id GROUP BY pusat_id, bahan_id");
        $st->execute(['id' => $exceptOutput]);
        foreach ($st as $r) {
            $out[(int) $r['pusat_id']][(int) $r['bahan_id']] = ($out[(int) $r['pusat_id']][(int) $r['bahan_id']] ?? 0.0) - (float) $r['kg'];
        }

        return $out;
    }

    /**
     * Simpan lampiran daripada $_FILES[$field] (berbilang fail) bagi satu penerimaan.
     *
     * @return array{0:string[],1:string[]} [nama fail disimpan, mesej ralat]
     */
    public static function saveAttachments(string $field, int $receiptId, string $type): array
    {
        $saved = [];
        $errors = [];
        $f = $_FILES[$field] ?? null;
        if (!is_array($f) || !is_array($f['name'] ?? null)) {
            return [$saved, $errors];
        }
        foreach (array_keys($f['name']) as $i) {
            if ((int) $f['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $original = mb_substr(basename((string) $f['name'][$i]), 0, 200);
            if ((int) $f['error'][$i] !== UPLOAD_ERR_OK) {
                $errors[] = "{$original}: gagal dimuat naik.";
                continue;
            }
            if ((int) $f['size'][$i] > KS_SAIZ_FAIL) {
                $errors[] = "{$original}: melebihi had " . (KS_SAIZ_FAIL / 1048576) . ' MB.';
                continue;
            }
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            if (!isset(KS_JENIS_FAIL[$ext])) {
                $errors[] = "{$original}: hanya JPG, PNG atau PDF dibenarkan.";
                continue;
            }
            $mime = KS_JENIS_FAIL[$ext];
            if (function_exists('finfo_open')) {
                $mime = (string) finfo_file(finfo_open(FILEINFO_MIME_TYPE), (string) $f['tmp_name'][$i]);
                if (!in_array($mime, KS_JENIS_FAIL, true)) {
                    $errors[] = "{$original}: kandungan fail bukan JPG, PNG atau PDF.";
                    continue;
                }
            }
            $sub = date('Y');
            $dir = UPLOAD_PATH . '/' . KS_FOLDER_FAIL . '/' . $sub;
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                $errors[] = "{$original}: folder simpanan tidak dapat dicipta.";
                continue;
            }
            $name = bin2hex(random_bytes(12)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            if (!move_uploaded_file((string) $f['tmp_name'][$i], $dir . '/' . $name)) {
                $errors[] = "{$original}: gagal disimpan di pelayan.";
                continue;
            }
            db()->prepare('INSERT INTO ks_dokumen (penerimaan_id, jenis, nama_asal, nama_simpan, mime, saiz_bait, dimuat_naik_oleh)
                VALUES (:p, :j, :n, :s, :m, :b, :u)')->execute([
                'p' => $receiptId, 'j' => $type, 'n' => $original, 's' => $sub . '/' . $name,
                'm' => $mime, 'b' => (int) $f['size'][$i], 'u' => currentUserId(),
            ]);
            $saved[] = $original;
        }

        return [$saved, $errors];
    }

    /** @return array<int,array<string,mixed>> */
    public static function attachments(int $receiptId): array
    {
        $st = db()->prepare('SELECT d.*, u.fullname FROM ks_dokumen d LEFT JOIN users u ON u.users_id = d.dimuat_naik_oleh
            WHERE d.penerimaan_id = :id ORDER BY d.dokumen_id');
        $st->execute(['id' => $receiptId]);

        return $st->fetchAll();
    }

    /** Padam lampiran (fail dan baris). */
    public static function deleteAttachment(array $doc): void
    {
        $path = UPLOAD_PATH . '/' . KS_FOLDER_FAIL . '/' . $doc['nama_simpan'];
        if (is_file($path)) {
            @unlink($path);
        }
        db()->prepare('DELETE FROM ks_dokumen WHERE dokumen_id = :id')->execute(['id' => $doc['dokumen_id']]);
    }

    /**
     * Sejarah rekod daripada jadual audits ISISA (paling lama dahulu).
     *
     * @return array<int,array{event:string,at:string,who:string,note:string}>
     */
    public static function history(string $table, int $id): array
    {
        $st = db()->prepare('SELECT a.event, a.created_at, a.new_values, u.fullname FROM audits a
            LEFT JOIN users u ON u.users_id = a.user_id
            WHERE a.auditable_type = :t AND a.auditable_id = :id ORDER BY a.audit_id');
        $st->execute(['t' => $table, 'id' => $id]);
        $out = [];
        foreach ($st as $r) {
            $new = json_decode((string) $r['new_values'], true) ?: [];
            $out[] = ['event' => (string) $r['event'], 'at' => (string) $r['created_at'], 'who' => (string) ($r['fullname'] ?? 'Sistem'),
                'note' => (string) ($new['ulasan_semakan'] ?? $new['catatan_tindakan'] ?? '')];
        }

        return $out;
    }

    /** Label sejarah bagi event audit */
    public static function eventLabel(string $event): string
    {
        return [
            'CREATED' => 'Dicipta', 'UPDATED' => 'Dikemas kini', 'DELETED' => 'Dipadam', 'SUBMITTED' => 'Dihantar',
            'VERIFIED' => 'Disahkan', 'RETURNED' => 'Dikembalikan untuk pembetulan', 'REOPENED' => 'Dibuka semula',
            'PAID' => 'Bayaran direkod', 'CANCELLED' => 'Dibatalkan',
        ][$event] ?? ucfirst(strtolower($event));
    }
}
