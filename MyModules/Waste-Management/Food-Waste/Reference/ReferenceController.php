<?php
declare(strict_types=1);

/**
 * ReferenceController: the logic of the "Senarai Rujukan" page (Reference.php), URS D13.
 *
 * The administrator (SUPERADMIN, ADMIN) manages, without a new release:
 *   - the limits used by the checks (beza penerimaan, julat kadar hasil, tarikh akhir hantar,
 *     berat luar biasa); a reason is required for every change;
 *   - three lists used by the forms: Jenis Premis, Sebab Ditolak, Jenis Pemohon. An item can be
 *     added, renamed, switched off or on again. Items are never deleted, so old records keep
 *     their label; a switched-off item is only no longer offered in new forms;
 *   - which zone each supervisor's account (role REVIEWER) reviews (Review/ZoneData.php).
 *
 * GET  shows the page. POST does one action (field "tindakan") and ALWAYS redirects back.
 * Flash messages show only fixed text and numbers, never what was typed (toastr shows HTML).
 *
 * Changes are saved in the tables (Reference/ReferenceData.php), each with an audit() row. How many
 * records use an item still counts the sample receipts, collections, composting batches and
 * requests for the lists those pages use (until they use their tables, phase 3 and 5).
 */

// The pages that use the lists (each loads Reference/ReferenceData.php)
require_once dirname(__DIR__) . '/Access.php';
require_once dirname(__DIR__) . '/Request/RequestData.php';
require_once dirname(__DIR__) . '/Composting/CompostingData.php';
require_once dirname(__DIR__) . '/Collection/CollectionData.php';
require_once dirname(__DIR__) . '/Review/ZoneData.php';

const FW_REFERENCE_LABEL_MAX = 100;
const FW_REFERENCE_NOTE_MAX  = 500;
const FW_REFERENCE_CAPACITY_MIN = 100;     // kg a vehicle can carry
const FW_REFERENCE_CAPACITY_MAX = 20000;

if (!function_exists('fwReferenceUses')) {
    /**
     * How many records use each item of a list (switching off an item does not change them).
     *
     * @return array<string,int> code => count
     */
    function fwReferenceUses(string $list): array
    {
        $count = [];
        if ($list === 'premise_type') {
            foreach (FwPremiseData::rows() as $r) {
                $count[$r['type']] = ($count[$r['type']] ?? 0) + 1;
            }
        } elseif ($list === 'reject_reason') {
            foreach (FwReceiptData::rows() as $r) {
                foreach ((array) ($r['reasons'] ?? []) as $code) {
                    $count[$code] = ($count[$code] ?? 0) + 1;
                }
            }
        } elseif ($list === 'centre_staff') {
            foreach (FwReceiptData::rows() as $r) {
                $count[$r['staff']] = ($count[$r['staff']] ?? 0) + 1;
            }
        } elseif ($list === 'applicant_type') {
            foreach (FwRequestData::rows() as $r) {
                $count[$r['applicant_type']] = ($count[$r['applicant_type']] ?? 0) + 1;
            }
        }

        return $count;
    }
}

if (!function_exists('fwReferenceLabel')) {
    /** A label from the form: one line, trimmed. Returns [label, error or null]. */
    function fwReferenceLabel(array $items, string $exceptCode = ''): array
    {
        $label = is_string($_POST['nama'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $_POST['nama']) ?? '') : '';
        if (mb_strlen($label) < 2 || mb_strlen($label) > FW_REFERENCE_LABEL_MAX) {
            return [$label, sprintf('Nama mesti antara 2 dan %d aksara.', FW_REFERENCE_LABEL_MAX)];
        }
        foreach ($items as $code => $i) {
            if ($code !== $exceptCode && mb_strtolower($i['label']) === mb_strtolower($label)) {
                return [$label, 'Nama ini sudah ada dalam senarai. Hidupkan semula item yang sama jika ia dimatikan.'];
            }
        }

        return [$label, null];
    }
}

