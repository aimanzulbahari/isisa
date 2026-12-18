<?php
declare(strict_types=1);

/**
 * SubmitController: the logic of "Hantar Laporan" (Submit.php), McSynergy's monthly report.
 *
 * The month's figures come from McSynergy's trip file (one row per trip, the "raw data" sheet of
 * their monthly Excel), so nobody types totals:
 *   1. MUAT_NAIK  the trip file is read and checked (CwTripFile.php). A file with any unusable row
 *                 is refused, with every problem listed by row. A good file is kept as the month's
 *                 new trips until the report is sent or saved (it replaces an earlier one).
 *      BUANG      forget the new file (the saved one, if any, stays).
 *   2. HANTAR / DRAF  with the trips, the report PDF, the declaration and, optionally, what left
 *                 the MRF by material. Warnings from the checks (and materials that differ from the
 *                 weight received) need an explanation before sending, as the URS says: the report
 *                 is not blocked, PPKP reads the explanation.
 * GET ?muat_turun=templat or contoh: the empty template, or a made-up example file (CSV).
 *
 * A month can be sent only after it ends, and only while it waits for McSynergy (new, draft or
 * returned). Who sends it: McSynergy uploads the file (JKAKS, 17 Dec 2026: "McSynergy upload atau
 * sistem"). "Atau sistem" probably means a direct feed from a system later; cwTripFileRead() and
 * cwTripFileCheck() do not depend on this page, so such a feed can reuse them.
 *
 * TEMPORARY: the files are not stored; only their names and sizes, and the trips, are kept in the
 * session. WHEN THE TABLES ARE READY: store the files under storage/ (outside public/) and the
 * trips in cw_trip.
 */

require_once dirname(__DIR__, 2) . '/CwRules.php';
require_once dirname(__DIR__, 2) . '/CwTripFile.php';
require_once dirname(__DIR__, 2) . '/CwTripSampleData.php';

const CW_PDF_MAX_BYTES = 20 * 1024 * 1024;
const CW_TONNES_MAX    = 99999.99;
const CW_EXPLAIN_MIN   = 10;
const CW_ROW_ERRORS_SHOWN = 50;   // a refused file lists at most this many problems

if (!function_exists('cwSubmitPending')) {
    /**
     * The trip file uploaded for a month but not yet sent or saved, or null.
     *
     * @return array{file:array{name:string,size:int,sheet:string,at:string,count:int},trips:list<array<string,mixed>>}|null
     */
    function cwSubmitPending(string $ym): ?array
    {
        $p = $_SESSION['cw_upload'][$ym] ?? null;

        return is_array($p) && isset($p['file'], $p['trips']) ? $p : null;
    }
}

if (!function_exists('cwSubmitDownload')) {
    /** Send the empty template or the made-up example as a CSV file. */
    function cwSubmitDownload(string $what, string $ym): never
    {
        $csv  = $what === 'contoh' ? CwTripSampleData::csv($ym) : implode(',', CwTripSampleData::COLUMNS) . "\r\n";
        $name = $what === 'contoh' ? 'contoh-fail-trip-' . $ym . '.csv' : 'templat-fail-trip.csv';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('X-Content-Type-Options: nosniff');
        echo "\xEF\xBB\xBF" . $csv;   // so Excel reads the file as UTF-8
        exit;
    }
}

