<?php
declare(strict_types=1);

/**
 * FwRequestRecordModel: data of one compost request, for its Lihat and Sunting pages.
 *
 * Reads fw_compost_request and fw_stock_movement (Request/RequestData.php); the history is in the
 * audits table. Marking a request Selesai inserts its fw_stock_movement and updates the request in
 * ONE transaction, checking the centre's balance again inside it.
 */

require_once __DIR__ . '/RequestData.php';
require_once dirname(__DIR__) . '/Record/RecordPages.php';
require_once dirname(__DIR__) . '/Review/ReviewDetails.php';   // fwReviewDateText()

final class FwRequestRecordModel
{
    /** One request by its ID, or null. */
    public static function find(string $referenceNo): ?array
    {
        return array_column(FwRequestData::rows(), null, 'reference_no')[$referenceNo] ?? null;
    }

    /** Other requests by the same applicant (same name, any case), newest first. */
    public static function sameApplicant(array $row): array
    {
        $name = mb_strtolower((string) $row['applicant']);
        $rows = array_filter(
            FwRequestData::rows(),
            static fn (array $r): bool => $r['reference_no'] !== $row['reference_no'] && mb_strtolower((string) $r['applicant']) === $name
        );
        usort($rows, static fn (array $a, array $b): int => [$b['date'], $b['reference_no']] <=> [$a['date'], $a['reference_no']]);

        return $rows;
    }

    /** Stock of each centre now (SQL later: as FwStockNewModel::balances()). */
    public static function balances(): array
    {
        return FwStockData::balances();
    }

    /** The same, day by day (FwStockData::daily()). */
    public static function daily(): array
    {
        return FwStockData::daily();
    }

    /** Compost each centre has promised to other requests (kg). */
    public static function promisedToOthers(array $row): array
    {
        return FwRequestData::promised((string) $row['reference_no']);
    }

    /** Record the free distribution made from this request. Returns the stock movement's ID. */
    public static function createDistribution(array $movement): string
    {
        return FwStockData::create($movement);
    }
}

if (!function_exists('fwRequestDetails')) {
    /**
     * The fields of a compost request as text, in the order of its form.
     *
     * @return array<string,string> label => value
     */
    function fwRequestDetails(array $r): array
    {
        $text = static fn (string $s): string => $s !== '' ? $s : '-';

        return [
            'Nama Pemohon'      => (string) $r['applicant'],
            'Jenis Pemohon'     => FwRequestData::typeText($r),
            'Kuantiti Dimohon'  => number_format((float) $r['quantity_kg'], 2) . ' kg',
            'Tarikh Mohon'      => fwReviewDateText((string) $r['date']),
            'Tarikh Diperlukan' => fwReviewDateText((string) $r['needed_date']),
            'Memo / Surat'      => $text((string) $r['memo']),
            'Catatan'           => $text((string) $r['note']),
            'Status'            => FwRequestData::STATUSES[$r['status']][0] ?? '-',
            'Pusat Pembekal'    => $r['centre'] === '' ? '-' : (FwReferenceData::centres()[$r['centre']] ?? '-'),
            'Berat Diagih'      => $r['delivered_kg'] === null ? '-' : number_format((float) $r['delivered_kg'], 2) . ' kg',
            'Tarikh Diagih'     => $r['delivered_date'] === '' ? '-' : fwReviewDateText((string) $r['delivered_date']),
        ];
    }
}
