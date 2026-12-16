<?php

declare(strict_types=1);

/**
 * Laporan Bulanan JKAKS: pemalar & fungsi kongsi.
 * Tajuk, jadual dan perkataan mengikut Laporan Mesyuarat Jawatankuasa Kebersihan & Pengindahan Bandar.
 *
 * Akses: REVIEWER (pegawai unit / penyelia) dan ADMIN / SUPERADMIN mengisi data;
 * APPROVER, ADMIN dan SUPERADMIN mengesahkan. Akaun kontraktor (USERS) tidak boleh melihat.
 */
require_once __DIR__ . '/OpkHelpers.php';

/** Jenis kontraktor (ditambah jenis lain yang ada dalam laporan pelupusan) */
const OPK_KATEGORI_KONTRAKTOR = [
    'Jalan Persiaran', 'Gerai / Pasar', 'Longkang Besar', 'Pembersihan Kawasan', 'KDEB', 'Agensi Luar',
    'Panel Sisa Binaan', 'In-House Jabatan', 'Jabatan Dalaman', 'Sisa Industri / Kilang',
];
const OPK_KATEGORI_URS = ['Jalan Persiaran', 'Gerai / Pasar', 'Longkang Besar', 'Pembersihan Kawasan', 'KDEB', 'Agensi Luar'];
const OPK_JENIS_SISA_PELUPUSAN = ['Domestik', 'Pembersihan', 'Binaan', 'Industri'];
const OPK_JENIS_PEROLEHAN = ['Tender', 'Sebut Harga', 'Lantikan Terus', 'Panel'];
const OPK_OPERASI_HOTSPOT = 'Pembersihan / Pemadaman Kebakaran Hotspot / Tapak Sampah Haram';
const OPK_OPERASI_INTIPAN = 'Operasi Intipan Pembuangan Sampah Haram';
const OPK_JENIS_OPERASI = [
    'Operasi Penguatkuasaan', 'Operasi Bersepadu', 'Operasi “Tangkap” Sampah (OTS)', 'Operasi Task Force',
    OPK_OPERASI_INTIPAN, OPK_OPERASI_HOTSPOT,
];
/** Pemantauan Prestasi Kontraktor: KDEB Waste Management Sdn Bhd dan Kontraktor Lantikan MBSA */
const OPK_KATEGORI_PRESTASI_KDEB = ['KDEB – Sampah Domestik' => 'Sampah Domestik', 'KDEB – Pembersihan Kawasan' => 'Pembersihan Kawasan'];
const OPK_KATEGORI_PRESTASI_LANTIKAN = ['Pembersihan Kawasan/Flat', 'Pembersihan Gerai / Pasar', 'Pembersihan Longkang Besar', 'Pembersihan Persiaran', 'Pentadbiran'];
const OPK_KATEGORI_PRESTASI = [
    'KDEB – Sampah Domestik', 'KDEB – Pembersihan Kawasan', 'Pembersihan Kawasan/Flat', 'Pembersihan Gerai / Pasar',
    'Pembersihan Longkang Besar', 'Pembersihan Persiaran', 'Pentadbiran', 'Kontraktor Lantikan MBSA',
];
const OPK_TINDAKAN_NTP = 'Pengeluaran Notis Tindakan Pembetulan (NTP)';
const OPK_JENIS_TINDAKAN_PRESTASI = [
    OPK_TINDAKAN_NTP, 'Pengeluaran Notis Amaran', 'Pengeluaran Notis Peringatan (Pentadbiran)', 'Pengeluaran Notis Penggantungan Kontrak',
    'Arahan Berhenti Kerja / Penamatan Kontrak', 'Operasi Pembersihan Parit Erong Jalan Persiaran',
    'Operasi Pembersihan Parit Erong Jalan Perumahan / Komersil / Industri',
];
const OPK_STATUS_PENGESAHAN = ['Draf', 'Menunggu Pengesahan', 'Disahkan', 'Perlu Pembetulan'];

