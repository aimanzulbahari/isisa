<?php
declare(strict_types=1);

/**
 * ListController: logik "Kompaun" (List.php). Pegawai JKAKS mengeluarkan dan mengurus kompaun;
 * pengusaha melihat kompaun syarikatnya (baca sahaja).
 * Senarai kesalahan ialah cadangan awal; sahkan dengan JKAKS / Undang-undang Kecil MBSA.
 */

require_once dirname(__DIR__) . '/CompoundModel.php';

const KS_COMPOUND_PER_PAGE = 20;

if (!function_exists('handleKsCompoundList')) {
    /** @return array<string,mixed> */
    function handleKsCompoundList(): array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            ksHandleTry(routeUrl('waste-recycling-compound'));
        }
        $actor = ksRequire('ADMIN', 'PENGUSAHA');
        $q = [
            'cari'         => mb_substr(trim((string) ($_GET['cari'] ?? '')), 0, 60),
            'dari'         => ksValidDate($_GET['dari'] ?? '') ? (string) $_GET['dari'] : '',
            'hingga'       => ksValidDate($_GET['hingga'] ?? '') ? (string) $_GET['hingga'] : '',
            'kesalahan'    => in_array($_GET['kesalahan'] ?? '', KS_KESALAHAN, true) ? (string) $_GET['kesalahan'] : '',
            'status'       => in_array($_GET['status'] ?? '', [...KS_STATUS_KOMPAUN, 'Tertunggak'], true) ? (string) $_GET['status'] : '',
            'pengusaha_id' => $actor['key'] === 'PENGUSAHA' ? 0 : toInt($_GET['pengusaha_id'] ?? 0),
        ];
        $totals = KsCompoundModel::totals($q);
        $pg = paginate((int) $totals['n'], currentPage(), KS_COMPOUND_PER_PAGE);

        return [
            'actor'     => $actor,
            'q'         => $q,
            'filtered'  => array_filter($q) !== [],
            'totals'    => $totals,
            'offences'  => KsCompoundModel::byOffence($q),
            'page'      => $pg,
            'rows'      => KsCompoundModel::search($q, $pg['per_page'], $pg['offset']),
            'pengusaha' => KsData::pengusahaOptions(false),
            'flash'     => pullFlash(),
        ];
    }
}
