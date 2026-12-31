<?php
declare(strict_types=1);

/**
 * EditController: the logic of the "Sunting Ujian Kualiti" page (Edit.php).
 *
 * GET  ?id=UJI-... shows the form with the test's values.
 * POST checks the same rules as "Rekod Ujian Kualiti" (Quality/QualityForm.php), then saves. See
 *      Record/RecordPages.php for who may edit; every edit needs a note.
 *
 * The lab report can be kept, replaced by a new PDF, or removed. A new file is moved into storage
 * only once every check (and the note) has passed; the old file is removed when the change is saved.
 */

require_once dirname(__DIR__) . '/QualityForm.php';

if (!function_exists('fwQualityEditSave')) {
    /** Handle the form POST. */
    function fwQualityEditSave(string $area, array $row, array $choices): never
    {
        $here = routeUrl($area . '-edit', ['id' => $row['reference_no']]);
        fwRecordFresh($here, $row);   // before a new file is stored

        $data   = fwQualityRead();
        $remove = ($_POST['buang_laporan'] ?? '') === '1';
        [$file, $error] = fwQualityUpload();
        $hadFile = $file !== null || $error !== null;
        $report  = $file !== null ? 'NEW' : ($remove ? null : $row['report']);
        $error ??= fwQualityCheck($data, $choices['centres'], date('Y-m-d'), $report !== null);

        $values = $error === null ? fwQualityValues($data) + ['report' => $report] : [];
        if ($error === null) {
            $error = fwEditCheck($row, fwEditChanged($row, $values), str_replace("\r\n", "\n", fwRecordField('nota_pembetulan')));
        }
        if ($error !== null && $hadFile) {
            $error .= ' Sila pilih semula fail laporan makmal.';
        }

        if ($error === null && $file !== null) {
            $values['report'] = FwQualityData::storeReport($file['tmp'], $file['name']);
        }
        $old = $row['report'];
        try {
            // Saved or refused, this redirects; it only comes back here with an error
            fwRecordSaveEdit($area, $row, $data, $error, $values, 'fwQualityDetails', static function () use ($old, $values): void {
                if ($old !== null && $old !== $values['report']) {
                    FwQualityData::deleteReport($old);
                }
            });
        } catch (Throwable $e) {
            if ($file !== null) {
                FwQualityData::deleteReport($values['report']);   // no record points to it
            }
            throw $e;
        }
    }
}

if (!function_exists('handleFwQualityEdit')) {
    /**
     * Run the "Sunting Ujian Kualiti" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwQualityEdit(): array
    {
        $area = 'waste-food-quality';
        $row  = fwRecordOpen($area, [FwQualityData::class, 'find']);
        fwRecordAllow($area, $row);
        $choices = fwQualityChoices();

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwQualityEditSave($area, $row, $choices);
        }

        // ---------- Normal page view ----------
        return $choices + fwRecordEditView($area, $row, fwQualityFormData($row), []) + [
            'report'    => $row['report'] === null ? '' : FwQualityData::reportName($row['report']),
            'reportUrl' => routeUrl($area . '-view', ['id' => $row['reference_no'], 'laporan' => '1']),
        ];
    }
}
