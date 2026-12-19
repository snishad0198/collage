<?php
/**
 * Infrastructure & Labs Showcase Manager
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $tabTitle = trim($_POST['tab_title'] ?? '');
    $headline = trim($_POST['headline'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $tagsRaw = trim($_POST['tags'] ?? '');
    $tagsArr = array_filter(array_map('trim', explode(',', $tagsRaw)));
    $tagsJson = json_encode(array_values($tagsArr));
    $imageUrl = safe_media_path($_POST['current_image_url'] ?? '', 'assets/images/science-lab.jpg');

    if (!empty($_FILES['tab_image']['name'])) {
        $uploadRes = upload_file($_FILES['tab_image'], ['jpg', 'jpeg', 'png', 'webp'], 'images');
        if ($uploadRes['success']) {
            $imageUrl = $uploadRes['relative_path'];
        } else {
            $error = $uploadRes['error'];
        }
    }

    if ($error === '' && $id > 0) {
        $stmt = $pdo->prepare("UPDATE infrastructure SET tab_title = :tt, headline = :hl, description = :d, tags_json = :tj, image_url = :img WHERE id = :id");
        $stmt->execute([':tt' => $tabTitle, ':hl' => $headline, ':d' => $description, ':tj' => $tagsJson, ':img' => $imageUrl, ':id' => $id]);

        log_audit('Infrastructure Tab Updated', "Updated tab ID {$id} ('{$tabTitle}')", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Facility tab updated.');
        header("Location: " . admin_url('infrastructure.php'));
        exit;
    } else {
        $action = 'edit';
        $editId = $id;
    }
}

$editTab = null;
if ($action === 'edit' && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM infrastructure WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editTab = $stmt->fetch();
}

$tabs = $pdo->query("SELECT * FROM infrastructure ORDER BY sort_order ASC")->fetchAll();

$adminPageTitle = "Infrastructure Showcase";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-grid-2col" style="align-items: start;">
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title"><?= $editTab ? 'Edit Facility Tab' : 'Select Facility Tab' ?></h3>
      <?php if ($editTab): ?>
        <a href="<?= e(admin_url('infrastructure.php')) ?>" class="btn-action-sm btn-edit">Cancel</a>
      <?php endif; ?>
    </div>

    <?php if ($error !== ''): ?>
      <div class="admin-alert error" style="margin: 16px 20px 0 20px;"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <?php if ($editTab): ?>
      <form method="POST" action="<?= e(admin_url('infrastructure.php')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$editTab['id'] ?>">
        <input type="hidden" name="current_image_url" value="<?= e($editTab['image_url']) ?>">

        <div class="admin-form-group">
          <label for="tab_title">Tab Label</label>
          <input type="text" id="tab_title" name="tab_title" value="<?= e($editTab['tab_title']) ?>" class="input-styled" required>
        </div>

        <div class="admin-form-group">
          <label for="headline">Headline</label>
          <input type="text" id="headline" name="headline" value="<?= e($editTab['headline']) ?>" class="input-styled" required>
        </div>

        <div class="admin-form-group">
          <label for="description">Description</label>
          <textarea id="description" name="description" rows="3" class="input-styled" required><?= e($editTab['description']) ?></textarea>
        </div>

        <div class="admin-form-group">
          <label for="tags">Checklist Tags (Comma Separated)</label>
          <?php $tArr = json_decode($editTab['tags_json'], true) ?: []; ?>
          <input type="text" id="tags" name="tags" value="<?= e(implode(', ', $tArr)) ?>" class="input-styled">
        </div>

        <div class="admin-form-section">
          <label for="tab_image" style="display:block;font-weight:500;margin-bottom:8px;">Facility Photo</label>
          <div style="height: 150px; border-radius: 8px; overflow: hidden; margin-bottom: 10px; border: 1px solid var(--admin-border);">
            <img id="infraPreview" src="<?= e(media_url($editTab['image_url'])) ?>" alt="Facility" style="width: 100%; height: 100%; object-fit: cover;">
          </div>
          <input type="file" id="tab_image" name="tab_image" class="input-styled" accept="image/*" data-preview="infraPreview">
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%;">Save Facility Tab</button>
      </form>
    <?php else: ?>
      <div class="admin-card-body" style="text-align: center; padding: 36px 20px; color: var(--admin-text-muted);">
        Select Edit on any facility tab to update its headline, description, tags, and photograph.
      </div>
    <?php endif; ?>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Facility Tabs</h3>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Tab</th>
            <th>Headline</th>
            <th>Photo</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tabs as $t):
            $isEditingThis = ($editTab && (int)$editTab['id'] === (int)$t['id']);
          ?>
            <tr class="<?= $isEditingThis ? 'admin-row-editing' : '' ?>">
              <td><strong><?= e($t['tab_title']) ?></strong></td>
              <td style="color: var(--admin-text-secondary);"><?= e($t['headline']) ?></td>
              <td>
                <div style="width: 48px; height: 32px; border-radius: 4px; overflow: hidden; border: 1px solid var(--admin-border);">
                  <img src="<?= e(media_url($t['image_url'])) ?>" alt="<?= e($t['tab_title']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
              </td>
              <td style="text-align: right;">
                <a href="<?= e(admin_url('infrastructure.php?action=edit&id=' . (int)$t['id'])) ?>" class="btn-action-sm btn-edit"><?= $isEditingThis ? 'Editing' : 'Edit' ?></a>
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
