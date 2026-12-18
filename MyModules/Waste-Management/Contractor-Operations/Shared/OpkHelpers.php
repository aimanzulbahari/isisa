<?php

declare(strict_types=1);

/**
 * Modul Operasi & Kontraktor - fungsi dikongsi (semua halaman modul memuatkan fail ini).
 *
 * Kandungan:
 *  - Pemalar modul (jenis laporan, jenis sisa, toleransi berat ...)
 *  - Peranan modul (dipetakan kepada ref_role portal)
 *  - Format nombor / tarikh, senarai rujukan untuk dropdown
 *  - Enjin KPI kontrak (Dashboard, KPI & Prestasi, Analisis Pintar)
 *  - Muat naik dokumen (bukti, tiket timbang) ke storage/uploads/contractor-operations
 *
 * Pemetaan peranan (ref_role.ref_role_code):
 *   USERS      = Operator / Kontraktor  -> akaun dipautkan melalui opk_kontraktor.users_id;
 *                isi & hantar laporan kontraktornya sahaja
 *   REVIEWER   = Penyelia               -> semak laporan, isi Laporan Bulanan JKAKS
 *   APPROVER   = Pegawai MBSA           -> sahkan laporan & Laporan Bulanan JKAKS
 *   ADMIN / SUPERADMIN                  -> semua tindakan + urus data rujukan
 */

