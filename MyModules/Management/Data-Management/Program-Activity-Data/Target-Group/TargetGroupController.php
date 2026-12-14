<?php
declare(strict_types=1);

/**
 * TargetGroupController: the logic of the "Data Kumpulan Sasaran" page (Target-Group.php).
 *
 * Target-Group.php calls handleTargetGroup() once. The function:
 *   - on a normal page view (GET): returns the rows, statistics, pagination and
 *     the messages to show. Search / filter / page come from the URL
 *     (?q=...&status=...&page=...), so everything is done on the server.
 *   - on a form submit (POST): validates, saves, writes the audit log, then ALWAYS
 *     redirects (Post/Redirect/Get), so pressing Refresh never re-sends the form.
 *
 * CSRF is already checked for every POST by core/includes/csrf.php.
 *
 * Audit log (table: audits). Every action is recorded:
 *   CREATED        a target group was added
 *   UPDATED        a target group was changed (only the changed fields are saved)
 *   NO_CHANGE      the edit form was saved without any change
 *   CREATE_FAILED  adding was refused (validation / duplicate code / database error)
 *   UPDATE_FAILED  editing was refused (validation / not found / duplicate code / database error)
 *   INVALID_ACTION a POST with an unknown action
 *   ACCESS_DENIED  a user without the right role tried to open the page
 * There is no delete (programs refer to the target group). Set the status to "Tidak Aktif" instead.
 * audits.auditable_id is required, so a failed CREATE uses 0 (no record exists yet).
 */

require_once __DIR__ . '/TargetGroupModel.php';

const TARGET_GROUP_TABLE    = 'ref_target_group';
const TARGET_GROUP_CODE_MAX = 50;
const TARGET_GROUP_NAME_MAX = 255;
const TARGET_GROUP_PER_PAGE = 10;

