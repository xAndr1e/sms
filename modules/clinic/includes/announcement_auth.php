<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// Auto-logout the admin after this many seconds of inactivity (30 minutes)
if (!defined('ADMIN_IDLE_TIMEOUT')) define('ADMIN_IDLE_TIMEOUT', 1800);

/**
 * Only the dedicated admin login (see admin_credentials.php) can manage announcements.
 * Being logged in as staff / nurse / doctor is NOT enough.
 */
if (!function_exists('announcement_can_manage')) {
    function announcement_can_manage(): bool {
        if (($_SESSION['clinic_admin'] ?? false) !== true) return false;

        $last = (int) ($_SESSION['clinic_admin_at'] ?? 0);
        if ($last && (time() - $last) > ADMIN_IDLE_TIMEOUT) {
            unset($_SESSION['clinic_admin'], $_SESSION['clinic_admin_at'], $_SESSION['clinic_admin_name']);
            return false;
        }

        $_SESSION['clinic_admin_at'] = time(); // refresh idle timer
        return true;
    }
}

if (!function_exists('announcement_poster_name')) {
    function announcement_poster_name(): ?string {
        return $_SESSION['clinic_admin_name'] ?? 'Admin';
    }
}