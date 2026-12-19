<?php
/**
 * CMS Page Builder & Policy Pages Manager
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? 'update';

    if ($formAction === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $pdo->prepare("DELETE FROM pages WHERE id = :id AND is_system = 0")->execute([':id' => $delId]);
            log_audit('Page Deleted', "Deleted custom page ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Page deleted.');
        }
        header("Location: " . admin_url('pages.php'));
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $slugInput = trim($_POST['slug'] ?? '');
    $slug = $slugInput !== '' ? slugify($slugInput) : slugify($title);
    $content = sanitize_rich_html((string)($_POST['content'] ?? ''));
    $metaTitle = trim($_POST['meta_title'] ?? '');
    $metaDesc = trim($_POST['meta_description'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($title === '' || trim(strip_tags($content)) === '') {
        $error = 'Page title and content are required.';
    }

    if ($error === '') {
        if ($formAction === 'create') {
            $check = $pdo->prepare("SELECT COUNT(*) FROM pages WHERE slug = :s");
            $check->execute([':s' => $slug]);
            if ($check->fetchColumn() > 0) {
                $slug .= '-' . time();
            }
            $stmt = $pdo->prepare("INSERT INTO pages (title, slug, content, meta_title, meta_description, is_system, is_active) VALUES (:t, :s, :c, :mt, :md, 0, :ia)");
            $stmt->execute([':t' => $title, ':s' => $slug, ':c' => $content, ':mt' => $metaTitle, ':md' => $metaDesc, ':ia' => $isActive]);
            log_audit('Page Created', "Created custom page '{$title}'", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Page created.');
        } elseif ($formAction === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE pages SET title = :t, content = :c, meta_title = :mt, meta_description = :md, is_active = :ia WHERE id = :id");
            $stmt->execute([':t' => $title, ':c' => $content, ':mt' => $metaTitle, ':md' => $metaDesc, ':ia' => $isActive, ':id' => $id]);
            log_audit('Page Updated', "Updated page ID {$id} ('{$title}')", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Page updated.');
        }
        header("Location: " . admin_url('pages.php'));
        exit;
    } else {
        $action = ($formAction === 'update') ? 'edit' : 'add';
        $editId = (int)($_POST['id'] ?? 0);
    }
}

$editPage = null;
if (($action === 'edit' || $action === 'add') && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editPage = $stmt->fetch();
}

$pages = $pdo->query("SELECT * FROM pages ORDER BY is_system DESC, title ASC")->fetchAll();

$adminPageTitle = "Policy & Institutional Pages";
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'edit' || $action === 'add'): ?>
  <div class="admin-card" style="max-width: 880px; margin: 0 auto;">
    <div class="admin-card-header">
      <h3 class="admin-card-title"><?= $editPage ? 'Edit Page: ' . e($editPage['title']) : 'Create Custom Page' ?></h3>
      <a href="<?= e(admin_url('pages.php')) ?>" class="btn-action-sm btn-edit">Back to Pages</a>
    </div>

    <?php if ($error !== ''): ?>
      <div class="admin-alert error" style="margin: 20px 20px 0 20px;"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="<?= e(admin_url('pages.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="<?= $editPage ? 'update' : 'create' ?>">
      <?php if ($editPage): ?>
        <input type="hidden" name="id" value="<?= (int)$editPage['id'] ?>">
      <?php endif; ?>

      <div class="admin-grid-2col">
        <div class="admin-form-group">
          <label for="title">Page Title</label>
          <input type="text" id="title" name="title" value="<?= e($editPage['title'] ?? '') ?>" class="input-styled" required>
        </div>

        <div class="admin-form-group">
          <label for="slug">Slug</label>
          <input type="text" id="slug" name="slug" value="<?= e($editPage['slug'] ?? '') ?>" class="input-styled" <?= ($editPage && $editPage['is_system']) ? 'readonly style="background: var(--admin-bg);"' : '' ?> required>
          <?php if ($editPage && $editPage['is_system']): ?>
            <div class="admin-form-hint">System route slug is fixed.</div>
          <?php endif; ?>
        </div>
      </div>

      <div class="admin-form-group">
        <label for="content">Page Body (Safe HTML Supported)</label>
        <textarea id="content" name="content" rows="14" class="input-styled" style="font-family: var(--font-mono); font-size: 0.88rem;" required><?= e($editPage['content'] ?? '') ?></textarea>
      </div>

      <div class="admin-form-section">
        <h4>SEO Metadata</h4>
        <div class="admin-form-group">
          <label for="meta_title">Meta Title</label>
          <input type="text" id="meta_title" name="meta_title" value="<?= e($editPage['meta_title'] ?? '') ?>" class="input-styled">
        </div>
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="meta_description">Meta Description</label>
          <textarea id="meta_description" name="meta_description" rows="2" class="input-styled"><?= e($editPage['meta_description'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="admin-form-group" style="margin-bottom: 20px;">
        <label style="display: flex; flex-direction: row; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" name="is_active" value="1" <?= (!isset($editPage) || $editPage['is_active']) ? 'checked' : '' ?>>
          <span>Active & Visible</span>
        </label>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">Save Page Changes</button>
    </form>
  </div>

<?php else: ?>
  <div class="admin-card">
    <div class="admin-card-header">
      <div>
        <h3 class="admin-card-title">Policy & Institutional Pages</h3>
        <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin-top: 2px;">
          Editable policy documents, fee notes, and statutory disclosure pages.
        </p>
      </div>
      <a href="<?= e(admin_url('pages.php?action=add')) ?>" class="btn btn-primary btn-sm">Create Page</a>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Title</th>
            <th>Route</th>
            <th>Type</th>
            <th>Updated</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pages as $p): ?>
            <tr>
              <td><strong><?= e($p['title']) ?></strong></td>
              <td><code style="font-family: var(--font-mono); font-size: 0.82rem;">/<?= e($p['slug']) ?>.php</code></td>
              <td>
                <span class="badge-status <?= $p['is_system'] ? 'verified' : 'pending' ?>">
                  <?= $p['is_system'] ? 'System Policy' : 'Custom' ?>
                </span>
              </td>
              <td style="font-size: 0.82rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;"><?= format_date($p['updated_at']) ?></td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 6px;">
                  <?php if ($p['is_system']): ?>
                    <a href="<?= e(site_url($p['slug'] . '.php')) ?>" target="_blank" rel="noopener noreferrer" class="btn-action-sm btn-view">View</a>
                  <?php endif; ?>
                  <a href="<?= e(admin_url('pages.php?action=edit&id=' . (int)$p['id'])) ?>" class="btn-action-sm btn-edit">Edit</a>
                  <?php if (!$p['is_system']): ?>
                    <form method="POST" action="<?= e(admin_url('pages.php')) ?>" class="inline-form" data-confirm="Delete page '<?= e($p['title']) ?>'?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="form_action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                      <button type="submit" class="btn-action-sm btn-delete">Del</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
