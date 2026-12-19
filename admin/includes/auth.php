<?php
/**
 * Admin Panel Authentication & Security Guard
 */

if (!ob_get_level()) {
    ob_start();
}

if (file_exists(__DIR__ . '/../../config/config.php')) {
    require_once __DIR__ . '/../../config/config.php';
    require_once __DIR__ . '/../../config/database.php';
    require_once __DIR__ . '/../../includes/functions.php';
    require_once __DIR__ . '/../../includes/crm_schema.php';
} else {
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/database.php';
    require_once __DIR__ . '/functions.php';
    require_once __DIR__ . '/crm_schema.php';
}

function sanitize_admin_return_url(?string $raw): string {
    $candidate = trim((string)$raw);
    if ($candidate === '') {
        return 'index.php';
    }
    // Strip path prefix if it came from REQUEST_URI like /collage/admin/admissions.php
    $candidate = preg_replace('#^.*/admin/#', '', $candidate);
    $candidate = ltrim($candidate, '/');
    if (preg_match('/^[a-zA-Z0-9_\-]+\.php(\?[a-zA-Z0-9_=&%\-]+)?$/', $candidate)) {
        return $candidate;
    }
    return 'index.php';
}

function require_admin(): void {
    if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        $returnUrl = sanitize_admin_return_url($_SERVER['REQUEST_URI'] ?? 'index.php');
        header("Location: " . admin_url('login.php?return=' . urlencode($returnUrl)));
        exit;
    }

    // Idle session timeout (60 minutes)
    $now = time();
    if (!empty($_SESSION['admin_last_activity']) && ($now - (int)$_SESSION['admin_last_activity']) > 3600) {
        $_SESSION = [];
        session_destroy();
        header("Location: " . admin_url('login.php?timeout=1'));
        exit;
    }
    $_SESSION['admin_last_activity'] = $now;

    // CSRF and Origin verification on all state-changing requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token) || !verify_request_origin()) {
            http_response_code(403);
            die("<div style='font-family:sans-serif;padding:28px;max-width:480px;margin:48px auto;background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;color:#991B1B;line-height:1.5;'>
                <h3 style='margin-top:0;'>403 Security Check Failed</h3>
                <p>Your session security token expired or request origin could not be verified. Please go back and refresh the form.</p>
                <a href='" . e(admin_url('index.php')) . "' style='color:#1A365D;font-weight:600;'>Return to Admin Dashboard</a>
            </div>");
        }
    }
}

/**
 * Flash Notification Helper
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash_msg'] = [
        'type' => $type,
        'message' => $message
    ];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash_msg'])) {
        $msg = $_SESSION['flash_msg'];
        unset($_SESSION['flash_msg']);
        return $msg;
    }
    return null;
}

/**
 * Brute Force Rate Limiter
 * Max 5 failed attempts per IP within 15 minutes
 */
function check_login_attempts(string $ip): bool {
    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT attempts, last_attempt FROM login_attempts WHERE ip_address = :ip LIMIT 1");
        $stmt->execute([':ip' => $ip]);
        $row = $stmt->fetch();

        if ($row) {
            $lastAttemptTime = strtotime($row['last_attempt']);
            $diffMinutes = (time() - $lastAttemptTime) / 60;

            if ($diffMinutes < 15 && (int)$row['attempts'] >= 5) {
                return false;
            }

            if ($diffMinutes >= 15) {
                $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = :ip")->execute([':ip' => $ip]);
            }
        }
        return true;
    } catch (Exception $e) {
        return true;
    }
}

function record_failed_attempt(string $ip): void {
    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, attempts, last_attempt) 
                                VALUES (:ip, 1, NOW()) 
                                ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt = NOW()");
        $stmt->execute([':ip' => $ip]);
    } catch (Exception $e) {}
}

function clear_login_attempts(string $ip): void {
    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = :ip");
        $stmt->execute([':ip' => $ip]);
    } catch (Exception $e) {}
}
