<?php
declare(strict_types=1);

/**
 * ViewController: the logic of the record page (View.php) of one Kutipan or Penerimaan record.
 *
 * Three routes open the same page, so the menu and breadcrumb match where the user came from:
 *   waste-food-review-view      from Semakan. After an action, the next waiting record opens.
 *   waste-food-collection-view  "Lihat" on the Kutipan list. Stays on the same record.
 *   waste-food-receipt-view     "Lihat" on the Penerimaan list. Stays on the same record.
 *
 * Every rule is checked again here on POST (ReviewRules.php), also when the buttons were hidden.
 * A decision is refused when the record was edited or reviewed after the page was opened, so
 * nobody approves values he / she has not seen.
 */

require_once dirname(__DIR__, 2) . '/Access.php';
require_once dirname(__DIR__) . '/ReviewModel.php';
require_once dirname(__DIR__) . '/ReviewDetails.php';

/** Route => [type of record it may show ('' = both), route of its list, name of its list] */
const FW_REVIEW_VIEW_ROUTES = [
    'waste-food-review-view'     => ['', 'waste-food-review', 'Semakan'],
    'waste-food-collection-view' => ['COLLECTION', 'waste-food-collection', 'Senarai Kutipan'],
    'waste-food-receipt-view'    => ['RECEIPT', 'waste-food-receipt', 'Senarai Penerimaan'],
];

if (!function_exists('fwReviewTimeline')) {
    /**
     * The history of a record, then the steps that are still to come.
     *
     * @return array<int,array<string,mixed>> for Record/Timeline.php
     */
    function fwReviewTimeline(array $row): array
    {
        $looks = [
            'SENT'    => ['success', 'bi-send', 'Direkod dan dihantar'],
            'SUPPORT' => ['success', 'bi-check-lg', 'Disokong'],
            'VERIFY'  => ['success', 'bi-check-all', 'Disahkan'],
            'RETURN'  => ['warning', 'bi-arrow-return-left', 'Dikembalikan untuk pembetulan'],
            'EDIT'       => ['info', 'bi-pencil', 'Disunting dan dihantar semula'],
            'ADMIN_EDIT' => ['info', 'bi-pencil', 'Diubah selepas disahkan'],
            'ACKNOWLEDGE' => ['success', 'bi-hand-thumbs-up', 'Diakui oleh kontraktor'],
            'MATCH'      => ['warning', 'bi-arrow-left-right', 'Kutipan yang dibandingkan berubah'],
        ];
        $out = [];
        foreach (FwReviewModel::history($row) as $h) {
            $look = $looks[$h['action']];
            if ($h['action'] === 'EDIT' && $h['changes'] === []) {
                $look[2] = 'Dihantar semula tanpa perubahan';
            }
            if (in_array($h['action'], ['SUPPORT', 'VERIFY'], true) && $h['note'] !== '') {
                $h['note'] = 'Sebab diterima: ' . $h['note'];
            }
            $out[] = fwTimelineDone($look, $h);
        }

        $owner = $row['type'] === 'COLLECTION' ? 'kontraktor' : 'petugas pusat';
        $steps = match (fwReviewStage($row)) {
            'L1'               => ['Semakan penyelia zon', 'Pengesahan Ketua Unit'],
            'L2'               => ['Pengesahan Ketua Unit'],
            'NEEDS_CORRECTION' => ["Pembetulan oleh {$owner}", 'Semakan penyelia zon', 'Pengesahan Ketua Unit'],
            default            => [],
        };

        return array_merge($out, fwTimelineWaiting($steps));
    }
}

if (!function_exists('fwReviewEditLink')) {
    /**
     * The "Sunting Rekod" button of the record page. Not shown to somebody who can review the
     * record now: a reviewer returns a wrong record, the person who recorded it corrects it.
     *
     * @return array{url:string,main:bool,help:string}|null
     */
    function fwReviewEditLink(array $row, ?string $reviewBlock): ?array
    {
        if ($reviewBlock === null || !fwCanEdit($row)) {
            return null;
        }

        return [
            'url'  => routeUrl($row['type'] === 'COLLECTION' ? 'waste-food-collection-edit' : 'waste-food-receipt-edit', ['id' => $row['reference_no']]),
            'main' => $row['status'] === 'NEEDS_CORRECTION',
            'help' => match ($row['status']) {
                'NEEDS_CORRECTION' => 'Betulkan rekod, kemudian hantar semula untuk semakan.',
                'VERIFIED'         => 'Rekod kekal Disahkan. Nilai lama dan baharu disimpan dalam Perjalanan Rekod.',
                default            => 'Selepas disunting, rekod disemak semula dari awal.',
            },
        ];
    }
}

