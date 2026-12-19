<?php
/**
 * Executive School CRM & Analytics Dashboard
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

$adminPageTitle = "Dashboard & CRM Overview";
require_once __DIR__ . '/includes/header.php';

$pdo = Database::getConnection();

// Telemetry Metrics
$liveViewers = (int)$pdo->query("SELECT COUNT(DISTINCT session_id) FROM analytics_visits WHERE last_seen >= (NOW() - INTERVAL 3 MINUTE)")->fetchColumn();
$totalViews = (int)$pdo->query("SELECT COUNT(*) FROM analytics_visits")->fetchColumn();
$viewsToday = (int)$pdo->query("SELECT COUNT(*) FROM analytics_visits WHERE created_at >= CURDATE()")->fetchColumn();
$uniqueViewers = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_hash) FROM analytics_visits")->fetchColumn();
$threatsTotal = (int)$pdo->query("SELECT COUNT(*) FROM security_threats")->fetchColumn();
$threatsToday = (int)$pdo->query("SELECT COUNT(*) FROM security_threats WHERE created_at >= CURDATE()")->fetchColumn();

// CRM & ERP Metrics
$totalAdmissions = (int)$pdo->query("SELECT COUNT(*) FROM admissions")->fetchColumn();
$pendingAdmissions = (int)$pdo->query("SELECT COUNT(*) FROM admissions WHERE status = 'Pending'")->fetchColumn();
$enrolledStudents = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = 'Active'")->fetchColumn();
$totalFees = (float)$pdo->query("SELECT COALESCE(SUM(net_amount), 0) FROM fee_payments")->fetchColumn();
$unreadInquiries = (int)$pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'unread'")->fetchColumn();

// Pipeline Stage Counts
$pipelineCounts = ['Pending' => 0, 'Contacted' => 0, 'Verified' => 0, 'Admitted' => 0, 'Rejected' => 0];
$pipeRows = $pdo->query("SELECT status, COUNT(*) AS cnt FROM admissions GROUP BY status")->fetchAll();
foreach ($pipeRows as $pr) {
    if (isset($pipelineCounts[$pr['status']])) {
        $pipelineCounts[$pr['status']] = (int)$pr['cnt'];
    }
}

// 7-Day Views & Leads Series for SVG Chart
$dailyStats = [];
for ($i = 6; $i >= 0; $i--) {
    $dKey = date('Y-m-d', strtotime("-{$i} days"));
    $dailyStats[$dKey] = ['label' => date('d M', strtotime($dKey)), 'views' => 0, 'leads' => 0];
}
$vRows = $pdo->query("SELECT DATE(created_at) AS d, COUNT(*) AS cnt FROM analytics_visits WHERE created_at >= (CURDATE() - INTERVAL 6 DAY) GROUP BY DATE(created_at)")->fetchAll();
foreach ($vRows as $vr) {
    if (isset($dailyStats[$vr['d']])) $dailyStats[$vr['d']]['views'] = (int)$vr['cnt'];
}
$lRows = $pdo->query("SELECT DATE(created_at) AS d, COUNT(*) AS cnt FROM admissions WHERE created_at >= (CURDATE() - INTERVAL 6 DAY) GROUP BY DATE(created_at)")->fetchAll();
foreach ($lRows as $lr) {
    if (isset($dailyStats[$lr['d']])) $dailyStats[$lr['d']]['leads'] = (int)$lr['cnt'];
}
$maxChartVal = max(1, max(array_column($dailyStats, 'views')));

// Upcoming Follow-Ups & Recent Security
$followups = $pdo->query("SELECT id, registration_no, student_name, phone, class_applied, status, priority, next_followup FROM admissions WHERE next_followup IS NOT NULL AND status NOT IN ('Admitted','Rejected') ORDER BY next_followup ASC LIMIT 6")->fetchAll();
$recentThreats = $pdo->query("SELECT id, ip_address, threat_type, severity, request_uri, created_at FROM security_threats ORDER BY id DESC LIMIT 5")->fetchAll();
$recentAdmissions = $pdo->query("SELECT id, registration_no, student_name, class_applied, phone, status, created_at FROM admissions ORDER BY created_at DESC LIMIT 6")->fetchAll();
$recentInquiries = $pdo->query("SELECT id, name, phone, subject, status, created_at FROM inquiries ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>

<!-- Row 1: Real-Time Analytics & Firewall Shield KPIs -->
<div class="admin-stats-grid-4">
  <a href="<?= e(admin_url('analytics.php')) ?>" class="admin-stat-card" style="text-decoration: none; color: inherit;">
    <div>
      <div class="live-badge-pill" style="margin-bottom: 6px;">
        <span class="live-badge-dot" aria-hidden="true"></span>
        Live Now
      </div>
      <div class="admin-stat-val" style="color: var(--admin-positive);"><?= $liveViewers ?></div>
      <div class="admin-stat-label">Active Viewers (3m)</div>
    </div>
    <div class="admin-stat-icon" style="color: var(--admin-positive);" aria-hidden="true">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
    </div>
  </a>

  <a href="<?= e(admin_url('analytics.php')) ?>" class="admin-stat-card" style="text-decoration: none; color: inherit;">
    <div>
      <div class="admin-stat-val"><?= number_format($totalViews) ?></div>
      <div class="admin-stat-label">Total Page Views · <?= $viewsToday ?> Today</div>
    </div>
    <div class="admin-stat-icon" aria-hidden="true">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
    </div>
  </a>

  <a href="<?= e(admin_url('analytics.php')) ?>" class="admin-stat-card" style="text-decoration: none; color: inherit;">
    <div>
      <div class="admin-stat-val"><?= number_format($uniqueViewers) ?></div>
      <div class="admin-stat-label">Unique Visitors</div>
    </div>
    <div class="admin-stat-icon" aria-hidden="true">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
    </div>
  </a>

  <a href="<?= e(admin_url('security.php')) ?>" class="admin-stat-card" style="text-decoration: none; color: inherit;">
    <div>
      <div class="admin-stat-val" style="color: <?= $threatsTotal > 0 ? 'var(--admin-negative)' : 'var(--admin-positive)' ?>;"><?= $threatsTotal ?></div>
      <div class="admin-stat-label">Threats Blocked · <?= $threatsToday ?> Today</div>
    </div>
    <div class="admin-stat-icon" style="color: var(--admin-accent);" aria-hidden="true">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
    </div>
  </a>
</div>

<!-- Row 2: School CRM & ERP KPIs -->
<div class="admin-stats-grid-4">
  <a href="<?= e(admin_url('admissions.php')) ?>" class="admin-stat-card" style="text-decoration: none; color: inherit;">
    <div>
      <div class="admin-stat-val"><?= $totalAdmissions ?></div>
      <div class="admin-stat-label">Admissions · <?= $pendingAdmissions ?> Pending</div>
    </div>
    <div class="admin-stat-icon" aria-hidden="true">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
    </div>
  </a>

  <a href="<?= e(admin_url('students.php')) ?>" class="admin-stat-card" style="text-decoration: none; color: inherit;">
    <div>
      <div class="admin-stat-val" style="color: var(--admin-accent);"><?= $enrolledStudents ?></div>
      <div class="admin-stat-label">Active Enrolled Students</div>
    </div>
    <div class="admin-stat-icon" aria-hidden="true">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
    </div>
  </a>

  <a href="<?= e(admin_url('fees.php')) ?>" class="admin-stat-card" style="text-decoration: none; color: inherit;">
    <div>
      <div class="admin-stat-val" style="color: var(--admin-positive);">₹<?= number_format($totalFees, 0) ?></div>
      <div class="admin-stat-label">Fee Revenue Collected</div>
    </div>
    <div class="admin-stat-icon" aria-hidden="true">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
    </div>
  </a>

  <a href="<?= e(admin_url('inquiries.php')) ?>" class="admin-stat-card" style="text-decoration: none; color: inherit;">
    <div>
      <div class="admin-stat-val" style="color: var(--admin-warning);"><?= $unreadInquiries ?></div>
      <div class="admin-stat-label">Unread Parent Inquiries</div>
    </div>
    <div class="admin-stat-icon" aria-hidden="true">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    </div>
  </a>
</div>

<div class="admin-card admin-card-pad">
  <div style="font-weight: 600; color: var(--admin-text); font-size: 0.92rem; margin-bottom: 12px;">
    Quick CRM &amp; Portal Actions
  </div>
  <div style="display: flex; gap: 10px; flex-wrap: wrap;">
    <a href="<?= e(admin_url('analytics.php')) ?>" class="btn btn-primary btn-sm">Live Visitor Analytics</a>
    <a href="<?= e(admin_url('crm.php')) ?>" class="btn btn-primary btn-sm">Lead Pipeline CRM</a>
    <a href="<?= e(admin_url('fees.php')) ?>" class="btn btn-secondary btn-sm">Collect Fee Receipt</a>
    <a href="<?= e(admin_url('attendance.php')) ?>" class="btn btn-secondary btn-sm">Mark Attendance</a>
    <a href="<?= e(admin_url('students.php')) ?>" class="btn btn-secondary btn-sm">Student Roster</a>
    <a href="<?= e(admin_url('notices.php?action=add')) ?>" class="btn btn-secondary btn-sm">Post Notice</a>
    <a href="<?= e(admin_url('security.php')) ?>" class="btn btn-secondary btn-sm">SQLi &amp; Firewall</a>
  </div>
</div>

<!-- 7-Day Traffic Chart & Pipeline Funnel -->
<div class="admin-grid-2col" style="margin-bottom: 20px;">
  <div class="admin-card admin-card-pad">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
      <h3 class="admin-card-title">7-Day Page Views Trend</h3>
      <a href="<?= e(admin_url('analytics.php')) ?>" class="btn-action-sm btn-view">Full Telemetry</a>
    </div>
    <div class="svg-chart-wrap">
      <svg viewBox="0 0 560 185" width="100%" height="185" role="img" aria-label="7-day page views bar chart">
        <?php
          $idx = 0;
          $barW = 46;
          $gap = 30;
          $startX = 24;
          $baseY = 148;
          $chartH = 115;
          foreach ($dailyStats as $day):
            $h = (int)round(($day['views'] / $maxChartVal) * $chartH);
            $h = max($h, $day['views'] > 0 ? 6 : 2);
            $x = $startX + $idx * ($barW + $gap);
            $y = $baseY - $h;
            $idx++;
        ?>
          <g>
            <rect x="<?= $x ?>" y="<?= $y ?>" width="<?= $barW ?>" height="<?= $h ?>" rx="4" fill="<?= $day['views'] > 0 ? '#1A365D' : '#E5E7EB' ?>"/>
            <text x="<?= $x + ($barW / 2) ?>" y="<?= max(14, $y - 6) ?>" text-anchor="middle" font-size="11" fill="#171717" font-family="JetBrains Mono, monospace"><?= (int)$day['views'] ?></text>
            <text x="<?= $x + ($barW / 2) ?>" y="170" text-anchor="middle" font-size="11" fill="#6E6E73" font-family="Instrument Sans, sans-serif"><?= e($day['label']) ?></text>
          </g>
        <?php endforeach; ?>
        <line x1="16" y1="<?= $baseY ?>" x2="544" y2="<?= $baseY ?>" stroke="rgba(23,23,23,0.12)" stroke-width="1"/>
      </svg>
    </div>
  </div>

  <div class="admin-card admin-card-pad">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
      <h3 class="admin-card-title">Admissions CRM Funnel</h3>
      <a href="<?= e(admin_url('crm.php')) ?>" class="btn-action-sm btn-edit">Open Pipeline</a>
    </div>
    <?php
      $maxPipe = max(1, $totalAdmissions);
      $pipeColors = ['Pending' => 'ochre', 'Contacted' => '', 'Verified' => 'positive', 'Admitted' => 'positive', 'Rejected' => 'danger'];
      foreach ($pipelineCounts as $stage => $cnt):
        $pct = round(($cnt / $maxPipe) * 100);
    ?>
      <div class="metric-bar-row">
        <div class="metric-bar-head">
          <span class="metric-bar-label"><?= e($stage) ?></span>
          <span class="metric-bar-val"><?= $cnt ?> (<?= $pct ?>%)</span>
        </div>
        <div class="metric-bar-track">
          <div class="metric-bar-fill <?= $pipeColors[$stage] ?>" style="width: <?= $pct ?>%;"></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Follow-Up Schedule & Recent Security Blocks -->
<div class="admin-grid-2col" style="margin-bottom: 20px;">
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Scheduled Counselor Follow-Ups</h3>
      <a href="<?= e(admin_url('crm.php')) ?>" class="btn-action-sm btn-view">CRM Queue</a>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>Applicant</th><th>Stage</th><th>Due Date</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php if (empty($followups)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--admin-text-muted);padding:24px;">No scheduled follow-up reminders. Assign dates inside Lead Pipeline CRM.</td></tr>
          <?php else: ?>
            <?php foreach ($followups as $fu):
              $cleanFuPhone = preg_replace('/\D/', '', $fu['phone']);
            ?>
              <tr>
                <td>
                  <div style="font-weight:500;"><?= e($fu['student_name']) ?></div>
                  <div style="font-size:0.76rem;color:var(--admin-text-muted);"><?= e($fu['class_applied']) ?></div>
                </td>
                <td><span class="badge-status <?= e(strtolower($fu['status'])) ?>"><?= e($fu['status']) ?></span></td>
                <td style="font-family:var(--font-mono);font-size:0.8rem;"><?= e(format_date($fu['next_followup'], 'd M Y')) ?></td>
                <td>
                  <a href="https://wa.me/91<?= e($cleanFuPhone) ?>" target="_blank" rel="noopener noreferrer" class="btn-action-sm btn-whatsapp-chat">WhatsApp</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">SQLi &amp; Application Shield Log</h3>
      <a href="<?= e(admin_url('security.php')) ?>" class="btn-action-sm btn-edit">Firewall</a>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>Threat</th><th>Severity</th><th>IP</th><th>When</th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentThreats)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--admin-positive);padding:24px;">All clear. Zero SQLi, XSS, or LFI probes detected.</td></tr>
          <?php else: ?>
            <?php foreach ($recentThreats as $rt): ?>
              <tr>
                <td>
                  <div style="font-weight:500;"><?= e($rt['threat_type']) ?></div>
                  <div style="font-size:0.74rem;color:var(--admin-text-muted);max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($rt['request_uri']) ?></div>
                </td>
                <td><span class="badge-status sev-<?= e(strtolower($rt['severity'])) ?>"><?= e($rt['severity']) ?></span></td>
                <td style="font-family:var(--font-mono);font-size:0.78rem;"><?= e($rt['ip_address']) ?></td>
                <td style="font-size:0.78rem;color:var(--admin-text-muted);"><?= e(format_date($rt['created_at'], 'd M H:i')) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Recent Admissions & Recent Inquiries -->
<div class="admin-grid-2col">
  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Recent Admission Registrations</h3>
      <a href="<?= e(admin_url('admissions.php')) ?>" class="btn-action-sm btn-edit">View All</a>
    </div>

    <?php if (empty($recentAdmissions)): ?>
      <p style="color: var(--admin-text-muted); padding: 20px;">No admissions submitted yet.</p>
    <?php else: ?>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Student</th>
              <th>Class</th>
              <th>Phone</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentAdmissions as $adm):
              $cleanAdmPhone = preg_replace('/\D/', '', $adm['phone']);
              $admWaMsg = urlencode("Hello " . $adm['student_name'] . ", regarding your admission (" . $adm['registration_no'] . ") at Nishad Inter College:");
            ?>
              <tr>
                <td>
                  <div style="font-weight: 500;"><?= e($adm['student_name']) ?></div>
                  <div style="font-size: 0.76rem; color: var(--admin-text-muted); font-family: var(--font-mono);"><?= e($adm['registration_no']) ?></div>
                </td>
                <td><?= e($adm['class_applied']) ?></td>
                <td>
                  <a href="tel:<?= e($cleanAdmPhone) ?>" style="font-variant-numeric: tabular-nums;"><?= e($adm['phone']) ?></a>
                  <a href="https://wa.me/91<?= e($cleanAdmPhone) ?>?text=<?= e($admWaMsg) ?>" target="_blank" rel="noopener noreferrer" class="btn-action-sm btn-whatsapp-chat" style="margin-left: 4px;">WA</a>
                </td>
                <td><span class="badge-status <?= e(strtolower($adm['status'])) ?>"><?= e($adm['status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="admin-card">
    <div class="admin-card-header">
      <h3 class="admin-card-title">Recent Contact Inquiries</h3>
      <a href="<?= e(admin_url('inquiries.php')) ?>" class="btn-action-sm btn-edit">View All</a>
    </div>

    <?php if (empty($recentInquiries)): ?>
      <p style="color: var(--admin-text-muted); padding: 20px;">No inquiries submitted yet.</p>
    <?php else: ?>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Parent</th>
              <th>Subject</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentInquiries as $inq):
              $cleanInqPhone = preg_replace('/\D/', '', $inq['phone']);
            ?>
              <tr>
                <td>
                  <div style="font-weight: 500;"><?= e($inq['name']) ?></div>
                  <div style="font-size: 0.76rem; color: var(--admin-text-muted); font-variant-numeric: tabular-nums;"><?= e($cleanInqPhone) ?></div>
                </td>
                <td><?= e(truncate_words($inq['subject'], 38)) ?></td>
                <td><span class="badge-status <?= ($inq['status'] === 'unread') ? 'pending' : 'verified' ?>"><?= e(ucfirst($inq['status'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
