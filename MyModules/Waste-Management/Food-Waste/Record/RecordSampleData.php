<?php
declare(strict_types=1);

/**
 * FwRecordSampleData: TEMPORARY stand-in for changes to the records that supervisors do not
 * review: Premis, Pengkomposan and Stok & Agihan.
 *
 * Holds what was done to each record in this session: edits, approving a premise, recording the
 * compost out, the next composting status (future: UPDATE the record, with the old and new values
 * in the portal's audits table). PremiseSampleData, CompostingSampleData and StockSampleData call
 * apply() on every record, so a change also shows on the lists, the forms and the reports.
 * Kutipan and Penerimaan have their own log: Review/ReviewSampleData.php.
 *
 * Kept in the session only ($_SESSION); disappears when the user logs out.
 *
 * WHEN THE TABLES ARE READY: rewrite the three RecordModel.php files as SQL queries (same method
 * names and return shapes), then delete this file. This file must not load the other sample
 * files: they load this one.
 */
final class FwRecordSampleData
{
    private const SESSION_KEY = 'fw_record_log';

    /**
     * What was done to one record in this session, oldest first.
     *
     * @return array<int,array{action:string,values:array<string,mixed>,changes:array<int,array{label:string,from:string,to:string}>,note:string,at:string,user_id:int,user_name:string,title:string}>
     */
    public static function log(string $referenceNo): array
    {
        $entries = $_SESSION[self::SESSION_KEY][$referenceNo] ?? [];

        return is_array($entries) ? $entries : [];
    }

    /** Keep one change. */
    public static function add(string $referenceNo, array $entry): void
    {
        $_SESSION[self::SESSION_KEY][$referenceNo][] = $entry;
    }

    /**
     * Put this session's changes on top of a record.
     *
     * Adds: created_by, created_by_name, created_at ('' for the fixed sample records), version
     * (changes with every change, so that a form opened before it can be refused; future:
     * updated_at) and first (the record before this session's changes).
     */
    public static function apply(array $row): array
    {
        $row += ['created_by' => null, 'created_by_name' => '', 'created_at' => ''];
        $first = $row;

        $log = self::log((string) $row['reference_no']);
        foreach ($log as $entry) {
            $row = array_replace($row, $entry['values']);
        }

        return ['version' => count($log), 'first' => $first] + $row;
    }
}
