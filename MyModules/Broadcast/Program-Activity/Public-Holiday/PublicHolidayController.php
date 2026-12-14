<?php
declare(strict_types=1);

/**
 * PublicHolidayController: the logic of the Public Holiday page (Public-Holiday.php).
 *
 * Public-Holiday.php calls handlePublicHoliday() once. The function:
 *   - only lets SUPERADMIN in (anyone else gets 403 and the attempt is audited)
 *   - on a normal page view (GET): returns one page of the list, the numbers for the cards, the
 *     dropdown options and the messages to show. Search / filter / page come from the URL
 *     (?q=...&status=...&year=...&page=...), so everything is done on the server.
 *   - on a form submit (POST): validates, saves (new, or changed when holiday_id is sent),
 *     writes the audit log, then ALWAYS redirects (Post/Redirect/Get)
 *
 * There is no delete. To hide a holiday, set its status to "Tidak Aktif".
 * CSRF is already checked for every POST by core/includes/csrf.php.
 *
 * Audit log (table: audits, auditable_type = public_holiday):
 *   CREATED        a new holiday was saved
 *   UPDATED        a holiday was changed (only the changed fields are saved)
 *   NO_CHANGE      the form was saved without any change
 *   UPDATE_FAILED  saving was refused (validation / database error)
 *   ACCESS_DENIED  a user without the right role tried to open the page
 * audits.auditable_id is required, so a refused NEW holiday uses 0 (no row exists yet).
 */

require_once __DIR__ . '/PublicHolidayModel.php';

const HOLIDAY_TABLE    = 'public_holiday';
const HOLIDAY_NAME_MAX = 255;   // same as the column and maxlength in the form
const HOLIDAY_PER_PAGE = 10;

if (!function_exists('holidayListQuery')) {
    /**
     * The list filters (q, status, year, page) that are kept in the URL.
     *
     * @param  array<string,mixed> $source $_GET or $_POST
     * @return array<string,string|int>
     */
    function holidayListQuery(array $source): array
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
        $year = toInt($source['year'] ?? 0);
        if ($year >= 1900 && $year <= 2999) {
            $query['year'] = $year;
        }
        $page = toInt($source['page'] ?? 1, 1);
        if ($page > 1) {
            $query['page'] = $page;
        }
        return $query;
    }
}

if (!function_exists('holidayBack')) {
    /**
     * Save a message (and, on error, what the user typed) then go back to the page.
     * Search / filter / page are kept (they are sent by the form as hidden fields).
     *
     * @param array<string,mixed>|null $old Typed values (form field names), to fill the form again
     */
    function holidayBack(string $type, string $message, ?array $old = null): never
    {
        setFlash($type, $message);

        if ($old !== null) {
            $_SESSION['holiday_old'] = $old;
        }
        redirect(routeUrl('broadcast-program-holiday', holidayListQuery($_POST)), 303);
    }
}

if (!function_exists('holidayFail')) {
    /**
     * A save was refused: write it to the audit log, then go back with the message.
     *
     * @param array<string,mixed> $old Typed values (form field names)
     */
    function holidayFail(int $id, string $message, array $old): never
    {
        audit('UPDATE_FAILED', HOLIDAY_TABLE, $id, null, ['reason' => $message] + $old);
        holidayBack('error', $message, $old);
    }
}

if (!function_exists('holidayText')) {
    /** A text input: trimmed, spaces collapsed. */
    function holidayText(string $key): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST[$key] ?? '')));
    }
}

