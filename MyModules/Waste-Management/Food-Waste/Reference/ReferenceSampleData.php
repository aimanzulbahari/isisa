<?php
declare(strict_types=1);

/**
 * FwReferenceSampleData: TEMPORARY stand-in for the reference lists and limits of the module that
 * an administrator manages on the "Senarai Rujukan" page, without a new release (URS D13).
 *
 * Lists (future tables ref_fw_premise_type, ref_fw_reject_reason, ref_fw_applicant_type, fw_field_staff): each item
 * has a code, a label and whether it is active. A switched-off item is no longer offered in the
 * forms, but records that already use it still show its label. Codes never change, so old records
 * keep working; only the label can be renamed. "Lain-lain" (OTHERS) cannot be switched off,
 * because the forms need it for anything not on the list.
 *
 * Limits (future table fw_setting): the values used by the checks of the forms and lists. A new
 * value is for records dated from the day it was set. Older records keep the limit of their own
 * time, so reports already sent do not change (fw_setting needs a "from" date for this).
 *
 * The default items and values live with the pages that use them (for example
 * FwPremiseSampleData::TYPES); this class only keeps this session's changes on top of them, so it
 * must not load the other sample files (they load this one).
 *
 * Kept in the session only ($_SESSION); disappears when the user logs out.
 *
 * WHEN THE TABLES ARE READY: read and write the tables above instead, with every change in the
 * portal's audits table, then delete this file.
 */
final class FwReferenceSampleData
{
    private const SESSION_KEY = 'fw_reference';

    /** The lists that can be managed. key => [title, what the forms call it, advice (optional)] */
    public const LISTS = [
        'premise_type'   => ['Jenis Premis', 'Borang Premis'],
        'reject_reason'  => ['Sebab Ditolak', 'Borang Penerimaan'],
        'applicant_type' => ['Jenis Pemohon', 'Borang Permohonan Kompos'],
        'centre_staff'   => ['Petugas Pusat', 'Borang Penerimaan', 'Petugas bertukar? Tambah nama baharu dan matikan nama lama. Jika nama lama ditukar, rekod lama turut memaparkan nama baharu.'],
    ];

    /**
     * Records with more than a name, managed on the same page. key => [title, what the forms call it, advice]
     * vehicle (future shared table vehicle): registration no => contractor, type, capacity_kg
     * machine (future table fw_compost_machine): machine code => centre
     */
    public const RECORDS = [
        'vehicle' => ['Kenderaan Kontraktor', 'Rekod Kutipan dan Kemasukan Harian', 'Kenderaan baharu terus ditawarkan kepada kontraktornya. Kapasiti digunakan untuk menyemak berat kutipan. Kenderaan yang dijual atau rosak dimatikan, bukan dipadam.'],
        'machine' => ['Mesin Kompos', 'Rekod Pengkomposan', 'Mesin dikenal pasti dengan kodnya, jadi kod tidak boleh diubah. Mesin yang tidak lagi digunakan dimatikan.'],
    ];

    /**
     * The limits. key => [label, default, min, max, unit, help]
     * Values are the module's proposals until JKAKS sets them (F3, F4, F31, F32).
     */
    public const SETTINGS = [
        'RECEIPT_DIFF_PCT'         => ['Beza penerimaan berbanding kutipan', 5, 0, 50, '%', 'Melebihi had ini, penjelasan wajib pada borang Penerimaan.'],
        'YIELD_MIN_PCT'            => ['Julat rujukan kadar hasil: minimum', 20, 0, 99, '%', 'Kadar hasil kompos di luar julat ialah nota, bukan ralat.'],
        'YIELD_MAX_PCT'            => ['Julat rujukan kadar hasil: maksimum', 40, 1, 100, '%', 'Purata yang disebut JKAKS: 2.5 kg sisa menghasilkan 0.8 kg kompos (32%).'],
        'COLLECTION_DEADLINE_DAYS' => ['Tarikh akhir hantar rekod kutipan', 1, 0, 7, 'hari', 'Rekod yang dihantar lebih lewat daripada ini selepas tarikh kutipan ditanda lewat.'],
        'UNUSUAL_RATIO'            => ['Berat kutipan luar biasa (gandaan berat biasa premis)', 3, 2, 10, '×', 'Lebih daripada gandaan ini, atau kurang daripada berat biasa dibahagi gandaan ini, ditanda untuk disemak. Berat biasa ialah nilai tengah kutipan premis yang disahkan.'],
    ];

    private static function store(): array
    {
        $s = $_SESSION[self::SESSION_KEY] ?? [];

        return is_array($s) ? $s + ['items' => [], 'records' => [], 'settings' => [], 'log' => []] : ['items' => [], 'records' => [], 'settings' => [], 'log' => []];   // settings: key => [from date => value]
    }

    private static function save(array $s): void
    {
        $_SESSION[self::SESSION_KEY] = $s;
    }

