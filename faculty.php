<?php
/**
 * Faculty & Mentors Directory
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();
$faculty = $pdo->query("SELECT * FROM faculty WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();

$pageTitle = 'Faculty & Mentors Directory | Nishad Inter College Basti';
$pageDesc = 'Meet qualified lecturers, science laboratory mentors, and educators committed to U.P. Board academic achievement at Nishad Inter College, Vidya Nagar, Civil Lines, Basti.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current">Faculty &amp; Mentors</span>
    </nav>
    <h1 class="subpage-hero-title">Faculty &amp; Academic Mentors</h1>
    <p class="subpage-hero-desc">
      Post-graduate subject lecturers and practical laboratory instructors across Science, Commerce, Humanities, and Foundation Wings.
    </p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container">

    <div class="faculty-grid">
      <?php foreach ($faculty as $f): ?>
        <article class="apple-card" style="padding: 26px 22px; text-align: center; display: flex; flex-direction: column; align-items: center;">
          <div style="width: 60px; height: 60px; border-radius: 50%; background: var(--bg-dark); color: var(--text-on-dark); font-family: var(--font-display); font-weight: 500; font-size: 1.45rem; display: flex; align-items: center; justify-content: center; margin-bottom: 14px;" aria-hidden="true">
            <?= e(strtoupper(mb_substr((string)$f['name'], 0, 1))) ?>
          </div>
          <h2 style="font-size: 1.2rem; color: var(--text-main); margin-bottom: 4px;"><?= e($f['name']) ?></h2>
          <div style="font-size: 0.9rem; font-weight: 500; color: var(--accent); margin-bottom: 10px;"><?= e($f['designation']) ?></div>

          <?php if (!empty($f['department'])): ?>
            <div style="margin-bottom: 14px;">
              <span class="badge-chip badge-slate"><?= e($f['department']) ?></span>
            </div>
          <?php endif; ?>

          <div style="margin-top: auto; width: 100%; background: var(--bg-surface); border: 1px solid var(--border-hairline); padding: 8px 12px; border-radius: var(--radius-sm); font-size: 0.84rem; color: var(--text-secondary); display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" style="color: var(--accent); flex-shrink: 0;" aria-hidden="true"><path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/></svg>
            <span><?= e($f['qualification']) ?></span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

  </div>
</div>

<?php
include __DIR__ . '/includes/footer.php';
