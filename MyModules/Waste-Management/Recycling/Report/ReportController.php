<?php
declare(strict_types=1);

/**
 * ReportController: logik "Laporan & Prestasi" (Report.php) dan fail Excel.
 *
 * Penapis: Dari / Hingga (tarikh), pusat, bahan; Pegawai JKAKS juga zon, kategori, pengusaha dan "Disahkan sahaja".
 * Pengurusan Atasan: ringkasan, bahan dan Graf Bulanan sahaja (data disahkan).
 * Pengusaha: data syarikatnya sahaja.
 * Excel: helaian Ringkasan, Bulanan, Jenis bahan; Pegawai JKAKS dan pengusaha juga Pengusaha / Pusat & zon.
 */

require_once dirname(__DIR__) . '/KsReport.php';

if (!function_exists('handleKsReport')) {
    /** @return array<string,mixed> */
    function handleKsReport(): array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            ksHandleTry(routeUrl('waste-recycling-report'));
        }
        $actor = ksRequire();
        $f = KsReport::filters($_GET);
        $L = KsReport::data($f);

        // Data carta bahan (tan diterima)
        $bahan = array_values(array_filter($L['ikut_bahan'], static fn (array $b): bool => $b['terima'] > 0 || $b['dijual'] > 0));
        $bahanChart = [
            'labels' => array_column($bahan, 'nama'),
            'series' => [
                ['name' => 'Diterima', 'colour' => '#16a34a', 'data' => array_map(static fn (array $b): float => round($b['terima'] / 1000, 2), $bahan)],
                ['name' => 'Dijual', 'colour' => '#2563eb', 'data' => array_map(static fn (array $b): float => round($b['dijual'] / 1000, 2), $bahan)],
            ],
            'unit' => 'tan',
        ];

        return [
            'actor'       => $actor,
            'f'           => $f,
            'L'           => $L,
            'summaryOnly' => $actor['key'] === 'PENGURUSAN',
            'chart'       => KsReport::monthlyChart($L),
            'bahanChart'  => $bahanChart,
            'excelUrl'    => routeUrl('waste-recycling-report-excel', ksReportQuery($f)),
            'pusat'       => KsData::pusatOptions(),
            'bahan'       => KsData::bahanOptions(false),
            'pengusaha'   => KsData::pengusahaOptions(false),
            'zon'         => KsData::zon(),
            'flash'       => pullFlash(),
        ];
    }
}

if (!function_exists('ksReportQuery')) {
    /** Penapis sebagai parameter URL (untuk Excel dan pautan kategori) */
    function ksReportQuery(array $f, array $override = []): array
    {
        return array_filter(array_merge([
            'dari' => $f['dari'], 'hingga' => $f['hingga'], 'pusat_id' => $f['pusat_id'], 'bahan_id' => $f['bahan_id'], 'zon' => $f['zon'],
            'kategori' => $f['kategori'], 'pengusaha_id' => ksOwnOnly() ? null : $f['pengusaha_id'], 'sah' => $f['sah'] ? 1 : null,
        ], $override), static fn ($v): bool => $v !== null && $v !== '');
    }
}

