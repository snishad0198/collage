<?php
/**
 * Blogs & News CMS Manager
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
            $pdo->prepare("DELETE FROM blogs WHERE id = :id")->execute([':id' => $delId]);
            log_audit('Blog Deleted', "Deleted blog ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Article deleted.');
        }
        header("Location: " . admin_url('blogs.php'));
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $slugInput = trim($_POST['slug'] ?? '');
    $slug = $slugInput !== '' ? slugify($slugInput) : slugify($title);
    $category = trim($_POST['category'] ?? 'Academic Excellence');
    $excerpt = trim($_POST['excerpt'] ?? '');
    $content = sanitize_rich_html((string)($_POST['content'] ?? ''));
    $authorName = trim($_POST['author_name'] ?? 'Principal Desk');
    $seoTitle = trim($_POST['seo_title'] ?? '');
    $seoDesc = trim($_POST['seo_description'] ?? '');
    $seoKeywords = trim($_POST['seo_keywords'] ?? '');
    $status = in_array($_POST['status'] ?? 'published', ['published', 'draft'], true) ? $_POST['status'] : 'published';
    $featuredImage = safe_media_path($_POST['current_featured_image'] ?? '', 'assets/images/hero-campus.jpg');

    if (!empty($_FILES['featured_image']['name'])) {
        $uploadRes = upload_file($_FILES['featured_image'], ['jpg', 'jpeg', 'png', 'webp'], 'images');
        if ($uploadRes['success']) {
            $featuredImage = $uploadRes['relative_path'];
        } else {
            $error = $uploadRes['error'];
        }
    }

    if ($title === '' || trim(strip_tags($content)) === '') {
        $error = 'Article title and body content are required.';
    }

    if ($error === '') {
        if ($formAction === 'create') {
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM blogs WHERE slug = :s");
            $checkStmt->execute([':s' => $slug]);
            if ($checkStmt->fetchColumn() > 0) {
                $slug .= '-' . time();
            }

            $stmt = $pdo->prepare("INSERT INTO blogs (title, slug, category, excerpt, content, featured_image, author_name, seo_title, seo_description, seo_keywords, status, published_at) VALUES (:t, :s, :cat, :ex, :cnt, :img, :a, :st, :sd, :sk, :stat, NOW())");
            $stmt->execute([
                ':t' => $title, ':s' => $slug, ':cat' => $category, ':ex' => $excerpt, ':cnt' => $content,
                ':img' => $featuredImage, ':a' => $authorName, ':st' => $seoTitle, ':sd' => $seoDesc,
                ':sk' => $seoKeywords, ':stat' => $status
            ]);

            log_audit('Blog Created', "Published blog '{$title}'", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Article published.');
        } elseif ($formAction === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE blogs SET title = :t, slug = :s, category = :cat, excerpt = :ex, content = :cnt, featured_image = :img, author_name = :a, seo_title = :st, seo_description = :sd, seo_keywords = :sk, status = :stat WHERE id = :id");
            $stmt->execute([
                ':t' => $title, ':s' => $slug, ':cat' => $category, ':ex' => $excerpt, ':cnt' => $content,
                ':img' => $featuredImage, ':a' => $authorName, ':st' => $seoTitle, ':sd' => $seoDesc,
                ':sk' => $seoKeywords, ':stat' => $status, ':id' => $id
            ]);

            log_audit('Blog Updated', "Updated blog ID {$id} ('{$title}')", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Article updated.');
        }
        header("Location: " . admin_url('blogs.php'));
        exit;
    } else {
        $action = ($formAction === 'update') ? 'edit' : 'add';
        $editId = (int)($_POST['id'] ?? 0);
    }
}

$editBlog = null;
if (($action === 'edit' || $action === 'add') && $editId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM blogs WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $editId]);
    $editBlog = $stmt->fetch();
}

$blogs = $pdo->query("SELECT id, title, slug, category, author_name, view_count, status, published_at FROM blogs ORDER BY published_at DESC")->fetchAll();

$adminPageTitle = "Blogs & Campus News";
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
  <div class="admin-card" style="max-width: 880px; margin: 0 auto;">
    <div class="admin-card-header">
      <h3 class="admin-card-title"><?= $editBlog ? 'Edit Article' : 'New Article' ?></h3>
      <a href="<?= e(admin_url('blogs.php')) ?>" class="btn-action-sm btn-edit">Back to Articles</a>
    </div>

    <?php if ($error !== ''): ?>
      <div class="admin-alert error" style="margin: 20px 20px 0 20px;"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="POST" action="<?= e(admin_url('blogs.php')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="<?= $editBlog ? 'update' : 'create' ?>">
      <?php if ($editBlog): ?>
        <input type="hidden" name="id" value="<?= (int)$editBlog['id'] ?>">
        <input type="hidden" name="current_featured_image" value="<?= e($editBlog['featured_image']) ?>">
      <?php endif; ?>

      <div class="admin-form-group">
        <label for="title">Article Headline</label>
        <input type="text" id="title" name="title" value="<?= e($editBlog['title'] ?? '') ?>" class="input-styled" required>
      </div>

      <div class="admin-grid-2col">
        <div class="admin-form-group">
          <label for="slug">URL Slug (blank for auto)</label>
          <input type="text" id="slug" name="slug" value="<?= e($editBlog['slug'] ?? '') ?>" class="input-styled">
        </div>
        <div class="admin-form-group">
          <label for="category">Category</label>
          <select id="category" name="category" class="input-styled">
            <option value="Academic Excellence" <?= (($editBlog['category'] ?? '') === 'Academic Excellence') ? 'selected' : '' ?>>Academic Excellence</option>
            <option value="Institution" <?= (($editBlog['category'] ?? '') === 'Institution') ? 'selected' : '' ?>>Institution & Vision</option>
            <option value="Guidance" <?= (($editBlog['category'] ?? '') === 'Guidance') ? 'selected' : '' ?>>Academic Guidance</option>
            <option value="Board Exam Tips" <?= (($editBlog['category'] ?? '') === 'Board Exam Tips') ? 'selected' : '' ?>>Board Exam Tips</option>
            <option value="ITI Technical" <?= (($editBlog['category'] ?? '') === 'ITI Technical') ? 'selected' : '' ?>>ITI Technical Skills</option>
            <option value="Campus Events" <?= (($editBlog['category'] ?? '') === 'Campus Events') ? 'selected' : '' ?>>Campus Events</option>
          </select>
        </div>
      </div>

      <div class="admin-grid-2col">
        <div class="admin-form-group">
          <label for="author_name">Author</label>
          <input type="text" id="author_name" name="author_name" value="<?= e($editBlog['author_name'] ?? 'Principal Desk') ?>" class="input-styled">
        </div>
        <div class="admin-form-group">
          <label for="status">Status</label>
          <select id="status" name="status" class="input-styled">
            <option value="published" <?= (($editBlog['status'] ?? 'published') === 'published') ? 'selected' : '' ?>>Published</option>
            <option value="draft" <?= (($editBlog['status'] ?? '') === 'draft') ? 'selected' : '' ?>>Draft</option>
          </select>
        </div>
      </div>

      <div class="admin-form-group">
        <label for="excerpt">Short Summary</label>
        <textarea id="excerpt" name="excerpt" rows="2" class="input-styled"><?= e($editBlog['excerpt'] ?? '') ?></textarea>
      </div>

      <div class="admin-form-group">
        <label for="content">Article Body (Safe HTML Supported)</label>
        <textarea id="content" name="content" rows="10" class="input-styled" style="font-family: var(--font-mono); font-size: 0.88rem;" required><?= e($editBlog['content'] ?? '') ?></textarea>
      </div>

      <div class="admin-form-section">
        <label for="featured_image" style="display:block;font-weight:500;margin-bottom:8px;">Featured Image</label>
        <?php if (!empty($editBlog['featured_image'])): ?>
          <div style="height: 120px; border-radius: 8px; overflow: hidden; margin-bottom: 10px; width: 200px;">
            <img id="blogImgPreview" src="<?= e(media_url($editBlog['featured_image'])) ?>" alt="Article" style="width: 100%; height: 100%; object-fit: cover;">
          </div>
        <?php else: ?>
          <img id="blogImgPreview" src="" alt="" style="width: 200px; height: 120px; object-fit: cover; display: none; margin-bottom: 10px; border-radius: 8px;">
        <?php endif; ?>
        <input type="file" id="featured_image" name="featured_image" class="input-styled" accept="image/*" data-preview="blogImgPreview">
        <div class="admin-form-hint">JPG, PNG, or WEBP up to 10 MB.</div>
      </div>

      <div class="admin-form-section">
        <h4>Search Metadata</h4>
        <div class="admin-form-group">
          <label for="seo_title">SEO Title</label>
          <input type="text" id="seo_title" name="seo_title" value="<?= e($editBlog['seo_title'] ?? '') ?>" class="input-styled">
        </div>
        <div class="admin-form-group">
          <label for="seo_description">SEO Description</label>
          <textarea id="seo_description" name="seo_description" rows="2" class="input-styled"><?= e($editBlog['seo_description'] ?? '') ?></textarea>
        </div>
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="seo_keywords">SEO Keywords</label>
          <input type="text" id="seo_keywords" name="seo_keywords" value="<?= e($editBlog['seo_keywords'] ?? '') ?>" class="input-styled">
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
        <?= $editBlog ? 'Save Article Changes' : 'Publish Article' ?>
      </button>
    </form>
  </div>

<?php else: ?>
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Published Articles & News (<?= count($blogs) ?>)</h3>
      <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <input type="text" id="tableSearchInput" placeholder="Search" class="input-styled" style="width: 200px;">
        <a href="<?= e(admin_url('blogs.php?action=add')) ?>" class="btn btn-primary btn-sm">New Article</a>
      </div>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Title</th>
            <th>Category</th>
            <th>Author</th>
            <th>Views</th>
            <th>Status</th>
            <th style="text-align: right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($blogs as $b): ?>
            <tr>
              <td style="white-space: nowrap; font-variant-numeric: tabular-nums; font-size: 0.82rem;"><?= format_date($b['published_at'], 'd M Y') ?></td>
              <td>
                <strong><?= e($b['title']) ?></strong>
                <div style="font-size: 0.75rem; color: var(--admin-text-muted); font-family: var(--font-mono);">/<?= e($b['slug']) ?></div>
              </td>
              <td><span class="badge-status draft"><?= e($b['category']) ?></span></td>
              <td><?= e($b['author_name']) ?></td>
              <td style="font-variant-numeric: tabular-nums;"><?= (int)$b['view_count'] ?></td>
              <td>
                <span class="badge-status <?= ($b['status'] === 'published') ? 'verified' : 'inactive' ?>">
                  <?= e(ucfirst($b['status'])) ?>
                </span>
              </td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 6px;">
                  <a href="<?= e(site_url('blog-detail.php?slug=' . urlencode($b['slug']))) ?>" target="_blank" rel="noopener noreferrer" class="btn-action-sm btn-view">View</a>
                  <a href="<?= e(admin_url('blogs.php?action=edit&id=' . (int)$b['id'])) ?>" class="btn-action-sm btn-edit">Edit</a>
                  <form method="POST" action="<?= e(admin_url('blogs.php')) ?>" class="inline-form" data-confirm="Delete article '<?= e($b['title']) ?>'?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="form_action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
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
