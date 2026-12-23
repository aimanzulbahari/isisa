<?php
declare(strict_types=1);

/**
 * FwReferenceData: the lists and limits of the module, read from and written to the database.
 *
 * Shared tables (main-db/jadual_dikongsi.sql), read only here:
 *   facility (type COMPOST_CENTRE), contractor_company, ref_area_section.
 * Lists an administrator manages on "Senarai Rujukan" (URS D13):
 *   ref_fw_premise_type, ref_fw_reject_reason, ref_fw_applicant_type, fw_field_staff,
 *   vehicle, fw_compost_machine, and the limits in fw_setting.
 *
 * The pages use CODES, never database IDs: PK01 for a centre, KT01 for a contractor, S06 for a
 * section, the code of a list item, the registration number of a vehicle, the machine code.
 * Codes never change, so old records keep working; only the label can be renamed. A centre
 * staff member has no code column, so the pages call him / her "FS" + the ID (FS01 = ID 1).
 *
 * Items are never deleted: a switched-off item (ref_status NOT_ACTIVE) is no longer offered in
 * the forms, but records that use it still show its label.
 *
 * Every change is written with the portal's audit() in the same transaction. Next to the
 * changed columns, new_values holds "_list" (which list) and "_what" (the line shown in the
 * page's change history), and for the limits also "_note" (the reason given).
 *
 * Results are kept for the rest of the request; every write clears them.
 */
require_once dirname(__DIR__) . '/Record/Format.php';   // dates and percentages as text, for every page

final class FwReferenceData
{
    /** The lists that can be managed. key => [title, what the forms call it, advice (optional)] */
    public const LISTS = [
        'premise_type'   => ['Jenis Premis', 'Borang Premis'],
        'reject_reason'  => ['Sebab Ditolak', 'Borang Penerimaan'],
        'applicant_type' => ['Jenis Pemohon', 'Borang Permohonan Kompos'],
        'centre_staff'   => ['Petugas Pusat', 'Borang Penerimaan', 'Petugas bertukar? Tambah nama baharu dan matikan nama lama. Jika nama lama ditukar, rekod lama turut memaparkan nama baharu.'],
    ];

    /** The table of each list: [table, ID column, code column (null = "FS" + ID), label column]. */
    private const LIST_TABLES = [
        'premise_type'   => ['ref_fw_premise_type', 'ref_fw_premise_type_id', 'ref_fw_premise_type_code', 'ref_fw_premise_type_description'],
        'reject_reason'  => ['ref_fw_reject_reason', 'ref_fw_reject_reason_id', 'ref_fw_reject_reason_code', 'ref_fw_reject_reason_description'],
        'applicant_type' => ['ref_fw_applicant_type', 'ref_fw_applicant_type_id', 'ref_fw_applicant_type_code', 'ref_fw_applicant_type_description'],
        'centre_staff'   => ['fw_field_staff', 'fw_field_staff_id', null, 'staff_name'],
    ];

    /** Records with more than a name, managed on the same page. key => [title, what the forms call it, advice] */
    public const RECORDS = [
        'vehicle' => ['Kenderaan Kontraktor', 'Rekod Kutipan dan Kemasukan Harian', 'Kenderaan baharu terus ditawarkan kepada kontraktornya. Kapasiti digunakan untuk menyemak berat kutipan. Kenderaan yang dijual atau rosak dimatikan, bukan dipadam.'],
        'machine' => ['Mesin Kompos', 'Rekod Pengkomposan', 'Mesin dikenal pasti dengan kodnya, jadi kod tidak boleh diubah. Mesin yang tidak lagi digunakan dimatikan.'],
    ];

