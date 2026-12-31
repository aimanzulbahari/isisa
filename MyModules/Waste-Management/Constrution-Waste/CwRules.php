<?php
declare(strict_types=1);

/**
 * CwRules: the monthly flow of the Sisa Binaan module and its automatic checks.
 * Used by the list, the month page and the submission form. No HTML here.
 *
 * The flow follows the "Modul 14" flow chart (six steps, one record per month):
 *   0 McSynergy submits the report          (MCS)
 *   1 PPKP checks it (Sistem semak)         (PPKP)   accept, or return to McSynergy
 *   2 PPKP records it (Sistem cipta)        (PPKP)   writes the summary for the committee first
 *   3 PPKP Kanan checks or corrects it      (PPKPK)  correction needs a reason; original kept
 *   4 PPKP Kanan runs the reconciliation    (PPKPK)
 *   5 PPKP Kanan verifies, then locks       (PPKPK)  each failed check needs an explanation
 *                                                    (final confirmation by PPKP Kanan: JKAKS, 17 Dec 2026)
 *   6 Locked                                (only an administrator may reopen, with a reason)
 *
 * Roles (MY CHOICE, to confirm with JKAKS: what PPKP and PPKP K stand for is not known yet):
 *   REVIEWER = PPKP, APPROVER = PPKP Kanan, ADMIN / SUPERADMIN = administrator.
 *   McSynergy: an account linked to the company on Senarai Rujukan (CwAccount.php), whatever its
 *   role code, unless it is an administrator.
 *   SUPERADMIN may also try each role (CW_TRY). Remove CW_TRY and everything that uses 'trying'
 *   when real accounts use these pages.
 */

require_once __DIR__ . '/CwReport.php';
require_once __DIR__ . '/CwAccount.php';

/** Weights are equal when they differ by less than this (tonnes, 2 decimal places). */
const CW_TOL = 0.005;

/** step => [title, who, role key] */
const CW_STEPS = [
    0 => ['Serahan laporan bulanan', 'McSynergy', 'MCS'],
    1 => ['Semakan laporan', 'PPKP', 'PPKP'],
    2 => ['Rekod dalam sistem', 'PPKP', 'PPKP'],
    3 => ['Semakan atau pembetulan pegawai', 'PPKP Kanan', 'PPKPK'],
    4 => ['Rekonsiliasi', 'PPKP Kanan', 'PPKPK'],
    5 => ['Pengesahan dan kunci', 'PPKP Kanan', 'PPKPK'],
];

/** Roles SUPERADMIN can try. key => title */
const CW_TRY = [
    'MCS'   => 'McSynergy (pengendali MRF)',
    'PPKP'  => 'PPKP',
    'PPKPK' => 'PPKP Kanan',
];

const CW_NOTE_MAX = 1000;
const CW_RECORD_CHANGED = 'Rekod ini telah berubah sejak anda membukanya. Sila semak nilai terkini.';

const CW_MONTHS_SHORT = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
const CW_MONTHS = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];

