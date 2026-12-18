<?php
declare(strict_types=1);

/**
 * EditController: the logic of the "Sunting Premis" page (Edit.php), URS C1 and D3.
 *
 * GET  ?id=PRM-... shows the form with the premise's values.
 * POST checks the same rules as "Daftar Premis" (New/NewController.php), then saves. See
 *      Record/RecordPages.php for who may edit.
 *
 * Only an administrator may change the status, so that nobody approves his / her own application
 * by editing it (F7). Collections that were already recorded keep their own contractor and centre.
 */

require_once dirname(__DIR__) . '/New/NewController.php';
require_once dirname(__DIR__) . '/RecordModel.php';

if (!function_exists('fwPremiseFormData')) {
    /** A stored premise as form fields: the reverse of fwPremiseValues(). */
    function fwPremiseFormData(array $row): array
    {
        return [
            'nama_premis'  => (string) $row['name'],
            'jenis_premis' => (string) $row['type'],
            'jenis_lain'   => (string) $row['type_other'],
            'seksyen'      => (string) $row['section'],
            'kontraktor'   => (string) $row['contractor'],
            'pusat_kompos' => (string) $row['centre'],
            'status'       => (string) $row['status'],
        ];
    }
}

if (!function_exists('fwPremiseEditValues')) {
    /** The values to store. A premise that becomes "Dimohon" gets today as its application date. */
    function fwPremiseEditValues(array $data, array $row): array
    {
        $applied = $row['applied_date'];
        if ($data['status'] === 'APPLIED' && ($applied === null || $row['status'] !== 'APPLIED')) {
            $applied = date('Y-m-d');   // also when it applies again: the wait starts today
        }

        return fwPremiseValues($data) + ['applied_date' => $applied];
    }
}

if (!function_exists('handleFwPremiseEdit')) {
    /**
     * Run the "Sunting Premis" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwPremiseEdit(): array
    {
        $area = 'waste-food-premise';
        $row  = fwRecordOpen($area, [FwPremiseRecordModel::class, 'find']);
        fwRecordAllow($area, $row);

        $choices = fwPremiseChoices();
        $choices['types'] = FwPremiseNewModel::typeOptions([(string) $row['type']]);   // its type, even if switched off since
        if (!isAdmin()) {
            $choices['statuses'] = array_intersect_key($choices['statuses'], [$row['status'] => true]);   // the only one that will be accepted
        }

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $data  = fwPremiseRead();
            $error = fwPremiseCheck($data, $choices, (string) $row['reference_no']);
            fwRecordSaveEdit($area, $row, $data, $error, $error === null ? fwPremiseEditValues($data, $row) : [], 'fwPremiseDetails');
        }

        // ---------- Normal page view ----------
        return $choices + fwRecordEditView($area, $row, fwPremiseFormData($row), [
            'Kutipan yang sudah direkod kekal dengan kontraktor dan pusat kompos asalnya. Perubahan di sini digunakan bagi kutipan baharu.',
        ]) + [
            'statusHelp' => isAdmin() ? 'Hanya premis Aktif boleh dipilih dalam Rekod Kutipan.' : 'Hanya pentadbir boleh mengubah status.',
        ];
    }
}
