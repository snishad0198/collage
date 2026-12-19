<?php
/**
 * Fee Structure & Scholarship Guidelines - Nishad Inter College
 * Editable via Admin CMS
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();
$page = $pdo->query("SELECT * FROM pages WHERE slug = 'fees' AND is_active = 1 LIMIT 1")->fetch();

if (!$page) {
    $page = [
        'title' => 'Fee Structure & Scholarships',
        'content' => '',
        'meta_title' => 'Fee Structure & Scholarships | Nishad Inter College Basti',
        'meta_description' => 'Tuition fee schedule and scholarship opportunities at Nishad Inter College, Vidya Nagar, Civil Lines, Basti.'
    ];
}

$pageTitle = $page['meta_title'] ?: ($page['title'] . ' | Nishad Inter College Basti');
$pageDesc = $page['meta_description'] ?: 'Tuition fees, payment guidelines, and merit scholarship assistance at Nishad Inter College, Vidya Nagar, Civil Lines, Basti.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current"><?= e($page['title']) ?></span>
    </nav>
    <h1 class="subpage-hero-title">Fee Structure &amp; Scholarships (2026-27)</h1>
    <p class="subpage-hero-desc">
      Standard tuition and practical laboratory schedule aligned with U.P. Board institutional norms at Vidya Nagar, Civil Lines, Basti.
    </p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container" style="max-width: 980px;">

    <div class="apple-card" style="padding: 28px; margin-bottom: 28px;">
      <h2 style="font-size: 1.3rem; margin-bottom: 16px;">Annual &amp; Monthly Tuition Schedule</h2>

      <div class="table-wrap">
        <table class="table-styled">
          <thead>
            <tr>
              <th>Class / Wing</th>
              <th>Admission Fee</th>
              <th>Monthly Tuition</th>
              <th>Lab / Activity Fee</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><strong style="color: var(--text-main);">Pre-Primary (Nursery, LKG, UKG)</strong></td>
              <td class="tabular-nums">₹350 – ₹500 (One-time)</td>
              <td class="tabular-nums" style="font-weight: 600; color: var(--accent);">₹350 / mo</td>
              <td>Included</td>
              <td><button type="button" class="btn btn-primary btn-sm" data-open-modal data-stream="Pre-Primary">Apply</button></td>
            </tr>
            <tr>
              <td><strong style="color: var(--text-main);">Primary Wing (Classes 1 to 5)</strong></td>
              <td class="tabular-nums">₹500 (One-time)</td>
              <td class="tabular-nums" style="font-weight: 600; color: var(--accent);">₹450 / mo</td>
              <td class="tabular-nums">₹50 / mo</td>
              <td><button type="button" class="btn btn-primary btn-sm" data-open-modal data-stream="Primary">Apply</button></td>
            </tr>
            <tr>
              <td><strong style="color: var(--text-main);">Middle Wing (Classes 6 to 8)</strong></td>
              <td class="tabular-nums">₹600 (One-time)</td>
              <td class="tabular-nums" style="font-weight: 600; color: var(--accent);">₹550 / mo</td>
              <td class="tabular-nums">₹80 / mo</td>
              <td><button type="button" class="btn btn-primary btn-sm" data-open-modal data-stream="Middle">Apply</button></td>
            </tr>
            <tr>
              <td><strong style="color: var(--text-main);">High School (Classes 9 &amp; 10 - U.P. Board)</strong></td>
              <td class="tabular-nums">₹700 (One-time)</td>
              <td class="tabular-nums" style="font-weight: 600; color: var(--accent);">₹600 / mo</td>
              <td class="tabular-nums">₹100 / mo</td>
              <td><button type="button" class="btn btn-primary btn-sm" data-open-modal data-stream="High School">Apply</button></td>
            </tr>
            <tr>
              <td><strong style="color: var(--text-main);">Classes 11 &amp; 12 Science (PCM / PCB)</strong></td>
              <td class="tabular-nums">₹800 (One-time)</td>
              <td class="tabular-nums" style="font-weight: 600; color: var(--accent);">₹650 / mo</td>
              <td class="tabular-nums">₹150 / mo (Labs)</td>
              <td><button type="button" class="btn btn-primary btn-sm" data-open-modal data-stream="Science">Apply</button></td>
            </tr>
            <tr>
              <td><strong style="color: var(--text-main);">Classes 11 &amp; 12 Commerce &amp; Arts</strong></td>
              <td class="tabular-nums">₹800 (One-time)</td>
              <td class="tabular-nums" style="font-weight: 600; color: var(--accent);">₹600 / mo</td>
              <td class="tabular-nums">₹80 / mo</td>
              <td><button type="button" class="btn btn-primary btn-sm" data-open-modal data-stream="Commerce">Apply</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="grid-2col-responsive" style="margin-bottom: 32px;">
      <div class="apple-card" style="padding: 26px;">
        <div class="spotlight-feature-icon" style="margin-bottom: 14px; color: var(--ochre); background: var(--ochre-soft);">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        </div>
        <h3 style="font-size: 1.2rem; margin-bottom: 8px;">Academic Merit Scholarships</h3>
        <p style="font-size: 0.9rem; margin-bottom: 14px;">
          Students securing 85% and above in U.P. Board Class 10 examinations receive up to <strong style="color: var(--text-main);">50% concession</strong> on Class 11 &amp; 12 tuition fees.
        </p>
        <span class="badge-chip badge-green">Direct Merit Application</span>
      </div>

      <div class="apple-card" style="padding: 26px;">
        <div class="spotlight-feature-icon" style="margin-bottom: 14px;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
        </div>
        <h3 style="font-size: 1.2rem; margin-bottom: 8px;">Government Welfare Scholarships</h3>
        <p style="font-size: 0.9rem; margin-bottom: 14px;">
          Eligible SC, ST, OBC, and EWS applicants receive administrative guidance for documentation and verification on the U.P. State Scholarship Portal.
        </p>
        <span class="badge-chip badge-blue">U.P. Govt. Scheme</span>
      </div>
    </div>

    <?php if (!empty(trim(strip_tags((string)$page['content'])))): ?>
      <div class="apple-card prose-content" style="padding: 28px;">
        <?= sanitize_rich_html((string)$page['content']) ?>
      </div>
    <?php endif; ?>

  </div>
</div>

<?php
include __DIR__ . '/includes/footer.php';
