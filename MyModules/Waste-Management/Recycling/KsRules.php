<?php
declare(strict_types=1);

/**
 * KsRules: peraturan modul Kitar Semula (siapa boleh buat apa, status, tarikh akhir, format).
 * Digunakan oleh semua halaman modul. Tiada HTML di sini kecuali lencana kecil.
 *
 * Aliran (maklum balas JKAKS):
 *   Pengusaha simpan Draf -> Hantar -> JKAKS Sahkan, atau Kembalikan (Perlu Pembetulan) -> Pengusaha betulkan dan hantar semula.
 *
 * Peranan (dipersetujui 15/12/2026):
 *   SUPERADMIN, ADMIN, REVIEWER = Pegawai JKAKS (ADMIN): lihat semua, sahkan, kompaun, rujukan, sisa bulanan.
 *   APPROVER                    = Pengurusan Atasan (PENGURUSAN): ringkasan dan laporan sahaja (data disahkan).
 *   Pengguna yang dipautkan kepada pengusaha dalam ks_pengguna_pengusaha (biasanya USERS jenis Kontraktor)
 *                               = Pengusaha (PENGUSAHA): rekod syarikatnya sahaja.
 *   SUPERADMIN boleh mencuba halaman sebagai Pengusaha atau Pengurusan (KS_TRY), seperti modul Sisa Binaan.
 */

/** Kategori kutipan (JKAKS 03/12/2026) => label pendek */
const KS_KATEGORI = [
    'Pusat Kitar Semula (PKS)' => 'PKS',
    'Bin Point'                => 'Bin Point',
    'Program'                  => 'Program',
    'Door to Door (Landed)'    => 'DTD (Landed)',
    'Kampung Tradisi'          => 'Kampung Tradisi',
    'Strata'                   => 'Strata',
];
const KS_JENIS_DOKUMEN = ['resit' => 'Resit / tiket timbang', 'laporan' => 'Laporan asal pengusaha', 'lain' => 'Dokumen lain'];
const KS_STATUS = ['Draf', 'Dihantar', 'Disahkan', 'Perlu Pembetulan'];
const KS_JENIS_DATA = ['Sebenar', 'Anggaran'];

/** Kesalahan kompaun: cadangan awal, untuk disahkan dengan JKAKS / Undang-undang Kecil MBSA */
const KS_KESALAHAN = [
    'Gagal menghantar data / laporan bulanan',
    'Lewat menghantar data / laporan bulanan',
    'Beroperasi tanpa lesen / permit yang sah',
    'Melanggar syarat lesen / permit',
    'Tidak mengasingkan sisa di punca',
    'Membuang / menyimpan sisa di tempat tidak dibenarkan',
    'Lain-lain',
];
const KS_STATUS_KOMPAUN = ['Belum dibayar', 'Dibayar', 'Dibatalkan'];
const KS_HARI_BAYAR_KOMPAUN = 14;

/** Data sesuatu tempoh mesti dihantar sebelum hari terakhir bulan berikutnya (maklum balas klien 23/11/2026) */
const KS_BULAN_TANGGUH = 1;
/** Rekod Dihantar yang belum disahkan selepas sekian hari dianggap tertunggak (Analisis) */
const KS_HARI_TERTUNGGAK = 7;
/** Analisis mula mengingatkan pengusaha sekian hari sebelum tarikh akhir */
const KS_HARI_PERINGATAN = 7;
/** Lampiran penerimaan */
const KS_SAIZ_FAIL = 5 * 1024 * 1024;
const KS_JENIS_FAIL = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'];
const KS_FOLDER_FAIL = 'kitar-semula';

/** Peranan yang boleh dicuba oleh SUPERADMIN. key => tajuk */
const KS_TRY = [
    'PENGUSAHA'  => 'Pengusaha (Kompleks PKNS Shah Alam)',
    'PENGURUSAN' => 'Pengurusan Atasan',
];
/** Pengusaha yang diwakili apabila SUPERADMIN mencuba sebagai Pengusaha */
const KS_TRY_PENGUSAHA = 'PGT-007';

