<?php
declare(strict_types=1);

/**
 * NewController: the logic of the "Daftar Program" page (New.php).
 *
 * New.php calls handleNewProgram() once. The function:
 *   - on a normal page view (GET): returns the dropdown / radio choices and the messages to show
 *   - on a form submit (POST): validates all 6 sections, creates the reference number, saves
 *     everything in ONE transaction, writes the audit log, then ALWAYS redirects
 *     (Post/Redirect/Get), so pressing Refresh never saves the program twice.
 *     When saving is refused, what the user typed is kept and the form is filled again.
 *
 * Rules:
 *   - Section 1: name, category, date, start time, end time and location are required.
 *                The end time must be after the start time.
 *   - Section 2: target group and number of participants are required.
 *                "Lain-Lain" also needs the text that describes the group.
 *   - Section 3: any number of agencies (the agency name is required in each).
 *   - Section 4: at most 3 objectives.
 *   - Section 5: synopsis and any number of planned activities.
 *   - Section 6: optional. Saved only when something is filled in.
 *
 * CSRF is already checked for every POST by core/includes/csrf.php.
 *
 * Audit log (table: audits, auditable_type = program_basic_info):
 *   CREATED        a program was registered
 *   CREATE_FAILED  saving was refused (validation / database error)
 * audits.auditable_id is required, so a failed save uses 0 (no program exists yet).
 */

require_once __DIR__ . '/NewModel.php';
require_once APP_PATH . '/api/refNo/programactivityRefNo.php';

const PROGRAM_TABLE          = 'program_basic_info';
const PROGRAM_OBJECTIVE_MAX  = 3;
const PROGRAM_ROWS_MAX       = 50;     // a safe upper limit for agencies / activities
const PROGRAM_TEXT_MAX       = 1000;   // long text (textarea)

if (!function_exists('programText')) {
    /** A text value: trimmed, spaces collapsed (line breaks kept for multi-line fields). */
    function programText(mixed $value, bool $multiline = false): string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $multiline
            ? trim((string) preg_replace('/[ \t]+/u', ' ', str_replace("\r\n", "\n", $value)))
            : trim((string) preg_replace('/\s+/u', ' ', $value));
    }
}

if (!function_exists('programUpperRows')) {
    /**
     * Every text of the popup table rows in capital letters.
     *
     * @param  array<int,array<string,string>> $rows
     * @return array<int,array<string,string>>
     */
    function programUpperRows(array $rows): array
    {
        return array_map(static fn (array $row): array => array_map('mb_strtoupper', $row), $rows);
    }
}

if (!function_exists('programRows')) {
    /**
     * The rows of one popup table, e.g. $_POST['agensi'][0]['nama_agensi'].
     * Empty rows are skipped.
     *
     * @param  array<string,bool> $fields field name => is it multi-line?
     * @return array<int,array<string,string>>
     */
    function programRows(string $key, array $fields): array
    {
        $rows = [];
        foreach (is_array($_POST[$key] ?? null) ? $_POST[$key] : [] as $posted) {
            if (!is_array($posted)) {
                continue;
            }
            $row = [];
            foreach ($fields as $field => $multiline) {
                $row[$field] = programText($posted[$field] ?? '', $multiline);
            }
            if (implode('', $row) !== '') {
                $rows[] = $row;
            }
        }
        return $rows;
    }
}

