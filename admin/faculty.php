<?php
/**
 * Faculty Directory Manager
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
            $pdo->prepare("DELETE FROM faculty WHERE id = :id")->execute([':id' => $delId]);
            log_audit('Faculty Deleted', "Deleted faculty ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Faculty member deleted.');
        }
        header("Location: " . admin_url('faculty.php'));
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $designation = trim($_POST['designation'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if ($name === '' || $designation === '') {
        set_flash('error', 'Faculty name and designation are required.');
        header("Location: " . admin_url('faculty.php'));
        exit;
    }

    if ($formAction === 'create') {
        $stmt = $pdo->prepare("INSERT INTO faculty (name, designation, department, qualification, sort_order) VALUES (:n, :d, :dept, :q, :s)");
        $stmt->execute([':n' => $name, ':d' => $designation, ':dept' => $department, ':q' => $qualification, ':s' => $sortOrder]);
        log_audit('Faculty Added', "Added faculty member '{$name}'", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Faculty member added.');
    } elseif ($formAction === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE faculty SET name = :n, designation = :d, department = :dept, qualification = :q, sort_order = :s WHERE id = :id");
        $stmt->execute([':n' => $name, ':d' => $designation, ':dept' => $department, ':q' => $qualification, ':s' => $sortOrder, ':id' => $id]);
        log_audit('Faculty Updated', "Updated faculty ID {$id}", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Faculty details updated.');
    }
    header("Location: " . admin_url('faculty.php'));
    exit;
}

$editFaculty = null;
if ($action === 'edit' && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM faculty WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editFaculty = $stmt->fetch();
}

$faculty = $pdo->query("SELECT * FROM faculty ORDER BY sort_order ASC")->fetchAll();

$adminPageTitle = "Faculty Directory";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-grid-2col" style="align-items: start;">
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title"><?= $editFaculty ? 'Edit Faculty Member' : 'Add Faculty Member' ?></h3>
      <?php if ($editFaculty): ?>
        <a href="<?= e(admin_url('faculty.php')) ?>" class="btn-action-sm btn-edit">Cancel</a>
      <?php endif; ?>
    </div>

    <form method="POST" action="<?= e(admin_url('faculty.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="<?= $editFaculty ? 'update' : 'create' ?>">
      <?php if ($editFaculty): ?>
        <input type="hidden" name="id" value="<?= (int)$editFaculty['id'] ?>">
      <?php endif; ?>

      <div class="admin-form-group">
        <label for="name">Full Name</label>
        <input type="text" id="name" name="name" value="<?= e($editFaculty['name'] ?? '') ?>" class="input-styled" placeholder="Dr. R. K. Nishad" required>
      </div>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="designation">Designation</label>
          <input type="text" id="designation" name="designation" value="<?= e($editFaculty['designation'] ?? '') ?>" class="input-styled" placeholder="Senior Lecturer" required>
        </div>
        <div class="admin-form-group">
          <label for="department">Department</label>
          <input type="text" id="department" name="department" value="<?= e($editFaculty['department'] ?? '') ?>" class="input-styled" placeholder="Physics Department">
        </div>
      </div>

      <div class="admin-form-group">
        <label for="qualification">Qualifications</label>
        <input type="text" id="qualification" name="qualification" value="<?= e($editFaculty['qualification'] ?? '') ?>" class="input-styled" placeholder="M.Sc. (Physics), B.Ed.">
      </div>

      <div class="admin-form-group">
        <label for="sort_order">Sort Order</label>
        <input type="number" id="sort_order" name="sort_order" value="<?= (int)($editFaculty['sort_order'] ?? 1) ?>" class="input-styled">
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;">
        <?= $editFaculty ? 'Update Faculty Member' : 'Add Faculty Member' ?>
      </button>
    </form>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Staff Members (<?= count($faculty) ?>)</h3>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Designation</th>
            <th>Qualifications</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($faculty as $f):
            $isEditingThis = ($editFaculty && (int)$editFaculty['id'] === (int)$f['id']);
          ?>
            <tr class="<?= $isEditingThis ? 'admin-row-editing' : '' ?>">
              <td>
                <strong><?= e($f['name']) ?></strong>
                <?php if (!empty($f['department'])): ?>
                  <div style="font-size: 0.78rem; color: var(--admin-text-muted);"><?= e($f['department']) ?></div>
                <?php endif; ?>
              </td>
              <td><span class="badge-status draft"><?= e($f['designation']) ?></span></td>
              <td style="font-size: 0.84rem; color: var(--admin-text-secondary);"><?= e($f['qualification']) ?></td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 6px;">
                  <a href="<?= e(admin_url('faculty.php?action=edit&id=' . (int)$f['id'])) ?>" class="btn-action-sm btn-edit"><?= $isEditingThis ? 'Editing' : 'Edit' ?></a>
                  <form method="POST" action="<?= e(admin_url('faculty.php')) ?>" class="inline-form" data-confirm="Delete '<?= e($f['name']) ?>'?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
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
