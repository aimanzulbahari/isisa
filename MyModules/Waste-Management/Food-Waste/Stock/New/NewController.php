<?php
declare(strict_types=1);

/**
 * NewController: the logic of the "Rekod Jualan / Agihan" page (New.php), URS C5.
 *
 * Centre staff record every time compost leaves the stock, by weight: a sale, a free
 * distribution, internal use (MBSA landscaping), or a stock adjustment when the stock on hand
 * differs from the balance (for example spilt or spoilt compost; F20, still to be confirmed by
 * JKAKS). Compost out of the machines is added to the stock by the composting record, not here.
 * Stock movements do not go through the supervisors.
 *
 * GET  shows the form (from ?pusat=, as from "Baki Stok Mengikut Pusat": that centre is chosen).
 * POST reads and checks the form, saves it, then ALWAYS redirects:
 *        - refused: back to the form with a message, keeping what was typed;
 *        - saved:   to "Stok & Agihan" with the new ID.
 *
 * Checks: centre and type from the lists; date valid and not in the future; weight above 0 and
 * at most 5000 kg (2 decimals); anything that takes compost out cannot be more than the centre's
 * balance (D4); a recipient for every type except an adjustment; a sale needs its value; a free
 * distribution needs its event note; an adjustment needs its direction and reason. Fields that
 * do not apply to the chosen type are cleared before saving.
 *
 * Whether to also record the collector's vehicle number or the recipient's signature is asked in
 * the JKAKS follow-up list (Dis 2026); add the field here and in fw_stock_movement only if JKAKS
 * says so.
 *
 * Flash messages show only values from fixed lists and numbers, never what was typed
 * (toastr shows messages as HTML).
 *
 * Saving inserts fw_stock_movement with audit('CREATED'), and checks the balance again inside
 * that transaction (Stock/StockData.php).
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once __DIR__ . '/NewModel.php';
require_once dirname(__DIR__, 2) . '/Report/ReportChanges.php';   // an old record changes a finished report
require_once dirname(__DIR__, 2) . '/Record/FieldError.php';

const FW_STOCK_TABLE  = 'fw_stock_movement';
const FW_STOCK_MAX_KG = 5000;
const FW_STOCK_MAX_RM = 100000;

if (!function_exists('fwStockRead')) {
    /**
     * Read the form fields (names in BM, as in the form).
     *
     * @return array<string,string>
     */
    function fwStockRead(): array
    {
        // A line break is one character, as the browser counts it
        $field = static fn (string $key, int $max): string => is_string($_POST[$key] ?? null) ? mb_substr(str_replace("\r\n", "\n", trim($_POST[$key])), 0, $max) : '';

        return [
            'pusat_kompos' => $field('pusat_kompos', 10),
            'jenis'        => $field('jenis', 30),
            'arah'         => $field('arah', 3),
            'berat'        => $field('berat', 20),
            'tarikh'       => $field('tarikh', 10),
            'penerima'     => preg_replace('/\s+/u', ' ', $field('penerima', 255)) ?? '',
            'nilai_jualan' => $field('nilai_jualan', 20),
            'no_resit'     => $field('no_resit', 50),
            'nota'         => $field('nota', 255),
        ];
    }
}

if (!function_exists('fwStockNoteText')) {
    /**
     * Label, help text, whether it is required, and the error for the "nota" field of each type
     * (one field: event note for a free distribution, reason for an adjustment, C5.8 and F20).
     *
     * @return array<string,array{label:string,help:string,required:bool,error:string}>
     */
    function fwStockNoteText(): array
    {
        return [
            'SALE'              => ['label' => 'Nota Acara / Tujuan (Pilihan)', 'help' => 'Contoh: jualan kaunter, Hari Tanpa Kenderaan.', 'required' => false, 'error' => ''],
            'FREE_DISTRIBUTION' => ['label' => 'Nota Acara / Tujuan', 'help' => 'Wajib. Contoh: Hari Tanpa Kenderaan, permohonan kebun komuniti.', 'required' => true, 'error' => 'Nyatakan acara atau tujuan agihan percuma.'],
            'INTERNAL_USE'      => ['label' => 'Nota Tujuan (Pilihan)', 'help' => 'Contoh: landskap Taman Tasik Shah Alam.', 'required' => false, 'error' => ''],
            'ADJUSTMENT'        => ['label' => 'Sebab Pelarasan', 'help' => 'Wajib. Contoh: kompos rosak selepas hujan, susut semasa disimpan, ditimbang semula.', 'required' => true, 'error' => 'Nyatakan sebab pelarasan stok.'],
        ];
    }
}

if (!function_exists('fwStockDate')) {
    /** A valid Y-m-d date? */
    function fwStockDate(string $date): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
    }
}

if (!function_exists('fwStockOut')) {
    /** Does this movement take compost out of the stock? (Everything except an adjustment IN.) */
    function fwStockOut(array $data): bool
    {
        return !($data['jenis'] === 'ADJUSTMENT' && $data['arah'] === 'IN');
    }
}

