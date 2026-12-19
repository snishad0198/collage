<?php
/**
 * Navigation Menu Manager (Header & Footer Links)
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
            $pdo->prepare("DELETE FROM nav_links WHERE id = :id")->execute([':id' => $delId]);
            log_audit('Nav Link Deleted', "Deleted link ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Navigation link deleted.');
        }
        header("Location: " . admin_url('navigation.php'));
        exit;
    }

    if ($formAction === 'toggle') {
        $togId = (int)($_POST['id'] ?? 0);
        if ($togId > 0) {
            $pdo->prepare("UPDATE nav_links SET is_active = NOT is_active WHERE id = :id")->execute([':id' => $togId]);
            set_flash('success', 'Navigation status updated.');
        }
        header("Location: " . admin_url('navigation.php'));
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $rawUrl = trim($_POST['url'] ?? '');
    $url = safe_href($rawUrl, '');
    $location = in_array($_POST['location'] ?? 'both', ['header', 'footer', 'both'], true) ? $_POST['location'] : 'both';
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $target = in_array($_POST['target'] ?? '_self', ['_self', '_blank'], true) ? $_POST['target'] : '_self';

    if ($title === '' || $url === '') {
        set_flash('error', 'Title and a valid destination URL are required.');
        header("Location: " . admin_url('navigation.php'));
        exit;
    }

    if ($formAction === 'create') {
        $stmt = $pdo->prepare("INSERT INTO nav_links (title, url, location, sort_order, is_active, target) VALUES (:t, :u, :l, :s, :a, :tar)");
        $stmt->execute([':t' => $title, ':u' => $url, ':l' => $location, ':s' => $sortOrder, ':a' => $isActive, ':tar' => $target]);
        log_audit('Nav Link Created', "Created link '{$title}'", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Navigation link added.');
    } elseif ($formAction === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE nav_links SET title = :t, url = :u, location = :l, sort_order = :s, is_active = :a, target = :tar WHERE id = :id");
        $stmt->execute([':t' => $title, ':u' => $url, ':l' => $location, ':s' => $sortOrder, ':a' => $isActive, ':tar' => $target, ':id' => $id]);
        log_audit('Nav Link Updated', "Updated link ID {$id} ('{$title}')", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Navigation link updated.');
    }
    header("Location: " . admin_url('navigation.php'));
    exit;
}

$editLink = null;
if ($action === 'edit' && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM nav_links WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editLink = $stmt->fetch();
}

$links = $pdo->query("SELECT * FROM nav_links ORDER BY location, sort_order ASC")->fetchAll();

$adminPageTitle = "Navigation Links";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-grid-2col" style="align-items: start;">
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title"><?= $editLink ? 'Edit Navigation Link' : 'Add Navigation Link' ?></h3>
      <?php if ($editLink): ?>
        <a href="<?= e(admin_url('navigation.php')) ?>" class="btn-action-sm btn-edit">Cancel</a>
      <?php endif; ?>
    </div>

    <form method="POST" action="<?= e(admin_url('navigation.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="<?= $editLink ? 'update' : 'create' ?>">
      <?php if ($editLink): ?>
        <input type="hidden" name="id" value="<?= (int)$editLink['id'] ?>">
      <?php endif; ?>

      <div class="admin-form-group">
        <label for="title">Link Label</label>
        <input type="text" id="title" name="title" value="<?= e($editLink['title'] ?? '') ?>" class="input-styled" required>
      </div>

      <div class="admin-form-group">
        <label for="url">Destination URL</label>
        <input type="text" id="url" name="url" value="<?= e($editLink['url'] ?? '') ?>" class="input-styled" placeholder="courses.php or index.php#wings" required>
      </div>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="location">Display Location</label>
          <select id="location" name="location" class="input-styled">
            <option value="both" <?= (($editLink['location'] ?? 'both') === 'both') ? 'selected' : '' ?>>Header & Footer</option>
            <option value="header" <?= (($editLink['location'] ?? '') === 'header') ? 'selected' : '' ?>>Header Only</option>
            <option value="footer" <?= (($editLink['location'] ?? '') === 'footer') ? 'selected' : '' ?>>Footer Only</option>
          </select>
        </div>

        <div class="admin-form-group">
          <label for="sort_order">Sort Order</label>
          <input type="number" id="sort_order" name="sort_order" value="<?= (int)($editLink['sort_order'] ?? 0) ?>" class="input-styled">
        </div>
      </div>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="target">Target</label>
          <select id="target" name="target" class="input-styled">
            <option value="_self" <?= (($editLink['target'] ?? '_self') === '_self') ? 'selected' : '' ?>>Same Window</option>
            <option value="_blank" <?= (($editLink['target'] ?? '') === '_blank') ? 'selected' : '' ?>>New Tab</option>
          </select>
        </div>

        <div class="admin-form-group" style="justify-content: center;">
          <label style="display: flex; flex-direction: row; align-items: center; gap: 8px; cursor: pointer; margin-top: 18px;">
            <input type="checkbox" name="is_active" value="1" <?= (!isset($editLink) || $editLink['is_active']) ? 'checked' : '' ?>>
            <span>Active</span>
          </label>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;"><?= $editLink ? 'Update Link' : 'Add Link' ?></button>
    </form>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Configured Links (<?= count($links) ?>)</h3>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Order</th>
            <th>Link</th>
            <th>Location</th>
            <th>Status</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($links as $link):
            $isEditingThis = ($editLink && (int)$editLink['id'] === (int)$link['id']);
          ?>
            <tr class="<?= $isEditingThis ? 'admin-row-editing' : '' ?>">
              <td style="font-family: var(--font-mono); font-variant-numeric: tabular-nums;">#<?= (int)$link['sort_order'] ?></td>
              <td>
                <strong><?= e($link['title']) ?></strong>
                <div style="font-size: 0.75rem; color: var(--admin-text-muted); font-family: var(--font-mono);"><?= e($link['url']) ?></div>
              </td>
              <td><span class="badge-status draft"><?= e(ucfirst($link['location'])) ?></span></td>
              <td>
                <form method="POST" action="<?= e(admin_url('navigation.php')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="form_action" value="toggle">
                  <input type="hidden" name="id" value="<?= (int)$link['id'] ?>">
                  <button type="submit" class="badge-status <?= $link['is_active'] ? 'active' : 'inactive' ?>" style="cursor:pointer;">
                    <?= $link['is_active'] ? 'Active' : 'Disabled' ?>
                  </button>
                </form>
              </td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 6px;">
                  <a href="<?= e(admin_url('navigation.php?action=edit&id=' . (int)$link['id'])) ?>" class="btn-action-sm btn-edit"><?= $isEditingThis ? 'Editing' : 'Edit' ?></a>
                  <form method="POST" action="<?= e(admin_url('navigation.php')) ?>" class="inline-form" data-confirm="Delete link '<?= e($link['title']) ?>'?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$link['id'] ?>">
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
