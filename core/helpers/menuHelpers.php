<?php
declare(strict_types=1);

/**
 * Sidebar menu visibility (used by src/layout/sidebar.php and sidebar-mobile.php).
 *
 * Each menu item has a key. menuRoles() says which role codes (ref_role.ref_role_code)
 * may see that key. The same rule is used by the desktop and the mobile menu, so they
 * always show the same items.
 *
 * SUPERADMIN sees every menu. ADMIN sees Dashboard, Waste Management and
 * Broadcast (announcement and program). REVIEWER and APPROVER see Dashboard, Waste Management and the
 * program list; REVIEWER may also register a program. Public holidays: SUPERADMIN only. To give another role a menu later,
 * add its code to the list of that key in menuRoles() - nothing else needs to change.
 *
 * NOTE: hiding a menu item is only for looks. A page must still protect itself with
 * requireRole() (core/middleware/roleMiddleware.php).
 */

if (!function_exists('menuRoles')) {
    /**
     * Menu key => role codes that may see it. Keys match the sidebar items.
     *
     * @return array<string,string[]>
     */
    function menuRoles(): array
    {
        return [
            // GUIDE
            'guide'              => ['SUPERADMIN'],
            // UTAMA
            'components'         => ['SUPERADMIN'],
            'dashboard'          => ['SUPERADMIN', 'ADMIN', 'REVIEWER', 'APPROVER'],
            // PENGURUSAN SISA
            'waste-food'         => ['SUPERADMIN', 'ADMIN', 'REVIEWER', 'APPROVER'],
            'waste-construction' => ['SUPERADMIN', 'ADMIN', 'REVIEWER', 'APPROVER'],
            'waste-industrial'   => ['SUPERADMIN', 'ADMIN', 'REVIEWER', 'APPROVER'],
            // Kitar Semula: USERS untuk akaun pengusaha (dipautkan dalam ks_pengguna_pengusaha)
            'waste-recycling'    => ['SUPERADMIN', 'ADMIN', 'REVIEWER', 'APPROVER', 'USERS'],
            'waste-contractor'   => ['SUPERADMIN', 'ADMIN', 'REVIEWER', 'APPROVER'],
            // PENGURUSAN UTAMA
            'wisma'              => ['SUPERADMIN'],
            'role'               => ['SUPERADMIN'],
            'users'              => ['SUPERADMIN'],
            // PENGURUSAN DATA
            'data-management'    => ['SUPERADMIN'],
            // KHIDMAT BANTUAN
            'helpdesk'           => ['SUPERADMIN'],
            // HEBAHAN
            'announcement'       => ['SUPERADMIN', 'ADMIN'],
            'broadcast-program'  => ['SUPERADMIN', 'ADMIN', 'REVIEWER', 'APPROVER'],
            // Submenus under 'broadcast-program' ("Senarai Program" follows the key above)
            'broadcast-program-new'     => ['SUPERADMIN', 'ADMIN', 'REVIEWER'],
            'broadcast-program-holiday' => ['SUPERADMIN'],
            // TETAPAN SISTEM
            'system-audit'       => ['SUPERADMIN'],
            'system-info'        => ['SUPERADMIN'],
            'system-backup'      => ['SUPERADMIN'],
            'system-maintenance' => ['SUPERADMIN'],
            // PELAPORAN
            'reporting'          => ['SUPERADMIN'],
        ];
    }
}

if (!function_exists('canSeeMenu')) {
    /** Can the logged-in user see this menu item? Unknown keys and logged-out users: no. */
    function canSeeMenu(string $key): bool
    {
        $roles = menuRoles()[$key] ?? [];

        return $roles !== [] && hasRole(...$roles);
    }
}

if (!function_exists('canSeeAnyMenu')) {
    /** Can the user see at least one of these keys? (decides if a section title is shown) */
    function canSeeAnyMenu(string ...$keys): bool
    {
        foreach ($keys as $key) {
            if (canSeeMenu($key)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('isLinkedContractor')) {
    /**
     * Is the logged-in user a contractor account (role USERS) linked to a contractor in
     * Operasi-Kontraktor (opk_kontraktor.users_id)? Such users see the Operasi-Kontraktor
     * menu with their own pages only (Dashboard, Laporan Operasi, KPI & Prestasi).
     */
    function isLinkedContractor(): bool
    {
        static $linked = null;

        if ($linked === null) {
            $linked = false;
            $id = currentUserId();
            if ($id !== null && hasRole('USERS')) {
                try {
                    $stmt = db()->prepare('SELECT 1 FROM opk_kontraktor WHERE users_id = :id AND ref_status_id = 1 LIMIT 1');
                    $stmt->execute(['id' => $id]);
                    $linked = (bool) $stmt->fetchColumn();
                } catch (Throwable) {
                    $linked = false; // Table not installed yet
                }
            }
        }
        return $linked;
    }
}
