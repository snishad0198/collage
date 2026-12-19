<?php
/**
 * Star Toppers & Meritorious Students Manager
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
            $pdo->prepare("DELETE FROM toppers WHERE id = :id")->execute([':id' => $delId]);
            log_audit('Topper Deleted', "Deleted topper ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Topper record deleted.');
        }
        header("Location: " . admin_url('toppers.php'));
        exit;
    }

    $name = trim($_POST['student_name'] ?? '');
    $score = trim($_POST['score'] ?? '');
    $stream = trim($_POST['stream'] ?? '');
    $examTitle = trim($_POST['exam_title'] ?? '');
    $location = trim($_POST['district_location'] ?? 'Basti');
    $category = in_array($_POST['category'] ?? 'science', ['science', 'commerce', 'arts'], true) ? $_POST['category'] : 'science';
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($name === '' || $score === '') {
        set_flash('error', 'Student name and score percentage are required.');
        header("Location: " . admin_url('toppers.php'));
        exit;
    }

    if ($formAction === 'create') {
        $stmt = $pdo->prepare("INSERT INTO toppers (student_name, score, stream, exam_title, district_location, category, sort_order, is_active) VALUES (:n, :sc, :st, :et, :dl, :cat, :so, :ia)");
        $stmt->execute([':n' => $name, ':sc' => $score, ':st' => $stream, ':et' => $examTitle, ':dl' => $location, ':cat' => $category, ':so' => $sortOrder, ':ia' => $isActive]);
        log_audit('Topper Added', "Added topper '{$name}' ({$score})", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Topper added.');
    } elseif ($formAction === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE toppers SET student_name = :n, score = :sc, stream = :st, exam_title = :et, district_location = :dl, category = :cat, sort_order = :so, is_active = :ia WHERE id = :id");
        $stmt->execute([':n' => $name, ':sc' => $score, ':st' => $stream, ':et' => $examTitle, ':dl' => $location, ':cat' => $category, ':so' => $sortOrder, ':ia' => $isActive, ':id' => $id]);
        log_audit('Topper Updated', "Updated topper ID {$id} ('{$name}')", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Topper updated.');
    }
    header("Location: " . admin_url('toppers.php'));
    exit;
}

$editTopper = null;
if ($action === 'edit' && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM toppers WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editTopper = $stmt->fetch();
}

$toppers = $pdo->query("SELECT * FROM toppers ORDER BY sort_order ASC, score DESC")->fetchAll();

$adminPageTitle = "Star Toppers";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-grid-2col" style="align-items: start;">
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title"><?= $editTopper ? 'Edit Topper Record' : 'Add Topper Record' ?></h3>
      <?php if ($editTopper): ?>
        <a href="<?= e(admin_url('toppers.php')) ?>" class="btn-action-sm btn-edit">Cancel</a>
      <?php endif; ?>
    </div>

    <form method="POST" action="<?= e(admin_url('toppers.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="<?= $editTopper ? 'update' : 'create' ?>">
      <?php if ($editTopper): ?>
        <input type="hidden" name="id" value="<?= (int)$editTopper['id'] ?>">
      <?php endif; ?>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="student_name">Student Name</label>
          <input type="text" id="student_name" name="student_name" value="<?= e($editTopper['student_name'] ?? '') ?>" class="input-styled" required>
        </div>
        <div class="admin-form-group">
          <label for="score">Score / Percentage</label>
          <input type="text" id="score" name="score" value="<?= e($editTopper['score'] ?? '') ?>" class="input-styled" placeholder="98.4%" required>
        </div>
      </div>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="category">Category</label>
          <select id="category" name="category" class="input-styled">
            <option value="science" <?= (($editTopper['category'] ?? '') === 'science') ? 'selected' : '' ?>>Science</option>
            <option value="commerce" <?= (($editTopper['category'] ?? '') === 'commerce') ? 'selected' : '' ?>>Commerce</option>
            <option value="arts" <?= (($editTopper['category'] ?? '') === 'arts') ? 'selected' : '' ?>>Humanities / Arts</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="stream">Stream Detail</label>
          <input type="text" id="stream" name="stream" value="<?= e($editTopper['stream'] ?? 'Science PCM') ?>" class="input-styled">
        </div>
      </div>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="exam_title">Merit Rank Title</label>
          <input type="text" id="exam_title" name="exam_title" value="<?= e($editTopper['exam_title'] ?? 'U.P. Board Inter Merit') ?>" class="input-styled" required>
        </div>
        <div class="admin-form-group">
          <label for="district_location">Location</label>
          <input type="text" id="district_location" name="district_location" value="<?= e($editTopper['district_location'] ?? 'Basti') ?>" class="input-styled">
        </div>
      </div>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="sort_order">Sort Order</label>
          <input type="number" id="sort_order" name="sort_order" value="<?= (int)($editTopper['sort_order'] ?? 1) ?>" class="input-styled">
        </div>
        <div class="admin-form-group" style="justify-content: center;">
          <label style="display: flex; flex-direction: row; align-items: center; gap: 8px; cursor: pointer; margin-top: 18px;">
            <input type="checkbox" name="is_active" value="1" <?= (!isset($editTopper) || $editTopper['is_active']) ? 'checked' : '' ?>>
            <span>Show on Website</span>
          </label>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;">
        <?= $editTopper ? 'Update Topper' : 'Save Topper' ?>
      </button>
    </form>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Recorded Toppers (<?= count($toppers) ?>)</h3>
      <input type="text" id="tableSearchInput" placeholder="Search" class="input-styled" style="width: 180px;">
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Student</th>
            <th>Score</th>
            <th>Exam & Stream</th>
            <th>Status</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($toppers as $top):
            $isEditingThis = ($editTopper && (int)$editTopper['id'] === (int)$top['id']);
          ?>
            <tr class="<?= $isEditingThis ? 'admin-row-editing' : '' ?>">
              <td>
                <strong><?= e($top['student_name']) ?></strong>
                <div style="font-size: 0.78rem; color: var(--admin-text-muted);"><?= e(ucfirst($top['category'])) ?> · <?= e($top['district_location'] ?? 'Basti') ?></div>
              </td>
              <td>
                <span class="badge-status pending" style="font-family: var(--font-mono); font-variant-numeric: tabular-nums;"><?= e($top['score']) ?></span>
              </td>
              <td>
                <div><?= e($top['exam_title']) ?></div>
                <div style="font-size: 0.78rem; color: var(--admin-text-muted);"><?= e($top['stream']) ?></div>
              </td>
              <td>
                <span class="badge-status <?= $top['is_active'] ? 'verified' : 'inactive' ?>">
                  <?= $top['is_active'] ? 'Live' : 'Hidden' ?>
                </span>
              </td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 6px;">
                  <a href="<?= e(admin_url('toppers.php?action=edit&id=' . (int)$top['id'])) ?>" class="btn-action-sm btn-edit"><?= $isEditingThis ? 'Editing' : 'Edit' ?></a>
                  <form method="POST" action="<?= e(admin_url('toppers.php')) ?>" class="inline-form" data-confirm="Delete topper '<?= e($top['student_name']) ?>'?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$top['id'] ?>">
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