// ---------------------------------------------------------------
// Pemalar
// ---------------------------------------------------------------
const OPK_JENIS_LAPORAN   = ['Harian', 'Mingguan', 'Bulanan'];
const OPK_PREFIX_LAPORAN  = ['Harian' => 'OPK-HRN', 'Mingguan' => 'OPK-MGN', 'Bulanan' => 'OPK-BLN'];
const OPK_STATUS_LAPORAN  = ['Draf', 'Dihantar', 'Disemak', 'Disahkan', 'Perlu Pembetulan'];
const OPK_JENIS_SISA      = ['Domestik', 'Pukal', 'Kebun', 'Kitar Semula', 'Lain-lain'];
const OPK_JENIS_DOKUMEN   = ['bukti' => 'Bukti Bergambar', 'tiket' => 'Tiket Timbang', 'sokongan' => 'Dokumen Sokongan'];
const OPK_JENIS_KENDERAAN = ['Kompaktor', 'Armroll', 'Lori Terbuka', 'Tipper', 'Lori Kecil'];
const OPK_JENIS_FASILITI  = ['Tapak Pelupusan', 'Stesen Pemindahan', 'Pusat Kitar Semula', 'Fasiliti Kompos'];
const OPK_NAMA_BULAN      = [1 => 'Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
const OPK_NAMA_BULAN_PENUH = [1 => 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];

/** Bilangan hari selepas tamat tempoh untuk menghantar laporan */
const OPK_TEMPOH_HANTAR = ['Harian' => 1, 'Mingguan' => 3, 'Bulanan' => 7];
/** Beza berat kontraktor vs tiket timbang yang masih diterima (5%) */
const OPK_TOLERANSI_BERAT = 0.05;
/** Saiz maksimum setiap fail bukti / lampiran */
const OPK_SAIZ_FAIL_MAKS = 5 * 1024 * 1024;
/** Laporan Dihantar / Disemak lebih daripada ini (hari) dikira tertunggak */
const OPK_HARI_TERTUNGGAK = 3;
/** Jenis fail dibenarkan untuk bukti dan lampiran */
const OPK_JENIS_FAIL = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'];
/** Folder dalam storage/uploads */
const OPK_FOLDER_UPLOAD = 'contractor-operations';

const OPK_LABEL_KPI = [
    'kpi_tepat' => 'Ketepatan Laporan',
    'kpi_masa'  => 'Ketepatan Masa',
    'kpi_bukti' => 'Kelengkapan Bukti',
    'kpi_patuh' => 'Pematuhan Kontrak',
];

// ---------------------------------------------------------------
// Peranan
// ---------------------------------------------------------------

/** Kontraktor yang dipautkan kepada akaun USERS semasa (null jika tiada / bukan USERS). */
function opkContractorId(): ?int
{
    static $cache = [];
    $uid = currentUserId();
    if ($uid === null || !hasRole('USERS')) {
        return null;
    }
    if (!array_key_exists($uid, $cache)) {
        $st = db()->prepare('SELECT kontraktor_id FROM opk_kontraktor WHERE users_id = :u AND ref_status_id = :s ORDER BY kontraktor_id LIMIT 1');
        $st->execute(['u' => $uid, 's' => config('app.status')['ACTIVE']]);
        $id = $st->fetchColumn();
        $cache[$uid] = $id === false ? null : (int) $id;
    }
    return $cache[$uid];
}

/** Pengguna kontraktor hanya melihat data kontraktornya sendiri. */
function opkIsContractor(): bool
{
    return hasRole('USERS');
}

/** Boleh isi / sunting / hantar laporan operasi. */
function opkCanFill(): bool
{
    return isAdmin() || opkContractorId() !== null;
}

/** Boleh menyemak laporan (Penyelia). */
function opkCanReview(): bool
{
    return hasRole('SUPERADMIN', 'ADMIN', 'REVIEWER');
}

/** Boleh mengesahkan laporan sebagai rekod rasmi (Pegawai MBSA). */
function opkCanApprove(): bool
{
    return hasRole('SUPERADMIN', 'ADMIN', 'APPROVER');
}

/** Boleh menambah / mengubah data rujukan. */
function opkCanManageReference(): bool
{
    return isAdmin();
}

/** Label peranan modul untuk paparan. */
function opkRoleLabel(): string
{
    return match (true) {
        hasRole('SUPERADMIN', 'ADMIN') => 'Pentadbir (semak & sahkan)',
        hasRole('REVIEWER')            => 'Penyelia (semak)',
        hasRole('APPROVER')            => 'Pegawai MBSA (sahkan)',
        hasRole('USERS')               => 'Operator / Kontraktor',
        default                        => 'Paparan sahaja',
    };
}

/**
 * Pengguna kontraktor tanpa pautan kontraktor tidak boleh menggunakan modul.
 * Dipanggil di awal setiap controller Bahagian A.
 */
function opkRequireContractorLink(): void
{
    if (opkIsContractor() && opkContractorId() === null) {
        respondError(403, 'Akaun anda belum dipautkan kepada mana-mana kontraktor. Sila hubungi pentadbir JKAKS.');
    }
}

/** Halang tindakan jika syarat tidak dipenuhi (PRG ke halaman lain). */
function opkRequire(bool $allowed, string $backUrl, string $message = 'Peranan anda tidak dibenarkan melakukan tindakan ini.'): void
{
    if (!$allowed) {
        setFlash('error', $message);
        redirect($backUrl, 303);
    }
}

// ---------------------------------------------------------------
// Format & semakan input
// ---------------------------------------------------------------

function opkKg(mixed $kg, int $dp = 0): string
{
    return number_format((float) $kg, $dp);
}

function opkTan(mixed $kg, int $dp = 2): string
{
    return number_format((float) $kg / 1000, $dp);
}

function opkDate(?string $d): string
{
    return $d ? date('d/m/Y', strtotime($d)) : '-';
}

function opkDateTime(?string $d): string
{
    return $d ? date('d/m/Y H:i', strtotime($d)) : '-';
}

/** Peratus a/b, null jika b = 0 */
function opkPercent(float|int $a, float|int $b): ?float
{
    return $b > 0 ? $a / $b * 100 : null;
}

/** "2026-09" -> "Sep 2026" */
function opkMonthLabel(string $ym): string
{
    [$y, $m] = explode('-', $ym);
    return OPK_NAMA_BULAN[(int) $m] . ' ' . $y;
}

/** Nombor daripada input (terima koma ribuan). null jika kosong / tidak sah. */
function opkNumber(mixed $v): ?float
{
    $v = str_replace([',', ' '], '', trim((string) $v));
    return ($v === '' || !is_numeric($v)) ? null : (float) $v;
}

function opkValidDate(?string $d): bool
{
    if (!$d) {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}

/** Tarikh akhir penghantaran = tamat tempoh + bilangan hari mengikut jenis laporan */
function opkDueDate(string $jenis, string $tamat): string
{
    return date('Y-m-d', strtotime($tamat . ' +' . (OPK_TEMPOH_HANTAR[$jenis] ?? 1) . ' day'));
}

function opkReferenceNo(string $jenis, int $id, string $tarikh): string
{
    return sprintf('%s-%s-%05d', OPK_PREFIX_LAPORAN[$jenis], date('Ym', strtotime($tarikh)), $id);
}

/** Lencana status laporan (kelas badge portal). */
function opkStatusBadge(string $s): string
{
    $k = ['Draf' => 'neutral', 'Dihantar' => 'info', 'Disemak' => 'warning', 'Disahkan' => 'success',
          'Perlu Pembetulan' => 'danger', 'Menunggu Pengesahan' => 'info'][$s] ?? 'neutral';
    return '<span class="badge-status badge-status-' . $k . '">' . e($s) . '</span>';
}

/** Lewat jika dihantar selepas hari tarikh akhir (atau belum dihantar dan tarikh akhir telah lepas) */
function opkTimeliness(array $r): string
{
    $akhir = $r['tarikh_akhir'] . ' 23:59:59';
    if ($r['tarikh_dihantar']) {
        return $r['tarikh_dihantar'] <= $akhir
            ? '<span class="badge-status badge-status-neutral">Tepat masa</span>'
            : '<span class="badge-status badge-status-warning">Lewat</span>';
    }
    return date('Y-m-d H:i:s') > $akhir
        ? '<span class="badge-status badge-status-danger">Belum dihantar (lewat)</span>'
        : '<span class="badge-status badge-status-neutral">Belum dihantar</span>';
}

/** Laporan boleh disunting oleh pengguna semasa? */
function opkCanEditReport(array $r): bool
{
    if (!opkCanFill() || !in_array($r['status'], ['Draf', 'Perlu Pembetulan'], true)) {
        return false;
    }
    $own = opkContractorId();
    return $own === null || (int) $r['kontraktor_id'] === $own;
}

/** Pengguna semasa boleh melihat laporan ini? (kontraktor: laporan sendiri sahaja) */
function opkCanViewReport(array $r): bool
{
    return !opkIsContractor() || (int) $r['kontraktor_id'] === opkContractorId();
}

/** Mesej ralat medan (format Bootstrap). */
function opkFieldError(array $errors, string $key): string
{
    if (!isset($errors[$key])) {
        return '';
    }
    $msg = is_array($errors[$key]) ? implode('<br>', array_map('e', $errors[$key])) : e($errors[$key]);
    return '<div class="invalid-feedback d-block">' . $msg . '</div>';
}

/** <option> daripada senarai id => baris */
function opkOptions(array $items, mixed $selected, callable $label, string $empty = '-- Pilih --'): string
{
    $html = $empty !== '' ? '<option value="">' . e($empty) . '</option>' : '';
    foreach ($items as $id => $row) {
        $html .= '<option value="' . e($id) . '"' . ((string) $id === (string) $selected ? ' selected' : '') . '>' . e($label($row)) . '</option>';
    }
    return $html;
}

/** <option> daripada senarai teks */
function opkTextOptions(array $values, mixed $selected, string $empty = '-- Pilih --'): string
{
    return opkOptions(array_combine($values, $values), $selected, fn ($v) => $v, $empty);
}

/** Pautan halaman (pagination-isisa). */
function opkPagination(array $pg): string
{
    if ($pg['last'] <= 1) {
        return '';
    }
    $li = fn (string $cls, string $href, string $html, string $aria) =>
        '<li class="page-item' . $cls . '"><a class="page-link" href="' . e($href) . '" aria-label="' . e($aria) . '">' . $html . '</a></li>';
    $out = $li($pg['has_prev'] ? '' : ' disabled', pageUrl(max(1, $pg['current'] - 1)), '<i class="bi bi-chevron-left" aria-hidden="true"></i>', 'Halaman sebelumnya');
    foreach ($pg['pages'] as $n) {
        $out .= $li($n === $pg['current'] ? ' active' : '', pageUrl($n), (string) $n, 'Halaman ' . $n);
    }
    $out .= $li($pg['has_next'] ? '' : ' disabled', pageUrl(min($pg['last'], $pg['current'] + 1)), '<i class="bi bi-chevron-right" aria-hidden="true"></i>', 'Halaman seterusnya');
    return '<nav aria-label="Navigasi halaman jadual"><ul class="pagination pagination-isisa mb-0">' . $out . '</ul></nav>';
}

/** Jejak audit modul (jadual audits portal). */
function opkAudit(string $event, string $table, int $id, ?string $ref, string $detail = ''): void
{
    audit($event, $table, $id, null, array_filter(['no_rujukan' => $ref, 'butiran' => mb_substr($detail, 0, 255)], fn ($v) => $v !== null && $v !== ''));
}

/** Label Bahasa Melayu bagi kod audit modul. */
const OPK_LABEL_AUDIT = [
    'CREATED' => 'Dicipta', 'UPDATED' => 'Dikemas kini', 'DELETED' => 'Dipadam', 'SUBMITTED' => 'Dihantar',
    'REVIEWED' => 'Disemak', 'APPROVED' => 'Disahkan', 'RETURNED' => 'Dipulangkan untuk pembetulan',
    'STATUS_CHANGED' => 'Status diubah',
];

// ---------------------------------------------------------------
// Senarai rujukan (dropdown)
// ---------------------------------------------------------------

function opkContractors(bool $activeOnly = true): array
{
    $sql = 'SELECT * FROM opk_kontraktor' . ($activeOnly ? ' WHERE ref_status_id = 1' : '') . ' ORDER BY jenis DESC, kod_kontraktor';
    $out = [];
    foreach (db()->query($sql) as $r) {
        $out[(int) $r['kontraktor_id']] = $r;
    }
    return $out;
}

/** Kontraktor yang mempunyai laporan operasi atau kenderaan (untuk penapis senarai laporan). */
function opkOperatingContractors(): array
{
    $out = [];
    $own = opkContractorId();
    $sql = 'SELECT t.* FROM opk_kontraktor t
            WHERE t.ref_status_id = 1 AND (EXISTS (SELECT 1 FROM opk_kenderaan k WHERE k.kontraktor_id = t.kontraktor_id)
               OR EXISTS (SELECT 1 FROM opk_laporan l WHERE l.kontraktor_id = t.kontraktor_id))'
         . ($own !== null ? ' AND t.kontraktor_id = ' . $own : '')
         . ' ORDER BY t.jenis DESC, t.kod_kontraktor';
    foreach (db()->query($sql) as $r) {
        $out[(int) $r['kontraktor_id']] = $r;
    }
    return $out;
}

function opkVehicles(bool $activeOnly = true): array
{
    $out = [];
    foreach (db()->query('SELECT * FROM opk_kenderaan' . ($activeOnly ? ' WHERE ref_status_id = 1' : '') . ' ORDER BY no_plat') as $r) {
        $out[(int) $r['kenderaan_id']] = $r;
    }
    return $out;
}

function opkRoutes(bool $activeOnly = true): array
{
    $out = [];
    foreach (db()->query('SELECT * FROM opk_laluan' . ($activeOnly ? ' WHERE ref_status_id = 1' : '') . ' ORDER BY kod_laluan') as $r) {
        $out[(int) $r['laluan_id']] = $r;
    }
    return $out;
}

function opkFacilities(bool $activeOnly = true): array
{
    $out = [];
    foreach (db()->query('SELECT * FROM opk_fasiliti' . ($activeOnly ? ' WHERE ref_status_id = 1' : '') . ' ORDER BY kod_fasiliti') as $r) {
        $out[(int) $r['fasiliti_id']] = $r;
    }
    return $out;
}

function opkSections(): array
{
    $out = [];
    foreach (db()->query('SELECT * FROM opk_seksyen WHERE ref_status_id = 1 ORDER BY zon_pentadbiran, kod_seksyen') as $r) {
        $out[(int) $r['seksyen_id']] = $r;
    }
    return $out;
}

// ---------------------------------------------------------------
// Muat naik fail
// ---------------------------------------------------------------

/**
 * Semak & simpan fail berbilang daripada $_FILES[$field].
 * Fail disimpan dengan nama rawak dalam storage/uploads/contractor-operations/YYYY/.
 *
 * @return array{0: array<int,array{nama_asal:string,nama_simpan:string,mime:string,saiz:int}>, 1: string[]} [fail disimpan, ralat]
 */
function opkStoreUploads(string $field): array
{
    $saved = [];
    $errors = [];
    if (empty($_FILES[$field]['name'])) {
        return [$saved, $errors];
    }
    $f = $_FILES[$field];
    $names = (array) $f['name'];
    foreach (array_keys($names) as $i) {
        $err = is_array($f['error']) ? $f['error'][$i] : $f['error'];
        if ($err === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $orig = basename((string) $names[$i]);
        $tmp  = is_array($f['tmp_name']) ? $f['tmp_name'][$i] : $f['tmp_name'];
        $size = (int) (is_array($f['size']) ? $f['size'][$i] : $f['size']);
        if ($err !== UPLOAD_ERR_OK) {
            $errors[] = $orig . ': gagal dimuat naik (kod ' . $err . ').';
            continue;
        }
        if (!is_uploaded_file($tmp)) {
            $errors[] = $orig . ': muat naik tidak sah.';
            continue;
        }
        if ($size > OPK_SAIZ_FAIL_MAKS) {
            $errors[] = $orig . ': melebihi had ' . (OPK_SAIZ_FAIL_MAKS / 1048576) . ' MB.';
            continue;
        }
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!isset(OPK_JENIS_FAIL[$ext])) {
            $errors[] = $orig . ': hanya JPG, PNG atau PDF dibenarkan.';
            continue;
        }
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if ($mime !== OPK_JENIS_FAIL[$ext]) {
            $errors[] = $orig . ': kandungan fail bukan JPG/PNG/PDF.';
            continue;
        }
        $sub = OPK_FOLDER_UPLOAD . '/' . date('Y');
        $dir = UPLOAD_PATH . '/' . $sub;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            $errors[] = $orig . ': folder simpanan tidak dapat dicipta.';
            continue;
        }
        $name = bin2hex(random_bytes(12)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
            $errors[] = $orig . ': gagal disimpan di pelayan.';
            continue;
        }
        $saved[] = ['nama_asal' => mb_substr($orig, 0, 200), 'nama_simpan' => $sub . '/' . $name, 'mime' => $mime, 'saiz' => $size];
    }
    return [$saved, $errors];
}

/** Laluan fizikal fail yang disimpan (fail contoh data demo dalam Shared/sample-docs). */
function opkStoredFilePath(string $stored): ?string
{
    if (str_contains($stored, '..') || str_contains($stored, "\0")) {
        return null;
    }
    $path = str_starts_with($stored, 'contoh/')
        ? __DIR__ . '/sample-docs/' . basename($stored)
        : UPLOAD_PATH . '/' . $stored;
    return is_file($path) ? $path : null;
}

/** Padam fail yang disimpan (fail contoh tidak dipadam). */
function opkDeleteStoredFile(string $stored): void
{
    if (str_starts_with($stored, 'contoh/')) {
        return;
    }
    $path = opkStoredFilePath($stored);
    if ($path !== null) {
        @unlink($path);
    }
}

/** Hantar fail kepada pelayar (inline). */
function opkSendFile(string $path, string $mime, string $downloadName): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: inline; filename="' . str_replace(['"', "\r", "\n"], '', $downloadName) . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=600');
    readfile($path);
    exit;
}

