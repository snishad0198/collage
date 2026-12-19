<?php
/**
 * Academic Wings & Curriculum Overview (Nursery to Class 12)
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();
$wings = $pdo->query("SELECT * FROM wings WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();
$streams = $pdo->query("SELECT * FROM streams WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();

$pageTitle = 'Academic Programs & Streams | Nursery to 12th | Nishad Inter College';
$pageDesc = 'Explore U.P. Board Nursery to Class 12 Science (PCM/PCB), Commerce, and Arts curriculum at Nishad Inter College, Vidya Nagar, Civil Lines, Basti.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current">Academic Programs</span>
    </nav>
    <h1 class="subpage-hero-title">Academic Wings &amp; Senior Secondary Streams</h1>
    <p class="subpage-hero-desc">
      Structured education from early childhood foundation classes to U.P. Board Intermediate specialization in Science, Commerce, and Humanities.
    </p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container">

    <div class="wings-grid" style="margin-bottom: 56px;">
      <?php foreach ($wings as $w):
        $tags = json_decode($w['tags_json'] ?? '[]', true) ?: [];
      ?>
        <article class="wing-card">
          <div class="wing-card-top">
            <div class="wing-icon <?= e($w['icon_color']) ?>">
              <?php if ($w['badge_class'] === 'pre'): ?>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/></svg>
              <?php elseif ($w['badge_class'] === 'pri'): ?>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
              <?php elseif ($w['badge_class'] === 'sec'): ?>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
              <?php else: ?>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
              <?php endif; ?>
            </div>
            <span class="wing-badge <?= e($w['badge_class']) ?>"><?= e($w['badge_text']) ?></span>
          </div>
          <h4><?= e($w['wing_name']) ?></h4>
          <div class="wing-classes"><?= e($w['classes_text']) ?></div>
          <p><?= e($w['description']) ?></p>
          <div class="wing-tags">
            <?php foreach ($tags as $t): ?>
              <span class="wing-tag"><?= e($t) ?></span>
            <?php endforeach; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="section-header" style="margin-bottom: 24px;">
      <h2 class="section-title">Senior Secondary Specializations (Class 11 &amp; 12)</h2>
      <p class="section-subtitle">
        U.P. Board (Prayagraj) streams led by dedicated subject faculty with regular laboratory sessions and board test practice.
      </p>
    </div>

    <div class="streams-grid" style="margin-bottom: 48px;">
      <?php foreach ($streams as $s):
        $subjects = json_decode($s['subjects_json'] ?? '[]', true) ?: [];
        $features = json_decode($s['features_json'] ?? '[]', true) ?: [];
        $btnClass = ($s['icon_badge'] === 'science') ? 'btn-primary' : 'btn-secondary';
      ?>
        <article class="stream-glass-card">
          <div class="stream-icon-badge <?= e($s['icon_badge']) ?>">
            <?php if ($s['icon_badge'] === 'science'): ?>
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M10 2v7.31"/><path d="M14 9.3V1.99"/><path d="M8.5 2h7"/><path d="M14 9.3a6.5 6.5 0 1 1-4 0"/></svg>
            <?php elseif ($s['icon_badge'] === 'commerce'): ?>
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            <?php else: ?>
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10"/><path d="M6 10h10"/></svg>
            <?php endif; ?>
          </div>
          <h3 class="stream-title"><?= e($s['stream_name']) ?></h3>
          <div class="stream-subtitle"><?= e($s['subtitle']) ?></div>

          <div class="stream-pills-wrap">
            <?php foreach ($subjects as $sub): ?>
              <span class="subject-pill"><?= e($sub) ?></span>
            <?php endforeach; ?>
          </div>

          <ul class="stream-checklist">
            <?php foreach ($features as $f): ?>
              <li>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                <?= e($f) ?>
              </li>
            <?php endforeach; ?>
          </ul>

          <button type="button" class="btn <?= $btnClass ?>" data-open-modal data-stream="<?= e($s['stream_name']) ?>">
            Apply for <?= e($s['stream_name']) ?>
          </button>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="spotlight-panel">
      <div>
        <h3>Foundation Coaching &amp; Career Orientation</h3>
        <p style="margin-bottom: 20px;">
          Alongside the core U.P. Board syllabus, senior faculty run weekly doubt-clearing clinics, model question series, and academic counseling toward university and technical entrance exams.
        </p>
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
          <button type="button" class="btn btn-primary" data-open-modal>
            Apply for Admission 2026-27
          </button>
          <a href="<?= e(site_url('contact.php')) ?>" class="btn btn-secondary">
            Talk to Counselor &rarr;
          </a>
        </div>
      </div>

      <div class="spotlight-cta-box">
        <h4 style="margin-bottom: 14px;">Key Academic Highlights</h4>
        <ul class="stream-checklist" style="margin-bottom: 0;">
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
            Balanced classroom student-teacher attention
          </li>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
            Weekly doubt sessions &amp; board exam practice
          </li>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
            Separate physics, chemistry, biology &amp; computer labs
          </li>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
            Merit tuition concessions for high-scoring students
          </li>
        </ul>
      </div>
    </div>

  </div>
</div>

<?php
include __DIR__ . '/includes/footer.php';
