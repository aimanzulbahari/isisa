<?php
declare(strict_types=1);

/**
 * ReferenceController: the logic of "Senarai Rujukan" (Reference.php) of Sisa Binaan.
 *
 * The administrator (SUPERADMIN, ADMIN) manages, without a new release (see CwReference.php and CwAccount.php):
 *   - the limits used to check McSynergy's trip file; a reason is required for every change;
 *   - the MBSA panel contractors: name, other spellings seen in REMARKS, on or off the panel;
 *   - the areas: name, spellings seen in DESTINATION, and whether the area is in Shah Alam
 *     (chosen when the area is added, because it decides the source of every trip);
 *   - which portal accounts belong to McSynergy (they submit the monthly report).
 * Waste types are shown only: they are the rows of committee paper section J.
 * Items are never deleted, so trips already kept keep their name. Everyone else may look only.
 *
 * GET shows the page. POST does one action (field "tindakan") and ALWAYS redirects back.
 * Flash messages show only fixed text, numbers and list names, never free text as HTML.
 *
 * Every change is saved in the tables with an audit row (CwReference, CwAccount); the change
 * history on the page reads those audit rows.
 */

require_once dirname(__DIR__) . '/Shared/Figures.php';

const CW_REF_NAME_MAX     = 100;
const CW_REF_SPELLING_MAX = 60;
const CW_REF_SPELLINGS    = 15;   // spellings per item
const CW_REF_NOTE_MAX     = 500;
const CW_REF_LISTS        = ['panel' => 'Panel Kontraktor MBSA', 'areas' => 'Kawasan', 'limits' => 'Had Semakan Fail Trip', 'accounts' => 'Akaun McSynergy'];

