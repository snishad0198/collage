<?php
/**
 * Fee Collection Ledger, Scholarship Waiver & Receipt Generator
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
    header('Content-Disposition: attachment; filename=fee-ledger-' . date('Y-m-d') . '.csv');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Receipt No', 'Student/Payer', 'Class', 'Fee Type', 'Month/Term', 'Gross (Rs)', 'Discount (Rs)', 'Net Paid (Rs)', 'Mode', 'Reference', 'Collected By', 'Paid At']);
    $rows = $pdo->query("SELECT receipt_no, payer_name, class_name, fee_type, fee_month, amount, discount, net_amount, payment_mode, reference_no, collected_by, paid_at FROM fee_payments ORDER BY id DESC")->fetchAll(PDO::FETCH_NUM);
    foreach ($rows as $row) {
        fputcsv($out, array_map('csv_safe_cell', $row));
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'collect_fee') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $payerName = mb_substr(trim($_POST['payer_name'] ?? ''), 0, 150);
        $className = mb_substr(trim($_POST['class_name'] ?? ''), 0, 100);
        $feeType = mb_substr(trim($_POST['fee_type'] ?? 'Monthly Tuition'), 0, 80);
        $feeMonth = mb_substr(trim($_POST['fee_month'] ?? date('F Y')), 0, 50);
        $amount = max(0, (float)($_POST['amount'] ?? 0));
        $discount = max(0, min($amount, (float)($_POST['discount'] ?? 0)));
        $net = round($amount - $discount, 2);
        $mode = in_array($_POST['payment_mode'] ?? '', ['Cash', 'UPI', 'Bank Transfer', 'Cheque', 'Card'], true) ? $_POST['payment_mode'] : 'Cash';
        $refNo = mb_substr(trim($_POST['reference_no'] ?? ''), 0, 80);
        $notes = mb_substr(trim($_POST['notes'] ?? ''), 0, 240);

        if ($studentId > 0) {
            $sRow = $pdo->prepare("SELECT student_name, class_name, admission_id FROM students WHERE id = :id LIMIT 1");
            $sRow->execute([':id' => $studentId]);
            $sData = $sRow->fetch();
            if ($sData) {
                $payerName = $sData['student_name'];
                $className = $sData['class_name'];
                $admLinkId = $sData['admission_id'] ?: null;
            }
        } else {
            $studentId = null;
            $admLinkId = null;
        }

        if ($payerName === '' || $net <= 0) {
            set_flash('error', 'Select a student or enter payer name with a valid fee amount (> 0).');
            header('Location: ' . admin_url('fees.php'));
            exit;
        }

        $receiptNo = 'NIC-RCP-' . date('Y') . '-' . random_int(1000, 9999);
        $pdo->prepare(
            "INSERT INTO fee_payments (receipt_no, student_id, admission_id, payer_name, class_name, fee_type, fee_month, amount, discount, net_amount, payment_mode, reference_no, notes, collected_by)
             VALUES (:rn, :sid, :aid, :pn, :cn, :ft, :fm, :am, :ds, :nt, :pm, :rf, :no, :cb)"
        )->execute([
            ':rn' => $receiptNo,
            ':sid' => $studentId ?: null,
            ':aid' => $admLinkId ?? null,
            ':pn' => $payerName,
            ':cn' => $className,
            ':ft' => $feeType,
            ':fm' => $feeMonth,
            ':am' => $amount,
            ':ds' => $discount,
            ':nt' => $net,
            ':pm' => $mode,
            ':rf' => $refNo,
            ':no' => $notes,
            ':cb' => $_SESSION['admin_username'] ?? 'admin',
        ]);

        if (!empty($admLinkId)) {
            $pdo->prepare("INSERT INTO crm_activities (lead_type, lead_id, activity_type, summary, details, created_by) VALUES ('admission', :lid, 'Payment', :sm, :dt, :cb)")
                ->execute([':lid' => $admLinkId, ':sm' => "Fee Paid ₹{$net} ({$receiptNo})", ':dt' => "{$feeType} · {$feeMonth} via {$mode}", ':cb' => $_SESSION['admin_username'] ?? 'admin']);
        }

        log_audit('Fee Collected', "Issued {$receiptNo} for {$payerName}: Rs. {$net}", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', "Receipt {$receiptNo} issued for ₹" . number_format($net, 2));
        header('Location: ' . admin_url('fees.php'));
        exit;
    }

    if ($action === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $pdo->prepare("DELETE FROM fee_payments WHERE id = :id")->execute([':id' => $delId]);
            log_audit('Fee Receipt Voided', "Deleted receipt ID {$delId}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Fee receipt deleted from ledger.');
        }
        header('Location: ' . admin_url('fees.php'));
        exit;
    }
}

$preStudentId = (int)($_GET['student_id'] ?? 0);
$studentsList = $pdo->query("SELECT id, roll_no, student_name, class_name, scholarship_pct FROM students WHERE status = 'Active' ORDER BY student_name ASC")->fetchAll();
$payments = $pdo->query("SELECT * FROM fee_payments ORDER BY paid_at DESC, id DESC LIMIT 150")->fetchAll();

$totalCollected = (float)$pdo->query("SELECT COALESCE(SUM(net_amount), 0) FROM fee_payments")->fetchColumn();
$monthCollected = (float)$pdo->query("SELECT COALESCE(SUM(net_amount), 0) FROM fee_payments WHERE YEAR(paid_at) = YEAR(CURDATE()) AND MONTH(paid_at) = MONTH(CURDATE())")->fetchColumn();
$todayCollected = (float)$pdo->query("SELECT COALESCE(SUM(net_amount), 0) FROM fee_payments WHERE paid_at >= CURDATE()")->fetchColumn();
$receiptCount = (int)$pdo->query("SELECT COUNT(*) FROM fee_payments")->fetchColumn();
$collegeName = get_setting('college_name', 'Nishad Inter College');

$adminPageTitle = "Fee Ledger & Receipts";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-stats-grid-4">
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val" style="color:var(--admin-positive);">₹<?= number_format($totalCollected, 0) ?></div>
      <div class="admin-stat-label">Total Fees Collected</div>
    </div>
  </div>
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val" style="color:var(--admin-accent);">₹<?= number_format($monthCollected, 0) ?></div>
      <div class="admin-stat-label">Collected This Month</div>
    </div>
  </div>
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val">₹<?= number_format($todayCollected, 0) ?></div>
      <div class="admin-stat-label">Collected Today</div>
    </div>
  </div>
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val"><?= $receiptCount ?></div>
      <div class="admin-stat-label">Receipts Issued</div>
    </div>
  </div>
</div>

<div class="admin-grid-2col" style="grid-template-columns: 0.95fr 1.35fr;">
  <!-- Collect Fee Form -->
  <div class="admin-card admin-card-pad">
    <h3 class="admin-card-title" style="margin-bottom:14px;">Collect Fee &amp; Issue Receipt</h3>
    <form method="POST" action="<?= e(admin_url('fees.php')) ?>" style="padding:0;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="collect_fee">

      <div class="admin-form-group">
        <label for="feeStudentId">Select Enrolled Student (Optional for Walk-In)</label>
        <select id="feeStudentId" name="student_id" class="input-styled">
          <option value="0">— Manual / Walk-In Applicant —</option>
          <?php foreach ($studentsList as $st): ?>
            <option value="<?= (int)$st['id'] ?>"
                    data-name="<?= e($st['student_name']) ?>"
                    data-class="<?= e($st['class_name']) ?>"
                    <?= ($preStudentId === (int)$st['id']) ? 'selected' : '' ?>>
              <?= e($st['roll_no']) ?> · <?= e($st['student_name']) ?> (<?= e($st['class_name']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="admin-form-group">
          <label for="feePayerName">Student / Payer Name *</label>
          <input type="text" id="feePayerName" name="payer_name" class="input-styled" required>
        </div>
        <div class="admin-form-group">
          <label for="feeClassName">Class / Stream</label>
          <input type="text" id="feeClassName" name="class_name" class="input-styled" placeholder="e.g. Class 11 Science">
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="admin-form-group">
          <label for="feeType">Fee Category</label>
          <select id="feeType" name="fee_type" class="input-styled">
            <option value="Monthly Tuition">Monthly Tuition</option>
            <option value="Admission & Registration">Admission &amp; Registration</option>
            <option value="Lab & Computer Fee">Lab &amp; Computer Fee</option>
            <option value="Examination Fee">Examination Fee</option>
            <option value="College Bus Transport">College Bus Transport</option>
            <option value="Hostel Fee">Hostel Fee</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="feeMonth">Month / Session</label>
          <input type="text" id="feeMonth" name="fee_month" class="input-styled" value="<?= e(date('F Y')) ?>">
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;">
        <div class="admin-form-group">
          <label for="feeAmount">Gross Amount (₹) *</label>
          <input type="number" id="feeAmount" name="amount" class="input-styled" min="1" step="10" value="650" required>
        </div>
        <div class="admin-form-group">
          <label for="feeDiscount">Waiver / Disc. (₹)</label>
          <input type="number" id="feeDiscount" name="discount" class="input-styled" min="0" step="10" value="0">
        </div>
        <div class="admin-form-group">
          <label for="feeNetPreview">Net Payable</label>
          <input type="text" id="feeNetPreview" class="input-styled" value="₹650" readonly style="font-weight:700;color:var(--admin-positive);">
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="admin-form-group">
          <label for="feeMode">Payment Mode</label>
          <select id="feeMode" name="payment_mode" class="input-styled">
            <option value="Cash">Cash Counter</option>
            <option value="UPI">UPI / QR</option>
            <option value="Bank Transfer">Bank NEFT / IMPS</option>
            <option value="Cheque">Cheque / DD</option>
            <option value="Card">Debit / Credit Card</option>
          </select>
        </div>
        <div class="admin-form-group">
          <label for="feeRef">UTR / Ref No</label>
          <input type="text" id="feeRef" name="reference_no" class="input-styled" placeholder="Optional UTR">
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Issue Fee Receipt</button>
    </form>
  </div>

  <!-- Fee Ledger Table -->
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Fee Receipts Ledger (<?= count($payments) ?>)</h3>
      <a href="<?= e(admin_url('fees.php?export=csv')) ?>" class="btn btn-secondary btn-sm">Export CSV</a>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>Receipt</th><th>Student &amp; Class</th><th>Fee Details</th><th>Paid</th><th>Mode</th><th style="text-align:right;">Actions</th></tr>
        </thead>
        <tbody>
          <?php if (empty($payments)): ?>
            <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--admin-text-muted);">No fee receipts recorded yet. Issue your first receipt using the form on the left.</td></tr>
          <?php else: ?>
            <?php foreach ($payments as $p):
              $pJson = json_encode($p, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            ?>
              <tr>
                <td style="font-family:var(--font-mono);font-size:0.78rem;color:var(--admin-accent);">
                  <?= e($p['receipt_no']) ?>
                  <div style="font-size:0.72rem;color:var(--admin-text-muted);"><?= e(format_date($p['paid_at'], 'd M Y')) ?></div>
                </td>
                <td>
                  <div style="font-weight:500;"><?= e($p['payer_name']) ?></div>
                  <div style="font-size:0.76rem;color:var(--admin-text-muted);"><?= e($p['class_name']) ?></div>
                </td>
                <td>
                  <div><?= e($p['fee_type']) ?></div>
                  <div style="font-size:0.74rem;color:var(--admin-text-muted);"><?= e($p['fee_month']) ?></div>
                </td>
                <td style="font-family:var(--font-mono);font-weight:600;color:var(--admin-positive);">₹<?= number_format((float)$p['net_amount'], 0) ?></td>
                <td><span class="badge-status verified"><?= e($p['payment_mode']) ?></span></td>
                <td style="text-align:right;">
                  <div style="display:inline-flex;gap:5px;">
                    <button type="button" class="btn-action-sm btn-view js-print-rcp" data-rcp="<?= e($pJson) ?>">Print</button>
                    <form method="POST" action="<?= e(admin_url('fees.php')) ?>" class="inline-form" data-confirm="Void receipt <?= e($p['receipt_no']) ?>?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                      <button type="submit" class="btn-action-sm btn-delete">Void</button>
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
</div>

<!-- Printable Receipt Modal -->
<div id="rcpModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="rcpHeading">
  <div class="modal-window" style="max-width:480px;">
    <button type="button" class="modal-close-icon no-print" onclick="document.getElementById('rcpModal').classList.remove('active')" aria-label="Close">✕</button>
    <div style="border:1px solid var(--admin-border);border-radius:10px;padding:24px;background:#FFFFFF;margin-bottom:16px;">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:1px solid var(--admin-border);padding-bottom:14px;margin-bottom:16px;">
        <div>
          <h4 id="rcpHeading" style="font-family:var(--font-serif);font-size:1.25rem;margin-bottom:2px;"><?= e($collegeName) ?></h4>
          <div style="font-size:0.78rem;color:var(--admin-text-muted);">Vidya Nagar, Civil Lines, Basti - 272001</div>
        </div>
        <span class="badge-status verified">Fee Receipt</span>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:0.86rem;margin-bottom:14px;">
        <div><span style="color:var(--admin-text-muted);font-size:0.75rem;display:block;">Receipt No</span><strong id="rNo" style="font-family:var(--font-mono);"></strong></div>
        <div><span style="color:var(--admin-text-muted);font-size:0.75rem;display:block;">Payment Date</span><strong id="rDate"></strong></div>
        <div><span style="color:var(--admin-text-muted);font-size:0.75rem;display:block;">Student Name</span><strong id="rName"></strong></div>
        <div><span style="color:var(--admin-text-muted);font-size:0.75rem;display:block;">Class</span><strong id="rClass"></strong></div>
        <div><span style="color:var(--admin-text-muted);font-size:0.75rem;display:block;">Fee Particulars</span><strong id="rType"></strong></div>
        <div><span style="color:var(--admin-text-muted);font-size:0.75rem;display:block;">Payment Mode</span><strong id="rMode"></strong></div>
      </div>
      <div style="background:var(--admin-bg);padding:12px 14px;border-radius:8px;display:flex;justify-content:space-between;align-items:center;">
        <span style="font-weight:600;">Total Net Paid</span>
        <strong id="rNet" style="font-size:1.2rem;font-family:var(--font-mono);color:var(--admin-positive);"></strong>
      </div>
    </div>
    <button type="button" class="btn btn-primary no-print" style="width:100%;" onclick="window.print()">Print Official Receipt</button>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const sel = document.getElementById('feeStudentId');
  const pName = document.getElementById('feePayerName');
  const pCls = document.getElementById('feeClassName');
  const amtEl = document.getElementById('feeAmount');
  const discEl = document.getElementById('feeDiscount');
  const netEl = document.getElementById('feeNetPreview');

  function syncStudentFields() {
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.value !== '0') {
      pName.value = opt.getAttribute('data-name') || '';
      pCls.value = opt.getAttribute('data-class') || '';
    }
  }
  sel.addEventListener('change', syncStudentFields);
  syncStudentFields();

  function calcNet() {
    const a = parseFloat(amtEl.value) || 0;
    const d = parseFloat(discEl.value) || 0;
    netEl.value = '₹' + Math.max(0, a - d).toFixed(0);
  }
  amtEl.addEventListener('input', calcNet);
  discEl.addEventListener('input', calcNet);

  const rcpModal = document.getElementById('rcpModal');
  document.querySelectorAll('.js-print-rcp').forEach(btn => {
    btn.addEventListener('click', () => {
      const r = JSON.parse(btn.getAttribute('data-rcp'));
      document.getElementById('rNo').textContent = r.receipt_no || '';
      document.getElementById('rDate').textContent = r.paid_at || '';
      document.getElementById('rName').textContent = r.payer_name || '';
      document.getElementById('rClass').textContent = r.class_name || '—';
      document.getElementById('rType').textContent = (r.fee_type || '') + ' (' + (r.fee_month || '') + ')';
      document.getElementById('rMode').textContent = (r.payment_mode || '') + (r.reference_no ? ' · ' + r.reference_no : '');
      document.getElementById('rNet').textContent = '₹' + Number(r.net_amount || 0).toFixed(2);
      rcpModal.classList.add('active');
    });
  });
  rcpModal.addEventListener('click', e => { if (e.target === rcpModal) rcpModal.classList.remove('active'); });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
