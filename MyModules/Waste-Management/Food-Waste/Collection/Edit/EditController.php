<?php
declare(strict_types=1);

/**
 * EditController: the logic of the "Sunting Kutipan" page (Edit.php), URS D3.
 *
 * GET  ?id=KUT-... shows the form with the record's values.
 * POST checks the same rules as "Rekod Kutipan" (New/NewController.php), then saves. See
 *      Review/EditRecord.php for who may edit and what happens to the review.
 *
 * The date sent does not change, so an edit never makes a record late or on time by itself.
 */

require_once dirname(__DIR__) . '/New/NewController.php';
require_once dirname(__DIR__, 2) . '/Review/EditRecord.php';

if (!function_exists('fwCollectionFormData')) {
    /** A stored collection as form fields: the reverse of fwCollectionValues(). */
    function fwCollectionFormData(array $row): array
    {
        return [
            'tarikh_kutipan' => (string) $row['date'],
            'premis'         => (string) $row['premise'],
            'kenderaan'      => (string) $row['vehicle'],
            'berat'          => number_format((float) $row['weight_kg'], 2, '.', ''),
            'cara_berat'     => (string) $row['method'],
            'bilangan_tong'  => $row['bins'] === null ? '' : (string) $row['bins'],
            'pusat_kompos'   => (string) $row['centre'],
            'catatan'        => (string) $row['note'],
        ];
    }
}

if (!function_exists('fwCollectionEditChoices')) {
    /** The same choices as a new collection, plus the record's own premise and its contractor at that time. */
    function fwCollectionEditChoices(array $row): array
    {
        $premises = FwCollectionNewModel::premiseOptions((string) $row['premise']);
        if (isset($premises[$row['premise']])) {
            $premises[$row['premise']]['contractor']      = (string) $row['contractor'];
            $premises[$row['premise']]['contractor_name'] = (string) $row['contractor_name'];
        }

        return [
            'premises' => $premises,
            'vehicles' => FwCollectionNewModel::vehicleOptions([(string) $row['vehicle']]),   // also its own vehicle if switched off
            'centres'  => FwCollectionNewModel::centreOptions(),
            'methods'  => FwCollectionNewModel::methodOptions(),
        ];
    }
}

if (!function_exists('handleFwCollectionEdit')) {
    /**
     * Run the "Sunting Kutipan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwCollectionEdit(): array
    {
        $row     = fwEditOpen('COLLECTION');
        $choices = fwCollectionEditChoices($row);

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $data  = fwCollectionRead();
            $error = fwCollectionCheck($data, $choices, date('Y-m-d'), (string) $row['date']);
            $values = $error === null ? fwCollectionValues($data, $choices) : [];
            $both   = [$row, array_replace($row, $values)];   // it may move to another date, centre or contractor
            $before = fwCollectionReceipts($both);
            fwEditSave($row, $data, $error, $values, static function () use ($both, $before, $row): void {
                fwCollectionReceiptChanges($before, $both, "Kutipan {$row['reference_no']} disunting.");
            });
        }

        // ---------- Normal page view ----------
        $view = fwEditView($row, fwCollectionFormData($row));
        foreach (fwCollectionReceipts([$row]) as $id => $receipt) {
            $view['notices'][] = sprintf('Kutipan ini dibandingkan dengan penerimaan %s (%s kg diterima, beza kini %s). Jika berat, tarikh, pusat atau premis diubah, beza itu turut berubah.',
                $id, number_format((float) $receipt['received_kg'], 2), fwPct((float) $receipt['diff_pct']));
        }

        return $choices + $view + [
            'dateWas' => (string) $row['date'],   // an old date it already has needs no confirmation
            // 'today' here is the day the record was sent: the page script uses it to show "lewat"
            'refData' => FwCollectionNewModel::referenceData($choices['premises'], (string) $row['reference_no'], (string) $row['date'])
                + ['today' => (string) $row['submitted']],
        ];
    }
}
