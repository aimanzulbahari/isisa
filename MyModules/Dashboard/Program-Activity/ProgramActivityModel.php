<?php
declare(strict_types=1);

/**
 * ProgramDashboardModel: database queries for the "Program & Aktiviti" dashboard (Program-Activity.php).
 *
 * Only talks to the database. No sessions, redirects or HTML here.
 * Related tables: program_basic_info, program_target_group, ref_program_type, ref_target_group, public_holiday.
 *
 * $userId: pass null to count every program, or the user's ID to count only the programs this user may see.
 * $reviewStatuses: extra statuses that may be seen whoever registered the program (reviewer / approver),
 * the same rule as "Senarai Program" (see ProgramListModel::visibleSql()).
 */
final class ProgramDashboardModel
{
    /**
     * The visibility rule as a WHERE part (or AND part when $prefix is ' AND ').
     *
     * @param int[] $reviewStatuses
     * @return array{0:string,1:array<string,mixed>} [sql, params]
     */
    private static function visible(?int $userId, array $reviewStatuses, string $prefix = ' WHERE '): array
    {
        [$sql, $params] = ProgramListModel::visibleSql($userId, $reviewStatuses);

        return [$sql !== '' ? $prefix . $sql : '', $params];
    }

    /**
     * Numbers for the 4 statistic cards. A program dated today or later is "akan datang",
     * a program with a past date is "selesai".
     *
     * @return array{total:int,upcoming:int,finished:int,participants:int}
     */
    public static function stats(?int $userId, string $today, array $reviewStatuses = []): array
    {
        [$where, $params] = self::visible($userId, $reviewStatuses);

        $stmt = db()->prepare(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(p.program_date >= :today1), 0) AS upcoming,
                    COALESCE(SUM(p.program_date <  :today2), 0) AS finished
             FROM program_basic_info p' . $where
        );
        $stmt->execute($params + ['today1' => $today, 'today2' => $today]);
        $row = $stmt->fetch() ?: [];

        // Counted separately: a program with more than one target group must not be counted twice above
        $stmt = db()->prepare(
            'SELECT COALESCE(SUM(tg.program_total_participant), 0)
             FROM program_target_group tg
             JOIN program_basic_info p ON p.program_basic_info_id = tg.program_basic_info_id' . $where
        );
        $stmt->execute($params);

        return [
            'total'        => (int) ($row['total'] ?? 0),
            'upcoming'     => (int) ($row['upcoming'] ?? 0),
            'finished'     => (int) ($row['finished'] ?? 0),
            'participants' => (int) $stmt->fetchColumn(),
        ];
    }

    /**
     * Every program for the calendar, oldest first.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function calendar(?int $userId, array $reviewStatuses = []): array
    {
        [$where, $params] = self::visible($userId, $reviewStatuses);
        $stmt = db()->prepare(
            'SELECT p.program_name, p.program_date, p.program_time_start, p.program_time_end,
                    p.program_location, t.ref_program_type_description AS category_name
             FROM program_basic_info p
             JOIN ref_program_type t ON t.ref_program_type_id = p.program_category'
            . $where .
            ' ORDER BY p.program_date, p.program_time_start'
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Active public holidays for the calendar (every user sees them), oldest first.
     *
     * @return array<int,array{public_holiday_name:string,public_holiday_start_date:string,public_holiday_end_date:string}>
     */
    public static function holidays(): array
    {
        $stmt = db()->prepare(
            'SELECT public_holiday_name, public_holiday_start_date, public_holiday_end_date
             FROM public_holiday
             WHERE ref_status_id = :active
             ORDER BY public_holiday_start_date'
        );
        $stmt->execute(['active' => config('app.status')['ACTIVE']]);

        return $stmt->fetchAll();
    }

    /**
     * Chart "Kategori Program": the five categories with the most programs.
     *
     * @return array<int,array{label:string,total:int}>
     */
    public static function topCategories(?int $userId, array $reviewStatuses = []): array
    {
        [$where, $params] = self::visible($userId, $reviewStatuses);
        $stmt = db()->prepare(
            'SELECT t.ref_program_type_description AS label, COUNT(*) AS total
             FROM program_basic_info p
             JOIN ref_program_type t ON t.ref_program_type_id = p.program_category'
            . $where .
            ' GROUP BY t.ref_program_type_id, t.ref_program_type_description
             ORDER BY total DESC, label
             LIMIT 5'
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Chart "Kumpulan Sasaran": participants of each target group (groups without participants are left out).
     *
     * @return array<int,array{label:string,total:int}>
     */
    public static function targetGroups(?int $userId, array $reviewStatuses = []): array
    {
        [$where, $params] = self::visible($userId, $reviewStatuses);
        $stmt = db()->prepare(
            'SELECT g.ref_target_group_description AS label, SUM(tg.program_total_participant) AS total
             FROM program_target_group tg
             JOIN program_basic_info p ON p.program_basic_info_id = tg.program_basic_info_id
             JOIN ref_target_group g   ON g.ref_target_group_id = tg.program_target_group'
            . $where .
            ' GROUP BY g.ref_target_group_id, g.ref_target_group_description
             HAVING total > 0
             ORDER BY g.ref_target_group_id'
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Chart "Jumlah Peserta": participants of each month, for the programs of the years $fromYear to $toYear.
     *
     * @return array<int,array{y:int,m:int,total:int}>
     */
    public static function monthlyParticipants(?int $userId, int $fromYear, int $toYear, array $reviewStatuses = []): array
    {
        [$visible, $visibleParams] = self::visible($userId, $reviewStatuses, ' AND ');
        $params = ['from' => $fromYear . '-01-01', 'to' => $toYear . '-12-31'] + $visibleParams;
        $sql    = 'SELECT YEAR(p.program_date) AS y, MONTH(p.program_date) AS m,
                          SUM(tg.program_total_participant) AS total
                   FROM program_target_group tg
                   JOIN program_basic_info p ON p.program_basic_info_id = tg.program_basic_info_id
                   WHERE p.program_date BETWEEN :from AND :to';
        $stmt = db()->prepare($sql . $visible . ' GROUP BY y, m');
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}
