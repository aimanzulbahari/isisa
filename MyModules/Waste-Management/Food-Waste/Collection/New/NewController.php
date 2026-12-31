<?php
declare(strict_types=1);

/**
 * NewController: the logic of the "Rekod Kutipan" page (New.php), URS C2 and D4.
 *
 * GET  shows the form.
 * POST reads and checks the form, saves it, then ALWAYS redirects:
 *        - refused: back to the form with a message, keeping what was typed;
 *        - saved:   to "Senarai Kutipan" with the new ID, plus a warning if the premise
 *                   already had a collection that day, or if the record was sent late;
 *        - saved with "Hantar dan Rekod Lagi": back to an empty form that keeps only the
 *                   date and the vehicle, for the next premise on the same round.
 *
 * Checks (URS D4): weight above 0 and at most 3000 kg; not more than the vehicle can carry;
 * the vehicle belongs to the premise's contractor; a note is required when the weight is
 * unusual for the premise; a second collection on the same day is a warning only; a date far in
 * the past must be confirmed (Record/OldDate.php). When the centre has already recorded the
 * receipt of that day, the user is told what this collection did to its difference (ReceiptDiff.php).
 *
 * Contractor (C2.4): taken from the premise for now. When contractor accounts are linked
 * (user_assignment), take it from the logged-in contractor and list only his / her premises.
 *
 * Saving inserts into fw_collection with a reference number from ref_no_counters and an
 * audits row (Collection/CollectionData.php).
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once __DIR__ . '/NewModel.php';
require_once dirname(__DIR__) . '/ReceiptDiff.php';
require_once dirname(__DIR__, 2) . '/Record/OldDate.php';
require_once dirname(__DIR__, 2) . '/Record/FieldError.php';

const FW_COLLECTION_TABLE   = 'fw_collection';
const FW_COLLECTION_MAX_KG  = 3000;

if (!function_exists('fwCollectionRead')) {
    /**
     * Read the form fields (names in BM, as in the form).
     *
     * @return array<string,string>
     */
    function fwCollectionRead(): array
    {
        $field = static fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        $note  = preg_replace("/[ \t]+/u", ' ', str_replace("\r\n", "\n", $field('catatan'))) ?? '';   // a line break is one character, as the browser counts it

        return [
            'tarikh_kutipan' => $field('tarikh_kutipan'),
            'tarikh_lama'    => $field('tarikh_lama'),
            'premis'         => $field('premis'),
            'kenderaan'      => $field('kenderaan'),
            'berat'          => $field('berat'),
            'cara_berat'     => $field('cara_berat'),
            'bilangan_tong'  => $field('bilangan_tong'),
            'pusat_kompos'   => $field('pusat_kompos'),
            'catatan'        => mb_substr($note, 0, 1000),
        ];
    }
}

if (!function_exists('fwCollectionCheck')) {
    /**
     * Check the typed values. $was = the date of the collection being edited ('' for a new one).
     *
     * @return string|null the message to show, or null when everything is valid
     */
    function fwCollectionCheck(array $data, array $choices, string $today, string $was = ''): ?string
    {
        if (($missing = fwMissing($data, ['premis' => 'Premis', 'berat' => 'Berat Sisa Makanan', 'cara_berat' => 'Cara Berat Diperoleh', 'tarikh_kutipan' => 'Tarikh Kutipan', 'kenderaan' => 'Kenderaan', 'pusat_kompos' => 'Pusat Kompos'])) !== null) {
            return $missing;
        }
        $date = $data['tarikh_kutipan'];
        $validDate = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
        if (!$validDate || $date > $today) {
            return fwFieldError('tarikh_kutipan', 'Sila pilih tarikh kutipan yang sah (bukan tarikh akan datang).');
        }
        if (($error = fwOldDateCheck($date, $today, $data['tarikh_lama'], $was)) !== null) {
            return fwFieldError('tarikh_lama', $error);
        }

        $premise = $choices['premises'][$data['premis']] ?? null;
        if ($premise === null) {
            return fwFieldError('premis', 'Sila pilih premis yang aktif.');
        }

        $vehicle = $choices['vehicles'][$data['kenderaan']] ?? null;
        if ($vehicle === null) {
            return fwFieldError('kenderaan', 'Sila pilih kenderaan.');
        }
        if ($vehicle['contractor'] !== $premise['contractor']) {
            return fwFieldError('kenderaan', 'Kenderaan ' . $data['kenderaan'] . ' bukan milik ' . $premise['contractor_name'] . ', kontraktor premis ini.');
        }

        if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $data['berat']) || (float) $data['berat'] <= 0 || (float) $data['berat'] > FW_COLLECTION_MAX_KG) {
            return fwFieldError('berat', 'Sila masukkan berat antara 0.01 dan ' . number_format(FW_COLLECTION_MAX_KG) . ' kg (dua titik perpuluhan).');
        }
        $weight = (float) $data['berat'];
        if ($weight > $vehicle['capacity_kg']) {
            return fwFieldError('berat', 'Berat melebihi kapasiti muatan ' . $data['kenderaan'] . ' (' . number_format($vehicle['capacity_kg']) . ' kg).');
        }

        if (!array_key_exists($data['cara_berat'], $choices['methods'])) {
            return fwFieldError('cara_berat', 'Sila pilih cara berat diperoleh.');
        }
        if ($data['bilangan_tong'] !== '' && (!ctype_digit($data['bilangan_tong']) || (int) $data['bilangan_tong'] > 200)) {
            return fwFieldError('bilangan_tong', 'Bilangan tong mesti nombor bulat antara 0 dan 200.');
        }
        if (!array_key_exists($data['pusat_kompos'], $choices['centres'])) {
            return fwFieldError('pusat_kompos', 'Sila pilih pusat kompos.');
        }

        // Unusual weight for this premise: a note is required (D4)
        $band = FwCollectionNewModel::weightBand($data['premis']);
        if ($band !== null && ($weight > $band['high'] || $weight < $band['low']) && $data['catatan'] === '') {
            return fwFieldError('catatan', 'Berat ' . number_format($weight, 2) . ' kg luar biasa: premis ini biasanya sekitar ' . number_format($band['median'], 2)
                . ' kg. Semak berat, atau nyatakan sebab dalam Catatan.');
        }

        return null;
    }
}

