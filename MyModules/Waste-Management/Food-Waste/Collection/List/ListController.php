<?php
declare(strict_types=1);

/**
 * ListController: the logic of the "Senarai Kutipan" page (List.php), URS C2 and D7.
 *
 * List.php calls handleFwCollectionList() once. Search / filters / page come from the URL
 * (?q=...&status=...&centre=...&from=...&to=...&page=...), so everything is done on the server.
 *
 * Who may see the collections: for now, anyone who can see the "Sisa Makanan" menu.
 * Later (URS A1 to A3): a contractor sees only his / her company's collections,
 * a zone supervisor only those in his / her zone.
 */

require_once __DIR__ . '/ListModel.php';
require_once dirname(__DIR__, 2) . '/Review/ReviewRules.php';   // who may edit

const FW_COLLECTION_LIST_PER_PAGE = 10;

if (!function_exists('fwCollectionListRow')) {
    /**
     * Turn one collection into the text shown in the table, and whether this user may edit it.
     *
     * @return array<string,mixed>
     */
    function fwCollectionListRow(array $row): array
    {
        [$statusName, $badge] = FwCollectionSampleData::STATUSES[$row['status']] ?? ['-', 'neutral'];

        return [
            'ref_no'     => (string) $row['reference_no'],
            'date'       => date('d M Y', strtotime((string) $row['date'])),
            'premise'    => (string) $row['premise_name'],
            'section'    => (string) $row['premise_section'],
            'contractor' => (string) $row['contractor_name'],
            'vehicle'    => (string) $row['vehicle'],
            'weight'     => number_format((float) $row['weight_kg'], 2),
            'estimated'  => $row['method'] === 'ESTIMATED' ? 'Anggaran' : '',
            'centre'     => (string) $row['centre_name'],
            'late'       => $row['late_days'] > 0 ? 'Lewat ' . $row['late_days'] . ' hari' : '',
            'status'     => $statusName,
            'badge'      => $badge,
            'can_edit'   => fwCanEdit($row),
        ];
    }
}

if (!function_exists('fwCollectionDate')) {
    /** A date from the URL (Y-m-d), or '' when missing or not a real date. */
    function fwCollectionDate(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }
        [$y, $m, $d] = array_map('intval', explode('-', $value));

        return checkdate($m, $d, $y) ? $value : '';
    }
}

if (!function_exists('handleFwCollectionList')) {
    /**
     * Run the "Senarai Kutipan" page logic.
     *
     * @return array{
     *   rows: array<int,array<string,mixed>>,
     *   stats: array{total:int,weight_kg:float,under_review:int,needs_correction:int},
     *   page: array<string,mixed>,
     *   statusOptions: array<string,string>, centreOptions: array<string,string>,
     *   q: string, status: string, centre: string, from: string, to: string,
     *   flash: array<int,array{type:string,message:string}>
     * }
     */
    function handleFwCollectionList(): array
    {
        requireAuth();

        $statusOptions = FwCollectionListModel::statusOptions();
        $centreOptions = FwCollectionListModel::centreOptions();

        $q      = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
        $status = is_string($_GET['status'] ?? null) && array_key_exists($_GET['status'], $statusOptions) ? $_GET['status'] : '';
        $centre = is_string($_GET['centre'] ?? null) && array_key_exists($_GET['centre'], $centreOptions) ? $_GET['centre'] : '';
        $from   = fwCollectionDate($_GET['from'] ?? null);
        $to     = fwCollectionDate($_GET['to'] ?? null);
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];   // typed the wrong way round
        }

        $page = paginate(FwCollectionListModel::count($q, $status, $centre, $from, $to), currentPage(), FW_COLLECTION_LIST_PER_PAGE);
        $rows = FwCollectionListModel::search($q, $status, $centre, $from, $to, $page['per_page'], $page['offset']);

        return [
            'rows'          => array_map('fwCollectionListRow', $rows),
            'stats'         => FwCollectionListModel::stats(),
            'page'          => $page,
            'statusOptions' => $statusOptions,
            'centreOptions' => $centreOptions,
            'q'             => $q,
            'status'        => $status,
            'centre'        => $centre,
            'from'          => $from,
            'to'            => $to,
            'flash'         => pullFlash(),
        ];
    }
}
