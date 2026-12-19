<?php
/**
 * Hero Banner & Showcase Manager
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pillBoard = trim($_POST['pill_board'] ?? '');
    $pillIti = trim($_POST['pill_iti'] ?? '');
    $headlineMain = trim($_POST['headline_main'] ?? '');
    $headlineSub = trim($_POST['headline_sub'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $stat1Title = trim($_POST['stat1_title'] ?? '');
    $stat1Text = trim($_POST['stat1_text'] ?? '');
    $stat2Title = trim($_POST['stat2_title'] ?? '');
    $stat2Text = trim($_POST['stat2_text'] ?? '');
    $stat3Title = trim($_POST['stat3_title'] ?? '');
    $stat3Text = trim($_POST['stat3_text'] ?? '');
    $imageCaption = trim($_POST['image_caption'] ?? '');
    $badgeTag = trim($_POST['badge_tag'] ?? '');
    $imageUrl = safe_media_path($_POST['current_image_url'] ?? '', 'assets/images/hero-campus.jpg');

    if (!empty($_FILES['hero_image']['name'])) {
        $uploadRes = upload_file($_FILES['hero_image'], ['jpg', 'jpeg', 'png', 'webp'], 'images');
        if ($uploadRes['success']) {
            $imageUrl = $uploadRes['relative_path'];
        } else {
            $error = $uploadRes['error'];
        }
    }

    if ($error === '') {
        $stmt = $pdo->prepare("UPDATE hero_content SET 
            pill_board = :pb, pill_iti = :pi, headline_main = :hm, headline_sub = :hs,
            description = :desc, stat1_title = :s1t, stat1_text = :s1x,
            stat2_title = :s2t, stat2_text = :s2x, stat3_title = :s3t, stat3_text = :s3x,
            image_url = :img, image_caption = :cap, badge_tag = :tag
            WHERE id = 1");
        $stmt->execute([
            ':pb' => $pillBoard, ':pi' => $pillIti, ':hm' => $headlineMain, ':hs' => $headlineSub,
            ':desc' => $description, ':s1t' => $stat1Title, ':s1x' => $stat1Text,
            ':s2t' => $stat2Title, ':s2x' => $stat2Text, ':s3t' => $stat3Title, ':s3x' => $stat3Text,
            ':img' => $imageUrl, ':cap' => $imageCaption, ':tag' => $badgeTag
        ]);

        log_audit('Hero Updated', 'Hero section content updated', $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Hero section updated.');
        header("Location: " . admin_url('hero.php'));
        exit;
    }
}

$hero = $pdo->query("SELECT * FROM hero_content WHERE id = 1 LIMIT 1")->fetch();

$adminPageTitle = "Hero Banner";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card">
  <div class="admin-card-header">
    <h2 class="admin-card-title">Hero Section & Campus Visual</h2>
  </div>

  <?php if ($error !== ''): ?>
    <div class="admin-alert error" style="margin: 20px 20px 0 20px;"><span><?= e($error) ?></span></div>
  <?php endif; ?>

  <form method="POST" action="<?= e(admin_url('hero.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="current_image_url" value="<?= e($hero['image_url'] ?? 'assets/images/hero-campus.jpg') ?>">

    <div class="admin-grid-2col" style="margin-bottom: 0;">
      <div class="admin-form-group">
        <label for="pill_board">Board Affiliation Label</label>
        <input type="text" id="pill_board" name="pill_board" value="<?= e($hero['pill_board'] ?? '') ?>" class="input-styled" required>
      </div>
      <div class="admin-form-group">
        <label for="pill_iti">Session / Highlight Label</label>
        <input type="text" id="pill_iti" name="pill_iti" value="<?= e($hero['pill_iti'] ?? '') ?>" class="input-styled" required>
      </div>
    </div>

    <div class="admin-grid-2col" style="margin-bottom: 0;">
      <div class="admin-form-group">
        <label for="headline_main">Main Headline</label>
        <input type="text" id="headline_main" name="headline_main" value="<?= e($hero['headline_main'] ?? '') ?>" class="input-styled" required>
      </div>
      <div class="admin-form-group">
        <label for="headline_sub">Subheadline</label>
        <input type="text" id="headline_sub" name="headline_sub" value="<?= e($hero['headline_sub'] ?? '') ?>" class="input-styled" required>
      </div>
    </div>

    <div class="admin-form-group">
      <label for="description">Introductory Summary</label>
      <textarea id="description" name="description" rows="3" class="input-styled" required><?= e($hero['description'] ?? '') ?></textarea>
    </div>

    <div class="admin-form-section">
      <h3>Key Metrics Strip</h3>
      <div class="admin-grid-3col" style="margin-bottom: 0;">
        <div>
          <div class="admin-form-group">
            <label for="stat1_title">Metric 1 Value</label>
            <input type="text" id="stat1_title" name="stat1_title" value="<?= e($hero['stat1_title'] ?? '') ?>" class="input-styled">
          </div>
          <div class="admin-form-group" style="margin-bottom: 0;">
            <label for="stat1_text">Metric 1 Label</label>
            <input type="text" id="stat1_text" name="stat1_text" value="<?= e($hero['stat1_text'] ?? '') ?>" class="input-styled">
          </div>
        </div>
        <div>
          <div class="admin-form-group">
            <label for="stat2_title">Metric 2 Value</label>
            <input type="text" id="stat2_title" name="stat2_title" value="<?= e($hero['stat2_title'] ?? '') ?>" class="input-styled">
          </div>
          <div class="admin-form-group" style="margin-bottom: 0;">
            <label for="stat2_text">Metric 2 Label</label>
            <input type="text" id="stat2_text" name="stat2_text" value="<?= e($hero['stat2_text'] ?? '') ?>" class="input-styled">
          </div>
        </div>
        <div>
          <div class="admin-form-group">
            <label for="stat3_title">Metric 3 Value</label>
            <input type="text" id="stat3_title" name="stat3_title" value="<?= e($hero['stat3_title'] ?? '') ?>" class="input-styled">
          </div>
          <div class="admin-form-group" style="margin-bottom: 0;">
            <label for="stat3_text">Metric 3 Label</label>
            <input type="text" id="stat3_text" name="stat3_text" value="<?= e($hero['stat3_text'] ?? '') ?>" class="input-styled">
          </div>
        </div>
      </div>
    </div>

    <div class="admin-grid-2col" style="align-items: center;">
      <div>
        <div style="height: 200px; border-radius: 8px; overflow: hidden; border: 1px solid var(--admin-border); margin-bottom: 10px;">
          <img id="heroImgPreview" src="<?= e(media_url($hero['image_url'] ?? 'assets/images/hero-campus.jpg')) ?>" alt="Campus Hero" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        <input type="file" name="hero_image" class="input-styled" accept="image/*" data-preview="heroImgPreview">
        <div class="admin-form-hint">Recommended: 1200 x 800 px landscape photo.</div>
      </div>

      <div>
        <div class="admin-form-group">
          <label for="image_caption">Photo Caption</label>
          <input type="text" id="image_caption" name="image_caption" value="<?= e($hero['image_caption'] ?? '') ?>" class="input-styled">
        </div>
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="badge_tag">Board Tag</label>
          <input type="text" id="badge_tag" name="badge_tag" value="<?= e($hero['badge_tag'] ?? '') ?>" class="input-styled">
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-lg">Save Hero Changes</button>
  </form>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
