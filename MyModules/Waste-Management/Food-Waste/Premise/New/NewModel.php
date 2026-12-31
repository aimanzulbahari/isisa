<?php
declare(strict_types=1);

/**
 * FwPremiseNewModel: data for the "Daftar Premis" page (New.php).
 *
 * The *Options() methods read ref_fw_premise_type, ref_area_section, contractor_company and
 * facility (type COMPOST_CENTRE), active rows only; create() inserts into fw_premise and returns
 * the new reference number (Premise/PremiseData.php).
 */

require_once dirname(__DIR__, 2) . '/Record/Format.php';
require_once dirname(__DIR__) . '/PremiseData.php';

final class FwPremiseNewModel
{
    /** @return array<string,string> code => label */
    public static function typeOptions(array $keep = []): array
    {
        return FwPremiseData::typeOptions($keep);
    }

    /** @return array<string,string> */
    public static function sectionOptions(): array
    {
        return FwReferenceData::sections();
    }

    /** @return array<string,string> */
    public static function contractorOptions(): array
    {
        return FwReferenceData::contractors();
    }

    /** @return array<string,string> */
    public static function centreOptions(): array
    {
        return FwReferenceData::centres();
    }

    /** @return array<string,string> code => label */
    public static function statusOptions(): array
    {
        return array_map(static fn (array $s): string => $s[0], FwPremiseData::STATUSES);
    }

    /**
     * Is there already another premise with this name in this section? (case and spaces ignored)
     * $except = the premise being edited.
     */
    public static function nameExists(string $name, string $section, string $except = ''): bool
    {
        $key = static fn (string $s): string => mb_strtolower(preg_replace('/\s+/u', ' ', trim($s)) ?? '');

        foreach (FwPremiseData::rows() as $row) {
            if ($row['reference_no'] !== $except && $row['section'] === $section && $key((string) $row['name']) === $key($name)) {
                return true;
            }
        }

        return false;
    }

    public static function previewReferenceNo(): string
    {
        return FwPremiseData::nextReferenceNo();
    }

    /** Register a premise. Returns its reference number. */
    public static function create(array $data): string
    {
        return FwPremiseData::create($data);
    }
}