if (!function_exists('handleCwReference')) {
    /** Saved trips (cw_trip, not removed) that use each item. @return array{panel:array<string,int>,areas:array<string,int>} */
    function cwReferenceUses(): array
    {
        return CwReport::tripUses();
    }

    /** The name from the form, checked against the other items of the list. [name, error] */
    function cwReferenceName(string $list, string $exceptCode): array
    {
        $name = is_string($_POST['nama'] ?? null) ? trim((string) preg_replace('/\s+/u', ' ', $_POST['nama'])) : '';
        if (mb_strlen($name) < 2 || mb_strlen($name) > CW_REF_NAME_MAX) {
            return [$name, sprintf('Nama mesti antara 2 dan %d aksara.', CW_REF_NAME_MAX)];
        }
        $items = $list === 'areas' ? CwReference::areas() : CwReference::panel();
        foreach ($items as $code => [$other]) {
            if ($code !== $exceptCode && CwReference::key($other) === CwReference::key($name)) {
                return [$name, 'Nama ini sudah ada dalam senarai.'];
            }
        }

        return [$name, null];
    }

    /**
     * The spellings from the form (one per comma or line), in the form the file is compared in.
     * A spelling used by another item of the same list is refused, so a text has one meaning.
     *
     * @return array{0:list<string>,1:?string}
     */
    function cwReferenceSpellings(string $list, string $exceptCode): array
    {
        $raw   = is_string($_POST['ejaan'] ?? null) ? $_POST['ejaan'] : '';
        $parts = array_values(array_unique(array_filter(array_map([CwReference::class, 'key'], preg_split('/[,\n]+/', $raw) ?: []), static fn (string $s): bool => $s !== '')));
        if (count($parts) > CW_REF_SPELLINGS) {
            return [$parts, sprintf('Maksimum %d ejaan bagi satu item.', CW_REF_SPELLINGS)];
        }
        $taken = $list === 'areas' ? CwReference::areaSpellings() : CwReference::panelAliases();
        $names = array_map(static fn (array $x): string => $x[0], $list === 'areas' ? CwReference::areas() : CwReference::panel());
        foreach ($parts as $p) {
            if (mb_strlen($p) < 2 || mb_strlen($p) > CW_REF_SPELLING_MAX) {
                return [$parts, sprintf('Setiap ejaan mesti antara 2 dan %d aksara.', CW_REF_SPELLING_MAX)];
            }
            if (isset($taken[$p]) && $taken[$p] !== $exceptCode) {
                return [$parts, sprintf('Ejaan "%s" sudah digunakan oleh %s.', $p, $names[$taken[$p]] ?? $taken[$p])];
            }
        }

        return [$parts, null];
    }

    /** Do one action and redirect back. */
    function cwReferenceSave(): never
    {
        $self = routeUrl('waste-construction-reference');
        if (cwActor()['key'] !== 'ADMIN') {
            setFlash('error', 'Hanya pentadbir boleh mengubah senarai rujukan.');
            redirect($self, 303);
        }
        $action = is_string($_POST['tindakan'] ?? null) ? $_POST['tindakan'] : '';
        $list   = is_string($_POST['senarai'] ?? null) && in_array($_POST['senarai'], ['panel', 'areas'], true) ? $_POST['senarai'] : '';
        $code   = is_string($_POST['kod'] ?? null) ? $_POST['kod'] : '';
        $fail   = static function (string $message, string $anchor, string $field = '') use ($self): never {
            $_SESSION['cw_ref_old'] = ['form' => $anchor, 'post' => array_intersect_key($_POST, array_flip(['nama', 'ejaan', 'dalam', 'had', 'nota', 'kod']))];
            if ($field !== '') {
                $_SESSION['cw_error_field'] = $field; // ditanda pada halaman oleh Shared/FlashAlert.php
            }
            setFlash('error', $message);
            redirect($self . '#' . $anchor, 303);
        };

        switch ($action) {
            case 'LIMITS':
                $values  = [];
                $changes = [];
                $wrong   = [];   // every limit out of range, reported together: field => message
                foreach (CwReference::limitRows() as $key => ['label' => $label, 'min' => $min, 'max' => $max, 'unit' => $unit]) {
                    $v = is_string($_POST['had'][$key] ?? null) ? trim($_POST['had'][$key]) : '';
                    if (preg_match('/^\d{1,6}$/', $v) !== 1 || (int) $v < $min || (int) $v > $max) {
                        $wrong["had[{$key}]"] = sprintf('%s mesti nombor bulat antara %s dan %s.', $label, number_format($min), number_format($max));
                        continue;
                    }
                    $values[$key] = (int) $v;
                    if ((int) $v !== CwReference::limit($key)) {
                        $changes[$key] = $label . ' ' . number_format(CwReference::limit($key)) . ' → ' . number_format((int) $v) . ($unit === '%' ? '%' : ' ' . $unit);
                    }
                }
                if ($wrong !== []) {
                    $fail(implode(' ', $wrong), 'had', implode(' ', array_keys($wrong)));
                }
                if ($values['TRIP_KG_MIN'] >= $values['TRIP_KG_MAX']) {
                    $fail('Berat minimum mesti kurang daripada berat maksimum.', 'had', 'had[TRIP_KG_MIN] had[TRIP_KG_MAX]');
                }
                if ($changes === []) {
                    $fail('Tiada had yang diubah.', 'had');
                }
                $note = is_string($_POST['nota'] ?? null) ? trim($_POST['nota']) : '';
                if (mb_strlen($note) < 5 || mb_strlen($note) > CW_REF_NOTE_MAX) {
                    $fail(sprintf('Sebab perubahan mesti antara 5 dan %d aksara.', CW_REF_NOTE_MAX), 'had', 'nota');
                }
                CwReference::setLimits($values, $changes, $note);
                setFlash('success', 'Had semakan disimpan. Ia digunakan bagi fail trip yang dimuat naik selepas ini.');
                redirect($self . '#had', 303);

            case 'ADD':
                if ($list === '') {
                    break;
                }
                $anchor = 'senarai-' . $list;
                $newId                = $list === 'panel' ? 'refPanelNew' : 'refAreaNew'; // kotak dalam borang Tambah (Reference.php)
                [$name, $error]       = cwReferenceName($list, '');
                $error !== null && $fail($error, $anchor, '#' . $newId);
                $new                  = CwReference::newCode($list);
                [$spellings, $error]  = cwReferenceSpellings($list, $new);
                $error !== null && $fail($error, $anchor, '#' . $newId . 'Sp');
                $inside = $list === 'areas' && ($_POST['dalam'] ?? '') === '1';
                CwReference::addItem($list, $name, $spellings, $list === 'areas' ? $inside : true,
                    '"' . $name . '" ditambah' . ($list === 'areas' ? ($inside ? ' (dalam Shah Alam)' : ' (luar Shah Alam)') : ''));
                setFlash('success', CW_REF_LISTS[$list] . ': item baharu ditambah.');
                redirect($self . '#' . $anchor, 303);

            case 'SAVE':
                $items = $list === 'areas' ? CwReference::areas() : ($list === 'panel' ? CwReference::panel() : []);
                if (!isset($items[$code])) {
                    break;
                }
                $anchor = 'ref-' . $list . '-' . $code;
                $old    = $items[$code][0];
                $name   = $old;
                if (!($list === 'areas' && CwReference::isFixedArea($code))) {
                    [$name, $error] = cwReferenceName($list, $code);
                    $error !== null && $fail($error, $anchor, 'nama');
                }
                [$spellings, $error] = cwReferenceSpellings($list, $code);
                $error !== null && $fail($error, $anchor, 'ejaan');
                $before  = CwReference::spellingsOf($list, $code);
                $changes = [];
                if ($name !== $old) {
                    $changes[] = 'nama "' . $old . '" → "' . $name . '"';
                }
                if ($spellings !== $before) {
                    $changes[] = 'ejaan: ' . ($spellings === [] ? '(tiada)' : implode(', ', $spellings));
                }
                if ($changes === []) {
                    $fail('Tiada perubahan pada item ini.', $anchor);
                }
                CwReference::updateItem($list, $code, $name, $spellings, $old . ': ' . implode('; ', $changes));
                setFlash('success', CW_REF_LISTS[$list] . ': perubahan disimpan.');
                redirect($self . '#' . $anchor, 303);

            case 'TOGGLE':
                $panel = CwReference::panel();
                if ($list !== 'panel' || !isset($panel[$code]) || $code === 'MBSA') {
                    break;
                }
                [$name, $active] = $panel[$code];
                CwReference::setPanelActive($code, !$active, '"' . $name . '" ' . ($active ? 'dikeluarkan daripada panel' : 'dimasukkan semula ke dalam panel'));
                setFlash('success', $active ? 'Kontraktor ditanda bukan lagi panel. Trip lama kekal.' : 'Kontraktor dimasukkan semula ke dalam panel.');
                redirect($self . '#ref-panel-' . $code, 303);

            case 'ACCOUNT':
                $accounts = CwAccount::candidates();
                $user     = is_string($_POST['pengguna'] ?? null) && ctype_digit($_POST['pengguna']) ? (int) $_POST['pengguna'] : 0;
                if (!isset($accounts[$user])) {
                    break;
                }
                $on = ($_POST['paut'] ?? '') === '1';
                if ($on === $accounts[$user]['linked']) {
                    setFlash('info', 'Tiada perubahan: akaun ini ' . ($on ? 'sudah' : 'belum') . ' dipaut kepada ' . CwReport::OPERATOR . '.');
                    redirect($self . '#akaun-mcs', 303);
                }
                try {
                    CwAccount::link($user, $on, $accounts[$user]['name'] . ' ' . ($on ? 'dipaut kepada ' : 'tidak lagi dipaut kepada ') . CwReport::OPERATOR);
                } catch (DomainException) {
                    setFlash('error', 'Akaun ini dipaut kepada syarikat lain. Buang pautan itu dahulu dalam modul berkenaan.');
                    redirect($self . '#akaun-mcs', 303);
                }
                setFlash('success', $on ? 'Akaun dipaut. Ia kini boleh menghantar laporan bulanan sebagai ' . CwReport::OPERATOR . '.' : 'Pautan akaun dibuang. Ia tidak lagi boleh menghantar laporan.');
                redirect($self . '#akaun-mcs', 303);
        }

        setFlash('error', 'Tindakan tidak sah.');
        redirect($self, 303);
    }

    /** @return array<string,mixed> */
    function handleCwReference(): array
    {
        requireAuth();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (isset($_POST['cuba_sebagai'])) {
                cwHandleTry(routeUrl('waste-construction-reference'));
            }
            cwReferenceSave();
        }
        $old = $_SESSION['cw_ref_old'] ?? null;
        unset($_SESSION['cw_ref_old']);

        $typeSpellings = [];
        foreach (CwReference::TYPE_SPELLINGS as $text => $code) {
            $typeSpellings[$code][] = $text;
        }

        return [
            'self'     => routeUrl('waste-construction-reference'),
            'mayEdit'  => cwActor()['key'] === 'ADMIN',
            'limits'   => CwReference::limitRows(),
            'accounts' => CwAccount::candidates(),
            'panel'    => CwReference::panel(),
            'areas'    => CwReference::areas(),
            'types'    => CwReference::TYPES,
            'typeSpellings' => $typeSpellings,
            'uses'     => cwReferenceUses(),
            'log'      => CwReference::log(),
            'old'      => is_array($old) ? $old : ['form' => '', 'post' => []],
            'flash'    => pullFlash(),
        ];
    }
}
