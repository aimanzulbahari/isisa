<?php
declare(strict_types=1);

/**
 * ListController: the logic of the "Senarai Program" page (List.php).
 *
 * List.php calls handleProgramList() once. The function returns the programs of one page,
 * the numbers for the statistic cards, the pagination and the filter choices.
 * Search / filter / page come from the URL (?q=...&category=...&status=...&page=...), so everything is
 * done on the server.
 *
 * Who may see a program: a normal user sees only the programs he / she registered,
 * Admin and Superadmin see all of them (see programListScopeUserId()).
 * REVIEWER and APPROVER also see the programs that reached their step (see programListReviewStatuses()).
 */

require_once __DIR__ . '/ListModel.php';
require_once dirname(__DIR__) . '/New/NewModel.php'; // sectionOptions(): the JKAKS sections

const PROGRAM_LIST_PER_PAGE = 10;

if (!function_exists('programListScopeUserId')) {
    /** null = may see all programs (Admin / Superadmin). Otherwise only the programs of this user. */
    function programListScopeUserId(): ?int
    {
        return isAdmin() ? null : currentUserId();
    }
}

if (!function_exists('programListReviewStatuses')) {
    /**
     * Extra statuses that may be seen, whoever registered the program. They stay visible after
     * the next step, so the reviewer / approver keeps the record of what passed through them.
     * Other roles: [] (no extra programs).
     *
     * @return int[]
     */
    function programListReviewStatuses(): array
    {
        $s     = config('app.status');
        $names = [];
        if (hasRole('REVIEWER')) {
            $names = ['SENT_TO_REVIEWER', 'SENT_TO_APPROVER', 'APPROVED', 'NOT_APPROVED'];
        } elseif (hasRole('APPROVER')) {
            $names = ['SENT_TO_APPROVER', 'APPROVED', 'NOT_APPROVED'];
        }
        return array_map(static fn (string $name): int => (int) $s[$name], $names);
    }
}

if (!function_exists('programCanEdit')) {
    /** Kemaskini: an approved program, by Admin / Superadmin or the user who registered it. */
    function programCanEdit(array $program): bool
    {
        return (int) $program['status_id'] === (int) config('app.status')['APPROVED']
            && (isAdmin() || (int) $program['created_by'] === (int) currentUserId());
    }
}

if (!function_exists('programListRow')) {
    /**
     * Turn one database row into the text shown in the table.
     *
     * @return array{id:string,ref_no:string,name:string,category:string,section:string,target:string,participants:string,
     *               date:string,time:string,status:string,badge:string,report_status:string,report_badge:string,can_edit:bool}
     */
    function programListRow(array $row): array
    {
        $status = config('app.status');
        $badge  = match ((int) $row['status_id']) {
            $status['APPROVED']     => 'success',
            $status['NOT_APPROVED'] => 'danger',
            default                 => 'warning',
        };

        // Status laporan (Bahagian B): Draf, Laporan Dikemaskini, Laporan Disemak atau Laporan Diluluskan (status rekod lalai tidak dipaparkan)
        $reportStatus = '';
        $reportBadge  = 'info';
        if (in_array((int) ($row['report_status_id'] ?? 0), [(int) $status['DRAFT'], (int) $status['REPORT_UPDATED'], (int) $status['REPORT_REVIEW'], (int) $status['REPORT_APPROVED']], true)) {
            $reportStatus = (string) $row['report_status_description'];
            $reportBadge  = match ((int) $row['report_status_id']) {
                (int) $status['REPORT_APPROVED'] => 'success',
                (int) $status['DRAFT']           => 'neutral',
                default                          => 'info',
            };
        }

        // "Lain-Lain" shows the text that was typed for it
        $target = (string) ($row['target_group_name'] ?? '-');
        if ((string) ($row['target_group_other'] ?? '') !== '') {
            $target .= ' (' . $row['target_group_other'] . ')';
        }
        $time = static fn (string $value): string => date('h:i A', strtotime($value));

        return [
            'id'           => (string) $row['program_basic_info_id'],
            'ref_no'       => (string) $row['program_reference_no'],
            'name'         => (string) $row['program_name'],
            'category'     => (string) $row['category_name'],
            'section'      => (string) ($row['section_name'] ?? ''),
            'target'       => $target,
            'participants' => number_format((int) ($row['participants'] ?? 0)),
            'date'         => date('d M Y', strtotime((string) $row['program_date'])),
            'time'         => $time((string) $row['program_time_start']) . ' – ' . $time((string) $row['program_time_end']),
            'status'       => (string) $row['status_description'],
            'badge'        => $badge,
            'report_status' => $reportStatus,
            'report_badge' => $reportBadge,
            // Kemaskini disembunyikan selepas laporan diluluskan (Laporan Diluluskan)
            'can_edit'     => programCanEdit($row) && (int) ($row['report_status_id'] ?? 0) !== (int) $status['REPORT_APPROVED'],
        ];
    }
}

if (!function_exists('handleProgramList')) {
    /**
     * Run the "Senarai Program" page logic.
     *
     * @return array{
     *   rows: array<int,array<string,string>>,
     *   stats: array{total:int,in_progress:int,not_approved:int,approved:int,expenses:float},
     *   page: array<string,mixed>,
     *   statusOptions: array<int,array<string,mixed>>,
     *   categoryOptions: array<int,array<string,mixed>>,
     *   sectionOptions: array<int,array<string,mixed>>,
     *   q: string,
     *   status: int,
     *   category: int,
     *   section: int
     * }
     */
    function handleProgramList(): array
    {
        requireAuth();
        $scope  = programListScopeUserId();
        $review = programListReviewStatuses();

        $q      = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
        $status = toInt($_GET['status'] ?? 0);

        // Only the approval statuses are valid filters
        if (!in_array($status, ProgramListModel::approvalStatusIds(), true)) {
            $status = 0;
        }

        // Only a category that exists is a valid filter
        $categories = ProgramListModel::categoryOptions();
        $category   = toInt($_GET['category'] ?? 0);
        if (!in_array($category, array_map('intval', array_column($categories, 'ref_program_type_id')), true)) {
            $category = 0;
        }

        // Only a JKAKS section from the dropdown is a valid filter
        $sections = NewProgramModel::sectionOptions();
        $section  = toInt($_GET['section'] ?? 0);
        if (!in_array($section, array_map('intval', array_column($sections, 'ref_section_id')), true)) {
            $section = 0;
        }

        $page = paginate(ProgramListModel::count($q, $status, $scope, $category, $section, $review), currentPage(), PROGRAM_LIST_PER_PAGE);
        $rows = ProgramListModel::search($q, $status, $scope, $page['per_page'], $page['offset'], $category, $section, $review);

        return [
            'rows'          => array_map('programListRow', $rows),
            'flash'         => pullFlash(),
            'stats'         => ProgramListModel::stats($scope, $review),
            'page'          => $page,
            'statusOptions' => ProgramListModel::statusOptions(),
            'categoryOptions' => $categories,
            'sectionOptions' => $sections,
            'q'             => $q,
            'status'        => $status,
            'category'      => $category,
            'section'       => $section,
        ];
    }
}
