<?php
declare(strict_types=1);

/**
 * ReviewRules: who may review or edit a Kutipan / Penerimaan record (URS D1 to D3).
 * Used by the Semakan pages, the lists and the two Sunting pages. No HTML and no data access here.
 *
 *   Level 1, Penyelia Zon (role REVIEWER): supports a record of his / her own zone, or returns it.
 *   Level 2, Ketua Unit   (role APPROVER): verifies a supported record (final), or returns it.
 *
 * The person who recorded or corrected a record can never review it, and the person who supported
 * it cannot also verify it (except SUPERADMIN trying both roles). A returned record needs a note.
 * Supporting or verifying a record with a red automatic check also needs one: the reason it is accepted.
 *
 * Editing (D3): until "Disahkan", a record can be corrected and is then reviewed again from
 * level 1. After "Disahkan" only the administrator may change it; it stays "Disahkan".
 *
 * A supervisor's zone is the one the administrator linked the account to (Review/ZoneData.php).
 * So that both levels can be tried before JKAKS staff have accounts, SUPERADMIN may choose a role
 * to try (fwReviewTryOptions). Its actions are marked "(cubaan)". Remove fwReviewTryOptions and
 * everything that uses 'trying' when real REVIEWER and APPROVER accounts use these pages.
 */

require_once __DIR__ . '/ZoneData.php';

if (!function_exists('fwReviewTryOptions')) {
    /**
     * Roles that SUPERADMIN can try: the supervisor of each zone that has centres, and the Ketua Unit.
     *
     * @return array<string,array{0:int,1:?string,2:string}> code => [level, zone, title]
     */
    function fwReviewTryOptions(): array
    {
        $out = [];
        foreach (FwZoneData::withCentres() as $code => $name) {
            $out[$code] = [1, $code, 'Penyelia ' . $name];
        }

        return $out + ['HEAD' => [2, null, 'Ketua Unit']];
    }
}

/** What each level may do. action code => button text */
const FW_REVIEW_ACTIONS = [
    1 => ['SUPPORT' => 'Sokong', 'RETURN' => 'Minta Pembetulan'],
    2 => ['VERIFY' => 'Sahkan', 'RETURN' => 'Minta Pembetulan'],
];

const FW_REVIEW_NOTE_MAX = 500;

/** Shown when a form was opened before somebody else reviewed or edited the record. */
const FW_RECORD_CHANGED = 'Rekod ini telah berubah sejak anda membukanya. Sila semak nilai terkini.';

if (!function_exists('fwReviewerFrom')) {
    /**
     * Describe a reviewer.
     *
     * @param  string $role role code (ref_role_code)
     * @param  string $try  key of fwReviewTryOptions(); only used for SUPERADMIN
     * @return array{user_id:int,name:string,level:int,zone:?string,title:string,trying:bool}
     *         level 0 = may look only
     */
    function fwReviewerFrom(string $role, int $userId, string $name, string $try = ''): array
    {
        $reviewer = ['user_id' => $userId, 'name' => $name, 'level' => 0, 'zone' => null, 'title' => '', 'trying' => false];

        if ($role === 'REVIEWER') {
            $zone = FwZoneData::zoneOfUser($userId);

            return ['level' => 1, 'zone' => $zone, 'title' => 'Penyelia ' . (FwZoneData::name($zone) ?: 'Zon')] + $reviewer;
        }
        if ($role === 'APPROVER') {
            return ['level' => 2, 'title' => 'Ketua Unit'] + $reviewer;
        }
        $options = $role === 'SUPERADMIN' && $try !== '' ? fwReviewTryOptions() : [];
        if (isset($options[$try])) {
            [$level, $zone, $title] = $options[$try];

            return ['level' => $level, 'zone' => $zone, 'title' => $title, 'trying' => true] + $reviewer;
        }

        return $reviewer;
    }
}

if (!function_exists('fwReviewer')) {
    /** The logged-in user as a reviewer. */
    function fwReviewer(): array
    {
        $try = $_SESSION['fw_review_try'] ?? '';

        return fwReviewerFrom((string) currentRole(), (int) currentUserId(), userDisplayName(), is_string($try) ? $try : '');
    }
}

if (!function_exists('fwReviewStage')) {
    /** Where a record is now: L1 or L2 (waiting for that level), NEEDS_CORRECTION or VERIFIED. */
    function fwReviewStage(array $row): string
    {
        return $row['status'] === 'UNDER_REVIEW' ? ($row['supported'] ? 'L2' : 'L1') : (string) $row['status'];
    }
}

if (!function_exists('fwRecordIsCurrent')) {
    /** Is the record still as it was when the form was opened? $version = the form's hidden field 'versi'. */
    function fwRecordIsCurrent(array $row, string $version): bool
    {
        return $version === (string) $row['version'];
    }
}

