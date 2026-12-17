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
 * centre. The same holds for every day in between. A movement made from a compost request stays a
 * free distribution (C6.6), and the request follows its centre, weight and date.
 */

require_once dirname(__DIR__) . '/New/NewController.php';
require_once dirname(__DIR__) . '/RecordModel.php';
require_once dirname(__DIR__, 2) . '/Request/RecordModel.php';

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

        $now   = FwStockRecordModel::daily();
        $after = FwStockRecordModel::daily($row, $values);
        foreach (array_unique([$row['centre'], $values['centre']]) as $centre) {
            $lowest = FwStockSampleData::lowest($after[$centre]);
            if ($lowest < 0 && $lowest < FwStockSampleData::lowest($now[$centre])) {
                return sprintf('Tidak boleh disimpan: dengan tarikh dan berat ini, stok %s pernah kurang %s kg daripada yang sudah dikeluarkan. Betulkan rekod stok lain dahulu.',
                    FwPremiseSampleData::CENTRES[$centre], number_format(-$lowest, 2));
            }
        }

        return null;
    }
}

if (!function_exists('fwStockRequestCheck')) {
    /** A handover cannot be dated before its request. */
    function fwStockRequestCheck(array $data, ?array $request): ?string
    {
        return $request === null || $data['tarikh'] >= $request['date'] ? null
            : sprintf('Tarikh tidak boleh sebelum permohonan %s dibuat (%s).', $request['reference_no'], fwDate('d M Y', (string) $request['date']));
    }
}

if (!function_exists('fwStockUpdateRequest')) {
    /**
     * The request this movement was made from follows its centre, weight and date, so the two
     * records never disagree. SQL later: in the same transaction as the edit.
     */
    function fwStockUpdateRequest(array $request, array $values): void
    {
        $changed = fwEditChanged($request, [
            'centre'         => $values['centre'],
            'delivered_kg'   => $values['weight_kg'],
            'delivered_date' => $values['date'],
        ]);
        if ($changed === []) {
            return;
        }
        fwRecordSave($request, 'STOCK', $changed, 'fwRequestDetails');
        setFlash('info', "Permohonan {$request['reference_no']} turut dikemas kini.");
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
        $request = $row['request_no'] === '' ? null : FwRequestRecordModel::find((string) $row['request_no']);
        if ($row['request_no'] !== '') {
            $choices['types'] = array_intersect_key($choices['types'], [$row['type'] => true]);   // the only one that will be accepted
        }

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $data   = fwStockRead();
            $error  = fwStockCheck($data, $choices, FwStockNewModel::balances($id), FwStockNewModel::daily($id), date('Y-m-d'))
                ?? fwStockRequestCheck($data, $request);
            $values = $error === null ? fwStockEditValues($data, $row) : [];
            $error ??= fwStockBalanceCheck($row, $values);
            fwRecordSaveEdit($area, $row, $data, $error, $values, 'fwStockDetails', static function () use ($row, $values, $request): void {
                if ($request !== null) {
                    fwStockUpdateRequest($request, $values);
                }
                fwStockWarnings(['reference_no' => $row['reference_no']] + $values, fwEditChanged($row, ['centre' => $values['centre'], 'weight_kg' => $values['weight_kg']]) !== []);
            });
        }

        // ---------- Normal page view ----------
        $notices = ['Baki stok pusat dikira semula selepas disimpan.'];
        if ($row['request_no'] !== '') {
            $notices[] = "Agihan ini dibuat daripada permohonan {$row['request_no']}, jadi jenisnya tidak boleh diubah. Jika pusat, berat atau tarikh diubah, permohonan itu turut dikemas kini.";
        }

        return $choices + fwRecordEditView($area, $row, fwStockFormData($row), $notices) + [
            'recipients' => FwStockNewModel::recipientOptions(),
            'notes'      => fwStockNoteText(),
            'refData'    => FwStockNewModel::referenceData($id) + ['notes' => fwStockNoteText()],
        ];
    }
}
