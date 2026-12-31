<?php
declare(strict_types=1);

/**
 * HelpController: the logic of the Sisa Binaan "Bantuan" page (Help.php).
 *
 * Shows the steps of the module, common questions, contacts and a feedback form. The form works like
 * the one of Sisa Makanan (Food-Waste/Help): 10 to 1000 characters, a subject from a fixed list and
 * a reference number (MB-SB-YYYY-#####).
 *
 * TEMPORARY: feedback is kept in the session only ($_SESSION['cw_feedback']). WHEN THE TABLE IS
 * READY: save it in the same table as the Sisa Makanan feedback, with the module name.
 */

require_once dirname(__DIR__) . '/CwRules.php';
require_once dirname(__DIR__) . '/CwReference.php';   // the limits quoted in the questions

const CW_FEEDBACK_MIN = 10;
const CW_FEEDBACK_MAX = 1000;
const CW_FEEDBACK_SUBJECTS = [
    'QUESTION'   => 'Pertanyaan',
    'PROBLEM'    => 'Masalah sistem',
    'DATA'       => 'Data salah',
    'SUGGESTION' => 'Cadangan',
];

if (!function_exists('handleCwHelp')) {
    function cwFeedbackSave(): never
    {
        $self    = routeUrl('waste-construction-help') . '#maklum-balas';
        $subject = is_string($_POST['perkara'] ?? null) ? $_POST['perkara'] : '';
        $message = is_string($_POST['mesej'] ?? null) ? trim($_POST['mesej']) : '';

        $error = match (true) {
            !array_key_exists($subject, CW_FEEDBACK_SUBJECTS)                               => 'Sila pilih jenis maklum balas.',
            mb_strlen($message) < CW_FEEDBACK_MIN || mb_strlen($message) > CW_FEEDBACK_MAX => sprintf('Maklum balas mesti antara %d dan %d aksara.', CW_FEEDBACK_MIN, CW_FEEDBACK_MAX),
            default                                                                         => null,
        };
        if ($error !== null) {
            setFlash('error', $error);
            $_SESSION['cw_error_field'] = array_key_exists($subject, CW_FEEDBACK_SUBJECTS) ? 'mesej' : 'perkara';
            $_SESSION['cw_feedback_old'] = ['perkara' => $subject, 'mesej' => mb_substr($message, 0, CW_FEEDBACK_MAX)];
            redirect($self, 303);
        }

        $all   = is_array($_SESSION['cw_feedback'] ?? null) ? $_SESSION['cw_feedback'] : [];
        $ref   = sprintf('MB-SB-%s-%05d', date('Y'), count($all) + 1);
        $all[] = ['reference_no' => $ref, 'subject' => $subject, 'message' => $message, 'at' => date('Y-m-d H:i')];
        $_SESSION['cw_feedback'] = $all;
        setFlash('success', "Contoh sahaja: maklum balas belum dihantar kepada pegawai. Disimpan dalam sesi ini dengan rujukan {$ref}.");
        redirect($self, 303);
    }

    /** @return array<string,mixed> */
    function handleCwHelp(): array
    {
        requireAuth();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            cwFeedbackSave();
        }
        $old = $_SESSION['cw_feedback_old'] ?? [];
        unset($_SESSION['cw_feedback_old']);

        return [
            'old'   => is_array($old) ? $old : [],
            'mine'  => is_array($_SESSION['cw_feedback'] ?? null) ? array_reverse($_SESSION['cw_feedback']) : [],
            'flash' => pullFlash(),
        ];
    }
}
