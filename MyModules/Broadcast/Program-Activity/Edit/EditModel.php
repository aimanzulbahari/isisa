<?php
declare(strict_types=1);

/**
 * EditProgramModel: database queries for "Kemaskini Program" (Edit.php), Bahagian B.
 *
 * Only talks to the database. No sessions, redirects or HTML here.
 * Related tables: program_implementation, program_implementation_activity,
 * program_implementation_agency, program_implementation_photo, program_summary_planning,
 * program_partnership_agency.
 */
final class EditProgramModel
{
    /** Columns of program_implementation that are filled from the form. */
    private const REPORT_FIELDS = [
        'actual_date',
        'actual_time_start',
        'actual_time_end',
        'actual_location',
        'actual_participants',
        'actual_summary',
        'objective_achieved',
        'report_declaration',
        'ref_status_id',
    ];

    // ---------------------------------------------------------------
    // Read
    // ---------------------------------------------------------------

    /**
     * The saved report of this program. Null = nothing saved yet.
     * $lock = true: hold the row until the transaction ends (used while saving).
     */
    public static function report(int $programId, bool $lock = false): ?array
    {
        $stmt = db()->prepare(
            'SELECT * FROM program_implementation WHERE program_basic_info_id = :id LIMIT 1' . ($lock ? ' FOR UPDATE' : '')
        );
        $stmt->execute(['id' => $programId]);

        return $stmt->fetch() ?: null;
    }

