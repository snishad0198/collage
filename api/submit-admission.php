<?php
/**
 * API Endpoint: Submit Online Admission Registration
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

if (!check_rate_limit('admission_submit', 12, 900)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Too many submissions. Please wait a few minutes before trying again']);
    exit;
}

$name = trim($_POST['student_name'] ?? '');
$fatherName = trim($_POST['father_name'] ?? '');
$dob = trim($_POST['dob'] ?? '');
$gender = trim($_POST['gender'] ?? 'Not Specified');
$phone = preg_replace('/\s+/', '', trim($_POST['phone'] ?? ''));
$class = trim($_POST['class_applied'] ?? '');
$prevSchool = trim($_POST['previous_school'] ?? '');
$percentage = trim($_POST['percentage'] ?? '');
$transport = trim($_POST['transport_mode'] ?? 'Day Scholar');
$address = trim($_POST['address'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 120) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Enter a valid student name (2 to 120 characters)']);
    exit;
}

if (mb_strlen($fatherName) > 120) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Guardian name must be under 120 characters']);
    exit;
}

if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Enter a valid 10-digit Indian mobile number']);
    exit;
}

if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Enter a valid email address']);
    exit;
}

if ($class === '' || mb_strlen($class) > 100) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Select a valid class or stream']);
    exit;
}

$allowedGenders = ['Male', 'Female', 'Other', 'Not Specified'];
if (!in_array($gender, $allowedGenders, true)) {
    $gender = 'Not Specified';
}

$allowedTransport = ['Day Scholar', 'College Bus', 'Hostel'];
if (!in_array($transport, $allowedTransport, true)) {
    $transport = 'Day Scholar';
}

$dobFormatted = null;
if ($dob !== '') {
    $dt = DateTime::createFromFormat('Y-m-d', $dob);
    if ($dt && $dt->format('Y-m-d') === $dob && (int)$dt->format('Y') >= 1995 && $dt <= new DateTime('today')) {
        $dobFormatted = $dob;
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Enter a valid date of birth']);
        exit;
    }
}

if (mb_strlen($prevSchool) > 180) $prevSchool = mb_substr($prevSchool, 0, 180);
if (mb_strlen($percentage) > 30) $percentage = mb_substr($percentage, 0, 30);
if (mb_strlen($address) > 300) $address = mb_substr($address, 0, 300);

try {
    $pdo = Database::getConnection();

    // Generate collision-safe unique registration number using CSPRNG
    $regNo = '';
    $checkStmt = $pdo->prepare("SELECT 1 FROM admissions WHERE registration_no = :reg LIMIT 1");
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $candidate = 'NIC-2026-' . random_int(10000, 99999);
        $checkStmt->execute([':reg' => $candidate]);
        if (!$checkStmt->fetchColumn()) {
            $regNo = $candidate;
            break;
        }
    }
    if ($regNo === '') {
        $regNo = 'NIC-2026-' . strtoupper(bin2hex(random_bytes(3)));
    }

    $stmt = $pdo->prepare(
        "INSERT INTO admissions (registration_no, student_name, father_name, dob, gender, phone, email, class_applied, previous_school, percentage, transport_mode, address, status)
         VALUES (:reg, :name, :fname, :dob, :gender, :phone, :email, :class, :pschool, :pct, :trans, :addr, 'Pending')"
    );
    $stmt->execute([
        ':reg' => $regNo,
        ':name' => $name,
        ':fname' => $fatherName !== '' ? $fatherName : null,
        ':dob' => $dobFormatted,
        ':gender' => $gender,
        ':phone' => $phone,
        ':email' => $email !== '' ? $email : null,
        ':class' => $class,
        ':pschool' => $prevSchool !== '' ? $prevSchool : null,
        ':pct' => $percentage !== '' ? $percentage : null,
        ':trans' => $transport,
        ':addr' => $address !== '' ? $address : null
    ]);
    $newAdmId = (int)$pdo->lastInsertId();

    try {
        ensure_crm_schema($pdo);
        $ip = nic_client_ip();
        $pdo->prepare("INSERT INTO crm_activities (lead_type, lead_id, activity_type, summary, details, priority, created_by) VALUES ('admission', :lid, 'Stage Change', 'Online Application Received', :dtl, 'Warm', 'system')")
            ->execute([':lid' => $newAdmId, ':dtl' => "Applied for {$class} ({$transport})"]);
        $pdo->prepare("INSERT INTO analytics_events (visitor_hash, session_id, event_type, event_category, element_label, target_url, page_path, ip_address) VALUES ('form_submit', :sid, 'admission_submit', 'Conversion', :lbl, '/admissions', :pp, :ip)")
            ->execute([
                ':sid' => session_id() ? mb_substr(hash('sha256', session_id()), 0, 32) : 'form',
                ':lbl' => mb_substr("Admission Submitted: {$class}", 0, 180),
                ':pp' => '/admissions',
                ':ip' => $ip,
            ]);
    } catch (Throwable $ignore) {}

    echo json_encode([
        'success' => true,
        'registration_no' => $regNo,
        'student_name' => $name,
        'father_name' => $fatherName,
        'class_applied' => $class,
        'phone' => $phone,
        'message' => 'Your admission registration has been submitted'
    ]);
} catch (Exception $e) {
    error_log("Admission Submission Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to save application right now. Please try again or call the office helpline']);
}
