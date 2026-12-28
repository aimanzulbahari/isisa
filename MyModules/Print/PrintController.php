<?php
declare(strict_types=1);

/**
 * PrintController: the PDF reports (made with mPDF): Program Dan Aktiviti and Jejak Audit.
 *
 * Called by routes/web.php (there is no page, the answer is the PDF itself):
 *   /Print/Program?id=5               printProgram()     one program, A4 portrait
 *   /Print/Program-All?q=..&status=.. printProgramAll()  all programs of the list, A4 landscape
 *   /Print/Audit?q=..&event=..&type=..&from=..&to=..  printAudit()  the audit log, A4 landscape
 *
 * Who may print: the same rule as the list. A normal user only prints the programs
 * he / she registered, Admin and Superadmin print all of them.
 *
 * The audit report is for Admin and Superadmin only (the same rule as the Audit page).
 *
 * Templates: src/templates/Reporting-Template/
 * Audit log (table: audits): PRINTED, PRINTED_ALL (program_basic_info), PRINTED_AUDIT, ACCESS_DENIED (audits).
 */

require_once __DIR__ . '/PrintModel.php';
require_once MODULES_PATH . '/Broadcast/Program-Activity/List/ListController.php'; // list search + who may see what
require_once MODULES_PATH . '/Broadcast/Program-Activity/View-Program/ViewProgramModel.php'; // signer()
require_once MODULES_PATH . '/Broadcast/Program-Activity/Edit/EditModel.php';         // Bahagian B
require_once MODULES_PATH . '/Management/System/Audit/AuditController.php';       // audit filters

const PRINT_TEMPLATE_DIR  = 'Reporting-Template';
const PRINT_MAX_PROGRAMS  = 500;   // a very large PDF would use too much memory
const PRINT_MAX_AUDITS    = 1000;  // the audit log can be huge: the newest rows are printed
const PRINT_LOGO          = 'favicon/favicon.svg';   // inside /public

if (!function_exists('printReportData')) {
    /**
     * Load the programs with all their sections, ready for the templates.
     *
     * @param  int[] $ids
     * @return array<int,array<string,mixed>>
     */
    function printReportData(array $ids, ?int $userId, array $reviewStatuses = []): array
    {
        $programs = ProgramPrintModel::programs($ids, $userId, $reviewStatuses);
        $found    = array_keys($programs);

        $agencies   = ProgramPrintModel::agencies($found);
        $objectives = ProgramPrintModel::objectives($found);
        $summaries  = ProgramPrintModel::summaries($found);

        $time = static fn (string $value): string => date('h:i A', strtotime($value));

        $list = [];
        foreach ($programs as $id => $p) {
            $target = (string) ($p['target_group_name'] ?? '-');
            if ((string) ($p['target_group_other'] ?? '') !== '') {
                $target .= ' (' . $p['target_group_other'] . ')';
            }
            $rows = $summaries[$id] ?? [];

            $list[] = [
                'ref_no'       => (string) $p['program_reference_no'],
                'name'         => (string) $p['program_name'],
                'category'     => (string) $p['category_name'],
                'date'         => formatDate((string) $p['program_date']),
                'date_raw'     => (string) $p['program_date'],
                'time'         => $time((string) $p['program_time_start']) . ' – ' . $time((string) $p['program_time_end']),
                'location'     => (string) $p['program_location'],
                'division'     => (string) ($p['program_division_responsibility'] ?? '') ?: '-',
                'coordinator'  => (string) ($p['program_officer_coordinator'] ?? '') ?: '-',
                'executor'     => (string) ($p['program_officer_executor'] ?? '') ?: '-',
                'target'       => $target,
                'participants' => (int) ($p['participants'] ?? 0),
                'expenses'     => $p['expenses'] !== null ? (float) $p['expenses'] : null,
                'allocation'   => (string) ($p['allocation'] ?? '') ?: '-',
                'preparer_name'     => (string) ($p['preparer_name'] ?? ''),
                'preparer_position' => (string) ($p['preparer_position'] ?? ''),
                'preparer_date'     => formatDate((string) $p['created_at']),
                'status_id'    => (int) $p['status_id'],
                'status'       => (string) $p['status_description'],
                'agencies'     => $agencies[$id] ?? [],
                'objectives'   => array_column($objectives[$id] ?? [], 'program_objective_info'),
                'synopsis'     => (string) ($rows[0]['program_synopsis'] ?? ''),
                'activities'   => array_values(array_filter(array_column($rows, 'program_planning_activity'))),
            ];
        }
        return $list;
    }
}

