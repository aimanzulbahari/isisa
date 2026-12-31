<?php
declare(strict_types=1);

/**
 * MonthlyController: the logic of the "Laporan Bulanan" page (Monthly.php), URS D8 to D10.
 *
 * Shows the monthly report that JKAKS sends to its committee: the chosen month and the year so
 * far. The month comes from the URL (?month=2026-11), so a report can be bookmarked.
 *
 * The figures are in ReportModel.php, the tables in ReportTables.php, the PDF and Excel files in
 * Export/ExportController.php.
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once dirname(__DIR__) . '/ReportTables.php';

if (!function_exists('handleFwMonthlyReport')) {
    /**
     * Run the "Laporan Bulanan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwMonthlyReport(): array
    {
        fwRequireAccess();

        $today  = date('Y-m-d');
        $month  = fwReportPickMonth($_GET['month'] ?? null, $today);
        $report = fwMonthlyReport($month);
        $f      = $report['figures'];
        $to     = date('Y-m-t', strtotime($month . '-01'));
        $list   = static fn (string $status): string => fwReportRecordsUrl('waste-food-collection', $status, $month . '-01', $to);

        return [
            'report'       => $report,
            'month'        => $month,
            'monthOptions' => fwReportMonths($today),
            'monthNote'    => fwReportMonthNote($_GET['month'] ?? null, $month),
            // [icon, figure, label, address of the records behind it]
            'cards'        => [
                ['bi-trash3', number_format(fwReportSum($f['sources'], 'month'), 2), 'Sisa Makanan Dikutip (kg)', $list('VERIFIED')],
                ['bi-flower1', number_format(fwReportSum($f['compost'], 'month'), 2), 'Baja Kompos Dihasilkan (kg)', ''],
                ['bi-check2-circle', number_format($f['counts']['verified']), 'Rekod Kutipan Disahkan', $list('VERIFIED')],
                ['bi-hourglass-split', number_format($f['counts']['waiting']), 'Rekod Kutipan Belum Disahkan', $list('NOT_VERIFIED')],
            ],
            'waiting'      => $f['counts']['waiting'] + $f['counts']['waiting_before'],
            'waitingLinks' => [
                [$f['counts']['waiting'], 'kutipan belum disahkan', $list('NOT_VERIFIED')],
            ],
            // From 1 January: an older month also changes the total so far
            'changes'      => fwReportChanges(substr($month, 0, 4) . '-01-01', $to, '', true),
            'canExcel'     => hasRole(...FW_REPORT_EXCEL_ROLES),
            'exportQuery'  => ['report' => 'monthly', 'month' => $month],
            'flash'        => pullFlash(),
        ];
    }
}
