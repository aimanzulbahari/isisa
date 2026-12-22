<?php
declare(strict_types=1);

/**
 * FwRequestData: the compost requests (Permohonan Kompos, URS C6), in fw_compost_request.
 *
 * Communities, community gardens and councillors (MPP) ask for compost:
 *   Mohon   (REQUEST_NEW)  the request is recorded;
 *   Hantar  (REQUEST_SENT) a compost centre is chosen and the compost is being prepared or sent;
 *   Selesai (REQUEST_DONE) the compost was handed over: a free distribution is recorded in
 *                          Stok & Agihan (fw_stock_movement.fw_compost_request_id), so the centre's
 *                          stock goes down (C6.6). stock_no, delivered_kg and delivered_date come
 *                          from that movement; they are not stored twice.
 *
 * New requests get a number from ref_no_counters (ISISA/FW/MHN, one running number per year) in the
 * transaction that saves them, with audit('CREATED'); changes go through update() with the old and
 * new values in the audits table (Record/RecordLog.php).
 */

require_once dirname(__DIR__) . '/Stock/StockData.php';

final class FwRequestData
{
    private const COUNTER = 'ISISA/FW/MHN';

    /** Statuses (C6.6). code => [label, badge] */
    public const STATUSES = [
        'REQUEST_NEW'  => ['Mohon', 'warning'],
        'REQUEST_SENT' => ['Hantar', 'info'],
        'REQUEST_DONE' => ['Selesai', 'success'],
    ];

    /** Fields a change can touch => column. */
    private const COLUMNS = [
        'date'            => 'request_date',
        'applicant'       => 'request_applicant_name',
        'applicant_type'  => 'ref_fw_applicant_type_id',
        'applicant_other' => 'request_applicant_type_other',
        'quantity_kg'     => 'request_quantity_kg',
        'needed_date'     => 'request_needed_date',
        'memo'            => 'request_memo_text',
        'note'            => 'request_note',
        'centre'          => 'facility_id',
        'status'          => 'ref_status_id',
    ];

    /** Shown in the history but read from the linked stock movement. */
    private const FROM_STOCK = ['stock_no' => 1, 'delivered_kg' => 1, 'delivered_date' => 1];

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $rows = null;

    public static function forget(): void
    {
        self::$rows = null;
    }

    /** All requests, oldest number first. */
    public static function rows(): array
    {
        if (self::$rows !== null) {
            return self::$rows;
        }
        $logs = FwRecordLog::byTable('fw_compost_request');
        $rows = [];
        foreach (db()->query(
            'SELECT q.fw_compost_request_id, q.request_reference_no, q.request_date, q.request_applicant_name, t.ref_fw_applicant_type_code AS type,
                    q.request_applicant_type_other, q.request_quantity_kg, q.request_needed_date, q.request_memo_text, q.request_note,
                    f.facility_code AS centre, s.ref_status_code AS status, m.stock_reference_no, m.stock_weight_kg, m.stock_date,
                    q.created_by, u.fullname, q.created_at, q.updated_at
             FROM fw_compost_request q
             JOIN ref_fw_applicant_type t ON t.ref_fw_applicant_type_id = q.ref_fw_applicant_type_id
             JOIN ref_status s            ON s.ref_status_id = q.ref_status_id
             LEFT JOIN facility f         ON f.facility_id = q.facility_id
             LEFT JOIN fw_stock_movement m ON m.fw_stock_movement_id = (
                 SELECT MAX(x.fw_stock_movement_id) FROM fw_stock_movement x WHERE x.fw_compost_request_id = q.fw_compost_request_id)
             LEFT JOIN users u            ON u.users_id = q.created_by
             ORDER BY q.request_reference_no'
        ) as $r) {
            $id  = (int) $r['fw_compost_request_id'];
            $row = [
                'reference_no'    => (string) $r['request_reference_no'],
                'date'            => (string) $r['request_date'],
                'applicant'       => (string) $r['request_applicant_name'],
                'applicant_type'  => (string) $r['type'],
                'applicant_other' => (string) ($r['request_applicant_type_other'] ?? ''),
                'quantity_kg'     => (float) $r['request_quantity_kg'],
                'needed_date'     => (string) $r['request_needed_date'],
                'memo'            => (string) ($r['request_memo_text'] ?? ''),
                'note'            => (string) ($r['request_note'] ?? ''),
                'centre'          => (string) ($r['centre'] ?? ''),
                'status'          => (string) $r['status'],
                'stock_no'        => (string) ($r['stock_reference_no'] ?? ''),
                'delivered_kg'    => $r['stock_weight_kg'] !== null ? (float) $r['stock_weight_kg'] : null,
                'delivered_date'  => (string) ($r['stock_date'] ?? ''),
                'created_by'      => $r['created_by'] !== null ? (int) $r['created_by'] : null,
                'created_by_name' => FwRecordLog::name((string) $r['fullname']),
                'created_at'      => substr((string) $r['created_at'], 0, 16),
                'updated_at'      => (string) $r['updated_at'],
                '_table'          => 'fw_compost_request',
                '_id'             => $id,
            ];
            $rows[] = FwRecordLog::history($row, $logs[$id] ?? [], self::COLUMNS + self::FROM_STOCK);
        }

        return self::$rows = $rows;
    }

