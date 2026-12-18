<?php
declare(strict_types=1);

/**
 * FwRequestNewModel: data for the "Permohonan Kompos Baharu" page (New.php).
 *
 * Reads and writes through Request/RequestData.php; create() inserts the request with status
 * REQUEST_NEW and returns its reference number.
 */

require_once dirname(__DIR__) . '/RequestData.php';

final class FwRequestNewModel
{
    /** @return array<string,string> */
    public static function typeOptions(array $keep = []): array
    {
        return FwRequestData::typeOptions($keep);
    }

    /**
     * Names offered for "Nama Pemohon": everyone who asked before, so the same applicant is typed
     * the same way (their earlier requests are then shown on the Lihat page).
     *
     * @return array<int,string>
     */
    public static function applicantOptions(): array
    {
        $names = [];
        foreach (FwRequestData::rows() as $r) {
            if (!in_array($r['applicant'], $names, true)) {
                $names[] = (string) $r['applicant'];
            }
        }
        sort($names);

        return $names;
    }

    /** Stock of all centres together (kg), as a guide for the quantity asked. */
    public static function totalBalance(): float
    {
        return round(array_sum(array_column(FwStockData::balances(), 'balance')), 2);
    }

    /** Compost already promised to requests that are not handed over yet, all centres (kg). */
    public static function totalPromised(): float
    {
        return round(array_sum(FwRequestData::promised()), 2);
    }

    public static function previewReferenceNo(): string
    {
        return FwRequestData::nextReferenceNo();
    }

    /** Record a request. Returns its reference number. */
    public static function create(array $data): string
    {
        return FwRequestData::create($data);
    }
}
