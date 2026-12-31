<?php
declare(strict_types=1);

/**
 * NewController: the logic of the "Rekod Penerimaan" page (New.php), URS C3 and D4.
 *
 * One receipt for each contractor that delivers to a compost centre on a day. The received
 * weight is compared with that contractor's collections to the centre on the same date.
 *
 * GET  shows the form (filled in from ?pusat=&kontraktor=&tarikh= when opened from
 *      "Kutipan belum diterima"; otherwise the centre and staff of this user's last receipt,
 *      until sign-out. Later the staff member comes from the sign-in itself).
 * POST reads and checks the form, saves it, then ALWAYS redirects:
 *        - refused: back to the form with a message, keeping what was typed;
 *        - saved:   to "Senarai Penerimaan" with the new ID.
 *
 * Checks (URS C3, D4): a second receipt for the same contractor, centre and date is refused;
 * received 0.01 to 5000 kg; rejected not more than received, with at least one reason
 * ("Lain-lain" needs text); a weighbridge ticket cannot be used twice at a centre;
 * an explanation is required when the received weight differs from the collections by more
 * than RECEIPT_DIFF_PCT, or when there are no collections to match; a date far in the past must
 * be confirmed (Record/OldDate.php).
 *
 * Not yet: photos at the centre (C3.10, optional). They need file storage like the
 * Helpdesk attachments (storage/ + a download route).
 *
 * Saving inserts into fw_receipt and fw_receipt_reject_reason in one transaction, with a
 * reference number from ref_no_counters and an audits row, and links the matched
 * collections (Receipt/ReceiptData.php).
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once __DIR__ . '/NewModel.php';
require_once dirname(__DIR__, 2) . '/Record/OldDate.php';
require_once dirname(__DIR__, 2) . '/Record/FieldError.php';

const FW_RECEIPT_TABLE  = 'fw_receipt';
const FW_RECEIPT_MAX_KG = 5000;

if (!function_exists('fwReceiptRead')) {
    /**
     * Read the form fields (names in BM, as in the form).
     *
     * @return array<string,mixed>
     */
    function fwReceiptRead(): array
    {
        $field   = static fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        $reasons = is_array($_POST['sebab'] ?? null) ? array_values(array_unique(array_filter($_POST['sebab'], 'is_string'))) : [];

        return [
            'pusat_kompos'  => $field('pusat_kompos'),
            'kontraktor'    => $field('kontraktor'),
            'tarikh_terima' => $field('tarikh_terima'),
            'tarikh_lama'   => $field('tarikh_lama'),
            'diterima_oleh' => $field('diterima_oleh'),
            'no_tiket'      => mb_substr(preg_replace('/\s+/u', ' ', $field('no_tiket')) ?? '', 0, 50),
            'berat_terima'  => $field('berat_terima'),
            'berat_tolak'   => $field('berat_tolak'),
            'sebab'         => $reasons,
            'sebab_lain'    => mb_substr($field('sebab_lain'), 0, 255),
            'penjelasan'    => mb_substr(str_replace("\r\n", "\n", $field('penjelasan')), 0, 1000),   // a line break is one character, as the browser counts it
        ];
    }
}

if (!function_exists('fwReceiptKg')) {
    /** A weight typed as text: at most 2 decimal places, between $min and FW_RECEIPT_MAX_KG. */
    function fwReceiptKg(string $text, float $min): ?float
    {
        if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $text)) {
            return null;
        }
        $kg = (float) $text;

        return $kg >= $min && $kg <= FW_RECEIPT_MAX_KG ? $kg : null;
    }
}

