<?php
declare(strict_types=1);

/**
 * ReportTables: turns the figures of ReportModel.php into the two reports.
 *
 * The page, the PDF and the Excel file all show the same tables from here, so their figures
 * are always the same. No HTML and no $_GET here (the controllers read the URL).
 *
 * A report:  ['title', 'period', 'tables' => [...], 'notes' => [text, ...]]
 * A table:   ['title', 'columns' => [[label, format], ...], 'rows' => [[value, ...], ...],
 *             'total' => [label, [value, ...]] or null, 'note' => text]
 *            The total values belong to the last columns; the label fills the columns before them.
 * Formats:   text, no (row number), int, kg, pct, diff (+/- %). A null value is shown as "-".
 */

require_once __DIR__ . '/ReportModel.php';
require_once __DIR__ . '/ReportChanges.php';

const FW_REPORT_MAX_YEARS = 5;

/** Excel files can be changed, so only MBSA roles may download them (URS D10). PDF: everyone who may open the report (see Access.php). */
const FW_REPORT_EXCEL_ROLES = ['SUPERADMIN', 'ADMIN', 'REVIEWER', 'APPROVER'];

if (!function_exists('fwReportDate')) {
    /** "2026-11-05" -> "5 November 2026". Always in Malay, like the rest of the report. */
    function fwReportDate(string $date): string
    {
        [$y, $m, $d] = array_map('intval', explode('-', $date));

        return $d . ' ' . monthNames('MY')[$m] . ' ' . $y;
    }
}

if (!function_exists('fwReportMonthName')) {
    /** "2026-11" -> "November 2026" */
    function fwReportMonthName(string $month): string
    {
        return monthNames('MY')[(int) substr($month, 5, 2)] . ' ' . substr($month, 0, 4);
    }
}

if (!function_exists('fwReportCell')) {
    /** One value as text, for the page and the PDF. */
    function fwReportCell(mixed $value, string $format): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return match ($format) {
            'kg'    => number_format((float) $value, 2),
            'int'   => number_format((float) $value),
            'pct'   => number_format((float) $value, 1) . '%',
            'diff'  => (round((float) $value, 1) > 0 ? '+' : (round((float) $value, 1) < 0 ? '−' : '')) . number_format(abs((float) $value), 1) . '%',
            default => (string) $value,
        };
    }
}

if (!function_exists('fwReportIsNumber')) {
    /** Is this a number column (shown on the right)? */
    function fwReportIsNumber(string $format): bool
    {
        return in_array($format, ['int', 'kg', 'pct', 'diff'], true);
    }
}

if (!function_exists('fwReportMonths')) {
    /**
     * Months that can be chosen, newest first: from the first record to this month.
     *
     * @return array<string,string> "2026-11" => "November 2026"
     */
    function fwReportMonths(string $today): array
    {
        $first  = substr(FwReportModel::firstDate() ?? $today, 0, 7);
        $months = [];
        for ($m = substr($today, 0, 7); $m >= $first; $m = date('Y-m', strtotime($m . '-01 -1 month'))) {
            $months[$m] = fwReportMonthName($m);
        }

        return $months ?: [substr($today, 0, 7) => fwReportMonthName(substr($today, 0, 7))];
    }
}

if (!function_exists('fwReportMonthNote')) {
    /** A note when the month asked for is not the one shown (no records, or not a month); null when it is. */
    function fwReportMonthNote(mixed $value, string $month): ?string
    {
        if (!is_string($value) || $value === '' || $value === $month) {
            return null;
        }

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) === 1
            ? sprintf('Tiada laporan bagi %s. Dipaparkan: %s.', fwReportMonthName($value), fwReportMonthName($month))
            : sprintf('Bulan tidak dikenali. Dipaparkan: %s.', fwReportMonthName($month));
    }
}