const KS_BULAN = [1 => 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
const KS_BULAN_PENUH = [1 => 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];

const KS_RECORD_CHANGED = 'Rekod ini telah berubah sejak anda membukanya. Sila semak nilai terkini.';

if (!function_exists('ksKg')) {
    /* ---------------- Format ---------------- */

    function ksKg(float|string|null $kg, int $dp = 1): string
    {
        return $kg === null || $kg === '' ? '—' : number_format((float) $kg, $dp);
    }

    /** kg -> tan */
    function ksTan(float|string|null $kg, int $dp = 2): string
    {
        return $kg === null || $kg === '' ? '—' : number_format((float) $kg / 1000, $dp);
    }

    function ksRm(float|string|null $v): string
    {
        return $v === null || $v === '' ? '—' : 'RM ' . number_format((float) $v, 2);
    }

    function ksDate(?string $d): string
    {
        if (!$d) {
            return '—';
        }
        $t = strtotime(substr($d, 0, 10));

        return date('j', $t) . ' ' . KS_BULAN[(int) date('n', $t)] . ' ' . date('Y', $t);
    }

    function ksDateTime(?string $d): string
    {
        return $d ? ksDate($d) . ', ' . date('g:i A', strtotime($d)) : '—';
    }

    /** "1 Nov 2026 – 30 Nov 2026" atau satu tarikh */
    function ksPeriod(?string $from, ?string $to): string
    {
        if (!$from) {
            return '—';
        }

        return (!$to || $to === $from) ? ksDate($from) : ksDate($from) . ' – ' . ksDate($to);
    }

    /** "2026-11" -> "Nov 2026" */
    function ksMonth(string $ym, bool $full = false): string
    {
        [$y, $m] = explode('-', $ym);

        return ($full ? KS_BULAN_PENUH : KS_BULAN)[(int) $m] . ' ' . $y;
    }

    function ksPct(float $part, float $total, int $dp = 1): string
    {
        return $total > 0 ? number_format($part / $total * 100, $dp) . '%' : '—';
    }

    /** Input nombor (terima koma ribuan) -> float, atau null jika kosong / tidak sah */
    function ksNumber(mixed $v): ?float
    {
        $v = str_replace([',', ' '], '', trim((string) $v));

        return ($v === '' || !is_numeric($v)) ? null : (float) $v;
    }

    function ksValidDate(?string $d): bool
    {
        if (!$d) {
            return false;
        }
        $dt = DateTime::createFromFormat('!Y-m-d', $d);

        return $dt !== false && $dt->format('Y-m-d') === $d;
    }

    /** cth. KS-TRM-202611-00045 */
    function ksRef(string $prefix, int $id, string $date): string
    {
        return sprintf('%s-%s-%05d', $prefix, date('Ym', strtotime($date)), $id);
    }

    /* ---------------- Peranan ---------------- */

    /**
     * Siapa yang menggunakan halaman ini.
     *
     * @return array{key:string,title:string,trying:bool,name:string,user_id:int,pengusaha_id:?int,pengusaha:string}
     *         key: ADMIN, PENGURUSAN, PENGUSAHA atau '' (tiada akses)
     */
    function ksActor(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $role = (string) currentRole();
        $base = ['trying' => false, 'name' => userDisplayName(), 'user_id' => (int) currentUserId(), 'pengusaha_id' => null, 'pengusaha' => ''];

        if ($role === 'SUPERADMIN') {
            $try = (string) ($_SESSION['ks_try'] ?? '');
            if ($try === 'PENGURUSAN') {
                return $cache = ['key' => 'PENGURUSAN', 'title' => KS_TRY['PENGURUSAN'], 'trying' => true] + $base;
            }
            if ($try === 'PENGUSAHA') {
                $st = db()->prepare('SELECT pengusaha_id, nama_pengusaha FROM ks_pengusaha WHERE kod_pengusaha = :kod');
                $st->execute(['kod' => KS_TRY_PENGUSAHA]);
                $p = $st->fetch() ?: db()->query('SELECT pengusaha_id, nama_pengusaha FROM ks_pengusaha WHERE aktif = 1 ORDER BY pengusaha_id LIMIT 1')->fetch();
                if ($p) {
                    return $cache = ['key' => 'PENGUSAHA', 'title' => 'Pengusaha', 'trying' => true, 'pengusaha_id' => (int) $p['pengusaha_id'], 'pengusaha' => (string) $p['nama_pengusaha']] + $base;
                }
            }
        }

        // Akaun yang dipautkan kepada pengusaha
        $st = db()->prepare('SELECT p.pengusaha_id, p.nama_pengusaha FROM ks_pengguna_pengusaha pp
            JOIN ks_pengusaha p ON p.pengusaha_id = pp.pengusaha_id WHERE pp.users_id = :id');
        $st->execute(['id' => $base['user_id']]);
        if ($p = $st->fetch()) {
            return $cache = ['key' => 'PENGUSAHA', 'title' => 'Pengusaha', 'pengusaha_id' => (int) $p['pengusaha_id'], 'pengusaha' => (string) $p['nama_pengusaha']] + $base;
        }

        return $cache = match ($role) {
            'SUPERADMIN', 'ADMIN', 'REVIEWER' => ['key' => 'ADMIN', 'title' => 'Pegawai JKAKS'] + $base,
            'APPROVER'                        => ['key' => 'PENGURUSAN', 'title' => 'Pengurusan Atasan'] + $base,
            default                           => ['key' => '', 'title' => ''] + $base,
        };
    }

    /**
     * Pengguna mesti log masuk dan ada peranan dalam modul ini (dan salah satu $keys jika diberi).
     */
    function ksRequire(string ...$keys): array
    {
        requireAuth();
        $a = ksActor();
        if ($a['key'] === '') {
            respondError(403, 'Akaun anda belum dipautkan kepada modul Kitar Semula. Sila hubungi pentadbir JKAKS.');
        }
        if ($keys !== [] && !in_array($a['key'], $keys, true)) {
            respondError(403, 'Peranan anda tidak dibenarkan membuka halaman ini.');
        }

        return $a;
    }

    /** Pegawai JKAKS dan pengusaha boleh memasukkan data */
    function ksMayEdit(): bool
    {
        return in_array(ksActor()['key'], ['ADMIN', 'PENGUSAHA'], true);
    }

    /** Hanya Pegawai JKAKS boleh mengesahkan, mengurus kompaun dan rujukan */
    function ksIsAdmin(): bool
    {
        return ksActor()['key'] === 'ADMIN';
    }

    /** Pengurusan Atasan: ringkasan sahaja */
    function ksSummaryOnly(): bool
    {
        return ksActor()['key'] === 'PENGURUSAN';
    }

    /** Pengusaha: rekod syarikat sendiri sahaja */
    function ksOwnOnly(): bool
    {
        return ksActor()['key'] === 'PENGUSAHA';
    }

    /** Syarat SQL pemilikan bagi alias jadual: [sql, params] */
    function ksOwnSql(string $alias): array
    {
        if (!ksOwnOnly()) {
            return ['1=1', []];
        }

        return ["{$alias}.pengusaha_id = :own_pengusaha", ['own_pengusaha' => ksActor()['pengusaha_id']]];
    }

    function ksOwns(array $r): bool
    {
        return !ksOwnOnly() || (int) ($r['pengusaha_id'] ?? 0) === (int) ksActor()['pengusaha_id'];
    }

    /** Rekod boleh disunting semasa Draf atau Perlu Pembetulan, oleh pemiliknya */
    function ksMayEditRecord(array $r): bool
    {
        return ksMayEdit() && in_array($r['status'], ['Draf', 'Perlu Pembetulan'], true) && ksOwns($r);
    }

    /** SUPERADMIN: simpan peranan yang mahu dicuba. Redirect ke $back. */
    function ksHandleTry(string $back): never
    {
        if (isSuperadmin()) {
            $try = is_string($_POST['cuba_sebagai'] ?? null) ? $_POST['cuba_sebagai'] : '';
            $_SESSION['ks_try'] = isset(KS_TRY[$try]) ? $try : '';
            setFlash('info', isset(KS_TRY[$try]) ? 'Anda kini mencuba modul Kitar Semula sebagai ' . KS_TRY[$try] . '.' : 'Anda kini melihat sebagai Pegawai JKAKS.');
        }
        redirect($back, 303);
    }

    /* ---------------- Status & tarikh akhir ---------------- */

    /** @return array{0:string,1:string} [nama, warna lencana] */
    function ksStatus(string $s): array
    {
        return match ($s) {
            'Draf'             => ['Draf', 'neutral'],
            'Dihantar'         => ['Dihantar', 'warning'],
            'Disahkan'         => ['Disahkan', 'success'],
            'Perlu Pembetulan' => ['Perlu Pembetulan', 'danger'],
            default            => [$s, 'neutral'],
        };
    }

    function ksBadge(string $text, string $colour): string
    {
        return '<span class="badge-status badge-status-' . e($colour) . '"><i class="bi bi-circle-fill" style="font-size: 6px;" aria-hidden="true"></i>' . e($text) . '</span>';
    }

    function ksStatusBadge(string $s): string
    {
        [$name, $colour] = ksStatus($s);

        return ksBadge($name, $colour);
    }

    /** Hari terakhir bulan (tempoh tamat + KS_BULAN_TANGGUH bulan) */
    function ksDue(string $periodEnd): string
    {
        $d = new DateTime(substr($periodEnd, 0, 7) . '-01');
        $d->modify('+' . KS_BULAN_TANGGUH . ' month');

        return $d->format('Y-m-t');
    }

    /** Dihantar (atau masih belum dihantar) selepas tarikh akhir */
    function ksLate(array $r): bool
    {
        $end = $r['tempoh_tamat'] ?? null ?: ($r['tarikh'] ?? null);
        if (!$end) {
            return false;
        }
        $due  = ksDue($end) . ' 23:59:59';
        $sent = $r['tarikh_dihantar'] ?? null;

        return $sent ? $sent > $due : date('Y-m-d H:i:s') > $due;
    }

    /** Lencana penghantaran: Tepat masa / Lewat / Belum dihantar */
    function ksSentBadge(array $r): string
    {
        $late = ksLate($r);
        if (!empty($r['tarikh_dihantar'])) {
            return $late ? ksBadge('Lewat', 'warning') : ksBadge('Tepat masa', 'neutral');
        }

        return $late ? ksBadge('Belum dihantar (lewat)', 'danger') : ksBadge('Belum dihantar', 'neutral');
    }

    function ksDataBadge(string $s): string
    {
        return $s === 'Anggaran' ? ksBadge('Anggaran', 'warning') : '';
    }

    function ksCompoundOverdue(array $k): bool
    {
        return $k['status'] === 'Belum dibayar' && $k['tarikh_akhir_bayar'] < date('Y-m-d');
    }

    function ksCompoundBadge(array $k): string
    {
        if (ksCompoundOverdue($k)) {
            return ksBadge('Tertunggak', 'danger');
        }

        return ksBadge($k['status'], ['Belum dibayar' => 'warning', 'Dibayar' => 'success', 'Dibatalkan' => 'neutral'][$k['status']] ?? 'neutral');
    }

    /** Kelas input dan mesej ralat pelayan di bawahnya (untuk borang) */
    function ksInvalid(array $errors, string $key): string
    {
        return isset($errors[$key]) ? ' is-invalid' : '';
    }

    function ksError(array $errors, string $key): string
    {
        return isset($errors[$key]) ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>' : '';
    }

    /** <option> untuk <select>: $items = [nilai => label] */
    function ksOptions(array $items, mixed $selected, string $empty = '— Pilih —'): string
    {
        $html = $empty !== '' ? '<option value="">' . e($empty) . '</option>' : '';
        foreach ($items as $value => $label) {
            $html .= '<option value="' . e($value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . e($label) . '</option>';
        }

        return $html;
    }

    /** Mesej flash sebagai toastr (sama seperti halaman ISISA lain) */
    function ksFlashScript(array $flash): string
    {
        $js = '';
        foreach ($flash as $fl) {
            $type = in_array($fl['type'], ['success', 'error', 'warning', 'info'], true) ? $fl['type'] : 'info';
            $js  .= 'toastr[' . json_encode($type) . '](' . json_encode((string) $fl['message'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ');';
        }

        return '<script>window.addEventListener("load", function () {' . $js . '});</script>';
    }
}
