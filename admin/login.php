<?php
/**
 * Admin Login Portal - Nishad Inter College
 */

require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: " . admin_url('index.php'));
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$error = '';
$infoMsg = isset($_GET['timeout']) ? 'Your session expired due to inactivity. Please sign in again.' : '';
$returnUrl = sanitize_admin_return_url($_GET['return'] ?? 'index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token) || !verify_request_origin()) {
        $error = 'Security session expired. Refresh the page and try again.';
    } elseif (!check_login_attempts($ip)) {
        $error = 'Too many failed login attempts. Access temporarily locked for 15 minutes.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Enter both username and password.';
        } else {
            try {
                $pdo = Database::getConnection();
                $stmt = $pdo->prepare("SELECT id, username, password_hash, email, role FROM admins WHERE username = :u LIMIT 1");
                $stmt->execute([':u' => $username]);
                $admin = $stmt->fetch();

                if ($admin && password_verify($password, $admin['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_role'] = $admin['role'];
                    $_SESSION['admin_last_activity'] = time();

                    clear_login_attempts($ip);
                    $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = :id")->execute([':id' => $admin['id']]);
                    log_audit('Admin Login', 'Successful login from IP ' . $ip, $admin['id'], $admin['username']);

                    $target = sanitize_admin_return_url($returnUrl);
                    header("Location: " . admin_url($target));
                    exit;
                } else {
                    record_failed_attempt($ip);
                    log_audit('Failed Login Attempt', "Failed login attempt for username '{$username}' from IP {$ip}");
                    $error = 'Invalid administrative username or password.';
                }
            } catch (Exception $e) {
                error_log("Login error: " . $e->getMessage());
                $error = 'Internal authentication error.';
            }
        }
    }
}

$collegeName = get_setting('college_name', 'Nishad Inter College');
$logoUrl = get_setting('logo_url', 'assets/images/logo.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#1A365D">
  <link rel="icon" href="<?= e(site_url('favicon.ico')) ?>" sizes="any">
  <link rel="icon" type="image/svg+xml" href="<?= e(site_url('assets/images/favicon.svg')) ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= e(site_url('assets/images/favicon-32x32.png')) ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= e(site_url('assets/images/apple-touch-icon.png')) ?>">
  <title>Sign In | <?= e($collegeName) ?> Administration</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(admin_url('css/admin.css')) ?>?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
</head>
<body class="admin-login-page">

  <main class="login-card">
    <div class="login-brand">
      <div style="display:inline-flex;align-items:center;justify-content:center;color:#1A365D;">
        <?= render_brand_mark($logoUrl, $collegeName, 44, 'brand-crest-mark') ?>
      </div>
      <h1><?= e($collegeName) ?></h1>
      <p>Administrative Console</p>
    </div>

    <?php if ($infoMsg !== ''): ?>
      <div class="admin-alert error" role="status">
        <span><?= e($infoMsg) ?></span>
      </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="admin-alert error" role="alert">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(admin_url('login.php')) ?><?= ($returnUrl !== 'index.php') ? '?return=' . urlencode($returnUrl) : '' ?>">
      <?= csrf_field() ?>
      <div class="admin-form-group">
        <label for="adminUsername">Username</label>
        <input type="text" id="adminUsername" name="username" class="input-styled" placeholder="Username" autocomplete="username" required autofocus>
      </div>

      <div class="admin-form-group" style="margin-bottom: 20px;">
        <label for="adminPassword">Password</label>
        <input type="password" id="adminPassword" name="password" class="input-styled" placeholder="Password" autocomplete="current-password" required>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
        Sign In
      </button>
    </form>

    <div style="margin-top: 20px; text-align: center; border-top: 1px solid var(--admin-border); padding-top: 16px; font-size: 0.8rem; color: var(--admin-text-muted);">
      <a href="<?= e(site_url('index.php')) ?>" style="color: var(--admin-text-secondary);">Return to Public Website</a>
    </div>
  </main>

</body>
</html>
