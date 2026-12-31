<?php
declare(strict_types=1);

/**
 * FwZoneData: review zones, read from the shared tables (URS A3).
 *
 *   zone             the zones (KSM 1 to KSM 8)
 *   facility.zone_id the zone of each compost centre; a record belongs to its centre's zone
 *   user_assignment  the zone of each supervisor's account (assignment_type ZONE_SUPERVISOR)
 *
 * A supervisor (role REVIEWER) reviews one zone. The administrator links accounts to zones on
 * the Senarai Rujukan page; every change is written with audit() in the same transaction.
 * Which centre belongs to which zone is shared with the other modules, so it is not changed here.
 */
require_once dirname(__DIR__) . '/Reference/ReferenceData.php';
require_once dirname(__DIR__) . '/Record/RecordLog.php';   // FwRecordLog::name()

final class FwZoneData
{
    private const TYPE = 'ZONE_SUPERVISOR';

    /** @var array<string,mixed> results already read in this request */
    private static array $cache = [];

    private static function cached(string $key, callable $read): mixed
    {
        if (!array_key_exists($key, self::$cache)) {
            self::$cache[$key] = $read();
        }

        return self::$cache[$key];
    }

    /** Forget what was read, after a change. */
    public static function forget(): void
    {
        self::$cache = [];
    }

    /**
     * Every active zone. @return array<string,array{id:int,name:string}> code => zone
     */
    private static function rows(): array
    {
        return self::cached('zones', static function (): array {
            $out = [];
            foreach (db()->query(
                "SELECT z.zone_id, z.zone_code, z.zone_name
                 FROM zone z JOIN ref_status s ON s.ref_status_id = z.ref_status_id
                 WHERE s.ref_status_code = 'ACTIVE'
                 ORDER BY z.zone_code"
            ) as $r) {
                $out[(string) $r['zone_code']] = ['id' => (int) $r['zone_id'], 'name' => (string) $r['zone_name']];
            }

            return $out;
        });
    }

    /** Every active zone. @return array<string,string> code => name */
    public static function all(): array
    {
        return array_map(static fn (array $z): string => $z['name'], self::rows());
    }

    /** Zones that have at least one compost centre: the only ones with records to review. @return array<string,string> */
    public static function withCentres(): array
    {
        $used = array_flip(self::centreZones());

        return array_filter(self::all(), static fn (string $code): bool => isset($used[$code]), ARRAY_FILTER_USE_KEY);
    }

    /** Name of a zone, e.g. "KSM 1"; '' when unknown. */
    public static function name(?string $code): string
    {
        return self::rows()[$code ?? '']['name'] ?? '';
    }

    /** Zone of every compost centre that has one. @return array<string,string> centre code => zone code */
    private static function centreZones(): array
    {
        return self::cached('centres', static fn (): array => db()->query(
            'SELECT f.facility_code, z.zone_code FROM facility f JOIN zone z ON z.zone_id = f.zone_id'
        )->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    public static function zoneOfCentre(string $centre): ?string
    {
        return self::centreZones()[$centre] ?? null;
    }

    /** Centres of each zone. @return array<string,array<string,string>> zone code => [centre code => name] */
    public static function centresByZone(): array
    {
        $out = [];
        foreach (FwReferenceData::centres() as $code => $name) {
            $zone = self::zoneOfCentre($code);
            if ($zone !== null) {
                $out[$zone][$code] = $name;
            }
        }

        return $out;
    }

    /** The zone each supervisor's account is linked to (active links only). @return array<int,string> users_id => zone code */
    private static function userZones(): array
    {
        return self::cached('users', static function (): array {
            $stmt = db()->prepare(
                "SELECT a.users_id, z.zone_code
                 FROM user_assignment a
                 JOIN zone z ON z.zone_id = a.zone_id
                 JOIN ref_status s ON s.ref_status_id = a.ref_status_id
                 WHERE a.assignment_type = ? AND s.ref_status_code = 'ACTIVE'
                 ORDER BY a.user_assignment_id"
            );
            $stmt->execute([self::TYPE]);

            return array_map('strval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
        });
    }

    /** The zone a supervisor reviews, or null when the account is not linked to one. */
    public static function zoneOfUser(int $userId): ?string
    {
        return self::userZones()[$userId] ?? null;
    }

    /**
     * Active supervisor accounts (role REVIEWER) and their zone.
     *
     * @return array<int,array{name:string,email:string,zone:?string}> users_id => account
     */
    public static function supervisors(): array
    {
        return self::cached('supervisors', static function (): array {
            $out = [];
            foreach (db()->query(
                "SELECT u.users_id, u.fullname, u.email
                 FROM users u
                 JOIN ref_role r   ON r.ref_role_id = u.ref_role_id
                 JOIN ref_status s ON s.ref_status_id = u.ref_status_id
                 WHERE r.ref_role_code = 'REVIEWER' AND s.ref_status_code = 'ACTIVE'
                 ORDER BY u.fullname"
            ) as $r) {
                $out[(int) $r['users_id']] = [
                    'name'  => FwRecordLog::name((string) $r['fullname']),
                    'email' => (string) $r['email'],
                    'zone'  => self::zoneOfUser((int) $r['users_id']),
                ];
            }

            return $out;
        });
    }

    /**
     * Link a supervisor's account to a zone, or unlink it ($zone null).
     * The link row is kept and switched off rather than deleted, so the history stays readable.
     *
     * @param string $what the line shown in the change history
     */
    public static function link(int $userId, ?string $zone, string $what): void
    {
        $zoneId = $zone === null ? null : (self::rows()[$zone]['id'] ?? throw new InvalidArgumentException('Unknown zone ' . $zone));
        $pdo    = db();
        $meta   = ['_list' => 'supervisor', '_what' => $what];

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT user_assignment_id, zone_id, ref_status_id FROM user_assignment WHERE users_id = ? AND assignment_type = ? ORDER BY user_assignment_id DESC LIMIT 1 FOR UPDATE');
            $stmt->execute([$userId, self::TYPE]);
            $row    = $stmt->fetch() ?: null;
            $on     = FwReferenceData::statusId('ACTIVE');
            $off    = FwReferenceData::statusId('NOT_ACTIVE');
            $before = $row !== null && (int) $row['ref_status_id'] === $on ? self::codeOfId((int) $row['zone_id']) : null;

            if ($row === null) {
                $pdo->prepare('INSERT INTO user_assignment (users_id, assignment_type, zone_id, created_by, ref_status_id) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$userId, self::TYPE, $zoneId, currentUserId(), $on]);
                audit('CREATED', 'user_assignment', (int) $pdo->lastInsertId(), null, ['users_id' => $userId, 'zone' => $zone] + $meta);
            } else {
                $pdo->prepare('UPDATE user_assignment SET zone_id = COALESCE(?, zone_id), ref_status_id = ?, updated_by = ? WHERE user_assignment_id = ?')
                    ->execute([$zoneId, $zoneId === null ? $off : $on, currentUserId(), (int) $row['user_assignment_id']]);
                audit('UPDATED', 'user_assignment', (int) $row['user_assignment_id'], ['zone' => $before], ['zone' => $zone] + $meta);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        self::forget();
    }

    private static function codeOfId(int $zoneId): ?string
    {
        foreach (self::rows() as $code => $z) {
            if ($z['id'] === $zoneId) {
                return $code;
            }
        }

        return null;
    }
}
