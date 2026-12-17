<?php
declare(strict_types=1);

/**
 * CwSampleData: sample data for the Sisa Binaan module (construction and demolition waste
 * received at the MRF in Pusat Ekonomi Kitaran Seksyen U1, run by McSynergy).
 *
 * EVERY FIGURE HERE IS MADE UP. Never put real figures in this file: the repository is public.
 * One record per month, January to October 2026, weights in tonnes. On purpose, to show the checks:
 * March and April differ by type and by source (and cancel out), August has more material leaving
 * than received, and only October has trips by type and source (older months leave them empty).
 *
 * January to September are treated as imported and locked. October is waiting for PPKP. Every
 * month after October up to last month has no report yet.
 *
 * From November 2026 a month's figures come from McSynergy's trip file (CwTripFile.php): the record
 * keeps the file's name and size in 'trip_file', and its trips are kept apart (trips(), saveTrips()).
 *
 * TEMPORARY: what users do is kept in the session ($_SESSION['cw_report']) on top of the seed.
 * WHEN THE TABLES ARE READY: one row per month in a table such as cw_monthly_report (month,
 * step, status, submitted_at, attachment, explanation, ...), with cw_report_figure (type or
 * source, tonnes, trips, original value), cw_report_material, cw_report_summary and cw_report_log.
 *
 * PPKP's summary for the committee (see CwSummary.php) is in 'summary'. September has a made-up one,
 * so the committee report has one to show.
 */

final class CwSampleData
{
    public const FACILITY = 'MRF Sisa Binaan, Pusat Ekonomi Kitaran Seksyen U1';
    public const OPERATOR = 'McSynergy';

    /** The report is due within this many days after the month ends: on or before the 7th (JKAKS, 17 Dec 2026). */
    public const DAYS_TO_SUBMIT = 7;

    /** Waste types (committee paper section J). */
    public const TYPES = [
        'PNP'      => 'Sisa P&P',
        'INDUSTRI' => 'Sisa industri',
        'KAYU'     => 'Sisa kayu',
    ];

    /** Waste sources (committee paper section K). */
    public const SOURCES = [
        'PANEL'  => 'Panel MBSA',
        'SA'     => 'Bukan panel, kawasan Shah Alam',
        'LUAR'   => 'Bukan panel, luar Shah Alam',
    ];

    /** What leaves the MRF, by material (still a proposal). code => [name, recovered?] */
    public const MATERIALS = [
        'BATU'    => ['Batu', true],
        'BESI'    => ['Besi', true],
        'PLASTIK' => ['Plastik', true],
        'KOTAK'   => ['Kotak', true],
        'KAYU'    => ['Kayu', true],
        'LUPUS'   => ['Sisa pelupusan', false],
    ];

    /** January to October 2026 totals as a committee paper might print them, made up, with mistakes in the second one (Rekonsiliasi compares them). */
    public const PRINTED = [
        'month'   => '2026-10',
        'types'   => ['name' => 'Jadual jenis sisa', 'trips' => 4438, 'tonnes' => 9408.00],
        'sources' => ['name' => 'Jadual sumber sisa', 'trips' => 4436, 'tonnes' => 9480.00],
    ];

    /** month => [total trips, types [code => [tonnes, trips|null]], sources [...]] */
    private const SEED = [
        '2026-01' => [410, ['PNP' => [520.00, null], 'INDUSTRI' => [310.00, null], 'KAYU' => [45.00, null]], ['PANEL' => [95.00, null], 'SA' => [280.00, null], 'LUAR' => [500.00, null]]],
        '2026-02' => [385, ['PNP' => [480.50, null], 'INDUSTRI' => [265.00, null], 'KAYU' => [52.50, null]], ['PANEL' => [88.00, null], 'SA' => [250.00, null], 'LUAR' => [460.00, null]]],
        '2026-03' => [432, ['PNP' => [560.00, null], 'INDUSTRI' => [298.40, null], 'KAYU' => [61.60, null]], ['PANEL' => [102.50, null], 'SA' => [300.00, null], 'LUAR' => [518.00, null]]],
        '2026-04' => [448, ['PNP' => [590.00, null], 'INDUSTRI' => [305.00, null], 'KAYU' => [55.00, null]], ['PANEL' => [99.50, null], 'SA' => [310.00, null], 'LUAR' => [540.00, null]]],
        '2026-05' => [401, ['PNP' => [505.00, null], 'INDUSTRI' => [290.00, null], 'KAYU' => [50.00, null]], ['PANEL' => [90.00, null], 'SA' => [275.00, null], 'LUAR' => [480.00, null]]],
        '2026-06' => [466, ['PNP' => [615.00, null], 'INDUSTRI' => [320.00, null], 'KAYU' => [65.00, null]], ['PANEL' => [110.00, null], 'SA' => [330.00, null], 'LUAR' => [560.00, null]]],
        '2026-07' => [479, ['PNP' => [640.00, null], 'INDUSTRI' => [312.00, null], 'KAYU' => [58.00, null]], ['PANEL' => [105.00, null], 'SA' => [335.00, null], 'LUAR' => [570.00, null]]],
        '2026-08' => [455, ['PNP' => [600.00, null], 'INDUSTRI' => [300.00, null], 'KAYU' => [70.00, null]], ['PANEL' => [112.00, null], 'SA' => [318.00, null], 'LUAR' => [540.00, null]]],
        '2026-09' => [490, ['PNP' => [655.00, null], 'INDUSTRI' => [325.00, null], 'KAYU' => [60.00, null]], ['PANEL' => [115.00, null], 'SA' => [345.00, null], 'LUAR' => [580.00, null]]],
        '2026-10' => [472, ['PNP' => [625.00, 295], 'INDUSTRI' => [315.00, 148], 'KAYU' => [60.00, 29]], ['PANEL' => [108.00, 52], 'SA' => [332.00, 157], 'LUAR' => [560.00, 263]]],
    ];