if (!function_exists('programRead')) {
    /**
     * Read everything the user typed. The keys are the input names in New.php.
     *
     * @return array<string,mixed>
     */
    function programRead(): array
    {
        return [
            // Section 1
            'nama_program'          => mb_strtoupper(programText($_POST['nama_program'] ?? '')),
            'kategori_program'      => toInt($_POST['kategori_program'] ?? 0),
            'tarikh_program'        => programText($_POST['tarikh_program'] ?? ''),
            'masa_mula'             => programText($_POST['masa_mula'] ?? ''),
            'masa_tamat'            => programText($_POST['masa_tamat'] ?? ''),
            'lokasi_program'        => mb_strtoupper(programText($_POST['lokasi_program'] ?? '', true)),
            'bahagian_unit'         => toInt($_POST['bahagian_unit'] ?? 0),   // ref_section_id, 0 = not chosen
            'pegawai_penyelaras'    => mb_strtoupper(programText($_POST['pegawai_penyelaras'] ?? '')),
            'pegawai_pelaksana'     => mb_strtoupper(programText($_POST['pegawai_pelaksana'] ?? '')),
            // Section 2
            'kumpulan_sasaran'      => toInt($_POST['kumpulan_sasaran'] ?? 0),
            'kumpulan_sasaran_lain' => programText($_POST['kumpulan_sasaran_lain'] ?? ''),
            'jumlah_peserta'        => programText($_POST['jumlah_peserta'] ?? ''),
            // Section 3, 4 and 5 (tables)
            'agensi'                => programUpperRows(programRows('agensi', ['nama_agensi' => false, 'peranan' => true])),
            'objektif'              => programUpperRows(programRows('objektif', ['objektif_program' => true])),
            'sinopsis_program'      => mb_strtoupper(programText($_POST['sinopsis_program'] ?? '')),
            'aktiviti'              => programUpperRows(programRows('aktiviti', ['pengisian_aktiviti' => true])),
            // Section 6
            'anggaran_perbelanjaan' => programText($_POST['anggaran_perbelanjaan'] ?? ''),
            'sumber_peruntukan'     => mb_strtoupper(programText($_POST['sumber_peruntukan'] ?? '')),
            'status_kelulusan'      => toInt($_POST['status_kelulusan'] ?? 0),
        ];
    }
}

