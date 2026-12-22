<?php
declare(strict_types=1);

/**
 * EditController: the logic of the "Sunting Penerimaan" page (Edit.php), URS D3.
 *
 * GET  ?id=TRM-... shows the form with the record's values.
 * POST checks the same rules as "Rekod Penerimaan" (New/NewController.php), then saves. See
 *      Review/EditRecord.php for who may edit and what happens to the review.
 *
 * When the waste is already in a machine, its composting record keeps the weight that was put
 * in, and the centre cannot change. Whether that weight must follow the correction is a question
 * for JKAKS (F17).
 *
 * The contractor acknowledged the old delivery details, so changing them clears the acknowledgement.
 */

require_once dirname(__DIR__) . '/New/NewController.php';
require_once dirname(__DIR__, 2) . '/Review/EditRecord.php';
require_once dirname(__DIR__, 2) . '/Composting/RecordModel.php';

/** Changing one of these clears the contractor's acknowledgement (C3.11). */
const FW_RECEIPT_ACKNOWLEDGED_FIELDS = ['date', 'centre', 'contractor', 'received_kg', 'rejected_kg'];

if (!function_exists('fwReceiptFormData')) {
    /** A stored receipt as form fields: the reverse of fwReceiptValues(). */
    function fwReceiptFormData(array $row): array
    {
        return [
            'pusat_kompos'  => (string) $row['centre'],
            'kontraktor'    => (string) $row['contractor'],
            'tarikh_terima' => (string) $row['date'],
            'diterima_oleh' => (string) $row['staff'],
            'no_tiket'      => (string) $row['ticket_no'],
            'berat_terima'  => number_format((float) $row['received_kg'], 2, '.', ''),
            'berat_tolak'   => number_format((float) $row['rejected_kg'], 2, '.', ''),
            'sebab'         => $row['reasons'],
            'sebab_lain'    => (string) $row['reason_other'],
            'penjelasan'    => (string) $row['explanation'],
        ];
    }
}

if (!function_exists('fwReceiptMachine')) {
    /** The composting record this receipt's waste went into, or null. */
    function fwReceiptMachine(string $referenceNo): ?array
    {
        foreach (FwCompostingSampleData::rows() as $c) {
            if (in_array($referenceNo, $c['receipts'], true)) {
                return $c;
            }
        }

        return null;
    }
}

if (!function_exists('fwReceiptMachineCheck')) {
    /**
     * The waste is in a machine: it cannot have been received at another centre, or after it went in.
     *
     * @return string|null the message to show, or null when everything is valid
     */
    function fwReceiptMachineCheck(array $data, array $row, ?array $machine): ?string
    {
        if ($machine === null) {
            return null;
        }
        if ($data['pusat_kompos'] !== $row['centre']) {
            return "Pusat kompos tidak boleh diubah: sisa ini sudah dimasukkan ke mesin ({$machine['reference_no']}).";
        }
        if ($data['tarikh_terima'] > $machine['start_date']) {
            return 'Tarikh diterima tidak boleh selepas sisa dimasukkan ke mesin pada '
                . fwReviewDateText($machine['start_date']) . " ({$machine['reference_no']}).";
        }

        return null;
    }
}

if (!function_exists('fwReceiptEditValues')) {
    /** The values to store. Clears the acknowledgement when what the contractor acknowledged changes. */
    function fwReceiptEditValues(array $data, array $row): array
    {
        $values = fwReceiptValues($data);
        $touched = array_intersect(array_keys(fwEditChanged($row, $values)), FW_RECEIPT_ACKNOWLEDGED_FIELDS) !== [];

        return $values + ['acknowledged' => $row['acknowledged'] && !$touched];
    }
}

if (!function_exists('handleFwReceiptEdit')) {
    /**
     * Run the "Sunting Penerimaan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwReceiptEdit(): array
    {
        $row     = fwEditOpen('RECEIPT');
        $machine = fwReceiptMachine((string) $row['reference_no']);
        $choices = [
            'centres'     => FwReceiptNewModel::centreOptions(),
            'contractors' => FwReceiptNewModel::contractorOptions(),
            'staff'       => FwReceiptNewModel::staffOptions([(string) $row['staff']]),   // its staff, even if switched off since
            'reasons'     => FwReceiptNewModel::reasonOptions(array_map('strval', (array) $row['reasons'])),   // its reasons, even if switched off since
        ];

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $data  = fwReceiptRead();
            $error = fwReceiptCheck($data, $choices, date('Y-m-d'), $row) ?? fwReceiptMachineCheck($data, $row, $machine);
            fwEditSave($row, $data, $error, $error === null ? fwReceiptEditValues($data, $row) : [], static function () use ($machine): void {
                if ($machine !== null && FwCompostingRecordModel::corrected($machine) !== null) {
                    setFlash('warning', "Rekod mesin {$machine['reference_no']} masih guna berat lama. Buka rekod itu dan tekan \"Guna Berat Terkini\".");
                }
            });
        }

        // ---------- Normal page view ----------
        $view = fwEditView($row, fwReceiptFormData($row));
        if ($machine !== null) {
            $choices['centres'] = array_intersect_key($choices['centres'], [$row['centre'] => true]);   // the only one that will be accepted
            $view['notices'][] = "Sisa ini sudah dimasukkan ke mesin ({$machine['reference_no']}). Pusat kompos tidak boleh diubah, dan berat dalam rekod mesin tidak berubah sendiri. Selepas menyimpan, buka rekod mesin itu dan tekan \"Guna Berat Terkini\".";
        }
        if ($row['acknowledged']) {
            $view['notices'][] = 'Kontraktor sudah memberi pengakuan. Jika berat, tarikh, pusat atau kontraktor diubah, pengakuan itu dibatalkan dan perlu diberi semula.';
        }

        return $choices + $view + ['dateWas' => (string) $row['date'], 'refData' => FwReceiptNewModel::referenceData($row)];
    }
}
