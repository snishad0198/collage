<?php
/**
 * Academic Downloads Center
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();
$downloads = $pdo->query("SELECT * FROM downloads WHERE is_active = 1 ORDER BY created_at DESC")->fetchAll();

$categories = array_unique(array_filter(array_column($downloads, 'category')));

$pageTitle = 'Download Center | Syllabus, Forms & Model Papers | Nishad Inter College';
$pageDesc = 'Download official U.P. Board syllabus, model question papers, admission forms, and academic calendars for Nishad Inter College, Vidya Nagar, Civil Lines, Basti.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current">Download Center</span>
    </nav>
    <h1 class="subpage-hero-title">Student Download Center</h1>
    <p class="subpage-hero-desc">
      Curriculum syllabi, sample model papers, registration forms, and academic brochures in PDF format.
    </p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container">

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 28px;">
      <div class="apple-segmented-control" id="downloadCategoryFilter" role="tablist" aria-label="Filter documents by category">
        <button type="button" class="segment-pill active" data-filter="all" role="tab" aria-selected="true">
          All Documents (<?= count($downloads) ?>)
        </button>
        <?php foreach ($categories as $cat):
          $catCount = count(array_filter($downloads, fn($d) => $d['category'] === $cat));
          $catSlug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$cat));
        ?>
          <button type="button" class="segment-pill" data-filter="<?= e($catSlug) ?>" role="tab" aria-selected="false">
            <?= e($cat) ?> (<?= $catCount ?>)
          </button>
        <?php endforeach; ?>
      </div>

      <div style="position: relative; flex: 1 1 220px; max-width: 300px; min-width: 0;">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); pointer-events: none;" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="text" id="downloadSearchInput" class="input-styled" placeholder="Search" aria-label="Filter downloads by title" style="padding-left: 36px; min-height: 40px; font-size: 0.9rem;">
      </div>
    </div>

    <div id="downloadsGrid" style="display: flex; flex-direction: column; gap: 14px;">
      <?php foreach ($downloads as $d):
        $catClass = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$d['category']));
        $rawUrl = trim((string)($d['file_url'] ?? ''));
        $hasFile = ($rawUrl !== '' && $rawUrl !== '#');
        $fileHref = $hasFile ? safe_href(media_url($rawUrl)) : '#';
      ?>
        <div class="download-item apple-card"
             data-category="<?= e($catClass) ?>"
             data-title="<?= e(strtolower((string)$d['title'])) ?>"
             style="padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">

          <div style="display: flex; align-items: center; gap: 14px; flex: 1 1 240px; min-width: 0;">
            <div class="spotlight-feature-icon" style="width: 44px; height: 44px; background: var(--terracotta-soft); color: var(--terracotta);" aria-hidden="true">
              <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            </div>
            <div style="min-width: 0;">
              <h2 style="font-family: var(--font-body); font-size: 1.02rem; font-weight: 600; color: var(--text-main); margin-bottom: 6px;"><?= e($d['title']) ?></h2>
              <div style="font-size: 0.82rem; color: var(--text-secondary); display: flex; align-items: center; flex-wrap: wrap; gap: 8px;">
                <span class="badge-chip badge-blue"><?= e($d['category']) ?></span>
                <span aria-hidden="true">&middot;</span>
                <span class="tabular-nums">Size: <strong style="color: var(--text-main);"><?= e($d['file_size']) ?></strong></span>
                <span aria-hidden="true">&middot;</span>
                <span>PDF Document</span>
              </div>
            </div>
          </div>

          <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <?php if ($hasFile && $fileHref !== '#'): ?>
              <a href="<?= e($fileHref) ?>" class="btn btn-primary btn-sm" download>
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Download
              </a>
              <a href="<?= e($fileHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                Open
              </a>
            <?php else: ?>
              <button type="button" class="btn btn-secondary btn-sm" data-open-modal>
                Request Document
              </button>
            <?php endif; ?>
          </div>

        </div>
      <?php endforeach; ?>
    </div>

    <div id="downloadsEmptyState" class="apple-card" style="display: none; padding: 48px 24px; text-align: center; margin-top: 16px;">
      <h2 style="font-size: 1.2rem; margin-bottom: 8px;">No Matching Documents Found</h2>
      <p style="font-size: 0.9rem; max-width: 420px; margin: 0 auto 18px auto;">
        No documents matched your search filter. Reset filters to browse all files.
      </p>
      <button type="button" class="btn btn-secondary btn-sm" onclick="resetDownloadFilters()">Reset Filters</button>
    </div>

  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const filterButtons = document.querySelectorAll('#downloadCategoryFilter .segment-pill');
  const searchInput = document.getElementById('downloadSearchInput');
  const items = document.querySelectorAll('.download-item');
  const emptyState = document.getElementById('downloadsEmptyState');

  let activeCategory = 'all';
  let activeSearch = '';

  function applyFilters() {
    let visibleCount = 0;
    items.forEach(item => {
      const itemCat = item.getAttribute('data-category') || '';
      const itemTitle = item.getAttribute('data-title') || '';

      const matchesCat = (activeCategory === 'all' || itemCat === activeCategory);
      const matchesSearch = (!activeSearch || itemTitle.includes(activeSearch));

      if (matchesCat && matchesSearch) {
        item.style.display = 'flex';
        visibleCount++;
      } else {
        item.style.display = 'none';
      }
    });

    if (emptyState) {
      emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
    }
  }

  filterButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      filterButtons.forEach(b => {
        b.classList.remove('active');
        b.setAttribute('aria-selected', 'false');
      });
      btn.classList.add('active');
      btn.setAttribute('aria-selected', 'true');
      activeCategory = btn.getAttribute('data-filter');
      applyFilters();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', (e) => {
      activeSearch = e.target.value.toLowerCase().trim();
      applyFilters();
    });
  }

  window.resetDownloadFilters = function() {
    activeCategory = 'all';
    activeSearch = '';
    if (searchInput) searchInput.value = '';
    filterButtons.forEach(b => {
      const isAll = b.getAttribute('data-filter') === 'all';
      b.classList.toggle('active', isAll);
      b.setAttribute('aria-selected', String(isAll));
    });
    applyFilters();
  };
});
</script>

<?php
include __DIR__ . '/includes/footer.php';
