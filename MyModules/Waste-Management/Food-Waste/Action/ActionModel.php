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
 * Marking a matter done does not fix its cause. When the records still show the cause AGAIN_DAYS
 * days later, the matter is open again, with the last note. This is only for types whose cause is
 * always fixed in the records (AGAIN_TYPES); the others may stay done with a note.
 *
 * Matters found (priority in brackets):
 *   - CORRECTION     Rekod perlu pembetulan: a collection or receipt sent back by a reviewer (high)
 *   - RECEIPT_DIFF   Beza penerimaan: difference with the collections above the limit, with no explanation,
 *                    or because a collection was added or edited after the receipt (high)
 *   - TICKET_TWICE   Tiket timbang berganda: the same weighbridge ticket in two receipts (high)
 *   - NOT_RECEIVED   Penerimaan belum direkod: collections delivered with no receipt yet (medium)
 *   - NOT_COMPOSTED  Sisa belum masuk mesin: waste received 2 days ago or more, not in a machine yet (medium)
 *   - OVERDUE_REVIEW Rekod tertunggak: records waiting for review for more than 3 days, one matter for each
 *                    zone supervisor and one for the Ketua Unit (medium)
 *   - YIELD          Kadar hasil luar biasa: composting yield outside the band, no note (medium)
 *   - MACHINE_LONG   Terlalu lama dalam mesin: no compost out after the usual 24 hours (medium)
 *   - MACHINE_WEIGHT Berat mesin belum dikemas kini: a receipt was corrected after its waste went into a machine (medium)
 *   - PREMISE        Permohonan premis: a premise waiting for approval (medium)
 *   - REQUEST_LATE   Kompos lewat diserahkan: a request at Hantar, past the date it was needed (medium)
 *   - REQUEST        Permohonan kompos: a request still at Mohon (low)
 *   - NO_RECEIPT     Jualan tiada resit: a compost sale with no receipt number (low)
 *   - LATE_SENT      Rekod dihantar lewat: a contractor's collection records sent after the deadline (low)
 *
 * Target dates count from the day a matter could first be seen: an old record that is entered or sent
 * back today gets its days from today, not from the date of the collection.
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
        'NOT_COMPOSTED'  => ['Sisa belum masuk mesin', 'MEDIUM'],
        'OVERDUE_REVIEW' => ['Rekod tertunggak', 'MEDIUM'],
        'YIELD'          => ['Kadar hasil luar biasa', 'MEDIUM'],
        'MACHINE_LONG'   => ['Terlalu lama dalam mesin', 'MEDIUM'],
        'MACHINE_WEIGHT' => ['Berat mesin belum dikemas kini', 'MEDIUM'],
        'PREMISE'        => ['Permohonan premis', 'MEDIUM'],
        'REQUEST_LATE'   => ['Kompos lewat diserahkan', 'MEDIUM'],
        'REQUEST'        => ['Permohonan kompos', 'LOW'],
        'NO_RECEIPT'     => ['Jualan tiada resit', 'LOW'],
        'LATE_SENT'      => ['Rekod dihantar lewat', 'LOW'],
    ];

    public const STATUSES = [
        'NEW'         => ['Baharu', 'warning'],
        'IN_PROGRESS' => ['Dalam tindakan', 'info'],
        'DONE'        => ['Selesai', 'success'],
    ];

    /** Records waiting for review longer than this are overdue. */
    public const OVERDUE_DAYS = 3;

    /** A matter marked done is open again after this many days when its cause is still there. */
    public const AGAIN_DAYS = 3;

    /** Types whose cause is always fixed in the records. For the others a note can be the answer. */
    public const AGAIN_TYPES = ['CORRECTION', 'NOT_RECEIVED', 'NOT_COMPOSTED', 'MACHINE_LONG', 'MACHINE_WEIGHT', 'PREMISE', 'REQUEST_LATE', 'REQUEST', 'OVERDUE_REVIEW'];

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $cache = null;

    private static function plus(string $date, int $days): string
    {
        return fwDate('Y-m-d', $date . ' ' . sprintf('%+d', $days) . ' days');
    }

    /**
     * The later of a record's own date and the day it was entered in the system ($row: created_at,
     * and the last time $field was changed).
     */
    private static function known(string $date, array $row, string $field = ''): string
    {
        $days = [$date, substr((string) ($row['created_at'] ?? ''), 0, 10)];
        foreach (FwRecordSampleData::log((string) $row['reference_no']) as $entry) {
            if ($field !== '' && array_key_exists($field, $entry['values'])) {
                $days[] = substr((string) $entry['at'], 0, 10);
            }
        }

        return max($days);
    }

    private static function short(string $date): string
    {
        return fwDate('d M Y', $date);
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
        $add     = static function (string $key, string $type, string $title, string $detail, string $officer, string $target, string $url, string $since = '', int $count = 0) use (&$list): void {
            // $since: what was done about this matter before that day was about other records
            // $count: a matter marked done opens again when it is about more records than then
            $list[] = compact('key', 'type', 'title', 'detail', 'officer', 'target', 'url', 'since', 'count');
        };
        $records = FwReviewModel::all();

        // Sent back by a reviewer
        foreach ($records as $r) {
            if ($r['status'] !== 'NEEDS_CORRECTION') {
                continue;
            }
            $collection = $r['type'] === 'COLLECTION';
            $returns    = count(array_filter(FwReviewSampleData::log((string) $r['reference_no']), static fn (array $e): bool => $e['action'] === 'RETURN'));
            $add(
                // The number of returns is in the key: sent back again is a new matter
                'CORRECTION-' . $r['reference_no'] . ($returns > 0 ? '-' . $returns : ''),
                'CORRECTION',
                $r['reference_no'] . ': ' . ($collection ? $r['premise_name'] : $r['centre_name']) . ' perlu pembetulan',
                ($collection ? 'Kutipan ' : 'Penerimaan ') . self::short($r['date']) . ', ' . $r['contractor_name'] . '.',
                $collection ? $r['contractor_name'] : 'Petugas pusat ' . $r['centre_name'],
                self::plus(FwReviewModel::waitingSince($r), 3),
                routeUrl('waste-food-review-view', ['id' => $r['reference_no']])
            );
        }

        // Receipts: difference above the limit with no explanation; the same ticket twice
        $tickets = [];
        foreach ($records as $r) {
            if ($r['type'] !== 'RECEIPT' || $r['status'] === 'NEEDS_CORRECTION') {
                continue;
            }
            $before = FwReviewModel::diffBefore($r);   // the explanation, if any, was about this difference
            if (FwReceiptSampleData::diffOver($r) && ($r['explanation'] === '' || $before !== null)) {
                $add(
                    // The new difference is in the key: a matter that was done comes back when it changes
                    'RECEIPT_DIFF-' . $r['reference_no'] . ($before === null ? '' : '-' . FwReceiptSampleData::diffText($r)),
                    'RECEIPT_DIFF',
                    $r['reference_no'] . ': ' . ($r['diff_pct'] === null ? 'tiada kutipan untuk dibandingkan' : 'beza ' . fwPct((float) $r['diff_pct']) . ' dengan kutipan'),
                    sprintf('%s, %s, %s. Had %d%%, %s', $r['centre_name'], self::short($r['date']), rtrim($r['contractor_name'], '.'), FwReceiptSampleData::diffPct((string) $r['date']), $before === null
                        ? 'tiada penjelasan.'
                        : 'dahulu ' . $before . '. Kutipan berubah selepas penerimaan ' . ($r['status'] === 'VERIFIED' ? 'disahkan.' : 'direkod.')),
                    'Penyelia zon',
                    self::plus($before === null ? max($r['date'], $r['submitted'] ?? '') : FwReviewModel::lastMatch($r), 3),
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
                self::plus(max(array_merge(array_column($group, 'date'), array_column($group, 'submitted'))), 2),
                routeUrl('waste-food-review-view', ['id' => $first['reference_no']])
            );
        }

        // Collections delivered with no receipt yet
        foreach (FwReceiptSampleData::waiting() as $w) {
            $add(
                'NOT_RECEIVED-' . $w['date'] . '-' . $w['centre'] . '-' . $w['contractor'],
                'NOT_RECEIVED',
                ($centres[$w['centre']] ?? $w['centre']) . ': ' . $w['count'] . ' kutipan ' . ($kts[$w['contractor']] ?? $w['contractor']) . ' belum diterima',
                sprintf('%s, %s kg dikutip.', self::short($w['date']), number_format($w['kg'], 2)),
                'Petugas pusat',
                self::plus(max($w['date'], $w['recorded']), 1),
                routeUrl('waste-food-receipt-new', ['pusat' => $w['centre'], 'kontraktor' => $w['contractor'], 'tarikh' => $w['date']])
            );
        }

        // Received but not in a machine after 2 days (one matter for each centre and day)
        $waiting = [];
        foreach (FwCompostingSampleData::waitingReceipts() as $r) {
            if (FwCompostingSampleData::waitingDays($r['date']) >= FwCompostingSampleData::WAITING_DAYS) {
                $waiting[$r['date'] . '-' . $r['centre']][] = $r;
            }
        }
        foreach ($waiting as $key => $group) {
            $r = $group[0];
            $add(
                'NOT_COMPOSTED-' . $key,
                'NOT_COMPOSTED',
                sprintf('%s: %s kg sisa belum masuk mesin', $centres[$r['centre']] ?? $r['centre'], number_format(array_sum(array_column($group, 'net_kg')), 2)),
                sprintf('%s. Diterima %s, sudah %d hari. Rekod pengkomposan, atau sunting penerimaan jika sisa itu ditolak.',
                    implode(', ', array_column($group, 'reference_no')), self::short($r['date']), FwCompostingSampleData::waitingDays($r['date'])),
                'Petugas pusat ' . ($centres[$r['centre']] ?? ''),
                self::plus(max(array_merge(array_column($group, 'date'), array_column($group, 'submitted'))), FwCompostingSampleData::WAITING_DAYS),
                routeUrl('waste-food-composting-new', ['pusat' => $r['centre']])
            );
        }

        // Waiting for review too long: one matter for each zone supervisor and one for the Ketua Unit
        $old = [];
        foreach ($records as $r) {
            if ($r['status'] !== 'UNDER_REVIEW') {
                continue;
            }
            $since = FwReviewModel::waitingSince($r);
            if ($since < self::plus($today, -self::OVERDUE_DAYS)) {
                $old[$r['supported'] ? 'L2' : 'L1-' . $r['zone']][(string) $r['reference_no']] = $since;
            }
        }
        ksort($old);
        foreach ($old as $key => $waits) {
            asort($waits);   // the one waiting longest first
            $zone    = substr($key, 3);
            $officer = $key === 'L2' ? 'Ketua Unit' : 'Penyelia ' . (FwReviewSampleData::ZONES[$zone] ?? 'Zon');
            $overdue = self::plus((string) reset($waits), self::OVERDUE_DAYS + 1);
            $add(
                'OVERDUE_REVIEW-' . $key,
                'OVERDUE_REVIEW',
                sprintf('%s: %d rekod menunggu semakan lebih %d hari', $officer, count($waits), self::OVERDUE_DAYS),
                sprintf('Paling lama: %s, menunggu sejak %s.', array_key_first($waits), self::short((string) reset($waits))),
                $officer,
                self::plus($overdue, 1),
                routeUrl('waste-food-review', $key === 'L2' ? ['stage' => 'L2'] : ['stage' => 'L1', 'zone' => $zone]),
                $overdue   // once the records somebody took are reviewed, the next ones are a new matter
            );
        }

        // Composting: still in the machine after the usual time; yield outside the band, with no note
        $receipts = array_column(array_filter($records, static fn (array $r): bool => $r['type'] === 'RECEIPT'), null, 'reference_no');
        foreach (FwCompostingSampleData::rows() as $c) {
            $kg = FwCompostingSampleData::correctedKg($c, $receipts);
            if ($kg !== null) {
                $input  = round(array_sum($kg), 2);
                $edited = [];   // when its receipts were last changed
                foreach ($c['receipts'] as $id) {
                    $edited = array_merge($edited, array_column(FwReviewSampleData::log((string) $id), 'at'));
                }
                $add(
                    // The new weight is in the key: another correction later is a new matter
                    sprintf('MACHINE_WEIGHT-%s-%.2f', $c['reference_no'], $input),
                    'MACHINE_WEIGHT',
                    sprintf('%s: berat sisa %s kg perlu menjadi %s kg', $c['reference_no'], number_format((float) $c['input_kg'], 2), number_format($input, 2)),
                    ($centres[$c['centre']] ?? $c['centre']) . '. Penerimaan dibetulkan selepas sisa dimasukkan ke mesin. Tekan "Guna Berat Terkini" dalam rekod itu.',
                    'Petugas pusat ' . ($centres[$c['centre']] ?? ''),
                    self::plus($edited === [] ? $today : substr((string) max($edited), 0, 10), 2),
                    routeUrl('waste-food-composting-view', ['id' => $c['reference_no']]) . '#berat-terkini'
                );
            }
            if (FwCompostingSampleData::machineOverdue($c)) {
                $add(
                    'MACHINE_LONG-' . $c['reference_no'],
                    'MACHINE_LONG',
                    sprintf('%s: sudah %d hari dalam Mesin %s', $c['reference_no'], FwCompostingSampleData::daysInMachine($c), $c['machine']),
                    ($centres[$c['centre']] ?? $c['centre']) . '. Biasanya siap dalam kira-kira 24 jam. Isi berat kompos keluar, atau periksa mesin.',
                    'Petugas pusat ' . ($centres[$c['centre']] ?? ''),
                    self::plus(self::known((string) $c['start_date'], $c), 2),
                    routeUrl('waste-food-composting-view', ['id' => $c['reference_no']]) . '#kompos-keluar'
                );
            }
            $yield = FwCompostingSampleData::yieldPct($c);
            if (!FwCompostingSampleData::yieldOutside($yield, $c['start_date']) || trim((string) $c['note']) !== '') {
                continue;
            }
            $add(
                sprintf('YIELD-%s-%.1f', $c['reference_no'], $yield),   // another yield is a new matter
                'YIELD',
                sprintf('%s: kadar hasil %.1f%%', $c['reference_no'], $yield),
                sprintf('%s. Julat rujukan %d–%d%%. Semak berat kompos keluar.', $centres[$c['centre']] ?? $c['centre'], FwCompostingSampleData::yieldMin($c['start_date']), FwCompostingSampleData::yieldMax($c['start_date'])),
                'Penyelia pusat ' . ($centres[$c['centre']] ?? ''),
                self::plus(self::known((string) ($c['end_date'] ?: $c['start_date']), $c, 'output_kg'), 3),
                routeUrl('waste-food-composting-view', ['id' => $c['reference_no']])
            );
        }

        // Premises waiting for approval
        foreach (FwPremiseSampleData::rows() as $p) {
            if ($p['status'] !== 'APPLIED') {
                continue;
            }
            $applied = (string) ($p['applied_date'] ?: $today);
            $add(
                'PREMISE-' . $p['reference_no'] . '-' . $applied,
                'PREMISE',
                $p['reference_no'] . ': ' . $p['name'] . ' menunggu kelulusan',
                sprintf('Dimohon %s, %s. Semak maklumatnya, kemudian luluskan.', self::short($applied), FwPremiseSampleData::SECTIONS[$p['section']] ?? '-'),
                'Pentadbir',
                self::plus($applied, 3),
                routeUrl('waste-food-premise-view', ['id' => $p['reference_no']])
            );
        }

        // Compost requests still at Mohon, or at Hantar and past the date they were needed
        foreach (FwRequestSampleData::rows() as $q) {
            if ($q['status'] === 'REQUEST_SENT' && $q['needed_date'] < $today) {
                $add(
                    // The date is in the key: late again after a new date is a new matter
                    'REQUEST_LATE-' . $q['reference_no'] . '-' . $q['needed_date'],
                    'REQUEST_LATE',
                    sprintf('%s: %s kg untuk %s belum diserahkan', $q['reference_no'], number_format((float) $q['quantity_kg'], 0), $q['applicant']),
                    'Diperlukan ' . self::short($q['needed_date']) . ', dibekalkan oleh ' . ($centres[$q['centre']] ?? '-') . '. Serahkan kompos, kemudian tekan "Tandakan Selesai".',
                    'Petugas pusat ' . ($centres[$q['centre']] ?? ''),
                    (string) $q['needed_date'],
                    routeUrl('waste-food-request-view', ['id' => $q['reference_no']])
                );
            }
            if ($q['status'] !== 'REQUEST_NEW') {
                continue;
            }
            $add(
                'REQUEST-' . $q['reference_no'],
                'REQUEST',
                sprintf('%s: %s memohon %s kg', $q['reference_no'], $q['applicant'], number_format((float) $q['quantity_kg'], 0)),
                'Diperlukan ' . self::short($q['needed_date']) . '. Pilih pusat pembekal.',
                'Ketua Unit',
                min(self::plus(self::known((string) $q['date'], $q), 3), max((string) $q['needed_date'], self::known((string) $q['date'], $q))),
                routeUrl('waste-food-request-view', ['id' => $q['reference_no']])
            );
        }

        // Compost sales with no receipt number
        foreach (FwStockSampleData::rows() as $m) {
            if ($m['type'] !== 'SALE' || trim((string) $m['receipt_no']) !== '') {
                continue;
            }
            $add(
                'NO_RECEIPT-' . $m['reference_no'],
                'NO_RECEIPT',
                sprintf('%s: jualan RM %s tiada no. resit', $m['reference_no'], number_format((float) $m['sale_rm'], 2)),
                sprintf('%s, %s, %s. Tambah no. resit, atau tulis sebabnya jika tiada resit.', $centres[$m['centre']] ?? $m['centre'], self::short((string) $m['date']), rtrim((string) $m['recipient'], '.')),
                'Petugas pusat ' . ($centres[$m['centre']] ?? ''),
                self::plus(self::known((string) $m['date'], $m), 3),
                routeUrl('waste-food-stock-view', ['id' => $m['reference_no']])
            );
        }

        // Collection records sent late, per contractor
        $late = [];
        foreach ($records as $r) {
            if ($r['type'] === 'COLLECTION' && ($r['late_days'] ?? 0) > 0) {
                $late[$r['contractor']][$r['reference_no']] = $r['submitted'];
            }
        }
        foreach ($late as $kt => $dates) {
            $add(
                'LATE_SENT-' . $kt,
                'LATE_SENT',
                ($kts[$kt] ?? $kt) . ': ' . count($dates) . ' rekod kutipan dihantar lewat',
                'Dihantar selepas tarikh akhir. Terkini dihantar pada ' . self::short(max($dates)) . '.',
                'Penyelia zon',
                self::plus(max($dates), 7),
                routeUrl('waste-food-collection', ['q' => $kts[$kt] ?? '', 'status' => 'LATE']),
                '',
                count($dates)
            );
        }

        // Follow-up state, priority, lateness
        $states = FwActionSampleData::states();
        foreach ($list as &$a) {
            $state           = $states[$a['key']] ?? null;
            if ($state !== null && substr((string) ($state['done_at'] ?? $state['taken_at']), 0, 10) < $a['since']) {
                $state = null;
            }
            $a['type_name']  = self::TYPES[$a['type']][0];
            $a['priority']   = self::TYPES[$a['type']][1];
            $a['status']     = $state['status'] ?? 'NEW';
            $a['again_on']   = '';   // when a matter marked done opens again
            $a['before']     = $state['before'] ?? null;   // what was done the last time, when it came back
            if ($a['status'] === 'DONE' && in_array($a['type'], self::AGAIN_TYPES, true)) {
                $a['again_on'] = self::plus(substr((string) $state['done_at'], 0, 10), self::AGAIN_DAYS);
                if ($a['again_on'] <= $today) {
                    $a['before'] = $state;
                    $a['status'] = 'NEW';
                }
            }
            if ($a['status'] === 'DONE' && $a['count'] > ($state['count'] ?? 0)) {
                $a['before'] = $state;
                $a['status'] = 'NEW';
            }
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