if (!function_exists('fwReceiptCheck')) {
    /**
     * Check the typed values. $editing = the receipt being edited (null for a new one): it is
     * not a duplicate of itself, and a ticket number that was already there is not refused,
     * because the mistake can be in the other receipt. The reviewer sees the duplicate.
     *
     * @return string|null the message to show, or null when everything is valid
     */
    function fwReceiptCheck(array $data, array $choices, string $today, ?array $editing = null): ?string
    {
        if (($missing = fwMissing($data, ['pusat_kompos' => 'Pusat Kompos', 'tarikh_terima' => 'Tarikh Diterima', 'kontraktor' => 'Kontraktor Penghantar', 'diterima_oleh' => 'Diterima Oleh', 'berat_terima' => 'Berat Diterima'])) !== null) {
            return $missing;
        }
        $except = (string) ($editing['reference_no'] ?? '');
        $date = $data['tarikh_terima'];
        $validDate = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
        if (!$validDate || $date > $today) {
            return fwFieldError('tarikh_terima', 'Sila pilih tarikh diterima yang sah (bukan tarikh akan datang).');
        }
        if (($error = fwOldDateCheck($date, $today, $data['tarikh_lama'], (string) ($editing['date'] ?? ''))) !== null) {
            return fwFieldError('tarikh_lama', $error);
        }
        if (!array_key_exists($data['pusat_kompos'], $choices['centres'])) {
            return fwFieldError('pusat_kompos', 'Sila pilih pusat kompos.');
        }
        if (!array_key_exists($data['kontraktor'], $choices['contractors'])) {
            return fwFieldError('kontraktor', 'Sila pilih kontraktor penghantar.');
        }
        if (!array_key_exists($data['diterima_oleh'], $choices['staff'])) {
            return fwFieldError('diterima_oleh', 'Sila pilih petugas yang menerima.');
        }

        $contractorName = $choices['contractors'][$data['kontraktor']];
        $existing = FwReceiptNewModel::exists($data['pusat_kompos'], $date, $data['kontraktor'], $except);
        if ($existing !== null) {
            return fwFieldError('kontraktor', "Penerimaan {$contractorName} di pusat ini pada tarikh ini sudah direkod ({$existing}).");
        }

        $received = fwReceiptKg($data['berat_terima'], 0.01);
        if ($received === null) {
            return fwFieldError('berat_terima', 'Sila masukkan berat diterima antara 0.01 dan ' . number_format(FW_RECEIPT_MAX_KG) . ' kg (dua titik perpuluhan).');
        }
        $rejected = $data['berat_tolak'] === '' ? 0.0 : fwReceiptKg($data['berat_tolak'], 0.0);
        if ($rejected === null) {
            return fwFieldError('berat_tolak', 'Berat ditolak mesti nombor antara 0 dan ' . number_format(FW_RECEIPT_MAX_KG) . ' kg (dua titik perpuluhan).');
        }
        if ($rejected > $received) {
            return fwFieldError('berat_tolak', 'Berat ditolak tidak boleh melebihi berat diterima.');
        }

        if (array_diff($data['sebab'], array_keys($choices['reasons'])) !== []) {
            return fwFieldError('sebab', 'Sebab ditolak tidak sah.');
        }
        if ($rejected > 0 && $data['sebab'] === []) {
            return fwFieldError('sebab', 'Pilih sekurang-kurangnya satu sebab ditolak.');
        }
        if ($rejected > 0 && in_array('OTHERS', $data['sebab'], true) && $data['sebab_lain'] === '') {
            return fwFieldError('sebab_lain', 'Nyatakan sebab lain.');
        }

        if ($data['no_tiket'] !== '') {
            if (!preg_match('~^[A-Za-z0-9][A-Za-z0-9 /-]*$~', $data['no_tiket'])) {
                return fwFieldError('no_tiket', 'No. tiket timbang hanya boleh mengandungi huruf, nombor, "-" dan "/".');
            }
            $sameTicket = $editing !== null && $data['pusat_kompos'] === $editing['centre'] && $data['no_tiket'] === $editing['ticket_no'];
            $usedBy     = $sameTicket ? null : FwReceiptNewModel::ticketUsedBy($data['pusat_kompos'], $data['no_tiket'], $except);
            if ($usedBy !== null) {
                return fwFieldError('no_tiket', "No. tiket timbang ini sudah digunakan dalam {$usedBy}.");
            }
        }

        // Compare with the contractor's collections to this centre on this date (C3.8)
        $matched = FwReceiptNewModel::collectedTo($data['pusat_kompos'], $date, $data['kontraktor']);
        if ($data['penjelasan'] === '') {
            if ($matched['count'] === 0) {
                return fwFieldError('penjelasan', "Tiada kutipan {$contractorName} ke pusat ini pada tarikh ini: penjelasan wajib.");
            }
            $diff = ($received - $matched['kg']) / $matched['kg'] * 100;
            $limit = FwReceiptData::diffPct($data['tarikh_terima']);
            if (abs($diff) > $limit) {
                return fwFieldError('penjelasan', sprintf('Beza dengan kutipan %s melebihi %d%%: penjelasan wajib.', fwPct($diff), $limit));
            }
        }

        return null;
    }
}

if (!function_exists('fwReceiptValues')) {
    /** The checked form fields as the values to store (also used by Edit/EditController.php). */
    function fwReceiptValues(array $data): array
    {
        $rejected = $data['berat_tolak'] === '' ? 0.0 : (float) $data['berat_tolak'];

        return [
            'date'         => $data['tarikh_terima'],
            'centre'       => $data['pusat_kompos'],
            'contractor'   => $data['kontraktor'],
            'ticket_no'    => $data['no_tiket'],
            'received_kg'  => round((float) $data['berat_terima'], 2),
            'rejected_kg'  => round($rejected, 2),
            'reasons'      => $rejected > 0 ? $data['sebab'] : [],
            'reason_other' => $rejected > 0 && in_array('OTHERS', $data['sebab'], true) ? $data['sebab_lain'] : '',
            'explanation'  => $data['penjelasan'],
            'staff'        => $data['diterima_oleh'],
        ];
    }
}

