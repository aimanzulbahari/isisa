<?php
declare(strict_types=1);

/**
 * FwReceiptSampleData: TEMPORARY stand-in for the database of the Receipt (Penerimaan) pages.
 *
 * Until fw_receipt and its child tables exist (draft in D:\MySISA\db-sisa-makanan), the models
 * read these sample receipts. They are made as in the module mockup: one receipt for each
 * contractor that delivered to a centre on a day, weighed a little differently from the
 * collections. Three cases are built in on purpose: Pasar Bandar Baru Sungai Buloh on 10 Nov
 * received 12% less with no explanation; a weighbridge ticket used twice at Zon A; and Zon A on
 * 12 Nov does not match until the collection typed as 220 kg is corrected to 22 kg.
 * Pusat Kompos Zon B has not recorded its receipts for 14 Nov yet ("Belum diterima").
 *
 * Receipts recorded with the form are kept in the session only ($_SESSION).
 *
 * WHEN THE TABLES ARE READY: rewrite ListModel.php and NewModel.php as SQL queries
 * (same method names and return shapes), then delete this file.
 */

require_once dirname(__DIR__) . '/Collection/CollectionSampleData.php';

final class FwReceiptSampleData
{
    private const SESSION_KEY = 'fw_receipt_sample';

    /** Above this difference with the collections, an explanation is required (C3.8, RECEIPT_DIFF_PCT). Set on "Senarai Rujukan". $date = date received, '' = the limit now. */
    public static function diffPct(string $date = ''): int
    {
        return FwReferenceSampleData::setting('RECEIPT_DIFF_PCT', $date);
    }

    /** The difference with the collections as text, for example "-12.0%". */
    public static function diffText(array $receipt): string
    {
        return $receipt['diff_pct'] === null ? 'tiada kutipan' : fwPct((float) $receipt['diff_pct']);
    }

    /** Is the difference above the limit? Also true when there are no collections to compare with. */
    public static function diffOver(array $receipt): bool
    {
        return $receipt['diff_pct'] === null || abs((float) $receipt['diff_pct']) > self::diffPct((string) $receipt['date']);
    }

    /** Labels of every reject reason (also switched-off ones, for old records). */
    public static function reasonLabels(): array
    {
        return FwReferenceSampleData::labels('reject_reason', self::REJECT_REASONS);
    }

    /** Reject reasons offered in the form: the active ones, plus $keep (those of a receipt being edited). */
    public static function reasonOptions(array $keep = []): array
    {
        return FwReferenceSampleData::active('reject_reason', self::REJECT_REASONS, $keep);
    }

    /** Names of every field staff member (also switched-off ones, for old records). */
    public static function staffLabels(): array
    {
        return FwReferenceSampleData::labels('centre_staff', self::STAFF);
    }

    /** Field staff offered in the form: the active ones, plus $keep (the one of a receipt being edited). */
    public static function staffOptions(array $keep = []): array
    {
        return FwReferenceSampleData::active('centre_staff', self::STAFF, $keep);
    }

    /** Reject reasons (C3.7, future table ref_fw_reject_reason). code => label */
    public const REJECT_REASONS = [
        'PLASTIC'       => 'Plastik',
        'METAL'         => 'Logam',
        'GLASS'         => 'Kaca',
        'LARGE_BONE'    => 'Tulang besar',
        'OVER_48_HOURS' => 'Sisa melebihi 48 jam',
        'OTHERS'        => 'Lain-lain',
    ];

    /** Field staff at the centres (C3.9, future table fw_field_staff). Real names come from JKAKS (F2) and are added on "Senarai Rujukan". */
    public const STAFF = [
        'FS01' => 'Petugas Pusat 1',
        'FS02' => 'Petugas Pusat 2',
        'FS03' => 'Petugas Pusat 3',
        'FS04' => 'Petugas Pusat 4',
        'FS05' => 'Petugas Pusat 5',
    ];

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $fixed = null;

    /** The fixed sample receipts only (without the ones recorded in this session). */
    public static function sampleOnly(): array
    {
        return self::fixedRows();
    }

