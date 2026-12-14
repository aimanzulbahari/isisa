<?php
declare(strict_types=1);

/**
 * HistoryLogModel: database queries for the "Sejarah Program" page (History-Log.php).
 *
 * Only talks to the database. No sessions, redirects or HTML here.
 * Related tables: program_basic_info, audits, users, ref_status.
 */
final class HistoryLogModel
{
    /**
     * One program with who registered it and its approval status, or null when it does not
     * exist or may not be seen ($userId = only the programs of this user).
     *
     * @return array<string,mixed>|null
     */
    public static function program(int $id, ?int $userId, array $reviewStatuses = []): ?array
    {
        $params = ['id' => $id];
        $sql    = 'SELECT p.program_reference_no, p.program_name, p.created_at,
                          u.fullname AS created_by_name,
                          p.ref_status_id AS status_id,
                          p.updated_at AS status_updated_at,
                          mu.fullname  AS status_updated_by_name
                   FROM program_basic_info p
                   LEFT JOIN users u                   ON u.users_id = p.created_by
                   LEFT JOIN users mu                  ON mu.users_id = p.updated_by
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
     * What happened to this program according to the audit log, oldest first.
     * CREATED is left out: the registration comes from program_basic_info (older programs have no audit row).
     * PRINTED is left out too: printing is not a step of the program. The audit rows are kept (Jejak Audit).
     *
     * @return array<int,array{event:string,created_at:string,fullname:?string}>
     */
    public static function activities(int $id): array
    {
        $stmt = db()->prepare(
            'SELECT a.event, a.created_at, u.fullname
             FROM audits a
             LEFT JOIN users u ON u.users_id = a.user_id
             WHERE a.auditable_type = :type AND a.auditable_id = :id AND a.event NOT IN (:created, :printed)
             ORDER BY a.created_at, a.audit_id'
        );
        $stmt->execute(['type' => 'program_basic_info', 'id' => $id, 'created' => 'CREATED', 'printed' => 'PRINTED']);

        return $stmt->fetchAll();
    }
}
