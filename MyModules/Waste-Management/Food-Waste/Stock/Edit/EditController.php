<?php
declare(strict_types=1);

/**
 * EditController: the logic of the "Sunting Rekod Stok" page (Edit.php), URS C5 and D3.
 *
 * GET  ?id=STK-... shows the form with the movement's values.
 * POST checks the same rules as "Rekod Jualan / Agihan" (New/NewController.php), then saves. See
 *      Record/RecordPages.php for who may edit.
 *
 * The weight is checked against the stock as if this movement did not exist yet. No centre may end
 * up below zero, also when an adjustment that added stock becomes smaller or moves to another
 * centre. A movement made from a compost request stays a free distribution (C6.6).
 */

require_once dirname(__DIR__) . '/New/NewController.php';
require_once dirname(__DIR__) . '/RecordModel.php';

if (!function_exists('fwStockFormData')) {
    /** A stored movement as form fields: the reverse of fwStockRecord(). */
    function fwStockFormData(array $row): array
    {
        $number = static fn (?float $n): string => $n === null ? '' : number_format($n, 2, '.', '');

        return [
            'pusat_kompos' => (string) $row['centre'],
            'jenis'        => (string) $row['type'],
            'arah'         => (string) $row['direction'],
            'berat'        => $number((float) $row['weight_kg']),
            'tarikh'       => (string) $row['date'],
            'penerima'     => (string) $row['recipient'],
            'nilai_jualan' => $number($row['sale_rm']),
            'no_resit'     => (string) $row['receipt_no'],
            'nota'         => (string) $row['note'],
        ];
    }
}

if (!function_exists('fwStockEditValues')) {
    /** The values to store. The link with a compost request stays. */
    function fwStockEditValues(array $data, array $row): array
    {
        return ['request_no' => $row['request_no']] + fwStockRecord($data);
    }
}

if (!function_exists('fwStockBalanceCheck')) {
    /**
     * Would this edit leave a centre with less than nothing?
     *
     * @return string|null the message to show, or null when everything is valid
     */
    function fwStockBalanceCheck(array $row, array $values): ?string
    {
        $now   = FwStockRecordModel::balances();
        $after = FwStockRecordModel::balances($row, $values);
        foreach (array_unique([$row['centre'], $values['centre']]) as $centre) {
            $balance = $after[$centre]['balance'];
            if ($balance < 0 && $balance < $now[$centre]['balance']) {
                return sprintf('Tidak boleh disimpan: stok %s akan kurang %s kg daripada yang sudah dikeluarkan. Betulkan rekod stok lain dahulu.',
                    FwPremiseSampleData::CENTRES[$centre], number_format(-$balance, 2));
            }
        }

        return null;
    }
}

if (!function_exists('handleFwStockEdit')) {
    /**
     * Run the "Sunting Rekod Stok" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwStockEdit(): array
    {
        $area = 'waste-food-stock';
        $row  = fwRecordOpen($area, [FwStockRecordModel::class, 'find']);
        fwRecordAllow($area, $row);
        $id = (string) $row['reference_no'];

        $choices = fwStockChoices();
        if ($row['request_no'] !== '') {
            $choices['types'] = array_intersect_key($choices['types'], [$row['type'] => true]);   // the only one that will be accepted
        }

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $data   = fwStockRead();
            $error  = fwStockCheck($data, $choices, FwStockNewModel::balances($id), date('Y-m-d'));
            $values = $error === null ? fwStockEditValues($data, $row) : [];
            $error ??= fwStockBalanceCheck($row, $values);
            fwRecordSaveEdit($area, $row, $data, $error, $values, 'fwStockDetails');
        }

        // ---------- Normal page view ----------
        $notices = ['Baki stok pusat dikira semula selepas disimpan.'];
        if ($row['request_no'] !== '') {
            $notices[] = "Agihan ini dibuat daripada permohonan {$row['request_no']}, jadi jenisnya tidak boleh diubah.";
        }

        return $choices + fwRecordEditView($area, $row, fwStockFormData($row), $notices) + [
            'recipients' => FwStockNewModel::recipientOptions(),
            'notes'      => fwStockNoteText(),
            'refData'    => FwStockNewModel::referenceData($id) + ['notes' => fwStockNoteText()],
        ];
    }
}
