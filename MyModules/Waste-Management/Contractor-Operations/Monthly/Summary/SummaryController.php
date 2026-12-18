<?php

declare(strict_types=1);

/**
 * Ringkasan Laporan Bulanan JKAKS: status pengesahan dan angka utama setiap bahagian laporan.
 */
require_once dirname(__DIR__, 2) . '/Shared/OpkMonthlyViews.php';
require_once __DIR__ . '/SummaryModel.php';

/** Nota isu data September 2026 (dikesan semasa ekstrak PDF) */

function handleOpkMonthlySummary(): array
{
    $ym = opkSelectedMonth();
    $status = opkAllApprovalStatus($ym);
    $x = opkMonthlyFigures($ym);

    $figures = [
        'kontraktor'     => [number_format($x['nKtr']), 'kontraktor lantikan aktif', $x['nKtrNoTender'] ? number_format($x['nKtrNoTender']) . ' belum ada no. tender / sebut harga' : 'Semua lengkap', 'bi-people'],
        'prestasi'       => [number_format((float) $x['ntp']['n']), 'NTP dikeluarkan', 'Potongan bayaran RM' . number_format((float) $x['ntp']['rm'], 2), 'bi-clipboard-data'],
        'penguatkuasaan' => [number_format((float) $x['notis']['n']) . ' / ' . number_format((float) $x['notis']['k']), 'notis / kompaun', $x['nOps'] . ' operasi, ' . $x['nKosong'] . ' tindakan rumah / lot kosong', 'bi-shield-check'],
        'logistik'       => [number_format($x['logistik']), 'permohonan gotong-royong & keraian', number_format($x['tong']) . ' tong dihantar', 'bi-truck-flatbed'],
        'hasil'          => ['RM' . number_format((float) $x['hasil']['rm'], 2), 'hasil (kecuali B)', number_format((float) $x['hasil']['n']) . ' permohonan', 'bi-cash-coin'],
        'pelupusan'      => [number_format((float) $x['lupus']['t'], 2), 'tan (jumlah baris kontraktor)', $x['lupusLapor'] !== false && $x['lupusLapor'] !== null ? 'Ringkasan laporan: ' . number_format((float) $x['lupusLapor'], 2) . ' tan' : $x['lupus']['n'] . ' baris', 'bi-trash3'],
    ];


    return [
        'ym'       => $ym,
        'status'   => $status,
        'approved' => count(array_filter($status, fn ($s) => $s === 'Disahkan')),
        'figures'  => $figures,
    ];
}