// ---------------------------------------------------------------
// Enjin KPI kontrak
// ---------------------------------------------------------------
/*
 * Definisi 4 KPI kontrak:
 *  1. Ketepatan Masa     = laporan dihantar sebelum/pada tarikh akhir  /  laporan dihantar
 *  2. Kelengkapan Bukti  = laporan yang ada >=1 Tiket Timbang, >=1 Bukti Bergambar dan
 *                          SEMUA trip ada no. tiket + berat diterima fasiliti  /  laporan dihantar
 *  3. Ketepatan Laporan  = trip yang berat kontraktor berbeza <= OPK_TOLERANSI_BERAT daripada
 *                          berat tiket timbang fasiliti  /  trip yang ada tiket timbang
 *  4. Pematuhan Kontrak  = trip yang mematuhi syarat kontrak (kenderaan & laluan milik kontraktor,
 *                          berat <= kapasiti kenderaan, dalam tempoh kontrak & tempoh laporan)  /  semua trip
 */

/** Penapis KPI daripada $_GET. Pengguna kontraktor sentiasa ditapis kepada kontraktornya. */
function opkKpiFilter(array $src): array
{
    $dari   = opkValidDate($src['dari'] ?? '') ? $src['dari'] : date('Y') . '-01-01';
    $hingga = opkValidDate($src['hingga'] ?? '') ? $src['hingga'] : date('Y-m-d');
    if ($dari > $hingga) {
        [$dari, $hingga] = [$hingga, $dari];
    }
    return [
        'dari'          => $dari,
        'hingga'        => $hingga,
        'kontraktor_id' => opkContractorId() ?? (toInt($src['kontraktor_id'] ?? 0) ?: null),
        'jenis'         => in_array($src['jenis'] ?? '', OPK_JENIS_LAPORAN, true) ? $src['jenis'] : null,
        // Lalai: laporan disahkan sahaja (rekod rasmi untuk analisis & KPI)
        'sah'           => !isset($src['dari']) || !empty($src['sah']),
    ];
}

