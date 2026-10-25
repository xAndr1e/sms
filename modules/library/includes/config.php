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

// ==========================================
// TEMPORARY DEBUG SCRIPT
// ==========================================
if (basename($_SERVER['PHP_SELF']) == 'config.php') {
    echo "<h2>Database Connection Test</h2>";
    echo "Host: " . DB_HOST . "<br>";
    echo "User: " . DB_USER . "<br>";
    echo "Database: " . DB_NAME . "<br><br>";
    
    try {
        $test = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        echo "<h3 style='color:green;'>✅ CONNECTION SUCCESSFUL!</h3>";
    } catch (PDOException $e) {
        echo "<h3 style='color:red;'>❌ CONNECTION FAILED</h3>";
        echo "<strong>Error Message:</strong> " . $e->getMessage();
    }
    exit;
}