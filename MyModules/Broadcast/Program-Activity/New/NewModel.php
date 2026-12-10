<?php
declare(strict_types=1);

/**
 * NewProgramModel: database queries for the "Daftar Program" page (New.php).
 *
 * Only talks to the database. No sessions, redirects or HTML here.
 * Related tables: program_basic_info, program_target_group, program_partnership_agency,
 * program_objective, program_summary_planning, program_management_info,
 * ref_program_type, ref_target_group, ref_section, ref_department, ref_status.
 */
final class NewProgramModel
{
    // ---------------------------------------------------------------
    // Choices for the form
    // ---------------------------------------------------------------

    /**
     * Active program categories for the "Kategori Program" dropdown.
     *
     * @return array<int,array{ref_program_type_id:int,ref_program_type_description:string}>
     */
    public static function categoryOptions(): array
    {
        $stmt = db()->prepare(
            'SELECT ref_program_type_id, ref_program_type_description
             FROM ref_program_type
             WHERE ref_status_id = :active
             ORDER BY ref_program_type_id ASC'
        );
        $stmt->execute(['active' => config('app.status')['ACTIVE']]);

        return $stmt->fetchAll();
    }

    /**
     * Active target groups for the "Kumpulan Sasaran" choices.
     *
     * @return array<int,array{ref_target_group_id:int,ref_target_group_code:string,ref_target_group_description:string}>
     */
    public static function targetGroupOptions(): array
    {
        $stmt = db()->prepare(
            'SELECT ref_target_group_id, ref_target_group_code, ref_target_group_description
             FROM ref_target_group
             WHERE ref_status_id = :active
             ORDER BY ref_target_group_id ASC'
        );
        $stmt->execute(['active' => config('app.status')['ACTIVE']]);

        return $stmt->fetchAll();
    }

    /**
     * Active sections of JKAKS for the "Bahagian / Unit Bertanggungjawab" dropdown.
     *
     * @return array<int,array{ref_section_id:int,ref_section_name:string}>
     */
    public static function sectionOptions(): array
    {
        $stmt = db()->prepare(
            'SELECT s.ref_section_id, s.ref_section_name
             FROM ref_section s
             JOIN ref_department d ON d.ref_department_id = s.ref_department_id
             WHERE d.ref_department_code = :department AND s.ref_status_id = :active
             ORDER BY s.ref_section_code ASC'
        );
        $stmt->execute(['department' => 'JKAKS', 'active' => config('app.status')['ACTIVE']]);

        return $stmt->fetchAll();
    }

    /**
     * The approval statuses, in the order they are shown on the form.
     *
     * @return array<int,string> ref_status_id => text
     */
    public static function approvalStatusOptions(): array
    {
        $status = config('app.status');
        $ids    = [$status['IN_PROGRESS'], $status['NOT_APPROVED'], $status['APPROVED']];
        $in     = implode(',', array_map('intval', $ids)); // IDs come from config, not from the user

        $rows = db()->query("SELECT ref_status_id, ref_status_description FROM ref_status WHERE ref_status_id IN ({$in})")
            ->fetchAll(PDO::FETCH_KEY_PAIR);

        $options = [];
        foreach ($ids as $id) {
            if (isset($rows[$id])) {
                $options[$id] = (string) $rows[$id];
            }
        }
        return $options;
    }

    // ---------------------------------------------------------------
    // Save (the controller wraps all of these in ONE transaction)
    // ---------------------------------------------------------------

    /** Section 1. Returns the new program_basic_info_id. */
    public static function createBasicInfo(string $refNo, array $data, int $userId): int
    {
        db()->prepare(
            'INSERT INTO program_basic_info
                (program_reference_no, program_name, program_category, program_date, program_time_start,
                 program_time_end, program_location, program_division_responsibility_id,
                 program_officer_coordinator, program_officer_executor, created_by, updated_by, ref_status_id)
             VALUES
                (:ref, :name, :category, :date, :start, :end, :location, :division,
                 :coordinator, :executor, :user, :user2, :status)'
        )->execute([
            'ref'         => $refNo,
            'name'        => $data['nama_program'],
            'category'    => $data['kategori_program'],
            'date'        => $data['tarikh_program'],
            'start'       => $data['masa_mula'],
            'end'         => $data['masa_tamat'],
            'location'    => $data['lokasi_program'],
            'division'    => $data['bahagian_unit'] ?: null,
            'coordinator' => $data['pegawai_penyelaras'] ?: null,
            'executor'    => $data['pegawai_pelaksana'] ?: null,
            'user'        => $userId,
            'user2'       => $userId,
            'status'      => config('app.status')['IN_PROGRESS'],   // approval status
        ]);

        return (int) db()->lastInsertId();
    }

    /** Section 2. $other is the text typed for "Lain-Lain" (null for the other groups). */
    public static function createTargetGroup(int $programId, int $groupId, ?string $other, int $participants, int $userId): void
    {
        self::insert('program_target_group', [
            'program_basic_info_id'      => $programId,
            'program_target_group'       => $groupId,
            'program_target_group_other' => $other,
            'program_total_participant'  => $participants,
        ], $userId);
    }

    /** Section 3: one agency row. */
    public static function createAgency(int $programId, array $row, int $userId): void
    {
        self::insert('program_partnership_agency', [
            'program_basic_info_id'    => $programId,
            'program_agency_name'      => $row['nama_agensi'],
            'program_strategic_partner' => $row['rakan_strategik'] ?: null,
            'program_role_description' => $row['peranan'] ?: null,
            'program_involvement'      => $row['penglibatan'] ?: null,
        ], $userId);
    }

    /** Section 4: one objective. */
    public static function createObjective(int $programId, string $objective, int $userId): void
    {
        self::insert('program_objective', [
            'program_basic_info_id'  => $programId,
            'program_objective_info' => $objective,
        ], $userId);
    }

    /** Section 5: one planned activity (the synopsis is kept on every row). */
    public static function createSummary(int $programId, ?string $synopsis, ?string $activity, int $userId): void
    {
        self::insert('program_summary_planning', [
            'program_basic_info_id'     => $programId,
            'program_synopsis'          => $synopsis,
            'program_planning_activity' => $activity,
        ], $userId);
    }

    /** Section 6 (optional). */
    public static function createManagementInfo(int $programId, ?string $expenses, ?string $source, int $userId): void
    {
        self::insert('program_management_info', [
            'program_basic_info_id'        => $programId,
            'program_estimated_expenses'   => $expenses,
            'program_source_of_allocation' => $source,
        ], $userId);
    }

    /**
     * Insert one row and fill created_by / updated_by.
     * The table and column names are fixed text from this class, never from the user.
     *
     * @param array<string,mixed> $data column => value
     */
    private static function insert(string $table, array $data, int $userId): void
    {
        $data += ['created_by' => $userId, 'updated_by' => $userId];

        $columns = implode(', ', array_keys($data));
        $values  = ':' . implode(', :', array_keys($data));

        db()->prepare("INSERT INTO {$table} ({$columns}) VALUES ({$values})")->execute($data);
    }
}
