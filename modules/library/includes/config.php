<?php
// ==========================================
// LIVE SERVER DATABASE CONFIGURATION
// ==========================================

// Usually 'localhost', but check your hosting provider (e.g., Hostinger, cPanel)
define('DB_HOST',    'localhost'); 

// Usually '3306'
define('DB_PORT',    '3306'); 

// ⚠️ REPLACE THESE WITH YOUR LIVE DATABASE CREDENTIALS
define('DB_USER',    'YOUR_LIVE_DB_USERNAME'); 
define('DB_PASS',    'YOUR_LIVE_DB_PASSWORD'); 
define('DB_NAME',    'YOUR_LIVE_DB_NAME');     

// Keep this as utf8mb4 for full emoji and special character support
define('DB_CHARSET', 'utf8mb4');

// ==========================================
// UPLOAD PATHS (Book Covers)
// ==========================================
// Adjust the path if your folders are structured differently on the live server
define('UPLOAD_DIR', __DIR__ . '/../../uploads/covers/');
define('UPLOAD_URL', 'uploads/covers/');

// ==========================================
// AUTOLOADER
// ==========================================
spl_autoload_register(function (string $class): void {
    $base = __DIR__ . '/';
    $dirs = [
        $base, 
        $base . '../controllers/', 
        $base . '../api/'
    ];
    foreach ($dirs as $dir) {
        $file = $dir . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});