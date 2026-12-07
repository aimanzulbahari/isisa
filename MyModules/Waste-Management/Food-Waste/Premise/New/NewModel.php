<?php
declare(strict_types=1);

/**
 * FwPremiseNewModel: data for the "Daftar Premis" page (New.php).
 *
 * TEMPORARY: reads and writes FwPremiseSampleData (session only) instead of the database.
 * When the fw_premise table exists, rewrite these methods as SQL with the same names:
 *   - the *Options() methods read ref_fw_premise_type, ref_area_section,
 *     contractor_company and facility (type COMPOST_CENTRE), active rows only;
 *   - create() inserts into fw_premise and returns the new reference number
 *     (made with ref_no_counters, like app/api/refNo/programactivityRefNo.php).
 */

require_once dirname(__DIR__) . '/PremiseSampleData.php';

final class FwPremiseNewModel
{
    /** @return array<string,string> code => label */
    public static function typeOptions(): array
    {
        return FwPremiseSampleData::TYPES;
    }

    /** @return array<string,string> */
    public static function sectionOptions(): array
    {
        return FwPremiseSampleData::SECTIONS;
    }

    /** @return array<string,string> */
    public static function contractorOptions(): array
    {
        return FwPremiseSampleData::CONTRACTORS;
    }

    /** @return array<string,string> */
    public static function centreOptions(): array
    {
        return FwPremiseSampleData::CENTRES;
    }

    /** @return array<string,string> code => label */
    public static function statusOptions(): array
    {
        return array_map(static fn (array $s): string => $s[0], FwPremiseSampleData::STATUSES);
    }

    /** Is there already a premise with this name in this section? (case and spaces ignored) */
    public static function nameExists(string $name, string $section): bool
    {
        $key = static fn (string $s): string => mb_strtolower(preg_replace('/\s+/u', ' ', trim($s)) ?? '');

        foreach (FwPremiseSampleData::rows() as $row) {
            if ($row['section'] === $section && $key((string) $row['name']) === $key($name)) {
                return true;
            }
        }

        return false;
    }

    public static function previewReferenceNo(): string
    {
        return FwPremiseSampleData::nextReferenceNo();
    }

    /**
     * Register a premise. Returns its reference number.
     *
     * @param array{name:string,type:string,type_other:string,section:string,contractor:string,centre:string,status:string} $data
     */
    public static function create(array $data): string
    {
        return FwPremiseSampleData::add($data);
    }
}
