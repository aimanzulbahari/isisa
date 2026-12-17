<?php
declare(strict_types=1);

/**
 * FwCollectionSampleData: TEMPORARY stand-in for the database of the Collection (Kutipan) pages.
 *
 * Until the fw_collection and vehicle tables exist (draft in D:\MySISA\db-sisa-makanan),
 * the models read these sample collections instead. They are made the same way as in the
 * module mockup: every active sample premise, working days 2 to 14 November 2026, weights
 * around the premise average. A fixed random seed makes them the same on every page load.
 *
 * Collections recorded with the form are kept in the session only ($_SESSION).
 *
 * WHEN THE TABLES ARE READY: rewrite ListModel.php and NewModel.php as SQL queries
 * (same method names and return shapes), then delete this file.
 */

require_once dirname(__DIR__) . '/Premise/PremiseSampleData.php';
require_once dirname(__DIR__) . '/Review/ReviewSampleData.php';

final class FwCollectionSampleData
{
    private const SESSION_KEY = 'fw_collection_sample';

    /** Review status (URS D1, future ref_status codes). code => [label, badge colour] */
    public const STATUSES = [
        'UNDER_REVIEW'     => ['Dalam Semakan', 'warning'],
        'NEEDS_CORRECTION' => ['Perlu Pembetulan', 'danger'],
        'VERIFIED'         => ['Disahkan', 'success'],
    ];

    /** How the weight was found (URS C2.7). */
    public const METHODS = ['WEIGHED' => 'Ditimbang', 'ESTIMATED' => 'Anggaran'];

    /** Contractor vehicles (future shared table vehicle). registration no => details. Made-up values. */
    public const VEHICLES = [
        'BPK 4821' => ['contractor' => 'KT01', 'type' => 'Lori tong', 'capacity_kg' => 3000],
        'BPK 7310' => ['contractor' => 'KT01', 'type' => 'Lori kecil', 'capacity_kg' => 1500],
        'WVC 2246' => ['contractor' => 'KT02', 'type' => 'Lori tong', 'capacity_kg' => 3000],
        'BNM 5108' => ['contractor' => 'KT03', 'type' => 'Van', 'capacity_kg' => 1000],
    ];

    /**
     * Every vehicle, with the changes made on "Senarai Rujukan" (VEHICLES are the starting list).
     *
     * @return array<string,array{contractor:string,type:string,capacity_kg:int,active:bool,added:bool}>
     */
    public static function vehicles(): array
    {
        return FwReferenceSampleData::records('vehicle', self::VEHICLES);
    }

    /** Days after the collection date to send the record; later is flagged (COLLECTION_DEADLINE_DAYS, D22). Set on "Senarai Rujukan". $date = date of the collection, '' = the limit now. */
    public static function deadlineDays(string $date = ''): int
    {
        return FwReferenceSampleData::setting('COLLECTION_DEADLINE_DAYS', $date);
    }
    public const UNUSUAL_MIN   = 3;   // UNUSUAL_MIN_COUNT (D4)
    public const UNUSUAL_MAD   = 6;   // UNUSUAL_MAD_FACTOR
    /** Unusual weight: above / below this multiple of the premise median (UNUSUAL_RATIO). Set on "Senarai Rujukan". $date = the day the weight was entered, '' = the limit now. */
    public static function unusualRatio(string $date = ''): int
    {
        return FwReferenceSampleData::setting('UNUSUAL_RATIO', $date);
    }

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $fixed = null;

    /** The fixed sample collections only (without the ones recorded in this session). */
    public static function sampleOnly(): array
    {
        return self::fixedRows();
    }

