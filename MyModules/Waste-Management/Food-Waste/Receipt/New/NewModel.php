<?php
declare(strict_types=1);

/**
 * FwReceiptNewModel: data for the "Rekod Penerimaan" page (New.php).
 *
 * TEMPORARY: reads and writes FwReceiptSampleData (session only) instead of the database.
 * When fw_receipt exists, rewrite these methods as SQL with the same names:
 *   - the *Options() methods read facility, contractor_company, fw_field_staff, ref_fw_reject_reason;
 *   - collectedTo() sums fw_collection by centre + date + contractor;
 *   - exists() / ticketUsedBy() look up fw_receipt;
 *   - create() inserts fw_receipt and fw_receipt_reject_reason in one transaction, sets
 *     fw_collection.fw_receipt_id on the matched collections, and returns the reference number.
 */

require_once dirname(__DIR__) . '/ReceiptSampleData.php';

final class FwReceiptNewModel
{
    /** @return array<string,string> */
    public static function centreOptions(): array
    {
        return FwPremiseSampleData::CENTRES;
    }

    /** @return array<string,string> */
    public static function contractorOptions(): array
    {
        return FwPremiseSampleData::CONTRACTORS;
    }

    /** @return array<string,string> */
    public static function staffOptions(array $keep = []): array
    {
        return FwReceiptSampleData::staffOptions($keep);
    }

    /** @return array<string,string> */
    public static function reasonOptions(array $keep = []): array
    {
        return FwReceiptSampleData::reasonOptions($keep);
    }

    /** @return array{count:int,kg:float,rows:array<int,array<string,mixed>>} */
    public static function collectedTo(string $centre, string $date, string $contractor): array
    {
        return FwReceiptSampleData::collectedTo($centre, $date, $contractor);
    }

    public static function exists(string $centre, string $date, string $contractor, string $except = ''): ?string
    {
        return FwReceiptSampleData::exists($centre, $date, $contractor, $except);
    }

    public static function ticketUsedBy(string $centre, string $ticket, string $except = ''): ?string
    {
        return FwReceiptSampleData::ticketUsedBy($centre, $ticket, $except);
    }

    /**
     * What the page script needs for the live "Padanan dengan Kutipan" panel.
     * Keys are "date|centre|contractor"; ticket keys are "centre|ticket in lower case".
     * $editing = the receipt being edited (null for a new one): it and its ticket are left out,
     * as in fwReceiptCheck().
     *
     * @return array<string,mixed>
     */
    public static function referenceData(?array $editing = null): array
    {
        $receipts = [];
        $tickets  = [];
        foreach (FwReceiptSampleData::rows() as $r) {
            if ($r['reference_no'] === ($editing['reference_no'] ?? '')) {
                continue;
            }
            $receipts[$r['date'] . '|' . $r['centre'] . '|' . $r['contractor']] = $r['reference_no'];
            if ($r['ticket_no'] !== '') {
                $tickets[$r['centre'] . '|' . mb_strtolower($r['ticket_no'])] = $r['reference_no'];
            }
        }

        if ($editing !== null) {
            unset($tickets[$editing['centre'] . '|' . mb_strtolower($editing['ticket_no'])]);
        }

        return [
            'collections' => FwReceiptSampleData::collectionIndex(),
            'receipts'    => $receipts,
            'tickets'     => $tickets,
            'waiting'     => array_map(static fn (array $w): array => [$w['date'], $w['centre'], $w['contractor']], FwReceiptSampleData::waiting()),
            'contractors' => FwPremiseSampleData::CONTRACTORS,
            'diffPct'     => FwReferenceSampleData::periods('RECEIPT_DIFF_PCT'),
        ];
    }

    public static function previewReferenceNo(): string
    {
        return FwReceiptSampleData::nextReferenceNo();
    }

    /** Record a receipt. Returns its reference number. */
    public static function create(array $data): string
    {
        return FwReceiptSampleData::add($data);
    }
}
