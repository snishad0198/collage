<?php
/**
 * Core Helper Functions & Security Utilities
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * HTML Escaping (prevents XSS)
 */
function e($str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Safe JSON-LD Script Encoding (prevents script breakout)
 */
function json_ld_encode(array $data): string {
    return json_encode(
        $data,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?: '{}';
}

/**
 * Validate safe hyperlink href (blocks javascript:, data:, vbscript:)
 */
function safe_href(?string $url, string $fallback = '#'): string {
    $raw = trim(str_replace(["\0", "\r", "\n"], '', (string)$url));
    if ($raw === '') {
        return $fallback;
    }
    $decoded = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $normalized = preg_replace('/[\x00-\x20]+/', '', strtolower($decoded));
    if (preg_match('/^(javascript|data|vbscript):/i', $normalized)) {
        return $fallback;
    }
    if (
        str_starts_with($raw, '#') ||
        str_starts_with($raw, '/') ||
        preg_match('/^(https?:|mailto:|tel:)/i', $raw) ||
        preg_match('/^[a-zA-Z0-9_.\-\/]+\.php([?#].*)?$/', $raw)
    ) {
        return $raw;
    }
    return $fallback;
}

/**
 * Validate relative local asset or uploaded path (blocks traversal & schemes)
 */
function safe_media_path(?string $path, string $fallback = 'assets/images/hero-campus.jpg'): string {
    $clean = trim(str_replace(["\0", "\\"], ['', '/'], (string)$path));
    $clean = ltrim($clean, '/');
    if ($clean === '' || str_contains($clean, '..') || preg_match('/^(javascript|data|vbscript):/i', $clean)) {
        return $fallback;
    }
    if (str_starts_with($clean, 'assets/') || str_starts_with($clean, 'uploads/')) {
        return $clean;
    }
    return $fallback;
}

/**
 * Sanitize CMS Rich HTML (allowlist tags & attributes, strip scripts/events)
 */
function sanitize_rich_html(string $html): string {
    if (trim($html) === '') {
        return '';
    }
    if (!class_exists('DOMDocument')) {
        return strip_tags($html, '<p><br><h2><h3><h4><h5><h6><ul><ol><li><strong><b><em><i><u><table><thead><tbody><tr><th><td><blockquote><code><pre><hr>');
    }

    $allowedTags = [
        'p', 'br', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li',
        'strong', 'b', 'em', 'i', 'u', 'blockquote', 'code', 'pre', 'hr',
        'table', 'thead', 'tbody', 'tr', 'th', 'td', 'a', 'img', 'div', 'span'
    ];
    $allowedAttrs = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height'],
        'table' => ['class'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
    ];

    $dom = new DOMDocument('1.0', 'UTF-8');
    $prevErrors = libxml_use_internal_errors(true);
    $wrapped = '<!DOCTYPE html><html><body><div id="__cms_root__">' . $html . '</div></body></html>';
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prevErrors);

    $root = $dom->getElementById('__cms_root__');
    if (!$root) {
        return e(strip_tags($html));
    }

    $cleanNode = function (DOMNode $node) use (&$cleanNode, $allowedTags, $allowedAttrs): void {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (!in_array($tag, $allowedTags, true)) {
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'form', 'input', 'textarea', 'button', 'meta', 'link'], true)) {
                        $node->removeChild($child);
                        continue;
                    }
                    // Unwrap disallowed formatting tags while preserving inner clean content
                    $cleanNode($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }

                // Filter attributes
                $tagAllowed = $allowedAttrs[$tag] ?? [];
                $attrNames = [];
                foreach ($child->attributes as $attr) {
                    $attrNames[] = $attr->nodeName;
                }
                foreach ($attrNames as $attrName) {
                    $lowerAttr = strtolower($attrName);
                    if (str_starts_with($lowerAttr, 'on') || !in_array($lowerAttr, $tagAllowed, true)) {
                        $child->removeAttribute($attrName);
                        continue;
                    }
                    $val = $child->getAttribute($attrName);
                    if ($lowerAttr === 'href') {
                        $safe = safe_href($val, '');
                        if ($safe === '') {
                            $child->removeAttribute($attrName);
                        } else {
                            $child->setAttribute('href', $safe);
                        }
                    } elseif ($lowerAttr === 'src') {
                        $cleanSrc = safe_media_path($val, '');
                        if ($cleanSrc === '' && !preg_match('#^https?://#i', trim($val))) {
                            $child->removeAttribute($attrName);
                        }
                    } elseif ($lowerAttr === 'target') {
                        if ($val === '_blank') {
                            $child->setAttribute('rel', 'noopener noreferrer');
                        } else {
                            $child->removeAttribute('target');
                        }
                    }
                }
                $cleanNode($child);
            } elseif ($child instanceof DOMComment) {
                $node->removeChild($child);
            }
        }
    };

    $cleanNode($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $dom->saveHTML($child);
    }
    return $out;
}

