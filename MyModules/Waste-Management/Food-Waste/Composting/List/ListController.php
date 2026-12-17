<?php
declare(strict_types=1);

/**
 * ListController: the logic of the "Senarai Pengkomposan" page (List.php), URS C4.
 *
 * Shows the composting records (waste put into a machine, compost that came out) and, above
 * them, the receipts at each centre that are not in a machine yet, each with a link that
 * fills in the form. Search / filters / page come from the URL, so everything is done on the server.
 *
 * Composting records do not go through the supervisors (C4). Who may see them: for now,
 * anyone who can see the "Sisa Makanan" menu. Later (URS A1 to A3): centre staff see only
 * their centre, a zone supervisor only his / her zone.
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once __DIR__ . '/ListModel.php';
require_once dirname(__DIR__, 2) . '/Review/ReviewRules.php';   // fwCanEdit()
require_once dirname(__DIR__, 2) . '/Record/DateFilter.php';

const FW_COMPOSTING_LIST_PER_PAGE = 10;

if (!function_exists('fwCompostingListRow')) {
    /**
     * Turn one composting record into the text shown in the table, with the reasons it needs attention.
     *
     * @return array<string,mixed>
     */
    function fwCompostingListRow(array $row): array
    {
        [$statusName, $badge] = FwCompostingSampleData::STATUSES[$row['status']] ?? ['-', 'neutral'];

        $yield  = FwCompostingSampleData::yieldPct($row);
        $outside = FwCompostingSampleData::yieldOutside($yield, (string) $row['start_date']);
        $band    = [FwCompostingSampleData::yieldMin((string) $row['start_date']), FwCompostingSampleData::yieldMax((string) $row['start_date'])];
        $flags  = [];
        if ($outside) {
            $flags[] = $row['note'] === ''
                ? ['warning', sprintf('Kadar hasil di luar %d–%d%%, tiada catatan', ...$band)]
                : ['muted', sprintf('Kadar hasil di luar %d–%d%%, ada catatan', ...$band)];
        }
        $days = FwCompostingSampleData::daysInMachine($row);
        if (FwCompostingSampleData::machineOverdue($row)) {
            $flags[] = ['warning', "Sudah {$days} hari dalam mesin, kompos keluar belum direkod"];
        }

        $count = count($row['receipts']);

        return [
            'ref_no'   => (string) $row['reference_no'],
            'start'    => fwDate('d M Y', (string) $row['start_date']),
            'end'      => $row['end_date'] !== '' ? 'Siap ' . fwDate('d M Y', (string) $row['end_date']) : 'Dalam mesin',
            'centre'   => (string) $row['centre_name'],
            'machine'  => 'Mesin ' . $row['machine'],
            'from'     => $count . ' penerimaan',
            'receipts' => array_map('strval', $row['receipts']),
            'input'    => number_format((float) $row['input_kg'], 2),
            'output'   => $row['output_kg'] === null ? '-' : number_format((float) $row['output_kg'], 2),
            'yield'    => $yield === null ? '-' : number_format($yield, 1) . '%',
            'yieldOff' => $outside,
            'flags'    => $flags,
            'status'   => $statusName,
            'badge'    => $badge,
            'can_edit' => fwCanEdit($row),
        ];
    }
}

if (!function_exists('handleFwCompostingList')) {
    /**
     * Run the "Senarai Pengkomposan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwCompostingList(): array
    {
        fwRequireAccess();

        $statusOptions = FwCompostingListModel::statusOptions();
        $centreOptions = FwCompostingListModel::centreOptions();

        $pick = static fn (string $key, array $options): string =>
            is_string($_GET[$key] ?? null) && array_key_exists($_GET[$key], $options) ? $_GET[$key] : '';

        $q      = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
        $centre = $pick('centre', $centreOptions);
        $status = $pick('status', $statusOptions);
        [$from, $to] = fwListDates();

        $page = paginate(FwCompostingListModel::count($q, $centre, $status, $from, $to), currentPage(), FW_COMPOSTING_LIST_PER_PAGE);
        $rows = FwCompostingListModel::search($q, $centre, $status, $from, $to, $page['per_page'], $page['offset']);

        return [
            'rows'          => array_map(fwCompostingListRow(...), $rows),
            'waiting'       => FwCompostingListModel::waitingByCentre(),
            'stats'         => FwCompostingListModel::stats(),
            'page'          => $page,
            'statusOptions' => $statusOptions,
            'centreOptions' => $centreOptions,
            'q'             => $q,
            'from'          => $from,
            'to'            => $to,
            'centre'        => $centre,
            'status'        => $status,
            'flash'         => pullFlash(),
        ];
    }
}
