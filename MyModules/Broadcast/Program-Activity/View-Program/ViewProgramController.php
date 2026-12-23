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
 * POST action=send_reviewer ("Hantar Kepada Penyemak"): ADMIN / SUPERADMIN, IN_PROGRESS -> SENT_TO_REVIEWER.
 * POST action=send_approver ("Hantar Kepada Pelulus"): REVIEWER / SUPERADMIN, SENT_TO_REVIEWER -> SENT_TO_APPROVER.
 * A program registered by a REVIEWER goes IN_PROGRESS -> SENT_TO_APPROVER (no send_reviewer).
 * POST action=approve / reject ("Diluluskan" / "Tidak Diluluskan"): APPROVER / SUPERADMIN,
 * SENT_TO_APPROVER -> APPROVED / NOT_APPROVED.
 * CSRF is already checked by core/includes/csrf.php.
 * Audit log (table: audits, auditable_type = program_basic_info):
 * SENT_TO_REVIEWER, SENT_TO_APPROVER, APPROVED, NOT_APPROVED.
 */

require_once __DIR__ . '/ViewProgramModel.php';
require_once dirname(__DIR__) . '/Edit/EditModel.php'; // Bahagian B (baca sahaja)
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

if (!function_exists('viewProgramSendActions')) {
    /**
     * The action buttons (send / decide): who may press them, the status change, and the messages.
     * A program registered by a REVIEWER skips the review step: it goes from "Dalam Proses"
     * straight to the approver (and is not sent to the reviewer).
     *
     * @param array<string,mixed> $program from ViewProgramModel::find()
     */
    function viewProgramSendActions(array $program): array
    {
        $status     = config('app.status');
        $byReviewer = ($program['preparer_role'] ?? '') === 'REVIEWER';
        $current    = (int) $program['status_id'];
        // Where "Hantar Kepada Pelulus" starts from
        $toApproverFrom = $byReviewer && $current === (int) $status['IN_PROGRESS']
            ? (int) $status['IN_PROGRESS']
            : (int) $status['SENT_TO_REVIEWER'];

        return [
            'send_reviewer' => [
                'roles'   => ['SUPERADMIN', 'ADMIN'],
                'from'    => $byReviewer ? 0 : (int) $status['IN_PROGRESS'], // 0 = never
                'to'      => (int) $status['SENT_TO_REVIEWER'],
                'event'   => 'SENT_TO_REVIEWER',
                'success' => 'Program berjaya dihantar kepada penyemak.',
                'error'   => $byReviewer
                    ? 'Program daftaran Penyemak dihantar terus kepada pelulus.'
                    : 'Program ini tidak boleh dihantar kerana statusnya bukan Dalam Proses.',
            ],
            'send_approver' => [
                'roles'   => ['SUPERADMIN', 'REVIEWER'],
                'from'    => $toApproverFrom,
                'to'      => (int) $status['SENT_TO_APPROVER'],
                'event'   => 'SENT_TO_APPROVER',
                'success' => 'Program berjaya dihantar kepada pelulus.',
                'error'   => 'Program ini tidak boleh dihantar kepada pelulus pada status sekarang.',
            ],
            // The decision (final)
            'approve' => [
                'roles'   => ['SUPERADMIN', 'APPROVER'],
                'from'    => (int) $status['SENT_TO_APPROVER'],
                'to'      => (int) $status['APPROVED'],
                'event'   => 'APPROVED',
                'success' => 'Program telah diluluskan.',
                'error'   => 'Keputusan tidak boleh dibuat kerana statusnya bukan Hantar Kepada Pelulus.',
            ],
            'reject' => [
                'roles'   => ['SUPERADMIN', 'APPROVER'],
                'from'    => (int) $status['SENT_TO_APPROVER'],
                'to'      => (int) $status['NOT_APPROVED'],
                'event'   => 'NOT_APPROVED',
                'success' => 'Program tidak diluluskan.',
                'error'   => 'Keputusan tidak boleh dibuat kerana statusnya bukan Hantar Kepada Pelulus.',
            ],
        ];
    }
}

if (!function_exists('viewProgramCanRun')) {
    /** Show the button? The right role, and the program is in the status the action starts from. */
    function viewProgramCanRun(string $name, array $program): bool
    {
        $action = viewProgramSendActions($program)[$name];

        return hasRole(...$action['roles']) && (int) $program['status_id'] === $action['from'];
    }
}

if (!function_exists('viewProgramSend')) {
    /** Run one action, then go back with a message. */
    function viewProgramSend(int $id, array $action): never
    {
        if (!hasRole(...$action['roles'])) {
            respondError(403, 'Anda tidak dibenarkan melakukan tindakan ini.');
        }

        if (ViewProgramModel::updateStatus($id, $action['from'], $action['to'], (int) currentUserId())) {
            audit($action['event'], 'program_basic_info', $id, ['ref_status_id' => $action['from']], ['ref_status_id' => $action['to']]);
            setFlash('success', $action['success']);
        } else {
            setFlash('error', $action['error']);
        }

        // A reviewer may no longer see the program after sending it: go back to the list then
        if (ViewProgramModel::find($id, programListScopeUserId(), programListReviewStatuses()) === null) {
            redirect(routeUrl('broadcast-program', viewProgramListQuery($_GET)), 303);
        }
        redirect(routeUrl('broadcast-program-view', ['id' => $id] + viewProgramListQuery($_GET)), 303);
    }
}

