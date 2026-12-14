<?php
declare(strict_types=1);

/**
 * DailyController: the logic of the "Kemasukan Harian" page (Daily.php), URS C2.
 *
 * A quick way to record a contractor's whole round: one row for each active premise of the
 * contractor that has no collection yet on the chosen date. The user types the weights, with
 * one vehicle for the round, and saves every filled row at once.
 *
 * Every row goes through the same checks as the single "Rekod Kutipan" form
 * (fwCollectionCheck: weight, vehicle capacity, unusual weight needs a note). If any filled row
 * fails, NOTHING is saved: the page comes back with what was typed and the problem shown on
 * that row, so a round is never half recorded.
 *
 * GET  ?tarikh=Y-m-d&kontraktor=KT01 shows the round.
 * POST saves, then ALWAYS redirects back to the same round (saved rows then show as recorded).
 *
 * Contractor: chosen from the list for now. When contractor accounts are linked
 * (user_assignment), take it from the logged-in contractor and hide the choice.
 *
 * TEMPORARY: saving goes to FwCollectionSampleData (session only), like the single form.
 */

require_once dirname(__DIR__) . '/New/NewController.php';

const FW_DAILY_NOTE_MAX = 1000;

if (!function_exists('fwDailyRound')) {
    /**
     * The round for a contractor and date: premises still to record, and those already recorded.
     *
     * @return array{todo:array<string,array<string,mixed>>,done:array<int,array<string,mixed>>}
     */
    function fwDailyRound(string $contractor, string $date, array $premises): array
    {
        $done = [];
        foreach (FwCollectionSampleData::rows() as $r) {
            if ($r['contractor'] === $contractor && $r['date'] === $date) {
                $done[$r['premise']] = [
                    'reference_no' => (string) $r['reference_no'],
                    'premise_name' => (string) ($premises[$r['premise']]['name'] ?? $r['premise']),
                    'weight_kg'    => (float) $r['weight_kg'],
                    'status'       => FwCollectionSampleData::STATUSES[$r['status']] ?? [$r['status'], 'neutral'],
                ];
            }
        }

        $todo = [];
        foreach ($premises as $ref => $p) {
            if ($p['contractor'] === $contractor && !isset($done[$ref])) {
                $todo[$ref] = $p + [
                    'centre_name' => FwPremiseSampleData::CENTRES[$p['centre']] ?? '-',
                    'band'        => FwCollectionNewModel::weightBand((string) $ref),
                ];
            }
        }

        return ['todo' => $todo, 'done' => array_values($done)];
    }
}

if (!function_exists('fwDailyChoice')) {
    /** The date and contractor of the round, from GET or POST; invalid values fall back to today / the first contractor. */
    function fwDailyChoice(array $source, array $contractors): array
    {
        $date = is_string($source['tarikh'] ?? null) ? $source['tarikh'] : '';
        $ok   = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
        if (!$ok || $date > date('Y-m-d')) {
            $date = date('Y-m-d');
        }
        $contractor = is_string($source['kontraktor'] ?? null) && isset($contractors[$source['kontraktor']])
            ? $source['kontraktor'] : (string) array_key_first($contractors);

        return [$date, $contractor];
    }
}