if (!function_exists('fwStockDateCheck')) {
    /**
     * Was there enough compost on that date? Nothing can leave before it came out of a machine, or
     * take away what left later.
     *
     * @param array<int,array{0:string,1:float}> $days the centre's stock day by day
     * @return string|null the message to show, or null when there was enough
     */
    function fwStockDateCheck(string $centreName, array $days, string $date, float $kg): ?string
    {
        $most = max(0.0, FwStockData::lowest($days, $date));
        if ($kg <= $most) {
            return null;
        }

        return fwFieldError('berat', sprintf('Stok %s tidak cukup pada %s: paling banyak %s kg boleh dikeluarkan pada tarikh itu. Semak tarikh atau berat.',
            $centreName, fwDate('d M Y', $date), number_format($most, 2)));
    }
}

if (!function_exists('fwStockWarnings')) {
    /**
     * Tell the user what to look at after a movement is saved. Saving is not refused for these.
     *
     * @param array<string,mixed> $move  the movement as saved, with its reference number
     * @param bool                $stock did the stock change? (false when an edit changed other fields only)
     */
    function fwStockWarnings(array $move, bool $stock = true): void
    {
        $promised = FwStockNewModel::promised()[$move['centre']] ?? 0.0;
        $balance  = FwStockNewModel::balances()[$move['centre']]['balance'] ?? 0.0;
        if ($stock && $move['direction'] === 'OUT' && $balance < $promised) {
            setFlash('warning', sprintf('Baki %s tinggal %s kg, tetapi %s kg sudah dijanjikan kepada permohonan kompos.',
                FwReferenceData::centres()[$move['centre']], number_format($balance, 2), number_format($promised, 2)));
        }
        $same = FwStockData::sameReceipt($move);
        if ($same !== []) {
            setFlash('warning', 'No. resit ini sudah digunakan dalam ' . implode(', ', $same) . '. Semak jika jualan ini direkod dua kali.');
        }
    }
}

if (!function_exists('fwStockCheck')) {
    /**
     * Check the typed values against the centre's stock.
     *
     * @param array<string,array{balance:float}> $stock each centre's stock
     * @param array<string,array<int,array{0:string,1:float}>> $days each centre's stock day by day
     * @return string|null the message to show, or null when everything is valid
     */
    function fwStockCheck(array $data, array $choices, array $stock, array $days, string $today): ?string
    {
        $needed = ['pusat_kompos' => 'Pusat Kompos', 'jenis' => 'Jenis Pergerakan', 'berat' => 'Berat', 'tarikh' => 'Tarikh'];
        if ($data['jenis'] !== '' && $data['jenis'] !== 'ADJUSTMENT') {
            $needed['penerima'] = 'Nama / Syarikat Penerima';
        }
        if (in_array($data['jenis'], ['ADJUSTMENT', 'FREE_DISTRIBUTION'], true)) {
            $needed['nota'] = $data['jenis'] === 'ADJUSTMENT' ? 'Sebab Pelarasan' : 'Nota Acara / Tujuan';
        }
        if (($missing = fwMissing($data, $needed)) !== null) {
            return $missing;
        }
        $centre = $data['pusat_kompos'];
        if (!array_key_exists($centre, $choices['centres'])) {
            return fwFieldError('pusat_kompos', 'Sila pilih pusat kompos.');
        }
        $type = $data['jenis'];
        if (!array_key_exists($type, $choices['types'])) {
            return fwFieldError('jenis', 'Sila pilih jenis pergerakan.');
        }
        if ($type === 'ADJUSTMENT' && !array_key_exists($data['arah'], $choices['directions'])) {
            return fwFieldError('arah', 'Sila pilih sama ada stok dikurangkan atau ditambah.');
        }
        if (!fwStockDate($data['tarikh']) || $data['tarikh'] > $today) {
            return fwFieldError('tarikh', 'Sila pilih tarikh yang sah (bukan tarikh akan datang).');
        }

        if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $data['berat']) || (float) $data['berat'] <= 0 || (float) $data['berat'] > FW_STOCK_MAX_KG) {
            return fwFieldError('berat', 'Berat mesti nombor antara 0.01 dan ' . number_format(FW_STOCK_MAX_KG) . ' kg (dua titik perpuluhan).');
        }
        $kg      = round((float) $data['berat'], 2);
        $balance = (float) ($stock[$centre]['balance'] ?? 0.0);
        if (fwStockOut($data) && $kg > round($balance, 2)) {
            return fwFieldError('berat', sprintf('Berat (%s kg) melebihi baki stok %s (%s kg).', number_format($kg, 2), $choices['centres'][$centre], number_format(max(0.0, $balance), 2)));
        }
        if (fwStockOut($data) && ($error = fwStockDateCheck($choices['centres'][$centre], $days[$centre] ?? [], $data['tarikh'], $kg)) !== null) {
            return $error;
        }

        if ($type === 'ADJUSTMENT') {
            return $data['nota'] === '' ? fwFieldError('nota', 'Nyatakan sebab pelarasan stok.') : null;
        }

        if ($data['penerima'] === '') {
            return fwFieldError('penerima', 'Sila isi nama penerima.');
        }
        if ($type === 'SALE') {
            if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $data['nilai_jualan']) || (float) $data['nilai_jualan'] <= 0 || (float) $data['nilai_jualan'] > FW_STOCK_MAX_RM) {
                return fwFieldError('nilai_jualan', 'Nilai jualan wajib bagi jualan: nombor antara RM 0.01 dan RM ' . number_format(FW_STOCK_MAX_RM) . '.');
            }
        }
        if ($type === 'FREE_DISTRIBUTION' && $data['nota'] === '') {
            return fwFieldError('nota', 'Nyatakan acara atau tujuan agihan percuma.');
        }

        return null;
    }
}

