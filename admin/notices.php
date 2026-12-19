<?php
/**
 * Notices & Circulars Manager
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? 'create';

    if ($formAction === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $pdo->prepare("DELETE FROM notices WHERE id = :id")->execute([':id' => $delId]);
            log_audit('Notice Deleted', "Deleted notice ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Notice deleted.');
        }
        header("Location: " . admin_url('notices.php'));
        exit;
    }

    if ($formAction === 'toggle_pin') {
        $pinId = (int)($_POST['id'] ?? 0);
        if ($pinId > 0) {
            $pdo->prepare("UPDATE notices SET is_pinned = NOT is_pinned WHERE id = :id")->execute([':id' => $pinId]);
            set_flash('success', 'Pinned status updated.');
        }
        header("Location: " . admin_url('notices.php'));
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $content = trim($_POST['content'] ?? '');
    $isPinned = isset($_POST['is_pinned']) ? 1 : 0;
    $isTicker = isset($_POST['is_ticker']) ? 1 : 0;
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $rawDate = trim($_POST['publish_date'] ?? '');
    $dt = DateTime::createFromFormat('Y-m-d', $rawDate);
    $publishDate = ($dt && $dt->format('Y-m-d') === $rawDate) ? $rawDate : date('Y-m-d');
    $attachmentUrl = safe_media_path($_POST['current_attachment_url'] ?? '', '');

    if (!empty($_FILES['attachment_file']['name'])) {
        $uploadRes = upload_file($_FILES['attachment_file'], ['pdf', 'doc', 'docx', 'png', 'jpg'], 'documents');
        if ($uploadRes['success']) {
            $attachmentUrl = $uploadRes['relative_path'];
        } else {
            $error = $uploadRes['error'];
        }
    }

    if ($title === '') {
        $error = 'Notice title is required.';
    }

    if ($error === '') {
        if ($formAction === 'create') {
            $stmt = $pdo->prepare("INSERT INTO notices (title, category, content, attachment_url, is_pinned, is_ticker, publish_date, is_active) VALUES (:t, :cat, :c, :att, :p, :tk, :pd, :ia)");
            $stmt->execute([':t' => $title, ':cat' => $category, ':c' => $content, ':att' => $attachmentUrl, ':p' => $isPinned, ':tk' => $isTicker, ':pd' => $publishDate, ':ia' => $isActive]);
            log_audit('Notice Created', "Created notice '{$title}'", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Notice published.');
        } elseif ($formAction === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE notices SET title = :t, category = :cat, content = :c, attachment_url = :att, is_pinned = :p, is_ticker = :tk, publish_date = :pd, is_active = :ia WHERE id = :id");
            $stmt->execute([':t' => $title, ':cat' => $category, ':c' => $content, ':att' => $attachmentUrl, ':p' => $isPinned, ':tk' => $isTicker, ':pd' => $publishDate, ':ia' => $isActive, ':id' => $id]);
            log_audit('Notice Updated', "Updated notice ID {$id}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Notice updated.');
        }
        header("Location: " . admin_url('notices.php'));
        exit;
    } else {
        $action = ($formAction === 'update') ? 'edit' : 'add';
        $editId = (int)($_POST['id'] ?? 0);
    }
}

$editNotice = null;
if (($action === 'edit' || $action === 'add') && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM notices WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editNotice = $stmt->fetch();
}

$notices = $pdo->query("SELECT * FROM notices ORDER BY is_pinned DESC, publish_date DESC")->fetchAll();

$adminPageTitle = "Notices & Circulars";
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
  <div class="admin-card" style="max-width: 800px; margin: 0 auto;">
    <div class="admin-card-header">
      <h3 class="admin-card-title"><?= $editNotice ? 'Edit Notice Circular' : 'Create Notice' ?></h3>
      <a href="<?= e(admin_url('notices.php')) ?>" class="btn-action-sm btn-edit">Back to Notices</a>
    </div>

    <?php if ($error !== ''): ?>
      <div class="admin-alert error" style="margin: 20px 20px 0 20px;"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="<?= e(admin_url('notices.php')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="<?= $editNotice ? 'update' : 'create' ?>">
      <?php if ($editNotice): ?>
        <input type="hidden" name="id" value="<?= (int)$editNotice['id'] ?>">
        <input type="hidden" name="current_attachment_url" value="<?= e($editNotice['attachment_url'] ?? '') ?>">
      <?php endif; ?>

      <div class="admin-form-group">
        <label for="title">Notice Title</label>
        <input type="text" id="title" name="title" value="<?= e($editNotice['title'] ?? '') ?>" class="input-styled" placeholder="U.P. Board Pre-Registration 2026-27 Announced" required>
      </div>

      <div class="admin-grid-2col">
        <div class="admin-form-group">
          <label for="category">Category</label>
          <select id="category" name="category" class="input-styled">
            <option value="Admission" <?= (($editNotice['category'] ?? '') === 'Admission' || ($editNotice['category'] ?? '') === 'Admissions') ? 'selected' : '' ?>>Admission</option>
            <option value="Examination" <?= (($editNotice['category'] ?? '') === 'Examination' || ($editNotice['category'] ?? '') === 'Examinations') ? 'selected' : '' ?>>Examination</option>
            <option value="UP Board" <?= (($editNotice['category'] ?? '') === 'UP Board') ? 'selected' : '' ?>>U.P. Board</option>
            <option value="Academic" <?= (($editNotice['category'] ?? '') === 'Academic') ? 'selected' : '' ?>>Academic</option>
            <option value="Holiday" <?= (($editNotice['category'] ?? '') === 'Holiday') ? 'selected' : '' ?>>Holiday / Schedule</option>
            <option value="Events" <?= (($editNotice['category'] ?? '') === 'Events') ? 'selected' : '' ?>>Events & Sports</option>
            <option value="General" <?= (($editNotice['category'] ?? '') === 'General') ? 'selected' : '' ?>>General</option>
          </select>
        </div>

        <div class="admin-form-group">
          <label for="publish_date">Publish Date</label>
          <input type="date" id="publish_date" name="publish_date" value="<?= e($editNotice['publish_date'] ?? date('Y-m-d')) ?>" class="input-styled" required>
        </div>
      </div>

      <div class="admin-form-group">
        <label for="content">Notice Details</label>
        <textarea id="content" name="content" rows="5" class="input-styled" placeholder="Detailed instructions for students and parents"><?= e($editNotice['content'] ?? '') ?></textarea>
      </div>

      <div class="admin-form-section">
        <label for="attachment_file" style="display:block;font-weight:500;margin-bottom:8px;">Circular Attachment (Optional)</label>
        <?php if (!empty($editNotice['attachment_url'])): ?>
          <div style="font-size: 0.82rem; margin-bottom: 8px;">
            Current File: <a href="<?= e(media_url($editNotice['attachment_url'])) ?>" target="_blank" rel="noopener noreferrer">View Attached Document</a>
          </div>
        <?php endif; ?>
        <input type="file" id="attachment_file" name="attachment_file" class="input-styled" accept=".pdf,.doc,.docx,.png,.jpg">
        <div class="admin-form-hint">Accepted: PDF, DOC, DOCX, PNG, JPG (max 10 MB).</div>
      </div>

      <div style="display: flex; gap: 20px; margin: 16px 0 24px 0; flex-wrap: wrap;">
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" name="is_pinned" value="1" <?= (!empty($editNotice['is_pinned'])) ? 'checked' : '' ?>>
          <span>Pin to top</span>
        </label>
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" name="is_ticker" value="1" <?= (!isset($editNotice) || !empty($editNotice['is_ticker'])) ? 'checked' : '' ?>>
          <span>Show in notice bar</span>
        </label>
        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
          <input type="checkbox" name="is_active" value="1" <?= (!isset($editNotice) || !empty($editNotice['is_active'])) ? 'checked' : '' ?>>
          <span>Published</span>
        </label>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
        <?= $editNotice ? 'Update Notice' : 'Publish Notice' ?>
      </button>
    </form>
  </div>

<?php else: ?>
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">All Notices & Circulars (<?= count($notices) ?>)</h3>
      <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <input type="text" id="tableSearchInput" placeholder="Search" class="input-styled" style="width: 200px;">
        <a href="<?= e(admin_url('notices.php?action=add')) ?>" class="btn btn-primary btn-sm">New Notice</a>
      </div>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Title</th>
            <th>Category</th>
            <th>Ticker</th>
            <th>File</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($notices as $n): ?>
            <tr>
              <td style="white-space: nowrap; font-variant-numeric: tabular-nums; font-size: 0.82rem;"><?= format_date($n['publish_date'], 'd M Y') ?></td>
              <td>
                <?php if ($n['is_pinned']): ?>
                  <span class="badge-status pending" style="margin-right: 6px;">Pinned</span>
                <?php endif; ?>
                <strong><?= e($n['title']) ?></strong>
              </td>
              <td><span class="badge-status draft"><?= e($n['category']) ?></span></td>
              <td><?= $n['is_ticker'] ? 'Visible' : '—' ?></td>
              <td>
                <?php if (!empty($n['attachment_url']) && $n['attachment_url'] !== '#'): ?>
                  <a href="<?= e(media_url($n['attachment_url'])) ?>" target="_blank" rel="noopener noreferrer" class="btn-action-sm btn-view">PDF</a>
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 6px;">
                  <form method="POST" action="<?= e(admin_url('notices.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="toggle_pin">
                    <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                    <button type="submit" class="btn-action-sm btn-view"><?= $n['is_pinned'] ? 'Unpin' : 'Pin' ?></button>
                  </form>
                  <a href="<?= e(admin_url('notices.php?action=edit&id=' . (int)$n['id'])) ?>" class="btn-action-sm btn-edit">Edit</a>
                  <form method="POST" action="<?= e(admin_url('notices.php')) ?>" class="inline-form" data-confirm="Delete notice '<?= e($n['title']) ?>'?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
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
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
