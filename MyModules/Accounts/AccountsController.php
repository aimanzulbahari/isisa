<?php
declare(strict_types=1);

/**
 * AccountsController: the logic of the "Akaun Saya" page (Accounts.php).
 *
 * Accounts.php calls handleAccounts() once. The function:
 *   - on a normal page view (GET): returns the user's details, the activity log and the messages to show
 *   - on a form submit (POST): runs the action, writes the audit log, then ALWAYS redirects
 *     (Post/Redirect/Get). The hidden field "action" says which form was sent:
 *       profile     change the full name
 *       security    change email / phone / password (the old password is always required)
 *       deactivate  switch off the user's own account, then log out
 *
 * A user can only change HIS / HER OWN account: the user ID always comes from the session,
 * never from the form.
 *
 * CSRF is already checked for every POST by core/includes/csrf.php.
 */

require_once __DIR__ . '/AccountsModel.php';

const ACCOUNTS_TABLE    = 'users';
const ACCOUNTS_PER_PAGE = 5;
const ACCOUNTS_TABS     = ['profile', 'dept', 'role', 'contact', 'security'];

if (!function_exists('accountsBack')) {
    /**
     * Save a message (and, on error, what the user typed) then go back to the same tab.
     *
     * @param array<string,string> $old Typed values, to fill the form again
     */
    function accountsBack(string $tab, string $type, string $message, array $old = []): never
    {
        setFlash($type, $message);

        if ($old !== []) {
            $_SESSION['accounts_old'] = $old;
        }
        redirect(routeUrl('accounts', ['tab' => $tab]), 303);
    }
}

if (!function_exists('accountsFail')) {
    /**
     * Saving was refused: write it to the audit log, then go back with the message.
     *
     * @param array<string,string> $old Typed values (never put a password in here)
     */
    function accountsFail(int $userId, string $tab, string $message, array $old = []): never
    {
        audit('UPDATE_FAILED', ACCOUNTS_TABLE, $userId, null, ['reason' => $message] + $old);
        accountsBack($tab, 'error', $message, $old);
    }
}

if (!function_exists('accountsText')) {
    /** A text input: trimmed, double spaces removed. */
    function accountsText(string $key): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST[$key] ?? '')));
    }
}

if (!function_exists('accountsSaveProfile')) {
    /** Form "Profil Saya": only the full name can be changed. */
    function accountsSaveProfile(array $account): never
    {
        $userId = (int) $account['users_id'];
        $name   = accountsText('nama');
        $old    = ['nama' => $name];

        if ($name === '') {
            accountsFail($userId, 'profile', 'Sila masukkan nama penuh.', $old);
        }
        if (mb_strlen($name) > 150) {
            accountsFail($userId, 'profile', 'Nama penuh terlalu panjang (maksimum 150 aksara).', $old);
        }
        if ($name === $account['fullname']) {
            accountsBack('profile', 'info', 'Tiada perubahan dibuat.');
        }

        AccountsModel::updateName($userId, $name);
        audit('UPDATED', ACCOUNTS_TABLE, $userId, ['fullname' => $account['fullname']], ['fullname' => $name]);
        accountsBack('profile', 'success', 'Profil berjaya dikemas kini.');
    }
}

if (!function_exists('accountsCheckOldPassword')) {
    /**
     * Stop unless the old password is correct. Wrong tries count towards the same
     * limit as the login page, so the password cannot be guessed over and over.
     *
     * @param array<string,string> $old Typed values
     */
    function accountsCheckOldPassword(array $account, string $password, array $old): void
    {
        $userId = (int) $account['users_id'];
        $myID   = (string) $account['myID'];

        if ($password === '') {
            accountsFail($userId, 'security', 'Sila masukkan kata laluan lama.', $old);
        }
        if (isLoginLocked($myID)) {
            recordLoginLog($userId, $myID, 'LOCKED', 'Too many failed attempts (account page)');
            accountsFail($userId, 'security', 'Terlalu banyak percubaan gagal. Sila cuba lagi kemudian.', $old);
        }

        $hash = AccountsModel::passwordHash($userId);
        if (strlen($password) > 255 || $hash === null || !verifyPassword($password, $hash)) {
            recordLoginLog($userId, $myID, 'FAILED', 'Wrong password (account page)');
            accountsFail($userId, 'security', 'Kata laluan lama tidak betul.', $old);
        }
    }
}

