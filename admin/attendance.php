<?php
/**
 * Daily Student Attendance Register & Summary
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
if (function_exists('ensure_crm_schema')) {
    ensure_crm_schema($pdo);
}

$selectedDate = trim($_GET['date'] ?? $_POST['attendance_date'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
    $selectedDate = date('Y-m-d');
}
$selectedClass = trim($_GET['class'] ?? $_POST['class_filter'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_attendance') {
    $statuses = $_POST['att_status'] ?? [];
    $remarks = $_POST['att_remarks'] ?? [];
    $markedBy = $_SESSION['admin_username'] ?? 'admin';
    $allowedAtt = ['Present', 'Absent', 'Late', 'Leave'];

    $stmt = $pdo->prepare(
        "INSERT INTO student_attendance (student_id, attendance_date, status, remarks, marked_by)
         VALUES (:sid, :dt, :st, :rm, :mb)
         ON DUPLICATE KEY UPDATE status = :st2, remarks = :rm2, marked_by = :mb2"
    );

    $savedCount = 0;
    if (is_array($statuses)) {
        foreach ($statuses as $stuIdRaw => $stVal) {
            $sid = (int)$stuIdRaw;
            $stClean = in_array($stVal, $allowedAtt, true) ? $stVal : 'Present';
            $rmClean = mb_substr(trim((string)($remarks[$stuIdRaw] ?? '')), 0, 190);
            if ($sid > 0) {
                $stmt->execute([
                    ':sid' => $sid, ':dt' => $selectedDate, ':st' => $stClean, ':rm' => $rmClean, ':mb' => $markedBy,
                    ':st2' => $stClean, ':rm2' => $rmClean, ':mb2' => $markedBy,
                ]);
                $savedCount++;
            }
        }
    }

    log_audit('Attendance Marked', "Saved {$savedCount} attendance entries for {$selectedDate}", $_SESSION['admin_id'], $_SESSION['admin_username']);
    set_flash('success', "Attendance saved for {$savedCount} students on {$selectedDate}.");
    header('Location: ' . admin_url('attendance.php?date=' . urlencode($selectedDate) . ($selectedClass !== '' ? '&class=' . urlencode($selectedClass) : '')));
    exit;
}

$classes = $pdo->query("SELECT DISTINCT class_name FROM students WHERE status = 'Active' ORDER BY class_name")->fetchAll(PDO::FETCH_COLUMN);

$where = "s.status = 'Active'";
$params = [':att_dt' => $selectedDate];
if ($selectedClass !== '') {
    $where .= " AND s.class_name = :cn";
    $params[':cn'] = $selectedClass;
}

$stuStmt = $pdo->prepare(
    "SELECT s.id, s.roll_no, s.student_name, s.class_name, s.section, a.status AS att_status, a.remarks
     FROM students s
     LEFT JOIN student_attendance a ON (a.student_id = s.id AND a.attendance_date = :att_dt)
     WHERE {$where}
     ORDER BY s.class_name ASC, s.student_name ASC"
);
$stuStmt->execute($params);
$roster = $stuStmt->fetchAll();

// Today's summary metrics
$sumStmt = $pdo->prepare("SELECT status, COUNT(*) AS cnt FROM student_attendance WHERE attendance_date = :dt GROUP BY status");
$sumStmt->execute([':dt' => $selectedDate]);
$attCounts = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Leave' => 0];
foreach ($sumStmt->fetchAll() as $sr) {
    if (isset($attCounts[$sr['status']])) $attCounts[$sr['status']] = (int)$sr['cnt'];
}

$adminPageTitle = "Daily Attendance Register";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-stats-grid-4">
  <div class="admin-stat-card"><div><div class="admin-stat-val" style="color:var(--admin-positive);"><?= $attCounts['Present'] ?></div><div class="admin-stat-label">Present (<?= e(format_date($selectedDate, 'd M')) ?>)</div></div></div>
  <div class="admin-stat-card"><div><div class="admin-stat-val" style="color:var(--admin-negative);"><?= $attCounts['Absent'] ?></div><div class="admin-stat-label">Absent</div></div></div>
  <div class="admin-stat-card"><div><div class="admin-stat-val" style="color:var(--admin-warning);"><?= $attCounts['Late'] ?></div><div class="admin-stat-label">Late Arrivals</div></div></div>
  <div class="admin-stat-card"><div><div class="admin-stat-val"><?= $attCounts['Leave'] ?></div><div class="admin-stat-label">On Leave</div></div></div>
</div>

<div class="admin-card">
  <div class="admin-card-header">
    <div>
      <h3 class="admin-card-title">Mark Student Attendance</h3>
      <p style="font-size:0.82rem;color:var(--admin-text-muted);margin-top:2px;">Filter by date and class, mark Present/Absent/Late/Leave, and save.</p>
    </div>

    <form method="GET" action="<?= e(admin_url('attendance.php')) ?>" class="inline-form" style="display:flex;gap:8px;flex-wrap:wrap;">
      <input type="date" name="date" value="<?= e($selectedDate) ?>" class="input-styled" style="width:155px;" onchange="this.form.submit()">
      <select name="class" class="input-styled" style="width:200px;" onchange="this.form.submit()">
        <option value="">All Classes</option>
        <?php foreach ($classes as $cl): ?>
          <option value="<?= e($cl) ?>" <?= $selectedClass === $cl ? 'selected' : '' ?>><?= e($cl) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <?php if (empty($roster)): ?>
    <div style="padding:36px;text-align:center;color:var(--admin-text-muted);">
      No active enrolled students found. Enroll students in <a href="<?= e(admin_url('students.php')) ?>">Student Directory</a> first.
    </div>
  <?php else: ?>
    <form method="POST" action="<?= e(admin_url('attendance.php')) ?>" style="padding:0;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_attendance">
      <input type="hidden" name="attendance_date" value="<?= e($selectedDate) ?>">
      <input type="hidden" name="class_filter" value="<?= e($selectedClass) ?>">

      <div style="padding:12px 20px;background:var(--admin-bg);border-bottom:1px solid var(--admin-border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <button type="button" class="btn btn-secondary btn-sm" id="btnMarkAllPresent">Mark All Present</button>
        <button type="submit" class="btn btn-primary btn-sm">Save Attendance (<?= count($roster) ?>)</button>
      </div>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr><th>Roll No</th><th>Student</th><th>Class</th><th>Attendance Status</th><th>Remarks</th></tr>
          </thead>
          <tbody>
            <?php foreach ($roster as $st):
              $cur = $st['att_status'] ?: 'Present';
            ?>
              <tr>
                <td style="font-family:var(--font-mono);font-size:0.78rem;color:var(--admin-accent);"><?= e($st['roll_no']) ?></td>
                <td><strong><?= e($st['student_name']) ?></strong></td>
                <td style="font-size:0.84rem;"><?= e($st['class_name']) ?> (<?= e($st['section']) ?>)</td>
                <td>
                  <div class="att-pill-group">
                    <?php foreach (['Present', 'Absent', 'Late', 'Leave'] as $opt): ?>
                      <label>
                        <input type="radio" class="js-att-radio" name="att_status[<?= (int)$st['id'] ?>]" value="<?= e($opt) ?>" <?= $cur === $opt ? 'checked' : '' ?>>
                        <span><?= e($opt) ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </td>
                <td><input type="text" name="att_remarks[<?= (int)$st['id'] ?>]" value="<?= e($st['remarks'] ?? '') ?>" class="input-styled" placeholder="Optional note" style="min-width:140px;"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </form>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const btnAll = document.getElementById('btnMarkAllPresent');
  if (btnAll) {
    btnAll.addEventListener('click', () => {
      document.querySelectorAll('.js-att-radio[value="Present"]').forEach(r => { r.checked = true; });
    });
  }
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
