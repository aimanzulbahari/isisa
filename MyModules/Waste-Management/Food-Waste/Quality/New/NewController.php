<?php
declare(strict_types=1);

/**
 * NewController: the logic of the "Rekod Ujian Kualiti" page (New.php).
 *
 * Records the result of a compost quality test from the lab (optional: tests are made only when
 * there is an instruction or a budget). The checks are in Quality/QualityForm.php. Quality tests do
 * not go through the supervisors.
 *
 * GET  shows the form (from ?pusat=: that centre is chosen).
 * POST reads and checks the form, saves it, then ALWAYS redirects:
 *        - refused: back to the form with a message, keeping what was typed (not the file:
 *          a browser cannot be given a file again, so the message asks to choose it again);
 *        - saved:   to the Lihat page of the new test.
 *
 * Saving inserts fw_quality_test with audit('CREATED') (Quality/QualityData.php). The lab report is
 * moved into storage only once every check has passed, and removed again if saving fails.
 */

require_once dirname(__DIR__) . '/QualityForm.php';

if (!function_exists('fwQualityFail')) {
    /** Back to the form with a message, keeping what was typed. */
    function fwQualityFail(string $message, array $data, bool $hadFile): never
    {
        setFlash('error', $message . ($hadFile ? ' Sila pilih semula fail laporan makmal.' : ''));
        $_SESSION['fw_quality_old'] = $data;

        redirect(routeUrl('waste-food-quality-new'), 303);
    }
}

if (!function_exists('fwQualitySave')) {
    /** Handle the form POST. */
    function fwQualitySave(array $choices): never
    {
        $data = fwQualityRead();
        [$file, $fileError] = fwQualityUpload();
        $hadFile = $file !== null || $fileError !== null;
        $error = $fileError ?? fwQualityCheck($data, $choices['centres'], date('Y-m-d'), $file !== null);
        if ($error !== null) {
            fwQualityFail($error, $data, $hadFile);
        }

        $values = fwQualityValues($data);
        $values['report'] = $file !== null ? FwQualityData::storeReport($file['tmp'], $file['name']) : null;
        try {
            $refNo = FwQualityData::create($values + ['created_by' => currentUserId()]);   // may edit this record later
        } catch (Throwable $e) {
            FwQualityData::deleteReport($values['report']);
            throw $e;
        }

        setFlash('success', sprintf('Ujian kualiti %s bagi %s direkod (%s). ID: %s.',
            fwDate('d M Y', $values['sample_date']), $choices['centres'][$values['centre']], FW_QUALITY_OUTCOMES[$data['keputusan']][0], $refNo));

        redirect(routeUrl('waste-food-quality-view', ['id' => $refNo]), 303);
    }
}

if (!function_exists('handleFwQualityNew')) {
    /**
     * Run the "Rekod Ujian Kualiti" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwQualityNew(): array
    {
        fwRequireAccess();

        $choices = fwQualityChoices();

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwQualitySave($choices);
        }

        // ---------- Normal page view ----------
        $old = $_SESSION['fw_quality_old'] ?? [];
        unset($_SESSION['fw_quality_old']);
        if ($old === [] && is_string($_GET['pusat'] ?? null) && array_key_exists($_GET['pusat'], $choices['centres'])) {
            $old = ['pusat_kompos' => $_GET['pusat']];
        }

        return $choices + [
            'refNo'   => FwQualityData::nextReferenceNo(),
            'refHelp' => 'Dijana oleh sistem semasa disimpan.',
            'today'   => date('Y-m-d'),
            'old'     => is_array($old) ? $old : [],
            'flash'   => pullFlash(),
        ];
    }
}