if (!function_exists('accountsSaveSecurity')) {
    /** Form "Keselamatan": email, phone and (optional) a new password. */
    function accountsSaveSecurity(array $account): never
    {
        $userId = (int) $account['users_id'];

        // 1. Read the typed values (passwords are never trimmed and never kept in $old)
        $email       = mb_strtolower(accountsText('emel'));
        $phone       = accountsText('telefon');
        $oldPassword = (string) ($_POST['kata_laluan_lama'] ?? '');
        $newPassword = (string) ($_POST['kata_laluan_baharu'] ?? '');
        $old         = ['emel' => $email, 'telefon' => $phone];

        // 2. Input check
        if ($email === '' || mb_strlen($email) > 150 || !isValidEmail($email)) {
            accountsFail($userId, 'security', 'Sila masukkan emel yang sah.', $old);
        }
        if ($phone !== '' && (mb_strlen($phone) > 20 || !preg_match('/^[0-9+\-() ]{7,20}$/', $phone))) {
            accountsFail($userId, 'security', 'No. Telefon tidak sah (cth: 012-345 6789).', $old);
        }

        // 3. The old password proves it is really the owner of the account
        accountsCheckOldPassword($account, $oldPassword, $old);

        // 4. New password (leave it empty to keep the current one)
        if ($newPassword !== '') {
            if (strlen($newPassword) > 255 || validatePasswordStrength($newPassword) !== []) {
                accountsFail($userId, 'security', 'Kata laluan baharu mestilah sekurang-kurangnya 8 aksara dengan huruf besar, huruf kecil, nombor dan simbol.', $old);
            }
            if ($newPassword === $oldPassword) {
                accountsFail($userId, 'security', 'Kata laluan baharu mestilah berbeza daripada kata laluan lama.', $old);
            }
        }

        if (AccountsModel::emailTaken($email, $userId)) {
            accountsFail($userId, 'security', 'Emel ini telah digunakan oleh akaun lain.', $old);
        }

        $before = ['email' => (string) $account['email'], 'phone_number' => (string) $account['phone_number']];
        $after  = ['email' => $email, 'phone_number' => $phone];

        if ($before === $after && $newPassword === '') {
            accountsBack('security', 'info', 'Tiada perubahan dibuat.');
        }

        // 5. Save
        try {
            AccountsModel::updateSecurity(
                $userId,
                $email,
                $phone !== '' ? $phone : null,
                $newPassword !== '' ? hashPassword($newPassword) : null
            );
        } catch (PDOException $e) {
            error_log('[ACCOUNTS] ' . $e->getMessage());
            accountsFail($userId, 'security', 'Ralat pangkalan data. Sila cuba lagi.', $old);
        }

        audit('UPDATED', ACCOUNTS_TABLE, $userId, $before, $after);   // saves only what changed

        if ($newPassword !== '') {
            session_regenerate_id(true);   // new session ID after a password change
            audit('PASSWORD_CHANGED', ACCOUNTS_TABLE, $userId);
        }
        accountsBack('security', 'success', 'Maklumat keselamatan berjaya dikemas kini.');
    }
}

if (!function_exists('accountsDeactivate')) {
    /** Button "Nyahaktifkan Akaun": switch off the account and log out. */
    function accountsDeactivate(array $account): never
    {
        $userId = (int) $account['users_id'];

        // The system must always keep at least one Superadmin who can log in
        if (currentRole() === 'SUPERADMIN' && !AccountsModel::hasOtherActiveSuperadmin($userId)) {
            accountsFail($userId, 'security', 'Akaun ini ialah satu-satunya Superadmin aktif dan tidak boleh dinyahaktifkan.');
        }

        AccountsModel::deactivate($userId);
        audit('DEACTIVATED', ACCOUNTS_TABLE, $userId);
        recordLogout();

        // Log out: empty the session, take a new session ID, keep one message for the login page
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['login_flash'] = ['type' => 'info', 'message' => 'Akaun anda telah dinyahaktifkan.', 'old_no_kp' => ''];

        redirect(routeUrl('login'), 303);
    }
}

