<?php
declare(strict_types=1);

/**
 * ListController: logik "Penerimaan" (List.php), senarai penerimaan bahan di pusat pengumpulan.
 *
 * Penapis: carian, tempoh data (dari/hingga, bertindih), pusat, kategori, pengusaha, status, lewat sahaja.
 * Pengusaha melihat rekod syarikatnya sahaja. Pengurusan Atasan tidak membuka senarai rekod.
 * POST: padam draf (aksi=padam) atau tukar peranan cuba (SUPERADMIN).
 */

require_once dirname(__DIR__) . '/ReceiptModel.php';

const KS_RECEIPT_PER_PAGE = 20;

if (!function_exists('handleKsReceiptList')) {
    /** @return array<string,mixed> */
    function handleKsReceiptList(): array
    {
        $self = routeUrl('waste-recycling-receipt');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (isset($_POST['ks_try'])) {
                ksHandleTry($self);
            }
            ksRequire('ADMIN', 'PENGUSAHA');
            $id = toInt($_POST['id'] ?? 0);
            $r  = KsReceiptModel::find($id);
            if (($_POST['aksi'] ?? '') === 'padam' && $r !== null && $r['status'] === 'Draf') {
                KsReceiptModel::deleteDraft($id);
                audit('DELETED', KsReceiptModel::TABLE, $id, ['no_rujukan' => $r['no_rujukan'], 'status' => $r['status']], null);
                setFlash('success', "Draf {$r['no_rujukan']} dipadam.");
            } else {
                setFlash('error', 'Hanya rekod Draf milik anda boleh dipadam.');
            }
            redirect(routeUrl('waste-recycling-receipt', array_intersect_key($_GET, array_flip(['cari', 'dari', 'hingga', 'pusat_id', 'kategori', 'pengusaha_id', 'status', 'lewat', 'page']))), 303);
        }
        $actor = ksRequire('ADMIN', 'PENGUSAHA');

        $q = [
            'cari'         => mb_substr(trim((string) ($_GET['cari'] ?? '')), 0, 60),
            'dari'         => ksValidDate($_GET['dari'] ?? '') ? (string) $_GET['dari'] : '',
            'hingga'       => ksValidDate($_GET['hingga'] ?? '') ? (string) $_GET['hingga'] : '',
            'pusat_id'     => toInt($_GET['pusat_id'] ?? 0),
            'kategori'     => isset(KS_KATEGORI[$_GET['kategori'] ?? '']) ? (string) $_GET['kategori'] : '',
            'pengusaha_id' => $actor['key'] === 'PENGUSAHA' ? 0 : toInt($_GET['pengusaha_id'] ?? 0),
            'status'       => in_array($_GET['status'] ?? '', KS_STATUS, true) ? (string) $_GET['status'] : '',
            'lewat'        => ($_GET['lewat'] ?? '') === '1',
        ];
        $totals = KsReceiptModel::totals($q);
        $pg = paginate($totals['n'], currentPage(), KS_RECEIPT_PER_PAGE);
        $filtered = array_filter($q) !== [];

        return [
            'actor'     => $actor,
            'q'         => $q,
            'filtered'  => $filtered,
            'totals'    => $totals,
            'page'      => $pg,
            'rows'      => KsReceiptModel::search($q, $pg['per_page'], $pg['offset']),
            'pusat'     => KsData::pusatOptions(),
            'pengusaha' => KsData::pengusahaOptions(false),
            'flash'     => pullFlash(),
        ];
    }
}
