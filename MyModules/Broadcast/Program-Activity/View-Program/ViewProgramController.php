<?php
declare(strict_types=1);

/**
 * ViewProgramController: the logic of the "Lihat Program" page (View-Program.php).
 *
 * /Broadcast/Program-Activity/View-Program?id=1 shows one program, read only.
 *
 * Who may see a program: the same rule as "Senarai Program" (see programListScopeUserId()).
 * A program that does not exist, or may not be seen, gives 404.
 *
 * POST action=send_reviewer ("Hantar Kepada Penyemak"): ADMIN / SUPERADMIN change the status
 * from IN_PROGRESS to SENT_TO_REVIEWER. CSRF is already checked by core/includes/csrf.php.
 * Audit log (table: audits, auditable_type = program_basic_info): SENT_TO_REVIEWER.
 */

require_once __DIR__ . '/ViewProgramModel.php';
require_once MODULES_PATH . '/Broadcast/Program-Activity/List/ListController.php'; // who may see what

if (!function_exists('viewProgramListQuery')) {
    /** The search, filter and page of the list, so "Kembali ke Senarai" returns to the same place. */
    function viewProgramListQuery(array $source): array
    {
        return array_filter([
            'q'      => mb_substr(trim(is_string($source['q'] ?? null) ? $source['q'] : ''), 0, 100),
            'status' => toInt($source['status'] ?? 0),
            'category' => toInt($source['category'] ?? 0),
            'section' => toInt($source['section'] ?? 0),
            'page'   => toInt($source['page'] ?? 0),
        ], static fn (string|int $value): bool => $value !== '' && $value !== 0);
    }
}

if (!function_exists('viewProgramSendReviewer')) {
    /** Send the program to the reviewer, then go back to the page with a message. */
    function viewProgramSendReviewer(int $id): never
    {
        if (!hasRole('SUPERADMIN', 'ADMIN')) {
            respondError(403, 'Anda tidak dibenarkan menghantar program ini kepada penyemak.');
        }

        $status = config('app.status');
        $from   = (int) $status['IN_PROGRESS'];
        $to     = (int) $status['SENT_TO_REVIEWER'];

        if (ViewProgramModel::updateStatus($id, $from, $to, (int) currentUserId())) {
            audit('SENT_TO_REVIEWER', 'program_basic_info', $id, ['ref_status_id' => $from], ['ref_status_id' => $to]);
            setFlash('success', 'Program berjaya dihantar kepada penyemak.');
        } else {
            setFlash('error', 'Program ini tidak boleh dihantar kerana statusnya bukan Dalam Proses.');
        }

        redirect(routeUrl('broadcast-program-view', ['id' => $id] + viewProgramListQuery($_GET)), 303);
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
     *   listQuery: array<string,mixed>,
     *   flash: array<int,array{type:string,message:string}>
     * }
     */
    function handleViewProgram(): array
    {
        requireAuth();

        $id      = toInt($_GET['id'] ?? 0);
        $program = $id > 0 ? ViewProgramModel::find($id, programListScopeUserId(), programListReviewStatus()) : null;
        if ($program === null) {
            respondError(404, 'Program tidak ditemui.');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'send_reviewer') {
            viewProgramSendReviewer($id);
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
            'status'           => (string) (array_column(ProgramListModel::statusOptions(), 'ref_status_description', 'ref_status_id')[(int) $program['status_id']] ?? '-'),
            'badge'            => match ((int) $program['status_id']) {
                config('app.status')['APPROVED']     => 'success',
                config('app.status')['NOT_APPROVED'] => 'danger',
                default                              => 'warning',
            },
            'listQuery'        => viewProgramListQuery($_GET),
            'flash'            => pullFlash(),
        ];
    }
}
