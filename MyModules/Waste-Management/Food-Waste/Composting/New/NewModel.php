<?php
declare(strict_types=1);

/**
 * FwCompostingNewModel: data for the "Rekod Pengkomposan" page (New.php).
 *
 * Reads and writes through Composting/CompostingData.php: create() inserts fw_composting and its
 * fw_composting_receipt rows (with the net weight at that time, F17) in one transaction. A receipt
 * goes into one record only (unique key on fw_composting_receipt.fw_receipt_id).
 */

require_once dirname(__DIR__) . '/CompostingData.php';

final class FwCompostingNewModel
{
    /** @return array<string,string> */
    public static function centreOptions(): array
    {
        return FwReferenceData::centres();
    }

    /**
     * The machines offered in the forms, by centre: the active ones, plus $keep (the machine of a
     * record being edited).
     *
     * @param string[] $keep
     * @return array<string,array<int,string>> centre code => machine codes
     */
    public static function machineOptions(array $keep = []): array
    {
        $out = [];
        foreach (FwCompostingData::machines() as $code => $m) {
            if ($m['active'] || in_array($code, $keep, true)) {
                $out[$m['centre']][] = (string) $code;
            }
        }
        ksort($out);

        return $out;
    }

    /**
     * All receipts by reference number, with their net weight.
     * $editing = the composting record being edited: its own receipts keep the weight they had
     * when they were put into the machine.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function receipts(?array $editing = null): array
    {
        $kept = $editing['receipt_kg'] ?? [];
        $out  = [];
        foreach (FwReceiptData::rows() as $r) {
            $id = (string) $r['reference_no'];
            $out[$id] = $r + ['net_kg' => $kept[$id] ?? FwCompostingData::net($r)];
        }

        return $out;
    }

    /** @return array<string,string> receipt reference_no => composting reference_no */
    public static function usedReceipts(): array
    {
        return FwCompostingData::usedReceipts();
    }

    /**
     * Receipts that can be ticked in the form, with the contractor name: the ones not in a machine
     * yet. When editing: first the receipts of the record itself, then the waiting ones of its centre.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function waitingReceipts(?array $editing = null): array
    {
        $list = FwCompostingData::waitingReceipts();
        if ($editing !== null) {
            $all  = self::receipts($editing);
            $list = array_merge(
                array_map(static fn (string $id): array => $all[$id], $editing['receipts']),
                array_filter($list, static fn (array $r): bool => $r['centre'] === $editing['centre'])
            );
        }

        return array_map(static fn (array $r): array => $r + [
            'contractor_name' => FwReferenceData::contractors()[$r['contractor']] ?? '-',
        ], $list);
    }

    /**
     * What the page script needs: machines per centre, the receipts that can be ticked and the yield band.
     *
     * @return array<string,mixed>
     */
    public static function referenceData(?array $editing = null): array
    {
        $receipts = [];
        foreach (self::waitingReceipts($editing) as $r) {
            $receipts[$r['reference_no']] = ['centre' => $r['centre'], 'date' => $r['date'], 'net' => $r['net_kg']];
        }

        return [
            'machines' => self::machineOptions($editing === null ? [] : [(string) $editing['machine']]),
            'batches'  => FwCompostingData::machineBatches((string) ($editing['reference_no'] ?? '')),
            'receipts' => $receipts,
            'yieldMin' => FwReferenceData::periods('YIELD_MIN_PCT'),
            'yieldMax' => FwReferenceData::periods('YIELD_MAX_PCT'),
        ];
    }

    public static function previewReferenceNo(): string
    {
        return FwCompostingData::nextReferenceNo();
    }

    /** Record a composting batch. Returns its reference number. */
    public static function create(array $data): string
    {
        return FwCompostingData::create($data);
    }
}
