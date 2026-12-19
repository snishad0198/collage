<?php
/**
 * Academic Wings Manager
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
            $pdo->prepare("DELETE FROM wings WHERE id = :id")->execute([':id' => $delId]);
            log_audit('Wing Deleted', "Deleted wing ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Academic wing deleted.');
        }
        header("Location: " . admin_url('wings.php'));
        exit;
    }

    $wingName = trim($_POST['wing_name'] ?? '');
    $badgeText = trim($_POST['badge_text'] ?? '');
    $badgeClass = in_array($_POST['badge_class'] ?? 'pre', ['pre', 'pri', 'sec', 'srsec', 'iti'], true) ? $_POST['badge_class'] : 'pre';
    $iconColor = in_array($_POST['icon_color'] ?? 'blue', ['pink', 'green', 'blue', 'amber', 'gold'], true) ? $_POST['icon_color'] : 'blue';
    $classesText = trim($_POST['classes_text'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $tagsRaw = trim($_POST['tags'] ?? '');
    $tagsArr = array_filter(array_map('trim', explode(',', $tagsRaw)));
    $tagsJson = json_encode(array_values($tagsArr));
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($wingName === '' || $classesText === '') {
        set_flash('error', 'Wing name and classes text are required.');
        header("Location: " . admin_url('wings.php'));
        exit;
    }

    if ($formAction === 'create') {
        $stmt = $pdo->prepare("INSERT INTO wings (wing_name, badge_text, badge_class, icon_color, classes_text, description, tags_json, sort_order, is_active) VALUES (:wn, :bt, :bc, :ic, :ct, :d, :tj, :so, :ia)");
        $stmt->execute([':wn' => $wingName, ':bt' => $badgeText, ':bc' => $badgeClass, ':ic' => $iconColor, ':ct' => $classesText, ':d' => $description, ':tj' => $tagsJson, ':so' => $sortOrder, ':ia' => $isActive]);
        log_audit('Wing Created', "Created wing '{$wingName}'", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Academic wing added.');
    } elseif ($formAction === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE wings SET wing_name = :wn, badge_text = :bt, badge_class = :bc, icon_color = :ic, classes_text = :ct, description = :d, tags_json = :tj, sort_order = :so, is_active = :ia WHERE id = :id");
        $stmt->execute([':wn' => $wingName, ':bt' => $badgeText, ':bc' => $badgeClass, ':ic' => $iconColor, ':ct' => $classesText, ':d' => $description, ':tj' => $tagsJson, ':so' => $sortOrder, ':ia' => $isActive, ':id' => $id]);
        log_audit('Wing Updated', "Updated wing ID {$id}", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Academic wing updated.');
    }
    header("Location: " . admin_url('wings.php'));
    exit;
}

$editWing = null;
if ($action === 'edit' && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM wings WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editWing = $stmt->fetch();
}

$wings = $pdo->query("SELECT * FROM wings ORDER BY sort_order ASC")->fetchAll();

$adminPageTitle = "Academic Wings";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-grid-2col" style="align-items: start;">
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title"><?= $editWing ? 'Edit Academic Wing' : 'Add Academic Wing' ?></h3>
      <?php if ($editWing): ?>
        <a href="<?= e(admin_url('wings.php')) ?>" class="btn-action-sm btn-edit">Cancel</a>
      <?php endif; ?>
    </div>

    <form method="POST" action="<?= e(admin_url('wings.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="<?= $editWing ? 'update' : 'create' ?>">
      <?php if ($editWing): ?>
        <input type="hidden" name="id" value="<?= (int)$editWing['id'] ?>">
      <?php endif; ?>

      <div class="admin-form-group">
        <label for="wing_name">Wing Title</label>
        <input type="text" id="wing_name" name="wing_name" value="<?= e($editWing['wing_name'] ?? '') ?>" class="input-styled" required>
      </div>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="badge_text">Badge Label</label>
          <input type="text" id="badge_text" name="badge_text" value="<?= e($editWing['badge_text'] ?? 'Foundation') ?>" class="input-styled">
        </div>
        <div class="admin-form-group">
          <label for="badge_class">Wing Type</label>
          <select id="badge_class" name="badge_class" class="input-styled">
            <option value="pre" <?= (($editWing['badge_class'] ?? '') === 'pre') ? 'selected' : '' ?>>Pre-Primary</option>
            <option value="pri" <?= (($editWing['badge_class'] ?? '') === 'pri') ? 'selected' : '' ?>>Primary & Middle</option>
            <option value="sec" <?= (($editWing['badge_class'] ?? '') === 'sec') ? 'selected' : '' ?>>High School</option>
            <option value="srsec" <?= (($editWing['badge_class'] ?? '') === 'srsec') ? 'selected' : '' ?>>Senior Secondary (11th & 12th)</option>
            <option value="iti" <?= (($editWing['badge_class'] ?? '') === 'iti') ? 'selected' : '' ?>>Vocational / ITI</option>
          </select>
        </div>
      </div>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="icon_color">Accent Tone</label>
          <select id="icon_color" name="icon_color" class="input-styled">
            <option value="blue" <?= (($editWing['icon_color'] ?? '') === 'blue') ? 'selected' : '' ?>>Indigo Navy</option>
            <option value="green" <?= (($editWing['icon_color'] ?? '') === 'green') ? 'selected' : '' ?>>Sage Green</option>
            <option value="amber" <?= (($editWing['icon_color'] ?? '') === 'amber') ? 'selected' : '' ?>>Warm Ochre</option>
            <option value="pink" <?= (($editWing['icon_color'] ?? '') === 'pink') ? 'selected' : '' ?>>Terracotta</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="classes_text">Classes Covered</label>
          <input type="text" id="classes_text" name="classes_text" value="<?= e($editWing['classes_text'] ?? '') ?>" class="input-styled" placeholder="Nursery · LKG · UKG" required>
        </div>
      </div>

      <div class="admin-form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" class="input-styled"><?= e($editWing['description'] ?? '') ?></textarea>
      </div>

      <div class="admin-form-group">
        <label for="tags">Feature Tags (Comma Separated)</label>
        <?php
          $tagsDisplay = '';
          if ($editWing && !empty($editWing['tags_json'])) {
              $tArr = json_decode($editWing['tags_json'], true) ?: [];
              $tagsDisplay = implode(', ', $tArr);
          }
        ?>
        <input type="text" id="tags" name="tags" value="<?= e($tagsDisplay) ?>" class="input-styled">
      </div>

      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="sort_order">Sort Order</label>
          <input type="number" id="sort_order" name="sort_order" value="<?= (int)($editWing['sort_order'] ?? 1) ?>" class="input-styled">
        </div>
        <div class="admin-form-group" style="justify-content: center;">
          <label style="display: flex; flex-direction: row; align-items: center; gap: 8px; cursor: pointer; margin-top: 18px;">
            <input type="checkbox" name="is_active" value="1" <?= (!isset($editWing) || $editWing['is_active']) ? 'checked' : '' ?>>
            <span>Active</span>
          </label>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;"><?= $editWing ? 'Update Wing' : 'Add Wing' ?></button>
    </form>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Configured Wings (<?= count($wings) ?>)</h3>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Order</th>
            <th>Wing</th>
            <th>Classes</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($wings as $w):
            $isEditingThis = ($editWing && (int)$editWing['id'] === (int)$w['id']);
          ?>
            <tr class="<?= $isEditingThis ? 'admin-row-editing' : '' ?>">
              <td style="font-family: var(--font-mono); font-variant-numeric: tabular-nums;">#<?= (int)$w['sort_order'] ?></td>
              <td>
                <strong><?= e($w['wing_name']) ?></strong>
                <div style="font-size: 0.78rem; color: var(--admin-text-muted);"><?= e($w['badge_text']) ?></div>
              </td>
              <td><span class="badge-status draft"><?= e($w['classes_text']) ?></span></td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 6px;">
                  <a href="<?= e(admin_url('wings.php?action=edit&id=' . (int)$w['id'])) ?>" class="btn-action-sm btn-edit"><?= $isEditingThis ? 'Editing' : 'Edit' ?></a>
                  <form method="POST" action="<?= e(admin_url('wings.php')) ?>" class="inline-form" data-confirm="Delete '<?= e($w['wing_name']) ?>'?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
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
