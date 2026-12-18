<?php
declare(strict_types=1);

/**
 * CwTripSampleData: made-up trip files in McSynergy's real format, for the sample months, the
 * "contoh fail" download and the tests.
 *
 * EVERY ROW HERE IS MADE UP: vehicle numbers, weights, days and names. The repository is public,
 * so never copy real trips into this file. Only the shape follows McSynergy's November 2026 sheet:
 * one row per trip, the same columns and spellings, about 600 trips a month, no trips on most
 * Sundays, weights of 300 to 4,700 kg in 10 kg steps, most vehicles carrying for more than one
 * area, a few panel trips named in REMARKS, often with a short form of the name.
 *
 * A month always gives the same rows (the random numbers start from the month). On purpose, each
 * month also has the cases the upload checks must catch (CASES), so they can be tested.
 */

require_once __DIR__ . '/CwTrips.php';

final class CwTripSampleData
{
    /** The columns of McSynergy's sheet, in order. */
    public const COLUMNS = ['DATE', 'SISA', 'PLAT NO.', 'WEIGHT (KG)', 'DESTINATION', 'REMARKS'];

    /** Share of trips by area, as the file writes it (made up, close to the real mix). */
    private const AREA_SHARE = ['SHAH ALAM' => 40, 'SUBANG JAYA' => 22, 'DENY' => 15, 'PETALING JAYA' => 12, 'KUALA LUMPUR' => 11];

    /** Panel vehicles (made up): plate => [how REMARKS names the company, trips a month]. */
    private const PANEL_VEHICLES = [
        'BMS 2207'  => ['MBSA', 2],
        'VAS 4410'  => ['ANGSANA SISA', 3],
        'WBM 7713'  => ['BAYU MURNI ENT', 5],
        'JCL 3082'  => ['CEMPAKA LOGISTIK SDN BHD', 2],
        'VDW 5146'  => ['DELIMA WASTE', 6],
        'BFB 6625'  => ['FAJAR BERSIH', 8],
        'WGH 1190'  => ['GEMILANG HIJAU', 1],
    ];

    /** Cases planted in every month, for the checks to find. key => what it is */
    public const CASES = [
        'DUPLICATE'      => 'Kenderaan, tarikh dan berat yang sama lebih daripada sekali (4 kali)',
        'BUSY_VEHICLE'   => 'Satu kenderaan dengan 9 trip dalam sehari',
        'UNKNOWN_REMARK' => 'Nama dalam REMARKS bagi trip Shah Alam yang tiada dalam senarai panel',
        'OTHER_COUNCIL'  => 'Kontraktor majlis lain bagi trip luar Shah Alam (bukan panel MBSA)',
        'OLD_PANEL'      => 'Trip oleh kontraktor yang tidak lagi dalam panel',
    ];

    /** @var array<string,list<array<int,string|int>>> */
    private static array $cache = [];

