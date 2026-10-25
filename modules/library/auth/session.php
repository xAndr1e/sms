<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- ABSOLUTE BYPASS FOR LOGIN PAGE ---
// If the user is trying to access login.php, immediately stop this script.
$current_script = basename($_SERVER['PHP_SELF']);
if ($current_script === 'login.php' || strpos($_SERVER['REQUEST_URI'], 'login.php') !== false) {
    return; 
}
// --------------------------------------

// Load AI config (GEMINI_API_KEY) if present.
$aiConfig = __DIR__ . '/../../config/ai_config.php';
if (file_exists($aiConfig)) {
    require_once $aiConfig;
}

$timeout = 1800;

$isApiRequest = $_SERVER['REQUEST_METHOD'] === 'POST'
                || !empty($_SERVER['HTTP_X_REQUESTED_WITH']);

if (!isset($_SESSION['employee_id'])) {
    if ($isApiRequest) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
        exit();
    }
    header('Location: /SchoolManagement/auth/login.php');
    exit();
}

if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_unset();
    session_destroy();
    if ($isApiRequest) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Session expired. Please log in again.']);
        exit();
    }
    header('Location: /SchoolManagement/auth/login.php?reason=timeout');
    exit();
}

$_SESSION['last_activity'] = time();

$current_employee_name   = $_SESSION['employee_name']   ?? 'Unknown';
$current_employee_id     = $_SESSION['employee_id'];
$current_department_id   = $_SESSION['department_id']   ?? null;
$current_department_name = $_SESSION['department_name'] ?? 'Unknown';
$current_unit_id         = $_SESSION['unit_id']         ?? null;
$current_unit_name       = $_SESSION['unit_name']       ?? 'Unknown';
$current_role            = (int)($_SESSION['role']      ?? 0);
$current_role_name       = $_SESSION['role_name']       ?? 'Staff';

if ($current_role !== 20) {
    if ($isApiRequest) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied. Library Staff only.']);
        exit();
    }
    header('Location: /SchoolManagement/index.php');
    exit();
}