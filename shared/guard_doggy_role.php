<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details. --F.Tumulak
 *
 * Role-aware guard helper.
 *
 * guard_doggy.php only proves that the visitor has an authenticated
 * session — it does NOT check any role flag.  Pages that need a specific
 * role must call guardRequireRole() (or require guard_doggy_admin.php).
 *
 * Usage:
 *   require_once(__DIR__ . '/../shared/guard_doggy_role.php');
 *   guardRequireRole('hasAdminAuth', 'administrator');
 */

require_once(__DIR__ . '/guard_doggy.php');

/**
 * Die with HTTP 403 unless the session carries the given role flag.
 *
 * @param string $sessionKey  e.g. 'hasAdminAuth', 'hasCircAuth',
 *                            'hasCatalogAuth', 'hasReportsAuth', 'hasToolsAuth'
 * @param string $label       human-readable role name for the error message
 */
function guardRequireRole($sessionKey, $label)
{
    if (empty($_SESSION[$sessionKey])) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        die('Forbidden: ' . $label . ' privileges required.');
    }
}