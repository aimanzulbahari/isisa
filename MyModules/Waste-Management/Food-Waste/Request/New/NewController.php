<?php
declare(strict_types=1);

/**
 * NewController: the logic of the "Permohonan Kompos Baharu" page (New.php), URS C6.
 *
 * Centre staff or the Ketua Unit record a request for compost from a community, a community
 * garden or a councillor (MPP). It starts as Mohon; the compost centre is chosen later, on the
 * Lihat page, when the request moves to Hantar.
 *
 * GET  shows the form.
 * POST reads and checks the form, saves it, then ALWAYS redirects:
 *        - refused: back to the form with a message, keeping what was typed;
 *        - saved:   to the new request's Lihat page.
 *
 * Checks: applicant name; applicant type from the list (with a description for "Lain-lain");
 * quantity above 0 and at most 5000 kg (2 decimals); date needed valid and not in the past.
 *
 * The memo / letter (PDF, C6.5) is typed as a short description for now. Uploading the file
 * itself waits for the database and the file store, as for the receipt photo (C3.10).
 *
 * Flash messages show only values from fixed lists and numbers, never what was typed
 * (toastr shows messages as HTML).
 *
 * Saving inserts fw_compost_request with audit('CREATED') (Request/RequestData.php).
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once __DIR__ . '/NewModel.php';
require_once dirname(__DIR__, 2) . '/Record/FieldError.php';

const FW_REQUEST_TABLE  = 'fw_compost_request';
const FW_REQUEST_MAX_KG = 5000;

if (!function_exists('fwRequestRead')) {
    /**
     * Read the form fields (names in BM, as in the form).
     *
     * @return array<string,string>
     */
    function fwRequestRead(): array
    {
        // A line break is one character, as the browser counts it
        $field = static fn (string $key, int $max): string => is_string($_POST[$key] ?? null) ? mb_substr(str_replace("\r\n", "\n", trim($_POST[$key])), 0, $max) : '';
        $line  = static fn (string $key, int $max): string => preg_replace('/\s+/u', ' ', $field($key, $max)) ?? '';

        return [
            'nama_pemohon'      => $line('nama_pemohon', 255),
            'jenis_pemohon'     => $field('jenis_pemohon', 30),
            'jenis_lain'        => $line('jenis_lain', 150),
            'kuantiti'          => $field('kuantiti', 20),
            'tarikh_diperlukan' => $field('tarikh_diperlukan', 10),
            'memo'              => $line('memo', 255),
            'catatan'           => $field('catatan', 1000),
        ];
    }
}

if (!function_exists('fwRequestDate')) {
    /** A valid Y-m-d date? */
    function fwRequestDate(string $date): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
    }
}

if (!function_exists('fwRequestCheck')) {
    /**
     * Check the typed values.
     *
     * @param string $earliest the earliest date allowed for "Tarikh Diperlukan" (today for a new request)
     * @return string|null the message to show, or null when everything is valid
     */
    function fwRequestCheck(array $data, array $types, string $earliest): ?string
    {
        if (($missing = fwMissing($data, ['nama_pemohon' => 'Nama Pemohon', 'jenis_pemohon' => 'Jenis Pemohon', 'kuantiti' => 'Kuantiti Dimohon', 'tarikh_diperlukan' => 'Tarikh Diperlukan'])) !== null) {
            return $missing;
        }
        if ($data['nama_pemohon'] === '') {
            return fwFieldError('nama_pemohon', 'Sila isi nama pemohon.');
        }
        if (!array_key_exists($data['jenis_pemohon'], $types)) {
            return fwFieldError('jenis_pemohon', 'Sila pilih jenis pemohon.');
        }
        if ($data['jenis_pemohon'] === 'OTHERS' && $data['jenis_lain'] === '') {
            return fwFieldError('jenis_lain', 'Nyatakan jenis pemohon bagi Lain-lain.');
        }
        if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $data['kuantiti']) || (float) $data['kuantiti'] <= 0 || (float) $data['kuantiti'] > FW_REQUEST_MAX_KG) {
            return fwFieldError('kuantiti', 'Kuantiti mesti nombor antara 0.01 dan ' . number_format(FW_REQUEST_MAX_KG) . ' kg (dua titik perpuluhan).');
        }
        if (!fwRequestDate($data['tarikh_diperlukan']) || $data['tarikh_diperlukan'] < $earliest) {
            return fwFieldError('tarikh_diperlukan', 'Sila pilih tarikh diperlukan yang sah (bukan tarikh yang sudah lepas).');
        }

        return null;
    }
}

if (!function_exists('fwRequestRecord')) {
    /**
     * The fields of the request to save (status and centre are not part of the form).
     *
     * @return array<string,mixed>
     */
    function fwRequestRecord(array $data): array
    {
        return [
            'applicant'       => $data['nama_pemohon'],
            'applicant_type'  => $data['jenis_pemohon'],
            'applicant_other' => $data['jenis_pemohon'] === 'OTHERS' ? $data['jenis_lain'] : '',
            'quantity_kg'     => round((float) $data['kuantiti'], 2),
            'needed_date'     => $data['tarikh_diperlukan'],
            'memo'            => $data['memo'],
            'note'            => str_replace("\r\n", "\n", $data['catatan']),
        ];
    }
}

if (!function_exists('fwRequestSave')) {
    /** Handle the form POST. */
    function fwRequestSave(array $types): never
    {
        $data  = fwRequestRead();
        $today = date('Y-m-d');
        $error = fwRequestCheck($data, $types, $today);
        if ($error !== null) {
            setFlash('error', $error);
            $_SESSION['fw_request_old'] = $data;
            redirect(routeUrl('waste-food-request-new'), 303);
        }

        $record = fwRequestRecord($data);
        $refNo  = FwRequestNewModel::create($record + [
            'date'            => $today,
            'centre'          => '',
            'status'          => 'REQUEST_NEW',
            'stock_no'        => '',
            'delivered_kg'    => null,
            'delivered_date'  => '',
            'created_by'      => currentUserId(),   // may edit this request later
            'created_by_name' => userDisplayName(),
            'created_at'      => date('Y-m-d H:i'),
        ]);

        setFlash('success', sprintf('Permohonan %s kg berjaya direkod. ID: %s. Pilih pusat pembekal apabila kompos mula disediakan.',
            number_format($record['quantity_kg'], 2), $refNo));
        redirect(routeUrl('waste-food-request-view', ['id' => $refNo]), 303);
    }
}

if (!function_exists('handleFwRequestNew')) {
    /**
     * Run the "Permohonan Kompos Baharu" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwRequestNew(): array
    {
        fwRequireAccess();

        $types = FwRequestNewModel::typeOptions();

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwRequestSave($types);
        }

        // ---------- Normal page view ----------
        $old = $_SESSION['fw_request_old'] ?? [];
        unset($_SESSION['fw_request_old']);

        return [
            'types'      => $types,
            'applicants' => FwRequestNewModel::applicantOptions(),
            'balance'    => FwRequestNewModel::totalBalance(),
            'promised'   => FwRequestNewModel::totalPromised(),
            'refNo'      => FwRequestNewModel::previewReferenceNo(),
            'refHelp'    => 'Dijana oleh sistem semasa disimpan.',
            'minDate'    => date('Y-m-d'),
            'old'        => is_array($old) ? $old : [],
            'flash'      => pullFlash(),
        ];
    }
}
