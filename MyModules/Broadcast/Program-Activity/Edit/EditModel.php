<?php
declare(strict_types=1);

// Constants of Bahagian B (used by EditController.php and src/components/program-report-b.php)
const PROGRAM_REPORT_SUMMARY_MAX = 5000;
const PROGRAM_REPORT_TEXT_MAX    = 1000;
const PROGRAM_PHOTO_DIR          = 'event';          // under storage/uploads
const PROGRAM_PHOTO_MIN          = 6;                // needed to send a "Selesai" report
const PROGRAM_PHOTO_MAX          = 20;               // per program (also PHP max_file_uploads)
const PROGRAM_PHOTO_BYTES        = 5 * 1024 * 1024;
const PROGRAM_PHOTO_TYPES        = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

/**
 * EditProgramModel: database queries for "Kemaskini Program" (Edit.php), Bahagian B.
 *
 * Only talks to the database. No sessions, redirects or HTML here.
 * Tables (one row per program unless said otherwise):
 *   program_actual_information                  B1  actual date, time, location, status, participants
 *   program_implementation_details              B2  summary
 *   program_implementation_details_activity     B2  one row per planned activity
 *   program_implementation_details_agency       B2  one row per planned agency
 *   program_achivement_success                  B3  objective achieved
 *   program_images_evidence_implementation      B4  one row per photo
 *   program_confirming_by_implementing_officer  B6  declaration, who sent the report and when (locks it)
 * Planned data (Bahagian A): program_summary_planning, program_partnership_agency.
 *
 * report() keeps the old key names (actual_date, submitted_at ...) with SQL aliases,
 * so Edit.php and EditController.php do not need to know the new column names.
 */
final class EditProgramModel
{
    // ---------------------------------------------------------------
    // Read
    // ---------------------------------------------------------------

    /**
     * The saved report of this program (B1, B2, B3 and B6 together). Null = nothing saved yet.
     * $lock = true: hold the program row until the transaction ends, so two sends of the
     * same program cannot run at the same time (used while saving).
     *
     * Keys: actual_date, actual_time_start, actual_time_end, actual_location, actual_participants,
     * target_attendance (%), ref_status_id (the ACTUAL status: Selesai / Ditangguhkan / Dibatalkan),
     * report_status_id (status of the report itself), actual_summary, objective_achieved,
     * report_declaration (1 / 0), submitted_by, submitted_at.
     */
    public static function report(int $programId, bool $lock = false): ?array
    {
        if ($lock) {
            $stmt = db()->prepare('SELECT program_basic_info_id FROM program_basic_info WHERE program_basic_info_id = :id FOR UPDATE');
            $stmt->execute(['id' => $programId]);
        }

        $yes  = (int) config('app.status')['YES'];
        $stmt = db()->prepare(
            "SELECT ai.program_actual_information_id, d.program_implementation_details_id,
                    s.program_achivement_success_id, c.program_confirming_by_implementing_officer_id,
                    ai.program_actual_date                    AS actual_date,
                    ai.program_actual_start_time              AS actual_time_start,
                    ai.program_actual_end_time                AS actual_time_end,
                    ai.program_actual_location                AS actual_location,
                    ai.program_actual_participant             AS actual_participants,
                    ai.program_actual_target_and_attendance   AS target_attendance,
                    ai.program_actual_status                  AS ref_status_id,
                    ai.ref_status_id                          AS report_status_id,
                    d.program_summary_implementation          AS actual_summary,
                    s.program_objective_achieved              AS objective_achieved,
                    COALESCE(c.program_officer_declaration = {$yes}, 0) AS report_declaration,
                    c.program_officer_id                      AS submitted_by,
                    c.program_report_submitted_at             AS submitted_at
             FROM program_basic_info p
             LEFT JOIN program_actual_information ai ON ai.program_basic_info_id = p.program_basic_info_id
             LEFT JOIN program_implementation_details d ON d.program_basic_info_id = p.program_basic_info_id
             LEFT JOIN program_achivement_success s ON s.program_basic_info_id = p.program_basic_info_id
             LEFT JOIN program_confirming_by_implementing_officer c ON c.program_basic_info_id = p.program_basic_info_id
             WHERE p.program_basic_info_id = :id
             LIMIT 1"
        );
        $stmt->execute(['id' => $programId]);
        $row = $stmt->fetch();

        // No row in any of the four tables = nothing saved yet
        if (!$row || ($row['program_actual_information_id'] === null && $row['program_implementation_details_id'] === null
            && $row['program_achivement_success_id'] === null && $row['program_confirming_by_implementing_officer_id'] === null)) {
            return null;
        }

        return $row;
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
             LEFT JOIN program_implementation_details_activity i ON i.program_summary_planning_id = s.program_summary_planning_id
             WHERE s.program_basic_info_id = :id AND TRIM(COALESCE(s.program_planning_activity, \'\')) <> \'\'
             ORDER BY s.program_summary_planning_id'
        );
        $stmt->execute(['id' => $programId]);

        return $stmt->fetchAll();
    }

    /**
     * The planned agencies (Bahagian A), each with its saved actual involvement.
     *
     * @return array<int,array{program_partnership_agency_id:int,program_agency_name:string,program_role_description:?string,actual_involvement:?string}>
     */
    public static function agencies(int $programId): array
    {
        $stmt = db()->prepare(
            'SELECT a.program_partnership_agency_id, a.program_agency_name, a.program_role_description, i.actual_involvement
             FROM program_partnership_agency a
             LEFT JOIN program_implementation_details_agency i ON i.program_partnership_agency_id = a.program_partnership_agency_id
             WHERE a.program_basic_info_id = :id
             ORDER BY a.program_partnership_agency_id'
        );
        $stmt->execute(['id' => $programId]);

        return $stmt->fetchAll();
    }

    /**
     * The photos of this program, in the order they were uploaded.
     * The old key names are kept (photo_path ...) with SQL aliases.
     *
     * @return array<int,array{program_implementation_photo_id:int,photo_path:string,
     *                         photo_caption:?string,photo_taken_at:?string}>
     */
    public static function photos(int $programId): array
    {
        $stmt = db()->prepare(
            'SELECT program_images_evidence_implementation_id AS program_implementation_photo_id,
                    program_image_path     AS photo_path,
                    program_image_caption  AS photo_caption,
                    program_image_taken_at AS photo_taken_at
             FROM program_images_evidence_implementation
             WHERE program_basic_info_id = :id
             ORDER BY program_images_evidence_implementation_id'
        );
        $stmt->execute(['id' => $programId]);

        return $stmt->fetchAll();
    }

    /** One photo (with its program), for showing the file. */
    public static function photo(int $photoId): ?array
    {
        $stmt = db()->prepare(
            'SELECT program_basic_info_id, program_image_path AS photo_path
             FROM program_images_evidence_implementation
             WHERE program_images_evidence_implementation_id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $photoId]);

        return $stmt->fetch() ?: null;
    }