function opkKpiFilterText(array $f): string
{
    $s = [opkDate($f['dari']) . ' hingga ' . opkDate($f['hingga'])];
    if ($f['kontraktor_id']) {
        $s[] = 'Kontraktor: ' . (opkContractors(false)[$f['kontraktor_id']]['nama_kontraktor'] ?? '-');
    }
    if ($f['jenis']) {
        $s[] = 'Laporan ' . $f['jenis'];
    }
    $s[] = $f['sah'] ? 'Laporan disahkan sahaja' : 'Semua laporan dihantar';
    return implode(' | ', $s);
}

function opkKpiData(array $f): array
{
    $db = db();
    $w = ['l.tempoh_tamat BETWEEN ? AND ?'];
    $p = [$f['dari'], $f['hingga']];
    $w[] = $f['sah'] ? "l.status = 'Disahkan'" : "l.status IN ('Dihantar','Disemak','Disahkan')";
    if ($f['kontraktor_id']) {
        $w[] = 'l.kontraktor_id = ?';
        $p[] = $f['kontraktor_id'];
    }
    if ($f['jenis']) {
        $w[] = 'l.jenis_laporan = ?';
        $p[] = $f['jenis'];
    }
    $where = implode(' AND ', $w);

    // 1) Peringkat laporan: ketepatan masa & kelengkapan bukti
    $st = $db->prepare("SELECT l.laporan_id, l.kontraktor_id, DATE_FORMAT(l.tempoh_tamat,'%Y-%m') ym,
            (l.tarikh_dihantar IS NOT NULL AND l.tarikh_dihantar <= CONCAT(l.tarikh_akhir,' 23:59:59')) AS tepat_masa,
            (SELECT COUNT(*) FROM opk_dokumen d WHERE d.laporan_id=l.laporan_id AND d.jenis='Tiket Timbang') AS n_dok_tiket,
            (SELECT COUNT(*) FROM opk_dokumen d WHERE d.laporan_id=l.laporan_id AND d.jenis='Bukti Bergambar') AS n_dok_bukti,
            (SELECT COUNT(*) FROM opk_kutipan k WHERE k.laporan_id=l.laporan_id
                AND (k.no_tiket_timbang IS NULL OR k.no_tiket_timbang='' OR k.berat_diterima_kg IS NULL)) AS n_trip_tanpa_tiket
        FROM opk_laporan l WHERE $where");
    $st->execute($p);
    $rowsL = $st->fetchAll();

    // 2) Peringkat trip: berat, ketepatan laporan & pematuhan kontrak
    $tol = OPK_TOLERANSI_BERAT;
    $st = $db->prepare("SELECT l.kontraktor_id, DATE_FORMAT(l.tempoh_tamat,'%Y-%m') ym,
            COUNT(*) n_trip,
            SUM(k.berat_kutipan_kg) kutipan,
            SUM(k.berat_diterima_kg IS NOT NULL) n_bertiket,
            SUM(IF(k.berat_diterima_kg IS NOT NULL, k.berat_kutipan_kg, 0)) kutipan_bertiket,
            SUM(COALESCE(k.berat_diterima_kg,0)) diterima,
            SUM(k.berat_diterima_kg > 0 AND ABS(k.berat_kutipan_kg - k.berat_diterima_kg) <= $tol * k.berat_diterima_kg) n_tepat,
            SUM(v.kontraktor_id = l.kontraktor_id
                AND k.berat_kutipan_kg <= v.kapasiti_kg
                AND (k.laluan_id IS NULL OR la.kontraktor_id = l.kontraktor_id)
                AND k.tarikh BETWEEN l.tempoh_mula AND l.tempoh_tamat
                AND k.tarikh BETWEEN COALESCE(t.tarikh_mula,'1000-01-01') AND COALESCE(t.tarikh_tamat,'9999-12-31')) n_patuh,
            SUM(COALESCE(CAST(k.odometer_tamat AS SIGNED) - CAST(k.odometer_mula AS SIGNED), 0)) jarak_km
        FROM opk_kutipan k
        JOIN opk_laporan l ON l.laporan_id = k.laporan_id
        JOIN opk_kontraktor t ON t.kontraktor_id = l.kontraktor_id
        JOIN opk_kenderaan v ON v.kenderaan_id = k.kenderaan_id
        LEFT JOIN opk_laluan la ON la.laluan_id = k.laluan_id
        WHERE $where GROUP BY l.kontraktor_id, ym");
    $st->execute($p);
    $rowsT = $st->fetchAll();

    $empty = ['n_laporan' => 0, 'n_tepat_masa' => 0, 'n_lengkap' => 0, 'n_trip' => 0, 'kutipan' => 0, 'n_bertiket' => 0,
              'kutipan_bertiket' => 0, 'diterima' => 0, 'n_tepat' => 0, 'n_patuh' => 0, 'jarak_km' => 0];
    $total = $empty;
    $byKtr = [];
    $byMonth = [];
    for ($d = new DateTime(substr($f['dari'], 0, 7) . '-01'); $d->format('Y-m') <= substr($f['hingga'], 0, 7); $d->modify('+1 month')) {
        $byMonth[$d->format('Y-m')] = $empty;
    }
    foreach ($rowsL as $r) {
        $complete = $r['n_dok_tiket'] > 0 && $r['n_dok_bukti'] > 0 && (int) $r['n_trip_tanpa_tiket'] === 0;
        $k = (int) $r['kontraktor_id'];
        $byKtr[$k] ??= $empty;
        $byMonth[$r['ym']] ??= $empty;
        foreach ([&$total, &$byKtr[$k], &$byMonth[$r['ym']]] as &$t) {
            $t['n_laporan']++;
            $t['n_tepat_masa'] += (int) $r['tepat_masa'];
            $t['n_lengkap'] += (int) $complete;
        }
        unset($t);
    }
    foreach ($rowsT as $r) {
        $k = (int) $r['kontraktor_id'];
        $byKtr[$k] ??= $empty;
        $byMonth[$r['ym']] ??= $empty;
        foreach ([&$total, &$byKtr[$k], &$byMonth[$r['ym']]] as &$t) {
            foreach (['n_trip', 'kutipan', 'n_bertiket', 'kutipan_bertiket', 'diterima', 'n_tepat', 'n_patuh', 'jarak_km'] as $c) {
                $t[$c] += (float) $r[$c];
            }
        }
        unset($t);
    }
    ksort($byMonth);
    $total = opkAddKpi($total);
    foreach ($byKtr as &$v) {
        $v = opkAddKpi($v);
    }
    unset($v);
    foreach ($byMonth as &$v) {
        $v = opkAddKpi($v);
    }
    unset($v);
    return ['penapis' => $f, 'jumlah' => $total, 'ikut_kontraktor' => $byKtr, 'ikut_bulan' => $byMonth];
}

/** Tambah nilai peratus 4 KPI + KPI keseluruhan (purata) */
function opkAddKpi(array $t): array
{
    $t['kpi_masa']  = opkPercent($t['n_tepat_masa'], $t['n_laporan']);
    $t['kpi_bukti'] = opkPercent($t['n_lengkap'], $t['n_laporan']);
    $t['kpi_tepat'] = opkPercent($t['n_tepat'], $t['n_bertiket']);
    $t['kpi_patuh'] = opkPercent($t['n_patuh'], $t['n_trip']);
    $have = array_filter([$t['kpi_masa'], $t['kpi_bukti'], $t['kpi_tepat'], $t['kpi_patuh']], fn ($v) => $v !== null);
    $t['kpi_purata'] = $have ? array_sum($have) / count($have) : null;
    // Perbezaan berat bagi trip yang ada tiket timbang (positif = kontraktor lapor lebih)
    $t['beza_kg'] = $t['kutipan_bertiket'] - $t['diterima'];
    $t['beza_peratus'] = $t['diterima'] > 0 ? $t['beza_kg'] / $t['diterima'] * 100 : null;
    return $t;
}

/** Bar KPI berwarna mengikut sasaran */
function opkKpiBar(?float $value, float $target): string
{
    if ($value === null) {
        return '<span class="text-muted">-</span>';
    }
    $cls = $value >= $target ? 'ok' : ($value >= $target - 10 ? 'warn' : 'bad');
    return '<span class="opk-kpiwrap"><span class="opk-kpibar opk-kpibar-' . $cls . '" title="Sasaran ' . number_format($target, 0) . '%">'
        . '<span class="opk-fill" style="width:' . max(0, min(100, $value)) . '%"></span><em style="left:' . $target . '%"></em></span>'
        . '<b class="opk-kpival tabular-nums">' . number_format($value, 1) . '%</b></span>';
}

// ---------------------------------------------------------------
// Komponen paparan
// ---------------------------------------------------------------

/** Kad statistik ringkas (gaya portal) */
function opkStatCard(string $icon, string $value, string $label, string $note = '', int $delay = 1, string $tone = ''): string
{
    return '<div class="col-12 col-sm-6 col-xl animate-in delay-' . min(5, $delay) . '"><div class="isisa-card stat-card h-100 d-flex flex-column' . ($tone ? ' opk-tone-' . e($tone) : '') . '">'
        . '<div class="d-flex align-items-start justify-content-between mb-3"><div class="stat-icon-circle"><i class="bi ' . e($icon) . '" aria-hidden="true"></i></div></div>'
        . '<div><div class="stat-value tabular-nums mb-1">' . $value . '</div><div class="stat-label">' . e($label) . '</div>'
        . ($note !== '' ? '<div class="small text-muted mt-1">' . $note . '</div>' : '') . '</div></div></div>';
}
