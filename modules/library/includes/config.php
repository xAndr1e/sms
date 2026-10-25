<?php
// Hardcoded connection to the integrated database
define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_USER',    'payr_bestlink');
define('DB_PASS',    '12345');
define('DB_NAME',    'payr_bcp');
define('DB_CHARSET', 'utf8mb4');

define('UPLOAD_DIR', __DIR__ . '/../../uploads/covers/');
define('UPLOAD_URL', 'uploads/covers/');

spl_autoload_register(function (string $class): void {
    $base = __DIR__ . '/';
    $dirs = [$base, $base . '../controllers/', $base . '../api/'];
    foreach ($dirs as $dir) {
        $file = $dir . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});