<?php
declare(strict_types=1);

/**
 * ViewProgramModel: database queries for the "Lihat Program" page (View-Program.php).
 *
 * Only talks to the database. No sessions, redirects or HTML here.
 * Related tables: program_basic_info and its 5 child tables, ref_program_type, ref_target_group.
 *
 * find() decides who may see the program. Call it first: the other queries only take the ID.
 */
final class ViewProgramModel
{
    /**
     * One program: sections 1, 2 and 6.
     * $userId: pass null to see every program, or a user's ID to see only his / her programs.
     */
    public static function find(int $id, ?int $userId, array $reviewStatuses = []): ?array
    {
        $params = ['id' => $id];
        $sql    = 'SELECT p.program_reference_no, p.program_name, p.program_date,
                          p.program_time_start, p.program_time_end, p.program_location,
                          s.ref_section_name AS program_division_responsibility, p.program_officer_coordinator, p.program_officer_executor,
                          p.created_at, p.created_by,
                          u.fullname                     AS preparer_name,
                          u.position                     AS preparer_position,
                          r.ref_role_code                AS preparer_role,
                          t.ref_program_type_description AS category_name,
                          tg.program_target_group        AS target_group_id,
                          tg.program_target_group_other  AS target_group_other,
                          tg.program_total_participant   AS participants,
                          m.program_estimated_expenses   AS expenses,
                          m.program_source_of_allocation AS allocation,
                          p.ref_status_id                AS status_id
                   FROM program_basic_info p
                   JOIN ref_program_type t             ON t.ref_program_type_id = p.program_category
                   LEFT JOIN users u                   ON u.users_id = p.created_by
                   LEFT JOIN ref_role r                ON r.ref_role_id = u.ref_role_id
                   LEFT JOIN ref_section s             ON s.ref_section_id = p.program_division_responsibility_id
                   LEFT JOIN program_target_group tg   ON tg.program_basic_info_id = p.program_basic_info_id
                   LEFT JOIN program_management_info m ON m.program_basic_info_id = p.program_basic_info_id
                   WHERE p.program_basic_info_id = :id';
        [$visible, $visibleParams] = ProgramListModel::visibleSql($userId, $reviewStatuses);
        if ($visible !== '') {
            $sql .= ' AND ' . $visible;
            $params += $visibleParams;
        }
        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetch() ?: null;
    }

    /**
     * Section 3: agencies and strategic partners, in the order they were added.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function agencies(int $id): array
    {
        $stmt = db()->prepare(
            'SELECT program_agency_name, program_role_description
             FROM program_partnership_agency
             WHERE program_basic_info_id = :id
             ORDER BY program_partnership_agency_id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll();
    }

    /**
     * Section 4: the objectives.
     *
     * @return string[]
     */
    public static function objectives(int $id): array
    {
        $stmt = db()->prepare(
            'SELECT program_objective_info FROM program_objective
             WHERE program_basic_info_id = :id
             ORDER BY program_objective_id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Section 5: one row per planned activity, each row repeats the synopsis.
     *
     * @return array<int,array{program_synopsis:?string,program_planning_activity:?string}>
     */
    public static function summaries(int $id): array
    {
        $stmt = db()->prepare(
            'SELECT program_synopsis, program_planning_activity FROM program_summary_planning
             WHERE program_basic_info_id = :id
             ORDER BY program_summary_planning_id'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchAll();
    }

    /**
     * The "Kumpulan Sasaran" choices: the active groups, plus the group of this program
     * even if it was deactivated later (otherwise nothing would be selected).
     *
     * @return array<int,array{ref_target_group_id:int,ref_target_group_description:string}>
     */
    /** Status of the report (Bahagian B) of this program: 0 = no report saved yet. */
    public static function reportStatusId(int $programId): int
    {
        $stmt = db()->prepare('SELECT ref_status_id FROM program_actual_information WHERE program_basic_info_id = :id LIMIT 1');
        $stmt->execute(['id' => $programId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Approve the report (Bahagian B): "Laporan Disemak" -> "Laporan Diluluskan".
     * Returns false when the report is not in the first status (not reviewed, or already approved).
     */
    public static function approveReport(int $programId, int $userId): bool
    {
        $status = config('app.status');
        $stmt   = db()->prepare(
            'UPDATE program_actual_information SET ref_status_id = :to, updated_by = :user
             WHERE program_basic_info_id = :id AND ref_status_id = :from'
        );
        $stmt->execute(['to' => (int) $status['REPORT_APPROVED'], 'user' => $userId, 'id' => $programId, 'from' => (int) $status['REPORT_REVIEW']]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Review the report (Bahagian B): "Laporan Dikemaskini" -> "Laporan Disemak".
     * Returns false when the report is not in the first status (not sent, or already reviewed).
     */
    public static function reviewReport(int $programId, int $userId): bool
    {
        $status = config('app.status');
        $stmt   = db()->prepare(
            'UPDATE program_actual_information SET ref_status_id = :to, updated_by = :user
             WHERE program_basic_info_id = :id AND ref_status_id = :from'
        );
        $stmt->execute(['to' => (int) $status['REPORT_REVIEW'], 'user' => $userId, 'id' => $programId, 'from' => (int) $status['REPORT_UPDATED']]);

        return $stmt->rowCount() === 1;
    }

    public static function targetGroups(int $selectedId): array
    {
        $stmt = db()->prepare(
            'SELECT ref_target_group_id, ref_target_group_description
             FROM ref_target_group
             WHERE ref_status_id = :active OR ref_target_group_id = :selected
             ORDER BY ref_target_group_id'
        );
        $stmt->execute(['active' => config('app.status')['ACTIVE'], 'selected' => $selectedId]);

        return $stmt->fetchAll();
    }

    /**
     * Who signed a step, taken from the audit log. Null = not yet.
     * "Disemak Oleh": SENT_TO_APPROVER. "Disahkan Oleh": APPROVED / NOT_APPROVED.
     *
     * @param string[] $events audit events that count as signing this step
     */
    public static function signer(int $id, array $events): ?array
    {
        $in   = implode(', ', array_fill(0, count($events), '?'));
        $stmt = db()->prepare(
            "SELECT u.fullname, u.position, a.created_at
             FROM audits a
             LEFT JOIN users u ON u.users_id = a.user_id
             WHERE a.auditable_type = 'program_basic_info' AND a.auditable_id = ? AND a.event IN ({$in})
             ORDER BY a.created_at DESC
             LIMIT 1"
        );
        $stmt->execute(array_merge([$id], array_values($events)));

        return $stmt->fetch() ?: null;
    }

    /**
     * Change the approval status, but only while it is still $from.
     * Returns false when nothing was changed (someone else changed it first).
     */
    public static function updateStatus(int $id, int $from, int $to, int $userId): bool
    {
        $stmt = db()->prepare(
            'UPDATE program_basic_info SET ref_status_id = :to, updated_by = :user
             WHERE program_basic_info_id = :id AND ref_status_id = :from'
        );
        $stmt->execute(['to' => $to, 'user' => $userId, 'id' => $id, 'from' => $from]);

        return $stmt->rowCount() === 1;
    }
}
