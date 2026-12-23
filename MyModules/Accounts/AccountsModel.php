<?php
declare(strict_types=1);

/**
 * AccountsModel: database queries for the "Akaun Saya" page (Accounts.php).
 *
 * Only talks to the database. No sessions, redirects or HTML here.
 * Related tables: users, ref_role, ref_role_type, ref_department, ref_section,
 * ref_division, ref_branch, ref_status, audits.
 */
final class AccountsModel
{
    /**
     * Everything shown on the page for one user. The password is NOT included.
     *
     * @return array<string,mixed>|null
     */
    public static function find(int $userId): ?array
    {
        // LEFT JOIN: a user may not have a department / section / branch yet
        $stmt = db()->prepare(
            'SELECT u.users_id, u.myID, u.fullname, u.dob, u.email, u.phone_number, u.office_extension,
                    u.position, u.created_at, u.updated_at,
                    r.ref_role_description        AS role_name,
                    rt.ref_role_type_description  AS role_type_name,
                    d.ref_department_description  AS department_name,
                    sc.ref_section_name           AS section_name,
                    sc.ref_unit_name              AS unit_name,
                    dv.ref_division_description   AS division_name,
                    b.ref_branch_description      AS branch_name,
                    s.ref_status_description      AS status_name
             FROM users u
             JOIN ref_role r             ON r.ref_role_id = u.ref_role_id
             JOIN ref_status s           ON s.ref_status_id = u.ref_status_id
             LEFT JOIN ref_role_type rt  ON rt.ref_role_type_id = u.ref_role_type_id
             LEFT JOIN ref_department d  ON d.ref_department_id = u.ref_department_id
             LEFT JOIN ref_section sc    ON sc.ref_section_id = u.ref_section_id
             LEFT JOIN ref_division dv   ON dv.ref_division_id = u.ref_division_id
             LEFT JOIN ref_branch b      ON b.ref_branch_id = u.ref_branch_id
             WHERE u.users_id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $userId]);

        return $stmt->fetch() ?: null;
    }

    /** The password hash, used to check the old password. It must never leave the controller. */
    public static function passwordHash(int $userId): ?string
    {
        $stmt = db()->prepare('SELECT password FROM users WHERE users_id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);

        $hash = $stmt->fetchColumn();
        return $hash === false ? null : (string) $hash;
    }

    /** Is this email already used by ANOTHER user? */
    public static function emailTaken(string $email, int $userId): bool
    {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = :email AND users_id <> :id LIMIT 1');
        $stmt->execute(['email' => $email, 'id' => $userId]);

        return $stmt->fetchColumn() !== false;
    }

    public static function updateName(int $userId, string $fullname): void
    {
        db()->prepare('UPDATE users SET fullname = :fullname, updated_by = :by WHERE users_id = :id')
            ->execute(['fullname' => $fullname, 'by' => $userId, 'id' => $userId]);
    }

    /** Save email and phone. The password is changed only when a new hash is given. */
    public static function updateSecurity(int $userId, string $email, ?string $phone, ?string $passwordHash): void
    {
        $sql    = 'UPDATE users SET email = :email, phone_number = :phone, updated_by = :by';
        $params = ['email' => $email, 'phone' => $phone, 'by' => $userId, 'id' => $userId];

        if ($passwordHash !== null) {
            $sql               .= ', password = :password';
            $params['password'] = $passwordHash;
        }

        db()->prepare($sql . ' WHERE users_id = :id')->execute($params);
    }

    /** Is there another ACTIVE Superadmin besides this user? */
    public static function hasOtherActiveSuperadmin(int $userId): bool
    {
        $stmt = db()->prepare(
            "SELECT 1
             FROM users u
             JOIN ref_role r ON r.ref_role_id = u.ref_role_id
             WHERE r.ref_role_code = 'SUPERADMIN' AND u.ref_status_id = :active AND u.users_id <> :id
             LIMIT 1"
        );
        $stmt->execute(['active' => config('app.status')['ACTIVE'], 'id' => $userId]);

        return $stmt->fetchColumn() !== false;
    }

    public static function deactivate(int $userId): void
    {
        db()->prepare('UPDATE users SET ref_status_id = :status, updated_by = :by WHERE users_id = :id')
            ->execute(['status' => config('app.status')['NOT_ACTIVE'], 'by' => $userId, 'id' => $userId]);
    }

    /**
     * The activity of one user: everything he / she did, plus failed logins on the account
     * (those have no user_id because nobody was logged in yet).
     */
    private const ACTIVITY_WHERE = " WHERE user_id = :u1
        OR (auditable_type = 'users' AND auditable_id = :u2 AND event IN ('LOGIN_FAILED', 'LOGIN_LOCKED'))";

    public static function countActivities(int $userId): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM audits' . self::ACTIVITY_WHERE);
        $stmt->execute(['u1' => $userId, 'u2' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * One page of activities, newest first.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function activities(int $userId, int $limit, int $offset): array
    {
        // $limit and $offset are integers (see the type hints), so they are safe inside the SQL
        $stmt = db()->prepare(
            'SELECT event, auditable_type, ip_address, user_agent, created_at FROM audits'
            . self::ACTIVITY_WHERE
            . " ORDER BY created_at DESC, audit_id DESC LIMIT {$limit} OFFSET {$offset}"
        );
        $stmt->execute(['u1' => $userId, 'u2' => $userId]);

        return $stmt->fetchAll();
    }
}
