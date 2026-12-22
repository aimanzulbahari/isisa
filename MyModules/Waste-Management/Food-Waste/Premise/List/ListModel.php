<?php
declare(strict_types=1);

/**
 * FwPremiseListModel: data for the "Senarai Premis" page (List.php).
 *
 * TEMPORARY: reads FwPremiseSampleData instead of the database (the fw_premise table is
 * still a draft). Keep the method names and return shapes when rewriting them as SQL:
 * the controller and the page will not need to change.
 *
 * Future tables: fw_premise, ref_fw_premise_type, ref_area_section, contractor_company,
 * facility, ref_status.
 */

require_once dirname(__DIR__) . '/PremiseSampleData.php';
require_once dirname(__DIR__, 2) . '/Collection/CollectionSampleData.php';   // the average weight

final class FwPremiseListModel
{
    /** @return array<string,string> code => label */
    public static function typeOptions(): array
    {
        return FwPremiseSampleData::typeLabels();
    }

    /** @return array<string,string> code => label */
    public static function statusOptions(): array
    {
        return array_map(static fn (array $s): string => $s[0], FwPremiseSampleData::STATUSES);
    }

    /** Premises that match the search and filters (SQL later: WHERE + LIKE). */
    private static function filtered(string $q, string $type, string $status): array
    {
        $q = mb_strtolower($q);

        return array_values(array_filter(
            FwPremiseSampleData::rows(),
            static fn (array $r): bool =>
                ($type === '' || $r['type'] === $type)
                && ($status === '' || $r['status'] === $status)
                && ($q === ''
                    || str_contains(mb_strtolower((string) $r['reference_no']), $q)
                    || str_contains(mb_strtolower((string) $r['name']), $q))
        ));
    }

    public static function count(string $q, string $type, string $status): int
    {
        return count(self::filtered($q, $type, $status));
    }

    /**
     * One page of premises, newest reference number first, with the names of the linked records.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function search(string $q, string $type, string $status, int $limit, int $offset): array
    {
        $rows = self::filtered($q, $type, $status);
        usort($rows, static fn (array $a, array $b): int => strcmp((string) $b['reference_no'], (string) $a['reference_no']));

        $average = FwCollectionSampleData::averages();

        return array_map(static fn (array $r): array => array_replace($r, ['avg_kg' => $average[$r['reference_no']] ?? 0.0]) + [
            'type_name'       => FwPremiseSampleData::typeLabels()[$r['type']] ?? '-',
            'section_name'    => FwPremiseSampleData::SECTIONS[$r['section']] ?? '-',
            'contractor_name' => FwPremiseSampleData::CONTRACTORS[$r['contractor']] ?? '-',
            'centre_name'     => FwPremiseSampleData::CENTRES[$r['centre']] ?? '-',
        ], array_slice($rows, $offset, $limit));
    }

    /**
     * Numbers for the statistic cards (all premises, not only the filtered ones).
     *
     * @return array{total:int,active:int,applied:int,not_active:int}
     */
    public static function stats(): array
    {
        $byStatus = array_count_values(array_column(FwPremiseSampleData::rows(), 'status'));

        return [
            'total'      => array_sum($byStatus),
            'active'     => $byStatus['ACTIVE'] ?? 0,
            'applied'    => $byStatus['APPLIED'] ?? 0,
            'not_active' => $byStatus['NOT_ACTIVE'] ?? 0,
        ];
    }
}
