<?php
declare(strict_types=1);

/**
 * CwReference: the reference lists of the Sisa Binaan module, used to read McSynergy's trip file
 * and to sort each trip into a waste type, an area and a source.
 *
 * McSynergy's monthly Excel has one row per trip with these columns (seen in the November 2026
 * report): DATE, SISA, PLAT NO., WEIGHT (KG), DESTINATION, REMARKS.
 *   - SISA is the waste type as text ("SISA P&P", "SISA KAYU").
 *   - DESTINATION is really the area the waste came from ("SHAH ALAM", "SUBANG JAYA", ...).
 *     "DENY" is what their report calls "tidak dinyatakan" (area not stated; meaning to confirm).
 *   - REMARKS holds the company name, but only for MBSA panel contractors (and a few others),
 *     often shortened ("AMAN WASTE" for "Aman Waste Trading").
 * There is no ticket number and no trip ID, so the system makes the trip ID.
 *
 * The lists live in the database (database/migrations/reference/cw_rujukan.sql):
 *   ref_cw_area + ref_cw_area_spelling              areas and how the file writes them
 *   ref_cw_panel_contractor + ref_cw_panel_alias    MBSA panel contractors and their short forms
 *   cw_setting                                      the trip-file limits
 * The administrator changes them on Senarai Rujukan (Reference/); every change is written with
 * audit() in the same transaction, and the page's change history reads those audit rows.
 * Read them with areas(), panel(), areaSpellings(), panelAliases() and limit().
 * Waste types and sources stay constants here: they are the fixed rows of committee paper
 * sections J and K, and ref_cw_waste_type / ref_cw_source hold the same codes for the tables.
 * A change applies to trip files read after it. Trips already kept keep their area and panel,
 * and codes never change, so a renamed item shows its new name everywhere.
 * The real panel list (39 contractors in the November 2026 report) is entered on the page; the
 * repository is public, so only MBSA itself is in the migration.
 */

final class CwReference
{
    /**
     * Waste types. code => [name, offered for new months]
     * Industrial waste is not in McSynergy's November 2026 report (only P&P and wood). It stays
     * for older months until JKAKS says whether it is still recorded.
     */
    public const TYPES = [   // same order as CwReport::TYPES (committee paper, section J)
        'PNP'      => ['Sisa P&P', true],
        'INDUSTRI' => ['Sisa industri', false],
        'KAYU'     => ['Sisa kayu', true],
    ];

    /** How the trip file writes each waste type (compared without case or extra spaces). text => type code */
    public const TYPE_SPELLINGS = [
        'SISA P&P'                   => 'PNP',
        'P&P'                        => 'PNP',
        'SISA PEMBINAAN & PEROBOHAN' => 'PNP',
        'SISA KAYU'                  => 'KAYU',
        'KAYU'                       => 'KAYU',
        'SISA INDUSTRI'              => 'INDUSTRI',
    ];

    /**
     * Sources, as in the committee paper (section K) and McSynergy's report.
     * A trip is PANEL when it is from Shah Alam and its REMARKS name an MBSA panel contractor.
     */
    public const SOURCES = [
        'PANEL' => 'Panel MBSA',
        'SA'    => 'Bukan panel, kawasan Shah Alam',
        'LUAR'  => 'Bukan panel, luar Shah Alam',
    ];

    /** Words that only describe the kind of company, left out when names are compared. */
    public const NAME_NOISE = ['SDN', 'BHD', 'SDNBHD', 'M', 'ENTERPRISE', 'ENT', 'TRADING', 'SERVICES', 'SERVICE', 'TRANSPORT', 'RESOURCES', 'LOGISTIK', 'AND'];

    /** Help under each limit on Senarai Rujukan, and the proposed value. key => [proposed, help] */
    public const LIMIT_HELP = [
        'TRIP_KG_MIN'     => [100, 'Trip yang lebih ringan ditolak sebagai silap taip. Fail November 2026: paling ringan 320 kg.'],
        'TRIP_KG_MAX'     => [10000, 'Trip yang lebih berat ditolak sebagai silap taip. Fail November 2026: paling berat 4,640 kg.'],
        'UNSTATED_PCT'    => [10, 'Melebihi had ini, McSynergy dan PPKP Kanan perlu memberi penjelasan.'],
        'VEHICLE_DAY_MAX' => [8, 'Melebihi had ini, penjelasan diperlukan (kemungkinan baris berulang).'],
    ];