/** Bahagian laporan bulanan: kunci => [label, nama route, parameter route, penerangan] (tajuk ikut laporan mesyuarat JKAKS) */
const OPK_BAHAGIAN_BULANAN = [
    'kontraktor'     => ['Maklumat Kontraktor Lantikan', 'waste-contractor-monthly-contractor', [], 'Senarai kontraktor lantikan dan maklumat kontrak'],
    'prestasi'       => ['Pemantauan Prestasi Kontraktor', 'waste-contractor-monthly-performance', [], 'Notis pembetulan, notis amaran dan potongan bayaran'],
    'penguatkuasaan' => ['Tindakan Penguatkuasaan dan Operasi', 'waste-contractor-monthly-enforcement', [], 'Operasi, notis, kompaun serta rumah dan lot kosong'],
    'logistik'       => ['Bantuan Logistik Inhouse / Outsource Jabatan', 'waste-contractor-monthly-statistics', ['b' => 'logistik'], 'Gotong royong, program keraian dan penghantaran tong'],
    'hasil'          => ['Hasil Perkhidmatan Berbayar', 'waste-contractor-monthly-statistics', ['b' => 'hasil'], 'Permohonan dan bayaran perkhidmatan berbayar'],
    'pelupusan'      => ['Laporan Pelupusan Sampah (Metrik Tan)', 'waste-contractor-monthly-disposal', [], 'Berat sampah dilupuskan mengikut unit dan kontraktor'],
];

/**
 * Jadual statistik: kunci => [tajuk, bahagian pengesahan, [label lajur nilai1, nilai2|null], unit, (tidak digunakan),
 *                             tajuk lajur perkara, unit lajur 2 (pilihan)]
 * nilai1/nilai2 masing-masing ada "bulan semasa" dan "kumulatif". Tajuk & label ikut perkataan laporan mesyuarat.
 */
const OPK_JADUAL_STATISTIK = [
    'notis_akta'           => ['Tindakan Notis dan Kompaun', 'penguatkuasaan', ['Notis', 'Kompaun'], 'bil', '', 'Akta /UUK'],
    'notis_unit'           => ['Penguatkuasaan Mengikut Undang-Undang Kecil & Akta', 'penguatkuasaan', ['Notis Amaran', 'Kompaun'], 'bil', '', 'Unit / Zon'],
    'notis_jenis'          => ['Tindakan Penguatkuasaan Undang – Undang Mengikut Jenis Kesalahan', 'penguatkuasaan', ['Notis', 'Kompaun'], 'bil', '', 'Jenis Kesalahan'],
    'kosong_tindakan'      => ['Laporan Pemantauan dan Pembersihan Rumah Kosong dan Lot Kosong', 'penguatkuasaan', ['Notis Amaran', 'Kompaun'], 'bil', '', 'Aktiviti'],
    'kosong_pembersihan'   => ['Laporan Pemantauan dan Pembersihan Rumah Kosong dan Lot Kosong (Tindakan Pembersihan)', 'penguatkuasaan', ['Bil. Lot / Premis', 'Kos Pembersihan (RM)'], 'bil', '', 'Aktiviti', 'rm2'],
    'logistik'             => ['Bantuan Logistik Inhouse / Outsource Jabatan', 'logistik', ['Bilangan', null], 'bil', '', 'Aktiviti'],
    'hasil'                => ['Hasil Perkhidmatan Berbayar (kecuali B)', 'hasil', ['Bil. Permohonan', 'Bayaran (RM)'], 'bil', '', 'Aktiviti', 'rm2'],
    'pelupusan_ringkas'    => ['Laporan Pelupusan Sampah (Metrik Tan)', 'pelupusan', ['Metrik Tan', null], 'tan', '', 'Aktiviti / Unit / Zon'],
    'pelupusan_pek_jenis'  => ['Laporan Pelupusan Sisa Binaan Di Pusat Ekonomi Kitaran Seksyen U1', 'pelupusan', ['Bilangan Trip', 'Berat Sisa'], 'bil', '', 'Jenis Sisa', 'tan'],
    'pelupusan_pek_sumber' => ['Laporan Sumber Penerimaan Sisa Binaan Di Pusat Ekonomi Kitaran Seksyen U1', 'pelupusan', ['Bilangan Trip', 'Berat Sisa'], 'bil', '', 'Sumber Sisa', 'tan'],
    'pelupusan_industri'   => ['Laporan Pelupusan Sisa Industri / Kilang', 'pelupusan', ['Tan Metrik (Tan3)', null], 'tan', '', 'Perkara'],
];

