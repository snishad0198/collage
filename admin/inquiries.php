<?php
/**
 * Contact Inquiries Inbox
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
if (function_exists('ensure_crm_schema')) {
    ensure_crm_schema($pdo);
}

// Export Inquiries CSV safely
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=inquiries-export-' . date('Y-m-d') . '.csv');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Date', 'Name', 'Phone', 'Email', 'Subject', 'Message', 'Status']);
    $rows = $pdo->query("SELECT id, created_at, name, phone, email, subject, message, status FROM inquiries ORDER BY id DESC")->fetchAll(PDO::FETCH_NUM);
    foreach ($rows as $r) {
        fputcsv($output, array_map('csv_safe_cell', $r));
    }
    fclose($output);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        if ($postAction === 'mark_read') {
            $pdo->prepare("UPDATE inquiries SET status = 'read' WHERE id = :id")->execute([':id' => $id]);
            set_flash('success', 'Inquiry marked as read.');
        } elseif ($postAction === 'mark_replied') {
            $pdo->prepare("UPDATE inquiries SET status = 'replied' WHERE id = :id")->execute([':id' => $id]);
            set_flash('success', 'Inquiry marked as replied.');
        } elseif ($postAction === 'convert_to_lead') {
            $inqStmt = $pdo->prepare("SELECT * FROM inquiries WHERE id = :id LIMIT 1");
            $inqStmt->execute([':id' => $id]);
            $inq = $inqStmt->fetch();
            if ($inq) {
                $regNo = 'NIC-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $notes = "Converted from Inquiry #{$id} [" . ($inq['subject'] ?? 'General') . "]: " . ($inq['message'] ?? '');
                $pdo->beginTransaction();
                try {
                    $pdo->prepare("INSERT INTO admissions (registration_no, student_name, father_name, phone, email, class_applied, status, lead_source, priority, counselor_name, admin_notes) VALUES (:rn, :sn, '', :ph, :em, :cl, 'Contacted', 'Contact Inquiry', 'Warm', :cn, :an)")
                        ->execute([
                            ':rn' => $regNo,
                            ':sn' => $inq['name'],
                            ':ph' => $inq['phone'],
                            ':em' => $inq['email'] ?? '',
                            ':cl' => 'General Inquiry',
                            ':cn' => $_SESSION['admin_username'] ?? 'admin',
                            ':an' => $notes,
                        ]);
                    $newAdmId = (int)$pdo->lastInsertId();
                    $pdo->prepare("UPDATE inquiries SET status = 'replied' WHERE id = :id")->execute([':id' => $id]);
                    $pdo->prepare("INSERT INTO crm_activities (lead_type, lead_id, activity_type, summary, details, priority, counselor_name, created_by) VALUES ('admission', :lid, 'Stage Change', :sm, :dt, 'Warm', :cn, :cb)")
                        ->execute([
                            ':lid' => $newAdmId,
                            ':sm' => "Converted inquiry #{$id} into CRM lead {$regNo}",
                            ':dt' => $notes,
                            ':cn' => $_SESSION['admin_username'] ?? 'admin',
                            ':cb' => $_SESSION['admin_username'] ?? 'admin',
                        ]);
                    $pdo->commit();
                    log_audit('Inquiry Converted to CRM Lead', "Inquiry #{$id} -> {$regNo}", $_SESSION['admin_id'], $_SESSION['admin_username']);
                    set_flash('success', "Inquiry converted to Admission CRM Lead ({$regNo}).");
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    set_flash('error', 'Could not convert inquiry to CRM lead.');
                }
            }
        } elseif ($postAction === 'delete') {
            $pdo->prepare("DELETE FROM inquiries WHERE id = :id")->execute([':id' => $id]);
            log_audit('Inquiry Deleted', "Deleted inquiry ID {$id}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'Inquiry removed.');
        }
    }
    header("Location: " . admin_url('inquiries.php'));
    exit;
}

$filterStatus = trim($_GET['status'] ?? '');
$countAll = (int)$pdo->query("SELECT COUNT(*) FROM inquiries")->fetchColumn();
$countUnread = (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'unread'")->fetchColumn();
$countRead = (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'read'")->fetchColumn();
$countReplied = (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'replied'")->fetchColumn();

if (in_array($filterStatus, ['unread', 'read', 'replied'], true)) {
    $inqStmt = $pdo->prepare("SELECT * FROM inquiries WHERE status = :st ORDER BY created_at DESC");
    $inqStmt->execute([':st' => $filterStatus]);
    $inquiries = $inqStmt->fetchAll();
} else {
    $filterStatus = '';
    $inquiries = $pdo->query("SELECT * FROM inquiries ORDER BY created_at DESC")->fetchAll();
}

$adminPageTitle = "Contact Inquiries";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-filter-tabs">
  <a href="<?= e(admin_url('inquiries.php')) ?>" class="admin-tab-btn <?= $filterStatus === '' ? 'active' : '' ?>">
    <span>All Messages</span>
    <span class="admin-tab-badge"><?= $countAll ?></span>
  </a>
  <a href="<?= e(admin_url('inquiries.php?status=unread')) ?>" class="admin-tab-btn <?= $filterStatus === 'unread' ? 'active' : '' ?>">
    <span>Unread</span>
    <span class="admin-tab-badge"><?= $countUnread ?></span>
  </a>
  <a href="<?= e(admin_url('inquiries.php?status=read')) ?>" class="admin-tab-btn <?= $filterStatus === 'read' ? 'active' : '' ?>">
    <span>Read</span>
    <span class="admin-tab-badge"><?= $countRead ?></span>
  </a>
  <a href="<?= e(admin_url('inquiries.php?status=replied')) ?>" class="admin-tab-btn <?= $filterStatus === 'replied' ? 'active' : '' ?>">
    <span>Replied</span>
    <span class="admin-tab-badge"><?= $countReplied ?></span>
  </a>
</div>

<div class="admin-card">
  <div class="admin-card-header">
    <div>
      <h3 class="admin-card-title">Contact Form Messages (<?= count($inquiries) ?>)</h3>
      <p style="font-size: 0.84rem; color: var(--admin-text-muted); margin-top: 2px;">Public inquiries from the Contact &amp; Campus Desk forms — convert directly into Admission CRM leads.</p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
      <input type="text" id="tableSearchInput" placeholder="Search messages..." class="input-styled" style="width: 210px;">
      <a href="<?= e(admin_url('inquiries.php?export=csv')) ?>" class="btn btn-secondary btn-sm">Export CSV</a>
    </div>
  </div>

  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Sender</th>
          <th>Subject</th>
          <th>Message</th>
          <th>Status</th>
          <th style="text-align: right;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($inquiries)): ?>
          <tr>
            <td colspan="6" style="text-align: center; padding: 32px; color: var(--admin-text-muted);">
              No inquiries received yet.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($inquiries as $inq):
            $cleanInqPhone = preg_replace('/\D/', '', $inq['phone']);
            $inqWaMsg = urlencode("Hello " . $inq['name'] . ", regarding your inquiry on Nishad Inter College portal: ");
          ?>
            <tr>
              <td style="white-space: nowrap; color: var(--admin-text-muted); font-variant-numeric: tabular-nums; font-size: 0.8rem;">
                <?= format_date($inq['created_at'], 'd M Y') ?>
              </td>
              <td>
                <div style="font-weight: 500;"><?= e($inq['name']) ?></div>
                <div style="font-size: 0.78rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;">
                  <a href="tel:<?= e($cleanInqPhone) ?>"><?= e($inq['phone']) ?></a>
                  <?php if (!empty($inq['email'])): ?>
                    · <?= e($inq['email']) ?>
                  <?php endif; ?>
                </div>
              </td>
              <td style="font-weight: 500;"><?= e($inq['subject']) ?></td>
              <td>
                <p style="font-size: 0.84rem; color: var(--admin-text-secondary); max-width: 320px; line-height: 1.45;">
                  <?= nl2br(e($inq['message'])) ?>
                </p>
              </td>
              <td>
                <span class="badge-status <?= ($inq['status'] === 'unread') ? 'pending' : 'verified' ?>">
                  <?= e(ucfirst($inq['status'])) ?>
                </span>
              </td>
              <td style="text-align: right;">
                <div style="display: inline-flex; gap: 6px; align-items: center;">
                  <a href="https://wa.me/91<?= e($cleanInqPhone) ?>?text=<?= e($inqWaMsg) ?>" target="_blank" rel="noopener noreferrer" class="btn-action-sm btn-whatsapp-chat">WhatsApp</a>
                  <form method="POST" action="<?= e(admin_url('inquiries.php')) ?>" class="inline-form" data-confirm="Promote inquiry from <?= e($inq['name']) ?> into the Admissions CRM Pipeline?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="convert_to_lead">
                    <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>">
                    <button type="submit" class="btn-action-sm" style="background: rgba(20, 83, 45, 0.1); color: #14532D;">To Lead</button>
                  </form>
                  <?php if ($inq['status'] === 'unread'): ?>
                    <form method="POST" action="<?= e(admin_url('inquiries.php')) ?>" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="mark_read">
                      <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>">
                      <button type="submit" class="btn-action-sm btn-edit">Read</button>
                    </form>
                  <?php elseif ($inq['status'] === 'read'): ?>
                    <form method="POST" action="<?= e(admin_url('inquiries.php')) ?>" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="mark_replied">
                      <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>">
                      <button type="submit" class="btn-action-sm btn-view">Replied</button>
                    </form>
                  <?php endif; ?>
                  <form method="POST" action="<?= e(admin_url('inquiries.php')) ?>" class="inline-form" data-confirm="Delete message from <?= e($inq['name']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$inq['id'] ?>">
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

<?php
require_once __DIR__ . '/includes/footer.php';
?>