if (!function_exists('fwReferenceCode')) {
    /** A new code from the label: CAPITALS_AND_UNDERSCORES, unique in the list. */
    function fwReferenceCode(string $label, array $items): string
    {
        $base = strtoupper(trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $label) ?: $label), '_'));
        $base = substr($base !== '' ? $base : 'ITEM', 0, 26);
        $code = $base;
        for ($n = 2; isset($items[$code]); $n++) {
            $code = $base . '_' . $n;
        }

        return $code;
    }
}

if (!function_exists('fwReferenceSaveSettings')) {
    /** Checks and saves the limits. Returns the message to show. */
    function fwReferenceSaveSettings(): array
    {
        $now    = FwReferenceData::settings();
        $values = [];
        foreach (FwReferenceData::SETTINGS as $key => [$label, , $min, $max]) {
            $raw = is_string($_POST['had'][$key] ?? null) ? trim($_POST['had'][$key]) : '';
            if (!preg_match('/^\d{1,3}$/', $raw) || (int) $raw < $min || (int) $raw > $max) {
                return ['error', sprintf('%s mesti nombor bulat antara %d dan %d.', $label, $min, $max), $_POST];
            }
            $values[$key] = (int) $raw;
        }
        if ($values['YIELD_MIN_PCT'] >= $values['YIELD_MAX_PCT']) {
            return ['error', 'Julat kadar hasil: nilai minimum mesti kurang daripada maksimum.', $_POST];
        }

        $changed = array_diff_assoc($values, $now);
        if ($changed === []) {
            return ['info', 'Tiada had yang berubah.', null];
        }

        $note = is_string($_POST['nota'] ?? null) ? str_replace("\r\n", "\n", trim($_POST['nota'])) : '';
        if (mb_strlen($note) < 5) {
            return ['error', 'Nyatakan sebab perubahan (sekurang-kurangnya 5 aksara).', $_POST];
        }

        $parts = [];
        foreach ($changed as $key => $value) {
            [$label, , , , $unit] = FwReferenceData::SETTINGS[$key];
            $unit    = in_array($unit, ['%', '×'], true) ? $unit : ' ' . $unit;
            $parts[] = sprintf('%s: %d%s kepada %d%s', $label, $now[$key], $unit, $value, $unit);
        }
        FwReferenceData::setSettings($changed, implode('; ', $parts), mb_substr($note, 0, FW_REFERENCE_NOTE_MAX));

        return ['success', sprintf('%d had dikemas kini untuk rekod bertarikh hari ini dan seterusnya. Rekod dan laporan lama tidak berubah.', count($changed)), null];
    }
}

