<?php
declare(strict_types=1);

/**
 * FwPremiseSampleData: TEMPORARY stand-in for the database of the Premise pages.
 *
 * The fw_premise table and the shared tables (contractor_company, facility, ref_area_section)
 * are still a draft (D:\MySISA\db-sisa-makanan, needs team agreement). Until they exist,
 * the models read this sample data instead, so the pages can be built and tested now.
 *
 * Premises registered with the form, and changes to premises, are kept in the session only
 * ($_SESSION), so they disappear when the user logs out. Nothing is written to the database.
 *
 * WHEN THE TABLES ARE READY: rewrite the methods of ListModel.php, NewModel.php and
 * RecordModel.php as SQL queries (same method names and return shapes), then delete this file.
 *
 * Sample values come from the module mockup: the three named markets are real
 * (Pasar Seksyen 6, Pasar Seksyen 16, Pasar Bandar Baru Sungai Buloh); every other name,
 * contractor and number is made up.
 */

require_once dirname(__DIR__) . '/Record/Format.php';   // dates and percentages as text
require_once dirname(__DIR__) . '/Record/RecordSampleData.php';
require_once dirname(__DIR__) . '/Reference/ReferenceSampleData.php';   // lists an administrator can change

final class FwPremiseSampleData
{
    private const SESSION_KEY = 'fw_premise_sample';

    /**
     * Premise types (URS C1.3, future table ref_fw_premise_type). code => label
     * COUNCIL_STALL is not in the URS: the JKAKS monthly report counts council stalls with the
     * markets, not with the restaurants (see Report/ReportModel.php).
     */
    public const TYPES = [
        'MARKET'        => 'Pasar',
        'COUNCIL_STALL' => 'Gerai majlis',
        'FOOD_PREMISE'  => 'Premis makanan',
        'INSTITUTION'   => 'Institusi',
        'COMMUNITY'     => 'Komuniti',
        'SPECIAL_EVENT' => 'Acara khas',
        'OTHERS'        => 'Lain-lain',
    ];

    /** Labels of every premise type, as renamed on "Senarai Rujukan" (also switched-off ones, for old records). */
    public static function typeLabels(): array
    {
        return FwReferenceSampleData::labels('premise_type', self::TYPES);
    }

    /** Premise types offered in the form: the active ones, plus $keep (the type of a premise being edited). */
    public static function typeOptions(array $keep = []): array
    {
        return FwReferenceSampleData::active('premise_type', self::TYPES, $keep);
    }

    /** Premise status (URS C1.8, future ref_status codes). code => [label, badge colour] */
    public const STATUSES = [
        'APPLIED'    => ['Dimohon', 'warning'],
        'ACTIVE'     => ['Aktif', 'success'],
        'NOT_ACTIVE' => ['Tidak aktif', 'neutral'],
    ];

    /**
     * Shah Alam area sections (future table ref_area_section). code => name
     * Every section of the zones in the JKAKS monthly report (FwReportModel::ZONES), and Sungai
     * Buloh, which is in no zone. A section added here needs a zone there too.
     */
    public const SECTIONS = [
        'S02' => 'Seksyen 2', 'S03' => 'Seksyen 3', 'S04' => 'Seksyen 4', 'S06' => 'Seksyen 6',
        'S07' => 'Seksyen 7', 'S08' => 'Seksyen 8', 'S09' => 'Seksyen 9', 'S10' => 'Seksyen 10',
        'S11' => 'Seksyen 11', 'S13' => 'Seksyen 13', 'S15' => 'Seksyen 15', 'S16' => 'Seksyen 16',
        'S17' => 'Seksyen 17', 'S18' => 'Seksyen 18', 'S19' => 'Seksyen 19', 'S20' => 'Seksyen 20',
        'S22' => 'Seksyen 22', 'S23' => 'Seksyen 23', 'S24' => 'Seksyen 24', 'S25' => 'Seksyen 25',
        'S26' => 'Seksyen 26', 'S27' => 'Seksyen 27', 'S28' => 'Seksyen 28', 'S30' => 'Seksyen 30',
        'S31' => 'Seksyen 31', 'S32' => 'Seksyen 32', 'S33' => 'Seksyen 33', 'S34' => 'Seksyen 34',
        'S35' => 'Seksyen 35', 'S36' => 'Seksyen 36',
        'U1' => 'U1', 'U2' => 'U2', 'U3' => 'U3', 'U5' => 'U5', 'U6' => 'U6', 'U8' => 'U8', 'U9' => 'U9', 'U10' => 'U10',
        'U12' => 'U12', 'U13' => 'U13', 'U16' => 'U16', 'U17' => 'U17', 'U18' => 'U18', 'U19' => 'U19', 'U20' => 'U20',
        'SGB' => 'Sungai Buloh',
    ];

    /** Collection contractors (future table contractor_company). code => name */
    public const CONTRACTORS = [
        'KT01' => 'Kontraktor Kutipan A',
        'KT02' => 'Kontraktor Kutipan B',
        'KT03' => 'Kontraktor Kutipan C',
    ];

    /** Compost centres (future table facility, type COMPOST_CENTRE). code => name */
    public const CENTRES = [
        'PK01' => 'Pasar Seksyen 6',
        'PK02' => 'Pasar Seksyen 16',
        'PK03' => 'Pasar Bandar Baru Sungai Buloh',
        'PK04' => 'Pusat Kompos Zon A',
        'PK05' => 'Pusat Kompos Zon B',
        'PK06' => 'Pusat Kompos Zon C',
        'PK07' => 'Pusat Kompos Zon D',
        'PK08' => 'Pusat Kompos Zon E',
        'PK09' => 'Pusat Kompos Zon F',
    ];

