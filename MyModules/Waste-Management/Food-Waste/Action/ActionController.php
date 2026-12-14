<?php
declare(strict_types=1);

/**
 * ActionController: the logic of the "Maklum Balas Tindakan" page (Action.php).
 *
 * GET  lists the matters (see ActionModel.php) with search, filters and pages from the URL.
 *      By default only open matters (Baharu, Dalam tindakan) are shown.
 * POST "tindakan":
 *        TAKE  Baharu -> Dalam tindakan (the user takes the matter);
 *        DONE  Dalam tindakan -> Selesai, with a note of what was done (5 to 500 characters).
 *      ALWAYS redirects back to the same list.
 *
 * Flash messages show only fixed text and IDs from the records, never what was typed.
 */

require_once __DIR__ . '/ActionModel.php';

const FW_ACTION_PER_PAGE = 15;
const FW_ACTION_NOTE_MAX = 500;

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
            FwActionSampleData::take($key, userDisplayName());
            setFlash('success', $matter['type_name'] . ': kini dalam tindakan anda.');
        } elseif ($action === 'DONE' && $matter['status'] === 'IN_PROGRESS') {
            $note = is_string($_POST['nota'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $_POST['nota']) ?? '') : '';
            if (mb_strlen($note) < 5) {
                setFlash('error', 'Nyatakan tindakan yang diambil (sekurang-kurangnya 5 aksara) sebelum menandakan selesai.');
            } else {
                FwActionSampleData::done($key, userDisplayName(), mb_substr($note, 0, FW_ACTION_NOTE_MAX));
                setFlash('success', $matter['type_name'] . ': ditandakan selesai.');
            }
        } else {
            setFlash('error', 'Status perkara ini sudah berubah. Sila semak semula.');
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
        requireAuth();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwActionSave();
        }

        $get      = static fn (string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
        $q        = mb_substr($get('q'), 0, 100);
        $priority = array_key_exists($get('priority'), FwActionModel::PRIORITIES) ? $get('priority') : '';
        $type     = array_key_exists($get('type'), FwActionModel::TYPES) ? $get('type') : '';
        $status   = in_array($get('status'), ['LATE', 'NEW', 'IN_PROGRESS', 'DONE', 'ALL'], true) ? $get('status') : '';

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
