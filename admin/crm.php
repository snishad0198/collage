<?php
/**
 * School Admissions CRM Pipeline, Counselor Follow-Ups & Lead Timeline
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
if (function_exists('ensure_crm_schema')) {
    ensure_crm_schema($pdo);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'log_activity') {
        $leadId = (int)($_POST['lead_id'] ?? 0);
        $actType = $_POST['activity_type'] ?? 'Call';
        $allowedAct = ['Call', 'WhatsApp', 'Email', 'Visit', 'Counseling', 'Note', 'Stage Change', 'Payment'];
        if (!in_array($actType, $allowedAct, true)) $actType = 'Note';

        $newStage = $_POST['status'] ?? 'Pending';
        $allowedStages = ['Pending', 'Contacted', 'Verified', 'Admitted', 'Rejected'];
        if (!in_array($newStage, $allowedStages, true)) $newStage = 'Pending';

        $priority = $_POST['priority'] ?? 'Warm';
        if (!in_array($priority, ['Normal', 'Warm', 'Hot'], true)) $priority = 'Warm';

        $counselor = mb_substr(trim($_POST['counselor_name'] ?? ''), 0, 80);
        $followup = trim($_POST['next_followup'] ?? '');
        $followupVal = ($followup !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $followup)) ? $followup : null;
        $summary = mb_substr(trim($_POST['summary'] ?? ''), 0, 190);
        $details = trim($_POST['details'] ?? '');

        if ($leadId > 0) {
            if ($summary === '') $summary = $actType . ' logged · Stage: ' . $newStage;

            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE admissions SET status = :st, priority = :pr, counselor_name = :cn, next_followup = :nf, admin_notes = COALESCE(NULLIF(:dt,''), admin_notes) WHERE id = :id")
                    ->execute([
                        ':st' => $newStage,
                        ':pr' => $priority,
                        ':cn' => $counselor,
                        ':nf' => $followupVal,
                        ':dt' => $details,
                        ':id' => $leadId,
                    ]);

                $pdo->prepare("INSERT INTO crm_activities (lead_type, lead_id, activity_type, summary, details, next_followup, priority, counselor_name, created_by) VALUES ('admission', :lid, :at, :sm, :dt, :nf, :pr, :cn, :cb)")
                    ->execute([
                        ':lid' => $leadId,
                        ':at' => $actType,
                        ':sm' => $summary,
                        ':dt' => $details,
                        ':nf' => $followupVal,
                        ':pr' => $priority,
                        ':cn' => $counselor,
                        ':cb' => $_SESSION['admin_username'] ?? 'admin',
                    ]);

                $pdo->commit();
                log_audit('CRM Activity Logged', "Lead #{$leadId} [{$newStage}]: {$summary}", $_SESSION['admin_id'], $_SESSION['admin_username']);
                set_flash('success', 'CRM interaction saved and pipeline updated.');
            } catch (Throwable $e) {
                $pdo->rollBack();
                set_flash('error', 'Failed to update CRM lead.');
            }
        }
        header('Location: ' . admin_url('crm.php'));
        exit;
    }

    if ($action === 'enroll_student') {
        $admId = (int)($_POST['lead_id'] ?? 0);
        if ($admId > 0) {
            $admStmt = $pdo->prepare("SELECT * FROM admissions WHERE id = :id LIMIT 1");
            $admStmt->execute([':id' => $admId]);
            $adm = $admStmt->fetch();

            if ($adm) {
                $exists = $pdo->prepare("SELECT id, roll_no FROM students WHERE admission_id = :aid LIMIT 1");
                $exists->execute([':aid' => $admId]);
                $already = $exists->fetch();

                if ($already) {
                    set_flash('success', 'Student already enrolled under Roll No ' . $already['roll_no']);
                } else {
                    $rollNo = 'NIC-2026-S' . str_pad((string)$admId, 4, '0', STR_PAD_LEFT);
                    $stream = str_contains($adm['class_applied'], 'Science') ? 'Science' : (str_contains($adm['class_applied'], 'Commerce') ? 'Commerce' : (str_contains($adm['class_applied'], 'Arts') ? 'Arts' : 'General'));

                    $pdo->beginTransaction();
                    try {
                        $pdo->prepare("INSERT INTO students (admission_id, roll_no, student_name, father_name, dob, gender, phone, email, class_name, stream, transport_mode, address, status, admitted_date) VALUES (:aid, :rn, :sn, :fn, :dob, :gn, :ph, :em, :cl, :st, :tr, :ad, 'Active', CURDATE())")
                            ->execute([
                                ':aid' => $admId,
                                ':rn' => $rollNo,
                                ':sn' => $adm['student_name'],
                                ':fn' => $adm['father_name'] ?? '',
                                ':dob' => $adm['dob'] ?: null,
                                ':gn' => $adm['gender'] ?? 'Not Specified',
                                ':ph' => $adm['phone'],
                                ':em' => $adm['email'] ?? '',
                                ':cl' => $adm['class_applied'],
                                ':st' => $stream,
                                ':tr' => $adm['transport_mode'] ?? 'Day Scholar',
                                ':ad' => $adm['address'] ?? '',
                            ]);

                        $pdo->prepare("UPDATE admissions SET status = 'Admitted' WHERE id = :id")->execute([':id' => $admId]);
                        $pdo->prepare("INSERT INTO crm_activities (lead_type, lead_id, activity_type, summary, details, priority, created_by) VALUES ('admission', :lid, 'Stage Change', 'Enrolled into Student Directory', :dt, 'Hot', :cb)")
                            ->execute([':lid' => $admId, ':dt' => "Assigned Roll No {$rollNo}", ':cb' => $_SESSION['admin_username'] ?? 'admin']);

                        $pdo->commit();
                        log_audit('Student Enrolled from CRM', "Converted admission #{$admId} to {$rollNo}", $_SESSION['admin_id'], $_SESSION['admin_username']);
                        set_flash('success', "Student enrolled cleanly under Roll No {$rollNo}.");
                    } catch (Throwable $e) {
                        $pdo->rollBack();
                        set_flash('error', 'Could not enroll student. Ensure roll number is unique.');
                    }
                }
            }
        }
        header('Location: ' . admin_url('crm.php'));
        exit;
    }
}

$filterPriority = $_GET['priority'] ?? '';
$dueOnly = isset($_GET['due']);
$where = "1=1";
$params = [];
if (in_array($filterPriority, ['Hot', 'Warm', 'Normal'], true)) {
    $where .= " AND a.priority = :pr";
    $params[':pr'] = $filterPriority;
}
if ($dueOnly) {
    $where .= " AND a.next_followup IS NOT NULL AND a.next_followup <= CURDATE() AND a.status NOT IN ('Admitted','Rejected')";
}

$stmt = $pdo->prepare(
    "SELECT a.*, s.id AS enrolled_student_id, s.roll_no AS enrolled_roll_no
     FROM admissions a
     LEFT JOIN students s ON s.admission_id = a.id
     WHERE {$where}
     ORDER BY FIELD(a.priority, 'Hot', 'Warm', 'Normal'), a.created_at DESC LIMIT 200"
);
$stmt->execute($params);
$leads = $stmt->fetchAll();

$stages = ['Pending', 'Contacted', 'Verified', 'Admitted', 'Rejected'];
$byStage = array_fill_keys($stages, []);
foreach ($leads as $ld) {
    $st = $ld['status'] ?? 'Pending';
    if (!isset($byStage[$st])) $st = 'Pending';
    $byStage[$st][] = $ld;
}

$dueCount = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE next_followup IS NOT NULL AND next_followup <= CURDATE() AND status NOT IN ('Admitted','Rejected')")->fetchColumn();
$hotCount = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE priority = 'Hot' AND status NOT IN ('Admitted','Rejected')")->fetchColumn();
$recentActs = $pdo->query("SELECT c.*, a.student_name, a.registration_no FROM crm_activities c LEFT JOIN admissions a ON (c.lead_type = 'admission' AND a.id = c.lead_id) ORDER BY c.id DESC LIMIT 25")->fetchAll();

$adminPageTitle = "Admissions Lead CRM Pipeline";
require_once __DIR__ . '/includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
  <div class="admin-filter-tabs" style="margin-bottom:0;">
    <a href="<?= e(admin_url('crm.php')) ?>" class="admin-tab-btn <?= $filterPriority === '' && !$dueOnly ? 'active' : '' ?>">All Leads (<?= count($leads) ?>)</a>
    <a href="<?= e(admin_url('crm.php?priority=Hot')) ?>" class="admin-tab-btn <?= $filterPriority === 'Hot' ? 'active' : '' ?>">Hot Priority <span class="admin-tab-badge"><?= $hotCount ?></span></a>
    <a href="<?= e(admin_url('crm.php?priority=Warm')) ?>" class="admin-tab-btn <?= $filterPriority === 'Warm' ? 'active' : '' ?>">Warm</a>
    <a href="<?= e(admin_url('crm.php?due=1')) ?>" class="admin-tab-btn <?= $dueOnly ? 'active' : '' ?>">Follow-Ups Due <span class="admin-tab-badge"><?= $dueCount ?></span></a>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="<?= e(admin_url('admissions.php')) ?>" class="btn btn-secondary btn-sm">List View &amp; Walk-In Form</a>
    <a href="<?= e(admin_url('students.php')) ?>" class="btn btn-primary btn-sm">Student Directory</a>
  </div>
</div>

<!-- 5-Stage Kanban Pipeline Board -->
<div class="crm-kanban-grid" style="margin-bottom: 24px;">
  <?php foreach ($stages as $stageName):
    $colItems = $byStage[$stageName];
  ?>
    <section class="crm-col" aria-label="<?= e($stageName) ?> stage">
      <div class="crm-col-head">
        <span><?= e($stageName) ?></span>
        <span class="admin-tab-badge"><?= count($colItems) ?></span>
      </div>

      <?php if (empty($colItems)): ?>
        <p style="font-size:0.8rem;color:var(--admin-text-muted);text-align:center;padding:24px 8px;">No leads in <?= e($stageName) ?></p>
      <?php else: ?>
        <?php foreach ($colItems as $item):
          $prio = strtolower($item['priority'] ?? 'warm');
          $leadPayload = json_encode($item, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
          $cleanPhone = preg_replace('/\D/', '', $item['phone']);
        ?>
          <div class="crm-lead-card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-bottom:6px;">
              <span class="priority-chip priority-<?= e($prio) ?>"><?= e($item['priority'] ?? 'Warm') ?></span>
              <span style="font-family:var(--font-mono);font-size:0.72rem;color:var(--admin-text-muted);"><?= e($item['registration_no']) ?></span>
            </div>

            <div style="font-weight:600;font-size:0.9rem;color:var(--admin-text);margin-bottom:2px;"><?= e($item['student_name']) ?></div>
            <div style="font-size:0.78rem;color:var(--admin-text-secondary);margin-bottom:6px;"><?= e($item['class_applied']) ?></div>

            <div style="font-size:0.76rem;color:var(--admin-text-muted);margin-bottom:8px;">
              Tel: <a href="tel:<?= e($cleanPhone) ?>"><?= e($item['phone']) ?></a>
              <?php if (!empty($item['counselor_name'])): ?> · Assigned: <?= e($item['counselor_name']) ?><?php endif; ?>
              <?php if (!empty($item['next_followup'])): ?>
                <div style="color: <?= $item['next_followup'] <= date('Y-m-d') ? 'var(--admin-negative)' : 'var(--admin-accent)' ?>;font-weight:500;">
                  Follow-up: <?= e(format_date($item['next_followup'], 'd M Y')) ?>
                </div>
              <?php endif; ?>
            </div>

            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="btn-action-sm btn-edit js-crm-log" data-lead="<?= e($leadPayload) ?>">Log Call / Move</button>
              <?php if (!empty($item['enrolled_student_id'])): ?>
                <span class="badge-status verified" style="font-size:0.7rem;"><?= e($item['enrolled_roll_no']) ?></span>
              <?php elseif ($stageName !== 'Rejected'): ?>
                <form method="POST" action="<?= e(admin_url('crm.php')) ?>" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="enroll_student">
                  <input type="hidden" name="lead_id" value="<?= (int)$item['id'] ?>">
                  <button type="submit" class="btn-action-sm btn-whatsapp-chat">Enroll Student</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
</div>

<!-- Recent CRM Interactions Timeline -->
<div class="admin-card">
  <div class="admin-card-header">
    <div>
      <h3 class="admin-card-title">Counselor Interaction &amp; Activity Log</h3>
      <p style="font-size:0.82rem;color:var(--admin-text-muted);margin-top:2px;">Complete audit trail of calls, WhatsApp messages, campus visits, counseling, and stage changes.</p>
    </div>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr><th>Time</th><th>Type</th><th>Lead</th><th>Summary &amp; Notes</th><th>Next Follow-Up</th><th>Staff</th></tr>
      </thead>
      <tbody>
        <?php if (empty($recentActs)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--admin-text-muted);padding:24px;">No CRM activities logged yet. Click "Log Call / Move" on any lead card above.</td></tr>
        <?php else: ?>
          <?php foreach ($recentActs as $act): ?>
            <tr>
              <td style="font-family:var(--font-mono);font-size:0.78rem;white-space:nowrap;"><?= e(format_date($act['created_at'], 'd M H:i')) ?></td>
              <td><span class="badge-status verified"><?= e($act['activity_type']) ?></span></td>
              <td>
                <strong><?= e($act['student_name'] ?: ('#' . (int)$act['lead_id'])) ?></strong>
                <?php if (!empty($act['registration_no'])): ?><div style="font-family:var(--font-mono);font-size:0.74rem;color:var(--admin-text-muted);"><?= e($act['registration_no']) ?></div><?php endif; ?>
              </td>
              <td>
                <div style="font-weight:500;"><?= e($act['summary']) ?></div>
                <?php if (!empty($act['details'])): ?><div style="font-size:0.8rem;color:var(--admin-text-secondary);"><?= e($act['details']) ?></div><?php endif; ?>
              </td>
              <td style="font-family:var(--font-mono);font-size:0.78rem;"><?= $act['next_followup'] ? e(format_date($act['next_followup'], 'd M Y')) : '—' ?></td>
              <td style="font-size:0.8rem;color:var(--admin-text-muted);"><?= e($act['counselor_name'] ?: $act['created_by']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Log CRM Activity & Update Lead Modal -->
<div id="crmModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="crmModalTitle">
  <div class="modal-window" style="max-width: 520px;">
    <button type="button" class="modal-close-icon" onclick="closeCrmModal()" aria-label="Close">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
    <h3 id="crmModalTitle" style="font-size: 1.2rem; font-weight: 600; margin-bottom: 4px;">Log Lead Interaction</h3>
    <p id="crmModalSub" style="font-size: 0.84rem; color: var(--admin-text-muted); margin-bottom: 16px;"></p>

    <form method="POST" action="<?= e(admin_url('crm.php')) ?>" style="padding: 0;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="log_activity">
      <input type="hidden" name="lead_id" id="crmLeadId">

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="admin-form-group">
          <label for="crmActType">Interaction Type</label>
          <select id="crmActType" name="activity_type" class="input-styled">
            <option value="Call">Phone Call</option>
            <option value="WhatsApp">WhatsApp Chat</option>
            <option value="Visit">Campus Visit</option>
            <option value="Counseling">Academic Counseling</option>
            <option value="Stage Change">Stage Change</option>
            <option value="Note">Internal Note</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="crmStatus">Pipeline Stage</label>
          <select id="crmStatus" name="status" class="input-styled">
            <option value="Pending">Pending</option>
            <option value="Contacted">Contacted</option>
            <option value="Verified">Verified</option>
            <option value="Admitted">Admitted</option>
            <option value="Rejected">Rejected</option>
          </select>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
        <div class="admin-form-group">
          <label for="crmPriority">Lead Priority</label>
          <select id="crmPriority" name="priority" class="input-styled">
            <option value="Hot">Hot</option>
            <option value="Warm">Warm</option>
            <option value="Normal">Normal</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="crmFollowup">Next Follow-Up Date</label>
          <input type="date" id="crmFollowup" name="next_followup" class="input-styled">
        </div>
        <div class="admin-form-group">
          <label for="crmCounselor">Counselor Name</label>
          <input type="text" id="crmCounselor" name="counselor_name" class="input-styled" placeholder="Staff name">
        </div>
      </div>

      <div class="admin-form-group">
        <label for="crmSummary">Activity Summary *</label>
        <input type="text" id="crmSummary" name="summary" class="input-styled" placeholder="e.g. Spoke with guardian; campus visit Saturday 11 AM" required>
      </div>

      <div class="admin-form-group">
        <label for="crmDetails">Counseling Notes</label>
        <textarea id="crmDetails" name="details" rows="3" class="input-styled" placeholder="Document checklist, scholarship discussion, bus route request"></textarea>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Save Activity &amp; Update Pipeline</button>
    </form>
  </div>
</div>

<script>
function closeCrmModal() {
  document.getElementById('crmModal').classList.remove('active');
}
document.addEventListener('DOMContentLoaded', () => {
  const modal = document.getElementById('crmModal');
  document.querySelectorAll('.js-crm-log').forEach(btn => {
    btn.addEventListener('click', () => {
      const ld = JSON.parse(btn.getAttribute('data-lead'));
      document.getElementById('crmLeadId').value = ld.id;
      document.getElementById('crmModalTitle').textContent = 'Update CRM: ' + (ld.student_name || '');
      document.getElementById('crmModalSub').textContent = (ld.registration_no || '') + ' · ' + (ld.class_applied || '');
      document.getElementById('crmStatus').value = ld.status || 'Pending';
      document.getElementById('crmPriority').value = ld.priority || 'Warm';
      document.getElementById('crmFollowup').value = ld.next_followup || '';
      document.getElementById('crmCounselor').value = ld.counselor_name || '';
      document.getElementById('crmSummary').value = '';
      document.getElementById('crmDetails').value = ld.admin_notes || '';
      modal.classList.add('active');
    });
  });
  modal.addEventListener('click', e => { if (e.target === modal) closeCrmModal(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeCrmModal(); });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
