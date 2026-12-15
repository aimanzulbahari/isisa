<?php
declare(strict_types=1);

/**
 * Slip: kepala dan bahagian tandatangan slip rasmi rekod (kelihatan semasa mencetak sahaja, lihat kitar-semula.css).
 *
 * Fungsi:
 *   ksSlipHead(jenis slip, no. rujukan, status)
 *   ksSlipSign(disediakan oleh, tarikh, disahkan oleh|null, tarikh|null)
 */

if (!function_exists('ksSlipHead')) {
    function ksSlipHead(string $type, string $ref, string $status): string
    {
        return '<div class="ks-print-only ks-slip-head"><div class="d-flex align-items-center gap-3">'
            . '<img src="' . e(asset('img/logo-mbsa.png')) . '" alt="" width="54" height="53">'
            . '<div class="flex-grow-1"><div class="fw-bold">MAJLIS BANDARAYA SHAH ALAM</div><div class="small">Jabatan Kebersihan Awam &amp; Kelestarian Sisa (JKAKS) · ISISA, Kitar Semula</div></div>'
            . '<div class="text-end"><div class="small">' . e($type) . '</div><div class="fw-bold">' . e($ref) . '</div><div class="small">' . e($status === 'Disahkan' ? 'Disahkan' : $status) . '</div></div>'
            . '</div></div>';
    }

    function ksSlipSign(string $preparedBy, string $preparedAt, ?string $verifiedBy, ?string $verifiedAt): string
    {
        $col = static fn (string $title, string $name, string $date): string => '<div class="col-6"><div class="small text-muted">' . e($title) . '</div>'
            . '<div class="line"><div class="fw-semibold">' . ($name === '' ? '&nbsp;' : e($name)) . '</div><div class="small text-muted">' . e($date) . '</div></div></div>';

        return '<div class="ks-print-only ks-slip-sign"><div class="row">'
            . $col('Disediakan oleh', $preparedBy, ksDate($preparedAt))
            . $col('Disahkan oleh', (string) $verifiedBy, $verifiedAt ? ksDate($verifiedAt) : 'Nama / cop dan tarikh')
            . '</div><p class="small text-muted mt-4 mb-0">Dicetak pada ' . e(ksDateTime(date('Y-m-d H:i:s'))) . ' oleh ' . e(userDisplayName()) . '. Dokumen ini dijana oleh sistem ISISA MBSA.</p></div>';
    }
}

if (!function_exists('ksHistoryHtml')) {
    /** Sejarah rekod (KsData::history) sebagai komponen timeline ISISA */
    function ksHistoryHtml(array $history): string
    {
        if ($history === []) {
            return '<p class="small text-muted mb-0">Tiada sejarah direkod (data contoh diimport terus).</p>';
        }
        $style = [
            'CREATED' => ['neutral', 'bi-plus-lg'], 'UPDATED' => ['neutral', 'bi-pencil'], 'SUBMITTED' => ['info', 'bi-send'],
            'VERIFIED' => ['success', 'bi-check2'], 'RETURNED' => ['warning', 'bi-arrow-return-left'], 'PAID' => ['success', 'bi-cash'],
            'CANCELLED' => ['warning', 'bi-x-lg'], 'DELETED' => ['warning', 'bi-trash'],
        ];
        $html = '<ol class="timeline mb-0">';
        foreach ($history as $h) {
            [$dot, $icon] = $style[$h['event']] ?? ['neutral', 'bi-dot'];
            $html .= '<li class="timeline-item"><span class="timeline-dot timeline-dot-' . $dot . '"><i class="bi ' . $icon . '" aria-hidden="true"></i></span>'
                . '<div class="timeline-content"><div class="d-flex flex-wrap align-items-center justify-content-between gap-1">'
                . '<h4 class="timeline-title">' . e(KsData::eventLabel($h['event'])) . '</h4>'
                . '<time class="timeline-time" datetime="' . e(date('c', strtotime($h['at']))) . '">' . e(ksDateTime($h['at'])) . '</time></div>'
                . ($h['note'] !== '' ? '<p class="timeline-desc">' . e($h['note']) . '</p>' : '')
                . '<span class="timeline-meta"><i class="bi bi-person" aria-hidden="true"></i>' . e($h['who']) . '</span></div></li>';
        }

        return $html . '</ol>';
    }
}