/**
 * Neutralize CSV Formula Injection (CWE-1236)
 */
function csv_safe_cell($value): string {
    $str = (string)$value;
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        return "'" . $str;
    }
    return $str;
}

/**
 * Flat Institutional Brand Crest Mark
 * Renders a crisp flat monogram crest by default, or custom uploaded logo if configured.
 */
function render_brand_mark(string $logoUrl, string $alt = 'Nishad Inter College', int $size = 36, string $class = 'brand-crest-mark'): string {
    $cleanLogo = trim($logoUrl);
    if ($cleanLogo !== '' && $cleanLogo !== 'assets/images/logo.png' && str_starts_with(safe_media_path($cleanLogo, ''), 'uploads/')) {
        return '<img src="' . e(media_url($cleanLogo)) . '" alt="' . e($alt) . '" class="' . e($class) . '" width="' . $size . '" height="' . $size . '">';
    }
    return '<span class="' . e($class) . ' brand-crest-svg" aria-hidden="true" style="width:' . $size . 'px;height:' . $size . 'px;">'
        . '<svg viewBox="0 0 36 36" width="' . $size . '" height="' . $size . '" fill="none" xmlns="http://www.w3.org/2000/svg">'
        . '<rect x="1" y="1" width="34" height="34" rx="8" fill="currentColor" fill-opacity="0.08" stroke="currentColor" stroke-width="1.5"/>'
        . '<path d="M10 26V14.5C10 10.91 13.58 8 18 8C22.42 8 26 10.91 26 14.5V26" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>'
        . '<path d="M13.5 26V17.5C13.5 15.29 15.51 13.5 18 13.5C20.49 13.5 22.5 15.29 22.5 17.5V26" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>'
        . '<path d="M8 26H28" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>'
        . '<circle cx="18" cy="18.5" r="1.5" fill="currentColor"/>'
        . '</svg>'
        . '</span>';
}

/**
 * CSRF Token Generator
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output Hidden CSRF Input Field
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify CSRF Token
 */
function verify_csrf_token(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Verify Same-Origin on state-changing HTTP requests
 */
function verify_request_origin(): bool {
    if (php_sapi_name() === 'cli') {
        return true;
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        $parsedOrigin = parse_url($origin);
        if (!$parsedOrigin) {
            return false;
        }
        $allowed = array_filter([SITE_BASE_URL, ADMIN_BASE_URL]);
        $rawHost = $_SERVER['HTTP_HOST'] ?? '';
        if (preg_match('/^[a-zA-Z0-9.-]+(:\d{1,5})?$/', $rawHost)) {
            $scheme = (function_exists('nic_is_https_request') && nic_is_https_request()) ? 'https://' : 'http://';
            $allowed[] = $scheme . $rawHost;
        }
        foreach ($allowed as $base) {
            $parsedBase = parse_url($base);
            if ($parsedBase &&
                strtolower($parsedBase['host'] ?? '') === strtolower($parsedOrigin['host'] ?? '') &&
                strtolower($parsedBase['scheme'] ?? '') === strtolower($parsedOrigin['scheme'] ?? '')) {
                return true;
            }
        }
        return false;
    }
    return true;
}

/**
 * File-based IP Rate Limiter (atomic flock inside protected config/ratelimit)
 */
function check_rate_limit(string $bucket, int $maxRequests = 15, int $windowSeconds = 900): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $dir = APP_ROOT . '/config/ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
        if (!file_exists($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "Require all denied\n");
        }
    }
    $key = hash('sha256', $bucket . '|' . $ip);
    $file = $dir . '/' . $key . '.json';
    $now = time();

    $fh = @fopen($file, 'c+');
    if (!$fh) {
        return true;
    }
    if (!flock($fh, LOCK_EX)) {
        fclose($fh);
        return true;
    }

    $raw = stream_get_contents($fh);
    $timestamps = json_decode($raw ?: '[]', true);
    if (!is_array($timestamps)) {
        $timestamps = [];
    }
    $timestamps = array_values(array_filter($timestamps, fn($ts) => is_int($ts) && ($now - $ts) < $windowSeconds));

    if (count($timestamps) >= $maxRequests) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return false;
    }

    $timestamps[] = $now;
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($timestamps));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return true;
}

/**
 * Global Settings Cache
 */
