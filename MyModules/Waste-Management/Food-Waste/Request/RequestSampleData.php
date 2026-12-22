<?php
declare(strict_types=1);

/**
 * FwRequestSampleData: TEMPORARY stand-in for the database of the Permohonan Kompos pages (URS C6).
 *
 * Until fw_compost_request exists (draft in D:\MySISA\db-sisa-makanan), the models read these
 * sample records. Communities, community gardens and councillors (MPP) ask for compost:
 *   Mohon   (REQUEST_NEW)  the request is recorded;
 *   Hantar  (REQUEST_SENT) a compost centre is chosen and the compost is being prepared or sent;
 *   Selesai (REQUEST_DONE) the compost was handed over: a free distribution is recorded in
 *                          Stok & Agihan automatically, so the centre's stock goes down (C6.6).
 *
 * The sample requests follow the module mockup. The two completed ones are the free distributions
 * STK-2026-0210 and STK-2026-0216 in Stock/StockSampleData.php.
 *
 * Records added with the form, and changes to records, are kept in the session only ($_SESSION).
 *
 * WHEN THE TABLE IS READY: rewrite the models (List, New, RecordModel) as SQL queries with the same
 * method names and return shapes, then delete this file.
 */

require_once dirname(__DIR__) . '/Stock/StockSampleData.php';

final class FwRequestSampleData
{
    private const SESSION_KEY = 'fw_request_sample';

    /** Applicant types (ref_fw_applicant_type, C6.2). code => label */
    public const APPLICANT_TYPES = [
        'COMMUNITY'        => 'Komuniti',
        'COMMUNITY_GARDEN' => 'Kebun komuniti',
        'MPP'              => 'Ahli Majlis (MPP)',
        'OTHERS'           => 'Lain-lain',
    ];

    /** Statuses (C6.6). code => [label, badge] */
    public const STATUSES = [
        'REQUEST_NEW'  => ['Mohon', 'warning'],
        'REQUEST_SENT' => ['Hantar', 'info'],
        'REQUEST_DONE' => ['Selesai', 'success'],
    ];

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $fixed = null;

    private static function fixedRows(): array
    {
        if (self::$fixed !== null) {
            return self::$fixed;
        }

        $request = static fn (string $no, string $date, string $name, string $type, float $kg, string $needed, string $memo, string $status, array $extra = []): array => $extra + [
            'reference_no'    => $no,
            'date'            => $date,
            'applicant'       => $name,
            'applicant_type'  => $type,
            'applicant_other' => '',
            'quantity_kg'     => $kg,
            'needed_date'     => $needed,
            'memo'            => $memo,
            'note'            => '',
            'centre'          => '',
            'status'          => $status,
            'stock_no'        => '',
            'delivered_kg'    => null,
            'delivered_date'  => '',
        ];

        return self::$fixed = [
            $request('MHN-2026-0009', '2026-11-03', 'Kebun komuniti Seksyen 8', 'COMMUNITY_GARDEN', 40.00, '2026-11-07', 'Memo kebun komuniti Seksyen 8', 'REQUEST_DONE',
                ['centre' => 'PK01', 'stock_no' => 'STK-2026-0210', 'delivered_kg' => 40.00, 'delivered_date' => '2026-11-07']),
            $request('MHN-2026-0010', '2026-11-05', 'Kebun Komuniti Surau Al Husna (Seksyen 20)', 'COMMUNITY_GARDEN', 25.00, '2026-11-12', '', 'REQUEST_DONE',
                ['centre' => 'PK03', 'stock_no' => 'STK-2026-0216', 'delivered_kg' => 25.00, 'delivered_date' => '2026-11-12']),
            $request('MHN-2026-0011', '2026-11-10', 'MPP Zon 4', 'MPP', 60.00, '2026-11-20', 'Surat MPP Zon 4', 'REQUEST_SENT', ['centre' => 'PK01']),
            $request('MHN-2026-0012', '2026-11-13', 'Persatuan Penduduk Seksyen 13', 'COMMUNITY', 30.00, '2026-11-22', '', 'REQUEST_NEW'),
            $request('MHN-2026-0013', '2026-11-15', 'Kebun komuniti Seksyen 20', 'COMMUNITY_GARDEN', 20.00, '2026-11-25', 'Memo kebun komuniti Seksyen 20', 'REQUEST_NEW'),
        ];
    }

    /** All requests: the sample ones, then the ones recorded in this session, with this session's changes. */
    public static function rows(): array
    {
        $added = $_SESSION[self::SESSION_KEY] ?? [];

        return array_map([FwRecordSampleData::class, 'apply'], array_merge(self::fixedRows(), is_array($added) ? $added : []));
    }

    /** Labels of every applicant type, as renamed on "Senarai Rujukan" (also switched-off ones). */
    public static function typeLabels(): array
    {
        return FwReferenceSampleData::labels('applicant_type', self::APPLICANT_TYPES);
    }

    /** Applicant types offered in the form: the active ones, plus $keep (the type of a request being edited). */
    public static function typeOptions(array $keep = []): array
    {
        return FwReferenceSampleData::active('applicant_type', self::APPLICANT_TYPES, $keep);
    }

    /** The applicant type as text (with what was typed for "Lain-lain"). */
    public static function typeText(array $r): string
    {
        $label = self::typeLabels()[$r['applicant_type']] ?? '-';

        return $r['applicant_type'] === 'OTHERS' && $r['applicant_other'] !== '' ? $label . ' (' . $r['applicant_other'] . ')' : $label;
    }

    /**
     * Compost each centre has promised: requests at Hantar, not handed over yet. $except = a request
     * to leave out (what is promised to the others).
     *
     * @return array<string,float> centre => kg
     */
    public static function promised(string $except = ''): array
    {
        $kg = array_fill_keys(array_keys(FwPremiseSampleData::CENTRES), 0.0);
        foreach (self::rows() as $r) {
            if ($r['status'] === 'REQUEST_SENT' && isset($kg[$r['centre']]) && $r['reference_no'] !== $except) {
                $kg[$r['centre']] = round($kg[$r['centre']] + (float) $r['quantity_kg'], 2);
            }
        }

        return $kg;
    }

    public static function nextReferenceNo(): string
    {
        $max = 0;
        foreach (self::rows() as $row) {
            $max = max($max, (int) substr((string) $row['reference_no'], 9));
        }

        return sprintf('MHN-%s-%04d', date('Y'), $max + 1);
    }

    /** Keep a new request in the session. Returns its reference number. */
    public static function add(array $data): string
    {
        $refNo = self::nextReferenceNo();
        $_SESSION[self::SESSION_KEY][] = $data + ['reference_no' => $refNo];

        return $refNo;
    }
}
