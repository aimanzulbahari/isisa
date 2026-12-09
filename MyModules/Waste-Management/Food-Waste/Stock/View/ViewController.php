<?php
declare(strict_types=1);

/**
 * ViewController: the logic of the "Lihat Rekod Stok" page (View.php), URS C5.
 *
 * GET ?id=STK-... shows one stock movement, the stock of its centre now, and its history.
 * Nothing is saved here: a movement has no next step, and mistakes are corrected with Sunting.
 */

require_once dirname(__DIR__) . '/RecordModel.php';

if (!function_exists('handleFwStockView')) {
    /**
     * Run the "Lihat Rekod Stok" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwStockView(): array
    {
        $area = 'waste-food-stock';
        $row  = fwRecordOpen($area, [FwStockRecordModel::class, 'find']);

        [$typeName, $badge] = FwStockSampleData::TYPES[$row['type']];
        $stock  = FwStockRecordModel::balances()[$row['centre']];
        $first  = $row['first'];
        $kg     = static fn (float $n): string => number_format($n, 2) . ' kg';

        return fwRecordView($area, $row, 'Stok & Agihan') + [
            'type'     => $typeName,
            'badge'    => $badge,
            'details'  => array_diff_key(fwStockShown($row), ['Jenis Pergerakan' => true]),   // shown as a badge
            'noReceipt' => $row['type'] === 'SALE' && $row['receipt_no'] === '',
            'centre'   => FwPremiseSampleData::CENTRES[$row['centre']],
            'balance'  => $kg($stock['balance']),
            'stock'    => [
                'Kompos masuk' => $kg($stock['in']),
                'Keluar'       => $kg($stock['out']),
                'Pelarasan'    => $stock['adjusted'] == 0 ? '-' : ($stock['adjusted'] > 0 ? '+' : '−') . $kg(abs($stock['adjusted'])),
            ],
            'centreUrl' => routeUrl($area, ['centre' => $row['centre']]),
            'timeline' => fwRecordTimeline($row, [[
                ['success', 'bi-box-seam', 'Direkod'],
                $first['created_at'] ?: (string) $first['date'],
                $first['created_by_name'] !== '' ? (string) $first['created_by_name'] : 'Petugas pusat',
            ]]),
        ];
    }
}