    /** Labels of every applicant type, as renamed on "Senarai Rujukan" (also switched-off ones). */
    public static function typeLabels(): array
    {
        return FwReferenceData::labels('applicant_type');
    }

    /** Applicant types offered in the form: the active ones, plus $keep (the type of a request being edited). */
    public static function typeOptions(array $keep = []): array
    {
        return FwReferenceData::active('applicant_type', $keep);
    }

    /** The applicant type as text (with what was typed for "Lain-lain"). */
    public static function typeText(array $r): string
    {
        $label = self::typeLabels()[$r['applicant_type']] ?? '-';

        return $r['applicant_type'] === 'OTHERS' && $r['applicant_other'] !== '' ? $label . ' (' . $r['applicant_other'] . ')' : $label;
    }

    /**
     * Compost each centre has promised: requests at Hantar, not handed over yet. $except = a request
     * to leave out (what is promised to the others).
     *
     * @return array<string,float> centre => kg
     */
    public static function promised(string $except = ''): array
    {
        $kg = array_fill_keys(array_keys(FwReferenceData::centres()), 0.0);
        foreach (self::rows() as $r) {
            if ($r['status'] === 'REQUEST_SENT' && isset($kg[$r['centre']]) && $r['reference_no'] !== $except) {
                $kg[$r['centre']] = round($kg[$r['centre']] + (float) $r['quantity_kg'], 2);
            }
        }

        return $kg;
    }

    /** What the next reference number would look like (the real one is given out when saving). */
    public static function nextReferenceNo(): string
    {
        $year = (int) date('Y');

        return sprintf('MHN-%d-%04d', $year, FwReferenceData::nextNumber(self::COUNTER, $year, FwReferenceData::highestNumber('fw_compost_request', 'request_reference_no', 'MHN', $year), false));
    }

    /** The values of the fields as columns (codes become IDs). */
    private static function columns(array $values): array
    {
        $out = [];
        foreach (array_intersect_key($values, self::COLUMNS) as $field => $value) {
            $out[self::COLUMNS[$field]] = match ($field) {
                'applicant_type' => FwReferenceData::itemId('applicant_type', (string) $value),
                'centre'         => $value !== '' ? FwReferenceData::idOf('centre', (string) $value) : null,
                'status'         => FwReferenceData::statusId((string) $value),
                'applicant_other', 'memo', 'note' => $value !== '' && $value !== null ? (string) $value : null,
                default          => $value,
            };
        }

        return $out;
    }

    /** Record a request. $data: the fields, plus created_by. Returns its reference number. */
    public static function create(array $data): string
    {
        $refNo = FwReferenceData::transaction(static function () use ($data): string {
            $year  = (int) date('Y');
            $refNo = sprintf('MHN-%d-%04d', $year, FwReferenceData::nextNumber(self::COUNTER, $year, FwReferenceData::highestNumber('fw_compost_request', 'request_reference_no', 'MHN', $year), true));
            $id    = FwReferenceData::insert('fw_compost_request', ['request_reference_no' => $refNo] + self::columns($data) + ['created_by' => $data['created_by'] ?? currentUserId()]);
            audit('CREATED', 'fw_compost_request', $id, null, ['reference_no' => $refNo] + array_intersect_key($data, self::COLUMNS));

            return $refNo;
        });
        self::forget();

        return $refNo;
    }

    /** Save a change (Record/RecordPages.php, fwRecordSave): UPDATE and its history in one transaction. */
    public static function update(array $row, array $entry): void
    {
        FwReferenceData::transaction(static function () use ($row, $entry): void {
            FwReferenceData::update('fw_compost_request', 'fw_compost_request_id', $row['_id'], self::columns($entry['values']));
            FwRecordLog::add('fw_compost_request', $row['_id'], $entry);
        });
        self::forget();
    }
}