if (!function_exists('fwReferenceSaveItem')) {
    /** Adds, renames or switches an item. Returns [type, message, old input or null]. */
    function fwReferenceSaveItem(string $action): array
    {
        $list = is_string($_POST['senarai'] ?? null) ? $_POST['senarai'] : '';
        if (!isset(FwReferenceData::LISTS[$list])) {
            return ['error', 'Senarai tidak dikenali.', null];
        }
        $title = FwReferenceData::LISTS[$list][0];
        $items = FwReferenceData::items($list);
        $code  = is_string($_POST['kod'] ?? null) ? $_POST['kod'] : '';

        if ($action === 'ADD') {
            [$label, $error] = fwReferenceLabel($items);
            if ($error !== null) {
                return ['error', $title . ': ' . $error, ['senarai' => $list, 'nama' => $label]];
            }
            FwReferenceData::setItem($list, fwReferenceCode($label, $items), ['label' => $label, 'active' => true, 'added' => true], 'Ditambah: ' . $label);

            return ['success', $title . ': item baharu ditambah dan kini ditawarkan dalam borang.', null];
        }

        if (!isset($items[$code])) {
            return ['error', 'Item tidak dijumpai.', null];
        }
        $item = $items[$code];

        if ($action === 'RENAME') {
            [$label, $error] = fwReferenceLabel($items, $code);
            if ($error !== null) {
                return ['error', $title . ': ' . $error, null];
            }
            if ($label === $item['label']) {
                return ['info', 'Nama tidak berubah.', null];
            }
            FwReferenceData::setItem($list, $code, ['label' => $label], sprintf('Dinamakan semula: %s kepada %s', $item['label'], $label));

            return ['success', $title . ': nama dikemas kini. Rekod lama turut memaparkan nama baharu.', null];
        }

        // TOGGLE
        if ($code === 'OTHERS') {
            return ['error', '"Lain-lain" tidak boleh dimatikan: borang memerlukannya untuk jenis yang tiada dalam senarai.', null];
        }
        if ($item['active']) {
            $left = array_filter($items, static fn (array $i, string $c): bool => $i['active'] && $c !== $code && $c !== 'OTHERS', ARRAY_FILTER_USE_BOTH);
            if ($left === []) {
                return ['error', $title . ': sekurang-kurangnya satu item' . (isset($items['OTHERS']) ? ' selain Lain-lain' : '') . ' mesti aktif.', null];
            }
        }
        FwReferenceData::setItem($list, $code, ['active' => !$item['active']], ($item['active'] ? 'Dimatikan: ' : 'Dihidupkan semula: ') . $item['label']);

        return ['success', $item['active']
            ? $title . ': item dimatikan. Ia tidak lagi ditawarkan dalam borang baharu; rekod lama kekal.'
            : $title . ': item dihidupkan semula.', null];
    }
}

if (!function_exists('fwReferenceRecords')) {
    /** Every vehicle or machine (RECORDS), active or not. */
    function fwReferenceRecords(string $kind): array
    {
        return $kind === 'vehicle' ? FwCollectionData::vehicles() : FwCompostingData::machines();
    }
}

if (!function_exists('fwReferenceRecordUses')) {
    /** How many records use each vehicle or machine. @return array<string,int> */
    function fwReferenceRecordUses(string $kind): array
    {
        $count = [];
        $rows  = $kind === 'vehicle' ? FwCollectionData::rows() : FwCompostingData::rows();
        $field = $kind === 'vehicle' ? 'vehicle' : 'machine';
        foreach ($rows as $r) {
            $count[(string) $r[$field]] = ($count[(string) $r[$field]] ?? 0) + 1;
        }

        return $count;
    }
}

if (!function_exists('fwReferenceVehicleFields')) {
    /** The type and capacity typed for a vehicle. Returns [values, error or null]. */
    function fwReferenceVehicleFields(): array
    {
        $type     = is_string($_POST['jenis'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $_POST['jenis']) ?? '') : '';
        $capacity = is_string($_POST['kapasiti'] ?? null) ? trim($_POST['kapasiti']) : '';
        if (mb_strlen($type) < 2 || mb_strlen($type) > 50) {
            return [['type' => $type, 'capacity_kg' => $capacity], 'Jenis kenderaan mesti antara 2 dan 50 aksara.'];
        }
        if (!preg_match('/^\d{1,5}$/', $capacity) || (int) $capacity < FW_REFERENCE_CAPACITY_MIN || (int) $capacity > FW_REFERENCE_CAPACITY_MAX) {
            return [['type' => $type, 'capacity_kg' => $capacity], sprintf('Kapasiti mesti nombor bulat antara %s dan %s kg.', number_format(FW_REFERENCE_CAPACITY_MIN), number_format(FW_REFERENCE_CAPACITY_MAX))];
        }

        return [['type' => $type, 'capacity_kg' => (int) $capacity], null];
    }
}

