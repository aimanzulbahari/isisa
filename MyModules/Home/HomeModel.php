<?php
declare(strict_types=1);

/**
 * HomeModel: database queries for the landing page (MyModules/Home/Home.php).
 *
 * Only talks to the database. The landing page is public, so only the safe columns of an
 * APPROVED program are returned (no officer names or internal notes).
 * Related tables: program_basic_info, ref_program_type, program_summary_planning.
 */
final class HomeModel
{
    /**
     * Approved programs that have not passed yet, nearest first.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function upcomingPrograms(int $approvedStatusId, int $limit): array
    {
        $stmt = db()->prepare(
            'SELECT p.program_basic_info_id, p.program_name, p.program_date, p.program_time_start,
                    p.program_location, t.ref_program_type_description AS program_type,
                    (SELECT sp.program_synopsis
                       FROM program_summary_planning sp
                      WHERE sp.program_basic_info_id = p.program_basic_info_id
                      ORDER BY sp.program_summary_planning_id
                      LIMIT 1) AS program_synopsis
             FROM program_basic_info p
             JOIN ref_program_type t ON t.ref_program_type_id = p.program_category
             WHERE p.ref_status_id = :status
               AND p.program_date >= CURDATE()
             ORDER BY p.program_date, p.program_time_start
             LIMIT :limit'
        );
        $stmt->bindValue('status', $approvedStatusId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
