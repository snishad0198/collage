<?php
/**
 * Institutional Announcement Notice Bulletin Bar
 * Sits cleanly at the bottom of the Hero section with zero scrollbars
 * and automatic smooth vertical/fade transition across active notices.
 */

try {
    $pdo = Database::getConnection();
    $tickerNotices = $pdo->query("SELECT id, title, category, publish_date FROM notices WHERE is_active = 1 AND is_ticker = 1 ORDER BY is_pinned DESC, publish_date DESC LIMIT 6")->fetchAll();
} catch (Exception $e) {
    $tickerNotices = [];
}

if (!empty($tickerNotices)):
  $noticeTotal = count($tickerNotices);
?>
<div class="notice-ticker-wrapper" role="region" aria-label="Latest College Notices">
  <div class="container">
    <div class="notice-ticker-bar" id="heroNoticeBulletin">
      <div class="ticker-badge">
        <span class="ticker-dot-static" aria-hidden="true"></span>
        <span class="ticker-badge-full">Latest Notices</span>
        <span class="ticker-badge-short">Notices</span>
      </div>

      <div class="notice-carousel-stage" aria-live="polite">
        <?php foreach ($tickerNotices as $idx => $tn): ?>
          <div class="notice-slide<?= $idx === 0 ? ' active' : '' ?>" data-notice-idx="<?= (int)$idx ?>"<?= $idx !== 0 ? ' aria-hidden="true"' : '' ?>>
            <span class="ticker-item-cat"><?= e($tn['category']) ?></span>
            <a href="<?= e(site_url('notices.php#notice-' . (int)$tn['id'])) ?>" class="notice-slide-link"<?= $idx !== 0 ? ' tabindex="-1"' : '' ?>>
              <?= e($tn['title']) ?>
            </a>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="notice-bar-controls">
        <?php if ($noticeTotal > 1): ?>
          <span class="notice-counter tabular-nums" id="noticeCounter">1 / <?= (int)$noticeTotal ?></span>
          <div class="notice-nav-group" role="group" aria-label="Switch notice">
            <button type="button" class="notice-nav-btn" id="noticePrevBtn" aria-label="Previous notice">
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <button type="button" class="notice-nav-btn" id="noticeNextBtn" aria-label="Next notice">
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
          </div>
        <?php endif; ?>

        <a href="<?= e(site_url('notices.php')) ?>" class="ticker-view-all" aria-label="View all notices">
          <span>All notices</span>
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
        </a>
      </div>

      <?php if ($noticeTotal > 1): ?>
        <div class="notice-progress-track" aria-hidden="true">
          <div class="notice-progress-fill" id="noticeProgressFill"></div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endif;
