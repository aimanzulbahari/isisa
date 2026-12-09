<?php
declare(strict_types=1);

/**
 * ViewController: the logic of the "Lihat Premis" page (View.php), URS C1.
 *
 * GET  ?id=PRM-... shows the premise, its latest collections and its history.
 * POST approves an application ("Dimohon" => "Aktif", C1.8). Only then can collections be
 *      recorded for the premise.
 *
 * Who approves is still to be confirmed by JKAKS (F7). For now: the administrators.
 * An application that is not approved is set to "Tidak aktif" with Sunting, with the reason.
 */

require_once dirname(__DIR__) . '/RecordModel.php';

const FW_PREMISE_VIEW_COLLECTIONS = 5;

if (!function_exists('fwPremiseApproveBlock')) {
    /** Why the logged-in user cannot approve this premise now, or null when he / she can. */
    function fwPremiseApproveBlock(array $row): ?string
    {
        return match (true) {
            $row['status'] !== 'APPLIED' => 'Premis ini tidak menunggu kelulusan.',
            !isAdmin()                   => 'Permohonan ini menunggu kelulusan pentadbir.',
            default                      => null,
        };
    }
}

if (!function_exists('fwPremiseApprove')) {
    /** Handle the form POST: "Luluskan Permohonan". */
    function fwPremiseApprove(array $row): never
    {
        $here = routeUrl('waste-food-premise-view', ['id' => $row['reference_no']]);
        fwRecordFresh($here, $row);

        $block = fwRecordField('tindakan') === 'APPROVE' ? fwPremiseApproveBlock($row) : 'Tindakan tidak sah.';
        if ($block !== null) {
            setFlash('error', $block);
            redirect($here, 303);
        }

        fwRecordSave($row, 'APPROVE', ['status' => 'ACTIVE'], 'fwPremiseDetails');
        setFlash('success', "Permohonan {$row['reference_no']} diluluskan. Premis kini Aktif dan boleh dipilih dalam Rekod Kutipan.");
        redirect($here, 303);
    }
}

if (!function_exists('handleFwPremiseView')) {
    /**
     * Run the "Lihat Premis" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwPremiseView(): array
    {
        $row = fwRecordOpen('waste-food-premise', [FwPremiseRecordModel::class, 'find']);

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwPremiseApprove($row);
        }

        // ---------- Normal page view ----------
        [$statusName, $badge] = FwPremiseSampleData::STATUSES[$row['status']];
        $collections = FwPremiseRecordModel::collections((string) $row['reference_no']);

        // How it started. The fixed sample premises that never applied have no date.
        $first = $row['first'];
        $start = $first['status'] === 'APPLIED'
            ? [['success', 'bi-send', 'Permohonan direkod'], $first['created_at'] ?: (string) $first['applied_date'], (string) $first['created_by_name']]
            : [['success', 'bi-shop', 'Premis didaftarkan'], (string) $first['created_at'], (string) $first['created_by_name']];

        $hide = ['Status' => true] + ($row['applied_date'] ? [] : ['Tarikh Mohon' => true]);   // the status is shown as a badge

        return fwRecordView('waste-food-premise', $row, 'Senarai Premis') + [
            'status'       => $statusName,
            'badge'        => $badge,
            'applied'      => $row['status'] === 'APPLIED',
            'active'       => $row['status'] === 'ACTIVE',
            'approveBlock' => fwPremiseApproveBlock($row),
            'details'      => array_diff_key(fwPremiseDetails($row), $hide),
            'related'      => array_map(static function (array $c): array {
                [$name, $tone] = FwReviewModel::STAGES[fwReviewStage($c)];

                return [
                    'id'    => (string) $c['reference_no'],
                    'url'   => routeUrl('waste-food-collection-view', ['id' => $c['reference_no']]),
                    'text'  => fwReviewDateText($c['date']) . ' · ' . number_format((float) $c['weight_kg'], 2) . ' kg',
                    'stage' => $name,
                    'badge' => $tone,
                ];
            }, array_slice($collections, 0, FW_PREMISE_VIEW_COLLECTIONS)),
            'relatedTitle' => 'Kutipan Terkini',
            'relatedHelp'  => count($collections) > FW_PREMISE_VIEW_COLLECTIONS
                ? FW_PREMISE_VIEW_COLLECTIONS . ' daripada ' . count($collections) . ' kutipan premis ini.'
                : 'Kutipan yang direkod bagi premis ini.',
            'timeline'     => fwRecordTimeline($row, [$start], $row['status'] === 'APPLIED' ? ['Kelulusan permohonan'] : []),
        ];
    }
}
