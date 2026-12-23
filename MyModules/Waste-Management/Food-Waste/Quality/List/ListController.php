<?php
declare(strict_types=1);

/**
 * ListController: the logic of the "Ujian Kualiti" page (List.php), a tab of Pengkomposan.
 *
 * Shows every compost quality test, newest sample first, with search, filters and pages from the
 * URL (everything is done on the server). Quality tests are optional and do not go through the
 * supervisors. Who may see them: anyone who can see the "Sisa Makanan" menu.
 */

require_once dirname(__DIR__) . '/QualityForm.php';
require_once dirname(__DIR__, 2) . '/Record/DateFilter.php';

const FW_QUALITY_LIST_PER_PAGE = 10;

if (!function_exists('fwQualityListRow')) {
    /**
     * Turn one test into the text shown in the table.
     *
     * @return array<string,mixed>
     */
    function fwQualityListRow(array $row): array
    {
        [$outcome, $badge] = FW_QUALITY_OUTCOMES[$row['passed'] ? 'LULUS' : 'GAGAL'];
        $checks = FwQualityData::checks($row, (string) $row['sample_date']);
        $cell   = static fn (string $key): array => [
            $row[$key] === null ? '' : FwQualityData::number($row[$key]) . FwQualityData::RESULTS[$key][1],
            $checks[$key] === false,
        ];

        return [
            'ref_no'   => (string) $row['reference_no'],
            'date'     => fwDate('d M Y', (string) $row['sample_date']),
            'centre'   => FwReferenceData::centres()[$row['centre']] ?? '-',
            'lab'      => (string) $row['lab'],
            'moisture' => $cell('moisture_pct'),
            'organic'  => $cell('organic_pct'),
            'ph'       => $cell('ph'),
            'outcome'  => $outcome,
            'badge'    => $badge,
            'report'   => $row['report'] !== null,
            'can_edit' => fwCanEdit($row),
        ];
    }
}

if (!function_exists('handleFwQualityList')) {
    /**
     * Run the "Ujian Kualiti" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwQualityList(): array
    {
        fwRequireAccess();

        $centreOptions  = FwReferenceData::centres();
        $outcomeOptions = array_map(static fn (array $o): string => $o[0], FW_QUALITY_OUTCOMES);
        $pick = static fn (string $key, array $options): string =>
            is_string($_GET[$key] ?? null) && array_key_exists($_GET[$key], $options) ? $_GET[$key] : '';

        $q       = mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 100);
        $centre  = $pick('centre', $centreOptions);
        $outcome = $pick('outcome', $outcomeOptions);
        [$from, $to] = fwListDates();

        $all  = FwQualityData::rows();
        $find = mb_strtolower($q);
        $rows = array_values(array_filter($all, static fn (array $r): bool =>
            fwInDates((string) $r['sample_date'], $from, $to)
            && ($centre === '' || $r['centre'] === $centre)
            && ($outcome === '' || ($r['passed'] ? 'LULUS' : 'GAGAL') === $outcome)
            && ($find === '' || str_contains(mb_strtolower($r['reference_no'] . ' ' . $r['lab']), $find))));
        usort($rows, static fn (array $a, array $b): int => [$b['sample_date'], $b['reference_no']] <=> [$a['sample_date'], $a['reference_no']]);

        $page = paginate(count($rows), currentPage(), FW_QUALITY_LIST_PER_PAGE);
        $last = array_reduce($all, static fn (?array $c, array $r): array => $c === null || $r['sample_date'] > $c['sample_date'] ? $r : $c);

        return [
            'rows'           => array_map('fwQualityListRow', array_slice($rows, $page['offset'], $page['per_page'])),
            'stats'          => [
                'total'  => count($all),
                'passed' => count(array_filter($all, static fn (array $r): bool => (bool) $r['passed'])),
                'failed' => count(array_filter($all, static fn (array $r): bool => !$r['passed'])),
                'last'   => $last === null ? '' : fwDate('d M Y', (string) $last['sample_date']),
                'lastAt' => $last === null ? '' : (FwReferenceData::centres()[$last['centre']] ?? ''),
            ],
            'page'           => $page,
            'centreOptions'  => $centreOptions,
            'outcomeOptions' => $outcomeOptions,
            'q'              => $q,
            'from'           => $from,
            'to'             => $to,
            'centre'         => $centre,
            'outcome'        => $outcome,
            'flash'          => pullFlash(),
        ];
    }
}
