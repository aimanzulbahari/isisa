<?php
declare(strict_types=1);

/**
 * RecordPages: what the Lihat and Sunting pages of Premis, Pengkomposan, Stok & Agihan,
 * Permohonan Kompos and Ujian Kualiti share.
 * These records are not reviewed by the supervisors, so a change counts as soon as it is saved.
 *
 * Who may change a record: the person who recorded it, or an administrator (fwEditBlock() in
 * Review/ReviewRules.php). Every edit needs a note; the old and new values are kept in
 * "Perjalanan Rekod" on the Lihat page (URS D3). A form that was opened before somebody else
 * changed the record is refused.
 *
 * $area is the route of the area's list, for example 'waste-food-premise'. Its Lihat and Sunting
 * pages are $area . '-view' and $area . '-edit'.
 *
 * Every record has '_table' and '_id': its changes are saved by its data class (fwRecordStore())
 * with the history in the audits table (Record/RecordLog.php).
 */

require_once dirname(__DIR__) . '/Access.php';
require_once __DIR__ . '/RecordLog.php';
require_once dirname(__DIR__) . '/Premise/PremiseData.php';
require_once dirname(__DIR__) . '/Request/RequestData.php';   // also loads Stock and Composting
require_once dirname(__DIR__) . '/Quality/QualityData.php';
require_once dirname(__DIR__) . '/Review/EditRecord.php';
require_once dirname(__DIR__) . '/Report/ReportChanges.php';

if (!function_exists('fwRecordField')) {
    /** A posted text field, trimmed. */
    function fwRecordField(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }
}

if (!function_exists('fwRecordOpen')) {
    /**
     * The record in ?id=. Goes back to the list with a message when it does not exist.
     *
     * @param callable $find reference number => record or null
     */
    function fwRecordOpen(string $area, callable $find): array
    {
        fwRequireAccess();

        $row = $find(is_string($_GET['id'] ?? null) ? $_GET['id'] : '');
        if ($row === null) {
            setFlash('error', 'Rekod tidak dijumpai.');
            redirect(routeUrl($area), 303);
        }

        return $row;
    }
}

if (!function_exists('fwRecordAllow')) {
    /** Goes back to the Lihat page with a message when this user may not change the record. */
    function fwRecordAllow(string $area, array $row): void
    {
        $block = fwEditBlock((string) currentRole(), (int) currentUserId(), $row);
        if ($block !== null) {
            setFlash('error', $block);
            redirect(routeUrl($area . '-view', ['id' => $row['reference_no']]), 303);
        }
    }
}

if (!function_exists('fwRecordFresh')) {
    /** Goes back to $url with a message when somebody changed the record after this form was opened. */
    function fwRecordFresh(string $url, array $row): void
    {
        if (!fwRecordIsCurrent($row, fwRecordField('versi'))) {
            setFlash('error', FW_RECORD_CHANGED . ' Perubahan anda belum disimpan.');
            redirect($url, 303);
        }
    }
}

if (!function_exists('fwRecordStore')) {
    /** The method that saves a change to a record of this table: (row, history entry) => void. */
    function fwRecordStore(string $table): callable
    {
        return match ($table) {
            'fw_premise'         => [FwPremiseData::class, 'update'],
            'fw_composting'      => [FwCompostingData::class, 'update'],
            'fw_stock_movement'  => [FwStockData::class, 'update'],
            'fw_compost_request' => [FwRequestData::class, 'update'],
            'fw_quality_test'    => [FwQualityData::class, 'update'],
        };
    }
}

if (!function_exists('fwRecordLog')) {
    /** The changes of a record, oldest first, from the audits table. */
    function fwRecordLog(array $row): array
    {
        return FwRecordLog::of($row);
    }
}

if (!function_exists('fwRecordSave')) {
    /**
     * Save a change that has passed every check.
     *
     * A database record: UPDATE and audit('UPDATED', ...) in one transaction (fwRecordStore()).
     *
     * @param string              $action  EDIT, APPROVE, OUTPUT, REWEIGH, STATUS, SEND, DONE or STOCK
     * @param array<string,mixed> $values  only the fields that change
     * @param callable            $details record => its fields as text (label => value), to keep old and new
     */
    function fwRecordSave(array $row, string $action, array $values, callable $details, string $note = ''): void
    {
        $entry = [
            'action'    => $action,
            'values'    => $values,
            'old'       => array_intersect_key($row, $values),
            'changes'   => fwDetailChanges($details($row), $details(array_replace($row, $values))),
            'note'      => $note,
            'at'        => date('Y-m-d H:i'),
            'user_id'   => (int) currentUserId(),
            'user_name' => userDisplayName(),
            'title'     => isAdmin() ? 'Pentadbir' : '',
        ];
        fwRecordStore((string) $row['_table'])($row, $entry);
    }
}

