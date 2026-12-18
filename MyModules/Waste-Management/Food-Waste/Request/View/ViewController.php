<?php
declare(strict_types=1);

/**
 * ViewController: the logic of the "Lihat Permohonan Kompos" page (View.php), URS C6.
 *
 * GET  ?id=MHN-... shows the request, the next step, the applicant's other requests and the history.
 * POST the next step of the request (C6.6). Not a correction, so no note is needed:
 *        SEND  Mohon => Hantar: the compost centre that supplies the compost is chosen.
 *        DONE  Hantar => Selesai: the weight handed over and the date. A free distribution is
 *              recorded in Stok & Agihan at the same time, so the centre's stock goes down. The
 *              weight cannot be more than the centre's balance (D4).
 *
 * The same people as for Sunting may do this (Record/RecordPages.php): for now the person who
 * recorded it, or an administrator. Later (URS A1 to A3): centre staff of the chosen centre and the
 * Ketua Unit. A completed request is not edited; its distribution is corrected in Stok & Agihan.
 */

require_once dirname(__DIR__) . '/New/NewController.php';
require_once dirname(__DIR__, 2) . '/Stock/New/NewController.php';   // fwStockDateCheck()
require_once dirname(__DIR__) . '/RecordModel.php';

if (!function_exists('fwRequestDoneCheck')) {
    /**
     * Check the weight and date typed to mark a request Selesai.
     *
     * @param array<string,array{balance:float}> $stock each centre's stock
     * @param array<string,array<int,array{0:string,1:float}>> $days each centre's stock day by day
     * @return string|null the message to show, or null when everything is valid
     */
    function fwRequestDoneCheck(array $data, array $row, array $stock, array $days, string $today): ?string
    {
        $centres = FwReferenceData::centres();
        if (!array_key_exists($data['pusat_kompos'], $centres)) {
            return 'Sila pilih pusat kompos yang membekalkan.';
        }
        if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', $data['berat_diagih']) || (float) $data['berat_diagih'] <= 0 || (float) $data['berat_diagih'] > FW_REQUEST_MAX_KG) {
            return 'Berat diagih mesti nombor antara 0.01 dan ' . number_format(FW_REQUEST_MAX_KG) . ' kg (dua titik perpuluhan).';
        }
        if (!fwRequestDate($data['tarikh_diagih']) || $data['tarikh_diagih'] > $today || $data['tarikh_diagih'] < $row['date']) {
            return 'Tarikh diagih mesti antara tarikh mohon dan hari ini.';
        }
        $kg      = round((float) $data['berat_diagih'], 2);
        $balance = round((float) ($stock[$data['pusat_kompos']]['balance'] ?? 0.0), 2);
        if ($kg > $balance) {
            return sprintf('Berat (%s kg) melebihi baki stok %s (%s kg).', number_format($kg, 2), $centres[$data['pusat_kompos']], number_format(max(0.0, $balance), 2));
        }

        return fwStockDateCheck($centres[$data['pusat_kompos']], $days[$data['pusat_kompos']] ?? [], $data['tarikh_diagih'], $kg);
    }
}

if (!function_exists('fwRequestCentres')) {
    /**
     * The supplying centres to choose from, with what each can still give. At Mohon: the balance
     * less what is promised to other requests. At Hantar: the balance (the limit for the weight).
     *
     * @return array<string,string> centre => label
     */
    function fwRequestCentres(array $row, array $stock, array $promised): array
    {
        $kg  = static fn (float $n): string => number_format(max(0.0, $n), 2) . ' kg';
        $out = [];
        foreach (FwReferenceData::centres() as $code => $name) {
            $free = round($stock[$code]['balance'] - $promised[$code], 2);
            $out[$code] = $row['status'] === 'REQUEST_NEW'
                ? sprintf('%s: %s%s', $name, $kg($free), $free < (float) $row['quantity_kg'] ? ', tidak cukup' : '')
                : sprintf('%s (baki %s%s)', $name, $kg($stock[$code]['balance']), $promised[$code] > 0 ? ', ' . $kg($promised[$code]) . ' dijanjikan kepada permohonan lain' : '');
        }

        return $out;
    }
}

