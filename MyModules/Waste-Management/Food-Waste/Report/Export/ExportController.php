<?php
declare(strict_types=1);

/**
 * ExportController: the PDF and Excel files of the two Sisa Makanan reports (URS D10).
 *
 * Called by routes/web.php (there is no page, the answer is the file itself):
 *   /Waste-Management/Food-Waste/Report/Pdf?report=monthly&month=2026-11
 *   /Waste-Management/Food-Waste/Report/Pdf?report=flow&from=2026-11-01&to=2026-11-30&centre=PK01
 *   /Waste-Management/Food-Waste/Report/Excel?...   same choices, MBSA roles only
 *
 * Both files are made from the same tables as the page (see ReportTables.php).
 * PDF template: src/templates/Reporting-Template/Food-Waste/Food-Waste.php
 * Audit log (table: audits, auditable_type = fw_report): PRINTED, EXPORTED.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once dirname(__DIR__, 2) . '/Access.php';
require_once dirname(__DIR__) . '/ReportTables.php';

if (!function_exists('fwReportFromUrl')) {
    /**
     * The report that the URL asks for.
     *
     * @return array{report:array<string,mixed>,file:string,choices:array<string,string>}
     */
    function fwReportFromUrl(array $input, string $today): array
    {
        if (($input['report'] ?? '') === 'flow') {
            $range = fwReportPickRange($input, $today);
            if ($range['error'] !== '') {
                respondError(400, $range['error']);
            }

            return [
                // The corrections made after the period ended, as on the screen (ReportChangesNote.php)
                'report'  => fwFlowReport($range['from'], $range['to'], $range['centre'])
                    + ['changes' => fwReportChanges($range['from'], $range['to'], $range['centre'], false)],
                'file'    => 'laporan-aliran-sisa-makanan-' . $range['from'] . '-' . $range['to'] . ($range['centre'] === '' ? '' : '-' . $range['centre']),
                'choices' => ['report' => 'flow', 'from' => $range['from'], 'to' => $range['to'], 'centre' => $range['centre']],
            ];
        }

        $month = fwReportPickMonth($input['month'] ?? null, $today);
        $note  = fwReportMonthNote($input['month'] ?? null, $month);
        if ($note !== null) {
            respondError(400, $note); // as the flow report: no file for a month that was not asked for
        }

        return [
            // From 1 January: an older month also changes the total so far (as MonthlyController.php)
            'report'  => fwMonthlyReport($month)
                + ['changes' => fwReportChanges(substr($month, 0, 4) . '-01-01', date('Y-m-t', strtotime($month . '-01')), '', true)],
            'file'    => 'laporan-bulanan-sisa-makanan-' . $month,
            'choices' => ['report' => 'monthly', 'month' => $month],
        ];
    }
}

if (!function_exists('fwReportPdf')) {
    /** Show the PDF in the browser tab. */
    function fwReportPdf(): never
    {
        fwRequireAccess();

        ['report' => $report, 'file' => $file, 'choices' => $choices] = fwReportFromUrl($_GET, date('Y-m-d'));

        $logo = PUBLIC_PATH . '/favicon/favicon.svg';   // the MBSA emblem, as in MyModules/Print
        $html = renderTemplate('Reporting-Template/Food-Waste/Food-Waste.php', [
            'report' => $report,
            'logo'   => is_file($logo) ? $logo : null,
        ]);

        audit('PRINTED', 'fw_report', 0, null, $choices);

        // mPDF raises harmless PHP warnings. Our error handler would turn them into a crash,
        // so only real errors are reported while the PDF is being made (as in PrintController.php).
        $level = error_reporting(E_ERROR | E_PARSE);
        try {
            generatePdf($html, $file . '.pdf', 'inline', ['format' => $choices['report'] === 'flow' ? 'A4-L' : 'A4']);
        } finally {
            error_reporting($level);
        }
        exit;
    }
}

