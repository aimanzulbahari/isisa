<?php
declare(strict_types=1);

/**
 * ViewController: the logic of "Rekod Bulanan" (View.php), one month's MRF report.
 *
 * Shows the six steps, the checks made when the report was sent, the reconciliation, the figures
 * by waste type and by source (month and year so far), what left the MRF, PPKP's observations
 * and the record's history. The next step is a POST (tindakan), checked here again:
 *
 *   step 1 PPKP        TERIMA (accept) | KEMBALI (return to McSynergy, note required)
 *   step 2 PPKP        CERAPAN (add an observation) | REKOD (record it; goes to PPKP Kanan)
 *   step 3 PPKP Kanan  SEMAK (checked) | BETUL (correct figures, reason required) | KEMBALI
 *   step 4 PPKP Kanan  REKON (run the reconciliation)
 *   step 5 PPKP Kanan  SAH (verify; each failed check needs an explanation) | KUNCI (lock)
 *   step 6 Pentadbir   BUKA (reopen to step 3, reason required)
 *
 * A form opened before somebody else changed the record is refused (versi).
 */

require_once dirname(__DIR__, 2) . '/Shared/Figures.php';

const CW_REASON_MIN = 5;
const CW_OBS_FILE_MAX = 5 * 1024 * 1024;