if (!function_exists('fwReportPickMonth')) {
    /** The chosen month. Without a valid choice: last month (the report is made after the month ends). */
    function fwReportPickMonth(mixed $value, string $today): string
    {
        $months = fwReportMonths($today);
        if (is_string($value) && isset($months[$value])) {
            return $value;
        }
        $last = date('Y-m', strtotime(substr($today, 0, 7) . '-01 -1 month'));

        return isset($months[$last]) ? $last : (string) array_key_first($months);
    }
}

if (!function_exists('fwReportPresets')) {
    /**
     * Quick choices for the dates of the flow report.
     *
     * @return array<int,array{label:string,from:string,to:string}>
     */
    function fwReportPresets(string $today): array
    {
        $month     = substr($today, 0, 7) . '-01';
        $lastMonth = date('Y-m-d', strtotime($month . ' -1 month'));
        $quarter   = sprintf('%s-%02d-01', substr($today, 0, 4), intdiv((int) substr($today, 5, 2) - 1, 3) * 3 + 1);

        return [
            ['label' => 'Bulan ini', 'from' => $month, 'to' => $today],
            ['label' => 'Bulan lepas', 'from' => $lastMonth, 'to' => date('Y-m-t', strtotime($lastMonth))],
            ['label' => 'Suku tahun ini', 'from' => $quarter, 'to' => $today],
            ['label' => 'Tahun ini', 'from' => substr($today, 0, 4) . '-01-01', 'to' => $today],
        ];
    }
}

