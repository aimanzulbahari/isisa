<?php
declare(strict_types=1);

/**
 * PublicHolidayModel: database queries for the Public Holiday page
 * (MyModules/Broadcast/Program-Activity/Public-Holiday/Public-Holiday.php).
 *
 * Search, filter and paging are done here (LIKE / LIMIT), not in the browser.
 * Only talks to the database. No sessions, redirects or HTML here.
 * Related tables: public_holiday, ref_status.
 */
final class PublicHolidayModel
{
    /** Columns the user can edit (written by create() and update()), also saved in the audit log. */
    private const FIELDS = [
        'public_holiday_name', 'public_holiday_start_date', 'public_holiday_end_date', 'ref_status_id',
    ];

    /**
     * WHERE part shared by search() and count().
     * A holiday belongs to a year when any of its days is in that year.
     *
     * @return array{0:string,1:array<string,mixed>} [sql, params]
     */
    private static function where(string $q, int $statusId, int $year): array
    {
        $sql    = ' WHERE 1 = 1';
        $params = [];

        if ($q !== '') {
            // Escape % and _ so they are searched as normal characters
            $sql .= ' AND h.public_holiday_name LIKE :q';
            $params['q'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        if ($statusId > 0) {
            $sql .= ' AND h.ref_status_id = :status';
            $params['status'] = $statusId;
        }
        if ($year > 0) {
            $sql .= ' AND h.public_holiday_start_date <= :year_end AND h.public_holiday_end_date >= :year_start';
            $params['year_end']   = $year . '-12-31';
            $params['year_start'] = $year . '-01-01';
        }
        return [$sql, $params];
    }

    /** Number of rows that match the search / filter (for pagination). */
    public static function count(string $q, int $statusId, int $year): int
    {
        [$where, $params] = self::where($q, $statusId, $year);

        $stmt = db()->prepare('SELECT COUNT(*) FROM public_holiday h' . $where);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * One page of holidays in date order, with the status text.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function search(string $q, int $statusId, int $year, int $limit, int $offset): array
    {
        [$where, $params] = self::where($q, $statusId, $year);

        $stmt = db()->prepare(
            'SELECT h.*, s.ref_status_description AS status_description
             FROM public_holiday h
             JOIN ref_status s ON s.ref_status_id = h.ref_status_id'
            . $where .
            ' ORDER BY h.public_holiday_start_date ASC, h.public_holiday_id ASC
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

    /** One holiday, or null when it does not exist. */
    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM public_holiday WHERE public_holiday_id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    /** Is the same name already saved with the same start date? ($exceptId = the row being edited) */
    public static function exists(string $name, string $startDate, int $exceptId): bool
    {
        $stmt = db()->prepare(
            'SELECT 1 FROM public_holiday
             WHERE public_holiday_name = :name AND public_holiday_start_date = :start AND public_holiday_id <> :id
             LIMIT 1'
        );
        $stmt->execute(['name' => $name, 'start' => $startDate, 'id' => $exceptId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Numbers for the cards at the top of the page.
     *
     * @return array{total:int,active:int,not_active:int,last_update:?string}
     */
    public static function stats(): array
    {
        $status = config('app.status');
        $stmt   = db()->prepare(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(ref_status_id = :active), 0)     AS active,
                    COALESCE(SUM(ref_status_id = :not_active), 0) AS not_active,
                    MAX(updated_at) AS last_update
             FROM public_holiday'
        );
        $stmt->execute(['active' => $status['ACTIVE'], 'not_active' => $status['NOT_ACTIVE']]);
        $row = $stmt->fetch();

        return [
            'total'       => (int) $row['total'],
            'active'      => (int) $row['active'],
            'not_active'  => (int) $row['not_active'],
            'last_update' => $row['last_update'],
        ];
    }

    /**
     * Years for the "Tahun" filter: every year that has a holiday, plus this year and the next.
     *
     * @return int[] newest first
     */
    public static function yearOptions(): array
    {
        $stored = db()->query(
            'SELECT YEAR(public_holiday_start_date) FROM public_holiday
             UNION
             SELECT YEAR(public_holiday_end_date) FROM public_holiday'
        )->fetchAll(PDO::FETCH_COLUMN);

        $years = array_unique(array_merge(array_map('intval', $stored), [(int) date('Y'), (int) date('Y') + 1]));
        rsort($years);

        return $years;
    }

    /**
     * The statuses a holiday can have: only ACTIVE and NOT_ACTIVE.
     *
     * @return array<int,array{ref_status_id:int,ref_status_description:string}>
     */
    public static function statusOptions(): array
    {
        $status = config('app.status');
        $stmt   = db()->prepare(
            'SELECT ref_status_id, ref_status_description
             FROM ref_status
             WHERE ref_status_id IN (:active, :not_active)
             ORDER BY ref_status_id ASC'
        );
        $stmt->execute(['active' => $status['ACTIVE'], 'not_active' => $status['NOT_ACTIVE']]);

        return $stmt->fetchAll();
    }

    /**
     * Insert a new holiday. Returns its ID.
     *
     * @param array<string,mixed> $data Keys from FIELDS
     */
    public static function create(array $data, ?int $userId): int
    {
        $columns = self::FIELDS;
        $sql = 'INSERT INTO public_holiday (' . implode(', ', $columns) . ', created_by, updated_by)
                VALUES (' . implode(', ', array_map(static fn ($c) => ':' . $c, $columns)) . ', :created_by, :updated_by)';

        $params = ['created_by' => $userId, 'updated_by' => $userId];
        foreach ($columns as $c) {
            $params[$c] = $data[$c] ?? null;
        }
        db()->prepare($sql)->execute($params);

        return (int) db()->lastInsertId();
    }

    /**
     * Update a holiday.
     *
     * @param array<string,mixed> $data Keys from FIELDS
     */
    public static function update(int $id, array $data, ?int $userId): void
    {
        $sets   = [];
        $params = ['id' => $id, 'updated_by' => $userId];
        foreach (self::FIELDS as $c) {
            $sets[]     = "{$c} = :{$c}";
            $params[$c] = $data[$c] ?? null;
        }

        db()->prepare(
            'UPDATE public_holiday SET ' . implode(', ', $sets) . ', updated_by = :updated_by WHERE public_holiday_id = :id'
        )->execute($params);
    }

    /**
     * Only the fields worth keeping in the audit log.
     *
     * @param  array<string,mixed> $row
     * @return array<string,mixed>
     */
    public static function auditSnapshot(array $row): array
    {
        return array_intersect_key($row, array_flip(self::FIELDS));
    }
}
