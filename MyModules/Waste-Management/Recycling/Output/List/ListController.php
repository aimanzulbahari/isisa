<?php
declare(strict_types=1);

/**
 * ListController: logik "Output & Jualan" (List.php), senarai jualan bahan kitar semula kepada MBSA.
 * Penapis: carian (no. rujukan / bil), tarikh, pusat, bahan, status. Pengusaha melihat jualan syarikatnya sahaja.
 * POST: padam draf (aksi=padam) atau tukar peranan cuba (SUPERADMIN).
 */

require_once dirname(__DIR__) . '/OutputModel.php';

const KS_OUTPUT_PER_PAGE = 20;

if (!function_exists('handleKsOutputList')) {
    /** @return array<string,mixed> */
    function handleKsOutputList(): array
    {
        $self = routeUrl('waste-recycling-output');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (isset($_POST['ks_try'])) {
                ksHandleTry($self);
            }
            ksRequire('ADMIN', 'PENGUSAHA');
            $id = toInt($_POST['id'] ?? 0);
            $r  = KsOutputModel::find($id);
            if (($_POST['aksi'] ?? '') === 'padam' && $r !== null && ksMayEditRecord($r) && KsOutputModel::deleteDraft($id)) {
                audit('DELETED', KsOutputModel::TABLE, $id, ['no_rujukan' => $r['no_rujukan'], 'status' => 'Draf'], null);
                setFlash('success', "Draf {$r['no_rujukan']} dipadam.");
            } else {
                setFlash('error', 'Hanya rekod Draf milik anda boleh dipadam.');
            }
            redirect(routeUrl('waste-recycling-output', array_intersect_key($_GET, array_flip(['cari', 'dari', 'hingga', 'pusat_id', 'bahan_id', 'status', 'page']))), 303);
        }
        $actor = ksRequire('ADMIN', 'PENGUSAHA');

        $q = [
            'cari'     => mb_substr(trim((string) ($_GET['cari'] ?? '')), 0, 60),
            'dari'     => ksValidDate($_GET['dari'] ?? '') ? (string) $_GET['dari'] : '',
            'hingga'   => ksValidDate($_GET['hingga'] ?? '') ? (string) $_GET['hingga'] : '',
            'pusat_id' => toInt($_GET['pusat_id'] ?? 0),
            'bahan_id' => toInt($_GET['bahan_id'] ?? 0),
            'status'   => in_array($_GET['status'] ?? '', KS_STATUS, true) ? (string) $_GET['status'] : '',
        ];
        $totals = KsOutputModel::totals($q);
        $pg = paginate($totals['n'], currentPage(), KS_OUTPUT_PER_PAGE);

        return [
            'actor'    => $actor,
            'q'        => $q,
            'filtered' => array_filter($q) !== [],
            'totals'   => $totals,
            'page'     => $pg,
            'rows'     => KsOutputModel::search($q, $pg['per_page'], $pg['offset']),
            'pusat'    => KsData::pusatOptions(),
            'bahan'    => KsData::bahanOptions(false),
            'flash'    => pullFlash(),
        ];
    }
}