if (!function_exists('holidaySave')) {
    /** Handle the form POST: a new holiday, or a change when holiday_id is sent. */
    function holidaySave(): never
    {
        // 1. Which holiday? 0 = a new one
        $id      = toInt($_POST['holiday_id'] ?? 0);
        $current = null;
        if ($id > 0) {
            $current = PublicHolidayModel::find($id);
            if ($current === null) {
                holidayFail($id, 'Cuti umum tidak dijumpai.', []);
            }
        }
        $auditId = $current !== null ? $id : 0;

        // 2. Read the typed values (keys = form field names, so the form can be filled again)
        $typed = [
            'holiday_id'   => $id > 0 ? (string) $id : '',
            'tajuk'        => holidayText('tajuk'),
            'tarikh_mula'  => holidayText('tarikh_mula'),
            'tarikh_tamat' => holidayText('tarikh_tamat'),
            'status_id'    => holidayText('status_id'),
        ];

        // 3. Input check
        if ($typed['tajuk'] === '') {
            holidayFail($auditId, 'Sila isi Nama Cuti Umum.', $typed);
        }
        if (mb_strlen($typed['tajuk']) > HOLIDAY_NAME_MAX) {
            holidayFail($auditId, 'Nama Cuti Umum terlalu panjang (maksimum ' . HOLIDAY_NAME_MAX . ' aksara).', $typed);
        }

        $start = toDbDate($typed['tarikh_mula']);
        if ($start === null) {
            holidayFail($auditId, 'Sila pilih Tarikh Mula yang sah.', $typed);
        }
        $end = toDbDate($typed['tarikh_tamat']);
        if ($end === null) {
            holidayFail($auditId, 'Sila pilih Tarikh Tamat yang sah.', $typed);
        }
        if ($end < $start) {
            holidayFail($auditId, 'Tarikh Tamat tidak boleh sebelum Tarikh Mula.', $typed);
        }

        $statusId = toInt($typed['status_id']);
        $allowed  = array_map('intval', array_column(PublicHolidayModel::statusOptions(), 'ref_status_id'));
        if (!in_array($statusId, $allowed, true)) {
            holidayFail($auditId, 'Sila pilih Status yang sah.', $typed);
        }

        // 4. Save
        $new = [
            'public_holiday_name'       => $typed['tajuk'],
            'public_holiday_start_date' => $start,
            'public_holiday_end_date'   => $end,
            'ref_status_id'             => $statusId,
        ];

        $userId = currentUserId();
        try {
            if (PublicHolidayModel::exists($typed['tajuk'], $start, $auditId)) {
                holidayFail($auditId, 'Cuti umum ini sudah wujud pada tarikh tersebut.', $typed);
            }

            if ($current === null) {
                $newId = PublicHolidayModel::create($new, $userId);
                audit('CREATED', HOLIDAY_TABLE, $newId, null, $new);
                holidayBack('success', 'Cuti umum berjaya ditambah.');
            }

            $before = PublicHolidayModel::auditSnapshot($current);
            [, $changed] = auditDiff($before, $new);
            if ($changed === []) {
                audit('NO_CHANGE', HOLIDAY_TABLE, $id, null, $new);
                holidayBack('info', 'Tiada perubahan dibuat.');
            }

            PublicHolidayModel::update($id, $new, $userId);
            audit('UPDATED', HOLIDAY_TABLE, $id, $before, $new);
            holidayBack('success', 'Cuti umum berjaya dikemas kini.');
        } catch (PDOException $e) {
            error_log('[PUBLIC_HOLIDAY] ' . $e->getMessage());
            holidayFail($auditId, 'Ralat pangkalan data. Sila cuba lagi.', $typed);
        }
    }
}

if (!function_exists('handlePublicHoliday')) {
    /**
     * Run the Public Holiday page logic.
     *
     * @return array{
     *   items: array<int,array<string,mixed>>,
     *   page: array<string,mixed>,
     *   q: string,
     *   status: int,
     *   year: int,
     *   stats: array{total:int,active:int,not_active:int,last_update:?string},
     *   statuses: array<int,array<string,mixed>>,
     *   years: int[],
     *   old: ?array<string,string>,
     *   flash: array<int,array{type:string,message:string}>
     * }
     */
    function handlePublicHoliday(): array
    {
        // Only SUPERADMIN may see or change public holidays
        requireAuth();
        if (!hasRole('SUPERADMIN')) {
            audit('ACCESS_DENIED', HOLIDAY_TABLE, 0, null, ['role' => currentRole(), 'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET']);
            respondError(403, 'You do not have permission to access this page.');
        }

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            holidaySave();
        }

        // ---------- Normal page view ----------
        $query  = holidayListQuery($_GET);
        $q      = (string) ($query['q'] ?? '');
        $status = (int) ($query['status'] ?? 0);
        $year   = (int) ($query['year'] ?? 0);

        $page = paginate(PublicHolidayModel::count($q, $status, $year), currentPage(), HOLIDAY_PER_PAGE);

        // What the user typed when the last save was refused (shown once, the form opens again with it)
        $old = $_SESSION['holiday_old'] ?? null;
        unset($_SESSION['holiday_old']);

        return [
            'items'    => PublicHolidayModel::search($q, $status, $year, $page['per_page'], $page['offset']),
            'page'     => $page,
            'stats'    => PublicHolidayModel::stats(),
            'statuses' => PublicHolidayModel::statusOptions(),
            'years'    => PublicHolidayModel::yearOptions(),
            'q'        => $q,
            'status'   => $status,
            'year'     => $year,
            'old'      => is_array($old) ? $old : null,
            'flash'    => pullFlash(),
        ];
    }
}
