<?php
declare(strict_types=1);

/**
 * ListController: the logic of the "Stok & Agihan" page (List.php), URS C5.
 *
 * Shows the compost stock of each centre by weight (compost out of the machines, minus sales,
 * free distribution and internal use, plus or minus adjustments) and, below it, every stock
 * movement. Search / filters / page come from the URL, so everything is done on the server.
 *
 * Stock movements do not go through the supervisors. Who may see them: for now, anyone who can
 * see the "Sisa Makanan" menu. Later (URS A1 to A3): centre staff see only their centre.
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once __DIR__ . '/ListModel.php';
require_once dirname(__DIR__, 2) . '/Review/ReviewRules.php';   // fwCanEdit()
require_once dirname(__DIR__, 2) . '/Record/DateFilter.php';

const FW_STOCK_LIST_PER_PAGE = 10;

if (!function_exists('fwStockListRow')) {
    /**
     * Turn one stock movement into the text shown in the table.
     *
     * @return array<string,mixed>
     */
    function fwStockListRow(array $row): array
    {
        [$typeName, $badge] = FwStockSampleData::TYPES[$row['type']] ?? ['-', 'neutral'];
        $adjustment = $row['type'] === 'ADJUSTMENT';

        // Details under the recipient: event / reason, receipt, request
        $details = [];
        if ($row['note'] !== '') {
            $details[] = (string) $row['note'];
        }
        if ($row['receipt_no'] !== '') {
            $details[] = 'Resit ' . $row['receipt_no'];
        }
        if ($row['request_no'] !== '') {
            $details[] = 'Permohonan ' . $row['request_no'];
        }

        $flags = [];
        if ($row['type'] === 'SALE' && $row['receipt_no'] === '') {
            $flags[] = ['muted', 'Tiada no. resit'];
        }
        if ($row['same_receipt'] !== []) {
            $flags[] = ['warning', 'No. resit sama dengan ' . implode(', ', $row['same_receipt'])];
        }

        $kg = number_format((float) $row['weight_kg'], 2);

        return [
            'ref_no'    => (string) $row['reference_no'],
            'date'      => fwDate('d M Y', (string) $row['date']),
            'centre'    => (string) $row['centre_name'],
            'recipient' => $adjustment
                ? 'Pelarasan stok (' . mb_strtolower(FwStockSampleData::DIRECTIONS[$row['direction']] ?? '-') . ')'
                : (string) $row['recipient'],
            'details'   => $details,
            'weight'    => $adjustment ? ($row['direction'] === 'IN' ? '+' : '−') . $kg : $kg,
            'value'     => $row['sale_rm'] === null ? '' : number_format((float) $row['sale_rm'], 2),
            'type'      => $typeName,
            'badge'     => $badge,
            'flags'     => $flags,
            'can_edit'  => fwCanEdit($row),
        ];
    }
}

if (!function_exists('handleFwStockList')) {
    /**
     * Run the "Stok & Agihan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwStockList(): array
    {
        fwRequireAccess();

        $typeOptions   = FwStockListModel::typeOptions();
        $centreOptions = FwStockListModel::centreOptions();

        $pick = static fn (string $key, array $options): string =>
            is_string($_GET[$key] ?? null) && array_key_exists($_GET[$key], $options) ? $_GET[$key] : '';

        $q      = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
        $centre = $pick('centre', $centreOptions);
        $type   = $pick('type', $typeOptions);
        [$from, $to] = fwListDates();

        $page = paginate(FwStockListModel::count($q, $centre, $type, $from, $to), currentPage(), FW_STOCK_LIST_PER_PAGE);
        $rows = FwStockListModel::search($q, $centre, $type, $from, $to, $page['per_page'], $page['offset']);

        return [
            'rows'          => array_map('fwStockListRow', $rows),
            'byCentre'      => FwStockListModel::byCentre(),
            'stats'         => FwStockListModel::stats(),
            'page'          => $page,
            'typeOptions'   => $typeOptions,
            'centreOptions' => $centreOptions,
            'q'             => $q,
            'from'          => $from,
            'to'            => $to,
            'centre'        => $centre,
            'type'          => $type,
            'flash'         => pullFlash(),
        ];
    }
}
