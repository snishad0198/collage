<?php
/**
 * Public Notice Board & Circulars
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();

$category = trim($_GET['category'] ?? '');
$search = trim($_GET['q'] ?? '');

$query = "SELECT * FROM notices WHERE is_active = 1";
$params = [];

if ($category !== '') {
    $query .= " AND category = :cat";
    $params[':cat'] = $category;
}

if ($search !== '') {
    $query .= " AND (title LIKE :q1 OR content LIKE :q2)";
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}

$query .= " ORDER BY is_pinned DESC, publish_date DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$notices = $stmt->fetchAll();

$cats = $pdo->query("SELECT DISTINCT category FROM notices WHERE is_active = 1 AND category IS NOT NULL AND category != ''")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Notice Board & Official Circulars | Nishad Inter College Basti';
$pageDesc = 'Official U.P. Board circulars, examination schedules, admission announcements, and institutional notices from Nishad Inter College, Vidya Nagar, Civil Lines, Basti.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current">Notice Board &amp; Circulars</span>
    </nav>
    <h1 class="subpage-hero-title">College Notice Board &amp; Circulars</h1>
    <p class="subpage-hero-desc">
      Official notifications covering U.P. Board examinations, Admissions 2026-27, academic schedules, and institutional circulars.
    </p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container">

    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 28px;">
      <div class="apple-segmented-control" role="navigation" aria-label="Filter notices by category">
        <a href="<?= e(site_url('notices.php')) ?>" class="apple-segment-btn <?= $category === '' ? 'active' : '' ?>">All Notices</a>
        <?php foreach ($cats as $c): ?>
          <a href="<?= e(site_url('notices.php?category=' . urlencode($c))) ?>" class="apple-segment-btn <?= ($category === $c) ? 'active' : '' ?>"><?= e($c) ?></a>
        <?php endforeach; ?>
      </div>

      <form action="<?= e(site_url('notices.php')) ?>" method="GET" style="display: flex; gap: 8px; align-items: center; flex: 1 1 250px; max-width: 360px;">
        <?php if ($category !== ''): ?>
          <input type="hidden" name="category" value="<?= e($category) ?>">
        <?php endif; ?>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search" aria-label="Search notices" class="input-styled" style="flex: 1 1 150px; min-width: 0; min-height: 40px;">
        <button type="submit" class="btn btn-primary btn-sm" style="min-height: 40px;">Search</button>
        <?php if ($search !== '' || $category !== ''): ?>
          <a href="<?= e(site_url('notices.php')) ?>" class="btn btn-glass btn-sm" style="min-height: 40px;">Reset</a>
        <?php endif; ?>
      </form>
    </div>

    <?php if (empty($notices)): ?>
      <div class="apple-card" style="padding: 48px 24px; text-align: center;">
        <div style="margin-bottom: 14px; color: var(--text-muted); display: flex; justify-content: center;">
          <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/></svg>
        </div>
        <h2 style="font-size: 1.3rem; margin-bottom: 8px;">No Notices Found</h2>
        <p style="font-size: 0.94rem; margin: 0 auto 18px auto;">No circulars matched your filter or search criteria.</p>
        <a href="<?= e(site_url('notices.php')) ?>" class="btn btn-primary btn-sm">View All Notices</a>
      </div>
    <?php else: ?>
      <div style="display: flex; flex-direction: column; gap: 16px;">
        <?php foreach ($notices as $n):
          $attachRaw = trim((string)($n['attachment_url'] ?? ''));
          $attachHref = ($attachRaw !== '' && $attachRaw !== '#') ? safe_href(media_url($attachRaw)) : '#';
        ?>
          <article id="notice-<?= (int)$n['id'] ?>" class="apple-card" style="padding: 24px 26px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; flex-wrap: wrap; margin-bottom: 10px;">
              <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <?php if (!empty($n['is_pinned'])): ?>
                  <span class="badge-chip badge-ochre">Pinned</span>
                <?php endif; ?>
                <span class="badge-chip badge-blue"><?= e($n['category']) ?></span>
                <span style="font-size: 0.84rem; color: var(--text-muted); display: inline-flex; align-items: center; gap: 5px;" class="tabular-nums">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                  Published <strong style="color: var(--text-main); font-weight: 500;"><?= e(format_date($n['publish_date'])) ?></strong>
                </span>
              </div>

              <?php if ($attachHref !== '#'): ?>
                <a href="<?= e($attachHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                  <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                  Download Circular
                </a>
              <?php endif; ?>
            </div>

            <h2 style="font-size: 1.25rem; color: var(--text-main); margin-bottom: 8px; line-height: 1.35;">
              <?= e($n['title']) ?>
            </h2>

            <?php if (!empty($n['content'])): ?>
              <p style="font-size: 0.94rem; margin: 0; line-height: 1.65;">
                <?= nl2br(e($n['content'])) ?>
              </p>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</div>

<?php
include __DIR__ . '/includes/footer.php';