if (!function_exists('fwCollectionValues')) {
    /** The checked form fields as the values to store (also used by Edit/EditController.php). */
    function fwCollectionValues(array $data, array $choices): array
    {
        return [
            'date'       => $data['tarikh_kutipan'],
            'premise'    => $data['premis'],
            'contractor' => $choices['premises'][$data['premis']]['contractor'],
            'vehicle'    => $data['kenderaan'],
            'weight_kg'  => round((float) $data['berat'], 2),
            'method'     => $data['cara_berat'],
            'bins'       => $data['bilangan_tong'] === '' ? null : (int) $data['bilangan_tong'],
            'centre'     => $data['pusat_kompos'],
            'note'       => $data['catatan'],
        ];
    }
}

if (!function_exists('fwCollectionFail')) {
    /** Saving was refused: keep what was typed and go back to the form. */
    function fwCollectionFail(string $message, array $data): never
    {
        setFlash('error', $message);
        $_SESSION['fw_collection_old'] = $data;

        redirect(routeUrl('waste-food-collection-new'), 303);
    }
}

if (!function_exists('fwCollectionSave')) {
    /** Handle the form POST. */
    function fwCollectionSave(array $choices): never
    {
        $data  = fwCollectionRead();
        $error = fwCollectionCheck($data, $choices, date('Y-m-d'));
        if ($error !== null) {
            fwCollectionFail($error, $data);
        }

        $dup = FwCollectionNewModel::sameDay($data['premis'], $data['tarikh_kutipan']);

        $values   = fwCollectionValues($data, $choices);
        $receipts = fwCollectionReceipts([$values]);   // before saving
        $refNo    = FwCollectionNewModel::create($values + [
            'created_by' => currentUserId(),   // cannot review this record (D2)
        ]);

        setFlash('success', "Kutipan berjaya direkod dan dihantar untuk semakan. ID: {$refNo}");
        if ($dup !== null) {
            setFlash('warning', 'Mungkin rekod berganda: ' . $dup['reference_no'] . ' (' . number_format($dup['weight_kg'], 2)
                . ' kg) sudah direkod untuk premis ini pada tarikh yang sama.');
        }
        fwCollectionReceiptChanges($receipts, [$values], "Kutipan {$refNo} ditambah.");
        $late = FwCollectionData::lateDays($data['tarikh_kutipan'], date('Y-m-d'));
        if ($late > 0) {
            setFlash('info', "Rekod ini ditanda lewat: dihantar {$late} hari selepas tarikh akhir.");
        }

        // "Hantar dan Rekod Lagi": a new form, same date and vehicle
        if (($_POST['seterusnya'] ?? '') === 'lagi') {
            $_SESSION['fw_collection_old']   = ['tarikh_kutipan' => $data['tarikh_kutipan'], 'tarikh_lama' => $data['tarikh_lama'], 'kenderaan' => $data['kenderaan']];
            $_SESSION['fw_collection_again'] = true;
            redirect(routeUrl('waste-food-collection-new'), 303);
        }
        redirect(routeUrl('waste-food-collection'), 303);
    }
}

if (!function_exists('handleFwCollectionNew')) {
    /**
     * Run the "Rekod Kutipan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwCollectionNew(): array
    {
        fwRequireAccess();

        $choices = [
            'premises' => FwCollectionNewModel::premiseOptions(),
            'vehicles' => FwCollectionNewModel::vehicleOptions(),
            'centres'  => FwCollectionNewModel::centreOptions(),
            'methods'  => FwCollectionNewModel::methodOptions(),
        ];

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwCollectionSave($choices);
        }

        // ---------- Normal page view ----------
        $old = $_SESSION['fw_collection_old'] ?? [];
        $again = !empty($_SESSION['fw_collection_again']);
        unset($_SESSION['fw_collection_old'], $_SESSION['fw_collection_again']);

        return $choices + [
            'refNo'      => FwCollectionNewModel::previewReferenceNo(),
            'refHelp'    => 'Dijana oleh sistem semasa disimpan.',
            'refData'    => FwCollectionNewModel::referenceData($choices['premises']) + ['today' => date('Y-m-d')],
            'today'      => date('Y-m-d'),
            'old'        => is_array($old) ? $old : [],
            'again'      => $again,
            'flash'      => pullFlash(),
        ];
    }
}
