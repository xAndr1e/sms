<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// 1. Check if logged in via the integrated system
if (!isset($_SESSION['employee_id'])) {
    header('Location: /SchoolManagement/auth/login.php'); 
    exit;
}

// 2. Check if role is Library Staff (role_id = 20)
if ((int)($_SESSION['role'] ?? 0) !== 20) {
    header('Location: /SchoolManagement/index.php');
    exit;
}

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/Settings.php';
require_once __DIR__ . '/includes/ActivityLog.php';
require_once __DIR__ . '/includes/Book.php';
require_once __DIR__ . '/includes/Borrower.php';
require_once __DIR__ . '/includes/Transaction.php';

class LibraryPageController
{
    private Settings $settings;

    public function __construct()
    {
        (new Settings())->updateOverdueStatus();
        $this->settings = new Settings();
    }

    public function render(): void
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        $csrfToken = $_SESSION['csrf'];

        $libraryName  = $this->settings->get('library_name', 'BCP School Library');
        $userName     = $_SESSION['employee_name']   ?? 'Librarian';
        $userRole     = $_SESSION['role_name']       ?? 'Staff';
        $userPosition = $_SESSION['unit_name']       ?? $userRole;
        $userInitial  = strtoupper(substr($userName, 0, 1));

        $currentDate  = date('D, M j Y');
        $currentYear  = date('Y');
        $phpVersion   = PHP_VERSION;
        $dbHost       = DB_HOST;
        $dbName       = DB_NAME;
        $dbCharset    = DB_CHARSET;

        require __DIR__ . '/views/layout.php';
    }
}

(new LibraryPageController())->render();