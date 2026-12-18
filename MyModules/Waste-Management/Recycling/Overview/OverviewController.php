<?php
declare(strict_types=1);

/**
 * OverviewController: logik halaman "Ringkasan" Kitar Semula (Overview.php).
 *
 * Kad tugasan (rekod menunggu tindakan pengguna ini), angka tahun dipilih (data disahkan),
 * peta lokasi kitar semula Shah Alam, Graf Bulanan, berat mengikut bahan dan penerimaan terkini.
 * Pengurusan Atasan melihat ringkasan sahaja (tiada senarai rekod).
 */

require_once __DIR__ . '/OverviewModel.php';

/** Warna penanda kategori lokasi pada peta (ikut susunan kategori) */
const KS_MAP_COLOURS = ['#1E7A34', '#1B6FC2', '#B4531A', '#7A3FB0', '#0E8C8C', '#C2185B', '#5D6B12', '#8A5A00', '#2E4A9E', '#5B6470', '#A33A3A', '#00796B'];

if (!function_exists('handleKsOverview')) {
    /** @return array<string,mixed> */
    function handleKsOverview(): array
    {
        $self = routeUrl('waste-recycling-overview');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            ksHandleTry($self);
        }
        $actor = ksRequire();

        $years = KsOverviewModel::years();
        $year  = toInt($_GET['tahun'] ?? date('Y'));
        if (!in_array($year, $years, true)) {
            $year = (int) date('Y');
        }
        $f = KsReport::filters(['dari' => "{$year}-01-01", 'hingga' => min("{$year}-12-31", date('Y-m-d')), 'sah' => 1]);
        $L = KsReport::data($f);

        // Rekod yang menunggu tindakan peranan ini
        if ($actor['key'] === 'ADMIN') {
            [$waitStatus, $waitText] = ['Dihantar', ['rekod menunggu pengesahan anda', 'Semua rekod yang dihantar sudah disahkan']];
        } elseif ($actor['key'] === 'PENGUSAHA') {
            [$waitStatus, $waitText] = ['Perlu Pembetulan', ['rekod dikembalikan untuk pembetulan', 'Tiada rekod perlu dibetulkan']];
        } else {
            [$waitStatus, $waitText] = ['Dihantar', ['rekod sedang menunggu pengesahan JKAKS', 'Tiada rekod menunggu pengesahan']];
        }
        $waiting = $actor['key'] === 'PENGURUSAN' ? [] : KsOverviewModel::waiting($waitStatus);

        // Bahan mengikut berat diterima
        $bahan = array_values(array_filter($L['ikut_bahan'], static fn (array $b): bool => $b['terima'] > 0));
        usort($bahan, static fn (array $a, array $b): int => $b['terima'] <=> $a['terima']);

        // Peta
        $points = KsOverviewModel::locations();
        $categories = [];
        foreach ($points as $p) {
            $categories[$p['kategori']] = ($categories[$p['kategori']] ?? 0) + 1;
        }
        $colours = [];
        foreach (array_keys($categories) as $i => $k) {
            $colours[$k] = KS_MAP_COLOURS[$i % count(KS_MAP_COLOURS)];
        }

        return [
            'actor'      => $actor,
            'year'       => $year,
            'years'      => $years,
            'L'          => $L,
            'chart'      => KsReport::monthlyChart($L),
            'waitStatus' => $waitStatus,
            'waitText'   => $waitText,
            'waiting'    => $waiting,
            'bahan'      => $bahan,
            'latest'     => $actor['key'] === 'PENGURUSAN' ? [] : KsOverviewModel::latest(),
            'points'     => $points,
            'categories' => $categories,
            'colours'    => $colours,
            'flash'      => pullFlash(),
        ];
    }
}
