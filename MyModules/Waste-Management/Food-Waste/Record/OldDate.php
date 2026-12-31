<?php
declare(strict_types=1);

/**
 * OldDate: ask the user to confirm a date far in the past (usually a wrong year or month).
 *
 * Old records may still be entered, so the date is not refused: the user ticks "Ya, ... betul".
 * The tick sends the date it was given for, so it does not count for another date.
 * The field is Record/OldDateField.php; the page script is modules/fw-old-date.js.
 */

/** A date more than this many days ago must be confirmed. */
const FW_OLD_DATE_DAYS = 30;

/** How far back the live checks on the Collection and Receipt forms look; older dates are checked on save. */
const FW_FORM_HINT_DAYS = 120;

if (!function_exists('fwFormHintSince')) {
    /** The first date the page's live checks cover: FW_FORM_HINT_DAYS ago, or an older date being edited. */
    function fwFormHintSince(string $alsoDate = ''): string
    {
        $since = date('Y-m-d', strtotime('-' . FW_FORM_HINT_DAYS . ' days'));

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $alsoDate) === 1 && $alsoDate < $since ? $alsoDate : $since;
    }
}

if (!function_exists('fwDaysAgo')) {
    /** How many days before $today this date was. */
    function fwDaysAgo(string $date, string $today): int
    {
        return (int) date_diff(date_create($date), date_create($today))->format('%r%a');
    }
}

if (!function_exists('fwOldDateAsk')) {
    /** Must this valid date be confirmed? $was = the date the record already has ('' for a new one). */
    function fwOldDateAsk(string $date, string $today, string $was = ''): bool
    {
        return $date !== $was && fwDaysAgo($date, $today) > FW_OLD_DATE_DAYS;
    }
}

if (!function_exists('fwOldDateCheck')) {
    /**
     * @param  string $confirmed the posted 'tarikh_lama': the date that was ticked as right
     * @return string|null the message to show, or null when the date is recent or confirmed
     */
    function fwOldDateCheck(string $date, string $today, string $confirmed, string $was = ''): ?string
    {
        if (!fwOldDateAsk($date, $today, $was) || $confirmed === $date) {
            return null;
        }

        return sprintf('Tarikh %s ialah %d hari yang lalu. Semak tahun dan bulan. Jika betul, tandakan di bawah tarikh.',
            fwDate('d M Y', $date), fwDaysAgo($date, $today));
    }
}
