<?php
declare(strict_types=1);

/**
 * EditController: the logic of the "Sunting Pengkomposan" page (Edit.php), URS C4 and D3.
 *
 * GET  ?id=KMP-... shows the form with the record's values.
 * POST checks the same rules as "Rekod Pengkomposan" (New/NewController.php), then saves. See
 *      Record/RecordPages.php for who may edit.
 *
 * The waste put in is still never typed (C4.4): it follows the ticked receipts. Receipts that stay
 * in the record keep the weight they had when they were put in (F17). The centre cannot change,
 * because the waste was received there. Compost out cannot be lowered below what the centre has
 * already sold or given away.
 *
 * To record the compost out of a batch that has just finished, use the Lihat page: no note needed.
 */

require_once dirname(__DIR__) . '/New/NewController.php';
require_once dirname(__DIR__) . '/RecordModel.php';

if (!function_exists('fwCompostingFormData')) {
    /** A stored composting record as form fields: the reverse of fwCompostingEditValues(). */
    function fwCompostingFormData(array $row): array
    {
        return [
            'pusat_kompos'  => (string) $row['centre'],
            'mesin'         => (string) $row['machine'],
            'tarikh_mula'   => (string) $row['start_date'],
            'penerimaan'    => $row['receipts'],
            'berat_keluar'  => $row['output_kg'] === null ? '' : number_format((float) $row['output_kg'], 2, '.', ''),
            'tarikh_siap'   => (string) $row['end_date'],
            'catatan'       => (string) $row['note'],
            'status_kompos' => (string) $row['status'],
        ];
    }
}

if (!function_exists('fwCompostingEditValues')) {
    /** The values to store. */
    function fwCompostingEditValues(array $data, array $row): array
    {
        $values = fwCompostingValues($data, FwCompostingNewModel::receipts($row));
        if ($values['output_kg'] !== null) {
            $values['status'] = $data['status_kompos'];
        }

        // The same receipts, only ticked in another order: nothing changed
        if (array_diff($values['receipts'], $row['receipts']) === [] && array_diff($row['receipts'], $values['receipts']) === []) {
            $values = array_replace($values, array_intersect_key($row, ['receipts' => 1, 'receipt_kg' => 1, 'input_kg' => 1]));
        }

        return $values;
    }
}

if (!function_exists('handleFwCompostingEdit')) {
    /**
     * Run the "Sunting Pengkomposan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwCompostingEdit(): array
    {
        $area = 'waste-food-composting';
        $row  = fwRecordOpen($area, [FwCompostingRecordModel::class, 'find']);
        fwRecordAllow($area, $row);

        $only     = [$row['centre'] => true];   // the only centre that will be accepted
        $finished = array_map(static fn (array $s): string => $s[0], array_diff_key(FwCompostingSampleData::STATUSES, ['COMPOST_PROCESSING' => true]));
        $choices  = [
            'centres'  => array_intersect_key(FwCompostingNewModel::centreOptions(), $only),
            'machines' => array_intersect_key(FwCompostingNewModel::machineOptions([(string) $row['machine']]), $only),   // also its own machine if switched off
            'statuses' => $row['output_kg'] === null ? [] : $finished,   // no choice while still in the machine
        ];

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $data   = fwCompostingRead() + ['status_kompos' => $choices['statuses'] === [] ? 'COMPOST_READY' : fwRecordField('status_kompos')];
            $output = $data['berat_keluar'] === '' ? null : (float) $data['berat_keluar'];
            $error  = fwCompostingCheck($data, $choices, date('Y-m-d'), $row)
                ?? (array_key_exists($data['status_kompos'], $finished) ? null : 'Sila pilih status.')
                ?? fwCompostingStockCheck($row, $output, $output === null ? '' : $data['tarikh_siap']);
            $values = $error === null ? fwCompostingEditValues($data, $row) : [];
            fwRecordSaveEdit($area, $row, $data, $error, $values, 'fwCompostingDetails', static function () use ($row, $values): void {
                if (array_intersect(array_keys(fwEditChanged($row, $values)), ['machine', 'start_date', 'end_date']) !== []) {
                    fwCompostingMachineWarning($values, (string) $row['reference_no']);
                }
            });
        }

        // ---------- Normal page view ----------
        $notices = ['Pusat kompos tidak boleh diubah kerana sisa ini diterima di pusat tersebut.'];
        $notices[] = $row['output_kg'] === null
            ? 'Kompos sudah keluar dari mesin? Isi beratnya di halaman rekod; nota tidak diperlukan di sana.'
            : 'Kompos keluar sudah ditambah ke stok pusat. Jika beratnya diubah, baki stok turut berubah.';

        $view   = fwRecordEditView($area, $row, fwCompostingFormData($row), $notices);
        $chosen = is_array($view['old']['penerimaan']) ? $view['old']['penerimaan'] : [];

        return $choices + $view + [
            'waiting'     => [$row['centre'] => FwCompostingNewModel::waitingReceipts($row)],
            'receiptHelp' => 'Penerimaan dalam rekod ini, dan penerimaan lain di pusat ini yang belum dimasukkan ke mana-mana mesin.',
            'inputKg'     => fwCompostingInput($chosen, FwCompostingNewModel::receipts($row)),
            'startDate'   => (string) $row['start_date'],
            'refData'     => FwCompostingNewModel::referenceData($row),
        ];
    }
}
