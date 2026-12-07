<?php
declare(strict_types=1);

/**
 * Program & activity reference number (program_basic_info.program_reference_no).
 *
 * Format:  {department code}/{program type description}/{year}/{running number, 4 digits}
 * Example: JKAKS/PENDIDIKAN/2026/0001
 *
 * - department code    ref_department.ref_department_code (default: JKAKS)
 * - program type       ref_program_type.ref_program_type_description (the category chosen in the form), in UPPERCASE
 * - year               the current year
 * - running number     0001, 0002, ... The count starts again at 0001 every new year and is
 *                      shared by all departments and program types.
 *
 * The running number is kept in the table ref_no_counters (see database/migrations/main-db/ref_no_counters.sql).
 * It is taken with ONE atomic SQL statement, so two programs saved at the same moment never get the same number.
 *
 * Usage (inside the code that saves a new program):
 *   require_once APP_PATH . '/api/refNo/programactivityRefNo.php';
 *   $refNo = generateProgramActivityRefNo($programTypeId);
 *
 * Tip: call it in the SAME transaction that inserts the program. If the insert fails and the transaction
 * is rolled back, the number is given back and no gap is left in the list.
 */

const PROGRAM_REFNO_COUNTER    = 'ISISA/PROG';   // name of the counter in ref_no_counters
const PROGRAM_REFNO_DEPARTMENT = 'JKAKS';        // default department code
const PROGRAM_REFNO_DIGITS     = 4;

if (!function_exists('formatProgramActivityRefNo')) {
    /** Build the text only (no database). formatProgramActivityRefNo('JKAKS', 'Pendidikan', 2026, 7) -> "JKAKS/PENDIDIKAN/2026/0007" */
    function formatProgramActivityRefNo(string $departmentCode, string $programTypeName, int $year, int $number): string
    {
        return sprintf(
            '%s/%s/%d/%0' . PROGRAM_REFNO_DIGITS . 'd',
            $departmentCode,
            mb_strtoupper($programTypeName),
            $year,
            $number
        );
    }
}

if (!function_exists('programRefNoDepartmentCode')) {
    /** The code of an active department, e.g. "JKAKS". Returns null when it does not exist. */
    function programRefNoDepartmentCode(string $code = PROGRAM_REFNO_DEPARTMENT): ?string
    {
        $stmt = db()->prepare(
            'SELECT ref_department_code FROM ref_department
             WHERE ref_department_code = :code AND ref_status_id = :active LIMIT 1'
        );
        $stmt->execute(['code' => $code, 'active' => config('app.status')['ACTIVE']]);

        $found = $stmt->fetchColumn();
        return $found === false ? null : (string) $found;
    }
}

if (!function_exists('programRefNoTypeName')) {
    /** The description of an active program type, e.g. "Pendidikan". Returns null when it does not exist. */
    function programRefNoTypeName(int $programTypeId): ?string
    {
        $stmt = db()->prepare(
            'SELECT ref_program_type_description FROM ref_program_type
             WHERE ref_program_type_id = :id AND ref_status_id = :active LIMIT 1'
        );
        $stmt->execute(['id' => $programTypeId, 'active' => config('app.status')['ACTIVE']]);

        $found = $stmt->fetchColumn();
        return $found === false ? null : (string) $found;
    }
}

if (!function_exists('previewProgramActivityRefNo')) {
    /**
     * What the NEXT reference number would look like, to show it in the form.
     * No number is taken here: the real one is given out by generateProgramActivityRefNo() when the
     * program is saved, and it can be higher if someone else saves a program first.
     */
    function previewProgramActivityRefNo(string $programTypeName, string $departmentCode = PROGRAM_REFNO_DEPARTMENT): string
    {
        $year = (int) date('Y');

        $stmt = db()->prepare('SELECT last_no FROM ref_no_counters WHERE prefix = :prefix AND year = :year');
        $stmt->execute(['prefix' => PROGRAM_REFNO_COUNTER, 'year' => $year]);

        return formatProgramActivityRefNo($departmentCode, $programTypeName, $year, (int) $stmt->fetchColumn() + 1);
    }
}

if (!function_exists('generateProgramActivityRefNo')) {
    /**
     * Give out the next program reference number.
     *
     * @param int      $programTypeId  ref_program_type.ref_program_type_id
     * @param string   $departmentCode ref_department.ref_department_code
     * @param int|null $year           Only for tests. Default: the current year.
     * @throws InvalidArgumentException when the program type or department is not found / not active.
     */
    function generateProgramActivityRefNo(int $programTypeId, string $departmentCode = PROGRAM_REFNO_DEPARTMENT, ?int $year = null): string
    {
        // Check both values BEFORE taking a number, so a wrong input never uses one up
        $department = programRefNoDepartmentCode($departmentCode);
        if ($department === null) {
            throw new InvalidArgumentException('Unknown department for the program reference number.');
        }
        $type = programRefNoTypeName($programTypeId);
        if ($type === null) {
            throw new InvalidArgumentException('Unknown program type for the program reference number.');
        }
        $year ??= (int) date('Y');

        $pdo = db();

        // Create the row for this year on first use, otherwise add 1.
        // LAST_INSERT_ID(expr) keeps the new value for THIS connection, so we can read it back safely.
        $pdo->prepare(
            'INSERT INTO ref_no_counters (prefix, year, last_no)
             VALUES (:prefix, :year, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE last_no = LAST_INSERT_ID(last_no + 1)'
        )->execute(['prefix' => PROGRAM_REFNO_COUNTER, 'year' => $year]);

        return formatProgramActivityRefNo($department, $type, $year, (int) $pdo->lastInsertId());
    }
}
