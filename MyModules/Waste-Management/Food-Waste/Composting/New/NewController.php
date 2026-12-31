<?php
declare(strict_types=1);

/**
 * NewController: the logic of the "Rekod Pengkomposan" page (New.php), URS C4.
 *
 * Centre staff choose the receipts that went into a machine. The waste weight put in is the
 * total net weight of those receipts (received - rejected); it is never typed (C4.4). The
 * compost out can be recorded now or left empty while the waste is still in the machine
 * (about 24 hours). Compost that comes out is added to the centre's stock (C5).
 * Composting records do not go through the supervisors.
 *
 * GET  shows the form (from ?pusat=, as from "Penerimaan belum dimasukkan ke mesin":
 *      that centre, its first empty machine and all its waiting receipts are filled in).
 * POST reads and checks the form, saves it, then ALWAYS redirects:
 *        - refused: back to the form with a message, keeping what was typed;
 *        - saved:   to "Senarai Pengkomposan" with the new ID.
 *
 * Checks: the machine belongs to the centre; at least one receipt; each receipt is at that
 * centre, not sent back for correction, not already in another record, and received on or
 * before the start date; net weight above 0; compost out 0 to 5000 kg and not more than the
 * waste put in; finish date needed with the compost out, not before the start, not in the future.
 * A yield outside YIELD_MIN to YIELD_MAX % is only a warning (F3), and so is a machine that had
 * another batch inside at the same time.
 *
 * Saving inserts fw_composting and its receipts, with audit('CREATED'), in one transaction
 * (Composting/CompostingData.php).
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once __DIR__ . '/NewModel.php';
require_once dirname(__DIR__, 2) . '/Report/ReportChanges.php';   // an old record changes a finished report
require_once dirname(__DIR__, 2) . '/Record/FieldError.php';

const FW_COMPOSTING_TABLE  = 'fw_composting';
const FW_COMPOSTING_MAX_KG = 5000;

if (!function_exists('fwCompostingRead')) {
    /**
     * Read the form fields (names in BM, as in the form).
     *
     * @return array<string,mixed>
     */
    function fwCompostingRead(): array
    {
        $field    = static fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        $receipts = is_array($_POST['penerimaan'] ?? null) ? array_values(array_unique(array_filter($_POST['penerimaan'], 'is_string'))) : [];

        return [
            'pusat_kompos' => $field('pusat_kompos'),
            'mesin'        => $field('mesin'),
            'tarikh_mula'  => $field('tarikh_mula'),
            'penerimaan'   => $receipts,
            'berat_keluar' => $field('berat_keluar'),
            'tarikh_siap'  => $field('tarikh_siap'),
            'catatan'      => mb_substr(str_replace("\r\n", "\n", $field('catatan')), 0, 1000),   // a line break is one character, as the browser counts it
        ];
    }
}

if (!function_exists('fwCompostingDate')) {
    /** A valid Y-m-d date? */
    function fwCompostingDate(string $date): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
    }
}

if (!function_exists('fwCompostingInput')) {
    /** Waste put into the machine: the total net weight of the chosen receipts. */
    function fwCompostingInput(array $ids, array $receipts): float
    {
        $kg = 0.0;
        foreach ($ids as $id) {
            $kg += $receipts[$id]['net_kg'] ?? 0.0;
        }

        return round($kg, 2);
    }
}