    /**
     * The limits shown on the page. key => [label, default, min, max, unit, help]
     * The values live in fw_setting; the default is used only when a key is missing there.
     * Values are the module's proposals until JKAKS sets them (F3, F4, F31, F32).
     */
    public const SETTINGS = [
        'RECEIPT_DIFF_PCT'         => ['Beza penerimaan berbanding kutipan', 5, 0, 50, '%', 'Melebihi had ini, penjelasan wajib pada borang Penerimaan.'],
        'YIELD_MIN_PCT'            => ['Julat rujukan kadar hasil: minimum', 20, 0, 99, '%', 'Kadar hasil kompos di luar julat ialah nota, bukan ralat.'],
        'YIELD_MAX_PCT'            => ['Julat rujukan kadar hasil: maksimum', 40, 1, 100, '%', 'Purata yang disebut JKAKS: 2.5 kg sisa menghasilkan 0.8 kg kompos (32%).'],
        'COLLECTION_DEADLINE_DAYS' => ['Tarikh akhir hantar rekod kutipan', 1, 0, 7, 'hari', 'Rekod yang dihantar lebih lewat daripada ini selepas tarikh kutipan ditanda lewat.'],
        'UNUSUAL_RATIO'            => ['Berat kutipan luar biasa (gandaan berat biasa premis)', 3, 2, 10, '×', 'Lebih daripada gandaan ini, atau kurang daripada berat biasa dibahagi gandaan ini, ditanda untuk disemak. Berat biasa ialah nilai tengah kutipan premis yang disahkan.'],
        'QUALITY_MOISTURE_MAX_PCT' => ['Ujian kualiti: kelembapan maksimum', 30, 1, 100, '%', 'Kompos yang lebih lembap daripada had ini tidak boleh ditanda Lulus. Had piawaian baja organik MS 1517: 30%.'],
        'QUALITY_ORGANIC_MIN_PCT'  => ['Ujian kualiti: bahan organik minimum', 50, 0, 99, '%', 'Kompos dengan bahan organik kurang daripada had ini tidak boleh ditanda Lulus. Had piawaian baja organik MS 1517: 50%.'],
    ];

    /** Audit table name => list key, for the change history. */
    private const LOG_TABLES = [
        'ref_fw_premise_type'   => 'premise_type',
        'ref_fw_reject_reason'  => 'reject_reason',
        'ref_fw_applicant_type' => 'applicant_type',
        'fw_field_staff'        => 'centre_staff',
        'vehicle'               => 'vehicle',
        'fw_compost_machine'    => 'machine',
        'fw_setting'            => 'settings',
        'user_assignment'       => 'supervisor',   // Review/ZoneData.php
    ];

    /** @var array<string,mixed> results already read in this request */
    private static array $cache = [];

    private static function cached(string $key, callable $read): mixed
    {
        if (!array_key_exists($key, self::$cache)) {
            self::$cache[$key] = $read();
        }

        return self::$cache[$key];
    }

    /**
     * The dates of the made-up records, while the database holds them: database/sample/fw_data_contoh.sql
     * adds fw_setting SAMPLE_DATA = 'from/to'. Null on a server loaded without them.
     *
     * @return array{0:string,1:string}|null
     */
    public static function sampleDates(): ?array
    {
        return self::cached('sample', static function (): ?array {
            $value = db()->query("SELECT setting_value FROM fw_setting WHERE setting_key = 'SAMPLE_DATA' AND ref_status_id = 1 LIMIT 1")->fetchColumn();

            return is_string($value) && preg_match('#^(\d{4}-\d{2}-\d{2})/(\d{4}-\d{2}-\d{2})$#', $value, $m) ? [$m[1], $m[2]] : null;
        });
    }

    /** The notice about the made-up records (lists, reports, PDF and Excel), or null when there are none. */
    public static function sampleNote(): ?string
    {
        $dates = self::sampleDates();

        return $dates === null ? null : sprintf('Sistem ini masih mengandungi data contoh bertarikh %s hingga %s. Angkanya rekaan, bukan angka sebenar JKAKS, jadi jangan gunakannya untuk urusan rasmi.', fwDate('j M Y', $dates[0]), fwDate('j M Y', $dates[1]));
    }

    /** Forget what was read, after a change. */
    public static function forget(): void
    {
        self::$cache = [];
    }

