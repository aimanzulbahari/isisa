<?php
declare(strict_types=1);

/**
 * SubmitController: the logic of "Hantar Laporan" (Submit.php), McSynergy's monthly report.
 *
 * McSynergy attaches the monthly report (PDF) and types its figures: total trips, then trips and
 * tonnes by waste type and by source. What leaves the MRF by material is optional (a proposal).
 *
 * Checks (also shown live by cw-submit-form.js):
 *   - every figure is filled (0 when none): trips are whole numbers, tonnes have up to 2 decimals;
 *   - tonnes by type must equal tonnes by source; trips by type and by source must equal the
 *     total; materials (when given) must equal tonnes received. When any of these differ, the
 *     report can still be sent but an explanation is required, for PPKP to read;
 *   - the PDF (at most 20 MB) and the declaration are required to send, not to save a draft.
 *
 * A month can be sent only after it ends, and only while it waits for McSynergy (new, draft or
 * returned). Nothing is saved when anything is wrong; what was typed comes back with the messages.
 *
 * TEMPORARY: the PDF itself is not stored; only its name and size are kept in the session.
 * WHEN THE TABLES ARE READY: store the file under storage/ (outside public/) and keep its path.
 */

require_once dirname(__DIR__, 2) . '/CwRules.php';

const CW_PDF_MAX_BYTES = 20 * 1024 * 1024;
const CW_TRIPS_MAX     = 99999;
const CW_TONNES_MAX    = 99999.99;
const CW_EXPLAIN_MIN   = 10;

