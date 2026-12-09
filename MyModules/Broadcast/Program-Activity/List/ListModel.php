<?php
declare(strict_types=1);

/**
 * ProgramListModel: database queries for the "Senarai Program" page (List.php).
 *
 * Only talks to the database. No sessions, redirects or HTML here.
 * Related tables: program_basic_info, program_target_group, program_management_info,
 * ref_program_type, ref_target_group, ref_status.
 *
 * Who may see a program: a normal user only sees the programs he / she registered.
 * Admin and Superadmin see all of them. Every query takes a $userId for this:
 * pass null to see everything, or the user's ID to see only theirs.
 *
 * Approval status: program_management_info.ref_status_id. Section 6 of the form is optional,
 * so a program without it is counted as "Dalam Proses".
 */
final class ProgramListModel
{
    /** The approval statuses (ref_status IDs) that a program can have. */
    public static function approvalStatusIds(): array
    {
        $s = config('app.status');

        return [$s['IN_PROGRESS'], $s['APPROVED'], $s['NOT_APPROVED']];
    }

    /** The tables shared by search(), count() and stats(). */
    private static function from(): string
    {
        $inProgress = (int) config('app.status')['IN_PROGRESS']; // from config, not from the user

        return " FROM program_basic_info p
                 LEFT JOIN program_management_info m ON m.program_basic_info_id = p.program_basic_info_id
                 JOIN ref_status st ON st.ref_status_id = COALESCE(m.ref_status_id, {$inProgress})";
    }

    /**
     * WHERE part shared by search() and count().
     *
     * @return array{0:string,1:array<string,mixed>} [sql, params]
     */
    private static function where(string $q, int $statusId, ?int $userId, int $categoryId): array
    {
        $sql    = ' WHERE 1 = 1';
        $params = [];

        if ($userId !== null) {
            $sql .= ' AND p.created_by = :user';
            $params['user'] = $userId;
        }
        if ($q !== '') {
            // Escape % and _ so they are searched as normal characters
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $sql .= ' AND (p.program_reference_no LIKE :q1 OR p.program_name LIKE :q2)';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        if ($statusId > 0) {
            $sql .= ' AND st.ref_status_id = :status';
            $params['status'] = $statusId;
        }
        if ($categoryId > 0) {
            $sql .= ' AND p.program_category = :category';
            $params['category'] = $categoryId;
        }
        return [$sql, $params];
    }

    /** Number of programs that match the search / filter (for pagination). */
    public static function count(string $q, int $statusId, ?int $userId, int $categoryId = 0): int
    {
        [$where, $params] = self::where($q, $statusId, $userId, $categoryId);

        $stmt = db()->prepare('SELECT COUNT(*)' . self::from() . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * One page of programs, newest first.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function search(string $q, int $statusId, ?int $userId, int $limit, int $offset, int $categoryId = 0): array
    {
        [$where, $params] = self::where($q, $statusId, $userId, $categoryId);

        $stmt = db()->prepare(
            'SELECT p.program_basic_info_id, p.program_reference_no, p.program_name, p.program_date,
                    p.program_time_start, p.program_time_end,
                    t.ref_program_type_description   AS category_name,
                    g.ref_target_group_description   AS target_group_name,
                    tg.program_target_group_other    AS target_group_other,
                    tg.program_total_participant     AS participants,
                    st.ref_status_id                 AS status_id,
                    st.ref_status_description        AS status_description'
            . self::from() .
            ' JOIN ref_program_type t          ON t.ref_program_type_id = p.program_category
              LEFT JOIN program_target_group tg ON tg.program_basic_info_id = p.program_basic_info_id
              LEFT JOIN ref_target_group g      ON g.ref_target_group_id = tg.program_target_group'
            . $where .
            ' ORDER BY p.program_basic_info_id ASC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Numbers for the 5 statistic cards (not affected by the search / filter).
     *
     * @return array{total:int,in_progress:int,not_approved:int,approved:int,expenses:float}
     */
    public static function stats(?int $userId): array
    {
        $s      = config('app.status');
        $params = ['progress' => $s['IN_PROGRESS'], 'rejected' => $s['NOT_APPROVED'], 'approved' => $s['APPROVED']];

        $sql = 'SELECT COUNT(*) AS total,
                       COALESCE(SUM(st.ref_status_id = :progress), 0)  AS in_progress,
                       COALESCE(SUM(st.ref_status_id = :rejected), 0)  AS not_approved,
                       COALESCE(SUM(st.ref_status_id = :approved), 0)  AS approved,
                       COALESCE(SUM(m.program_estimated_expenses), 0) AS expenses'
            . self::from();
        if ($userId !== null) {
            $sql .= ' WHERE p.created_by = :user';
            $params['user'] = $userId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        return [
            'total'        => (int) ($row['total'] ?? 0),
            'in_progress'  => (int) ($row['in_progress'] ?? 0),
            'not_approved' => (int) ($row['not_approved'] ?? 0),
            'approved'     => (int) ($row['approved'] ?? 0),
            'expenses'     => (float) ($row['expenses'] ?? 0),
        ];
    }

    /**
     * Categories for the filter dropdown. Inactive ones are included: old programs may still use them.
     *
     * @return array<int,array{ref_program_type_id:int,ref_program_type_description:string}>
     */
    public static function categoryOptions(): array
    {
        return db()->query(
            'SELECT ref_program_type_id, ref_program_type_description FROM ref_program_type
             ORDER BY ref_program_type_id'
        )->fetchAll();
    }

    /**
     * Approval statuses for the filter dropdown.
     *
     * @return array<int,array{ref_status_id:int,ref_status_description:string}>
     */
    public static function statusOptions(): array
    {
        $in = implode(',', array_map('intval', self::approvalStatusIds())); // IDs come from config, not from the user

        return db()->query(
            "SELECT ref_status_id, ref_status_description FROM ref_status
             WHERE ref_status_id IN ({$in}) ORDER BY ref_status_id"
        )->fetchAll();
    }
}
