<?php
/**
 * Admin Change Password Module
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPass = trim($_POST['current_password'] ?? '');
    $newPass = trim($_POST['new_password'] ?? '');
    $confirmPass = trim($_POST['confirm_password'] ?? '');

    if ($currentPass === '' || $newPass === '' || $confirmPass === '') {
        $error = 'All password fields are required.';
    } elseif ($newPass !== $confirmPass) {
        $error = 'New password and confirmation do not match.';
    } elseif (strlen($newPass) < 8) {
        $error = 'New password must be at least 8 characters long.';
    } elseif ($newPass === $currentPass) {
        $error = 'New password must differ from your current password.';
    } else {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("SELECT password_hash FROM admins WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $_SESSION['admin_id']]);
            $user = $stmt->fetch();

            if ($user && password_verify($currentPass, $user['password_hash'])) {
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $updateStmt = $pdo->prepare("UPDATE admins SET password_hash = :hash WHERE id = :id");
                $updateStmt->execute([
                    ':hash' => $newHash,
                    ':id' => $_SESSION['admin_id']
                ]);

                session_regenerate_id(true);
                log_audit('Password Changed', 'Administrative password updated', $_SESSION['admin_id'], $_SESSION['admin_username']);
                set_flash('success', 'Password updated.');
                header("Location: " . admin_url('change-password.php'));
                exit;
            } else {
                $error = 'Current password is incorrect.';
            }
        } catch (Exception $e) {
            error_log("Password update error: " . $e->getMessage());
            $error = 'Unable to update password right now.';
        }
    }
}

$adminPageTitle = "Change Password";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card" style="max-width: 520px; margin: 0 auto;">
  <div class="admin-card-header">
    <h2 class="admin-card-title">Change Administrative Password</h2>
  </div>

  <?php if ($error !== ''): ?>
    <div class="admin-alert error" style="margin: 20px 20px 0 20px;"><span><?= e($error) ?></span></div>
  <?php endif; ?>

  <form method="POST" action="<?= e(admin_url('change-password.php')) ?>">
    <?= csrf_field() ?>

    <div class="admin-form-group">
      <label for="current_password">Current Password</label>
      <input type="password" id="current_password" name="current_password" class="input-styled" autocomplete="current-password" required>
    </div>

    <div class="admin-form-group">
      <label for="new_password">New Password</label>
      <input type="password" id="new_password" name="new_password" class="input-styled" minlength="8" autocomplete="new-password" required>
      <div class="admin-form-hint">Minimum 8 characters with letters, numbers, and symbols.</div>
    </div>

    <div class="admin-form-group">
      <label for="confirm_password">Confirm New Password</label>
      <input type="password" id="confirm_password" name="confirm_password" class="input-styled" minlength="8" autocomplete="new-password" required>
    </div>

    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 8px;">Update Password</button>
  </form>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
