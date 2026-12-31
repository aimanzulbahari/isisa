<?php
declare(strict_types=1);

/**
 * HelpController: the logic of the "Bantuan" page (Help.php).
 *
 * Shows who to contact, the work steps of the module with links to each page, common questions,
 * and a feedback form. Open to everyone who sees the Sisa Makanan menu.
 *
 * Feedback: 10 to 1000 characters, with an optional subject from a fixed list. It gets a
 * reference number (MB-YYYY-#####) that the user can quote. The user's own feedback of this
 * session is listed under the form.
 *
 * Contact names, phone numbers and e-mail addresses come from JKAKS (URS F2); until then the
 * page says so instead of showing made-up details.
 *
 * TEMPORARY: feedback is kept in the session only ($_SESSION['fw_feedback']). WHEN THE TABLE IS
 * READY: insert into a table such as fw_feedback (reference_no, subject, message, user_id,
 * created_at, status) and let the module PIC read and answer it.
 */

require_once dirname(__DIR__) . '/Access.php';
require_once dirname(__DIR__) . '/Review/ZoneData.php';
require_once dirname(__DIR__) . '/Record/Format.php';

const FW_FEEDBACK_MIN = 10;
const FW_FEEDBACK_MAX = 1000;
const FW_FEEDBACK_SUBJECTS = [
    'QUESTION'   => 'Pertanyaan',
    'PROBLEM'    => 'Masalah sistem',
    'DATA'       => 'Data salah',
    'SUGGESTION' => 'Cadangan',
];

if (!function_exists('fwFeedbackSave')) {
    function fwFeedbackSave(): never
    {
        $self    = routeUrl('waste-food-help') . '#maklum-balas';
        $subject = is_string($_POST['perkara'] ?? null) ? $_POST['perkara'] : '';
        $message = is_string($_POST['mesej'] ?? null) ? str_replace("\r\n", "\n", trim($_POST['mesej'])) : '';   // a line break is one character, as the browser counts it

        $error = match (true) {
            !array_key_exists($subject, FW_FEEDBACK_SUBJECTS)                                       => 'Sila pilih jenis maklum balas.',
            mb_strlen($message) < FW_FEEDBACK_MIN || mb_strlen($message) > FW_FEEDBACK_MAX => sprintf('Maklum balas mesti antara %d dan %d aksara.', FW_FEEDBACK_MIN, FW_FEEDBACK_MAX),
            default                                                                         => null,
        };
        if ($error !== null) {
            setFlash('error', $error);
            $_SESSION['fw_feedback_old'] = ['perkara' => $subject, 'mesej' => mb_substr($message, 0, FW_FEEDBACK_MAX)];
            redirect($self, 303);
        }

        $all = is_array($_SESSION['fw_feedback'] ?? null) ? $_SESSION['fw_feedback'] : [];
        $ref = sprintf('MB-%s-%05d', date('Y'), 1001 + count($all));
        $all[] = ['reference_no' => $ref, 'subject' => $subject, 'message' => $message, 'at' => date('Y-m-d H:i'), 'user_name' => userDisplayName()];
        $_SESSION['fw_feedback'] = $all;

        setFlash('success', "Terima kasih. Nombor rujukan maklum balas anda: {$ref}.");
        redirect($self, 303);
    }
}

if (!function_exists('handleFwHelp')) {
    /**
     * @return array<string,mixed>
     */
    function handleFwHelp(): array
    {
        fwRequireAccess();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            fwFeedbackSave();
        }

        // Centres of each zone, and the supervisors the administrator linked to it
        $zones = [];
        foreach (FwZoneData::centresByZone() as $code => $centres) {
            $zones[$code] = ['name' => FwZoneData::name($code), 'centres' => array_values($centres), 'supervisors' => []];
        }
        foreach (FwZoneData::supervisors() as $person) {
            if ($person['zone'] !== null && isset($zones[$person['zone']])) {
                $zones[$person['zone']]['supervisors'][] = $person['name'];
            }
        }
        ksort($zones);

        $old = $_SESSION['fw_feedback_old'] ?? [];
        unset($_SESSION['fw_feedback_old']);
        $mine = is_array($_SESSION['fw_feedback'] ?? null) ? array_reverse($_SESSION['fw_feedback']) : [];

        return [
            'zones'    => $zones,
            'subjects' => FW_FEEDBACK_SUBJECTS,
            'old'      => is_array($old) ? $old : [],
            'mine'     => $mine,
            'isAdmin'  => isAdmin(),
            'flash'    => pullFlash(),
        ];
    }
}
