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
 * EVERY NAME HERE IS MADE UP except the area names and MBSA itself: the repository is public.
 * The real panel list (39 contractors in the November 2026 report) is entered later on the
 * module's Senarai Rujukan page.
 *
 * The constants below are the defaults. The administrator changes areas, panel contractors, their
 * spellings and the limits on Senarai Rujukan (Reference/); read them with areas(), panel(),
 * areaSpellings(), panelAliases() and limit(), never with the constants. Waste types are fixed:
 * they are the rows of committee paper section J.
 * A change applies to trip files read after it. Trips already kept keep their area and panel codes,
 * and codes never change, so a renamed item shows its new name everywhere.
 *
 * TEMPORARY: changes are kept in the session ($_SESSION['cw_reference']) on top of the defaults.
 * WHEN THE TABLES ARE READY: ref_cw_waste_type, ref_cw_area (+ ref_cw_area_spelling),
 * ref_cw_panel_contractor (+ ref_cw_panel_alias) with an active flag, and cw_setting, every change
 * also in the portal's audits table.
 */

final class CwReference
{
    /**
     * Waste types. code => [name, offered for new months]
     * Industrial waste is not in McSynergy's November 2026 report (only P&P and wood). It stays
     * for older months until JKAKS says whether it is still recorded.
     */
    public const TYPES = [
        'PNP'      => ['Sisa P&P', true],
        'KAYU'     => ['Sisa kayu', true],
        'INDUSTRI' => ['Sisa industri', false],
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

    /** Areas the waste comes from. code => [name, inside Shah Alam] */
    public const AREAS = [
        'SA' => ['Shah Alam', true],
        'KL' => ['Kuala Lumpur', false],
        'PJ' => ['Petaling Jaya', false],
        'SJ' => ['Subang Jaya', false],
        'TD' => ['Tidak dinyatakan', false],
    ];

    /** How the trip file writes each area (its DESTINATION column). text => area code */
    public const AREA_SPELLINGS = [
        'SHAH ALAM'        => 'SA',
        'KUALA LUMPUR'     => 'KL',
        'PETALING JAYA'    => 'PJ',
        'SUBANG JAYA'      => 'SJ',
        'DENY'             => 'TD',
        'TIDAK DINYATAKAN' => 'TD',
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

    /** MBSA panel contractors (made up). code => [name, active] */
    public const PANEL = [
        'MBSA' => ['Majlis Bandaraya Shah Alam', true],   // MBSA's own vehicles are listed with the panel
        'P01'  => ['Angsana Sisa Trading', true],
        'P02'  => ['Bayu Murni Enterprise', true],
        'P03'  => ['Cempaka Logistik Sdn Bhd', true],
        'P04'  => ['Delima Waste Services', true],
        'P05'  => ['Embun Jaya Enterprise', true],
        'P06'  => ['Fajar Bersih Transport & Trading', true],
        'P07'  => ['Gemilang Hijau Resources', true],
        'P08'  => ['Harmoni Kitar Sdn Bhd', true],
        'P09'  => ['Intan Sisa Enterprise', false],   // no longer on the panel: kept for old records
    ];

    /** Other spellings seen in REMARKS (made up, like the real short forms). text => panel code */
    public const PANEL_ALIASES = [
        'MBSA'           => 'MBSA',
        'ANGSANA SISA'   => 'P01',
        'BAYU MURNI ENT' => 'P02',
        'CEMPAKA'        => 'P03',
        'FAJAR BERSIH'   => 'P06',
        'GEMILANG HIJAU' => 'P07',
    ];

    /** Words that only describe the kind of company, left out when names are compared. */
    public const NAME_NOISE = ['SDN', 'BHD', 'SDNBHD', 'M', 'ENTERPRISE', 'ENT', 'TRADING', 'SERVICES', 'SERVICE', 'TRANSPORT', 'RESOURCES', 'LOGISTIK', 'AND'];

    /**
     * Limits for the trip file (the module's proposals until JKAKS sets them on Senarai Rujukan).
     * key => [label, default, min, max, unit, help]
     */
    public const LIMITS = [
        'TRIP_KG_MIN'     => ['Berat minimum satu trip', 100, 10, 2000, 'kg', 'Trip yang lebih ringan ditolak sebagai silap taip. Fail November 2026: paling ringan 320 kg.'],
        'TRIP_KG_MAX'     => ['Berat maksimum satu trip', 10000, 1000, 50000, 'kg', 'Trip yang lebih berat ditolak sebagai silap taip. Fail November 2026: paling berat 4,640 kg.'],
        'UNSTATED_PCT'    => ['Had berat tanpa kawasan', 10, 0, 100, '%', 'Melebihi had ini, McSynergy dan PPKP Kanan perlu memberi penjelasan.'],
        'VEHICLE_DAY_MAX' => ['Had trip satu kenderaan sehari', 8, 1, 50, 'trip', 'Melebihi had ini, penjelasan diperlukan (kemungkinan baris berulang).'],
    ];

    /** Areas that cannot be renamed away from their role: Shah Alam decides the source, TD is "unknown". */
    public const FIXED_AREAS = ['SA', 'TD'];

    private const STORE = 'cw_reference';

    // ---------- Lists as they are now (defaults + this session's changes) ----------

    /** @return array<string,array{0:string,1:bool}> code => [name, inside Shah Alam] */
    public static function areas(): array
    {
        $out = self::AREAS;
        foreach (self::store()['areas'] as $code => $a) {
            $out[$code] = [$a['name'] ?? $out[$code][0], $a['inside'] ?? $out[$code][1]];
        }
        // "Tidak dinyatakan" always last
        $td = $out['TD'];
        unset($out['TD']);

        return $out + ['TD' => $td];
    }

    /** @return array<string,array{0:string,1:bool}> code => [name, active] */
    public static function panel(): array
    {
        $out = self::PANEL;
        foreach (self::store()['panel'] as $code => $p) {
            $out[$code] = [$p['name'] ?? $out[$code][0], $p['active'] ?? $out[$code][1]];
        }

        return $out;
    }

    /** How the trip file writes each area. @return array<string,string> text => area code */
    public static function areaSpellings(): array
    {
        return self::spellings(self::AREA_SPELLINGS, self::store()['areas']);
    }

    /** Other spellings of the panel names in REMARKS. @return array<string,string> text => panel code */
    public static function panelAliases(): array
    {
        return self::spellings(self::PANEL_ALIASES, self::store()['panel']);
    }

    /** The spellings of one item. @return list<string> */
    public static function spellingsOf(string $list, string $code): array
    {
        $map = $list === 'areas' ? self::areaSpellings() : self::panelAliases();

        return array_keys(array_filter($map, static fn (string $c): bool => $c === $code));
    }

    public static function limit(string $key): int
    {
        return (int) (self::store()['limits'][$key] ?? self::LIMITS[$key][1]);
    }

    /** @return array<string,int> */
    public static function limits(): array
    {
        $out = [];
        foreach (array_keys(self::LIMITS) as $key) {
            $out[$key] = self::limit($key);
        }

        return $out;
    }

    // ---------- Changes (Senarai Rujukan; administrator only, checked by the page) ----------

    /** Add or change an area or a panel contractor. $values: name, inside, active, spellings (list). */
    public static function setItem(string $list, string $code, array $values, string $what): void
    {
        $s = self::store();
        $s[$list][$code] = array_replace($s[$list][$code] ?? [], $values);
        $s['log'][] = ['list' => $list, 'what' => $what] + self::who();
        $_SESSION[self::STORE] = $s;
    }

    public static function setLimits(array $values, string $what, string $note): void
    {
        $s = self::store();
        $s['limits'] = array_replace($s['limits'], $values);
        $s['log'][] = ['list' => 'limits', 'what' => $what, 'note' => $note] + self::who();
        $_SESSION[self::STORE] = $s;
    }

    /** Changes made in this session, newest first. @return list<array<string,string>> */
    public static function log(): array
    {
        return array_reverse(self::store()['log']);
    }

    /** A new code for an added item: A01... for areas, P10... for the panel (after the highest). */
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

    /** TEMPORARY (sample data only): forget this session's changes. */
    public static function reset(): void
    {
        unset($_SESSION[self::STORE]);
    }

    /** @return array{areas:array,panel:array,limits:array,log:array} */
    private static function store(): array
    {
        $s = $_SESSION[self::STORE] ?? [];

        return (is_array($s) ? $s : []) + ['areas' => [], 'panel' => [], 'limits' => [], 'log' => []];
    }

    /** Default spellings, with the ones of each changed item replaced by its own list. */
    private static function spellings(array $defaults, array $changed): array
    {
        $out = $defaults;
        foreach ($changed as $code => $item) {
            if (!isset($item['spellings'])) {
                continue;
            }
            $out = array_filter($out, static fn (string $c): bool => $c !== $code);
            foreach ($item['spellings'] as $text) {
                $out[$text] = $code;
            }
        }

        return $out;
    }

    private static function who(): array
    {
        return ['at' => date('Y-m-d H:i'), 'user_name' => function_exists('userDisplayName') ? userDisplayName() : ''];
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