    /**
     * Run $work in a transaction, or inside the caller's when one is already open (so that, for
     * example, a request marked Selesai and the stock movement it creates are saved together).
     */
    public static function transaction(callable $work): mixed
    {
        $pdo = db();
        if ($pdo->inTransaction()) {
            return $work($pdo);
        }
        $pdo->beginTransaction();
        try {
            $out = $work($pdo);
            $pdo->commit();

            return $out;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Insert one row. Returns its ID. @param array<string,mixed> $cols column => value */
    public static function insert(string $table, array $cols): int
    {
        db()->prepare(sprintf('INSERT INTO %s (%s) VALUES (%s)', $table, implode(', ', array_keys($cols)), implode(', ', array_fill(0, count($cols), '?'))))
            ->execute(array_values($cols));

        return (int) db()->lastInsertId();
    }

    /** Update one row by its ID column, with updated_by. Does nothing when $cols is empty. */
    public static function update(string $table, string $idCol, int $id, array $cols): void
    {
        if ($cols === []) {
            return;
        }
        db()->prepare(sprintf('UPDATE %s SET %s, updated_by = ? WHERE %s = ?', $table, implode(', ', array_map(static fn (string $c): string => "{$c} = ?", array_keys($cols))), $idCol))
            ->execute([...array_values($cols), currentUserId(), $id]);
    }

    /** The highest running number of a year in a reference column (KMP-2026-0130 => 130). */
    public static function highestNumber(string $table, string $column, string $prefix, int $year): int
    {
        $start = strlen($prefix) + 7;   // "KMP-" + "2026-"
        $stmt  = db()->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING({$column}, {$start}) AS UNSIGNED)), 0) FROM {$table} WHERE {$column} LIKE ?");
        $stmt->execute([$prefix . '-' . $year . '-%']);