if (!function_exists('fwStockFail')) {
    /** Saving was refused: keep what was typed and go back to the form. */
    function fwStockFail(string $message, array $data): never
    {
        setFlash('error', $message);
        $_SESSION['fw_stock_old'] = $data;

        redirect(routeUrl('waste-food-stock-new'), 303);
    }
}

if (!function_exists('fwStockRecord')) {
    /**
     * The movement to save: fields that do not apply to the chosen type are left empty.
     *
     * @return array<string,mixed>
     */
    function fwStockRecord(array $data): array
    {
        $type       = $data['jenis'];
        $adjustment = $type === 'ADJUSTMENT';
        $sale       = $type === 'SALE';

        return [
            'centre'     => $data['pusat_kompos'],
            'date'       => $data['tarikh'],
            'type'       => $type,
            'direction'  => $adjustment ? $data['arah'] : 'OUT',
            'weight_kg'  => round((float) $data['berat'], 2),
            'recipient'  => $adjustment ? '' : $data['penerima'],
            'sale_rm'    => $sale ? round((float) $data['nilai_jualan'], 2) : null,
            'receipt_no' => $sale ? $data['no_resit'] : '',
            'note'       => $data['nota'],
            'request_no' => '',
        ];
    }
}

if (!function_exists('fwStockSave')) {
    /** Handle the form POST. */
    function fwStockSave(array $choices): never
    {
        $data  = fwStockRead();
        $error = fwStockCheck($data, $choices, FwStockNewModel::balances(), FwStockNewModel::daily(), date('Y-m-d'));
        if ($error !== null) {
            fwStockFail($error, $data);
        }

        $record = fwStockRecord($data);
        try {
            $refNo = FwStockNewModel::create($record + ['created_by' => currentUserId()]);   // may edit this record later
        } catch (FwStockShortage $e) {
            fwStockFail($e->getMessage(), $data);   // somebody else took the stock meanwhile
        }
        $after  = FwStockNewModel::balances()[$record['centre']]['balance'] ?? 0.0;

        $what = $record['type'] === 'ADJUSTMENT'
            ? sprintf('Pelarasan stok (%s) %s kg', mb_strtolower($choices['directions'][$record['direction']]), number_format($record['weight_kg'], 2))
            : sprintf('%s %s kg', $choices['types'][$record['type']], number_format($record['weight_kg'], 2));
        setFlash('success', sprintf('%s di %s berjaya direkod. ID: %s. Baki stok sekarang %s kg.',
            $what, $choices['centres'][$record['centre']], $refNo, number_format($after, 2)));
        fwStockWarnings($record + ['reference_no' => $refNo]);
        fwReportEditMessage('STOCK', $record, $record);

        redirect(routeUrl('waste-food-stock'), 303);
    }
}

if (!function_exists('fwStockChoices')) {
    /** The choices of the form, each code => label. */
    function fwStockChoices(): array
    {
        return [
            'centres'    => FwStockNewModel::centreOptions(),
            'types'      => FwStockNewModel::typeOptions(),
            'directions' => FwStockNewModel::directionOptions(),
        ];
    }
}

if (!function_exists('handleFwStockNew')) {
    /**
     * Run the "Rekod Jualan / Agihan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwStockNew(): array
    {
        fwRequireAccess();

        $choices = fwStockChoices();

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwStockSave($choices);
        }

        // ---------- Normal page view ----------
        $old = $_SESSION['fw_stock_old'] ?? [];
        unset($_SESSION['fw_stock_old']);

        // Opened from "Baki Stok Mengikut Pusat": that centre is chosen
        if ($old === [] && is_string($_GET['pusat'] ?? null) && array_key_exists($_GET['pusat'], $choices['centres'])) {
            $old = ['pusat_kompos' => $_GET['pusat']];
        }

        return $choices + [
            'recipients' => FwStockNewModel::recipientOptions(),
            'refNo'      => FwStockNewModel::previewReferenceNo(),
            'refHelp'    => 'Dijana oleh sistem semasa disimpan.',
            'refData'    => FwStockNewModel::referenceData() + ['notes' => fwStockNoteText()],
            'notes'      => fwStockNoteText(),
            'today'      => date('Y-m-d'),
            'old'        => is_array($old) ? $old : [],
            'flash'      => pullFlash(),
        ];
    }
}
