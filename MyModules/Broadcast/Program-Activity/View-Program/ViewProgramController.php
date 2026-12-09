<?php
declare(strict_types=1);

/**
 * ViewProgramController: the logic of the "Lihat Program" page (View-Program.php).
 *
 * /Broadcast/Program-Activity/View-Program?id=1 shows one program, read only.
 *
 * Who may see a program: the same rule as "Senarai Program" (see programListScopeUserId()).
 * A program that does not exist, or may not be seen, gives 404.
 */

require_once __DIR__ . '/ViewProgramModel.php';
require_once MODULES_PATH . '/Broadcast/Program-Activity/List/ListController.php'; // who may see what
require_once MODULES_PATH . '/Broadcast/Program-Activity/New/NewModel.php';        // approval status choices

if (!function_exists('viewProgramListQuery')) {
    /** The search, filter and page of the list, so "Kembali ke Senarai" returns to the same place. */
    function viewProgramListQuery(array $source): array
    {
        return array_filter([
            'q'      => mb_substr(trim(is_string($source['q'] ?? null) ? $source['q'] : ''), 0, 100),
            'status' => toInt($source['status'] ?? 0),
            'category' => toInt($source['category'] ?? 0),
            'page'   => toInt($source['page'] ?? 0),
        ], static fn (string|int $value): bool => $value !== '' && $value !== 0);
    }
}

if (!function_exists('handleViewProgram')) {
    /**
     * Run the "Lihat Program" page logic.
     *
     * @return array{
     *   program: array<string,mixed>,
     *   synopsis: string,
     *   agencies: array<int,array<string,mixed>>,
     *   objectives: string[],
     *   activities: string[],
     *   targetGroups: array<int,array<string,mixed>>,
     *   status: string,
     *   badge: string,
     *   listQuery: array<string,mixed>
     * }
     */
    function handleViewProgram(): array
    {
        requireAuth();

        $id      = toInt($_GET['id'] ?? 0);
        $program = $id > 0 ? ViewProgramModel::find($id, programListScopeUserId()) : null;
        if ($program === null) {
            respondError(404, 'Program tidak ditemui.');
        }

        // The time fields take HH:MM (the database keeps HH:MM:SS)
        $program['program_time_start'] = substr((string) $program['program_time_start'], 0, 5);
        $program['program_time_end']   = substr((string) $program['program_time_end'], 0, 5);

        $summaries = ViewProgramModel::summaries($id);

        return [
            'program'          => $program,
            'synopsis'         => (string) ($summaries[0]['program_synopsis'] ?? ''),
            'agencies'         => ViewProgramModel::agencies($id),
            'objectives'       => ViewProgramModel::objectives($id),
            // A row that only holds the synopsis has no activity
            'activities'       => array_values(array_filter(
                array_column($summaries, 'program_planning_activity'),
                static fn (?string $activity): bool => (string) $activity !== ''
            )),
            'targetGroups'     => ViewProgramModel::targetGroups((int) $program['target_group_id']),
            // The badge next to the program name: the same colours as "Senarai Program"
            'status'           => (string) (NewProgramModel::approvalStatusOptions()[(int) $program['status_id']] ?? '-'),
            'badge'            => match ((int) $program['status_id']) {
                config('app.status')['APPROVED']     => 'success',
                config('app.status')['NOT_APPROVED'] => 'danger',
                default                              => 'warning',
            },
            'listQuery'        => viewProgramListQuery($_GET),
        ];
    }
}