if (!function_exists('cwSubmitUpload')) {
    /** MUAT_NAIK: read and check the trip file, keep it for the month, then come back to the page. */
    function cwSubmitUpload(array $r, string $back): never
    {
        $ym = $r['month'];
        $f  = $_FILES['fail_trip'] ?? null;
        $fail = static function (string $name, array $info) use ($ym, $back): never {
            $_SESSION['cw_upload_fail'] = ['month' => $ym, 'name' => $name] + $info;
            setFlash('error', 'Fail trip tidak diterima. Lihat sebabnya di bawah.');
            redirect($back . '#cwTripTitle', 303);
        };

        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            setFlash('error', 'Pilih fail trip (Excel atau CSV) dahulu.');
            redirect($back . '#cwTripTitle', 303);
        }
        $name = mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '_', basename((string) $f['name'])) ?? 'fail', 0, 120);
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $fail($name, ['error' => in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'Fail terlalu besar.' : 'Fail tidak dapat dimuat naik. Sila cuba lagi.']);
        }
        if ((int) $f['size'] > CW_TRIP_FILE_MAX_BYTES) {
            $fail($name, ['error' => 'Fail trip melebihi ' . (CW_TRIP_FILE_MAX_BYTES / 1048576) . ' MB.']);
        }

        $read = cwTripFileRead((string) $f['tmp_name'], $name);
        if ($read['error'] !== null) {
            $fail($name, ['error' => $read['error']]);
        }
        $check = cwTripFileCheck($read['rows'], $ym);
        if ($check['errors'] !== []) {
            $fail($name, ['errors' => array_slice($check['errors'], 0, CW_ROW_ERRORS_SHOWN), 'count' => count($check['errors']), 'rows' => count($read['rows'])]);
        }

        $_SESSION['cw_upload'][$ym] = [
            'file'  => ['name' => $name, 'size' => (int) $f['size'], 'sheet' => $read['sheet'], 'at' => date('Y-m-d H:i'), 'count' => count($check['trips'])],
            'trips' => $check['trips'],
        ];
        $t = $check['totals'];
        setFlash('success', sprintf('%s dibaca: %s trip, %s tan. Semak pratonton, kemudian hantar laporan.', $name, number_format($t['trips']), cwTonnes($t['kg'] / 1000)));
        redirect($back . '#cwPreviewTitle', 303);
    }
}

if (!function_exists('cwSubmitMaterials')) {
    /**
     * The materials typed (tonnes), or null when all are empty.
     *
     * @return array{0:?array<string,?float>,1:array<string,string>,2:array<string,string>} values, raw, errors
     */
    function cwSubmitMaterials(array $post): array
    {
        $values = [];
        $raw    = [];
        $errors = [];
        $any    = false;
        foreach (CwSampleData::MATERIALS as $code => [$name]) {
            $m = is_string($post['bahan'][$code] ?? null) ? trim($post['bahan'][$code]) : '';
            $raw[$code] = $m;
            $ok = preg_match('/^\d{1,5}(\.\d{1,2})?$/', $m) === 1 && (float) $m <= CW_TONNES_MAX;
            if ($m !== '' && !$ok) {
                $errors["bahan_{$code}"] = "{$name}: berat mesti nombor dengan paling banyak 2 tempat perpuluhan.";
            }
            $values[$code] = $m !== '' && $ok ? round((float) $m, 2) : null;
            $any = $any || $m !== '';
        }

        return [$any ? $values : null, $raw, $errors];
    }
}

if (!function_exists('cwSubmitPdf')) {
    /** Check the uploaded PDF. @return array{0:?array{name:string,size:int},1:?string} file, message */
    function cwSubmitPdf(): array
    {
        $f = $_FILES['lampiran'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            return [null, 'Fail laporan tidak dapat dimuat naik. Sila cuba lagi.'];
        }
        if ((int) $f['size'] > CW_PDF_MAX_BYTES) {
            return [null, 'Laporan PDF melebihi 20 MB.'];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $f['tmp_name']);
        if ($mime !== 'application/pdf' || strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION)) !== 'pdf') {
            return [null, 'Laporan mesti fail PDF.'];
        }
        $name = mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '_', basename((string) $f['name'])) ?? 'laporan.pdf', 0, 120);

        return [['name' => $name, 'size' => (int) $f['size']], null];
    }
}

if (!function_exists('cwSubmitTrips')) {
    /**
     * The trips the report would be sent with: the new upload, else the ones saved with a draft or
     * a returned report.
     *
     * @return array{file:?array,trips:list<array<string,mixed>>,pending:bool}
     */
    function cwSubmitTrips(array $r): array
    {
        $pending = cwSubmitPending($r['month']);
        if ($pending !== null) {
            return ['file' => $pending['file'], 'trips' => $pending['trips'], 'pending' => true];
        }
        $file = $r['trip_file'] ?? null;

        return ['file' => $file, 'trips' => $file !== null ? CwSampleData::trips($r['month']) : [], 'pending' => false];
    }
}

if (!function_exists('cwSubmitWarnings')) {
    /**
     * Everything that needs an explanation: the trip checks, and materials that differ from the
     * weight received.
     *
     * @return list<array{code:string,title:string,text:string}>
     */
    function cwSubmitWarnings(array $review, ?array $materials): array
    {
        $out = $review['warnings'];
        if ($materials !== null) {
            $m = round(array_sum(array_map('floatval', $materials)), 2);
            $w = round($review['totals']['kg'] / 1000, 2);
            if (abs($m - $w) >= CW_TOL) {
                $out[] = ['code' => 'MATERIAL', 'title' => 'Bahan keluar berbeza',
                    'text' => 'Bahan keluar ' . cwTonnes($m) . ' tan berbanding ' . cwTonnes($w) . ' tan diterima (beza ' . ($m > $w ? '+' : '−') . cwTonnes(abs($m - $w)) . ' tan).'];
            }
        }

        return $out;
    }
}