    /**
     * The planned activities (Bahagian A), each with its saved status and note.
     *
     * @return array<int,array{program_summary_planning_id:int,program_planning_activity:string,
     *                         ref_status_id:?int,activity_note:?string}>
     */
    public static function activities(int $programId): array
    {
        $stmt = db()->prepare(
            'SELECT s.program_summary_planning_id, s.program_planning_activity,
                    i.ref_status_id, i.activity_note
             FROM program_summary_planning s
             LEFT JOIN program_implementation_activity i ON i.program_summary_planning_id = s.program_summary_planning_id
             WHERE s.program_basic_info_id = :id AND TRIM(COALESCE(s.program_planning_activity, \'\')) <> \'\'
             ORDER BY s.program_summary_planning_id'
        );
        $stmt->execute(['id' => $programId]);

        return $stmt->fetchAll();
    }

    /**
     * The planned agencies (Bahagian A), each with its saved actual involvement.
     *
     * @return array<int,array{program_partnership_agency_id:int,program_agency_name:string,actual_involvement:?string}>
     */
    public static function agencies(int $programId): array
    {
        $stmt = db()->prepare(
            'SELECT a.program_partnership_agency_id, a.program_agency_name, i.actual_involvement
             FROM program_partnership_agency a
             LEFT JOIN program_implementation_agency i ON i.program_partnership_agency_id = a.program_partnership_agency_id
             WHERE a.program_basic_info_id = :id
             ORDER BY a.program_partnership_agency_id'
        );
        $stmt->execute(['id' => $programId]);

        return $stmt->fetchAll();
    }

    /**
     * The photos of this program, in the order they were uploaded.
     *
     * @return array<int,array{program_implementation_photo_id:int,photo_path:string,
     *                         photo_caption:?string,photo_taken_at:?string}>
     */
    public static function photos(int $programId): array
    {
        $stmt = db()->prepare(
            'SELECT program_implementation_photo_id, photo_path, photo_caption, photo_taken_at
             FROM program_implementation_photo
             WHERE program_basic_info_id = :id
             ORDER BY program_implementation_photo_id'
        );
        $stmt->execute(['id' => $programId]);

        return $stmt->fetchAll();
    }

    /** One photo (with its program), for showing the file. */
    public static function photo(int $photoId): ?array
    {
        $stmt = db()->prepare(
            'SELECT program_basic_info_id, photo_path FROM program_implementation_photo
             WHERE program_implementation_photo_id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $photoId]);

        return $stmt->fetch() ?: null;
    }

    // ---------------------------------------------------------------
    // Save (the controller wraps all of these in ONE transaction)
    // ---------------------------------------------------------------

    /**
     * Insert the report, or update it when the program already has one.
     *
     * @param array<string,mixed> $data keys = REPORT_FIELDS, a missing key is saved as NULL
     */
    public static function saveReport(int $programId, array $data, int $userId): void
    {
        $values = [];
        foreach (self::REPORT_FIELDS as $field) {
            $values[$field] = $data[$field] ?? null;
        }
        $values['report_declaration'] = (int) !empty($values['report_declaration']); // NOT NULL column

        $columns = implode(', ', self::REPORT_FIELDS);
        $params  = ':' . implode(', :', self::REPORT_FIELDS);
        $updates = implode(', ', array_map(static fn (string $f): string => "{$f} = VALUES({$f})", self::REPORT_FIELDS));

        db()->prepare(
            "INSERT INTO program_implementation (program_basic_info_id, {$columns}, created_by, updated_by)
             VALUES (:program, {$params}, :created, :updated)
             ON DUPLICATE KEY UPDATE {$updates}, updated_by = VALUES(updated_by)"
        )->execute($values + ['program' => $programId, 'created' => $userId, 'updated' => $userId]);
    }

    /** One activity row. An activity of another program is ignored (nothing is selected). */
    public static function saveActivity(int $programId, int $planningId, ?int $statusId, ?string $note, int $userId): void
    {
        db()->prepare(
            'INSERT INTO program_implementation_activity
                (program_basic_info_id, program_summary_planning_id, ref_status_id, activity_note, created_by, updated_by)
             SELECT program_basic_info_id, program_summary_planning_id, :status, :note, :created, :updated
             FROM program_summary_planning
             WHERE program_summary_planning_id = :planning AND program_basic_info_id = :program
             ON DUPLICATE KEY UPDATE ref_status_id = VALUES(ref_status_id),
                 activity_note = VALUES(activity_note), updated_by = VALUES(updated_by)'
        )->execute([
            'status'   => $statusId,
            'note'     => $note,
            'created'  => $userId,
            'updated'  => $userId,
            'planning' => $planningId,
            'program'  => $programId,
        ]);
    }

    /** One agency row. An agency of another program is ignored (nothing is selected). */
    public static function saveAgency(int $programId, int $agencyId, ?string $involvement, int $userId): void
    {
        db()->prepare(
            'INSERT INTO program_implementation_agency
                (program_basic_info_id, program_partnership_agency_id, actual_involvement, created_by, updated_by)
             SELECT program_basic_info_id, program_partnership_agency_id, :involvement, :created, :updated
             FROM program_partnership_agency
             WHERE program_partnership_agency_id = :agency AND program_basic_info_id = :program
             ON DUPLICATE KEY UPDATE actual_involvement = VALUES(actual_involvement), updated_by = VALUES(updated_by)'
        )->execute([
            'involvement' => $involvement,
            'created'     => $userId,
            'updated'     => $userId,
            'agency'      => $agencyId,
            'program'     => $programId,
        ]);
    }

    /** A new photo. $path is relative to storage/uploads. */
    public static function addPhoto(int $programId, string $path, ?string $caption, ?string $takenAt, int $userId): void
    {
        db()->prepare(
            'INSERT INTO program_implementation_photo
                (program_basic_info_id, photo_path, photo_caption, photo_taken_at, created_by, updated_by)
             VALUES (:program, :path, :caption, :taken, :created, :updated)'
        )->execute([
            'program' => $programId,
            'path'    => $path,
            'caption' => $caption,
            'taken'   => $takenAt,
            'created' => $userId,
            'updated' => $userId,
        ]);
    }

    /**
     * Mark the saved report as sent (locks it).
     * Returns false when there is no report, or it was already sent.
     */
    public static function submitReport(int $programId, int $userId): bool
    {
        $stmt = db()->prepare(
            'UPDATE program_implementation SET submitted_by = :user, submitted_at = :now, updated_by = :updated
             WHERE program_basic_info_id = :id AND submitted_at IS NULL'
        );
        $stmt->execute(['user' => $userId, 'now' => date('Y-m-d H:i:s'), 'updated' => $userId, 'id' => $programId]);

        return $stmt->rowCount() === 1;
    }
}
