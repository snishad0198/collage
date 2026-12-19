<?php
/**
 * Campus & Infrastructure Showcase
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();
$infra = $pdo->query("SELECT * FROM infrastructure WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();

$pageTitle = 'Campus Infrastructure & Laboratories | Nishad Inter College Basti';
$pageDesc = 'Physics, Chemistry & Biology laboratories, Smart Classrooms, Library, and sports facilities at Nishad Inter College, Vidya Nagar, Civil Lines, Basti.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current">Campus Infrastructure</span>
    </nav>
    <h1 class="subpage-hero-title">Campus Facilities &amp; Practical Laboratories</h1>
    <p class="subpage-hero-desc">
      Dedicated subject laboratories, interactive smart rooms, reading halls, and playgrounds at Vidya Nagar, Civil Lines, Basti.
    </p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container">

    <div style="display: flex; flex-direction: column; gap: 28px;">
      <?php foreach ($infra as $idx => $item):
        $tags = json_decode($item['tags_json'] ?? '[]', true) ?: [];
        $isReversed = ($idx % 2 === 1);
        $imgSrc = media_url((string)$item['image_url']);
      ?>
        <article class="apple-card infra-split-row<?= $isReversed ? ' infra-split-row--reversed' : '' ?>" style="padding: 28px;">
          <div class="infra-split-media">
            <div class="media-zoom-wrap"
                 style="aspect-ratio: 16 / 10; border-radius: var(--radius-md); border: 1px solid var(--border-hairline); background: var(--bg-raised); cursor: zoom-in;"
                 data-lightbox-src="<?= e($imgSrc) ?>"
                 data-lightbox-caption="<?= e($item['headline']) ?> · <?= e($item['tab_title']) ?>"
                 tabindex="0"
                 role="button"
                 aria-label="Enlarge photograph of <?= e($item['headline']) ?>">
              <img src="<?= e($imgSrc) ?>" alt="<?= e($item['headline']) ?>" style="width: 100%; height: 100%; object-fit: cover; display: block;" loading="lazy">
            </div>
          </div>

          <div class="infra-split-body">
            <span class="badge-chip badge-blue" style="margin-bottom: 12px;"><?= e($item['tab_title']) ?></span>
            <h2 style="font-size: 1.55rem; margin-bottom: 10px; color: var(--text-main);">
              <?= e($item['headline']) ?>
            </h2>
            <p style="font-size: 0.95rem; line-height: 1.65; margin-bottom: 18px;">
              <?= e($item['description']) ?>
            </p>

            <?php if (!empty($tags)): ?>
              <div class="infra-tags-row">
                <?php foreach ($tags as $t): ?>
                  <div class="infra-tag-item">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    <?= e($t) ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

  </div>
</div>

<?php
include __DIR__ . '/includes/footer.php';
