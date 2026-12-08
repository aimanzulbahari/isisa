<?php
declare(strict_types=1);

/**
 * EditRecord: what the two Sunting pages (Collection/Edit and Receipt/Edit) share: opening the
 * record, finding what changed, the required note, and saving. The rules are in ReviewRules.php.
 *
 * Saving an edit (URS D3):
 *   not "Disahkan" yet   the record goes back to "Dalam Semakan" and is reviewed again from level 1
 *   already "Disahkan"   only the administrator; it stays "Disahkan"
 * Both keep the old and new values and the note in "Perjalanan Rekod" on the record page.
 */

require_once __DIR__ . '/ReviewModel.php';
require_once __DIR__ . '/ReviewDetails.php';

/** Record type => [route of its Sunting page, route of its record page, route of its list] */
const FW_EDIT_ROUTES = [
    'COLLECTION' => ['waste-food-collection-edit', 'waste-food-collection-view', 'waste-food-collection'],
    'RECEIPT'    => ['waste-food-receipt-edit', 'waste-food-receipt-view', 'waste-food-receipt'],
];

if (!function_exists('fwEditOpen')) {
    /** The record in ?id=. Goes back with a message when it does not exist or this user may not edit it. */
    function fwEditOpen(string $type): array
    {
        requireAuth();
        [, $viewRoute, $listRoute] = FW_EDIT_ROUTES[$type];

        $id  = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
        $row = FwReviewModel::find($id);
        if ($row === null || $row['type'] !== $type) {
            setFlash('error', 'Rekod tidak dijumpai.');
            redirect(routeUrl($listRoute), 303);
        }

        $block = fwEditBlock((string) currentRole(), (int) currentUserId(), $row);
        if ($block !== null) {
            setFlash('error', $block);
            redirect(routeUrl($viewRoute, ['id' => $id]), 303);
        }

        return $row;
    }
}

if (!function_exists('fwEditChanged')) {
    /** Only the values that differ from the record now. */
    function fwEditChanged(array $row, array $values): array
    {
        // A text box sends its line breaks as \r\n
        $same = static fn (mixed $v): mixed => is_string($v) ? str_replace("\r\n", "\n", $v) : $v;

        return array_filter($values, static fn (mixed $v, string $key): bool => $same($v) !== $same($row[$key]), ARRAY_FILTER_USE_BOTH);
    }
}

if (!function_exists('fwEditChanges')) {
    /**
     * The changed fields as text, for "Perjalanan Rekod".
     *
     * @return array<int,array{label:string,from:string,to:string}>
     */
    function fwEditChanges(array $row, array $changed): array
    {
        $before = fwReviewDetails($row);
        $after  = fwReviewDetails(FwReviewModel::withValues($row, $changed));

        $out = [];
        foreach ($before as $label => $from) {
            if ($from !== $after[$label]) {
                $out[] = ['label' => $label, 'from' => $from, 'to' => $after[$label]];
            }
        }

        return $out;
    }
}

if (!function_exists('fwEditCheck')) {
    /**
     * Check the note, and that there is something to save. A returned record may be sent back
     * without changes: the note then explains why the values are right.
     *
     * @return string|null the message to show, or null when everything is valid
     */
    function fwEditCheck(array $row, array $changed, string $note): ?string
    {
        if ($changed === [] && $row['status'] !== 'NEEDS_CORRECTION') {
            return 'Tiada perubahan untuk disimpan.';
        }
        if ($note === '') {
            return 'Sila nyatakan apa yang diubah dan sebabnya.';
        }
        if (mb_strlen($note) > FW_REVIEW_NOTE_MAX) {
            return 'Nota tidak boleh melebihi ' . FW_REVIEW_NOTE_MAX . ' aksara.';
        }

        return null;
    }
}

