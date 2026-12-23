<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details. --F.Tumulak
 *
 * Admin-only guard: authenticated session AND hasAdminAuth.
 *
 * Drop-in replacement for guard_doggy.php on administrator endpoints.
 * (guard_doggy.php alone only checks that a session exists — it does not
 * enforce any role, so a non-admin staff account could reach admin-only
 * destructive endpoints by URL.)
 */

require_once(__DIR__ . '/guard_doggy_role.php');
guardRequireRole('hasAdminAuth', 'administrator');