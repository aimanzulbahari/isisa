<?php
declare(strict_types=1);

/**
 * FwReviewModel: data for the two Semakan pages (List and View) and the two Sunting pages:
 * Kutipan and Penerimaan records together, the automatic checks on each record, its history,
 * and saving a review action or an edit.
 *
 * TEMPORARY: reads the sample data instead of the database. Keep the method names and return
 * shapes when rewriting them as SQL.
 *
 * Future tables: fw_collection, fw_receipt (with *_supported_by/at and *_verified_by/at),
 * fw_review_log, audits (edits), facility, zone, contractor_company, fw_premise, users.
 */

require_once __DIR__ . '/ReviewRules.php';
require_once dirname(__DIR__) . '/Receipt/ReceiptSampleData.php';   // also loads Collection and Premise

final class FwReviewModel
{
    /** Record types that are reviewed (URS D1). Pengkomposan and Stok are not. */
    public const TYPES = ['COLLECTION' => 'Kutipan', 'RECEIPT' => 'Penerimaan'];

    /** Where a record is in the review. code => [label, badge colour] */
    public const STAGES = [
        'L1'               => ['Menunggu Penyelia Zon', 'warning'],
        'L2'               => ['Menunggu Ketua Unit', 'info'],
        'NEEDS_CORRECTION' => ['Perlu Pembetulan', 'danger'],
        'VERIFIED'         => ['Disahkan', 'success'],
    ];

    /**
     * All Kutipan and Penerimaan records with the names of the linked records.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function all(): array
    {
        $premises = array_column(FwPremiseSampleData::rows(), null, 'reference_no');

        $rows = [];
        foreach (FwCollectionSampleData::rows() as $r) {
            $rows[] = self::named($r, 'COLLECTION', $premises);
        }
        foreach (FwReceiptSampleData::rows() as $r) {
            $rows[] = self::named($r, 'RECEIPT', $premises);
        }

        return $rows;
    }

    /**
     * A record with its type and the names of its linked records (again after its values changed).
     *
     * @param array<string,array<string,mixed>> $premises premises by reference number
     */
    private static function named(array $r, string $type, array $premises): array
    {
        $names = [
            'type'            => $type,
            'centre_name'     => FwPremiseSampleData::CENTRES[$r['centre']] ?? '-',
            'contractor_name' => FwPremiseSampleData::CONTRACTORS[$r['contractor']] ?? '-',
        ];
        if ($type === 'COLLECTION') {
            $premise = $premises[$r['premise']] ?? null;
            $names['premise_name']    = $premise['name'] ?? '-';
            $names['premise_section'] = FwPremiseSampleData::SECTIONS[$premise['section'] ?? ''] ?? '-';
        } else {
            $names['staff_name'] = FwReceiptSampleData::staffLabels()[$r['staff']] ?? '-';
        }

        return array_replace($r, $names);
    }

    /** The record as it would be with these new values (nothing is saved). */
    public static function withValues(array $row, array $values): array
    {
        return self::named(array_replace($row, $values), $row['type'], array_column(FwPremiseSampleData::rows(), null, 'reference_no'));
    }

