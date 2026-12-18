<?php
declare(strict_types=1);

/**
 * Access: who may open the Sisa Makanan pages. Every page, form and report file calls
 * fwRequireAccess() first.
 *
 * The roles are the ones that see the "Sisa Makanan" menu ('waste-food' in menuRoles(),
 * core/helpers/menuHelpers.php), so the menu and the pages always agree. To let contractors or
 * centre staff in later, add their role there; nothing changes here.
 *
 * Some pages are stricter: Semakan (its own list), Senarai Rujukan (administrators), and the
 * rules of who may edit or review one record (Review/ReviewRules.php).
 */

if (!function_exists('fwRequireAccess')) {
    /** Stops with "403" when the user's role cannot see the Sisa Makanan menu. */
    function fwRequireAccess(): void
    {
        requireRole(...(menuRoles()['waste-food'] ?? ['SUPERADMIN']));
    }
}
