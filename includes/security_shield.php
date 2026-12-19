<?php
/**
 * Active Application Security Shield (SQL Injection, XSS, LFI, Null-Byte & IP Firewall)
 * Works alongside Strict PDO Prepared Statements & SafeLine Audit Baseline.
 */

require_once __DIR__ . '/crm_schema.php';

function nic_client_ip(): string {
    $ip = trim($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function nic_detect_payload(string $value, bool $allowRichHtml = false): ?array {
    if ($value === '') {
        return null;
    }

    $candidates = [$value];
    $decodedOnce = urldecode($value);
    if ($decodedOnce !== $value) {
        $candidates[] = $decodedOnce;
        $decodedTwice = urldecode($decodedOnce);
        if ($decodedTwice !== $decodedOnce) {
            $candidates[] = $decodedTwice;
        }
    }

    foreach ($candidates as $text) {
        if (str_contains($text, "\0") || str_contains(strtolower($value), '%00')) {
            return ['Null Byte Injection', 'HIGH'];
        }

        // Unambiguous SQL Injection signatures (zero false positives on natural prose)
        $sqliPatterns = [
            '~(?i)\bunion\b(?:\s+all|\s+distinct)?\s*\(?\s*\bselect\b~',
            '~(?i)(?:\'|\"|%27|%22)\s*(?:or|and)\s+(?:[\'\"\d]+\s*=\s*[\'\"\d]+|true\b|false\b)~',
            '~(?i)(?:^|[\s;(])(?:or|and)\s+\d+\s*=\s*\d+(?:\s*--|\s*#|\s*$|;)~',
            '~(?i)\b(?:sleep|benchmark)\s*\(\s*\d+|\bwaitfor\s+delay\b|\bpg_sleep\s*\(~',
            '~(?i)\binformation_schema\b|\bload_file\s*\(|\binto\s+(?:out|dump)file\b|\bexec\s+(?:xp_|sp_)~',
            '~(?i);\s*(?:drop\s+(?:table|database)|truncate\s+table|delete\s+from|alter\s+table|create\s+table)~',
            '~(?i)/\*!|\*/\s*(?:or|and|union|select)|(?:\'|\"|\d)\s+--\s*$~',
        ];
        foreach ($sqliPatterns as $rx) {
            if (preg_match($rx, $text)) {
                return ['SQL Injection Attempt', 'CRITICAL'];
            }
        }

        // Directory Traversal / Local File Inclusion
        $lfiPatterns = [
            '~(?i)(?:\.\./|\.\.\\\\|/etc/passwd|/etc/shadow|/proc/self/environ|boot\.ini|windows[/\\\\]win\.ini)~',
        ];
        foreach ($lfiPatterns as $rx) {
            if (preg_match($rx, $text)) {
                return ['Path Traversal / LFI Probe', 'HIGH'];
            }
        }

        // Cross-Site Scripting (skip only for authenticated admin rich HTML fields)
        if (!$allowRichHtml) {
            $xssPatterns = [
                '~(?i)<\s*script\b|(?:java|vb)script\s*:|\bon(?:error|load|mouseover|focus|submit)\s*=~',
            ];
            foreach ($xssPatterns as $rx) {
                if (preg_match($rx, $text)) {
                    return ['XSS Payload Probe', 'HIGH'];
                }
            }
        }
    }

    return null;
}

function nic_block_response(string $title, string $detail): void {
    $isJsonEndpoint = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
    http_response_code(403);
    if ($isJsonEndpoint) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => $title . ': ' . $detail]);
    } else {
        $errorCode = 403;
        echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1.0'><title>403 · Request Blocked</title></head><body style='font-family:system-ui,-apple-system,sans-serif;background:#F7F4EE;color:#1F1B16;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;'><div style='max-width:480px;background:#FFFFFF;border:1px solid rgba(31,27,22,0.14);border-radius:12px;padding:32px;text-align:center;box-shadow:0 8px 24px rgba(31,27,22,0.08);'><div style='display:inline-block;padding:4px 12px;border-radius:6px;background:#FEE2E2;color:#991B1B;font-size:13px;font-weight:600;margin-bottom:14px;'>Security Shield · HTTP 403</div><h1 style='margin:0 0 10px 0;font-size:22px;font-weight:600;'>" . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</h1><p style='margin:0;color:#524B42;font-size:15px;line-height:1.6;'>" . htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') . "</p></div></body></html>";
    }
    exit;
}

