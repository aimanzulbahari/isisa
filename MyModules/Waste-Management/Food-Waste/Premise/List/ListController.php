<?php
declare(strict_types=1);

/**
 * ListController: the logic of the "Senarai Premis" page (List.php), URS C1.
 *
 * List.php calls handleFwPremiseList() once. The function returns the premises of one page,
 * the numbers for the statistic cards, the pagination and the filter choices.
 * Search / filter / page come from the URL (?q=...&type=...&status=...&page=...),
 * so everything is done on the server.
 *
 * Who may see the premises: for now, anyone who can see the "Sisa Makanan" menu.
 * Later (URS A3): a zone supervisor sees only the premises in his / her zone.
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once __DIR__ . '/ListModel.php';
require_once dirname(__DIR__, 2) . '/Review/ReviewRules.php';   // fwCanEdit()

const FW_PREMISE_LIST_PER_PAGE = 10;

if (!function_exists('fwPremiseListRow')) {
    /**
     * Turn one premise into the text shown in the table.
     *
     * @return array<string,mixed>
     */
    function fwPremiseListRow(array $row): array
    {
        [$statusName, $badge] = FwPremiseSampleData::STATUSES[$row['status']] ?? ['-', 'neutral'];

        // "Lain-lain" shows the text that was typed for it
        $type = (string) $row['type_name'];
        if ((string) ($row['type_other'] ?? '') !== '') {
            $type .= ' (' . $row['type_other'] . ')';
        }

        return [
            'ref_no'     => (string) $row['reference_no'],
            'name'       => (string) $row['name'],
            'type'       => $type,
            'section'    => (string) $row['section_name'],
            'contractor' => (string) $row['contractor_name'],
            'centre'     => (string) $row['centre_name'],
            // No average until the premise has verified collections (C1.7)
            'avg'        => $row['avg_kg'] > 0 ? number_format((float) $row['avg_kg'], 2) : '-',
            'applied'    => $row['status'] === 'APPLIED' && $row['applied_date'] ? 'Dimohon ' . fwDate('d M Y', (string) $row['applied_date']) : '',
            'status'     => $statusName,
            'badge'      => $badge,
            'can_edit'   => fwCanEdit($row),
        ];
    }
}

if (!function_exists('handleFwPremiseList')) {
    /**
     * Run the "Senarai Premis" page logic.
     *
     * @return array{
     *   rows: array<int,array<string,mixed>>,
     *   stats: array{total:int,active:int,applied:int,not_active:int},
     *   page: array<string,mixed>,
     *   typeOptions: array<string,string>,
     *   statusOptions: array<string,string>,
     *   q: string,
     *   type: string,
     *   status: string,
     *   flash: array<int,array{type:string,message:string}>
     * }
     */
    function handleFwPremiseList(): array
    {
        fwRequireAccess();

        $typeOptions   = FwPremiseListModel::typeOptions();
        $statusOptions = FwPremiseListModel::statusOptions();

        $q      = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
        $type   = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
        $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';

        // Only known codes are valid filters
        if (!array_key_exists($type, $typeOptions)) {
            $type = '';
        }
        if (!array_key_exists($status, $statusOptions)) {
            $status = '';
        }

        $page = paginate(FwPremiseListModel::count($q, $type, $status), currentPage(), FW_PREMISE_LIST_PER_PAGE);
        $rows = FwPremiseListModel::search($q, $type, $status, $page['per_page'], $page['offset']);

        return [
            'rows'          => array_map('fwPremiseListRow', $rows),
            'stats'         => FwPremiseListModel::stats(),
            'page'          => $page,
            'typeOptions'   => $typeOptions,
            'statusOptions' => $statusOptions,
            'q'             => $q,
            'type'          => $type,
            'status'        => $status,
            'flash'         => pullFlash(),
        ];
    }
}
