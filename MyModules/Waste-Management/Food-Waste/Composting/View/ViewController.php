<?php
declare(strict_types=1);

/**
 * ViewController: the logic of the "Lihat Pengkomposan" page (View.php), URS C4.
 *
 * GET  ?id=KMP-... shows the record, its receipts and its history.
 * POST the next step of the batch (C4.5, C4.7). Not a correction, so no note is needed:
 *        OUTPUT  the compost came out of the machine: weight and finish date. The status becomes
 *                "Siap" and the compost is added to the centre's stock. The next machine that is
 *                waiting for its weight then opens, like the queue in Semakan.
 *        NEXT    "Siap" => "Pembungkusan" => "Edaran".
 *        REWEIGH a receipt was corrected after its waste went into the machine: use its weight as
 *                it is now. The yield is worked out again; the stock does not change.
 *
 * The same people as for Sunting may do this (Record/RecordPages.php). Mistakes are corrected with
 * Sunting, with a note.
 */

require_once dirname(__DIR__) . '/New/NewController.php';
require_once dirname(__DIR__) . '/RecordModel.php';

/** Status => the next one */
const FW_COMPOSTING_NEXT = [
    'COMPOST_READY'   => 'COMPOST_PACKING',
    'COMPOST_PACKING' => 'COMPOST_DISTRIBUTION',
];

if (!function_exists('fwCompostingStep')) {
    /** Handle the form POST: record the compost out, or go to the next status. */
    function fwCompostingStep(array $row): never
    {
        $area = 'waste-food-composting';
        $id   = (string) $row['reference_no'];
        $here = routeUrl($area . '-view', ['id' => $id]);
        fwRecordAllow($area, $row);
        fwRecordFresh($here, $row);

        $action = fwRecordField('tindakan');
        $next   = FW_COMPOSTING_NEXT[$row['status']] ?? null;

        if ($action === 'OUTPUT' && $row['output_kg'] === null) {
            $data  = ['berat_keluar' => fwRecordField('berat_keluar'), 'tarikh_siap' => fwRecordField('tarikh_siap'), 'catatan' => mb_substr(str_replace("\r\n", "\n", fwRecordField('catatan')), 0, 1000)];
            $error = $data['berat_keluar'] === ''
                ? 'Sila isi berat kompos keluar.'
                : fwCompostingOutputCheck($data['berat_keluar'], $data['tarikh_siap'], $row['start_date'], (float) $row['input_kg'], date('Y-m-d'));
            if ($error !== null) {
                fwEditRefuse($here, $error, $id, $data, '');
            }
            $output    = round((float) $data['berat_keluar'], 2);
            $nextBatch = fwQueueNext(FwCompostingRecordModel::outputQueue(), $id);   // before saving: $id is still in the queue
            $new = ['output_kg' => $output, 'end_date' => $data['tarikh_siap'], 'note' => $data['catatan'], 'status' => 'COMPOST_READY'];
            fwRecordSave($row, 'OUTPUT', $new, 'fwCompostingDetails');
            setFlash('success', sprintf('Kompos keluar %s direkod: %s kg ditambah ke stok %s.', $id, number_format($output, 2), FwPremiseSampleData::CENTRES[$row['centre']])
                . ($nextBatch !== null ? ' Mesin seterusnya dipaparkan.' : ''));
            fwReportEditMessage('COMPOSTING', $row, $new);
            if ($nextBatch !== null) {
                redirect(routeUrl($area . '-view', ['id' => $nextBatch]) . '#kompos-keluar', 303);
            }
        } elseif ($action === 'REWEIGH') {
            $new   = FwCompostingRecordModel::corrected($row);
            $error = $new === null ? 'Berat rekod ini sudah terkini.' : fwCompostingReweighCheck($row, $new['input_kg']);
            if ($error !== null) {
                setFlash('error', $error);
                redirect($here, 303);
            }
            fwRecordSave($row, 'REWEIGH', $new, 'fwCompostingDetails');
            setFlash('success', sprintf('Berat sisa %s dikemas kini kepada %s kg.', $id, number_format($new['input_kg'], 2)));
            fwReportEditMessage('COMPOSTING', $row, $new);
        } elseif ($action === 'NEXT' && $next !== null) {
            fwRecordSave($row, 'STATUS', ['status' => $next], 'fwCompostingDetails');
            setFlash('success', "Status {$id} kini " . FwCompostingSampleData::STATUSES[$next][0] . '.');
        } else {
            setFlash('error', 'Tindakan tidak sah bagi status rekod ini.');
        }

        redirect($here, 303);
    }
}

