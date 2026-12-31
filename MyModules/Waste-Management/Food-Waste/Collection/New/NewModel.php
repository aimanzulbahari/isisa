<?php
declare(strict_types=1);

/**
 * FwCollectionNewModel: data for the "Rekod Kutipan" page (New.php).
 *
 * Reads and writes fw_collection through Collection/CollectionData.php:
 *   - premiseOptions(): active rows of fw_premise (later: only the logged-in contractor's premises);
 *   - vehicleOptions(): active rows of vehicle;
 *   - weightBand() / sameDay(): from fw_collection;
 *   - create() / createAll(): insert into fw_collection with a reference number from ref_no_counters.
 */

require_once dirname(__DIR__) . '/CollectionData.php';

final class FwCollectionNewModel
{
    /**
     * Active premises, by name. ref no => details.
     * $alsoShow = the premise of the record being edited: shown even when it is no longer active.
     *
     * @return array<string,array{name:string,section:string,contractor:string,contractor_name:string,centre:string}>
     */
    public static function premiseOptions(string $alsoShow = ''): array
    {
        $out = [];
        foreach (FwPremiseData::rows() as $p) {
            if ($p['status'] !== 'ACTIVE' && $p['reference_no'] !== $alsoShow) {
                continue;
            }
            $out[$p['reference_no']] = [
                'name'            => (string) $p['name'],
                'section'         => FwReferenceData::sections()[$p['section']] ?? '-',
                'contractor'      => (string) $p['contractor'],
                'contractor_name' => FwReferenceData::contractors()[$p['contractor']] ?? '-',
                'centre'          => (string) $p['centre'],
            ];
        }
        uasort($out, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $out;
    }

    /**
     * The vehicles offered in the forms: the active ones, plus $keep (the vehicle of a record being edited).
     *
     * @param string[] $keep
     * @return array<string,array{contractor:string,type:string,capacity_kg:int}>
     */
    public static function vehicleOptions(array $keep = []): array
    {
        return array_filter(FwCollectionData::vehicles(), static fn (array $v, string $no): bool => $v['active'] || in_array($no, $keep, true), ARRAY_FILTER_USE_BOTH);
    }

    /** @return array<string,string> */
    public static function centreOptions(): array
    {
        return FwReferenceData::centres();
    }

    /** @return array<string,string> code => label */
    public static function methodOptions(): array
    {
        return FwCollectionData::METHODS;
    }

    /** @return array{median:float,high:float,low:float,count:int}|null */
    public static function weightBand(string $premise): ?array
    {
        return FwCollectionData::weightBand($premise);
    }

    /**
     * A collection already recorded for this premise on this date (possible duplicate, URS D4).
     *
     * @return array{reference_no:string,weight_kg:float}|null
     */
    public static function sameDay(string $premise, string $date): ?array
    {
        foreach (FwCollectionData::rows() as $r) {
            if ($r['premise'] === $premise && $r['date'] === $date) {
                return ['reference_no' => (string) $r['reference_no'], 'weight_kg' => (float) $r['weight_kg']];
            }
        }

        return null;
    }

    /**
     * What the page script needs for the live "Semakan berat" panel:
     * each premise's median and unusual band, and the dates that already have a collection.
     * $premises comes from premiseOptions(). $except = the collection being edited, so that it
     * is not reported as a duplicate of itself.
     *
     * @return array{premises:array<string,array<string,mixed>>,vehicles:array<string,array<string,mixed>>,sameDay:array<string,array<int,mixed>>}
     */
    public static function referenceData(array $premises, string $except = '', string $alsoDate = ''): array
    {
        foreach ($premises as $ref => $p) {
            $premises[$ref] = $p + ['band' => self::weightBand((string) $ref)];
        }
        // Only recent dates (and the record being edited) go into the page, so it does not grow with the
        // records. An older date is still checked by the server when saved (sameDay() in NewController.php).
        $since = fwFormHintSince($alsoDate);
        $sameDay = [];
        foreach (FwCollectionData::rows() as $r) {
            if ($r['reference_no'] !== $except && $r['date'] >= $since) {
                $sameDay[$r['premise'] . '|' . $r['date']] ??= [$r['reference_no'], (float) $r['weight_kg']];
            }
        }

        // Receipts already recorded: a new collection changes their difference. Not for an edit: its
        // page already says which receipt it is compared with.
        $receipts = [];
        foreach ($except === '' ? FwReceiptData::rows() : [] as $r) {
            if ($r['date'] < $since) {
                continue;
            }
            $receipts[$r['date'] . '|' . $r['centre'] . '|' . $r['contractor']] = [
                'no'        => (string) $r['reference_no'],
                'received'  => (float) $r['received_kg'],
                'collected' => (float) $r['collected_kg'],
                'verified'  => $r['status'] === 'VERIFIED',
            ];
        }

        return ['since' => $since, 'sinceText' => fwDate('d M Y', $since), 'premises' => $premises, 'vehicles' => self::vehicleOptions(), 'sameDay' => $sameDay,
            'receipts' => $receipts, 'diffPct' => FwReferenceData::periods('RECEIPT_DIFF_PCT'),
            'deadlineDays' => FwReferenceData::periods('COLLECTION_DEADLINE_DAYS')];
    }

    public static function previewReferenceNo(): string
    {
        return FwCollectionData::nextReferenceNo();
    }

    /** Record a collection. Returns its reference number. */
    public static function create(array $data): string
    {
        return FwCollectionData::create($data);
    }

    /**
     * Record several collections at once (Kemasukan Harian): all of them, or none.
     *
     * @return string[] their reference numbers
     */
    public static function createAll(array $rows): array
    {
        return FwCollectionData::createAll($rows);
    }
}
