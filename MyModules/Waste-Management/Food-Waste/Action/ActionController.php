<?php
declare(strict_types=1);

/**
 * ActionController: the logic of the "Maklum Balas Tindakan" page (Action.php).
 *
 * GET  lists the matters (see ActionModel.php) with search, filters and pages from the URL.
 *      By default only open matters (Baharu, Dalam tindakan) are shown.
 * POST "tindakan":
 *        TAKE  Baharu -> Dalam tindakan (the user takes the matter);
 *        DONE  Dalam tindakan -> Selesai, with a note of what was done (5 to 500 characters);
 *        RELEASE  Dalam tindakan -> Baharu, when it was taken by mistake;
 *        REOPEN   Selesai -> Dalam tindakan, when it was marked done by mistake.
 *      DONE and RELEASE: only the person who took it, or an administrator.
 *      REOPEN: the person who took it or marked it done, or an administrator.
 *      ALWAYS redirects back to the same list.
 *
 * Saved in fw_action (Action/ActionData.php). A step is refused when somebody else changed the
 * matter after the page was opened.
 *
 * Flash messages show only fixed text and IDs from the records, never what was typed.
 */

require_once dirname(__DIR__) . '/Access.php';
require_once __DIR__ . '/ActionModel.php';

const FW_ACTION_PER_PAGE = 15;
const FW_ACTION_NOTE_MAX = 500;
const FW_ACTION_CHANGED  = 'Status perkara ini sudah berubah. Sila semak semula.';

if (!function_exists('fwActionBack')) {
    /** The list address to go back to (only the known filters). */
    function fwActionBack(): string
    {
        $keep = [];
        foreach (['q', 'priority', 'type', 'status', 'page'] as $k) {
            if (is_string($_POST['kembali'][$k] ?? null) && $_POST['kembali'][$k] !== '') {
                $keep[$k] = mb_substr($_POST['kembali'][$k], 0, 100);
            }
        }

        return routeUrl('waste-food-action', $keep);
    }
}

if (!function_exists('fwActionMayUndo')) {
    /** May this user undo the last step of a matter? The person who took it or marked it done, or an administrator. */
    function fwActionMayUndo(array $matter): bool
    {
        $by = match ($matter['status']) {
            'IN_PROGRESS' => [$matter['state']['taken_by_id'] ?? null],
            'DONE'        => [$matter['state']['taken_by_id'] ?? null, $matter['state']['done_by_id'] ?? null],
            default       => [],
        };

        return $matter['status'] !== 'NEW' && (isAdmin() || in_array((int) currentUserId(), $by, true));
    }
}

if (!function_exists('fwActionMayFinish')) {
    /** May this user mark a matter done? The person who took it, or an administrator. */
    function fwActionMayFinish(array $matter): bool
    {
        return $matter['status'] === 'IN_PROGRESS' && fwActionMayUndo($matter);
    }
}

