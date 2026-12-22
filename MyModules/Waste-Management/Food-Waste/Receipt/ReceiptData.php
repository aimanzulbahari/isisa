<?php
declare(strict_types=1);

/**
 * FwReceiptData: the receipts at the compost centres (Penerimaan), in fw_receipt and
 * fw_receipt_reject_reason.
 *
 * Rows have the shape the pages were built with, with CODES rather than IDs: reference_no, date,
 * centre, contractor, ticket_no, received_kg, rejected_kg, reasons (codes), reason_other,
 * explanation, staff (FS01 = fw_field_staff 1), acknowledged, submitted, status, supported,
 * created_by, created_by_name, created_at, updated_at, _table / _id, edited_by / version / zone
 * (Review/ReviewLog.php), and from rows(): collected_kg, diff_pct, ticket_twice.
 *
 * A receipt is compared with the collections of the same contractor, centre and date. The
 * reference number (TRM-2026-00456, format not final) comes from ref_no_counters, one running
 * number per year, like the collections.
 */

require_once __DIR__ . '/../Collection/CollectionData.php';

final class FwReceiptData
{
    private const COUNTER = 'ISISA/FW/TRM';   // ref_no_counters.prefix, with the year

    /** Field name => column, for the fields a form can set (the reject reasons are a child table). */
    private const COLUMNS = [
        'date'         => 'receipt_date',
        'centre'       => 'facility_id',
        'contractor'   => 'contractor_company_id',
        'ticket_no'    => 'receipt_ticket_no',
        'received_kg'  => 'receipt_weight_kg',
        'rejected_kg'  => 'receipt_rejected_kg',
        'reason_other' => 'receipt_reject_reason_other',
        'explanation'  => 'receipt_difference_note',
        'staff'        => 'fw_field_staff_id',
    ];

    private static ?array $base = null;
    private static ?array $rows = null;

    /** Forget what was read, after a change. */
    public static function forget(): void
    {
        self::$base = self::$rows = null;
    }

    /** Above this difference with the collections, an explanation is required (C3.8, RECEIPT_DIFF_PCT). $date = date received, '' = the limit now. */
    public static function diffPct(string $date = ''): int
    {
        return FwReferenceData::setting('RECEIPT_DIFF_PCT', $date);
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
        return FwReferenceData::labels('reject_reason');
    }

    /** Reject reasons offered in the form: the active ones, plus $keep (those of a receipt being edited). */
    public static function reasonOptions(array $keep = []): array
    {
        return FwReferenceData::active('reject_reason', $keep);
    }

    /** Names of every field staff member (also switched-off ones, for old records). */
    public static function staffLabels(): array
    {
        return FwReferenceData::labels('centre_staff');
    }

