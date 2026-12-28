<?php
declare(strict_types=1);

/**
 * HomeController: data for the landing page (MyModules/Home/Home.php).
 * No HTML here: the page only shows what this returns.
 */
require_once __DIR__ . '/HomeModel.php';

if (!function_exists('homeUpcomingPrograms')) {
    /**
     * "Program Akan Datang": approved programs from today onwards, in the format that
     * src/home-components/programs.php expects (the day/month/status are added by Home.php).
     *
     * @return array<int,array<string,mixed>>
     */
    function homeUpcomingPrograms(int $limit = 6): array
    {
        $rows = HomeModel::upcomingPrograms((int) config('app.status')['APPROVED'], $limit);

        return array_map(static function (array $row): array {
            $synopsis = trim((string) ($row['program_synopsis'] ?? ''));

            return [
                'date'           => (string) $row['program_date'],
                'tag'            => (string) $row['program_type'],
                'tone'           => 'blue',
                'featured'       => false,
                'featured_label' => '',
                'title'          => (string) $row['program_name'],
                'time'           => date('h:i A', strtotime((string) $row['program_time_start'])),
                'place'          => (string) $row['program_location'],
                'desc'           => mb_strlen($synopsis) > 150 ? rtrim(mb_substr($synopsis, 0, 150)) . '…' : $synopsis,
            ];
        }, $rows);
    }
}
