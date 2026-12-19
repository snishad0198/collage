<?php
/**
 * Mandatory Public Disclosure - Nishad Inter College
 * Editable via Admin CMS
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();
$page = $pdo->query("SELECT * FROM pages WHERE slug = 'disclosure' AND is_active = 1 LIMIT 1")->fetch();

if (!$page) {
    $page = [
        'title' => 'Mandatory Public Disclosure',
        'content' => '<p>Official public disclosure records for Nishad Inter College.</p>',
        'meta_title' => 'Mandatory Public Disclosure | Nishad Inter College Basti',
        'meta_description' => 'Statutory public disclosure under U.P. Board and state education norms.'
    ];
}

$pageTitle = $page['meta_title'] ?: ($page['title'] . ' | Nishad Inter College Basti');
$pageDesc = $page['meta_description'] ?: 'Official institutional compliance and statutory disclosure of Nishad Inter College, Vidya Nagar, Civil Lines, Basti.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current"><?= e($page['title']) ?></span>
    </nav>
    <h1 class="subpage-hero-title"><?= e($page['title']) ?></h1>
    <p class="subpage-hero-desc">Official institutional compliance and statutory records under U.P. Board and state education norms.</p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container" style="max-width: 900px;">
    <article class="apple-card prose-content" style="padding: clamp(24px, 4vw, 40px);">
      <?= sanitize_rich_html((string)$page['content']) ?>
    </article>
  </div>
</div>

<?php
include __DIR__ . '/includes/footer.php';
