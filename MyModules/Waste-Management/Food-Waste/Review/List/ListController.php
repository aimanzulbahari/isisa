<?php
declare(strict_types=1);

/**
 * ListController: the logic of the "Semakan" page (List.php), URS D2 and D4.
 *
 * Shows the Kutipan and Penerimaan records that wait for a review. A reviewer sees first the
 * records that wait for him / her, oldest first. A zone supervisor sees only his / her zone.
 * Search / filters / page come from the URL, so everything is done on the server.
 *
 * The rules (who may do what) are in ReviewRules.php. Reviewing itself is on the record page
 * (View/View.php), one record at a time.
 */

require_once dirname(__DIR__) . '/ReviewModel.php';

const FW_REVIEW_LIST_PER_PAGE = 10;

if (!function_exists('fwReviewListRow')) {
    /**
     * Turn one record into the text shown in the table.
     *
     * @return array<string,mixed>
     */
    function fwReviewListRow(array $row, array $reviewer): array
    {
        $stage         = fwReviewStage($row);
        [$name, $tone] = FwReviewModel::STAGES[$stage];
        $isCollection  = $row['type'] === 'COLLECTION';

        return [
            'ref_no'     => (string) $row['reference_no'],
            'type'       => FwReviewModel::TYPES[$row['type']],
            'date'       => fwDate('d M Y', (string) $row['date']),
            'place'      => (string) ($isCollection ? $row['premise_name'] : $row['centre_name']),
            'contractor' => (string) $row['contractor_name'],
            'zone'       => FwZoneData::name($row['zone'] ?? null) ?: '-',
            'weight'     => number_format((float) ($isCollection ? $row['weight_kg'] : $row['received_kg']), 2),
            // Only what needs attention; the record page shows every check
            'issues'     => array_values(array_filter(FwReviewModel::checks($row), static fn (array $c): bool => in_array($c['tone'], ['warning', 'danger'], true))),
            'stage'      => $name,
            'badge'      => $tone,
            'canReview'  => fwReviewBlock($reviewer, $row) === null,
        ];
    }
}

if (!function_exists('fwReviewSaveTry')) {
    /** SUPERADMIN chooses which reviewer to try (until JKAKS staff have accounts, see ReviewRules.php). */
    function fwReviewSaveTry(): never
    {
        requireSuperadmin();

        $try = $_POST['cuba_sebagai'] ?? '';
        $_SESSION['fw_review_try'] = is_string($try) && isset(fwReviewTryOptions()[$try]) ? $try : '';

        redirect(routeUrl('waste-food-review'), 303);
    }
}

if (!function_exists('handleFwReviewList')) {
    /**
     * Run the "Semakan" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwReviewList(): array
    {
        requireRole('SUPERADMIN', 'ADMIN', 'REVIEWER', 'APPROVER');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwReviewSaveTry();
        }

        $reviewer = fwReviewer();

        // '' = the records that wait for this reviewer (or for anybody, when the user may look only)
        $stageOptions = array_map(static fn (array $s): string => $s[0], FwReviewModel::STAGES);
        $pick = static fn (string $key, array $options): string =>
            is_string($_GET[$key] ?? null) && array_key_exists($_GET[$key], $options) ? $_GET[$key] : '';

        $q     = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
        $type  = $pick('type', FwReviewModel::TYPES);
        $stage = $pick('stage', $stageOptions);
        // A zone supervisor is kept to his / her own zone; an account without a zone sees nothing
        $ownZone = $reviewer['level'] === 1;
        $zone    = $ownZone ? ($reviewer['zone'] ?? '-') : $pick('zone', FwZoneData::withCentres());

        $queue = FwReviewModel::queue($reviewer);
        $rows  = FwReviewModel::search($q, $type, $zone, $stage !== '' ? [$stage] : ($reviewer['level'] > 0 ? ['L' . $reviewer['level']] : ['L1', 'L2']));
        if ($stage === '' && $reviewer['level'] > 0) {
            $rows = array_values(array_filter($rows, static fn (array $r): bool => in_array($r['reference_no'], $queue, true)));
        }
        $page = paginate(count($rows), currentPage(), FW_REVIEW_LIST_PER_PAGE);

        return [
            'reviewer'     => $reviewer,
            'queue'        => $queue,
            'rows'         => array_map(static fn (array $r): array => fwReviewListRow($r, $reviewer), array_slice($rows, $page['offset'], $page['per_page'])),
            'counts'       => FwReviewModel::stageCounts($zone),
            'page'         => $page,
            'typeOptions'  => FwReviewModel::TYPES,
            'stageOptions' => $stageOptions,
            'zoneOptions'  => $ownZone ? [] : FwZoneData::withCentres(),
            'tryOptions'   => isSuperadmin() ? fwReviewTryOptions() : [],
            'try'          => $reviewer['trying'] ? (string) $_SESSION['fw_review_try'] : '',
            'q'            => $q,
            'type'         => $type,
            'stage'        => $stage,
            'zone'         => $ownZone ? '' : $zone,
            'flash'        => pullFlash(),
        ];
    }
}
