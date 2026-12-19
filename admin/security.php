<?php
/**
 * SQL Injection Shield, Application Firewall & IP Blocklist Console
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
if (function_exists('ensure_crm_schema')) {
    ensure_crm_schema($pdo);
}

// Export Threat Logs CSV safely
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=security-threats-' . date('Y-m-d') . '.csv');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'IP Address', 'Threat Type', 'Severity', 'Method', 'URI', 'Parameter', 'Payload Snippet', 'Action Taken', 'Detected At']);
    $rows = $pdo->query("SELECT id, ip_address, threat_type, severity, request_method, request_uri, param_name, payload_snippet, action_taken, created_at FROM security_threats ORDER BY id DESC LIMIT 5000")->fetchAll(PDO::FETCH_NUM);
    foreach ($rows as $row) {
        fputcsv($out, array_map('csv_safe_cell', $row));
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'set_waf_mode') {
        $mode = ($_POST['waf_mode'] ?? 'block') === 'monitor' ? 'monitor' : 'block';
        $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES ('waf_mode', :v) ON DUPLICATE KEY UPDATE setting_value = :v2")
            ->execute([':v' => $mode, ':v2' => $mode]);
        log_audit('WAF Shield Updated', "Changed SQLi/XSS Shield mode to {$mode}", $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', "Application Shield mode updated to " . strtoupper($mode) . ".");
        header('Location: ' . admin_url('security.php'));
        exit;
    }

    if ($action === 'block_ip') {
        $ip = trim($_POST['ip_address'] ?? '');
        $reason = trim($_POST['reason'] ?? 'Blocked by Administrator');
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            set_flash('error', 'Enter a valid IPv4 or IPv6 address.');
        } elseif ($ip === nic_client_ip()) {
            set_flash('error', 'Cannot block your own active administrative session IP.');
        } else {
            $pdo->prepare("INSERT INTO blocked_ips (ip_address, reason, blocked_by) VALUES (:ip, :rs, :by) ON DUPLICATE KEY UPDATE reason = :rs2")
                ->execute([':ip' => $ip, ':rs' => mb_substr($reason, 0, 240), ':by' => $_SESSION['admin_username'] ?? 'admin', ':rs2' => mb_substr($reason, 0, 240)]);
            log_audit('IP Blocked', "Blocked IP {$ip}: {$reason}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', "IP {$ip} blocked across all public endpoints.");
        }
        header('Location: ' . admin_url('security.php'));
        exit;
    }

    if ($action === 'unblock_ip') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("DELETE FROM blocked_ips WHERE id = :id")->execute([':id' => $id]);
            log_audit('IP Unblocked', "Removed firewall block ID {$id}", $_SESSION['admin_id'], $_SESSION['admin_username']);
            set_flash('success', 'IP address unblocked.');
        }
        header('Location: ' . admin_url('security.php'));
        exit;
    }

    if ($action === 'purge_threats') {
        $pdo->exec("DELETE FROM security_threats");
        log_audit('Threat Logs Cleared', 'Cleared blocked SQLi/XSS threat logs', $_SESSION['admin_id'], $_SESSION['admin_username']);
        set_flash('success', 'Security threat logs cleared.');
        header('Location: ' . admin_url('security.php'));
        exit;
    }
}

$wafMode = get_setting('waf_mode', 'block');
$totalThreats = (int)$pdo->query("SELECT COUNT(*) FROM security_threats")->fetchColumn();
$sqliCount = (int)$pdo->query("SELECT COUNT(*) FROM security_threats WHERE threat_type LIKE '%SQL Injection%'")->fetchColumn();
$xssCount = (int)$pdo->query("SELECT COUNT(*) FROM security_threats WHERE threat_type LIKE '%XSS%' OR threat_type LIKE '%Traversal%'")->fetchColumn();
$blockedCount = (int)$pdo->query("SELECT COUNT(*) FROM blocked_ips")->fetchColumn();

$threats = $pdo->query("SELECT * FROM security_threats ORDER BY id DESC LIMIT 100")->fetchAll();
$blockedIps = $pdo->query("SELECT * FROM blocked_ips ORDER BY created_at DESC")->fetchAll();

$adminPageTitle = "SQLi Shield & Application Firewall";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-stats-grid-4">
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val" style="color: <?= $wafMode === 'block' ? 'var(--admin-positive)' : 'var(--admin-warning)' ?>;">
        <?= $wafMode === 'block' ? 'Active' : 'Monitor' ?>
      </div>
      <div class="admin-stat-label">Application WAF Shield</div>
    </div>
  </div>
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val" style="color: var(--admin-negative);"><?= $sqliCount ?></div>
      <div class="admin-stat-label">SQL Injection Attacks Blocked</div>
    </div>
  </div>
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val" style="color: var(--admin-warning);"><?= $xssCount ?></div>
      <div class="admin-stat-label">XSS &amp; LFI Probes Caught</div>
    </div>
  </div>
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val"><?= $blockedCount ?></div>
      <div class="admin-stat-label">Active Banned IPs · <?= $totalThreats ?> Logs</div>
    </div>
  </div>
</div>

<!-- Defense Posture & Controls -->
<div class="admin-grid-2col" style="margin-bottom: 20px;">
  <div class="admin-card admin-card-pad">
    <h3 class="admin-card-title" style="margin-bottom: 12px;">Hardening &amp; SQL Injection Defense Matrix</h3>
    <div style="display:flex;flex-direction:column;gap:8px;font-size:0.86rem;">
      <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--admin-border);">
        <span>PDO Native Prepared Statements (Emulate Prepares OFF)</span>
        <span class="badge-status verified">Enforced</span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--admin-border);">
        <span>Request Parameter SQLi / UNION / SLEEP / LFI Scanner</span>
        <span class="badge-status verified"><?= $wafMode === 'block' ? 'Active HTTP 403' : 'Log Only' ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--admin-border);">
        <span>CSRF Synchronizer Token &amp; Origin Header Verification</span>
        <span class="badge-status verified">Active</span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--admin-border);">
        <span>HttpOnly + SameSite=Lax + 60m Session Timeout</span>
        <span class="badge-status verified">Active</span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:8px 0;">
        <span>Upload Magic-Byte Verification &amp; .htaccess Directory Locks</span>
        <span class="badge-status verified">Enforced</span>
      </div>
    </div>

    <form method="POST" action="<?= e(admin_url('security.php')) ?>" style="margin-top:16px;padding-top:14px;border-top:1px solid var(--admin-border);display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="set_waf_mode">
      <label for="wafModeSelect" style="font-weight:600;font-size:0.84rem;">Shield Mode:</label>
      <select id="wafModeSelect" name="waf_mode" class="input-styled" style="width:auto;min-width:190px;">
        <option value="block" <?= $wafMode === 'block' ? 'selected' : '' ?>>Active Block (HTTP 403)</option>
        <option value="monitor" <?= $wafMode === 'monitor' ? 'selected' : '' ?>>Monitor Only (Log)</option>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Apply Mode</button>
    </form>
  </div>

  <!-- IP Firewall Blocklist Manager -->
  <div class="admin-card admin-card-pad">
    <h3 class="admin-card-title" style="margin-bottom: 12px;">IP Address Firewall</h3>
    <form method="POST" action="<?= e(admin_url('security.php')) ?>" style="display:grid;grid-template-columns:1fr 1.2fr auto;gap:8px;margin-bottom:16px;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="block_ip">
      <input type="text" name="ip_address" class="input-styled" placeholder="IPv4 / IPv6 e.g. 203.0.113.5" required>
      <input type="text" name="reason" class="input-styled" placeholder="Reason (e.g. Repeated SQLi scan)">
      <button type="submit" class="btn btn-primary btn-sm">Block IP</button>
    </form>

    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr><th>IP Address</th><th>Reason</th><th>By</th><th style="text-align:right;">Action</th></tr>
        </thead>
        <tbody>
          <?php if (empty($blockedIps)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--admin-text-muted);padding:20px;">No manual or active IP bans.</td></tr>
          <?php else: ?>
            <?php foreach ($blockedIps as $bip): ?>
              <tr>
                <td style="font-family:var(--font-mono);font-size:0.8rem;"><?= e($bip['ip_address']) ?></td>
                <td style="font-size:0.82rem;"><?= e($bip['reason']) ?></td>
                <td style="font-size:0.8rem;color:var(--admin-text-muted);"><?= e($bip['blocked_by']) ?></td>
                <td style="text-align:right;">
                  <form method="POST" action="<?= e(admin_url('security.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="unblock_ip">
                    <input type="hidden" name="id" value="<?= (int)$bip['id'] ?>">
                    <button type="submit" class="btn-action-sm btn-edit">Unblock</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Blocked Threat Log Table -->
<div class="admin-card">
  <div class="admin-card-header">
    <div>
      <h3 class="admin-card-title">Detected Attack &amp; SQLi Probes (<?= count($threats) ?>)</h3>
      <p style="font-size:0.82rem;color:var(--admin-text-muted);margin-top:2px;">Every intercepted SQL injection, XSS, traversal, or null-byte attempt with offending payload signature.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="<?= e(admin_url('security.php?export=csv')) ?>" class="btn btn-secondary btn-sm">Export CSV</a>
      <?php if (!empty($threats)): ?>
        <form method="POST" action="<?= e(admin_url('security.php')) ?>" class="inline-form" data-confirm="Clear all recorded security threat events?">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="purge_threats">
          <button type="submit" class="btn-action-sm btn-delete">Clear Logs</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Time</th>
          <th>Threat Type</th>
          <th>Severity</th>
          <th>Source IP</th>
          <th>Param &amp; Payload Snippet</th>
          <th>Status</th>
          <th style="text-align:right;">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($threats)): ?>
          <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--admin-text-muted);">Zero attack payloads intercepted so far. Try testing `?q=1' OR '1'='1` on a public search page to verify WAF telemetry!</td></tr>
        <?php else: ?>
          <?php foreach ($threats as $t): ?>
            <tr>
              <td style="white-space:nowrap;font-family:var(--font-mono);font-size:0.78rem;color:var(--admin-text-muted);"><?= e(format_date($t['created_at'], 'd M H:i:s')) ?></td>
              <td><strong><?= e($t['threat_type']) ?></strong><div style="font-size:0.75rem;color:var(--admin-text-muted);"><?= e($t['request_method']) ?> · <?= e(truncate_words($t['request_uri'], 50)) ?></div></td>
              <td><span class="badge-status sev-<?= e(strtolower($t['severity'])) ?>"><?= e($t['severity']) ?></span></td>
              <td style="font-family:var(--font-mono);font-size:0.8rem;"><?= e($t['ip_address']) ?></td>
              <td>
                <div style="font-size:0.74rem;color:var(--admin-text-muted);"><?= e($t['param_name']) ?></div>
                <code style="display:inline-block;max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;background:var(--admin-bg);padding:2px 6px;border-radius:4px;font-size:0.76rem;color:var(--admin-negative);"><?= e($t['payload_snippet']) ?></code>
              </td>
              <td><span class="badge-status verified"><?= e($t['action_taken']) ?></span></td>
              <td style="text-align:right;">
                <?php if ($t['ip_address'] !== nic_client_ip()): ?>
                  <form method="POST" action="<?= e(admin_url('security.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="block_ip">
                    <input type="hidden" name="ip_address" value="<?= e($t['ip_address']) ?>">
                    <input type="hidden" name="reason" value="<?= e($t['threat_type']) ?>">
                    <button type="submit" class="btn-action-sm btn-delete">Ban IP</button>
                  </form>
                <?php else: ?>
                  <span style="font-size:0.75rem;color:var(--admin-text-muted);">Current IP</span>
                <?php endif; ?>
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