if (!function_exists('targetGroupListQuery')) {
    /**
     * The list filters (q, status, page) that are kept in the URL.
     *
     * @param  array<string,mixed> $source $_GET or $_POST
     * @return array<string,string|int>
     */
    function targetGroupListQuery(array $source): array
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

if (!function_exists('targetGroupBack')) {
    /**
     * Save a message (and, on error, what the user typed) then go back to the list.
     *
     * @param array<string,mixed>|null $old Typed values, to re-open the form with them
     */
    function targetGroupBack(string $type, string $message, ?array $old = null): never
    {
        setFlash($type, $message);

        if ($old !== null) {
            $_SESSION['target_group_old'] = $old;
        }
        redirect(routeUrl('data-target-group', targetGroupListQuery($_POST)), 303);
    }
}

if (!function_exists('targetGroupFail')) {
    /**
     * A save was refused: write it to the audit log, then go back with the message.
     *
     * @param array<string,mixed> $old Typed values (action, id, code, description, status)
     */
    function targetGroupFail(string $event, int $id, string $message, array $old): never
    {
        audit($event, TARGET_GROUP_TABLE, $id, null, [
            'reason'      => $message,
            'code'        => $old['code'],
            'description' => $old['description'],
            'status'      => $old['status'],
        ]);
        targetGroupBack('error', $message, $old);
    }
}

if (!function_exists('targetGroupSave')) {
    /** Handle POST action=create and action=update. */
    function targetGroupSave(string $action): never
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
            $current = $id > 0 ? TargetGroupModel::findById($id) : null;
            if ($current === null) {
                targetGroupFail($failed, $id, 'Rekod kumpulan sasaran tidak ditemui.', $old);
            }
        }
        if ($code === '' || $description === '') {
            targetGroupFail($failed, $id, 'Sila isi Kod Kumpulan dan Nama Kumpulan.', $old);
        }
        if (mb_strlen($code) > TARGET_GROUP_CODE_MAX) {
            targetGroupFail($failed, $id, 'Kod Kumpulan terlalu panjang (maksimum ' . TARGET_GROUP_CODE_MAX . ' aksara).', $old);
        }
        if (mb_strlen($description) > TARGET_GROUP_NAME_MAX) {
            targetGroupFail($failed, $id, 'Nama Kumpulan terlalu panjang (maksimum ' . TARGET_GROUP_NAME_MAX . ' aksara).', $old);
        }
        if (!TargetGroupModel::isValidStatus($statusId)) {
            targetGroupFail($failed, $id, 'Status tidak sah.', $old);
        }
        if (TargetGroupModel::codeExists($code, $id)) {
            targetGroupFail($failed, $id, "Kod Kumpulan {$code} sudah wujud.", $old);
        }

        // "Daftar Program" opens the "Lain-Lain" text box by the code OTHERS: that code may not change
        if ($current !== null && $current['ref_target_group_code'] === 'OTHERS' && $code !== 'OTHERS') {
            targetGroupFail($failed, $id, 'Kod OTHERS (Lain-Lain) tidak boleh diubah.', $old);
        }

        // 2. Save + audit
        $userId = currentUserId();
        $new    = [
            'ref_target_group_code'        => $code,
            'ref_target_group_description' => $description,
            'ref_status_id'              => $statusId,
        ];

        try {
            if ($isEdit) {
                $before = TargetGroupModel::auditSnapshot($current);

                // Nothing changed: keep a trace, but do not touch the database
                [, $changed] = auditDiff($before, $new);
                if ($changed === []) {
                    audit('NO_CHANGE', TARGET_GROUP_TABLE, $id, null, $new);
                    targetGroupBack('info', 'Tiada perubahan dibuat.');
                }

                TargetGroupModel::update($id, $code, $description, $statusId, $userId);
                audit('UPDATED', TARGET_GROUP_TABLE, $id, $before, $new);
                targetGroupBack('success', "Kumpulan Sasaran {$code} berjaya dikemas kini.");
            }

            $newId = TargetGroupModel::create($code, $description, $statusId, $userId);
            audit('CREATED', TARGET_GROUP_TABLE, $newId, null, $new);
            targetGroupBack('success', "Kumpulan Sasaran {$code} berjaya ditambah.");
        } catch (PDOException $e) {
            error_log('[TARGET_GROUP] ' . $e->getMessage());
            targetGroupFail($failed, $id, 'Ralat pangkalan data. Sila cuba lagi.', $old);
        }
    }
}

if (!function_exists('handleTargetGroup')) {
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
    function handleTargetGroup(): array
    {
        // Only admins may see or change the target groups
        requireAuth();
        if (!hasRole('SUPERADMIN')) {   // Pengurusan Data: SUPERADMIN only
            audit('ACCESS_DENIED', TARGET_GROUP_TABLE, 0, null, ['role' => currentRole(), 'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET']);
            respondError(403, 'You do not have permission to access this page.');
        }

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $action = (string) ($_POST['action'] ?? '');

            if (!in_array($action, ['create', 'update'], true)) {
                audit('INVALID_ACTION', TARGET_GROUP_TABLE, 0, null, ['action' => mb_substr($action, 0, 50)]);
                targetGroupBack('error', 'Tindakan tidak sah.');
            }
            targetGroupSave($action);
        }

        // ---------- Normal page view ----------
        $query  = targetGroupListQuery($_GET);
        $q      = (string) ($query['q'] ?? '');
        $status = (int) ($query['status'] ?? 0);

        $page = paginate(TargetGroupModel::count($q, $status), currentPage(), TARGET_GROUP_PER_PAGE);

        // What the user typed when the last save was refused (shown once)
        $old = $_SESSION['target_group_old'] ?? null;
        unset($_SESSION['target_group_old']);

        return [
            'rows'          => TargetGroupModel::search($q, $status, $page['per_page'], $page['offset']),
            'stats'         => TargetGroupModel::stats(),
            'page'          => $page,
            'statusOptions' => TargetGroupModel::statusOptions(),
            'q'             => $q,
            'status'        => $status,
            'old'           => is_array($old) ? $old : null,
            'flash'         => pullFlash(),
        ];
    }
}
