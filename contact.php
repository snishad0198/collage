<?php
/**
 * Contact Us & Campus Location
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$collegeName = get_setting('college_name', 'Nishad Inter College');
$collegeAddress = get_setting('college_address', 'Vidya Nagar, Education City, Civil Lines, District Basti - 272001 (U.P.), India');
$collegePhone = get_setting('college_phone', '+91 94150 18920');
$collegeAltPhone = get_setting('college_alt_phone', '+91 5542 245000');
$collegeEmail = get_setting('college_email', 'info@nishadcollegebasti.edu.in');
$whatsappDigits = preg_replace('/[^0-9]/', '', get_setting('whatsapp_number', '919415018920'));

$pageTitle = 'Contact & Campus Location | Nishad Inter College Basti';
$pageDesc = 'Contact Nishad Inter College, Vidya Nagar, Civil Lines, Basti (272001). Admission helpline, office timings, campus map, and inquiry desk.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current">Contact Us</span>
    </nav>
    <h1 class="subpage-hero-title">Contact &amp; Campus Helpdesk</h1>
    <p class="subpage-hero-desc">
      Reach our administration office for admission guidance, fee schedules, transfer certificate inquiries, or campus visits.
    </p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container">

    <div class="grid-2col-responsive" style="margin-bottom: 40px;">

      <!-- Left: Campus Office Details -->
      <div>
        <div class="apple-card" style="padding: 28px; margin-bottom: 20px;">
          <h2 style="font-size: 1.3rem; margin-bottom: 18px; display: flex; align-items: center; gap: 8px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" style="color: var(--accent);" aria-hidden="true"><path d="M3 21h18"/><path d="M9 8h1"/><path d="M9 12h1"/><path d="M9 16h1"/><path d="M14 8h1"/><path d="M14 12h1"/><path d="M14 16h1"/><path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/></svg>
            Campus Office Details
          </h2>

          <div style="display: flex; gap: 14px; margin-bottom: 18px; align-items: flex-start;">
            <div class="spotlight-feature-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
            </div>
            <div>
              <strong style="color: var(--text-main); display: block; font-size: 0.94rem;">Campus Address</strong>
              <span style="font-size: 0.88rem; color: var(--text-secondary);"><?= e($collegeAddress) ?></span>
            </div>
          </div>

          <div style="display: flex; gap: 14px; margin-bottom: 18px; align-items: flex-start;">
            <div class="spotlight-feature-icon" style="background: var(--ochre-soft); color: var(--ochre);" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            </div>
            <div>
              <strong style="color: var(--text-main); display: block; font-size: 0.94rem;">Admission Helplines</strong>
              <span style="font-size: 0.88rem; color: var(--text-secondary);" class="tabular-nums"><?= e($collegePhone) ?><?php if ($collegeAltPhone !== ''): ?>, <?= e($collegeAltPhone) ?><?php endif; ?></span>
            </div>
          </div>

          <div style="display: flex; gap: 14px; margin-bottom: 18px; align-items: flex-start;">
            <div class="spotlight-feature-icon" style="background: var(--positive-soft); color: var(--positive);" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            </div>
            <div>
              <strong style="color: var(--text-main); display: block; font-size: 0.94rem;">Official Email</strong>
              <span style="font-size: 0.88rem; color: var(--text-secondary);"><?= e($collegeEmail) ?></span>
            </div>
          </div>

          <div style="display: flex; gap: 14px; align-items: flex-start;">
            <div class="spotlight-feature-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
            <div>
              <strong style="color: var(--text-main); display: block; font-size: 0.94rem;">Office Hours</strong>
              <span style="font-size: 0.88rem; color: var(--text-secondary);">Mon – Sat, 8:00 AM – 3:00 PM IST</span>
            </div>
          </div>
        </div>

        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
          <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $collegePhone)) ?>" class="btn btn-primary" style="flex: 1 1 180px; justify-content: center;">
            Call Helpline
          </a>
          <a href="https://wa.me/<?= e($whatsappDigits) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary" style="flex: 1 1 180px; justify-content: center;">
            WhatsApp Desk
          </a>
        </div>
      </div>

      <!-- Right: Inquiry Form -->
      <div class="apple-card" style="padding: 28px;">
        <h2 style="font-size: 1.3rem; margin-bottom: 6px; display: flex; align-items: center; gap: 8px;">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" style="color: var(--accent);" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
          Send an Inquiry
        </h2>
        <p style="font-size: 0.88rem; margin-bottom: 20px;">
          Our administrative desk at Vidya Nagar, Civil Lines, Basti responds within one working day.
        </p>

        <div id="contactErrorNotice" class="form-error-banner" role="alert" style="display: none;"></div>

        <form id="contactInquiryForm" action="<?= e(site_url('api/submit-contact.php')) ?>" method="POST">
          <?= csrf_field() ?>
          <input type="text" name="website_hp" style="display: none;" tabindex="-1" autocomplete="off" aria-hidden="true">

          <div class="form-group-clean">
            <label for="contactName">Your Full Name *</label>
            <input type="text" id="contactName" name="name" class="input-styled" placeholder="Full Name" maxlength="120" required>
          </div>

          <div class="form-row-2col" style="margin-bottom: 16px;">
            <div class="form-group-clean" style="margin-bottom: 0;">
              <label for="contactPhone">Mobile Phone *</label>
              <input type="tel" id="contactPhone" name="phone" class="input-styled" placeholder="10-digit mobile" pattern="[6-9][0-9]{9}" maxlength="10" required>
            </div>
            <div class="form-group-clean" style="margin-bottom: 0;">
              <label for="contactEmail">Email (Optional)</label>
              <input type="email" id="contactEmail" name="email" class="input-styled" placeholder="name@example.com" maxlength="100">
            </div>
          </div>

          <div class="form-group-clean">
            <label for="contactSubject">Subject / Topic *</label>
            <input type="text" id="contactSubject" name="subject" class="input-styled" placeholder="e.g. Class 11 Science Admission" maxlength="180" required>
          </div>

          <div class="form-group-clean" style="margin-bottom: 20px;">
            <label for="contactMessage">Message *</label>
            <textarea id="contactMessage" name="message" class="input-styled" rows="4" placeholder="Write your question or inquiry details" maxlength="2000" required></textarea>
          </div>

          <button type="submit" id="btnContactSubmit" class="btn btn-primary" style="width: 100%; min-height: 46px;">
            Send Inquiry Message
          </button>
        </form>

        <div id="contactSuccessState" style="display: none; margin-top: 20px;"></div>
      </div>

    </div>

    <!-- Campus Map -->
    <div class="apple-card" style="padding: 24px;">
      <h2 style="font-size: 1.25rem; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" style="color: var(--accent);" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
        Campus Location Map (District Basti, Uttar Pradesh)
      </h2>
      <div style="border-radius: 10px; overflow: hidden; height: 340px; border: 1px solid var(--border-hairline); background: var(--bg-raised);">
        <iframe
          title="Nishad Inter College Campus Location Map, Basti"
          src="https://maps.google.com/maps?q=Basti+Uttar+Pradesh&t=&z=12&ie=UTF8&iwloc=&output=embed"
          width="100%"
          height="100%"
          style="border: 0; display: block;"
          allowfullscreen=""
          loading="lazy"
          referrerpolicy="no-referrer-when-downgrade">
        </iframe>
      </div>
    </div>

  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('contactInquiryForm');
  const successState = document.getElementById('contactSuccessState');
  const errBox = document.getElementById('contactErrorNotice');
  const submitBtn = document.getElementById('btnContactSubmit');

  function showErr(msg) {
    if (!errBox) return;
    errBox.textContent = msg;
    errBox.style.display = 'flex';
  }

  function clearErr() {
    if (!errBox) return;
    errBox.textContent = '';
    errBox.style.display = 'none';
  }

  function buildSuccessCard(msgText) {
    const box = document.createElement('div');
    box.style.cssText = 'background: var(--positive-soft); border: 1px solid rgba(21, 128, 61, 0.25); padding: 24px; border-radius: 12px; text-align: center;';

    const h3 = document.createElement('h3');
    h3.style.cssText = 'color: var(--positive); font-size: 1.2rem; margin-bottom: 6px;';
    h3.textContent = 'Inquiry Submitted';

    const p = document.createElement('p');
    p.style.cssText = 'font-size: 0.92rem; color: var(--text-main); margin: 0 auto;';
    p.textContent = msgText || 'Thank you. Our office team will respond shortly.';

    box.appendChild(h3);
    box.appendChild(p);
    return box;
  }

  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      clearErr();

      const phone = document.getElementById('contactPhone').value.trim();
      if (!/^[6-9]\d{9}$/.test(phone)) {
        showErr('Enter a valid 10-digit Indian mobile number.');
        document.getElementById('contactPhone').focus();
        return;
      }

      submitBtn.textContent = 'Sending Message...';
      submitBtn.disabled = true;

      fetch(form.action, { method: 'POST', body: new FormData(form) })
        .then(res => res.json())
        .then(data => {
          submitBtn.textContent = 'Send Inquiry Message';
          submitBtn.disabled = false;

          if (data.success) {
            form.style.display = 'none';
            successState.replaceChildren(buildSuccessCard(data.message));
            successState.style.display = 'block';
          } else {
            showErr(data.error || 'Failed to send message. Check the required fields.');
          }
        })
        .catch(() => {
          submitBtn.textContent = 'Send Inquiry Message';
          submitBtn.disabled = false;
          showErr('Unable to reach the server. Verify your connection or call the helpline.');
        });
    });
  }
});
</script>

<?php
include __DIR__ . '/includes/footer.php';