if (!function_exists('fwActionSave')) {
    function fwActionSave(): never
    {
        $back   = fwActionBack();
        $key    = is_string($_POST['kunci'] ?? null) ? $_POST['kunci'] : '';
        $action = is_string($_POST['tindakan'] ?? null) ? $_POST['tindakan'] : '';
        $matter = FwActionModel::find($key);

        if ($matter === null) {
            setFlash('info', 'Perkara ini sudah tiada: puncanya telah dibetulkan.');
        } elseif ($action === 'TAKE' && $matter['status'] === 'NEW') {
            $ok = FwActionData::take($key, $matter['type'], (int) currentUserId(), $matter['before'], $matter['seen']);
            setFlash($ok ? 'success' : 'error', $ok ? $matter['type_name'] . ': kini dalam tindakan anda.' : FW_ACTION_CHANGED);
        } elseif ($action === 'DONE' && $matter['status'] === 'IN_PROGRESS' && !fwActionMayFinish($matter)) {
            setFlash('error', 'Perkara ini diambil oleh orang lain. Hanya orang itu atau pentadbir boleh menandakannya selesai.');
        } elseif ($action === 'DONE' && $matter['status'] === 'IN_PROGRESS') {
            $note = is_string($_POST['nota'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $_POST['nota']) ?? '') : '';
            if (mb_strlen($note) < 5) {
                setFlash('error', 'Nyatakan tindakan yang diambil (sekurang-kurangnya 5 aksara) sebelum menandakan selesai.');
            } else {
                $ok = FwActionData::done($key, (int) currentUserId(), mb_substr($note, 0, FW_ACTION_NOTE_MAX), $matter['count'], $matter['seen']);
                setFlash($ok ? 'success' : 'error', $ok ? $matter['type_name'] . ': ditandakan selesai. Jika tersilap, pilih status Selesai dan tekan Buka Semula.' : FW_ACTION_CHANGED);
                if ($ok && in_array($matter['type'], FwActionModel::AGAIN_TYPES, true)) {
                    setFlash('info', sprintf('Puncanya masih ada dalam rekod. Jika belum dibetulkan dalam %d hari, perkara ini dibuka semula.', FwActionModel::AGAIN_DAYS));
                }
            }
        } elseif ($action === 'RELEASE' && $matter['status'] === 'IN_PROGRESS' && fwActionMayUndo($matter)) {
            $ok = FwActionData::release($key, $matter['seen']);
            setFlash($ok ? 'success' : 'error', $ok ? $matter['type_name'] . ($matter['before'] !== null ? ': dikembalikan kepada Selesai seperti sebelumnya.' : ': dikembalikan kepada Baharu.') : FW_ACTION_CHANGED);
        } elseif ($action === 'REOPEN' && $matter['status'] === 'DONE' && fwActionMayUndo($matter)) {
            $ok = FwActionData::reopen($key, $matter['seen']);
            setFlash($ok ? 'success' : 'error', $ok ? $matter['type_name'] . ': dibuka semula dan kini dalam tindakan.' : FW_ACTION_CHANGED);
        } else {
            setFlash('error', FW_ACTION_CHANGED);
        }

        redirect($back, 303);
    }
}

if (!function_exists('handleFwAction')) {
    /**
     * @return array<string,mixed>
     */
    function handleFwAction(): array
    {
        fwRequireAccess();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwActionSave();
        }

        $get      = static fn (string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
        $q        = mb_substr($get('q'), 0, 100);
        $priority = array_key_exists($get('priority'), FwActionModel::PRIORITIES) ? $get('priority') : '';
        $type     = array_key_exists($get('type'), FwActionModel::TYPES) ? $get('type') : '';
        $status   = in_array($get('status'), ['MINE', 'LATE', 'NEW', 'IN_PROGRESS', 'DONE', 'ALL'], true) ? $get('status') : '';

        $all  = FwActionModel::all();
        $open = array_filter($all, static fn (array $a): bool => $a['status'] !== 'DONE');
        $stats = [
            'HIGH'   => count(array_filter($open, static fn (array $a): bool => $a['priority'] === 'HIGH')),
            'MEDIUM' => count(array_filter($open, static fn (array $a): bool => $a['priority'] === 'MEDIUM')),
            'LOW'    => count(array_filter($open, static fn (array $a): bool => $a['priority'] === 'LOW')),
            'late'   => count(array_filter($open, static fn (array $a): bool => $a['late'])),
        ];

        $needle = mb_strtolower($q);
        $rows = array_values(array_filter($all, static function (array $a) use ($needle, $priority, $type, $status): bool {
            $statusOk = match ($status) {
                ''      => $a['status'] !== 'DONE',
                'LATE'  => $a['late'],
                'MINE'  => $a['status'] === 'IN_PROGRESS' && (int) ($a['state']['taken_by_id'] ?? 0) === (int) currentUserId(),
                'ALL'   => true,
                default => $a['status'] === $status,
            };

            return $statusOk
                && ($priority === '' || $a['priority'] === $priority)
                && ($type === '' || $a['type'] === $type)
                && ($needle === '' || str_contains(mb_strtolower($a['title'] . ' ' . $a['detail'] . ' ' . $a['officer']), $needle));
        }));

        $page = paginate(count($rows), currentPage(), FW_ACTION_PER_PAGE);

        return [
            'rows'      => array_slice($rows, $page['offset'], $page['per_page']),
            'page'      => $page,
            'stats'     => $stats,
            'q'         => $q,
            'priority'  => $priority,
            'type'      => $type,
            'status'    => $status,
            'back'      => array_filter(['q' => $q, 'priority' => $priority, 'type' => $type, 'status' => $status, 'page' => $page['current'] > 1 ? (string) $page['current'] : '']),
            'today'     => date('Y-m-d'),
            'flash'     => pullFlash(),
        ];
    }
}