if (!function_exists('fwRequestShort')) {
    /** At Hantar: the message when the supplying centre may not have enough, or ''. */
    function fwRequestShort(array $row, array $stock, array $promised): string
    {
        if ($row['status'] !== 'REQUEST_SENT') {
            return '';
        }
        $balance = $stock[$row['centre']]['balance'];
        $others  = $promised[$row['centre']];
        if (round($balance - $others, 2) >= (float) $row['quantity_kg']) {
            return '';
        }

        return sprintf('Stok %s mungkin tidak cukup: baki %s kg%s. Tunggu kompos baharu, atau pilih pusat lain semasa menandakan Selesai.',
            FwReferenceData::centres()[$row['centre']], number_format(max(0.0, $balance), 2),
            $others > 0 ? ', dan ' . number_format($others, 2) . ' kg sudah dijanjikan kepada permohonan lain' : '');
    }
}

if (!function_exists('fwRequestStep')) {
    /** Handle the form POST: Hantar or Selesai. */
    function fwRequestStep(array $row): never
    {
        $area = 'waste-food-request';
        $id   = (string) $row['reference_no'];
        $here = routeUrl($area . '-view', ['id' => $id]);
        fwRecordAllow($area, $row);
        fwRecordFresh($here, $row);

        $action  = fwRecordField('tindakan');
        $centres = FwReferenceData::centres();

        if ($action === 'SEND' && $row['status'] === 'REQUEST_NEW') {
            $centre = fwRecordField('pusat_kompos');
            if (!array_key_exists($centre, $centres)) {
                fwEditRefuse($here, 'Sila pilih pusat kompos yang membekalkan.', $id, ['pusat_kompos' => ''], '');
            }
            fwRecordSave($row, 'SEND', ['status' => 'REQUEST_SENT', 'centre' => $centre], 'fwRequestDetails');
            setFlash('success', "Permohonan {$id} kini Hantar, dibekalkan oleh {$centres[$centre]}.");
        } elseif ($action === 'DONE' && $row['status'] === 'REQUEST_SENT') {
            $data  = ['pusat_kompos' => fwRecordField('pusat_kompos'), 'berat_diagih' => fwRecordField('berat_diagih'), 'tarikh_diagih' => fwRecordField('tarikh_diagih')];
            $error = fwRequestDoneCheck($data, $row, FwRequestRecordModel::balances(), FwRequestRecordModel::daily(), date('Y-m-d'));
            if ($error !== null) {
                fwEditRefuse($here, $error, $id, $data, '');
            }

            // The distribution and the request are saved in ONE transaction; the balance is checked again inside it
            $kg      = round((float) $data['berat_diagih'], 2);
            $move    = [
                'centre'          => $data['pusat_kompos'],
                'date'            => $data['tarikh_diagih'],
                'type'            => 'FREE_DISTRIBUTION',
                'direction'       => 'OUT',
                'weight_kg'       => $kg,
                'recipient'       => (string) $row['applicant'],
                'sale_rm'         => null,
                'receipt_no'      => '',
                'note'            => 'Permohonan ' . $id,
                'request_no'      => $id,
                'created_by'      => currentUserId(),
            ];
            try {
                $stockNo = FwReferenceData::transaction(static function () use ($row, $move, $kg, $data): string {
                    $stockNo = FwRequestRecordModel::createDistribution($move);
                    fwRecordSave($row, 'DONE', [
                        'status'         => 'REQUEST_DONE',
                        'centre'         => $data['pusat_kompos'],
                        'stock_no'       => $stockNo,
                        'delivered_kg'   => $kg,
                        'delivered_date' => $data['tarikh_diagih'],
                    ], 'fwRequestDetails');

                    return $stockNo;
                });
            } catch (FwStockShortage $e) {
                fwEditRefuse($here, $e->getMessage(), $id, $data, '');
            }
            setFlash('success', sprintf('Permohonan %s selesai. Agihan percuma %s kg direkod dalam Stok & Agihan (%s).', $id, number_format($kg, 2), $stockNo));
            fwReportEditMessage('STOCK', $move, $move);
        } else {
            setFlash('error', 'Tindakan tidak sah bagi status permohonan ini.');
        }

        redirect($here, 303);
    }
}

