<?php
declare(strict_types=1);

/**
 * EditController: the logic of "Kemaskini Program" (Edit.php), Bahagian B.
 *
 * Edit.php calls handleEditProgram() once. The function:
 *   - on a normal page view (GET): returns the Bahagian A data (same as "Lihat Program")
 *     and the saved Bahagian B report
 *   - on a form submit (POST): validates, saves everything in ONE transaction, writes the
 *     audit log, then ALWAYS redirects (Post/Redirect/Get)
 *
 * POST action=save_draft (\"Draf\"): the same fields are saved with status Draf, nothing is required,
 *                        photos are saved too and the report stays unlocked.
 * photo[<id>][caption], photo[<id>][remove]: photos saved by an earlier Draf.
 *
 * POST action=submit_report ("Hantar Laporan"): the fields are checked, saved, then the report
 *                           is locked (submitted_at) and cannot be changed again.
 *
 * Required to submit: status pelaksanaan, ringkasan and akuan. When the status is "Selesai"
 * also: tarikh, masa, lokasi, jumlah peserta, objektif, the status of every activity and at
 * least 6 photos.
 *
 * Photos (JPG / PNG, 5 MB each) are uploaded together with the form and kept in
 * storage/uploads/event/{user_id}/ (user = who uploaded). The database keeps the path.
 * The browser cannot open storage/ directly: see editProgramPhoto() and routes/web.php.
 *
 * Input names: actual_date, actual_time_start, actual_time_end, actual_location, actual_status,
 * actual_participants, actual_summary, activity[<id>][status], activity[<id>][note],
 * agency[<id>], objective_achieved, report_declaration, photos[] (files), new_caption[n],
 * new_taken_at[n].
 *
 * CSRF is already checked by core/includes/csrf.php.
 * Audit log (auditable_type = program_basic_info): REPORT_SUBMITTED.
 */

require_once __DIR__ . '/EditModel.php';
require_once dirname(__DIR__) . '/View-Program/ViewProgramController.php'; // Bahagian A + who may see it

if (!function_exists('editProgramText')) {
    /** A text value: trimmed, with normal line breaks. */
    function editProgramText(mixed $value): string
    {
        return is_scalar($value) ? trim(str_replace("\r\n", "\n", (string) $value)) : '';
    }
}

if (!function_exists('editProgramRead')) {
    /**
     * Read what the user typed. Rows that are not part of this program are ignored.
     *
     * @param  array<int,array<string,mixed>> $activities from EditProgramModel::activities()
     * @param  array<int,array<string,mixed>> $agencies   from EditProgramModel::agencies()
     * @return array<string,mixed>
     */
    function editProgramRead(array $activities, array $agencies): array
    {
        $data = [
            'actual_date'         => editProgramText($_POST['actual_date'] ?? ''),
            'actual_time_start'   => editProgramText($_POST['actual_time_start'] ?? ''),
            'actual_time_end'     => editProgramText($_POST['actual_time_end'] ?? ''),
            'actual_location'     => editProgramText($_POST['actual_location'] ?? ''),
            'actual_status'       => toInt($_POST['actual_status'] ?? 0),
            'actual_participants' => editProgramText($_POST['actual_participants'] ?? ''),
            'actual_summary'      => editProgramText($_POST['actual_summary'] ?? ''),
            'objective_achieved'  => toInt($_POST['objective_achieved'] ?? 0),   // ref_status_id, 0 = not chosen
            'report_declaration'  => isset($_POST['report_declaration']) ? 1 : 0,
            'activity'            => [],
            'agency'              => [],
        ];

        foreach ($activities as $row) {
            $id     = (int) $row['program_summary_planning_id'];
            $posted = is_array($_POST['activity'][$id] ?? null) ? $_POST['activity'][$id] : [];

            $data['activity'][$id] = [
                'status' => toInt($posted['status'] ?? 0),
                'note'   => editProgramText($posted['note'] ?? ''),
            ];
        }
        foreach ($agencies as $row) {
            $id = (int) $row['program_partnership_agency_id'];

            $data['agency'][$id] = editProgramText($_POST['agency'][$id] ?? '');
        }
        return $data;
    }
}