if (!function_exists('fwDailySave')) {
    /** Handle the form POST. */
    function fwDailySave(array $choices, array $contractors): never
    {
        [$date, $contractor] = fwDailyChoice($_POST, $contractors);
        $back = routeUrl('waste-food-collection-daily', ['tarikh' => $date, 'kontraktor' => $contractor]);
        $round   = fwDailyRound($contractor, $date, $choices['premises'])['todo'];
        $vehicle = is_string($_POST['kenderaan'] ?? null) ? trim($_POST['kenderaan']) : '';
        $posted  = is_array($_POST['baris'] ?? null) ? $_POST['baris'] : [];

        $typed = [];
        $rows  = [];
        $errors = [];
        foreach ($round as $ref => $p) {
            $in  = is_array($posted[$ref] ?? null) ? $posted[$ref] : [];
            $get = static fn (string $k): string => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
            $typed[$ref] = [
                'berat'   => mb_substr($get('berat'), 0, 20),
                'cara'    => mb_substr($get('cara'), 0, 20),
                'tong'    => mb_substr($get('tong'), 0, 5),
                'catatan' => mb_substr(preg_replace("/[ \t]+/u", ' ', $get('catatan')) ?? '', 0, FW_DAILY_NOTE_MAX),
            ];
            if ($typed[$ref]['berat'] === '') {
                continue;   // not collected / not typed yet
            }
            $data = [
                'tarikh_kutipan' => $date,
                'premis'         => (string) $ref,
                'kenderaan'      => $vehicle,
                'berat'          => $typed[$ref]['berat'],
                'cara_berat'     => $typed[$ref]['cara'],
                'bilangan_tong'  => $typed[$ref]['tong'],
                'pusat_kompos'   => (string) $p['centre'],
                'catatan'        => $typed[$ref]['catatan'],
            ];
            $error = fwCollectionCheck($data, $choices, date('Y-m-d'));
            if ($error !== null) {
                $errors[$ref] = $error;
            } else {
                $rows[$ref] = $data;
            }
        }

        $refuse = static function (string $message) use ($back, $typed, $errors, $vehicle): never {
            setFlash('error', $message);
            $_SESSION['fw_daily_old'] = ['back' => $back, 'vehicle' => $vehicle, 'rows' => $typed, 'errors' => $errors];
            redirect($back, 303);
        };
        if (!isset($choices['vehicles'][$vehicle]) || $choices['vehicles'][$vehicle]['contractor'] !== $contractor) {
            $refuse('Sila pilih kenderaan kontraktor ini.');
        }
        if ($errors !== []) {
            $refuse(count($errors) . ' baris perlu dibetulkan. Tiada rekod disimpan lagi.');
        }
        if ($rows === []) {
            $refuse('Masukkan berat bagi sekurang-kurangnya satu premis.');
        }

        $saved = [];
        foreach ($rows as $data) {
            $saved[] = FwCollectionNewModel::create(fwCollectionValues($data, $choices) + [
                'created_by'      => currentUserId(),   // cannot review these records (D2)
                'created_by_name' => userDisplayName(),
            ]);
        }

        setFlash('success', sprintf('%d kutipan direkod dan dihantar untuk semakan (%s).', count($saved), implode(', ', $saved)));
        $late = FwCollectionSampleData::lateDays($date, date('Y-m-d'));
        if ($late > 0) {
            setFlash('info', "Rekod ini ditanda lewat: dihantar {$late} hari selepas tarikh akhir.");
        }
        redirect($back, 303);
    }
}

if (!function_exists('handleFwCollectionDaily')) {
    /**
     * @return array<string,mixed>
     */
    function handleFwCollectionDaily(): array
    {
        requireAuth();

        $contractors = FwPremiseSampleData::CONTRACTORS;
        $choices = [
            'premises' => FwCollectionNewModel::premiseOptions(),
            'vehicles' => FwCollectionNewModel::vehicleOptions(),
            'centres'  => FwCollectionNewModel::centreOptions(),
            'methods'  => FwCollectionNewModel::methodOptions(),
        ];

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwDailySave($choices, $contractors);
        }

        // ---------- Show the round ----------
        [$date, $contractor] = fwDailyChoice($_GET, $contractors);
        $round = fwDailyRound($contractor, $date, $choices['premises']);

        $old = $_SESSION['fw_daily_old'] ?? [];
        unset($_SESSION['fw_daily_old']);
        $self = routeUrl('waste-food-collection-daily', ['tarikh' => $date, 'kontraktor' => $contractor]);
        if (!is_array($old) || ($old['back'] ?? '') !== $self) {
            $old = [];
        }

        $vehicles = array_filter($choices['vehicles'], static fn (array $v): bool => $v['contractor'] === $contractor);

        return [
            'date'        => $date,
            'today'       => date('Y-m-d'),
            'contractor'  => $contractor,
            'contractors' => $contractors,
            'vehicles'    => $vehicles,
            'vehicle'     => (string) ($old['vehicle'] ?? array_key_first($vehicles) ?? ''),
            'methods'     => $choices['methods'],
            'todo'        => $round['todo'],
            'done'        => $round['done'],
            'typed'       => is_array($old['rows'] ?? null) ? $old['rows'] : [],
            'errors'      => is_array($old['errors'] ?? null) ? $old['errors'] : [],
            'late'        => FwCollectionSampleData::lateDays($date, date('Y-m-d')),
            'maxKg'       => FW_COLLECTION_MAX_KG,
            'flash'       => pullFlash(),
        ];
    }
}