if (!function_exists('cwViewNote')) {
    /** A required note of CW_REASON_MIN to CW_NOTE_MAX characters, or null with a flash message. */
    function cwViewNote(string $field, string $what): ?string
    {
        $note = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
        if (mb_strlen($note) < CW_REASON_MIN || mb_strlen($note) > CW_NOTE_MAX) {
            setFlash('error', sprintf('%s mesti antara %d dan %d aksara.', $what, CW_REASON_MIN, CW_NOTE_MAX));
            $_SESSION['cw_view_old'] = [$field => mb_substr($note, 0, CW_NOTE_MAX)];

            return null;
        }

        return $note;
    }

    /** Add an observation (step 2). @return string|null error */
    function cwViewObservation(array &$r, array $actor): ?string
    {
        $date  = is_string($_POST['tarikh'] ?? null) ? $_POST['tarikh'] : '';
        $trips = is_string($_POST['trip'] ?? null) ? trim($_POST['trip']) : '';
        $note  = is_string($_POST['catatan'] ?? null) ? trim($_POST['catatan']) : '';
        $first = $r['month'] . '-01';
        $last  = date('Y-m-t', strtotime($first));

        $error = match (true) {
            preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || $date < $first || $date > $last => 'Tarikh cerapan mesti dalam bulan ' . cwMonthName($r['month']) . '.',
            preg_match('/^\d{1,4}$/', $trips) !== 1                                              => 'Bilangan trip dicerap mesti nombor bulat.',
            mb_strlen($note) > 500                                                               => 'Catatan terlalu panjang (maksimum 500 aksara).',
            default                                                                              => null,
        };
        if ($error !== null) {
            $_SESSION['cw_view_old'] = ['tarikh' => $date, 'trip' => $trips, 'catatan' => mb_substr($note, 0, 500)];

            return $error;
        }

        // Attachments (photos or WhatsApp files): checked, but only their names are kept (sample data)
        $names = [];
        $files = $_FILES['lampiran_cerapan'] ?? null;
        if (is_array($files) && is_array($files['name'] ?? null)) {
            foreach ($files['name'] as $i => $name) {
                if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
                if ($files['error'][$i] !== UPLOAD_ERR_OK || (int) $files['size'][$i] > CW_OBS_FILE_MAX || !in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'], true)) {
                    $_SESSION['cw_view_old'] = ['tarikh' => $date, 'trip' => $trips, 'catatan' => $note];

                    return 'Lampiran mesti gambar (JPG, PNG) atau PDF, maksimum 5 MB setiap satu.';
                }
                $names[] = mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '_', basename((string) $name)) ?? 'fail', 0, 80);
            }
        }

        $r['observations'][] = ['date' => $date, 'trips' => (int) $trips, 'note' => $note, 'files' => implode(', ', $names), 'by' => $actor['title'], 'at' => date('Y-m-d H:i')];
        usort($r['observations'], static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
        cwLog($r, 'Cerapan ditambah (' . cwDate($date) . ', ' . (int) $trips . ' trip)', $actor);

        return null;
    }

    /** Correct figures (step 3). @return string|null error; null when saved */
    function cwViewCorrect(array &$r, array $actor): ?string
    {
        $reason = is_string($_POST['sebab'] ?? null) ? trim($_POST['sebab']) : '';
        $changes = [];
        $bad = false;
        $raw = [];
        foreach (['types' => ['jenis', CwSampleData::TYPES], 'sources' => ['sumber', CwSampleData::SOURCES]] as $key => [$field, $list]) {
            foreach ($list as $code => $name) {
                foreach ([1 => 'trip', 0 => 'tan'] as $idx => $part) {
                    $s = is_string($_POST[$field][$code][$part] ?? null) ? trim($_POST[$field][$code][$part]) : '';
                    $raw[$field][$code][$part] = $s;
                    $ok = $idx === 1 ? preg_match('/^\d{1,5}$/', $s) === 1 || ($s === '' && $r[$key][$code][1] === null) : preg_match('/^\d{1,5}(\.\d{1,2})?$/', $s) === 1;
                    if (!$ok) {
                        $bad = true;
                        continue;
                    }
                    $new = $s === '' ? null : ($idx === 1 ? (int) $s : round((float) $s, 2));
                    $old = $r[$key][$code][$idx];
                    $same = $new === null || $old === null ? $new === $old : abs((float) $new - (float) $old) < CW_TOL;
                    if (!$same) {
                        $changes[] = [$key, $code, $idx, $old, $new, $name];
                    }
                }
            }
        }
        $raw['sebab'] = $reason;

        $error = match (true) {
            $bad                                                                   => 'Trip mesti nombor bulat dan berat paling banyak 2 tempat perpuluhan.',
            $changes === []                                                        => 'Tiada angka yang diubah.',
            mb_strlen($reason) < CW_REASON_MIN || mb_strlen($reason) > CW_NOTE_MAX => sprintf('Sebab pembetulan mesti antara %d dan %d aksara.', CW_REASON_MIN, CW_NOTE_MAX),
            default                                                                => null,
        };
        if ($error !== null) {
            $_SESSION['cw_view_old'] = ['betul' => $raw];

            return $error;
        }

        foreach ($changes as [$key, $code, $idx, $old, $new, $name]) {
            $r[$key][$code][$idx] = $new;
            $f = static fn ($x) => $x === null ? '—' : ($idx === 1 ? cwInt($x) : cwTonnes($x));
            cwLog($r, 'Pembetulan ' . $name . ' (' . ($idx === 1 ? 'trip' : 'berat') . '): ' . $f($old) . ' → ' . $f($new) . '. Sebab: ' . $reason, $actor);
        }
        $r['amended'] = true;

        return null;
    }

    function cwViewSave(array $r, array $actor): never
    {
        $back   = routeUrl('waste-construction-report-view', ['bulan' => $r['month']]);
        $action = is_string($_POST['tindakan'] ?? null) ? $_POST['tindakan'] : '';
        $month  = cwMonthName($r['month']);

        if (!cwMayAct($r, $actor)) {
            setFlash('error', 'Anda tidak boleh mengambil tindakan pada langkah ini.');
            redirect($back, 303);
        }
        if (($_POST['versi'] ?? '') !== $r['version']) {
            setFlash('warning', CW_RECORD_CHANGED);
            redirect($back, 303);
        }

        $allowed = [1 => ['TERIMA', 'KEMBALI'], 2 => ['CERAPAN', 'REKOD'], 3 => ['SEMAK', 'BETUL', 'KEMBALI'], 4 => ['REKON'], 5 => ['SAH', 'KUNCI'], 6 => ['BUKA']];
        if (!in_array($action, $allowed[$r['step']] ?? [], true)) {
            setFlash('error', 'Tindakan tidak sah untuk langkah ini.');
            redirect($back, 303);
        }

        switch ($action) {
            case 'TERIMA':
                $r['step'] = 2;
                cwLog($r, 'Laporan diterima', $actor);
                $msg = "Laporan {$month} diterima. Tambah cerapan jika ada, kemudian rekod dalam sistem.";
                break;

            case 'KEMBALI':
                $note = cwViewNote('catatan_kembali', 'Apa yang perlu dibetulkan');
                if ($note === null) {
                    redirect($back, 303);
                }
                $r['step']     = 0;
                $r['returned'] = true;
                $r['note']     = $note;
                $r['recon']    = null;
                cwLog($r, 'Dikembalikan kepada ' . CwSampleData::OPERATOR . ': ' . $note, $actor);
                $msg = "Laporan {$month} dikembalikan kepada " . CwSampleData::OPERATOR . ' untuk pembetulan.';
                break;

            case 'CERAPAN':
                $error = cwViewObservation($r, $actor);
                if ($error !== null) {
                    setFlash('error', $error);
                    redirect($back . '#cerapan', 303);
                }
                CwSampleData::save($r);
                setFlash('success', 'Cerapan ditambah.');
                redirect($back . '#cerapan', 303);

            case 'REKOD':
                $r['step'] = 3;
                cwLog($r, 'Laporan direkod dalam sistem', $actor);
                $msg = "Laporan {$month} direkod. PPKP Kanan akan menyemaknya.";
                break;

            case 'SEMAK':
                $r['step'] = 4;
                cwLog($r, 'Semakan pegawai selesai', $actor);
                $msg = 'Semakan selesai. Jalankan rekonsiliasi.';
                break;

            case 'BETUL':
                $error = cwViewCorrect($r, $actor);
                if ($error !== null) {
                    setFlash('error', $error);
                    redirect(routeUrl('waste-construction-report-view', ['bulan' => $r['month'], 'betul' => 1]) . '#pembetulan', 303);
                }
                CwSampleData::save($r);
                setFlash('success', 'Pembetulan disimpan. Nilai asal ' . CwSampleData::OPERATOR . ' dikekalkan dalam sejarah.');
                redirect($back, 303);

            case 'REKON':
                $items      = cwReconChecks($r, CwSampleData::all());
                $r['recon'] = ['at' => date('Y-m-d H:i'), 'items' => $items, 'explain' => []];
                $r['step']  = 5;
                $n = count(array_filter($items, static fn (array $c): bool => $c['ok'] === false));
                cwLog($r, 'Rekonsiliasi dijalankan: ' . ($n ? "{$n} semakan perlu penjelasan" : 'semua lulus'), $actor);
                $msg = $n ? "Rekonsiliasi selesai: {$n} semakan perlu penjelasan sebelum disahkan." : 'Rekonsiliasi selesai: semua semakan lulus.';
                break;

            case 'SAH':
                if ($r['verified']) {
                    setFlash('info', 'Rekod ini sudah disahkan.');
                    redirect($back, 303);
                }
                $explain = [];
                $missing = 0;
                foreach ($r['recon']['items'] ?? [] as $c) {
                    if ($c['ok'] === false) {
                        $text = is_string($_POST['penjelasan'][$c['code']] ?? null) ? trim($_POST['penjelasan'][$c['code']]) : '';
                        $explain[$c['code']] = mb_substr($text, 0, CW_NOTE_MAX);
                        $missing += mb_strlen($text) < CW_REASON_MIN ? 1 : 0;
                    }
                }
                if ($missing) {
                    $_SESSION['cw_view_old'] = ['penjelasan' => $explain];
                    setFlash('error', 'Tulis penjelasan (sekurang-kurangnya ' . CW_REASON_MIN . ' aksara) bagi setiap semakan yang tidak lulus.');
                    redirect($back . '#tindakan', 303);
                }
                $r['recon']['explain'] = $explain;
                $r['verified'] = true;
                cwLog($r, 'Rekod disahkan' . ($explain ? ' dengan penjelasan bagi ' . count($explain) . ' semakan' : ''), $actor);
                $msg = "Rekod {$month} disahkan. Kunci rekod untuk menjadikannya muktamad.";
                break;

            case 'KUNCI':
                if (!$r['verified']) {
                    setFlash('error', 'Sahkan rekod dahulu sebelum dikunci.');
                    redirect($back, 303);
                }
                $r['step'] = 6;
                cwLog($r, 'Rekod dikunci', $actor);
                $msg = "Rekod {$month} dikunci dan sedia untuk laporan jawatankuasa.";
                break;

            case 'BUKA':
                $note = cwViewNote('sebab_buka', 'Sebab dibuka semula');
                if ($note === null) {
                    redirect($back, 303);
                }
                $r['step']     = 3;
                $r['verified'] = false;
                $r['recon']    = null;
                $r['amended']  = true;
                $r['imported'] = false;
                cwLog($r, 'Dibuka semula oleh pentadbir: ' . $note, $actor);
                $msg = "Rekod {$month} dibuka semula. PPKP Kanan perlu menyemaknya semula.";
                break;

            default:
                redirect($back, 303);
        }

        CwSampleData::save($r);
        setFlash('success', $msg);
        redirect($back, 303);
    }
}