if (!function_exists('editProgramReadPhotos')) {
    /**
     * The chosen files. new_caption[n] / new_taken_at[n] belong to the n-th chosen file.
     *
     * @return array<int,array<string,mixed>>
     */
    function editProgramReadPhotos(): array
    {
        $photos = [];
        $files  = $_FILES['photos'] ?? null;
        foreach (is_array($files['name'] ?? null) ? $files['name'] : [] as $n => $name) {
            if ((int) $files['error'][$n] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $photos[] = [
                'name'     => (string) $name,
                'tmp_name' => (string) $files['tmp_name'][$n],
                'error'    => (int) $files['error'][$n],
                'size'     => (int) $files['size'][$n],
                'caption'  => editProgramText($_POST['new_caption'][$n] ?? ''),
                'taken_at' => editProgramText($_POST['new_taken_at'][$n] ?? ''),
            ];
        }
        return $photos;
    }
}

if (!function_exists('editProgramDateTime')) {
    /** "2026-12-24T09:30" (datetime-local) to "2026-12-24 09:30:00". Null when empty or not valid. */
    function editProgramDateTime(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);

        return $date !== false && $date->format('Y-m-d\TH:i') === $value ? $date->format('Y-m-d H:i:s') : null;
    }
}

if (!function_exists('editProgramCheckPhotos')) {
    /**
     * Check the captions, dates and files BEFORE anything is saved.
     * The file type is read from the content, so a renamed file is caught.
     *
     * @return string|null An error message, or null when everything is fine
     */
    function editProgramCheckPhotos(array $photos): ?string
    {
        if (count($photos) > PROGRAM_PHOTO_MAX) {
            return 'Terlalu banyak gambar (maksimum ' . PROGRAM_PHOTO_MAX . ').';
        }

        foreach ($photos as $file) {
            if (mb_strlen($file['caption']) > 255) {
                return 'Keterangan gambar terlalu panjang (maksimum 255 aksara).';
            }
            if ($file['taken_at'] !== '' && editProgramDateTime($file['taken_at']) === null) {
                return 'Tarikh dan masa gambar tidak sah.';
            }

            $label = mb_substr(basename($file['name']), 0, 60);
            if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > PROGRAM_PHOTO_BYTES) {
                return "Gambar {$label} terlalu besar (maksimum 5 MB).";
            }
            if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                return "Gambar {$label} gagal dimuat naik. Sila cuba lagi.";
            }
            $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!isset(PROGRAM_PHOTO_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
                return "Fail {$label} bukan gambar JPG atau PNG yang sah.";
            }
        }

        return null;
    }
}

if (!function_exists('editProgramStorePhoto')) {
    /**
     * Save a file that passed editProgramCheckPhotos() in storage/uploads/event/{user_id}/.
     *
     * @return string The path to keep in the database, relative to storage/uploads
     * @throws RuntimeException when the file cannot be saved
     */
    function editProgramStorePhoto(array $file, int $userId): string
    {
        $relativeDir = PROGRAM_PHOTO_DIR . '/' . $userId;
        $dir         = UPLOAD_PATH . '/' . $relativeDir;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create the upload folder.');
        }

        // Random name: the original name is never used
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . PROGRAM_PHOTO_TYPES[$mime];

        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('Cannot save the uploaded file.');
        }
        return $relativeDir . '/' . $name;
    }
}