if (!function_exists('fwReviewSave')) {
    /** Handle the form POST: Sokong, Sahkan or Minta Pembetulan. */
    function fwReviewSave(array $reviewer, array $row, string $route): never
    {
        $read   = static fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
        $action = $read('tindakan');
        $note   = str_replace("\r\n", "\n", $read('catatan'));
        $id     = (string) $row['reference_no'];
        $here   = routeUrl($route, ['id' => $id]);

        $flagged = FwReviewModel::flags($row) !== [];
        if ($action !== 'RETURN' && !$flagged) {
            $note = '';   // nothing to explain
        }
        $error = fwRecordIsCurrent($row, $read('versi')) ? fwReviewCheck($reviewer, $row, $action, $note, $flagged) : FW_RECORD_CHANGED;
        if ($error !== null) {
            setFlash('error', $error);
            $_SESSION['fw_review_old'] = ['id' => $id, 'form' => $action === 'RETURN' ? 'RETURN' : 'APPROVE', 'catatan' => mb_substr($note, 0, FW_REVIEW_NOTE_MAX)];
            redirect($here, 303);
        }

        $next = fwQueueNext(FwReviewModel::queue($reviewer), $id);   // before saving: $id is still in the queue
        FwReviewModel::save($reviewer, $row, $action, $note);

        $done = match ($action) {
            'SUPPORT' => "{$id} disokong dan dihantar kepada Ketua Unit.",
            'VERIFY'  => "{$id} disahkan.",
            default   => "{$id} dikembalikan untuk pembetulan.",
        };
        if ($route !== 'waste-food-review-view') {
            setFlash('success', $done);
            redirect($here, 303);
        }
        setFlash('success', $done . ($next !== null ? ' Rekod seterusnya dipaparkan.' : ' Tiada lagi rekod menunggu anda.'));
        redirect($next !== null ? routeUrl($route, ['id' => $next]) : routeUrl('waste-food-review'), 303);
    }
}

if (!function_exists('fwReceiptAcknowledge')) {
    /** Handle the "Akui Penerimaan" POST. Stays on the same record. */
    function fwReceiptAcknowledge(array $row, string $route): never
    {
        $id   = (string) $row['reference_no'];
        $here = routeUrl($route, ['id' => $id]);
        $versi = is_string($_POST['versi'] ?? null) ? trim($_POST['versi']) : '';

        $error = fwRecordIsCurrent($row, $versi) ? fwAckBlock((string) currentRole(), $row) : FW_RECORD_CHANGED;
        if ($error !== null) {
            setFlash('error', $error);
            redirect($here, 303);
        }

        // Accounts are not linked to a contractor yet: SUPERADMIN tries it as the receipt's contractor
        FwReviewModel::acknowledge($row, (int) currentUserId(), userDisplayName(), $row['contractor_name'] . ' (cubaan)');
        setFlash('success', "{$id} diakui oleh {$row['contractor_name']}.");
        redirect($here, 303);
    }
}

if (!function_exists('fwReceiptAckView')) {
    /**
     * The "Pengakuan Kontraktor" box of a receipt, or null for a collection.
     *
     * @return array{done:bool,block:?string,contractor:string,weight:string,by:?string}|null
     */
    function fwReceiptAckView(array $row): ?array
    {
        if ($row['type'] !== 'RECEIPT') {
            return null;
        }
        $entry = FwReviewModel::acknowledgement($row);

        return [
            'done'       => !empty($row['acknowledged']),
            'block'      => fwAckBlock((string) currentRole(), $row),
            'contractor' => (string) $row['contractor_name'],
            'weight'     => number_format((float) $row['received_kg'], 2),
            'by'         => $entry === null ? null : fwReviewDateText((string) $entry['at']) . ' · ' . implode(' · ', array_filter([$entry['title'], $entry['user_name']])),
        ];
    }
}