function get_all_settings(bool $refresh = false): array {
    static $settings = null;
    if ($settings === null || $refresh) {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
            $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Exception $e) {
            $settings = [];
        }
    }
    return $settings;
}

/**
 * Retrieve Single Setting with Fallback
 */
function get_setting(string $key, $default = ''): string {
    $settings = get_all_settings();
    return $settings[$key] ?? $default;
}

/**
 * Update or Insert a Setting
 */
function update_setting(string $key, $value, string $group = 'general'): bool {
    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value, setting_group) 
                                VALUES (:key, :val, :grp) 
                                ON DUPLICATE KEY UPDATE setting_value = :val2, setting_group = :grp2");
        $ok = $stmt->execute([
            ':key' => $key,
            ':val' => $value,
            ':grp' => $group,
            ':val2' => $value,
            ':grp2' => $group
        ]);
        if ($ok) {
            get_all_settings(true);
        }
        return $ok;
    } catch (Exception $e) {
        error_log("update_setting error: " . $e->getMessage());
        return false;
    }
}

/**
 * Safe File Upload Handler
 * Validates subfolder, extension, MIME type, image/PDF magic content, generates random filename
 */
function upload_file(array $file, array $allowedExts, string $subfolder = 'images'): array {
    $subfolderClean = trim(str_replace('\\', '/', $subfolder), '/');
    if (!in_array($subfolderClean, ['images', 'documents'], true)) {
        return ['success' => false, 'error' => 'Invalid upload directory.'];
    }

    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Invalid upload parameters.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize.',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by PHP extension.'
        ];
        return ['success' => false, 'error' => $errors[$file['error']] ?? 'Unknown upload error.'];
    }

    if ($file['size'] <= 0 || $file['size'] > 10 * 1024 * 1024) {
        return ['success' => false, 'error' => 'File size must be between 1 byte and 10 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return ['success' => false, 'error' => 'Invalid file format. Allowed: ' . implode(', ', $allowedExts)];
    }

    // MIME verification
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];

    if (!isset($allowedMimes[$ext]) || $mime !== $allowedMimes[$ext]) {
        if ($ext === 'pdf' && in_array($mime, ['application/pdf', 'application/x-pdf', 'application/acrobat'], true)) {
            // Valid PDF variant
        } else {
            return ['success' => false, 'error' => 'File contents did not match extension (MIME mismatch).'];
        }
    }

    // Verify image integrity or PDF magic header
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        if (@getimagesize($file['tmp_name']) === false) {
            return ['success' => false, 'error' => 'Uploaded file is not a valid image.'];
        }
    } elseif ($ext === 'pdf') {
        $head = @file_get_contents($file['tmp_name'], false, null, 0, 5);
        if ($head !== '%PDF-') {
            return ['success' => false, 'error' => 'Uploaded file is not a valid PDF document.'];
        }
    }

    $targetDir = APP_ROOT . '/uploads/' . $subfolderClean;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = $targetDir . '/' . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'error' => 'Failed to save uploaded file.'];
    }
    @chmod($destination, 0644);

    return [
        'success' => true,
        'filename' => $safeName,
        'relative_path' => 'uploads/' . $subfolderClean . '/' . $safeName,
        'full_path' => $destination
    ];
}

/**
 * Generate SEO-Friendly URL Slug
 */
function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $converted = @iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    if ($converted !== false) {
        $text = $converted;
    }
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    return strtolower($text ?: 'post-' . time());
}

/**
 * Clean Date Formatter
 */
function format_date(?string $date, string $format = 'd M Y'): string {
    if (!$date) return 'N/A';
    try {
        $d = new DateTime($date);
        return $d->format($format);
    } catch (Exception $e) {
        return e($date);
    }
}

/**
 * Truncate String to Character Limit with Ellipsis
 */
function truncate_words(string $text, int $limit = 120): string {
    $clean = trim(strip_tags($text));
    if (mb_strlen($clean) <= $limit) return $clean;
    return mb_substr($clean, 0, $limit) . '...';
}

/**
 * Audit Log Helper
 */
function log_audit(string $action, string $details = '', ?int $adminId = null, string $username = 'admin'): void {
    try {
        $pdo = Database::getConnection();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO audit_logs (admin_id, username, action, details, ip_address) VALUES (:aid, :u, :a, :d, :ip)");
        $stmt->execute([
            ':aid' => $adminId,
            ':u' => $username,
            ':a' => $action,
            ':d' => $details,
            ':ip' => $ip
        ]);
    } catch (Exception $e) {
        error_log("Audit log failed: " . $e->getMessage());
    }
}
