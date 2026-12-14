<?php
declare(strict_types=1);

/**
 * ProgramCategoryController: the logic of the "Data Kategori Program" page (Program-Category.php).
 *
 * Program-Category.php calls handleProgramCategory() once. The function:
 *   - on a normal page view (GET): returns the rows, statistics, pagination and
 *     the messages to show. Search / filter / page come from the URL
 *     (?q=...&status=...&page=...), so everything is done on the server.
 *   - on a form submit (POST): validates, saves, writes the audit log, then ALWAYS
 *     redirects (Post/Redirect/Get), so pressing Refresh never re-sends the form.
 *
 * CSRF is already checked for every POST by core/includes/csrf.php.
 *
 * Audit log (table: audits). Every action is recorded:
 *   CREATED        a category was added
 *   UPDATED        a category was changed (only the changed fields are saved)
 *   NO_CHANGE      the edit form was saved without any change
 *   CREATE_FAILED  adding was refused (validation / duplicate code / database error)
 *   UPDATE_FAILED  editing was refused (validation / not found / duplicate code / database error)
 *   INVALID_ACTION a POST with an unknown action
 *   ACCESS_DENIED  a user without the right role tried to open the page
 * There is no delete (programs refer to the category). Set the status to "Tidak Aktif" instead.
 * audits.auditable_id is required, so a failed CREATE uses 0 (no record exists yet).
 */

require_once __DIR__ . '/ProgramCategoryModel.php';

const PROGRAM_CATEGORY_TABLE    = 'ref_program_type';
const PROGRAM_CATEGORY_CODE_MAX = 50;
const PROGRAM_CATEGORY_NAME_MAX = 255;
const PROGRAM_CATEGORY_PER_PAGE = 10;

if (!function_exists('programCategoryListQuery')) {
    /**
     * The list filters (q, status, page) that are kept in the URL.
     *
     * @param  array<string,mixed> $source $_GET or $_POST
     * @return array<string,string|int>
     */
    function programCategoryListQuery(array $source): array
    {
        $query = [];

        $q = trim((string) ($source['q'] ?? ''));
        if ($q !== '') {
            $query['q'] = mb_substr($q, 0, 100);
        }
        $status = toInt($source['status'] ?? 0);
        if ($status > 0) {
            $query['status'] = $status;
        }
        $page = toInt($source['page'] ?? 1, 1);
        if ($page > 1) {
            $query['page'] = $page;
        }
        return $query;
    }
}

if (!function_exists('programCategoryBack')) {
    /**
     * Save a message (and, on error, what the user typed) then go back to the list.
     *
     * @param array<string,mixed>|null $old Typed values, to re-open the form with them
     */
    function programCategoryBack(string $type, string $message, ?array $old = null): never
    {
        setFlash($type, $message);

        if ($old !== null) {
            $_SESSION['program_category_old'] = $old;
        }
        redirect(routeUrl('data-program-category', programCategoryListQuery($_POST)), 303);
    }
}

if (!function_exists('programCategoryFail')) {
    /**
     * A save was refused: write it to the audit log, then go back with the message.
     *
     * @param array<string,mixed> $old Typed values (action, id, code, description, status)
     */
    function programCategoryFail(string $event, int $id, string $message, array $old): never
    {
        audit($event, PROGRAM_CATEGORY_TABLE, $id, null, [
            'reason'      => $message,
            'code'        => $old['code'],
            'description' => $old['description'],
            'status'      => $old['status'],
        ]);
        programCategoryBack('error', $message, $old);
    }
}

