<?php
/**
 * Admin Live Analytics JSON API (Protected by require_admin + Session CSRF Origin)
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../includes/auth.php';
$now = time();
$timedOut = !empty($_SESSION['admin_last_activity']) && ($now - (int)$_SESSION['admin_last_activity']) > 3600;
if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || empty($_SESSION['admin_id']) || $timedOut) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
if (!verify_request_origin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden origin']);
    exit;
}

try {
    $pdo = Database::getConnection();
    ensure_crm_schema($pdo);

    $liveSessions = $pdo->query(
        "SELECT visitor_hash, page_path, page_title, referrer_source, device_type, browser, os, timezone_str, ip_address, TIMESTAMPDIFF(SECOND, last_seen, NOW()) AS idle_sec
         FROM analytics_visits
         WHERE last_seen >= (NOW() - INTERVAL 3 MINUTE)
         ORDER BY last_seen DESC
         LIMIT 25"
    )->fetchAll();

    $liveCount = (int)$pdo->query("SELECT COUNT(DISTINCT session_id) FROM analytics_visits WHERE last_seen >= (NOW() - INTERVAL 3 MINUTE)")->fetchColumn();
    $viewsToday = (int)$pdo->query("SELECT COUNT(*) FROM analytics_visits WHERE created_at >= CURDATE()")->fetchColumn();
    $uniqueToday = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_hash) FROM analytics_visits WHERE created_at >= CURDATE()")->fetchColumn();
    $clicksToday = (int)$pdo->query("SELECT COUNT(*) FROM analytics_events WHERE created_at >= CURDATE() AND event_type IN ('click','modal_open','download')")->fetchColumn();

    $recentEvents = $pdo->query(
        "SELECT event_type, event_category, element_label, page_path, target_url, ip_address, created_at
         FROM analytics_events
         ORDER BY id DESC
         LIMIT 25"
    )->fetchAll();

    echo json_encode([
        'ok' => true,
        'server_time' => date('h:i:s A'),
        'live_count' => $liveCount,
        'views_today' => $viewsToday,
        'unique_today' => $uniqueToday,
        'clicks_today' => $clicksToday,
        'live_sessions' => $liveSessions,
        'recent_events' => $recentEvents,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Query failed']);
}