if (!function_exists('fwEditSave')) {
    /**
     * Handle the form POST, after the page has checked its own fields.
     *
     * @param array<string,mixed>  $data   the form fields as typed (shown again when saving is refused)
     * @param string|null          $error  the message when a field is wrong
     * @param array<string,mixed>  $values the values to store ([] when $error is set)
     */
    function fwEditSave(array $row, array $data, ?string $error, array $values): never
    {
        [$editRoute, $viewRoute] = FW_EDIT_ROUTES[$row['type']];
        $id   = (string) $row['reference_no'];
        $read = static fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        $note = str_replace("\r\n", "\n", $read('nota_pembetulan'));

        // Somebody else acted on this record in the meantime: show the new values, not what was typed
        if (!fwRecordIsCurrent($row, $read('versi'))) {
            setFlash('error', FW_RECORD_CHANGED . ' Perubahan anda belum disimpan.');
            redirect(routeUrl($editRoute, ['id' => $id]), 303);
        }

        $changed = $error === null ? fwEditChanged($row, $values) : [];
        $error ??= fwEditCheck($row, $changed, $note);
        if ($error !== null) {
            setFlash('error', $error);
            $_SESSION['fw_edit_old'] = ['id' => $id, 'data' => $data, 'note' => mb_substr($note, 0, FW_REVIEW_NOTE_MAX)];
            redirect(routeUrl($editRoute, ['id' => $id]), 303);
        }

        FwReviewModel::saveEdit($row, $changed, fwEditChanges($row, $changed), $note, (int) currentUserId(), userDisplayName(), isAdmin() ? 'Pentadbir' : '');

        setFlash('success', $row['status'] === 'VERIFIED'
            ? "{$id} diubah dan kekal Disahkan."
            : "{$id} dihantar semula untuk semakan penyelia zon.");
        redirect(routeUrl($viewRoute, ['id' => $id]), 303);
    }
}

if (!function_exists('fwEditView')) {
    /**
     * What both Sunting pages show around their fields.
     *
     * @param  array<string,mixed> $formData the record as form fields
     * @return array<string,mixed>
     */
    function fwEditView(array $row, array $formData): array
    {
        [$editRoute, $viewRoute] = FW_EDIT_ROUTES[$row['type']];
        $id = (string) $row['reference_no'];

        // What was typed before (only after a refused save of this same record)
        $old = $_SESSION['fw_edit_old'] ?? [];
        unset($_SESSION['fw_edit_old']);
        $old = is_array($old) && ($old['id'] ?? '') === $id ? $old : [];

        $returned = null;
        $notices  = [];
        if ($row['status'] === 'NEEDS_CORRECTION') {
            foreach (FwReviewModel::history($row) as $event) {
                $returned = $event['action'] === 'RETURN' ? $event : $returned;   // the last one
            }
        } elseif ($row['status'] === 'VERIFIED') {
            $notices[] = 'Rekod ini sudah disahkan. Sebagai pentadbir, anda boleh mengubahnya. Rekod kekal Disahkan, dan nilai lama dan baharu disimpan dalam Perjalanan Rekod.';
        } else {
            $notices[] = ($row['supported'] ? 'Rekod ini sudah disokong oleh penyelia zon.' : 'Rekod ini sedang menunggu semakan penyelia zon.')
                . ' Selepas disunting, rekod disemak semula dari awal.';
        }

        return [
            'id'       => $id,
            'refNo'    => $id,
            'refHelp'  => 'ID tidak berubah.',
            'today'    => date('Y-m-d'),
            'old'      => ($old['data'] ?? []) + $formData,
            'note'     => (string) ($old['note'] ?? ''),
            'noteHelp' => $row['status'] === 'NEEDS_CORRECTION'
                ? 'Penyemak akan membaca nota ini. Jika nilai asal sudah betul, jelaskan sebabnya di sini.'
                : 'Nota ini disimpan dalam Perjalanan Rekod.',
            'verified' => $row['status'] === 'VERIFIED',
            'version'  => (string) $row['version'],
            'returned' => $returned,
            'notices'  => $notices,
            'postUrl'  => routeUrl($editRoute, ['id' => $id]),
            'backUrl'  => routeUrl($viewRoute, ['id' => $id]),
            'flash'    => pullFlash(),
        ];
    }
}