    /**
     * Fixed sample premises. Same fields as the future fw_premise row, with codes
     * in place of IDs. avg_kg is only used to make the sample collections;
     * the pages show the real average (FwCollectionSampleData::averages()).
     */
    private const ROWS = [
        ['PRM-000001', 'Pasar Seksyen 6 · gerai sayur dan buah', 'MARKET', '', 'S06', 'KT01', 'PK01', 180, 'ACTIVE', null],
        ['PRM-000002', 'Pasar Seksyen 6 · gerai ikan dan ayam', 'MARKET', '', 'S06', 'KT01', 'PK01', 95, 'ACTIVE', null],
        ['PRM-000003', 'Pasar Seksyen 16', 'MARKET', '', 'S16', 'KT01', 'PK02', 150, 'ACTIVE', null],
        ['PRM-000004', 'Pasar Bandar Baru Sungai Buloh', 'MARKET', '', 'SGB', 'KT02', 'PK03', 160, 'ACTIVE', null],
        ['PRM-000005', 'Restoran Contoh 1', 'FOOD_PREMISE', '', 'S07', 'KT02', 'PK04', 28, 'ACTIVE', null],
        ['PRM-000006', 'Restoran Contoh 2', 'FOOD_PREMISE', '', 'S09', 'KT02', 'PK04', 22, 'ACTIVE', null],
        ['PRM-000007', 'Kafe Contoh 3', 'FOOD_PREMISE', '', 'S13', 'KT02', 'PK05', 15, 'ACTIVE', null],
        ['PRM-000008', 'Gerai Majlis A', 'COUNCIL_STALL', '', 'S02', 'KT03', 'PK04', 35, 'ACTIVE', null],
        ['PRM-000009', 'Gerai Majlis B', 'COUNCIL_STALL', '', 'S04', 'KT03', 'PK05', 32, 'ACTIVE', null],
        ['PRM-000010', 'Gerai Majlis C', 'COUNCIL_STALL', '', 'S11', 'KT03', 'PK06', 30, 'ACTIVE', null],
        ['PRM-000011', 'Gerai Majlis D', 'COUNCIL_STALL', '', 'S13', 'KT03', 'PK07', 26, 'ACTIVE', null],
        ['PRM-000012', 'Kantin Asrama Contoh', 'INSTITUTION', '', 'S07', 'KT03', 'PK08', 40, 'ACTIVE', null],
        ['PRM-000013', 'Gerai Majlis E', 'COUNCIL_STALL', '', 'S17', 'KT03', 'PK08', 24, 'ACTIVE', null],
        ['PRM-000014', 'Titik Kumpul Komuniti Seksyen 20', 'COMMUNITY', '', 'S20', 'KT03', 'PK09', 12, 'ACTIVE', null],
        ['PRM-000015', 'Gerai Majlis F', 'COUNCIL_STALL', '', 'S19', 'KT03', 'PK09', 27, 'ACTIVE', null],
        ['PRM-000016', 'Restoran Contoh 4', 'FOOD_PREMISE', '', 'U13', 'KT02', 'PK06', 18, 'ACTIVE', null],
        ['PRM-000017', 'Bazar Ramadan Contoh (Seksyen 13)', 'SPECIAL_EVENT', '', 'S13', 'KT02', 'PK05', 0, 'NOT_ACTIVE', null],
        ['PRM-000018', 'Kafe Contoh 5', 'FOOD_PREMISE', '', 'S09', 'KT02', 'PK04', 0, 'APPLIED', '2026-11-14'],
        ['PRM-000019', 'Dapur Pusat Contoh', 'OTHERS', 'Dapur pusat katering', 'S15', 'KT01', 'PK02', 0, 'APPLIED', '2026-11-15'],
    ];

    /**
     * The fixed sample premises as they were at the start. The sample collections are made from
     * these, so they do not change when a premise is edited.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function sampleOnly(): array
    {
        return array_map(static fn (array $r): array => [
            'reference_no' => $r[0], 'name' => $r[1], 'type' => $r[2], 'type_other' => $r[3],
            'section' => $r[4], 'contractor' => $r[5], 'centre' => $r[6], 'avg_kg' => (float) $r[7],
            'status' => $r[8], 'applied_date' => $r[9],
        ], self::ROWS);
    }

    /**
     * All premises: the fixed sample rows, then the ones registered in this session, with the
     * changes of this session applied.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function rows(): array
    {
        $added = $_SESSION[self::SESSION_KEY] ?? [];

        return array_map([FwRecordSampleData::class, 'apply'], array_merge(self::sampleOnly(), is_array($added) ? $added : []));
    }

    /** The reference number the next premise would get (format not final: PRM-000123). */
    public static function nextReferenceNo(): string
    {
        $max = 0;
        foreach (self::rows() as $row) {
            $max = max($max, (int) substr((string) $row['reference_no'], 4));
        }

        return sprintf('PRM-%06d', $max + 1);
    }

    /** Keep a new premise in the session. Returns its reference number. */
    public static function add(array $data): string
    {
        $refNo = self::nextReferenceNo();
        $_SESSION[self::SESSION_KEY][] = $data + [
            'reference_no' => $refNo,
            'avg_kg'       => 0.0,   // only for the sample collections
            'applied_date' => $data['status'] === 'APPLIED' ? date('Y-m-d') : null,
        ];

        return $refNo;
    }
}