if (!function_exists('fwCompostingReweighCheck')) {
    /** More compost cannot come out than the waste that went in. Returns the message to show, or null. */
    function fwCompostingReweighCheck(array $row, float $input): ?string
    {
        return $row['output_kg'] === null || $row['output_kg'] <= $input ? null : sprintf(
            'Berat terkini (%s kg) kurang daripada kompos keluar (%s kg). Betulkan berat kompos keluar dahulu dengan Sunting Rekod.',
            number_format($input, 2), number_format((float) $row['output_kg'], 2));
    }
}

if (!function_exists('fwCompostingReweighView')) {
    /**
     * What the page says when a receipt was corrected after its waste went into the machine, or null.
     *
     * @return array{text:string,block:?string}|null block = why the new weight cannot be used yet
     */
    function fwCompostingReweighView(array $row): ?array
    {
        $new = FwCompostingRecordModel::corrected($row);
        if ($new === null) {
            return null;
        }
        $block = fwCompostingReweighCheck($row, $new['input_kg']);
        $text  = sprintf('Penerimaan dibetulkan selepas sisa dimasukkan ke mesin. Rekod ini masih guna %s kg; berat terkini %s kg.',
            number_format((float) $row['input_kg'], 2), number_format($new['input_kg'], 2));
        $now   = FwCompostingSampleData::yieldPct($row);
        $then  = FwCompostingSampleData::yieldPct(array_replace($row, $new));
        if ($block === null && $now !== null && $then !== null) {
            $text .= sprintf(' Kadar hasil akan berubah daripada %.1f%% kepada %.1f%%.', $now, $then);
        }

        return ['text' => $text, 'block' => $block];
    }
}

if (!function_exists('fwCompostingStart')) {
    /** How the record started, for "Perjalanan Rekod" (the fixed sample records: dates that fit their status). */
    function fwCompostingStart(array $first): array
    {
        $who   = $first['created_by_name'] !== '' ? (string) $first['created_by_name'] : 'Petugas pusat';
        $plus  = static fn (int $days): string => date('Y-m-d', strtotime($first['end_date'] . " +{$days} days"));
        $start = [[['success', 'bi-box-arrow-in-down', 'Sisa dimasukkan ke mesin'], $first['created_at'] ?: (string) $first['start_date'], $who]];
        if ($first['output_kg'] !== null) {
            $start[] = [['success', 'bi-box-arrow-up', 'Kompos keluar direkod'], $first['created_at'] ?: (string) $first['end_date'], $who];
        }
        if (in_array($first['status'], ['COMPOST_PACKING', 'COMPOST_DISTRIBUTION'], true)) {
            $start[] = [['success', 'bi-arrow-right', 'Pembungkusan'], $plus(1), $who];
        }
        if ($first['status'] === 'COMPOST_DISTRIBUTION') {
            $start[] = [['success', 'bi-arrow-right', 'Edaran'], $plus(2), $who];
        }

        return $start;
    }
}

if (!function_exists('fwCompostingYieldNote')) {
    /**
     * A reminder when the yield is outside the reference band (C4.6), or null.
     *
     * @return array{tone:string,text:string}|null
     */
    function fwCompostingYieldNote(array $row): ?array
    {
        $yield = FwCompostingSampleData::yieldPct($row);
        $date  = (string) $row['start_date'];
        if (!FwCompostingSampleData::yieldOutside($yield, $date)) {
            return null;
        }
        $text = sprintf('Kadar hasil %.1f%% di luar julat rujukan %d–%d%%.', $yield, FwCompostingSampleData::yieldMin($date), FwCompostingSampleData::yieldMax($date));

        return $row['note'] === ''
            ? ['tone' => 'warning', 'text' => $text . ' Semak berat; jika betul, tambah catatan.']
            : ['tone' => 'info', 'text' => $text . ' Sebabnya ada dalam Catatan.'];
    }
}