if (!function_exists('editProgramPhotoFile')) {
    /**
     * The real file on disk for a path kept in the database.
     * Returns null unless the file really is inside storage/uploads/event (blocks "../" tricks).
     */
    function editProgramPhotoFile(string $relative): ?string
    {
        if (!str_starts_with($relative, PROGRAM_PHOTO_DIR . '/')) {
            return null;
        }
        $base = realpath(UPLOAD_PATH . '/' . PROGRAM_PHOTO_DIR);
        $file = realpath(UPLOAD_PATH . '/' . $relative);

        if ($base === false || $file === false || !is_file($file) || !str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $file;
    }
}

if (!function_exists('editProgramDeleteFiles')) {
    /** @param string[] $paths relative to storage/uploads */
    function editProgramDeleteFiles(array $paths): void
    {
        foreach ($paths as $relative) {
            $file = editProgramPhotoFile($relative);
            if ($file !== null) {
                @unlink($file);
            }
        }
    }
}

if (!function_exists('editProgramPhoto')) {
    /** Show one photo (route broadcast-program-photo?id=). Only for who may see the program. */
    function editProgramPhoto(): never
    {
        requireAuth();

        $photo = EditProgramModel::photo(toInt($_GET['id'] ?? 0));
        $file  = $photo !== null ? editProgramPhotoFile((string) $photo['photo_path']) : null;
        if ($file === null || ViewProgramModel::find((int) $photo['program_basic_info_id'],
                programListScopeUserId(), programListReviewStatuses()) === null) {
            respondError(404, 'Gambar tidak ditemui.');
        }

        header('Content-Type: ' . (str_ends_with($file, '.png') ? 'image/png' : 'image/jpeg'));
        header('Content-Length: ' . filesize($file));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($file);
        exit;
    }
}

if (!function_exists('editProgramCheck')) {
    /**
     * Check the typed values.
     *
     * @return array{0:int,1:string}|null [tab to open (0-4), error message], or null when everything is fine
     */
    function editProgramCheck(array $data, bool $draft = false): ?array
    {
        $status  = config('app.status');
        $tooLong = static fn (string $value, int $max): bool => mb_strlen($value) > $max;
        $time    = '/^([01]\d|2[0-3]):[0-5]\d$/';

        // ---------- Format ----------
        if ($data['actual_date'] !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $data['actual_date']);
            if ($date === false || $date->format('Y-m-d') !== $data['actual_date']) {
                return [0, 'Tarikh Pelaksanaan Sebenar tidak sah.'];
            }
        }
        foreach (['actual_time_start', 'actual_time_end'] as $field) {
            if ($data[$field] !== '' && !preg_match($time, $data[$field])) {
                return [0, 'Masa Sebenar tidak sah.'];
            }
        }
        if ($data['actual_time_start'] !== '' && $data['actual_time_end'] !== ''
            && $data['actual_time_end'] <= $data['actual_time_start']) {
            return [0, 'Masa Tamat Sebenar mestilah selepas Masa Mula Sebenar.'];
        }
        if ($tooLong($data['actual_location'], 255)) {
            return [0, 'Lokasi Sebenar terlalu panjang (maksimum 255 aksara).'];
        }
        $statuses = [(int) $status['COMPLETED'], (int) $status['POSTPONED'], (int) $status['CANCELLED']];
        if ($data['actual_status'] !== 0 && !in_array($data['actual_status'], $statuses, true)) {
            return [0, 'Status Pelaksanaan tidak sah.'];
        }
        if ($data['actual_participants'] !== ''
            && (!preg_match('/^\d{1,7}$/', $data['actual_participants']) || (int) $data['actual_participants'] > 1000000)) {
            return [0, 'Jumlah Peserta Sebenar tidak sah (0 hingga 1,000,000).'];
        }
        if ($tooLong($data['actual_summary'], PROGRAM_REPORT_SUMMARY_MAX)) {
            return [1, 'Ringkasan pelaksanaan terlalu panjang (maksimum ' . PROGRAM_REPORT_SUMMARY_MAX . ' aksara).'];
        }
        foreach ($data['activity'] as $row) {
            if ($row['status'] !== 0
                && !in_array($row['status'], [(int) $status['COMPLETED'], (int) $status['NOT_IMPLEMENTED']], true)) {
                return [1, 'Status aktiviti tidak sah.'];
            }
            if ($tooLong($row['note'], PROGRAM_REPORT_TEXT_MAX)) {
                return [1, 'Catatan aktiviti terlalu panjang (maksimum ' . PROGRAM_REPORT_TEXT_MAX . ' aksara).'];
            }
        }
        foreach ($data['agency'] as $involvement) {
            if ($tooLong($involvement, PROGRAM_REPORT_TEXT_MAX)) {
                return [1, 'Penglibatan agensi terlalu panjang (maksimum ' . PROGRAM_REPORT_TEXT_MAX . ' aksara).'];
            }
        }
        $objectives = [(int) $status['YES'], (int) $status['PARTIAL'], (int) $status['NO']];
        if ($data['objective_achieved'] !== 0 && !in_array($data['objective_achieved'], $objectives, true)) {
            return [2, 'Pilihan Objektif Tercapai tidak sah.'];
        }

        // Draf: hanya format disemak, tiada medan wajib
        if ($draft) {
            return null;
        }

        // ---------- Required ----------
        $completed = $data['actual_status'] === (int) $status['COMPLETED'];

        if ($data['actual_status'] === 0) {
            return [0, 'Sila pilih Status Pelaksanaan.'];
        }
        if ($completed && ($data['actual_date'] === '' || $data['actual_time_start'] === ''
            || $data['actual_time_end'] === '' || $data['actual_location'] === '')) {
            return [0, 'Sila isi tarikh, masa dan lokasi sebenar.'];
        }
        if ($completed && (int) $data['actual_participants'] < 1) {
            return [0, 'Sila isi Jumlah Peserta Sebenar.'];
        }
        if ($data['actual_summary'] === '') {
            return [1, 'Sila isi ringkasan pelaksanaan sebenar.'];
        }
        if ($completed && in_array(0, array_column($data['activity'], 'status'), true)) {
            return [1, 'Sila pilih status bagi setiap aktiviti.'];
        }
        if ($completed && $data['objective_achieved'] === 0) {
            return [2, 'Sila pilih Objektif Tercapai.'];
        }
        if ($data['report_declaration'] !== 1) {
            return [4, 'Sila tandakan Akuan Pegawai Pelaksana.'];
        }
        return null;
    }
}