    /** The sample collections (made once per request). */
    private static function fixedRows(): array
    {
        if (self::$fixed !== null) {
            return self::$fixed;
        }
        mt_srand(20261116);
        $between = static fn (float $a, float $b): float => $a + mt_rand() / mt_getrandmax() * ($b - $a);
        $vehiclesOf = static fn (string $kt): array => array_keys(array_filter(self::VEHICLES, static fn (array $v): bool => $v['contractor'] === $kt));

        $rows = [];
        $seq  = 1201;
        for ($d = 2; $d <= 14; $d++) {
            if ($d === 8) {
                continue; // Sunday
            }
            $day = sprintf('2026-11-%02d', $d);
            foreach (FwPremiseSampleData::sampleOnly() as $p) {
                if ($p['status'] !== 'ACTIVE' || $p['avg_kg'] <= 0) {
                    continue;
                }
                if ($between(0, 1) < 0.07) {
                    continue; // missed collection
                }
                $weight = round($p['avg_kg'] * $between(0.75, 1.25), 2);
                $late   = $between(0, 1);
                $vehicles = $vehiclesOf((string) $p['contractor']);
                $status = match (true) {
                    $day <= '2026-11-09' => 'VERIFIED',
                    $day <= '2026-11-11' => $between(0, 1) < 0.75 ? 'VERIFIED' : 'UNDER_REVIEW',
                    default              => 'UNDER_REVIEW',
                };
                $rows[] = [
                    'reference_no' => sprintf('KUT-2026-%05d', $seq++),
                    'date'         => $day,
                    'premise'      => $p['reference_no'],
                    'contractor'   => $p['contractor'],
                    'vehicle'      => $vehicles[mt_rand(0, count($vehicles) - 1)],
                    'weight_kg'    => $weight,
                    'method'       => $p['type'] !== 'MARKET' && $between(0, 1) < 0.3 ? 'ESTIMATED' : 'WEIGHED',
                    'bins'         => max(1, (int) round($weight / 45)),
                    'centre'       => $p['centre'],
                    'note'         => '',
                    'submitted'    => date('Y-m-d', strtotime($day . ' +' . ($late < 0.6 ? 0 : ($late < 0.92 ? 1 : ($late < 0.97 ? 2 : 3))) . ' days')),
                    'status'       => $status,
                    'supported'    => $status === 'VERIFIED' || $day <= FwReviewSampleData::SUPPORTED_UNTIL,
                ];
            }
        }
        // One obvious typo, to show "Perlu Pembetulan" (average about 22 kg).
        // Added as its own record if that collection was "missed" above.
        $typo = [
            'weight_kg'   => 220.0,
            'status'      => 'NEEDS_CORRECTION',
            'supported'   => false,
            'return_note' => 'Disyaki salah taip: purata premis ini kira-kira 22 kg (22.0?)',
        ];
        $found = false;
        foreach ($rows as &$r) {
            if ($r['premise'] === 'PRM-000006' && $r['date'] === '2026-11-12') {
                $r     = $typo + $r;
                $found = true;
            }
        }
        unset($r);
        if (!$found) {
            $rows[] = $typo + [
                'reference_no' => sprintf('KUT-2026-%05d', $seq++), 'date' => '2026-11-12', 'premise' => 'PRM-000006',
                'contractor' => 'KT02', 'vehicle' => 'WVC 2246', 'method' => 'WEIGHED', 'bins' => 5,
                'centre' => 'PK04', 'note' => '', 'submitted' => '2026-11-12',
            ];
        }
        mt_srand();

        return self::$fixed = $rows;
    }

    /**
     * All collections: the sample ones, then the ones recorded in this session, with the
     * review actions and edits of this session applied. Each row also gets 'late_days'.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function rows(): array
    {
        $added = $_SESSION[self::SESSION_KEY] ?? [];
        $rows  = array_merge(self::fixedRows(), is_array($added) ? $added : []);

        return array_map(static function (array $r): array {
            $r = FwReviewSampleData::apply($r);

            return $r + ['late_days' => self::lateDays($r['date'], $r['submitted'])];
        }, $rows);
    }

    /** Days after the deadline that a record was sent (0 = on time). */
    public static function lateDays(string $date, string $submitted): int
    {
        $days = (int) ((strtotime($submitted) - strtotime($date)) / 86400);

        return max(0, $days - self::deadlineDays($date));
    }

    /**
     * Average weight of the verified collections of each premise (URS C1.7). SQL later: AVG() per premise.
     *
     * @return array<string,float> premise => kg
     */
    public static function averages(): array
    {
        $kg = [];
        foreach (self::rows() as $r) {
            if ($r['status'] === 'VERIFIED') {
                $kg[$r['premise']][] = (float) $r['weight_kg'];
            }
        }

        return array_map(static fn (array $w): float => array_sum($w) / count($w), $kg);
    }

    /**
     * Median weight of a premise's verified collections, and the band outside which a new
     * weight is unusual (URS D4), with the limit of the day it was entered ('' = now). Null when there are fewer than UNUSUAL_MIN verified ones.
     *
     * @return array{median:float,high:float,low:float,count:int}|null
     */
    public static function weightBand(string $premise, string $entered = ''): ?array
    {
        $w = array_column(array_filter(self::rows(), static fn (array $r): bool => $r['premise'] === $premise && $r['status'] === 'VERIFIED'), 'weight_kg');
        if (count($w) < self::UNUSUAL_MIN) {
            return null;
        }
        $median = static function (array $a): float {
            sort($a);
            $n = count($a);
            $m = intdiv($n, 2);

            return $n % 2 ? (float) $a[$m] : ($a[$m - 1] + $a[$m]) / 2;
        };
        $med = $median($w);
        $ratio = self::unusualRatio($entered);
        $mad = $median(array_map(static fn (float $x): float => abs($x - $med), $w));

        return [
            'median' => $med,
            'high'   => max($med + self::UNUSUAL_MAD * $mad, $med * $ratio),
            'low'    => $med / $ratio,
            'count'  => count($w),
        ];
    }

    /** The reference number the next collection would get (format not final). */
    public static function nextReferenceNo(): string
    {
        $max = 0;
        foreach (self::rows() as $row) {
            $max = max($max, (int) substr((string) $row['reference_no'], 9));
        }

        return sprintf('KUT-%s-%05d', date('Y'), $max + 1);
    }

    /** Keep a new collection in the session. Returns its reference number. */
    public static function add(array $data): string
    {
        $refNo = self::nextReferenceNo();
        $_SESSION[self::SESSION_KEY][] = $data + [
            'reference_no' => $refNo,
            'submitted'    => date('Y-m-d'),
            'status'       => 'UNDER_REVIEW',   // new records wait for the zone supervisor (D2)
        ];

        return $refNo;
    }
}
