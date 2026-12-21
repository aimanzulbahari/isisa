<?php
declare(strict_types=1);

/**
 * CwTripFile: reads McSynergy's trip file (Excel or CSV) and checks it, for "Hantar Laporan".
 * No HTML here.
 *
 * Reading (cwTripFileRead):
 *   - .xlsx, .xls or .csv, at most CW_TRIP_FILE_MAX_BYTES and CW_TRIP_FILE_MAX_ROWS trips;
 *   - the sheet and row with the column names are found by name (English or Malay), so the file
 *     may have other sheets, title rows above, or a pivot table beside the trips;
 *   - Excel date cells become Y-m-d, so the day/month order a computer shows does not matter;
 *   - a file protected by Microsoft rights management (saved from a work phone or Outlook) cannot
 *     be read by anyone outside the company: the message says how to send a normal copy.
 *
 * Checking (cwTripFileCheck, then cwTripReview for trips already saved), the three levels used on the page:
 *   errors    the file cannot be used (unreadable row, date outside the month, no trips)
 *   warnings  the file can be used, but the report needs an explanation before it is sent
 *   notes     for information only
 */

require_once __DIR__ . '/CwRules.php';   // cwDate, cwMonthName, cwTonnes
require_once __DIR__ . '/CwTrips.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;

const CW_TRIP_FILE_MAX_BYTES = 10 * 1024 * 1024;
const CW_TRIP_FILE_MAX_ROWS  = 5000;
const CW_TRIP_FILE_TYPES     = ['xlsx', 'xls', 'csv'];

/** The columns of the trip file: key => names accepted in the header row (compared with CwReference::key). */
/** The columns of the empty template, in the order of McSynergy's "raw data" sheet. */
const CW_TRIP_TEMPLATE = ['DATE', 'SISA', 'PLAT NO.', 'WEIGHT (KG)', 'DESTINATION', 'REMARKS'];

const CW_TRIP_COLUMNS = [
    'DATE'        => ['DATE', 'TARIKH'],
    'SISA'        => ['SISA', 'JENIS SISA', 'JENIS', 'WASTE', 'WASTE TYPE'],
    'PLATE'       => ['PLAT NO', 'PLAT', 'NO PLAT', 'NO KENDERAAN', 'PLATE', 'PLATE NO', 'VEHICLE'],
    'WEIGHT'      => ['WEIGHT KG', 'WEIGHT', 'BERAT KG', 'BERAT', 'BERAT SISA KG'],
    'DESTINATION' => ['DESTINATION', 'KAWASAN', 'AREA', 'ASAL'],
    'REMARKS'     => ['REMARKS', 'REMARK', 'CATATAN', 'SYARIKAT'],
];

if (!function_exists('cwTripFileHeader')) {
    /** The column of each key in a header row, or null when a needed column (all but REMARKS) is missing. */
    function cwTripFileHeader(array $cells): ?array
    {
        $map = [];
        foreach ($cells as $i => $cell) {
            $name = CwReference::key((string) $cell);
            foreach (CW_TRIP_COLUMNS as $key => $names) {
                if (!isset($map[$key]) && in_array($name, $names, true)) {
                    $map[$key] = $i;
                }
            }
        }
        foreach (['DATE', 'SISA', 'PLATE', 'WEIGHT', 'DESTINATION'] as $needed) {
            if (!isset($map[$needed])) {
                return null;
            }
        }

        return $map;
    }
}

if (!function_exists('cwTripFileProtected')) {
    /** Is this a file protected by Microsoft rights management or a password (not readable here)? */
    function cwTripFileProtected(string $path): bool
    {
        $head = (string) file_get_contents($path, false, null, 0, 4096);
        if (str_contains($head, 'MSMAMARPCRYPT')) {
            return true;   // Microsoft mobile app protection
        }
        if (str_starts_with($head, "\xD0\xCF\x11\xE0")) {   // an older Office container: also used for encrypted .xlsx
            $all = (string) file_get_contents($path, false, null, 0, 1 << 20);

            return str_contains($all, mb_convert_encoding('EncryptedPackage', 'UTF-16LE', 'UTF-8')) || str_contains($all, 'EncryptedPackage');
        }

        return false;
    }
}

