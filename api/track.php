<?php
/**
 * Public First-Party Analytics & Interaction Telemetry Endpoint
 * Tracks views, live active sessions, clicks, user actions, referrers, and devices.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

if (!verify_request_origin()) {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}

if (!check_rate_limit('telemetry_ping', 240, 300)) {
    http_response_code(429);
    echo json_encode(['ok' => false]);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '[]', true);
if (!is_array($data)) {
    $data = $_POST;
}

$allowedEvents = ['pageview', 'heartbeat', 'click', 'scroll', 'modal_open', 'search', 'fee_estimate', 'wizard_step', 'download'];
$eventType = trim((string)($data['event_type'] ?? 'pageview'));
if (!in_array($eventType, $allowedEvents, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

$cleanStr = static function ($v, int $max = 200): string {
    $s = preg_replace('/[\x00-\x1F\x7F]/u', '', trim((string)$v));
    return mb_substr($s, 0, $max);
};

$visitorId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($data['visitor_id'] ?? ''));
if ($visitorId === '') {
    $visitorId = 'anon_' . substr(hash('sha256', nic_client_ip() . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 20);
}
$visitorId = mb_substr($visitorId, 0, 64);
$sessionId = session_id() ? mb_substr(hash('sha256', session_id()), 0, 32) : mb_substr($visitorId, 0, 32);

$pagePath = $cleanStr($data['page_path'] ?? '/', 250);
if ($pagePath === '') $pagePath = '/';
$pageTitle = $cleanStr($data['page_title'] ?? '', 190);
$referrerUrl = $cleanStr($data['referrer'] ?? ($_SERVER['HTTP_REFERER'] ?? ''), 480);
$utmSource = $cleanStr($data['utm_source'] ?? '', 75);
$utmMedium = $cleanStr($data['utm_medium'] ?? '', 75);
$timezoneStr = $cleanStr($data['timezone'] ?? '', 75);
$langStr = $cleanStr($data['language'] ?? ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 24);
$screenRes = $cleanStr($data['screen_res'] ?? '', 28);
$elementLabel = $cleanStr($data['element_label'] ?? '', 190);
$eventCat = $cleanStr($data['event_category'] ?? 'Interaction', 55);
$targetUrl = $cleanStr($data['target_url'] ?? '', 290);
$ip = nic_client_ip();

$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
$uaLower = strtolower($ua);

$device = 'Desktop';
if (preg_match('/bot|crawl|spider|slurp|mediapartners/i', $uaLower)) {
    $device = 'Bot';
} elseif (preg_match('/ipad|tablet|playbook|silk/i', $uaLower)) {
    $device = 'Tablet';
} elseif (preg_match('/mobile|iphone|ipod|android.*mobile|windows phone/i', $uaLower)) {
    $device = 'Mobile';
}

$browser = 'Other';
if (str_contains($uaLower, 'edg/')) $browser = 'Edge';
elseif (str_contains($uaLower, 'opr/') || str_contains($uaLower, 'opera')) $browser = 'Opera';
elseif (str_contains($uaLower, 'chrome/') || str_contains($uaLower, 'crios')) $browser = 'Chrome';
elseif (str_contains($uaLower, 'firefox/') || str_contains($uaLower, 'fxios')) $browser = 'Firefox';
elseif (str_contains($uaLower, 'safari/')) $browser = 'Safari';

$os = 'Other';
if (str_contains($uaLower, 'windows')) $os = 'Windows';
elseif (str_contains($uaLower, 'android')) $os = 'Android';
elseif (str_contains($uaLower, 'iphone') || str_contains($uaLower, 'ipad') || str_contains($uaLower, 'ios')) $os = 'iOS';
elseif (str_contains($uaLower, 'mac os x') || str_contains($uaLower, 'macintosh')) $os = 'macOS';
elseif (str_contains($uaLower, 'linux')) $os = 'Linux';

// Classify traffic origin source
$refSource = 'Direct';
if ($utmSource !== '') {
    $refSource = ucfirst(strtolower($utmSource));
} elseif ($referrerUrl !== '') {
    $refHost = strtolower((string)parse_url($referrerUrl, PHP_URL_HOST));
    $ownHost = strtolower((string)parse_url(SITE_BASE_URL, PHP_URL_HOST));
    if ($refHost === '' || $refHost === $ownHost) {
        $refSource = 'Internal Navigation';
    } elseif (str_contains($refHost, 'google.')) {
        $refSource = 'Google Search';
    } elseif (str_contains($refHost, 'bing.')) {
        $refSource = 'Bing Search';
    } elseif (str_contains($refHost, 'facebook.') || str_contains($refHost, 'fb.com')) {
        $refSource = 'Facebook';
    } elseif (str_contains($refHost, 'instagram.')) {
        $refSource = 'Instagram';
    } elseif (str_contains($refHost, 'whatsapp.') || str_contains($refHost, 'wa.me')) {
        $refSource = 'WhatsApp';
    } elseif (str_contains($refHost, 'youtube.') || str_contains($refHost, 'youtu.be')) {
        $refSource = 'YouTube';
    } else {
        $refSource = $cleanStr($refHost, 75);
    }
}

try {
    $pdo = Database::getConnection();
    ensure_crm_schema($pdo);

    if ($eventType === 'pageview') {
        $stmt = $pdo->prepare("INSERT INTO analytics_visits (visitor_hash, session_id, page_path, page_title, referrer_url, referrer_source, utm_source, utm_medium, device_type, browser, os, timezone_str, language_str, screen_res, ip_address) VALUES (:vh, :sid, :pp, :pt, :ru, :rs, :us, :um, :dt, :br, :os, :tz, :lg, :sr, :ip)");
        $stmt->execute([
            ':vh' => $visitorId,
            ':sid' => $sessionId,
            ':pp' => $pagePath,
            ':pt' => $pageTitle,
            ':ru' => $referrerUrl,
            ':rs' => $refSource,
            ':us' => $utmSource,
            ':um' => $utmMedium,
            ':dt' => $device,
            ':br' => $browser,
            ':os' => $os,
            ':tz' => $timezoneStr,
            ':lg' => $langStr,
            ':sr' => $screenRes,
            ':ip' => $ip,
        ]);

        // Also log pageview in activity stream
        $evtStmt = $pdo->prepare("INSERT INTO analytics_events (visitor_hash, session_id, event_type, event_category, element_label, target_url, page_path, ip_address) VALUES (:vh, :sid, 'pageview', 'Navigation', :el, :tu, :pp, :ip)");
        $evtStmt->execute([
            ':vh' => $visitorId,
            ':sid' => $sessionId,
            ':el' => $pageTitle ?: $pagePath,
            ':tu' => $pagePath,
            ':pp' => $pagePath,
            ':ip' => $ip,
        ]);
    } elseif ($eventType === 'heartbeat') {
        $up = $pdo->prepare("UPDATE analytics_visits SET last_seen = NOW(), page_path = :pp WHERE session_id = :sid ORDER BY id DESC LIMIT 1");
        $up->execute([':pp' => $pagePath, ':sid' => $sessionId]);
    } else {
        // Click, scroll, search, download, modal_open, fee_estimate, wizard_step
        $up = $pdo->prepare("UPDATE analytics_visits SET last_seen = NOW() WHERE session_id = :sid ORDER BY id DESC LIMIT 1");
        $up->execute([':sid' => $sessionId]);

        $evtStmt = $pdo->prepare("INSERT INTO analytics_events (visitor_hash, session_id, event_type, event_category, element_label, target_url, page_path, ip_address) VALUES (:vh, :sid, :et, :ec, :el, :tu, :pp, :ip)");
        $evtStmt->execute([
            ':vh' => $visitorId,
            ':sid' => $sessionId,
            ':et' => $eventType,
            ':ec' => $eventCat,
            ':el' => $elementLabel,
            ':tu' => $targetUrl,
            ':pp' => $pagePath,
            ':ip' => $ip,
        ]);
    }

    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    error_log('Telemetry error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false]);
}
