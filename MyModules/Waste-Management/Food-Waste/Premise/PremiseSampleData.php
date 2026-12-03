<?php
declare(strict_types=1);

/**
 * FwPremiseSampleData: TEMPORARY stand-in for the database of the Premise pages.
 *
 * The fw_premise table and the shared tables (contractor_company, facility, ref_area_section)
 * are still a draft (D:\MySISA\db-sisa-makanan, needs team agreement). Until they exist,
 * the models read this sample data instead, so the pages can be built and tested now.
 *
 * Premises registered with the form are kept in the session only ($_SESSION), so they
 * disappear when the user logs out. Nothing is written to the database.
 *
 * WHEN THE TABLES ARE READY: rewrite the methods of ListModel.php and NewModel.php as SQL
 * queries (same method names and return shapes), then delete this file.
 *
 * Sample values come from the module mockup: the three named markets are real
 * (Pasar Seksyen 6, Pasar Seksyen 16, Pasar Bandar Baru Sungai Buloh); every other name,
 * contractor and number is made up.
 */
final class FwPremiseSampleData
{
    private const SESSION_KEY = 'fw_premise_sample';

    /** Premise types (URS C1.3, future table ref_fw_premise_type). code => label */
    public const TYPES = [
        'MARKET'        => 'Pasar',
        'FOOD_PREMISE'  => 'Premis makanan',
        'INSTITUTION'   => 'Institusi',
        'COMMUNITY'     => 'Komuniti',
        'SPECIAL_EVENT' => 'Acara khas',
        'OTHERS'        => 'Lain-lain',
    ];

    /** Premise status (URS C1.8, future ref_status codes). code => [label, badge colour] */
    public const STATUSES = [
        'APPLIED'    => ['Dimohon', 'warning'],
        'ACTIVE'     => ['Aktif', 'success'],
        'NOT_ACTIVE' => ['Tidak aktif', 'neutral'],
    ];

    /** Shah Alam area sections (future table ref_area_section). code => name */
    public const SECTIONS = [
        'S02' => 'Seksyen 2', 'S04' => 'Seksyen 4', 'S06' => 'Seksyen 6', 'S07' => 'Seksyen 7',
        'S09' => 'Seksyen 9', 'S11' => 'Seksyen 11', 'S13' => 'Seksyen 13', 'S15' => 'Seksyen 15',
        'S16' => 'Seksyen 16', 'S17' => 'Seksyen 17', 'S19' => 'Seksyen 19', 'S20' => 'Seksyen 20',
        'SGB' => 'Sungai Buloh', 'U13' => 'U13',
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
     * in place of IDs. avg_kg stands in for the average of verified collections (C1.7).
     */
    private const ROWS = [
        ['PRM-000001', 'Pasar Seksyen 6 · gerai sayur dan buah', 'MARKET', '', 'S06', 'KT01', 'PK01', 180, 'ACTIVE', null],
        ['PRM-000002', 'Pasar Seksyen 6 · gerai ikan dan ayam', 'MARKET', '', 'S06', 'KT01', 'PK01', 95, 'ACTIVE', null],
        ['PRM-000003', 'Pasar Seksyen 16', 'MARKET', '', 'S16', 'KT01', 'PK02', 150, 'ACTIVE', null],
        ['PRM-000004', 'Pasar Bandar Baru Sungai Buloh', 'MARKET', '', 'SGB', 'KT02', 'PK03', 160, 'ACTIVE', null],
        ['PRM-000005', 'Restoran Contoh 1', 'FOOD_PREMISE', '', 'S07', 'KT02', 'PK04', 28, 'ACTIVE', null],
        ['PRM-000006', 'Restoran Contoh 2', 'FOOD_PREMISE', '', 'S09', 'KT02', 'PK04', 22, 'ACTIVE', null],
        ['PRM-000007', 'Kafe Contoh 3', 'FOOD_PREMISE', '', 'S13', 'KT02', 'PK05', 15, 'ACTIVE', null],
        ['PRM-000008', 'Gerai Majlis A', 'FOOD_PREMISE', '', 'S02', 'KT03', 'PK04', 35, 'ACTIVE', null],
        ['PRM-000009', 'Gerai Majlis B', 'FOOD_PREMISE', '', 'S04', 'KT03', 'PK05', 32, 'ACTIVE', null],
        ['PRM-000010', 'Gerai Majlis C', 'FOOD_PREMISE', '', 'S11', 'KT03', 'PK06', 30, 'ACTIVE', null],
        ['PRM-000011', 'Gerai Majlis D', 'FOOD_PREMISE', '', 'S13', 'KT03', 'PK07', 26, 'ACTIVE', null],
        ['PRM-000012', 'Kantin Asrama Contoh', 'INSTITUTION', '', 'S07', 'KT03', 'PK08', 40, 'ACTIVE', null],
        ['PRM-000013', 'Gerai Majlis E', 'FOOD_PREMISE', '', 'S17', 'KT03', 'PK08', 24, 'ACTIVE', null],
        ['PRM-000014', 'Titik Kumpul Komuniti Seksyen 20', 'COMMUNITY', '', 'S20', 'KT03', 'PK09', 12, 'ACTIVE', null],
        ['PRM-000015', 'Gerai Majlis F', 'FOOD_PREMISE', '', 'S19', 'KT03', 'PK09', 27, 'ACTIVE', null],
        ['PRM-000016', 'Restoran Contoh 4', 'FOOD_PREMISE', '', 'U13', 'KT02', 'PK06', 18, 'ACTIVE', null],
        ['PRM-000017', 'Bazar Ramadan Contoh (Seksyen 13)', 'SPECIAL_EVENT', '', 'S13', 'KT02', 'PK05', 0, 'NOT_ACTIVE', null],
        ['PRM-000018', 'Kafe Contoh 5', 'FOOD_PREMISE', '', 'S09', 'KT02', 'PK04', 0, 'APPLIED', '2026-11-14'],
        ['PRM-000019', 'Dapur Pusat Contoh', 'OTHERS', 'Dapur pusat katering', 'S15', 'KT01', 'PK02', 0, 'APPLIED', '2026-11-15'],
    ];

    /**
     * All premises: the fixed sample rows, then the ones registered in this session.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function rows(): array
    {
        $rows = [];
        foreach (self::ROWS as $r) {
            $rows[] = [
                'reference_no' => $r[0], 'name' => $r[1], 'type' => $r[2], 'type_other' => $r[3],
                'section' => $r[4], 'contractor' => $r[5], 'centre' => $r[6], 'avg_kg' => (float) $r[7],
                'status' => $r[8], 'applied_date' => $r[9],
            ];
        }
        $added = $_SESSION[self::SESSION_KEY] ?? [];

        return array_merge($rows, is_array($added) ? $added : []);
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

    /**
     * Keep a new premise in the session. Returns its reference number.
     *
     * @param array{name:string,type:string,type_other:string,section:string,contractor:string,centre:string,status:string} $data
     */
    public static function add(array $data): string
    {
        $refNo = self::nextReferenceNo();
        $_SESSION[self::SESSION_KEY][] = $data + [
            'reference_no' => $refNo,
            'avg_kg'       => 0.0,   // no verified collections yet
            'applied_date' => $data['status'] === 'APPLIED' ? date('Y-m-d') : null,
        ];

        return $refNo;
    }
}