if (!function_exists('fwCompostingCheck')) {
    /**
     * Check the typed values. $editing = the record being edited: its own receipts may stay in it.
     *
     * @return string|null the message to show, or null when everything is valid
     */
    function fwCompostingCheck(array $data, array $choices, string $today, ?array $editing = null): ?string
    {
        if (($missing = fwMissing($data, ['pusat_kompos' => 'Pusat Kompos', 'mesin' => 'Mesin', 'tarikh_mula' => 'Tarikh Mula', 'penerimaan' => 'Penerimaan'])) !== null) {
            return $missing;
        }
        $centre = $data['pusat_kompos'];
        if (!array_key_exists($centre, $choices['centres'])) {
            return fwFieldError('pusat_kompos', 'Sila pilih pusat kompos.');
        }
        if (!in_array($data['mesin'], $choices['machines'][$centre] ?? [], true)) {
            return fwFieldError('mesin', 'Sila pilih mesin di pusat ini.');
        }
        $start = $data['tarikh_mula'];
        if (!fwCompostingDate($start) || $start > $today) {
            return fwFieldError('tarikh_mula', 'Sila pilih tarikh mula yang sah (bukan tarikh akan datang).');
        }

        if ($data['penerimaan'] === []) {
            return fwFieldError('penerimaan', 'Pilih sekurang-kurangnya satu penerimaan.');
        }
        $receipts = FwCompostingNewModel::receipts($editing);
        $used     = FwCompostingNewModel::usedReceipts();
        foreach ($data['penerimaan'] as $id) {
            $own = $editing !== null && in_array($id, $editing['receipts'], true);
            $r = $receipts[$id] ?? null;
            if ($r === null) {
                return fwFieldError('penerimaan', 'Penerimaan yang dipilih tidak dijumpai.');   // the typed value is not shown back
            }
            if ($r['centre'] !== $centre) {
                return fwFieldError('penerimaan', "Penerimaan {$id} bukan di pusat ini.");
            }
            if (!$own && $r['status'] === 'NEEDS_CORRECTION') {
                return fwFieldError('penerimaan', "Penerimaan {$id} dikembalikan untuk pembetulan; betulkan dahulu.");
            }
            if (!$own && isset($used[$id])) {
                return fwFieldError('penerimaan', "Penerimaan {$id} sudah dimasukkan ke mesin ({$used[$id]}).");
            }
            if ($r['date'] > $start) {
                return fwFieldError('penerimaan', "Penerimaan {$id} diterima pada " . fwDate('d M Y', $r['date']) . ', selepas tarikh mula.');
            }
        }
        $input = fwCompostingInput($data['penerimaan'], $receipts);
        if ($input <= 0) {
            return fwFieldError('penerimaan', 'Berat bersih penerimaan yang dipilih ialah 0 kg (semua ditolak).');
        }

        if ($data['berat_keluar'] === '') {
            // Still in the machine
            return $data['tarikh_siap'] === '' ? null : fwFieldError('berat_keluar', 'Isi berat kompos keluar, atau kosongkan tarikh siap.');
        }

        return fwCompostingOutputCheck($data['berat_keluar'], $data['tarikh_siap'], $start, $input, $today);
    }
}

if (!function_exists('fwCompostingOutputCheck')) {
    /**
     * Check the compost out and the finish date (C4.5). $start and $input belong to the same record.
     *
     * @return string|null the message to show, or null when everything is valid
     */
    function fwCompostingOutputCheck(string $kg, string $end, string $start, float $input, string $today): ?string
    {
        if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $kg) || (float) $kg > FW_COMPOSTING_MAX_KG) {
            return fwFieldError('berat_keluar', 'Berat kompos keluar mesti nombor antara 0 dan ' . number_format(FW_COMPOSTING_MAX_KG) . ' kg (dua titik perpuluhan).');
        }
        $output = (float) $kg;
        if ($output > $input) {
            return fwFieldError('berat_keluar', sprintf('Kompos keluar (%s kg) tidak boleh melebihi sisa dimasukkan (%s kg).', number_format($output, 2), number_format($input, 2)));
        }
        if ($end === '') {
            return fwFieldError('tarikh_siap', 'Sila pilih tarikh siap kerana berat kompos keluar diisi.');
        }
        if (!fwCompostingDate($end) || $end > $today) {
            return fwFieldError('tarikh_siap', 'Sila pilih tarikh siap yang sah (bukan tarikh akan datang).');
        }
        if ($end < $start) {
            return fwFieldError('tarikh_siap', 'Tarikh siap tidak boleh sebelum tarikh mula.');
        }

        return null;
    }
}

if (!function_exists('fwCompostingValues')) {
    /**
     * The typed values as they are stored.
     *
     * @param array<string,array<string,mixed>> $receipts all receipts, with net_kg
     */
    function fwCompostingValues(array $data, array $receipts): array
    {
        $output = $data['berat_keluar'] === '' ? null : round((float) $data['berat_keluar'], 2);
        $kg     = [];
        foreach ($data['penerimaan'] as $id) {
            $kg[$id] = $receipts[$id]['net_kg'];
        }

        return [
            'centre'     => $data['pusat_kompos'],
            'machine'    => $data['mesin'],
            'start_date' => $data['tarikh_mula'],
            'end_date'   => $output === null ? '' : $data['tarikh_siap'],
            'receipts'   => $data['penerimaan'],
            'receipt_kg' => $kg,
            'input_kg'   => fwCompostingInput($data['penerimaan'], $receipts),
            'output_kg'  => $output,
            'note'       => $data['catatan'],
            'status'     => $output === null ? 'COMPOST_PROCESSING' : 'COMPOST_READY',
        ];
    }
}

if (!function_exists('fwCompostingFail')) {
    /** Saving was refused: keep what was typed and go back to the form. */
    function fwCompostingFail(string $message, array $data): never
    {
        setFlash('error', $message);
        $_SESSION['fw_composting_old'] = $data;

        redirect(routeUrl('waste-food-composting-new'), 303);
    }
}

