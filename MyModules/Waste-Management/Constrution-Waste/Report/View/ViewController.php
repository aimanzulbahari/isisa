<?php
declare(strict_types=1);

/**
 * ViewController: the logic of "Rekod Bulanan" (View.php), one month's MRF report.
 *
 * Shows the six steps, the checks made when the report was sent, the reconciliation, the figures
 * by waste type and by source (month and year so far), what left the MRF, PPKP's summary for the
 * committee (CwSummary.php)
 * and the record's history. The next step is a POST (tindakan), checked here again:
 *
 *   step 1 PPKP        TERIMA (accept) | KEMBALI (return to McSynergy, note required)
 *   step 2 PPKP        RUMUSAN (write the summary) | REKOD (record it, summary required; goes to PPKP Kanan)
 *   step 3 PPKP Kanan  RUMUSAN (edit the summary)
 *   step 3 PPKP Kanan  SEMAK (checked) | BETUL (correct figures, reason required) | KEMBALI
 *   steps 1 to 3       BETUL_TRIP (correct or remove one trip of a month with a trip file, reason
 *                      required; old values kept, figures worked out again) by whoever's turn it is
 *   step 4 PPKP Kanan  REKON (run the reconciliation)
 *   step 5 PPKP Kanan  SAH (verify; each failed check needs an explanation) | KUNCI (lock)
 *   step 6 Pentadbir   BUKA (reopen to step 3, reason required)
 *
 * A form opened before somebody else changed the record is refused (versi).
 *
 * A month with a trip file also has tabs (?tab=): Ringkasan, Senarai Trip, Harian, Panel, Kawasan.
 * ?pdf=1 opens McSynergy's PDF report (kept in storage, see CwReport).
 *
 * Every change is saved with CwReport::save() (one transaction; the history goes to cw_report_log).
 */

require_once dirname(__DIR__, 2) . '/Shared/Figures.php';
require_once dirname(__DIR__, 2) . '/CwTripFile.php';
require_once dirname(__DIR__, 2) . '/CwSummary.php';

const CW_REASON_MIN = 5;
const CW_TRIPS_PER_PAGE = 50;
const CW_VIEW_TABS = [
    'ringkasan' => ['Ringkasan', 'bi-clipboard-data'],
    'trip'      => ['Senarai Trip', 'bi-truck'],
    'harian'    => ['Harian', 'bi-calendar3'],
    'panel'     => ['Panel', 'bi-people'],
    'kawasan'   => ['Kawasan', 'bi-geo-alt'],
];

