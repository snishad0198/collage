<?php
/**
 * Campus Photo Gallery Manager
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? 'create';

    if ($formAction === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $pdo->prepare("DELETE FROM gallery WHERE id = :id")->execute([':id' => $delId]);
            log_audit('Photo Deleted', "Deleted photo ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Photo deleted.');
        }
        header("Location: " . admin_url('gallery.php'));
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'Campus');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if ($title === '') {
        $error = 'Photo title is required.';
    } elseif (empty($_FILES['gallery_image']['name'])) {
        $error = 'Select an image file to upload.';
    } else {
        $uploadRes = upload_file($_FILES['gallery_image'], ['jpg', 'jpeg', 'png', 'webp'], 'images');
        if ($uploadRes['success']) {
            $stmt = $pdo->prepare("INSERT INTO gallery (title, category, image_url, sort_order) VALUES (:t, :c, :img, :s)");
            $stmt->execute([':t' => $title, ':c' => $category, ':img' => $uploadRes['relative_path'], ':s' => $sortOrder]);
            log_audit('Photo Added', "Added gallery photo '{$title}'", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Photo added to gallery.');
            header("Location: " . admin_url('gallery.php'));
            exit;
        } else {
            $error = $uploadRes['error'];
        }
    }
}

$photos = $pdo->query("SELECT * FROM gallery ORDER BY sort_order ASC, created_at DESC")->fetchAll();

$adminPageTitle = "Campus Photo Gallery";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-grid-2col" style="align-items: start;">
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Upload Photo</h3>
    </div>

    <?php if ($error !== ''): ?>
      <div class="admin-alert error" style="margin: 16px 20px 0 20px;"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="<?= e(admin_url('gallery.php')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="create">
      <div class="admin-form-group">
        <label for="title">Photo Caption</label>
        <input type="text" id="title" name="title" class="input-styled" placeholder="Science Laboratory Practical" required>
      </div>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="category">Category</label>
          <select id="category" name="category" class="input-styled">
            <option value="Campus">Campus Grounds</option>
            <option value="Labs">Science Laboratories</option>
            <option value="Classrooms">Smart Classrooms</option>
            <option value="Events">Annual Events & Sports</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="sort_order">Sort Order</label>
          <input type="number" id="sort_order" name="sort_order" value="1" class="input-styled">
        </div>
      </div>

      <div class="admin-form-group">
        <label for="gallery_image">Photo File</label>
        <input type="file" id="gallery_image" name="gallery_image" class="input-styled" accept="image/*" required>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;">Upload Photo</button>
    </form>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Gallery Photos (<?= count($photos) ?>)</h3>
    </div>

    <div class="admin-card-body">
      <?php if (empty($photos)): ?>
        <p style="text-align: center; color: var(--admin-text-muted); padding: 24px;">No campus photos uploaded yet.</p>
      <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 16px;">
          <?php foreach ($photos as $p): ?>
            <div style="border: 1px solid var(--admin-border); border-radius: var(--radius-sm); overflow: hidden; background: var(--admin-surface);">
              <div style="height: 120px; overflow: hidden; background: var(--admin-bg);">
                <img src="<?= e(media_url($p['image_url'])) ?>" alt="<?= e($p['title']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
              </div>
              <div style="padding: 12px;">
                <div style="font-size: 0.85rem; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= e($p['title']) ?></div>
                <div style="font-size: 0.75rem; color: var(--admin-text-muted); margin-top: 2px;"><?= e($p['category']) ?></div>
                <form method="POST" action="<?= e(admin_url('gallery.php')) ?>" style="padding: 0; margin-top: 10px;" data-confirm="Delete photo '<?= e($p['title']) ?>'?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="form_action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn-action-sm btn-delete" style="width: 100%;">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