if (!function_exists('viewProgramReviewReport')) {
    /** "Laporan Disemak": the reviewer checks the report (Bahagian B) before the approver, then back to the page. */
    function viewProgramReviewReport(int $id): never
    {
        if (!hasRole('SUPERADMIN', 'REVIEWER')) {
            respondError(403, 'Anda tidak dibenarkan melakukan tindakan ini.');
        }

        $status = config('app.status');
        if (ViewProgramModel::reviewReport($id, (int) currentUserId())) {
            audit('REPORT_REVIEWED', 'program_basic_info', $id,
                ['ref_status_id' => (int) $status['REPORT_UPDATED']], ['ref_status_id' => (int) $status['REPORT_REVIEW']]);
            setFlash('success', 'Pelaporan telah disemak.');
        } else {
            setFlash('error', 'Pelaporan tidak boleh disemak kerana laporan belum dihantar atau sudah disemak.');
        }

        redirect(routeUrl('broadcast-program-view', ['id' => $id] + viewProgramListQuery($_GET)), 303);
    }
}

if (!function_exists('viewProgramApproveReport')) {
    /** "Pelaporan Diluluskan": the approver approves the report (Bahagian B), then back to the page with a message. */
    function viewProgramApproveReport(int $id): never
    {
        if (!hasRole('SUPERADMIN', 'APPROVER')) {
            respondError(403, 'Anda tidak dibenarkan melakukan tindakan ini.');
        }

        $status = config('app.status');
        if (ViewProgramModel::approveReport($id, (int) currentUserId())) {
            audit('REPORT_APPROVED', 'program_basic_info', $id,
                ['ref_status_id' => (int) $status['REPORT_REVIEW']], ['ref_status_id' => (int) $status['REPORT_APPROVED']]);
            setFlash('success', 'Pelaporan telah diluluskan.');
        } else {
            setFlash('error', 'Pelaporan tidak boleh diluluskan kerana laporan belum disemak atau sudah diluluskan.');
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
     *   reviewer: array<string,mixed>|null,
     *   approver: array<string,mixed>|null,
     *   canSendReviewer: bool,
     *   canSendApprover: bool,
     *   flash: array<int,array{type:string,message:string}>
     * }
     */
    function handleViewProgram(): array
    {
        requireAuth();

        $id      = toInt($_GET['id'] ?? 0);
        $program = $id > 0 ? ViewProgramModel::find($id, programListScopeUserId(), programListReviewStatuses()) : null;
        if ($program === null) {
            respondError(404, 'Program tidak ditemui.');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (($_POST['action'] ?? '') === 'review_report') {
                viewProgramReviewReport($id);
            }
            if (($_POST['action'] ?? '') === 'approve_report') {
                viewProgramApproveReport($id);
            }
            $action = viewProgramSendActions($program)[is_string($_POST['action'] ?? null) ? $_POST['action'] : ''] ?? null;
            if ($action !== null) {
                viewProgramSend($id, $action);
            }
        }

        // The time fields take HH:MM (the database keeps HH:MM:SS)
        $program['program_time_start'] = substr((string) $program['program_time_start'], 0, 5);
        $program['program_time_end']   = substr((string) $program['program_time_end'], 0, 5);

        $summaries = ViewProgramModel::summaries($id);
        $report    = EditProgramModel::report($id);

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
            'reviewer'         => ViewProgramModel::signer($id, ['SENT_TO_APPROVER']),
            'approver'         => ViewProgramModel::signer($id, ['APPROVED', 'NOT_APPROVED']),
            'canSendReviewer'  => viewProgramCanRun('send_reviewer', $program),
            'canSendApprover'  => viewProgramCanRun('send_approver', $program),
            'reportStatusId'   => ViewProgramModel::reportStatusId($id),
            'reportReviewer'   => ViewProgramModel::signer($id, ['REPORT_REVIEWED']),
            'reportApprover'   => ViewProgramModel::signer($id, ['REPORT_APPROVED']),
            // Bahagian B (baca sahaja): kunci yang sama seperti handleEditProgram(), dipaparkan oleh src/components/program-report-b.php
            'report'           => $report,
            'reportActivities' => EditProgramModel::activities($id),
            'reportAgencies'   => EditProgramModel::agencies($id),
            'reportPhotos'     => EditProgramModel::photos($id),
            'submitted'        => !empty($report['submitted_at']),
            'reporter'         => !empty($report['submitted_at']) ? ViewProgramModel::signer($id, ['REPORT_SUBMITTED']) : null,
            'old'              => [],
            'flash'            => pullFlash(),
        ];
    }
}
