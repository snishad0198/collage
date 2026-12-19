<?php
/**
 * Shared Header Template - Nishad Inter College
 */

require_once __DIR__ . '/functions.php';

$siteName = get_setting('site_name', 'Nishad Inter College');
$collegeName = get_setting('college_name', 'Nishad Inter College');
$logoUrl = get_setting('logo_url', 'assets/images/logo.png');
$collegePhone = get_setting('college_phone', '+91 94150 18920');
$collegeEmail = get_setting('college_email', 'info@nishadcollegebasti.edu.in');
$collegeAddress = get_setting('college_address', 'Vidya Nagar, Civil Lines, District Basti - 272001 (U.P.), India');
$gaId = trim(get_setting('google_analytics_id', ''));
$customHead = get_setting('custom_head_code', '');

// Page-specific overrides or defaults
$metaTitle = $pageTitle ?? get_setting('meta_title', 'Nishad Inter College | Nursery to 12th (UP Board) | Basti (U.P.)');
$metaDesc = $pageDesc ?? get_setting('meta_description', 'Nishad Inter College - U.P. Board affiliated college offering Nursery to Class 12 (Science, Commerce, Arts) in Vidya Nagar, Civil Lines, Basti.');
$metaKeywords = $pageKeywords ?? get_setting('meta_keywords', 'Nishad Inter College Basti, UP Board Inter College Basti, Nursery to 12th UP Board, Science Commerce Arts College Basti');

// Build clean canonical URL without duplicating base subdirectory
$currentScriptBase = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$canonicalUrl = $pageCanonical ?? site_url($currentScriptBase);
$ogImage = $pageOgImage ?? site_url('assets/images/hero-campus.jpg');

// Fetch dynamic header links
try {
    $pdo = Database::getConnection();
    $stmt = $pdo->query("SELECT title, url, target FROM nav_links WHERE is_active = 1 AND location IN ('header', 'both') ORDER BY sort_order ASC");
    $navLinks = $stmt->fetchAll();
} catch (Exception $e) {
    $navLinks = [];
}

$orgSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'EducationalOrganization',
    'name' => $siteName,
    'alternateName' => $collegeName,
    'url' => SITE_BASE_URL,
    'logo' => media_url($logoUrl),
    'description' => $metaDesc,
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => 'Vidya Nagar, Civil Lines',
        'addressLocality' => 'Basti',
        'addressRegion' => 'Uttar Pradesh',
        'postalCode' => '272001',
        'addressCountry' => 'IN',
    ],
    'contactPoint' => [
        '@type' => 'ContactPoint',
        'telephone' => $collegePhone,
        'contactType' => 'Admissions Office',
        'areaServed' => 'IN',
        'availableLanguage' => ['Hindi', 'English'],
    ],
    'hasCredential' => 'Affiliated with U.P. Board Prayagraj (Nursery to 12th)',
];

$resolveNavHref = static function (string $rawUrl): string {
    $clean = safe_href($rawUrl, 'index.php');
    if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://') || str_starts_with($clean, '#')) {
        return $clean;
    }
    return site_url($clean);
};
?>
<!DOCTYPE html>
<html lang="en" prefix="og: https://ogp.me/ns#">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="Nishad College">
  <meta name="theme-color" content="#1A365D">
  <link rel="manifest" href="<?= e(site_url('manifest.webmanifest')) ?>">
  <link rel="icon" href="<?= e(site_url('favicon.ico')) ?>" sizes="any">
  <link rel="icon" type="image/svg+xml" href="<?= e(site_url('assets/images/favicon.svg')) ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= e(site_url('assets/images/favicon-32x32.png')) ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= e(site_url('assets/images/apple-touch-icon.png')) ?>">

  <title><?= e($metaTitle) ?></title>
  <meta name="description" content="<?= e($metaDesc) ?>">
  <meta name="keywords" content="<?= e($metaKeywords) ?>">
  <meta name="author" content="<?= e($siteName) ?>">
  <link rel="canonical" href="<?= e($canonicalUrl) ?>">
  <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">

  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= e($canonicalUrl) ?>">
  <meta property="og:title" content="<?= e($metaTitle) ?>">
  <meta property="og:description" content="<?= e($metaDesc) ?>">
  <meta property="og:image" content="<?= e($ogImage) ?>">
  <meta property="og:site_name" content="<?= e($siteName) ?>">

  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($metaTitle) ?>">
  <meta name="twitter:description" content="<?= e($metaDesc) ?>">
  <meta name="twitter:image" content="<?= e($ogImage) ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Newsreader:opsz,wght@6..72,400;6..72,500;6..72,600&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= e(site_url('css/style.css')) ?>?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">

  <script type="application/ld+json"><?= json_ld_encode($orgSchema) ?></script>

  <?php if ($gaId !== '' && preg_match('/^(G|GT|AW|UA)-[A-Z0-9-]+$/i', $gaId)): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e(urlencode($gaId)) ?>"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', <?= json_encode($gaId, JSON_HEX_TAG | JSON_HEX_AMP) ?>);
    </script>
  <?php endif; ?>

  <?php if (!empty($customHead)) echo $customHead; ?>
