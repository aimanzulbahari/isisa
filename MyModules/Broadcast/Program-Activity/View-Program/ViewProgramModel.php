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
     *
     * Section 6 is optional: a program without it is "Dalam Proses" (same as "Senarai Program").
     */
    public static function find(int $id, ?int $userId): ?array
    {
        $params = ['id' => $id, 'progress' => config('app.status')['IN_PROGRESS']];
        $sql    = 'SELECT p.program_reference_no, p.program_name, p.program_date,
                          p.program_time_start, p.program_time_end, p.program_location,
                          p.program_division_responsibility, p.program_officer_coordinator, p.program_officer_executor,
                          p.created_at,
                          u.fullname                     AS preparer_name,
                          u.position                     AS preparer_position,
                          t.ref_program_type_description AS category_name,
                          tg.program_target_group        AS target_group_id,
                          tg.program_target_group_other  AS target_group_other,
                          tg.program_total_participant   AS participants,
                          m.program_estimated_expenses   AS expenses,
                          m.program_source_of_allocation AS allocation,
                          COALESCE(m.ref_status_id, :progress) AS status_id
                   FROM program_basic_info p
                   JOIN ref_program_type t             ON t.ref_program_type_id = p.program_category
                   LEFT JOIN users u                   ON u.users_id = p.created_by
                   LEFT JOIN program_target_group tg   ON tg.program_basic_info_id = p.program_basic_info_id
                   LEFT JOIN program_management_info m ON m.program_basic_info_id = p.program_basic_info_id
                   WHERE p.program_basic_info_id = :id';
        if ($userId !== null) {
            $sql .= ' AND p.created_by = :user';
            $params['user'] = $userId;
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
            'SELECT program_agency_name, program_strategic_partner, program_role_description, program_involvement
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
}
