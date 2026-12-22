<?php
declare(strict_types=1);

/**
 * ReceiptDiff: what a new or corrected collection does to the receipts it is compared with.
 *
 * A receipt is compared with the collections of the same contractor, centre and date. Adding or
 * editing a collection can therefore change the difference of a receipt that is already recorded,
 * even one that is already "Disahkan". The person saving is told at once, and the change is kept
 * in the "Perjalanan Rekod" of the receipt.
 *
 * Used by Collection/New, Collection/Daily and Collection/Edit.
 */

require_once dirname(__DIR__) . '/Receipt/ReceiptSampleData.php';

if (!function_exists('fwCollectionReceipts')) {
    /**
     * The receipts these collections are compared with: same contractor, centre and date.
     *
     * @param  array<int,array<string,mixed>> $rows collections (date, centre, contractor)
     * @return array<string,array<string,mixed>> receipt reference_no => receipt
     */
    function fwCollectionReceipts(array $rows): array
    {
        $key  = static fn (array $r): string => $r['date'] . '|' . $r['centre'] . '|' . $r['contractor'];
        $keys = array_map($key, $rows);

        return array_column(array_filter(FwReceiptSampleData::rows(), static fn (array $r): bool => in_array($key($r), $keys, true)), null, 'reference_no');
    }
}

if (!function_exists('fwCollectionReceiptMessage')) {
    /**
     * What the change did to the difference of a receipt, or null when it stayed the same.
     *
     * @return array{0:string,1:string}|null [message type, text]
     */
    function fwCollectionReceiptMessage(array $before, array $after): ?array
    {
        $from = FwReceiptSampleData::diffText($before);
        $to   = FwReceiptSampleData::diffText($after);
        if ($from === $to) {
            return null;
        }
        $verified = $after['status'] === 'VERIFIED' ? ' Penerimaan itu sudah disahkan, jadi hanya Pentadbir boleh membetulkannya.' : '';
        if ($after['diff_pct'] === null) {
            return ['warning', "Penerimaan {$after['reference_no']} kini tiada kutipan untuk dibandingkan. Semak tarikh, pusat dan premis kutipan ini.{$verified}"];
        }
        $limit = FwReceiptSampleData::diffPct((string) $after['date']);
        $over  = FwReceiptSampleData::diffOver($after);

        return [$over ? 'warning' : 'info', sprintf('Beza penerimaan %s dengan kutipan kini %s (sebelum ini %s), %s had %d%%.%s',
            $after['reference_no'], $to, $from, $over ? 'melebihi' : 'dalam', $limit, $over ? ' Semak semula berat kutipan dan penerimaan.' . $verified : '')];
    }
}

if (!function_exists('fwCollectionReceiptChanges')) {
    /**
     * After collections were saved: tell the user which receipts changed, and keep it in their history.
     *
     * @param array<string,array<string,mixed>> $before fwCollectionReceipts($rows) from before saving
     * @param array<int,array<string,mixed>>    $rows   the saved collections (an edited one: old and new values)
     * @param string                            $why    what was saved, for example "Kutipan KUT-2026-00900 ditambah."
     */
    function fwCollectionReceiptChanges(array $before, array $rows, string $why): void
    {
        foreach (fwCollectionReceipts($rows) as $id => $receipt) {
            $message = fwCollectionReceiptMessage($before[$id], $receipt);
            if ($message === null) {
                continue;
            }
            setFlash($message[0], $message[1]);
            $from = FwReceiptSampleData::diffText($before[$id]);
            FwReviewSampleData::add((string) $id, [
                'action'    => 'MATCH',
                'from'      => $from,
                'changes'   => [['label' => 'Beza dengan kutipan', 'from' => $from, 'to' => FwReceiptSampleData::diffText($receipt)]],
                'note'      => $why,
                'at'        => date('Y-m-d H:i'),
                'user_id'   => (int) currentUserId(),
                'user_name' => userDisplayName(),
                'title'     => '',
            ]);
        }
    }
}
