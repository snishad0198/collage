<?php
/**
 * Intermediate (+2) Streams Manager
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $streamName = trim($_POST['stream_name'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $subjectsRaw = trim($_POST['subjects'] ?? '');
    $subjectsArr = array_filter(array_map('trim', explode(',', $subjectsRaw)));
    $subjectsJson = json_encode(array_values($subjectsArr));

    $featuresRaw = trim($_POST['features'] ?? '');
    $featuresArr = array_filter(array_map('trim', explode("\n", str_replace("\r", "", $featuresRaw))));
    $featuresJson = json_encode(array_values($featuresArr));

    $buttonText = trim($_POST['button_text'] ?? 'Apply for Stream');

    if ($id > 0 && $streamName !== '') {
        $stmt = $pdo->prepare("UPDATE streams SET stream_name = :sn, subtitle = :sub, subjects_json = :sj, features_json = :fj, button_text = :bt WHERE id = :id");
        $stmt->execute([':sn' => $streamName, ':sub' => $subtitle, ':sj' => $subjectsJson, ':fj' => $featuresJson, ':bt' => $buttonText, ':id' => $id]);
        log_audit('Stream Updated', "Updated stream ID {$id} ('{$streamName}')", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Stream updated.');
    }
    header("Location: " . admin_url('streams.php'));
    exit;
}

$editStream = null;
if ($action === 'edit' && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM streams WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editStream = $stmt->fetch();
}

$streams = $pdo->query("SELECT * FROM streams ORDER BY sort_order ASC")->fetchAll();

$adminPageTitle = "Intermediate Streams";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-grid-2col" style="align-items: start;">
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title"><?= $editStream ? 'Edit Stream' : 'Select Stream to Edit' ?></h3>
      <?php if ($editStream): ?>
        <a href="<?= e(admin_url('streams.php')) ?>" class="btn-action-sm btn-edit">Cancel</a>
      <?php endif; ?>
    </div>

    <?php if ($editStream): ?>
      <form method="POST" action="<?= e(admin_url('streams.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$editStream['id'] ?>">

        <div class="admin-form-group">
          <label for="stream_name">Stream Name</label>
          <input type="text" id="stream_name" name="stream_name" value="<?= e($editStream['stream_name']) ?>" class="input-styled" required>
        </div>

        <div class="admin-form-group">
          <label for="subtitle">Track Subtitle</label>
          <input type="text" id="subtitle" name="subtitle" value="<?= e($editStream['subtitle']) ?>" class="input-styled" required>
        </div>

        <div class="admin-form-group">
          <label for="subjects">Subjects (Comma Separated)</label>
          <?php $subArr = json_decode($editStream['subjects_json'], true) ?: []; ?>
          <input type="text" id="subjects" name="subjects" value="<?= e(implode(', ', $subArr)) ?>" class="input-styled" required>
        </div>

        <div class="admin-form-group">
          <label for="features">Highlights (One per line)</label>
          <?php $featArr = json_decode($editStream['features_json'], true) ?: []; ?>
          <textarea id="features" name="features" rows="4" class="input-styled" required><?= e(implode("\n", $featArr)) ?></textarea>
        </div>

        <div class="admin-form-group">
          <label for="button_text">Action Button Label</label>
          <input type="text" id="button_text" name="button_text" value="<?= e($editStream['button_text']) ?>" class="input-styled">
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%;">Save Stream Changes</button>
      </form>
    <?php else: ?>
      <div class="admin-card-body" style="text-align: center; padding: 36px 20px; color: var(--admin-text-muted);">
        Select Edit on a stream to modify its subjects, highlights, and application label.
      </div>
    <?php endif; ?>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Configured Streams (<?= count($streams) ?>)</h3>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Stream</th>
            <th>Track</th>
            <th>Subjects</th>
            <th style="text-align: right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($streams as $str):
            $subs = json_decode($str['subjects_json'], true) ?: [];
            $isEditingThis = ($editStream && (int)$editStream['id'] === (int)$str['id']);
          ?>
            <tr class="<?= $isEditingThis ? 'admin-row-editing' : '' ?>">
              <td><strong><?= e($str['stream_name']) ?></strong></td>
              <td style="color: var(--admin-text-secondary);"><?= e($str['subtitle']) ?></td>
              <td><span class="badge-status verified"><?= count($subs) ?> Subjects</span></td>
              <td style="text-align: right;">
                <a href="<?= e(admin_url('streams.php?action=edit&id=' . (int)$str['id'])) ?>" class="btn-action-sm btn-edit"><?= $isEditingThis ? 'Editing' : 'Edit' ?></a>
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