if (!function_exists('fwReportPickRange')) {
    /**
     * The chosen dates and centre of the flow report. Without dates: last month.
     *
     * @param  array<string,mixed> $input the URL values (from, to, centre)
     * @return array{from:string,to:string,centre:string,error:string}
     */
    function fwReportPickRange(array $input, string $today): array
    {
        $text   = static fn (string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        $centre = isset(FwReportModel::centreOptions()[$text('centre')]) ? $text('centre') : '';

        if ($text('from') === '' && $text('to') === '') {
            $last = fwReportPresets($today)[1];

            return ['from' => $last['from'], 'to' => $last['to'], 'centre' => $centre, 'error' => ''];
        }

        $from  = toDbDate($text('from'));
        $to    = toDbDate($text('to'));
        $error = match (true) {
            $from === null || $to === null => 'Sila pilih tarikh Dari dan Hingga.',
            $from > $to                    => 'Tarikh Dari mesti sebelum atau sama dengan tarikh Hingga.',
            $to > $today                   => 'Tarikh Hingga tidak boleh selepas hari ini.',
            $from < date('Y-m-d', strtotime($to . ' -' . FW_REPORT_MAX_YEARS . ' years')) => 'Tempoh laporan tidak boleh melebihi ' . FW_REPORT_MAX_YEARS . ' tahun.',
            default                        => '',
        };

        return ['from' => $from ?? '', 'to' => $to ?? '', 'centre' => $centre, 'error' => $error];
    }
}

if (!function_exists('fwReportRecordsUrl')) {
    /**
     * The address of the Kutipan or Penerimaan list with exactly the records behind a figure.
     *
     * @param string $route  waste-food-collection or waste-food-receipt
     * @param string $status VERIFIED (counted) or NOT_VERIFIED (not counted yet)
     */
    function fwReportRecordsUrl(string $route, string $status, string $from, string $to, string $centre = ''): string
    {
        return routeUrl($route, array_filter(['status' => $status, 'centre' => $centre, 'from' => $from, 'to' => $to]));
    }
}

if (!function_exists('fwReportSum')) {
    /** Total of one key over the rows. */
    function fwReportSum(array $rows, string $key): float
    {
        return round(array_sum(array_column($rows, $key)), 2);
    }
}

if (!function_exists('fwReportDeadline')) {
    /** The deadline for sending a collection record in this period: "1 hari", or every limit when it changed. */
    function fwReportDeadline(string $from, string $to): string
    {
        $text = FwCollectionData::deadlineDays($from) . ' hari';
        foreach (FwReferenceData::periods('COLLECTION_DEADLINE_DAYS') as [$since, $days]) {
            if ($since > $from && $since <= $to) {
                $text .= sprintf(' (%d hari bagi kutipan mulai %s)', $days, fwReportDate($since));
            }
        }

        return $text;
    }
}

if (!function_exists('fwReportSections')) {
    /** ['S02', 'S03', 'U12'] -> "2, 3 & U12", as JKAKS writes it. */
    function fwReportSections(array $codes): string
    {
        $names = array_map(static fn (string $c): string => preg_replace('/^S0?/', '', $c) ?? $c, $codes);
        $last  = array_pop($names);

        return $names === [] ? (string) $last : implode(', ', $names) . ' & ' . $last;
    }
}

if (!function_exists('fwMonthlyReport')) {
    /**
     * Laporan Bulanan, in the order and words of the JKAKS monthly report.
     *
     * @return array{title:string,period:string,figures:array<string,mixed>,tables:array<int,array<string,mixed>>,notes:string[]}
     */
    function fwMonthlyReport(string $month): array
    {
        $f     = FwReportModel::monthly($month);
        $name  = fwReportMonthName($month);
        $kg    = [[$name . ' (kg)', 'kg'], ['Kumulatif (kg)', 'kg']];
        $total = static fn (array $rows): array => ['Jumlah', [fwReportSum($rows, 'month'), fwReportSum($rows, 'total')]];

        $summary = [];
        foreach (FwReportModel::SOURCES as $code => $label) {
            $summary[] = [$code . '.', $label, $f['sources'][$code]['month'], $f['sources'][$code]['total']];
        }
        // JKAKS also reports unsold food. This system has no record of it yet.
        $summary[] = ['D.', 'Kutipan Makanan Tidak Terjual (MBSA MySave Food)', null, null];

        $places = static fn (array $rows, callable $item): array => array_map(
            static fn (array $r, int $i): array => [$i + 1, $r['name'], $item($r), $r['month'], $r['total']],
            $rows,
            array_keys($rows)
        );
        $zones = array_map(
            static fn (array $z, int $i): array => [$i + 1, $z['zone'], $z['sections'] === [] ? '' : fwReportSections($z['sections']), $z['month'], $z['total']],
            $f['zones'],
            array_keys($f['zones'])
        );

        $c     = $f['counts'];
        $notes = [
            'Hanya rekod kutipan yang Disahkan dikira (' . number_format($c['verified']) . ' rekod bagi ' . $name . ').',
        ];
        if ($c['waiting'] > 0) {
            $notes[] = number_format($c['waiting']) . ' rekod kutipan bagi ' . $name . ' (' . number_format($c['waiting_kg'], 2) . ' kg) belum disahkan dan tidak dikira.';
        }
        if ($c['waiting_before'] > 0) {
            $notes[] = number_format($c['waiting_before']) . ' rekod kutipan bagi bulan sebelumnya juga belum disahkan dan tidak dikira dalam kumulatif.';
        }
        if ($c['estimated'] > 0) {
            $notes[] = 'Jumlah termasuk ' . number_format($c['estimated']) . ' rekod (' . number_format($c['estimated_kg'], 2) . ' kg) yang beratnya dianggar, bukan ditimbang.';
        }
        $notes[] = 'Kumulatif dikira dari 1 Januari ' . substr($month, 0, 4) . ' hingga ' . fwReportDate(date('Y-m-t', strtotime($month . '-01'))) . ', daripada rekod dalam sistem ini sahaja.';
        $notes[] = 'Makanan tidak terjual (D) belum direkod dalam sistem ini dan tidak termasuk dalam jumlah.';
        $notes[] = 'Baja kompos dikira pada tarikh kompos keluar dari mesin.'
            . ($c['in_machine'] > 0 ? ' ' . number_format($c['in_machine']) . ' rekod mesin yang bermula sehingga akhir ' . $name . ' belum ada berat kompos keluar, jadi komposnya belum dikira.' : '');

        $item = [['Bil', 'no'], ['Lokasi', 'text'], ['Perkara', 'text']];

        return [
            'title'   => 'Laporan Pengasingan Sisa Makanan / Organik',
            'period'  => $name,
            'figures' => $f,
            'tables'  => [
                [
                    'title' => 'Kutipan Hasil Pengasingan Sisa Makanan / Organik', 'note' => '',
                    'columns' => [['Bil', 'no'], ['Aktiviti', 'text'], ...$kg], 'rows' => $summary, 'total' => $total($f['sources']),
                ],
                [
                    'title' => 'A. Premis Restoran Mengikut Zon', 'note' => '',
                    'columns' => [['Bil', 'no'], ['Zon', 'text'], ['Seksyen', 'text'], ...$kg], 'rows' => $zones, 'total' => $total($f['zones']),
                ],
                [
                    'title' => 'B. Gerai & Pasar Majlis', 'note' => '',
                    'columns' => [...$item, ...$kg],
                    'rows'    => $places($f['council'], static fn (array $r): string => $r['type'] === 'MARKET' ? 'Sisa Pasar' : 'Sisa Gerai'),
                    'total'   => $total($f['council']),
                ],
                [
                    'title' => 'C. Lain-lain Premis', 'note' => '',
                    'columns' => [...$item, ...$kg], 'rows' => $places($f['others'], static fn (): string => 'Sisa Makanan'), 'total' => $total($f['others']),
                ],
                [
                    'title' => 'Baja Kompos yang Dihasilkan', 'note' => '',
                    'columns' => [...$item, ...$kg], 'rows' => $places($f['compost'], static fn (): string => 'Baja Kompos'), 'total' => $total($f['compost']),
                ],
            ],
            'notes'   => $notes,
        ];
    }
}

if (!function_exists('fwFlowSummary')) {
    /** The flow report in a few plain sentences, made from the same figures (URS D16, no AI). */
    function fwFlowSummary(array $f, string $period): string
    {
        $t  = $f['total'];
        $kg = static fn (float $n): string => number_format($n, 2) . ' kg';
        if ($t['collected'] == 0.0 && $t['received'] == 0.0 && $t['input'] == 0.0 && $t['output'] == 0.0 && $t['out'] == 0.0) {
            return 'Tiada rekod yang boleh dikira bagi tempoh ' . $period . '.';
        }

        $text = 'Bagi tempoh ' . $period . ', ' . $kg($t['collected']) . ' sisa makanan dikutip dan ' . $kg($t['received']) . ' diterima di pusat kompos.';
        if ($t['output'] > 0) {
            $text .= ' Sebanyak ' . $kg($t['output']) . ' kompos dihasilkan, iaitu ' . number_format((float) $t['yield'], 1) . '% daripada sisa yang siap diproses.';
        }
        if ($t['out'] > 0) {
            $text .= ' ' . $kg($t['out']) . ' kompos dijual, diagih atau digunakan oleh MBSA.';
        }
        $waiting = $f['counts']['waiting_collections'] + $f['counts']['waiting_receipts'];
        if ($waiting > 0) {
            $text .= ' Angka ini belum muktamad kerana ' . number_format($waiting) . ' rekod kutipan dan penerimaan belum disahkan.';
        }

        return $text;
    }
}

if (!function_exists('fwFlowReport')) {
    /**
     * Laporan Aliran: from the collection to the compost that leaves the centre.
     *
     * @return array{title:string,period:string,summary:string,figures:array<string,mixed>,tables:array<int,array<string,mixed>>,notes:string[]}
     */
    function fwFlowReport(string $from, string $to, string $centre): array
    {
        $f      = FwReportModel::flow($from, $to, $centre);
        $t      = $f['total'];
        $period = $from === $to ? fwReportDate($from) : fwReportDate($from) . ' hingga ' . fwReportDate($to);
        $keys   = ['collected', 'received', 'rejected', 'input', 'output', 'yield', 'out'];
        $pick   = static fn (array $row, array $keys): array => array_map(static fn (string $k): mixed => $row[$k], $keys);

        $c     = $f['counts'];
        $notes = ['Hanya kutipan dan penerimaan yang Disahkan dikira (' . number_format($c['collections']) . ' rekod kutipan).'];
        if ($c['waiting_collections'] + $c['waiting_receipts'] > 0) {
            $notes[] = number_format($c['waiting_collections']) . ' rekod kutipan dan ' . number_format($c['waiting_receipts']) . ' rekod penerimaan belum disahkan dan tidak dikira. Rekod mesin dan stok tidak melalui semakan. Sebab itu berat diterima atau masuk mesin boleh melebihi berat dikutip.';
        }
        if ($c['estimated'] > 0) {
            $notes[] = 'Berat dikutip termasuk ' . number_format($c['estimated']) . ' rekod (' . number_format($c['estimated_kg'], 2) . ' kg) yang dianggar, bukan ditimbang.';
        }
        $notes[] = 'Kadar hasil membandingkan kompos dengan sisa daripada rekod mesin yang sama. Pelarasan stok tidak dikira sebagai kompos keluar.';
        if ($c['in_machine'] > 0) {
            $notes[] = number_format($c['in_machine']) . ' rekod mesin yang bermula dalam tempoh ini belum ada berat kompos keluar, jadi komposnya belum dikira.';
        }

        return [
            'title'   => 'Laporan Aliran Sisa Makanan dan Kompos',
            'period'  => $period . ($centre === '' ? '' : ' · ' . FwReportModel::centreOptions()[$centre]),
            'summary' => fwFlowSummary($f, $period),
            'figures' => $f,
            'tables'  => [
                [
                    'title'   => 'Mengikut Pusat Kompos (kg)',
                    'note'    => '',
                    'columns' => [['Pusat Kompos', 'text'], ['Dikutip', 'kg'], ['Diterima', 'kg'], ['Ditolak', 'kg'], ['Masuk Mesin', 'kg'], ['Kompos Siap', 'kg'], ['Kadar Hasil', 'pct'], ['Kompos Keluar', 'kg']],
                    'rows'    => array_map(static fn (array $r): array => [$r['name'], ...$pick($r, $keys)], $f['centres']),
                    'total'   => count($f['centres']) > 1 ? ['Jumlah', $pick($t, $keys)] : null,
                ],
                [
                    'title'   => 'Mengikut Kontraktor',
                    'note'    => 'Bilangan rekod dan rekod lewat termasuk rekod yang belum disahkan. Lewat: dihantar lebih ' . fwReportDeadline($from, $to) . ' selepas tarikh kutipan. Beza timbangan membandingkan berat di pusat dengan berat kutipan bagi penerimaan yang sama.',
                    'columns' => [['Kontraktor', 'text'], ['Rekod Kutipan', 'int'], ['Dihantar Lewat', 'int'], ['Dikutip (kg)', 'kg'], ['Diterima (kg)', 'kg'], ['Beza Timbangan', 'diff']],
                    'rows'    => array_map(static fn (array $r): array => [$r['name'], ...$pick($r, ['records', 'late', 'collected', 'received', 'received_diff'])], $f['contractors']),
                    'total'   => count($f['contractors']) > 1 ? ['Jumlah', [
                        array_sum(array_column($f['contractors'], 'records')), array_sum(array_column($f['contractors'], 'late')),
                        fwReportSum($f['contractors'], 'collected'), fwReportSum($f['contractors'], 'received'), null,
                    ]] : null,
                ],
                [
                    'title'   => 'Mengikut Jenis Premis',
                    'note'    => '',
                    'columns' => [['Jenis Premis', 'text'], ['Rekod Disahkan', 'int'], ['Dikutip (kg)', 'kg'], ['Bahagian', 'pct']],
                    'rows'    => array_map(static fn (array $r): array => [$r['name'], $r['records'], $r['collected'], $t['collected'] > 0 ? $r['collected'] / $t['collected'] * 100 : null], $f['types']),
                    'total'   => count($f['types']) > 1 ? ['Jumlah', [array_sum(array_column($f['types'], 'records')), fwReportSum($f['types'], 'collected'), 100.0]] : null,
                ],
            ],
            'notes'   => $notes,
        ];
    }
}