if (!function_exists('cwMonthName')) {
    function cwMonthName(string $ym): string
    {
        return CW_MONTHS[(int) substr($ym, 5, 2) - 1] . ' ' . substr($ym, 0, 4);
    }

    function cwDate(?string $iso): string
    {
        if (!$iso) {
            return '—';
        }
        $t = strtotime(substr($iso, 0, 10));

        return date('j', $t) . ' ' . CW_MONTHS_SHORT[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    }

    function cwTonnes(?float $t): string
    {
        return $t === null ? '—' : number_format($t, 2);
    }

    function cwInt(?int $n): string
    {
        return $n === null ? '—' : number_format($n);
    }

    /** Last day to submit the report of a month. */
    function cwDue(string $ym): string
    {
        return date('Y-m-d', strtotime(CwReport::nextMonth($ym) . '-01 +' . (CwReport::DAYS_TO_SUBMIT - 1) . ' days'));
    }

    function cwMonthEnded(string $ym): bool
    {
        return $ym < date('Y-m');
    }

    /** Submitted after the due date. */
    function cwLate(array $r): bool
    {
        return $r['submitted_at'] !== null && substr($r['submitted_at'], 0, 10) > cwDue($r['month']);
    }

    /** Not submitted and the due date has passed. */
    function cwOverdue(array $r): bool
    {
        return $r['step'] === 0 && date('Y-m-d') > cwDue($r['month']);
    }

    function cwHasData(array $r): bool
    {
        return $r['types'] !== null && $r['step'] >= 1;
    }

    /** Total tonnes by type ('types') or by source ('sources'). */
    function cwSum(array $r, string $key): ?float
    {
        if (!is_array($r[$key] ?? null)) {
            return null;
        }

        return round(array_sum(array_map(static fn (array $v): float => (float) $v[0], $r[$key])), 2);
    }

    /** Total trips by type or source, or null when any of them is missing. */
    function cwTripSum(array $r, string $key): ?int
    {
        if (!is_array($r[$key] ?? null)) {
            return null;
        }
        $total = 0;
        foreach ($r[$key] as $v) {
            if ($v[1] === null) {
                return null;
            }
            $total += (int) $v[1];
        }

        return $total;
    }

    function cwMaterialSum(array $r): ?float
    {
        return is_array($r['materials']) ? round(array_sum($r['materials']), 2) : null;
    }

    /** @return array{code:string,name:string,badge:string} */
    function cwStatus(array $r): array
    {
        return match (true) {
            $r['step'] === 6                     => ['code' => 'LOCKED', 'name' => 'Dikunci', 'badge' => 'success'],
            $r['step'] === 0 && $r['returned']   => ['code' => 'RETURNED', 'name' => 'Perlu Pembetulan', 'badge' => 'danger'],
            $r['step'] === 0 && $r['draft']      => ['code' => 'DRAFT', 'name' => 'Draf', 'badge' => 'neutral'],
            $r['step'] === 0                     => ['code' => 'NOT_SENT', 'name' => 'Belum Dihantar', 'badge' => cwOverdue($r) ? 'danger' : 'neutral'],
            $r['step'] === 5 && $r['verified']   => ['code' => 'VERIFIED', 'name' => 'Disahkan', 'badge' => 'info'],
            default                              => ['code' => 'IN_REVIEW', 'name' => 'Dalam Semakan', 'badge' => 'warning'],
        };
    }

    /** Who has to act now, e.g. "Menunggu PPKP". */
    function cwWaiting(array $r): string
    {
        if ($r['step'] === 6) {
            return '—';
        }

        return 'Menunggu ' . CW_STEPS[$r['step']][1];
    }

    /**
     * Who is using the page.
     *
     * @return array{key:string,title:string,trying:bool,name:string}
     *         key: MCS, PPKP, PPKPK, ADMIN or '' (may look only)
     */
    function cwActor(): array
    {
        $role = (string) currentRole();
        $name = userDisplayName();
        if ($role === 'SUPERADMIN') {
            $try = (string) ($_SESSION['cw_try'] ?? '');
            if (isset(CW_TRY[$try])) {
                return ['key' => $try, 'title' => CW_TRY[$try], 'trying' => true, 'name' => $name];
            }
        }

        if (!in_array($role, ['SUPERADMIN', 'ADMIN'], true) && CwAccount::isMcSynergy(currentUserId())) {
            return ['key' => 'MCS', 'title' => CW_TRY['MCS'], 'trying' => false, 'name' => $name];
        }

        return match ($role) {
            'REVIEWER'            => ['key' => 'PPKP', 'title' => 'PPKP', 'trying' => false, 'name' => $name],
            'APPROVER'            => ['key' => 'PPKPK', 'title' => 'PPKP Kanan', 'trying' => false, 'name' => $name],
            'SUPERADMIN', 'ADMIN' => ['key' => 'ADMIN', 'title' => 'Pentadbir', 'trying' => false, 'name' => $name],
            default               => ['key' => '', 'title' => '', 'trying' => false, 'name' => $name],
        };
    }

    /** May this actor take the record's next step now? */
    function cwMayAct(array $r, array $actor): bool
    {
        if ($r['step'] === 6) {
            return $actor['key'] === 'ADMIN';
        }
        if ($r['step'] === 0) {
            return $actor['key'] === 'MCS' && cwMonthEnded($r['month']);
        }

        return CW_STEPS[$r['step']][2] === $actor['key'];
    }

    function cwLog(array &$r, string $what, array $actor): void
    {
        $who  = $actor['title'] . ($actor['trying'] ? ' (dicuba oleh ' . $actor['name'] . ')' : ($actor['name'] !== '' ? ', ' . $actor['name'] : ''));
        $role = $actor['title'] . ($actor['trying'] ? ' (cubaan)' : '');   // kept in cw_report_log.log_role; the name comes from the account
        $r['log'][] = ['what' => $what, 'who' => $who, 'at' => date('Y-m-d H:i'), 'role' => $role, 'user' => currentUserId()];
    }

    /**
     * Checks shown on every submitted report (what PPKP looks at in step 1).
     * ok: true passed, false needs attention, null does not apply
     *
     * @return list<array{ok:?bool,name:string,text:string}>
     */
    function cwSubmitChecks(array $r): array
    {
        $out = [];
        if ($r['imported']) {
            $out[] = ['ok' => null, 'name' => 'Tarikh serahan', 'text' => 'Rekod contoh yang diimport; tarikh serahan tidak direkod.'];
        } else {
            $late  = cwLate($r);
            $days  = $late ? (int) round((strtotime(substr($r['submitted_at'], 0, 10)) - strtotime(cwDue($r['month']))) / 86400) : 0;
            $out[] = ['ok' => !$late, 'name' => 'Tarikh serahan', 'text' => 'Dihantar ' . cwDate($r['submitted_at']) . ($late ? ", {$days} hari selepas" : ', sebelum') . ' tarikh akhir ' . cwDate(cwDue($r['month'])) . '.'];
            $out[] = ['ok' => $r['attachment'] !== null, 'name' => 'Laporan PDF', 'text' => $r['attachment'] !== null ? 'Laporan PDF dilampirkan.' : 'Tiada laporan PDF.'];
        }

        // The totals checks, and for a month with a trip file its checks and corrections
        return array_merge($out, array_values(array_filter(cwReconChecks($r, []), static fn (array $c): bool => in_array($c['code'], ['WEIGHT', 'TRIPS', 'FILE', 'CORRECTED'], true) || str_starts_with($c['code'], 'FILE_'))));
    }

    /**
     * Reconciliation (step 4). $all = every month's record, for the cumulative and trend checks.
     * ok: true passed, false needs an explanation, null does not apply, 'note' for information only
     *
     * @return list<array{code:string,ok:bool|string|null,name:string,text:string}>
     */
    function cwReconChecks(array $r, array $all): array
    {
        $out = [];
        $byType = cwSum($r, 'types');
        $bySource = cwSum($r, 'sources');

        // A month with a trip file: the totals come from the trips and always agree, so its own
        // checks take their place (each warning needs an explanation), with any trip corrections
        if (($r['trip_file'] ?? null) !== null) {
            require_once __DIR__ . '/CwTripFile.php';
            $trips  = CwReport::trips($r['month']);
            $review = cwTripReview($trips, $r['month']);
            $out[]  = ['code' => 'FILE', 'ok' => true, 'name' => 'Fail trip',
                'text' => 'Angka dikira daripada ' . cwInt(count($trips)) . ' trip dalam ' . $r['trip_file']['name'] . '; jumlah ikut jenis dan ikut sumber sentiasa sepadan.'];
            foreach ($review['warnings'] as $w) {
                $out[] = ['code' => 'FILE_' . $w['code'], 'ok' => false, 'name' => $w['title'], 'text' => $w['text']];
            }
            $fixes = $r['corrections'] ?? [];
            if ($fixes !== []) {
                $out[] = ['code' => 'CORRECTED', 'ok' => 'note', 'name' => 'Trip dibetulkan',
                    'text' => count($fixes) . ' pembetulan trip selepas dihantar (' . implode(', ', array_slice(array_unique(array_column($fixes, 'id')), 0, 5)) . (count($fixes) > 5 ? ', ...' : '') . '). Butiran dalam Sejarah Rekod.'];
            }
        }
        // A month without a trip file: the typed totals by type and by source must agree
        if (($r['trip_file'] ?? null) === null) {
            $diff = round(($byType ?? 0) - ($bySource ?? 0), 2);
            $same = abs($diff) < CW_TOL;
            $out[] = ['code' => 'WEIGHT', 'ok' => $same, 'name' => 'Berat ikut jenis dan ikut sumber',
                'text' => $same ? 'Berat ikut jenis sama dengan berat ikut sumber (' . cwTonnes($byType) . ' tan).'
                    : 'Berat ikut jenis ' . cwTonnes($byType) . ' tan, ikut sumber ' . cwTonnes($bySource) . ' tan: beza ' . ($diff > 0 ? '+' : '') . cwTonnes($diff) . ' tan.'];

            $tt = cwTripSum($r, 'types');
            $ts = cwTripSum($r, 'sources');
            if ($tt === null || $ts === null) {
                $out[] = ['code' => 'TRIPS', 'ok' => null, 'name' => 'Bilangan trip', 'text' => 'Tiada pecahan trip ikut jenis dan sumber; hanya jumlah ' . cwInt($r['trips']) . ' trip.'];
            } else {
                $ok = $tt === $r['trips'] && $ts === $r['trips'];
                $out[] = ['code' => 'TRIPS', 'ok' => $ok, 'name' => 'Bilangan trip',
                    'text' => $ok ? "Trip ikut jenis ({$tt}) dan ikut sumber ({$ts}) sama dengan jumlah {$r['trips']}."
                        : "Trip tidak sepadan: ikut jenis {$tt}, ikut sumber {$ts}, jumlah {$r['trips']}."];
            }
        }
        if ($all === []) {
            return $out;
        }

        $mat = cwMaterialSum($r);
        if ($mat === null) {
            $out[] = ['code' => 'BALANCE', 'ok' => null, 'name' => 'Berat masuk dan keluar', 'text' => 'Tiada pecahan bahan keluar dari MRF.'];
        } else {
            $d  = round($mat - (float) $byType, 2);
            $ok = abs($d) < CW_TOL;
            $out[] = ['code' => 'BALANCE', 'ok' => $ok, 'name' => 'Berat masuk dan keluar',
                'text' => 'Berat diterima ' . cwTonnes($byType) . ' tan; bahan keluar ' . cwTonnes($mat) . ' tan' . ($ok ? '.' : ' (beza ' . ($d > 0 ? '+' : '') . cwTonnes($d) . ' tan: baki di MRF atau silap?).')];
        }

        $year = substr($r['month'], 0, 4);
        $cumT = 0.0;
        $cumS = 0.0;
        foreach ($all as $x) {
            if (cwHasData($x) && substr($x['month'], 0, 4) === $year && $x['month'] <= $r['month']) {
                $cumT += (float) cwSum($x, 'types');
                $cumS += (float) cwSum($x, 'sources');
            }
        }
        $ok = abs(round($cumT - $cumS, 2)) < CW_TOL;
        $out[] = ['code' => 'CUMULATIVE', 'ok' => $ok, 'name' => 'Jumlah terkumpul ' . $year,
            'text' => 'Terkumpul hingga bulan ini: ikut jenis ' . cwTonnes(round($cumT, 2)) . ' tan, ikut sumber ' . cwTonnes(round($cumS, 2)) . ' tan' . ($ok ? '.' : ' (beza ' . cwTonnes(round($cumT - $cumS, 2)) . ' tan).')];

        $before = [];
        foreach ($all as $x) {
            if (cwHasData($x) && $x['month'] < $r['month']) {
                $before[] = (float) cwSum($x, 'types');
            }
        }
        if (count($before) < 3) {
            $out[] = ['code' => 'TREND', 'ok' => null, 'name' => 'Berbanding bulan sebelumnya', 'text' => 'Kurang daripada 3 bulan sebelumnya untuk dibandingkan.'];
        } else {
            sort($before);
            $n   = count($before);
            $med = $n % 2 ? $before[intdiv($n, 2)] : ($before[$n / 2 - 1] + $before[$n / 2]) / 2;
            $pct = $med > 0 ? (float) $byType / $med * 100 : 0.0;
            $ok  = $pct >= 50 && $pct <= 150;
            $out[] = ['code' => 'TREND', 'ok' => $ok ? true : 'note', 'name' => 'Berbanding bulan sebelumnya',
                'text' => cwTonnes($byType) . ' tan berbanding biasa ' . cwTonnes(round($med, 2)) . ' tan sebulan (' . number_format($pct) . '%)' . ($ok ? '.' : ': untuk makluman, bukan kesilapan.')];
        }

        return $out;
    }

    /** The first problem of a record, for the list ('' when none). */
    function cwFlag(array $r): string
    {
        if (!cwHasData($r) || $r['imported']) {
            if (cwOverdue($r)) {
                return 'Lewat ' . (int) round((strtotime(date('Y-m-d')) - strtotime(cwDue($r['month']))) / 86400) . ' hari';
            }

            return cwHasData($r) ? (cwReconChecks($r, [])[0]['ok'] === false ? cwReconChecks($r, [])[0]['text'] : '') : '';
        }
        foreach (cwSubmitChecks($r) as $c) {
            if ($c['ok'] === false) {
                return $c['text'];
            }
        }

        return '';
    }
}

if (!function_exists('cwHandleTry')) {
    /** Save the role SUPERADMIN wants to try. Redirects to $back. */
    function cwHandleTry(string $back): never
    {
        if (!isSuperadmin()) {
            redirect($back, 303);
        }
        $try = is_string($_POST['cuba_sebagai'] ?? null) ? $_POST['cuba_sebagai'] : '';
        $_SESSION['cw_try'] = isset(CW_TRY[$try]) ? $try : '';
        setFlash('info', isset(CW_TRY[$try]) ? 'Anda kini mencuba halaman sebagai ' . CW_TRY[$try] . '.' : 'Anda kini melihat sebagai pentadbir.');
        redirect($back, 303);
    }
}
