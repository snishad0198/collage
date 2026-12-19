<?php
/**
 * School CRM Communication Templates & WhatsApp Dispatch Console
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
if (function_exists('ensure_crm_schema')) {
    ensure_crm_schema($pdo);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'log_dispatch') {
    $leadId = (int)($_POST['lead_id'] ?? 0);
    $channel = in_array($_POST['channel'] ?? '', ['WhatsApp', 'Email', 'Call'], true) ? $_POST['channel'] : 'WhatsApp';
    $templateName = mb_substr(trim($_POST['template_name'] ?? 'Direct Message'), 0, 100);
    $messageText = mb_substr(trim($_POST['message_text'] ?? ''), 0, 1000);

    if ($leadId > 0 && $messageText !== '') {
        $pdo->prepare("INSERT INTO crm_activities (lead_type, lead_id, activity_type, summary, details, created_by) VALUES ('admission', :lid, :ch, :sm, :dt, :cb)")
            ->execute([
                ':lid' => $leadId,
                ':ch' => $channel,
                ':sm' => "Sent template: {$templateName}",
                ':dt' => $messageText,
                ':cb' => $_SESSION['admin_username'] ?? 'admin',
            ]);
        log_audit('CRM Communication Logged', "Logged {$channel} template '{$templateName}' for Lead #{$leadId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', "Communication logged to Lead #{$leadId} timeline.");
    }
    header('Location: ' . admin_url('communications.php'));
    exit;
}

$applicants = $pdo->query("SELECT id, registration_no, student_name, phone, class_applied, status FROM admissions ORDER BY id DESC LIMIT 100")->fetchAll();
$recentLogs = $pdo->query("SELECT c.*, a.student_name, a.registration_no FROM crm_activities c LEFT JOIN admissions a ON (c.lead_type='admission' AND a.id=c.lead_id) WHERE c.activity_type IN ('WhatsApp','Email','Call') ORDER BY c.id DESC LIMIT 20")->fetchAll();

$templates = [
    [
        'name' => 'Admission Registration Welcome',
        'body' => "Namaste! Nishad Inter College, Vidya Nagar, Civil Lines, Basti has received online registration {reg_no} for {student_name} ({class}). Please visit the Admission Desk (Mon-Sat, 8 AM - 3 PM) with TC, Aadhaar, and marksheet for verification."
    ],
    [
        'name' => 'Document Verification Reminder',
        'body' => "Reminder from Nishad Inter College Basti: Application {reg_no} for {student_name} ({class}) is awaiting physical document verification (Original TC, 2 photographs, previous marksheet). Call helpline for slots."
    ],
    [
        'name' => 'Merit Scholarship Concession Eligibility',
        'body' => "Congratulations {student_name}! Under Nishad Inter College Merit Scheme 2026-27 ({reg_no}), eligible high-scoring candidates can avail up to 50% tuition fee waiver in {class}. Submit marksheet at Admission Cell."
    ],
    [
        'name' => 'Monthly Fee & Parent Desk Reminder',
        'body' => "Dear Parent of {student_name} ({class}), kindly clear monthly tuition/transport dues for the current term at Nishad Inter College Fee Counter and collect your computerized receipt."
    ],
];

$adminPageTitle = "School Communication Hub";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-grid-2col" style="margin-bottom: 20px;">
  <!-- Composer & Template Preview -->
  <div class="admin-card admin-card-pad">
    <h3 class="admin-card-title" style="margin-bottom:14px;">Parent &amp; Applicant Message Composer</h3>

    <form method="POST" action="<?= e(admin_url('communications.php')) ?>" id="commForm" style="padding:0;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="log_dispatch">

      <div class="admin-form-group">
        <label for="commLeadSelect">Select Applicant / Parent</label>
        <select id="commLeadSelect" name="lead_id" class="input-styled">
          <?php if (empty($applicants)): ?>
            <option value="0" data-name="Student" data-reg="NIC-2026-00000" data-class="Class 11" data-phone="">No applicants yet</option>
          <?php else: ?>
            <?php foreach ($applicants as $ap): ?>
              <option value="<?= (int)$ap['id'] ?>"
                      data-name="<?= e($ap['student_name']) ?>"
                      data-reg="<?= e($ap['registration_no']) ?>"
                      data-class="<?= e($ap['class_applied']) ?>"
                      data-phone="<?= e(preg_replace('/\D/', '', $ap['phone'])) ?>">
                <?= e($ap['registration_no']) ?> · <?= e($ap['student_name']) ?> (<?= e($ap['status']) ?>)
              </option>
            <?php endforeach; ?>
          <?php endif; ?>
        </select>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="admin-form-group">
          <label for="commTemplateSelect">School Message Template</label>
          <select id="commTemplateSelect" name="template_name" class="input-styled">
            <?php foreach ($templates as $idx => $tpl): ?>
              <option value="<?= e($tpl['name']) ?>" data-body="<?= e($tpl['body']) ?>"><?= e($tpl['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="commChannel">Channel</label>
          <select id="commChannel" name="channel" class="input-styled">
            <option value="WhatsApp">WhatsApp</option>
            <option value="Call">Phone Call</option>
            <option value="Email">Email</option>
          </select>
        </div>
      </div>

      <div class="admin-form-group">
        <label for="commMessage">Composed Message</label>
        <textarea id="commMessage" name="message_text" rows="5" class="input-styled" required></textarea>
      </div>

      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="#" id="btnOpenWhatsApp" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm" style="background:#15803D;">Send via WhatsApp</a>
        <button type="submit" class="btn btn-secondary btn-sm">Log to CRM Timeline</button>
      </div>
    </form>
  </div>

  <!-- Recent Dispatches -->
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Logged Outreach &amp; Follow-Ups</h3>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>Time</th><th>Channel</th><th>Recipient</th><th>Message Summary</th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentLogs)): ?>
            <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--admin-text-muted);">No outbound communications logged yet.</td></tr>
          <?php else: ?>
            <?php foreach ($recentLogs as $lg): ?>
              <tr>
                <td style="font-family:var(--font-mono);font-size:0.78rem;white-space:nowrap;"><?= e(format_date($lg['created_at'], 'd M H:i')) ?></td>
                <td><span class="badge-status verified"><?= e($lg['activity_type']) ?></span></td>
                <td><strong><?= e($lg['student_name'] ?: '-') ?></strong><div style="font-size:0.74rem;color:var(--admin-text-muted);"><?= e($lg['registration_no'] ?: '') ?></div></td>
                <td style="font-size:0.82rem;color:var(--admin-text-secondary);"><?= e($lg['summary']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const leadSel = document.getElementById('commLeadSelect');
  const tplSel = document.getElementById('commTemplateSelect');
  const msgEl = document.getElementById('commMessage');
  const waBtn = document.getElementById('btnOpenWhatsApp');

  function updateComposer() {
    const lOpt = leadSel.options[leadSel.selectedIndex];
    const tOpt = tplSel.options[tplSel.selectedIndex];
    const name = lOpt ? lOpt.getAttribute('data-name') || 'Student' : 'Student';
    const reg = lOpt ? lOpt.getAttribute('data-reg') || '' : '';
    const cls = lOpt ? lOpt.getAttribute('data-class') || '' : '';
    const phone = lOpt ? lOpt.getAttribute('data-phone') || '' : '';
    const body = tOpt ? tOpt.getAttribute('data-body') || '' : '';

    const rendered = body
      .replace(/\{student_name\}/g, name)
      .replace(/\{reg_no\}/g, reg)
      .replace(/\{class\}/g, cls);

    msgEl.value = rendered;
    waBtn.href = phone
      ? `https://wa.me/91${phone}?text=${encodeURIComponent(rendered)}`
      : `https://wa.me/?text=${encodeURIComponent(rendered)}`;
  }

  leadSel.addEventListener('change', updateComposer);
  tplSel.addEventListener('change', updateComposer);
  msgEl.addEventListener('input', () => {
    const lOpt = leadSel.options[leadSel.selectedIndex];
    const phone = lOpt ? lOpt.getAttribute('data-phone') || '' : '';
    waBtn.href = phone
      ? `https://wa.me/91${phone}?text=${encodeURIComponent(msgEl.value)}`
      : `https://wa.me/?text=${encodeURIComponent(msgEl.value)}`;
  });

  updateComposer();
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