if (!function_exists('cwTripFileCell')) {
    /** One Excel cell as text: dates as Y-m-d, whole numbers without ".0". */
    function cwTripFileCell(mixed $value, bool $isDate): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if ($isDate && (is_int($value) || is_float($value)) && $value > 20000 && $value < 80000) {
            return SpreadsheetDate::excelToDateTimeObject($value)->format('Y-m-d');
        }
        if (is_float($value) && floor($value) === $value) {
            return (string) (int) $value;
        }

        return trim((string) $value);
    }
}

if (!function_exists('cwTripFileRead')) {
    /**
     * Read a trip file. $name is the name the user gave it (for the file type).
     *
     * @return array{error:?string,sheet:string,rows:list<array{row:int,cells:list<string>}>}
     */
    function cwTripFileRead(string $path, string $name): array
    {
        $fail = static fn (string $message): array => ['error' => $message, 'sheet' => '', 'rows' => []];
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, CW_TRIP_FILE_TYPES, true)) {
            return $fail('Fail trip mesti Excel (.xlsx atau .xls) atau CSV.');
        }
        if (cwTripFileProtected($path)) {
            return $fail('Fail ini dilindungi (perlindungan data Microsoft) dan tidak boleh dibaca di luar syarikat. Minta McSynergy buka fail itu di komputer dan "Save As" salinan biasa (Excel atau CSV), kemudian muat naik salinan itu.');
        }

        // The sheets as rows of values
        $sheets = [];
        if ($ext === 'csv') {
            $text = (string) file_get_contents($path);
            $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
            if (!mb_check_encoding($text, 'UTF-8')) {
                $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
            }
            $first = strtok($text, "\n") ?: '';
            $sep   = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $rows  = [];
            $fh = fopen('php://temp', 'r+');
            fwrite($fh, $text);
            rewind($fh);
            while (($r = fgetcsv($fh, 0, $sep, '"', '')) !== false) {
                $rows[] = array_map(static fn ($c): string => trim((string) $c), $r);
            }
            fclose($fh);
            $sheets['CSV'] = $rows;
        } else {
            try {
                $reader = IOFactory::createReader($ext === 'xls' ? 'Xls' : 'Xlsx');
                $reader->setReadDataOnly(true);
                $book = $reader->load($path);
            } catch (Throwable) {
                return $fail('Fail Excel ini tidak dapat dibaca. Pastikan fail tidak rosak dan tidak berkata laluan, atau simpan sebagai CSV.');
            }
            foreach ($book->getWorksheetIterator() as $ws) {
                $sheets[$ws->getTitle()] = $ws->toArray(null, true, false, false);
            }
        }

        // The first sheet with the column names in its first 15 rows
        foreach ($sheets as $title => $rows) {
            foreach (array_slice($rows, 0, 15, true) as $h => $headerCells) {
                $map = cwTripFileHeader($headerCells);
                if ($map === null) {
                    continue;
                }
                $out = [];
                foreach ($rows as $i => $cells) {
                    if ($i <= $h) {
                        continue;
                    }
                    $picked = [];
                    foreach (['DATE', 'SISA', 'PLATE', 'WEIGHT', 'DESTINATION', 'REMARKS'] as $key) {
                        $picked[] = isset($map[$key]) ? cwTripFileCell($cells[$map[$key]] ?? '', $key === 'DATE') : '';
                    }
                    if (implode('', array_slice($picked, 0, 5)) === '') {
                        continue;   // empty row
                    }
                    if (count($out) >= CW_TRIP_FILE_MAX_ROWS) {
                        return $fail('Fail mempunyai lebih daripada ' . number_format(CW_TRIP_FILE_MAX_ROWS) . ' trip. Pastikan hanya satu bulan dalam fail.');
                    }
                    $out[] = ['row' => $i + 1, 'cells' => $picked];
                }

                return ['error' => null, 'sheet' => (string) $title, 'rows' => $out];
            }
        }

        return $fail('Lajur DATE, SISA, PLAT NO., WEIGHT (KG) dan DESTINATION tidak dijumpai. Guna templat, atau pastikan baris tajuk lajur ada dalam fail.');
    }
}

