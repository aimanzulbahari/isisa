<?php

declare(strict_types=1);

/**
 * ANALISIS PINTAR - amaran & tindakan susulan automatik.
 * Semakan berasaskan peraturan & statistik. Rumusan AI adalah pilihan:
 * tetapkan OPK_AI_PROVIDER (gemini | anthropic), OPK_AI_API_KEY dan OPK_AI_MODEL dalam .env.
 * Hanya data agregat (tiada maklumat peribadi) dihantar kepada perkhidmatan AI.
 */
require_once dirname(__DIR__) . '/Shared/OpkHelpers.php';
require_once __DIR__ . '/AnalysisModel.php';

function handleOpkAnalysis(): array
{
    $f = opkKpiFilter($_GET + ['sah' => 1]);
    $K = opkKpiData($f);
    $findings = opkRunAnalysis();
    $summary = opkAutoSummary($K, $findings);

    $ai = null;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['jana_ai'])) {
        $ai = opkAiSummary($K, $findings);
        if (!$ai[0]) {
            error_log('[OPK] Rumusan AI gagal: ' . $ai[1]);
        }
    }

    return [
        'f'        => $f,
        'findings' => $findings,
        'counts'   => array_count_values(array_column($findings, 'tahap')),
        'summary'  => $summary,
        'ai'       => $ai,
        'aiReady'  => opkAiKey() !== '',
        'aiModel'  => opkAiModel(),
    ];
}

/** @return array<int,array{tahap:string,kat:string,mesej:string,pautan:?string}> mesej dalam HTML selamat */
function opkRunAnalysis(): array
{
    $out = [];
    $add = function (string $level, string $cat, string $msg, ?string $link = null) use (&$out): void {
        $out[] = ['tahap' => $level, 'kat' => $cat, 'mesej' => $msg, 'pautan' => $link];
    };
    $ktr = opkContractors(false);
    $tol = OPK_TOLERANSI_BERAT;
    $view = fn (int $id) => routeUrl('waste-contractor-report-view', ['id' => $id]);

    // 1. Laporan melepasi tarikh akhir tetapi belum dihantar
    foreach (opkAnOverdueReports() as $r) {
        $add('Tinggi', 'Laporan lewat', 'Laporan <b>' . e($r['no_rujukan']) . '</b> (' . e($r['nama_kontraktor']) . ') melepasi tarikh akhir '
            . e(opkDate($r['tarikh_akhir'])) . ' dan belum dihantar.', $view((int) $r['laporan_id']));
    }

    // 2. Hari tanpa laporan (14 hari terakhir) bagi kontraktor aktif - jurang data
    $from = date('Y-m-d', strtotime('-15 day'));
    $to = date('Y-m-d', strtotime('-2 day'));
    foreach (opkAnReportingContractors() as $kid => $k) {
        $coverage = opkAnCoverage($kid, $from, $to);
        $missing = [];
        for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            $has = false;
            foreach ($coverage as $l) {
                if ($d >= $l['tempoh_mula'] && $d <= $l['tempoh_tamat']) {
                    $has = true;
                    break;
                }
            }
            if (!$has) {
                $missing[] = $d;
            }
        }
        if ($missing) {
            $add(count($missing) >= 3 ? 'Tinggi' : 'Sederhana', 'Laporan tidak dihantar', e($k['nama_kontraktor']) . ': tiada laporan bagi <b>'
                . count($missing) . ' hari</b> (' . e(implode(', ', array_map(fn ($x) => date('d/m', strtotime($x)), array_slice($missing, 0, 6))))
                . (count($missing) > 6 ? ', ...' : '') . ').', routeUrl('waste-contractor-report', ['kontraktor_id' => $kid]));
        }
    }

    // 3. No. tiket timbang berganda
    foreach (opkAnDuplicateTickets() as $r) {
        $add('Tinggi', 'Tiket berganda', 'No. tiket timbang <b>' . e($r['no_tiket_timbang']) . '</b> digunakan ' . (int) $r['n'] . ' kali (' . e($r['ruj'])
            . '). Kemungkinan tuntutan berganda.', $view((int) $r['id']));
    }

    // 4. Perbezaan sistematik: kontraktor yang secara purata melapor lebih daripada tiket timbang (90 hari)
    foreach (opkAnWeightBias($tol) as $r) {
        $bias = ($r['kut'] - $r['ter']) / $r['ter'] * 100;
        $outRate = $r['n_luar'] / $r['n'] * 100;
        if ($outRate >= 8 || abs($bias) >= 1.5) {
            $add($outRate >= 12 ? 'Tinggi' : 'Sederhana', 'Ketepatan laporan', e($ktr[(int) $r['kontraktor_id']]['nama_kontraktor'] ?? '-') . ': <b>'
                . number_format($outRate, 1) . '%</b> trip berbeza lebih ' . ($tol * 100) . '% daripada tiket timbang dalam 90 hari; purata beza '
                . sprintf('%+.2f%%', $bias) . ($bias > 0 ? ' (cenderung melapor lebih).' : '.'), routeUrl('waste-contractor-kpi', ['kontraktor_id' => $r['kontraktor_id']]));
        }
    }

    // 5. Trip melebihi kapasiti kenderaan (30 hari)
    foreach (opkAnOverCapacity() as $r) {
        $add('Sederhana', 'Melebihi kapasiti', 'Kenderaan <b>' . e($r['no_plat']) . '</b> membawa ' . e(opkKg($r['berat_kutipan_kg'])) . ' kg pada '
            . e(opkDate($r['tarikh'])) . ' (kapasiti ' . e(opkKg($r['kapasiti_kg'])) . ' kg) - ' . e($r['no_rujukan']) . '.', $view((int) $r['laporan_id']));
    }

    // 6. Laporan tertunggak semakan / pengesahan
    foreach (opkAnPendingReview(OPK_HARI_TERTUNGGAK) as $r) {
        $add('Sederhana', 'Tertunggak semakan', (int) $r['n'] . ' laporan berstatus <b>' . e($r['status']) . '</b> melebihi ' . OPK_HARI_TERTUNGGAK
            . ' hari tanpa tindakan (sejak ' . e(opkDate($r['tertua'])) . '). ' . ($r['status'] === 'Dihantar' ? 'Perlu disemak oleh penyelia.' : 'Perlu disahkan oleh MBSA.'),
            routeUrl('waste-contractor-report', ['status' => $r['status']]));
    }

    // 7. Kadar laporan lewat tinggi (90 hari)
    foreach (opkAnLateRate() as $r) {
        $k = $r['lewat'] / $r['n'] * 100;
        if ($k >= 10) {
            $add($k >= 20 ? 'Sederhana' : 'Rendah', 'Ketepatan masa', e($ktr[(int) $r['kontraktor_id']]['nama_kontraktor'] ?? '-') . ': <b>' . number_format($k, 0)
                . '%</b> laporan dihantar lewat dalam 90 hari (' . (int) $r['lewat'] . ' daripada ' . (int) $r['n'] . '). Pertimbangkan surat peringatan.',
                routeUrl('waste-contractor-report', ['masa' => 'lewat', 'kontraktor_id' => $r['kontraktor_id']]));
        }
    }

    // 8. Kontrak hampir tamat (60 hari) bagi kontraktor yang menghantar laporan operasi
    foreach (opkAnReportingContractors() as $k) {
        if ($k['tarikh_tamat'] && $k['tarikh_tamat'] >= date('Y-m-d') && $k['tarikh_tamat'] <= date('Y-m-d', strtotime('+60 day'))) {
            $add('Rendah', 'Kontrak', 'Kontrak ' . e($k['nama_kontraktor']) . ' (' . e($k['no_kontrak']) . ') tamat pada <b>' . e(opkDate($k['tarikh_tamat'])) . '</b>.',
                routeUrl('waste-contractor-reference', ['tab' => 'kontraktor']));
        }
    }

    $order = ['Tinggi' => 0, 'Sederhana' => 1, 'Rendah' => 2];
    usort($out, fn ($a, $b) => $order[$a['tahap']] <=> $order[$b['tahap']]);
    return $out;
}

