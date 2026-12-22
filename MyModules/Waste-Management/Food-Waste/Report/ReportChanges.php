<?php
declare(strict_types=1);

/**
 * ReportChanges: corrections that change the report of a period that has already ended.
 *
 * The reports are worked out from the records every time, so correcting an old record also changes
 * a report that JKAKS may already have handed in. Nothing is refused:
 *   - the person editing is told before and after saving (fwReportEditNotice, fwReportEditMessage);
 *   - the report lists these corrections at the top (fwReportChanges, ReportChangesNote.php).
 *
 * Only corrections of records that were already counted: Kutipan and Penerimaan after "Disahkan",
 * Pengkomposan, Stok & Agihan, and the type and section of a premise. Records that are added,
 * verified or finished late are not listed here: the notes of the report say how many are still
 * waiting, and the person who adds an old machine or stock record is told (fwReportEditMessage).
 *
 * SQL later: read them from the portal's audits table (old and new values).
 */

/**
 * Record type => [fields used by "Laporan Bulanan", fields used by "Laporan Aliran"].
 * Fields: column => its label in "Perjalanan Rekod". fwReportDates() gives the days they count on.
 */
const FW_REPORT_FIELDS = [
    'COLLECTION' => [['date' => 'Tarikh Kutipan', 'premise' => 'Premis', 'weight_kg' => 'Berat', 'method' => 'Cara Berat'], ['date' => 'Tarikh Kutipan', 'premise' => 'Premis', 'weight_kg' => 'Berat', 'method' => 'Cara Berat', 'contractor' => 'Kontraktor', 'centre' => 'Dihantar ke']],
    'RECEIPT'    => [[], ['date' => 'Tarikh Diterima', 'centre' => 'Pusat Kompos', 'contractor' => 'Kontraktor', 'received_kg' => 'Berat Diterima', 'rejected_kg' => 'Berat Ditolak']],
    'COMPOSTING' => [['end_date' => 'Tarikh Siap', 'output_kg' => 'Kompos Keluar'], ['end_date' => 'Tarikh Siap', 'output_kg' => 'Kompos Keluar', 'start_date' => 'Tarikh Mula', 'input_kg' => 'Sisa Dimasukkan']],
    'STOCK'      => [[], ['date' => 'Tarikh', 'centre' => 'Pusat Kompos', 'type' => 'Jenis Pergerakan', 'weight_kg' => 'Berat']],
    'PREMISE'    => [['type' => 'Jenis Premis', 'section' => 'Seksyen'], ['type' => 'Jenis Premis']],
];

/** Page area (Record/RecordPages.php) => record type */
const FW_REPORT_AREAS = [
    'waste-food-composting' => 'COMPOSTING',
    'waste-food-stock'      => 'STOCK',
    'waste-food-premise'    => 'PREMISE',
];

if (!function_exists('fwReportPremiseDates')) {
    /** The dates of the verified collections of a premise ('' = all centres): the days it is in the reports. */
    function fwReportPremiseDates(string $premise, string $centre = ''): array
    {
        return array_column(array_filter(FwCollectionSampleData::rows(), static fn (array $c): bool =>
            $c['premise'] === $premise && $c['status'] === 'VERIFIED' && ($centre === '' || $c['centre'] === $centre)), 'date');
    }
}

if (!function_exists('fwReportDates')) {
    /**
     * The days under which these values of a record are counted ([] = not in the report). Compost
     * is counted on the day it came out; the waste put in a machine on the day it went in, also
     * while the compost is not out yet ("Laporan Aliran" only).
     *
     * @param array<string,mixed> $values the changed values
     * @return array<int,string>
     */
    function fwReportDates(string $type, array $row, array $values, bool $monthly, string $centre = ''): array
    {
        if ($type === 'PREMISE') {
            return fwReportPremiseDates((string) $row['reference_no'], $centre);
        }
        if ($centre !== '' && $row['centre'] !== $centre) {
            return [];
        }
        if ($type === 'COMPOSTING') {
            $input = !$monthly && array_key_exists('input_kg', $values);   // also changes the yield
            $out   = $row['output_kg'] !== null && ($input || array_key_exists('end_date', $values) || array_key_exists('output_kg', $values));
            $in    = $input || (!$monthly && array_key_exists('start_date', $values));

            return array_merge($out ? [(string) $row['end_date']] : [], $in ? [(string) $row['start_date']] : []);
        }
        $counted = $type === 'STOCK' ? $row['type'] !== 'ADJUSTMENT' : $row['status'] === 'VERIFIED';

        return $counted ? [(string) $row['date']] : [];
    }
}

if (!function_exists('fwReportMonthList')) {
    /** The finished months of these days, as text, for example "Oktober 2026 dan November 2026". */
    function fwReportMonthList(array $months): string
    {
        sort($months);
        $names = array_map(static fn (string $m): string => monthNames('MY')[(int) substr($m, 5, 2)] . ' ' . substr($m, 0, 4), $months);

        return implode(' dan ', array_filter([implode(', ', array_slice($names, 0, -1)), end($names)]));
    }
}

