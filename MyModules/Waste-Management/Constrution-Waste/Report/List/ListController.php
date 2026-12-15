<?php
declare(strict_types=1);

/**
 * ListController: the logic of "Laporan Bulanan" (List.php), the list of monthly MRF reports.
 *
 * One row per month, newest first, with its status, who has to act, trips, tonnes and the date
 * submitted (or the due date). Filters: month text, status, and "perlu tindakan saya".
 *
 * POST (sample data only): SUPERADMIN chooses a role to try (cuba_sebagai), or resets the
 * sample data (set_semula). Both redirect back to the list.
 */

require_once dirname(__DIR__, 2) . '/CwRules.php';

if (!function_exists('handleCwReportList')) {
    /**
     * @return array<string,mixed>
     */
    function handleCwReportList(): array
    {
        requireAuth();
        $self = routeUrl('waste-construction-report');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            cwHandleTry($self);
        }

        $actor = cwActor();
        $all   = CwSampleData::all();

        $q      = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $mine   = ($_GET['tindakan'] ?? '') === '1';

        $statuses = ['NOT_SENT' => 'Belum Dihantar', 'DRAFT' => 'Draf', 'RETURNED' => 'Perlu Pembetulan', 'IN_REVIEW' => 'Dalam Semakan', 'VERIFIED' => 'Disahkan', 'LOCKED' => 'Dikunci'];
        if (!isset($statuses[$status])) {
            $status = '';
        }

        $rows = [];
        foreach (array_reverse($all) as $r) {
            $st = cwStatus($r);
            if ($status !== '' && $st['code'] !== $status) {
                continue;
            }
            if ($mine && ($r['step'] === 6 || !cwMayAct($r, $actor))) {
                continue;
            }
            $hay = mb_strtolower(cwMonthName($r['month']) . ' ' . $r['month'] . ' ' . $st['name'] . ' ' . cwWaiting($r));
            if ($q !== '' && !str_contains($hay, mb_strtolower($q))) {
                continue;
            }
            $rows[] = $r + ['status_info' => $st, 'flag' => cwFlag($r), 'tonnes' => cwHasData($r) ? cwSum($r, 'types') : null];
        }

        // Summary cards: this year so far (records with data), and what is waiting
        $year  = date('Y', strtotime('first day of last month'));
        $tonnes = 0.0;
        $trips  = 0;
        $locked = 0;
        foreach ($all as $r) {
            if (cwHasData($r) && substr($r['month'], 0, 4) === $year) {
                $tonnes += (float) cwSum($r, 'types');
                $trips  += (int) $r['trips'];
            }
            $locked += $r['step'] === 6 ? 1 : 0;
        }
        $open    = count(array_filter($all, static fn (array $r): bool => $r['step'] > 0 && $r['step'] < 6));
        $overdue = array_values(array_filter($all, 'cwOverdue'));

        // McSynergy: the oldest month that can be submitted now
        $toSubmit = null;
        if ($actor['key'] === 'MCS') {
            foreach ($all as $r) {
                if (cwMayAct($r, $actor)) {
                    $toSubmit = $r['month'];
                    break;
                }
            }
        }

        return [
            'rows'      => $rows,
            'total'     => count($all),
            'statuses'  => $statuses,
            'filters'   => ['q' => $q, 'status' => $status, 'tindakan' => $mine],
            'stats'     => ['year' => $year, 'tonnes' => round($tonnes, 2), 'trips' => $trips, 'locked' => $locked, 'open' => $open, 'overdue' => $overdue],
            'actor'     => $actor,
            'toSubmit'  => $toSubmit,
            'tryOptions' => isSuperadmin() ? CW_TRY : [],
            'try'       => $actor['trying'] ? $actor['key'] : '',
            'flash'     => pullFlash(),
        ];
    }
}
