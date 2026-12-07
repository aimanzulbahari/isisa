<?php
declare(strict_types=1);

/**
 * FwCompostingNewModel: data for the "Rekod Pengkomposan" page (New.php).
 *
 * TEMPORARY: reads and writes FwCompostingSampleData (session only) instead of the database.
 * When fw_composting exists, rewrite these methods as SQL with the same names:
 *   - centreOptions() / machineOptions() read facility and fw_compost_machine (ACTIVE only);
 *   - receipts() reads fw_receipt with its net weight (received - rejected);
 *   - usedReceipts() reads fw_composting_receipt (one receipt goes into one record only);
 *   - create() inserts fw_composting and its fw_composting_receipt rows (with the net weight
 *     at that time, F17) in one transaction, and returns the reference number.
 */

require_once dirname(__DIR__) . '/CompostingSampleData.php';

final class FwCompostingNewModel
{
    /** @return array<string,string> */
    public static function centreOptions(): array
    {
        return FwPremiseSampleData::CENTRES;
    }

    /** @return array<string,array<int,string>> centre code => machine codes */
    public static function machineOptions(): array
    {
        return FwCompostingSampleData::MACHINES;
    }

    /**
     * All receipts by reference number, with their net weight.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function receipts(): array
    {
        $out = [];
        foreach (FwReceiptSampleData::rows() as $r) {
            $out[(string) $r['reference_no']] = $r + ['net_kg' => FwCompostingSampleData::net($r)];
        }

        return $out;
    }

    /** @return array<string,string> receipt reference_no => composting reference_no */
    public static function usedReceipts(): array
    {
        return FwCompostingSampleData::usedReceipts();
    }

    /**
     * Receipts not in a machine yet, with the contractor name, for the checkbox list.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function waitingReceipts(): array
    {
        return array_map(static fn (array $r): array => $r + [
            'contractor_name' => FwPremiseSampleData::CONTRACTORS[$r['contractor']] ?? '-',
        ], FwCompostingSampleData::waitingReceipts());
    }

    /**
     * What the page script needs: machines per centre, the waiting receipts and the yield band.
     *
     * @return array<string,mixed>
     */
    public static function referenceData(): array
    {
        $receipts = [];
        foreach (FwCompostingSampleData::waitingReceipts() as $r) {
            $receipts[$r['reference_no']] = ['centre' => $r['centre'], 'date' => $r['date'], 'net' => $r['net_kg']];
        }

        return [
            'machines' => FwCompostingSampleData::MACHINES,
            'receipts' => $receipts,
            'yieldMin' => FwCompostingSampleData::YIELD_MIN,
            'yieldMax' => FwCompostingSampleData::YIELD_MAX,
        ];
    }

    public static function previewReferenceNo(): string
    {
        return FwCompostingSampleData::nextReferenceNo();
    }

    /** Record a composting batch. Returns its reference number. */
    public static function create(array $data): string
    {
        return FwCompostingSampleData::add($data);
    }
}
