<?php
declare(strict_types=1);

/**
 * DateFilter: the "Dari / Hingga" dates of a list, from the URL (?from=2026-11-01&to=2026-11-30).
 * The two boxes are in DateInputs.php. Used by the Kutipan, Penerimaan, Pengkomposan, Stok and
 * Permohonan lists.
 */

if (!function_exists('fwListDate')) {
    /** A date from the URL (Y-m-d), or '' when missing or not a real date. */
    function fwListDate(string $key): string
    {
        $value = $_GET[$key] ?? null;
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }
        [$y, $m, $d] = array_map('intval', explode('-', $value));

        return checkdate($m, $d, $y) ? $value : '';
    }
}

if (!function_exists('fwListDates')) {
    /** @return array{0:string,1:string} [from, to], each '' when not chosen, the earlier one first */
    function fwListDates(): array
    {
        $from = fwListDate('from');
        $to   = fwListDate('to');

        return $from !== '' && $to !== '' && $from > $to ? [$to, $from] : [$from, $to];   // typed the wrong way round
    }
}

if (!function_exists('fwInDates')) {
    /** Is this date inside the chosen dates? */
    function fwInDates(string $date, string $from, string $to): bool
    {
        return ($from === '' || $date >= $from) && ($to === '' || $date <= $to);
    }
}