if (!function_exists('handleFwReviewView')) {
    /**
     * Run the record page logic.
     *
     * @return array<string,mixed>
     */
    function handleFwReviewView(): array
    {
        $route = (string) currentRoute();
        if (!isset(FW_REVIEW_VIEW_ROUTES[$route])) {
            $route = 'waste-food-review-view';
        }
        [$type, $listRoute, $listName] = FW_REVIEW_VIEW_ROUTES[$route];

        // From Semakan: reviewers only. From a list: the same people as that list.
        if ($route === 'waste-food-review-view') {
            requireRole('SUPERADMIN', 'ADMIN', 'REVIEWER', 'APPROVER');
        } else {
            fwRequireAccess();
        }

        $id  = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
        $row = FwReviewModel::find($id);
        if ($row === null || ($type !== '' && $row['type'] !== $type)) {
            setFlash('error', 'Rekod tidak dijumpai.');
            redirect(routeUrl($listRoute), 303);
        }

        $reviewer = fwReviewer();

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (($_POST['tindakan'] ?? '') === 'ACKNOWLEDGE') {
                fwReceiptAcknowledge($row, $route);
            }
            fwReviewSave($reviewer, $row, $route);
        }

        // ---------- Normal page view ----------
        $old = $_SESSION['fw_review_old'] ?? [];
        unset($_SESSION['fw_review_old']);

        $typed = static fn (string $form): ?string =>
            is_array($old) && ($old['id'] ?? '') === $id && ($old['form'] ?? '') === $form ? (string) $old['catatan'] : null;

        $block = fwReviewBlock($reviewer, $row);
        $queue = $route === 'waste-food-review-view' ? FwReviewModel::queue($reviewer) : [];
        $pos   = array_search($id, $queue, true);
        [$stageName, $stageTone] = FwReviewModel::STAGES[fwReviewStage($row)];

        return [
            'id'        => $id,
            'type'      => FwReviewModel::TYPES[$row['type']],
            'zone'      => FwReviewSampleData::ZONES[$row['zone'] ?? ''] ?? '-',
            'stage'     => $stageName,
            'badge'     => $stageTone,
            'details'   => fwReviewDetails($row),
            'checks'    => FwReviewModel::checks($row),
            'related'   => array_map(static function (array $r): array {
                [$name, $tone] = FwReviewModel::STAGES[fwReviewStage($r)];

                return [
                    'id'     => (string) $r['reference_no'],
                    'url'    => routeUrl($r['type'] === 'COLLECTION' ? 'waste-food-collection-view' : 'waste-food-receipt-view', ['id' => $r['reference_no']]),
                    'text'   => ($r['premise_name'] ?? $r['centre_name']) . ' · ' . number_format((float) ($r['weight_kg'] ?? $r['received_kg']), 2) . ' kg',
                    'stage'  => $name,
                    'badge'  => $tone,
                ];
            }, FwReviewModel::related($row)),
            'relatedTitle' => $row['type'] === 'COLLECTION' ? 'Penerimaan di Pusat' : 'Kutipan yang Dipadankan',
            'relatedHelp'  => 'Kontraktor, pusat dan tarikh yang sama.',
            'timeline'  => fwReviewTimeline($row),
            'reviewer'  => $reviewer,
            'block'     => $block,
            'edit'      => fwReviewEditLink($row, $block),
            'ack'       => fwReceiptAckView($row),
            'version'   => (string) $row['version'],
            'flags'     => FwReviewModel::flags($row),   // red checks: approving needs a reason
            'old'       => $typed('RETURN'),
            'oldReason' => $typed('APPROVE'),
            'postUrl'   => routeUrl($route, ['id' => $id]),
            'listUrl'   => routeUrl($listRoute),
            'listName'  => $listName,
            'queue'     => $pos === false ? null : [
                'now'   => $pos + 1,
                'total' => count($queue),
                'prev'  => $pos > 0 ? routeUrl($route, ['id' => $queue[$pos - 1]]) : null,
                'next'  => isset($queue[$pos + 1]) ? routeUrl($route, ['id' => $queue[$pos + 1]]) : null,
            ],
            'flash'     => pullFlash(),
        ];
    }
}
