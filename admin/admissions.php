<?php
/**
 * Online Admissions Applications Manager & CSV Exporter
 * Nishad Inter College Admin
 */

$adminPageTitle = "Admissions Desk";
require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
if (function_exists('ensure_crm_schema')) {
    ensure_crm_schema($pdo);
}

// Handle CSV Export (with CSV Formula Injection protection)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=admissions-export-' . date('Y-m-d') . '.csv');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Reg No', 'Student Name', 'Father Name', 'DOB', 'Gender', 'Mobile Phone', 'Email', 'Class Applied', 'Previous School', 'Marks/Pct', 'Transport', 'Address', 'Status', 'Priority', 'Source', 'Counselor', 'Next Follow-Up', 'Date Applied']);

    $exportRows = $pdo->query("SELECT id, registration_no, student_name, father_name, dob, gender, phone, email, class_applied, previous_school, percentage, transport_mode, address, status, priority, lead_source, counselor_name, next_followup, created_at FROM admissions ORDER BY id DESC")->fetchAll(PDO::FETCH_NUM);
    foreach ($exportRows as $row) {
        fputcsv($output, array_map('csv_safe_cell', $row));
    }
    fclose($output);
    exit;
}

// Handle POST Actions (Walk-In Creation, Status Update, Bulk Update, Student Enrollment & Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    $allowedStatuses = ['Pending', 'Contacted', 'Verified', 'Admitted', 'Rejected'];
    $allowedPriorities = ['Normal', 'Warm', 'Hot'];

    if ($postAction === 'create_walkin') {
        $studentName = mb_substr(trim($_POST['student_name'] ?? ''), 0, 120);
        $fatherName = mb_substr(trim($_POST['father_name'] ?? ''), 0, 120);
        $phone = preg_replace('/[^0-9+\-\s]/', '', trim($_POST['phone'] ?? ''));
        $email = trim($_POST['email'] ?? '');
        $dob = trim($_POST['dob'] ?? '');
        $dobVal = ($dob !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) ? $dob : null;
        $gender = mb_substr(trim($_POST['gender'] ?? 'Male'), 0, 20);
        $classApplied = mb_substr(trim($_POST['class_applied'] ?? ''), 0, 100);
        $prevSchool = mb_substr(trim($_POST['previous_school'] ?? ''), 0, 150);
        $pct = mb_substr(trim($_POST['percentage'] ?? ''), 0, 30);
        $transport = mb_substr(trim($_POST['transport_mode'] ?? 'Day Scholar'), 0, 60);
        $address = mb_substr(trim($_POST['address'] ?? ''), 0, 255);
        $priority = $_POST['priority'] ?? 'Warm';
        if (!in_array($priority, $allowedPriorities, true)) $priority = 'Warm';
        $leadSource = mb_substr(trim($_POST['lead_source'] ?? 'Walk-in Desk'), 0, 60);
        $counselor = mb_substr(trim($_POST['counselor_name'] ?? ($_SESSION['admin_username'] ?? '')), 0, 80);
        $followup = trim($_POST['next_followup'] ?? '');
        $followupVal = ($followup !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $followup)) ? $followup : null;
        $notes = trim($_POST['admin_notes'] ?? '');
        $initStatus = $_POST['status'] ?? 'Contacted';
        if (!in_array($initStatus, $allowedStatuses, true)) $initStatus = 'Contacted';

        if ($studentName === '' || $phone === '' || $classApplied === '') {
            set_flash('error', 'Student name, phone number, and class applied are required.');
        } else {
            $regNo = 'NIC-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $ins = $pdo->prepare("INSERT INTO admissions (registration_no, student_name, father_name, dob, gender, phone, email, class_applied, previous_school, percentage, transport_mode, address, status, lead_source, priority, counselor_name, next_followup, admin_notes) VALUES (:rn, :sn, :fn, :dob, :gn, :ph, :em, :cl, :ps, :pc, :tr, :ad, :st, :ls, :pr, :cn, :nf, :an)");
            $ins->execute([
                ':rn' => $regNo,
                ':sn' => $studentName,
                ':fn' => $fatherName,
                ':dob' => $dobVal,
                ':gn' => $gender,
                ':ph' => $phone,
                ':em' => $email,
                ':cl' => $classApplied,
                ':ps' => $prevSchool,
                ':pc' => $pct,
                ':tr' => $transport,
                ':ad' => $address,
                ':st' => $initStatus,
                ':ls' => $leadSource !== '' ? $leadSource : 'Walk-in Desk',
                ':pr' => $priority,
                ':cn' => $counselor,
                ':nf' => $followupVal,
                ':an' => $notes,
            ]);
            $newId = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO crm_activities (lead_type, lead_id, activity_type, summary, details, next_followup, priority, counselor_name, created_by) VALUES ('admission', :lid, 'Visit', :sm, :dt, :nf, :pr, :cn, :cb)")
                ->execute([
                    ':lid' => $newId,
                    ':sm' => "Walk-in / Desk registration ({$regNo}) created for {$classApplied}",
                    ':dt' => $notes,
                    ':nf' => $followupVal,
                    ':pr' => $priority,
                    ':cn' => $counselor,
                    ':cb' => $_SESSION['admin_username'] ?? 'admin',
                ]);
            log_audit('Walk-in Admission Created', "Registered {$studentName} ({$regNo}) for {$classApplied}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', "Walk-in registration {$regNo} created for {$studentName}.");
        }
        header("Location: " . admin_url('admissions.php'));
        exit;
    }

    if ($postAction === 'update_status') {
        $id = (int)($_POST['id'] ?? 0);
        $newStatus = $_POST['status'] ?? 'Pending';
        if (!in_array($newStatus, $allowedStatuses, true)) $newStatus = 'Pending';
        $priority = $_POST['priority'] ?? 'Normal';
        if (!in_array($priority, $allowedPriorities, true)) $priority = 'Normal';
        $counselor = mb_substr(trim($_POST['counselor_name'] ?? ''), 0, 80);
        $followup = trim($_POST['next_followup'] ?? '');
        $followupVal = ($followup !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $followup)) ? $followup : null;
        $notes = trim($_POST['admin_notes'] ?? '');

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE admissions SET status = :st, priority = :pr, counselor_name = :cn, next_followup = :nf, admin_notes = :an WHERE id = :id");
            $stmt->execute([
                ':st' => $newStatus,
                ':pr' => $priority,
                ':cn' => $counselor,
                ':nf' => $followupVal,
                ':an' => $notes,
                ':id' => $id,
            ]);
            $pdo->prepare("INSERT INTO crm_activities (lead_type, lead_id, activity_type, summary, details, next_followup, priority, counselor_name, created_by) VALUES ('admission', :lid, 'Stage Change', :sm, :dt, :nf, :pr, :cn, :cb)")
                ->execute([
                    ':lid' => $id,
                    ':sm' => "Moved stage to {$newStatus} ({$priority})",
                    ':dt' => $notes,
                    ':nf' => $followupVal,
                    ':pr' => $priority,
                    ':cn' => $counselor,
                    ':cb' => $_SESSION['admin_username'] ?? 'admin',
                ]);
            log_audit('Admission Status Changed', "Updated admission ID {$id} to {$newStatus}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Application status and CRM metadata updated.');
        }
        header("Location: " . admin_url('admissions.php'));
        exit;
    }

    if ($postAction === 'bulk_status') {
        $bulkStatus = $_POST['bulk_status'] ?? '';
        $rawIds = is_array($_POST['selected_ids'] ?? null) ? $_POST['selected_ids'] : [];
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $rawIds), fn($v) => $v > 0)));
        if (!in_array($bulkStatus, $allowedStatuses, true) || empty($cleanIds)) {
            set_flash('error', 'Select at least one application and a valid target status.');
        } else {
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $stmt = $pdo->prepare("UPDATE admissions SET status = ? WHERE id IN ({$placeholders})");
            $stmt->execute(array_merge([$bulkStatus], $cleanIds));
            $cnt = count($cleanIds);
            log_audit('Bulk Admission Update', "Updated {$cnt} applications to {$bulkStatus}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', "Updated {$cnt} application(s) to {$bulkStatus}.");
        }
        header("Location: " . admin_url('admissions.php'));
        exit;
    }

    if ($postAction === 'enroll_student') {
        $admId = (int)($_POST['id'] ?? 0);
        if ($admId > 0) {
            $admStmt = $pdo->prepare("SELECT * FROM admissions WHERE id = :id LIMIT 1");
            $admStmt->execute([':id' => $admId]);
            $adm = $admStmt->fetch();
            if ($adm) {
                $exists = $pdo->prepare("SELECT id, roll_no FROM students WHERE admission_id = :aid LIMIT 1");
                $exists->execute([':aid' => $admId]);
                $already = $exists->fetch();
                if ($already) {
                    set_flash('success', 'Already enrolled under Roll No ' . $already['roll_no']);
                } else {
                    $rollNo = 'NIC-' . date('Y') . '-S' . str_pad((string)$admId, 4, '0', STR_PAD_LEFT);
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
                        log_audit('Student Enrolled', "Enrolled admission #{$admId} as {$rollNo}", $_SESSION['admin_id'], $_SESSION['admin_username']);
                        set_flash('success', "Student enrolled under Roll No {$rollNo}.");
                    } catch (Throwable $e) {
                        $pdo->rollBack();
                        set_flash('error', 'Could not enroll student. Check if Roll No already exists.');
                    }
                }
            }
        }
        header("Location: " . admin_url('admissions.php'));
        exit;
    }

    if ($postAction === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $pdo->prepare("DELETE FROM admissions WHERE id = :id")->execute([':id' => $delId]);
            log_audit('Admission Deleted', "Deleted admission ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Admission application record removed.');
        }
        header("Location: " . admin_url('admissions.php'));
        exit;
    }
}

