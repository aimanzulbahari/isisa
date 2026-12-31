<?php
declare(strict_types=1);

/**
 * CwAccount: which portal accounts belong to McSynergy, the company that runs the MRF.
 *
 * A McSynergy staff account is an ordinary portal account with the role type CONTRACTOR, linked
 * to the company row contractor_company 'MCS' through the shared table user_assignment
 * (assignment_type CONTRACTOR). A linked account works as McSynergy on every Sisa Binaan page:
 * it submits the monthly report. The administrator links and unlinks accounts on Senarai Rujukan;
 * every change is written with audit() in the same transaction. A link is switched off rather
 * than deleted, so the history stays readable.
 *
 * user_assignment is shared: another module may link the same kind of account to another
 * contractor company. An account has one company at a time, so an account already linked
 * elsewhere is shown but cannot be linked here until the other module unlinks it.
 */
final class CwAccount
{
    public const COMPANY = 'MCS';
    private const TYPE   = 'CONTRACTOR';

    /** @var array<string,mixed> results already read in this request */
    private static array $cache = [];

    private static function cached(string $key, callable $read): mixed
    {
        if (!array_key_exists($key, self::$cache)) {
            self::$cache[$key] = $read();
        }

        return self::$cache[$key];
    }

    public static function forget(): void
    {
        self::$cache = [];
    }

    private static function statusId(string $code): int
    {
        return self::cached('status' . $code, static function () use ($code): int {
            $stmt = db()->prepare('SELECT ref_status_id FROM ref_status WHERE ref_status_code = ?');
            $stmt->execute([$code]);

            return (int) ($stmt->fetchColumn() ?: throw new RuntimeException('ref_status has no ' . $code));
        });
    }

    private static function companyId(): int
    {
        return self::cached('company', static function (): int {
            $stmt = db()->prepare('SELECT contractor_company_id FROM contractor_company WHERE contractor_company_code = ?');
            $stmt->execute([self::COMPANY]);

            return (int) ($stmt->fetchColumn() ?: throw new RuntimeException('contractor_company has no ' . self::COMPANY . ': run reference/cw_rujukan.sql'));
        });
    }

    /** Every active contractor link: users_id => [company code, company name]. */
    private static function links(): array
    {
        return self::cached('links', static function (): array {
            $stmt = db()->prepare(
                'SELECT a.users_id, c.contractor_company_code, c.contractor_company_name
                 FROM user_assignment a
                 JOIN contractor_company c ON c.contractor_company_id = a.contractor_company_id
                 WHERE a.assignment_type = ? AND a.ref_status_id = ?'
            );
            $stmt->execute([self::TYPE, self::statusId('ACTIVE')]);
            $out = [];
            foreach ($stmt->fetchAll() as $r) {
                $out[(int) $r['users_id']] = [(string) $r['contractor_company_code'], (string) $r['contractor_company_name']];
            }

            return $out;
        });
    }

    /** Is this account a McSynergy account? */
    public static function isMcSynergy(?int $userId): bool
    {
        return $userId !== null && (self::links()[$userId][0] ?? null) === self::COMPANY;
    }

    /**
     * Accounts that can be linked: active accounts with the role type CONTRACTOR, and any account
     * linked now (even if its role type was changed since).
     *
     * @return array<int,array{name:string,email:string,linked:bool,other:?string}> users_id => account;
     *         other: the name of another company the account is linked to
     */
    public static function candidates(): array
    {
        return self::cached('candidates', static function (): array {
            $links = self::links();
            $mine  = array_keys(array_filter($links, static fn (array $l): bool => $l[0] === self::COMPANY));
            $stmt  = db()->prepare(
                "SELECT u.users_id, u.fullname, u.email
                 FROM users u
                 LEFT JOIN ref_role_type t ON t.ref_role_type_id = u.ref_role_type_id
                 WHERE (t.ref_role_type_code = 'CONTRACTOR' AND u.ref_status_id = ?)" .
                ($mine !== [] ? ' OR u.users_id IN (' . implode(',', array_map('intval', $mine)) . ')' : '') .
                ' ORDER BY u.fullname'
            );
            $stmt->execute([self::statusId('ACTIVE')]);
            $out = [];
            foreach ($stmt->fetchAll() as $r) {
                $id   = (int) $r['users_id'];
                $link = $links[$id] ?? null;
                $out[$id] = ['name' => (string) $r['fullname'], 'email' => (string) $r['email'],
                    'linked' => $link !== null && $link[0] === self::COMPANY,
                    'other'  => $link !== null && $link[0] !== self::COMPANY ? $link[1] : null];
            }

            return $out;
        });
    }

    /**
     * Link an account to McSynergy, or unlink it.
     *
     * @param string $what the line shown in the change history
     * @throws DomainException when the account is linked to another company
     */
    public static function link(int $userId, bool $on, string $what): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT user_assignment_id, contractor_company_id, ref_status_id FROM user_assignment WHERE users_id = ? AND assignment_type = ? ORDER BY user_assignment_id DESC LIMIT 1 FOR UPDATE');
            $stmt->execute([$userId, self::TYPE]);
            $row     = $stmt->fetch() ?: null;
            $active  = self::statusId('ACTIVE');
            $company = self::companyId();
            $linked  = $row !== null && (int) $row['ref_status_id'] === $active;
            if ($linked && (int) $row['contractor_company_id'] !== $company) {
                throw new DomainException('Akaun ini dipaut kepada syarikat lain.');
            }
            $meta = ['_list' => 'accounts', '_what' => $what];
            if ($row === null) {
                if ($on) {
                    $pdo->prepare('INSERT INTO user_assignment (users_id, assignment_type, contractor_company_id, created_by, ref_status_id) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$userId, self::TYPE, $company, currentUserId(), $active]);
                    audit('CREATED', 'user_assignment', (int) $pdo->lastInsertId(), null, ['users_id' => $userId, 'syarikat' => self::COMPANY] + $meta);
                }
            } elseif ($linked !== $on) {
                $pdo->prepare('UPDATE user_assignment SET contractor_company_id = ?, ref_status_id = ?, updated_by = ? WHERE user_assignment_id = ?')
                    ->execute([$company, $on ? $active : self::statusId('NOT_ACTIVE'), currentUserId(), (int) $row['user_assignment_id']]);
                audit('UPDATED', 'user_assignment', (int) $row['user_assignment_id'], ['syarikat' => $linked ? self::COMPANY : null], ['syarikat' => $on ? self::COMPANY : null] + $meta);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::forget();
    }
}