if (!function_exists('programCategorySave')) {
    /** Handle POST action=create and action=update. */
    function programCategorySave(string $action): never
    {
        $isEdit = $action === 'update';
        $failed = $isEdit ? 'UPDATE_FAILED' : 'CREATE_FAILED';

        $id = $isEdit ? toInt($_POST['id'] ?? 0) : 0;

        // Uppercase the code, and collapse the spaces in the name
        $code        = mb_strtoupper(trim((string) ($_POST['code'] ?? '')));
        $description = trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST['description'] ?? '')));
        $statusId    = toInt($_POST['status_id'] ?? 0);

        $old = [
            'action'      => $action,
            'id'          => $id,
            'code'        => $code,
            'description' => $description,
            'status'      => $statusId,
        ];

        // 1. Input check
        $current = null;
        if ($isEdit) {
            $current = $id > 0 ? ProgramCategoryModel::findById($id) : null;
            if ($current === null) {
                programCategoryFail($failed, $id, 'Rekod kategori program tidak ditemui.', $old);
            }
        }
        if ($code === '' || $description === '') {
            programCategoryFail($failed, $id, 'Sila isi Kod Kategori dan Nama Kategori.', $old);
        }
        if (mb_strlen($code) > PROGRAM_CATEGORY_CODE_MAX) {
            programCategoryFail($failed, $id, 'Kod Kategori terlalu panjang (maksimum ' . PROGRAM_CATEGORY_CODE_MAX . ' aksara).', $old);
        }
        if (mb_strlen($description) > PROGRAM_CATEGORY_NAME_MAX) {
            programCategoryFail($failed, $id, 'Nama Kategori terlalu panjang (maksimum ' . PROGRAM_CATEGORY_NAME_MAX . ' aksara).', $old);
        }
        if (!ProgramCategoryModel::isValidStatus($statusId)) {
            programCategoryFail($failed, $id, 'Status tidak sah.', $old);
        }
        if (ProgramCategoryModel::codeExists($code, $id)) {
            programCategoryFail($failed, $id, "Kod Kategori {$code} sudah wujud.", $old);
        }

        // 2. Save + audit
        $userId = currentUserId();
        $new    = [
            'ref_program_type_code'        => $code,
            'ref_program_type_description' => $description,
            'ref_status_id'              => $statusId,
        ];

        try {
            if ($isEdit) {
                $before = ProgramCategoryModel::auditSnapshot($current);

                // Nothing changed: keep a trace, but do not touch the database
                [, $changed] = auditDiff($before, $new);
                if ($changed === []) {
                    audit('NO_CHANGE', PROGRAM_CATEGORY_TABLE, $id, null, $new);
                    programCategoryBack('info', 'Tiada perubahan dibuat.');
                }

                ProgramCategoryModel::update($id, $code, $description, $statusId, $userId);
                audit('UPDATED', PROGRAM_CATEGORY_TABLE, $id, $before, $new);
                programCategoryBack('success', "Kategori {$code} berjaya dikemas kini.");
            }

            $newId = ProgramCategoryModel::create($code, $description, $statusId, $userId);
            audit('CREATED', PROGRAM_CATEGORY_TABLE, $newId, null, $new);
            programCategoryBack('success', "Kategori {$code} berjaya ditambah.");
        } catch (PDOException $e) {
            error_log('[PROGRAM_CATEGORY] ' . $e->getMessage());
            programCategoryFail($failed, $id, 'Ralat pangkalan data. Sila cuba lagi.', $old);
        }
    }
}

if (!function_exists('handleProgramCategory')) {
    /**
     * Run the page logic.
     *
     * @return array{
     *   rows: array<int,array<string,mixed>>,
     *   stats: array{total:int,active:int,not_active:int,last_updated:?string},
     *   page: array<string,mixed>,
     *   statusOptions: array<int,array<string,mixed>>,
     *   q: string,
     *   status: int,
     *   old: ?array<string,mixed>,
     *   flash: array<int,array{type:string,message:string}>
     * }
     */
    function handleProgramCategory(): array
    {
        // Only admins may see or change the categories
        requireAuth();
        if (!hasRole('SUPERADMIN')) {   // Pengurusan Data: SUPERADMIN only
            audit('ACCESS_DENIED', PROGRAM_CATEGORY_TABLE, 0, null, ['role' => currentRole(), 'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET']);
            respondError(403, 'You do not have permission to access this page.');
        }

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $action = (string) ($_POST['action'] ?? '');

            if (!in_array($action, ['create', 'update'], true)) {
                audit('INVALID_ACTION', PROGRAM_CATEGORY_TABLE, 0, null, ['action' => mb_substr($action, 0, 50)]);
                programCategoryBack('error', 'Tindakan tidak sah.');
            }
            programCategorySave($action);
        }

        // ---------- Normal page view ----------
        $query  = programCategoryListQuery($_GET);
        $q      = (string) ($query['q'] ?? '');
        $status = (int) ($query['status'] ?? 0);

        $page = paginate(ProgramCategoryModel::count($q, $status), currentPage(), PROGRAM_CATEGORY_PER_PAGE);

        // What the user typed when the last save was refused (shown once)
        $old = $_SESSION['program_category_old'] ?? null;
        unset($_SESSION['program_category_old']);

        return [
            'rows'          => ProgramCategoryModel::search($q, $status, $page['per_page'], $page['offset']),
            'stats'         => ProgramCategoryModel::stats(),
            'page'          => $page,
            'statusOptions' => ProgramCategoryModel::statusOptions(),
            'q'             => $q,
            'status'        => $status,
            'old'           => is_array($old) ? $old : null,
            'flash'         => pullFlash(),
        ];
    }
}
