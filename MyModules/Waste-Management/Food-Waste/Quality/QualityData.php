<?php
declare(strict_types=1);

/**
 * FwQualityData: the compost quality tests (Ujian Kualiti), in fw_quality_test.
 *
 * A test is optional: JKAKS sends a compost sample to a lab (usually SIRIM) about once a year,
 * and only when there is an instruction or a budget. One record = one sample of one centre, with
 * the lab's results and whether the compost passed. A record is linked to the centre and the
 * sample date, not to a composting batch: stock is kept by weight, not by batch.
 *
 * Two limits of the organic fertiliser standard MS 1517 are known: moisture at most 30% and
 * organic matter at least 50%. They are settings (fw_setting QUALITY_MOISTURE_MAX_PCT and
 * QUALITY_ORGANIC_MIN_PCT) that an administrator can change on Senarai Rujukan. A test outside
 * one of them cannot be marked Lulus. The other results (pH, C/N, N, P, K) are kept as the lab
 * gives them, with no limit until JKAKS says which ones apply.
 *
 * The lab report (PDF, optional) is kept in storage/uploads/sisa-makanan/ujian-kualiti/<year>/,
 * outside the public folder; the Lihat page sends it only to signed-in users of this module.
 *
 * New tests get a number from ref_no_counters (ISISA/FW/UJI, one running number per year) in the
 * transaction that saves them, with audit('CREATED'); changes go through update() with the old and
 * new values in the audits table (Record/RecordLog.php). Quality tests are not reviewed by the
 * supervisors.
 */

require_once dirname(__DIR__) . '/Reference/ReferenceData.php';
require_once dirname(__DIR__) . '/Record/RecordLog.php';

final class FwQualityData
{
    private const COUNTER = 'ISISA/FW/UJI';
    private const PREFIX  = 'UJI';

    /** Where the lab reports are kept, under UPLOAD_PATH. */
    public const REPORT_DIR = 'sisa-makanan/ujian-kualiti';

    /** Results: field => [label, unit, lowest, highest]. The order of the form and the Lihat page. */
    public const RESULTS = [
        'moisture_pct'   => ['Kelembapan', '%', 0, 100],
        'organic_pct'    => ['Bahan Organik', '%', 0, 100],
        'ph'             => ['pH', '', 0, 14],
        'cn_ratio'       => ['Nisbah C/N', '', 0, 999.99],
        'nitrogen_pct'   => ['Nitrogen (N)', '%', 0, 100],
        'phosphorus_pct' => ['Fosforus (P)', '%', 0, 100],
        'potassium_pct'  => ['Kalium (K)', '%', 0, 100],
    ];

    /** Fields a change can touch => column. */
    private const COLUMNS = [
        'centre'         => 'facility_id',
        'sample_date'    => 'quality_sample_date',
        'result_date'    => 'quality_result_date',
        'lab'            => 'quality_lab_name',
        'moisture_pct'   => 'quality_moisture_pct',
        'organic_pct'    => 'quality_organic_matter_pct',
        'ph'             => 'quality_ph',
        'cn_ratio'       => 'quality_cn_ratio',
        'nitrogen_pct'   => 'quality_nitrogen_pct',
        'phosphorus_pct' => 'quality_phosphorus_pct',
        'potassium_pct'  => 'quality_potassium_pct',
        'passed'         => 'quality_passed',
        'report'         => 'quality_report_path',
    ];

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $rows = null;

    public static function forget(): void
    {
        self::$rows = null;
    }