if (!function_exists('fwReferenceSaveRecord')) {
    /** Adds, changes or switches a vehicle or a machine. Returns [type, message, old input or null]. */
    function fwReferenceSaveRecord(string $action): array
    {
        $kind = is_string($_POST['jenis_rekod'] ?? null) ? $_POST['jenis_rekod'] : '';
        if (!isset(FwReferenceData::RECORDS[$kind])) {
            return ['error', 'Senarai tidak dikenali.', null];
        }
        $title   = FwReferenceData::RECORDS[$kind][0];
        $records = fwReferenceRecords($kind);
        $code    = is_string($_POST['kod'] ?? null) ? strtoupper(trim(preg_replace('/\s+/', ' ', $_POST['kod']) ?? '')) : '';
        $old     = ['jenis_rekod' => $kind, 'kod' => $code] + array_intersect_key($_POST, array_flip(['jenis', 'kapasiti', 'pemilik']));

        if ($action === 'ADD_RECORD') {
            $pattern = $kind === 'vehicle' ? '/^[A-Z]{1,3} ?\d{1,4} ?[A-Z]{0,2}$/' : '/^[A-Z0-9][A-Z0-9-]{1,9}$/';
            if (!preg_match($pattern, $code)) {
                return ['error', $title . ': ' . ($kind === 'vehicle' ? 'No. pendaftaran tidak sah, contohnya BPK 4821.' : 'Kod mesin 2 hingga 10 huruf atau nombor, contohnya M11.'), $old];
            }
            foreach (array_keys($records) as $existing) {
                if (str_replace(' ', '', (string) $existing) === str_replace(' ', '', $code)) {
                    return ['error', $title . ': ' . $existing . ' sudah ada dalam senarai. Hidupkan semula jika ia dimatikan.', $old];
                }
            }
            if ($kind === 'vehicle') {
                $owner = is_string($_POST['pemilik'] ?? null) ? $_POST['pemilik'] : '';
                if (!array_key_exists($owner, FwReferenceData::contractors())) {
                    return ['error', $title . ': sila pilih kontraktor.', $old];
                }
                [$values, $error] = fwReferenceVehicleFields();
                if ($error !== null) {
                    return ['error', $title . ': ' . $error, $old];
                }
                FwReferenceData::setRecord($kind, $code, ['contractor' => $owner] + $values + ['active' => true, 'added' => true],
                    sprintf('Ditambah: %s (%s, %s, %s kg)', $code, FwReferenceData::contractors()[$owner], $values['type'], number_format($values['capacity_kg'])));

                return ['success', $title . ': ' . $code . ' ditambah dan kini ditawarkan kepada ' . FwReferenceData::contractors()[$owner] . '.', null];
            }
            $centre = is_string($_POST['pusat'] ?? null) ? $_POST['pusat'] : '';
            if (!array_key_exists($centre, FwReferenceData::centres())) {
                return ['error', $title . ': sila pilih pusat kompos.', $old + ['pusat' => $centre]];
            }
            FwReferenceData::setRecord($kind, $code, ['centre' => $centre, 'active' => true, 'added' => true], sprintf('Ditambah: %s di %s', $code, FwReferenceData::centres()[$centre]));

            return ['success', $title . ': ' . $code . ' ditambah di ' . FwReferenceData::centres()[$centre] . '.', null];
        }

        if (!isset($records[$code])) {
            return ['error', 'Rekod tidak dijumpai.', null];
        }
        $record = $records[$code];

        if ($action === 'EDIT_RECORD') {
            if ($kind !== 'vehicle') {
                return ['error', 'Kod mesin tidak boleh diubah.', null];
            }
            [$values, $error] = fwReferenceVehicleFields();
            if ($error !== null) {
                return ['error', $title . ' ' . $code . ': ' . $error, null];
            }
            $changes = [];
            if ($values['type'] !== $record['type']) {
                $changes[] = sprintf('jenis %s kepada %s', $record['type'], $values['type']);
            }
            if ($values['capacity_kg'] !== (int) $record['capacity_kg']) {
                $changes[] = sprintf('kapasiti %s kepada %s kg', number_format((int) $record['capacity_kg']), number_format($values['capacity_kg']));
            }
            if ($changes === []) {
                return ['info', 'Tiada perubahan.', null];
            }
            FwReferenceData::setRecord($kind, $code, $values, 'Dikemas kini: ' . $code . ', ' . implode(', ', $changes));

            return ['success', $title . ' ' . $code . ' dikemas kini. Kapasiti baharu digunakan untuk semakan berat seterusnya.', null];
        }

        // TOGGLE_RECORD: the forms need at least one active vehicle per contractor and one machine per centre
        $group = $kind === 'vehicle' ? 'contractor' : 'centre';
        if ($record['active']) {
            $left = array_filter($records, static fn (array $r, string $c): bool => $r['active'] && $c !== $code && $r[$group] === $record[$group], ARRAY_FILTER_USE_BOTH);
            if ($left === []) {
                $name = $kind === 'vehicle' ? FwReferenceData::contractors()[$record['contractor']] ?? $record['contractor'] : FwReferenceData::centres()[$record['centre']] ?? $record['centre'];
                return ['error', sprintf('%s: %s ialah %s terakhir yang aktif bagi %s. Tambah yang baharu dahulu.', $title, $code, $kind === 'vehicle' ? 'kenderaan' : 'mesin', $name), null];
            }
        }
        FwReferenceData::setRecord($kind, $code, ['active' => !$record['active']], ($record['active'] ? 'Dimatikan: ' : 'Dihidupkan semula: ') . $code);

        return ['success', $record['active']
            ? $title . ': ' . $code . ' dimatikan. Ia tidak lagi ditawarkan dalam borang baharu; rekod lama kekal.'
            : $title . ': ' . $code . ' dihidupkan semula.', null];
    }
}

