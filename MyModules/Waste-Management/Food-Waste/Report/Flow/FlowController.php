<?php
declare(strict_types=1);

/**
 * FlowController: the logic of the "Laporan Aliran" page (Flow.php), URS D8 to D10 and D16.
 *
 * Shows how much waste was collected, received and composted between two dates, by centre,
 * contractor and premise type, with a chart of the collections. The dates and the centre come
 * from the URL (?from=2026-11-01&to=2026-11-30&centre=PK01).
 *
 * The figures are in ReportModel.php, the tables in ReportTables.php, the PDF and Excel files in
 * Export/ExportController.php.
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once dirname(__DIR__) . '/ReportTables.php';

if (!function_exists('fwFlowChart')) {
    /**
     * The collections per day (or month) for the chart and for the table under it.
     *
     * @return array{by:string,rows:array<int,array{label:string,name:string,kg:float}>}
     */
    function fwFlowChart(array $series): array
    {
        $rows = [];
        foreach ($series['rows'] as $key => $kg) {
            $key    = (string) $key;
            $rows[] = [
                // Short text for the axis, full text for the tooltip and the table
                'label' => $series['by'] === 'day' ? (int) substr($key, 8, 2) . '/' . (int) substr($key, 5, 2) : substr($key, 5, 2) . '/' . substr($key, 0, 4),
                'name'  => $series['by'] === 'day' ? fwReportDate($key) : fwReportMonthName($key),
                'kg'    => $kg,
            ];
        }

        return ['by' => $series['by'] === 'day' ? 'Hari' : 'Bulan', 'rows' => $rows];
    }
}

if (!function_exists('handleFwFlowReport')) {
    /**
     * Run the "Laporan Aliran" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwFlowReport(): array
    {
        fwRequireAccess();

        $today  = date('Y-m-d');
        $range  = fwReportPickRange($_GET, $today);
        $report = $range['error'] === '' ? fwFlowReport($range['from'], $range['to'], $range['centre']) : null;
        $total  = $report['figures']['total'] ?? [];
        $counts = $report['figures']['counts'] ?? [];
        $list   = static fn (string $route, string $status): string => fwReportRecordsUrl($route, $status, $range['from'], $range['to'], $range['centre']);

        return [
            'report'        => $report,
            'error'         => $range['error'],
            'from'          => $range['from'],
            'to'            => $range['to'],
            'centre'        => $range['centre'],
            'today'         => $today,
            'centreOptions' => FwReportModel::centreOptions(),
            'presets'       => fwReportPresets($today),
            // [icon, figure, label, address of the records behind it]
            'cards'         => $report === null ? [] : [
                ['bi-trash3', number_format($total['collected'], 2), 'Sisa Makanan Dikutip (kg)', $list('waste-food-collection', 'VERIFIED')],
                ['bi-box-arrow-in-down', number_format($total['received'], 2), 'Diterima di Pusat (kg)', $list('waste-food-receipt', 'VERIFIED')],
                ['bi-flower1', number_format($total['output'], 2), 'Kompos Siap (kg)', ''],
                ['bi-box-arrow-up', number_format($total['out'], 2), 'Kompos Keluar (kg)', ''],
            ],
            'chart'         => $report === null ? null : fwFlowChart($report['figures']['series']),
            'waiting'       => $report === null ? 0 : $counts['waiting_collections'] + $counts['waiting_receipts'],
            'waitingLinks'  => $report === null ? [] : [
                [$counts['waiting_collections'], 'kutipan belum disahkan', $list('waste-food-collection', 'NOT_VERIFIED')],
                [$counts['waiting_receipts'], 'penerimaan belum disahkan', $list('waste-food-receipt', 'NOT_VERIFIED')],
            ],
            'changes'       => $report === null ? [] : fwReportChanges($range['from'], $range['to'], $range['centre'], false),
            'canExcel'      => hasRole(...FW_REPORT_EXCEL_ROLES),
            'exportQuery'   => ['report' => 'flow', 'from' => $range['from'], 'to' => $range['to']] + ($range['centre'] === '' ? [] : ['centre' => $range['centre']]),
            'flash'         => pullFlash(),
        ];
    }
}