    /**
     * Every quality test, oldest number first, with 'first' and 'version' (FwRecordLog::history()).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function rows(): array
    {
        if (self::$rows !== null) {
            return self::$rows;
        }
        $logs = FwRecordLog::byTable('fw_quality_test');
        $num  = static fn (mixed $v): ?float => $v === null ? null : (float) $v;
        $rows = [];
        foreach (db()->query(
            'SELECT q.*, f.facility_code AS centre, u.fullname
             FROM fw_quality_test q
             JOIN facility f    ON f.facility_id = q.facility_id
             LEFT JOIN users u  ON u.users_id = q.created_by
             ORDER BY q.quality_reference_no'
        ) as $r) {
            $id  = (int) $r['fw_quality_test_id'];
            $row = [
                'reference_no'    => (string) $r['quality_reference_no'],
                'centre'          => (string) $r['centre'],
                'sample_date'     => (string) $r['quality_sample_date'],
                'result_date'     => (string) ($r['quality_result_date'] ?? ''),
                'lab'             => (string) $r['quality_lab_name'],
                'moisture_pct'    => $num($r['quality_moisture_pct']),
                'organic_pct'     => $num($r['quality_organic_matter_pct']),
                'ph'              => $num($r['quality_ph']),
                'cn_ratio'        => $num($r['quality_cn_ratio']),
                'nitrogen_pct'    => $num($r['quality_nitrogen_pct']),
                'phosphorus_pct'  => $num($r['quality_phosphorus_pct']),
                'potassium_pct'   => $num($r['quality_potassium_pct']),
                'passed'          => (int) $r['quality_passed'],
                'report'          => $r['quality_report_path'] !== null ? (string) $r['quality_report_path'] : null,
                'created_by'      => $r['created_by'] !== null ? (int) $r['created_by'] : null,
                'created_by_name' => FwRecordLog::name((string) $r['fullname']),
                'created_at'      => substr((string) $r['created_at'], 0, 16),
                'updated_at'      => (string) $r['updated_at'],
                '_table'          => 'fw_quality_test',
                '_id'             => $id,
            ];
            $rows[] = FwRecordLog::history($row, $logs[$id] ?? [], self::COLUMNS);
        }

        return self::$rows = $rows;
    }

    /** One test by its ID, or null. */
    public static function find(string $referenceNo): ?array
    {
        return array_column(self::rows(), null, 'reference_no')[$referenceNo] ?? null;
    }

    // ---------------------------------------------------------------- the MS 1517 limits

    /**
     * The known limits on a sample date ('' = now): field => [highest or null, lowest or null].
     *
     * @return array<string,array{0:?float,1:?float}>
     */
    public static function limits(string $date = ''): array
    {
        return [
            'moisture_pct' => [(float) FwReferenceData::setting('QUALITY_MOISTURE_MAX_PCT', $date), null],
            'organic_pct'  => [null, (float) FwReferenceData::setting('QUALITY_ORGANIC_MIN_PCT', $date)],
        ];
    }

    /** The limit of a result as text ("Tidak melebihi 30%"), or '' when no limit is known. */
    public static function limitText(string $field, string $date = ''): string
    {
        [$max, $min] = self::limits($date)[$field] ?? [null, null];
        $unit = self::RESULTS[$field][1];

        return match (true) {
            $max !== null => 'Tidak melebihi ' . self::number($max) . $unit,
            $min !== null => 'Sekurang-kurangnya ' . self::number($min) . $unit,
            default       => '',
        };
    }

    /**
     * How each result stands against its limit: true = within, false = outside, null = not tested
     * or no limit known.
     *
     * @param array<string,?float> $results field => value
     * @return array<string,?bool>
     */
    public static function checks(array $results, string $date): array
    {
        $out = [];
        foreach (array_keys(self::RESULTS) as $field) {
            [$max, $min] = self::limits($date)[$field] ?? [null, null];
            $value = $results[$field] ?? null;
            $out[$field] = $value === null || ($max === null && $min === null) ? null
                : ($max === null || $value <= $max) && ($min === null || $value >= $min);
        }

        return $out;
    }

    /** The labels of the results outside their limit. */
    public static function outside(array $results, string $date): array
    {
        return array_values(array_map(
            static fn (string $field): string => self::RESULTS[$field][0],
            array_keys(array_filter(self::checks($results, $date), static fn (?bool $ok): bool => $ok === false))
        ));
    }

    /** A result as text: "28.5" (no trailing zeros), or '-' when not tested. */
    public static function number(?float $n): string
    {
        return $n === null ? '-' : rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    }