    /**
     * Every item of a list, in order: the defaults (with this session's changes), then the added ones.
     *
     * @param array<string,string> $defaults code => label
     * @return array<string,array{label:string,active:bool,added:bool}>
     */
    public static function items(string $list, array $defaults): array
    {
        $changes = self::store()['items'][$list] ?? [];
        $out = [];
        foreach ($defaults as $code => $label) {
            $out[$code] = ['label' => $label, 'active' => true, 'added' => false];
        }
        foreach ($changes as $code => $c) {
            $out[$code] = array_replace($out[$code] ?? ['label' => '', 'active' => true, 'added' => true], $c);
        }
        // "Lain-lain" stays last
        if (isset($out['OTHERS'])) {
            $others = $out['OTHERS'];
            unset($out['OTHERS']);
            $out['OTHERS'] = $others;
        }

        return $out;
    }

    /**
     * Labels of every item, active or not: for showing records and for filters.
     *
     * @return array<string,string> code => label
     */
    public static function labels(string $list, array $defaults): array
    {
        return array_map(static fn (array $i): string => $i['label'], self::items($list, $defaults));
    }

    /**
     * The items offered in a form: the active ones, plus the ones a record being edited already uses.
     *
     * @param string[] $keep codes to offer even when switched off
     * @return array<string,string> code => label
     */
    public static function active(string $list, array $defaults, array $keep = []): array
    {
        $out = [];
        foreach (self::items($list, $defaults) as $code => $i) {
            if ($i['active'] || in_array($code, $keep, true)) {
                $out[$code] = $i['label'];
            }
        }

        return $out;
    }

    /** Add, rename or switch an item. $values: label and / or active. */
    public static function setItem(string $list, string $code, array $values, string $what): void
    {
        $s = self::store();
        $s['items'][$list][$code] = array_replace($s['items'][$list][$code] ?? [], $values);
        $s['log'][] = ['list' => $list, 'what' => $what] + self::who();
        self::save($s);
    }

    /**
     * Every record of a kind (RECORDS): the defaults with this session's changes, then the added ones.
     *
     * @param array<string,array<string,mixed>> $defaults code => fields
     * @return array<string,array<string,mixed>> code => fields + active + added
     */
    public static function records(string $kind, array $defaults): array
    {
        $out = [];
        foreach ($defaults as $code => $fields) {
            $out[$code] = $fields + ['active' => true, 'added' => false];
        }
        foreach (self::store()['records'][$kind] ?? [] as $code => $c) {
            $out[$code] = array_replace($out[$code] ?? ['active' => true, 'added' => true], $c);
        }

        return $out;
    }

    /** Add, change or switch a record. $values: any of its fields and / or active. */
    public static function setRecord(string $kind, string $code, array $values, string $what): void
    {
        $s = self::store();
        $s['records'][$kind][$code] = array_replace($s['records'][$kind][$code] ?? [], $values);
        $s['log'][] = ['list' => $kind, 'what' => $what] + self::who();
        self::save($s);
    }

    /** Title of a list or a kind of record, for the change history. */
    public static function title(string $list): string
    {
        return $list === 'settings' ? 'Had Semakan' : (self::LISTS[$list][0] ?? self::RECORDS[$list][0] ?? $list);
    }

    /** The value of a limit on a date (Y-m-d), or now. */
    public static function setting(string $key, string $date = ''): int
    {
        $value = self::SETTINGS[$key][1];
        foreach (self::periods($key) as [$from, $limit]) {
            if ($date === '' || $from <= $date) {
                $value = $limit;
            }
        }

        return $value;
    }

    /**
     * Every value a limit has had, oldest first. 'from' is the first date it is for ('' = from the
     * start). Also used by the form scripts (fw-limits.js).
     *
     * @return array<int,array{0:string,1:int}> [from, value]
     */
    public static function periods(string $key): array
    {
        $out     = [['', self::SETTINGS[$key][1]]];
        $changes = self::store()['settings'][$key] ?? [];
        $changes = is_array($changes) ? $changes : [date('Y-m-d') => $changes];   // a session from before limits had dates
        ksort($changes);
        foreach ($changes as $from => $value) {
            $out[] = [(string) $from, (int) $value];
        }

        return $out;
    }

    /** @return array<string,int> key => value */
    public static function settings(): array
    {
        $out = [];
        foreach (array_keys(self::SETTINGS) as $key) {
            $out[$key] = self::setting($key);
        }

        return $out;
    }

    /** Change some limits, for records dated today or later. */
    public static function setSettings(array $values, string $what, string $note): void
    {
        $s = self::store();
        foreach ($values as $key => $value) {
            $old = $s['settings'][$key] ?? [];
            $s['settings'][$key] = array_replace(is_array($old) ? $old : [], [date('Y-m-d') => $value]);
        }
        $s['log'][] = ['list' => 'settings', 'what' => $what, 'note' => $note] + self::who();
        self::save($s);
    }

    /**
     * Changes made in this session, newest first ($list = '' for all).
     *
     * @return array<int,array{list:string,what:string,at:string,user_name:string,note?:string}>
     */
    public static function log(string $list = ''): array
    {
        $log = array_filter(self::store()['log'], static fn (array $e): bool => $list === '' || $e['list'] === $list);

        return array_reverse(array_values($log));
    }

    /** TEMPORARY (sample data only): forget this session's changes. */
    public static function reset(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
    }

    private static function who(): array
    {
        return ['at' => date('Y-m-d H:i'), 'user_name' => function_exists('userDisplayName') ? userDisplayName() : ''];
    }
}
