<?php
/**
 * Nishad Inter College - Global Configuration & Security Setup
 */

// Start output buffering to prevent headers already sent issues
if (!ob_get_level()) {
    ob_start();
}

// Prevent direct execution if required
defined('APP_ROOT') or define('APP_ROOT', dirname(__DIR__));

// Timezone setup for India (IST)
date_default_timezone_set('Asia/Kolkata');

// Error reporting: E_ALL logged to protected config directory
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/config/error.log');

// Load optional installer configuration first, then optional .env file
$installedConfigPath = APP_ROOT . '/config/installed_config.php';
$installedCfg = [];
if (is_file($installedConfigPath)) {
    $loadedCfg = include $installedConfigPath;
    if (is_array($loadedCfg)) {
        $installedCfg = $loadedCfg;
    }
}

if (is_file(APP_ROOT . '/.env')) {
    $envLines = file(APP_ROOT . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($envLines)) {
        foreach ($envLines as $envLine) {
            $envLine = trim($envLine);
            if ($envLine === '' || str_starts_with($envLine, '#')) continue;
            if (str_contains($envLine, '=')) {
                [$k, $v] = explode('=', $envLine, 2);
                $k = trim($k);
                $v = trim($v);
                if (strlen($v) >= 2 && (($v[0] === '"' && $v[strlen($v) - 1] === '"') || ($v[0] === "'" && $v[strlen($v) - 1] === "'"))) {
                    $v = substr($v, 1, -1);
                }
                if ($k !== '' && !array_key_exists($k, $_ENV)) {
                    $_ENV[$k] = $v;
                    if (function_exists('putenv')) {
                        @putenv("$k=$v");
                    }
                }
            }
        }
    }
}

if (!function_exists('is_app_installed')) {
    function is_app_installed(): bool {
        return is_file(APP_ROOT . '/config/installed.lock') || is_file(APP_ROOT . '/config/installed_config.php');
    }
}

if (!function_exists('nic_is_https_request')) {
    function nic_is_https_request(): bool {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) === 'https') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
            return true;
        }
        if (!empty($_SERVER['HTTP_CF_VISITOR']) && str_contains(strtolower((string)$_SERVER['HTTP_CF_VISITOR']), '"https"')) {
            return true;
        }
        return false;
    }
}

// Secure Session Configuration
if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_path', '/');
    ini_set('session.cookie_samesite', 'Lax');
    if (nic_is_https_request()) {
        ini_set('session.cookie_secure', '1');
    }
    $cookieDomain = $installedCfg['SESSION_COOKIE_DOMAIN'] ?? $_ENV['SESSION_COOKIE_DOMAIN'] ?? '';
    if (!empty($cookieDomain)) {
        ini_set('session.cookie_domain', $cookieDomain);
    }
    session_start();
}

// Database Credentials (Installer config, Environment, or Defaults)
define('DB_HOST', (string)($installedCfg['DB_HOST'] ?? $_ENV['DB_HOST'] ?? 'localhost'));
define('DB_PORT', (string)($installedCfg['DB_PORT'] ?? $_ENV['DB_PORT'] ?? '3306'));
define('DB_NAME', (string)($installedCfg['DB_NAME'] ?? $_ENV['DB_NAME'] ?? 'nishad_college_db'));
define('DB_USER', (string)($installedCfg['DB_USER'] ?? $_ENV['DB_USER'] ?? 'root'));
define('DB_PASS', (string)($installedCfg['DB_PASS'] ?? $_ENV['DB_PASS'] ?? ''));

// Current Request Detection (validate HTTP_HOST to prevent Host header injection)
$protocol = nic_is_https_request() ? "https://" : "http://";
$rawHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$currentHost = preg_match('/^[a-zA-Z0-9.-]+(:\d{1,5})?$/', $rawHost) ? $rawHost : 'localhost';
$currentScript = $_SERVER['SCRIPT_NAME'] ?? '';
$scriptDir = str_replace('\\', '/', dirname($currentScript));
$scriptDir = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');

// Detect if this execution is running directly from the admin folder as DocumentRoot
$scriptFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
$adminDirNormalized = str_replace('\\', '/', APP_ROOT . '/admin');
$isDirectAdminHost = false;

// If DocumentRoot points directly to admin/ OR script is inside admin without /admin in URL
if (str_starts_with($scriptFile, $adminDirNormalized)) {
    if (!str_contains($currentScript, '/admin/') && !str_ends_with($currentScript, '/admin')) {
        $isDirectAdminHost = true;
    }
}

// Allow explicit override via environment or host pattern (e.g. admin.*)
$envIsAdminHost = $installedCfg['IS_ADMIN_HOST'] ?? $_ENV['IS_ADMIN_HOST'] ?? null;
if ($envIsAdminHost !== null && $envIsAdminHost !== '') {
    $isDirectAdminHost = filter_var($envIsAdminHost, FILTER_VALIDATE_BOOLEAN);
} elseif (str_starts_with(strtolower($currentHost), 'admin.')) {
    $isDirectAdminHost = true;
}

define('IS_STANDALONE_ADMIN', $isDirectAdminHost);

// Public Site Base URL
$configuredSiteUrl = trim((string)($installedCfg['SITE_BASE_URL'] ?? $_ENV['SITE_BASE_URL'] ?? ''));
if ($configuredSiteUrl !== '') {
    define('SITE_BASE_URL', rtrim($configuredSiteUrl, '/'));
} else {
    if (IS_STANDALONE_ADMIN) {
        if (str_contains($currentHost, '127.0.0.1') || str_contains($currentHost, 'localhost')) {
            define('SITE_BASE_URL', $protocol . $currentHost);
        } else {
            define('SITE_BASE_URL', $protocol . preg_replace('#^admin\.#i', '', $currentHost));
        }
    } else {
        $baseDir = rtrim((string)preg_replace('#/(?:admin|api)(?:/.*)?$#', '', $scriptDir), '/');
        define('SITE_BASE_URL', $protocol . $currentHost . ($baseDir ? $baseDir : ''));
    }
}