if (!function_exists('fwReferenceSaveSupervisor')) {
    /** Links a supervisor's account to a zone, or unlinks it. Returns [type, message, old input or null]. */
    function fwReferenceSaveSupervisor(): array
    {
        $userId = filter_var($_POST['pengguna'] ?? '', FILTER_VALIDATE_INT) ?: 0;
        $zone   = is_string($_POST['zon'] ?? null) ? $_POST['zon'] : '';
        $people = FwZoneData::supervisors();

        if (!isset($people[$userId])) {
            return ['error', 'Penyelia Zon: akaun tidak dijumpai atau bukan akaun Penyemak.', null];
        }
        if ($zone !== '' && !isset(FwZoneData::all()[$zone])) {
            return ['error', 'Penyelia Zon: zon tidak dikenali.', null];
        }
        $person = $people[$userId];
        if (($person['zone'] ?? '') === $zone) {
            return ['info', 'Penyelia Zon: tiada perubahan.', null];
        }

        $what = $zone === ''
            ? $person['name'] . ' tidak lagi menyemak mana-mana zon'
            : $person['name'] . ' menyemak ' . FwZoneData::name($zone) . ($person['zone'] !== null ? ' (sebelum ini ' . FwZoneData::name($person['zone']) . ')' : '');
        FwZoneData::link($userId, $zone === '' ? null : $zone, $what);

        return ['success', 'Penyelia Zon: ' . $what . '.', null];
    }
}