if (!function_exists('fwReportTouched')) {
    /**
     * The finished months whose report changes when these values change, as text ('' = none), for
     * example "Laporan Bulanan November 2026".
     *
     * @param array<string,mixed> $values the changed values
     */
    function fwReportTouched(string $type, array $row, array $values): string
    {
        [$monthlyFields, $flowFields] = FW_REPORT_FIELDS[$type];
        $months = static function (array $fields, bool $monthly) use ($type, $row, $values): array {
            $used = array_intersect_key($values, $fields);
            if ($used === []) {
                return [];
            }
            $dates = array_merge(   // it may move to another month
                fwReportDates($type, $row, $used, $monthly),
                fwReportDates($type, array_replace($row, $values), $used, $monthly)
            );

            return array_filter(
                array_unique(array_map(static fn (string $d): string => substr($d, 0, 7), $dates)),
                static fn (string $m): bool => $m < date('Y-m')
            );
        };
        $inMonthly = $months($monthlyFields, true);
        $inFlow    = array_diff($months($flowFields, false), $inMonthly);   // "Laporan Aliran" of the same month is understood

        return implode(' dan ', array_filter([
            $inMonthly === [] ? '' : 'Laporan Bulanan ' . fwReportMonthList($inMonthly),
            $inFlow === [] ? '' : 'Laporan Aliran bagi ' . fwReportMonthList($inFlow),
        ]));
    }
}

if (!function_exists('fwReportEditNotice')) {
    /** Before editing: which finished report this record is in, or null. */
    function fwReportEditNotice(string $type, array $row): ?string
    {
        [$monthlyFields, $flowFields] = FW_REPORT_FIELDS[$type];
        $report = fwReportTouched($type, $row, array_intersect_key($row, $monthlyFields + $flowFields));

        return $report === '' ? null : ($type === 'PREMISE'
            ? "Kutipan premis ini sudah dikira dalam {$report}. Jika jenis premis atau seksyen diubah, pecahan dalam laporan itu turut berubah."
            : "Rekod ini sudah dikira dalam {$report}. Jika berat atau tarikh diubah, laporan itu turut berubah.");
    }
}

if (!function_exists('fwReportEditMessage')) {
    /**
     * After saving: tell the user which finished report changed. For a new record, $row and
     * $changed are both the new values.
     */
    function fwReportEditMessage(string $type, array $row, array $changed): void
    {
        $report = fwReportTouched($type, $row, $changed);
        if ($report !== '') {
            setFlash('warning', "{$report} turut berubah. Jika laporan itu sudah dihantar, semak semula.");
        }
    }
}

if (!function_exists('fwReportChanges')) {
    /**
     * Corrections made after $to to records dated $from to $to, newest first.
     *
     * @param bool $monthly true: only what "Laporan Bulanan" uses; false: what "Laporan Aliran" uses
     * @return array<int,array{id:string,url:string,date:string,changes:string,at:string,who:string}>
     */
    function fwReportChanges(string $from, string $to, string $centre, bool $monthly): array
    {
        $sources = [
            'COLLECTION' => [FwCollectionSampleData::rows(), 'waste-food-collection-view'],
            'RECEIPT'    => [FwReceiptSampleData::rows(), 'waste-food-receipt-view'],
            'COMPOSTING' => [FwCompostingSampleData::rows(), 'waste-food-composting-view'],
            'STOCK'      => [FwStockSampleData::rows(), 'waste-food-stock-view'],
            'PREMISE'    => [FwPremiseSampleData::rows(), 'waste-food-premise-view'],
        ];
        $out = [];
        foreach ($sources as $type => [$rows, $route]) {
            [$monthlyFields, $flowFields] = FW_REPORT_FIELDS[$type];
            $fields = $monthly ? $monthlyFields : $flowFields;
            if ($fields === []) {
                continue;
            }
            $reviewed = in_array($type, ['COLLECTION', 'RECEIPT'], true);
            $in = static fn (array $r, array $used): array => array_values(array_filter(
                fwReportDates($type, $r, $used, $monthly, $centre),
                static fn (string $d): bool => $d >= $from && $d <= $to
            ));

            foreach ($rows as $row) {
                $id  = (string) $row['reference_no'];
                $log = $reviewed ? FwReviewSampleData::log($id) : FwRecordSampleData::log($id);
                // From the record as it is now, back through its changes
                $after = $row;
                foreach (array_reverse($log) as $entry) {
                    $before = array_replace($after, $entry['old'] ?? []);
                    $used   = array_intersect_key($entry['values'] ?? [], $fields);
                    $days   = $used === [] ? [] : array_merge($in($before, $used), $in($after, $used));
                    if ($days !== [] && substr((string) $entry['at'], 0, 10) > $to
                        && (!$reviewed || $entry['action'] === 'ADMIN_EDIT')   // before "Disahkan" it was not counted
                        && ($type === 'STOCK' || fwReportDates($type, $before, $used, $monthly) !== [])) {   // compost that comes out late is not a correction
                        $labels = array_intersect_key($fields, $used);
                        $texts  = array_filter($entry['changes'], static fn (array $c): bool => in_array($c['label'], $labels, true));
                        $out[]  = [
                            'id'      => $id,
                            'url'     => routeUrl($route, ['id' => $id]),
                            'date'    => $type === 'PREMISE' ? '' : $days[0],
                            'changes' => implode('; ', array_map(static fn (array $c): string => "{$c['label']} {$c['from']} kepada {$c['to']}", $texts)),
                            'at'      => (string) $entry['at'],
                            'who'     => (string) $entry['user_name'],
                        ];
                    }
                    $after = $before;
                }
            }
        }
        usort($out, static fn (array $a, array $b): int => [$b['at'], $b['id']] <=> [$a['at'], $a['id']]);

        return $out;
    }
}

/** Title of the corrections note, on the screen, in the PDF and in the Excel file. */
const FW_REPORT_CHANGED_TITLE = 'Angka laporan ini berubah selepas tempohnya berakhir';

if (!function_exists('fwReportChangeText')) {
    /** One correction as a sentence, for the PDF and the Excel file (the screen links the ID). */
    function fwReportChangeText(array $c): string
    {
        return $c['id'] . ($c['date'] !== '' ? ' (' . fwReportDate($c['date']) . ')' : '') . ': ' . $c['changes'] . '. '
            . $c['who'] . ', ' . fwDate('d M Y, H:i', $c['at']);
    }
}