if (!function_exists('cwTripFileCheck')) {
    /**
     * Check the rows of a trip file for one month.
     *
     * @param list<array{row:int,cells:list<string>}> $rows
     * @return array{trips:list<array<string,mixed>>,totals:?array,errors:list<array{row:int,text:string}>,warnings:list<array{code:string,title:string,text:string}>,notes:list<string>}
     */
    function cwTripFileCheck(array $rows, string $ym): array
    {
        $errors = [];
        $trips  = [];
        foreach ($rows as ['row' => $row, 'cells' => $cells]) {
            $read = cwTripFromRow($cells, $row);
            foreach ($read['errors'] as $text) {
                $errors[] = ['row' => $row, 'text' => $text];
            }
            if ($read['trip'] !== null) {
                if (substr($read['trip']['date'], 0, 7) !== $ym) {
                    $errors[] = ['row' => $row, 'text' => 'Tarikh ' . cwDate($read['trip']['date']) . ' bukan dalam ' . cwMonthName($ym) . '.'];
                } else {
                    $trips[] = $read['trip'];
                }
            }
        }
        if ($rows === []) {
            $errors[] = ['row' => 0, 'text' => 'Fail tidak mempunyai sebarang trip.'];
        }
        if ($errors !== []) {
            return ['trips' => [], 'totals' => null, 'errors' => $errors, 'warnings' => [], 'notes' => []];
        }

        return ['errors' => []] + cwTripReview(cwTripPrepare($trips, $ym), $ym);
    }
}

