<?php
/**
 * Single Blog Article Reader
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    header('Location: ' . site_url('blogs.php'));
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM blogs WHERE slug = :slug AND status = 'published' LIMIT 1");
$stmt->execute([':slug' => $slug]);
$blog = $stmt->fetch();

if (!$blog) {
    $errorCode = 404;
    require __DIR__ . '/error.php';
    exit;
}

try {
    $pdo->prepare("UPDATE blogs SET view_count = view_count + 1 WHERE id = :id")->execute([':id' => $blog['id']]);
} catch (Exception $e) {
}

$relatedStmt = $pdo->prepare("SELECT id, title, slug, featured_image, published_at FROM blogs WHERE status = 'published' AND id != :id ORDER BY published_at DESC LIMIT 3");
$relatedStmt->execute([':id' => $blog['id']]);
$related = $relatedStmt->fetchAll();

$pageTitle = ($blog['seo_title'] ?: $blog['title']) . ' | Nishad Inter College';
$pageDesc = $blog['seo_description'] ?: truncate_words((string)($blog['excerpt'] ?: $blog['content']), 150);
$pageKeywords = $blog['seo_keywords'] ?: 'Nishad Inter College, UP Board, ' . $blog['category'] . ', Vidya Nagar, Civil Lines, Basti';
$pageOgImage = media_url((string)$blog['featured_image']);
$pageCanonical = site_url('blog-detail.php?slug=' . urlencode((string)$blog['slug']));

$schemaData = [
    '@context' => 'https://schema.org',
    '@type' => 'NewsArticle',
    'headline' => (string)$blog['title'],
    'image' => [$pageOgImage],
    'datePublished' => date('c', strtotime((string)$blog['published_at'])),
    'dateModified' => date('c', strtotime((string)$blog['published_at'])),
    'author' => [[
        '@type' => 'Person',
        'name' => (string)$blog['author_name'],
    ]],
    'publisher' => [
        '@type' => 'EducationalOrganization',
        'name' => get_setting('college_name', 'Nishad Inter College'),
        'logo' => [
            '@type' => 'ImageObject',
            'url' => site_url('assets/images/logo.png'),
        ],
    ],
    'description' => (string)$pageDesc,
];

include __DIR__ . '/includes/header.php';
?>

<script type="application/ld+json">
<?= json_ld_encode($schemaData) ?>
</script>

<div class="subpage-wrap">
  <div class="container" style="max-width: 900px;">

    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <a href="<?= e(site_url('blogs.php')) ?>">Campus News</a>
      <span aria-hidden="true">/</span>
      <span class="current"><?= e(truncate_words((string)$blog['title'], 35)) ?></span>
    </nav>

    <article>
      <header style="margin-bottom: 24px;">
        <h1 style="font-size: clamp(1.85rem, 3.6vw, 2.5rem); line-height: 1.2; margin-bottom: 14px;">
          <?= e($blog['title']) ?>
        </h1>
        <div style="display: flex; gap: 16px; align-items: center; color: var(--text-muted); font-size: 0.88rem; flex-wrap: wrap; padding-bottom: 18px; border-bottom: 1px solid var(--border-hairline);">
          <span class="badge-chip badge-blue"><?= e($blog['category']) ?></span>
          <span style="display: inline-flex; align-items: center; gap: 5px;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            <strong style="color: var(--text-main); font-weight: 500;"><?= e($blog['author_name']) ?></strong>
          </span>
          <span aria-hidden="true">&middot;</span>
          <span style="display: inline-flex; align-items: center; gap: 5px;" class="tabular-nums">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
            <?= e(format_date($blog['published_at'])) ?>
          </span>
          <span aria-hidden="true">&middot;</span>
          <span style="display: inline-flex; align-items: center; gap: 5px;" class="tabular-nums">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            <?= (int)$blog['view_count'] + 1 ?> Views
          </span>
        </div>
      </header>

      <?php if (!empty($blog['featured_image'])): ?>
        <div class="media-zoom-wrap" style="border-radius: var(--radius-lg); margin-bottom: 28px; box-shadow: var(--shadow-md); aspect-ratio: 16 / 9; cursor: zoom-in; border: 1px solid var(--border-hairline);"
             data-lightbox-src="<?= e(media_url($blog['featured_image'])) ?>"
             data-lightbox-caption="<?= e($blog['title']) ?>"
             tabindex="0"
             role="button"
             aria-label="Enlarge cover photograph">
          <img src="<?= e(media_url($blog['featured_image'])) ?>" alt="<?= e($blog['title']) ?>" style="width: 100%; height: 100%; object-fit: cover; display: block;">
        </div>
      <?php endif; ?>

      <div class="apple-card prose-content" style="padding: clamp(24px, 4vw, 40px); margin-bottom: 32px;">
        <?= sanitize_rich_html((string)$blog['content']) ?>
      </div>
    </article>

    <div class="apple-card" style="display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; padding: 18px 24px; margin-bottom: 40px;">
      <div style="font-weight: 600; color: var(--text-main); font-size: 0.94rem;">Share this article</div>
      <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="https://api.whatsapp.com/send?text=<?= urlencode($blog['title'] . ' ' . $pageCanonical) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">WhatsApp</a>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($pageCanonical) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">Facebook</a>
        <a href="https://twitter.com/intent/tweet?text=<?= urlencode($blog['title']) ?>&amp;url=<?= urlencode($pageCanonical) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">X</a>
      </div>
    </div>

    <?php if (!empty($related)): ?>
      <section style="margin-top: 16px;">
        <h2 style="font-size: 1.5rem; margin-bottom: 20px;">More Articles from Nishad Inter College</h2>
        <div class="blogs-grid">
          <?php foreach ($related as $rel): ?>
            <article class="blog-card-glass">
              <div class="blog-card-img-wrap" style="height: 160px;">
                <img src="<?= e(media_url($rel['featured_image'])) ?>" alt="<?= e($rel['title']) ?>" class="blog-card-img" loading="lazy">
              </div>
              <div class="blog-card-body">
                <div class="blog-card-meta tabular-nums"><?= e(format_date($rel['published_at'])) ?></div>
                <h3 class="blog-card-title" style="font-size: 1.05rem;">
                  <a href="<?= e(site_url('blog-detail.php?slug=' . urlencode((string)$rel['slug']))) ?>">
                    <?= e($rel['title']) ?>
                  </a>
                </h3>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

  </div>
</div>

<?php
include __DIR__ . '/includes/footer.php';