if (!function_exists('editProgramFail')) {
    /** Saving was refused: keep what was typed, go back to the right tab. */
    function editProgramFail(int $id, int $tab, string $message, array $data): never
    {
        setFlash('error', $message);
        $_SESSION['program_report_old'][$id] = $data + ['tab' => $tab];

        redirect(routeUrl('broadcast-program-edit', ['id' => $id] + viewProgramListQuery($_GET)), 303);
    }
}

if (!function_exists('editProgramSave')) {
    /** Handle "Hantar Laporan", or "Draf" ($draft = true: nothing is required and the report is not locked). */
    function editProgramSave(int $id, array $activities, array $agencies, bool $draft = false): never
    {
        $userId = (int) currentUserId();
        $back   = routeUrl('broadcast-program-edit', ['id' => $id] + viewProgramListQuery($_GET));

        $data  = editProgramRead($activities, $agencies);
        $photos = editProgramReadPhotos();
        // Gambar yang disimpan oleh Draf terdahulu: keterangan baharu, atau ditanda untuk dibuang
        $kept = $removed = [];   // [id => keterangan] dan [id => laluan fail]
        foreach (EditProgramModel::photos($id) as $photo) {
            $photoId = (int) $photo['program_implementation_photo_id'];
            $posted  = is_array($_POST['photo'][$photoId] ?? null) ? $_POST['photo'][$photoId] : [];
            if (isset($posted['remove'])) {
                $removed[$photoId] = (string) $photo['photo_path'];
            } else {
                $kept[$photoId] = array_key_exists('caption', $posted)
                    ? editProgramText($posted['caption']) : (string) ($photo['photo_caption'] ?? '');
            }
        }

        $error  = editProgramCheck($data, $draft);
        if ($error === null) {
            $message = editProgramCheckPhotos($photos);
            $error   = $message !== null ? [3, $message] : null;
        }
        if ($error === null && array_filter($kept, static fn (string $caption): bool => mb_strlen($caption) > 255) !== []) {
            $error = [3, 'Keterangan gambar terlalu panjang (maksimum 255 aksara).'];
        }
        if ($error === null && count($kept) + count($photos) > PROGRAM_PHOTO_MAX) {
            $error = [3, 'Maksimum ' . PROGRAM_PHOTO_MAX . ' gambar bagi setiap program.'];
        }
        if ($error === null && !$draft && $data['actual_status'] === (int) config('app.status')['COMPLETED']
            && count($kept) + count($photos) < PROGRAM_PHOTO_MIN) {
            $error = [3, 'Sila muat naik sekurang-kurangnya ' . PROGRAM_PHOTO_MIN . ' gambar.'];
        }
        if ($error !== null) {
            // The browser cannot keep chosen files: say so
            $note = $photos !== [] ? ' Gambar yang dipilih belum dimuat naik, sila pilih semula.' : '';
            editProgramFail($id, $error[0], $error[1] . $note, $data);
        }

        // Empty fields are saved as NULL
        $orNull = static fn (string $value): ?string => $value !== '' ? $value : null;

        // Pencapaian sasaran peserta (%): peserta sebenar / sasaran x 100. Kosong jika tiada sasaran atau tiada peserta.
        $target      = (int) (ViewProgramModel::find($id, programListScopeUserId(), programListReviewStatuses())['participants'] ?? 0);
        $participant = $data['actual_participants'] !== '' ? (int) $data['actual_participants'] : null;
        $percent     = $participant !== null && $target > 0 ? round($participant / $target * 100, 2) : null;

        $stored = [];   // saved files, removed again when the save fails

        $pdo = db();
        try {
            $pdo->beginTransaction();

            // A report that was sent is locked
            if (!empty(EditProgramModel::report($id, true)['submitted_at'])) {
                $pdo->rollBack();
                setFlash('error', 'Laporan ini sudah dihantar dan tidak boleh diubah.');
                redirect($back, 303);
            }

            EditProgramModel::saveReport($id, [
                'actual_date'         => $orNull($data['actual_date']),
                'actual_time_start'   => $orNull($data['actual_time_start']),
                'actual_time_end'     => $orNull($data['actual_time_end']),
                'actual_location'     => $orNull($data['actual_location']),
                'actual_participants' => $data['actual_participants'] !== '' ? (int) $data['actual_participants'] : null,
                'target_attendance'   => $percent,
                'actual_summary'      => $orNull($data['actual_summary']),
                'objective_achieved'  => $data['objective_achieved'] ?: null,
                'report_declaration'  => $data['report_declaration'],
                'ref_status_id'       => $data['actual_status'] ?: null,
            ], $userId);

            foreach ($data['activity'] as $planningId => $row) {
                EditProgramModel::saveActivity($id, $planningId, $row['status'] ?: null, $orNull($row['note']), $userId);
            }
            foreach ($data['agency'] as $agencyId => $involvement) {
                EditProgramModel::saveAgency($id, $agencyId, $orNull($involvement), $userId);
            }

            foreach ($kept as $photoId => $caption) {
                EditProgramModel::updatePhotoCaption($id, $photoId, $orNull($caption), $userId);
            }
            foreach (array_keys($removed) as $photoId) {
                EditProgramModel::deletePhoto($id, $photoId);
            }
            foreach ($photos as $file) {
                $stored[] = $path = editProgramStorePhoto($file, $userId);
                EditProgramModel::addPhoto($id, $path, $orNull($file['caption']), editProgramDateTime($file['taken_at']), $userId);
            }

            if ($draft) {
                EditProgramModel::markDraft($id, $userId);
            } else {
                EditProgramModel::submitReport($id, $userId);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[PROGRAM REPORT] ' . $e->getMessage());
            editProgramDeleteFiles($stored);
            editProgramFail($id, 0, 'Laporan tidak dapat disimpan. Sila cuba lagi.', $data);
        }

        // Fail gambar yang dibuang dipadam hanya selepas simpanan berjaya
        editProgramDeleteFiles(array_values($removed));
        $data += ['photos_removed' => count($removed)];

        if ($draft) {
            audit('REPORT_DRAFT_SAVED', 'program_basic_info', $id, null, $data + ['photos_added' => count($stored)]);
            setFlash('success', 'Draf laporan disimpan.');
            redirect($back, 303);
        }

        audit('REPORT_SUBMITTED', 'program_basic_info', $id, null, $data + ['photos_added' => count($stored)]);
        setFlash('success', 'Laporan berjaya dihantar.');
        redirect($back, 303);
    }
}

if (!function_exists('handleEditProgram')) {
    /**
     * Run the "Kemaskini Program" page logic.
     *
     * @return array<string,mixed> everything from handleViewProgram(), plus:
     *   report:           array<string,mixed>|null  saved report (B1, B2, B3 and B6 together, see EditProgramModel::report())
     *   reportActivities: array<int,array<string,mixed>>
     *   reportAgencies:   array<int,array<string,mixed>>
     *   reportPhotos:     array<int,array<string,mixed>>
     *   submitted:        bool  true = locked
     *   reporter:         array<string,mixed>|null  who sent the report
     *   old:              array<string,mixed>  what was typed when the last save was refused
     */
    function handleEditProgram(): array
    {
        $view = handleViewProgram(); // login, visibility (404) and Bahagian A

        // Kemaskini: the same rule as the pencil icon in "Senarai Program"
        if (!programCanEdit($view['program'])) {
            respondError(403, 'Hanya program yang telah diluluskan boleh dikemaskini.');
        }

        $id         = toInt($_GET['id'] ?? 0);
        $activities = EditProgramModel::activities($id);
        $agencies   = EditProgramModel::agencies($id);

        // ---------- Form submitted ----------
        $action = (string) ($_POST['action'] ?? '');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($action === 'submit_report' || $action === 'save_draft')) {
            editProgramSave($id, $activities, $agencies, $action === 'save_draft');
        }

        // ---------- Normal page view ----------
        $old = $_SESSION['program_report_old'][$id] ?? [];
        unset($_SESSION['program_report_old'][$id]);
        $report = EditProgramModel::report($id);

        return $view + [
            'report'           => $report,
            'reportActivities' => $activities,
            'reportAgencies'   => $agencies,
            'reportPhotos'     => EditProgramModel::photos($id),
            'submitted'        => !empty($report['submitted_at']),
            'reporter'         => !empty($report['submitted_at']) ? ViewProgramModel::signer($id, ['REPORT_SUBMITTED']) : null,
            'old'              => is_array($old) ? $old : [],
        ];
    }
}