if (!function_exists('accountsDevice')) {
    /** Short device text from the browser's user agent, e.g. "Chrome · Windows". */
    function accountsDevice(string $userAgent): string
    {
        // The order matters: Edge also says "Chrome", Chrome also says "Safari", iPhone also says "Mac OS"
        $find = static function (array $names) use ($userAgent): ?string {
            foreach ($names as $needle => $label) {
                if (stripos($userAgent, $needle) !== false) {
                    return $label;
                }
            }
            return null;
        };

        $browser = $find(['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari']);
        $system  = $find(['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS' => 'macOS', 'Linux' => 'Linux']);

        return implode(' · ', array_filter([$browser, $system])) ?: '-';
    }
}

if (!function_exists('accountsActivityRow')) {
    /**
     * Turn one audit row into the text shown in the activity table.
     *
     * @return array{time:string,activity:string,ip:string,device:string,status:string,badge:string}
     */
    function accountsActivityRow(array $row): array
    {
        $labels = [
            'LOGIN'                => 'Log masuk',
            'LOGIN_FAILED'         => 'Log masuk',
            'LOGIN_LOCKED'         => 'Log masuk (akaun dikunci)',
            'LOGOUT'               => 'Log keluar',
            'SCREEN_LOCK'          => 'Kunci skrin',
            'SCREEN_UNLOCK'        => 'Buka kunci skrin',
            'SCREEN_UNLOCK_FAILED' => 'Buka kunci skrin',
            'SCREEN_UNLOCK_LOCKED' => 'Buka kunci skrin',
            'PASSWORD_CHANGED'     => 'Tukar kata laluan',
            'DEACTIVATED'          => 'Nyahaktifkan akaun',
            'CREATED'              => 'Tambah rekod',
            'UPDATED'              => 'Kemas kini rekod',
            'UPDATE_FAILED'        => 'Kemas kini rekod',
            'CREATE_FAILED'        => 'Tambah rekod',
            'DELETED'              => 'Padam rekod',
        ];

        $event    = (string) $row['event'];
        $activity = $labels[$event] ?? ucfirst(strtolower(str_replace('_', ' ', $event)));

        if ($row['auditable_type'] === ACCOUNTS_TABLE && in_array($event, ['UPDATED', 'UPDATE_FAILED'], true)) {
            $activity = 'Kemas kini akaun';
        }

        $failed = preg_match('/FAILED|LOCKED|DENIED|INVALID/', $event) === 1;

        return [
            'time'     => formatDateTime((string) $row['created_at'], 'd/m/Y, h:i A'),
            'activity' => $activity,
            'ip'       => (string) ($row['ip_address'] ?? '') ?: '-',
            'device'   => accountsDevice((string) ($row['user_agent'] ?? '')),
            'status'   => $failed ? 'Gagal' : 'Berjaya',
            'badge'    => $failed ? 'danger' : 'success',
        ];
    }
}

if (!function_exists('handleAccounts')) {
    /**
     * Run the "Akaun Saya" page logic.
     *
     * @return array{
     *   account: array<string,mixed>,
     *   old: array<string,string>,
     *   tab: string,
     *   activities: array<int,array<string,string>>,
     *   page: array<string,mixed>,
     *   flash: array<int,array{type:string,message:string}>
     * }
     */
    function handleAccounts(): array
    {
        $userId  = (int) requireAuth()['users_id'];
        $account = AccountsModel::find($userId);

        if ($account === null) {
            respondError(404, 'Account not found.');
        }

        // ---------- Form submitted ----------
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            match ((string) ($_POST['action'] ?? '')) {
                'profile'    => accountsSaveProfile($account),
                'security'   => accountsSaveSecurity($account),
                'deactivate' => accountsDeactivate($account),
                default      => accountsBack('profile', 'error', 'Tindakan tidak sah.'),
            };
        }

        // ---------- Normal page view ----------
        // What the user typed when the last save was refused (shown once)
        $old = $_SESSION['accounts_old'] ?? [];
        unset($_SESSION['accounts_old']);

        // Which tab to open (kept in the URL so it stays after saving or changing page)
        $tab = (string) ($_GET['tab'] ?? '');
        if (!in_array($tab, ACCOUNTS_TABS, true)) {
            $tab = 'profile';
        }

        $page = paginate(AccountsModel::countActivities($userId), currentPage(), ACCOUNTS_PER_PAGE);
        $rows = AccountsModel::activities($userId, $page['per_page'], $page['offset']);

        return [
            'account'    => $account,
            'old'        => is_array($old) ? $old : [],
            'tab'        => $tab,
            'activities' => array_map('accountsActivityRow', $rows),
            'page'       => $page,
            'flash'      => pullFlash(),
        ];
    }
}
