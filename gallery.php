<?php
/**
 * Campus Photo & Events Gallery
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();

$category = trim($_GET['cat'] ?? 'all');
$query = "SELECT * FROM gallery WHERE is_active = 1";
$params = [];

if ($category !== 'all' && $category !== '') {
    $query .= " AND category = :cat";
    $params[':cat'] = $category;
}

$query .= " ORDER BY sort_order ASC, created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$photos = $stmt->fetchAll();

$cats = $pdo->query("SELECT DISTINCT category FROM gallery WHERE is_active = 1 AND category IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Photo & Event Gallery | Nishad Inter College Basti';
$pageDesc = 'Campus facilities, science laboratories, academic felicitations, and student celebrations at Nishad Inter College, Vidya Nagar, Civil Lines, Basti.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current">Campus Gallery</span>
    </nav>
    <h1 class="subpage-hero-title">Photo &amp; Event Gallery</h1>
    <p class="subpage-hero-desc">
      Campus classrooms, science practicals, annual sports days, and merit felicitation ceremonies at Vidya Nagar, Civil Lines, Basti.
    </p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container">

    <div style="margin-bottom: 28px;">
      <div class="apple-segmented-control" role="navigation" aria-label="Filter gallery by category">
        <a href="<?= e(site_url('gallery.php?cat=all')) ?>" class="apple-segment-btn<?= ($category === 'all') ? ' active' : '' ?>">All Photos</a>
        <?php foreach ($cats as $c): ?>
          <a href="<?= e(site_url('gallery.php?cat=' . urlencode($c))) ?>" class="apple-segment-btn<?= ($category === $c) ? ' active' : '' ?>"><?= e($c) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="gallery-grid">
      <?php foreach ($photos as $p):
        $imgSrc = media_url((string)$p['image_url']);
      ?>
        <figure class="apple-card"
                style="padding: 0; overflow: hidden; cursor: zoom-in;"
                data-lightbox-src="<?= e($imgSrc) ?>"
                data-lightbox-caption="<?= e($p['title']) ?> · <?= e($p['category']) ?>"
                tabindex="0"
                role="button"
                aria-label="Open enlarged photo: <?= e($p['title']) ?>">
          <div class="media-zoom-wrap" style="aspect-ratio: 16 / 10; background: var(--bg-raised);">
            <img src="<?= e($imgSrc) ?>" alt="<?= e($p['title']) ?>" style="width: 100%; height: 100%; object-fit: cover; display: block;" loading="lazy">
          </div>
          <figcaption style="padding: 16px 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <div style="min-width: 0;">
              <h2 style="font-family: var(--font-body); font-size: 0.98rem; font-weight: 600; color: var(--text-main); margin: 0 0 4px 0; line-height: 1.35;"><?= e($p['title']) ?></h2>
              <span class="badge-chip badge-slate"><?= e($p['category']) ?></span>
            </div>
            <span style="color: var(--accent); flex-shrink: 0;" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
            </span>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>

  </div>
</div>

<?php
include __DIR__ . '/includes/footer.php';