if (!function_exists('programCheck')) {
    /**
     * Check the typed values. $choices holds the valid options (see handleNewProgram()).
     *
     * @return array{0:string,1:string}|null [tab to open, error message], or null when everything is fine
     */
    function programCheck(array $data, array $choices): ?array
    {
        $tooLong = static fn (string $value, int $max): bool => mb_strlen($value) > $max;

        // ---------- Section 1 ----------
        if ($data['nama_program'] === '' || $tooLong($data['nama_program'], 255)) {
            return ['Asas', 'Sila isi Nama Program / Aktiviti (maksimum 255 aksara).'];
        }
        if (!in_array($data['kategori_program'], array_map('intval', array_column($choices['categories'], 'ref_program_type_id')), true)) {
            return ['Asas', 'Sila pilih Kategori Program.'];
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $data['tarikh_program']);
        if ($date === false || $date->format('Y-m-d') !== $data['tarikh_program']) {
            return ['Asas', 'Sila pilih Tarikh Program yang sah.'];
        }
        $time = '/^([01]\d|2[0-3]):[0-5]\d$/';
        if (!preg_match($time, $data['masa_mula']) || !preg_match($time, $data['masa_tamat'])) {
            return ['Asas', 'Sila isi Masa Mula dan Masa Tamat.'];
        }
        if ($data['masa_tamat'] <= $data['masa_mula']) {
            return ['Asas', 'Masa Tamat mestilah selepas Masa Mula.'];
        }
        if ($data['lokasi_program'] === '' || $tooLong($data['lokasi_program'], 255)) {
            return ['Asas', 'Sila isi Lokasi Program (maksimum 255 aksara).'];
        }
        // Optional, but a chosen unit must be one of the JKAKS sections
        if ($data['bahagian_unit'] !== 0
            && !in_array($data['bahagian_unit'], array_map('intval', array_column($choices['sections'], 'ref_section_id')), true)) {
            return ['Asas', 'Sila pilih Bahagian / Unit Bertanggungjawab daripada senarai.'];
        }
        if ($tooLong($data['pegawai_penyelaras'], 150) || $tooLong($data['pegawai_pelaksana'], 150)) {
            return ['Asas', 'Nama pegawai terlalu panjang.'];
        }

        // ---------- Section 2 ----------
        $group = programTargetGroup($data['kumpulan_sasaran'], $choices['targetGroups']);
        if ($group === null) {
            return ['Sasaran', 'Sila pilih Kumpulan Sasaran.'];
        }
        if ($group['ref_target_group_code'] === 'OTHERS'
            && ($data['kumpulan_sasaran_lain'] === '' || $tooLong($data['kumpulan_sasaran_lain'], 255))) {
            return ['Sasaran', 'Sila nyatakan kumpulan sasaran Lain-Lain (maksimum 255 aksara).'];
        }
        $participants = toInt($data['jumlah_peserta']);
        if ($participants < 1 || $participants > 1000000) {
            return ['Sasaran', 'Sila isi Jumlah Peserta (1 hingga 1,000,000).'];
        }

        // ---------- Section 3 ----------
        if (count($data['agensi']) > PROGRAM_ROWS_MAX) {
            return ['Agensi', 'Terlalu banyak rekod agensi (maksimum ' . PROGRAM_ROWS_MAX . ').'];
        }
        foreach ($data['agensi'] as $row) {
            if ($row['nama_agensi'] === '') {
                return ['Agensi', 'Setiap rekod agensi mesti mempunyai Nama Agensi / Rakan Strategik.'];
            }
            if ($tooLong($row['nama_agensi'], 255) || $tooLong($row['peranan'], PROGRAM_TEXT_MAX)) {
                return ['Agensi', 'Maklumat agensi terlalu panjang.'];
            }
        }

        // ---------- Section 4 ----------
        if (count($data['objektif']) > PROGRAM_OBJECTIVE_MAX) {
            return ['Objektif', 'Objektif Program dihadkan kepada ' . PROGRAM_OBJECTIVE_MAX . ' sahaja.'];
        }
        foreach ($data['objektif'] as $row) {
            if ($tooLong($row['objektif_program'], PROGRAM_TEXT_MAX)) {
                return ['Objektif', 'Objektif Program terlalu panjang (maksimum ' . PROGRAM_TEXT_MAX . ' aksara).'];
            }
        }

        // ---------- Section 5 ----------
        if ($tooLong($data['sinopsis_program'], PROGRAM_TEXT_MAX)) {
            return ['Ringkasan', 'Sinopsis terlalu panjang (maksimum ' . PROGRAM_TEXT_MAX . ' aksara).'];
        }
        if (count($data['aktiviti']) > PROGRAM_ROWS_MAX) {
            return ['Ringkasan', 'Terlalu banyak rekod aktiviti (maksimum ' . PROGRAM_ROWS_MAX . ').'];
        }
        foreach ($data['aktiviti'] as $row) {
            if ($tooLong($row['pengisian_aktiviti'], PROGRAM_TEXT_MAX)) {
                return ['Ringkasan', 'Pengisian / Aktiviti terlalu panjang (maksimum ' . PROGRAM_TEXT_MAX . ' aksara).'];
            }
        }

        // ---------- Section 6 (optional) ----------
        if ($data['anggaran_perbelanjaan'] !== '' && !preg_match('/^\d{1,13}(\.\d{1,2})?$/', $data['anggaran_perbelanjaan'])) {
            return ['Pengurusan', 'Anggaran Perbelanjaan tidak sah (cth: 1500.00).'];
        }
        if ($tooLong($data['sumber_peruntukan'], 255)) {
            return ['Pengurusan', 'Sumber Peruntukan terlalu panjang (maksimum 255 aksara).'];
        }
        // A new program can only be "Dalam Proses" (the other radios are disabled on the form)
        if ($data['status_kelulusan'] !== 0 && $data['status_kelulusan'] !== (int) config('app.status')['IN_PROGRESS']) {
            return ['Pengurusan', 'Status Kelulusan tidak sah.'];
        }
        return null;
    }
}

if (!function_exists('programTargetGroup')) {
    /** The chosen target group row, or null when the ID is not one of the choices. */
    function programTargetGroup(int $id, array $groups): ?array
    {
        foreach ($groups as $group) {
            if ((int) $group['ref_target_group_id'] === $id) {
                return $group;
            }
        }
        return null;
    }
}

if (!function_exists('programFail')) {
    /**
     * Saving was refused: write it to the audit log, keep what was typed, go back to the right tab.
     */
    function programFail(string $tab, string $message, array $data): never
    {
        audit('CREATE_FAILED', PROGRAM_TABLE, 0, null, ['reason' => $message, 'nama_program' => $data['nama_program']]);

        setFlash('error', $message);
        $_SESSION['program_old'] = $data + ['tab' => $tab];

        redirect(routeUrl('broadcast-program-new'), 303);
    }
}

