<?php
// Self-contained admin login handler.
// Always answers with clean JSON, even if something else prints a warning or fails.

ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) session_start();

function adm_out(array $data, int $code = 200): void {
    while (ob_get_level() > 0) ob_end_clean();   // throw away any stray output
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        adm_out(['success' => false, 'message' => 'POST only.'], 405);
    }

    if (empty($_POST['csrf']) || !hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) $_POST['csrf'])) {
        adm_out(['success' => false, 'message' => 'Invalid session token. Refresh the page and try again.'], 419);
    }

    $action = $_POST['action'] ?? '';

    /* ---------- LOGOUT ---------- */
    if ($action === 'logout') {
        unset($_SESSION['clinic_admin'], $_SESSION['clinic_admin_at'], $_SESSION['clinic_admin_name']);
        session_regenerate_id(true);
        adm_out(['success' => true]);
    }

    /* ---------- LOGIN ---------- */
    if ($action === 'login') {
        $maxTries = 5;
        $lockSecs = 300; // 5 minutes

        $lockedUntil = (int) ($_SESSION['admin_locked_until'] ?? 0);
        if ($lockedUntil > time()) {
            $mins = (int) ceil(($lockedUntil - time()) / 60);
            adm_out(['success' => false, 'message' => "Too many failed attempts. Try again in {$mins} minute(s)."], 429);
        }

        $credFile = __DIR__ . '/../includes/admin_credentials.php';
        if (!is_file($credFile)) {
            adm_out(['success' => false, 'message' => 'Missing file: includes/admin_credentials.php'], 500);
        }
        $cred = require $credFile;
        if (!is_array($cred) || empty($cred['username']) || empty($cred['password_hash'])) {
            adm_out(['success' => false, 'message' => 'admin_credentials.php is invalid.'], 500);
        }

        $user = trim((string) ($_POST['username'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');

        if ($user === '' || $pass === '') {
            adm_out(['success' => false, 'message' => 'Enter your username and password.']);
        }

        // Run both checks so timing doesn't reveal which one was wrong
        $userOk = hash_equals(strtolower($cred['username']), strtolower($user));
        $passOk = password_verify($pass, $cred['password_hash']);

        if ($userOk && $passOk) {
            session_regenerate_id(true);
            $_SESSION['clinic_admin']      = true;
            $_SESSION['clinic_admin_at']   = time();
            $_SESSION['clinic_admin_name'] = $cred['display_name'] ?? 'Admin';
            unset($_SESSION['admin_fails'], $_SESSION['admin_locked_until']);
            adm_out(['success' => true, 'message' => 'Welcome, admin.']);
        }

        usleep(600000); // slow down guessing
        $_SESSION['admin_fails'] = (int) ($_SESSION['admin_fails'] ?? 0) + 1;

        if ($_SESSION['admin_fails'] >= $maxTries) {
            $_SESSION['admin_locked_until'] = time() + $lockSecs;
            $_SESSION['admin_fails'] = 0;
            adm_out(['success' => false, 'message' => 'Too many failed attempts. Locked for 5 minutes.'], 429);
        }

        $left = $maxTries - $_SESSION['admin_fails'];
        adm_out(['success' => false, 'message' => "Incorrect username or password. {$left} attempt(s) left."], 401);
    }

    adm_out(['success' => false, 'message' => 'Unknown action.'], 400);

} catch (Throwable $e) {
    adm_out(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}