</head>
<body>

  <header class="header-wrapper">
    <nav class="floating-nav" aria-label="Main Navigation">
      <a href="<?= e(site_url('index.php#home')) ?>" class="nav-brand" aria-label="<?= e($collegeName) ?> Home">
        <?= render_brand_mark($logoUrl, $collegeName, 36, 'brand-crest-mark') ?>
        <div class="brand-titles">
          <span class="brand-title-text"><?= e($collegeName) ?></span>
          <span class="brand-sub-text">Vidya Nagar, Basti</span>
        </div>
      </a>

      <div class="nav-menu">
        <?php
          $primaryLimit = 5;
          $primaryLinks = array_slice($navLinks, 0, $primaryLimit);
          $secondaryLinks = array_slice($navLinks, $primaryLimit);
        ?>
        <?php foreach ($primaryLinks as $nav):
          $targetAttr = ($nav['target'] === '_blank') ? ' target="_blank" rel="noopener noreferrer"' : '';
          $href = $resolveNavHref($nav['url']);
        ?>
          <a href="<?= e($href) ?>" class="nav-link"<?= $targetAttr ?>><?= e($nav['title']) ?></a>
        <?php endforeach; ?>

        <?php if (!empty($secondaryLinks)): ?>
          <div class="nav-dropdown">
            <button type="button" class="nav-link nav-dropdown-toggle" aria-haspopup="true" aria-expanded="false">
              <span>Explore</span>
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div class="nav-dropdown-menu">
              <?php foreach ($secondaryLinks as $sec):
                $secTarget = ($sec['target'] === '_blank') ? ' target="_blank" rel="noopener noreferrer"' : '';
                $secHref = $resolveNavHref($sec['url']);
              ?>
                <a href="<?= e($secHref) ?>" class="nav-dropdown-item"<?= $secTarget ?>><?= e($sec['title']) ?></a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="nav-actions">
        <button type="button" class="btn btn-primary btn-sm btn-desktop-only" data-open-modal>
          <span>Apply 2026-27</span>
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
        </button>

        <button type="button" class="btn btn-primary btn-sm btn-mobile-apply" data-open-modal aria-label="Apply Now">
          Apply
        </button>

        <button type="button" id="mobileToggleBtn" class="mobile-toggle-btn" aria-label="Open navigation menu" aria-expanded="false" aria-controls="mobileDrawerOverlay">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
        </button>
      </div>
    </nav>
  </header>

  <div id="mobileDrawerOverlay" class="mobile-drawer-overlay">
    <div class="mobile-glass-drawer" role="dialog" aria-modal="true" aria-label="Navigation Menu">
      <div class="mobile-drawer-header">
        <div class="nav-brand">
          <?= render_brand_mark($logoUrl, $collegeName, 32, 'brand-crest-mark') ?>
          <div class="brand-titles">
            <span class="brand-title-text"><?= e($collegeName) ?></span>
          </div>
        </div>
        <button type="button" id="mobileDrawerCloseBtn" class="modal-close-icon" aria-label="Close menu" style="position: static;">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>

      <div class="mobile-drawer-links">
        <?php foreach ($navLinks as $nav):
          $href = $resolveNavHref($nav['url']);
        ?>
          <a href="<?= e($href) ?>" class="mobile-drawer-link">
            <span><?= e($nav['title']) ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
          </a>
        <?php endforeach; ?>
      </div>

      <div style="display: flex; gap: 8px; margin-top: 16px;">
        <button type="button" class="btn btn-primary" style="flex: 1;" data-open-modal>Apply Online</button>
        <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $collegePhone)) ?>" class="btn btn-secondary" aria-label="Call College">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
        </a>
      </div>
    </div>
  </div>
