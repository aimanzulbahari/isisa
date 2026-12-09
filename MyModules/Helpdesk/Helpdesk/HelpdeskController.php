<?php
declare(strict_types=1);

/**
 * HelpdeskController: the logic of the Helpdesk dashboard (Helpdesk.php).
 *
 * The numbers come from the same query as the Helpdesk list page, and follow the same
 * rule: a normal user counts only his / her own tickets, Admin and Superadmin count all.
 */

// helpdeskScopeUserId() and HelpdeskListModel
require_once dirname(__DIR__) . '/List/ListController.php';

if (!function_exists('handleHelpdeskDashboard')) {
    /**
     * Run the Helpdesk dashboard logic.
     *
     * @return array{stats: array{total:int,open:int,in_progress:int,closed:int}}
     */
    function handleHelpdeskDashboard(): array
    {
        return [
            'stats' => HelpdeskListModel::stats(helpdeskScopeUserId()),
        ];
    }
}