if (!function_exists('printReportPartB')) {
    /**
     * Bahagian B (the report) of one program as ready text for the template.
     * Null while the report has not been sent (nothing saved, or only a draft).
     *
     * @param  array<string,mixed> $program one row of printReportData()
     * @return array<string,mixed>|null
     */
    function printReportPartB(int $id, array $program): ?array
    {
        $report = EditProgramModel::report($id);
        if (empty($report['submitted_at'])) {
            return null;
        }

        $status = config('app.status');
        $names  = [
            (int) $status['COMPLETED']       => 'Selesai',
            (int) $status['POSTPONED']       => 'Ditangguhkan',
            (int) $status['CANCELLED']       => 'Dibatalkan',
            (int) $status['NOT_IMPLEMENTED'] => 'Tidak dilaksanakan',
            (int) $status['YES']             => 'Ya',
            (int) $status['PARTIAL']         => 'Sebahagian',
            (int) $status['NO']              => 'Tidak',
        ];
        $label = static fn (mixed $value): string => $names[(int) $value] ?? '-';
        $text  = static fn (mixed $value): string => trim((string) ($value ?? '')) ?: '-';
        $time  = static fn (mixed $value): string => $value ? date('h:i A', strtotime((string) $value)) : '-';

        [$planStart, $planEnd] = array_pad(explode(' – ', (string) $program['time']), 2, '-');
        $target  = (int) $program['participants'];
        $actual  = $report['actual_participants'];
        $percent = $actual !== null && $target > 0 ? round((int) $actual / $target * 100) . '%' : '-';

        // [perkara, dirancang (Bahagian A), sebenar]
        $compare = [
            ['Tarikh Pelaksanaan', $program['date'], $report['actual_date'] ? formatDate((string) $report['actual_date']) : '-'],
            ['Masa Mula', $planStart, $time($report['actual_time_start'])],
            ['Masa Tamat', $planEnd, $time($report['actual_time_end'])],
            ['Lokasi', $program['location'], $text($report['actual_location'])],
            ['Status Pelaksanaan', '-', $label($report['ref_status_id'])],
            ['Jumlah Peserta', number_format($target), $actual !== null ? number_format((int) $actual) : '-'],
            ['Perbezaan Sasaran Dan Kehadiran', '-', $percent],
        ];

        // Photos: only files that really are inside storage/uploads/event
        $base   = realpath(UPLOAD_PATH . '/' . PROGRAM_PHOTO_DIR);
        $photos = [];
        foreach (EditProgramModel::photos($id) as $photo) {
            $file = realpath(UPLOAD_PATH . '/' . $photo['photo_path']);
            $ok   = $base !== false && $file !== false && str_starts_with($file, $base . DIRECTORY_SEPARATOR);
            $photos[] = ['file' => $ok ? $file : null, 'caption' => $text($photo['photo_caption'])];
        }

        $signers = [];
        foreach (['Disediakan Oleh:' => 'REPORT_SUBMITTED', 'Disemak Oleh:' => 'REPORT_REVIEWED',
                  'Diluluskan Oleh:' => 'REPORT_APPROVED'] as $title => $event) {
            $signer          = ViewProgramModel::signer($id, [$event]);
            $signers[$title] = [
                'name'     => (string) ($signer['fullname'] ?? ''),
                'position' => (string) ($signer['position'] ?? ''),
                'date'     => $signer !== null ? formatDate((string) $signer['created_at']) : '',
            ];
        }

        return [
            'compare'     => $compare,
            'summary'     => $text($report['actual_summary']),
            'activities'  => array_map(static fn (array $a): array => [
                $text($a['program_planning_activity']), $label($a['ref_status_id']), $text($a['activity_note']),
            ], EditProgramModel::activities($id)),
            'agencies'    => array_map(static fn (array $a): array => [
                $text($a['program_agency_name']), $text($a['actual_involvement']),
            ], EditProgramModel::agencies($id)),
            'objective'   => $label($report['objective_achieved']),
            'achievement' => $percent,
            'declared'    => (int) $report['report_declaration'] === 1,
            'photos'      => $photos,
            'signers'     => $signers,
        ];
    }
}

