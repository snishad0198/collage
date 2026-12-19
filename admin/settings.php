<?php
/**
 * Site Settings & Google Analytics Configuration
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gaId = trim($_POST['google_analytics_id'] ?? '');
    if ($gaId !== '' && !preg_match('/^(G|GT|AW|UA)-[A-Z0-9-]+$/i', $gaId)) {
        $error = 'Invalid Google Analytics Measurement ID format (expected e.g. G-XXXXXXXXXX).';
    }

    $collegeEmail = trim($_POST['college_email'] ?? '');
    if ($collegeEmail !== '' && !filter_var($collegeEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid official email address.';
    }

    $cleanSocialUrl = static function (string $url): string {
        $u = trim($url);
        if ($u === '' || $u === '#') return '';
        if (preg_match('#^https?://#i', $u)) return $u;
        return '';
    };

    $settingsToUpdate = [
        'site_name' => trim($_POST['site_name'] ?? ''),
        'college_name' => trim($_POST['college_name'] ?? ''),
        'tagline' => trim($_POST['tagline'] ?? ''),
        'affiliation_text' => trim($_POST['affiliation_text'] ?? ''),
        'college_address' => trim($_POST['college_address'] ?? ''),
        'college_phone' => trim($_POST['college_phone'] ?? ''),
        'college_alt_phone' => trim($_POST['college_alt_phone'] ?? ''),
        'college_email' => $collegeEmail,
        'google_analytics_id' => $gaId,
        'whatsapp_number' => preg_replace('/\D/', '', trim($_POST['whatsapp_number'] ?? '')),
        'whatsapp_enabled' => isset($_POST['whatsapp_enabled']) ? '1' : '0',
        'facebook_url' => $cleanSocialUrl($_POST['facebook_url'] ?? ''),
        'youtube_url' => $cleanSocialUrl($_POST['youtube_url'] ?? ''),
        'instagram_url' => $cleanSocialUrl($_POST['instagram_url'] ?? ''),
        'twitter_url' => $cleanSocialUrl($_POST['twitter_url'] ?? ''),
        'meta_title' => trim($_POST['meta_title'] ?? ''),
        'meta_description' => trim($_POST['meta_description'] ?? ''),
        'meta_keywords' => trim($_POST['meta_keywords'] ?? ''),
        'custom_head_code' => trim($_POST['custom_head_code'] ?? ''),
        'custom_footer_code' => trim($_POST['custom_footer_code'] ?? ''),
        'copyright_text' => trim($_POST['copyright_text'] ?? '')
    ];

    if ($error === '' && !empty($_FILES['logo_file']['name'])) {
        $uploadRes = upload_file($_FILES['logo_file'], ['png', 'jpg', 'jpeg', 'webp'], 'images');
        if ($uploadRes['success']) {
            $settingsToUpdate['logo_url'] = $uploadRes['relative_path'];
        } else {
            $error = $uploadRes['error'];
        }
    }

    if ($error === '') {
        foreach ($settingsToUpdate as $key => $val) {
            update_setting($key, $val);
        }
        log_audit('Settings Updated', 'General settings and analytics modified', $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Site settings updated.');
        header("Location: " . admin_url('settings.php'));
        exit;
    }
}

$allSettings = get_all_settings();

$adminPageTitle = "Site Settings & Analytics";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card">
  <div class="admin-card-header">
    <h2 class="admin-card-title">General Settings & Analytics</h2>
  </div>

  <?php if ($error !== ''): ?>
    <div class="admin-alert error" style="margin: 20px 20px 0 20px;"><span><?= e($error) ?></span></div>
  <?php endif; ?>

  <form method="POST" action="<?= e(admin_url('settings.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="admin-form-section">
      <h3>1. College Branding & Identity</h3>
      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group">
          <label for="college_name">Header College Name</label>
          <input type="text" id="college_name" name="college_name" value="<?= e($allSettings['college_name'] ?? 'Nishad Inter College') ?>" class="input-styled" required>
        </div>
        <div class="admin-form-group">
          <label for="site_name">Website Title</label>
          <input type="text" id="site_name" name="site_name" value="<?= e($allSettings['site_name'] ?? 'Nishad Inter College') ?>" class="input-styled" required>
        </div>
      </div>

      <div class="admin-grid-2col" style="margin-top: 12px; margin-bottom: 12px;">
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="tagline">Tagline</label>
          <input type="text" id="tagline" name="tagline" value="<?= e($allSettings['tagline'] ?? '') ?>" class="input-styled">
        </div>
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="affiliation_text">Affiliation Summary</label>
          <input type="text" id="affiliation_text" name="affiliation_text" value="<?= e($allSettings['affiliation_text'] ?? '') ?>" class="input-styled">
        </div>
      </div>

      <div style="background: var(--admin-surface); padding: 14px; border-radius: var(--radius-sm); border: 1px solid var(--admin-border);">
        <label for="logo_file" style="display:block;font-weight:500;margin-bottom:8px;">Custom Logo Upload (Optional)</label>
        <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
          <div style="width: 52px; height: 52px; border-radius: 8px; background: var(--admin-bg); border: 1px solid var(--admin-border); display: flex; align-items: center; justify-content: center; overflow: hidden;">
            <?php if (!empty($allSettings['logo_url']) && str_starts_with(safe_media_path($allSettings['logo_url'], ''), 'uploads/')): ?>
              <img id="logoPreview" src="<?= e(media_url($allSettings['logo_url'])) ?>" alt="Logo" style="max-width: 100%; max-height: 100%; object-fit: contain;">
            <?php else: ?>
              <?= render_brand_mark('', 'College Crest', 36) ?>
              <img id="logoPreview" src="" alt="" style="display:none;max-width:100%;max-height:100%;object-fit:contain;">
            <?php endif; ?>
          </div>
          <div style="flex: 1; min-width: 220px;">
            <input type="file" id="logo_file" name="logo_file" class="input-styled" accept="image/png,image/jpeg,image/webp" data-preview="logoPreview">
            <div class="admin-form-hint">PNG, JPG, or WEBP. Uses the geometric institutional crest when no custom logo is uploaded.</div>
          </div>
        </div>
      </div>
    </div>

    <div class="admin-form-section">
      <h3>2. Campus Contact Details</h3>
      <div class="admin-grid-2col" style="margin-bottom: 12px;">
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="college_phone">Primary Helpline</label>
          <input type="text" id="college_phone" name="college_phone" value="<?= e($allSettings['college_phone'] ?? '') ?>" class="input-styled" required>
        </div>
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="college_alt_phone">Alternative Phone</label>
          <input type="text" id="college_alt_phone" name="college_alt_phone" value="<?= e($allSettings['college_alt_phone'] ?? '') ?>" class="input-styled">
        </div>
      </div>
      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="college_email">Official Email</label>
          <input type="email" id="college_email" name="college_email" value="<?= e($allSettings['college_email'] ?? '') ?>" class="input-styled" required>
        </div>
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="college_address">Campus Address</label>
          <input type="text" id="college_address" name="college_address" value="<?= e($allSettings['college_address'] ?? '') ?>" class="input-styled" required>
        </div>
      </div>
    </div>

    <div class="admin-form-section">
      <h3>3. Analytics & WhatsApp</h3>
      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="google_analytics_id">GA4 Measurement ID</label>
          <input type="text" id="google_analytics_id" name="google_analytics_id" value="<?= e($allSettings['google_analytics_id'] ?? '') ?>" class="input-styled" placeholder="G-XXXXXXXXXX">
        </div>
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="whatsapp_number">WhatsApp Number (digits with country code)</label>
          <input type="text" id="whatsapp_number" name="whatsapp_number" value="<?= e($allSettings['whatsapp_number'] ?? '919415018920') ?>" class="input-styled">
          <label style="display: flex; flex-direction: row; align-items: center; gap: 8px; margin-top: 10px; cursor: pointer; font-weight: 400;">
            <input type="checkbox" id="whatsapp_enabled" name="whatsapp_enabled" value="1" <?= (($allSettings['whatsapp_enabled'] ?? '1') === '1') ? 'checked' : '' ?>>
            <span>Enable WhatsApp helpline button</span>
          </label>
        </div>
      </div>
    </div>

    <div class="admin-form-section">
      <h3>4. Social Channels</h3>
      <div class="admin-grid-2col" style="margin-bottom: 12px;">
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="facebook_url">Facebook URL</label>
          <input type="url" id="facebook_url" name="facebook_url" value="<?= e($allSettings['facebook_url'] ?? '') ?>" class="input-styled" placeholder="https://facebook.com/...">
        </div>
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="youtube_url">YouTube URL</label>
          <input type="url" id="youtube_url" name="youtube_url" value="<?= e($allSettings['youtube_url'] ?? '') ?>" class="input-styled" placeholder="https://youtube.com/...">
        </div>
      </div>
      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="instagram_url">Instagram URL</label>
          <input type="url" id="instagram_url" name="instagram_url" value="<?= e($allSettings['instagram_url'] ?? '') ?>" class="input-styled" placeholder="https://instagram.com/...">
        </div>
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="twitter_url">X / Twitter URL</label>
          <input type="url" id="twitter_url" name="twitter_url" value="<?= e($allSettings['twitter_url'] ?? '') ?>" class="input-styled" placeholder="https://x.com/...">
        </div>
      </div>
    </div>

    <div class="admin-form-section">
      <h3>5. SEO & Advanced Embeds</h3>
      <div class="admin-form-group">
        <label for="meta_title">Default Meta Title</label>
        <input type="text" id="meta_title" name="meta_title" value="<?= e($allSettings['meta_title'] ?? '') ?>" class="input-styled">
      </div>
      <div class="admin-form-group">
        <label for="meta_description">Default Meta Description</label>
        <textarea id="meta_description" name="meta_description" rows="2" class="input-styled"><?= e($allSettings['meta_description'] ?? '') ?></textarea>
      </div>
      <div class="admin-grid-2col">
        <div class="admin-form-group">
          <label for="meta_keywords">Default Keywords</label>
          <input type="text" id="meta_keywords" name="meta_keywords" value="<?= e($allSettings['meta_keywords'] ?? '') ?>" class="input-styled">
        </div>
        <div class="admin-form-group">
          <label for="copyright_text">Copyright Text</label>
          <input type="text" id="copyright_text" name="copyright_text" value="<?= e($allSettings['copyright_text'] ?? '') ?>" class="input-styled">
        </div>
      </div>
      <div class="admin-grid-2col" style="margin-bottom: 0;">
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="custom_head_code">Custom Head Verification Tags</label>
          <textarea id="custom_head_code" name="custom_head_code" rows="3" class="input-styled" style="font-family: var(--font-mono); font-size: 0.82rem;"><?= e($allSettings['custom_head_code'] ?? '') ?></textarea>
        </div>
        <div class="admin-form-group" style="margin-bottom: 0;">
          <label for="custom_footer_code">Custom Footer Verification / Widget Code</label>
          <textarea id="custom_footer_code" name="custom_footer_code" rows="3" class="input-styled" style="font-family: var(--font-mono); font-size: 0.82rem;"><?= e($allSettings['custom_footer_code'] ?? '') ?></textarea>
        </div>
      </div>
    </div>

    <div style="display: flex; justify-content: flex-end;">
      <button type="submit" class="btn btn-primary btn-lg">Save Settings</button>
    </div>
  </form>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
