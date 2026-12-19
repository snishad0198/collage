<?php
/**
 * Shared Admin Header with Neutral Graphite Sidebar & School CRM + Analytics Navigation
 */

require_once __DIR__ . '/auth.php';
require_admin();

$pdo = Database::getConnection();
if (function_exists('ensure_crm_schema')) {
    ensure_crm_schema($pdo);
}

$currentPage = basename($_SERVER['PHP_SELF']);
$collegeName = get_setting('college_name', 'Nishad Inter College');
$logoUrl = get_setting('logo_url', 'assets/images/logo.png');
$flash = get_flash();

$pendingCount = 0;
$liveViewersCount = 0;
$threatsTodayCount = 0;
$unreadInqCount = 0;
try {
    $pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'Pending'")->fetchColumn();
    $unreadInqCount = (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'unread'")->fetchColumn();
    $liveViewersCount = (int)$pdo->query("SELECT COUNT(DISTINCT session_id) FROM analytics_visits WHERE last_seen >= (NOW() - INTERVAL 3 MINUTE)")->fetchColumn();
    $threatsTodayCount = (int)$pdo->query("SELECT COUNT(*) FROM security_threats WHERE created_at >= CURDATE()")->fetchColumn();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#1A365D">
  <link rel="icon" href="<?= e(site_url('favicon.ico')) ?>" sizes="any">
  <link rel="icon" type="image/svg+xml" href="<?= e(site_url('assets/images/favicon.svg')) ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= e(site_url('assets/images/favicon-32x32.png')) ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= e(site_url('assets/images/apple-touch-icon.png')) ?>">
  <title><?= e($adminPageTitle ?? 'Admin Console') ?> | <?= e($collegeName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(admin_url('css/admin.css')) ?>?v=<?= filemtime(__DIR__ . '/../css/admin.css') ?>">
</head>
<body class="admin-body">

  <aside class="admin-sidebar" aria-label="Admin Navigation">
    <div class="admin-sidebar-header">
      <?= render_brand_mark($logoUrl, $collegeName, 36, 'admin-sidebar-logo') ?>
      <div class="admin-sidebar-title">
        <h2><?= e($collegeName) ?></h2>
        <span>School CRM &amp; Console</span>
      </div>
    </div>

    <nav class="admin-nav-menu">
      <div class="admin-nav-section-title">Overview &amp; Intelligence</div>
      <a href="<?= e(admin_url('index.php')) ?>" class="admin-nav-item<?= ($currentPage === 'index.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
        Dashboard
      </a>
      <a href="<?= e(admin_url('analytics.php')) ?>" class="admin-nav-item<?= ($currentPage === 'analytics.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
        <span>Live Analytics</span>
        <?php if ($liveViewersCount > 0): ?>
          <span class="admin-nav-badge" style="background: #15803D; color: #FFF;"><?= $liveViewersCount ?> Live</span>
        <?php endif; ?>
      </a>
      <a href="<?= e(admin_url('security.php')) ?>" class="admin-nav-item<?= ($currentPage === 'security.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        <span>SQLi &amp; Firewall</span>
        <?php if ($threatsTodayCount > 0): ?>
          <span class="admin-nav-badge" style="background: #B91C1C; color: #FFF;"><?= $threatsTodayCount ?></span>
        <?php endif; ?>
      </a>

      <div class="admin-nav-section-title">School CRM &amp; ERP</div>
      <a href="<?= e(admin_url('crm.php')) ?>" class="admin-nav-item<?= ($currentPage === 'crm.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect width="6" height="14" x="3" y="5" rx="1"/><rect width="6" height="10" x="10" y="5" rx="1"/><rect width="6" height="16" x="17" y="5" rx="1"/></svg>
        Lead Pipeline CRM
      </a>
      <a href="<?= e(admin_url('admissions.php')) ?>" class="admin-nav-item<?= ($currentPage === 'admissions.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <span>Admissions Desk</span>
        <?php if ($pendingCount > 0): ?>
          <span class="admin-nav-badge"><?= $pendingCount ?></span>
        <?php endif; ?>
      </a>
      <a href="<?= e(admin_url('students.php')) ?>" class="admin-nav-item<?= ($currentPage === 'students.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
        Student Directory
      </a>
      <a href="<?= e(admin_url('fees.php')) ?>" class="admin-nav-item<?= ($currentPage === 'fees.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
        Fee Ledger &amp; Receipts
      </a>
      <a href="<?= e(admin_url('attendance.php')) ?>" class="admin-nav-item<?= ($currentPage === 'attendance.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/></svg>
        Daily Attendance
      </a>
      <a href="<?= e(admin_url('inquiries.php')) ?>" class="admin-nav-item<?= ($currentPage === 'inquiries.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span>Contact Inquiries</span>
        <?php if ($unreadInqCount > 0): ?>
          <span class="admin-nav-badge"><?= $unreadInqCount ?></span>
        <?php endif; ?>
      </a>
      <a href="<?= e(admin_url('communications.php')) ?>" class="admin-nav-item<?= ($currentPage === 'communications.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
        Comm. &amp; Templates
      </a>

      <div class="admin-nav-section-title">Website Content</div>
      <a href="<?= e(admin_url('notices.php')) ?>" class="admin-nav-item<?= ($currentPage === 'notices.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>
        Notices &amp; Ticker
      </a>
      <a href="<?= e(admin_url('blogs.php')) ?>" class="admin-nav-item<?= ($currentPage === 'blogs.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-0.5-.05"/><path d="M6 6h10"/><path d="M6 10h10"/></svg>
        Blogs &amp; News
      </a>
      <a href="<?= e(admin_url('hero.php')) ?>" class="admin-nav-item<?= ($currentPage === 'hero.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="m3 9 9 7 9-7"/></svg>
        Hero Section
      </a>
      <a href="<?= e(admin_url('wings.php')) ?>" class="admin-nav-item<?= ($currentPage === 'wings.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/></svg>
        Academic Wings
      </a>
      <a href="<?= e(admin_url('streams.php')) ?>" class="admin-nav-item<?= ($currentPage === 'streams.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M12 2v20"/><path d="m17 5-5-3-5 3"/><path d="m17 19-5 3-5-3"/></svg>
        Intermediate Streams
      </a>
      <a href="<?= e(admin_url('iti.php')) ?>" class="admin-nav-item<?= ($currentPage === 'iti.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
        ITI Trades
      </a>
      <a href="<?= e(admin_url('infrastructure.php')) ?>" class="admin-nav-item<?= ($currentPage === 'infrastructure.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
        Infrastructure Tabs
      </a>
      <a href="<?= e(admin_url('toppers.php')) ?>" class="admin-nav-item<?= ($currentPage === 'toppers.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        Star Toppers
      </a>
      <a href="<?= e(admin_url('pages.php')) ?>" class="admin-nav-item<?= ($currentPage === 'pages.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        Policy &amp; Pages
      </a>
      <a href="<?= e(admin_url('faculty.php')) ?>" class="admin-nav-item<?= ($currentPage === 'faculty.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M5.5 21a8.38 8.38 0 0 1 13 0"/></svg>
        Faculty Directory
      </a>
      <a href="<?= e(admin_url('gallery.php')) ?>" class="admin-nav-item<?= ($currentPage === 'gallery.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
        Photo Gallery
      </a>
      <a href="<?= e(admin_url('downloads.php')) ?>" class="admin-nav-item<?= ($currentPage === 'downloads.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Download Center
      </a>

      <div class="admin-nav-section-title">Configuration &amp; Audit</div>
      <a href="<?= e(admin_url('settings.php')) ?>" class="admin-nav-item<?= ($currentPage === 'settings.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        Site Settings &amp; GA
      </a>
      <a href="<?= e(admin_url('navigation.php')) ?>" class="admin-nav-item<?= ($currentPage === 'navigation.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
        Navigation Links
      </a>
      <a href="<?= e(admin_url('change-password.php')) ?>" class="admin-nav-item<?= ($currentPage === 'change-password.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        Change Password
      </a>
      <a href="<?= e(admin_url('audit-log.php')) ?>" class="admin-nav-item<?= ($currentPage === 'audit-log.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M12 18h.01"/><path d="M12 12v3"/></svg>
        Audit Log
      </a>
      <a href="<?= e(admin_url('backup.php')) ?>" class="admin-nav-item<?= ($currentPage === 'backup.php') ? ' active' : '' ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Backup Database
      </a>

      <form method="POST" action="<?= e(admin_url('logout.php')) ?>" class="inline-form" style="width:100%;">
        <?= csrf_field() ?>
        <button type="submit" class="admin-nav-item admin-nav-logout">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          Sign Out
        </button>
      </form>
    </nav>
  </aside>
  <div id="adminSidebarOverlay" class="admin-sidebar-overlay"></div>

  <div class="admin-main-wrap">
    <header class="admin-topbar">
      <div class="admin-topbar-left">
        <button id="adminSidebarToggle" class="admin-mobile-toggle" aria-label="Toggle navigation" aria-expanded="false">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
        </button>
        <span class="admin-topbar-title">
          <?= e($adminPageTitle ?? 'Admin Console') ?>
        </span>
      </div>

      <div class="admin-topbar-right">
        <a href="<?= e(site_url('index.php')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
          Public Site
        </a>

        <div class="admin-badge-user">
          <span class="admin-user-dot" aria-hidden="true"></span>
          <span><?= e($_SESSION['admin_username'] ?? 'admin') ?></span>
        </div>

        <form method="POST" action="<?= e(admin_url('logout.php')) ?>" class="inline-form">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-secondary btn-sm" title="Sign out" aria-label="Sign out">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          </button>
        </form>
      </div>
    </header>

    <main class="admin-content">
      <?php if ($flash): ?>
        <div class="admin-alert <?= ($flash['type'] === 'success') ? 'success' : 'error' ?>" role="status">
          <?php if ($flash['type'] === 'success'): ?>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
          <?php else: ?>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          <?php endif; ?>
          <span><?= e($flash['message']) ?></span>
        </div>
      <?php endif; ?>
