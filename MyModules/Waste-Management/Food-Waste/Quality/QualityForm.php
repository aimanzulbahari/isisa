<?php
declare(strict_types=1);

/**
 * QualityForm: what the "Rekod Ujian Kualiti" (New) and "Sunting Ujian Kualiti" (Edit) pages share:
 * reading the form, its checks, the values to store and the lab report upload.
 *
 * Checks: centre from the list; sample date valid and not in the future; result date valid, not
 * before the sample date and not in the future; lab name given; every result optional, a number in
 * its range with at most 2 decimals; at least one result or a lab report; Lulus or Gagal chosen;
 * Lulus refused when a result is outside its MS 1517 limit (Quality/QualityData.php). The report
 * must be a PDF of at most the portal's upload size (app.upload.max_size).
 *
 * Flash messages show only values from fixed lists and numbers, never what was typed
 * (toastr shows messages as HTML).
 */

require_once dirname(__DIR__) . '/Record/RecordPages.php';   // also loads Access, the date text and Quality/QualityData.php
require_once dirname(__DIR__) . '/Record/FieldError.php';

/** Results as Lulus / Gagal: code => [label, badge]. */
const FW_QUALITY_OUTCOMES = [
    'LULUS' => ['Lulus', 'success'],
    'GAGAL' => ['Gagal', 'danger'],
];

if (!function_exists('fwQualityRead')) {
    /**
     * Read the form fields (names in BM, as in the form).
     *
     * @return array<string,string>
     */
    function fwQualityRead(): array
    {
        $field = static fn (string $key, int $max): string => is_string($_POST[$key] ?? null) ? mb_substr(trim($_POST[$key]), 0, $max) : '';

        $data = [
            'pusat_kompos'     => $field('pusat_kompos', 10),
            'tarikh_sampel'    => $field('tarikh_sampel', 10),
            'tarikh_keputusan' => $field('tarikh_keputusan', 10),
            'makmal'           => preg_replace('/\s+/u', ' ', $field('makmal', 150)) ?? '',
            'keputusan'        => $field('keputusan', 5),
        ];
        foreach (array_keys(FwQualityData::RESULTS) as $key) {
            $data[$key] = str_replace(',', '.', $field($key, 10));   // "28,5" as typed on some phones
        }

        return $data;
    }
}

if (!function_exists('fwQualityDateOk')) {
    function fwQualityDateOk(string $date): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $d !== false && $d->format('Y-m-d') === $date;
    }
}

if (!function_exists('fwQualityCheck')) {
    /**
     * Check the form.
     *
     * @param array<string,string> $centres  code => name
     * @param bool                 $hasReport a lab report is attached, or kept from before
     * @return string|null the message to show, or null when everything is valid
     */
    function fwQualityCheck(array $data, array $centres, string $today, bool $hasReport): ?string
    {
        if (($missing = fwMissing($data, ['pusat_kompos' => 'Pusat Kompos', 'tarikh_sampel' => 'Tarikh Sampel', 'tarikh_keputusan' => 'Tarikh Keputusan', 'makmal' => 'Makmal', 'keputusan' => 'Keputusan Ujian'])) !== null) {
            return $missing;
        }
        if (!array_key_exists($data['pusat_kompos'], $centres)) {
            return fwFieldError('pusat_kompos', 'Sila pilih pusat kompos.');
        }
        if (!fwQualityDateOk($data['tarikh_sampel']) || $data['tarikh_sampel'] > $today) {
            return fwFieldError('tarikh_sampel', 'Sila pilih tarikh sampel yang sah (bukan tarikh akan datang).');
        }
        if (!fwQualityDateOk($data['tarikh_keputusan']) || $data['tarikh_keputusan'] > $today) {
            return fwFieldError('tarikh_keputusan', 'Sila pilih tarikh keputusan yang sah (bukan tarikh akan datang).');
        }
        if ($data['tarikh_keputusan'] < $data['tarikh_sampel']) {
            return fwFieldError('tarikh_keputusan', 'Tarikh keputusan tidak boleh sebelum tarikh sampel.');
        }
        if ($data['makmal'] === '') {
            return fwFieldError('makmal', 'Sila nyatakan makmal yang membuat ujian.');
        }

        $any = false;
        foreach (FwQualityData::RESULTS as $key => [$label, $unit, $min, $max]) {
            if ($data[$key] === '') {
                continue;
            }
            if (preg_match('/^\d+(\.\d{1,2})?$/', $data[$key]) !== 1 || (float) $data[$key] < $min || (float) $data[$key] > $max) {
                return fwFieldError($key, sprintf('%s mesti nombor antara %s dan %s%s, dengan paling banyak 2 titik perpuluhan.', $label, FwQualityData::number((float) $min), FwQualityData::number((float) $max), $unit));
            }
            $any = true;
        }
        if (!$any && !$hasReport) {
            return 'Masukkan sekurang-kurangnya satu keputusan ujian, atau lampirkan laporan makmal.';
        }

        if (!isset(FW_QUALITY_OUTCOMES[$data['keputusan']])) {
            return fwFieldError('keputusan', 'Sila pilih keputusan ujian: Lulus atau Gagal.');
        }
        if ($data['keputusan'] === 'LULUS') {
            $outside = FwQualityData::outside(fwQualityResults($data), $data['tarikh_sampel']);
            if ($outside !== []) {
                return fwFieldError((string) (array_search($outside[0], array_map(static fn (array $r): string => $r[0], FwQualityData::RESULTS), true) ?: 'keputusan'), sprintf('Tidak boleh ditanda Lulus: %s di luar had piawaian MS 1517. Semak semula nilai yang dimasukkan, atau pilih Gagal.', mb_strtolower(implode(' dan ', $outside))));
            }
        }

        return null;
    }
}

