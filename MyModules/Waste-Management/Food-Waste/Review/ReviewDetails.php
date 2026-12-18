<?php
declare(strict_types=1);

/**
 * ReviewDetails: the fields of a Kutipan / Penerimaan record as text.
 * The record page shows them; the Sunting pages compare them before and after an edit.
 *
 * Also what every record page uses, with Premis, Pengkomposan and Stok (Record/RecordPages.php):
 * dates as text, comparing two sets of fields, and the steps of "Perjalanan Rekod".
 */

require_once dirname(__DIR__) . '/Record/Format.php';

if (!function_exists('fwReviewDateText')) {
    /** '2026-11-12' => '12 Nov 2026'; '2026-12-07 15:04' => '7 Dec 2026, 15:04'. */
    function fwReviewDateText(string $at): string
    {
        return fwDate(strlen($at) > 10 ? 'd M Y, H:i' : 'd M Y', $at);
    }
}

if (!function_exists('fwDetailChanges')) {
    /**
     * The fields whose text differs, for "Perjalanan Rekod".
     *
     * @param  array<string,string> $before label => value
     * @param  array<string,string> $after  the same labels
     * @return array<int,array{label:string,from:string,to:string}>
     */
    function fwDetailChanges(array $before, array $after): array
    {
        $out = [];
        foreach ($before as $label => $from) {
            if ($from !== $after[$label]) {
                $out[] = ['label' => $label, 'from' => $from, 'to' => $after[$label]];
            }
        }

        return $out;
    }
}

if (!function_exists('fwTimelineDone')) {
    /**
     * One thing that has happened, for Record/Timeline.php.
     *
     * @param array{0:string,1:string,2:string} $look  dot colour, icon, title
     * @param array<string,mixed>               $event at ('' = not known), who, note, changes
     */
    function fwTimelineDone(array $look, array $event): array
    {
        return [
            'state' => 'done', 'dot' => $look[0], 'icon' => $look[1], 'title' => $look[2],
            'at'    => str_replace(' ', 'T', $event['at']),
            'time'  => $event['at'] === '' ? '' : fwReviewDateText($event['at']),
            'who'   => $event['who'], 'note' => $event['note'], 'changes' => $event['changes'],
        ];
    }
}

if (!function_exists('fwTimelineWaiting')) {
    /** The steps still to come, for Record/Timeline.php. The first one is waiting now. */
    function fwTimelineWaiting(array $steps): array
    {
        $out = [];
        foreach ($steps as $i => $title) {
            $out[] = ['state' => $i === 0 ? 'current' : 'next', 'dot' => $i === 0 ? 'current' : 'pending', 'icon' => $i === 0 ? 'bi-hourglass-split' : 'bi-circle',
                'title' => $title, 'at' => '', 'time' => $i === 0 ? 'Menunggu' : '', 'who' => '', 'note' => '', 'changes' => []];
        }

        return $out;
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
                : (FwReceiptSampleData::reasonLabels()[$code] ?? $code),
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