    /** The audited tables of this page, and the list each belongs to. */
    private const TABLES = ['ref_cw_area' => 'areas', 'ref_cw_panel_contractor' => 'panel', 'cw_setting' => 'limits', 'user_assignment' => 'accounts'];

    /** @var array<string,mixed> results already read in this request */
    private static array $cache = [];

    // ---------- Lists as they are now ----------

    private static function cached(string $key, callable $read): mixed
    {
        if (!array_key_exists($key, self::$cache)) {
            self::$cache[$key] = $read();
        }

        return self::$cache[$key];
    }

    /** Forget what was read, after a change. */
    public static function forget(): void
    {
        self::$cache = [];
    }

    /** @return array<string,array{id:int,name:string,inside:bool,fixed:bool}> code => area, "Tidak dinyatakan" last */
    private static function areaRows(): array
    {
        return self::cached('areas', static function (): array {
            $out = [];
            foreach (db()->query('SELECT ref_cw_area_id, ref_cw_area_code, ref_cw_area_name, area_in_shah_alam, area_is_fixed FROM ref_cw_area ORDER BY ref_cw_area_code = \'TD\', ref_cw_area_id') as $r) {
                $out[(string) $r['ref_cw_area_code']] = ['id' => (int) $r['ref_cw_area_id'], 'name' => (string) $r['ref_cw_area_name'],
                    'inside' => (bool) $r['area_in_shah_alam'], 'fixed' => (bool) $r['area_is_fixed']];
            }

            return $out;
        });
    }

    /** @return array<string,array{id:int,name:string,active:bool}> code => panel contractor */
    private static function panelRows(): array
    {
        return self::cached('panel', static function (): array {
            $out = [];
            foreach (db()->query('SELECT ref_cw_panel_contractor_id, panel_code, panel_name, panel_is_active FROM ref_cw_panel_contractor ORDER BY ref_cw_panel_contractor_id') as $r) {
                $out[(string) $r['panel_code']] = ['id' => (int) $r['ref_cw_panel_contractor_id'], 'name' => (string) $r['panel_name'], 'active' => (bool) $r['panel_is_active']];
            }

            return $out;
        });
    }

    /** @return array<string,array{0:string,1:bool}> code => [name, inside Shah Alam] */
    public static function areas(): array
    {
        return array_map(static fn (array $a): array => [$a['name'], $a['inside']], self::areaRows());
    }

    /** Areas whose role cannot change (Shah Alam decides the source, TD is "unknown"). */
    public static function isFixedArea(string $code): bool
    {
        return self::areaRows()[$code]['fixed'] ?? false;
    }

    /** @return array<string,array{0:string,1:bool}> code => [name, active] */
    public static function panel(): array
    {
        return array_map(static fn (array $p): array => [$p['name'], $p['active']], self::panelRows());
    }

    /** How the trip file writes each area. @return array<string,string> text => area code */
    public static function areaSpellings(): array
    {
        return self::cached('areaSpellings', static fn (): array => array_map('strval', db()->query(
            'SELECT s.spelling_text, a.ref_cw_area_code FROM ref_cw_area_spelling s JOIN ref_cw_area a USING (ref_cw_area_id) ORDER BY s.ref_cw_area_spelling_id'
        )->fetchAll(PDO::FETCH_KEY_PAIR)));
    }

    /** Other spellings of the panel names in REMARKS. @return array<string,string> text => panel code */
    public static function panelAliases(): array
    {
        return self::cached('panelAliases', static fn (): array => array_map('strval', db()->query(
            'SELECT s.alias_text, p.panel_code FROM ref_cw_panel_alias s JOIN ref_cw_panel_contractor p USING (ref_cw_panel_contractor_id) ORDER BY s.ref_cw_panel_alias_id'
        )->fetchAll(PDO::FETCH_KEY_PAIR)));
    }