function nic_run_security_shield(): void {
    static $ran = false;
    if ($ran || php_sapi_name() === 'cli' || defined('IS_ERROR_PAGE') || defined('SKIP_SECURITY_SHIELD')) {
        return;
    }
    $ran = true;

    $ip = nic_client_ip();

    // Never allow admin panel to lock itself out during emergency unblock via admin/security.php
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $isAdminArea = str_contains($scriptName, '/admin/');
    $isAdminLoggedIn = !empty($_SESSION['admin_id']);

    try {
        $pdo = Database::getConnection();
        ensure_crm_schema($pdo);

        // 1. Check IP Blocklist (skip locking out authenticated admin editing security rules)
        if (!($isAdminArea && $isAdminLoggedIn)) {
            $blkStmt = $pdo->prepare("SELECT reason FROM blocked_ips WHERE ip_address = :ip AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1");
            $blkStmt->execute([':ip' => $ip]);
            $blocked = $blkStmt->fetchColumn();
            if ($blocked !== false) {
                nic_block_response('Access Blocked by Firewall', 'Your IP address is temporarily blocked from accessing this portal.');
            }
        }

        // Determine Shield Mode ('block' | 'monitor')
        $modeStmt = $pdo->query("SELECT setting_value FROM site_settings WHERE setting_key = 'waf_mode' LIMIT 1");
        $wafMode = $modeStmt ? ($modeStmt->fetchColumn() ?: 'block') : 'block';
    } catch (Throwable $e) {
        $pdo = null;
        $wafMode = 'block';
    }

    // Check raw URI path & query string
    $reqUri = $_SERVER['REQUEST_URI'] ?? '';
    $threat = nic_detect_payload($reqUri, false);
    $badParam = 'REQUEST_URI';
    $badPayload = $reqUri;

    // Check GET, POST, COOKIE
    if (!$threat) {
        $richAllowedFields = ['content', 'custom_head_code', 'custom_footer_code', 'meta_description'];
        $inspectArray = static function (array $arr, string $prefix, bool $checkRich) use (&$threat, &$badParam, &$badPayload, $richAllowedFields, &$inspectArray) {
            foreach ($arr as $k => $v) {
                $keyStr = $prefix . '.' . (string)$k;
                if (is_array($v)) {
                    $inspectArray($v, $keyStr, $checkRich);
                    if ($threat) return;
                } else {
                    $allowHtml = $checkRich && in_array((string)$k, $richAllowedFields, true);
                    $res = nic_detect_payload((string)$v, $allowHtml);
                    if ($res !== null) {
                        $threat = $res;
                        $badParam = $keyStr;
                        $badPayload = (string)$v;
                        return;
                    }
                }
            }
        };

        $inspectArray($_GET, 'GET', false);
        if (!$threat) $inspectArray($_POST, 'POST', $isAdminArea && $isAdminLoggedIn);
        if (!$threat) $inspectArray($_COOKIE, 'COOKIE', false);
    }

    if (!$threat) {
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        if ($ua !== '') {
            $uaCheck = nic_detect_payload($ua, false);
            if ($uaCheck !== null) {
                $threat = $uaCheck;
                $badParam = 'User-Agent';
                $badPayload = $ua;
            }
        }
    }

    if ($threat !== null) {
        [$threatType, $severity] = $threat;
        $actionTaken = ($wafMode === 'monitor') ? 'Monitored' : 'Blocked';

        if ($pdo instanceof PDO) {
            try {
                $logStmt = $pdo->prepare("INSERT INTO security_threats (ip_address, threat_type, severity, request_method, request_uri, param_name, payload_snippet, user_agent, action_taken) VALUES (:ip, :tt, :sev, :rm, :uri, :pm, :pl, :ua, :act)");
                $logStmt->execute([
                    ':ip' => $ip,
                    ':tt' => mb_substr($threatType, 0, 60),
                    ':sev' => $severity,
                    ':rm' => mb_substr((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'), 0, 10),
                    ':uri' => mb_substr($reqUri, 0, 400),
                    ':pm' => mb_substr($badParam, 0, 80),
                    ':pl' => mb_substr($badPayload, 0, 480),
                    ':ua' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
                    ':act' => $actionTaken,
                ]);
            } catch (Throwable $e) {
            }
        }

        if ($wafMode !== 'monitor') {
            nic_block_response('Security Violation Detected', 'Request blocked by SQL Injection & Application Shield (' . $threatType . ').');
        }
    }
}