if (!function_exists('handleCwReportView')) {
    /**
     * @return array<string,mixed>
     */
    function handleCwReportView(): array
    {
        requireAuth();
        $month = is_string($_GET['bulan'] ?? null) ? $_GET['bulan'] : '';
        $all   = CwSampleData::all();
        $r     = preg_match('/^\d{4}-\d{2}$/', $month) === 1 ? ($all[$month] ?? null) : null;
        if ($r === null) {
            setFlash('error', 'Laporan bulan itu tidak dijumpai.');
            redirect(routeUrl('waste-construction-report'), 303);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (isset($_POST['cuba_sebagai']) || isset($_POST['set_semula'])) {
                cwHandleTry(routeUrl('waste-construction-report-view', ['bulan' => $month]));
            }
            cwViewSave($r, cwActor());
        }

        $actor = cwActor();
        $old   = $_SESSION['cw_view_old'] ?? [];
        unset($_SESSION['cw_view_old']);

        $mayAct = cwMayAct($r, $actor);

        return [
            'r'          => $r,
            'status'     => cwStatus($r),
            'actor'      => $actor,
            'mayAct'     => $mayAct,
            'hasData'    => cwHasData($r),
            'checks'     => cwHasData($r) ? cwSubmitChecks($r) : [],
            'all'        => $all,
            'correcting' => $mayAct && $r['step'] === 3 && ($_GET['betul'] ?? '') === '1',
            'old'        => is_array($old) ? $old : [],
            'submitUrl'  => routeUrl('waste-construction-report-submit', ['bulan' => $month]),
            'postUrl'    => routeUrl('waste-construction-report-view', ['bulan' => $month]),
            'flash'      => pullFlash(),
        ];
    }
}
