<?php
declare(strict_types=1);

/**
 * ViewController: the logic of the "Lihat Ujian Kualiti" page (View.php).
 *
 * GET ?id=UJI-...            shows one quality test: its results against the MS 1517 limits of its
 *                            sample date, Lulus or Gagal, the lab report and its history.
 * GET ?id=UJI-...&laporan=1  sends the lab report (PDF), to signed-in users of this module only.
 * Nothing is saved here: mistakes are corrected with Sunting.
 */

require_once dirname(__DIR__) . '/QualityForm.php';

if (!function_exists('fwQualitySendReport')) {
    /** Send the lab report of a test, or go back with a message when there is none. */
    function fwQualitySendReport(array $row): never
    {
        $file = FwQualityData::reportFile($row['report']);
        if ($file === null) {
            setFlash('error', $row['report'] !== null ? 'Fail laporan makmal tiada dalam storan.' : 'Ujian ini tiada laporan makmal.');
            redirect(routeUrl('waste-food-quality-view', ['id' => $row['reference_no']]), 303);
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $name = str_replace(['"', '\\'], '', FwQualityData::reportName($row['report']));
        header('Content-Type: application/pdf');
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: inline; filename="' . preg_replace('/[^\x20-\x7E]/', '_', $name) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($file);
        exit;
    }
}

if (!function_exists('handleFwQualityView')) {
    /**
     * Run the "Lihat Ujian Kualiti" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwQualityView(): array
    {
        $area = 'waste-food-quality';
        $row  = fwRecordOpen($area, [FwQualityData::class, 'find']);
        if (($_GET['laporan'] ?? '') === '1') {
            fwQualitySendReport($row);
        }

        $checks  = FwQualityData::checks($row, (string) $row['sample_date']);
        $results = [];
        foreach (FwQualityData::RESULTS as $key => [$label, $unit]) {
            $results[] = [
                'label' => $label,
                'value' => $row[$key] === null ? '' : FwQualityData::number($row[$key]) . $unit,
                'limit' => FwQualityData::limitText($key, (string) $row['sample_date']),
                'ok'    => $checks[$key],
            ];
        }
        [$outcome, $badge] = FW_QUALITY_OUTCOMES[$row['passed'] ? 'LULUS' : 'GAGAL'];
        $first = $row['first'];

        return fwRecordView($area, $row, 'Ujian Kualiti') + [
            'outcome'    => $outcome,
            'badge'      => $badge,
            'details'    => array_intersect_key(fwQualityDetails($row), array_flip(['Pusat Kompos', 'Tarikh Sampel', 'Tarikh Keputusan', 'Makmal'])),
            'results'    => $results,
            'outside'    => FwQualityData::outside($row, (string) $row['sample_date']),
            'report'     => $row['report'] === null ? '' : FwQualityData::reportName($row['report']),
            'reportUrl'  => routeUrl($area . '-view', ['id' => $row['reference_no'], 'laporan' => '1']),
            'reportOk'   => FwQualityData::reportFile($row['report']) !== null,
            'centreUrl'  => routeUrl($area, ['centre' => $row['centre']]),
            'timeline'   => fwRecordTimeline($row, [[
                ['success', 'bi-clipboard-data', 'Direkod'],
                $first['created_at'] ?: (string) $first['result_date'],
                $first['created_by_name'] !== '' ? (string) $first['created_by_name'] : 'Petugas pusat',
            ]]),
        ];
    }
}
