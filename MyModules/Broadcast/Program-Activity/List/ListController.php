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
 */

require_once __DIR__ . '/ListModel.php';

const PROGRAM_LIST_PER_PAGE = 10;

if (!function_exists('programListScopeUserId')) {
    /** null = may see all programs (Admin / Superadmin). Otherwise only the programs of this user. */
    function programListScopeUserId(): ?int
    {
        return isAdmin() ? null : currentUserId();
    }
}

if (!function_exists('programListRow')) {
    /**
     * Turn one database row into the text shown in the table.
     *
     * @return array{id:string,ref_no:string,name:string,category:string,target:string,participants:string,
     *               date:string,time:string,status:string,badge:string}
     */
    function programListRow(array $row): array
    {
        $status = config('app.status');
        $badge  = match ((int) $row['status_id']) {
            $status['APPROVED']     => 'success',
            $status['NOT_APPROVED'] => 'danger',
            default                 => 'warning',
        };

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
            'target'       => $target,
            'participants' => number_format((int) ($row['participants'] ?? 0)),
            'date'         => date('d M Y', strtotime((string) $row['program_date'])),
            'time'         => $time((string) $row['program_time_start']) . ' – ' . $time((string) $row['program_time_end']),
            'status'       => (string) $row['status_description'],
            'badge'        => $badge,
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
     *   q: string,
     *   status: int,
     *   category: int
     * }
     */
    function handleProgramList(): array
    {
        requireAuth();
        $scope = programListScopeUserId();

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

        $page = paginate(ProgramListModel::count($q, $status, $scope, $category), currentPage(), PROGRAM_LIST_PER_PAGE);
        $rows = ProgramListModel::search($q, $status, $scope, $page['per_page'], $page['offset'], $category);

        return [
            'rows'          => array_map('programListRow', $rows),
            'stats'         => ProgramListModel::stats($scope),
            'page'          => $page,
            'statusOptions' => ProgramListModel::statusOptions(),
            'categoryOptions' => $categories,
            'q'             => $q,
            'status'        => $status,
            'category'      => $category,
        ];
    }
}