if (!function_exists('fwRecordSaveEdit')) {
    /**
     * Handle the POST of a Sunting form, after the page has checked its own fields.
     *
     * @param array<string,mixed> $data    the form fields as typed (shown again when saving is refused)
     * @param string|null         $error   the message when a field is wrong
     * @param array<string,mixed> $values  the values to store ([] when $error is set)
     * @param callable            $details record => its fields as text (label => value)
     * @param callable|null       $after   called after saving, to tell the user what else the edit changed
     */
    function fwRecordSaveEdit(string $area, array $row, array $data, ?string $error, array $values, callable $details, ?callable $after = null): never
    {
        $id   = (string) $row['reference_no'];
        $here = routeUrl($area . '-edit', ['id' => $id]);
        $note = str_replace("\r\n", "\n", fwRecordField('nota_pembetulan'));
        fwRecordFresh($here, $row);

        $changed = $error === null ? fwEditChanged($row, $values) : [];
        $error ??= fwEditCheck($row, $changed, $note);
        if ($error !== null) {
            fwEditRefuse($here, $error, $id, $data, $note);
        }

        // The edit and what it changes elsewhere (a request's delivered weight) are saved together
        try {
            FwReferenceData::transaction(static function () use ($row, $changed, $details, $note, $id, $after): void {
                fwRecordSave($row, 'EDIT', $changed, $details, $note);
                setFlash('success', "Perubahan pada {$id} disimpan.");
                if ($after !== null) {
                    $after();
                }
            });
        } catch (FwStockShortage $e) {
            fwEditRefuse($here, $e->getMessage(), $id, $data, $note);
        }
        if (isset(FW_REPORT_AREAS[$area])) {
            fwReportEditMessage(FW_REPORT_AREAS[$area], $row, $changed);
        }
        redirect(routeUrl($area . '-view', ['id' => $id]), 303);
    }
}

if (!function_exists('fwRecordEditView')) {
    /**
     * What every Sunting page shows around its fields (same keys as fwEditView()).
     *
     * @param  array<string,mixed> $formData the record as form fields
     * @param  string[]            $notices  what to know before editing
     * @return array<string,mixed>
     */
    function fwRecordEditView(string $area, array $row, array $formData, array $notices): array
    {
        $id  = (string) $row['reference_no'];
        $old = fwEditOld($id);
        if (isset(FW_REPORT_AREAS[$area]) && ($notice = fwReportEditNotice(FW_REPORT_AREAS[$area], $row)) !== null) {
            $notices[] = $notice;
        }

        return [
            'id'       => $id,
            'refNo'    => $id,
            'refHelp'  => 'ID tidak berubah.',
            'today'    => date('Y-m-d'),
            'old'      => $old['data'] + $formData,
            'note'     => $old['note'],
            'noteHelp' => 'Nota ini disimpan dalam Perjalanan Rekod.',
            'resend'   => false,
            'version'  => (string) $row['version'],
            'returned' => null,
            'notices'  => $notices,
            'postUrl'  => routeUrl($area . '-edit', ['id' => $id]),
            'backUrl'  => routeUrl($area . '-view', ['id' => $id]),
            'flash'    => pullFlash(),
        ];
    }
}

if (!function_exists('fwRecordTimeline')) {
    /**
     * "Perjalanan Rekod": how the record started, this session's changes, then the steps to come.
     *
     * @param array<int,array{0:array{0:string,1:string,2:string},1:string,2:string}> $start each [look, date ('' = not known), who]
     * @param string[]                                                                $steps steps still to come
     * @return array<int,array<string,mixed>> for Record/Timeline.php
     */
    function fwRecordTimeline(array $row, array $start, array $steps = []): array
    {
        $looks = [
            'EDIT'    => ['info', 'bi-pencil', 'Disunting'],
            'APPROVE' => ['success', 'bi-check-lg', 'Permohonan diluluskan'],
            'OUTPUT'  => ['success', 'bi-box-arrow-up', 'Kompos keluar direkod'],
            'REWEIGH' => ['info', 'bi-arrow-repeat', 'Berat sisa dikemas kini ikut penerimaan'],
            'STATUS'  => ['success', 'bi-arrow-right', 'Status dikemas kini'],
            'SEND'    => ['info', 'bi-truck', 'Hantar: pusat pembekal dipilih'],
            'DONE'    => ['success', 'bi-check2-circle', 'Selesai: kompos diserahkan'],
            'STOCK'   => ['info', 'bi-arrow-repeat', 'Dikemas kini ikut rekod stok'],
        ];

        $out = [];
        foreach ($start as [$look, $at, $who]) {
            $out[] = fwTimelineDone($look, ['at' => $at, 'who' => $who, 'note' => '', 'changes' => []]);
        }
        foreach (fwRecordLog($row) as $entry) {
            $out[] = fwTimelineDone($looks[$entry['action']], ['who' => implode(' · ', array_filter([$entry['title'], $entry['user_name']]))] + $entry);
        }

        return array_merge($out, fwTimelineWaiting($steps));
    }
}

if (!function_exists('fwRecordView')) {
    /**
     * What every Lihat page needs around its own data.
     *
     * @return array<string,mixed> mayEdit = this user may change the record
     */
    function fwRecordView(string $area, array $row, string $listName): array
    {
        $id = (string) $row['reference_no'];

        return [
            'id'       => $id,
            'listUrl'  => routeUrl($area),
            'listName' => $listName,
            'postUrl'  => routeUrl($area . '-view', ['id' => $id]),
            'editUrl'  => routeUrl($area . '-edit', ['id' => $id]),
            'mayEdit'  => fwCanEdit($row),
            'version'  => (string) $row['version'],
            'flash'    => pullFlash(),
        ];
    }
}