if (!function_exists('cwViewNote')) {
    /** A required note of CW_REASON_MIN to CW_NOTE_MAX characters, or null with a flash message. */
    function cwViewNote(string $field, string $what): ?string
    {
        $note = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
        if (mb_strlen($note) < CW_REASON_MIN || mb_strlen($note) > CW_NOTE_MAX) {
            setFlash('error', sprintf('%s mesti antara %d dan %d aksara.', $what, CW_REASON_MIN, CW_NOTE_MAX));
            $_SESSION['cw_view_old'] = [$field => mb_substr($note, 0, CW_NOTE_MAX)];
            $_SESSION['cw_error_field'] = $field;

            return null;
        }

        return $note;
    }

    /**
     * Save PPKP's summary for the committee (step 2 by PPKP, step 3 by PPKP Kanan).
     *
     * @return string|null error; null when saved
     */
    function cwViewSummary(array &$r, array $actor): ?string
    {
        $get    = static fn (string $k): string => is_string($_POST[$k] ?? null) ? trim(str_replace("\r\n", "\n", $_POST[$k])) : '';
        $text   = $get('rumusan');
        $issues = $get('isu');
        $acts   = $get('cadangan');
        $_SESSION['cw_view_old'] = ['rumusan' => mb_substr($text, 0, CW_SUMMARY_MAX), 'isu' => mb_substr($issues, 0, CW_SUMMARY_PART_MAX), 'cadangan' => mb_substr($acts, 0, CW_SUMMARY_PART_MAX)];

        // Semua kesilapan sekali gus; medan yang salah ditanda pada halaman (Shared/FlashAlert.php)
        $errors = array_filter([
            'rumusan'  => mb_strlen($text) < CW_SUMMARY_MIN || mb_strlen($text) > CW_SUMMARY_MAX ? sprintf('Rumusan mesti antara %d dan %s aksara.', CW_SUMMARY_MIN, number_format(CW_SUMMARY_MAX)) : null,
            'isu'      => mb_strlen($issues) > CW_SUMMARY_PART_MAX ? sprintf('Isu dan pemerhatian terlalu panjang (maksimum %s aksara).', number_format(CW_SUMMARY_PART_MAX)) : null,
            'cadangan' => mb_strlen($acts) > CW_SUMMARY_PART_MAX ? sprintf('Cadangan tindakan terlalu panjang (maksimum %s aksara).', number_format(CW_SUMMARY_PART_MAX)) : null,
        ]);
        if ($errors !== []) {
            $_SESSION['cw_error_field'] = implode(' ', array_keys($errors));

            return implode(' ', $errors);
        }
        unset($_SESSION['cw_view_old']);

        $before = cwSummaryOf($r);
        if ($before !== null && $before['text'] === $text && ($before['issues'] ?? '') === $issues && ($before['actions'] ?? '') === $acts) {
            return 'Tiada perubahan pada rumusan.';
        }
        $now = date('Y-m-d H:i');
        $r['summary'] = $before === null
            ? ['text' => $text, 'issues' => $issues, 'actions' => $acts, 'by' => $actor['title'], 'at' => $now, 'edits' => 0]
            : array_replace($before, ['text' => $text, 'issues' => $issues, 'actions' => $acts, 'edits' => (int) ($before['edits'] ?? 0) + 1, 'edited_by' => $actor['title'], 'edited_at' => $now]);
        cwLog($r, $before === null ? 'Rumusan PPKP untuk jawatankuasa ditulis' : 'Rumusan PPKP dikemas kini', $actor);

        return null;
    }

    /** Correct figures (step 3). @return string|null error; null when saved */
    function cwViewCorrect(array &$r, array $actor): ?string
    {
        $reason = is_string($_POST['sebab'] ?? null) ? trim($_POST['sebab']) : '';
        $changes = [];
        $bad = false;
        $raw = [];
        foreach (['types' => ['jenis', CwReport::TYPES], 'sources' => ['sumber', CwReport::SOURCES]] as $key => [$field, $list]) {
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
            if ($error !== 'Tiada angka yang diubah.' && !$bad) {
                $_SESSION['cw_error_field'] = 'sebab';
            }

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

    /**
     * Correct or remove one trip (steps 1 to 3). The trip's old values are kept in the record's
     * corrections and history; the month's figures are worked out again from the trips.
     *
     * @return string|null error; null when saved
     */
    function cwViewTripCorrect(array &$r, array $actor, ?array &$changed = null): ?string
    {
        $id     = is_string($_POST['trip'] ?? null) ? $_POST['trip'] : '';
        $trips  = CwReport::trips($r['month']);
        $index  = array_search($id, array_column($trips, 'id'), true);
        if ($index === false) {
            return 'Trip tidak dijumpai.';
        }
        $before = $trips[$index];
        $remove = ($_POST['padam'] ?? '') === '1';
        $reason = is_string($_POST['sebab'] ?? null) ? trim($_POST['sebab']) : '';
        $type   = is_string($_POST['jenis'] ?? null) ? $_POST['jenis'] : '';
        $area   = is_string($_POST['kawasan'] ?? null) ? $_POST['kawasan'] : '';
        $weight = is_string($_POST['berat'] ?? null) ? str_replace([',', ' '], '', $_POST['berat']) : '';
        $remark = is_string($_POST['catatan'] ?? null) ? CwReference::key($_POST['catatan']) : '';
        $_SESSION['cw_view_old'] = ['trip' => compact('id', 'type', 'area', 'weight', 'remark', 'reason') + ['remove' => $remove]];

        $min = CwReference::limit('TRIP_KG_MIN');
        $max = CwReference::limit('TRIP_KG_MAX');
        // Semua kesilapan sekali gus; medan yang salah ditanda pada halaman (Shared/FlashAlert.php)
        $errors = array_filter([
            'jenis'   => !$remove && !isset(CwReference::TYPES[$type]) ? 'Pilih jenis sisa.' : null,
            'kawasan' => !$remove && !isset(CwReference::areas()[$area]) ? 'Pilih kawasan.' : null,
            'berat'   => !$remove && (preg_match('/^\d{1,6}$/', $weight) !== 1 || (int) $weight < $min || (int) $weight > $max) ? sprintf('Berat mesti nombor bulat antara %s dan %s kg.', number_format($min), number_format($max)) : null,
            'catatan' => mb_strlen($remark) > 100 ? 'Nama syarikat terlalu panjang (maksimum 100 aksara).' : null,
            'sebab'   => mb_strlen($reason) < CW_REASON_MIN || mb_strlen($reason) > CW_NOTE_MAX ? sprintf('Sebab pembetulan mesti antara %d dan %d aksara.', CW_REASON_MIN, CW_NOTE_MAX) : null,
        ]);
        if ($errors !== []) {
            $_SESSION['cw_error_field'] = implode(' ', array_keys($errors));

            return implode(' ', $errors);
        }

        $label = static fn (array $t): array => [
            'jenis'   => CwReference::TYPES[$t['type']][0],
            'kawasan' => CwReference::areas()[$t['area']][0],
            'berat'   => number_format($t['kg']) . ' kg',
            'syarikat' => $t['remark'] !== '' ? $t['remark'] : '-',
        ];
        if ($remove) {
            array_splice($trips, $index, 1);
            $after = null;
            $what  = 'Trip ' . $id . ' (' . cwDate($before['date']) . ', ' . $before['plate'] . ', ' . number_format($before['kg']) . ' kg) dibuang';
        } else {
            $after = array_replace($before, ['type' => $type, 'area' => $area, 'kg' => (int) $weight, 'remark' => $remark]);
            $after = array_replace($after, cwTripSource($after));
            $changes = [];
            foreach ($label($after) as $key => $new) {
                $old = $label($before)[$key];
                if ($old !== $new) {
                    $changes[] = "{$key} {$old} → {$new}";
                }
            }
            if ($changes === []) {
                return 'Tiada perubahan pada trip ini.';
            }
            $trips[$index] = $after;
            $what = 'Trip ' . $id . ' dibetulkan: ' . implode(', ', $changes);
        }
        unset($_SESSION['cw_view_old']);

        $figures = cwTripFigures(cwTripTotals($trips));
        $r['trips']   = $figures['trips'];
        $r['types']   = $figures['types'];
        $r['sources'] = $figures['sources'];
        $r['amended'] = true;
        $r['corrections'][] = ['id' => $id, 'before' => $before, 'after' => $after, 'reason' => $reason, 'who' => $actor['title'], 'at' => date('Y-m-d H:i')];
        cwLog($r, $what . '. Sebab: ' . $reason, $actor);
        $changed = $trips;   // saved with the record (a removed trip is kept, marked removed)

        return null;
    }

    /**
     * The trips of the Senarai Trip tab after the search and filters, and the page asked for.
     *
     * @return array{rows:list<array<string,mixed>>,total:int,page:int,pages:int,filters:array<string,string>}
     */
    function cwViewTripList(array $trips, array $get): array
    {
        $f = [];
        foreach (['q', 'jenis', 'sumber', 'kawasan', 'tarikh'] as $key) {
            $f[$key] = is_string($get[$key] ?? null) ? trim($get[$key]) : '';
        }
        $q = CwReference::key($f['q']);
        $rows = array_values(array_filter($trips, static function (array $t) use ($f, $q): bool {
            return ($q === '' || str_contains($t['id'] . ' ' . $t['plate'] . ' ' . $t['remark'], $q))
                && ($f['jenis'] === '' || $t['type'] === $f['jenis'])
                && ($f['sumber'] === '' || $t['source'] === $f['sumber'])
                && ($f['kawasan'] === '' || $t['area'] === $f['kawasan'])
                && ($f['tarikh'] === '' || $t['date'] === $f['tarikh']);
        }));
        $pages = max(1, (int) ceil(count($rows) / CW_TRIPS_PER_PAGE));
        $page  = min($pages, max(1, (int) ($get['ms'] ?? 1)));

        return ['rows' => array_slice($rows, ($page - 1) * CW_TRIPS_PER_PAGE, CW_TRIPS_PER_PAGE), 'total' => count($rows), 'page' => $page, 'pages' => $pages, 'filters' => $f];
    }

    /** Panel contractors this month against last month (when last month has a trip file). @return array{rows:list<array<string,mixed>>,previous:?string} */
    function cwViewPanel(array $r, array $totals): array
    {
        $prevYm   = date('Y-m', strtotime($r['month'] . '-01 -1 month'));
        $prev     = CwReport::find($prevYm);
        $hasPrev  = $prev !== null && ($prev['trip_file'] ?? null) !== null;
        $prevTot  = $hasPrev ? cwTripTotals(CwReport::trips($prevYm))['panels'] : [];
        $rows = [];
        foreach (CwReference::panel() as $code => [$name, $active]) {
            $now = $totals['panels'][$code] ?? ['trips' => 0, 'kg' => 0];
            $was = $prevTot[$code] ?? ['trips' => 0, 'kg' => 0];
            if (!$active && $now['trips'] === 0 && $was['trips'] === 0) {
                continue;
            }
            $rows[] = ['code' => $code, 'name' => $name, 'active' => $active, 'now' => $now, 'was' => $hasPrev ? $was : null];
        }

        return ['rows' => $rows, 'previous' => $hasPrev ? cwMonthName($prevYm) : null];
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

        $allowed = [1 => ['TERIMA', 'KEMBALI', 'BETUL_TRIP'], 2 => ['RUMUSAN', 'REKOD', 'BETUL_TRIP'], 3 => ['SEMAK', 'BETUL', 'KEMBALI', 'BETUL_TRIP', 'RUMUSAN'], 4 => ['REKON'], 5 => ['SAH', 'KUNCI'], 6 => ['BUKA']];
        if (($action === 'BETUL' && ($r['trip_file'] ?? null) !== null) || ($action === 'BETUL_TRIP' && ($r['trip_file'] ?? null) === null)) {
            $allowed = [];   // a month with a trip file is corrected trip by trip; one without, figure by figure
        }
        if (!in_array($action, $allowed[$r['step']] ?? [], true)) {
            setFlash('error', 'Tindakan tidak sah untuk langkah ini.');
            redirect($back, 303);
        }

        switch ($action) {
            case 'TERIMA':
                $r['step'] = 2;
                cwLog($r, 'Laporan diterima', $actor);
                $msg = "Laporan {$month} diterima. Tulis rumusan PPKP untuk jawatankuasa, kemudian rekod dalam sistem.";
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
                cwLog($r, 'Dikembalikan kepada ' . CwReport::OPERATOR . ': ' . $note, $actor);
                $msg = "Laporan {$month} dikembalikan kepada " . CwReport::OPERATOR . ' untuk pembetulan.';
                break;

            case 'RUMUSAN':
                $error = cwViewSummary($r, $actor);
                if ($error !== null) {
                    setFlash('error', $error);
                    redirect(routeUrl('waste-construction-report-view', ['bulan' => $r['month'], 'rumusan' => 1]) . '#rumusan', 303);
                }
                CwReport::save($r);
                setFlash('success', 'Rumusan disimpan. Ia akan dimuatkan dalam laporan jawatankuasa (bahagian L).');
                redirect($back . '#rumusan', 303);

            case 'REKOD':
                if (cwSummaryOf($r) === null) {
                    setFlash('error', 'Tulis rumusan PPKP untuk jawatankuasa dahulu, kemudian rekod laporan.');
                    redirect(routeUrl('waste-construction-report-view', ['bulan' => $r['month'], 'rumusan' => 1]) . '#rumusan', 303);
                }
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
                CwReport::save($r);
                setFlash('success', 'Pembetulan disimpan. Nilai asal ' . CwReport::OPERATOR . ' dikekalkan dalam sejarah.');
                redirect($back, 303);

            case 'BETUL_TRIP':
                $tripBack = routeUrl('waste-construction-report-view', ['bulan' => $r['month'], 'tab' => 'trip']);
                $tripsAfter = null;
                $error = cwViewTripCorrect($r, $actor, $tripsAfter);
                if ($error !== null) {
                    setFlash('error', $error);
                    redirect(routeUrl('waste-construction-report-view', ['bulan' => $r['month'], 'tab' => 'trip', 'betul_trip' => (string) ($_POST['trip'] ?? '')]) . '#betul-trip', 303);
                }
                CwReport::save($r, $tripsAfter);
                setFlash('success', 'Trip ' . $_POST['trip'] . (($_POST['padam'] ?? '') === '1' ? ' dibuang' : ' dibetulkan') . '. Jumlah bulan ini dikira semula; nilai asal dikekalkan dalam sejarah.');
                redirect($tripBack, 303);

            case 'REKON':
                $items      = cwReconChecks($r, CwReport::all());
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
                $missingFields = [];
                foreach ($r['recon']['items'] ?? [] as $c) {
                    if ($c['ok'] === false) {
                        $text = is_string($_POST['penjelasan'][$c['code']] ?? null) ? trim($_POST['penjelasan'][$c['code']]) : '';
                        $explain[$c['code']] = mb_substr($text, 0, CW_NOTE_MAX);
                        if (mb_strlen($text) < CW_REASON_MIN) {
                            $missing++;
                            $missingFields[] = 'penjelasan[' . $c['code'] . ']';
                        }
                    }
                }
                if ($missing) {
                    $_SESSION['cw_view_old'] = ['penjelasan' => $explain];
                    $_SESSION['cw_error_field'] = implode(' ', $missingFields);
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

        CwReport::save($r);
        setFlash('success', $msg);
        redirect($back, 303);
    }
}

if (!function_exists('cwViewPdf')) {
    /** ?pdf=1: send McSynergy's PDF. A draft's PDF only to McSynergy and administrators. */
    function cwViewPdf(array $r, array $actor): never
    {
        $back = routeUrl('waste-construction-report-view', ['bulan' => $r['month']]);
        if ($r['step'] === 0 && !in_array($actor['key'], ['MCS', 'ADMIN'], true)) {
            setFlash('error', 'Laporan ini belum dihantar.');
            redirect($back, 303);
        }
        $file = CwReport::pdfFile($r['attachment']['path'] ?? null);
        if ($file === null) {
            setFlash('error', $r['attachment'] !== null ? 'Fail PDF tiada dalam storan (rekod contoh tidak mempunyai fail).' : 'Tiada laporan PDF bagi bulan ini.');
            redirect($back, 303);
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $name = str_replace(['"', '\\'], '', $r['attachment']['name']);
        header('Content-Type: application/pdf');
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: inline; filename="' . preg_replace('/[^\x20-\x7E]/', '_', $name) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($file);
        exit;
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
        $all   = CwReport::all();
        $r     = preg_match('/^\d{4}-\d{2}$/', $month) === 1 ? ($all[$month] ?? null) : null;
        if ($r === null) {
            setFlash('error', 'Laporan bulan itu tidak dijumpai.');
            redirect(routeUrl('waste-construction-report'), 303);
        }

        if (($_GET['pdf'] ?? '') === '1') {
            cwViewPdf($r, cwActor());
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (isset($_POST['cuba_sebagai'])) {
                cwHandleTry(routeUrl('waste-construction-report-view', ['bulan' => $month]));
            }
            cwViewSave($r, cwActor());
        }

        $actor = cwActor();
        $old   = $_SESSION['cw_view_old'] ?? [];
        unset($_SESSION['cw_view_old']);

        $mayAct = cwMayAct($r, $actor);

        // Tabs of a month with a trip file
        $trips  = ($r['trip_file'] ?? null) !== null ? CwReport::trips($month) : [];
        $tab    = $trips !== [] && is_string($_GET['tab'] ?? null) && isset(CW_VIEW_TABS[$_GET['tab']]) ? $_GET['tab'] : 'ringkasan';
        $totals = $trips !== [] ? cwTripTotals($trips) : null;
        $mayFixTrip = $trips !== [] && $mayAct && in_array($r['step'], [1, 2, 3], true);
        $fixId  = $mayFixTrip && is_string($_GET['betul_trip'] ?? null) ? $_GET['betul_trip'] : '';
        $fixing = null;
        foreach ($fixId !== '' ? $trips : [] as $t) {
            if ($t['id'] === $fixId) {
                $fixing = $t;
                break;
            }
        }

        return [
            'summary'    => cwSummaryOf($r),
            'maySummary' => $mayAct && in_array($r['step'], [2, 3], true),
            'summaryDraft' => $mayAct && in_array($r['step'], [2, 3], true) && cwHasData($r) ? cwSummaryDraft($r, CwReport::all()) : '',
            'trips'      => $trips,
            'totals'     => $totals,
            'tab'        => $tab,
            'tripList'   => $tab === 'trip' ? cwViewTripList($trips, $_GET) : null,
            'panel'      => $tab === 'panel' && $totals !== null ? cwViewPanel($r, $totals) : null,
            'mayFixTrip' => $mayFixTrip,
            'fixing'     => $fixing,
            'r'          => $r,
            'status'     => cwStatus($r),
            'actor'      => $actor,
            'mayAct'     => $mayAct,
            'hasData'    => cwHasData($r),
            'checks'     => cwHasData($r) ? cwSubmitChecks($r) : [],
            'all'        => $all,
            'correcting' => $mayAct && $r['step'] === 3 && ($_GET['betul'] ?? '') === '1' && ($r['trip_file'] ?? null) === null,
            'old'        => is_array($old) ? $old : [],
            'submitUrl'  => routeUrl('waste-construction-report-submit', ['bulan' => $month]),
            'postUrl'    => routeUrl('waste-construction-report-view', ['bulan' => $month]),
            'flash'      => pullFlash(),
        ];
    }
}