    /**
     * The month's trip file as rows of cells (strings, as read from the sheet), in file order.
     *
     * @return list<array<int,string|int>>
     */
    public static function fileRows(string $ym): array
    {
        if (isset(self::$cache[$ym])) {
            return self::$cache[$ym];
        }
        mt_srand(crc32('cw-trips-' . $ym));

        $plates  = self::plates(110);
        $days    = (int) date('t', strtotime($ym . '-01'));
        $closed  = [];
        while (count($closed) < 2) {   // two weekdays without trips, as in the real month
            $d = mt_rand(3, $days - 2);
            if ((int) date('w', strtotime(sprintf('%s-%02d', $ym, $d))) !== 0) {
                $closed[$d] = true;
            }
        }

        $rows  = [];
        $homes = [];   // the area a vehicle usually carries for
        for ($d = 1; $d <= $days; $d++) {
            $date = sprintf('%s-%02d', $ym, $d);
            $dow  = (int) date('w', strtotime($date));
            if (isset($closed[$d]) || ($dow === 0 && mt_rand(1, 6) > 1)) {
                continue;   // closed, or a Sunday (most Sundays have no trips)
            }
            $n = $dow === 0 ? mt_rand(1, 3) : ($dow === 6 ? mt_rand(8, 22) : mt_rand(14, 42));
            for ($i = 0; $i < $n; $i++) {
                $plate = $plates[(int) floor(110 * (mt_rand() / mt_getrandmax()) ** 1.8)];   // a few vehicles carry much more
                $homes[$plate] ??= self::pick(self::AREA_SHARE);
                $area = mt_rand(1, 10) <= 8 ? $homes[$plate] : self::pick(self::AREA_SHARE);   // usually its own area, sometimes another
                $rows[] = [$date, self::type(), $plate, self::weight(), $area, ''];
            }
        }

        // Panel trips: Shah Alam, named in REMARKS
        $workDays = array_values(array_unique(array_map(static fn (array $r): string => (string) $r[0], $rows)));
        foreach (self::PANEL_VEHICLES as $plate => [$remark, $count]) {
            for ($i = 0; $i < $count; $i++) {
                $rows[] = [$workDays[mt_rand(0, count($workDays) - 1)], self::type(), $plate, self::weight(), 'SHAH ALAM', $remark];
            }
        }

        // The planted cases (CASES)
        $some = static fn (): array => $rows[mt_rand(0, count($rows) - 1)];
        $dup = $some();
        for ($i = 0; $i < 3; $i++) {
            $rows[] = $dup;   // DUPLICATE: the same row 4 times
        }
        $busyDay = $workDays[mt_rand(0, count($workDays) - 1)];
        for ($i = 0; $i < 9; $i++) {
            $rows[] = [$busyDay, 'SISA P&P', 'WKT 8031', self::weight(), 'SUBANG JAYA', ''];   // BUSY_VEHICLE
        }
        $rows[] = [$workDays[mt_rand(0, count($workDays) - 1)], 'SISA P&P', 'VNQ 6274', self::weight(), 'SHAH ALAM', 'SYARIKAT BUKAN PANEL CONTOH'];   // UNKNOWN_REMARK
        $rows[] = [$workDays[mt_rand(0, count($workDays) - 1)], 'SISA KAYU', 'BKJ 3390', self::weight(), 'PETALING JAYA', 'KONTRAKTOR MAJLIS JIRAN'];   // OTHER_COUNCIL
        $rows[] = [$workDays[mt_rand(0, count($workDays) - 1)], 'SISA P&P', 'JIS 4458', self::weight(), 'SHAH ALAM', 'INTAN SISA'];   // OLD_PANEL

        // File order: by date, as McSynergy's sheet; the date written d/m/Y
        usort($rows, static fn (array $a, array $b): int => strcmp((string) $a[0], (string) $b[0]));
        foreach ($rows as $i => $r) {
            $rows[$i][0] = date('d/m/Y', strtotime((string) $r[0]));
        }

        mt_srand();   // later random numbers must not be predictable

        return self::$cache[$ym] = $rows;
    }

    /**
     * The month's trips, read and prepared as an upload would (row 2 is the first trip: row 1 holds the column names).
     *
     * @return list<array<string,mixed>>
     */
    public static function trips(string $ym): array
    {
        $trips = [];
        foreach (self::fileRows($ym) as $i => $cells) {
            $read = cwTripFromRow($cells, $i + 2);
            if ($read['trip'] !== null) {
                $trips[] = $read['trip'];
            }
        }

        return cwTripPrepare($trips, $ym);
    }

    /** The month's file as CSV text (UTF-8, with the column names), for the "contoh fail" download. */
    public static function csv(string $ym): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, self::COLUMNS, ',', '"', '');
        foreach (self::fileRows($ym) as $row) {
            fputcsv($out, $row, ',', '"', '');
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    /** @return list<string> made-up vehicle numbers, in the usual Malaysian form */
    private static function plates(int $n): array
    {
        $letters = 'ABCDEFGHJKLMNPQRSTUVWXY';
        $out = [];
        while (count($out) < $n) {
            $prefix = ['B', 'W', 'V', 'J', 'P', 'N', 'T', 'A'][mt_rand(0, 7)] . $letters[mt_rand(0, 22)] . (mt_rand(0, 2) > 0 ? $letters[mt_rand(0, 22)] : '');
            $plate  = $prefix . ' ' . mt_rand(1, 9999) . (mt_rand(1, 10) === 1 ? ' ' . $letters[mt_rand(0, 22)] : '');
            $out[$plate] = $plate;
        }

        return array_values($out);
    }

    /** About 1 trip in 60 is wood. */
    private static function type(): string
    {
        return mt_rand(1, 60) === 1 ? 'SISA KAYU' : 'SISA P&P';
    }

    /** A weight around 1,800 kg, from 320 to 4,700 kg, in 10 kg steps; now and then a heavy load. */
    private static function weight(): int
    {
        if (mt_rand(1, 50) === 1) {
            return mt_rand(380, 470) * 10;
        }
        $u = max(1e-9, mt_rand() / mt_getrandmax());
        $v = mt_rand() / mt_getrandmax();
        $kg = 1800 + 620 * sqrt(-2 * log($u)) * cos(2 * M_PI * $v);

        return (int) (round(min(4700, max(320, $kg)) / 10) * 10);
    }

    /** A key picked by weight. @param array<string,int> $shares */
    private static function pick(array $shares): string
    {
        $r = mt_rand(1, array_sum($shares));
        foreach ($shares as $key => $share) {
            if (($r -= $share) <= 0) {
                return $key;
            }
        }

        return array_key_first($shares);
    }
}