/** Buang penomboran senarai di depan label (A. / i) / ii. / 1.) supaya tinggal tajuk sahaja */
function opkCleanLabel(?string $s): string
{
    return trim((string) preg_replace('/^\s*(?:(?:[A-Z]|[ivx]{1,4}|\d{1,2})[.)]\s*(?:\((?:[ivx]{1,4})\)\s*)?|\((?:[ivx]{1,4})\)\s*)+/u', '', (string) $s));
}

/** Label graf: kumpulan pendek + item; kumpulan panjang atau huruf sahaja tidak diulang */
function opkChartLabel(?string $group, ?string $item): string
{
    $k = opkCleanLabel($group);
    $i = ($item === null || $item === 'Semua') ? '' : opkCleanLabel($item);
    if ($group === null || preg_match('/^JUMLAH/i', $group) || preg_match('/^[A-Z]\.?$/', trim($group)) || $k === '') {
        return $i ?: $k;
    }
    if ($i === '') {
        return $k;
    }
    return mb_strlen($k) > 28 ? $i : $k . ': ' . $i;
}

// ---------------------------------------------------------------
// Akses
// ---------------------------------------------------------------

/** Pegawai unit (REVIEWER) dan pentadbir mengisi data bulanan; APPROVER mengesahkan sahaja. */
function opkCanFillMonthly(): bool
{
    return hasRole('SUPERADMIN', 'ADMIN', 'REVIEWER');
}

/** Pegawai MBSA (APPROVER) dan pentadbir mengesahkan data bulanan. */
function opkCanApproveMonthly(): bool
{
    return hasRole('SUPERADMIN', 'ADMIN', 'APPROVER');
}

// ---------------------------------------------------------------
// Bulan laporan
// ---------------------------------------------------------------

function opkValidMonth(?string $ym): bool
{
    return (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $ym);
}

/** Bulan dipilih: ?bulan=YYYY-MM, kemudian sesi, kemudian bulan terkini yang ada data. Pulangkan 'YYYY-MM'. */
function opkSelectedMonth(): string
{
    if (opkValidMonth($_GET['bulan'] ?? null)) {
        $_SESSION['opk_bulan'] = $_GET['bulan'];
    }
    if (!opkValidMonth($_SESSION['opk_bulan'] ?? null)) {
        $t = db()->query("SELECT DATE_FORMAT(MAX(bulan), '%Y-%m') FROM opk_bln_statistik")->fetchColumn();
        $_SESSION['opk_bulan'] = $t ?: date('Y-m');
    }
    return $_SESSION['opk_bulan'];
}

function opkMonthStart(string $ym): string
{
    return $ym . '-01';
}

function opkMonthEnd(string $ym): string
{
    return date('Y-m-t', strtotime($ym . '-01'));
}

function opkMonthLabelFull(string $ym): string
{
    [$y, $m] = explode('-', $ym);
    return OPK_NAMA_BULAN_PENUH[(int) $m] . ' ' . $y;
}

/** Bulan yang ada data (untuk pilihan), sentiasa termasuk bulan dipilih */
function opkDataMonths(string $current): array
{
    $b = db()->query("SELECT DISTINCT DATE_FORMAT(bulan, '%Y-%m') b FROM opk_bln_statistik
        UNION SELECT DISTINCT DATE_FORMAT(bulan, '%Y-%m') FROM opk_bln_pelupusan
        UNION SELECT DISTINCT DATE_FORMAT(bulan, '%Y-%m') FROM opk_bln_prestasi ORDER BY 1 DESC")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array($current, $b, true)) {
        $b[] = $current;
    }
    rsort($b);
    return $b;
}