if (!function_exists('printUseActualData')) {
    /**
     * "Semua program": once the report (Bahagian B) of a program is sent, show what really happened
     * instead of the plan: date, time, location and participants. An empty actual value keeps the plan.
     * 'reported' = true marks the row in the PDF.
     *
     * @param  int[]                          $ids      same order as $programs was asked for
     * @param  array<int,array<string,mixed>> $programs from printReportData()
     * @return array<int,array<string,mixed>>
     */
    function printUseActualData(array $ids, array $programs): array
    {
        $byRefNo = [];
        foreach (ProgramPrintModel::programs($ids, null) as $id => $row) {
            $byRefNo[(string) $row['program_reference_no']] = (int) $id;
        }

        $time = static fn (string $value): string => date('h:i A', strtotime($value));

        foreach ($programs as &$p) {
            $report = EditProgramModel::report($byRefNo[$p['ref_no']] ?? 0);
            $p['reported'] = !empty($report['submitted_at']);
            if (!$p['reported']) {
                continue;
            }
            if (!empty($report['actual_date'])) {
                $p['date']     = formatDate((string) $report['actual_date']);
                $p['date_raw'] = (string) $report['actual_date'];
            }
            if (!empty($report['actual_time_start']) && !empty($report['actual_time_end'])) {
                $p['time'] = $time((string) $report['actual_time_start']) . ' – ' . $time((string) $report['actual_time_end']);
            }
            if (trim((string) $report['actual_location']) !== '') {
                $p['location'] = (string) $report['actual_location'];
            }
            if ($report['actual_participants'] !== null) {
                $p['participants'] = (int) $report['actual_participants'];
            }
        }
        unset($p);

        return $programs;
    }
}

if (!function_exists('printLogoFile')) {
    /** Full path of the report logo (the MBSA emblem in public/favicon), or null when it is missing. */
    function printLogoFile(): ?string
    {
        $file = PUBLIC_PATH . '/' . PRINT_LOGO;
        return is_file($file) ? $file : null;
    }
}

if (!function_exists('printPdf')) {
    /** Fill a template, show the PDF in the browser tab and stop. */
    function printPdf(string $template, array $data, string $filename, string $format): never
    {
        $html = renderTemplate(PRINT_TEMPLATE_DIR . '/' . $template, $data + ['logo' => printLogoFile()]);

        // mPDF raises harmless PHP warnings. Our error handler would turn them into a crash,
        // so only real errors are reported while the PDF is being made.
        $level = error_reporting(E_ERROR | E_PARSE);
        try {
            generatePdf($html, $filename, 'inline', ['format' => $format]);
        } finally {
            error_reporting($level);
        }
        exit;
    }
}

if (!function_exists('printProgram')) {
    /** One program: /Print/Program?id=<program_basic_info_id> */
    function printProgram(): never
    {
        requireAuth();

        $id     = toInt($_GET['id'] ?? 0);
        $report = $id > 0 ? printReportData([$id], programListScopeUserId(), programListReviewStatuses()) : [];
        if ($report === []) {
            respondError(404, 'Program tidak ditemui.');
        }

        // "Disemak Oleh" / "Disahkan Oleh": empty while that step is not done yet
        foreach (['reviewer' => ['SENT_TO_APPROVER'], 'approver' => ['APPROVED', 'NOT_APPROVED']] as $key => $events) {
            $signer = ViewProgramModel::signer($id, $events);
            $report[0][$key . '_name']     = (string) ($signer['fullname'] ?? '');
            $report[0][$key . '_position'] = (string) ($signer['position'] ?? '');
            $report[0][$key . '_date']     = $signer !== null ? formatDate((string) $signer['created_at']) : '';
        }

        audit('PRINTED', 'program_basic_info', $id, null, ['program_reference_no' => $report[0]['ref_no']]);
        printPdf('Program-Activity/Program-Activity.php', ['program' => $report[0], 'partB' => printReportPartB($id, $report[0])], 'laporan-' . $report[0]['ref_no'], 'A4');
    }
}

