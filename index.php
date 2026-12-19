<?php
/**
 * Nishad Inter College - Homepage
 * Nursery to Class 12 (U.P. Board) · Vidya Nagar, Civil Lines, Basti (272001)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();

// 1. Fetch Hero Content
$hero = $pdo->query("SELECT * FROM hero_content WHERE id = 1 LIMIT 1")->fetch();
if (!$hero) {
    $hero = [
        'pill_board' => 'U.P. Board (Nursery to 12th)',
        'pill_iti' => 'Session 2026-27',
        'headline_main' => 'Nishad Inter College',
        'headline_sub' => 'Nursery to Class 12 · Science, Commerce & Arts',
        'description' => 'Co-educational institution affiliated with U.P. Board, Prayagraj, offering Hindi and English medium schooling from Nursery to Intermediate at Vidya Nagar, Civil Lines, Basti.',
        'stat1_title' => 'U.P. Board',
        'stat1_text' => 'Nursery to Class 12th',
        'stat2_title' => '98.8%',
        'stat2_text' => 'Top Board Result',
        'stat3_title' => 'Smart Labs',
        'stat3_text' => 'Science & Computer Wing',
        'image_url' => 'assets/images/hero-campus.jpg',
        'image_caption' => 'Main Academic Building · Vidya Nagar, Civil Lines, Basti',
        'badge_tag' => 'Est. 1995'
    ];
}

// 2. Fetch Wings
$wings = $pdo->query("SELECT * FROM wings WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();

// 3. Fetch Streams (+2 Intermediate)
$streams = $pdo->query("SELECT * FROM streams WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();

// 4. Fetch Infrastructure Tabs
$infraTabs = $pdo->query("SELECT * FROM infrastructure WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();

// 5. Fetch Toppers
$toppers = $pdo->query("SELECT * FROM toppers WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();

// 6. Fetch Recent Published Blogs (Max 3)
$recentBlogs = $pdo->query("SELECT id, title, slug, category, excerpt, featured_image, published_at FROM blogs WHERE status = 'published' ORDER BY published_at DESC LIMIT 3")->fetchAll();

// Safe JS Payloads
$toppersPayload = array_map(static function ($t) {
    return [
        'name' => (string)($t['student_name'] ?? ''),
        'score' => (string)($t['score'] ?? ''),
        'stream' => (string)($t['stream'] ?? ''),
        'exam' => (string)($t['exam_title'] ?? ''),
        'dest' => (string)($t['district_location'] ?? ''),
        'cat' => (string)($t['category'] ?? 'science'),
    ];
}, $toppers);

$infraMap = [];
foreach ($infraTabs as $tab) {
    $key = (string)($tab['tab_key'] ?? '');
    if ($key === '') continue;
    $infraMap[$key] = [
        'title' => (string)($tab['headline'] ?? ''),
        'desc' => (string)($tab['description'] ?? ''),
        'img' => media_url((string)($tab['image_url'] ?? '')),
        'tags' => json_decode($tab['tags_json'] ?? '[]', true) ?: [],
    ];
}

$heroCaption = preg_replace('/[\x{1F300}-\x{1F9FF}\x{2600}-\x{27BF}]/u', '', (string)($hero['image_caption'] ?? ''));

$pageTitle = get_setting('meta_title', 'Nishad Inter College | Nursery to 12th (UP Board) | Vidya Nagar, Civil Lines, Basti');
$pageDesc = get_setting('meta_description', 'Nishad Inter College, Vidya Nagar, Civil Lines, Basti (272001) - U.P. Board Affiliated College offering Nursery to Class 12 (Science PCM/PCB, Commerce, Arts).');

include __DIR__ . '/includes/header.php';
?>

  <section class="hero" id="home">
    <div class="container">
      <div class="hero-grid">
        <div class="hero-text-content">
          <div class="hero-headline">
            <h1 class="hero-title-main"><?= e($hero['headline_main']) ?></h1>
            <p class="hero-subheadline"><?= e($hero['headline_sub']) ?></p>
          </div>

          <p class="hero-description">
            <?= e($hero['description']) ?>
          </p>

          <div class="hero-actions">
            <button type="button" class="btn btn-primary btn-lg" data-open-modal>
              Apply for Admission 2026-27
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </button>
            <a href="#wings" class="btn btn-glass btn-lg">
              Explore Academic Wings
            </a>
          </div>

          <div class="hero-stats-ribbon">
            <div class="hero-stat-card">
              <span class="stat-number"><?= e($hero['stat1_title']) ?></span>
              <span class="stat-label"><?= e($hero['stat1_text']) ?></span>
            </div>
            <div class="hero-stat-card">
              <span class="stat-number tabular-nums"><?= e($hero['stat2_title']) ?></span>
              <span class="stat-label"><?= e($hero['stat2_text']) ?></span>
            </div>
            <div class="hero-stat-card">
              <span class="stat-number"><?= e($hero['stat3_title']) ?></span>
              <span class="stat-label"><?= e($hero['stat3_text']) ?></span>
            </div>
          </div>
        </div>

        <figure class="hero-figure">
          <div class="hero-image-frame">
            <img src="<?= e(media_url($hero['image_url'])) ?>" alt="Nishad Inter College Campus Building at Vidya Nagar, Civil Lines, Basti" width="680" height="425" loading="eager">
          </div>
          <figcaption class="hero-figure-caption">
            <span class="campus-caption-text">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
              <?= e(trim((string)$heroCaption)) ?>
            </span>
            <span class="campus-tag-badge"><?= e($hero['badge_tag']) ?> &middot; <?= e($hero['pill_iti']) ?></span>
          </figcaption>
        </figure>
      </div>
    </div>

    <?php include __DIR__ . '/includes/notice-ticker.php'; ?>
  </section>

  <section class="section" id="wings">
    <div class="container">
      <div class="section-header">
        <h2 class="section-title">Complete Schooling: Nursery to Class 12</h2>
        <p class="section-subtitle">
          Affiliated with the U.P. Board, offering structured Hindi and English medium instruction from foundational years to Senior Secondary level.
        </p>
      </div>

      <div class="wings-grid">
        <?php foreach ($wings as $w):
          $tags = json_decode($w['tags_json'] ?? '[]', true) ?: [];
        ?>
          <article class="wing-card">
            <div class="wing-card-top">
              <div class="wing-icon <?= e($w['icon_color']) ?>">
                <?php if ($w['badge_class'] === 'pre'): ?>
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/></svg>
                <?php elseif ($w['badge_class'] === 'pri'): ?>
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                <?php elseif ($w['badge_class'] === 'sec'): ?>
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                <?php else: ?>
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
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

      <div class="spotlight-panel">
        <div>
          <h3>Science Laboratories &amp; Digital Classrooms</h3>
          <p>
            Separate physics, chemistry, and biology practical laboratories alongside a structured computer center and smart classrooms support students across Nursery through Class 12.
          </p>

          <div class="spotlight-features-grid">
            <div class="spotlight-feature-item">
              <div class="spotlight-feature-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M10 2v7.31"/><path d="M14 9.3V1.99"/><path d="M8.5 2h7"/><path d="M14 9.3a6.5 6.5 0 1 1-4 0"/></svg>
              </div>
              <div>
                <strong>Science Laboratories</strong>
                <span>Physics, Chemistry, Biology</span>
              </div>
            </div>

            <div class="spotlight-feature-item">
              <div class="spotlight-feature-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>
              </div>
              <div>
                <strong>Computer Center</strong>
                <span>Practical Computing Lab</span>
              </div>
            </div>

            <div class="spotlight-feature-item">
              <div class="spotlight-feature-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10"/><path d="M6 10h10"/></svg>
              </div>
              <div>
                <strong>Reading Library</strong>
                <span>5,000+ Textbooks &amp; Reference</span>
              </div>
            </div>

            <div class="spotlight-feature-item">
              <div class="spotlight-feature-icon">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m4.93 4.93 4.24 4.24"/><path d="m14.83 9.17 4.24-4.24"/><path d="m14.83 14.83 4.24 4.24"/><path d="m9.17 14.83-4.24 4.24"/></svg>
              </div>
              <div>
                <strong>Sports Ground</strong>
                <span>Volleyball, Cricket, Athletics</span>
              </div>
            </div>
          </div>
        </div>

        <div class="spotlight-cta-box">
          <div class="badge-chip badge-green">Admissions Open</div>
          <div class="spotlight-cta-session">Session 2026-27</div>
          <h4 style="margin-bottom: 8px;">Nursery to Class 12</h4>
          <p style="font-size: 0.875rem; margin-bottom: 20px;">
            Submit a pre-registration inquiry online for admission counseling and campus verification.
          </p>
          <div style="display: flex; flex-direction: column; gap: 10px;">
            <button type="button" class="btn btn-primary" style="width: 100%;" data-open-modal>
              Apply for Admission Online
            </button>
            <a href="<?= e(site_url('infrastructure.php')) ?>" class="btn btn-secondary" style="width: 100%; justify-content: center;">
              Explore Campus Facilities &rarr;
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section section-tinted" id="streams">
    <span id="iti" style="position: relative; top: -84px;" aria-hidden="true"></span>
    <div class="container">
      <div class="section-header">
        <h2 class="section-title">Intermediate Streams (Class 11 &amp; 12)</h2>
        <p class="section-subtitle">
          U.P. Board (Prayagraj) senior secondary streams taught by dedicated subject faculty with regular practical sessions.
        </p>
      </div>

      <div class="streams-grid">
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
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10"/><path d="M6 10h10"/></svg>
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
              <?= e($s['button_text']) ?>
            </button>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section" id="infrastructure">
    <div class="container">
      <div class="section-header">
        <h2 class="section-title">Campus Facilities &amp; Laboratories</h2>
        <p class="section-subtitle">Classrooms, practical laboratories, library rooms, and playgrounds at Vidya Nagar, Civil Lines, Basti.</p>
      </div>

      <div style="margin-bottom: 24px;">
        <div class="apple-segmented-control infra-tabs-clean" role="tablist" aria-label="Campus infrastructure facilities">
          <?php foreach ($infraTabs as $idx => $it): ?>
            <button type="button" role="tab" aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>" class="infra-showcase-tab<?= ($idx === 0) ? ' active' : '' ?>" data-tab="<?= e($it['tab_key']) ?>"><?= e($it['tab_title']) ?></button>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if (!empty($infraTabs)):
        $firstTab = $infraTabs[0];
        $firstTags = json_decode($firstTab['tags_json'] ?? '[]', true) ?: [];
      ?>
        <div class="infra-showcase-box">
          <div class="infra-image-container">
            <img id="infraShowcaseImg" class="infra-showcase-img" src="<?= e(media_url($firstTab['image_url'])) ?>" alt="<?= e($firstTab['headline']) ?>" width="640" height="400">
          </div>
          <div class="infra-showcase-content">
            <h3 id="infraShowcaseTitle"><?= e($firstTab['headline']) ?></h3>
            <p id="infraShowcaseDesc"><?= e($firstTab['description']) ?></p>
            <div id="infraShowcaseTags" class="infra-tags-row">
              <?php foreach ($firstTags as $ft): ?>
                <div class="infra-tag-item"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg> <?= e($ft) ?></div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="section section-tinted" id="toppers">
    <div class="container">
      <div class="section-header">
        <h2 class="section-title">U.P. Board Merit Roll</h2>
        <p class="section-subtitle">Academic achievement of Nishad Inter College students in U.P. Board High School and Intermediate Examinations.</p>
      </div>

      <div style="margin-bottom: 24px;">
        <div class="apple-segmented-control" role="tablist" aria-label="Filter toppers by academic stream">
          <button type="button" role="tab" aria-selected="true" class="topper-filter-tab active" data-cat="all">All Toppers</button>
          <button type="button" role="tab" aria-selected="false" class="topper-filter-tab" data-cat="science">Science</button>
          <button type="button" role="tab" aria-selected="false" class="topper-filter-tab" data-cat="commerce">Commerce</button>
          <button type="button" role="tab" aria-selected="false" class="topper-filter-tab" data-cat="arts">Arts</button>
        </div>
      </div>

      <div id="toppersCleanGrid" class="toppers-grid-modern">
        <noscript>
          <?php foreach ($toppers as $t): ?>
            <div class="topper-card-clean">
              <div class="topper-card-head">
                <div class="topper-initials-avatar"><?= e(strtoupper(substr((string)$t['student_name'], 0, 1))) ?></div>
                <span class="topper-rank-tag"><?= e($t['exam_title']) ?></span>
              </div>
              <h4 class="topper-name"><?= e($t['student_name']) ?></h4>
              <div class="topper-score-highlight"><?= e($t['score']) ?></div>
              <div class="topper-stream"><?= e($t['stream']) ?></div>
              <div class="topper-college-badge"><?= e($t['district_location']) ?></div>
            </div>
          <?php endforeach; ?>
        </noscript>
      </div>
    </div>
  </section>

  <script>
    window.dbToppersData = <?= json_encode($toppersPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    window.dbInfraData = <?= json_encode($infraMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
  </script>

  <?php if (!empty($recentBlogs)): ?>
  <section class="section" id="blogs">
    <div class="container">
      <div class="section-header">
        <h2 class="section-title">Campus News &amp; Academic Articles</h2>
        <p class="section-subtitle">Examination circulars, board preparation notes, and campus updates from Nishad Inter College.</p>
      </div>

      <div class="blogs-grid">
        <?php foreach ($recentBlogs as $blog): ?>
          <article class="blog-card-glass">
            <div class="blog-card-img-wrap">
              <img src="<?= e(media_url($blog['featured_image'])) ?>" alt="<?= e($blog['title']) ?>" class="blog-card-img" loading="lazy">
              <span class="blog-card-cat-badge"><?= e($blog['category']) ?></span>
            </div>
            <div class="blog-card-body">
              <div class="blog-card-meta">
                <span style="display: inline-flex; align-items: center; gap: 6px;">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                  <?= e(format_date($blog['published_at'])) ?>
                </span>
              </div>
              <h3 class="blog-card-title">
                <a href="<?= e(site_url('blog-detail.php?slug=' . urlencode((string)$blog['slug']))) ?>">
                  <?= e($blog['title']) ?>
                </a>
              </h3>
              <p class="blog-card-excerpt">
                <?= e(truncate_words((string)$blog['excerpt'], 110)) ?>
              </p>
              <div>
                <a href="<?= e(site_url('blog-detail.php?slug=' . urlencode((string)$blog['slug']))) ?>" class="btn btn-secondary btn-sm" style="width: 100%; justify-content: center;">
                  Read Article &rarr;
                </a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div style="text-align: center; margin-top: 32px;">
        <a href="<?= e(site_url('blogs.php')) ?>" class="btn btn-glass btn-lg">
          Explore All Articles
        </a>
      </div>
    </div>
  </section>
  <?php endif; ?>

<?php
include __DIR__ . '/includes/footer.php';
