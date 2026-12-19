<?php
/**
 * Shared Footer Template - Nishad Inter College
 */

require_once __DIR__ . '/functions.php';

$collegeName = get_setting('college_name', 'Nishad Inter College');
$collegeAddress = get_setting('college_address', 'Vidya Nagar, Civil Lines, District Basti - 272001 (U.P.), India');
$collegePhone = get_setting('college_phone', '+91 94150 18920');
$collegeAltPhone = get_setting('college_alt_phone', '+91 5542 289450');
$collegeEmail = get_setting('college_email', 'info@nishadcollegebasti.edu.in');
$copyrightText = get_setting('copyright_text', '© 2026 Nishad Inter College, Vidya Nagar, Civil Lines, Basti. All rights reserved.');
$affiliationText = get_setting('affiliation_text', 'Affiliated to U.P. Board, Prayagraj · Nursery to Class 12 & ITI');
$whatsappEnabled = get_setting('whatsapp_enabled', '1');
$whatsappNumber = preg_replace('/\D/', '', get_setting('whatsapp_number', '919415018920'));
$facebookUrl = safe_href(get_setting('facebook_url', ''), '');
$youtubeUrl = safe_href(get_setting('youtube_url', ''), '');
$instagramUrl = safe_href(get_setting('instagram_url', ''), '');
$twitterUrl = safe_href(get_setting('twitter_url', ''), '');
$logoUrl = get_setting('logo_url', 'assets/images/logo.png');
$customFooter = get_setting('custom_footer_code', '');
?>

  <section class="footer-cta-band">
    <div class="container">
      <div class="footer-cta-inner">
        <div class="footer-cta-text">
          <h3>Admissions Open for Session 2026-27</h3>
          <p>Nursery to Class 12 · Science (PCM/PCB), Commerce & Arts · U.P. Board Affiliated</p>
        </div>
        <div class="footer-cta-actions">
          <button type="button" class="btn btn-primary btn-lg" data-open-modal>
            <span>Apply Online</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
          </button>
          <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $collegePhone)) ?>" class="btn btn-secondary btn-lg">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            <span>Call Helpline</span>
          </a>
        </div>
      </div>
    </div>
  </section>

  <footer class="apple-footer" id="contact">
    <div class="container">
      <div class="footer-main">
        <div class="footer-brand-col">
          <div class="footer-logo-row">
            <?= render_brand_mark($logoUrl, $collegeName, 40, 'brand-crest-mark') ?>
            <div>
              <h4 class="footer-brand-name"><?= e($collegeName) ?></h4>
              <span class="footer-brand-sub">Vidya Nagar, Basti · 272001</span>
            </div>
          </div>
          <p class="footer-brand-tagline"><?= e($affiliationText) ?></p>
          <p class="footer-brand-desc">Educational institution providing schooling from Nursery to Class 12 with dedicated science laboratories, computer center, and board exam guidance in District Basti.</p>

          <div class="footer-social-row">
            <?php if ($facebookUrl !== '' && $facebookUrl !== '#'): ?>
              <a href="<?= e($facebookUrl) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-icon" aria-label="Facebook">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
              </a>
            <?php endif; ?>
            <?php if ($youtubeUrl !== '' && $youtubeUrl !== '#'): ?>
              <a href="<?= e($youtubeUrl) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-icon" aria-label="YouTube">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/></svg>
              </a>
            <?php endif; ?>
            <?php if ($instagramUrl !== '' && $instagramUrl !== '#'): ?>
              <a href="<?= e($instagramUrl) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-icon" aria-label="Instagram">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>
              </a>
            <?php endif; ?>
            <?php if ($whatsappEnabled === '1' && $whatsappNumber !== ''): ?>
              <a href="https://wa.me/<?= e($whatsappNumber) ?>?text=Hello%20Nishad%20Inter%20College,%20I%20want%20to%20inquire%20about%20admissions." target="_blank" rel="noopener noreferrer" class="footer-social-icon" aria-label="WhatsApp">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
              </a>
            <?php endif; ?>
          </div>
        </div>

        <div class="footer-links-col">
          <h5 class="footer-col-title">Academics & Admissions</h5>
          <ul class="footer-link-list">
            <li>
              <a href="<?= e(site_url('admissions.php')) ?>">
                <span>Admissions 2026-27</span>
                <span class="footer-inline-badge">Open</span>
              </a>
            </li>
            <li><a href="<?= e(site_url('courses.php')) ?>">Nursery to Class 12</a></li>
            <li><a href="<?= e(site_url('courses.php#streams')) ?>">Intermediate Streams</a></li>
            <li><a href="<?= e(site_url('fees.php')) ?>">Fee Structure & Concessions</a></li>
            <li><a href="<?= e(site_url('index.php#toppers')) ?>">Merit Toppers</a></li>
          </ul>
        </div>

        <div class="footer-links-col">
          <h5 class="footer-col-title">Campus & Portals</h5>
          <ul class="footer-link-list">
            <li><a href="<?= e(site_url('infrastructure.php')) ?>">Facilities & Labs</a></li>
            <li><a href="<?= e(site_url('verify-student.php')) ?>">Verify Student ID</a></li>
            <li><a href="<?= e(site_url('faculty.php')) ?>">Faculty Directory</a></li>
            <li><a href="<?= e(site_url('notices.php')) ?>">Notices & Circulars</a></li>
            <li><a href="<?= e(site_url('gallery.php')) ?>">Photo Gallery</a></li>
            <li><a href="<?= e(site_url('downloads.php')) ?>">Downloads & Syllabus</a></li>
          </ul>
        </div>

        <div class="footer-links-col">
          <h5 class="footer-col-title">Reach Us</h5>
          <div class="footer-contact-stack">
            <div class="footer-contact-item">
              <div class="footer-contact-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
              </div>
              <div class="footer-contact-details">
                <span class="footer-contact-label">Campus Address</span>
                <span class="footer-contact-val"><?= e($collegeAddress) ?></span>
              </div>
            </div>

            <div class="footer-contact-item">
              <div class="footer-contact-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
              </div>
              <div class="footer-contact-details">
                <span class="footer-contact-label">Admission Helplines</span>
                <div class="tabular-nums">
                  <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $collegePhone)) ?>" class="footer-contact-link"><?= e($collegePhone) ?></a>
                  <?php if (!empty($collegeAltPhone)): ?>
                    <span> · </span>
                    <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $collegeAltPhone)) ?>" class="footer-contact-link"><?= e($collegeAltPhone) ?></a>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <div class="footer-contact-item">
              <div class="footer-contact-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
              </div>
              <div class="footer-contact-details">
                <span class="footer-contact-label">Official Email</span>
                <a href="mailto:<?= e($collegeEmail) ?>" class="footer-contact-link"><?= e($collegeEmail) ?></a>
              </div>
            </div>

            <div class="footer-contact-item">
              <div class="footer-contact-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              </div>
              <div class="footer-contact-details">
                <span class="footer-contact-label">Office Hours</span>
                <span class="footer-contact-val">Mon – Sat, 8:00 AM – 3:00 PM IST</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="footer-bottom-bar">
        <span class="footer-copyright"><?= e($copyrightText) ?></span>
        <div class="footer-bottom-links">
          <a href="<?= e(site_url('privacy.php')) ?>">Privacy Policy</a>
          <a href="<?= e(site_url('terms.php')) ?>">Terms of Service</a>
          <a href="<?= e(site_url('disclosure.php')) ?>">Mandatory Disclosure</a>
          <a href="<?= e(site_url('contact.php')) ?>">Contact</a>
          <a href="<?= e(site_url('sitemap.php')) ?>">Sitemap</a>
        </div>
      </div>
    </div>
  </footer>

  <?php if ($whatsappEnabled === '1' && $whatsappNumber !== ''): ?>
    <a href="https://wa.me/<?= e($whatsappNumber) ?>?text=Hello%20Nishad%20Inter%20College,%20I%20want%20to%20inquire%20about%20admissions." target="_blank" rel="noopener noreferrer" class="whatsapp-float-btn" aria-label="WhatsApp Helpline">
      <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
    </a>
  <?php endif; ?>

  <nav class="mobile-action-dock" aria-label="Mobile Quick Actions">
    <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $collegePhone)) ?>" class="dock-action-item">
      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
      <span>Call</span>
    </a>
    <a href="https://wa.me/<?= e($whatsappNumber) ?>" target="_blank" rel="noopener noreferrer" class="dock-action-item">
      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
      <span>WhatsApp</span>
    </a>
    <button type="button" class="dock-action-item highlight" data-open-modal>
      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
      <span>Apply</span>
    </button>
    <a href="<?= e(site_url('verify-student.php')) ?>" class="dock-action-item">
      <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      <span>Verify ID</span>
    </a>
  </nav>

  <!-- Admission Modal -->
  <div id="admissionModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="admissionModalTitle">
    <div class="modal-window">
      <button type="button" id="modalCloseBtn" class="modal-close-icon" aria-label="Close">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>

      <div style="margin-bottom: 20px;">
        <h3 id="admissionModalTitle" style="font-size: 1.375rem; margin-bottom: 4px;">Admission Registration (2026-27)</h3>
        <p style="font-size: 0.85rem; color: var(--text-muted);"><?= e($collegeName) ?> · Vidya Nagar, Civil Lines, Basti · U.P. Board</p>
      </div>

      <form id="admissionForm" action="<?= e(site_url('api/submit-admission.php')) ?>" method="POST">
        <?= csrf_field() ?>
        <div class="form-row-2col">
          <div class="form-group-clean">
            <label for="formName">Student's Name</label>
            <input type="text" id="formName" name="student_name" class="input-styled" placeholder="Rahul Nishad" required>
          </div>
          <div class="form-group-clean">
            <label for="formPhone">Mobile Number</label>
            <input type="tel" id="formPhone" name="phone" class="input-styled" placeholder="10-digit mobile number" pattern="[6-9][0-9]{9}" maxlength="10" required>
          </div>
        </div>

        <div class="form-row-2col">
          <div class="form-group-clean">
            <label for="formClass">Class / Stream</label>
            <select id="formClass" name="class_applied" class="input-styled" required>
              <option value="">Select Class / Stream</option>
              <option value="Pre-Primary (Nursery/KG)">Pre-Primary (Nursery / LKG / UKG)</option>
              <option value="Primary Wing (Class 1 to 5)">Primary (Classes 1 to 5)</option>
              <option value="Middle Wing (Class 6 to 8)">Middle (Classes 6 to 8)</option>
              <option value="High School (Class 9 & 10)">High School (Class 9 & 10 · UP Board)</option>
              <option value="Class 11 Science PCM">Class 11 · Science PCM (UP Board)</option>
              <option value="Class 11 Science PCB">Class 11 · Science PCB (UP Board)</option>
              <option value="Class 11 Commerce">Class 11 · Commerce (UP Board)</option>
              <option value="Class 11 Arts">Class 11 · Arts / Humanities (UP Board)</option>
              <option value="Class 12 Science PCM">Class 12 · Science PCM (UP Board)</option>
              <option value="Class 12 Science PCB">Class 12 · Science PCB (UP Board)</option>
              <option value="Class 12 Commerce">Class 12 · Commerce (UP Board)</option>
              <option value="Class 12 Arts">Class 12 · Arts / Humanities (UP Board)</option>
            </select>
          </div>
          <div class="form-group-clean">
            <label for="formTransport">Transport Preference</label>
            <select id="formTransport" name="transport_mode" class="input-styled">
              <option value="Day Scholar">Day Scholar</option>
              <option value="College Bus">College Bus Required</option>
              <option value="Hostel">Hostel Facility Required</option>
            </select>
          </div>
        </div>

        <div class="form-group-clean">
          <label for="formAddress">Residential Address (Optional)</label>
          <input type="text" id="formAddress" name="address" class="input-styled" placeholder="Civil Lines, Basti">
        </div>

        <button type="submit" id="btnSubmitAdmission" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 8px;">
          Submit Admission Form
        </button>
      </form>

      <div id="modalSuccessState" style="display: none;"></div>
    </div>
  </div>

  <!-- Photo Lightbox -->
  <div id="appleLightbox" class="apple-lightbox" role="dialog" aria-modal="true" aria-label="Photo Preview">
    <button type="button" id="lightboxCloseBtn" class="modal-close-icon" style="top: 20px; right: 20px; background: var(--bg-dark-raised); color: var(--text-on-dark); border-color: var(--border-on-dark);" aria-label="Close Preview">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
    <div class="apple-lightbox-content">
      <img id="lightboxImg" alt="Campus Preview">
      <div id="lightboxCaption" class="apple-lightbox-title"></div>
    </div>
  </div>

  <script>
    window.BASE_URL = <?= json_encode(SITE_BASE_URL, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  </script>
  <script src="<?= e(site_url('js/main.js')) ?>?v=<?= filemtime(__DIR__ . '/../js/main.js') ?>"></script>
  <?php if (!empty($customFooter)) echo $customFooter; ?>
</body>
</html>
