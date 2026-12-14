<?php
declare(strict_types=1);

/**
 * EditController: the logic of the "Sunting Permohonan Kompos" page (Edit.php), URS C6 and D3.
 *
 * GET  ?id=MHN-... shows the form with the request's values.
 * POST checks the same rules as "Permohonan Kompos Baharu" (New/NewController.php), then saves.
 *      See Record/RecordPages.php for who may edit.
 *
 * Only a request that is not yet Selesai can be edited: a completed one already has its free
 * distribution in Stok & Agihan, which is corrected there. The date needed may stay as it was even
 * when it is now in the past; a new date cannot be in the past.
 */

require_once dirname(__DIR__) . '/New/NewController.php';
require_once dirname(__DIR__) . '/RecordModel.php';

if (!function_exists('fwRequestFormData')) {
    /** A stored request as form fields: the reverse of fwRequestRecord(). */
    function fwRequestFormData(array $row): array
    {
        return [
            'nama_pemohon'      => (string) $row['applicant'],
            'jenis_pemohon'     => (string) $row['applicant_type'],
            'jenis_lain'        => (string) $row['applicant_other'],
            'kuantiti'          => number_format((float) $row['quantity_kg'], 2, '.', ''),
            'tarikh_diperlukan' => (string) $row['needed_date'],
            'memo'              => (string) $row['memo'],
            'catatan'           => (string) $row['note'],
        ];
    }
}

if (!function_exists('handleFwRequestEdit')) {
    /**
     * Run the "Sunting Permohonan Kompos" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwRequestEdit(): array
    {
        $area = 'waste-food-request';
        $row  = fwRecordOpen($area, [FwRequestRecordModel::class, 'find']);
        fwRecordAllow($area, $row);
        if ($row['status'] === 'REQUEST_DONE') {
            setFlash('error', 'Permohonan yang selesai tidak boleh disunting. Betulkan rekod agihannya dalam Stok & Agihan.');
            redirect(routeUrl($area . '-view', ['id' => $row['reference_no']]), 303);
        }

        $types    = FwRequestNewModel::typeOptions([(string) $row['applicant_type']]);   // its type, even if switched off since
        $earliest = min(date('Y-m-d'), (string) $row['needed_date']);

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $data   = fwRequestRead();
            $error  = fwRequestCheck($data, $types, $earliest);
            if ($error === null && $data['tarikh_diperlukan'] !== $row['needed_date'] && $data['tarikh_diperlukan'] < date('Y-m-d')) {
                $error = 'Tarikh diperlukan yang baharu tidak boleh tarikh yang sudah lepas.';
            }
            $values = $error === null ? fwRequestRecord($data) : [];
            fwRecordSaveEdit($area, $row, $data, $error, $values, 'fwRequestDetails');
        }

        // ---------- Normal page view ----------
        $notices = ['Status dan pusat pembekal dikemas kini pada halaman Lihat, bukan di sini.'];

        return fwRecordEditView($area, $row, fwRequestFormData($row), $notices) + [
            'types'      => $types,
            'applicants' => FwRequestNewModel::applicantOptions(),
            'minDate'    => $earliest,
        ];
    }
}