    // ---------------------------------------------------------------
    // Save (the controller wraps all of these in ONE transaction)
    // ---------------------------------------------------------------

    /**
     * Insert the report, or update it when the program already has one.
     * Writes B1, B2 (summary), B3 and B6 (declaration only: who sent it and when is set by submitReport()).
     *
     * @param array<string,mixed> $data actual_date, actual_time_start, actual_time_end, actual_location,
     *                                  actual_participants, target_attendance (%), actual_summary, objective_achieved,
     *                                  report_declaration, ref_status_id (the actual status).
     *                                  A missing key is saved as NULL.
     */
    public static function saveReport(int $programId, array $data, int $userId): void
    {
        $status      = config('app.status');
        $declaration = !empty($data['report_declaration']) ? (int) $status['YES'] : (int) $status['NO'];
        $audit       = ['program' => $programId, 'created' => $userId, 'updated' => $userId];

        // B1: actual information (ref_status_id of this table = status of the report, see submitReport())
        db()->prepare(
            'INSERT INTO program_actual_information
                (program_basic_info_id, program_actual_date, program_actual_start_time, program_actual_end_time,
                 program_actual_location, program_actual_status, program_actual_participant,
                 program_actual_target_and_attendance, created_by, updated_by)
             VALUES (:program, :date, :start, :end, :location, :status, :participant, :percent, :created, :updated)
             ON DUPLICATE KEY UPDATE program_actual_date = VALUES(program_actual_date),
                 program_actual_start_time = VALUES(program_actual_start_time),
                 program_actual_end_time = VALUES(program_actual_end_time),
                 program_actual_location = VALUES(program_actual_location),
                 program_actual_status = VALUES(program_actual_status),
                 program_actual_participant = VALUES(program_actual_participant),
                 program_actual_target_and_attendance = VALUES(program_actual_target_and_attendance),
                 updated_by = VALUES(updated_by)'
        )->execute($audit + [
            'date'        => $data['actual_date'] ?? null,
            'start'       => $data['actual_time_start'] ?? null,
            'end'         => $data['actual_time_end'] ?? null,
            'location'    => $data['actual_location'] ?? null,
            'status'      => $data['ref_status_id'] ?? null,
            'participant' => $data['actual_participants'] ?? null,
            'percent'     => $data['target_attendance'] ?? null,
        ]);

        // B2: summary
        db()->prepare(
            'INSERT INTO program_implementation_details (program_basic_info_id, program_summary_implementation, created_by, updated_by)
             VALUES (:program, :summary, :created, :updated)
             ON DUPLICATE KEY UPDATE program_summary_implementation = VALUES(program_summary_implementation),
                 updated_by = VALUES(updated_by)'
        )->execute($audit + ['summary' => $data['actual_summary'] ?? null]);

        // B3: objective achieved
        db()->prepare(
            'INSERT INTO program_achivement_success (program_basic_info_id, program_objective_achieved, created_by, updated_by)
             VALUES (:program, :objective, :created, :updated)
             ON DUPLICATE KEY UPDATE program_objective_achieved = VALUES(program_objective_achieved),
                 updated_by = VALUES(updated_by)'
        )->execute($audit + ['objective' => $data['objective_achieved'] ?? null]);

        // B6: declaration (YES = ticked, NO = not ticked)
        db()->prepare(
            'INSERT INTO program_confirming_by_implementing_officer (program_basic_info_id, program_officer_declaration, created_by, updated_by)
             VALUES (:program, :declaration, :created, :updated)
             ON DUPLICATE KEY UPDATE program_officer_declaration = VALUES(program_officer_declaration),
                 updated_by = VALUES(updated_by)'
        )->execute($audit + ['declaration' => $declaration]);
    }