if (!function_exists('cwSubmitSave')) {
    /** HANTAR or DRAF. */
    function cwSubmitSave(array $r, array $actor, string $back): never
    {
        if (($_POST['versi'] ?? '') !== $r['version']) {
            setFlash('warning', CW_RECORD_CHANGED);
            redirect($back, 303);
        }
        $draft   = ($_POST['tindakan'] ?? '') === 'DRAF';
        $current = cwSubmitTrips($r);
        if ($current['trips'] === []) {
            setFlash('error', 'Muat naik fail trip dahulu.');
            redirect($back . '#cwTripTitle', 303);
        }
        [$materials, $rawMat, $errors] = cwSubmitMaterials($_POST);
        $raw = [
            'materials'   => $rawMat,
            'explanation' => is_string($_POST['penjelasan'] ?? null) ? trim($_POST['penjelasan']) : '',
            'declare'     => ($_POST['akuan'] ?? '') === '1',
        ];
        [$pdf, $pdfError] = cwSubmitPdf();
        if ($pdfError !== null) {
            $errors['lampiran'] = $pdfError;
        }
        $attachment = $pdf ?? $r['attachment'];

        $review   = cwTripReview($current['trips'], $r['month']);
        $warnings = cwSubmitWarnings($review, $materials);
        if (!$draft) {
            if ($warnings !== [] && mb_strlen($raw['explanation']) < CW_EXPLAIN_MIN) {
                $errors['penjelasan'] = 'Tulis penjelasan (sekurang-kurangnya ' . CW_EXPLAIN_MIN . ' aksara) bagi perkara yang perlu dijelaskan.';
            }
            if ($attachment === null && !isset($errors['lampiran'])) {
                $errors['lampiran'] = 'Lampirkan laporan bulanan (PDF).';
            }
            if (!$raw['declare']) {
                $errors['akuan'] = 'Tandakan pengakuan bahawa senarai trip sama dengan laporan PDF.';
            }
        }
        if (mb_strlen($raw['explanation']) > CW_NOTE_MAX) {
            $errors['penjelasan'] = 'Penjelasan terlalu panjang (maksimum ' . CW_NOTE_MAX . ' aksara).';
        }
        if ($errors !== []) {
            $_SESSION['cw_submit_old'] = ['month' => $r['month'], 'raw' => $raw, 'errors' => $errors];
            setFlash('error', count($errors) === 1 ? reset($errors) : 'Laporan belum disimpan. Sila betulkan ' . count($errors) . ' perkara yang ditanda.');
            redirect($back . '#cwSendTitle', 303);
        }

        // The figures come from the trips
        $figures = cwTripFigures($review['totals']);
        $r['trips']     = $figures['trips'];
        $r['types']     = $figures['types'];
        $r['sources']   = $figures['sources'];
        $r['trip_file'] = $current['file'];
        $r['materials'] = $materials;
        $r['materials_example'] = false;
        $r['explanation'] = $draft || $warnings !== [] ? $raw['explanation'] : '';
        $r['attachment']  = $attachment;
        CwSampleData::saveTrips($r['month'], $current['trips']);
        unset($_SESSION['cw_upload'][$r['month']]);
        $fileText = ' (' . $current['file']['name'] . ', ' . number_format($figures['trips']) . ' trip)';

        if ($draft) {
            $r['draft'] = true;
            cwLog($r, 'Draf disimpan' . $fileText, $actor);
            CwSampleData::save($r);
            setFlash('success', 'Draf ' . cwMonthName($r['month']) . ' disimpan. Hanya ' . CwSampleData::OPERATOR . ' boleh melihatnya sebelum dihantar.');
            redirect($back, 303);
        }

        $r['submitted_at'] = date('Y-m-d H:i');
        $r['original']     = $figures;
        $r['step']         = 1;
        $r['draft']        = false;
        $r['returned']     = false;
        $r['note']         = '';
        cwLog($r, 'Laporan dihantar' . $fileText . (cwLate($r) ? ', lewat' : '') . ($warnings !== [] ? ', dengan penjelasan' : ''), $actor);
        CwSampleData::save($r);

        setFlash('success', 'Laporan ' . cwMonthName($r['month']) . ' dihantar kepada PPKP untuk disemak.');
        redirect(routeUrl('waste-construction-report-view', ['bulan' => $r['month']]), 303);
    }
}

