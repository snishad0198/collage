<?php
/**
 * Admin Logout Handler (CSRF-Protected POST)
 */

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . admin_url('index.php'));
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!verify_csrf_token($token) || !verify_request_origin()) {
    http_response_code(403);
    header("Location: " . admin_url('index.php'));
    exit;
}

if (!empty($_SESSION['admin_username'])) {
    log_audit('Admin Logout', 'User signed out', $_SESSION['admin_id'] ?? null, $_SESSION['admin_username']);
}

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

header("Location: " . admin_url('login.php'));
exit;
