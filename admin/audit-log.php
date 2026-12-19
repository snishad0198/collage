<?php
/**
 * Security & Activity Audit Log
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'clear') {
    $pdo->exec("DELETE FROM audit_logs");
    log_audit('Audit Logs Cleared', 'Admin cleared audit log trail', $_SESSION['admin_id'], $_SESSION['admin_username']);
    set_flash('success', 'Audit log cleared.');
    header("Location: " . admin_url('audit-log.php'));
    exit;
}

$logs = $pdo->query("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 100")->fetchAll();

$adminPageTitle = "Security Audit Log";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card">
  <div class="admin-card-header">
    <div>
      <h3 class="admin-card-title">Security & Activity Audit Log</h3>
      <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin-top: 2px;">
        Recent administrative sign-ins, content updates, and security events.
      </p>
    </div>
    <?php if (!empty($logs)): ?>
      <form method="POST" action="<?= e(admin_url('audit-log.php')) ?>" class="inline-form" data-confirm="Permanently clear the audit log?">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="clear">
        <button type="submit" class="btn-action-sm btn-delete">Purge Logs</button>
      </form>
    <?php endif; ?>
  </div>

  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Timestamp</th>
          <th>User</th>
          <th>Action</th>
          <th>Details</th>
          <th>IP Address</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr>
            <td colspan="5" style="text-align: center; padding: 32px; color: var(--admin-text-muted);">
              No audit log events recorded yet.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($logs as $log): ?>
            <tr>
              <td style="font-size: 0.8rem; color: var(--admin-text-muted); white-space: nowrap; font-family: var(--font-mono); font-variant-numeric: tabular-nums;">
                <?= format_date($log['created_at'], 'd M Y, h:i:s A') ?>
              </td>
              <td><strong><?= e($log['username']) ?></strong></td>
              <td>
                <span class="badge-status <?= str_contains(strtolower($log['action']), 'fail') ? 'rejected' : 'verified' ?>">
                  <?= e($log['action']) ?>
                </span>
              </td>
              <td style="color: var(--admin-text-secondary);"><?= e($log['details']) ?></td>
              <td>
                <span style="font-family: var(--font-mono); font-size: 0.78rem; background: var(--admin-bg); padding: 2px 8px; border-radius: 4px; border: 1px solid var(--admin-border);">
                  <?= e($log['ip_address']) ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