    private static function fixedRows(): array
    {
        if (self::$fixed !== null) {
            return self::$fixed;
        }
        $collections = FwCollectionSampleData::sampleOnly();   // before seeding: it uses its own seed

        // Group the collections by centre + date + contractor
        $groups = [];
        foreach ($collections as $c) {
            $key = $c['date'] . '|' . $c['centre'] . '|' . $c['contractor'];
            // The collection typed as 220 kg was really 22 kg, and the centre weighed the real waste:
            // its receipt only matches after the typo is corrected on the Sunting page
            $groups[$key] = ($groups[$key] ?? 0) + ($c['status'] === 'NEEDS_CORRECTION' ? 22.0 : $c['weight_kg']);
        }
        ksort($groups);

        mt_srand(20261117);
        $between = static fn (float $a, float $b): float => $a + mt_rand() / mt_getrandmax() * ($b - $a);
        $staff   = array_keys(self::STAFF);

        $rows = [];
        $seq  = 401;
        foreach ($groups as $key => $collected) {
            [$day, $centre, $contractor] = explode('|', $key);
            if ($day === '2026-11-14' && $centre === 'PK05') {
                continue;   // not recorded yet: shows under "Belum diterima"
            }
            $received = round($collected * ($centre === 'PK03' && $day === '2026-11-10' ? 0.88 : $between(0.975, 1.02)), 2);
            $status = match (true) {
                $day <= '2026-11-09' => 'VERIFIED',
                $day <= '2026-11-11' => $between(0, 1) < 0.75 ? 'VERIFIED' : 'UNDER_REVIEW',
                default              => 'UNDER_REVIEW',
            };
            $rows[] = [
                'reference_no'  => sprintf('TRM-2026-%05d', $seq++),
                'date'          => $day,
                'centre'        => $centre,
                'contractor'    => $contractor,
                'ticket_no'     => sprintf('TT-%s-%s%s', date('ymd', strtotime($day)), substr($centre, 2), substr($contractor, 2)),
                'received_kg'   => $received,
                'rejected_kg'   => round($received * $between(0.01, 0.05), 2),
                'reasons'       => $between(0, 1) < 0.7 ? ['PLASTIC'] : ['PLASTIC', 'GLASS'],
                'reason_other'  => '',
                'explanation'   => '',
                'staff'         => $staff[mt_rand(0, count($staff) - 1)],
                'acknowledged'  => $day <= '2026-11-12' || $between(0, 1) < 0.4,
                'status'        => $status,
                'supported'     => $status === 'VERIFIED' || $day <= FwReviewSampleData::SUPPORTED_UNTIL,
            ];
        }
        mt_srand();

        // A weighbridge ticket used twice at Pusat Kompos Zon A (12 and 13 Nov)
        $first = null;
        foreach ($rows as $i => $r) {
            if ($r['centre'] === 'PK04' && $r['date'] === '2026-11-12' && $first === null) {
                $first = $r['ticket_no'];
            } elseif ($r['centre'] === 'PK04' && $r['date'] === '2026-11-13' && $first !== null) {
                $rows[$i]['ticket_no'] = $first;
                break;
            }
        }

        return self::$fixed = $rows;
    }

    /**
     * Collections by one contractor to one centre on one date (the receipt is matched to these).
     *
     * @return array{count:int,kg:float,rows:array<int,array{reference_no:string,premise:string,weight_kg:float}>}
     */
    public static function collectedTo(string $centre, string $date, string $contractor): array
    {
        return self::collectionIndex()[$date . '|' . $centre . '|' . $contractor] ?? ['count' => 0, 'kg' => 0.0, 'rows' => []];
    }

    /**
     * All collections grouped by date + centre + contractor, in one pass (SQL later: GROUP BY).
     *
     * @return array<string,array{count:int,kg:float,rows:array<int,array<string,mixed>>}>
     */
    public static function collectionIndex(): array
    {
        $premises = array_column(FwPremiseSampleData::rows(), 'name', 'reference_no');
        $index = [];
        foreach (FwCollectionSampleData::rows() as $c) {
            $key = $c['date'] . '|' . $c['centre'] . '|' . $c['contractor'];
            $index[$key] ??= ['count' => 0, 'kg' => 0.0, 'rows' => []];
            $index[$key]['count']++;
            $index[$key]['kg'] = round($index[$key]['kg'] + $c['weight_kg'], 2);
            $index[$key]['rows'][] = ['reference_no' => $c['reference_no'], 'premise' => $premises[$c['premise']] ?? '-', 'weight_kg' => (float) $c['weight_kg']];
        }

        return $index;
    }