if (!function_exists('fwReportSpreadsheet')) {
    /**
     * All tables of a report under each other on one sheet.
     * (exportXlsx() of the portal makes one table only.)
     */
    function fwReportSpreadsheet(array $report): Spreadsheet
    {
        $book  = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Laporan');

        // Text is always written as text, so a name like "=HYPERLINK(...)" never runs as a formula
        $write = static function (int $col, int $row, mixed $value, string $format = 'text') use ($sheet): void {
            if ($value === null || $value === '') {
                return;
            }
            if (!is_int($value) && !is_float($value)) {
                $sheet->setCellValueExplicit([$col, $row], (string) $value, DataType::TYPE_STRING);
                if ($value === '-' && fwReportIsNumber($format)) {
                    $sheet->getStyle([$col, $row])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
                return;
            }
            $percent = $format === 'pct' || $format === 'diff';
            // A difference is rounded to 0.1% first, so -0.04% shows as 0.0% (as on the screen and in the PDF)
            $number = $format === 'diff' ? round($value, 1) / 100 : ($percent ? $value / 100 : $value);
            $sheet->setCellValueExplicit([$col, $row], $number, DataType::TYPE_NUMERIC);
            $sheet->getStyle([$col, $row])->getNumberFormat()->setFormatCode(match ($format) {
                'kg'    => '#,##0.00',
                'pct'   => '0.0%',
                'diff'  => '+0.0%;"−"0.0%;0.0%',   // true minus sign, as on the screen
                default => '#,##0',
            });
            if ($format === 'no') {
                $sheet->getStyle([$col, $row])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            }
        };
        $bold = static fn (int $row, int $cols) => $sheet->getStyle('A' . $row . ':' . Coordinate::stringFromColumnIndex($cols) . $row)->getFont()->setBold(true);

        $write(1, 1, $report['title'] . ': ' . $report['period']);
        $bold(1, 1);
        if (FwReferenceData::sampleNote() !== null) {
            $write(1, 2, FwReferenceData::sampleNote());   // only while the made-up records are in the database
        }
        $row    = 4;
        $widest = 1;

        if (($report['changes'] ?? []) !== []) {
            $write(1, $row, FW_REPORT_CHANGED_TITLE);
            $bold($row++, 1);
            foreach ($report['changes'] as $i => $c) {
                $write(1, $row++, ($i + 1) . '. ' . fwReportChangeText($c));
            }
            $row++;
        }

        foreach ($report['tables'] as $table) {
            $cols   = count($table['columns']);
            $widest = max($widest, $cols);

            $write(1, $row, $table['title']);
            $bold($row++, 1);

            foreach ($table['columns'] as $i => [$label, $format]) {
                $write($i + 1, $row, $label);
                if (fwReportIsNumber($format)) {
                    $sheet->getStyle([$i + 1, $row])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                }
            }
            $bold($row, $cols);
            $sheet->getStyle('A' . $row . ':' . Coordinate::stringFromColumnIndex($cols) . $row)
                ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E9ECEF');
            $row++;

            foreach ($table['rows'] as $values) {
                foreach ($values as $i => $value) {
                    $write($i + 1, $row, $value ?? '-', $table['columns'][$i][1]);   // empty: "-", as in the PDF
                }
                $row++;
            }
            if ($table['total'] !== null && $table['rows'] !== []) {
                [$label, $totals] = $table['total'];
                $before = $cols - count($totals);
                $write($before, $row, $label);   // next to the first total
                foreach ($totals as $i => $value) {
                    $write($before + $i + 1, $row, $value ?? '-', $table['columns'][$before + $i][1]);
                }
                $bold($row++, $cols);
            }
            if ($table['note'] !== '') {
                $write(1, $row++, $table['note']);
            }
            $row++;
        }

        $write(1, $row, 'Cara Angka Dikira');
        $bold($row++, 1);
        foreach ($report['notes'] as $note) {
            $write(1, $row++, $note);
        }

        // Column width from the table cells only: the long title and notes may run over the next columns
        for ($col = 1; $col <= $widest; $col++) {
            $longest = 0;
            foreach ($report['tables'] as $table) {
                $format  = $table['columns'][$col - 1][1] ?? 'text';
                $texts   = array_map(static fn (array $r): string => fwReportCell($r[$col - 1] ?? '', $format), $table['rows']);
                $texts[] = (string) ($table['columns'][$col - 1][0] ?? '');
                $longest = max($longest, ...array_map('mb_strlen', $texts));
            }
            $sheet->getColumnDimensionByColumn($col)->setWidth(min(60, $longest + 3));
        }

        return $book;
    }
}

if (!function_exists('fwReportExcel')) {
    /** Send the Excel file. Only MBSA roles: an Excel file can be changed (URS D10). */
    function fwReportExcel(): never
    {
        fwRequireAccess();
        if (!hasRole(...FW_REPORT_EXCEL_ROLES)) {
            respondError(403, 'Fail Excel hanya untuk kegunaan dalaman MBSA. Sila gunakan PDF.');
        }

        ['report' => $report, 'file' => $file, 'choices' => $choices] = fwReportFromUrl($_GET, date('Y-m-d'));
        $book = fwReportSpreadsheet($report);
        audit('EXPORTED', 'fw_report', 0, null, $choices);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $file . '.xlsx"');
        header('Cache-Control: max-age=0');

        (new Xlsx($book))->save('php://output');
        $book->disconnectWorksheets();
        exit;
    }
}