    /** The spellings of one item. @return list<string> */
    public static function spellingsOf(string $list, string $code): array
    {
        $map = $list === 'areas' ? self::areaSpellings() : self::panelAliases();

        return array_keys(array_filter($map, static fn (string $c): bool => $c === $code));
    }

    /**
     * The trip-file limits as kept in cw_setting.
     *
     * @return array<string,array{id:int,label:string,value:int,min:int,max:int,unit:string}> key => limit
     */
    public static function limitRows(): array
    {
        return self::cached('limits', static function (): array {
            $keys = array_keys(self::LIMIT_HELP);
            $stmt = db()->prepare('SELECT cw_setting_id, setting_key, setting_label, setting_value, setting_min, setting_max, setting_unit FROM cw_setting WHERE setting_key IN (' . implode(',', array_fill(0, count($keys), '?')) . ')');
            $stmt->execute($keys);
            $out = [];
            foreach ($stmt->fetchAll() as $r) {
                $out[(string) $r['setting_key']] = ['id' => (int) $r['cw_setting_id'], 'label' => (string) $r['setting_label'], 'value' => (int) $r['setting_value'],
                    'min' => (int) $r['setting_min'], 'max' => (int) $r['setting_max'], 'unit' => (string) $r['setting_unit']];
            }
            // In the order of LIMIT_HELP; a missing row is a setup mistake, not something to guess around
            return array_map(static fn (string $k): array => $out[$k] ?? throw new RuntimeException('cw_setting has no ' . $k . ': run reference/cw_rujukan.sql'), array_combine($keys, $keys));
        });
    }

    public static function limit(string $key): int
    {
        return self::limitRows()[$key]['value'] ?? throw new InvalidArgumentException('Unknown limit ' . $key);
    }

    /** @return array<string,int> */
    public static function limits(): array
    {
        return array_map(static fn (array $l): int => $l['value'], self::limitRows());
    }

    // ---------- Changes (Senarai Rujukan; administrator only, checked by the page) ----------