    // ---------------------------------------------------------------- numbers

    /** What the next reference number would look like (the real one is given out when saving). */
    public static function nextReferenceNo(): string
    {
        $year = (int) date('Y');

        return sprintf('%s-%d-%04d', self::PREFIX, $year, FwReferenceData::nextNumber(self::COUNTER, $year, FwReferenceData::highestNumber('fw_quality_test', 'quality_reference_no', self::PREFIX, $year), false));
    }

    // ---------------------------------------------------------------- saving

    /** The values of the fields as columns (the centre code becomes its ID). */
    private static function columns(array $values): array
    {
        $out = [];
        foreach (array_intersect_key($values, self::COLUMNS) as $field => $value) {
            $out[self::COLUMNS[$field]] = match ($field) {
                'centre'      => FwReferenceData::idOf('centre', (string) $value),
                'result_date' => $value !== '' ? $value : null,
                'passed'      => (int) $value,
                default       => $value,
            };
        }

        return $out;
    }

    /** Record a test. $data: the fields, plus created_by. Returns its reference number. */
    public static function create(array $data): string
    {
        $refNo = FwReferenceData::transaction(static function () use ($data): string {
            $year  = (int) date('Y');
            $refNo = sprintf('%s-%d-%04d', self::PREFIX, $year, FwReferenceData::nextNumber(self::COUNTER, $year, FwReferenceData::highestNumber('fw_quality_test', 'quality_reference_no', self::PREFIX, $year), true));
            $id    = FwReferenceData::insert('fw_quality_test', ['quality_reference_no' => $refNo] + self::columns($data) + ['created_by' => $data['created_by'] ?? currentUserId()]);
            audit('CREATED', 'fw_quality_test', $id, null, ['reference_no' => $refNo] + array_intersect_key($data, self::COLUMNS));

            return $refNo;
        });
        self::forget();

        return $refNo;
    }

    /** Save a change (Record/RecordPages.php, fwRecordSave): UPDATE and its history in one transaction. */
    public static function update(array $row, array $entry): void
    {
        FwReferenceData::transaction(static function () use ($row, $entry): void {
            FwReferenceData::update('fw_quality_test', 'fw_quality_test_id', $row['_id'], self::columns($entry['values']));
            FwRecordLog::add('fw_quality_test', $row['_id'], $entry);
        });
        self::forget();
    }

    // ---------------------------------------------------------------- the lab report (PDF)

    /** Move an uploaded PDF (already checked) into storage. @return string the path kept in the database */
    public static function storeReport(string $tmp, string $name): string
    {
        $rel = self::REPORT_DIR . '/' . date('Y');
        $dir = UPLOAD_PATH . '/' . $rel;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Folder laporan makmal tidak dapat dibuat.');
        }
        $file = date('Ymd') . '-' . bin2hex(random_bytes(4)) . '-' . $name;   // unique, and keeps the lab's file name
        if (!move_uploaded_file($tmp, $dir . '/' . $file)) {
            throw new RuntimeException('Laporan makmal tidak dapat disimpan.');
        }

        return $rel . '/' . $file;
    }

    /** The real file of a path kept in the database, or null when it is missing or outside the report folder. */
    public static function reportFile(?string $rel): ?string
    {
        if ($rel === null || !str_starts_with($rel, self::REPORT_DIR . '/')) {
            return null;
        }
        $base = realpath(UPLOAD_PATH . '/' . self::REPORT_DIR);
        $file = realpath(UPLOAD_PATH . '/' . $rel);
        if ($base === false || $file === false || !is_file($file) || !str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $file;
    }

    public static function deleteReport(?string $rel): void
    {
        $file = self::reportFile($rel);
        if ($file !== null) {
            @unlink($file);
        }
    }

    /** The file name as the lab gave it (without the date and random part added when storing). */
    public static function reportName(?string $rel): string
    {
        return $rel === null ? '' : (preg_replace('/^\d{8}-[0-9a-f]{8}-/', '', basename($rel)) ?? basename($rel));
    }
}