if (!function_exists('fwQualityResults')) {
    /** The results typed in the form: field => number, or null when left empty. */
    function fwQualityResults(array $data): array
    {
        $out = [];
        foreach (array_keys(FwQualityData::RESULTS) as $key) {
            $out[$key] = $data[$key] === '' ? null : round((float) $data[$key], 2);
        }

        return $out;
    }
}

if (!function_exists('fwQualityValues')) {
    /** The values to store (without the report, which the page adds). */
    function fwQualityValues(array $data): array
    {
        return [
            'centre'      => $data['pusat_kompos'],
            'sample_date' => $data['tarikh_sampel'],
            'result_date' => $data['tarikh_keputusan'],
            'lab'         => $data['makmal'],
        ] + fwQualityResults($data) + [
            'passed'      => $data['keputusan'] === 'LULUS' ? 1 : 0,
        ];
    }
}

if (!function_exists('fwQualityFormData')) {
    /** A stored test as form fields: the reverse of fwQualityValues(). */
    function fwQualityFormData(array $row): array
    {
        $out = [
            'pusat_kompos'     => (string) $row['centre'],
            'tarikh_sampel'    => (string) $row['sample_date'],
            'tarikh_keputusan' => (string) $row['result_date'],
            'makmal'           => (string) $row['lab'],
            'keputusan'        => $row['passed'] ? 'LULUS' : 'GAGAL',
        ];
        foreach (array_keys(FwQualityData::RESULTS) as $key) {
            $out[$key] = $row[$key] === null ? '' : FwQualityData::number($row[$key]);
        }

        return $out;
    }
}

if (!function_exists('fwQualityUpload')) {
    /**
     * Check the uploaded lab report, if any.
     *
     * @return array{0:?array{name:string,tmp:string},1:?string} file, message
     */
    function fwQualityUpload(): array
    {
        $f = $_FILES['laporan'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        $maxBytes = (int) config('app.upload.max_size');
        $maxText  = number_format($maxBytes / 1024 / 1024) . ' MB';
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || (int) ($f['size'] ?? 0) > $maxBytes) {
            return [null, "Laporan makmal melebihi {$maxText}."];
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            return [null, 'Laporan makmal tidak dapat dimuat naik. Sila cuba lagi.'];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $f['tmp_name']);
        if ($mime !== 'application/pdf' || getFileExtension((string) $f['name']) !== 'pdf') {
            return [null, 'Laporan makmal mesti fail PDF.'];
        }
        $name = mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '_', basename((string) $f['name'])) ?? 'laporan.pdf', -120);

        return [['name' => $name, 'tmp' => (string) $f['tmp_name']], null];
    }
}

if (!function_exists('fwQualityDetails')) {
    /**
     * The fields of a test as text, in the order of its form (also kept in "Perjalanan Rekod").
     *
     * @return array<string,string> label => value
     */
    function fwQualityDetails(array $r): array
    {
        $out = [
            'Pusat Kompos'     => FwReferenceData::centres()[$r['centre']] ?? '-',
            'Tarikh Sampel'    => fwReviewDateText((string) $r['sample_date']),
            'Tarikh Keputusan' => $r['result_date'] === '' ? '-' : fwReviewDateText((string) $r['result_date']),
            'Makmal'           => (string) $r['lab'],
        ];
        foreach (FwQualityData::RESULTS as $key => [$label, $unit]) {
            $out[$label] = $r[$key] === null ? '-' : FwQualityData::number($r[$key]) . $unit;
        }

        return $out + [
            'Keputusan'        => FW_QUALITY_OUTCOMES[$r['passed'] ? 'LULUS' : 'GAGAL'][0],
            'Laporan Makmal'   => $r['report'] === null ? '-' : FwQualityData::reportName($r['report']),
        ];
    }
}

if (!function_exists('fwQualityChoices')) {
    /** The choices of the form. */
    function fwQualityChoices(): array
    {
        return [
            'centres'  => FwReferenceData::centres(),
            'outcomes' => array_map(static fn (array $o): string => $o[0], FW_QUALITY_OUTCOMES),
            'limits'   => array_map(static fn (string $f): string => FwQualityData::limitText($f), array_combine(array_keys(FwQualityData::RESULTS), array_keys(FwQualityData::RESULTS))),
            'maxMb'    => number_format((int) config('app.upload.max_size') / 1024 / 1024),
        ];
    }
}
