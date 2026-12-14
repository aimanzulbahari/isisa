<?php
declare(strict_types=1);

/**
 * ProgramPrintModel: database queries for the program PDF reports.
 *
 * Only talks to the database. No sessions, redirects or HTML here.
 * Related tables: program_basic_info and its 5 child tables, ref_program_type,
 * ref_target_group, ref_status.
 */
final class ProgramPrintModel
{
    /**
     * Full details of the chosen programs (sections 1, 2 and 6), in the order of $ids.
     * $userId: pass null to see everything, or a user's ID to see only his / her programs.
     *
     * @param  int[] $ids
     * @return array<int,array<string,mixed>> keyed by program_basic_info_id
     */
    public static function programs(array $ids, ?int $userId, array $reviewStatuses = []): array
    {
        if ($ids === []) {
            return [];
        }
        $in         = implode(',', array_map('intval', $ids));

        $sql = "SELECT p.program_basic_info_id, p.program_reference_no, p.program_name, p.program_date,
                       p.program_time_start, p.program_time_end, p.program_location,
                       s.ref_section_name AS program_division_responsibility, p.program_officer_coordinator, p.program_officer_executor,
                       t.ref_program_type_description   AS category_name,
                       g.ref_target_group_description   AS target_group_name,
                       tg.program_target_group_other    AS target_group_other,
                       tg.program_total_participant     AS participants,
                       m.program_estimated_expenses     AS expenses,
                       m.program_source_of_allocation   AS allocation,
                       p.created_at                     AS created_at,
                       u.fullname                       AS preparer_name,
                       u.position                       AS preparer_position,
                       st.ref_status_id                 AS status_id,
                       st.ref_status_description        AS status_description
                FROM program_basic_info p
                JOIN ref_program_type t               ON t.ref_program_type_id = p.program_category
                LEFT JOIN users u                     ON u.users_id = p.created_by
                LEFT JOIN ref_section s               ON s.ref_section_id = p.program_division_responsibility_id
                LEFT JOIN program_target_group tg     ON tg.program_basic_info_id = p.program_basic_info_id
                LEFT JOIN ref_target_group g          ON g.ref_target_group_id = tg.program_target_group
                LEFT JOIN program_management_info m   ON m.program_basic_info_id = p.program_basic_info_id
                JOIN ref_status st                    ON st.ref_status_id = p.ref_status_id
                WHERE p.program_basic_info_id IN ({$in})";
        $params = [];
        [$visible, $visibleParams] = ProgramListModel::visibleSql($userId, $reviewStatuses);
        if ($visible !== '') {
            $sql .= ' AND ' . $visible;
            $params += $visibleParams;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        $found = [];
        foreach ($stmt->fetchAll() as $row) {
            $found[(int) $row['program_basic_info_id']] = $row;
        }

        $ordered = [];
        foreach ($ids as $id) {
            if (isset($found[(int) $id])) {
                $ordered[(int) $id] = $found[(int) $id];
            }
        }
        return $ordered;
    }

    /** Section 3 rows, grouped by program ID. */
    public static function agencies(array $ids): array
    {
        return self::children(
            'SELECT program_basic_info_id, program_agency_name, program_strategic_partner,
                    program_role_description, program_involvement
             FROM program_partnership_agency',
            'program_partnership_agency_id',
            $ids
        );
    }

    /** Section 4 rows, grouped by program ID. */
    public static function objectives(array $ids): array
    {
        return self::children(
            'SELECT program_basic_info_id, program_objective_info FROM program_objective',
            'program_objective_id',
            $ids
        );
    }

    /** Section 5 rows, grouped by program ID. */
    public static function summaries(array $ids): array
    {
        return self::children(
            'SELECT program_basic_info_id, program_synopsis, program_planning_activity FROM program_summary_planning',
            'program_summary_planning_id',
            $ids
        );
    }

    /**
     * Rows of one child table. $select and $orderBy are fixed text from this class.
     *
     * @param  int[] $ids
     * @return array<int,array<int,array<string,mixed>>>
     */
    private static function children(string $select, string $orderBy, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $in   = implode(',', array_map('intval', $ids));
        $rows = db()->query("{$select} WHERE program_basic_info_id IN ({$in}) ORDER BY {$orderBy}")->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['program_basic_info_id']][] = $row;
        }
        return $grouped;
    }
}