if (!function_exists('programSave')) {
    /** Handle the form POST. */
    function programSave(array $choices): never
    {
        $userId = (int) currentUserId();

        // 1. Read and check
        $data  = programRead();
        $error = programCheck($data, $choices);
        if ($error !== null) {
            programFail($error[0], $error[1], $data);
        }

        // 2. Save. The reference number and all 6 sections are saved together:
        //    if anything fails, nothing is saved and the number is given back.
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $refNo = generateProgramActivityRefNo($data['kategori_program']);
            $id    = NewProgramModel::createBasicInfo($refNo, $data, $userId);

            $group = programTargetGroup($data['kumpulan_sasaran'], $choices['targetGroups']);
            NewProgramModel::createTargetGroup(
                $id,
                $data['kumpulan_sasaran'],
                $group['ref_target_group_code'] === 'OTHERS' ? $data['kumpulan_sasaran_lain'] : null,
                toInt($data['jumlah_peserta']),
                $userId
            );

            foreach ($data['agensi'] as $row) {
                NewProgramModel::createAgency($id, $row, $userId);
            }
            foreach ($data['objektif'] as $row) {
                NewProgramModel::createObjective($id, $row['objektif_program'], $userId);
            }

            $synopsis   = $data['sinopsis_program'] !== '' ? $data['sinopsis_program'] : null;
            $activities = array_column($data['aktiviti'], 'pengisian_aktiviti');
            if ($activities === [] && $synopsis !== null) {
                $activities = [null];   // a synopsis without activities still needs one row
            }
            foreach ($activities as $activity) {
                NewProgramModel::createSummary($id, $synopsis, $activity, $userId);
            }

            if ($data['anggaran_perbelanjaan'] !== '' || $data['sumber_peruntukan'] !== '') {
                NewProgramModel::createManagementInfo(
                    $id,
                    $data['anggaran_perbelanjaan'] !== '' ? $data['anggaran_perbelanjaan'] : null,
                    $data['sumber_peruntukan'] !== '' ? $data['sumber_peruntukan'] : null,
                    $userId
                );
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[PROGRAM] ' . $e->getMessage());
            programFail('Asas', 'Program tidak dapat disimpan. Sila cuba lagi.', $data);
        }

        audit('CREATED', PROGRAM_TABLE, $id, null, ['program_reference_no' => $refNo] + $data);
        setFlash('success', "Program berjaya didaftarkan. No. Rujukan: {$refNo}");
        redirect(routeUrl('broadcast-program-new'), 303);
    }
}

if (!function_exists('handleNewProgram')) {
    /**
     * Run the "Daftar Program" page logic.
     *
     * @return array{
     *   categories: array<int,array<string,mixed>>,
     *   targetGroups: array<int,array<string,mixed>>,
     *   sections: array<int,array<string,mixed>>,
     *   approvalStatuses: array<int,string>,
     *   refPreview: array<int,string>,
     *   old: array<string,mixed>,
     *   flash: array<int,array{type:string,message:string}>
     * }
     */
    function handleNewProgram(): array
    {
        requireAuth();

        $choices = [
            'categories'       => NewProgramModel::categoryOptions(),
            'targetGroups'     => NewProgramModel::targetGroupOptions(),
            'sections'         => NewProgramModel::sectionOptions(),
            'approvalStatuses' => NewProgramModel::approvalStatusOptions(),
        ];

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            programSave($choices);
        }

        // ---------- Normal page view ----------
        // What the user typed when the last save was refused (shown once)
        $old = $_SESSION['program_old'] ?? [];
        unset($_SESSION['program_old']);

        // Preview of the next reference number: one text per category (0 = no category chosen yet)
        $refPreview = [0 => previewProgramActivityRefNo('[Kategori]')];
        foreach ($choices['categories'] as $category) {
            $refPreview[(int) $category['ref_program_type_id']] = previewProgramActivityRefNo((string) $category['ref_program_type_description']);
        }

        return $choices + [
            'refPreview' => $refPreview,
            'old'        => is_array($old) ? $old : [],
            'flash'      => pullFlash(),
        ];
    }
}
