<?php
declare(strict_types=1);

/**
 * FwActionModel: the "Maklum Balas Tindakan" list (URS D5 / E), matters that someone must follow up.
 *
 * The matters are NOT typed in: they are worked out from the records every time the page opens,
 * so a matter disappears by itself once its cause is fixed (for example a receipt explained, a
 * record corrected, a request sent). Only what people did about a matter is stored: who took it,
 * when, and the note when it was marked done (FwActionSampleData).
 *
 * Matters found (priority in brackets):
 *   - CORRECTION     Rekod perlu pembetulan: a collection or receipt sent back by a reviewer (high)
 *   - RECEIPT_DIFF   Beza penerimaan: difference with the collections above the limit, no explanation (high)
 *   - TICKET_TWICE   Tiket timbang berganda: the same weighbridge ticket in two receipts (high)
 *   - NOT_RECEIVED   Penerimaan belum direkod: collections delivered with no receipt yet (medium)
 *   - OVERDUE_REVIEW Rekod tertunggak: records waiting for review for more than 3 days (medium)
 *   - YIELD          Kadar hasil luar biasa: composting yield outside the band, no note (medium)
 *   - REQUEST        Permohonan kompos: a request still at Mohon (low)
 *   - LATE_SENT      Rekod dihantar lewat: a contractor's collection records sent after the deadline (low)
 *
 * Not yet possible with the data we have: "Pusat hampir penuh" (needs each centre's daily
 * capacity from JKAKS) and "Kutipan belum dilaporkan" (needs the contractors' collection schedule).
 *
 * The officer is a role, not a name, until users are linked to zones and centres (user_assignment).
 *
 * WHEN THE TABLES ARE READY: build the same list with SQL on the module tables, and store the
 * follow-up in a table such as fw_action (alert_key, status, user_id, note, timestamps).
 */

require_once dirname(__DIR__) . '/Request/RequestSampleData.php';
require_once dirname(__DIR__) . '/Composting/CompostingSampleData.php';
require_once dirname(__DIR__) . '/Review/ReviewModel.php';
require_once __DIR__ . '/ActionSampleData.php';

final class FwActionModel
{
    public const PRIORITIES = [
        'HIGH'   => ['Tinggi', 'danger'],
        'MEDIUM' => ['Sederhana', 'warning'],
        'LOW'    => ['Rendah', 'info'],
    ];

    public const TYPES = [
        'CORRECTION'     => ['Rekod perlu pembetulan', 'HIGH'],
        'RECEIPT_DIFF'   => ['Beza penerimaan', 'HIGH'],
        'TICKET_TWICE'   => ['Tiket timbang berganda', 'HIGH'],
        'NOT_RECEIVED'   => ['Penerimaan belum direkod', 'MEDIUM'],
        'OVERDUE_REVIEW' => ['Rekod tertunggak', 'MEDIUM'],
        'YIELD'          => ['Kadar hasil luar biasa', 'MEDIUM'],
        'REQUEST'        => ['Permohonan kompos', 'LOW'],
        'LATE_SENT'      => ['Rekod dihantar lewat', 'LOW'],
    ];

    public const STATUSES = [
        'NEW'         => ['Baharu', 'warning'],
        'IN_PROGRESS' => ['Dalam tindakan', 'info'],
        'DONE'        => ['Selesai', 'success'],
    ];

    /** Records waiting for review longer than this are overdue. */
    public const OVERDUE_DAYS = 3;

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $cache = null;

    private static function plus(string $date, int $days): string
    {
        return date('Y-m-d', strtotime($date . ' ' . sprintf('%+d', $days) . ' days'));
    }

    private static function short(string $date): string
    {
        return date('d M Y', strtotime($date));
    }

