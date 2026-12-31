<?php
declare(strict_types=1);

/**
 * FieldError: which form field a refused save is about. The form's check names the field when it returns its
 * message; Record/FlashAlert.php passes it to the page, and fw-forms.js marks that field (aria-invalid, red border)
 * and moves focus to it, so the user does not have to find it alone (WCAG 3.3.1).
 */

if (!function_exists('fwFieldError')) {
    /** Remember the field (its form name) for the next page, and give back the message unchanged. */
    function fwFieldError(string $field, string $message): string
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['fw_error_field'] = $field;
        }

        return $message;
    }
}

if (!function_exists('fwMissing')) {
    /**
     * Two or more required fields left empty (the browser check was skipped): name them all in one message and mark
     * each, instead of one per save. One empty field falls through to the form's own, more specific message.
     *
     * @param array<string,string> $labels form name => label, in the order of the form
     */
    function fwMissing(array $data, array $labels): ?string
    {
        $missing = [];
        foreach ($labels as $field => $label) {
            $value = $data[$field] ?? '';
            if ($value === '' || $value === []) {
                $missing[$field] = $label;
            }
        }
        if (count($missing) < 2) {
            return null;
        }
        $names = array_values($missing);
        $last  = array_pop($names);

        return fwFieldError(implode(' ', array_keys($missing)), sprintf('Sila lengkapkan %d maklumat: %s dan %s.', count($missing), implode(', ', $names), $last));
    }
}