    /** Field staff offered in the form: the active ones, plus $keep (the one of a receipt being edited). */
    public static function staffOptions(array $keep = []): array
    {
        return FwReferenceData::active('centre_staff', $keep);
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
     * All collections grouped by date + centre + contractor, in one pass.
     *
     * @return array<string,array{count:int,kg:float,rows:array<int,array<string,mixed>>}>
     */
    public static function collectionIndex(): array
    {
        $premises = array_column(FwPremiseData::rows(), 'name', 'reference_no');
        $index    = [];
        foreach (FwCollectionData::rows() as $c) {
            $key = $c['date'] . '|' . $c['centre'] . '|' . $c['contractor'];
            $index[$key] ??= ['count' => 0, 'kg' => 0.0, 'rows' => []];
            $index[$key]['count']++;
            $index[$key]['kg'] = round($index[$key]['kg'] + $c['weight_kg'], 2);
            $index[$key]['rows'][] = ['reference_no' => $c['reference_no'], 'premise' => $premises[$c['premise']] ?? '-', 'weight_kg' => (float) $c['weight_kg']];
        }

        return $index;
    }

    /**
     * The receipts as stored, with their review details (without the comparison with the collections).
     *
     * @return array<int,array<string,mixed>>
     */
    private static function currentRows(): array
    {
        if (self::$base !== null) {
            return self::$base;
        }
        $rows = db()->query(
            "SELECT r.fw_receipt_id, r.receipt_reference_no, r.receipt_date, f.facility_code AS centre,
                    k.contractor_company_code AS contractor, r.receipt_ticket_no, r.receipt_weight_kg, r.receipt_rejected_kg,
                    r.receipt_reject_reason_other, r.receipt_difference_note, r.fw_field_staff_id, r.receipt_acknowledged_at,
                    r.receipt_supported_at, s.ref_status_code AS status, r.created_by, u.fullname AS created_by_name,
                    r.created_at, r.updated_at,
                    (SELECT GROUP_CONCAT(x.ref_fw_reject_reason_code ORDER BY x.ref_fw_reject_reason_id SEPARATOR ',')
                     FROM fw_receipt_reject_reason rr JOIN ref_fw_reject_reason x ON x.ref_fw_reject_reason_id = rr.ref_fw_reject_reason_id
                     WHERE rr.fw_receipt_id = r.fw_receipt_id) AS reasons
             FROM fw_receipt r
             JOIN facility f           ON f.facility_id = r.facility_id
             JOIN contractor_company k ON k.contractor_company_id = r.contractor_company_id
             JOIN ref_status s         ON s.ref_status_id = r.ref_status_id
             LEFT JOIN users u         ON u.users_id = r.created_by
             ORDER BY r.fw_receipt_id"
        )->fetchAll();

        return self::$base = array_map(static fn (array $r): array => FwReviewLog::apply([
            'reference_no'    => (string) $r['receipt_reference_no'],
            'date'            => (string) $r['receipt_date'],
            'centre'          => (string) $r['centre'],
            'contractor'      => (string) $r['contractor'],
            'ticket_no'       => (string) ($r['receipt_ticket_no'] ?? ''),
            'received_kg'     => (float) $r['receipt_weight_kg'],
            'rejected_kg'     => (float) $r['receipt_rejected_kg'],
            'reasons'         => $r['reasons'] !== null ? explode(',', (string) $r['reasons']) : [],
            'reason_other'    => (string) ($r['receipt_reject_reason_other'] ?? ''),
            'explanation'     => (string) ($r['receipt_difference_note'] ?? ''),
            'staff'           => sprintf('FS%02d', (int) $r['fw_field_staff_id']),
            'acknowledged'    => $r['receipt_acknowledged_at'] !== null,
            'submitted'       => substr((string) $r['created_at'], 0, 10),
            'status'          => (string) $r['status'],
            'supported'       => $r['receipt_supported_at'] !== null,
            'created_by'      => $r['created_by'] !== null ? (int) $r['created_by'] : null,
            'created_by_name' => FwRecordLog::name((string) $r['created_by_name']),
            'created_at'      => substr((string) $r['created_at'], 0, 16),
            'updated_at'      => (string) $r['updated_at'],
            '_table'          => 'fw_receipt',
            '_id'             => (int) $r['fw_receipt_id'],
        ]), $rows);
    }

    /**
     * All receipts. Each row also gets the matched collection weight, the difference in %, and
     * whether its ticket is used twice.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function rows(): array
    {
        if (self::$rows !== null) {
            return self::$rows;
        }
        $rows = self::currentRows();

        $tickets = [];
        foreach ($rows as $r) {
            if ($r['ticket_no'] !== '') {
                $key = $r['centre'] . '|' . mb_strtolower($r['ticket_no']);
                $tickets[$key] = ($tickets[$key] ?? 0) + 1;
            }
        }

        $index = self::collectionIndex();

        return self::$rows = array_map(static function (array $r) use ($tickets, $index): array {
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
        foreach (FwCollectionData::rows() as $c) {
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

    /** The highest number of this year's receipts (TRM-2026-00536 => 536). */
    private static function highestNumber(int $year): int
    {
        $stmt = db()->prepare('SELECT COALESCE(MAX(CAST(SUBSTRING(receipt_reference_no, 10) AS UNSIGNED)), 0) FROM fw_receipt WHERE receipt_reference_no LIKE ?');
        $stmt->execute(["TRM-{$year}-%"]);

        return (int) $stmt->fetchColumn();
    }

    /** What the next reference number would look like (the real one is given out when saving). */
    public static function nextReferenceNo(): string
    {
        $year = (int) date('Y');

        return sprintf('TRM-%d-%05d', $year, FwReferenceData::nextNumber(self::COUNTER, $year, self::highestNumber($year), false));
    }

    /**
     * The values of the fields as columns (codes become IDs). Also used for edits
     * (Review/ReviewLog.php): with $id, changed reject reasons are saved too, and an edit that
     * clears 'acknowledged' clears the contractor's acknowledgement.
     */
    public static function columns(array $values, ?int $id = null): array
    {
        $out = [];
        foreach (array_intersect_key($values, self::COLUMNS) as $field => $value) {
            $out[self::COLUMNS[$field]] = match ($field) {
                'centre'     => FwReferenceData::idOf('centre', (string) $value),
                'contractor' => FwReferenceData::idOf('contractor', (string) $value),
                'staff'      => FwReferenceData::itemId('centre_staff', (string) $value) ?? throw new RuntimeException("Petugas {$value} tiada."),
                'ticket_no', 'reason_other', 'explanation' => (string) $value !== '' ? (string) $value : null,
                default      => $value,
            };
        }
        if ($id !== null && array_key_exists('reasons', $values)) {
            self::saveReasons($id, (array) $values['reasons']);
        }
        if (array_key_exists('acknowledged', $values) && !$values['acknowledged']) {
            $out += ['receipt_acknowledged_by' => null, 'receipt_acknowledged_at' => null];
        }

        return $out;
    }

    /** Replace the reject reasons of a receipt. */
    private static function saveReasons(int $id, array $codes): void
    {
        $pdo = db();
        $pdo->prepare('DELETE FROM fw_receipt_reject_reason WHERE fw_receipt_id = ?')->execute([$id]);
        $insert = $pdo->prepare('INSERT INTO fw_receipt_reject_reason (fw_receipt_id, ref_fw_reject_reason_id, created_by) VALUES (?, ?, ?)');
        foreach (array_unique($codes) as $code) {
            $insert->execute([$id, FwReferenceData::itemId('reject_reason', (string) $code) ?? throw new RuntimeException("Sebab {$code} tiada."), currentUserId()]);
        }
    }

    /** Record a receipt. $data: the fields, plus created_by. Returns its reference number. */
    public static function create(array $data): string
    {
        $pdo  = db();
        $year = (int) date('Y');
        $pdo->beginTransaction();
        try {
            $refNo = sprintf('TRM-%d-%05d', $year, FwReferenceData::nextNumber(self::COUNTER, $year, self::highestNumber($year), true));
            $cols  = ['receipt_reference_no' => $refNo] + self::columns($data) + [
                'created_by'    => $data['created_by'] ?? currentUserId(),
                'ref_status_id' => FwReferenceData::statusId('UNDER_REVIEW'),   // waits for the zone supervisor (D2)
            ];
            $pdo->prepare(sprintf('INSERT INTO fw_receipt (%s) VALUES (%s)', implode(', ', array_keys($cols)), implode(', ', array_fill(0, count($cols), '?'))))
                ->execute(array_values($cols));
            $id = (int) $pdo->lastInsertId();
            self::saveReasons($id, (array) ($data['reasons'] ?? []));
            $fields = array_intersect_key($data, self::COLUMNS + ['reasons' => true]);
            $fields['reasons'] = implode(',', (array) ($data['reasons'] ?? []));
            audit('CREATED', 'fw_receipt', $id, null, ['reference_no' => $refNo] + $fields);
            FwCollectionData::relink();
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        FwCollectionData::forget();

        return $refNo;
    }
}
