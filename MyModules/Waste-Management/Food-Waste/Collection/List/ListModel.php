<?php
declare(strict_types=1);

/**
 * FwCollectionListModel: data for the "Senarai Kutipan" page (List.php).
 *
 * Reads fw_collection (with fw_premise, contractor_company, vehicle, facility,
 * ref_area_section, ref_status) through Collection/CollectionData.php.
 */

require_once dirname(__DIR__) . '/CollectionData.php';

final class FwCollectionListModel
{
    /** @return array<string,string> code => label */
    public static function statusOptions(): array
    {
        return array_map(static fn (array $s): string => $s[0], FwCollectionData::STATUSES)
            + ['NOT_VERIFIED' => 'Belum Disahkan (semua)',   // used by the links in the reports
                'LATE' => 'Dihantar Lewat'];                // used by "Maklum Balas Tindakan"
    }

    /** @return array<string,string> code => name */
    public static function centreOptions(): array
    {
        return FwReferenceData::centres();
    }

    /**
     * Collections that match the search and filters, with the premise name added.
     * $from / $to are dates (Y-m-d) or ''.
     */
    private static function filtered(string $q, string $status, string $centre, string $from, string $to): array
    {
        $premises = array_column(FwPremiseData::rows(), null, 'reference_no');
        $q = mb_strtolower($q);

        $rows = [];
        foreach (FwCollectionData::rows() as $r) {
            $p = $premises[$r['premise']] ?? null;
            $r['premise_name']    = $p['name'] ?? '-';
            $r['premise_section'] = FwReferenceData::sections()[$p['section'] ?? ''] ?? '-';

            $inStatus = match ($status) {
                ''             => true,
                'NOT_VERIFIED' => $r['status'] !== 'VERIFIED',
                'LATE'         => $r['late_days'] > 0,
                default        => $r['status'] === $status,
            };
            $text = mb_strtolower(implode("\n", [$r['reference_no'], $r['premise_name'], FwReferenceData::contractors()[$r['contractor']] ?? '']));
            if (!$inStatus
                || ($centre !== '' && $r['centre'] !== $centre)
                || ($from !== '' && $r['date'] < $from)
                || ($to !== '' && $r['date'] > $to)
                || ($q !== '' && !str_contains($text, $q))) {
                continue;
            }
            $rows[] = $r;
        }

        return $rows;
    }

    public static function count(string $q, string $status, string $centre, string $from, string $to): int
    {
        return count(self::filtered($q, $status, $centre, $from, $to));
    }

    /**
     * One page of collections, newest date first, with the names of the linked records.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function search(string $q, string $status, string $centre, string $from, string $to, int $limit, int $offset): array
    {
        $rows = self::filtered($q, $status, $centre, $from, $to);
        usort($rows, static fn (array $a, array $b): int => [$b['date'], $b['reference_no']] <=> [$a['date'], $a['reference_no']]);

        return array_map(static fn (array $r): array => $r + [
            'contractor_name' => FwReferenceData::contractors()[$r['contractor']] ?? '-',
            'centre_name'     => FwReferenceData::centres()[$r['centre']] ?? '-',
        ], array_slice($rows, $offset, $limit));
    }

    /**
     * Numbers for the statistic cards (all collections).
     *
     * @return array{total:int,weight_kg:float,under_review:int,needs_correction:int}
     */
    public static function stats(): array
    {
        $rows     = FwCollectionData::rows();
        $byStatus = array_count_values(array_column($rows, 'status'));

        return [
            'total'            => count($rows),
            'weight_kg'        => array_sum(array_column($rows, 'weight_kg')),
            'under_review'     => $byStatus['UNDER_REVIEW'] ?? 0,
            'needs_correction' => $byStatus['NEEDS_CORRECTION'] ?? 0,
        ];
    }
}
