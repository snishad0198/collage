<?php
/**
 * API Endpoint: Submit Contact Inquiry
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/crm_schema.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!verify_request_origin() || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Security token expired. Refresh the page and try again']);
    exit;
}

// Honeypot spam check
if (!empty($_POST['website_hp'])) {
    echo json_encode(['success' => true, 'message' => 'Your inquiry has been received']);
    exit;
}

if (!check_rate_limit('contact_submit', 10, 900)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Too many messages sent. Please wait a few minutes before trying again']);
    exit;
}

$name = trim($_POST['name'] ?? '');
$phone = preg_replace('/\s+/', '', trim($_POST['phone'] ?? ''));
$email = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? 'General Inquiry');
$message = trim($_POST['message'] ?? '');

if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Enter your full name (2 to 120 characters)']);
    exit;
}

if (!preg_match('/^\+?[0-9]{10,15}$/', $phone)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Enter a valid 10-digit mobile number']);
    exit;
}

if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Enter a valid email address']);
    exit;
}

if ($subject === '' || mb_strlen($subject) > 180) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Enter a subject under 180 characters']);
    exit;
}

if ($message === '' || mb_strlen($message) < 5 || mb_strlen($message) > 2000) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Enter a message between 5 and 2000 characters']);
    exit;
}

try {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        "INSERT INTO inquiries (name, phone, email, subject, message, status)
         VALUES (:name, :phone, :email, :subj, :msg, 'unread')"
    );
    $stmt->execute([
        ':name' => $name,
        ':phone' => $phone,
        ':email' => $email !== '' ? $email : null,
        ':subj' => $subject,
        ':msg' => $message
    ]);
    $newInqId = (int)$pdo->lastInsertId();

    try {
        ensure_crm_schema($pdo);
        $ip = nic_client_ip();
        $pdo->prepare("INSERT INTO crm_activities (lead_type, lead_id, activity_type, summary, details, priority, created_by) VALUES ('inquiry', :lid, 'Note', 'New Contact Inquiry Received', :dtl, 'Normal', 'system')")
            ->execute([':lid' => $newInqId, ':dtl' => mb_substr("Subject: {$subject}", 0, 200)]);
        $pdo->prepare("INSERT INTO analytics_events (visitor_hash, session_id, event_type, event_category, element_label, target_url, page_path, ip_address) VALUES ('form_submit', :sid, 'inquiry_submit', 'Conversion', :lbl, '/contact', :pp, :ip)")
            ->execute([
                ':sid' => session_id() ? mb_substr(hash('sha256', session_id()), 0, 32) : 'form',
                ':lbl' => mb_substr("Inquiry: {$subject}", 0, 180),
                ':pp' => '/contact',
                ':ip' => $ip,
            ]);
    } catch (Throwable $ignore) {}

    echo json_encode([
        'success' => true,
        'message' => 'Your message has been received. Our administration office will respond shortly'
    ]);
} catch (Exception $e) {
    error_log("Contact submission error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to send message right now. Please try again']);
}
