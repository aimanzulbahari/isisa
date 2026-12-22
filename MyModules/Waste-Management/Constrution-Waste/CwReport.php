<?php
declare(strict_types=1);

/**
 * CwReport: the monthly reports of the MRF Sisa Binaan (run by McSynergy), kept in the database.
 *
 * The pages work on one array per month, the "record". all() and find() build it from the tables;
 * save() writes it back in one transaction, together with the month's trips when they changed.
 * A month with no row yet (nothing sent or saved) comes back as a blank record at step 0.
 *
 * The record:
 *   month 'YYYY-MM', step 0 to 6, draft, returned, note (why it was returned), verified, imported, amended
 *   trips      the month's trip count, or null
 *   types, sources  [code => [tonnes, trips|null]], or null before anything was sent
 *   original   McSynergy's figures when the report was sent ['trips', 'types', 'sources'], or null
 *   materials  [code => tonnes|null] (what left the MRF), or null; materials_example: made-up figures
 *   submitted_at 'Y-m-d H:i' or null; explanation (McSynergy's, for the warnings)
 *   attachment ['name', 'size' (null when the file is missing), 'path'] the PDF, or null
 *   trip_file  ['name', 'size', 'sheet', 'at', 'count'] or null (months before trip files)
 *   corrections  list of ['id' (trip code), 'before', 'after' (null: removed), 'reason', 'who', 'at']
 *   summary    PPKP's summary for the committee (see CwSummary.php), or null
 *   recon      ['at', 'items' (see cwReconChecks), 'explain' [code => text]], or null
 *   log        list of ['what', 'who', 'at']; cwLog() also adds 'role' and 'user'
 *   version    changes on every save, so a form opened before somebody else's change is refused
 *   db         the row's id, or null
 * Log lines and corrections that came from the database have a 'db' key; save() inserts the others.
 *
 * Tables: cw_monthly_report; cw_report_figure (one row per waste type, per source, and one with
 * neither for the month's trip count); cw_report_material; cw_report_summary; cw_recon_check;
 * cw_report_log; cw_trip; cw_trip_correction. The ref_cw_* lists give the codes.
 *
 * McSynergy's PDF is kept in storage/uploads/sisa-binaan/<month>/ (storage/ is closed to browsers;
 * the month page sends the file after checking who asks).
 */

require_once __DIR__ . '/CwReference.php';

final class CwReport
{
    public const FACILITY_CODE = 'MRF01';   // its name comes from the facility table (facilityName)
    public const OPERATOR = 'McSynergy';
    public const PDF_DIR = 'sisa-binaan';   // inside UPLOAD_PATH
    private const ACTIVE = 1;

    /** The report is due within this many days after the month ends: on or before the 7th (JKAKS, 17 Dec 2026). */
    public const DAYS_TO_SUBMIT = 7;

    /** Waste types in the order of the committee paper (section J); same codes as ref_cw_waste_type. */
    public const TYPES = [
        'PNP'      => 'Sisa P&P',
        'INDUSTRI' => 'Sisa industri',
        'KAYU'     => 'Sisa kayu',
    ];

    /** Waste sources (committee paper section K); same codes as ref_cw_source. */
    public const SOURCES = CwReference::SOURCES;

    /** What leaves the MRF, by material (still a proposal); same codes as ref_cw_material. code => [name, recovered?] */
    public const MATERIALS = [
        'BATU'    => ['Batu', true],
        'BESI'    => ['Besi', true],
        'PLASTIK' => ['Plastik', true],
        'KOTAK'   => ['Kotak', true],
        'KAYU'    => ['Kayu', true],
        'LUPUS'   => ['Sisa pelupusan', false],
    ];

    /** list => [table, id column, code column] */
    private const REFS = [
        'type'     => ['ref_cw_waste_type', 'ref_cw_waste_type_id', 'ref_cw_waste_type_code'],
        'source'   => ['ref_cw_source', 'ref_cw_source_id', 'ref_cw_source_code'],
        'material' => ['ref_cw_material', 'ref_cw_material_id', 'ref_cw_material_code'],
        'area'     => ['ref_cw_area', 'ref_cw_area_id', 'ref_cw_area_code'],
        'panel'    => ['ref_cw_panel_contractor', 'ref_cw_panel_contractor_id', 'panel_code'],
    ];

    /** @var array<string,array<string,mixed>>|null */
    private static ?array $all = null;
    /** @var array<string,list<array<string,mixed>>> month => trips */
    private static array $trips = [];
    /** @var array<string,array<int,string>> list => id => code */
    private static array $codes = [];
    private static ?int $facility = null;

    // ---------------------------------------------------------------- reading