if (!function_exists('printProgramAll')) {
    /** All programs of the list, with the same search / status / category filter as the list page. */
    function printProgramAll(): never
    {
        requireAuth();
        $scope  = programListScopeUserId();
        $review = programListReviewStatuses();

        $q      = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
        $status = toInt($_GET['status'] ?? 0);
        if (!in_array($status, ProgramListModel::approvalStatusIds(), true)) {
            $status = 0;
        }

        $categories = array_column(ProgramListModel::categoryOptions(), 'ref_program_type_description', 'ref_program_type_id');
        $category   = toInt($_GET['category'] ?? 0);
        if (!isset($categories[$category])) {
            $category = 0;
        }

        $sections = array_column(NewProgramModel::sectionOptions(), 'ref_section_name', 'ref_section_id');
        $section  = toInt($_GET['section'] ?? 0);
        if (!isset($sections[$section])) {
            $section = 0;
        }

        $ids = array_map('intval', array_column(
            ProgramListModel::search($q, $status, $scope, PRINT_MAX_PROGRAMS, 0, $category, $section, $review),
            'program_basic_info_id'
        ));
        // Only programs this user may see (printReportData), then the actual data of the sent reports
        $programs = printUseActualData($ids, printReportData($ids, $scope, $review));

        $count  = static fn (string $code): int => count(array_filter(
            $programs,
            static fn (array $p): bool => $p['status_id'] === config('app.status')[$code]
        ));
        $dates = array_column($programs, 'date_raw');

        $filters = [];
        if ($q !== '') {
            $filters[] = 'Carian: ' . $q;
        }
        if ($status > 0) {
            $filters[] = 'Status: ' . (array_column(ProgramListModel::statusOptions(), 'ref_status_description', 'ref_status_id')[$status] ?? '-');
        }

        if ($category > 0) {
            $filters[] = 'Kategori: ' . $categories[$category];
        }
        if ($section > 0) {
            $filters[] = 'Seksyen: ' . $sections[$section];
        }

        $data = [
            'programs' => $programs,
            'summary'  => [
                'total'        => count($programs),
                'in_progress'  => $count('IN_PROGRESS') + $count('SENT_TO_REVIEWER') + $count('SENT_TO_APPROVER'), // not decided yet
                'not_approved' => $count('NOT_APPROVED'),
                'approved'     => $count('APPROVED'),
                'participants' => array_sum(array_column($programs, 'participants')),
                'expenses'     => array_sum(array_column($programs, 'expenses')),
            ],
            'period'   => $dates === [] ? '-' : formatDate(min($dates)) . ' – ' . formatDate(max($dates)),
            'filters'  => implode(', ', $filters),
        ];

        audit('PRINTED_ALL', 'program_basic_info', 0, null, ['q' => $q, 'status' => $status, 'category' => $category, 'section' => $section, 'total' => count($programs)]);
        printPdf('Program-Activity/Program-Activity-All.php', $data, 'laporan-keseluruhan-program-' . date('Ymd'), 'A4-L');
    }
}

if (!function_exists('printAuditValues')) {
    /**
     * old_values / new_values (JSON) as short readable lines: "field: value".
     *
     * @return string[]
     */
    function printAuditValues(?string $json): array
    {
        $lines = [];
        foreach (auditDecode($json) as $field => $value) {
            $text    = is_scalar($value) || $value === null ? (string) $value : (string) json_encode($value, JSON_UNESCAPED_UNICODE);
            $lines[] = $field . ': ' . strLimit($text, 120);
        }
        return $lines;
    }
}

if (!function_exists('printAudit')) {
    /** The audit log, with the same search / filters as the Audit page. Admin and Superadmin only. */
    function printAudit(): never
    {
        requireAuth();
        if (!isAdmin()) {
            audit('ACCESS_DENIED', 'audits', 0, null, ['role' => currentRole(), 'report' => 'print-audit']);
            respondError(403, 'You do not have permission to access this page.');
        }

        $filters = auditFilters($_GET);
        $total   = AuditModel::count($filters);
        $rows    = AuditModel::search($filters, PRINT_MAX_AUDITS, 0);

        $records = [];
        foreach ($rows as $row) {
            $records[] = [
                'time'    => date('d/m/Y h:i:s A', strtotime((string) $row['created_at'])),
                'user'    => $row['fullname'] !== null ? (string) $row['fullname'] : '',
                'myid'    => (string) ($row['myID'] ?? ''),
                'event'   => (string) $row['event'],
                'record'  => $row['auditable_type'] . ' #' . $row['auditable_id'],
                'ip'      => (string) ($row['ip_address'] ?? '') ?: '-',
                'old'     => printAuditValues($row['old_values'] ?? null),
                'new'     => printAuditValues($row['new_values'] ?? null),
            ];
        }

        $period = match (true) {
            isset($filters['from'], $filters['to']) => formatDate($filters['from']) . ' – ' . formatDate($filters['to']),
            isset($filters['from'])                 => 'Dari ' . formatDate($filters['from']),
            isset($filters['to'])                   => 'Hingga ' . formatDate($filters['to']),
            default                                 => 'Semua tarikh',
        };

        $data = [
            'records'   => $records,
            'total'     => $total,
            'stats'     => AuditModel::stats(),
            'filters'   => $filters,
            'period'    => $period,
            'truncated' => $total > count($records),
        ];

        // Written before the PDF is made, so this print is not part of its own report
        audit('PRINTED_AUDIT', 'audits', 0, null, ['filters' => $filters, 'total' => $total, 'printed' => count($records)]);
        printPdf('Audit/Audit.php', $data, 'laporan-jejak-audit-' . date('Ymd-His'), 'A4-L');
    }
}
