<?php
declare(strict_types=1);

/**
 * FwRequestListModel: data for the "Permohonan Kompos" page (List.php).
 *
 * TEMPORARY: reads FwRequestSampleData instead of the database (fw_compost_request is still a
 * draft). Keep the method names and return shapes when rewriting them as SQL.
 */

require_once dirname(__DIR__) . '/RequestSampleData.php';

final class FwRequestListModel
{
    /** @return array<string,string> */
    public static function statusOptions(): array
    {
        return array_map(static fn (array $s): string => $s[0], FwRequestSampleData::STATUSES);
    }

    /** @return array<string,string> */
    public static function typeOptions(): array
    {
        return FwRequestSampleData::typeLabels();
    }

    /** Requests that match the search and filters. $from / $to compare the date (Y-m-d or ''). */
    private static function filtered(string $q, string $status, string $type, string $from, string $to): array
    {
        $q = mb_strtolower($q);

        return array_values(array_filter(
            FwRequestSampleData::rows(),
            static fn (array $r): bool =>
                fwInDates((string) $r['date'], $from, $to)
                && ($status === '' || $r['status'] === $status)
                && ($type === '' || $r['applicant_type'] === $type)
                && ($q === '' || str_contains(mb_strtolower(implode(' ', [
                    $r['reference_no'], $r['applicant'], $r['applicant_other'], $r['memo'], $r['stock_no'],
                ])), $q))
        ));
    }

    public static function count(string $q, string $status, string $type, string $from, string $to): int
    {
        return count(self::filtered($q, $status, $type, $from, $to));
    }

    /**
     * One page of requests: still open first (Mohon, then Hantar, by the date needed), then the
     * completed ones, newest first.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function search(string $q, string $status, string $type, string $from, string $to, int $limit, int $offset): array
    {
        $order = ['REQUEST_NEW' => 0, 'REQUEST_SENT' => 1, 'REQUEST_DONE' => 2];
        $rows  = self::filtered($q, $status, $type, $from, $to);
        usort($rows, static function (array $a, array $b) use ($order): int {
            $byStatus = $order[$a['status']] <=> $order[$b['status']];
            if ($byStatus !== 0) {
                return $byStatus;
            }

            return $a['status'] === 'REQUEST_DONE'
                ? [$b['delivered_date'], $b['reference_no']] <=> [$a['delivered_date'], $a['reference_no']]
                : [$a['needed_date'], $a['reference_no']] <=> [$b['needed_date'], $b['reference_no']];
        });

        return array_slice($rows, $offset, $limit);
    }

    /**
     * Numbers for the statistic cards.
     *
     * @return array{new:int,new_kg:float,sent:int,sent_kg:float,done:int,done_kg:float,applicants:int}
     */
    public static function stats(): array
    {
        $rows = FwRequestSampleData::rows();
        $of   = static fn (string $status): array => array_filter($rows, static fn (array $r): bool => $r['status'] === $status);
        $kg   = static fn (array $list, string $key): float => round(array_sum(array_map(static fn (array $r): float => (float) $r[$key], $list)), 2);

        return [
            'new'        => count($of('REQUEST_NEW')),
            'new_kg'     => $kg($of('REQUEST_NEW'), 'quantity_kg'),
            'sent'       => count($of('REQUEST_SENT')),
            'sent_kg'    => $kg($of('REQUEST_SENT'), 'quantity_kg'),
            'done'       => count($of('REQUEST_DONE')),
            'done_kg'    => $kg($of('REQUEST_DONE'), 'delivered_kg'),
            'applicants' => count(array_unique(array_map(static fn (array $r): string => mb_strtolower((string) $r['applicant']), $rows))),
        ];
    }
}