if (!function_exists('fwCompostingMachineWarning')) {
    /** After saving: tell the user when the machine had another batch inside at the same time. */
    function fwCompostingMachineWarning(array $values, string $refNo): void
    {
        $other = FwCompostingData::machineClash($values['machine'], $values['start_date'], $values['end_date'], $refNo);
        if ($other === null) {
            return;
        }
        $day = static fn (string $d): string => fwDate('d M Y', $d);
        setFlash('warning', $other['end'] === ''
            ? "Mesin {$values['machine']} masih berisi {$other['no']} sejak {$day($other['start'])}. Jika sudah siap, isi berat kompos keluar rekod itu. Jika tidak, semak mesin yang dipilih."
            : "Mesin {$values['machine']} juga digunakan untuk {$other['no']} ({$day($other['start'])} hingga {$day($other['end'])}). Semak mesin dan tarikh.");
    }
}

if (!function_exists('fwCompostingSave')) {
    /** Handle the form POST. */
    function fwCompostingSave(array $choices): never
    {
        $data  = fwCompostingRead();
        $error = fwCompostingCheck($data, $choices, date('Y-m-d'));
        if ($error !== null) {
            fwCompostingFail($error, $data);
        }

        $values = fwCompostingValues($data, FwCompostingNewModel::receipts());
        ['input_kg' => $input, 'output_kg' => $output] = $values;
        $refNo  = FwCompostingNewModel::create($values + [
            'created_by'      => currentUserId(),   // may change this record later
            'created_by_name' => userDisplayName(),
            'created_at'      => date('Y-m-d H:i'),
        ]);

        $message = sprintf('Pengkomposan berjaya direkod. ID: %s. %d penerimaan, %s kg dimasukkan ke Mesin %s.',
            $refNo, count($data['penerimaan']), number_format($input, 2), $data['mesin']);
        if ($output === null) {
            setFlash('success', $message . ' Selepas siap, buka rekod ini dan isi berat kompos keluar.');
        } else {
            $yield = $output / $input * 100;
            setFlash('success', $message . sprintf(' Kompos keluar %s kg (kadar hasil %.1f%%) ditambah ke stok.', number_format($output, 2), $yield));
            if (FwCompostingData::yieldOutside($yield, $data['tarikh_mula']) && $data['catatan'] === '') {
                setFlash('warning', sprintf('Kadar hasil %.1f%% di luar julat rujukan %d–%d%%. Semak berat; jika betul, tambah catatan.',
                    $yield, FwCompostingData::yieldMin($data['tarikh_mula']), FwCompostingData::yieldMax($data['tarikh_mula'])));
            }
        }
        fwCompostingMachineWarning($values, $refNo);
        fwReportEditMessage('COMPOSTING', $values, $values);
        redirect(routeUrl('waste-food-composting'), 303);
    }
}

if (!function_exists('handleFwCompostingNew')) {
    /**
     * Run the "Rekod Pengkomposan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwCompostingNew(): array
    {
        fwRequireAccess();

        $choices = [
            'centres'  => FwCompostingNewModel::centreOptions(),
            'machines' => FwCompostingNewModel::machineOptions(),
        ];

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwCompostingSave($choices);
        }

        // ---------- Normal page view ----------
        $old = $_SESSION['fw_composting_old'] ?? [];
        unset($_SESSION['fw_composting_old']);
        $waiting = FwCompostingNewModel::waitingReceipts();

        // Opened from "Penerimaan belum dimasukkan ke mesin": that centre, its first empty machine, all its receipts
        if ($old === [] && is_string($_GET['pusat'] ?? null) && array_key_exists($_GET['pusat'], $choices['centres'])) {
            $centre   = $_GET['pusat'];
            $machines = $choices['machines'][$centre] ?? [];
            $empty    = array_filter($machines, static fn (string $m): bool => FwCompostingData::machineClash($m, date('Y-m-d'), '') === null);
            $old = [
                'pusat_kompos' => $centre,
                'mesin'        => reset($empty) ?: ($machines[0] ?? ''),
                'penerimaan'   => array_column(array_filter($waiting, static fn (array $r): bool => $r['centre'] === $centre), 'reference_no'),
            ];
        }

        // Group the waiting receipts by centre for the checkbox list
        $byCentre = [];
        foreach ($waiting as $r) {
            $byCentre[$r['centre']][] = $r;
        }

        $old = is_array($old) ? $old : [];
        $chosen = is_array($old['penerimaan'] ?? null) ? $old['penerimaan'] : [];

        return $choices + [
            'waiting'    => $byCentre,
            'inputKg'    => fwCompostingInput($chosen, FwCompostingNewModel::receipts()),
            'refNo'      => FwCompostingNewModel::previewReferenceNo(),
            'refHelp'    => 'Dijana oleh sistem semasa disimpan.',
            'receiptHelp' => 'Penerimaan di pusat ini yang belum dimasukkan ke mana-mana mesin. Satu penerimaan hanya boleh dimasukkan sekali.',
            'refData'    => FwCompostingNewModel::referenceData(),
            'today'      => date('Y-m-d'),
            'old'        => $old,
            'flash'      => pullFlash(),
        ];
    }
}