if (!function_exists('handleFwCompostingView')) {
    /**
     * Run the "Lihat Pengkomposan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwCompostingView(): array
    {
        $area = 'waste-food-composting';
        $row  = fwRecordOpen($area, [FwCompostingRecordModel::class, 'find']);

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwCompostingStep($row);
        }

        // ---------- Normal page view ----------
        [$statusName, $badge] = FwCompostingSampleData::STATUSES[$row['status']];
        $next  = FW_COMPOSTING_NEXT[$row['status']] ?? null;
        $input = (float) $row['input_kg'];
        $queue = $row['output_kg'] === null ? FwCompostingRecordModel::outputQueue() : [];
        $pos   = array_search((string) $row['reference_no'], $queue, true);
        $open  = static fn (string $id): string => routeUrl('waste-food-composting-view', ['id' => $id]) . '#kompos-keluar';

        return fwRecordView($area, $row, 'Senarai Pengkomposan') + [
            'status'    => $statusName,
            'badge'     => $badge,
            'details'   => array_diff_key(fwCompostingDetails($row), ['Status' => true, 'Penerimaan' => true]),   // shown as a badge and in their own card
            'yieldNote' => fwCompostingYieldNote($row),
            'reweigh'   => fwCompostingReweighView($row),
            'inMachine' => $row['output_kg'] === null,
            'batch'     => sprintf('Mesin %s · %s kg dimasukkan pada %s', $row['machine'], number_format($input, 2), fwReviewDateText($row['start_date'])),
            'daysLate'  => FwCompostingSampleData::machineOverdue($row) ? FwCompostingSampleData::daysInMachine($row) : null,
            'queue'     => $pos === false ? null : [
                'now'   => $pos + 1,
                'total' => count($queue),
                'prev'  => $pos > 0 ? $open($queue[$pos - 1]) : null,
                'next'  => isset($queue[$pos + 1]) ? $open($queue[$pos + 1]) : null,
            ],
            'next'      => $next === null ? null : FwCompostingSampleData::STATUSES[$next][0],
            'centre'    => FwPremiseSampleData::CENTRES[$row['centre']],
            'stockUrl'  => routeUrl('waste-food-stock', ['centre' => $row['centre']]),
            // The compost out form
            'old'       => fwEditOld((string) $row['reference_no'])['data'] + ['berat_keluar' => '', 'tarikh_siap' => date('Y-m-d'), 'catatan' => (string) $row['note']],
            'startDate' => (string) $row['start_date'],
            'today'     => date('Y-m-d'),
            'inputKg'   => $input,
            'bandKg'    => [$input * FwCompostingSampleData::yieldMin((string) $row['start_date']) / 100, $input * FwCompostingSampleData::yieldMax((string) $row['start_date']) / 100],
            'related'   => array_map(static function (array $r): array {
                [$name, $tone] = FwReviewModel::STAGES[fwReviewStage($r)];
                $kg = static fn (float $n): string => number_format($n, 2) . ' kg';

                return [
                    'id'    => (string) $r['reference_no'],
                    'url'   => routeUrl('waste-food-receipt-view', ['id' => $r['reference_no']]),
                    'text'  => implode(' · ', [fwReviewDateText($r['date']), $r['contractor_name'], $kg($r['then_kg'])])
                        . ($r['then_kg'] !== $r['now_kg'] ? ' (kini ' . $kg($r['now_kg']) . ' selepas penerimaan dibetulkan)' : ''),
                    'stage' => $name,
                    'badge' => $tone,
                ];
            }, FwCompostingRecordModel::receipts($row)),
            'relatedTitle' => 'Penerimaan yang Dimasukkan',
            'relatedHelp'  => 'Berat bersih semasa dimasukkan ke mesin.',
            'timeline'  => fwRecordTimeline($row, fwCompostingStart($row['first']), match ($row['status']) {
                'COMPOST_PROCESSING' => ['Rekod kompos keluar', 'Pembungkusan', 'Edaran'],
                'COMPOST_READY'      => ['Pembungkusan', 'Edaran'],
                'COMPOST_PACKING'    => ['Edaran'],
                default              => [],
            }),
        ];
    }
}