        return (int) $stmt->fetchColumn();
    }

    // ------------------------------------------------------------------ statuses

    /** The ref_status ID of a status code, e.g. ACTIVE. */
    public static function statusId(string $code): int
    {
        $ids = self::cached('status', static fn (): array => db()->query('SELECT ref_status_code, ref_status_id FROM ref_status')->fetchAll(PDO::FETCH_KEY_PAIR));
        if (!isset($ids[$code])) {
            throw new RuntimeException("Status {$code} tiada dalam ref_status. Jalankan migrasi Sisa Makanan.");
        }

        return (int) $ids[$code];
    }

    // ------------------------------------------------------------------ reference numbers

    /**
     * A running number from the portal's ref_no_counters (prefix + year), never below $highest
     * (the highest number already in the record table). $take = false: only what the next number
     * would be, for the form. $take = true: give it out; call it inside the transaction that
     * inserts the record, so two people saving at once never get the same number.
     */
    public static function nextNumber(string $prefix, int $year, int $highest, bool $take): int
    {
        if (!$take) {
            $stmt = db()->prepare('SELECT last_no FROM ref_no_counters WHERE prefix = ? AND year = ?');
            $stmt->execute([$prefix, $year]);

            return max((int) $stmt->fetchColumn(), $highest) + 1;
        }
        db()->prepare(
            'INSERT INTO ref_no_counters (prefix, year, last_no) VALUES (?, ?, LAST_INSERT_ID(? + 1))
             ON DUPLICATE KEY UPDATE last_no = LAST_INSERT_ID(GREATEST(last_no, ?) + 1)'
        )->execute([$prefix, $year, $highest, $highest]);

        return (int) db()->lastInsertId();
    }

    // ------------------------------------------------------------------ shared tables (read only)

    /** Active compost centres. @return array<string,string> code => name */
    public static function centres(): array
    {
        return self::cached('centres', static fn (): array => db()->query(
            "SELECT f.facility_code, f.facility_name
             FROM facility f
             JOIN ref_facility_type t ON t.ref_facility_type_id = f.ref_facility_type_id
             JOIN ref_status s ON s.ref_status_id = f.ref_status_id
             WHERE t.ref_facility_type_code = 'COMPOST_CENTRE' AND s.ref_status_code = 'ACTIVE'
             ORDER BY f.facility_code"
        )->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /**
     * Active food-waste collection contractors. contractor_company is shared with other modules
     * (Sisa Binaan keeps McSynergy, its MRF operator, there), so only companies of the type
     * FOOD_WASTE_COLLECTION are offered here.
     *
     * @return array<string,string> code => name
     */
    public static function contractors(): array
    {
        return self::cached('contractors', static fn (): array => db()->query(
            "SELECT c.contractor_company_code, c.contractor_company_name
             FROM contractor_company c
             JOIN ref_status s ON s.ref_status_id = c.ref_status_id
             JOIN ref_contractor_type t ON t.ref_contractor_type_id = c.ref_contractor_type_id
             WHERE s.ref_status_code = 'ACTIVE' AND t.ref_contractor_type_code = 'FOOD_WASTE_COLLECTION'
             ORDER BY c.contractor_company_code"
        )->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /**
     * Active area sections of Shah Alam, in the order of the JKAKS report: Seksyen by number,
     * then U by number, then the ones in no zone (Sungai Buloh).
     *
     * @return array<string,string> code => name
     */
    public static function sections(): array
    {
        return self::cached('sections', static fn (): array => db()->query(
            "SELECT a.ref_area_section_code, a.ref_area_section_name
             FROM ref_area_section a
             JOIN ref_status s ON s.ref_status_id = a.ref_status_id
             WHERE s.ref_status_code = 'ACTIVE'
             ORDER BY a.zone_id IS NULL, LEFT(a.ref_area_section_code, 1),
                      CAST(SUBSTRING(a.ref_area_section_code, 2) AS UNSIGNED), a.ref_area_section_code"
        )->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /** The database ID of a code in a shared table, or null. $kind: centre, contractor, section. */
    public static function idOf(string $kind, string $code): ?int
    {
        [$table, $idCol, $codeCol] = match ($kind) {
            'centre'     => ['facility', 'facility_id', 'facility_code'],
            'contractor' => ['contractor_company', 'contractor_company_id', 'contractor_company_code'],
            'section'    => ['ref_area_section', 'ref_area_section_id', 'ref_area_section_code'],
        };
        $ids = self::cached('ids_' . $kind, static fn (): array => db()->query("SELECT {$codeCol}, {$idCol} FROM {$table}")->fetchAll(PDO::FETCH_KEY_PAIR));

        return isset($ids[$code]) ? (int) $ids[$code] : null;
    }

    // ------------------------------------------------------------------ lists (Senarai Rujukan)

    /** The page code of a row: its code column, or "FS" + ID for centre staff. */
    private static function codeOf(string $list, array $row): string
    {
        $codeCol = self::LIST_TABLES[$list][2];

        return $codeCol !== null ? (string) $row['code'] : sprintf('FS%02d', (int) $row['id']);
    }

    /** IDs of the rows of $table that were added on the page (they have a CREATED audit). @return array<int,true> */
    private static function addedIds(string $table): array
    {
        return self::cached('added_' . $table, static function () use ($table): array {
            $stmt = db()->prepare("SELECT DISTINCT auditable_id FROM audits WHERE auditable_type = :t AND event = 'CREATED'");
            $stmt->execute(['t' => $table]);

            return array_fill_keys(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)), true);
        });
    }

    /**
     * Every item of a list, in the order it was added, with "Lain-lain" (OTHERS) last.
     *
     * @return array<string,array{label:string,active:bool,added:bool,id:int}>
     */
    public static function items(string $list): array
    {
        return self::cached('items_' . $list, static function () use ($list): array {
            [$table, $idCol, $codeCol, $labelCol] = self::LIST_TABLES[$list];
            $code  = $codeCol !== null ? "t.{$codeCol} AS code," : '';
            $rows  = db()->query(
                "SELECT t.{$idCol} AS id, {$code} t.{$labelCol} AS label, s.ref_status_code AS status
                 FROM {$table} t JOIN ref_status s ON s.ref_status_id = t.ref_status_id
                 ORDER BY t.{$idCol}"
            )->fetchAll();
            $added = self::addedIds($table);

            $out = [];
            foreach ($rows as $r) {
                $out[self::codeOf($list, $r)] = [
                    'label'  => (string) $r['label'],
                    'active' => $r['status'] === 'ACTIVE',
                    'added'  => isset($added[(int) $r['id']]),
                    'id'     => (int) $r['id'],
                ];
            }
            if (isset($out['OTHERS'])) {
                $others = $out['OTHERS'];
                unset($out['OTHERS']);
                $out['OTHERS'] = $others;
            }

            return $out;
        });
    }

    /** Labels of every item, active or not: for showing records and for filters. @return array<string,string> code => label */
    public static function labels(string $list): array
    {
        return array_map(static fn (array $i): string => $i['label'], self::items($list));
    }

    /**
     * The items offered in a form: the active ones, plus the ones a record being edited already uses.
     *
     * @param string[] $keep codes to offer even when switched off
     * @return array<string,string> code => label
     */
    public static function active(string $list, array $keep = []): array
    {
        $out = [];
        foreach (self::items($list) as $code => $i) {
            if ($i['active'] || in_array($code, $keep, true)) {
                $out[$code] = $i['label'];
            }
        }

        return $out;
    }

    /** The database ID of a list item, or null. */
    public static function itemId(string $list, string $code): ?int
    {
        return self::items($list)[$code]['id'] ?? null;
    }

    /**
     * Add an item, or rename or switch one. $values: label and / or active.
     * $code: the code of a new item (ignored for centre staff, who get "FS" + the new ID).
     */
    public static function setItem(string $list, string $code, array $values, string $what): void
    {
        [$table, $idCol, $codeCol, $labelCol] = self::LIST_TABLES[$list];
        $item = self::items($list)[$code] ?? null;
        $pdo  = db();
        $pdo->beginTransaction();
        try {
            $meta = ['_list' => $list, '_what' => $what];
            if ($item === null) {
                $cols = [$labelCol => $values['label'], 'created_by' => currentUserId(), 'ref_status_id' => self::statusId('ACTIVE')];
                if ($codeCol !== null) {
                    $cols = [$codeCol => $code] + $cols;
                }
                $pdo->prepare(sprintf('INSERT INTO %s (%s) VALUES (%s)', $table, implode(', ', array_keys($cols)), implode(', ', array_fill(0, count($cols), '?'))))
                    ->execute(array_values($cols));
                audit('CREATED', $table, (int) $pdo->lastInsertId(), null, $cols + $meta);
            } else {
                $old = [$labelCol => $item['label'], 'ref_status_id' => self::statusId($item['active'] ? 'ACTIVE' : 'NOT_ACTIVE')];
                $new = [
                    $labelCol       => $values['label'] ?? $item['label'],
                    'ref_status_id' => self::statusId(($values['active'] ?? $item['active']) ? 'ACTIVE' : 'NOT_ACTIVE'),
                ];
                $pdo->prepare("UPDATE {$table} SET {$labelCol} = ?, ref_status_id = ?, updated_by = ? WHERE {$idCol} = ?")
                    ->execute([$new[$labelCol], $new['ref_status_id'], currentUserId(), $item['id']]);
                audit('UPDATED', $table, $item['id'], $old, $new + $meta);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::forget();
    }

    // ------------------------------------------------------------------ vehicles and machines

    /**
     * Every vehicle or machine, active or not.
     * vehicle: registration no => contractor (code), type, capacity_kg
     * machine: machine code => centre (code)
     *
     * @return array<string,array<string,mixed>> code => fields + active + added + id
     */
    public static function records(string $kind): array
    {
        return self::cached('records_' . $kind, static function () use ($kind): array {
            if ($kind === 'vehicle') {
                $rows  = db()->query(
                    'SELECT v.vehicle_id AS id, v.vehicle_registration_no AS code, c.contractor_company_code AS contractor,
                            v.vehicle_type AS type, v.vehicle_capacity_kg AS capacity_kg, s.ref_status_code AS status
                     FROM vehicle v
                     JOIN contractor_company c ON c.contractor_company_id = v.contractor_company_id
                     JOIN ref_status s ON s.ref_status_id = v.ref_status_id
                     ORDER BY v.vehicle_id'
                )->fetchAll();
                $added = self::addedIds('vehicle');
            } else {
                $rows  = db()->query(
                    'SELECT m.fw_compost_machine_id AS id, m.machine_code AS code, f.facility_code AS centre, s.ref_status_code AS status
                     FROM fw_compost_machine m
                     JOIN facility f ON f.facility_id = m.facility_id
                     JOIN ref_status s ON s.ref_status_id = m.ref_status_id
                     ORDER BY f.facility_code, m.machine_code'
                )->fetchAll();
                $added = self::addedIds('fw_compost_machine');
            }

            $out = [];
            foreach ($rows as $r) {
                $fields = $kind === 'vehicle'
                    ? ['contractor' => (string) $r['contractor'], 'type' => (string) $r['type'], 'capacity_kg' => (int) $r['capacity_kg']]
                    : ['centre' => (string) $r['centre']];
                $out[(string) $r['code']] = $fields + ['active' => $r['status'] === 'ACTIVE', 'added' => isset($added[(int) $r['id']]), 'id' => (int) $r['id']];
            }

            return $out;
        });
    }

    /** Add, change or switch a vehicle or a machine. $values: any of its fields and / or active. */
    public static function setRecord(string $kind, string $code, array $values, string $what): void
    {
        $record = self::records($kind)[$code] ?? null;
        $table  = $kind === 'vehicle' ? 'vehicle' : 'fw_compost_machine';
        $idCol  = $kind === 'vehicle' ? 'vehicle_id' : 'fw_compost_machine_id';
        $merged = array_replace($record ?? ['active' => true], $values);
        $cols   = $kind === 'vehicle'
            ? [
                'vehicle_registration_no' => $code,
                'vehicle_type'            => (string) $merged['type'],
                'vehicle_capacity_kg'     => (int) $merged['capacity_kg'],
                'contractor_company_id'   => self::idOf('contractor', (string) $merged['contractor']),
            ]
            : [
                'machine_code' => $code,
                'facility_id'  => self::idOf('centre', (string) $merged['centre']),
            ];
        $cols['ref_status_id'] = self::statusId($merged['active'] ? 'ACTIVE' : 'NOT_ACTIVE');
        $meta = ['_list' => $kind, '_what' => $what];

        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($record === null) {
                $cols['created_by'] = currentUserId();
                $pdo->prepare(sprintf('INSERT INTO %s (%s) VALUES (%s)', $table, implode(', ', array_keys($cols)), implode(', ', array_fill(0, count($cols), '?'))))
                    ->execute(array_values($cols));
                audit('CREATED', $table, (int) $pdo->lastInsertId(), null, $cols + $meta);
            } else {
                $old = $kind === 'vehicle'
                    ? ['vehicle_type' => $record['type'], 'vehicle_capacity_kg' => $record['capacity_kg']]
                    : [];
                $old['ref_status_id'] = self::statusId($record['active'] ? 'ACTIVE' : 'NOT_ACTIVE');
                $set = array_intersect_key($cols, $old);
                $pdo->prepare(sprintf('UPDATE %s SET %s, updated_by = ? WHERE %s = ?', $table, implode(', ', array_map(static fn (string $c): string => "{$c} = ?", array_keys($set))), $idCol))
                    ->execute([...array_values($set), currentUserId(), $record['id']]);
                audit('UPDATED', $table, $record['id'], $old, $set + $meta);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::forget();
    }

    /** Title of a list or a kind of record, for the change history. */
    public static function title(string $list): string
    {
        return match ($list) {
            'settings'   => 'Had Semakan',
            'supervisor' => 'Penyelia Zon',
            default      => self::LISTS[$list][0] ?? self::RECORDS[$list][0] ?? $list,
        };
    }

    // ------------------------------------------------------------------ limits (fw_setting)

    /**
     * Every value a limit has had, oldest first. 'from' is the first date it is for ('' = from the
     * start). Also used by the form scripts (fw-limits.js).
     *
     * @return array<int,array{0:string,1:int}> [from, value]
     */
    public static function periods(string $key): array
    {
        $all = self::cached('settings', static function (): array {
            $out = [];
            foreach (db()->query('SELECT setting_key, setting_effective_from, setting_value FROM fw_setting ORDER BY setting_key, setting_effective_from')->fetchAll() as $r) {
                $out[$r['setting_key']][] = [(string) $r['setting_effective_from'], (int) $r['setting_value']];
            }

            return $out;
        });
        $periods = $all[$key] ?? [['', (int) (self::SETTINGS[$key][1] ?? 0)]];
        $periods[0][0] = '';   // the first value is for every older record too

        return $periods;
    }

    /** The value of a limit on a date (Y-m-d), or now. */
    public static function setting(string $key, string $date = ''): int
    {
        $value = 0;
        foreach (self::periods($key) as [$from, $limit]) {
            if ($date === '' || $from <= $date) {
                $value = $limit;
            }
        }

        return $value;
    }

    /** @return array<string,int> key => value now, for the limits on the page */
    public static function settings(): array
    {
        $out = [];
        foreach (array_keys(self::SETTINGS) as $key) {
            $out[$key] = self::setting($key);
        }

        return $out;
    }

    /** Change some limits, for records dated today or later. A second change on the same day replaces the first. */
    public static function setSettings(array $values, string $what, string $note): void
    {
        $now   = self::settings();
        $today = date('Y-m-d');
        $pdo   = db();
        $pdo->beginTransaction();
        try {
            $find = $pdo->prepare('SELECT fw_setting_id FROM fw_setting WHERE setting_key = ? AND setting_effective_from = ?');
            foreach ($values as $key => $value) {
                $find->execute([$key, $today]);
                $id = $find->fetchColumn();
                if ($id !== false) {
                    $pdo->prepare('UPDATE fw_setting SET setting_value = ?, updated_by = ? WHERE fw_setting_id = ?')->execute([(string) $value, currentUserId(), $id]);
                } else {
                    $pdo->prepare('INSERT INTO fw_setting (setting_key, setting_value, setting_effective_from, setting_description, created_by, ref_status_id) VALUES (?, ?, ?, ?, ?, ?)')
                        ->execute([$key, (string) $value, $today, self::SETTINGS[$key][0], currentUserId(), self::statusId('ACTIVE')]);
                    $id = $pdo->lastInsertId();
                }
                audit('UPDATED', 'fw_setting', (int) $id, ['setting_value' => (string) $now[$key]], ['setting_value' => (string) $value, 'setting_effective_from' => $today, '_list' => 'settings', '_what' => $what, '_note' => $note]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::forget();
    }

    // ------------------------------------------------------------------ change history

    /**
     * Changes made on "Senarai Rujukan", newest first ($list = '' for all).
     *
     * @return array<int,array{list:string,what:string,at:string,user_name:string,note?:string}>
     */
    public static function log(string $list = '', int $limit = 100): array
    {
        $types = array_keys($list === '' ? self::LOG_TABLES : array_filter(self::LOG_TABLES, static fn (string $l): bool => $l === $list));
        $stmt  = db()->prepare(sprintf(
            'SELECT a.new_values, a.created_at, u.fullname
             FROM audits a LEFT JOIN users u ON u.users_id = a.user_id
             WHERE a.auditable_type IN (%s)
             ORDER BY a.audit_id DESC
             LIMIT %d',
            implode(', ', array_fill(0, count($types), '?')),
            $limit * 4
        ));
        $stmt->execute($types);

        $out  = [];
        $seen = [];
        foreach ($stmt->fetchAll() as $r) {
            $new = json_decode((string) $r['new_values'], true);
            if (!is_array($new) || !isset($new['_what'], $new['_list'])) {
                continue;   // a change made outside this page
            }
            // Shared tables (user_assignment, vehicle) are also changed by other modules, for example
            // Sisa Binaan linking a McSynergy account: show only this page's own lists
            if (!in_array($new['_list'], $list === '' ? array_values(self::LOG_TABLES) : [$list], true)) {
                continue;
            }
            // One change of several limits is one line, not one per limit
            $key = $new['_list'] . '|' . $r['created_at'] . '|' . $new['_what'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $name  = trim((string) $r['fullname']);
            $out[] = [
                'list'      => (string) $new['_list'],
                'what'      => (string) $new['_what'],
                'at'        => substr((string) $r['created_at'], 0, 16),
                'user_name' => $name !== '' && ($name === mb_strtoupper($name) || $name === mb_strtolower($name)) ? properName($name) : $name,
            ] + (isset($new['_note']) ? ['note' => (string) $new['_note']] : []);
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }
}