$countTotal = (int)$pdo->query("SELECT COUNT(*) FROM admissions")->fetchColumn();
$countPending = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'Pending'")->fetchColumn();
$countContacted = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'Contacted'")->fetchColumn();
$countVerified = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'Verified'")->fetchColumn();
$countAdmitted = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'Admitted'")->fetchColumn();
$countRejected = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'Rejected'")->fetchColumn();

require_once __DIR__ . '/includes/header.php';

$filterClass = trim($_GET['class'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');
$search = trim($_GET['q'] ?? '');

$query = "SELECT * FROM admissions WHERE 1=1";
$params = [];

if ($filterClass !== '') {
    $query .= " AND class_applied = :cls";
    $params[':cls'] = $filterClass;
}
if ($filterStatus !== '') {
    $query .= " AND status = :st";
    $params[':st'] = $filterStatus;
}
if ($search !== '') {
    $query .= " AND (student_name LIKE :q1 OR phone LIKE :q2 OR registration_no LIKE :q3 OR father_name LIKE :q4)";
    $like = '%' . $search . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}

$query .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$admissions = $stmt->fetchAll();

$distinctClasses = $pdo->query("SELECT DISTINCT class_applied FROM admissions WHERE class_applied IS NOT NULL AND class_applied != ''")->fetchAll(PDO::FETCH_COLUMN);
$enrolledMap = [];
foreach ($pdo->query("SELECT admission_id, roll_no FROM students WHERE admission_id IS NOT NULL")->fetchAll() as $enRow) {
    $enrolledMap[(int)$enRow['admission_id']] = $enRow['roll_no'];
}
?>

<div class="admin-filter-tabs">
  <a href="<?= e(admin_url('admissions.php')) ?>" class="admin-tab-btn <?= $filterStatus === '' ? 'active' : '' ?>">
    <span>All</span>
    <span class="admin-tab-badge"><?= $countTotal ?></span>
  </a>
  <a href="<?= e(admin_url('admissions.php?status=Pending')) ?>" class="admin-tab-btn <?= ($filterStatus === 'Pending') ? 'active' : '' ?>">
    <span>Pending</span>
    <span class="admin-tab-badge"><?= $countPending ?></span>
  </a>
  <a href="<?= e(admin_url('admissions.php?status=Contacted')) ?>" class="admin-tab-btn <?= ($filterStatus === 'Contacted') ? 'active' : '' ?>">
    <span>Contacted</span>
    <span class="admin-tab-badge"><?= $countContacted ?></span>
  </a>
  <a href="<?= e(admin_url('admissions.php?status=Verified')) ?>" class="admin-tab-btn <?= ($filterStatus === 'Verified') ? 'active' : '' ?>">
    <span>Verified</span>
    <span class="admin-tab-badge"><?= $countVerified ?></span>
  </a>
  <a href="<?= e(admin_url('admissions.php?status=Admitted')) ?>" class="admin-tab-btn <?= ($filterStatus === 'Admitted') ? 'active' : '' ?>">
    <span>Admitted</span>
    <span class="admin-tab-badge"><?= $countAdmitted ?></span>
  </a>
  <a href="<?= e(admin_url('admissions.php?status=Rejected')) ?>" class="admin-tab-btn <?= ($filterStatus === 'Rejected') ? 'active' : '' ?>">
    <span>Rejected</span>
    <span class="admin-tab-badge"><?= $countRejected ?></span>
  </a>
</div>

<div class="admin-card">
  <div class="admin-card-header">
    <div>
      <h3 class="admin-card-title">Admissions Desk (Session 2026-27)</h3>
      <p style="font-size: 0.85rem; color: var(--admin-text-muted); margin-top: 2px;">
        Pre-registrations for Nursery to Class 12 (Science, Commerce, Arts).
      </p>
    </div>

    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
      <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('walkinCreateModal').classList.add('active')">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Walk-In Registration
      </button>
      <a href="<?= e(admin_url('crm.php')) ?>" class="btn btn-secondary btn-sm">CRM Pipeline</a>
      <a href="<?= e(admin_url('admissions.php?export=csv')) ?>" class="btn btn-secondary btn-sm">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Export CSV
      </a>
    </div>
  </div>

  <div style="padding: 16px 20px; border-bottom: 1px solid var(--admin-border); background: var(--admin-bg);">
    <form action="<?= e(admin_url('admissions.php')) ?>" method="GET" class="inline-form" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; width: 100%;">
      <?php if ($filterStatus !== ''): ?>
        <input type="hidden" name="status" value="<?= e($filterStatus) ?>">
      <?php endif; ?>

      <div style="flex: 1; min-width: 200px;">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search student, phone, or reg code" class="input-styled">
      </div>

      <div style="min-width: 200px;">
        <select name="class" class="input-styled" onchange="this.form.submit()">
          <option value="">All Classes & Streams</option>
          <?php foreach ($distinctClasses as $dc): ?>
            <option value="<?= e($dc) ?>" <?= ($filterClass === $dc) ? 'selected' : '' ?>><?= e($dc) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="display: flex; gap: 8px;">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <?php if ($search !== '' || $filterClass !== ''): ?>
          <a href="<?= e(admin_url('admissions.php' . ($filterStatus !== '' ? '?status=' . urlencode($filterStatus) : ''))) ?>" class="btn btn-secondary btn-sm">Clear</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <form id="bulkAdmForm" method="POST" action="<?= e(admin_url('admissions.php')) ?>" style="padding: 10px 20px; border-bottom: 1px solid var(--admin-border); background: #FFFDF8; display: none; align-items: center; gap: 10px; flex-wrap: wrap;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="bulk_status">
    <span style="font-size: 0.84rem; font-weight: 600;" id="bulkSelectedCount">0 selected</span>
    <select name="bulk_status" class="input-styled" style="max-width: 190px;">
      <option value="Contacted">Mark Contacted</option>
      <option value="Verified">Mark Verified</option>
      <option value="Admitted">Mark Admitted</option>
      <option value="Rejected">Mark Rejected</option>
      <option value="Pending">Mark Pending</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Apply Bulk Stage</button>
  </form>

  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th style="width: 34px;"><input type="checkbox" id="selectAllAdm" aria-label="Select all admissions"></th>
          <th>Reg No &amp; Source</th>
          <th>Student &amp; Guardian</th>
          <th>Phone</th>
          <th>Class / Stream</th>
          <th>CRM Priority &amp; Counselor</th>
          <th>Status</th>
          <th>Date</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($admissions)): ?>
          <tr>
            <td colspan="9" style="text-align: center; padding: 32px; color: var(--admin-text-muted);">
              No admission applications matched the current filter.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($admissions as $adm):
            $cleanPhone = preg_replace('/\D/', '', $adm['phone']);
            $waMsg = urlencode("Hello " . $adm['student_name'] . ", this is regarding your admission application (" . $adm['registration_no'] . ") for " . $adm['class_applied'] . " at Nishad Inter College, Basti.");
            $admPayload = json_encode($adm, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            $prioClass = 'prio-' . strtolower($adm['priority'] ?? 'normal');
            $enrolledRoll = $enrolledMap[(int)$adm['id']] ?? null;
          ?>
            <tr>
              <td>
                <input type="checkbox" class="adm-row-cb" name="selected_ids[]" value="<?= (int)$adm['id'] ?>" form="bulkAdmForm" aria-label="Select <?= e($adm['student_name']) ?>">
              </td>
              <td>
                <span style="font-family: var(--font-mono); font-size: 0.82rem; color: var(--admin-accent); background: var(--admin-accent-soft); padding: 3px 8px; border-radius: 4px; font-variant-numeric: tabular-nums;">
                  <?= e($adm['registration_no']) ?>
                </span>
                <div style="font-size: 0.72rem; color: var(--admin-text-muted); margin-top: 4px;"><?= e($adm['lead_source'] ?? 'Online Form') ?></div>
              </td>
              <td>
                <div style="font-weight: 500;"><?= e($adm['student_name']) ?></div>
                <?php if (!empty($adm['father_name'])): ?>
                  <div style="font-size: 0.78rem; color: var(--admin-text-muted);">C/o <?= e($adm['father_name']) ?></div>
                <?php endif; ?>
                <?php if (!empty($adm['address'])): ?>
                  <div style="font-size: 0.75rem; color: var(--admin-text-muted);"><?= e($adm['address']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <div style="display: flex; align-items: center; gap: 6px; font-variant-numeric: tabular-nums;">
                  <a href="tel:<?= e($cleanPhone) ?>"><?= e($adm['phone']) ?></a>
                  <a href="https://wa.me/91<?= e($cleanPhone) ?>?text=<?= e($waMsg) ?>" target="_blank" rel="noopener noreferrer" class="btn-action-sm btn-whatsapp-chat" title="Chat on WhatsApp">WA</a>
                </div>
              </td>
              <td>
                <div><?= e($adm['class_applied']) ?></div>
                <div style="font-size: 0.75rem; color: var(--admin-text-muted);"><?= e($adm['transport_mode'] ?? 'Day Scholar') ?><?php if (!empty($adm['percentage'])): ?> · <?= e($adm['percentage']) ?><?php endif; ?></div>
              </td>
              <td>
                <span class="prio-badge <?= e($prioClass) ?>"><?= e($adm['priority'] ?? 'Normal') ?></span>
                <?php if (!empty($adm['counselor_name'])): ?>
                  <div style="font-size: 0.75rem; color: var(--admin-text-secondary); margin-top: 3px;"><?= e($adm['counselor_name']) ?></div>
                <?php endif; ?>
                <?php if (!empty($adm['next_followup'])): ?>
                  <div style="font-size: 0.72rem; color: var(--admin-accent); font-family: var(--font-mono);">Next: <?= e($adm['next_followup']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge-status <?= e(strtolower($adm['status'])) ?>"><?= e($adm['status']) ?></span>
                <?php if ($enrolledRoll): ?>
                  <div style="font-size: 0.72rem; color: var(--admin-positive); font-family: var(--font-mono); margin-top: 3px;"><?= e($enrolledRoll) ?></div>
                <?php endif; ?>
              </td>
              <td style="white-space: nowrap; color: var(--admin-text-muted); font-variant-numeric: tabular-nums; font-size: 0.8rem;">
                <?= format_date($adm['created_at'], 'd M Y') ?>
              </td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 6px;">
                  <button type="button" class="btn-action-sm btn-view js-view-adm" data-adm="<?= e($admPayload) ?>">View</button>
                  <button type="button" class="btn-action-sm btn-edit js-status-adm" data-adm="<?= e($admPayload) ?>">Stage</button>
                  <?php if (!$enrolledRoll && $adm['status'] !== 'Rejected'): ?>
                    <form method="POST" action="<?= e(admin_url('admissions.php')) ?>" class="inline-form" data-confirm="Enroll <?= e($adm['student_name']) ?> directly into Student Directory?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="enroll_student">
                      <input type="hidden" name="id" value="<?= (int)$adm['id'] ?>">
                      <button type="submit" class="btn-action-sm" style="background: rgba(20, 83, 45, 0.1); color: #14532D;">Enroll</button>
                    </form>
                  <?php endif; ?>
                  <form method="POST" action="<?= e(admin_url('admissions.php')) ?>" class="inline-form" data-confirm="Remove admission record for <?= e($adm['student_name']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$adm['id'] ?>">
                    <button type="submit" class="btn-action-sm btn-delete">Del</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Application Details Modal -->
<div id="detailsViewModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="dtlStudentName">
  <div class="modal-window" style="max-width: 580px;">
    <button type="button" class="modal-close-icon" onclick="closeDetailsModal()" aria-label="Close">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>

    <div style="margin-bottom: 16px;">
      <h3 style="font-size: 1.2rem; font-weight: 600;" id="dtlStudentName">Student Profile</h3>
      <p style="font-size: 0.84rem; color: var(--admin-text-muted); font-family: var(--font-mono);" id="dtlRegNo"></p>
    </div>

    <div class="modal-detail-grid">
      <div class="modal-detail-item">
        <span class="modal-detail-label">Father's / Guardian's Name</span>
        <span class="modal-detail-val" id="dtlFatherName">-</span>
      </div>
      <div class="modal-detail-item">
        <span class="modal-detail-label">Date of Birth / Gender</span>
        <span class="modal-detail-val" id="dtlDobGender">-</span>
      </div>
      <div class="modal-detail-item">
        <span class="modal-detail-label">Class / Stream</span>
        <span class="modal-detail-val" id="dtlClass">-</span>
      </div>
      <div class="modal-detail-item">
        <span class="modal-detail-label">Transport Mode</span>
        <span class="modal-detail-val" id="dtlTransport">-</span>
      </div>
      <div class="modal-detail-item">
        <span class="modal-detail-label">Mobile Number</span>
        <span class="modal-detail-val" id="dtlPhone">-</span>
      </div>
      <div class="modal-detail-item">
        <span class="modal-detail-label">Email</span>
        <span class="modal-detail-val" id="dtlEmail">-</span>
      </div>
      <div class="modal-detail-item">
        <span class="modal-detail-label">Previous School</span>
        <span class="modal-detail-val" id="dtlSchool">-</span>
      </div>
      <div class="modal-detail-item">
        <span class="modal-detail-label">Previous Marks</span>
        <span class="modal-detail-val" id="dtlPct">-</span>
      </div>
    </div>

    <div style="margin-bottom: 16px;">
      <span class="modal-detail-label">Residential Address</span>
      <p style="font-size: 0.88rem; color: var(--admin-text); margin-top: 4px;" id="dtlAddress">-</p>
    </div>

    <div style="margin-bottom: 20px;">
      <span class="modal-detail-label">Staff Notes</span>
      <p style="font-size: 0.88rem; color: var(--admin-text); margin-top: 4px; background: var(--admin-bg); padding: 10px 12px; border-radius: 8px; border: 1px solid var(--admin-border);" id="dtlNotes">No notes added.</p>
    </div>

    <div style="display: flex; gap: 10px; justify-content: flex-end;">
      <a href="#" id="dtlWhatsAppBtn" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">WhatsApp Chat</a>
      <button type="button" class="btn btn-primary btn-sm" onclick="closeDetailsModal(); openStatusModal(window.currentModalAdm);">Update Status</button>
    </div>
  </div>
</div>

<!-- Update Status Modal -->
<div id="statusUpdateModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalStudentName">
  <div class="modal-window" style="max-width: 460px;">
    <button type="button" class="modal-close-icon" onclick="closeStatusModal()" aria-label="Close">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>

    <h3 style="font-size: 1.15rem; font-weight: 600; margin-bottom: 4px;" id="modalStudentName">Update Status</h3>
    <p style="font-size: 0.84rem; color: var(--admin-text-muted); margin-bottom: 16px;" id="modalRegCode"></p>

    <form method="POST" action="<?= e(admin_url('admissions.php')) ?>" style="padding: 0;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_status">
      <input type="hidden" name="id" id="modalAdmId">

      <div class="admin-form-group">
        <label for="modalSelectStatus">Application Status</label>
        <select id="modalSelectStatus" name="status" class="input-styled" required>
          <option value="Pending">Pending (New Submission)</option>
          <option value="Contacted">Contacted (Spoke with Parent)</option>
          <option value="Verified">Verified (Documents Received)</option>
          <option value="Admitted">Admitted (Fee Paid & Enrolled)</option>
          <option value="Rejected">Rejected</option>
        </select>
      </div>

      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
        <div class="admin-form-group">
          <label for="modalPriority">Lead Priority</label>
          <select id="modalPriority" name="priority" class="input-styled">
            <option value="Normal">Normal</option>
            <option value="Warm">Warm</option>
            <option value="Hot">Hot</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="modalFollowup">Next Follow-Up Date</label>
          <input type="date" id="modalFollowup" name="next_followup" class="input-styled">
        </div>
      </div>

      <div class="admin-form-group">
        <label for="modalCounselor">Assigned Counselor</label>
        <input type="text" id="modalCounselor" name="counselor_name" class="input-styled" placeholder="e.g. Admissions Desk">
      </div>

      <div class="admin-form-group">
        <label for="modalAdminNotes">Internal Staff Notes</label>
        <textarea id="modalAdminNotes" name="admin_notes" rows="3" class="input-styled" placeholder="Record counseling call or document verification notes"></textarea>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;">Save Stage &amp; CRM Details</button>
    </form>
  </div>
</div>

<!-- Walk-In / Desk Admission Modal -->
<div id="walkinCreateModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="walkinModalTitle">
  <div class="modal-window" style="max-width: 620px;">
    <button type="button" class="modal-close-icon" onclick="document.getElementById('walkinCreateModal').classList.remove('active')" aria-label="Close">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
    <h3 id="walkinModalTitle" style="font-size: 1.15rem; font-weight: 600; margin-bottom: 4px;">New Walk-In / Phone Admission Entry</h3>
    <p style="font-size: 0.84rem; color: var(--admin-text-muted); margin-bottom: 16px;">Registers an offline campus inquiry or phone registration directly into the CRM pipeline.</p>
    <form method="POST" action="<?= e(admin_url('admissions.php')) ?>" style="padding: 0;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_walkin">
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
        <div class="admin-form-group">
          <label>Student Name *</label>
          <input type="text" name="student_name" required class="input-styled" placeholder="Full Name">
        </div>
        <div class="admin-form-group">
          <label>Father's / Guardian's Name</label>
          <input type="text" name="father_name" class="input-styled" placeholder="Guardian Name">
        </div>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
        <div class="admin-form-group">
          <label>Mobile Phone *</label>
          <input type="text" name="phone" required class="input-styled" placeholder="10-digit phone">
        </div>
        <div class="admin-form-group">
          <label>Class / Stream Applied *</label>
          <input type="text" name="class_applied" required class="input-styled" placeholder="e.g. Class 11 Science (PCM)">
        </div>
      </div>
      <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px;">
        <div class="admin-form-group">
          <label>Lead Source</label>
          <select name="lead_source" class="input-styled">
            <option value="Walk-in Desk">Walk-in Desk</option>
            <option value="Phone Call">Phone Call</option>
            <option value="WhatsApp">WhatsApp</option>
            <option value="Reference">Parent Reference</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label>Priority</label>
          <select name="priority" class="input-styled">
            <option value="Warm">Warm</option>
            <option value="Hot">Hot</option>
            <option value="Normal">Normal</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label>Initial Stage</label>
          <select name="status" class="input-styled">
            <option value="Contacted">Contacted</option>
            <option value="Pending">Pending</option>
            <option value="Verified">Verified</option>
          </select>
        </div>
      </div>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
        <div class="admin-form-group">
          <label>Transport Mode</label>
          <select name="transport_mode" class="input-styled">
            <option value="Day Scholar">Day Scholar</option>
            <option value="College Bus">College Bus</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label>Next Follow-Up Date</label>
          <input type="date" name="next_followup" class="input-styled">
        </div>
      </div>
      <div class="admin-form-group">
        <label>Address / Village / Mohalla</label>
        <input type="text" name="address" class="input-styled" placeholder="Basti / nearby area">
      </div>
      <div class="admin-form-group">
        <label>Desk / Counseling Notes</label>
        <textarea name="admin_notes" rows="2" class="input-styled" placeholder="Documents seen, scholarship eligibility, parent request..."></textarea>
      </div>
      <button type="submit" class="btn btn-primary" style="width: 100%;">Register Walk-In Lead</button>
    </form>
  </div>
</div>

<script>
window.currentModalAdm = null;

function viewDetailsModal(adm) {
  window.currentModalAdm = adm;
  document.getElementById('dtlStudentName').textContent = adm.student_name || '';
  document.getElementById('dtlRegNo').textContent = 'Registration: ' + (adm.registration_no || '') + ' · ' + (adm.lead_source || 'Online Form');
  document.getElementById('dtlFatherName').textContent = adm.father_name || 'Not specified';
  document.getElementById('dtlDobGender').textContent = (adm.dob || 'DOB N/A') + ' · ' + (adm.gender || 'N/A');
  document.getElementById('dtlClass').textContent = adm.class_applied || '-';
  document.getElementById('dtlTransport').textContent = adm.transport_mode || 'Day Scholar';
  document.getElementById('dtlPhone').textContent = adm.phone || '-';
  document.getElementById('dtlEmail').textContent = adm.email || 'Not provided';
  document.getElementById('dtlSchool').textContent = adm.previous_school || 'Not specified';
  document.getElementById('dtlPct').textContent = adm.percentage || 'Not specified';
  document.getElementById('dtlAddress').textContent = adm.address || 'Not provided';
  document.getElementById('dtlNotes').textContent = adm.admin_notes || 'No staff notes recorded.';

  const cleanPhone = (adm.phone || '').replace(/\D/g, '');
  const waMsg = encodeURIComponent("Hello " + adm.student_name + ", regarding your admission application (" + adm.registration_no + ") at Nishad Inter College, Basti.");
  document.getElementById('dtlWhatsAppBtn').href = "https://wa.me/91" + cleanPhone + "?text=" + waMsg;

  document.getElementById('detailsViewModal').classList.add('active');
}

function closeDetailsModal() {
  document.getElementById('detailsViewModal').classList.remove('active');
}

function openStatusModal(adm) {
  if (!adm) return;
  document.getElementById('modalAdmId').value = adm.id;
  document.getElementById('modalStudentName').textContent = 'Update Stage: ' + adm.student_name;
  document.getElementById('modalRegCode').textContent = adm.registration_no + ' · ' + adm.class_applied;
  document.getElementById('modalSelectStatus').value = adm.status || 'Pending';
  document.getElementById('modalPriority').value = adm.priority || 'Normal';
  document.getElementById('modalFollowup').value = adm.next_followup || '';
  document.getElementById('modalCounselor').value = adm.counselor_name || '';
  document.getElementById('modalAdminNotes').value = adm.admin_notes || '';
  document.getElementById('statusUpdateModal').classList.add('active');
}

function closeStatusModal() {
  document.getElementById('statusUpdateModal').classList.remove('active');
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.js-view-adm').forEach(btn => {
    btn.addEventListener('click', () => {
      viewDetailsModal(JSON.parse(btn.getAttribute('data-adm')));
    });
  });

  document.querySelectorAll('.js-status-adm').forEach(btn => {
    btn.addEventListener('click', () => {
      openStatusModal(JSON.parse(btn.getAttribute('data-adm')));
    });
  });

  const bulkForm = document.getElementById('bulkAdmForm');
  const bulkCount = document.getElementById('bulkSelectedCount');
  const selectAll = document.getElementById('selectAllAdm');
  const rowCbs = Array.from(document.querySelectorAll('.adm-row-cb'));

  function syncBulkBar() {
    const checked = rowCbs.filter(c => c.checked).length;
    if (bulkForm) bulkForm.style.display = checked > 0 ? 'flex' : 'none';
    if (bulkCount) bulkCount.textContent = checked + ' selected';
  }

  if (selectAll) {
    selectAll.addEventListener('change', () => {
      rowCbs.forEach(c => { c.checked = selectAll.checked; });
      syncBulkBar();
    });
  }
  rowCbs.forEach(cb => cb.addEventListener('change', syncBulkBar));

  ['detailsViewModal', 'statusUpdateModal', 'walkinCreateModal'].forEach(id => {
    const modal = document.getElementById(id);
    if (modal) {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.classList.remove('active');
      });
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeDetailsModal();
      closeStatusModal();
      const wk = document.getElementById('walkinCreateModal');
      if (wk) wk.classList.remove('active');
    }
  });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