if (!function_exists('fwReceiptFail')) {
    /** Saving was refused: keep what was typed and go back to the form. */
    function fwReceiptFail(string $message, array $data): never
    {
        setFlash('error', $message);
        $_SESSION['fw_receipt_old'] = $data;

        redirect(routeUrl('waste-food-receipt-new'), 303);
    }
}

if (!function_exists('fwReceiptSave')) {
    /** Handle the form POST. */
    function fwReceiptSave(array $choices): never
    {
        $data  = fwReceiptRead();
        $error = fwReceiptCheck($data, $choices, date('Y-m-d'));
        if ($error !== null) {
            fwReceiptFail($error, $data);
        }

        $refNo = FwReceiptNewModel::create(fwReceiptValues($data) + [
            'created_by' => currentUserId(),   // cannot review this record (D2)
        ]);

        // Offered again on the next receipt (see fwReceiptLast)
        $_SESSION['fw_receipt_last'] = ['user' => currentUserId(), 'pusat_kompos' => $data['pusat_kompos'], 'diterima_oleh' => $data['diterima_oleh']];

        $matched = FwReceiptNewModel::collectedTo($data['pusat_kompos'], $data['tarikh_terima'], $data['kontraktor']);
        setFlash('success', "Penerimaan berjaya direkod dan dihantar untuk semakan. ID: {$refNo}"
            . ($matched['count'] > 0 ? '. Dipadankan dengan ' . $matched['count'] . ' kutipan (' . number_format($matched['kg'], 2) . ' kg).' : '.'));
        redirect(routeUrl('waste-food-receipt'), 303);
    }
}

if (!function_exists('fwReceiptLast')) {
    /**
     * The centre and staff of this user's last receipt in this session, or [] when there is
     * none, when a choice is no longer offered, or when the form was opened for another centre.
     */
    function fwReceiptLast(array $choices, string $centre): array
    {
        $last = $_SESSION['fw_receipt_last'] ?? null;
        if (!is_array($last) || $last['user'] !== currentUserId()
            || !isset($choices['centres'][$last['pusat_kompos']], $choices['staff'][$last['diterima_oleh']])
            || ($centre !== '' && $centre !== $last['pusat_kompos'])) {
            return [];
        }

        return ['pusat_kompos' => $last['pusat_kompos'], 'diterima_oleh' => $last['diterima_oleh']];
    }
}

if (!function_exists('handleFwReceiptNew')) {
    /**
     * Run the "Rekod Penerimaan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwReceiptNew(): array
    {
        fwRequireAccess();

        $choices = [
            'centres'     => FwReceiptNewModel::centreOptions(),
            'contractors' => FwReceiptNewModel::contractorOptions(),
            'staff'       => FwReceiptNewModel::staffOptions(),
            'reasons'     => FwReceiptNewModel::reasonOptions(),
        ];

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwReceiptSave($choices);
        }

        // ---------- Normal page view ----------
        $old = $_SESSION['fw_receipt_old'] ?? [];
        unset($_SESSION['fw_receipt_old']);

        $last = [];

        // Opened from "Kutipan belum diterima": fill in the centre, contractor and date
        if ($old === []) {
            $q = static fn (string $key, array $options): string =>
                is_string($_GET[$key] ?? null) && array_key_exists($_GET[$key], $options) ? $_GET[$key] : '';
            $date = is_string($_GET['tarikh'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tarikh']) ? $_GET['tarikh'] : '';
            $old = array_filter([
                'pusat_kompos'  => $q('pusat', $choices['centres']),
                'kontraktor'    => $q('kontraktor', $choices['contractors']),
                'tarikh_terima' => $date,
            ]);
            $last = fwReceiptLast($choices, $old['pusat_kompos'] ?? '');
            $old += $last;
        }

        return $choices + [
            'refNo'      => FwReceiptNewModel::previewReferenceNo(),
            'refHelp'    => 'Dijana oleh sistem semasa disimpan.',
            'refData'    => FwReceiptNewModel::referenceData() + ['today' => date('Y-m-d')],
            'today'      => date('Y-m-d'),
            'old'        => is_array($old) ? $old : [],
            'last'       => $last,
            'flash'      => pullFlash(),
        ];
    }
}
