<?php
/**
 * Upcoming ITI Trades Manager
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? 'create';

    if ($formAction === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $pdo->prepare("DELETE FROM iti_trades WHERE id = :id")->execute([':id' => $delId]);
            log_audit('ITI Trade Deleted', "Deleted trade ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Trade deleted.');
        }
        header("Location: " . admin_url('iti.php'));
        exit;
    }

    $tradeName = trim($_POST['trade_name'] ?? '');
    $duration = trim($_POST['course_duration'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $iconType = in_array($_POST['icon_type'] ?? 'zap', ['zap', 'tool', 'monitor', 'sun'], true) ? $_POST['icon_type'] : 'zap';
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($tradeName === '' || $duration === '') {
        set_flash('error', 'Trade name and course duration are required.');
        header("Location: " . admin_url('iti.php'));
        exit;
    }

    if ($formAction === 'create') {
        $stmt = $pdo->prepare("INSERT INTO iti_trades (trade_name, course_duration, description, icon_type, sort_order, is_active) VALUES (:tn, :cd, :d, :it, :so, :ia)");
        $stmt->execute([':tn' => $tradeName, ':cd' => $duration, ':d' => $description, ':it' => $iconType, ':so' => $sortOrder, ':ia' => $isActive]);
        log_audit('ITI Trade Added', "Added trade '{$tradeName}'", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'ITI trade added.');
    } elseif ($formAction === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE iti_trades SET trade_name = :tn, course_duration = :cd, description = :d, icon_type = :it, sort_order = :so, is_active = :ia WHERE id = :id");
        $stmt->execute([':tn' => $tradeName, ':cd' => $duration, ':d' => $description, ':it' => $iconType, ':so' => $sortOrder, ':ia' => $isActive, ':id' => $id]);
        log_audit('ITI Trade Updated', "Updated trade ID {$id}", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'ITI trade updated.');
    }
    header("Location: " . admin_url('iti.php'));
    exit;
}

$editTrade = null;
if ($action === 'edit' && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM iti_trades WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editTrade = $stmt->fetch();
}

$trades = $pdo->query("SELECT * FROM iti_trades ORDER BY sort_order ASC")->fetchAll();

$adminPageTitle = "ITI Vocational Trades";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-grid-2col" style="align-items: start;">
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title"><?= $editTrade ? 'Edit ITI Trade' : 'Add ITI Trade' ?></h3>
      <?php if ($editTrade): ?>
        <a href="<?= e(admin_url('iti.php')) ?>" class="btn-action-sm btn-edit">Cancel</a>
      <?php endif; ?>
    </div>

    <form method="POST" action="<?= e(admin_url('iti.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="<?= $editTrade ? 'update' : 'create' ?>">
      <?php if ($editTrade): ?>
        <input type="hidden" name="id" value="<?= (int)$editTrade['id'] ?>">
      <?php endif; ?>

      <div class="admin-form-group">
        <label for="trade_name">Trade Title</label>
        <input type="text" id="trade_name" name="trade_name" value="<?= e($editTrade['trade_name'] ?? '') ?>" class="input-styled" required>
      </div>

      <div class="admin-form-group">
        <label for="course_duration">Course Duration</label>
        <input type="text" id="course_duration" name="course_duration" value="<?= e($editTrade['course_duration'] ?? '2-Year NCVT Course') ?>" class="input-styled" required>
      </div>

      <div class="admin-form-group">
        <label for="description">Workshop Focus</label>
        <textarea id="description" name="description" rows="2" class="input-styled"><?= e($editTrade['description'] ?? '') ?></textarea>
      </div>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="icon_type">Icon Category</label>
          <select id="icon_type" name="icon_type" class="input-styled">
            <option value="zap" <?= (($editTrade['icon_type'] ?? '') === 'zap') ? 'selected' : '' ?>>Electrical / Power</option>
            <option value="tool" <?= (($editTrade['icon_type'] ?? '') === 'tool') ? 'selected' : '' ?>>Fitter & Mechanical</option>
            <option value="monitor" <?= (($editTrade['icon_type'] ?? '') === 'monitor') ? 'selected' : '' ?>>Computer & IT (COPA)</option>
            <option value="sun" <?= (($editTrade['icon_type'] ?? '') === 'sun') ? 'selected' : '' ?>>Solar & Green Energy</option>
          </select>
        </div>

        <div class="admin-form-group">
          <label for="sort_order">Sort Order</label>
          <input type="number" id="sort_order" name="sort_order" value="<?= (int)($editTrade['sort_order'] ?? 1) ?>" class="input-styled">
        </div>
      </div>

      <div class="admin-form-group">
        <label style="display: flex; flex-direction: row; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" name="is_active" value="1" <?= (!isset($editTrade) || $editTrade['is_active']) ? 'checked' : '' ?>>
          <span>Active & Visible</span>
        </label>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;"><?= $editTrade ? 'Update Trade' : 'Add Trade' ?></button>
    </form>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Configured Trades (<?= count($trades) ?>)</h3>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Order</th>
            <th>Trade Name</th>
            <th>Duration</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($trades as $tr): ?>
            <tr>
              <td style="font-family: var(--font-mono); font-variant-numeric: tabular-nums;">#<?= (int)$tr['sort_order'] ?></td>
              <td><strong><?= e($tr['trade_name']) ?></strong></td>
              <td style="color: var(--admin-text-secondary);"><?= e($tr['course_duration']) ?></td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 6px;">
                  <a href="<?= e(admin_url('iti.php?action=edit&id=' . (int)$tr['id'])) ?>" class="btn-action-sm btn-edit">Edit</a>
                  <form method="POST" action="<?= e(admin_url('iti.php')) ?>" class="inline-form" data-confirm="Delete trade '<?= e($tr['trade_name']) ?>'?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$tr['id'] ?>">
                    <button type="submit" class="btn-action-sm btn-delete">Del</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