    /** One activity row. An activity of another program is ignored (nothing is selected). */
    public static function saveActivity(int $programId, int $planningId, ?int $statusId, ?string $note, int $userId): void
    {
        db()->prepare(
            'INSERT INTO program_implementation_details_activity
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
            'INSERT INTO program_implementation_details_agency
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

    /** Caption of a saved photo (only of this program). */
    public static function updatePhotoCaption(int $programId, int $photoId, ?string $caption, int $userId): void
    {
        db()->prepare(
            'UPDATE program_images_evidence_implementation SET program_image_caption = :caption, updated_by = :updated
             WHERE program_images_evidence_implementation_id = :id AND program_basic_info_id = :program'
        )->execute(['caption' => $caption, 'updated' => $userId, 'id' => $photoId, 'program' => $programId]);
    }

    /** Remove the row of a saved photo (only of this program). The file is removed by the controller. */
    public static function deletePhoto(int $programId, int $photoId): void
    {
        db()->prepare(
            'DELETE FROM program_images_evidence_implementation
             WHERE program_images_evidence_implementation_id = :id AND program_basic_info_id = :program'
        )->execute(['id' => $photoId, 'program' => $programId]);
    }

    /** A new photo. $path is relative to storage/uploads. */
    public static function addPhoto(int $programId, string $path, ?string $caption, ?string $takenAt, int $userId): void
    {
        db()->prepare(
            'INSERT INTO program_images_evidence_implementation
                (program_basic_info_id, program_image_path, program_image_caption, program_image_taken_at, created_by, updated_by)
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

    /** Set the status of the saved report to "Draf". The report stays unlocked. */
    public static function markDraft(int $programId, int $userId): void
    {
        db()->prepare(
            'UPDATE program_actual_information SET ref_status_id = :status, updated_by = :updated
             WHERE program_basic_info_id = :id'
        )->execute(['status' => (int) config('app.status')['DRAFT'], 'updated' => $userId, 'id' => $programId]);
    }

    /**
     * Mark the saved report as sent (locks it) and set the status of the report to "Laporan Dikemaskini".
     * Returns false when there is no report, or it was already sent.
     */
    public static function submitReport(int $programId, int $userId): bool
    {
        $stmt = db()->prepare(
            'UPDATE program_confirming_by_implementing_officer
             SET program_officer_id = :user, program_report_submitted_at = :now, updated_by = :updated
             WHERE program_basic_info_id = :id AND program_report_submitted_at IS NULL'
        );
        $stmt->execute(['user' => $userId, 'now' => date('Y-m-d H:i:s'), 'updated' => $userId, 'id' => $programId]);

        if ($stmt->rowCount() !== 1) {
            return false;
        }

        db()->prepare(
            'UPDATE program_actual_information SET ref_status_id = :status, updated_by = :updated
             WHERE program_basic_info_id = :id'
        )->execute(['status' => (int) config('app.status')['REPORT_UPDATED'], 'updated' => $userId, 'id' => $programId]);

        return true;
    }
}
