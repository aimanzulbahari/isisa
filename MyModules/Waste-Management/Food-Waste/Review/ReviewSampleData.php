<?php
declare(strict_types=1);

/**
 * FwReviewSampleData: TEMPORARY stand-in for the review tables of the Semakan pages.
 *
 * Holds what was done to each record in this session: the review actions (future table
 * fw_review_log) and the edits (future: UPDATE the record, with the old and new values in the
 * portal's audits table). It also holds the zone of each compost centre (future tables zone and
 * facility). CollectionSampleData and ReceiptSampleData call apply() on every record, so a
 * review or an edit also shows on the Kutipan and Penerimaan lists.
 *
 * The actions are kept in the session only ($_SESSION) and disappear when the user logs out.
 *
 * WHEN THE TABLES ARE READY: rewrite ReviewModel.php as SQL queries (same method names and
 * return shapes), then delete this file. This file must not load the other sample files:
 * they load this one.
 */
final class FwReviewSampleData
{
    private const SESSION_KEY = 'fw_review_log';

    /** Zones (future shared table zone). A supervisor reviews one zone (URS A3). Names are temporary. */
    public const ZONES = ['Z1' => 'Zon 1', 'Z2' => 'Zon 2'];

    /** Zone of each compost centre (future facility.zone_id). A record belongs to its centre's zone. */
    private const CENTRE_ZONES = [
        'PK01' => 'Z1', 'PK02' => 'Z1', 'PK04' => 'Z1', 'PK05' => 'Z1',
        'PK03' => 'Z2', 'PK06' => 'Z2', 'PK07' => 'Z2', 'PK08' => 'Z2', 'PK09' => 'Z2',
    ];

    /** Sample records under review up to this date were already supported by the zone supervisor. */
    public const SUPPORTED_UNTIL = '2026-11-11';

    public static function zoneOfCentre(string $centre): ?string
    {
        return self::CENTRE_ZONES[$centre] ?? null;
    }

    /**
     * The zone a supervisor's account is linked to (future table user_assignment).
     * That link does not exist yet, so no account has a zone and nobody can support by accident.
     */
    public static function zoneOfUser(int $userId): ?string
    {
        return null;
    }

    /**
     * What was done to one record in this session, oldest first. Edits (EDIT, ADMIN_EDIT) also
     * have 'values' (the new values), 'old' (the same fields before) and 'changes' (label, from, to). MATCH = the collections a
     * receipt is compared with changed (Collection/ReceiptDiff.php): 'from' and 'changes'.
     *
     * @return array<int,array<string,mixed>> each with action, note, at, user_id, user_name, title
     */
    public static function log(string $referenceNo): array
    {
        $entries = $_SESSION[self::SESSION_KEY][$referenceNo] ?? [];

        return is_array($entries) ? $entries : [];
    }

    /** Keep one review action or edit. */
    public static function add(string $referenceNo, array $entry): void
    {
        $_SESSION[self::SESSION_KEY][$referenceNo][] = $entry;
    }

    /**
     * Put this session's review actions and edits on top of a record.
     *
     * Adds: supported (the zone supervisor has supported it), zone, created_by, created_by_name,
     * edited_by (users who corrected it), version (changes with every action, so that a form
     * opened before the action can be refused; future: updated_at), and sample_status /
     * sample_supported (before this session's actions).
     */
    public static function apply(array $row): array
    {
        $row += ['supported' => false, 'created_by' => null, 'created_by_name' => ''];
        $row['sample_status']    = $row['status'];
        $row['sample_supported'] = $row['supported'];
        $row['edited_by']        = [];

        $log = self::log((string) $row['reference_no']);
        foreach ($log as $entry) {
            switch ($entry['action']) {
                case 'SUPPORT':
                    $row['supported'] = true;
                    break;
                case 'VERIFY':
                    $row['status'] = 'VERIFIED';
                    break;
                case 'RETURN':
                    $row['status']    = 'NEEDS_CORRECTION';
                    $row['supported'] = false;
                    break;
                case 'EDIT':         // before "Disahkan": reviewed again from level 1 (D3)
                    $row = array_replace($row, $entry['values']);
                    $row['status']      = 'UNDER_REVIEW';
                    $row['supported']   = false;
                    $row['edited_by'][] = (int) $entry['user_id'];
                    break;
                case 'ADMIN_EDIT':   // after "Disahkan", by the administrator: stays "Disahkan" (D3)
                    $row = array_replace($row, $entry['values']);
                    break;
                case 'ACKNOWLEDGE':  // the contractor confirms the received weight (C3.11); review unchanged
                    $row['acknowledged'] = true;
                    break;
            }
        }
        $row['version'] = count($log);
        $row['zone']    = self::zoneOfCentre((string) $row['centre']);   // after the edits: the centre can change

        return $row;
    }
}