    /** Run $work in a transaction, then forget what was read. */
    private static function write(callable $work): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $work($pdo);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::forget();
    }

    /** [table, id column, code column, name column, spelling table, spelling column, flag column] of a list. */
    private static function tableOf(string $list): array
    {
        return match ($list) {
            'areas' => ['ref_cw_area', 'ref_cw_area_id', 'ref_cw_area_code', 'ref_cw_area_name', 'ref_cw_area_spelling', 'spelling_text', 'area_in_shah_alam'],
            'panel' => ['ref_cw_panel_contractor', 'ref_cw_panel_contractor_id', 'panel_code', 'panel_name', 'ref_cw_panel_alias', 'alias_text', 'panel_is_active'],
            default => throw new InvalidArgumentException('Unknown list ' . $list),
        };
    }

    /** Make an item's spellings exactly $spellings (audit() compares values as text, so callers log them joined) (spelling rows are look-ups, so old ones are deleted). */
    private static function putSpellings(PDO $pdo, string $list, int $id, array $spellings): void
    {
        [, $idCol, , , $spTable, $spCol] = self::tableOf($list);
        $stmt = $pdo->prepare("SELECT $spCol FROM $spTable WHERE $idCol = ?");
        $stmt->execute([$id]);
        $now = array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $gone = array_values(array_diff($now, $spellings));
        if ($gone !== []) {
            $pdo->prepare("DELETE FROM $spTable WHERE $idCol = ? AND $spCol IN (" . implode(',', array_fill(0, count($gone), '?')) . ')')->execute(array_merge([$id], $gone));
        }
        $add = $pdo->prepare("INSERT INTO $spTable ($idCol, $spCol, created_by, ref_status_id) VALUES (?, ?, ?, 1)");
        foreach (array_diff($spellings, $now) as $text) {
            $add->execute([$id, $text, currentUserId()]);
        }
    }

    /**
     * Add an area or a panel contractor. Returns its code.
     *
     * @param bool   $flag areas: inside Shah Alam; panel: always active when added
     * @param string $what the line shown in the change history
     */
    public static function addItem(string $list, string $name, array $spellings, bool $flag, string $what): string
    {
        [$table, $idCol, $codeCol, $nameCol, , , $flagCol] = self::tableOf($list);
        $code = '';
        self::write(static function (PDO $pdo) use ($list, $name, $spellings, $flag, $what, $table, $idCol, $codeCol, $nameCol, $flagCol, &$code): void {
            $pdo->query("SELECT $idCol FROM $table FOR UPDATE");   // one new code at a time
            self::forget();
            $code = self::newCode($list);
            $pdo->prepare("INSERT INTO $table ($codeCol, $nameCol, $flagCol, created_by, ref_status_id) VALUES (?, ?, ?, ?, 1)")
                ->execute([$code, $name, $flag ? 1 : 0, currentUserId()]);
            $id = (int) $pdo->lastInsertId();
            self::putSpellings($pdo, $list, $id, $spellings);
            audit('CREATED', $table, $id, null, ['kod' => $code, 'nama' => $name, 'ejaan' => implode(', ', $spellings), $flagCol => $flag ? 1 : 0, '_list' => $list, '_what' => $what]);
        });

        return $code;
    }

    /** Change an item's name and spellings. */
    public static function updateItem(string $list, string $code, string $name, array $spellings, string $what): void
    {
        [$table, $idCol, $codeCol, $nameCol] = self::tableOf($list);
        self::write(static function (PDO $pdo) use ($list, $code, $name, $spellings, $what, $table, $idCol, $codeCol, $nameCol): void {
            $stmt = $pdo->prepare("SELECT $idCol, $nameCol FROM $table WHERE $codeCol = ? FOR UPDATE");
            $stmt->execute([$code]);
            $row = $stmt->fetch() ?: throw new InvalidArgumentException('Unknown item ' . $code);
            $id  = (int) $row[$idCol];
            self::forget();   // read the spellings as they are now, after the lock
            $before = self::spellingsOf($list, $code);
            $pdo->prepare("UPDATE $table SET $nameCol = ?, updated_by = ? WHERE $idCol = ?")->execute([$name, currentUserId(), $id]);
            self::putSpellings($pdo, $list, $id, $spellings);
            audit('UPDATED', $table, $id, ['nama' => (string) $row[$nameCol], 'ejaan' => implode(', ', $before)], ['nama' => $name, 'ejaan' => implode(', ', $spellings), '_list' => $list, '_what' => $what]);
        });
    }

    /** Put a panel contractor on or off the panel. */
    public static function setPanelActive(string $code, bool $active, string $what): void
    {
        self::write(static function (PDO $pdo) use ($code, $active, $what): void {
            $stmt = $pdo->prepare('SELECT ref_cw_panel_contractor_id, panel_is_active FROM ref_cw_panel_contractor WHERE panel_code = ? FOR UPDATE');
            $stmt->execute([$code]);
            $row = $stmt->fetch() ?: throw new InvalidArgumentException('Unknown panel ' . $code);
            $pdo->prepare('UPDATE ref_cw_panel_contractor SET panel_is_active = ?, updated_by = ? WHERE ref_cw_panel_contractor_id = ?')
                ->execute([$active ? 1 : 0, currentUserId(), (int) $row['ref_cw_panel_contractor_id']]);
            audit('UPDATED', 'ref_cw_panel_contractor', (int) $row['ref_cw_panel_contractor_id'], ['panel_is_active' => (int) $row['panel_is_active']],
                ['panel_is_active' => $active ? 1 : 0, '_list' => 'panel', '_what' => $what]);
        });
    }

    /**
     * Save new limit values. $values: key => new value; $changes: key => the line for the history.
     * One audit row per changed limit, each with the reason.
     */
    public static function setLimits(array $values, array $changes, string $note): void
    {
        self::write(static function (PDO $pdo) use ($values, $changes, $note): void {
            $rows = self::limitRows();
            $set  = $pdo->prepare('UPDATE cw_setting SET setting_value = ?, updated_by = ? WHERE cw_setting_id = ?');
            foreach ($changes as $key => $what) {
                $set->execute([(string) $values[$key], currentUserId(), $rows[$key]['id']]);
                audit('UPDATED', 'cw_setting', $rows[$key]['id'], ['setting_value' => (string) $rows[$key]['value']],
                    ['setting_value' => (string) $values[$key], '_list' => 'limits', '_what' => $what, '_note' => $note]);
            }
        });
    }

    /**
     * Changes made on Senarai Rujukan, newest first, from the audits table.
     *
     * @return list<array{list:string,what:string,note:string,at:string,user_name:string}>
     */
    public static function log(int $limit = 30): array
    {
        return self::cached('log' . $limit, static function () use ($limit): array {
            $tables = array_keys(self::TABLES);
            $stmt = db()->prepare(
                'SELECT a.new_values, a.created_at, u.fullname
                 FROM audits a LEFT JOIN users u ON u.users_id = a.user_id
                 WHERE a.auditable_type IN (' . implode(',', array_fill(0, count($tables), '?')) . ')
                 ORDER BY a.audit_id DESC LIMIT ' . max(1, $limit)
            );
            $stmt->execute($tables);
            $out = [];
            foreach ($stmt->fetchAll() as $r) {
                $new = json_decode((string) $r['new_values'], true);
                if (!is_array($new) || !is_string($new['_what'] ?? null) || !in_array($new['_list'] ?? '', self::TABLES, true)) {
                    continue;   // a change made outside this page (user_assignment is shared with other modules)
                }
                $out[] = ['list' => (string) ($new['_list'] ?? ''), 'what' => $new['_what'], 'note' => (string) ($new['_note'] ?? ''),
                    'at' => substr((string) $r['created_at'], 0, 16), 'user_name' => (string) ($r['fullname'] ?? '')];
            }

            return $out;
        });
    }

    /** A new code for an added item: A01... for areas, P01... for the panel (after the highest). */
    public static function newCode(string $list): string
    {
        $prefix = $list === 'areas' ? 'A' : 'P';
        $codes  = array_keys($list === 'areas' ? self::areas() : self::panel());
        $max    = 0;
        foreach ($codes as $c) {
            if (preg_match('/^' . $prefix . '(\d+)$/', $c, $m) === 1) {
                $max = max($max, (int) $m[1]);
            }
        }

        return sprintf('%s%02d', $prefix, $max + 1);
    }

    /** A text from the file in a form that can be compared: capitals, single spaces, no dots or brackets. */
    public static function key(string $text): string
    {
        $text = strtoupper(trim($text));
        $text = (string) preg_replace('/[.,()]+/', ' ', $text);

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    /** The waste type code of a file text, or null when unknown. */
    public static function typeOf(string $text): ?string
    {
        return self::TYPE_SPELLINGS[self::key($text)] ?? null;
    }

    /** The area code of a file text, or null when unknown. */
    public static function areaOf(string $text): ?string
    {
        $key = self::key($text);

        return self::areaSpellings()[$key] ?? self::areaByName($key);
    }

    /** An area whose name is written in full (an added area works before spellings are given). */
    private static function areaByName(string $key): ?string
    {
        foreach (self::areas() as $code => [$name]) {
            if (self::key($name) === $key) {
                return $code;
            }
        }

        return null;
    }

    /** A company name without the words that only describe the kind of company. */
    public static function nameCore(string $name): string
    {
        $words = array_filter(explode(' ', str_replace('&', ' ', self::key($name))), static fn (string $w): bool => $w !== '' && !in_array($w, self::NAME_NOISE, true));

        return implode(' ', $words);
    }

    /**
     * The panel contractor a REMARKS text names, or null.
     * Matches the full name, a listed other spelling, or the same name without words such as
     * "Enterprise" or "Sdn Bhd" (so "ANGSANA SISA TRADING" and "Angsana Sisa" both match).
     */
    public static function panelOf(string $remark): ?string
    {
        $key = self::key($remark);
        if ($key === '') {
            return null;
        }
        $aliases = self::panelAliases();
        if (isset($aliases[$key])) {
            return $aliases[$key];
        }
        $core = self::nameCore($remark);
        foreach (self::panel() as $code => [$name]) {
            if ($key === self::key($name) || ($core !== '' && $core === self::nameCore($name))) {
                return $code;
            }
        }

        return null;
    }
}