/** Rumusan automatik (HTML selamat) */
function opkAutoSummary(array $K, array $findings): string
{
    $J = $K['jumlah'];
    if (!$J['n_laporan']) {
        return 'Tiada laporan disahkan bagi tempoh ini.';
    }
    $ktr = opkContractors(false);
    $ranked = array_filter($K['ikut_kontraktor'], fn ($v) => $v['kpi_purata'] !== null);
    uasort($ranked, fn ($a, $b) => $b['kpi_purata'] <=> $a['kpi_purata']);
    $best = array_key_first($ranked);
    $worst = array_key_last($ranked);
    $weak = array_keys(array_filter(array_intersect_key($J, OPK_LABEL_KPI), fn ($v) => $v !== null));
    usort($weak, fn ($a, $b) => $J[$a] <=> $J[$b]);
    $high = count(array_filter($findings, fn ($d) => $d['tahap'] === 'Tinggi'));
    return 'Bagi tempoh ' . e(opkDate($K['penapis']['dari'])) . ' hingga ' . e(opkDate($K['penapis']['hingga'])) . ', sebanyak <b>' . number_format($J['n_laporan'])
        . ' laporan</b> merangkumi ' . number_format($J['n_trip']) . ' trip dan ' . opkTan($J['kutipan']) . ' tan kutipan telah disahkan. Berat dilaporkan kontraktor '
        . (($J['beza_peratus'] ?? 0) >= 0 ? 'melebihi' : 'kurang daripada') . ' tiket timbang fasiliti sebanyak ' . sprintf('%.2f%%', abs($J['beza_peratus'] ?? 0)) . '. '
        . 'KPI keseluruhan ialah ' . number_format((float) $J['kpi_purata'], 1) . '%, dengan KPI paling lemah ialah <b>' . e(OPK_LABEL_KPI[$weak[0]] ?? '-') . '</b> ('
        . number_format((float) ($J[$weak[0]] ?? 0), 1) . '%). '
        . ($best !== null ? 'Prestasi terbaik: ' . e($ktr[$best]['nama_kontraktor'] ?? '-') . ' (' . number_format($ranked[$best]['kpi_purata'], 1) . '%); '
            . 'terendah: ' . e($ktr[$worst]['nama_kontraktor'] ?? '-') . ' (' . number_format($ranked[$worst]['kpi_purata'], 1) . '%). ' : '')
        . 'Analisis Pintar mengesan <b>' . count($findings) . ' isu</b>' . ($high ? ", termasuk $high isu berkeutamaan tinggi" : '') . '.';
}

