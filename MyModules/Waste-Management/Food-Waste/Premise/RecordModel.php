<?php
declare(strict_types=1);

/**
 * FwPremiseRecordModel: data of one premise, for its Lihat and Sunting pages.
 *
 * The premise comes from fw_premise (Premise/PremiseData.php), its history from audits.
 * Its collections still come from the sample data (until phase 3).
 */

require_once dirname(__DIR__) . '/Record/Format.php';
require_once __DIR__ . '/PremiseData.php';
require_once dirname(__DIR__) . '/Record/RecordPages.php';

final class FwPremiseRecordModel
{
    /** One premise by its ID, or null. */
    public static function find(string $referenceNo): ?array
    {
        $row = FwPremiseData::find($referenceNo);

        return $row === null ? null : array_replace($row, ['avg_kg' => FwCollectionData::averages()[$referenceNo] ?? 0.0]);
    }

    /**
     * The collections of a premise, newest first.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function collections(string $referenceNo): array
    {
        $rows = array_values(array_filter(
            FwReviewModel::all(),
            static fn (array $r): bool => $r['type'] === 'COLLECTION' && $r['premise'] === $referenceNo
        ));
        usort($rows, static fn (array $a, array $b): int => [$b['date'], $b['reference_no']] <=> [$a['date'], $a['reference_no']]);

        return $rows;
    }
}

if (!function_exists('fwPremiseDetails')) {
    /**
     * The fields of a premise as text, in the order of its form.
     *
     * @return array<string,string> label => value
     */
    function fwPremiseDetails(array $r): array
    {
        return [
            'Nama Premis'        => (string) $r['name'],
            'Jenis Premis'       => (FwPremiseData::typeLabels()[$r['type']] ?? '-') . ($r['type_other'] !== '' ? ' (' . $r['type_other'] . ')' : ''),
            'Seksyen'            => FwReferenceData::sections()[$r['section']] ?? '-',
            'Kontraktor Kutipan' => FwReferenceData::contractors()[$r['contractor']] ?? '-',
            'Pusat Kompos'       => FwReferenceData::centres()[$r['centre']] ?? '-',
            'Status'             => FwPremiseData::STATUSES[$r['status']][0] ?? '-',
            'Tarikh Mohon'       => $r['applied_date'] ? fwReviewDateText((string) $r['applied_date']) : '-',
            'Purata Kutipan'     => $r['avg_kg'] > 0 ? number_format((float) $r['avg_kg'], 2) . ' kg' : '-',   // C1.7
        ];
    }
}
