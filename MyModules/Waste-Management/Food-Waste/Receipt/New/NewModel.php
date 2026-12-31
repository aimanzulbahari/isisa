<?php
declare(strict_types=1);

/**
 * FwReceiptNewModel: data for the "Rekod Penerimaan" page (New.php).
 *
 * Reads and writes fw_receipt through Receipt/ReceiptData.php:
 *   - the *Options() methods read facility, contractor_company, fw_field_staff, ref_fw_reject_reason;
 *   - collectedTo() sums fw_collection by centre + date + contractor;
 *   - exists() / ticketUsedBy() look up fw_receipt;
 *   - create() inserts fw_receipt and fw_receipt_reject_reason in one transaction, sets
 *     fw_collection.fw_receipt_id on the matched collections, and returns the reference number.
 */

require_once dirname(__DIR__) . '/ReceiptData.php';

final class FwReceiptNewModel
{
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

    /** @return array<string,string> */
    public static function staffOptions(array $keep = []): array
    {
        return FwReceiptData::staffOptions($keep);
    }

    /** @return array<string,string> */
    public static function reasonOptions(array $keep = []): array
    {
        return FwReceiptData::reasonOptions($keep);
    }

    /** @return array{count:int,kg:float,rows:array<int,array<string,mixed>>} */
    public static function collectedTo(string $centre, string $date, string $contractor): array
    {
        return FwReceiptData::collectedTo($centre, $date, $contractor);
    }

    public static function exists(string $centre, string $date, string $contractor, string $except = ''): ?string
    {
        return FwReceiptData::exists($centre, $date, $contractor, $except);
    }

    public static function ticketUsedBy(string $centre, string $ticket, string $except = ''): ?string
    {
        return FwReceiptData::ticketUsedBy($centre, $ticket, $except);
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
        // Recent dates only (and the receipt being edited), so the page does not grow with the records; an
        // older date is still checked by the server when saved. Ticket numbers look back a year.
        $since       = fwFormHintSince((string) ($editing['date'] ?? ''));
        $ticketSince = date('Y-m-d', strtotime('-1 year'));
        foreach (FwReceiptData::rows() as $r) {
            if ($r['reference_no'] === ($editing['reference_no'] ?? '')) {
                continue;
            }
            if ($r['date'] >= $since) {
                $receipts[$r['date'] . '|' . $r['centre'] . '|' . $r['contractor']] = $r['reference_no'];
            }
            if ($r['ticket_no'] !== '' && $r['date'] >= min($since, $ticketSince)) {
                $tickets[$r['centre'] . '|' . mb_strtolower($r['ticket_no'])] = $r['reference_no'];
            }
        }

        if ($editing !== null) {
            unset($tickets[$editing['centre'] . '|' . mb_strtolower($editing['ticket_no'])]);
        }

        return [
            'since'       => $since,
            'sinceText'   => fwDate('d M Y', $since),
            'collections' => array_filter(FwReceiptData::collectionIndex(), static fn (string $key): bool => substr($key, 0, 10) >= $since, ARRAY_FILTER_USE_KEY),
            'receipts'    => $receipts,
            'tickets'     => $tickets,
            'waiting'     => array_map(static fn (array $w): array => [$w['date'], $w['centre'], $w['contractor']], FwReceiptData::waiting()),
            'contractors' => FwReferenceData::contractors(),
            'diffPct'     => FwReferenceData::periods('RECEIPT_DIFF_PCT'),
        ];
    }

    public static function previewReferenceNo(): string
    {
        return FwReceiptData::nextReferenceNo();
    }

    /** Record a receipt. Returns its reference number. */
    public static function create(array $data): string
    {
        return FwReceiptData::create($data);
    }
}
