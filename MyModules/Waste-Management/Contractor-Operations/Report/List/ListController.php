<?php

declare(strict_types=1);

/**
 * Senarai Laporan Operasi - logik halaman.
 * Laporan harian, mingguan dan bulanan daripada operator MBSA dan kontraktor kutipan.
 * Akaun kontraktor hanya melihat laporan kontraktornya sendiri.
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkHelpers.php';
require_once __DIR__ . '/ListModel.php';

const OPK_LIST_PER_PAGE = 20;

function handleOpkReportList(): array
{
    opkRequireContractorLink();
    $own = opkContractorId();

    $q = [
        'cari'          => mb_substr(trim((string) ($_GET['cari'] ?? '')), 0, 60),
        'jenis'         => in_array($_GET['jenis'] ?? '', OPK_JENIS_LAPORAN, true) ? $_GET['jenis'] : '',
        'kontraktor_id' => $own ?? toInt($_GET['kontraktor_id'] ?? 0),
        'status'        => in_array($_GET['status'] ?? '', OPK_STATUS_LAPORAN, true) ? $_GET['status'] : '',
        'dari'          => opkValidDate($_GET['dari'] ?? '') ? $_GET['dari'] : '',
        'hingga'        => opkValidDate($_GET['hingga'] ?? '') ? $_GET['hingga'] : '',
        'masa'          => in_array($_GET['masa'] ?? '', ['lewat', 'tepat'], true) ? $_GET['masa'] : '',
    ];

    $total = opkReportListCount($q);
    $pg    = paginate($total, currentPage(), OPK_LIST_PER_PAGE);

    return [
        'q'           => $q,
        'own'         => $own,
        'contractors' => opkOperatingContractors(),
        'rows'        => opkReportListRows($q, $pg['per_page'], $pg['offset']),
        'pg'          => $pg,
        'counts'      => opkReportStatusCounts($own),
        'canFill'     => opkCanFill(),
    ];
}
