<?php
declare(strict_types=1);

/**
 * ListController: the logic of the "Senarai Penerimaan" page (List.php), URS C3 and D4.
 *
 * Shows the receipts at the compost centres and, above them, the deliveries that do not have
 * a receipt yet ("Kutipan belum diterima"), each with a link that fills in the form.
 * Search / filters / page come from the URL, so everything is done on the server.
 *
 * Who may see the receipts: for now, anyone who can see the "Sisa Makanan" menu.
 * Later (URS A1 to A3): centre staff see only their centre, a contractor only his / her
 * company's receipts (to acknowledge them), a zone supervisor only his / her zone.
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once __DIR__ . '/ListModel.php';
require_once dirname(__DIR__, 2) . '/Review/ReviewRules.php';   // who may edit
require_once dirname(__DIR__, 2) . '/Record/DateFilter.php';

const FW_RECEIPT_LIST_PER_PAGE = 10;

if (!function_exists('fwReceiptListRow')) {
    /**
     * Turn one receipt into the text shown in the table, with the reasons it needs attention.
     *
     * @return array<string,mixed>
     */
    function fwReceiptListRow(array $row): array
    {
        [$statusName, $badge] = FwCollectionSampleData::STATUSES[$row['status']] ?? ['-', 'neutral'];

        $diff = $row['diff_pct'] === null ? 'tiada kutipan' : fwPct((float) $row['diff_pct']);
        $flags = [];
        if ($row['ticket_twice']) {
            $flags[] = ['danger', 'Tiket timbang berganda'];
        }
        if (FwReceiptSampleData::diffOver($row) && $row['explanation'] === '') {
            $flags[] = ['warning', 'Beza dengan kutipan, tiada penjelasan'];
        }
        if (!$row['acknowledged']) {
            $flags[] = ['muted', 'Belum diakui kontraktor'];
        }

        return [
            'ref_no'     => (string) $row['reference_no'],
            'date'       => fwDate('d M Y', (string) $row['date']),
            'centre'     => (string) $row['centre_name'],
            'contractor' => (string) $row['contractor_name'],
            'ticket'     => (string) $row['ticket_no'],
            'received'   => number_format((float) $row['received_kg'], 2),
            'rejected'   => number_format((float) $row['rejected_kg'], 2),
            'diff'       => $diff,
            'diffOff'    => FwReceiptSampleData::diffOver($row),
            'flags'      => $flags,
            'status'     => $statusName,
            'badge'      => $badge,
            'can_edit'   => fwCanEdit($row),
        ];
    }
}

if (!function_exists('handleFwReceiptList')) {
    /**
     * Run the "Senarai Penerimaan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwReceiptList(): array
    {
        fwRequireAccess();

        $statusOptions     = FwReceiptListModel::statusOptions();
        $centreOptions     = FwReceiptListModel::centreOptions();
        $contractorOptions = FwReceiptListModel::contractorOptions();

        $pick = static fn (string $key, array $options): string =>
            is_string($_GET[$key] ?? null) && array_key_exists($_GET[$key], $options) ? $_GET[$key] : '';

        $q          = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
        $centre     = $pick('centre', $centreOptions);
        $contractor = $pick('contractor', $contractorOptions);
        $status     = $pick('status', $statusOptions);
        [$from, $to] = fwListDates();

        $page = paginate(FwReceiptListModel::count($q, $centre, $contractor, $status, $from, $to), currentPage(), FW_RECEIPT_LIST_PER_PAGE);
        $rows = FwReceiptListModel::search($q, $centre, $contractor, $status, $from, $to, $page['per_page'], $page['offset']);

        return [
            'rows'              => array_map('fwReceiptListRow', $rows),
            'waiting'           => FwReceiptListModel::waiting(6),
            'stats'             => FwReceiptListModel::stats(),
            'page'              => $page,
            'statusOptions'     => $statusOptions,
            'centreOptions'     => $centreOptions,
            'contractorOptions' => $contractorOptions,
            'q'                 => $q,
            'from'              => $from,
            'to'                => $to,
            'centre'            => $centre,
            'contractor'        => $contractor,
            'status'            => $status,
            'flash'             => pullFlash(),
        ];
    }
}
