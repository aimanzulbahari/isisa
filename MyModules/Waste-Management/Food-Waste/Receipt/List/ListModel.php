<?php
declare(strict_types=1);

/**
 * FwReceiptListModel: data for the "Senarai Penerimaan" page (List.php).
 *
 * Reads fw_receipt (with fw_receipt_reject_reason, fw_collection, facility,
 * contractor_company, fw_field_staff, ref_status) through Receipt/ReceiptData.php.
 */

require_once dirname(__DIR__) . '/ReceiptData.php';

final class FwReceiptListModel
{
    /** @return array<string,string> */
    public static function statusOptions(): array
    {
        return array_map(static fn (array $s): string => $s[0], FwCollectionData::STATUSES)
            + ['NOT_VERIFIED' => 'Belum Disahkan (semua)'];   // used by the links in the reports
    }

    /** @return array<string,string> */
    public static function centreOptions(): array
    {
        return FwReferenceData::centres();
    }

    /** @return array<string,string> */
    public static function contractorOptions(): array
    {
        return FwReferenceData::contractors();
    }

    /** Receipts that match the search and filters. $from / $to compare the date (Y-m-d or ''). */
    private static function filtered(string $q, string $centre, string $contractor, string $status, string $from, string $to): array
    {
        $q = mb_strtolower($q);

        return array_values(array_filter(
            FwReceiptData::rows(),
            static fn (array $r): bool =>
                fwInDates((string) $r['date'], $from, $to)
                && ($centre === '' || $r['centre'] === $centre)
                && ($contractor === '' || $r['contractor'] === $contractor)
                && ($status === '' || ($status === 'NOT_VERIFIED' ? $r['status'] !== 'VERIFIED' : $r['status'] === $status))
                && ($q === ''
                    || str_contains(mb_strtolower((string) $r['reference_no']), $q)
                    || str_contains(mb_strtolower((string) $r['ticket_no']), $q))
        ));
    }

    public static function count(string $q, string $centre, string $contractor, string $status, string $from, string $to): int
    {
        return count(self::filtered($q, $centre, $contractor, $status, $from, $to));
    }

    /**
     * One page of receipts, newest date first, with the names of the linked records.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function search(string $q, string $centre, string $contractor, string $status, string $from, string $to, int $limit, int $offset): array
    {
        $rows = self::filtered($q, $centre, $contractor, $status, $from, $to);
        usort($rows, static fn (array $a, array $b): int => [$b['date'], $b['reference_no']] <=> [$a['date'], $a['reference_no']]);

        $staff = FwReceiptData::staffLabels();

        return array_map(static fn (array $r): array => $r + [
            'centre_name'     => FwReferenceData::centres()[$r['centre']] ?? '-',
            'contractor_name' => FwReferenceData::contractors()[$r['contractor']] ?? '-',
            'staff_name'      => $staff[$r['staff']] ?? '-',
        ], array_slice($rows, $offset, $limit));
    }

    /**
     * Deliveries still waiting for a receipt, newest first, with names.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function waiting(int $limit): array
    {
        return array_map(static fn (array $w): array => $w + [
            'centre_name'     => FwReferenceData::centres()[$w['centre']] ?? '-',
            'contractor_name' => FwReferenceData::contractors()[$w['contractor']] ?? '-',
        ], array_slice(FwReceiptData::waiting(), 0, $limit));
    }

    /**
     * Numbers for the statistic cards (all receipts).
     *
     * @return array{received_kg:float,rejected_kg:float,waiting:int,under_review:int}
     */
    public static function stats(): array
    {
        $rows = FwReceiptData::rows();

        return [
            'received_kg'  => array_sum(array_column($rows, 'received_kg')),
            'rejected_kg'  => array_sum(array_column($rows, 'rejected_kg')),
            'waiting'      => count(FwReceiptData::waiting()),
            'under_review' => count(array_filter($rows, static fn (array $r): bool => $r['status'] === 'UNDER_REVIEW')),
        ];
    }
}
