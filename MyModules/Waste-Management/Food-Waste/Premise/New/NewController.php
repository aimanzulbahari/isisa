<?php
declare(strict_types=1);

/**
 * NewController: the logic of the "Daftar Premis" page (New.php), URS C1.
 *
 * GET  shows the form.
 * POST reads and checks the form, saves it, then ALWAYS redirects (so a refresh does not
 *      send it again):
 *        - refused: back to the form with a message, keeping what was typed;
 *        - saved:   to "Senarai Premis" with a message showing the new ID.
 *
 * CSRF is already checked for every POST by core/includes/csrf.php.
 *
 * Saving inserts into fw_premise with a reference number from ref_no_counters and an audits
 * row (Premise/PremiseData.php).
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once __DIR__ . '/NewModel.php';
require_once dirname(__DIR__, 2) . '/Record/FieldError.php';

const FW_PREMISE_TABLE = 'fw_premise';

if (!function_exists('fwPremiseText')) {
    /** A typed text: trimmed, inner spaces squeezed, at most $max characters. */
    function fwPremiseText(mixed $value, int $max): string
    {
        $text = is_string($value) ? trim(preg_replace('/\s+/u', ' ', $value) ?? '') : '';

        return mb_substr($text, 0, $max);
    }
}

if (!function_exists('fwPremiseRead')) {
    /**
     * Read the form fields (names in BM, as in the form).
     *
     * @return array{nama_premis:string,jenis_premis:string,jenis_lain:string,seksyen:string,kontraktor:string,pusat_kompos:string,status:string}
     */
    function fwPremiseRead(): array
    {
        $code = static fn (string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';

        return [
            'nama_premis'  => fwPremiseText($_POST['nama_premis'] ?? null, 255),
            'jenis_premis' => $code('jenis_premis'),
            'jenis_lain'   => fwPremiseText($_POST['jenis_lain'] ?? null, 150),
            'seksyen'      => $code('seksyen'),
            'kontraktor'   => $code('kontraktor'),
            'pusat_kompos' => $code('pusat_kompos'),
            'status'       => $code('status'),
        ];
    }
}

if (!function_exists('fwPremiseCheck')) {
    /**
     * Check the typed values against the valid choices. $except = the premise being edited.
     *
     * @return string|null the message to show, or null when everything is valid
     */
    function fwPremiseCheck(array $data, array $choices, string $except = ''): ?string
    {
        if (($missing = fwMissing($data, ['nama_premis' => 'Nama Premis', 'jenis_premis' => 'Jenis Premis', 'seksyen' => 'Seksyen', 'kontraktor' => 'Kontraktor Kutipan', 'pusat_kompos' => 'Pusat Kompos', 'status' => 'Status'])) !== null) {
            return $missing;
        }
        return match (true) {
            $data['nama_premis'] === ''                                     => fwFieldError('nama_premis', 'Sila masukkan nama premis.'),
            !array_key_exists($data['jenis_premis'], $choices['types'])      => fwFieldError('jenis_premis', 'Sila pilih jenis premis.'),
            $data['jenis_premis'] === 'OTHERS' && $data['jenis_lain'] === '' => fwFieldError('jenis_lain', 'Sila nyatakan jenis premis (Lain-lain).'),
            !array_key_exists($data['seksyen'], $choices['sections'])       => fwFieldError('seksyen', 'Sila pilih seksyen.'),
            !array_key_exists($data['kontraktor'], $choices['contractors']) => fwFieldError('kontraktor', 'Sila pilih kontraktor kutipan.'),
            !array_key_exists($data['pusat_kompos'], $choices['centres'])   => fwFieldError('pusat_kompos', 'Sila pilih pusat kompos.'),
            !array_key_exists($data['status'], $choices['statuses'])        => fwFieldError('status', 'Sila pilih status premis.'),
            FwPremiseNewModel::nameExists($data['nama_premis'], $data['seksyen'], $except)
                => fwFieldError('nama_premis', 'Premis dengan nama ini sudah didaftarkan di seksyen yang sama.'),
            default => null,
        };
    }
}

if (!function_exists('fwPremiseValues')) {
    /** The typed values as they are stored. */
    function fwPremiseValues(array $data): array
    {
        return [
            'name'       => $data['nama_premis'],
            'type'       => $data['jenis_premis'],
            'type_other' => $data['jenis_premis'] === 'OTHERS' ? $data['jenis_lain'] : '',
            'section'    => $data['seksyen'],
            'contractor' => $data['kontraktor'],
            'centre'     => $data['pusat_kompos'],
            'status'     => $data['status'],
        ];
    }
}

if (!function_exists('fwPremiseChoices')) {
    /** The choices of the form, each code => label. */
    function fwPremiseChoices(): array
    {
        return [
            'types'       => FwPremiseNewModel::typeOptions(),
            'sections'    => FwPremiseNewModel::sectionOptions(),
            'contractors' => FwPremiseNewModel::contractorOptions(),
            'centres'     => FwPremiseNewModel::centreOptions(),
            'statuses'    => FwPremiseNewModel::statusOptions(),
        ];
    }
}

if (!function_exists('fwPremiseNewStatuses')) {
    /** The statuses a new premise may start with. Only an administrator approves (C1.8), so for others it starts as "Dimohon". */
    function fwPremiseNewStatuses(array $statuses): array
    {
        return isAdmin() ? $statuses : array_intersect_key($statuses, ['APPLIED' => true]);
    }
}

if (!function_exists('fwPremiseFail')) {
    /** Saving was refused: keep what was typed and go back to the form. */
    function fwPremiseFail(string $message, array $data): never
    {
        setFlash('error', $message);
        $_SESSION['fw_premise_old'] = $data;

        redirect(routeUrl('waste-food-premise-new'), 303);
    }
}

if (!function_exists('fwPremiseSave')) {
    /** Handle the form POST. */
    function fwPremiseSave(array $choices): never
    {
        $data  = fwPremiseRead();
        $error = fwPremiseCheck($data, $choices);
        if ($error !== null) {
            fwPremiseFail($error, $data);
        }

        $refNo = FwPremiseNewModel::create(fwPremiseValues($data) + [
            'created_by'      => currentUserId(),   // may edit this premise later
            'created_by_name' => userDisplayName(),
            'created_at'      => date('Y-m-d H:i'),
        ]);

        setFlash('success', $data['status'] === 'APPLIED'
            ? "Permohonan premis {$refNo} direkod dan menunggu kelulusan pentadbir. Kutipan boleh direkod selepas diluluskan."
            : "Premis berjaya didaftarkan. ID Premis: {$refNo}");
        redirect(routeUrl('waste-food-premise'), 303);
    }
}

if (!function_exists('handleFwPremiseNew')) {
    /**
     * Run the "Daftar Premis" page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwPremiseNew(): array
    {
        fwRequireAccess();

        $choices = fwPremiseChoices();
        $choices['statuses'] = fwPremiseNewStatuses($choices['statuses']);

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwPremiseSave($choices);
        }

        // ---------- Normal page view ----------
        // What the user typed when the last save was refused (shown once)
        $old = $_SESSION['fw_premise_old'] ?? [];
        unset($_SESSION['fw_premise_old']);
        $old = is_array($old) ? $old : [];
        if (!isAdmin()) {
            $old['status'] = 'APPLIED';   // the only choice: already ticked
        }

        return $choices + [
            'refNo'      => FwPremiseNewModel::previewReferenceNo(),
            'refHelp'    => 'Dijana oleh sistem semasa disimpan.',
            'statusHelp' => isAdmin()
                ? 'Hanya premis Aktif boleh dipilih dalam Rekod Kutipan.'
                : 'Premis baharu menunggu kelulusan pentadbir. Kutipan boleh direkod selepas diluluskan.',
            'old'        => $old,
            'flash'      => pullFlash(),
        ];
    }
}
