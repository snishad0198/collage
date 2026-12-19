<?php
/**
 * College News & Academic Articles
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();

$category = trim($_GET['category'] ?? '');
$search = trim($_GET['q'] ?? '');

$query = "SELECT id, title, slug, category, excerpt, featured_image, author_name, published_at FROM blogs WHERE status = 'published'";
$params = [];

if ($category !== '') {
    $query .= " AND category = :cat";
    $params[':cat'] = $category;
}

if ($search !== '') {
    $query .= " AND (title LIKE :q1 OR content LIKE :q2 OR excerpt LIKE :q3)";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}

$query .= " ORDER BY published_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$blogs = $stmt->fetchAll();

$cats = $pdo->query("SELECT DISTINCT category FROM blogs WHERE status = 'published' AND category IS NOT NULL AND category != ''")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'College News & Academic Articles | Nishad Inter College Basti';
$pageDesc = 'Read academic guidance, U.P. Board exam preparation notes, campus updates, and articles from Nishad Inter College, Vidya Nagar, Civil Lines, Basti.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current">Campus News &amp; Articles</span>
    </nav>
    <h1 class="subpage-hero-title">Campus News &amp; Educational Articles</h1>
    <p class="subpage-hero-desc">
      Academic guidance, U.P. Board subject study roadmaps, and campus updates from Vidya Nagar, Civil Lines, Basti.
    </p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container">

    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 32px; flex-wrap: wrap;">
      <div class="apple-segmented-control" role="navigation" aria-label="Filter articles by category">
        <a href="<?= e(site_url('blogs.php')) ?>" class="apple-segment-btn <?= $category === '' ? 'active' : '' ?>">All Topics</a>
        <?php foreach ($cats as $cat): ?>
          <a href="<?= e(site_url('blogs.php?category=' . urlencode($cat))) ?>" class="apple-segment-btn <?= ($category === $cat) ? 'active' : '' ?>">
            <?= e($cat) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <form action="<?= e(site_url('blogs.php')) ?>" method="GET" style="display: flex; gap: 8px; flex: 1 1 260px; max-width: 340px;">
        <?php if ($category !== ''): ?>
          <input type="hidden" name="category" value="<?= e($category) ?>">
        <?php endif; ?>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search" aria-label="Search articles" class="input-styled" style="flex: 1 1 160px; min-width: 0; min-height: 40px;">
        <button type="submit" class="btn btn-primary btn-sm" style="min-height: 40px;">Search</button>
      </form>
    </div>

    <?php if (empty($blogs)): ?>
      <div class="apple-card" style="padding: 48px 24px; text-align: center;">
        <div style="margin-bottom: 14px; color: var(--text-muted); display: flex; justify-content: center;">
          <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>
        </div>
        <h2 style="font-size: 1.35rem; margin-bottom: 8px;">No Articles Found</h2>
        <p style="font-size: 0.94rem; margin: 0 auto 18px auto;">No publications matched your filter or search query.</p>
        <a href="<?= e(site_url('blogs.php')) ?>" class="btn btn-primary btn-sm">View All Articles</a>
      </div>
    <?php else: ?>
      <div class="blogs-grid">
        <?php foreach ($blogs as $b): ?>
          <article class="blog-card-glass">
            <div class="blog-card-img-wrap">
              <img src="<?= e(media_url($b['featured_image'])) ?>" alt="<?= e($b['title']) ?>" class="blog-card-img" loading="lazy">
              <span class="blog-card-cat-badge"><?= e($b['category']) ?></span>
            </div>

            <div class="blog-card-body">
              <div class="blog-card-meta" style="display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                <span style="display: inline-flex; align-items: center; gap: 5px;">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                  <?= e(format_date($b['published_at'])) ?>
                </span>
                <span style="display: inline-flex; align-items: center; gap: 5px;">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                  <?= e($b['author_name']) ?>
                </span>
              </div>

              <h2 class="blog-card-title">
                <a href="<?= e(site_url('blog-detail.php?slug=' . urlencode((string)$b['slug']))) ?>">
                  <?= e($b['title']) ?>
                </a>
              </h2>

              <p class="blog-card-excerpt">
                <?= e(truncate_words((string)$b['excerpt'], 130)) ?>
              </p>

              <div>
                <a href="<?= e(site_url('blog-detail.php?slug=' . urlencode((string)$b['slug']))) ?>" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: center;">
                  Read Article &rarr;
                </a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</div>

<?php
include __DIR__ . '/includes/footer.php';
