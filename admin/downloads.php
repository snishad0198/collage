<?php
/**
 * Academic Downloads Manager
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
            $pdo->prepare("DELETE FROM downloads WHERE id = :id")->execute([':id' => $delId]);
            log_audit('Download Deleted', "Deleted download ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Document deleted.');
        }
        header("Location: " . admin_url('downloads.php'));
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'Syllabus');

    if ($title === '') {
        $error = 'Document title is required.';
    } elseif (empty($_FILES['download_file']['name'])) {
        $error = 'Select a document file to upload.';
    } else {
        $uploadRes = upload_file($_FILES['download_file'], ['pdf', 'doc', 'docx'], 'documents');
        if ($uploadRes['success']) {
            $bytes = (int)$_FILES['download_file']['size'];
            $fileSize = ($bytes < 1024 * 1024)
                ? max(1, (int)round($bytes / 1024)) . ' KB'
                : round($bytes / (1024 * 1024), 1) . ' MB';

            $stmt = $pdo->prepare("INSERT INTO downloads (title, category, file_url, file_size) VALUES (:t, :c, :url, :sz)");
            $stmt->execute([':t' => $title, ':c' => $category, ':url' => $uploadRes['relative_path'], ':sz' => $fileSize]);

            log_audit('Download Added', "Uploaded document '{$title}'", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Document uploaded.');
            header("Location: " . admin_url('downloads.php'));
            exit;
        } else {
            $error = $uploadRes['error'];
        }
    }
}

$downloads = $pdo->query("SELECT * FROM downloads ORDER BY created_at DESC")->fetchAll();

$adminPageTitle = "Academic Downloads";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-grid-2col" style="align-items: start;">
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Upload Document</h3>
    </div>

    <?php if ($error !== ''): ?>
      <div class="admin-alert error" style="margin: 16px 20px 0 20px;"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="<?= e(admin_url('downloads.php')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="create">
      <div class="admin-form-group">
        <label for="title">Document Title</label>
        <input type="text" id="title" name="title" class="input-styled" placeholder="U.P. Board Model Papers 2026-27" required>
      </div>

      <div class="admin-form-group">
        <label for="category">Category</label>
        <select id="category" name="category" class="input-styled">
          <option value="Syllabus">Syllabus & Curriculum</option>
          <option value="Model Paper">Board Model Papers</option>
          <option value="Admission">Admission Application Form</option>
          <option value="Scholarship">Scholarship & Fee Guidelines</option>
          <option value="Academic">Academic Calendar</option>
        </select>
      </div>

      <div class="admin-form-group">
        <label for="download_file">Document File</label>
        <input type="file" id="download_file" name="download_file" class="input-styled" accept=".pdf,.doc,.docx" required>
        <div class="admin-form-hint">PDF, DOC, or DOCX up to 10 MB.</div>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;">Upload Document</button>
    </form>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Uploaded Files (<?= count($downloads) ?>)</h3>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Title</th>
            <th>Category</th>
            <th>Size</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($downloads)): ?>
            <tr>
              <td colspan="4" style="text-align: center; padding: 32px; color: var(--admin-text-muted);">
                No academic documents uploaded yet.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($downloads as $d): ?>
              <tr>
                <td>
                  <strong><?= e($d['title']) ?></strong>
                  <div style="font-size: 0.75rem; color: var(--admin-text-muted); font-family: var(--font-mono);"><?= e(basename($d['file_url'])) ?></div>
                </td>
                <td><span class="badge-status draft"><?= e($d['category']) ?></span></td>
                <td style="font-variant-numeric: tabular-nums;"><?= e($d['file_size']) ?></td>
                <td style="text-align: right;">
                  <div style="display: inline-flex; gap: 6px;">
                    <a href="<?= e(media_url($d['file_url'])) ?>" target="_blank" rel="noopener noreferrer" class="btn-action-sm btn-view">Open</a>
                    <form method="POST" action="<?= e(admin_url('downloads.php')) ?>" class="inline-form" data-confirm="Delete '<?= e($d['title']) ?>'?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="form_action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                      <button type="submit" class="btn-action-sm btn-delete">Del</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
