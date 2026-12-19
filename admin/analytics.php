<?php
/**
 * Real-Time Web Analytics & Visitor Intelligence Console
 * Shows Total Views, Unique Viewers, Live Active Viewers, Click Heatmaps,
 * User Activity Stream ("What They Do"), and Origin ("Where They Are From").
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();
if (function_exists('ensure_crm_schema')) {
    ensure_crm_schema($pdo);
}

$range = $_GET['range'] ?? '7d';
$rangeWhereVisits = '';
$rangeWhereEvents = '';
switch ($range) {
    case '24h':
        $rangeWhereVisits = "WHERE created_at >= (NOW() - INTERVAL 24 HOUR)";
        $rangeWhereEvents = "WHERE created_at >= (NOW() - INTERVAL 24 HOUR)";
        break;
    case '30d':
        $rangeWhereVisits = "WHERE created_at >= (NOW() - INTERVAL 30 DAY)";
        $rangeWhereEvents = "WHERE created_at >= (NOW() - INTERVAL 30 DAY)";
        break;
    case 'all':
        $rangeWhereVisits = '';
        $rangeWhereEvents = '';
        break;
    default:
        $range = '7d';
        $rangeWhereVisits = "WHERE created_at >= (NOW() - INTERVAL 7 DAY)";
        $rangeWhereEvents = "WHERE created_at >= (NOW() - INTERVAL 7 DAY)";
}

// Export CSV cleanly
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=analytics-telemetry-' . date('Y-m-d') . '.csv');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Visitor Hash', 'Page Path', 'Page Title', 'Referrer Source', 'UTM Source', 'Device', 'Browser', 'OS', 'Timezone', 'IP', 'Visited At', 'Last Seen']);
    $rows = $pdo->query("SELECT id, visitor_hash, page_path, page_title, referrer_source, utm_source, device_type, browser, os, timezone_str, ip_address, created_at, last_seen FROM analytics_visits ORDER BY id DESC LIMIT 5000")->fetchAll(PDO::FETCH_NUM);
    foreach ($rows as $row) {
        fputcsv($out, array_map('csv_safe_cell', $row));
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'purge_old') {
    $pdo->exec("DELETE FROM analytics_visits WHERE created_at < (NOW() - INTERVAL 30 DAY)");
    $pdo->exec("DELETE FROM analytics_events WHERE created_at < (NOW() - INTERVAL 30 DAY)");
    log_audit('Analytics Purged', 'Cleared analytics logs older than 30 days', $_SESSION['admin_id'], $_SESSION['admin_username']);
    set_flash('success', 'Analytics records older than 30 days removed.');
    header('Location: ' . admin_url('analytics.php?range=' . urlencode($range)));
    exit;
}

// Aggregate KPIs
$liveViewers = (int)$pdo->query("SELECT COUNT(DISTINCT session_id) FROM analytics_visits WHERE last_seen >= (NOW() - INTERVAL 3 MINUTE)")->fetchColumn();
$totalViews = (int)$pdo->query("SELECT COUNT(*) FROM analytics_visits {$rangeWhereVisits}")->fetchColumn();
$uniqueViewers = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_hash) FROM analytics_visits {$rangeWhereVisits}")->fetchColumn();
$clickFilter = $rangeWhereEvents ? "{$rangeWhereEvents} AND event_type IN ('click','modal_open','download')" : "WHERE event_type IN ('click','modal_open','download')";
$totalClicks = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events {$clickFilter}")->fetchColumn();
$convFilter = $rangeWhereEvents ? "{$rangeWhereEvents} AND event_type IN ('admission_submit','inquiry_submit','download')" : "WHERE event_type IN ('admission_submit','inquiry_submit','download')";
$totalConversions = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events {$convFilter}")->fetchColumn();

// Live Active Sessions
$liveSessions = $pdo->query(
    "SELECT visitor_hash, page_path, page_title, referrer_source, device_type, browser, os, timezone_str, ip_address, TIMESTAMPDIFF(SECOND, last_seen, NOW()) AS idle_sec
     FROM analytics_visits
     WHERE last_seen >= (NOW() - INTERVAL 3 MINUTE)
     ORDER BY last_seen DESC LIMIT 25"
)->fetchAll();

// Top Pages Viewed
$topPages = $pdo->query("SELECT page_path, COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS uniq FROM analytics_visits {$rangeWhereVisits} GROUP BY page_path ORDER BY views DESC LIMIT 10")->fetchAll();

// Top Clicked Elements ("Where They Click")
$topClicks = $pdo->query("SELECT element_label, event_category, page_path, COUNT(*) AS clicks FROM analytics_events {$clickFilter} GROUP BY element_label, event_category, page_path ORDER BY clicks DESC LIMIT 10")->fetchAll();

// Origin & Sources ("Where They Are From")
$topSources = $pdo->query("SELECT referrer_source, COUNT(*) AS hits FROM analytics_visits {$rangeWhereVisits} GROUP BY referrer_source ORDER BY hits DESC LIMIT 8")->fetchAll();
$topDevices = $pdo->query("SELECT device_type, COUNT(*) AS hits FROM analytics_visits {$rangeWhereVisits} GROUP BY device_type ORDER BY hits DESC")->fetchAll();
$topBrowsers = $pdo->query("SELECT browser, COUNT(*) AS hits FROM analytics_visits {$rangeWhereVisits} GROUP BY browser ORDER BY hits DESC LIMIT 6")->fetchAll();
$topTimezones = $pdo->query("SELECT COALESCE(NULLIF(timezone_str,''), 'Unknown') AS tz, COUNT(*) AS hits FROM analytics_visits {$rangeWhereVisits} GROUP BY tz ORDER BY hits DESC LIMIT 6")->fetchAll();

// Action Timeline ("What They Do")
$recentEvents = $pdo->query("SELECT event_type, event_category, element_label, page_path, target_url, ip_address, created_at FROM analytics_events {$rangeWhereEvents} ORDER BY id DESC LIMIT 35")->fetchAll();

// Daily Chart (last 7 days)
$dailyChart = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $dailyChart[$d] = ['label' => date('d M', strtotime($d)), 'views' => 0, 'uniq' => 0];
}
$chartRows = $pdo->query("SELECT DATE(created_at) AS d, COUNT(*) AS v, COUNT(DISTINCT visitor_hash) AS u FROM analytics_visits WHERE created_at >= (CURDATE() - INTERVAL 6 DAY) GROUP BY DATE(created_at)")->fetchAll();
foreach ($chartRows as $cr) {
    if (isset($dailyChart[$cr['d']])) {
        $dailyChart[$cr['d']]['views'] = (int)$cr['v'];
        $dailyChart[$cr['d']]['uniq'] = (int)$cr['u'];
    }
}
$maxDayViews = max(1, max(array_column($dailyChart, 'views')));

$adminPageTitle = "Live Web Analytics & Telemetry";
require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px;">
  <div class="admin-filter-tabs" style="margin-bottom: 0;">
    <a href="<?= e(admin_url('analytics.php?range=24h')) ?>" class="admin-tab-btn <?= $range === '24h' ? 'active' : '' ?>">Last 24h</a>
    <a href="<?= e(admin_url('analytics.php?range=7d')) ?>" class="admin-tab-btn <?= $range === '7d' ? 'active' : '' ?>">7 Days</a>
    <a href="<?= e(admin_url('analytics.php?range=30d')) ?>" class="admin-tab-btn <?= $range === '30d' ? 'active' : '' ?>">30 Days</a>
    <a href="<?= e(admin_url('analytics.php?range=all')) ?>" class="admin-tab-btn <?= $range === 'all' ? 'active' : '' ?>">All Time</a>
  </div>

  <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
    <span class="live-badge-pill" id="livePollStatus">
      <span class="live-badge-dot" aria-hidden="true"></span>
      Auto-Refresh On (8s)
    </span>
    <a href="<?= e(admin_url('analytics.php?export=csv')) ?>" class="btn btn-secondary btn-sm">Export CSV</a>
    <form method="POST" action="<?= e(admin_url('analytics.php?range=' . urlencode($range))) ?>" class="inline-form" data-confirm="Delete analytics logs older than 30 days?">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="purge_old">
      <button type="submit" class="btn-action-sm btn-delete">Prune &gt;30d</button>
    </form>
  </div>
</div>

<!-- Telemetry Summary Strip -->
<div class="admin-stats-grid-4">
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val" style="color: var(--admin-positive);" id="kpiLiveViewers"><?= $liveViewers ?></div>
      <div class="admin-stat-label">Live Active Viewers (3m)</div>
    </div>
    <span class="live-badge-pill">Live</span>
  </div>
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val" id="kpiTotalViews"><?= number_format($totalViews) ?></div>
      <div class="admin-stat-label">Total Page Views</div>
    </div>
  </div>
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val" id="kpiUniqueViewers"><?= number_format($uniqueViewers) ?></div>
      <div class="admin-stat-label">Unique Visitors</div>
    </div>
  </div>
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-val" style="color: var(--admin-accent);" id="kpiClicks"><?= number_format($totalClicks) ?></div>
      <div class="admin-stat-label">Tracked Clicks · <?= $totalConversions ?> Conversions</div>
    </div>
  </div>
</div>

<!-- Live Viewers Online Now Table -->
<div class="admin-card" style="margin-bottom: 20px;">
  <div class="admin-card-header">
    <div>
      <h3 class="admin-card-title">Live Viewers Right Now</h3>
      <p style="font-size: 0.82rem; color: var(--admin-text-muted); margin-top: 2px;">Real-time active visitors heartbeating within the last 3 minutes.</p>
    </div>
    <span class="badge-status verified" id="liveTimestamp">Updated <?= date('h:i:s A') ?></span>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Visitor</th>
          <th>Current Page</th>
          <th>Where From</th>
          <th>Device &amp; Browser</th>
          <th>Timezone &amp; IP</th>
          <th>Last Seen</th>
        </tr>
      </thead>
      <tbody id="liveSessionsTbody">
        <?php if (empty($liveSessions)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--admin-text-muted);padding:24px;">No active public visitors right now. Open a public tab to watch live telemetry appear!</td></tr>
        <?php else: ?>
          <?php foreach ($liveSessions as $ls): ?>
            <tr>
              <td style="font-family:var(--font-mono);font-size:0.78rem;"><?= e(substr($ls['visitor_hash'], 0, 12)) ?></td>
              <td><strong><?= e($ls['page_path']) ?></strong></td>
              <td><span class="badge-status pending"><?= e($ls['referrer_source']) ?></span></td>
              <td><?= e($ls['device_type']) ?> · <?= e($ls['browser']) ?> (<?= e($ls['os']) ?>)</td>
              <td style="font-size:0.8rem;font-family:var(--font-mono);"><?= e($ls['timezone_str'] ?: 'Local') ?> · <?= e($ls['ip_address']) ?></td>
              <td style="color:var(--admin-positive);font-weight:500;font-variant-numeric:tabular-nums;"><?= max(0, (int)$ls['idle_sec']) ?>s ago</td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- 7-Day Views vs Unique Visitors Chart -->
<div class="admin-card admin-card-pad" style="margin-bottom: 20px;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
    <h3 class="admin-card-title">Daily Traffic Trend (Views vs Unique Visitors)</h3>
    <div style="display:flex;gap:14px;font-size:0.8rem;color:var(--admin-text-secondary);">
      <span><strong style="color:#1A365D;">■</strong> Total Views</span>
      <span><strong style="color:#15803D;">■</strong> Unique Visitors</span>
    </div>
  </div>
  <div class="svg-chart-wrap">
    <svg viewBox="0 0 640 190" width="100%" height="190" role="img" aria-label="Views and Unique visitors last 7 days">
      <?php
        $i = 0; $bw = 26; $pairGap = 4; $grpGap = 32; $sx = 22; $by = 152; $ch = 115;
        foreach ($dailyChart as $dc):
          $hv = max((int)round(($dc['views'] / $maxDayViews) * $ch), $dc['views'] > 0 ? 5 : 2);
          $hu = max((int)round(($dc['uniq'] / $maxDayViews) * $ch), $dc['uniq'] > 0 ? 5 : 2);
          $x1 = $sx + $i * (($bw * 2) + $pairGap + $grpGap);
          $x2 = $x1 + $bw + $pairGap;
          $i++;
      ?>
        <g>
          <rect x="<?= $x1 ?>" y="<?= $by - $hv ?>" width="<?= $bw ?>" height="<?= $hv ?>" rx="3" fill="#1A365D"/>
          <rect x="<?= $x2 ?>" y="<?= $by - $hu ?>" width="<?= $bw ?>" height="<?= $hu ?>" rx="3" fill="#15803D"/>
          <text x="<?= $x1 + $bw + 2 ?>" y="<?= max(14, min($by - $hv, $by - $hu) - 6) ?>" text-anchor="middle" font-size="10.5" font-family="JetBrains Mono, monospace" fill="#171717"><?= $dc['views'] ?>/<?= $dc['uniq'] ?></text>
          <text x="<?= $x1 + $bw + 2 ?>" y="174" text-anchor="middle" font-size="11" fill="#6E6E73"><?= e($dc['label']) ?></text>
        </g>
      <?php endforeach; ?>
      <line x1="14" y1="<?= $by ?>" x2="626" y2="<?= $by ?>" stroke="rgba(23,23,23,0.12)"/>
    </svg>
  </div>
</div>

<!-- Top Pages & Where Users Click -->
<div class="admin-grid-2col" style="margin-bottom: 20px;">
  <div class="admin-card admin-card-pad">
    <h3 class="admin-card-title" style="margin-bottom: 14px;">Top Pages Viewed</h3>
    <?php if (empty($topPages)): ?>
      <p style="color:var(--admin-text-muted);">No pageviews recorded in this range.</p>
    <?php else:
      $maxP = max(1, (int)$topPages[0]['views']);
      foreach ($topPages as $tp):
        $w = round(($tp['views'] / $maxP) * 100);
    ?>
      <div class="metric-bar-row">
        <div class="metric-bar-head">
          <span class="metric-bar-label" title="<?= e($tp['page_path']) ?>"><?= e($tp['page_path']) ?></span>
          <span class="metric-bar-val"><?= (int)$tp['views'] ?> views (<?= (int)$tp['uniq'] ?> uniq)</span>
        </div>
        <div class="metric-bar-track"><div class="metric-bar-fill" style="width: <?= $w ?>%;"></div></div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <div class="admin-card admin-card-pad">
    <h3 class="admin-card-title" style="margin-bottom: 14px;">Where Users Click (Top Interactive Controls)</h3>
    <?php if (empty($topClicks)): ?>
      <p style="color:var(--admin-text-muted);">No button or link clicks recorded yet in this range.</p>
    <?php else:
      $maxC = max(1, (int)$topClicks[0]['clicks']);
      foreach ($topClicks as $tc):
        $w = round(($tc['clicks'] / $maxC) * 100);
    ?>
      <div class="metric-bar-row">
        <div class="metric-bar-head">
          <span class="metric-bar-label"><?= e($tc['element_label'] ?: 'Control') ?> <small style="color:var(--admin-text-muted);">[<?= e($tc['event_category']) ?>]</small></span>
          <span class="metric-bar-val"><?= (int)$tc['clicks'] ?> clicks</span>
        </div>
        <div class="metric-bar-track"><div class="metric-bar-fill ochre" style="width: <?= $w ?>%;"></div></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<!-- Where They Are From (Origin, Devices, Browsers, Timezones) -->
<div class="admin-grid-2col" style="margin-bottom: 20px;">
  <div class="admin-card admin-card-pad">
    <h3 class="admin-card-title" style="margin-bottom: 14px;">Where Visitors Come From (Traffic Origins)</h3>
    <?php if (empty($topSources)): ?>
      <p style="color:var(--admin-text-muted);">No origin records yet.</p>
    <?php else:
      $maxS = max(1, (int)$topSources[0]['hits']);
      foreach ($topSources as $ts):
        $w = round(($ts['hits'] / $maxS) * 100);
    ?>
      <div class="metric-bar-row">
        <div class="metric-bar-head">
          <span class="metric-bar-label"><?= e($ts['referrer_source']) ?></span>
          <span class="metric-bar-val"><?= (int)$ts['hits'] ?> visits</span>
        </div>
        <div class="metric-bar-track"><div class="metric-bar-fill positive" style="width: <?= $w ?>%;"></div></div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <div class="admin-card admin-card-pad">
    <h3 class="admin-card-title" style="margin-bottom: 14px;">Devices, Browsers &amp; Regions</h3>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
      <div>
        <div style="font-size:0.78rem;font-weight:600;color:var(--admin-text-muted);margin-bottom:8px;">DEVICES</div>
        <?php foreach ($topDevices as $td): ?>
          <div style="display:flex;justify-content:space-between;font-size:0.84rem;padding:4px 0;border-bottom:1px solid var(--admin-border);">
            <span><?= e($td['device_type']) ?></span>
            <strong style="font-family:var(--font-mono);"><?= (int)$td['hits'] ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
      <div>
        <div style="font-size:0.78rem;font-weight:600;color:var(--admin-text-muted);margin-bottom:8px;">BROWSERS</div>
        <?php foreach ($topBrowsers as $tb): ?>
          <div style="display:flex;justify-content:space-between;font-size:0.84rem;padding:4px 0;border-bottom:1px solid var(--admin-border);">
            <span><?= e($tb['browser']) ?></span>
            <strong style="font-family:var(--font-mono);"><?= (int)$tb['hits'] ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if (!empty($topTimezones)): ?>
      <div style="margin-top:14px;">
        <div style="font-size:0.78rem;font-weight:600;color:var(--admin-text-muted);margin-bottom:6px;">TOP TIMEZONES / REGIONS</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <?php foreach ($topTimezones as $tz): ?>
            <span class="badge-status verified"><?= e($tz['tz']) ?> (<?= (int)$tz['hits'] ?>)</span>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- What Users Do (Live Action Stream) -->
<div class="admin-card">
  <div class="admin-card-header">
    <div>
      <h3 class="admin-card-title">User Behavior &amp; Action Timeline ("What They Do")</h3>
      <p style="font-size:0.82rem;color:var(--admin-text-muted);margin-top:2px;">Chronological feed of pageviews, button clicks, downloads, scroll depth, and form submissions.</p>
    </div>
  </div>
  <div class="admin-table-wrap">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Time</th>
          <th>Action</th>
          <th>Category</th>
          <th>Clicked / Details</th>
          <th>Page</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody id="recentEventsTbody">
        <?php if (empty($recentEvents)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--admin-text-muted);padding:24px;">No tracked actions yet.</td></tr>
        <?php else: ?>
          <?php foreach ($recentEvents as $ev): ?>
            <tr>
              <td style="white-space:nowrap;font-family:var(--font-mono);font-size:0.78rem;color:var(--admin-text-muted);"><?= e(format_date($ev['created_at'], 'd M H:i:s')) ?></td>
              <td><span class="badge-status <?= str_contains($ev['event_type'], 'submit') ? 'verified' : 'pending' ?>"><?= e($ev['event_type']) ?></span></td>
              <td style="font-size:0.82rem;color:var(--admin-text-secondary);"><?= e($ev['event_category']) ?></td>
              <td><strong><?= e($ev['element_label']) ?></strong></td>
              <td style="font-family:var(--font-mono);font-size:0.78rem;"><?= e($ev['page_path']) ?></td>
              <td style="font-family:var(--font-mono);font-size:0.78rem;"><?= e($ev['ip_address']) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const liveUrl = <?= json_encode(admin_url('api/analytics-live.php'), JSON_HEX_TAG | JSON_HEX_AMP) ?>;

  function mkTd(text, style = '', badgeClass = '') {
    const td = document.createElement('td');
    if (style) td.setAttribute('style', style);
    if (badgeClass) {
      const span = document.createElement('span');
      span.className = badgeClass;
      span.textContent = text || '';
      td.appendChild(span);
    } else {
      td.textContent = text || '';
    }
    return td;
  }

  function refreshLiveTelemetry() {
    fetch(liveUrl, { credentials: 'same-origin' })
      .then(r => r.ok ? r.json() : null)
      .then(data => {
        if (!data || !data.ok) return;

        const elLive = document.getElementById('kpiLiveViewers');
        const elStamp = document.getElementById('liveTimestamp');
        if (elLive) elLive.textContent = String(data.live_count ?? 0);
        if (elStamp && data.server_time) elStamp.textContent = 'Updated ' + data.server_time;

        const sessTbody = document.getElementById('liveSessionsTbody');
        if (sessTbody && Array.isArray(data.live_sessions)) {
          if (!data.live_sessions.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 6;
            td.style.cssText = 'text-align:center;color:var(--admin-text-muted);padding:24px;';
            td.textContent = 'No active public visitors right now.';
            tr.appendChild(td);
            sessTbody.replaceChildren(tr);
          } else {
            const rows = data.live_sessions.map(ls => {
              const tr = document.createElement('tr');
              tr.appendChild(mkTd((ls.visitor_hash || '').slice(0, 12), 'font-family:var(--font-mono);font-size:0.78rem;'));
              tr.appendChild(mkTd(ls.page_path || '/', 'font-weight:600;'));
              tr.appendChild(mkTd(ls.referrer_source || 'Direct', '', 'badge-status pending'));
              tr.appendChild(mkTd(`${ls.device_type || ''} · ${ls.browser || ''} (${ls.os || ''})`));
              tr.appendChild(mkTd(`${ls.timezone_str || 'Local'} · ${ls.ip_address || ''}`, 'font-size:0.8rem;font-family:var(--font-mono);'));
              tr.appendChild(mkTd(`${Math.max(0, parseInt(ls.idle_sec || 0, 10))}s ago`, 'color:var(--admin-positive);font-weight:500;'));
              return tr;
            });
            sessTbody.replaceChildren(...rows);
          }
        }

        const evTbody = document.getElementById('recentEventsTbody');
        if (evTbody && Array.isArray(data.recent_events) && data.recent_events.length) {
          const evRows = data.recent_events.map(ev => {
            const tr = document.createElement('tr');
            tr.appendChild(mkTd(ev.created_at || '', 'white-space:nowrap;font-family:var(--font-mono);font-size:0.78rem;color:var(--admin-text-muted);'));
            const isConv = (ev.event_type || '').includes('submit');
            tr.appendChild(mkTd(ev.event_type || '', '', 'badge-status ' + (isConv ? 'verified' : 'pending')));
            tr.appendChild(mkTd(ev.event_category || '', 'font-size:0.82rem;color:var(--admin-text-secondary);'));
            tr.appendChild(mkTd(ev.element_label || '', 'font-weight:600;'));
            tr.appendChild(mkTd(ev.page_path || '/', 'font-family:var(--font-mono);font-size:0.78rem;'));
            tr.appendChild(mkTd(ev.ip_address || '', 'font-family:var(--font-mono);font-size:0.78rem;'));
            return tr;
          });
          evTbody.replaceChildren(...evRows);
        }
      })
      .catch(() => {});
  }

  setInterval(refreshLiveTelemetry, 8000);
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