    /** Every month from the first report to last month, oldest first. @return array<string,array<string,mixed>> */
    public static function all(): array
    {
        if (self::$all !== null) {
            return self::$all;
        }
        $st = db()->prepare(
            'SELECT r.*, (SELECT MAX(l.cw_report_log_id) FROM cw_report_log l WHERE l.cw_monthly_report_id = r.cw_monthly_report_id) AS last_log
               FROM cw_monthly_report r
              WHERE r.facility_id = ? AND r.ref_status_id = ?
              ORDER BY r.report_month'
        );
        $st->execute([self::facilityId(), self::ACTIVE]);
        $saved = [];
        $byId  = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rec = self::fromRow($row);
            $saved[$rec['month']] = $rec;
            $byId[$rec['db']] = $rec['month'];
        }
        if ($byId !== []) {
            self::addChildren($saved, $byId);
        }

        $last = date('Y-m', strtotime('first day of last month'));
        $out  = [];
        for ($ym = $saved !== [] ? min(array_key_first($saved), $last) : $last; $ym <= $last; $ym = self::nextMonth($ym)) {
            $out[$ym] = $saved[$ym] ?? self::blank($ym);
        }

        return self::$all = $out;
    }

    public static function find(string $ym): ?array
    {
        return self::all()[$ym] ?? null;
    }

    /** The trips of a month that are still counted (not removed), in trip-code order. @return list<array<string,mixed>> */
    public static function trips(string $ym): array
    {
        if (isset(self::$trips[$ym])) {
            return self::$trips[$ym];
        }
        $id = self::find($ym)['db'] ?? null;
        if ($id === null) {
            return [];
        }
        $st = db()->prepare('SELECT * FROM cw_trip WHERE cw_monthly_report_id = ? AND trip_is_removed = 0 AND ref_status_id = ? ORDER BY trip_code');
        $st->execute([$id, self::ACTIVE]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $t) {
            $out[] = [
                'id'     => $t['trip_code'],
                'row'    => (int) $t['file_row_no'],
                'date'   => $t['trip_date'],
                'type'   => self::codeOf('type', $t['ref_cw_waste_type_id']),
                'plate'  => $t['vehicle_plate_no'],
                'kg'     => (int) $t['trip_weight_kg'],
                'area'   => self::codeOf('area', $t['ref_cw_area_id']),
                'remark' => (string) ($t['trip_remark'] ?? ''),
                'source' => self::codeOf('source', $t['ref_cw_source_id']),
                'panel'  => self::codeOf('panel', $t['ref_cw_panel_contractor_id']),
            ];
        }

        return self::$trips[$ym] = $out;
    }

    /** How many counted trips use each area and each panel contractor. @return array{areas:array<string,int>,panel:array<string,int>} */
    public static function tripUses(): array
    {
        $out = ['areas' => [], 'panel' => []];
        foreach (['areas' => ['ref_cw_area_id', 'area'], 'panel' => ['ref_cw_panel_contractor_id', 'panel']] as $key => [$col, $list]) {
            $rows = db()->query("SELECT `{$col}`, COUNT(*) FROM cw_trip WHERE trip_is_removed = 0 AND `{$col}` IS NOT NULL GROUP BY `{$col}`")->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($rows as $id => $n) {
                $out[$key][(string) self::codeOf($list, $id)] = (int) $n;
            }
        }

        return $out;
    }

    public static function nextMonth(string $ym): string
    {
        return date('Y-m', strtotime($ym . '-01 +1 month'));
    }

    /** @return array<string,mixed> */
    public static function blank(string $ym): array
    {
        return [
            'month' => $ym, 'step' => 0, 'draft' => false, 'returned' => false, 'note' => '', 'verified' => false, 'imported' => false, 'amended' => false,
            'trips' => null, 'types' => null, 'sources' => null, 'original' => null, 'materials' => null, 'materials_example' => false,
            'submitted_at' => null, 'attachment' => null, 'trip_file' => null, 'corrections' => [], 'explanation' => '', 'summary' => null,
            'recon' => null, 'log' => [], 'version' => 'baru', 'db' => null,
        ];
    }

    /** @return array<string,mixed> */
    private static function fromRow(array $row): array
    {
        $path = $row['report_pdf_path'];

        return array_replace(self::blank($row['report_month']), [
            'db'           => (int) $row['cw_monthly_report_id'],
            'step'         => (int) $row['report_step'],
            'draft'        => (int) $row['report_is_draft'] === 1,
            'returned'     => (int) $row['report_is_returned'] === 1,
            'note'         => (string) ($row['report_return_note'] ?? ''),
            'verified'     => (int) $row['report_is_verified'] === 1,
            'imported'     => (int) $row['report_is_imported'] === 1,
            'amended'      => (int) $row['report_is_amended'] === 1,
            'submitted_at' => self::minute($row['report_submitted_at']),
            'attachment'   => $path !== null ? self::pdfInfo((string) $path) : null,
            'trip_file'    => $row['trip_file_name'] !== null ? ['name' => $row['trip_file_name'], 'size' => (int) $row['trip_file_size'], 'sheet' => '', 'at' => '', 'count' => 0] : null,
            'explanation'  => (string) ($row['report_explanation'] ?? ''),
            'version'      => ($row['last_log'] ?? '0') . '.' . strtotime((string) ($row['updated_at'] ?? $row['created_at'])),
        ]);
    }

    /** Figures, materials, summary, reconciliation, history, corrections and trip-file counts. */
    private static function addChildren(array &$recs, array $byId): void
    {
        $pdo = db();
        $in  = implode(',', array_map('intval', array_keys($byId)));
        $ym  = static fn (array $row): string => $byId[(int) $row['cw_monthly_report_id']];
        $num = static fn ($v): ?float => $v !== null ? round((float) $v, 2) : null;
        $int = static fn ($v): ?int => $v !== null ? (int) $v : null;

        // Figures: current values, and McSynergy's original values
        $orig = [];
        foreach ($pdo->query("SELECT * FROM cw_report_figure WHERE cw_monthly_report_id IN ({$in}) AND ref_status_id = 1 ORDER BY ref_cw_waste_type_id, ref_cw_source_id") as $f) {
            $m = $ym($f);
            if ($f['ref_cw_waste_type_id'] === null && $f['ref_cw_source_id'] === null) {
                $recs[$m]['trips']    = $int($f['figure_trip_count']);
                $orig[$m]['trips']    = $int($f['figure_original_trip_count']);
                $orig[$m]['has']      = ($orig[$m]['has'] ?? false) || $f['figure_original_trip_count'] !== null;
                continue;
            }
            [$key, $code] = $f['ref_cw_waste_type_id'] !== null ? ['types', self::codeOf('type', $f['ref_cw_waste_type_id'])] : ['sources', self::codeOf('source', $f['ref_cw_source_id'])];
            $recs[$m][$key][$code] = [$num($f['figure_tonnes']), $int($f['figure_trip_count'])];
            $orig[$m][$key][$code] = [$num($f['figure_original_tonnes']), $int($f['figure_original_trip_count'])];
            $orig[$m]['has']       = ($orig[$m]['has'] ?? false) || $f['figure_original_tonnes'] !== null;
        }
        foreach ($orig as $m => $o) {
            if ($o['has']) {
                $recs[$m]['original'] = ['trips' => $o['trips'] ?? null, 'types' => $o['types'] ?? null, 'sources' => $o['sources'] ?? null];
            }
        }

        // What left the MRF
        $sample = self::sampleMonths();
        foreach ($pdo->query("SELECT * FROM cw_report_material WHERE cw_monthly_report_id IN ({$in}) AND ref_status_id = 1") as $row) {
            $m = $ym($row);
            $recs[$m]['materials'] ??= array_fill_keys(array_values(self::codes('material')), null);
            $recs[$m]['materials'][self::codeOf('material', $row['ref_cw_material_id'])] = $num($row['material_tonnes']);
            $recs[$m]['materials_example'] = $sample !== null && $m >= $sample[0] && $m <= $sample[1];
        }

        // PPKP's summary
        foreach ($pdo->query(
            "SELECT s.*, w.fullname AS written_name, u.fullname AS edited_name
               FROM cw_report_summary s
               LEFT JOIN users w ON w.users_id = s.summary_written_by
               LEFT JOIN users u ON u.users_id = s.updated_by
              WHERE s.cw_monthly_report_id IN ({$in}) AND s.ref_status_id = 1"
        ) as $s) {
            $edits = (int) $s['summary_edit_count'];
            $recs[$ym($s)]['summary'] = [
                'text' => $s['summary_text'], 'issues' => (string) ($s['summary_issues'] ?? ''), 'actions' => (string) ($s['summary_actions'] ?? ''),
                'by' => $s['written_name'] ?? 'PPKP', 'at' => self::minute($s['summary_written_at']), 'edits' => $edits,
            ] + ($edits > 0 ? ['edited_by' => $s['edited_name'] ?? 'PPKP', 'edited_at' => self::minute($s['updated_at'] ?? $s['summary_written_at'])] : []);
        }

        // Reconciliation
        $passed = [1 => true, 0 => false, 2 => 'note'];
        foreach ($pdo->query("SELECT * FROM cw_recon_check WHERE cw_monthly_report_id IN ({$in}) AND ref_status_id = 1 ORDER BY cw_recon_check_id") as $c) {
            $m = $ym($c);
            $recs[$m]['recon'] ??= ['at' => self::minute($c['checked_at']), 'items' => [], 'explain' => []];
            $recs[$m]['recon']['items'][] = ['code' => $c['check_code'], 'ok' => $c['check_is_passed'] !== null ? $passed[(int) $c['check_is_passed']] : null, 'name' => $c['check_name'], 'text' => $c['check_text']];
            if ($c['check_explanation'] !== null) {
                $recs[$m]['recon']['explain'][$c['check_code']] = $c['check_explanation'];
            }
        }

        // History
        foreach ($pdo->query(
            "SELECT l.*, u.fullname FROM cw_report_log l LEFT JOIN users u ON u.users_id = l.users_id
              WHERE l.cw_monthly_report_id IN ({$in}) AND l.ref_status_id = 1 ORDER BY l.logged_at, l.cw_report_log_id"
        ) as $l) {
            $who = implode(', ', array_filter([(string) ($l['log_role'] ?? ''), (string) ($l['fullname'] ?? '')], static fn (string $s): bool => $s !== ''));
            $recs[$ym($l)]['log'][] = ['what' => $l['log_text'], 'who' => $who !== '' ? $who : 'Sistem', 'at' => self::minute($l['logged_at']), 'db' => (int) $l['cw_report_log_id']];
        }

        // Single-trip corrections
        foreach ($pdo->query(
            "SELECT c.*, t.trip_code, t.cw_monthly_report_id, u.fullname
               FROM cw_trip_correction c JOIN cw_trip t ON t.cw_trip_id = c.cw_trip_id LEFT JOIN users u ON u.users_id = c.corrected_by
              WHERE t.cw_monthly_report_id IN ({$in}) AND c.ref_status_id = 1 ORDER BY c.cw_trip_correction_id"
        ) as $c) {
            $recs[$ym($c)]['corrections'][] = [
                'id' => $c['trip_code'], 'before' => json_decode($c['value_before'], true),
                'after' => $c['value_after'] !== null ? json_decode($c['value_after'], true) : null,
                'reason' => $c['correction_reason'], 'who' => (string) ($c['fullname'] ?? ''), 'at' => self::minute($c['corrected_at']), 'db' => (int) $c['cw_trip_correction_id'],
            ];
        }

        // The trip file: how many trips it had (removed ones too) and when they were saved
        foreach ($pdo->query("SELECT cw_monthly_report_id, COUNT(*) AS n, MAX(created_at) AS at FROM cw_trip WHERE cw_monthly_report_id IN ({$in}) GROUP BY cw_monthly_report_id") as $row) {
            $m = $ym($row);
            if ($recs[$m]['trip_file'] !== null) {
                $recs[$m]['trip_file']['count'] = (int) $row['n'];
                $recs[$m]['trip_file']['at']    = (string) self::minute($row['at']);
            }
        }
    }

    // ---------------------------------------------------------------- saving

    /**
     * Write a record back in one transaction.
     *
     * @param list<array<string,mixed>>|null $trips the month's trips after the change, or null when they did not change
     * @param bool $newFile the trips come from a new trip file: they replace every earlier trip of
     *                      the month and its corrections (the history keeps the correction lines)
     */
    public static function save(array $r, ?array $trips = null, bool $newFile = false): void
    {
        $pdo  = db();
        $user = currentUserId();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM cw_monthly_report WHERE facility_id = ? AND report_month = ? FOR UPDATE');
            $st->execute([self::facilityId(), $r['month']]);
            $old = $st->fetch(PDO::FETCH_ASSOC) ?: null;

            $sent = (string) ($r['submitted_at'] ?? '');
            $cols = [
                'report_step'         => (int) $r['step'],
                'report_is_draft'     => (int) $r['draft'],
                'report_is_returned'  => (int) $r['returned'],
                'report_return_note'  => $r['note'] !== '' ? $r['note'] : null,
                'trip_file_name'      => $r['trip_file']['name'] ?? null,
                'trip_file_size'      => isset($r['trip_file']) ? (int) $r['trip_file']['size'] : null,
                'report_pdf_path'     => $r['attachment']['path'] ?? null,
                'report_explanation'  => $r['explanation'] !== '' ? $r['explanation'] : null,
                'report_is_declared'  => $r['step'] >= 1 ? 1 : ($r['draft'] ? 0 : (int) ($old['report_is_declared'] ?? 0)),
                'report_submitted_at' => $sent !== '' ? $sent . ':00' : null,
                'report_submitted_by' => $old !== null && self::minute($old['report_submitted_at']) === ($sent !== '' ? $sent : null) ? $old['report_submitted_by'] : ($sent !== '' ? $user : null),
                'report_is_verified'  => (int) $r['verified'],
                'report_is_amended'   => (int) $r['amended'],
                'report_is_imported'  => (int) $r['imported'],
            ];
            $what = implode(' | ', array_column(array_filter($r['log'], static fn (array $l): bool => !isset($l['db'])), 'what'));

            if ($old === null) {
                $all = ['report_month' => $r['month'], 'facility_id' => self::facilityId()] + $cols + ['created_by' => $user, 'ref_status_id' => self::ACTIVE];
                $pdo->prepare('INSERT INTO cw_monthly_report (`' . implode('`, `', array_keys($all)) . '`) VALUES (' . implode(', ', array_fill(0, count($all), '?')) . ')')->execute(array_values($all));
                $id = (int) $pdo->lastInsertId();
                audit('CREATED', 'cw_monthly_report', $id, null, $cols + ['report_month' => $r['month'], '_what' => $what]);
            } else {
                $id   = (int) $old['cw_monthly_report_id'];
                $sets = implode(', ', array_map(static fn (string $c): string => "`{$c}` = ?", array_keys($cols)));
                $pdo->prepare("UPDATE cw_monthly_report SET {$sets}, updated_by = ?, updated_at = NOW() WHERE cw_monthly_report_id = ?")
                    ->execute([...array_values($cols), $user, $id]);
                audit('UPDATED', 'cw_monthly_report', $id, array_intersect_key($old, $cols), $cols + ['_what' => $what]);
            }

            self::saveFigures($pdo, $id, $r, $user);
            self::saveMaterials($pdo, $id, $r['materials'], $user);
            self::saveSummary($pdo, $id, $r['summary'], $user);
            self::saveRecon($pdo, $id, $r['recon'], $user);
            if ($trips !== null) {
                self::saveTrips($pdo, $id, $trips, $newFile, $user);
            }

            $log = $pdo->prepare('INSERT INTO cw_report_log (cw_monthly_report_id, log_text, users_id, log_role, logged_at, created_by) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($r['log'] as $l) {
                if (!isset($l['db'])) {
                    $log->execute([$id, mb_substr($l['what'], 0, 2000), $l['user'] ?? $user, $l['role'] ?? null, $l['at'] . ':00', $user]);
                }
            }

            $tripId = $pdo->prepare('SELECT cw_trip_id FROM cw_trip WHERE cw_monthly_report_id = ? AND trip_code = ?');
            $fix    = $pdo->prepare('INSERT INTO cw_trip_correction (cw_trip_id, value_before, value_after, correction_reason, corrected_by, corrected_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($r['corrections'] as $c) {
                if (isset($c['db'])) {
                    continue;
                }
                $tripId->execute([$id, $c['id']]);
                $tid = $tripId->fetchColumn();
                if ($tid === false) {
                    throw new RuntimeException('Trip ' . $c['id'] . ' tiada untuk pembetulan.');
                }
                $fix->execute([(int) $tid, json_encode($c['before'], JSON_UNESCAPED_UNICODE), $c['after'] !== null ? json_encode($c['after'], JSON_UNESCAPED_UNICODE) : null, $c['reason'], $user, $c['at'] . ':00', $user]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        } finally {
            self::$all   = null;
            self::$trips = [];
        }
    }

    /** One row per type, per source, and one for the month's trip count; updated in place. */
    private static function saveFigures(PDO $pdo, int $id, array $r, ?int $user): void
    {
        $want = [];
        foreach (['types' => 'type', 'sources' => 'source'] as $key => $list) {
            foreach ($r[$key] ?? [] as $code => [$tonnes, $count]) {
                $o = $r['original'][$key][$code] ?? [null, null];
                $want[$list . ':' . $code] = [$list === 'type' ? self::idOf('type', $code) : null, $list === 'source' ? self::idOf('source', $code) : null, $tonnes, $count, $o[0], $o[1]];
            }
        }
        if ($r['types'] !== null || $r['trips'] !== null) {
            $want['total'] = [null, null, null, $r['trips'], null, $r['original']['trips'] ?? null];
        }

        $have = [];
        $st = $pdo->prepare('SELECT * FROM cw_report_figure WHERE cw_monthly_report_id = ?');
        $st->execute([$id]);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $key = $f['ref_cw_waste_type_id'] !== null ? 'type:' . self::codeOf('type', $f['ref_cw_waste_type_id'])
                : ($f['ref_cw_source_id'] !== null ? 'source:' . self::codeOf('source', $f['ref_cw_source_id']) : 'total');
            $have[$key] = $f;
        }

        $insert = $pdo->prepare('INSERT INTO cw_report_figure (cw_monthly_report_id, ref_cw_waste_type_id, ref_cw_source_id, figure_tonnes, figure_trip_count, figure_original_tonnes, figure_original_trip_count, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $update = $pdo->prepare('UPDATE cw_report_figure SET figure_tonnes = ?, figure_trip_count = ?, figure_original_tonnes = ?, figure_original_trip_count = ?, updated_by = ?, updated_at = NOW() WHERE cw_report_figure_id = ?');
        $same   = static fn ($a, $b): bool => $a === null || $b === null ? $a === $b : abs((float) $a - (float) $b) < 0.005;
        foreach ($want as $key => [$type, $source, $t, $n, $ot, $on]) {
            $f = $have[$key] ?? null;
            if ($f === null) {
                $insert->execute([$id, $type, $source, $t, $n, $ot, $on, $user]);
            } elseif (!$same($f['figure_tonnes'], $t) || !$same($f['figure_trip_count'], $n) || !$same($f['figure_original_tonnes'], $ot) || !$same($f['figure_original_trip_count'], $on)) {
                $update->execute([$t, $n, $ot, $on, $user, (int) $f['cw_report_figure_id']]);
            }
        }
        $gone = array_diff_key($have, $want);
        if ($gone !== []) {
            $pdo->exec('DELETE FROM cw_report_figure WHERE cw_report_figure_id IN (' . implode(',', array_map(static fn (array $f): int => (int) $f['cw_report_figure_id'], $gone)) . ')');
        }
    }

    private static function saveMaterials(PDO $pdo, int $id, ?array $materials, ?int $user): void
    {
        $pdo->prepare('DELETE FROM cw_report_material WHERE cw_monthly_report_id = ?')->execute([$id]);
        $add = $pdo->prepare('INSERT INTO cw_report_material (cw_monthly_report_id, ref_cw_material_id, material_tonnes, created_by) VALUES (?, ?, ?, ?)');
        foreach ($materials ?? [] as $code => $tonnes) {
            if ($tonnes !== null) {
                $add->execute([$id, self::idOf('material', (string) $code), $tonnes, $user]);
            }
        }
    }

    private static function saveSummary(PDO $pdo, int $id, ?array $s, ?int $user): void
    {
        if ($s === null) {
            $pdo->prepare('DELETE FROM cw_report_summary WHERE cw_monthly_report_id = ?')->execute([$id]);

            return;
        }
        $st = $pdo->prepare('SELECT * FROM cw_report_summary WHERE cw_monthly_report_id = ?');
        $st->execute([$id]);
        $old  = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        $vals = [$s['text'], $s['issues'] !== '' ? $s['issues'] : null, $s['actions'] !== '' ? $s['actions'] : null, (int) ($s['edits'] ?? 0)];
        if ($old === null) {
            $pdo->prepare('INSERT INTO cw_report_summary (cw_monthly_report_id, summary_text, summary_issues, summary_actions, summary_edit_count, summary_written_by, summary_written_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$id, ...$vals, $user, ($s['at'] ?? date('Y-m-d H:i')) . ':00', $user]);
        } elseif ([$old['summary_text'], $old['summary_issues'], $old['summary_actions'], (int) $old['summary_edit_count']] !== $vals) {
            $pdo->prepare('UPDATE cw_report_summary SET summary_text = ?, summary_issues = ?, summary_actions = ?, summary_edit_count = ?, updated_by = ?, updated_at = NOW() WHERE cw_monthly_report_id = ?')
                ->execute([...$vals, $user, $id]);
        }
    }

    /** The checks are written once when the reconciliation runs; later saves only add explanations. */
    private static function saveRecon(PDO $pdo, int $id, ?array $recon, ?int $user): void
    {
        if ($recon === null) {
            $pdo->prepare('DELETE FROM cw_recon_check WHERE cw_monthly_report_id = ?')->execute([$id]);

            return;
        }
        $st = $pdo->prepare('SELECT check_code, check_explanation FROM cw_recon_check WHERE cw_monthly_report_id = ?');
        $st->execute([$id]);
        $have = $st->fetchAll(PDO::FETCH_KEY_PAIR);
        if ($have === []) {
            $add = $pdo->prepare('INSERT INTO cw_recon_check (cw_monthly_report_id, check_code, check_name, check_is_passed, check_text, check_explanation, checked_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($recon['items'] as $c) {
                $passed = match ($c['ok']) { true => 1, false => 0, 'note' => 2, default => null };
                $add->execute([$id, $c['code'], $c['name'], $passed, mb_substr((string) $c['text'], 0, 1000), $recon['explain'][$c['code']] ?? null, $recon['at'] . ':00', $user]);
            }

            return;
        }
        $set = $pdo->prepare('UPDATE cw_recon_check SET check_explanation = ?, updated_by = ?, updated_at = NOW() WHERE cw_monthly_report_id = ? AND check_code = ?');
        foreach ($recon['explain'] as $code => $text) {
            if (($have[$code] ?? null) !== $text) {
                $set->execute([$text, $user, $id, $code]);
            }
        }
    }

    /**
     * A new file replaces every trip of the month. Otherwise the trips are compared by code: a trip
     * that is no longer in the list is marked removed, a changed one is updated, a new one added.
     */
    private static function saveTrips(PDO $pdo, int $id, array $trips, bool $newFile, ?int $user): void
    {
        $fields = static fn (array $t): array => [
            (int) $t['row'], $t['date'], self::idOf('type', $t['type']), $t['plate'], (int) $t['kg'], self::idOf('area', $t['area']),
            $t['remark'] !== '' ? $t['remark'] : null, self::idOf('panel', $t['panel'] ?? null), self::idOf('source', $t['source']),
        ];
        if ($newFile) {
            $pdo->prepare('DELETE c FROM cw_trip_correction c JOIN cw_trip t ON t.cw_trip_id = c.cw_trip_id WHERE t.cw_monthly_report_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM cw_trip WHERE cw_monthly_report_id = ?')->execute([$id]);
            foreach (array_chunk($trips, 200) as $chunk) {
                $values = [];
                foreach ($chunk as $t) {
                    array_push($values, $id, $t['id'], ...$fields($t));
                    $values[] = $user;
                }
                $pdo->prepare('INSERT INTO cw_trip (cw_monthly_report_id, trip_code, file_row_no, trip_date, ref_cw_waste_type_id, vehicle_plate_no, trip_weight_kg, ref_cw_area_id, trip_remark, ref_cw_panel_contractor_id, ref_cw_source_id, created_by) VALUES '
                    . implode(', ', array_fill(0, count($chunk), '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')))->execute($values);
            }

            return;
        }

        $st = $pdo->prepare('SELECT cw_trip_id, trip_code, file_row_no, trip_date, ref_cw_waste_type_id, vehicle_plate_no, trip_weight_kg, ref_cw_area_id, trip_remark, ref_cw_panel_contractor_id, ref_cw_source_id
                               FROM cw_trip WHERE cw_monthly_report_id = ? AND trip_is_removed = 0');
        $st->execute([$id]);
        $have = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $have[$row['trip_code']] = $row;
        }
        $update = $pdo->prepare('UPDATE cw_trip SET file_row_no = ?, trip_date = ?, ref_cw_waste_type_id = ?, vehicle_plate_no = ?, trip_weight_kg = ?, ref_cw_area_id = ?, trip_remark = ?, ref_cw_panel_contractor_id = ?, ref_cw_source_id = ?, updated_by = ?, updated_at = NOW() WHERE cw_trip_id = ?');
        $insert = $pdo->prepare('INSERT INTO cw_trip (cw_monthly_report_id, trip_code, file_row_no, trip_date, ref_cw_waste_type_id, vehicle_plate_no, trip_weight_kg, ref_cw_area_id, trip_remark, ref_cw_panel_contractor_id, ref_cw_source_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $remove = $pdo->prepare('UPDATE cw_trip SET trip_is_removed = 1, updated_by = ?, updated_at = NOW() WHERE cw_trip_id = ?');
        $seen = [];
        foreach ($trips as $t) {
            $new = $fields($t);
            $row = $have[$t['id']] ?? null;
            $seen[$t['id']] = true;
            if ($row === null) {
                $insert->execute([$id, $t['id'], ...$new, $user]);
                continue;
            }
            $now = [(int) $row['file_row_no'], $row['trip_date'], (int) $row['ref_cw_waste_type_id'], $row['vehicle_plate_no'], (int) $row['trip_weight_kg'], (int) $row['ref_cw_area_id'],
                $row['trip_remark'], $row['ref_cw_panel_contractor_id'] !== null ? (int) $row['ref_cw_panel_contractor_id'] : null, (int) $row['ref_cw_source_id']];
            if ($now !== $new) {
                $update->execute([...$new, $user, (int) $row['cw_trip_id']]);
            }
        }
        foreach (array_diff_key($have, $seen) as $row) {
            $remove->execute([$user, (int) $row['cw_trip_id']]);
        }
    }

    // ---------------------------------------------------------------- the PDF

    /** Move an uploaded PDF (already checked) into storage. @return string the path kept in the database */
    public static function storePdf(string $tmp, string $ym, string $name): string
    {
        $rel = self::PDF_DIR . '/' . $ym;
        $dir = UPLOAD_PATH . '/' . $rel;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Folder laporan PDF tidak dapat dibuat.');
        }
        $file = date('Ymd') . '-' . bin2hex(random_bytes(4)) . '-' . $name;   // unique, and keeps the name McSynergy gave
        if (!move_uploaded_file($tmp, $dir . '/' . $file)) {
            throw new RuntimeException('Laporan PDF tidak dapat disimpan.');
        }

        return $rel . '/' . $file;
    }

    /** The real file of a path kept in the database, or null when it is missing or outside the PDF folder. */
    public static function pdfFile(?string $rel): ?string
    {
        if ($rel === null || !str_starts_with($rel, self::PDF_DIR . '/')) {
            return null;
        }
        $base = realpath(UPLOAD_PATH . '/' . self::PDF_DIR);
        $file = realpath(UPLOAD_PATH . '/' . $rel);
        if ($base === false || $file === false || !is_file($file) || !str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $file;
    }

    public static function deletePdf(?string $rel): void
    {
        $file = self::pdfFile($rel);
        if ($file !== null) {
            @unlink($file);
        }
    }

    /** @return array{name:string,size:?int,path:string} */
    private static function pdfInfo(string $rel): array
    {
        $file = self::pdfFile($rel);

        return ['name' => preg_replace('/^\d{8}-[0-9a-f]{8}-/', '', basename($rel)) ?? basename($rel), 'size' => $file !== null ? (int) filesize($file) : null, 'path' => $rel];
    }

    // ---------------------------------------------------------------- helpers

    public static function facilityId(): int
    {
        if (self::$facility === null) {
            $st = db()->prepare('SELECT facility_id FROM facility WHERE facility_code = ? LIMIT 1');
            $st->execute([self::FACILITY_CODE]);
            $id = $st->fetchColumn();
            if ($id === false) {
                throw new RuntimeException('Fasiliti ' . self::FACILITY_CODE . ' tiada dalam jadual facility.');
            }
            self::$facility = (int) $id;
        }

        return self::$facility;
    }

    public static function facilityName(): string
    {
        static $name = null;
        if ($name === null) {
            $st = db()->prepare('SELECT facility_name FROM facility WHERE facility_id = ?');
            $st->execute([self::facilityId()]);
            $name = (string) $st->fetchColumn();
        }

        return $name;
    }

    /**
     * Year-to-date totals as a committee paper printed them, to compare with the records (Rekonsiliasi).
     * Only the sample data has one: cw_setting SAMPLE_PRINTED_PAPER 'YYYY-MM;type trips;type tonnes;source trips;source tonnes'.
     *
     * @return array{month:string,types:array{name:string,trips:int,tonnes:float},sources:array{name:string,trips:int,tonnes:float}}|null
     */
    public static function printedPaper(): ?array
    {
        $v = db()->query("SELECT setting_value FROM cw_setting WHERE setting_key = 'SAMPLE_PRINTED_PAPER' AND ref_status_id = 1 LIMIT 1")->fetchColumn();
        if (!is_string($v) || preg_match('/^(\d{4}-\d{2});(\d+);(\d+(?:\.\d+)?);(\d+);(\d+(?:\.\d+)?)$/', $v, $m) !== 1) {
            return null;
        }

        return [
            'month'   => $m[1],
            'types'   => ['name' => 'Jadual jenis sisa', 'trips' => (int) $m[2], 'tonnes' => (float) $m[3]],
            'sources' => ['name' => 'Jadual sumber sisa', 'trips' => (int) $m[4], 'tonnes' => (float) $m[5]],
        ];
    }

    /** The months of made-up sample data (cw_setting SAMPLE_DATA 'from/to'), or null. @return array{0:string,1:string}|null */
    public static function sampleMonths(): ?array
    {
        $v = db()->query("SELECT setting_value FROM cw_setting WHERE setting_key = 'SAMPLE_DATA' AND ref_status_id = 1 LIMIT 1")->fetchColumn();

        return is_string($v) && preg_match('/^(\d{4}-\d{2})\/(\d{4}-\d{2})$/', $v, $m) === 1 ? [$m[1], $m[2]] : null;
    }

    /** @return array<int,string> id => code */
    private static function codes(string $list): array
    {
        if (!isset(self::$codes[$list])) {
            [$table, $id, $code] = self::REFS[$list];
            self::$codes[$list] = array_map('strval', db()->query("SELECT `{$id}`, `{$code}` FROM `{$table}` ORDER BY `{$id}`")->fetchAll(PDO::FETCH_KEY_PAIR));
        }

        return self::$codes[$list];
    }

    private static function codeOf(string $list, $id): ?string
    {
        return $id !== null ? (self::codes($list)[(int) $id] ?? null) : null;
    }

    private static function idOf(string $list, ?string $code): ?int
    {
        if ($code === null) {
            return null;
        }
        $id = array_search($code, self::codes($list), true);
        if ($id === false) {
            unset(self::$codes[$list]);   // maybe added a moment ago in Senarai Rujukan
            $id = array_search($code, self::codes($list), true);
        }
        if ($id === false) {
            throw new RuntimeException("Kod {$code} tiada dalam senarai {$list}.");
        }

        return (int) $id;
    }

    private static function minute($v): ?string
    {
        return $v !== null ? substr((string) $v, 0, 16) : null;
    }
}