if (!function_exists('ksReportExcel')) {
    /** GET: muat turun laporan sebagai .xlsx berformat */
    function ksReportExcel(): never
    {
        require_once dirname(__DIR__) . '/KsXlsx.php';
        $actor = ksRequire();
        $f   = KsReport::filters($_GET);
        $L   = KsReport::data($f);
        $J   = $L['jumlah'];
        $kks = $L['kks'];
        $brief = $actor['key'] === 'PENGURUSAN';
        $tan = static fn (float|int $kg): float => round((float) $kg / 1000, 3);
        $kats = array_keys($L['ikut_kategori']);
        $short = static fn (string $k): string => KS_KATEGORI[$k] ?? $k;
        $desc = KsReport::describe($f);
        $who = userDisplayName();

        $x = new KsXlsx();
        $x->pencipta = $who . ' (ISISA MBSA)';
        $head = static function (KsXlsxSheet $h, string $title, int $cols) use ($desc, $who): void {
            $h->baris([['Laporan Pengurusan Kitar Semula, MBSA', 'tajuk']], 24);
            $h->gabung($cols);
            $h->baris([[$title . ' | ' . $desc, 'subtajuk']]);
            $h->gabung($cols);
            $h->baris([['Dijana pada ' . date('d/m/Y H:i') . ' oleh ' . $who, 'subtajuk']]);
            $h->gabung($cols);
            $h->baris();
        };

        // 1. Ringkasan
        $h = $x->helaian('Ringkasan', [32, 18, 14, 14]);
        $head($h, 'Ringkasan', 4);
        $h->baris([['Jumlah berat mengikut kategori kutipan', 'seksyen']], 20);
        $h->gabung(4);
        $h->baris([['Kategori', 'kepala'], ['Berat (tan)', 'kepala'], ['Rekod', 'kepala'], ['Bahagian', 'kepala']], 20);
        foreach ($L['ikut_kategori'] as $k => $d) {
            $h->baris([$k, [$tan($d['terima']), 'nombor3'], [$d['n_rekod'], 'integer'], [$J['terima'] > 0 ? $d['terima'] / $J['terima'] * 100 : 0, 'peratus']]);
        }
        $h->baris([['Jumlah', 'jumlah_teks'], [$tan($J['terima']), 'jumlah3'], [$J['n_rekod'], 'jumlah_integer'], [$J['terima'] > 0 ? 100 : 0, 'jumlah_peratus']]);
        $h->baris();
        $h->baris([['Hasil', 'seksyen']], 20);
        $h->gabung(4);
        $h->baris([['Hasil jualan (RM)', 'label'], [$J['nilai'], 'kpi_rm']], 22);
        $h->baris([['Berat dijual (tan)', 'label'], [$tan($J['dijual']), 'kpi']], 22);
        $h->baris([['Bil jualan', 'label'], [$J['n_jualan'], 'kpi_integer']], 22);
        $h->baris([['Pengurangan karbon (tCO2e, anggaran)', 'label'], [round($J['co2'], 3), 'kpi']], 22);
        $h->baris([['Kadar Kitar Semula, KKS', 'label'], $kks['peratus'] !== null ? [$kks['peratus'], 'kpi_peratus'] : [$kks['sebab'] ?? '-', 'label']], 22);
        if (!$brief) {
            $h->baris();
            $h->baris([['Operasi', 'seksyen']], 20);
            $h->gabung(4);
            $h->baris([['Baki di pusat (tan)', 'label'], [$tan(max(0, $J['terima'] - $J['dijual'])), 'kpi']], 22);
            $h->baris([['Rekod dihantar lewat', 'label'], [$J['n_lewat'], 'kpi_integer']], 22);
        }
        $h->baris();
        $h->baris([['Nota: KKS = berat dikitar semula / (berat dikitar semula + sisa pepejal ke tapak pelupusan) x 100, bagi bulan yang ada data sisa. Angka karbon ialah anggaran sehingga metodologi rasmi diterima pakai.', 'nota']], 30);
        $h->gabung(4);
        if ($L['jualan_tak_ditapis']) {
            $h->baris([['Nota: Jualan direkod mengikut pusat dan bahan, jadi tidak ditapis mengikut kategori kutipan.', 'nota']]);
            $h->gabung(4);
        }

        // 2. Bulanan mengikut kategori
        $cols = count($kats) + 6;
        $h = $x->helaian('Bulanan', array_merge([14], array_fill(0, count($kats), 13), [13, 13, 15, 13, 9]));
        $head($h, 'Jumlah berat bulanan mengikut kategori (tan)', $cols);
        $h->baris(array_merge([['Bulan', 'kepala']], array_map(static fn (string $k): array => [$short($k), 'kepala'], $kats),
            [['Jumlah', 'kepala'], ['Dijual', 'kepala'], ['Nilai jualan (RM)', 'kepala'], ['CO2e (tan)', 'kepala'], ['KKS', 'kepala']]), 30);
        $h->bekuSini();
        foreach ($L['ikut_bulan_kategori'] as $ym => $perKat) {
            $b = $L['ikut_bulan'][$ym];
            $h->baris(array_merge([ksMonth($ym)], array_map(static fn ($kg): array => [$tan($kg), 'nombor3'], array_values($perKat)),
                [[$tan($b['terima']), 'nombor3'], [$tan($b['dijual']), 'nombor3'], [round($b['nilai'], 2), 'rm'], [round($b['co2'], 3), 'nombor3'],
                    isset($kks['ikut_bulan'][$ym]) ? [$kks['ikut_bulan'][$ym], 'peratus'] : ['-', 'teks']]));
        }
        $h->baris(array_merge([['Jumlah', 'jumlah_teks']], array_map(static fn (array $d): array => [$tan($d['terima']), 'jumlah3'], array_values($L['ikut_kategori'])),
            [[$tan($J['terima']), 'jumlah3'], [$tan($J['dijual']), 'jumlah3'], [round($J['nilai'], 2), 'jumlah_rm'], [round($J['co2'], 3), 'jumlah3'],
                $kks['peratus'] !== null ? [$kks['peratus'], 'jumlah_peratus'] : ['-', 'jumlah_teks']]));

        // 3. Jenis bahan
        $h = $x->helaian('Jenis bahan', [24, 15, 15, 17, 14]);
        $head($h, 'Prestasi mengikut jenis bahan', 5);
        $h->baris([['Bahan', 'kepala'], ['Diterima (kg)', 'kepala'], ['Dijual (kg)', 'kepala'], ['Nilai jualan (RM)', 'kepala'], ['CO2e (tan)', 'kepala']], 20);
        $h->bekuSini();
        foreach ($L['ikut_bahan'] as $d) {
            if ($d['terima'] || $d['dijual']) {
                $h->baris([$d['nama'], round($d['terima'], 2), round($d['dijual'], 2), [round($d['nilai'], 2), 'rm'], [round($d['co2'], 3), 'nombor3']]);
            }
        }
        $h->baris([['Jumlah', 'jumlah_teks'], [round($J['terima'], 2), 'jumlah'], [round($J['dijual'], 2), 'jumlah'], [round($J['nilai'], 2), 'jumlah_rm'], [round($J['co2'], 3), 'jumlah3']]);

        if (!$brief) {
            // 4. Pengusaha
            $h = $x->helaian('Pengusaha', [38, 10, 14, 16]);
            $head($h, 'Mengikut pengusaha', 4);
            $h->baris([['Pengusaha', 'kepala'], ['Rekod', 'kepala'], ['Dihantar lewat', 'kepala'], ['Diterima (kg)', 'kepala']], 20);
            $h->bekuSini();
            foreach ($L['ikut_pengusaha'] as $d) {
                $h->baris([$d['nama'], [$d['n_rekod'], 'integer'], [$d['n_lewat'], 'integer'], round($d['terima'], 2)]);
            }
            $h->baris([['Jumlah', 'jumlah_teks'], [$J['n_rekod'], 'jumlah_integer'], [$J['n_lewat'], 'jumlah_integer'], [round($J['terima'], 2), 'jumlah']]);

            // 5. Pusat & zon
            $h = $x->helaian('Pusat & zon', [40, 15, 15, 17]);
            $head($h, 'Mengikut pusat kitar semula dan zon asal bahan', 4);
            $h->baris([['Mengikut pusat kitar semula', 'seksyen']], 20);
            $h->gabung(4);
            $h->baris([['Pusat', 'kepala'], ['Diterima (kg)', 'kepala'], ['Dijual (kg)', 'kepala'], ['Nilai jualan (RM)', 'kepala']], 20);
            foreach ($L['ikut_pusat'] as $pid => $d) {
                $h->baris([$L['nama_pusat'][$pid], round($d['terima'], 2), round($d['dijual'], 2), [round($d['nilai'], 2), 'rm']]);
            }
            $h->baris();
            $h->baris([['Mengikut zon asal bahan', 'seksyen']], 20);
            $h->gabung(4);
            $h->baris([['Zon', 'kepala'], ['Diterima (kg)', 'kepala']], 20);
            foreach ($L['ikut_zon_asal'] as $z => $kg) {
                $h->baris([$z, round($kg, 2)]);
            }
        }

        audit('EXPORTED', 'ks_laporan', 0, null, ['format' => 'xlsx', 'penapis' => $desc]);
        $x->hantar('laporan_kitar_semula_' . str_replace('-', '', $f['dari']) . '_' . str_replace('-', '', $f['hingga']) . '.xlsx');
        exit;
    }
}