function opkAiProvider(): string
{
    return strtolower((string) env('OPK_AI_PROVIDER', 'gemini')) === 'anthropic' ? 'anthropic' : 'gemini';
}

function opkAiKey(): string
{
    return trim((string) env('OPK_AI_API_KEY', ''));
}

function opkAiModel(): string
{
    return (string) env('OPK_AI_MODEL', opkAiProvider() === 'anthropic' ? 'claude-sonnet-4-5' : 'gemini-2.5-flash');
}

/** Rumusan AI (pilihan) - hanya data agregat dihantar. Pulangkan [ok, teks]. */
function opkAiSummary(array $K, array $findings): array
{
    $key = opkAiKey();
    if ($key === '') {
        return [false, 'Kunci API AI belum ditetapkan (OPK_AI_API_KEY dalam .env).'];
    }
    if (!function_exists('curl_init')) {
        return [false, 'Sambungan PHP cURL tidak diaktifkan.'];
    }
    $ktr = opkContractors(false);
    $pc = fn ($v) => $v === null ? null : round($v, 1);
    $data = [
        'tempoh' => $K['penapis']['dari'] . ' hingga ' . $K['penapis']['hingga'],
        'jumlah' => ['laporan' => $K['jumlah']['n_laporan'], 'trip' => $K['jumlah']['n_trip'], 'kutipan_tan' => round($K['jumlah']['kutipan'] / 1000, 1),
            'beza_tiket_peratus' => $pc($K['jumlah']['beza_peratus'])] + array_map($pc, array_intersect_key($K['jumlah'], OPK_LABEL_KPI + ['kpi_purata' => 1])),
        'kontraktor' => array_values(array_map(fn ($id, $v) => ['nama' => $ktr[$id]['nama_kontraktor'] ?? '-', 'sasaran' => (float) ($ktr[$id]['sasaran_kpi'] ?? 90)]
            + array_map($pc, array_intersect_key($v, OPK_LABEL_KPI + ['kpi_purata' => 1])), array_keys($K['ikut_kontraktor']), $K['ikut_kontraktor'])),
        'isu' => array_map(fn ($d) => $d['tahap'] . ' - ' . $d['kat'] . ': ' . html_entity_decode(strip_tags($d['mesej']), ENT_QUOTES, 'UTF-8'), array_slice($findings, 0, 15)),
    ];
    $prompt = 'Anda penganalisis prestasi kontrak kutipan sisa untuk Majlis Bandaraya Shah Alam (MBSA). Berdasarkan data JSON di bawah, tulis dalam Bahasa Melayu rasmi: '
        . '(1) rumusan prestasi 1 perenggan, (2) 3 pemerhatian utama tentang KPI kontrak (Ketepatan Laporan, Ketepatan Masa, Kelengkapan Bukti, Pematuhan Kontrak), '
        . "(3) 3 cadangan tindakan susulan kepada kontraktor. Guna angka daripada data sahaja. Teks biasa tanpa markdown.\n\n"
        . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $model = opkAiModel();
    if (opkAiProvider() === 'anthropic') {
        $url = 'https://api.anthropic.com/v1/messages';
        $headers = ['Content-Type: application/json', 'x-api-key: ' . $key, 'anthropic-version: 2023-06-01'];
        $body = ['model' => $model, 'max_tokens' => 1200, 'messages' => [['role' => 'user', 'content' => $prompt]]];
    } else {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
        $headers = ['Content-Type: application/json', 'x-goog-api-key: ' . $key];
        $body = ['contents' => [['parts' => [['text' => $prompt]]]]];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_POSTFIELDS => json_encode($body),
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
    $res = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res === false) {
        return [false, 'Gagal menghubungi perkhidmatan AI: ' . $err];
    }
    $j = json_decode((string) $res, true);
    if ($code !== 200) {
        return [false, 'Ralat AI (HTTP ' . $code . '): ' . ($j['error']['message'] ?? substr((string) $res, 0, 200))];
    }
    $text = opkAiProvider() === 'anthropic' ? ($j['content'][0]['text'] ?? '') : ($j['candidates'][0]['content']['parts'][0]['text'] ?? '');
    return $text !== '' ? [true, $text] : [false, 'Respons AI kosong.'];
}