if (!function_exists('handleFwReference')) {
    /**
     * @return array<string,mixed>
     */
    function handleFwReference(): array
    {
        fwRequireAccess();
        if (!isAdmin()) {
            setFlash('error', 'Senarai Rujukan hanya untuk Pentadbir.');
            redirect(routeUrl('waste-food-premise'), 303);
        }
        $self = routeUrl('waste-food-reference');

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $action = is_string($_POST['tindakan'] ?? null) ? $_POST['tindakan'] : '';
            [$type, $message, $old] = match ($action) {
                'SETTINGS'               => fwReferenceSaveSettings(),
                'ADD', 'RENAME', 'TOGGLE' => fwReferenceSaveItem($action),
                'ADD_RECORD', 'EDIT_RECORD', 'TOGGLE_RECORD' => fwReferenceSaveRecord($action),
                'SUPERVISOR'             => fwReferenceSaveSupervisor(),
                default                  => ['error', 'Tindakan tidak dikenali.', null],
            };
            setFlash($type, $message);
            if ($old !== null) {
                $_SESSION['fw_reference_old'] = ['action' => $action] + array_intersect_key($old, array_flip(['had', 'nota', 'senarai', 'nama', 'jenis_rekod', 'kod', 'jenis', 'kapasiti', 'pemilik', 'pusat']));
            }
            $anchor = match (true) {
                $action === 'SETTINGS' => '#had',
                $action === 'SUPERVISOR' => '#penyelia-zon',
                is_string($_POST['senarai'] ?? null) && isset(FwReferenceData::LISTS[$_POST['senarai']]) => '#senarai-' . $_POST['senarai'],
                is_string($_POST['jenis_rekod'] ?? null) && isset(FwReferenceData::RECORDS[$_POST['jenis_rekod']]) => '#senarai-' . $_POST['jenis_rekod'],
                default => '',
            };
            redirect($self . $anchor, 303);
        }

        // ---------- Show the page ----------
        $old = $_SESSION['fw_reference_old'] ?? [];
        unset($_SESSION['fw_reference_old']);

        $lists = [];
        foreach (FwReferenceData::LISTS as $key => $about) {
            $lists[$key] = [
                'title'  => $about[0],
                'usedIn' => $about[1],
                'advice' => $about[2] ?? '',
                'items'  => FwReferenceData::items($key),
                'uses'   => fwReferenceUses($key),
                'newLabel' => ($old['action'] ?? '') === 'ADD' && ($old['senarai'] ?? '') === $key ? (string) ($old['nama'] ?? '') : '',
            ];
        }

        $records = [];
        foreach (FwReferenceData::RECORDS as $kind => $about) {
            $records[$kind] = [
                'title'  => $about[0],
                'usedIn' => $about[1],
                'advice' => $about[2],
                'items'  => fwReferenceRecords($kind),
                'uses'   => fwReferenceRecordUses($kind),
                'old'    => ($old['action'] ?? '') === 'ADD_RECORD' && ($old['jenis_rekod'] ?? '') === $kind ? $old : [],
            ];
        }

        // Zones a supervisor can be given: those with compost centres, and any zone already given
        $people = FwZoneData::supervisors();
        $zoneOptions = FwZoneData::withCentres();
        foreach ($people as $person) {
            if ($person['zone'] !== null && !isset($zoneOptions[$person['zone']])) {
                $zoneOptions[$person['zone']] = FwZoneData::name($person['zone']);
            }
        }
        ksort($zoneOptions);
        $centresByZone = array_map(static fn (array $c): string => implode(', ', array_keys($c)), FwZoneData::centresByZone());

        return [
            'self'     => $self,
            'supervisors' => $people,
            'zoneOptions' => $zoneOptions,
            'zoneCentres' => $centresByZone,
            'records'  => $records,
            'contractors' => FwReferenceData::contractors(),
            'centres'  => FwReferenceData::centres(),
            'capacity' => [FW_REFERENCE_CAPACITY_MIN, FW_REFERENCE_CAPACITY_MAX],
            'settings' => FwReferenceData::SETTINGS,
            'values'   => ($old['action'] ?? '') === 'SETTINGS' && is_array($old['had'] ?? null) ? array_filter($old['had'], 'is_string') + FwReferenceData::settings() : FwReferenceData::settings(),
            'note'     => ($old['action'] ?? '') === 'SETTINGS' && is_string($old['nota'] ?? null) ? $old['nota'] : '',
            'lists'    => $lists,
            'log'      => FwReferenceData::log(),
            'flash'    => pullFlash(),
        ];
    }
}
