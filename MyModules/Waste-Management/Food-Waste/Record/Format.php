<?php
declare(strict_types=1);

/**
 * Format: how dates and percentages are written on every Sisa Makanan page, so they look the
 * same everywhere. Months are in Malay (Mac, Mei, Ogos, Okt, Dis) to match the reports.
 */

if (!function_exists('fwDate')) {
    /** A date (or date and time) as text, for example fwDate('d M Y', '2026-12-16') -> "16 Dis 2026". */
    function fwDate(string $format, int|string $at): string
    {
        $ts = is_int($at) ? $at : (strtotime($at) ?: time());

        return strtr(date($format, $ts), ['Mar' => 'Mac', 'May' => 'Mei', 'Aug' => 'Ogos', 'Oct' => 'Okt', 'Dec' => 'Dis']);
    }
}

if (!function_exists('fwPct')) {
    /** A difference as text with its sign, for example "+1.3%", "−1.6%" or "0.0%" (the same as the reports). */
    function fwPct(float $n): string
    {
        $r = round($n, 1);

        return ($r > 0 ? '+' : ($r < 0 ? "\u{2212}" : '')) . number_format(abs($n), 1) . '%';
    }
}
