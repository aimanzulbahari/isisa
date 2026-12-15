<?php
declare(strict_types=1);

/**
 * KsReport: pengiraan Laporan & Prestasi, Ringkasan, Excel dan Analisis modul Kitar Semula.
 *
 * Nota pengiraan:
 *  - Penerimaan dikira mengikut tarikh mula tempoh data (lajur tarikh).
 *  - Jualan direkod mengikut pusat + bahan (satu bil), jadi tidak dipecahkan mengikut kategori kutipan.
 *  - Anggaran CO2 = berat diterima (kg) x faktor bahan (kg CO2e/kg) / 1000 = tan CO2e.
 *  - KKS (Kadar Kitar Semula) = kitar semula / (kitar semula + sisa ke tapak pelupusan) x 100,
 *    bagi bulan yang ada data sisa (Sisa Bulanan). Hanya untuk keseluruhan MBSA.
 *  - "Lewat" = dihantar selepas hari terakhir bulan berikutnya selepas tempoh tamat.
 */

require_once __DIR__ . '/KsData.php';

final class KsReport
{
    /** Penapis laporan daripada $_GET dengan nilai lalai (tahun ini) */
    public static function filters(array $src): array
    {
        $from = ksValidDate($src['dari'] ?? '') ? (string) $src['dari'] : date('Y') . '-01-01';
        $to   = ksValidDate($src['hingga'] ?? '') ? (string) $src['hingga'] : date('Y-m-d');
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $a = ksActor();

        return [
            'dari'         => $from,
            'hingga'       => $to,
            'pusat_id'     => toInt($src['pusat_id'] ?? 0) ?: null,
            'bahan_id'     => toInt($src['bahan_id'] ?? 0) ?: null,
            'zon'          => in_array($src['zon'] ?? '', KsData::zon(), true) ? (string) $src['zon'] : null,
            'kategori'     => isset(KS_KATEGORI[$src['kategori'] ?? '']) ? (string) $src['kategori'] : null,
            // Pengusaha: data syarikat sendiri sahaja
            'pengusaha_id' => $a['key'] === 'PENGUSAHA' ? $a['pengusaha_id'] : (toInt($src['pengusaha_id'] ?? 0) ?: null),
            // Lalai: data disahkan sahaja. Pengurusan Atasan sentiasa melihat data disahkan sahaja.
            'sah'          => $a['key'] === 'PENGURUSAN' || !isset($src['dari']) || !empty($src['sah']),
        ];
    }