if (!function_exists('fwReviewBlock')) {
    /**
     * Why this reviewer cannot review this record now.
     *
     * @return string|null the reason to show, or null when he / she can
     */
    function fwReviewBlock(array $reviewer, array $row): ?string
    {
        $stage = fwReviewStage($row);

        if ($stage === 'VERIFIED') {
            return 'Rekod ini sudah disahkan. Hanya pentadbir boleh mengubahnya.';
        }
        if ($stage === 'NEEDS_CORRECTION') {
            return 'Rekod ini sudah dikembalikan dan menunggu pembetulan daripada '
                . ($row['type'] === 'COLLECTION' ? 'kontraktor.' : 'petugas pusat.');
        }
        if ($reviewer['level'] === 0) {
            return $stage === 'L1' ? 'Rekod ini menunggu semakan penyelia zon.' : 'Rekod ini menunggu pengesahan Ketua Unit.';
        }
        if ($row['created_by'] !== null && (int) $row['created_by'] === $reviewer['user_id']) {
            return 'Anda yang merekod rekod ini. Orang lain perlu menyemaknya.';
        }
        if (in_array($reviewer['user_id'], $row['edited_by'] ?? [], true)) {
            return 'Anda yang membetulkan rekod ini. Orang lain perlu menyemaknya.';
        }
        if ($reviewer['level'] === 1) {
            if ($reviewer['zone'] === null) {
                return 'Akaun anda belum dipautkan dengan mana-mana zon. Sila hubungi pentadbir.';
            }
            if ($row['zone'] !== $reviewer['zone']) {
                return 'Rekod ini dalam ' . (FwZoneData::name($row['zone'] ?? null) ?: 'zon lain')
                    . '. Anda menyemak rekod ' . FwZoneData::name($reviewer['zone']) . ' sahaja.';
            }

            return $stage === 'L2' ? 'Rekod ini sudah disokong dan menunggu pengesahan Ketua Unit.' : null;
        }

        if ($stage === 'L1') {
            return 'Rekod ini belum disokong oleh penyelia zon.';
        }
        if (!$reviewer['trying'] && ($row['supported_by'] ?? null) === $reviewer['user_id']) {
            return 'Anda yang menyokong rekod ini. Orang lain perlu mengesahkannya.';
        }

        return null;
    }
}

if (!function_exists('fwEditBlock')) {
    /**
     * Why this user cannot edit this record now. Also used for Premis, Pengkomposan and Stok,
     * which are not reviewed (who may correct those is still to be confirmed by JKAKS, F21).
     *
     * Accounts are not linked to a contractor or a compost centre yet (future table
     * user_assignment), so for now "the owner" is the person who recorded it. Later: anyone of
     * the same contractor (Kutipan) or the same compost centre (Penerimaan).
     *
     * @param  string $role role code (ref_role_code)
     * @return string|null the reason to show, or null when he / she can
     */
    function fwEditBlock(string $role, int $userId, array $row): ?string
    {
        if (in_array($role, ['SUPERADMIN', 'ADMIN'], true)) {
            return null;
        }
        if (($row['status'] ?? '') === 'VERIFIED') {
            return 'Rekod ini sudah disahkan. Hanya pentadbir boleh mengubahnya.';
        }
        if ($row['created_by'] === null || (int) $row['created_by'] !== $userId) {
            return 'Hanya orang yang merekod atau pentadbir boleh menyunting rekod ini.';
        }

        return null;
    }
}

if (!function_exists('fwQueueNext')) {
    /** The record to open after $id: the next one in the queue, or the first one again at the end. */
    function fwQueueNext(array $queue, string $id): ?string
    {
        $pos  = array_search($id, $queue, true);
        $rest = $pos === false ? $queue : array_merge(array_slice($queue, $pos + 1), array_slice($queue, 0, $pos));

        return $rest[0] ?? null;
    }
}

if (!function_exists('fwCanEdit')) {
    /** May the logged-in user edit this record now? Decides whether "Sunting" is shown. */
    function fwCanEdit(array $row): bool
    {
        return fwEditBlock((string) currentRole(), (int) currentUserId(), $row) === null;
    }
}

if (!function_exists('fwReviewCheck')) {
    /**
     * Check a review action before it is saved.
     *
     * @param bool $flagged the record has a red automatic check (FwReviewModel::flags())
     * @return string|null the message to show, or null when everything is valid
     */
    function fwReviewCheck(array $reviewer, array $row, string $action, string $note, bool $flagged = false): ?string
    {
        $block = fwReviewBlock($reviewer, $row);
        if ($block !== null) {
            return $block;
        }
        if (!isset(FW_REVIEW_ACTIONS[$reviewer['level']][$action])) {
            return 'Tindakan semakan tidak sah.';
        }
        if ($action === 'RETURN' && $note === '') {
            return 'Sila nyatakan apa yang perlu dibetulkan.';
        }
        if ($action !== 'RETURN' && $flagged && $note === '') {
            return 'Rekod ini ada perkara yang tidak sepadan. Nyatakan sebab ia diterima, atau minta pembetulan.';
        }
        if (mb_strlen($note) > FW_REVIEW_NOTE_MAX) {
            return 'Catatan tidak boleh melebihi ' . FW_REVIEW_NOTE_MAX . ' aksara.';
        }

        return null;
    }
}

if (!function_exists('fwAckBlock')) {
    /**
     * Why this user cannot acknowledge this receipt now (the contractor's acknowledgement, URS C3.11).
     *
     * The contractor confirms the weight the centre received from his / her lorry. It does not
     * change the review: a receipt is reviewed whether or not it is acknowledged.
     *
     * Accounts are not linked to a contractor company yet (future table user_assignment), so for
     * now only SUPERADMIN can try it. Later: any user of the receipt's contractor company.
     *
     * @param  string $role role code (ref_role_code)
     * @return string|null the reason to show, or null when he / she can
     */
    function fwAckBlock(string $role, array $row): ?string
    {
        if (($row['type'] ?? '') !== 'RECEIPT') {
            return 'Hanya rekod penerimaan perlu diakui oleh kontraktor.';
        }
        if (!empty($row['acknowledged'])) {
            return 'Kontraktor sudah memberi pengakuan.';
        }
        if ($role !== 'SUPERADMIN') {
            return 'Menunggu pengakuan daripada ' . ($row['contractor_name'] ?? 'kontraktor') . '.';
        }

        return null;
    }
}