    /** Made-up breakdown of what left the MRF, 45 t more than was received that month. */
    private const MATERIAL_EXAMPLE = ['2026-08', ['BATU' => 780.00, 'BESI' => 18.00, 'PLASTIK' => 6.00, 'KOTAK' => 9.00, 'KAYU' => 62.00, 'LUPUS' => 140.00]];

    /** Made-up PPKP summary for September (figures from SEED). */
    private const SUMMARY_EXAMPLE = ['2026-09', [
        'text'    => 'Pada bulan September 2026, MRF menerima 1,040.00 tan sisa binaan daripada 490 trip, naik 7.2% berbanding Ogos 2026 (970.00 tan). Sisa P&P 655.00 tan (63%), sisa industri 325.00 tan (31%) dan sisa kayu 60.00 tan (6%). Lebih separuh berat (580.00 tan, 56%) datang dari luar Shah Alam. (Rumusan contoh, angka rekaan.)',
        'issues'  => 'Sisa dari luar Shah Alam kekal melebihi separuh berat diterima. (Contoh.)',
        'actions' => 'McSynergy diminta menyatakan kawasan asal bagi setiap trip mulai Oktober 2026. (Contoh.)',
        'by'      => 'PPKP', 'at' => '2026-10-09 15:20', 'edits' => 0,
    ]];

    private const FIRST_MONTH = '2026-01';
    private const KEY = 'cw_report';
    private const TRIPS_KEY = 'cw_trip';   // month => the trips of its uploaded trip file

    /** Every month from January 2026 to last month, oldest first. @return array<string,array<string,mixed>> */
    public static function all(): array
    {
        $saved = is_array($_SESSION[self::KEY] ?? null) ? $_SESSION[self::KEY] : [];
        $out   = [];
        $last  = date('Y-m', strtotime('first day of last month'));

        for ($ym = self::FIRST_MONTH; $ym <= $last; $ym = self::nextMonth($ym)) {
            $out[$ym] = is_array($saved[$ym] ?? null) ? $saved[$ym] : self::seed($ym);
        }

        return $out;
    }

    public static function find(string $ym): ?array
    {
        return self::all()[$ym] ?? null;
    }

    public static function save(array $record): void
    {
        $saved = is_array($_SESSION[self::KEY] ?? null) ? $_SESSION[self::KEY] : [];
        $record['version'] = bin2hex(random_bytes(4));
        $saved[$record['month']] = $record;
        $_SESSION[self::KEY] = $saved;
    }

    public static function reset(): void
    {
        unset($_SESSION[self::KEY], $_SESSION[self::TRIPS_KEY], $_SESSION['cw_reference']);   // cw_reference: Senarai Rujukan changes (CwReference)
    }

    /**
     * The trips of a month's uploaded trip file (see CwTrips.php), or [] when none was uploaded.
     * WHEN THE TABLES ARE READY: the rows of cw_trip for that month.
     *
     * @return list<array<string,mixed>>
     */
    public static function trips(string $ym): array
    {
        $saved = $_SESSION[self::TRIPS_KEY][$ym] ?? [];

        return is_array($saved) ? $saved : [];
    }

    /** Keep the trips of a month's trip file (replaces the earlier ones). */
    public static function saveTrips(string $ym, array $trips): void
    {
        $_SESSION[self::TRIPS_KEY][$ym] = array_values($trips);
    }

    public static function nextMonth(string $ym): string
    {
        return date('Y-m', strtotime($ym . '-01 +1 month'));
    }

    /** @return array<string,mixed> */
    private static function seed(string $ym): array
    {
        $blank = [
            'month' => $ym, 'step' => 0, 'draft' => false, 'returned' => false, 'note' => '', 'verified' => false, 'imported' => false, 'amended' => false,
            'trips' => null, 'types' => null, 'sources' => null, 'original' => null, 'materials' => null, 'materials_example' => false,
            'submitted_at' => null, 'attachment' => null, 'trip_file' => null, 'corrections' => [], 'explanation' => '', 'summary' => null, 'recon' => null, 'log' => [], 'version' => 'seed',
        ];
        if (!isset(self::SEED[$ym])) {
            return $blank;
        }

        [$trips, $types, $sources] = self::SEED[$ym];
        $old = $ym < '2026-10';
        $rec = array_replace($blank, [
            'trips' => $trips, 'types' => $types, 'sources' => $sources,
            'original' => ['trips' => $trips, 'types' => $types, 'sources' => $sources],
            'step' => $old ? 6 : 1, 'verified' => $old, 'imported' => $old,
        ]);

        if ($old) {
            $rec['log'] = [['what' => 'Rekod contoh diimport (angka rekaan)', 'who' => 'Sistem', 'at' => '']];
        } else {
            $rec['submitted_at'] = '2026-11-05 10:14';
            $rec['attachment']   = ['name' => 'Laporan MRF McSynergy Okt 2026.pdf', 'size' => 2_450_000];
            $rec['log'] = [['what' => 'Laporan dihantar', 'who' => self::OPERATOR, 'at' => '2026-11-05 10:14']];
        }
        if ($ym === self::SUMMARY_EXAMPLE[0]) {
            $rec['summary'] = self::SUMMARY_EXAMPLE[1];
        }
        if (self::MATERIAL_EXAMPLE[0] === $ym) {
            $rec['materials']         = self::MATERIAL_EXAMPLE[1];
            $rec['materials_example'] = true;
        }

        return $rec;
    }
}
