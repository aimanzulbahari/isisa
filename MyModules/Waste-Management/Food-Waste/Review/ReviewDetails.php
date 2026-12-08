<?php
declare(strict_types=1);

/**
 * ReviewDetails: the fields of a Kutipan / Penerimaan record as text.
 * The record page shows them; the Sunting pages compare them before and after an edit.
 */

if (!function_exists('fwReviewDateText')) {
    /** '2026-11-12' => '12 Nov 2026'; '2026-12-07 15:04' => '7 Dec 2026, 15:04'. */
    function fwReviewDateText(string $at): string
    {
        return date(strlen($at) > 10 ? 'd M Y, H:i' : 'd M Y', strtotime($at));
    }
}

if (!function_exists('fwReviewDetails')) {
    /**
     * The fields of a record, in the order of its form.
     *
     * @return array<string,string> label => value
     */
    function fwReviewDetails(array $r): array
    {
        $kg = static fn (float $n): string => number_format($n, 2) . ' kg';

        if ($r['type'] === 'COLLECTION') {
            return [
                'Premis'           => $r['premise_name'] . ' (' . $r['premise_section'] . ')',
                'Tarikh Kutipan'   => fwReviewDateText($r['date']),
                'Tarikh Dihantar'  => fwReviewDateText($r['submitted']),
                'Berat'            => $kg((float) $r['weight_kg']),
                'Cara Berat'       => FwCollectionSampleData::METHODS[$r['method']] ?? '-',
                'Bilangan Tong'    => $r['bins'] === null ? '-' : (string) $r['bins'],
                'Kontraktor'       => (string) $r['contractor_name'],
                'Kenderaan'        => (string) $r['vehicle'],
                'Dihantar ke'      => (string) $r['centre_name'],
                'Catatan'          => $r['note'] !== '' ? (string) $r['note'] : '-',
            ];
        }

        $reasons = array_map(
            static fn (string $code): string => $code === 'OTHERS' && $r['reason_other'] !== ''
                ? $r['reason_other']
                : (FwReceiptSampleData::REJECT_REASONS[$code] ?? $code),
            $r['reasons']
        );

        return [
            'Pusat Kompos'         => (string) $r['centre_name'],
            'Tarikh Diterima'      => fwReviewDateText($r['date']),
            'Kontraktor'           => (string) $r['contractor_name'],
            'Berat Diterima'       => $kg((float) $r['received_kg']),
            'Berat Kutipan'        => $r['collected_kg'] > 0 ? $kg((float) $r['collected_kg']) : '-',
            'No. Tiket Timbang'    => $r['ticket_no'] !== '' ? (string) $r['ticket_no'] : '-',
            'Berat Ditolak'        => $kg((float) $r['rejected_kg']),
            'Sebab Ditolak'        => $r['rejected_kg'] > 0 && $reasons !== [] ? implode(', ', $reasons) : '-',
            'Diterima Oleh'        => (string) $r['staff_name'],
            'Penjelasan Perbezaan' => $r['explanation'] !== '' ? (string) $r['explanation'] : '-',
        ];
    }
}
