<?php
declare(strict_types=1);

/**
 * AnalysisController: logik "Analisis" (Analysis.php), Pegawai JKAKS sahaja.
 *
 * Semakan automatik (KsReport::findings): data pengusaha belum dihantar atau lewat, rekod berganda,
 * berat luar biasa (median + MAD), ketidakseimbangan stok, kapasiti pusat, rekod tertunggak,
 * kompaun tertunggak dan penurunan kitar semula. Rumusan dalam ayat bagi tempoh dipilih (data disahkan).
 */

require_once dirname(__DIR__) . '/KsReport.php';

if (!function_exists('handleKsAnalysis')) {
    /** @return array<string,mixed> */
    function handleKsAnalysis(): array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            ksHandleTry(routeUrl('waste-recycling-analysis'));
        }
        ksRequire('ADMIN');
        $f = KsReport::filters($_GET + ['sah' => 1]);
        $L = KsReport::data($f);
        $findings = KsReport::findings();

        return [
            'f'        => $f,
            'summary'  => KsReport::summary($L, $findings),
            'findings' => $findings,
            'count'    => array_count_values(array_column($findings, 'level')),
            'flash'    => pullFlash(),
        ];
    }
}