if (!function_exists('cwTripReview')) {
    /**
     * The warnings and notes of a month's prepared trips (from an upload, or saved with a draft).
     *
     * @return array{trips:list<array<string,mixed>>,totals:array,warnings:list<array{code:string,title:string,text:string}>,notes:list<string>}
     */
    function cwTripReview(array $trips, string $ym): array
    {
        $totals = cwTripTotals($trips);
        $warn   = [];
        $notes  = [];
        $rowsOf = static fn (array $list): string => 'baris ' . implode(', ', array_slice(array_column($list, 'row'), 0, 6)) . (count($list) > 6 ? ', ...' : '');

        // Same vehicle, date and weight more than once: maybe typed twice
        $groups = [];
        foreach ($trips as $t) {
            $groups[$t['date'] . '|' . $t['plate'] . '|' . $t['kg']][] = $t;
        }
        $dups = array_filter($groups, static fn (array $g): bool => count($g) > 1);
        if ($dups !== []) {
            uasort($dups, static fn (array $a, array $b): int => count($b) <=> count($a));   // the biggest group as the example
            $eg = reset($dups);
            $warn[] = ['code' => 'DUPLICATE', 'title' => 'Baris mungkin berulang',
                'text' => count($dups) . ' kumpulan trip dengan kenderaan, tarikh dan berat yang sama, contohnya ' . $eg[0]['plate'] . ' pada ' . cwDate($eg[0]['date']) . ', ' . number_format($eg[0]['kg']) . ' kg × ' . count($eg) . ' (' . $rowsOf($eg) . '). Pastikan bukan dimasukkan dua kali.'];
        }

        // Too many trips by one vehicle in a day
        $byDay = [];
        foreach ($trips as $t) {
            $byDay[$t['date'] . '|' . $t['plate']][] = $t;
        }
        $busy = array_filter($byDay, static fn (array $g): bool => count($g) > CwReference::limit('VEHICLE_DAY_MAX'));
        if ($busy !== []) {
            $eg = reset($busy);
            $warn[] = ['code' => 'BUSY_VEHICLE', 'title' => 'Terlalu banyak trip sehari',
                'text' => count($busy) . ' kenderaan melebihi ' . CwReference::limit('VEHICLE_DAY_MAX') . ' trip sehari, contohnya ' . $eg[0]['plate'] . ': ' . count($eg) . ' trip pada ' . cwDate($eg[0]['date']) . '.'];
        }

        // Too much from an unstated area
        $unstated = $totals['areas']['TD']['kg'] ?? 0;
        $share    = $totals['kg'] > 0 ? $unstated / $totals['kg'] * 100 : 0;
        if ($share > CwReference::limit('UNSTATED_PCT')) {
            $warn[] = ['code' => 'UNSTATED', 'title' => 'Kawasan tidak dinyatakan',
                'text' => sprintf('%s%% berat (%d trip, %s tan) tanpa kawasan, melebihi had %d%%.', number_format($share, 1), $totals['areas']['TD']['trips'], cwTonnes($unstated / 1000), CwReference::limit('UNSTATED_PCT'))];
        }

        // Shah Alam trips with a company name that is not on the panel list
        $unknown = array_values(array_filter($trips, static fn (array $t): bool => $t['area'] === 'SA' && $t['remark'] !== '' && $t['panel'] === null));
        if ($unknown !== []) {
            $warn[] = ['code' => 'UNKNOWN_REMARK', 'title' => 'Nama bukan panel MBSA',
                'text' => count($unknown) . ' trip Shah Alam menamakan syarikat yang tiada dalam senarai panel, contohnya "' . $unknown[0]['remark'] . '" (' . $rowsOf($unknown) . '). Dikira sebagai bukan panel. Jika ia kontraktor panel, pentadbir boleh menambah ejaan ini di Senarai Rujukan.'];
        }

        // Panel contractors no longer on the panel
        $old = array_values(array_filter($trips, static fn (array $t): bool => $t['panel'] !== null && !CwReference::panel()[$t['panel']][1]));
        if ($old !== []) {
            $warn[] = ['code' => 'OLD_PANEL', 'title' => 'Kontraktor bukan lagi panel',
                'text' => count($old) . ' trip oleh ' . CwReference::panel()[$old[0]['panel']][0] . ', yang tidak lagi dalam panel MBSA (' . $rowsOf($old) . ').'];
        }

        // For information
        $outsideNamed = array_values(array_filter($trips, static fn (array $t): bool => $t['source'] === 'LUAR' && $t['remark'] !== ''));
        if ($outsideNamed !== []) {
            $notes[] = count($outsideNamed) . ' trip luar Shah Alam ada nama syarikat (contohnya "' . $outsideNamed[0]['remark'] . '"); dikira sebagai luar Shah Alam.';
        }
        $areas = [];
        foreach ($trips as $t) {
            $areas[$t['plate']][$t['area']] = true;
        }
        $mixed = count(array_filter($areas, static fn (array $a): bool => count($a) > 1));
        if ($mixed > 0) {
            $notes[] = "{$mixed} daripada " . count($areas) . ' kenderaan membawa sisa dari lebih satu kawasan dalam bulan ini.';
        }
        $quiet = [];
        $days  = (int) date('t', strtotime($ym . '-01'));
        for ($d = 1; $d <= $days; $d++) {
            $date = sprintf('%s-%02d', $ym, $d);
            if (!isset($totals['days'][$date]) && date('w', strtotime($date)) !== '0' && $date < date('Y-m-d')) {
                $quiet[] = (int) $d;
            }
        }
        if ($quiet !== []) {
            $notes[] = 'Tiada trip pada hari bekerja: ' . implode(', ', $quiet) . ' ' . cwMonthName($ym) . '.';
        }

        return ['trips' => $trips, 'totals' => $totals, 'warnings' => $warn, 'notes' => $notes];
    }
}
