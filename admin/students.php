<?php
/**
 * Master Enrolled Student Directory, Roster & Digital ID Card Printer
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
if (function_exists('ensure_crm_schema')) {
    ensure_crm_schema($pdo);
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=students-roster-' . date('Y-m-d') . '.csv');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Roll No', 'Student Name', 'Father Name', 'Class', 'Stream', 'Section', 'Phone', 'Transport', 'Scholarship %', 'Annual Fee', 'Status', 'Admitted Date']);
    $rows = $pdo->query("SELECT id, roll_no, student_name, father_name, class_name, stream, section, phone, transport_mode, scholarship_pct, annual_fee, status, admitted_date FROM students ORDER BY id DESC")->fetchAll(PDO::FETCH_NUM);
    foreach ($rows as $row) {
        fputcsv($out, array_map('csv_safe_cell', $row));
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_student') {
        $id = (int)($_POST['id'] ?? 0);
        $name = mb_substr(trim($_POST['student_name'] ?? ''), 0, 150);
        $father = mb_substr(trim($_POST['father_name'] ?? ''), 0, 150);
        $mother = mb_substr(trim($_POST['mother_name'] ?? ''), 0, 150);
        $dob = trim($_POST['dob'] ?? '');
        $dobVal = ($dob !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) ? $dob : null;
        $gender = in_array($_POST['gender'] ?? '', ['Male', 'Female', 'Other', 'Not Specified'], true) ? $_POST['gender'] : 'Not Specified';
        $phone = preg_replace('/\s+/', '', trim($_POST['phone'] ?? ''));
        $email = mb_substr(trim($_POST['email'] ?? ''), 0, 100);
        $class = mb_substr(trim($_POST['class_name'] ?? ''), 0, 100);
        $stream = mb_substr(trim($_POST['stream'] ?? 'General'), 0, 60);
        $section = mb_substr(trim($_POST['section'] ?? 'A'), 0, 10);
        $transport = in_array($_POST['transport_mode'] ?? '', ['Day Scholar', 'College Bus', 'Hostel'], true) ? $_POST['transport_mode'] : 'Day Scholar';
        $address = mb_substr(trim($_POST['address'] ?? ''), 0, 400);
        $schPct = max(0, min(100, (int)($_POST['scholarship_pct'] ?? 0)));
        $annualFee = max(0, (float)($_POST['annual_fee'] ?? 7800));
        $status = in_array($_POST['status'] ?? '', ['Active', 'Suspended', 'TC Issued', 'Alumni'], true) ? $_POST['status'] : 'Active';

        if ($name === '' || $class === '' || !preg_match('/^[6-9]\d{9}$/', $phone)) {
            set_flash('error', 'Student Name, Class, and valid 10-digit Mobile are required.');
            header('Location: ' . admin_url('students.php'));
            exit;
        }

        if ($id > 0) {
            $pdo->prepare("UPDATE students SET student_name=:sn, father_name=:fn, mother_name=:mn, dob=:dob, gender=:gn, phone=:ph, email=:em, class_name=:cl, stream=:st, section=:sec, transport_mode=:tr, address=:ad, scholarship_pct=:sp, annual_fee=:af, status=:status WHERE id=:id")
                ->execute([
                    ':sn' => $name, ':fn' => $father, ':mn' => $mother, ':dob' => $dobVal, ':gn' => $gender,
                    ':ph' => $phone, ':em' => $email, ':cl' => $class, ':st' => $stream, ':sec' => $section,
                    ':tr' => $transport, ':ad' => $address, ':sp' => $schPct, ':af' => $annualFee, ':status' => $status, ':id' => $id
                ]);
            log_audit('Student Updated', "Updated student record #{$id} ({$name})", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Student record updated.');
        } else {
            $rollNo = 'NIC-2026-S' . random_int(1000, 9999);
            $pdo->prepare("INSERT INTO students (roll_no, student_name, father_name, mother_name, dob, gender, phone, email, class_name, stream, section, transport_mode, address, scholarship_pct, annual_fee, status, admitted_date) VALUES (:rn, :sn, :fn, :mn, :dob, :gn, :ph, :em, :cl, :st, :sec, :tr, :ad, :sp, :af, :status, CURDATE())")
                ->execute([
                    ':rn' => $rollNo, ':sn' => $name, ':fn' => $father, ':mn' => $mother, ':dob' => $dobVal, ':gn' => $gender,
                    ':ph' => $phone, ':em' => $email, ':cl' => $class, ':st' => $stream, ':sec' => $section,
                    ':tr' => $transport, ':ad' => $address, ':sp' => $schPct, ':af' => $annualFee, ':status' => $status
                ]);
            log_audit('Student Enrolled', "Added new student {$rollNo} ({$name})", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', "Student enrolled under Roll No {$rollNo}.");
        }
        header('Location: ' . admin_url('students.php'));
        exit;
    }

    if ($action === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $pdo->prepare("DELETE FROM students WHERE id = :id")->execute([':id' => $delId]);
            log_audit('Student Deleted', "Deleted student ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Student record removed.');
        }
        header('Location: ' . admin_url('students.php'));
        exit;
    }
}

$filterStatus = trim($_GET['status'] ?? '');
$search = trim($_GET['q'] ?? '');
$where = "1=1";
$params = [];
if ($filterStatus !== '' && in_array($filterStatus, ['Active', 'Suspended', 'TC Issued', 'Alumni'], true)) {
    $where .= " AND s.status = :st";
    $params[':st'] = $filterStatus;
}
if ($search !== '') {
    $where .= " AND (s.student_name LIKE :q1 OR s.roll_no LIKE :q2 OR s.phone LIKE :q3 OR s.class_name LIKE :q4)";
    $like = '%' . $search . '%';
    $params[':q1'] = $like; $params[':q2'] = $like; $params[':q3'] = $like; $params[':q4'] = $like;
}

$stmt = $pdo->prepare(
    "SELECT s.*, COALESCE((SELECT SUM(net_amount) FROM fee_payments fp WHERE fp.student_id = s.id), 0) AS paid_total
     FROM students s
     WHERE {$where}
     ORDER BY s.id DESC"
);
$stmt->execute($params);
$students = $stmt->fetchAll();

$totalActive = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = 'Active'")->fetchColumn();
$collegeName = get_setting('college_name', 'Nishad Inter College');

$adminPageTitle = "Student Directory & Roster";
require_once __DIR__ . '/includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
  <div class="admin-filter-tabs" style="margin-bottom:0;">
    <a href="<?= e(admin_url('students.php')) ?>" class="admin-tab-btn <?= $filterStatus === '' ? 'active' : '' ?>">All (<?= count($students) ?>)</a>
    <a href="<?= e(admin_url('students.php?status=Active')) ?>" class="admin-tab-btn <?= $filterStatus === 'Active' ? 'active' : '' ?>">Active (<?= $totalActive ?>)</a>
    <a href="<?= e(admin_url('students.php?status=TC+Issued')) ?>" class="admin-tab-btn <?= $filterStatus === 'TC Issued' ? 'active' : '' ?>">TC Issued</a>
    <a href="<?= e(admin_url('students.php?status=Alumni')) ?>" class="admin-tab-btn <?= $filterStatus === 'Alumni' ? 'active' : '' ?>">Alumni</a>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <button type="button" class="btn btn-primary btn-sm" id="btnAddStudent">+ Enroll New Student</button>
    <a href="<?= e(admin_url('students.php?export=csv')) ?>" class="btn btn-secondary btn-sm">Export Roster CSV</a>
  </div>
</div>

<div class="admin-card">
  <div class="admin-card-header">
    <div>
      <h3 class="admin-card-title">Student Master Registry</h3>
      <p style="font-size:0.82rem;color:var(--admin-text-muted);margin-top:2px;">Enrolled learners with fee ledger balance, section placement, and printable ID cards.</p>
    </div>
    <form method="GET" action="<?= e(admin_url('students.php')) ?>" class="inline-form" style="display:flex;gap:8px;">
      <?php if ($filterStatus !== ''): ?><input type="hidden" name="status" value="<?= e($filterStatus) ?>"><?php endif; ?>
      <input type="text" name="q" value="<?= e($search) ?>" class="input-styled" placeholder="Search roll, name, class" style="width:220px;">
      <button type="submit" class="btn btn-secondary btn-sm">Search</button>
    </form>
  </div>

  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Roll No</th>
          <th>Student &amp; Guardian</th>
          <th>Class / Sec</th>
          <th>Phone</th>
          <th>Fee Paid / Annual</th>
          <th>Status</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($students)): ?>
          <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--admin-text-muted);">No enrolled students yet. Click "+ Enroll New Student" or enroll any applicant directly from CRM / Admissions Desk.</td></tr>
        <?php else: ?>
          <?php foreach ($students as $st):
            $stJson = json_encode($st, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
          ?>
            <tr>
              <td style="font-family:var(--font-mono);font-size:0.8rem;color:var(--admin-accent);"><?= e($st['roll_no']) ?></td>
              <td>
                <div style="font-weight:600;"><?= e($st['student_name']) ?></div>
                <div style="font-size:0.76rem;color:var(--admin-text-muted);">C/o <?= e($st['father_name'] ?: '-') ?> · <?= e($st['transport_mode']) ?></div>
              </td>
              <td>
                <div><?= e($st['class_name']) ?></div>
                <div style="font-size:0.76rem;color:var(--admin-text-muted);">Sec <?= e($st['section']) ?> · <?= e($st['stream']) ?></div>
              </td>
              <td style="font-variant-numeric:tabular-nums;"><a href="tel:<?= e(preg_replace('/\D/', '', $st['phone'])) ?>"><?= e($st['phone']) ?></a></td>
              <td style="font-family:var(--font-mono);font-size:0.82rem;">
                <span style="color:var(--admin-positive);font-weight:600;">₹<?= number_format((float)$st['paid_total'], 0) ?></span>
                / ₹<?= number_format((float)$st['annual_fee'], 0) ?>
                <?php if ((int)$st['scholarship_pct'] > 0): ?>
                  <div style="font-size:0.72rem;color:var(--admin-accent);"><?= (int)$st['scholarship_pct'] ?>% Waiver</div>
                <?php endif; ?>
              </td>
              <td><span class="badge-status <?= $st['status'] === 'Active' ? 'verified' : 'pending' ?>"><?= e($st['status']) ?></span></td>
              <td style="text-align:right;">
                <div style="display:inline-flex;gap:5px;flex-wrap:wrap;justify-content:flex-end;">
                  <button type="button" class="btn-action-sm btn-view js-idcard" data-stu="<?= e($stJson) ?>">ID Card</button>
                  <a href="<?= e(admin_url('fees.php?student_id=' . (int)$st['id'])) ?>" class="btn-action-sm btn-whatsapp-chat">Collect Fee</a>
                  <button type="button" class="btn-action-sm btn-edit js-edit-stu" data-stu="<?= e($stJson) ?>">Edit</button>
                  <form method="POST" action="<?= e(admin_url('students.php')) ?>" class="inline-form" data-confirm="Delete student <?= e($st['student_name']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$st['id'] ?>">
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

<!-- Add/Edit Student Modal -->
<div id="studentFormModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="stuModalTitle">
  <div class="modal-window" style="max-width:580px;">
    <button type="button" class="modal-close-icon" onclick="closeStuModal()" aria-label="Close">✕</button>
    <h3 id="stuModalTitle" style="font-size:1.2rem;margin-bottom:14px;">Enroll New Student</h3>

    <form method="POST" action="<?= e(admin_url('students.php')) ?>" style="padding:0;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_student">
      <input type="hidden" name="id" id="stuId" value="0">

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="admin-form-group">
          <label for="stuName">Student Name *</label>
          <input type="text" id="stuName" name="student_name" class="input-styled" required>
        </div>
        <div class="admin-form-group">
          <label for="stuPhone">Parent Mobile (10 digits) *</label>
          <input type="tel" id="stuPhone" name="phone" class="input-styled" pattern="[6-9][0-9]{9}" maxlength="10" required>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="admin-form-group">
          <label for="stuFather">Father's Name</label>
          <input type="text" id="stuFather" name="father_name" class="input-styled">
        </div>
        <div class="admin-form-group">
          <label for="stuMother">Mother's Name</label>
          <input type="text" id="stuMother" name="mother_name" class="input-styled">
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1.3fr 0.8fr 0.6fr;gap:12px;">
        <div class="admin-form-group">
          <label for="stuClass">Class *</label>
          <select id="stuClass" name="class_name" class="input-styled" required>
            <option value="">Select Class</option>
            <option value="Pre-Primary (Nursery/LKG/UKG)">Pre-Primary</option>
            <option value="Primary Wing (Class 1 to 5)">Primary (1-5)</option>
            <option value="Middle Wing (Class 6 to 8)">Middle (6-8)</option>
            <option value="High School (Class 9 & 10)">High School (9-10)</option>
            <option value="Class 11 Science PCM">Class 11 Science PCM</option>
            <option value="Class 11 Science PCB">Class 11 Science PCB</option>
            <option value="Class 11 Commerce">Class 11 Commerce</option>
            <option value="Class 11 Arts">Class 11 Arts</option>
            <option value="Class 12 Science PCM">Class 12 Science PCM</option>
            <option value="Class 12 Science PCB">Class 12 Science PCB</option>
            <option value="Class 12 Commerce">Class 12 Commerce</option>
            <option value="Class 12 Arts">Class 12 Arts</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="stuStream">Stream</label>
          <select id="stuStream" name="stream" class="input-styled">
            <option value="General">General</option>
            <option value="Science">Science</option>
            <option value="Commerce">Commerce</option>
            <option value="Arts">Arts</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="stuSec">Section</label>
          <input type="text" id="stuSec" name="section" class="input-styled" value="A" maxlength="10">
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
        <div class="admin-form-group">
          <label for="stuDob">Date of Birth</label>
          <input type="date" id="stuDob" name="dob" class="input-styled">
        </div>
        <div class="admin-form-group">
          <label for="stuGender">Gender</label>
          <select id="stuGender" name="gender" class="input-styled">
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            <option value="Other">Other</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="stuTransport">Transport</label>
          <select id="stuTransport" name="transport_mode" class="input-styled">
            <option value="Day Scholar">Day Scholar</option>
            <option value="College Bus">College Bus</option>
            <option value="Hostel">Hostel</option>
          </select>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
        <div class="admin-form-group">
          <label for="stuSchPct">Scholarship (%)</label>
          <input type="number" id="stuSchPct" name="scholarship_pct" class="input-styled" min="0" max="100" value="0">
        </div>
        <div class="admin-form-group">
          <label for="stuFee">Annual Fee (Rs.)</label>
          <input type="number" id="stuFee" name="annual_fee" class="input-styled" min="0" step="50" value="7800">
        </div>
        <div class="admin-form-group">
          <label for="stuStatus">Status</label>
          <select id="stuStatus" name="status" class="input-styled">
            <option value="Active">Active</option>
            <option value="Suspended">Suspended</option>
            <option value="TC Issued">TC Issued</option>
            <option value="Alumni">Alumni</option>
          </select>
        </div>
      </div>

      <div class="admin-form-group">
        <label for="stuAddress">Address</label>
        <input type="text" id="stuAddress" name="address" class="input-styled">
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Save Student Record</button>
    </form>
  </div>
</div>

<!-- Printable Digital Student ID Card Modal -->
<div id="idCardModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="idStudentName">
  <div class="modal-window" style="max-width:440px;">
    <button type="button" class="modal-close-icon no-print" onclick="closeIdModal()" aria-label="Close">✕</button>
    <div style="border:1px solid var(--admin-border);border-radius:12px;overflow:hidden;margin-bottom:16px;">
      <div style="background:#1A365D;color:#FFFFFF;padding:18px 20px;">
        <div style="font-size:0.75rem;letter-spacing:0.04em;opacity:0.85;"><?= e($collegeName) ?></div>
        <div style="font-family:var(--font-serif);font-size:1.25rem;margin-top:2px;">Official Student Identity Card</div>
      </div>
      <div style="padding:20px;background:#FFFFFF;">
        <h4 id="idStudentName" style="font-size:1.2rem;margin-bottom:4px;color:var(--admin-text);"></h4>
        <div id="idRollNo" style="font-family:var(--font-mono);color:var(--admin-accent);font-weight:600;margin-bottom:14px;"></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:0.85rem;">
          <div><div style="color:var(--admin-text-muted);font-size:0.74rem;">Guardian</div><strong id="idFather"></strong></div>
          <div><div style="color:var(--admin-text-muted);font-size:0.74rem;">Class / Sec</div><strong id="idClassSec"></strong></div>
          <div><div style="color:var(--admin-text-muted);font-size:0.74rem;">Mobile</div><strong id="idPhone"></strong></div>
          <div><div style="color:var(--admin-text-muted);font-size:0.74rem;">Transport</div><strong id="idTransport"></strong></div>
        </div>
        <div style="margin-top:16px;padding-top:12px;border-top:1px solid var(--admin-border);font-size:0.76rem;color:var(--admin-text-muted);">
          Vidya Nagar, Civil Lines, District Basti (U.P.) - 272001 · Session 2026-27
        </div>
      </div>
    </div>
    <button type="button" class="btn btn-primary no-print" style="width:100%;" onclick="window.print()">Print Student ID Card</button>
  </div>
</div>

<script>
function closeStuModal() { document.getElementById('studentFormModal').classList.remove('active'); }
function closeIdModal() { document.getElementById('idCardModal').classList.remove('active'); }

document.addEventListener('DOMContentLoaded', () => {
  const stuModal = document.getElementById('studentFormModal');
  const idModal = document.getElementById('idCardModal');

  document.getElementById('btnAddStudent').addEventListener('click', () => {
    document.getElementById('stuModalTitle').textContent = 'Enroll New Student';
    document.getElementById('stuId').value = '0';
    stuModal.querySelector('form').reset();
    document.getElementById('stuSec').value = 'A';
    document.getElementById('stuFee').value = '7800';
    stuModal.classList.add('active');
  });

  document.querySelectorAll('.js-edit-stu').forEach(btn => {
    btn.addEventListener('click', () => {
      const s = JSON.parse(btn.getAttribute('data-stu'));
      document.getElementById('stuModalTitle').textContent = 'Edit Student: ' + (s.roll_no || '');
      document.getElementById('stuId').value = s.id || 0;
      document.getElementById('stuName').value = s.student_name || '';
      document.getElementById('stuPhone').value = s.phone || '';
      document.getElementById('stuFather').value = s.father_name || '';
      document.getElementById('stuMother').value = s.mother_name || '';
      document.getElementById('stuClass').value = s.class_name || '';
      document.getElementById('stuStream').value = s.stream || 'General';
      document.getElementById('stuSec').value = s.section || 'A';
      document.getElementById('stuDob').value = s.dob || '';
      document.getElementById('stuGender').value = s.gender || 'Male';
      document.getElementById('stuTransport').value = s.transport_mode || 'Day Scholar';
      document.getElementById('stuSchPct').value = s.scholarship_pct || 0;
      document.getElementById('stuFee').value = s.annual_fee || 7800;
      document.getElementById('stuStatus').value = s.status || 'Active';
      document.getElementById('stuAddress').value = s.address || '';
      stuModal.classList.add('active');
    });
  });

  document.querySelectorAll('.js-idcard').forEach(btn => {
    btn.addEventListener('click', () => {
      const s = JSON.parse(btn.getAttribute('data-stu'));
      document.getElementById('idStudentName').textContent = s.student_name || '';
      document.getElementById('idRollNo').textContent = s.roll_no || '';
      document.getElementById('idFather').textContent = s.father_name || '—';
      document.getElementById('idClassSec').textContent = (s.class_name || '') + ' (' + (s.section || 'A') + ')';
      document.getElementById('idPhone').textContent = s.phone || '';
      document.getElementById('idTransport').textContent = s.transport_mode || 'Day Scholar';
      idModal.classList.add('active');
    });
  });

  [stuModal, idModal].forEach(m => m.addEventListener('click', e => { if (e.target === m) m.classList.remove('active'); }));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeStuModal(); closeIdModal(); } });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
