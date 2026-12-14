<?php
declare(strict_types=1);

/**
 * ViewController: the logic of the "Lihat Pengkomposan" page (View.php), URS C4.
 *
 * GET  ?id=KMP-... shows the record, its receipts and its history.
 * POST the next step of the batch (C4.5, C4.7). Not a correction, so no note is needed:
 *        OUTPUT  the compost came out of the machine: weight and finish date. The status becomes
 *                "Siap" and the compost is added to the centre's stock.
 *        NEXT    "Siap" => "Pembungkusan" => "Edaran".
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
            $data  = ['berat_keluar' => fwRecordField('berat_keluar'), 'tarikh_siap' => fwRecordField('tarikh_siap'), 'catatan' => mb_substr(fwRecordField('catatan'), 0, 1000)];
            $error = $data['berat_keluar'] === ''
                ? 'Sila isi berat kompos keluar.'
                : fwCompostingOutputCheck($data['berat_keluar'], $data['tarikh_siap'], $row['start_date'], (float) $row['input_kg'], date('Y-m-d'));
            if ($error !== null) {
                fwEditRefuse($here, $error, $id, $data, '');
            }
            $output = round((float) $data['berat_keluar'], 2);
            fwRecordSave($row, 'OUTPUT', ['output_kg' => $output, 'end_date' => $data['tarikh_siap'], 'note' => $data['catatan'], 'status' => 'COMPOST_READY'], 'fwCompostingDetails');
            setFlash('success', sprintf('Kompos keluar %s direkod: %s kg ditambah ke stok %s.', $id, number_format($output, 2), FwPremiseSampleData::CENTRES[$row['centre']]));
        } elseif ($action === 'NEXT' && $next !== null) {
            fwRecordSave($row, 'STATUS', ['status' => $next], 'fwCompostingDetails');
            setFlash('success', "Status {$id} kini " . FwCompostingSampleData::STATUSES[$next][0] . '.');
        } else {
            setFlash('error', 'Tindakan tidak sah bagi status rekod ini.');
        }

        redirect($here, 303);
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
        if (!FwCompostingSampleData::yieldOutside($yield)) {
            return null;
        }
        $text = sprintf('Kadar hasil %.1f%% di luar julat rujukan %d–%d%%.', $yield, FwCompostingSampleData::yieldMin(), FwCompostingSampleData::yieldMax());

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

        return fwRecordView($area, $row, 'Senarai Pengkomposan') + [
            'status'    => $statusName,
            'badge'     => $badge,
            'details'   => array_diff_key(fwCompostingDetails($row), ['Status' => true, 'Penerimaan' => true]),   // shown as a badge and in their own card
            'yieldNote' => fwCompostingYieldNote($row),
            'inMachine' => $row['output_kg'] === null,
            'next'      => $next === null ? null : FwCompostingSampleData::STATUSES[$next][0],
            'centre'    => FwPremiseSampleData::CENTRES[$row['centre']],
            'stockUrl'  => routeUrl('waste-food-stock', ['centre' => $row['centre']]),
            // The compost out form
            'old'       => fwEditOld((string) $row['reference_no'])['data'] + ['berat_keluar' => '', 'tarikh_siap' => date('Y-m-d'), 'catatan' => (string) $row['note']],
            'startDate' => (string) $row['start_date'],
            'today'     => date('Y-m-d'),
            'inputKg'   => $input,
            'bandKg'    => [$input * FwCompostingSampleData::yieldMin() / 100, $input * FwCompostingSampleData::yieldMax() / 100],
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
