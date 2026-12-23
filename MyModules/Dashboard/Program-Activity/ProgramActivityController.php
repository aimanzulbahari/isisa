<?php
declare(strict_types=1);

/**
 * ProgramActivityController: the logic of the "Program & Aktiviti" dashboard (Program-Activity.php).
 *
 * Program-Activity.php calls handleProgramDashboard() once. It returns the numbers of the
 * statistic cards, the programs and public holidays of the calendar and the data of the four charts.
 * A chart without any data is null (the page then shows "Tiada data").
 *
 * Who may see a program: the same rule as "Senarai Program" (see programListScopeUserId() and programListReviewStatuses()).
 */

require_once __DIR__ . '/ProgramActivityModel.php';
require_once MODULES_PATH . '/Broadcast/Program-Activity/List/ListController.php'; // who may see what

if (!function_exists('programCalendarEvent')) {
    /** Turn one database row into a FullCalendar event (read by program-calendar.js). */
    function programCalendarEvent(array $row): array
    {
        return [
            'title'         => (string) $row['program_name'],
            'start'         => $row['program_date'] . 'T' . $row['program_time_start'],
            'end'           => $row['program_date'] . 'T' . $row['program_time_end'],
            'extendedProps' => [
                'category' => (string) $row['category_name'],
                'location' => (string) $row['program_location'],
            ],
        ];
    }
}

if (!function_exists('holidayCalendarEvent')) {
    /** A public holiday as an all-day FullCalendar event. */
    function holidayCalendarEvent(array $row): array
    {
        return [
            'title'         => (string) $row['public_holiday_name'],
            'start'         => $row['public_holiday_start_date'],
            // FullCalendar does not include the end day, so it gets the day after the last holiday
            'end'           => date('Y-m-d', strtotime($row['public_holiday_end_date'] . ' +1 day')),
            'allDay'        => true,
            'extendedProps' => [
                'type'     => 'holiday',
                'category' => 'Cuti Umum',
                'location' => '',
            ],
        ];
    }
}

if (!function_exists('programChart')) {
    /** Rows of [label, total] as chart data, or null when there is nothing to draw. */
    function programChart(array $rows): ?array
    {
        $values = array_map('intval', array_column($rows, 'total'));

        return array_sum($values) > 0 ? ['labels' => array_column($rows, 'label'), 'values' => $values] : null;
    }
}

if (!function_exists('programParticipantChart')) {
    /** Participants per month: last year against this year. */
    function programParticipantChart(?int $userId, int $year, array $reviewStatuses = []): ?array
    {
        $values = [$year - 1 => array_fill(1, 12, 0), $year => array_fill(1, 12, 0)];
        foreach (ProgramDashboardModel::monthlyParticipants($userId, $year - 1, $year, $reviewStatuses) as $row) {
            $values[(int) $row['y']][(int) $row['m']] = (int) $row['total'];
        }

        $series = [];
        foreach ($values as $y => $months) {
            $series[] = ['label' => (string) $y, 'values' => array_values($months)];
        }
        if (array_sum(array_merge(...array_column($series, 'values'))) === 0) {
            return null;
        }

        return ['labels' => ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogos', 'Sep', 'Okt', 'Nov', 'Dis'], 'series' => $series];
    }
}

if (!function_exists('handleProgramDashboard')) {
    /**
     * Run the dashboard logic.
     *
     * @return array{
     *   stats: array{total:int,upcoming:int,finished:int,participants:int},
     *   events: array<int,array<string,mixed>>,
     *   charts: array{category:?array,target:?array,participant:?array,status:?array}
     * }
     */
    function handleProgramDashboard(): array
    {
        requireAuth();
        $scope  = programListScopeUserId();
        $review = programListReviewStatuses(); // reviewer / approver also see the programs sent to them

        // The same approval statuses as the cards of "Senarai Program"
        $approval = ProgramListModel::stats($scope, $review);
        return [
            'stats'  => ProgramDashboardModel::stats($scope, date('Y-m-d'), $review),
            'events' => array_merge(
                array_map('programCalendarEvent', ProgramDashboardModel::calendar($scope, $review)),
                array_map('holidayCalendarEvent', ProgramDashboardModel::holidays())
            ),
            'charts' => [
                'category'    => programChart(ProgramDashboardModel::topCategories($scope, $review)),
                'target'      => programChart(ProgramDashboardModel::targetGroups($scope, $review)),
                'participant' => programParticipantChart($scope, (int) date('Y'), $review),
                'status'      => programChart([
                    ['label' => 'Diluluskan', 'total' => $approval['approved']],
                    ['label' => 'Dalam Proses', 'total' => $approval['in_progress']],
                    ['label' => 'Tidak Diluluskan', 'total' => $approval['not_approved']],
                ]),
            ],
        ];
    }
}
