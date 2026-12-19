<?php
/**
 * Custom Institutional Error Page (400 / 403 / 404 / 500)
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

define('IS_ERROR_PAGE', true);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$rawCode = (int)($errorCode ?? $_GET['code'] ?? $_SERVER['REDIRECT_STATUS'] ?? 404);
$allowedCodes = [400, 403, 404, 500];
$statusCode = in_array($rawCode, $allowedCodes, true) ? $rawCode : 404;

http_response_code($statusCode);

$messages = [
    400 => [
        'title' => 'Bad Request',
        'heading' => 'This request could not be understood',
        'desc' => 'The link or form parameters sent to this portal were incomplete or malformed.'
    ],
    403 => [
        'title' => 'Access Restricted',
        'heading' => 'You do not have permission to view this resource',
        'desc' => 'System configuration directories, logs, and protected records cannot be accessed directly.'
    ],
    404 => [
        'title' => 'Page Not Found',
        'heading' => 'We could not find that page',
        'desc' => 'The requested web address may have changed, or the link you followed is out of date.'
    ],
    500 => [
        'title' => 'Temporary Service Issue',
        'heading' => 'Something went wrong on our server',
        'desc' => 'The portal encountered an unexpected condition. Please return to the homepage or try again shortly.'
    ],
];

$errInfo = $messages[$statusCode];
$pageTitle = $statusCode . ' · ' . $errInfo['title'] . ' | Nishad Inter College';
$pageDesc = $errInfo['desc'];

$dbReady = false;
if (is_app_installed()) {
    try {
        require_once __DIR__ . '/config/database.php';
        Database::getConnection();
        $dbReady = true;
    } catch (Throwable $e) {
        $dbReady = false;
    }
}

if ($dbReady) {
    include __DIR__ . '/includes/header.php';
} else {
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#1A365D">
  <link rel="icon" href="<?= e(site_url('favicon.ico')) ?>" sizes="any">
  <link rel="icon" type="image/svg+xml" href="<?= e(site_url('assets/images/favicon.svg')) ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= e(site_url('assets/images/apple-touch-icon.png')) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(site_url('css/style.css')) ?>">
</head>
<body>
  <header class="header-wrapper">
    <nav class="floating-nav" aria-label="Main Navigation">
      <a href="<?= e(site_url('')) ?>" class="nav-brand">
        <?= render_brand_mark('', 'Nishad Inter College', 36, 'brand-crest-mark') ?>
        <div class="brand-titles">
          <span class="brand-title-text">Nishad Inter College</span>
          <span class="brand-sub-text">Vidya Nagar, Basti</span>
        </div>
      </a>
    </nav>
  </header>
<?php
}
?>

<main class="subpage-wrap" style="padding: 64px 0 80px 0;">
  <div class="container" style="max-width: 720px;">
    <article class="apple-card" style="padding: clamp(28px, 5vw, 48px); text-align: center;">
      <div style="display: inline-flex; align-items: center; justify-content: center; min-width: 68px; height: 34px; padding: 0 14px; border-radius: var(--radius-xs); background: var(--accent-soft); color: var(--accent); font-family: var(--font-mono); font-size: 0.88rem; font-weight: 600; margin-bottom: 18px;" class="tabular-nums">
        HTTP <?= (int)$statusCode ?>
      </div>

      <h1 style="font-size: clamp(1.85rem, 3.8vw, 2.5rem); margin-bottom: 12px; color: var(--text-main);">
        <?= e($errInfo['heading']) ?>
      </h1>

      <p style="font-size: 1rem; color: var(--text-secondary); margin: 0 auto 28px auto; max-width: 520px; line-height: 1.65;">
        <?= e($errInfo['desc']) ?>
      </p>

      <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-bottom: 28px;">
        <a href="<?= e(site_url('')) ?>" class="btn btn-primary btn-lg">
          Return to Homepage
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
        </a>
        <a href="<?= e(site_url('admissions.php')) ?>" class="btn btn-secondary btn-lg">Admissions 2026-27</a>
        <a href="<?= e(site_url('notices.php')) ?>" class="btn btn-glass btn-lg">Notice Board</a>
      </div>

      <div style="padding-top: 20px; border-top: 1px solid var(--border-hairline); display: flex; justify-content: center; gap: 20px; flex-wrap: wrap; font-size: 0.88rem;">
        <a href="<?= e(site_url('courses.php')) ?>">Academic Programs</a>
        <a href="<?= e(site_url('fees.php')) ?>">Fee Structure</a>
        <a href="<?= e(site_url('verify-student.php')) ?>">Verify Student ID</a>
        <a href="<?= e(site_url('contact.php')) ?>">Contact Helpdesk</a>
      </div>
    </article>
  </div>
</main>

<?php
if ($dbReady) {
    include __DIR__ . '/includes/footer.php';
} else {
    echo '</body></html>';
}