    public static function data(array $f): array
    {
        $db = db();
        $status = $f['sah'] ? "= 'Disahkan'" : "<> 'Draf'";

        // A. Penerimaan (satu baris bagi setiap rekod + bahan)
        $w = ['t.tarikh BETWEEN :dari AND :hingga', "t.status {$status}"];
        $p = ['dari' => $f['dari'], 'hingga' => $f['hingga']];
        if ($f['pusat_id'])     { $w[] = 't.pusat_id = :pusat';         $p['pusat'] = $f['pusat_id']; }
        if ($f['bahan_id'])     { $w[] = 'i.bahan_id = :bahan';         $p['bahan'] = $f['bahan_id']; }
        if ($f['zon'])          { $w[] = 'sp.zon_pentadbiran = :zon';   $p['zon'] = $f['zon']; }
        if ($f['kategori'])     { $w[] = 't.kategori_kutipan = :kat';   $p['kat'] = $f['kategori']; }
        if ($f['pengusaha_id']) { $w[] = 't.pengusaha_id = :pengusaha'; $p['pengusaha'] = $f['pengusaha_id']; }
        $st = $db->prepare("SELECT t.penerimaan_id, t.pusat_id, t.pengusaha_id, t.tempoh_tamat, t.tarikh, t.tarikh_dihantar,
                COALESCE(t.kategori_kutipan, 'Tiada kategori') kategori, i.bahan_id,
                COALESCE(s.zon_pentadbiran, 'Tiada zon') zon_asal, DATE_FORMAT(t.tarikh, '%Y-%m') ym,
                SUM(i.berat_diterima_kg) terima
            FROM ks_penerimaan t
            JOIN ks_penerimaan_item i ON i.penerimaan_id = t.penerimaan_id
            JOIN ks_pusat pu ON pu.pusat_id = t.pusat_id
            LEFT JOIN ks_seksyen sp ON sp.seksyen_id = pu.seksyen_id
            LEFT JOIN ks_seksyen s ON s.seksyen_id = t.seksyen_id
            WHERE " . implode(' AND ', $w) . '
            GROUP BY t.penerimaan_id, i.bahan_id');
        $st->execute($p);
        $rowsA = $st->fetchAll();

        // B. Jualan
        $w = ['o.tarikh BETWEEN :dari AND :hingga', "o.status {$status}"];
        $p = ['dari' => $f['dari'], 'hingga' => $f['hingga']];
        if ($f['pusat_id'])     { $w[] = 'o.pusat_id = :pusat';         $p['pusat'] = $f['pusat_id']; }
        if ($f['bahan_id'])     { $w[] = 'o.bahan_id = :bahan';         $p['bahan'] = $f['bahan_id']; }
        if ($f['zon'])          { $w[] = 'sp.zon_pentadbiran = :zon';   $p['zon'] = $f['zon']; }
        if ($f['pengusaha_id']) { $w[] = 'o.pengusaha_id = :pengusaha'; $p['pengusaha'] = $f['pengusaha_id']; }
        $st = $db->prepare("SELECT o.pusat_id, o.bahan_id, DATE_FORMAT(o.tarikh, '%Y-%m') ym,
                SUM(o.berat_kg) kg, SUM(COALESCE(o.jumlah_rm, 0)) nilai, COUNT(*) n
            FROM ks_output o JOIN ks_pusat pu ON pu.pusat_id = o.pusat_id
            LEFT JOIN ks_seksyen sp ON sp.seksyen_id = pu.seksyen_id
            WHERE " . implode(' AND ', $w) . ' GROUP BY o.pusat_id, o.bahan_id, ym');
        $st->execute($p);
        $rowsB = $st->fetchAll();

        $bahan     = KsData::bahan(false);
        $pusat     = KsData::pusat();
        $pengusaha = KsData::pengusaha(false);

        $empty = ['terima' => 0.0, 'dijual' => 0.0, 'nilai' => 0.0, 'co2' => 0.0];
        $total = $empty + ['n_rekod' => 0, 'n_lewat' => 0, 'n_jualan' => 0];

        $byMonth = [];
        for ($d = new DateTime(substr($f['dari'], 0, 7) . '-01'); $d->format('Y-m') <= substr($f['hingga'], 0, 7); $d->modify('+1 month')) {
            $byMonth[$d->format('Y-m')] = $empty;
        }
        $byBahan = [];
        foreach ($bahan as $id => $b) {
            if (!$f['bahan_id'] || $f['bahan_id'] === $id) {
                $byBahan[$id] = $empty + ['nama' => $b['nama_bahan']];
            }
        }
        $byKategori = [];
        foreach (array_keys(KS_KATEGORI) as $k) {
            if (!$f['kategori'] || $f['kategori'] === $k) {
                $byKategori[$k] = ['terima' => 0.0, 'n_rekod' => 0];
            }
        }
        $byMonthKategori = [];
        foreach (array_keys($byMonth) as $ym) {
            $byMonthKategori[$ym] = array_fill_keys(array_keys($byKategori), 0.0);
        }
        $byPengusaha = [];
        $byPusat = [];
        $byZon = [];
        $seen = [];

        foreach ($rowsA as $r) {
            $kg  = (float) $r['terima'];
            $co2 = $kg * (float) ($bahan[$r['bahan_id']]['faktor_co2'] ?? 0) / 1000;
            $total['terima'] += $kg;
            $total['co2']    += $co2;
            if (isset($byMonth[$r['ym']])) {
                $byMonth[$r['ym']]['terima'] += $kg;
                $byMonth[$r['ym']]['co2']    += $co2;
                $byMonthKategori[$r['ym']][$r['kategori']] = ($byMonthKategori[$r['ym']][$r['kategori']] ?? 0) + $kg;
            }
            if (isset($byBahan[$r['bahan_id']])) {
                $byBahan[$r['bahan_id']]['terima'] += $kg;
                $byBahan[$r['bahan_id']]['co2']    += $co2;
            }
            $byKategori[$r['kategori']] ??= ['terima' => 0.0, 'n_rekod' => 0];
            $byKategori[$r['kategori']]['terima'] += $kg;
            $byPusat[$r['pusat_id']] ??= $empty;
            $byPusat[$r['pusat_id']]['terima'] += $kg;
            $byZon[$r['zon_asal']] = ($byZon[$r['zon_asal']] ?? 0) + $kg;
            $gid = (int) $r['pengusaha_id'];
            $byPengusaha[$gid] ??= ['nama' => $pengusaha[$gid]['nama_pengusaha'] ?? ('Pengusaha #' . $gid), 'terima' => 0.0, 'n_rekod' => 0, 'n_lewat' => 0];
            $byPengusaha[$gid]['terima'] += $kg;

            // Kiraan rekod: sekali bagi setiap rekod, bukan setiap bahan
            if (!isset($seen[$r['penerimaan_id']])) {
                $seen[$r['penerimaan_id']] = true;
                $late = ksLate($r);
                $total['n_rekod']++;
                $total['n_lewat'] += $late ? 1 : 0;
                $byKategori[$r['kategori']]['n_rekod']++;
                $byPengusaha[$gid]['n_rekod']++;
                $byPengusaha[$gid]['n_lewat'] += $late ? 1 : 0;
            }
        }

        foreach ($rowsB as $r) {
            $kg = (float) $r['kg'];
            $rm = (float) $r['nilai'];
            $total['dijual'] += $kg;
            $total['nilai']  += $rm;
            $total['n_jualan'] += (int) $r['n'];
            if (isset($byMonth[$r['ym']])) {
                $byMonth[$r['ym']]['dijual'] += $kg;
                $byMonth[$r['ym']]['nilai']  += $rm;
            }
            if (isset($byBahan[$r['bahan_id']])) {
                $byBahan[$r['bahan_id']]['dijual'] += $kg;
                $byBahan[$r['bahan_id']]['nilai']  += $rm;
            }
            $byPusat[$r['pusat_id']] ??= $empty;
            $byPusat[$r['pusat_id']]['dijual'] += $kg;
            $byPusat[$r['pusat_id']]['nilai']  += $rm;
        }

        // Kadar Kitar Semula (KKS %)
        $kks = ['peratus' => null, 'bulan_ada' => 0, 'bulan_jumlah' => count($byMonth), 'sebab' => null, 'ikut_bulan' => []];
        if ($f['pusat_id'] || $f['bahan_id'] || $f['zon'] || $f['kategori'] || $f['pengusaha_id']) {
            $kks['sebab'] = 'KKS hanya dikira untuk keseluruhan MBSA (tanpa penapis pusat, bahan, zon, kategori atau pengusaha).';
        } else {
            $st = $db->prepare('SELECT bulan, sisa_tan FROM ks_sisa_bulanan WHERE bulan BETWEEN :a AND :b');
            $st->execute(['a' => substr($f['dari'], 0, 7), 'b' => substr($f['hingga'], 0, 7)]);
            $recycled = 0.0;
            $waste = 0.0;
            foreach ($st as $r) {
                if (!isset($byMonth[$r['bulan']])) {
                    continue;
                }
                $kgR = $byMonth[$r['bulan']]['terima'];
                $kgW = (float) $r['sisa_tan'] * 1000;
                $kks['ikut_bulan'][$r['bulan']] = ($kgR + $kgW) > 0 ? $kgR / ($kgR + $kgW) * 100 : null;
                $recycled += $kgR;
                $waste += $kgW;
                $kks['bulan_ada']++;
            }
            if ($kks['bulan_ada'] && ($recycled + $waste) > 0) {
                $kks['peratus'] = $recycled / ($recycled + $waste) * 100;
            } elseif (!$kks['bulan_ada']) {
                $kks['sebab'] = 'Jumlah sisa pepejal bulanan belum diisi bagi tempoh ini.';
            }
        }

        uasort($byPengusaha, static fn (array $a, array $b): int => $b['terima'] <=> $a['terima']);
        ksort($byZon);
        $pusatNames = [];
        foreach (array_keys($byPusat) as $id) {
            $pusatNames[$id] = $pusat[$id]['nama_pusat'] ?? ('Pusat #' . $id);
        }

        return [
            'penapis'             => $f,
            'jumlah'              => $total,
            'ikut_bulan'          => $byMonth,
            'ikut_bahan'          => $byBahan,
            'ikut_kategori'       => $byKategori,
            'ikut_bulan_kategori' => $byMonthKategori,
            'kks'                 => $kks,
            'ikut_pengusaha'      => $byPengusaha,
            'ikut_pusat'          => $byPusat,
            'nama_pusat'          => $pusatNames,
            'ikut_zon_asal'       => $byZon,
            // Jualan tidak boleh ditapis mengikut kategori kutipan
            'jualan_tak_ditapis'  => (bool) $f['kategori'],
        ];
    }

    /** Penerangan ringkas penapis untuk tajuk laporan dan Excel */
    public static function describe(array $f): string
    {
        $s = [ksDate($f['dari']) . ' hingga ' . ksDate($f['hingga'])];
        if ($f['pusat_id']) {
            $s[] = 'Pusat: ' . (KsData::pusat()[$f['pusat_id']]['nama_pusat'] ?? '—');
        }
        if ($f['bahan_id']) {
            $s[] = 'Bahan: ' . (KsData::bahan(false)[$f['bahan_id']]['nama_bahan'] ?? '—');
        }
        if ($f['zon']) {
            $s[] = 'Zon pusat: ' . $f['zon'];
        }
        if ($f['kategori']) {
            $s[] = 'Kategori: ' . $f['kategori'];
        }
        if ($f['pengusaha_id']) {
            $s[] = 'Pengusaha: ' . (KsData::pengusaha(false)[$f['pengusaha_id']]['nama_pengusaha'] ?? '—');
        }
        $s[] = $f['sah'] ? 'Data disahkan sahaja' : 'Semua data dihantar (termasuk belum disahkan)';

        return implode(' | ', $s);
    }

    /** Data carta Graf Bulanan: diterima dan dijual (tan) sebulan */
    public static function monthlyChart(array $L): array
    {
        return [
            'labels' => array_map(static fn (string $ym): string => ksMonth($ym), array_keys($L['ikut_bulan'])),
            'series' => [
                ['name' => 'Diterima', 'colour' => '#16a34a', 'data' => array_map(static fn (array $m): float => round($m['terima'] / 1000, 2), array_values($L['ikut_bulan']))],
                ['name' => 'Dijual', 'colour' => '#2563eb', 'data' => array_map(static fn (array $m): float => round($m['dijual'] / 1000, 2), array_values($L['ikut_bulan']))],
            ],
            'unit' => 'tan',
        ];
    }

    /* ======================= Analisis ======================= */

    private static function median(array $a): float
    {
        if ($a === []) {
            return 0.0;
        }
        sort($a);
        $n = count($a);

        return $n % 2 ? (float) $a[intdiv($n, 2)] : ($a[$n / 2 - 1] + $a[$n / 2]) / 2;
    }

    /**
     * Semakan automatik (statistik median/MAD dan peraturan data). Tidak perlu internet.
     *
     * @return list<array{level:string,category:string,text:string,url:?string}>
     */
    public static function findings(): array
    {
        $db  = db();
        $out = [];
        $add = static function (string $level, string $category, string $text, ?string $url = null) use (&$out): void {
            $out[] = ['level' => $level, 'category' => $category, 'text' => $text, 'url' => $url];
        };
        $view = static fn (int $id): string => routeUrl('waste-recycling-receipt-view', ['id' => $id]);
        $receipts = static fn (array $q): string => routeUrl('waste-recycling-receipt', $q);

        // 1. Rekod berganda: no. tiket timbang sama
        $q = $db->query("SELECT no_tiket_timbang, GROUP_CONCAT(no_rujukan ORDER BY penerimaan_id SEPARATOR ', ') ruj, MIN(penerimaan_id) id, COUNT(*) n
            FROM ks_penerimaan WHERE no_tiket_timbang IS NOT NULL AND no_tiket_timbang <> ''
            GROUP BY no_tiket_timbang HAVING n > 1");
        foreach ($q as $r) {
            $add('Tinggi', 'Rekod berganda', "No. tiket timbang {$r['no_tiket_timbang']} digunakan dalam {$r['n']} rekod ({$r['ruj']}). Kemungkinan data dimasukkan dua kali.", $view((int) $r['id']));
        }

        // 2. Berat luar biasa bagi setiap bahan dan kategori: > median + 6 x MAD dan > 3 x median
        $q = $db->query("SELECT i.bahan_id, b.nama_bahan, i.berat_diterima_kg kg, t.penerimaan_id, t.no_rujukan,
                COALESCE(t.kategori_kutipan, '-') kategori, g.nama_pengusaha
            FROM ks_penerimaan_item i JOIN ks_penerimaan t ON t.penerimaan_id = i.penerimaan_id
            JOIN ks_jenis_bahan b ON b.bahan_id = i.bahan_id JOIN ks_pengusaha g ON g.pengusaha_id = t.pengusaha_id
            WHERE t.tarikh >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)");
        $groups = [];
        foreach ($q as $r) {
            $groups[$r['bahan_id'] . '|' . $r['kategori']][] = $r;
        }
        $odd = [];
        foreach ($groups as $rows) {
            if (count($rows) < 8) {
                continue;
            }
            $vals = array_map(static fn (array $r): float => (float) $r['kg'], $rows);
            $med  = self::median($vals);
            $mad  = self::median(array_map(static fn (float $v): float => abs($v - $med), $vals)) * 1.4826;
            $max  = max($med + 6 * $mad, $med * 3);
            foreach ($rows as $r) {
                if ((float) $r['kg'] > $max) {
                    $odd[$r['penerimaan_id']]['ruj']    = $r['no_rujukan'];
                    $odd[$r['penerimaan_id']]['nama']   = $r['nama_pengusaha'];
                    $odd[$r['penerimaan_id']]['item'][] = $r['nama_bahan'] . ' ' . ksKg($r['kg']) . ' kg (median ' . ksKg($med) . ' kg)';
                }
            }
        }
        foreach ($odd as $id => $x) {
            $add('Tinggi', 'Jumlah luar biasa', "Rekod {$x['ruj']} ({$x['nama']}): " . implode('; ', $x['item']) . '. Jauh melebihi kebiasaan; sahkan berat dengan resit atau tiket timbang.', $view((int) $id));
        }

        // 3. Data bulanan pengusaha belum dihantar
        $pengusaha = KsData::pengusaha();
        $check = $db->prepare("SELECT COUNT(*) FROM ks_penerimaan WHERE pengusaha_id = :g AND status <> 'Draf'
            AND tarikh <= :tamat AND COALESCE(tempoh_tamat, tarikh) >= :mula");
        $today = date('Y-m-d');
        for ($b = 1; $b <= 3; $b++) {
            $start = date('Y-m-01', strtotime("first day of -{$b} month"));
            $end   = date('Y-m-t', strtotime($start));
            $due   = ksDue($end);
            $left  = (int) floor((strtotime($due) - strtotime($today)) / 86400);
            if ($left > KS_HARI_PERINGATAN) {
                continue;
            }
            $missing = [];
            foreach ($pengusaha as $gid => $g) {
                $check->execute(['g' => $gid, 'tamat' => $end, 'mula' => $start]);
                if (!(int) $check->fetchColumn()) {
                    $missing[] = $g['nama_pengusaha'];
                }
            }
            if ($missing === []) {
                continue;
            }
            $month = ksMonth(substr($start, 0, 7), true);
            if ($left < 0) {
                $add('Tinggi', 'Data belum dihantar (lewat)', count($missing) . " pengusaha belum menghantar data {$month} walaupun tarikh akhir " . ksDate($due) . ' telah lepas: ' . implode(', ', $missing) . '.', $receipts(['dari' => $start, 'hingga' => $end]));
            } else {
                $add('Sederhana', 'Peringatan hantar data', count($missing) . " pengusaha belum menghantar data {$month}. Tarikh akhir " . ksDate($due) . " ({$left} hari lagi): " . implode(', ', $missing) . '.', $receipts(['dari' => $start, 'hingga' => $end]));
            }
        }

        // 4. Pengusaha yang kerap menghantar lewat (6 bulan, >= 2 kali)
        $q = $db->query('SELECT t.pengusaha_id, g.nama_pengusaha, t.tarikh, t.tempoh_tamat, t.tarikh_dihantar
            FROM ks_penerimaan t JOIN ks_pengusaha g ON g.pengusaha_id = t.pengusaha_id
            WHERE t.tarikh >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) AND t.tarikh_dihantar IS NOT NULL');
        $late = [];
        foreach ($q as $r) {
            if (ksLate($r)) {
                $late[$r['pengusaha_id']]['nama'] = $r['nama_pengusaha'];
                $late[$r['pengusaha_id']]['n'] = ($late[$r['pengusaha_id']]['n'] ?? 0) + 1;
            }
        }
        foreach ($late as $gid => $x) {
            if ($x['n'] >= 2) {
                $add('Sederhana', 'Kerap hantar lewat', "{$x['nama']} menghantar data lewat {$x['n']} kali dalam 6 bulan terakhir. Pertimbangkan dalam penilaian prestasi.", $receipts(['pengusaha_id' => $gid, 'lewat' => 1]));
            }
        }

        // 5. Jualan melebihi berat diterima; 6. kapasiti pusat
        $pusat = KsData::pusat();
        $bahan = KsData::bahan(false);
        foreach (KsData::stock() as $pid => $perBahan) {
            $held = 0.0;
            foreach ($perBahan as $bid => $kg) {
                if ($kg < -1) {
                    $add('Sederhana', 'Ketidakseimbangan stok', ($pusat[$pid]['nama_pusat'] ?? "Pusat {$pid}") . ' / ' . ($bahan[$bid]['nama_bahan'] ?? "Bahan {$bid}") . ': berat dijual melebihi berat diterima sebanyak ' . ksKg(-$kg) . ' kg. Semak penerimaan yang belum dimasukkan.', routeUrl('waste-recycling-output', ['pusat_id' => $pid, 'bahan_id' => $bid]));
                }
                $held += max(0.0, $kg);
            }
            $cap = (float) ($pusat[$pid]['kapasiti_tan'] ?? 0);
            if ($cap > 0 && $held / 1000 >= 0.8 * $cap) {
                $add($held / 1000 >= $cap ? 'Tinggi' : 'Sederhana', 'Kapasiti pusat', $pusat[$pid]['nama_pusat'] . ': anggaran stok semasa ' . ksTan($held, 1) . ' tan (' . number_format($held / 10 / $cap, 0) . '% daripada kapasiti ' . number_format($cap, 0) . ' tan). Rancang jualan segera.', routeUrl('waste-recycling-report', ['pusat_id' => $pid]));
            }
        }

        // 7. Rekod tertunggak (belum disahkan melebihi KS_HARI_TERTUNGGAK hari)
        foreach (['ks_penerimaan' => ['Penerimaan', 'waste-recycling-receipt'], 'ks_output' => ['Jualan', 'waste-recycling-output']] as $table => [$label, $route]) {
            $st = $db->prepare("SELECT status, COUNT(*) n, MIN(tarikh) tertua FROM {$table}
                WHERE status <> 'Disahkan' AND dicipta_pada < DATE_SUB(NOW(), INTERVAL :d DAY) GROUP BY status");
            $st->execute(['d' => KS_HARI_TERTUNGGAK]);
            foreach ($st as $r) {
                $add($r['status'] === 'Dihantar' ? 'Sederhana' : 'Rendah', 'Rekod tertunggak', "{$r['n']} rekod {$label} berstatus {$r['status']} melebihi " . KS_HARI_TERTUNGGAK . ' hari (tertua: ' . ksDate($r['tertua']) . ').', routeUrl($route, ['status' => $r['status']]));
            }
        }

        // 7b. Kompaun tertunggak
        $r = $db->query("SELECT COUNT(*) n, COALESCE(SUM(amaun_rm), 0) rm, MIN(tarikh_akhir_bayar) tertua FROM ks_kompaun
            WHERE status = 'Belum dibayar' AND tarikh_akhir_bayar < CURDATE()")->fetch();
        if ($r && (int) $r['n'] > 0) {
            $add('Sederhana', 'Kompaun tertunggak', "{$r['n']} kompaun berjumlah " . ksRm($r['rm']) . ' belum dibayar selepas tarikh akhir (tertua: ' . ksDate($r['tertua']) . ').', routeUrl('waste-recycling-compound', ['status' => 'Tertunggak']));
        }

        // 8. Penurunan: bulan lengkap terakhir berbanding purata 3 bulan sebelumnya (data disahkan)
        $lastYm = date('Y-m', strtotime('first day of last month'));
        $q = $db->query("SELECT i.bahan_id, DATE_FORMAT(t.tarikh, '%Y-%m') ym, SUM(i.berat_diterima_kg) kg
            FROM ks_penerimaan t JOIN ks_penerimaan_item i ON i.penerimaan_id = t.penerimaan_id
            WHERE t.status = 'Disahkan' AND t.tarikh >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 4 MONTH)
              AND t.tarikh < DATE_FORMAT(CURDATE(), '%Y-%m-01')
            GROUP BY i.bahan_id, ym");
        $series = [];
        foreach ($q as $r) {
            $series[$r['bahan_id']][$r['ym']] = (float) $r['kg'];
        }
        foreach ($series as $bid => $s) {
            $now = $s[$lastYm] ?? 0.0;
            unset($s[$lastYm]);
            if (count($s) < 2) {
                continue;
            }
            $avg = array_sum($s) / 3;
            if ($avg > 200 && $now < 0.75 * $avg) {
                $add('Sederhana', 'Penurunan kitar semula', ($bahan[$bid]['nama_bahan'] ?? "Bahan {$bid}") . ': berat diterima ' . ksMonth($lastYm, true) . ' ' . ksKg($now, 0) . ' kg, turun ' . number_format((1 - $now / $avg) * 100, 0) . '% berbanding purata 3 bulan sebelumnya (' . ksKg($avg, 0) . ' kg).', routeUrl('waste-recycling-report', ['bahan_id' => $bid]));
            }
        }

        $order = ['Tinggi' => 0, 'Sederhana' => 1, 'Rendah' => 2];
        usort($out, static fn (array $a, array $b): int => $order[$a['level']] <=> $order[$b['level']]);

        return $out;
    }

    /** Rumusan automatik dalam ayat (teks biasa) */
    public static function summary(array $L, ?array $findings = null): string
    {
        $J = $L['jumlah'];
        if ($J['terima'] <= 0) {
            return 'Tiada data disahkan bagi tempoh ini.';
        }
        $bahan = $L['ikut_bahan'];
        uasort($bahan, static fn (array $a, array $b): int => $b['terima'] <=> $a['terima']);
        $top = array_slice($bahan, 0, 2);
        $kat = $L['ikut_kategori'];
        uasort($kat, static fn (array $a, array $b): int => $b['terima'] <=> $a['terima']);
        $topKat = (string) array_key_first($kat);
        $months = array_filter($L['ikut_bulan'], static fn (array $d): bool => $d['terima'] > 0);
        $trend = '';
        if (count($months) >= 2) {
            $k = array_keys($months);
            $a = $months[$k[count($k) - 2]]['terima'];
            $b = $months[end($k)]['terima'];
            if ($a > 0) {
                $trend = ' Berbanding bulan sebelumnya, berat diterima ' . ksMonth((string) end($k), true) . ' ' . ($b >= $a ? 'meningkat' : 'menurun') . ' sebanyak ' . number_format(abs($b - $a) / $a * 100, 1) . '%.';
            }
        }
        $text = 'Bagi tempoh ' . ksDate($L['penapis']['dari']) . ' hingga ' . ksDate($L['penapis']['hingga']) . ', sebanyak ' . ksTan($J['terima'])
            . ' tan bahan kitar semula diterima daripada ' . number_format($J['n_rekod']) . ' rekod pengusaha. Bahan utama ialah '
            . implode(' dan ', array_map(static fn (array $d): string => $d['nama'] . ' (' . ksTan($d['terima']) . ' tan)', $top))
            . '. Kategori kutipan terbesar ialah ' . $topKat . ' (' . ksPct($kat[$topKat]['terima'], $J['terima']) . '). '
            . 'Sebanyak ' . ksTan($J['dijual']) . ' tan telah dijual dengan nilai ' . ksRm($J['nilai']) . '. '
            . number_format($J['n_lewat']) . ' rekod (' . ksPct($J['n_lewat'], $J['n_rekod']) . ') dihantar lewat. '
            . 'Anggaran pengurangan karbon ialah ' . number_format($J['co2'], 1) . ' tCO₂e.' . $trend;
        if ($findings !== null) {
            $high = count(array_filter($findings, static fn (array $d): bool => $d['level'] === 'Tinggi'));
            $text .= ' Analisis mengesan ' . count($findings) . ' perkara' . ($high ? ", termasuk {$high} berkeutamaan tinggi" : '') . '.';
        }

        return $text;
    }
}