if (!function_exists('cwSubmitRead')) {
    /**
     * Read the posted figures. Returns the values (null when blank or invalid) and the messages.
     *
     * @return array{values:array<string,mixed>,raw:array<string,mixed>,errors:array<string,string>}
     */
    function cwSubmitRead(array $post): array
    {
        $errors = [];
        $raw    = ['trips' => is_string($post['jumlah_trip'] ?? null) ? trim($post['jumlah_trip']) : ''];
        $int = static function (string $s): ?int {
            return preg_match('/^\d{1,5}$/', $s) === 1 && (int) $s <= CW_TRIPS_MAX ? (int) $s : null;
        };
        $ton = static function (string $s): ?float {
            return preg_match('/^\d{1,5}(\.\d{1,2})?$/', $s) === 1 && (float) $s <= CW_TONNES_MAX ? round((float) $s, 2) : null;
        };

        $values = ['trips' => $raw['trips'] === '' ? null : $int($raw['trips'])];
        if ($raw['trips'] !== '' && $values['trips'] === null) {
            $errors['jumlah_trip'] = 'Jumlah trip mesti nombor bulat antara 0 dan ' . number_format(CW_TRIPS_MAX) . '.';
        }

        foreach (['types' => ['jenis', CwSampleData::TYPES], 'sources' => ['sumber', CwSampleData::SOURCES]] as $key => [$field, $list]) {
            foreach ($list as $code => $name) {
                $t = is_string($post[$field][$code]['trip'] ?? null) ? trim($post[$field][$code]['trip']) : '';
                $w = is_string($post[$field][$code]['tan'] ?? null) ? trim($post[$field][$code]['tan']) : '';
                $raw[$key][$code] = ['trip' => $t, 'tan' => $w];
                $vt = $t === '' ? null : $int($t);
                $vw = $w === '' ? null : $ton($w);
                if ($t !== '' && $vt === null) {
                    $errors["{$field}_{$code}_trip"] = "{$name}: trip mesti nombor bulat.";
                }
                if ($w !== '' && $vw === null) {
                    $errors["{$field}_{$code}_tan"] = "{$name}: berat mesti nombor dengan paling banyak 2 tempat perpuluhan.";
                }
                $values[$key][$code] = [$vw, $vt];
            }
        }

        $any = false;
        foreach (CwSampleData::MATERIALS as $code => [$name]) {
            $m = is_string($post['bahan'][$code] ?? null) ? trim($post['bahan'][$code]) : '';
            $raw['materials'][$code] = $m;
            $vm = $m === '' ? null : $ton($m);
            if ($m !== '' && $vm === null) {
                $errors["bahan_{$code}"] = "{$name}: berat mesti nombor dengan paling banyak 2 tempat perpuluhan.";
            }
            $values['materials'][$code] = $vm;
            $any = $any || $m !== '';
        }
        if (!$any) {
            $values['materials'] = null;
        }

        $raw['explanation'] = is_string($post['penjelasan'] ?? null) ? trim($post['penjelasan']) : '';
        $raw['declare']     = ($post['akuan'] ?? '') === '1';

        return ['values' => $values, 'raw' => $raw, 'errors' => $errors];
    }

    /** Totals that do not agree (messages), from complete values. @return list<string> */
    function cwSubmitMismatch(array $v): array
    {
        $out = [];
        $rec = ['types' => $v['types'], 'sources' => $v['sources'], 'trips' => $v['trips'], 'materials' => $v['materials']];
        $wt = cwSum($rec, 'types');
        $ws = cwSum($rec, 'sources');
        if (abs($wt - $ws) >= CW_TOL) {
            $out[] = 'Berat ikut jenis (' . cwTonnes($wt) . ' tan) tidak sama dengan ikut sumber (' . cwTonnes($ws) . ' tan).';
        }
        $tt = cwTripSum($rec, 'types');
        $ts = cwTripSum($rec, 'sources');
        if ($v['trips'] !== null && ($tt !== $v['trips'] || $ts !== $v['trips'])) {
            $out[] = "Trip ikut jenis ({$tt}) dan ikut sumber ({$ts}) tidak sama dengan jumlah trip ({$v['trips']}).";
        }
        if ($v['materials'] !== null) {
            $m = round(array_sum(array_map('floatval', $v['materials'])), 2);
            if (abs($m - $wt) >= CW_TOL) {
                $out[] = 'Bahan keluar (' . cwTonnes($m) . ' tan) berbeza daripada berat diterima (' . cwTonnes($wt) . ' tan).';
            }
        }

        return $out;
    }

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

    function cwSubmitSave(array $r, array $actor): never
    {
        $back = routeUrl('waste-construction-report-submit', ['bulan' => $r['month']]);
        if (($_POST['versi'] ?? '') !== $r['version']) {
            setFlash('warning', CW_RECORD_CHANGED);
            redirect($back, 303);
        }
        $draft = isset($_POST['simpan_draf']);
        ['values' => $v, 'raw' => $raw, 'errors' => $errors] = cwSubmitRead($_POST);
        [$pdf, $pdfError] = cwSubmitPdf();
        if ($pdfError !== null) {
            $errors['lampiran'] = $pdfError;
        }
        $attachment = $pdf ?? $r['attachment'];

        $mismatch = [];
        if (!$draft) {
            if ($v['trips'] === null && !isset($errors['jumlah_trip'])) {
                $errors['jumlah_trip'] = 'Masukkan jumlah trip sebulan.';
            }
            foreach (['types' => 'jenis', 'sources' => 'sumber'] as $key => $field) {
                foreach ($v[$key] as $code => [$w, $t]) {
                    if ($w === null && !isset($errors["{$field}_{$code}_tan"])) {
                        $errors["{$field}_{$code}_tan"] = 'Isi berat bagi setiap jenis dan sumber (0 jika tiada).';
                    }
                    if ($t === null && !isset($errors["{$field}_{$code}_trip"])) {
                        $errors["{$field}_{$code}_trip"] = 'Isi trip bagi setiap jenis dan sumber (0 jika tiada).';
                    }
                }
            }
            if ($errors === []) {
                $mismatch = cwSubmitMismatch($v);
                if ($mismatch !== [] && mb_strlen($raw['explanation']) < CW_EXPLAIN_MIN) {
                    $errors['penjelasan'] = 'Tulis penjelasan (sekurang-kurangnya ' . CW_EXPLAIN_MIN . ' aksara) kerana jumlah tidak sepadan.';
                }
            }
            if ($attachment === null && !isset($errors['lampiran'])) {
                $errors['lampiran'] = 'Lampirkan laporan bulanan (PDF).';
            }
            if (!$raw['declare']) {
                $errors['akuan'] = 'Tandakan pengakuan bahawa angka sama dengan laporan PDF.';
            }
        }
        if (mb_strlen($raw['explanation']) > CW_NOTE_MAX) {
            $errors['penjelasan'] = 'Penjelasan terlalu panjang (maksimum ' . CW_NOTE_MAX . ' aksara).';
        }

        if ($errors !== []) {
            $_SESSION['cw_submit_old'] = ['month' => $r['month'], 'raw' => $raw, 'errors' => $errors];
            setFlash('error', count($errors) === 1 ? reset($errors) : 'Laporan belum disimpan. Sila betulkan ' . count($errors) . ' perkara yang ditanda.');
            redirect($back, 303);
        }

        $r['types']       = $v['types'];
        $r['sources']     = $v['sources'];
        $r['trips']       = $v['trips'];
        $r['materials']   = $v['materials'];
        $r['materials_example'] = false;
        $r['explanation'] = $draft ? $raw['explanation'] : ($mismatch !== [] ? $raw['explanation'] : '');
        $r['attachment']  = $attachment;

        if ($draft) {
            $r['draft'] = true;
            cwLog($r, 'Draf disimpan', $actor);
            CwSampleData::save($r);
            setFlash('success', 'Draf ' . cwMonthName($r['month']) . ' disimpan. Hanya ' . CwSampleData::OPERATOR . ' boleh melihatnya sebelum dihantar.');
            redirect($back, 303);
        }

        $r['submitted_at'] = date('Y-m-d H:i');
        $r['original']     = ['trips' => $v['trips'], 'types' => $v['types'], 'sources' => $v['sources']];
        $r['step']         = 1;
        $r['draft']        = false;
        $r['returned']     = false;
        $r['note']         = '';
        cwLog($r, 'Laporan dihantar' . (cwLate($r) ? ' (lewat)' : '') . ($mismatch !== [] ? ', dengan penjelasan perbezaan jumlah' : ''), $actor);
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

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            cwSubmitSave($r, $actor);
        }

        // What to show in the boxes: what was typed (after a refusal), or the draft / returned figures
        $old = $_SESSION['cw_submit_old'] ?? null;
        unset($_SESSION['cw_submit_old']);
        if (is_array($old) && ($old['month'] ?? '') === $month) {
            $raw    = $old['raw'];
            $errors = $old['errors'];
        } else {
            $fmt = static fn ($x, bool $t): string => $x === null ? '' : ($t ? number_format((float) $x, 2, '.', '') : (string) $x);
            $raw = ['trips' => $fmt($r['trips'], false), 'explanation' => $r['explanation'], 'declare' => false];
            foreach (['types' => CwSampleData::TYPES, 'sources' => CwSampleData::SOURCES] as $key => $list2) {
                foreach ($list2 as $code => $name) {
                    $raw[$key][$code] = ['trip' => $fmt($r[$key][$code][1] ?? null, false), 'tan' => $fmt($r[$key][$code][0] ?? null, true)];
                }
            }
            foreach (CwSampleData::MATERIALS as $code => $m) {
                $raw['materials'][$code] = $fmt($r['materials'][$code] ?? null, true);
            }
            $errors = [];
        }

        return [
            'record'  => $r,
            'raw'     => $raw,
            'errors'  => $errors,
            'due'     => cwDue($month),
            'overdue' => cwOverdue($r),
            'flash'   => pullFlash(),
        ];
    }
}