if (!function_exists('fwRequestStart')) {
    /** How the request started, for "Perjalanan Rekod" (the fixed sample requests: dates that fit their status). */
    function fwRequestStart(array $first): array
    {
        $who   = $first['created_by_name'] !== '' ? (string) $first['created_by_name'] : 'Petugas pusat';
        $start = [[['success', 'bi-inbox', 'Mohon: permohonan direkod'], $first['created_at'] ?: (string) $first['date'], $who]];
        if (in_array($first['status'], ['REQUEST_SENT', 'REQUEST_DONE'], true)) {
            $start[] = [['success', 'bi-truck', 'Hantar: pusat pembekal dipilih'], '', $who];
        }
        if ($first['status'] === 'REQUEST_DONE') {
            $start[] = [['success', 'bi-check2-circle', 'Selesai: kompos diserahkan'], (string) $first['delivered_date'], $who];
        }

        return $start;
    }
}

if (!function_exists('handleFwRequestView')) {
    /**
     * Run the "Lihat Permohonan Kompos" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwRequestView(): array
    {
        $area = 'waste-food-request';
        $row  = fwRecordOpen($area, [FwRequestRecordModel::class, 'find']);

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwRequestStep($row);
        }

        // ---------- Normal page view ----------
        [$statusName, $badge] = FwRequestData::STATUSES[$row['status']];
        $stock   = FwRequestRecordModel::balances();
        $promised = FwRequestRecordModel::promisedToOthers($row);
        $open    = $row['status'] !== 'REQUEST_DONE';
        $hide    = ['Status' => true] + ($row['status'] === 'REQUEST_DONE' ? [] : ['Berat Diagih' => true, 'Tarikh Diagih' => true])
            + ($row['centre'] === '' ? ['Pusat Pembekal' => true] : []);

        return array_replace(fwRecordView($area, $row, 'Permohonan Kompos'), ['mayEdit' => $open && fwCanEdit($row)]) + [
            'status'    => $row['status'],
            'statusName' => $statusName,
            'badge'     => $badge,
            'details'   => array_diff_key(fwRequestDetails($row), $hide),
            'late'      => $open && $row['needed_date'] < date('Y-m-d'),
            'mayAct'    => fwCanEdit($row),
            'short'     => fwRequestShort($row, $stock, $promised),
            'centres'   => fwRequestCentres($row, $stock, $promised),
            'old'       => fwEditOld((string) $row['reference_no'])['data'] + [
                'pusat_kompos'  => (string) $row['centre'],
                'berat_diagih'  => number_format((float) $row['quantity_kg'], 2, '.', ''),
                'tarikh_diagih' => date('Y-m-d'),
            ],
            'today'     => date('Y-m-d'),
            'minDate'   => (string) $row['date'],
            'stockNo'   => (string) $row['stock_no'],
            'stockUrl'  => $row['stock_no'] === '' ? '' : routeUrl('waste-food-stock-view', ['id' => $row['stock_no']]),
            'related'   => array_map(static function (array $r): array {
                [$name, $tone] = FwRequestData::STATUSES[$r['status']];

                return [
                    'id'    => (string) $r['reference_no'],
                    'url'   => routeUrl('waste-food-request-view', ['id' => $r['reference_no']]),
                    'text'  => fwReviewDateText((string) $r['date']) . ' · ' . number_format((float) $r['quantity_kg'], 2) . ' kg',
                    'stage' => $name,
                    'badge' => $tone,
                ];
            }, FwRequestRecordModel::sameApplicant($row)),
            'relatedTitle' => 'Permohonan Lain Pemohon Ini',
            'relatedHelp'  => 'Mengikut nama pemohon yang sama.',
            'timeline'  => fwRecordTimeline($row, fwRequestStart($row['first']), match ($row['status']) {
                'REQUEST_NEW'  => ['Hantar: pilih pusat pembekal', 'Selesai: kompos diserahkan'],
                'REQUEST_SENT' => ['Selesai: kompos diserahkan'],
                default        => [],
            }),
        ];
    }
}