// Admin Base URL
$configuredAdminUrl = trim((string)($installedCfg['ADMIN_BASE_URL'] ?? $_ENV['ADMIN_BASE_URL'] ?? ''));
if ($configuredAdminUrl !== '') {
    define('ADMIN_BASE_URL', rtrim($configuredAdminUrl, '/'));
} else {
    if (IS_STANDALONE_ADMIN) {
        define('ADMIN_BASE_URL', $protocol . $currentHost . ($scriptDir ? $scriptDir : ''));
    } else {
        define('ADMIN_BASE_URL', SITE_BASE_URL . '/admin');
    }
}

// Maintain backwards compatibility for BASE_URL
define('BASE_URL', IS_STANDALONE_ADMIN ? ADMIN_BASE_URL : SITE_BASE_URL);

// Media / Uploads Base URL
$configuredMediaUrl = trim((string)($installedCfg['MEDIA_BASE_URL'] ?? $_ENV['MEDIA_BASE_URL'] ?? ''));
if ($configuredMediaUrl !== '') {
    define('MEDIA_BASE_URL', rtrim($configuredMediaUrl, '/'));
} else {
    define('MEDIA_BASE_URL', SITE_BASE_URL . '/uploads');
}

// Uploads Physical Directories
define('UPLOAD_DIR', APP_ROOT . '/uploads');
define('UPLOAD_IMAGES_DIR', APP_ROOT . '/uploads/images');
define('UPLOAD_DOCS_DIR', APP_ROOT . '/uploads/documents');

/**
 * URL Helper Functions
 */
function admin_url(string $path = ''): string {
    $cleanPath = ltrim($path, '/');
    return rtrim(ADMIN_BASE_URL, '/') . ($cleanPath !== '' ? '/' . $cleanPath : '');
}

function site_url(string $path = ''): string {
    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return rtrim(SITE_BASE_URL, '/') . '/';
    }

    if (preg_match('~^index\.(?:php|html)([?#].*)?$~i', $cleanPath, $m)) {
        return rtrim(SITE_BASE_URL, '/') . '/' . ($m[1] ?? '');
    }

    if (preg_match('~^blog-detail\.php\?slug=([^&#]+)(?:&([^#]*))?(#.*)?$~i', $cleanPath, $m)) {
        $tail = '';
        if (!empty($m[2])) $tail .= '?' . $m[2];
        if (!empty($m[3])) $tail .= $m[3];
        return rtrim(SITE_BASE_URL, '/') . '/blog/' . $m[1] . $tail;
    }

    if ($cleanPath === 'sitemap.php') {
        return rtrim(SITE_BASE_URL, '/') . '/sitemap.xml';
    }

    if (preg_match('~^(admissions|courses|fees|notices|faculty|infrastructure|gallery|blogs|downloads|contact|verify-student|disclosure|privacy|terms)\.php([?#].*)?$~i', $cleanPath, $m)) {
        return rtrim(SITE_BASE_URL, '/') . '/' . $m[1] . ($m[2] ?? '');
    }

    return rtrim(SITE_BASE_URL, '/') . '/' . $cleanPath;
}

function media_url(string $path = ''): string {
    $cleanPath = trim(str_replace(["\0", "\\"], ['', '/'], $path));
    $cleanPath = ltrim($cleanPath, '/');
    if (preg_match('#^(javascript|data|vbscript):#i', $cleanPath)) {
        return rtrim(SITE_BASE_URL, '/') . '/assets/images/hero-campus.jpg';
    }
    if (str_starts_with($cleanPath, 'http://') || str_starts_with($cleanPath, 'https://')) {
        return $cleanPath;
    }
    if (str_contains($cleanPath, '..')) {
        return rtrim(SITE_BASE_URL, '/') . '/assets/images/hero-campus.jpg';
    }
    // If path starts with assets/, resolve against public site base URL
    if (str_starts_with($cleanPath, 'assets/')) {
        return rtrim(SITE_BASE_URL, '/') . '/' . $cleanPath;
    }
    // If path starts with uploads/, strip it since MEDIA_BASE_URL already includes uploads
    if (str_starts_with($cleanPath, 'uploads/')) {
        $cleanPath = substr($cleanPath, 8);
    }
    return rtrim(MEDIA_BASE_URL, '/') . ($cleanPath !== '' ? '/' . $cleanPath : '');
}

// Security HTTP Headers & CORS for Multi-Domain
if (!headers_sent() && php_sapi_name() !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://www.googletagmanager.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: https:; frame-src 'self' https://maps.google.com https://www.google.com; connect-src 'self' https://www.google-analytics.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");

    // Allow cross-origin requests between main site and admin domain if specified
    if (isset($_SERVER['HTTP_ORIGIN'])) {
        $origin = $_SERVER['HTTP_ORIGIN'];
        $allowedOrigins = array_filter([SITE_BASE_URL, ADMIN_BASE_URL]);
        if (in_array($origin, $allowedOrigins, true)) {
            header("Access-Control-Allow-Origin: {$origin}");
            header("Vary: Origin");
            header("Access-Control-Allow-Credentials: true");
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
            header("Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-CSRF-Token");
        }
    }
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