    /**
     * The sample receipts, then the ones recorded in this session, with the review actions and
     * edits of this session applied.
     *
     * @return array<int,array<string,mixed>>
     */
    private static function currentRows(): array
    {
        $added = $_SESSION[self::SESSION_KEY] ?? [];

        return array_map([FwReviewSampleData::class, 'apply'], array_merge(self::fixedRows(), is_array($added) ? $added : []));
    }

    /**
     * All receipts. Each row also gets the matched collection weight, the difference in %, and
     * whether its ticket is used twice.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function rows(): array
    {
        $rows = self::currentRows();

        $tickets = [];
        foreach ($rows as $r) {
            if ($r['ticket_no'] !== '') {
                $key = $r['centre'] . '|' . mb_strtolower($r['ticket_no']);
                $tickets[$key] = ($tickets[$key] ?? 0) + 1;
            }
        }

        $index = self::collectionIndex();

        return array_map(static function (array $r) use ($tickets, $index): array {
            $kg = $index[$r['date'] . '|' . $r['centre'] . '|' . $r['contractor']]['kg'] ?? 0.0;

            return $r + [
                'collected_kg' => $kg,
                'diff_pct'     => $kg > 0 ? ($r['received_kg'] - $kg) / $kg * 100 : null,
                'ticket_twice' => $r['ticket_no'] !== '' && ($tickets[$r['centre'] . '|' . mb_strtolower($r['ticket_no'])] ?? 0) > 1,
            ];
        }, $rows);
    }

    /**
     * Deliveries still waiting for a receipt: collections whose centre + date + contractor
     * has no receipt yet (shown as "Kutipan belum diterima").
     *
     * @return array<int,array{centre:string,date:string,contractor:string,count:int,kg:float,recorded:string}> recorded = the day the last one was sent
     */
    public static function waiting(): array
    {
        $received = [];
        foreach (self::currentRows() as $r) {
            $received[$r['date'] . '|' . $r['centre'] . '|' . $r['contractor']] = true;
        }
        $groups = [];
        foreach (FwCollectionSampleData::rows() as $c) {
            $key = $c['date'] . '|' . $c['centre'] . '|' . $c['contractor'];
            if (isset($received[$key])) {
                continue;
            }
            $groups[$key] ??= ['centre' => $c['centre'], 'date' => $c['date'], 'contractor' => $c['contractor'], 'count' => 0, 'kg' => 0.0, 'recorded' => ''];
            $groups[$key]['recorded'] = max($groups[$key]['recorded'], (string) $c['submitted']);
            $groups[$key]['count']++;
            $groups[$key]['kg'] += $c['weight_kg'];
        }
        $out = array_values($groups);
        usort($out, static fn (array $a, array $b): int => [$b['date'], $a['centre']] <=> [$a['date'], $b['centre']]);

        return $out;
    }

    /** Is there already a receipt for this contractor at this centre on this date? $except = the receipt being edited. */
    public static function exists(string $centre, string $date, string $contractor, string $except = ''): ?string
    {
        foreach (self::currentRows() as $r) {
            if ($r['centre'] === $centre && $r['date'] === $date && $r['contractor'] === $contractor && $r['reference_no'] !== $except) {
                return (string) $r['reference_no'];
            }
        }

        return null;
    }

    /** The receipt that already uses this weighbridge ticket at this centre, if any. $except = the receipt being edited. */
    public static function ticketUsedBy(string $centre, string $ticket, string $except = ''): ?string
    {
        foreach (self::currentRows() as $r) {
            if ($r['centre'] === $centre && $ticket !== '' && mb_strtolower($r['ticket_no']) === mb_strtolower($ticket) && $r['reference_no'] !== $except) {
                return (string) $r['reference_no'];
            }
        }

        return null;
    }

    public static function nextReferenceNo(): string
    {
        $max = 0;
        foreach (array_merge(self::fixedRows(), $_SESSION[self::SESSION_KEY] ?? []) as $row) {
            $max = max($max, (int) substr((string) $row['reference_no'], 9));
        }

        return sprintf('TRM-%s-%05d', date('Y'), $max + 1);
    }

    /** Keep a new receipt in the session. Returns its reference number. */
    public static function add(array $data): string
    {
        $refNo = self::nextReferenceNo();
        $_SESSION[self::SESSION_KEY][] = $data + [
            'reference_no' => $refNo,
            'submitted'    => date('Y-m-d'),
            'acknowledged' => false,           // the contractor acknowledges later (C3.11)
            'status'       => 'UNDER_REVIEW',  // waits for the zone supervisor (D2)
        ];

        return $refNo;
    }
}
