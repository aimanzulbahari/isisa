<?php
declare(strict_types=1);

/**
 * HistoryLogController: the logic of the "Sejarah Program" page (History-Log.php).
 *
 * /Broadcast/Program-Activity/History-Log?id=1 shows the timeline of one program.
 *
 * Who may see it: the same rule as "Lihat Program" (see programListScopeUserId()).
 * A program that does not exist, or may not be seen, gives 404.
 */

require_once __DIR__ . '/HistoryLogModel.php';
// programListScopeUserId() and viewProgramListQuery()
require_once MODULES_PATH . '/Broadcast/Program-Activity/View-Program/ViewProgramController.php';

if (!function_exists('historyDateTime')) {
    /** "10 Nov 2026, 9:15 pagi" */
    function historyDateTime(string $value): string
    {
        $months = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogos', 'Sep', 'Okt', 'Nov', 'Dis'];
        $time   = strtotime($value);
        $hour   = (int) date('G', $time);
        $part   = match (true) {
            $hour < 12 => 'pagi',
            $hour < 14 => 'tengah hari',
            $hour < 19 => 'petang',
            default    => 'malam',
        };

        return date('j', $time) . ' ' . $months[(int) date('n', $time) - 1] . ' ' . date('Y, g:i', $time) . ' ' . $part;
    }
}

if (!function_exists('historyItem')) {
    /**
     * One entry of the timeline.
     *
     * @return array{dot:string,icon:string,title:string,desc:string,at:?string,time:string,by:?string}
     */
    function historyItem(string $dot, string $icon, string $title, string $desc, ?string $at, ?string $by): array
    {
        return [
            'dot'   => $dot,
            'icon'  => $icon,
            'title' => $title,
            'desc'  => $desc,
            'at'    => $at !== null ? date('Y-m-d\TH:i', strtotime($at)) : null,
            'time'  => $at !== null ? historyDateTime($at) : 'Belum selesai',
            'by'    => $by,
        ];
    }
}

if (!function_exists('historyActivity')) {
    /** A row of the audit log as a timeline entry. */
    function historyActivity(array $row): array
    {
        [$dot, $icon, $title, $desc] = match ((string) $row['event']) {
            'UPDATED' => ['info', 'bi-pencil', 'Program Dikemas Kini', 'Maklumat program telah diubah.'],
            'SENT_TO_REVIEWER' => ['info', 'bi-person-check', 'Dihantar Kepada Penyemak', 'Program telah dihantar kepada penyemak.'],
            'SENT_TO_APPROVER' => ['info', 'bi-person-check-fill', 'Dihantar Kepada Pelulus', 'Program telah disemak dan dihantar kepada pelulus.'],
            'APPROVED'     => ['success', 'bi-check2-all', 'Program Diluluskan', 'Program ini telah diluluskan.'],
            'NOT_APPROVED' => ['warning', 'bi-x-lg', 'Program Tidak Diluluskan', 'Program ini tidak diluluskan.'],
            'REPORT_APPROVED' => ['success', 'bi-file-earmark-check', 'Laporan Pelaksanaan Diluluskan', 'Laporan pelaksanaan (Bahagian B) telah diluluskan.'],
            'REPORT_REVIEWED' => ['info', 'bi-person-check', 'Laporan Pelaksanaan Disemak', 'Laporan pelaksanaan (Bahagian B) telah disemak.'],
            'REPORT_DRAFT_SAVED' => ['neutral', 'bi-floppy', 'Draf Laporan Disimpan', 'Laporan pelaksanaan (Bahagian B) disimpan sebagai draf.'],
            'REPORT_SUBMITTED' => ['success', 'bi-send', 'Laporan Pelaksanaan Dihantar', 'Laporan pelaksanaan (Bahagian B) telah dihantar.'],
            default   => ['neutral', 'bi-clock-history', (string) $row['event'],'Aktiviti direkodkan dalam log audit.'],
        };

        return historyItem($dot, $icon, $title, $desc, (string) $row['created_at'], $row['fullname'] ?? 'Sistem');
    }
}

if (!function_exists('historyDecision')) {
    /** The last entry: the decision, or "waiting" while the program is still in progress. */
    function historyDecision(array $program): array
    {
        $status = config('app.status');
        $at     = $program['status_updated_at'] ?? null;
        $by     = $program['status_updated_by_name'] ?? null;

        return match ((int) $program['status_id']) {
            $status['APPROVED']     => historyItem('success', 'bi-check2-all', 'Program Diluluskan', 'Program ini telah diluluskan.', $at, $by),
            $status['NOT_APPROVED'] => historyItem('warning', 'bi-x-lg', 'Program Tidak Diluluskan', 'Program ini tidak diluluskan.', $at, $by),
            default                 => historyItem('pending', 'bi-hourglass-split', 'Keputusan Akhir', 'Keputusan kelulusan belum dibuat.', null, null),
        };
    }
}

if (!function_exists('handleHistoryLog')) {
    /**
     * Run the "Sejarah Program" page logic.
     *
     * @return array{program:array<string,mixed>,status:string,badge:string,items:array<int,array<string,mixed>>,listQuery:array<string,mixed>}
     */
    function handleHistoryLog(): array
    {
        requireAuth();

        $id      = toInt($_GET['id'] ?? 0);
        $program = $id > 0 ? HistoryLogModel::program($id, programListScopeUserId(), programListReviewStatuses()) : null;
        if ($program === null) {
            respondError(404, 'Program tidak ditemui.');
        }

        $items = [historyItem('success', 'bi-send-check', 'Program Didaftarkan', 'Program telah didaftarkan dalam ISISA.', (string) $program['created_at'], $program['created_by_name'] ?? '-')];
        $activities = HistoryLogModel::activities($id);
        // A decision that is in the audit log is listed with the other rows, so it is shown only once.
        // Without one, it is added here: before the report (Bahagian B), which always comes after it.
        $addDecision = array_intersect(['APPROVED', 'NOT_APPROVED'], array_column($activities, 'event')) === [];
        foreach ($activities as $row) {
            if ($addDecision && str_starts_with((string) $row['event'], 'REPORT_')) {
                $items[] = historyDecision($program);
                $addDecision = false;
            }
            $items[] = historyActivity($row);
        }
        if ($addDecision) {
            $items[] = historyDecision($program);
        }

        $statusId = (int) $program['status_id'];

        return [
            'program'   => $program,
            // The same text and colours as "Lihat Program"
            'status'    => (string) (array_column(ProgramListModel::statusOptions(), 'ref_status_description', 'ref_status_id')[$statusId] ?? '-'),
            'badge'     => match ($statusId) {
                config('app.status')['APPROVED']     => 'success',
                config('app.status')['NOT_APPROVED'] => 'danger',
                default                              => 'warning',
            },
            'items'     => $items,
            'listQuery' => viewProgramListQuery($_GET),
        ];
    }
}