    /** One record by its ID, or null. */
    public static function find(string $referenceNo): ?array
    {
        foreach (self::all() as $row) {
            if ($row['reference_no'] === $referenceNo) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Records that match the filters. $stages = which stages to show; $zone '' = every zone.
     * Waiting records come oldest first (the order to review them in), other records newest first.
     *
     * @param  string[] $stages
     * @return array<int,array<string,mixed>>
     */
    public static function search(string $q, string $type, string $zone, array $stages): array
    {
        $q    = mb_strtolower($q);
        $rows = array_values(array_filter(
            self::all(),
            static fn (array $r): bool =>
                in_array(fwReviewStage($r), $stages, true)
                && ($type === '' || $r['type'] === $type)
                && ($zone === '' || $r['zone'] === $zone)
                && ($q === '' || str_contains(mb_strtolower(implode("\n", [
                    $r['reference_no'], $r['premise_name'] ?? '', $r['centre_name'], $r['contractor_name'], $r['ticket_no'] ?? '',
                ])), $q))
        ));
        $waiting = array_diff($stages, ['L1', 'L2']) === [];
        usort($rows, static fn (array $a, array $b): int => $waiting
            ? [$a['date'], $a['reference_no']] <=> [$b['date'], $b['reference_no']]
            : [$b['date'], $b['reference_no']] <=> [$a['date'], $a['reference_no']]);

        return $rows;
    }

    /**
     * The IDs of the records this reviewer can review now, oldest first.
     *
     * @return string[]
     */
    public static function queue(array $reviewer): array
    {
        if ($reviewer['level'] === 0) {
            return [];
        }
        $rows = array_filter(
            self::search('', '', '', ['L' . $reviewer['level']]),
            static fn (array $r): bool => fwReviewBlock($reviewer, $r) === null
        );

        return array_values(array_map(static fn (array $r): string => (string) $r['reference_no'], $rows));
    }

    /**
     * How many records are at each stage. $zone '' = every zone.
     *
     * @return array<string,int>
     */
    public static function stageCounts(string $zone): array
    {
        $counts = array_fill_keys(array_keys(self::STAGES), 0);
        foreach (self::all() as $r) {
            if ($zone === '' || $r['zone'] === $zone) {
                $counts[fwReviewStage($r)]++;
            }
        }

        return $counts;
    }

    /**
     * The automatic checks on a record (URS D4), to help the reviewer. They never decide.
     *
     * @return array<int,array{tone:string,text:string}> tone: success, info, warning or danger
     */
    public static function checks(array $r): array
    {
        return $r['type'] === 'COLLECTION' ? self::collectionChecks($r) : self::receiptChecks($r);
    }

    /**
     * The red checks of a record, as text. Supporting or verifying it then needs a reason.
     *
     * @return string[]
     */
    public static function flags(array $r): array
    {
        return array_column(array_filter(self::checks($r), static fn (array $c): bool => $c['tone'] === 'danger'), 'text');
    }

    /**
     * The difference a receipt had before its collections changed, or null when they did not.
     * Counted from the last time somebody edited or verified the receipt, because that person
     * has seen the difference as it was then (see Collection/ReceiptDiff.php).
     */
    public static function diffBefore(array $r): ?string
    {
        $from = null;
        foreach (FwReviewSampleData::log((string) $r['reference_no']) as $entry) {
            if ($entry['action'] === 'MATCH') {
                $from ??= (string) $entry['from'];
            } elseif (in_array($entry['action'], ['EDIT', 'ADMIN_EDIT', 'VERIFY'], true)) {
                $from = null;
            }
        }

        return $from === FwReceiptSampleData::diffText($r) ? null : $from;
    }

    private static function collectionChecks(array $r): array
    {
        $kg  = static fn (float $n): string => number_format($n, 2) . ' kg';
        $out = [];

        $band = FwCollectionSampleData::weightBand((string) $r['premise'], (string) $r['submitted']);
        if ($band === null) {
            $out[] = ['tone' => 'info', 'text' => 'Berat belum boleh dibandingkan: premis ini perlu sekurang-kurangnya ' . FwCollectionSampleData::UNUSUAL_MIN . ' kutipan yang disahkan.'];
        } elseif ($r['weight_kg'] > $band['high'] || $r['weight_kg'] < $band['low']) {
            $out[] = ['tone' => 'warning', 'text' => 'Berat luar biasa: premis ini biasanya sekitar ' . $kg($band['median']) . '.'];
        } else {
            $out[] = ['tone' => 'success', 'text' => 'Berat seperti biasa: premis ini biasanya sekitar ' . $kg($band['median']) . '.'];
        }

        $same = array_values(array_filter(
            FwCollectionSampleData::rows(),
            static fn (array $o): bool => $o['premise'] === $r['premise'] && $o['date'] === $r['date'] && $o['reference_no'] !== $r['reference_no']
        ));
        $out[] = $same !== []
            ? ['tone' => 'warning', 'text' => 'Mungkin rekod berganda: premis dan tarikh sama dengan ' . implode(', ', array_column($same, 'reference_no')) . '.']
            : ['tone' => 'success', 'text' => 'Tiada kutipan lain bagi premis ini pada tarikh yang sama.'];

        $capacity = FwCollectionSampleData::vehicles()[$r['vehicle']]['capacity_kg'] ?? null;
        if ($capacity !== null) {
            $out[] = $r['weight_kg'] > $capacity
                ? ['tone' => 'danger', 'text' => 'Berat melebihi muatan kenderaan (' . number_format($capacity) . ' kg).']
                : ['tone' => 'success', 'text' => 'Berat tidak melebihi muatan kenderaan (' . number_format($capacity) . ' kg).'];
        }

        $out[] = $r['late_days'] > 0
            ? ['tone' => 'warning', 'text' => 'Dihantar lewat ' . $r['late_days'] . ' hari selepas tarikh akhir.']
            : ['tone' => 'success', 'text' => 'Dihantar dalam tempoh yang ditetapkan.'];

        if ($r['method'] === 'ESTIMATED') {
            $out[] = ['tone' => 'info', 'text' => 'Berat ini anggaran, bukan ditimbang.'];
        }

        return $out;
    }

    private static function receiptChecks(array $r): array
    {
        $out       = [];
        $limit     = FwReceiptSampleData::diffPct((string) $r['date']);
        $explained = $r['explanation'] !== '';
        if ($r['diff_pct'] === null) {
            $out[] = $explained
                ? ['tone' => 'info', 'text' => 'Tiada kutipan untuk dibandingkan. Penjelasan sudah diberi.']
                : ['tone' => 'danger', 'text' => 'Tiada kutipan untuk dibandingkan dan tiada penjelasan.'];
        } else {
            $diff  = fwPct((float) $r['diff_pct']);
            $out[] = match (true) {
                abs($r['diff_pct']) <= $limit => ['tone' => 'success', 'text' => "Beza dengan kutipan {$diff}, dalam had {$limit}%."],
                $explained                    => ['tone' => 'info', 'text' => "Beza dengan kutipan {$diff}, melebihi {$limit}%. Penjelasan sudah diberi."],
                default                       => ['tone' => 'danger', 'text' => "Beza dengan kutipan {$diff}, melebihi {$limit}% dan tiada penjelasan."],
            };
        }

        $before = self::diffBefore($r);
        if ($before !== null) {
            $out[] = [
                'tone' => FwReceiptSampleData::diffOver($r) ? 'danger' : 'info',
                'text' => sprintf('Kutipan berubah selepas rekod ini %s: beza dahulu %s, kini %s.',
                    $r['status'] === 'VERIFIED' ? 'disahkan' : 'dihantar', $before, FwReceiptSampleData::diffText($r)),
            ];
        }

        if ($r['ticket_no'] === '') {
            $out[] = ['tone' => 'info', 'text' => 'Tiada no. tiket timbang.'];
        } elseif ($r['ticket_twice']) {
            $same = array_filter(
                FwReceiptSampleData::rows(),
                static fn (array $o): bool => $o['centre'] === $r['centre'] && $o['reference_no'] !== $r['reference_no']
                    && mb_strtolower($o['ticket_no']) === mb_strtolower($r['ticket_no'])
            );
            $out[] = ['tone' => 'danger', 'text' => 'No. tiket timbang sama dengan ' . implode(', ', array_column($same, 'reference_no')) . '.'];
        } else {
            $out[] = ['tone' => 'success', 'text' => 'No. tiket timbang digunakan sekali sahaja.'];
        }

        $out[] = $r['rejected_kg'] > $r['received_kg']
            ? ['tone' => 'danger', 'text' => 'Berat ditolak melebihi berat diterima.']
            : ['tone' => 'success', 'text' => sprintf('Berat ditolak %.1f%% daripada berat diterima.', $r['received_kg'] > 0 ? $r['rejected_kg'] / $r['received_kg'] * 100 : 0)];

        $out[] = $r['acknowledged']
            ? ['tone' => 'success', 'text' => 'Kontraktor sudah memberi pengakuan.']
            : ['tone' => 'info', 'text' => 'Kontraktor belum memberi pengakuan.'];

        return $out;
    }

    /**
     * Records linked to this one: the receipt of a collection, or the collections of a receipt
     * (same centre, date and contractor).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function related(array $row): array
    {
        $other = $row['type'] === 'COLLECTION' ? 'RECEIPT' : 'COLLECTION';

        return array_values(array_filter(
            self::all(),
            static fn (array $r): bool => $r['type'] === $other && $r['centre'] === $row['centre']
                && $r['date'] === $row['date'] && $r['contractor'] === $row['contractor']
        ));
    }

    /**
     * What has happened to a record, oldest first. 'at' is Y-m-d, or Y-m-d H:i for actions
     * taken in this session. 'changes' is only filled for edits (EDIT and ADMIN_EDIT).
     *
     * @return array<int,array{action:string,at:string,who:string,note:string,changes:array<int,array{label:string,from:string,to:string}>}>
     */
    public static function history(array $row): array
    {
        $sent   = (string) ($row['submitted'] ?? $row['date']);
        $plus   = static fn (int $days): string => date('Y-m-d', strtotime($sent . " +{$days} days"));
        $sender = $row['created_by_name'] !== '' ? $row['created_by_name'] : ($row['type'] === 'COLLECTION' ? $row['contractor_name'] : $row['staff_name']);

        $events = [['action' => 'SENT', 'at' => $sent, 'who' => (string) $sender, 'note' => '']];

        // Sample records: actions that fit their sample status
        $supervisor = 'Penyelia ' . (FwReviewSampleData::ZONES[$row['zone'] ?? ''] ?? 'Zon');
        if ($row['sample_status'] === 'NEEDS_CORRECTION') {
            $events[] = ['action' => 'RETURN', 'at' => $plus(1), 'who' => $supervisor, 'note' => (string) ($row['return_note'] ?? '')];
        }
        if ($row['sample_supported']) {
            $events[] = ['action' => 'SUPPORT', 'at' => $plus(1), 'who' => $supervisor, 'note' => ''];
        }
        if ($row['sample_status'] === 'VERIFIED') {
            $events[] = ['action' => 'VERIFY', 'at' => $plus(2), 'who' => 'Ketua Unit', 'note' => ''];
        }

        foreach (FwReviewSampleData::log((string) $row['reference_no']) as $entry) {
            $events[] = [
                'action' => (string) $entry['action'],
                'at'     => (string) $entry['at'],
                'who'    => implode(' · ', array_filter([$entry['title'], $entry['user_name']])),
                'note'   => (string) $entry['note'],
                'changes' => $entry['changes'] ?? [],
            ];
        }

        return array_map(static fn (array $event): array => $event + ['changes' => []], $events);
    }

    /** Since when the record waits for the next person (Y-m-d): the day it was sent, supported, sent back or corrected. */
    public static function waitingSince(array $row): string
    {
        $steps = array_filter(self::history($row), static fn (array $e): bool => in_array($e['action'], ['SENT', 'SUPPORT', 'RETURN', 'EDIT'], true));

        return substr((string) end($steps)['at'], 0, 10);
    }

    /** The day the collections of a receipt last changed (action MATCH), Y-m-d. */
    public static function lastMatch(array $receipt): string
    {
        $at = array_column(array_filter(FwReviewSampleData::log((string) $receipt['reference_no']), static fn (array $e): bool => $e['action'] === 'MATCH'), 'at');

        return substr((string) ($at === [] ? $receipt['date'] : end($at)), 0, 10);
    }

    /** Save a review action that fwReviewCheck() has accepted. $note = what to correct, or why a flagged record is accepted. */
    public static function save(array $reviewer, array $row, string $action, string $note): void
    {
        FwReviewSampleData::add((string) $row['reference_no'], [
            'level'     => $reviewer['level'],
            'action'    => $action,
            'note'      => $note,
            'at'        => date('Y-m-d H:i'),
            'user_id'   => $reviewer['user_id'],
            'user_name' => $reviewer['name'],
            'title'     => $reviewer['title'] . ($reviewer['trying'] ? ' (cubaan)' : ''),
        ]);
    }

    /**
     * Save the contractor's acknowledgement of a receipt that fwAckBlock() has accepted.
     *
     * SQL later: UPDATE fw_receipt SET acknowledged_by, acknowledged_at, then audit('UPDATED', ...).
     */
    public static function acknowledge(array $row, int $userId, string $userName, string $title): void
    {
        FwReviewSampleData::add((string) $row['reference_no'], [
            'action'    => 'ACKNOWLEDGE',
            'note'      => '',
            'at'        => date('Y-m-d H:i'),
            'user_id'   => $userId,
            'user_name' => $userName,
            'title'     => $title,
        ]);
    }

    /** When and by whom this session acknowledged the receipt, or null (sample data: not known). */
    public static function acknowledgement(array $row): ?array
    {
        $last = null;
        foreach (FwReviewSampleData::log((string) $row['reference_no']) as $entry) {
            if ($entry['action'] === 'ACKNOWLEDGE') {
                $last = $entry;
            } elseif (in_array($entry['action'], ['EDIT', 'ADMIN_EDIT'], true) && empty($entry['values']['acknowledged'] ?? true)) {
                $last = null;   // an edit of the delivery details cleared it
            }
        }

        return $last;
    }

    /**
     * Save an edit that fwEditCheck() has accepted.
     *
     * SQL later, in one transaction: UPDATE fw_collection / fw_receipt (also the status, and clear
     * *_supported_by/at, unless it is already "Disahkan"), then audit('UPDATED', table, id, old, new).
     *
     * @param array<string,mixed>                                        $values  only the fields that changed
     * @param array<int,array{label:string,from:string,to:string}>       $changes the same changes as text
     * @param string                                                     $title   'Pentadbir', or '' for the person who recorded it
     */
    public static function saveEdit(array $row, array $values, array $changes, string $note, int $userId, string $userName, string $title): void
    {
        FwReviewSampleData::add((string) $row['reference_no'], [
            'action'    => $row['status'] === 'VERIFIED' ? 'ADMIN_EDIT' : 'EDIT',
            'values'    => $values,
            'old'       => array_intersect_key($row, $values),
            'changes'   => $changes,
            'note'      => $note,
            'at'        => date('Y-m-d H:i'),
            'user_id'   => $userId,
            'user_name' => $userName,
            'title'     => $title,
        ]);
    }
}
