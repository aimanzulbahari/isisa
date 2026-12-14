<?php
declare(strict_types=1);

/**
 * ListController: the logic of the "Permohonan Kompos" page (List.php), URS C6.
 *
 * Lists the compost requests from communities, community gardens and councillors (MPP). Open
 * requests come first, by the date the compost is needed; a request needed in the past that is not
 * yet Selesai is flagged. Search / filters / page come from the URL, so everything is done on the
 * server.
 *
 * Who may see it: for now, anyone who can see the "Sisa Makanan" menu. Later (URS A1 to A3):
 * centre staff and the Ketua Unit.
 */

require_once __DIR__ . '/ListModel.php';
require_once dirname(__DIR__, 2) . '/Review/ReviewRules.php';   // fwCanEdit()

const FW_REQUEST_LIST_PER_PAGE = 10;

if (!function_exists('fwRequestListRow')) {
    /**
     * Turn one request into the text shown in the table.
     *
     * @return array<string,mixed>
     */
    function fwRequestListRow(array $row, string $today): array
    {
        [$status, $badge] = FwRequestSampleData::STATUSES[$row['status']];
        $open = $row['status'] !== 'REQUEST_DONE';

        $flags = [];
        if ($open && $row['needed_date'] < $today) {
            $flags[] = ['warning', 'Lewat tarikh diperlukan'];
        }
        if ($row['status'] === 'REQUEST_DONE' && (float) $row['delivered_kg'] < (float) $row['quantity_kg']) {
            $flags[] = ['muted', 'Diagih ' . number_format((float) $row['delivered_kg'], 2) . ' kg sahaja'];
        }

        return [
            'ref_no'    => (string) $row['reference_no'],
            'date'      => date('d M Y', strtotime((string) $row['date'])),
            'applicant' => (string) $row['applicant'],
            'type'      => FwRequestSampleData::typeText($row),
            'needed'    => date('d M Y', strtotime((string) $row['needed_date'])),
            'kg'        => number_format((float) $row['quantity_kg'], 2),
            'centre'    => $row['centre'] === '' ? '' : (FwPremiseSampleData::CENTRES[$row['centre']] ?? ''),
            'stock_no'  => (string) $row['stock_no'],
            'status'    => $status,
            'badge'     => $badge,
            'flags'     => $flags,
            'can_edit'  => $open && fwCanEdit($row),
        ];
    }
}

if (!function_exists('handleFwRequestList')) {
    /**
     * Run the "Permohonan Kompos" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwRequestList(): array
    {
        requireAuth();

        $statusOptions = FwRequestListModel::statusOptions();
        $typeOptions   = FwRequestListModel::typeOptions();

        $pick = static fn (string $key, array $options): string =>
            is_string($_GET[$key] ?? null) && array_key_exists($_GET[$key], $options) ? $_GET[$key] : '';

        $q      = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
        $status = $pick('status', $statusOptions);
        $type   = $pick('type', $typeOptions);
        $today  = date('Y-m-d');

        $page = paginate(FwRequestListModel::count($q, $status, $type), currentPage(), FW_REQUEST_LIST_PER_PAGE);
        $rows = FwRequestListModel::search($q, $status, $type, $page['per_page'], $page['offset']);

        return [
            'rows'          => array_map(static fn (array $r): array => fwRequestListRow($r, $today), $rows),
            'stats'         => FwRequestListModel::stats(),
            'page'          => $page,
            'statusOptions' => $statusOptions,
            'typeOptions'   => $typeOptions,
            'q'             => $q,
            'status'        => $status,
            'type'          => $type,
            'flash'         => pullFlash(),
        ];
    }
}