/** URL bahagian laporan bulanan */
function opkSectionUrl(string $key, array $extra = []): string
{
    [, $route, $params] = OPK_BAHAGIAN_BULANAN[$key];
    return routeUrl($route, $params + $extra);
}

// ---------------------------------------------------------------
// Pengesahan
// ---------------------------------------------------------------

function opkApprovalStatus(string $ym, string $section): array
{
    $st = db()->prepare('SELECT p.*, u.fullname AS nama_pengemaskini FROM opk_bln_pengesahan p
        LEFT JOIN users u ON u.users_id = p.updated_by WHERE p.bulan = ? AND p.bahagian = ?');
    $st->execute([opkMonthStart($ym), $section]);
    return $st->fetch() ?: ['status' => 'Draf', 'ulasan' => null, 'updated_by' => null, 'updated_at' => null, 'nama_pengemaskini' => null];
}

function opkAllApprovalStatus(string $ym): array
{
    $st = db()->prepare('SELECT bahagian, status FROM opk_bln_pengesahan WHERE bulan = ?');
    $st->execute([opkMonthStart($ym)]);
    return $st->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Data bahagian yang sudah disahkan dikunci daripada suntingan */
function opkMonthLocked(string $ym, string $section): bool
{
    return opkApprovalStatus($ym, $section)['status'] === 'Disahkan';
}

function opkApprovalBadge(string $s): string
{
    $k = ['Draf' => 'neutral', 'Menunggu Pengesahan' => 'warning', 'Disahkan' => 'success', 'Perlu Pembetulan' => 'danger'][$s] ?? 'neutral';
    return '<span class="badge-status badge-status-' . $k . '">' . e($s) . '</span>';
}

// ---------------------------------------------------------------
// Statistik
// ---------------------------------------------------------------

function opkStatistics(string $ym, string $table): array
{
    $st = db()->prepare('SELECT * FROM opk_bln_statistik WHERE bulan = ? AND bahagian = ? ORDER BY susunan, statistik_id');
    $st->execute([opkMonthStart($ym), $table]);
    return $st->fetchAll();
}

/** Nombor untuk paparan: null => '-', perpuluhan ikut unit */
function opkFmt(mixed $v, string $unit = 'bil'): string
{
    if ($v === null || $v === '') {
        return '<span class="text-muted">-</span>';
    }
    $dp = in_array($unit, ['tan', 'rm2', 'rm'], true) ? 2 : 0;
    if ($unit === 'bil' && floor((float) $v) != (float) $v) {
        $dp = 2;
    }
    return number_format((float) $v, $dp);
}

function opkColumnSum(array $rows, string $k): ?float
{
    $have = false;
    $s = 0.0;
    foreach ($rows as $r) {
        if ($r[$k] !== null) {
            $have = true;
            $s += (float) $r[$k];
        }
    }
    return $have ? $s : null;
}

/** Unit paparan lajur 1 dan 2 bagi jadual statistik */
function opkStatUnits(string $table): array
{
    $unit = OPK_JADUAL_STATISTIK[$table][3];
    return [$unit, OPK_JADUAL_STATISTIK[$table][6] ?? $unit];
}

/** Baris untuk eksport Excel jadual statistik */
function opkStatExportRows(array $rows, string $table): array
{
    $has2 = OPK_JADUAL_STATISTIK[$table][2][1] !== null;
    $out = [];
    foreach ($rows as $r) {
        $row = [opkCleanLabel($r['kumpulan'] ?? ''), opkCleanLabel($r['item']), $r['nilai1'] === null ? '' : (float) $r['nilai1'], $r['kumulatif1'] === null ? '' : (float) $r['kumulatif1']];
        if ($has2) {
            $row[] = $r['nilai2'] === null ? '' : (float) $r['nilai2'];
            $row[] = $r['kumulatif2'] === null ? '' : (float) $r['kumulatif2'];
        }
        $row[] = $r['catatan'] ?? '';
        $out[] = $row;
    }
    return $out;
}
