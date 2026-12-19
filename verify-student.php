<?php
/**
 * Student Verification & Enrollment Portal
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();

$regQuery = trim($_GET['reg_no'] ?? '');
$record = null;
$verifyRateLimited = false;

if ($regQuery !== '') {
    if (!check_rate_limit('verify_student', 20, 900)) {
        $verifyRateLimited = true;
    } else {
        $stmt = $pdo->prepare("SELECT registration_no, student_name, class_applied, status, created_at FROM admissions WHERE registration_no = :q1 OR phone = :q2 ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([':q1' => $regQuery, ':q2' => $regQuery]);
        $record = $stmt->fetch();
    }
}

$collegeName = get_setting('college_name', 'Nishad Inter College');
$logoUrl = get_setting('logo_url', '');

$pageTitle = 'Online Student Verification Portal | Nishad Inter College Basti';
$pageDesc = 'Verify authentic student enrollment records and registration credentials at Nishad Inter College, Vidya Nagar, Civil Lines, Basti.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current">Student Verification</span>
    </nav>
    <h1 class="subpage-hero-title">Student Verification Portal</h1>
    <p class="subpage-hero-desc">
      Verify official enrollment records and pre-registration credentials for Nishad Inter College, Vidya Nagar, Civil Lines, Basti.
    </p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container" style="max-width: 820px;">

    <div class="apple-card" style="padding: 28px; margin-bottom: 32px;">
      <form action="<?= e(site_url('verify-student.php')) ?>" method="GET">
        <label for="regInput" style="font-weight: 600; color: var(--text-main); font-size: 0.95rem; margin-bottom: 8px; display: block;">
          Registration Code or Registered Mobile Number
        </label>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
          <input type="text" id="regInput" name="reg_no" value="<?= e($regQuery) ?>" placeholder="NIC-2026-10482 or 10-digit Mobile" class="input-styled" style="flex: 1 1 160px; min-width: 0;" required>
          <button type="submit" class="btn btn-primary" style="min-height: 44px; flex: 0 0 auto;">
            Verify Records &rarr;
          </button>
        </div>
      </form>

      <?php if ($regQuery !== ''): ?>
        <div style="margin-top: 28px; border-top: 1px solid var(--border-hairline); padding-top: 24px;">
          <?php if ($verifyRateLimited): ?>
            <div class="form-error-banner" role="alert" style="margin-bottom: 0;">
              Too many verification requests. Wait a few minutes before querying again.
            </div>
          <?php elseif ($record): ?>
            <?php $stLower = strtolower((string)$record['status']); ?>
            <div class="apple-wallet-pass">
              <div class="apple-wallet-header">
                <div class="apple-wallet-crest">
                  <?= render_brand_mark($logoUrl, $collegeName, 38) ?>
                  <div>
                    <div style="font-size: 0.78rem; color: var(--text-on-dark-muted); font-weight: 500;"><?= e($collegeName) ?></div>
                    <div style="font-size: 1.1rem; font-weight: 500; color: #FFFFFF; font-family: var(--font-display);">Student Enrollment Credential</div>
                  </div>
                </div>
                <div>
                  <span class="badge-status <?= e($stLower) ?>">
                    <?= e($record['status']) ?>
                  </span>
                </div>
              </div>

              <div class="apple-wallet-body">
                <div class="apple-wallet-grid">
                  <div class="apple-wallet-field">
                    <label>Registration Number</label>
                    <div class="val tabular-nums" style="color: var(--accent); font-family: var(--font-mono);">
                      <?= e($record['registration_no']) ?>
                    </div>
                  </div>
                  <div class="apple-wallet-field">
                    <label>Student Full Name</label>
                    <div class="val"><?= e($record['student_name']) ?></div>
                  </div>
                  <div class="apple-wallet-field">
                    <label>Class &amp; Stream</label>
                    <div class="val"><?= e($record['class_applied']) ?></div>
                  </div>
                  <div class="apple-wallet-field">
                    <label>Registration Date</label>
                    <div class="val tabular-nums"><?= e(format_date($record['created_at'])) ?></div>
                  </div>
                  <div class="apple-wallet-field">
                    <label>Campus Location</label>
                    <div class="val" style="font-size: 0.92rem; color: var(--text-secondary);">Vidya Nagar, Civil Lines, Basti (272001)</div>
                  </div>
                  <div class="apple-wallet-field">
                    <label>Board Affiliation</label>
                    <div class="val" style="font-size: 0.92rem; color: var(--text-secondary);">U.P. Board, Prayagraj</div>
                  </div>
                </div>

                <div class="apple-wallet-barcode-strip">
                  <div style="display: flex; align-items: center; gap: 14px;">
                    <div class="apple-qr-box" aria-hidden="true">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" style="color: var(--text-main);">
                        <rect width="6" height="6" x="3" y="3" rx="1"/>
                        <rect width="6" height="6" x="15" y="3" rx="1"/>
                        <rect width="6" height="6" x="3" y="15" rx="1"/>
                        <path d="M15 15h2v2h-2zM19 15h2v2h-2zM15 19h2v2h-2zM19 19h2v2h-2z"/>
                      </svg>
                    </div>
                    <div>
                      <div style="font-size: 0.85rem; font-weight: 600; color: var(--text-main); margin-bottom: 2px;">Official Registrar Verification</div>
                      <div style="font-size: 0.78rem; color: var(--text-muted);">Matched against institutional admissions records</div>
                    </div>
                  </div>

                  <div>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                      Print Credential
                    </button>
                  </div>
                </div>
              </div>
            </div>
          <?php else: ?>
            <div style="background: var(--bg-surface); border: 1px solid var(--border-hairline); border-radius: var(--radius-md); padding: 32px 24px; text-align: center;">
              <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--negative-soft); color: var(--negative); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px auto;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>
              </div>
              <h2 style="font-size: 1.15rem; margin-bottom: 6px;">No Enrollment Record Found</h2>
              <p style="font-size: 0.9rem; margin: 0 auto 16px auto; max-width: 440px;">
                No registered record matched "<strong><?= e($regQuery) ?></strong>". Verify your registration number or registered mobile number.
              </p>
              <a href="<?= e(site_url('contact.php')) ?>" class="btn btn-secondary btn-sm">Contact Helpdesk</a>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<?php
include __DIR__ . '/includes/footer.php';