if (!function_exists('handleCwReportSubmit')) {
    /**
     * @return array<string,mixed>
     */
    function handleCwReportSubmit(): array
    {
        requireAuth();
        $list  = routeUrl('waste-construction-report');
        $month = is_string($_GET['bulan'] ?? null) ? $_GET['bulan'] : '';
        $r     = preg_match('/^\d{4}-\d{2}$/', $month) === 1 ? CwSampleData::find($month) : null;
        if ($r === null) {
            setFlash('error', 'Bulan laporan tidak dijumpai.');
            redirect($list, 303);
        }

        $actor = cwActor();
        $view  = routeUrl('waste-construction-report-view', ['bulan' => $month]);
        $back  = routeUrl('waste-construction-report-submit', ['bulan' => $month]);
        if ($r['step'] !== 0) {
            setFlash('info', 'Laporan ' . cwMonthName($month) . ' sudah dihantar.');
            redirect($view, 303);
        }
        if (!cwMonthEnded($month)) {
            setFlash('info', 'Laporan ' . cwMonthName($month) . ' boleh dihantar selepas bulan itu tamat.');
            redirect($view, 303);
        }
        if ($actor['key'] !== 'MCS') {
            setFlash('info', isSuperadmin() ? 'Pilih "McSynergy" dalam "Cuba halaman ini sebagai" untuk mencuba borang ini.' : 'Hanya ' . CwSampleData::OPERATOR . ' menghantar laporan bulanan.');
            redirect($view, 303);
        }

        $download = $_GET['muat_turun'] ?? '';
        if ($download === 'templat' || $download === 'contoh') {
            cwSubmitDownload($download, $month);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $action = is_string($_POST['tindakan'] ?? null) ? $_POST['tindakan'] : '';
            if ($action === 'MUAT_NAIK') {
                cwSubmitUpload($r, $back);
            }
            if ($action === 'BUANG') {
                unset($_SESSION['cw_upload'][$month]);
                setFlash('info', 'Fail trip baharu dibuang.' . (($r['trip_file'] ?? null) !== null ? ' Fail yang disimpan sebelum ini masih digunakan.' : ''));
                redirect($back, 303);
            }
            if ($action === 'HANTAR' || $action === 'DRAF') {
                cwSubmitSave($r, $actor, $back);
            }
            setFlash('error', 'Tindakan tidak dikenali.');
            redirect($back, 303);
        }

        // A refused upload, shown once
        $fail = $_SESSION['cw_upload_fail'] ?? null;
        unset($_SESSION['cw_upload_fail']);
        $fail = is_array($fail) && ($fail['month'] ?? '') === $month ? $fail : null;

        // What to show in the boxes: what was typed (after a refusal), or the draft / returned values
        $old = $_SESSION['cw_submit_old'] ?? null;
        unset($_SESSION['cw_submit_old']);
        if (is_array($old) && ($old['month'] ?? '') === $month) {
            $raw    = $old['raw'];
            $errors = $old['errors'];
        } else {
            $raw = ['materials' => [], 'explanation' => $r['explanation'], 'declare' => false];
            foreach (CwSampleData::MATERIALS as $code => $m) {
                $raw['materials'][$code] = isset($r['materials'][$code]) ? number_format((float) $r['materials'][$code], 2, '.', '') : '';
            }
            $errors = [];
        }

        $current = cwSubmitTrips($r);
        $review  = $current['trips'] !== [] ? cwTripReview($current['trips'], $month) : null;
        $typed   = null;
        foreach ($raw['materials'] as $code => $m) {
            if (is_numeric($m)) {
                $typed[$code] = (float) $m;
            }
        }

        return [
            'record'   => $r,
            'raw'      => $raw,
            'errors'   => $errors,
            'fail'     => $fail,
            'current'  => $current,
            'review'   => $review,
            'warnings' => $review !== null ? cwSubmitWarnings($review, $typed) : [],
            'due'      => cwDue($month),
            'overdue'  => cwOverdue($r),
            'flash'    => pullFlash(),
        ];
    }
}