    /**
     * Every matter, with its follow-up state. Ordered: priority, late first, then target date.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $today   = date('Y-m-d');
        $centres = FwPremiseSampleData::CENTRES;
        $kts     = FwPremiseSampleData::CONTRACTORS;
        $list    = [];
        $add     = static function (string $key, string $type, string $title, string $detail, string $officer, string $target, string $url) use (&$list): void {
            $list[] = compact('key', 'type', 'title', 'detail', 'officer', 'target', 'url');
        };
        $records = FwReviewModel::all();

        // Sent back by a reviewer
        foreach ($records as $r) {
            if ($r['status'] !== 'NEEDS_CORRECTION') {
                continue;
            }
            $collection = $r['type'] === 'COLLECTION';
            $add(
                'CORRECTION-' . $r['reference_no'],
                'CORRECTION',
                $r['reference_no'] . ': ' . ($collection ? $r['premise_name'] : $r['centre_name']) . ' perlu pembetulan',
                ($collection ? 'Kutipan ' : 'Penerimaan ') . self::short($r['date']) . ', ' . $r['contractor_name'] . '.',
                $collection ? $r['contractor_name'] : 'Petugas pusat ' . $r['centre_name'],
                self::plus($r['date'], 3),
                routeUrl('waste-food-review-view', ['id' => $r['reference_no']])
            );
        }

        // Receipts: difference above the limit with no explanation; the same ticket twice
        $limit   = FwReceiptSampleData::diffPct();
        $tickets = [];
        foreach ($records as $r) {
            if ($r['type'] !== 'RECEIPT' || $r['status'] === 'NEEDS_CORRECTION') {
                continue;
            }
            if ($r['explanation'] === '' && ($r['diff_pct'] === null || abs((float) $r['diff_pct']) > $limit)) {
                $add(
                    'RECEIPT_DIFF-' . $r['reference_no'],
                    'RECEIPT_DIFF',
                    $r['reference_no'] . ': ' . ($r['diff_pct'] === null ? 'tiada kutipan untuk dibandingkan' : sprintf('beza %+.1f%% dengan kutipan', $r['diff_pct'])),
                    sprintf('%s, %s, %s. Had %d%%, tiada penjelasan.', $r['centre_name'], self::short($r['date']), $r['contractor_name'], $limit),
                    'Penyelia zon',
                    self::plus($r['date'], 3),
                    routeUrl('waste-food-review-view', ['id' => $r['reference_no']])
                );
            }
            if (!empty($r['ticket_twice'])) {
                $tickets[$r['centre'] . '|' . mb_strtolower($r['ticket_no'])][] = $r;
            }
        }
        foreach ($tickets as $group) {
            usort($group, static fn (array $a, array $b): int => strcmp($a['reference_no'], $b['reference_no']));
            $first = $group[0];
            $add(
                'TICKET_TWICE-' . $first['centre'] . '-' . $first['ticket_no'],
                'TICKET_TWICE',
                'No. tiket ' . $first['ticket_no'] . ' digunakan dalam ' . count($group) . ' rekod',
                implode(', ', array_column($group, 'reference_no')) . ' di ' . $first['centre_name'] . '. Mungkin dimasukkan dua kali.',
                'Penyelia zon',
                self::plus(max(array_column($group, 'date')), 2),
                routeUrl('waste-food-review-view', ['id' => $first['reference_no']])
            );
        }

        // Collections delivered with no receipt yet
        foreach (FwReceiptSampleData::waiting() as $w) {
            $add(
                'NOT_RECEIVED-' . $w['date'] . '-' . $w['centre'] . '-' . $w['contractor'],
                'NOT_RECEIVED',
                ($centres[$w['centre']] ?? $w['centre']) . ': ' . $w['count'] . ' kutipan ' . ($kts[$w['contractor']] ?? $w['contractor']) . ' belum diterima',
                sprintf('%s, %s kg dikutip.', self::short($w['date']), number_format($w['kg'], 1)),
                'Petugas pusat',
                self::plus($w['date'], 1),
                routeUrl('waste-food-receipt-new', ['pusat' => $w['centre'], 'kontraktor' => $w['contractor'], 'tarikh' => $w['date']])
            );
        }

        // Waiting for review too long (one matter a day)
        $old = array_filter($records, static fn (array $r): bool => $r['status'] === 'UNDER_REVIEW' && $r['date'] < self::plus($today, -self::OVERDUE_DAYS));
        if ($old !== []) {
            $atUnit = count(array_filter($old, static fn (array $r): bool => !empty($r['supported'])));
            $add(
                'OVERDUE_REVIEW-' . $today,
                'OVERDUE_REVIEW',
                count($old) . ' rekod dalam semakan lebih ' . self::OVERDUE_DAYS . ' hari',
                sprintf('%d menunggu Penyelia Zon, %d menunggu Ketua Unit.', count($old) - $atUnit, $atUnit),
                'Penyelia Zon / Ketua Unit',
                self::plus($today, 1),
                routeUrl('waste-food-review')
            );
        }

        // Composting yield outside the band, with no note
        foreach (FwCompostingSampleData::rows() as $c) {
            $yield = FwCompostingSampleData::yieldPct($c);
            if (!FwCompostingSampleData::yieldOutside($yield) || trim((string) $c['note']) !== '') {
                continue;
            }
            $add(
                'YIELD-' . $c['reference_no'],
                'YIELD',
                sprintf('%s: kadar hasil %.1f%%', $c['reference_no'], $yield),
                sprintf('%s. Julat rujukan %d–%d%%. Semak berat kompos keluar.', $centres[$c['centre']] ?? $c['centre'], FwCompostingSampleData::yieldMin(), FwCompostingSampleData::yieldMax()),
                'Penyelia pusat ' . ($centres[$c['centre']] ?? ''),
                self::plus((string) ($c['end_date'] ?: $c['start_date']), 3),
                routeUrl('waste-food-composting-view', ['id' => $c['reference_no']])
            );
        }

        // Compost requests still at Mohon
        foreach (FwRequestSampleData::rows() as $q) {
            if ($q['status'] !== 'REQUEST_NEW') {
                continue;
            }
            $add(
                'REQUEST-' . $q['reference_no'],
                'REQUEST',
                sprintf('%s: %s memohon %s kg', $q['reference_no'], $q['applicant'], number_format((float) $q['quantity_kg'], 0)),
                'Diperlukan ' . self::short($q['needed_date']) . '. Pilih pusat pembekal.',
                'Ketua Unit',
                min(self::plus($q['date'], 3), (string) $q['needed_date']),
                routeUrl('waste-food-request-view', ['id' => $q['reference_no']])
            );
        }

        // Collection records sent late, per contractor
        $late = [];
        foreach ($records as $r) {
            if ($r['type'] === 'COLLECTION' && ($r['late_days'] ?? 0) > 0) {
                $late[$r['contractor']][] = $r['date'];
            }
        }
        foreach ($late as $kt => $dates) {
            $add(
                'LATE_SENT-' . $kt . '-' . count($dates),
                'LATE_SENT',
                ($kts[$kt] ?? $kt) . ': ' . count($dates) . ' rekod kutipan dihantar lewat',
                sprintf('Tarikh akhir %d hari selepas kutipan. Terkini: %s.', FwCollectionSampleData::deadlineDays(), self::short(max($dates))),
                'Penyelia zon',
                self::plus($today, 7),
                routeUrl('waste-food-collection', ['q' => $kts[$kt] ?? ''])
            );
        }

        // Follow-up state, priority, lateness
        $states = FwActionSampleData::states();
        foreach ($list as &$a) {
            $state           = $states[$a['key']] ?? null;
            $a['type_name']  = self::TYPES[$a['type']][0];
            $a['priority']   = self::TYPES[$a['type']][1];
            $a['status']     = $state['status'] ?? 'NEW';
            $a['state']      = $state;
            $a['late']       = $a['status'] !== 'DONE' && $a['target'] < $today;
        }
        unset($a);

        $rank = ['HIGH' => 0, 'MEDIUM' => 1, 'LOW' => 2];
        usort($list, static fn (array $x, array $y): int =>
            [$x['status'] === 'DONE', $rank[$x['priority']], !$x['late'], $x['target']] <=> [$y['status'] === 'DONE', $rank[$y['priority']], !$y['late'], $y['target']]);

        return self::$cache = $list;
    }

    /** One matter by its key, or null when it no longer exists. */
    public static function find(string $key): ?array
    {
        foreach (self::all() as $a) {
            if ($a['key'] === $key) {
                return $a;
            }
        }

        return null;
    }

    /** Forget the list worked out in this request (after a change). */
    public static function refresh(): void
    {
        self::$cache = null;
    }
}
