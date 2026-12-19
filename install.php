<?php
/**
 * Nishad Inter College - Beginner-Friendly Web Installer
 * Configures Site URL, MySQL database, schema, seed data, admin account,
 * Apache routing/error paths, robots.txt, and permanently locks /install after setup.
 */

define('APP_ROOT', __DIR__);
define('IS_INSTALLER', true);
define('SKIP_SECURITY_SHIELD', true);

$lockFile = APP_ROOT . '/config/installed.lock';
$installedConfigFile = APP_ROOT . '/config/installed_config.php';

// =========================================================================
// HARD LOCK GATE: Once installed, nobody (not even admins) can access /install
// =========================================================================
if (is_file($lockFile) || is_file($installedConfigFile)) {
    if (php_sapi_name() === 'cli') {
        fwrite(STDERR, "Installer is permanently locked. Application is already installed.\n");
        exit(1);
    }
    http_response_code(403);
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    $scheme = ((!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) === 'https')) ? 'https' : 'http';
    $rawHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $safeHost = preg_match('/^[a-zA-Z0-9.-]+(:\d{1,5})?$/', $rawHost) ? $rawHost : 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/install.php'));
    $scriptDir = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
    $safeReturnUrl = $scheme . '://' . $safeHost . $scriptDir . '/';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>403 · Installer Disabled</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet"><style>:root{--color-background:#F7F4EE;--color-card:#FFFFFF;--color-foreground:#1F1B16;--color-muted:#524B42;--color-primary:#1A365D;--color-danger:#991B1B;--color-danger-bg:#FEE2E2;}*{box-sizing:border-box}body{font-family:"Instrument Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:var(--color-background);color:var(--color-foreground);display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;line-height:1.6}.card{max-width:480px;width:100%;background:var(--color-card);border:1px solid rgba(31,27,22,0.14);border-radius:14px;padding:36px 32px;text-align:center;box-shadow:0 8px 24px rgba(31,27,22,0.08)}.badge{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;background:var(--color-danger-bg);color:var(--color-danger);font-size:0.8rem;font-weight:600;margin-bottom:16px}h1{font-family:"Newsreader",Georgia,serif;font-size:1.65rem;font-weight:500;margin:0 0 10px 0}p{margin:0 0 24px 0;color:var(--color-muted);font-size:0.95rem}.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:10px 20px;border-radius:8px;background:var(--color-primary);color:#FFFFFF;text-decoration:none;font-weight:500;font-size:0.92rem;transition:background 0.2s ease}.btn:hover{background:#142A4A}.btn:focus-visible{outline:2px solid var(--color-primary);outline-offset:3px}</style></head><body><main class="card" role="main"><div class="badge"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> HTTP 403 · Installer Locked</div><h1>Installer Disabled</h1><p>This website is already installed. For security, the <code>/install</code> setup route is permanently disabled for all visitors and administrators.</p><a class="btn" href="' . htmlspecialchars($safeReturnUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">Go to Website <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg></a></main></body></html>';
    exit;
}

if (php_sapi_name() === 'cli') {
    fwrite(STDERR, "Please run installation through your browser at /install.\n");
    exit(1);
}

require_once APP_ROOT . '/config/config.php';
require_once APP_ROOT . '/includes/functions.php';
require_once APP_ROOT . '/includes/crm_schema.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

// =========================================================================
// INSTALLER HELPERS
// =========================================================================

function nic_detect_install_base_url(): string {
    $scheme = nic_is_https_request() ? 'https' : 'http';
    $rawHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $host = preg_match('/^[a-zA-Z0-9.-]+(:\d{1,5})?$/', $rawHost) ? $rawHost : 'localhost';
    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/install.php');
    $baseDir = str_replace('\\', '/', dirname($scriptPath));
    $baseDir = ($baseDir === '/' || $baseDir === '.') ? '' : rtrim($baseDir, '/');
    return $scheme . '://' . $host . $baseDir;
}

function nic_normalize_site_url(string $rawUrl): ?string {
    $url = trim($rawUrl);
    if ($url === '') {
        return null;
    }
    if (!preg_match('#^https?://#i', $url)) {
        return null;
    }
    $parts = parse_url($url);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
        return null;
    }
    $scheme = strtolower($parts['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }
    $host = $parts['host'];
    if (!preg_match('/^[a-zA-Z0-9.-]+$/', $host)) {
        return null;
    }
    $port = isset($parts['port']) ? ':' . (int)$parts['port'] : '';
    $path = isset($parts['path']) ? rtrim($parts['path'], '/') : '';
    $path = preg_replace('#/install(?:\.php)?$#i', '', $path) ?? $path;
    $path = rtrim($path, '/');
    return $scheme . '://' . $host . $port . $path;
}

function nic_friendly_db_error(PDOException $e): string {
    $driverCode = (int)($e->errorInfo[1] ?? 0);
    $sqlState = (string)($e->errorInfo[0] ?? $e->getCode());
    return match (true) {
        $driverCode === 1045 || $sqlState === '28000' => 'Database authentication failed (Access Denied). Double-check your Database Username and Password.',
        $driverCode === 1044 => 'Database permission denied. Ensure this MySQL user is assigned to the database with ALL PRIVILEGES in cPanel/Hostinger.',
        $driverCode === 1049 => 'Database does not exist and could not be created automatically. Create the empty database in your hosting panel first.',
        in_array($driverCode, [2002, 2003, 2005, 2006], true) => 'Cannot reach the MySQL server at that Host and Port. On shared hosting, Host is usually "localhost" and Port is "3306".',
        default => 'Unable to connect to MySQL. Verify your database host, port, name, username, and password.'
    };
}

function nic_connect_mysql(string $host, int $port, string $dbName, string $user, string $pass, bool $createIfMissing = false): array {
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 6,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ];
    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
        return ['pdo' => $pdo, 'created_db' => false];
    } catch (PDOException $e) {
        $driverCode = (int)($e->errorInfo[1] ?? 0);
        if ($driverCode !== 1049) {
            throw $e;
        }
        $dsnNoDb = "mysql:host={$host};port={$port};charset=utf8mb4";
        $pdoServer = new PDO($dsnNoDb, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 6,
        ]);
        if (!$createIfMissing) {
            return ['pdo' => null, 'created_db' => false, 'server_reachable' => true];
        }
        $safeDb = str_replace('`', '``', $dbName);
        $pdoServer->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo = new PDO($dsn, $user, $pass, $options);
        return ['pdo' => $pdo, 'created_db' => true];
    }
}

function nic_split_sql_statements(string $sql): array {
    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
            }
            continue;
        }

        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingle && !$inDouble && !$inBacktick) {
            if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '#') {
                $inLineComment = true;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        if ($ch === '\\' && ($inSingle || $inDouble)) {
            $buffer .= $ch;
            if ($i + 1 < $len) {
                $buffer .= $sql[$i + 1];
                $i++;
            }
            continue;
        }

        if ($ch === "'" && !$inDouble && !$inBacktick) {
            if ($inSingle && $next === "'") {
                $buffer .= "''";
                $i++;
                continue;
            }
            $inSingle = !$inSingle;
            $buffer .= $ch;
            continue;
        }

        if ($ch === '"' && !$inSingle && !$inBacktick) {
            if ($inDouble && $next === '"') {
                $buffer .= '""';
                $i++;
                continue;
            }
            $inDouble = !$inDouble;
            $buffer .= $ch;
            continue;
        }

        if ($ch === '`' && !$inSingle && !$inDouble) {
            $inBacktick = !$inBacktick;
            $buffer .= $ch;
            continue;
        }

        if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}

function nic_update_htaccess_on_install(string $siteUrl): bool {
    $htaccessPath = APP_ROOT . '/.htaccess';
    if (!is_file($htaccessPath) || !is_writable($htaccessPath)) {
        return false;
    }
    $content = file_get_contents($htaccessPath);
    if ($content === false) {
        return false;
    }

    $urlPath = rtrim((string)(parse_url($siteUrl, PHP_URL_PATH) ?? ''), '/');
    $errPrefix = ($urlPath !== '' && $urlPath !== '/') ? $urlPath : '';

    $errBlock = "# BEGIN ERROR_DOCUMENTS\n"
        . "ErrorDocument 400 {$errPrefix}/error.php?code=400\n"
        . "ErrorDocument 403 {$errPrefix}/error.php?code=403\n"
        . "ErrorDocument 404 {$errPrefix}/error.php?code=404\n"
        . "ErrorDocument 500 {$errPrefix}/error.php?code=500\n"
        . "# END ERROR_DOCUMENTS";

    if (preg_match('/# BEGIN ERROR_DOCUMENTS.*?# END ERROR_DOCUMENTS/s', $content)) {
        $content = preg_replace('/# BEGIN ERROR_DOCUMENTS.*?# END ERROR_DOCUMENTS/s', $errBlock, $content, 1);
    }

    $lockBlock = "# BEGIN INSTALLER_ACCESS\n"
        . "    RewriteRule ^install(?:\\.php)?(?:/.*)?$ - [F,L,NC]\n"
        . "    # END INSTALLER_ACCESS";

    if (preg_match('/# BEGIN INSTALLER_ACCESS.*?# END INSTALLER_ACCESS/s', $content)) {
        $content = preg_replace('/# BEGIN INSTALLER_ACCESS.*?# END INSTALLER_ACCESS/s', $lockBlock, $content, 1);
    }

    return file_put_contents($htaccessPath, $content, LOCK_EX) !== false;
}

function nic_update_robots_on_install(string $siteUrl): bool {
    $robotsPath = APP_ROOT . '/robots.txt';
    if (!is_file($robotsPath) || !is_writable($robotsPath)) {
        return false;
    }
    $content = file_get_contents($robotsPath);
    if ($content === false) {
        return false;
    }
    $sitemapUrl = rtrim($siteUrl, '/') . '/sitemap.xml';
    if (preg_match('/^Sitemap:.*$/mi', $content)) {
        $content = preg_replace('/^Sitemap:.*$/mi', 'Sitemap: ' . $sitemapUrl, $content, 1);
    } else {
        $content .= "\nSitemap: " . $sitemapUrl . "\n";
    }
    return file_put_contents($robotsPath, $content, LOCK_EX) !== false;
}

// =========================================================================
// PRE-FLIGHT SYSTEM CHECKS
// =========================================================================

$uploadsCreatable = is_dir(APP_ROOT . '/uploads') ? is_writable(APP_ROOT . '/uploads') : is_writable(APP_ROOT);
$checks = [
    [
        'label' => 'PHP Version (' . PHP_VERSION . ')',
        'ok' => version_compare(PHP_VERSION, '8.0.0', '>='),
        'required' => true,
        'help' => 'Requires PHP 8.0 or newer.'
    ],
    [
        'label' => 'PDO MySQL Extension',
        'ok' => extension_loaded('pdo') && extension_loaded('pdo_mysql'),
        'required' => true,
        'help' => 'Enable pdo_mysql in your hosting PHP Selector.'
    ],
    [
        'label' => 'Core Extensions (mbstring, fileinfo, dom)',
        'ok' => extension_loaded('mbstring') && extension_loaded('fileinfo') && class_exists('DOMDocument'),
        'required' => true,
        'help' => 'Enable mbstring, fileinfo, and xml/dom extensions.'
    ],
    [
        'label' => 'Database Schema (setup.sql)',
        'ok' => is_file(APP_ROOT . '/setup.sql') && is_readable(APP_ROOT . '/setup.sql'),
        'required' => true,
        'help' => 'Make sure setup.sql was uploaded to the root folder.'
    ],
    [
        'label' => 'Config Folder Writable (config/)',
        'ok' => is_dir(APP_ROOT . '/config') && is_writable(APP_ROOT . '/config'),
        'required' => true,
        'help' => 'Set config/ directory permission to 755 or 775.'
    ],
    [
        'label' => 'Uploads Folder Writable (uploads/)',
        'ok' => $uploadsCreatable,
        'required' => true,
        'help' => 'Set uploads/ directory permission to 755 or 775.'
    ],
    [
        'label' => 'Routing & Lock Config (.htaccess)',
        'ok' => is_file(APP_ROOT . '/.htaccess') && is_writable(APP_ROOT . '/.htaccess'),
        'required' => false,
        'help' => 'Optional auto-update; PHP lock still protects /install if read-only.'
    ],
];

$blockingFailure = false;
foreach ($checks as $chk) {
    if ($chk['required'] && !$chk['ok']) {
        $blockingFailure = true;
        break;
    }
}

// =========================================================================
// HANDLE AJAX DATABASE TEST REQUEST
// =========================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'test_db') {
    header('Content-Type: application/json; charset=utf-8');
    if (!verify_request_origin() || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Session expired. Refresh the page and try again.']);
        exit;
    }
    if (!check_rate_limit('installer_test_db', 30, 900)) {
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'Too many connection attempts. Wait a few minutes and try again.']);
        exit;
    }

    $dbHost = trim((string)($_POST['db_host'] ?? ''));
    $dbPortRaw = trim((string)($_POST['db_port'] ?? '3306'));
    $dbName = trim((string)($_POST['db_name'] ?? ''));
    $dbUser = trim((string)($_POST['db_user'] ?? ''));
    $dbPass = (string)($_POST['db_pass'] ?? '');

    if ($dbHost === '' || !preg_match('/^[a-zA-Z0-9._:-]+$/', $dbHost)) {
        echo json_encode(['success' => false, 'message' => 'Enter a valid Database Host (for example: localhost).']);
        exit;
    }
    if (!ctype_digit($dbPortRaw) || (int)$dbPortRaw < 1 || (int)$dbPortRaw > 65535) {
        echo json_encode(['success' => false, 'message' => 'Database Port must be a number between 1 and 65535.']);
        exit;
    }
    if ($dbName === '' || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $dbName)) {
        echo json_encode(['success' => false, 'message' => 'Database Name may only contain letters, numbers, underscores, and hyphens.']);
        exit;
    }
    if ($dbUser === '') {
        echo json_encode(['success' => false, 'message' => 'Enter your Database Username.']);
        exit;
    }

    try {
        $connRes = nic_connect_mysql($dbHost, (int)$dbPortRaw, $dbName, $dbUser, $dbPass, false);
        if (!empty($connRes['pdo'])) {
            echo json_encode([
                'success' => true,
                'message' => "Connected to database '{$dbName}' successfully."
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'message' => "MySQL server reachable. Database '{$dbName}' does not exist yet and will be created during install (requires CREATE DATABASE privilege)."
            ]);
        }
    } catch (PDOException $e) {
        error_log('Installer DB test error: ' . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => nic_friendly_db_error($e)
        ]);
    }
    exit;
}

// =========================================================================
// HANDLE INSTALLATION SUBMISSION
// =========================================================================

$detectedUrl = nic_detect_install_base_url();
$formData = [
    'site_url' => $detectedUrl,
    'site_name' => 'Nishad Inter College',
    'db_host' => 'localhost',
    'db_port' => '3306',
    'db_name' => 'nishad_college_db',
    'db_user' => 'root',
    'admin_username' => 'admin',
    'admin_email' => 'admin@nishadcollegebasti.edu.in',
];

$fieldErrors = [];
$globalError = '';
$installComplete = false;
$installSummary = [];
$installedSiteUrl = $detectedUrl;
$installedAdminUrl = $detectedUrl . '/admin/login.php';
$installedAdminUser = 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'install') {
    $formData['site_url'] = trim((string)($_POST['site_url'] ?? ''));
    $formData['site_name'] = trim((string)($_POST['site_name'] ?? 'Nishad Inter College'));
    $formData['db_host'] = trim((string)($_POST['db_host'] ?? ''));
    $formData['db_port'] = trim((string)($_POST['db_port'] ?? '3306'));
    $formData['db_name'] = trim((string)($_POST['db_name'] ?? ''));
    $formData['db_user'] = trim((string)($_POST['db_user'] ?? ''));
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $formData['admin_username'] = trim((string)($_POST['admin_username'] ?? ''));
    $formData['admin_email'] = trim((string)($_POST['admin_email'] ?? ''));
    $adminPassword = (string)($_POST['admin_password'] ?? '');
    $adminPasswordConfirm = (string)($_POST['admin_password_confirm'] ?? '');

    if ($blockingFailure) {
        $globalError = 'Resolve the required server checks above before running installation.';
    } elseif (!verify_request_origin() || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $globalError = 'Your installer session expired. Refresh the page and submit again.';
    } elseif (!check_rate_limit('installer_submit', 15, 900)) {
        $globalError = 'Too many installation attempts. Wait a few minutes and try again.';
    } else {
        $normalizedUrl = nic_normalize_site_url($formData['site_url']);
        if ($normalizedUrl === null) {
            $fieldErrors['site_url'] = 'Enter a valid full website URL starting with http:// or https:// (for example: https://example.com).';
        } else {
            $formData['site_url'] = $normalizedUrl;
        }

        if ($formData['site_name'] === '' || mb_strlen($formData['site_name']) < 2 || mb_strlen($formData['site_name']) > 120) {
            $fieldErrors['site_name'] = 'Enter an institution or website title (2 to 120 characters).';
        }

        if ($formData['db_host'] === '' || !preg_match('/^[a-zA-Z0-9._:-]+$/', $formData['db_host'])) {
            $fieldErrors['db_host'] = 'Enter a valid Database Host (for example: localhost).';
        }

        if (!ctype_digit($formData['db_port']) || (int)$formData['db_port'] < 1 || (int)$formData['db_port'] > 65535) {
            $fieldErrors['db_port'] = 'Enter a valid MySQL port between 1 and 65535 (usually 3306).';
        }

        if ($formData['db_name'] === '' || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $formData['db_name'])) {
            $fieldErrors['db_name'] = 'Database Name must be 1 to 64 characters (letters, numbers, underscores, or hyphens).';
        }

        if ($formData['db_user'] === '' || mb_strlen($formData['db_user']) > 80) {
            $fieldErrors['db_user'] = 'Enter your Database Username.';
        }

        if ($formData['admin_username'] === '' || !preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $formData['admin_username'])) {
            $fieldErrors['admin_username'] = 'Admin Username must be 3 to 30 characters (letters, numbers, dots, underscores, or hyphens).';
        }

        if (!filter_var($formData['admin_email'], FILTER_VALIDATE_EMAIL) || mb_strlen($formData['admin_email']) > 100) {
            $fieldErrors['admin_email'] = 'Enter a valid administrator email address.';
        }

        if (mb_strlen($adminPassword) < 8) {
            $fieldErrors['admin_password'] = 'Choose a strong Admin Password with at least 8 characters.';
        }

        if ($adminPassword !== $adminPasswordConfirm) {
            $fieldErrors['admin_password_confirm'] = 'Password confirmation does not match.';
        }

        if (empty($fieldErrors)) {
            try {
                // 1. Connect to MySQL (and create database if missing & permitted)
                $connRes = nic_connect_mysql(
                    $formData['db_host'],
                    (int)$formData['db_port'],
                    $formData['db_name'],
                    $formData['db_user'],
                    $dbPass,
                    true
                );
                /** @var PDO $pdo */
                $pdo = $connRes['pdo'];
                $installSummary[] = $connRes['created_db']
                    ? "Created and connected to database '{$formData['db_name']}'."
                    : "Connected to database '{$formData['db_name']}'.";

                // 2. Execute setup.sql safely (skipping any CREATE DATABASE / USE and avoiding duplicate seed inserts)
                $sqlRaw = file_get_contents(APP_ROOT . '/setup.sql');
                if ($sqlRaw === false) {
                    throw new RuntimeException('Could not read setup.sql.');
                }
                $statements = nic_split_sql_statements($sqlRaw);

                $nonUniqueSeedTables = [
                    'nav_links', 'wings', 'iti_trades', 'streams', 'toppers',
                    'notices', 'inquiries', 'gallery', 'faculty', 'downloads'
                ];
                $existingRowCache = [];
                $executedStatements = 0;

                foreach ($statements as $stmt) {
                    if (preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $stmt)) {
                        continue;
                    }
                    if (preg_match('/^INSERT\s+(?:IGNORE\s+)?INTO\s+`?([a-zA-Z0-9_]+)`?/i', $stmt, $m)) {
                        $tbl = strtolower($m[1]);
                        if (in_array($tbl, $nonUniqueSeedTables, true)) {
                            if (!array_key_exists($tbl, $existingRowCache)) {
                                $safeTbl = str_replace('`', '``', $tbl);
                                $existingRowCache[$tbl] = (int)$pdo->query("SELECT COUNT(*) FROM `{$safeTbl}`")->fetchColumn();
                            }
                            if ($existingRowCache[$tbl] > 0) {
                                continue;
                            }
                        }
                    }
                    $pdo->exec($stmt);
                    $executedStatements++;
                }

                // 3. Ensure CRM, Analytics, Security Shield, Student & Fee schemas
                ensure_crm_schema($pdo);
                $installSummary[] = "Installed all database tables and initial content ({$executedStatements} SQL statements executed).";

                // 4. Create / Update Superadmin Account with user's chosen credentials
                $passwordHash = password_hash($adminPassword, PASSWORD_DEFAULT);
                $existingAdminId = $pdo->query("SELECT id FROM admins ORDER BY id ASC LIMIT 1")->fetchColumn();
                if ($existingAdminId) {
                    $admStmt = $pdo->prepare(
                        "UPDATE admins SET username = :u, password_hash = :ph, email = :em, role = 'superadmin' WHERE id = :id"
                    );
                    $admStmt->execute([
                        ':u' => $formData['admin_username'],
                        ':ph' => $passwordHash,
                        ':em' => $formData['admin_email'],
                        ':id' => (int)$existingAdminId,
                    ]);
                } else {
                    $admStmt = $pdo->prepare(
                        "INSERT INTO admins (username, password_hash, email, role, created_at) VALUES (:u, :ph, :em, 'superadmin', NOW())"
                    );
                    $admStmt->execute([
                        ':u' => $formData['admin_username'],
                        ':ph' => $passwordHash,
                        ':em' => $formData['admin_email'],
                    ]);
                }
                $installSummary[] = "Configured administrator account '{$formData['admin_username']}'.";

                // 5. Update site name & ensure WAF shield is active
                $setStmt = $pdo->prepare(
                    "INSERT INTO site_settings (setting_key, setting_value, setting_group) VALUES (:k, :v, :g)
                     ON DUPLICATE KEY UPDATE setting_value = :v2"
                );
                $setStmt->execute([':k' => 'site_name', ':v' => $formData['site_name'], ':g' => 'general', ':v2' => $formData['site_name']]);
                $setStmt->execute([':k' => 'college_name', ':v' => strtoupper($formData['site_name']), ':g' => 'general', ':v2' => strtoupper($formData['site_name'])]);
                $pdo->prepare("INSERT IGNORE INTO site_settings (setting_key, setting_value, setting_group) VALUES ('waf_mode', 'block', 'security')")
                    ->execute();

                // 6. Verify Upload & Rate-Limit Folders
                $dirs = [
                    APP_ROOT . '/uploads',
                    APP_ROOT . '/uploads/images',
                    APP_ROOT . '/uploads/documents',
                    APP_ROOT . '/config/ratelimit',
                ];
                foreach ($dirs as $dir) {
                    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
                        throw new RuntimeException('Failed to create required directory: ' . basename($dir));
                    }
                }
                $ratelimitHtaccess = APP_ROOT . '/config/ratelimit/.htaccess';
                if (!is_file($ratelimitHtaccess)) {
                    @file_put_contents($ratelimitHtaccess, "Require all denied\n", LOCK_EX);
                }
                $installSummary[] = "Verified upload and security storage directories.";

                // 7. Write Protected Runtime Config (config/installed_config.php)
                $configPayload = [
                    'DB_HOST' => $formData['db_host'],
                    'DB_PORT' => $formData['db_port'],
                    'DB_NAME' => $formData['db_name'],
                    'DB_USER' => $formData['db_user'],
                    'DB_PASS' => $dbPass,
                    'SITE_BASE_URL' => $normalizedUrl,
                    'ADMIN_BASE_URL' => $normalizedUrl . '/admin',
                    'MEDIA_BASE_URL' => $normalizedUrl . '/uploads',
                    'INSTALLED_AT' => date('c'),
                ];
                $phpConfigCode = "<?php\n"
                    . "if (!defined('APP_ROOT')) {\n"
                    . "    http_response_code(403);\n"
                    . "    exit('Direct access denied.');\n"
                    . "}\n"
                    . "return " . var_export($configPayload, true) . ";\n";

                if (file_put_contents($installedConfigFile, $phpConfigCode, LOCK_EX) === false) {
                    throw new RuntimeException('Could not write config/installed_config.php. Check folder permissions.');
                }
                @chmod($installedConfigFile, 0640);
                $installSummary[] = "Saved site URL ({$normalizedUrl}) and database configuration.";

                // 8. Update .htaccess (ErrorDocument paths + permanent /install lock) & robots.txt
                $htaccessUpdated = nic_update_htaccess_on_install($normalizedUrl);
                $robotsUpdated = nic_update_robots_on_install($normalizedUrl);
                if ($htaccessUpdated) {
                    $installSummary[] = "Configured .htaccess clean routing, error pages, and Apache /install lock.";
                }
                if ($robotsUpdated) {
                    $installSummary[] = "Updated robots.txt sitemap URL for search engines.";
                }

                // 9. Write Permanent Lock File (config/installed.lock)
                $lockData = json_encode([
                    'installed_at' => date('c'),
                    'site_url' => $normalizedUrl,
                    'php_version' => PHP_VERSION,
                    'locked' => true,
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

                if (file_put_contents($lockFile, $lockData . "\n", LOCK_EX) === false) {
                    @unlink($installedConfigFile);
                    throw new RuntimeException('Could not write config/installed.lock. Check folder permissions.');
                }
                @chmod($lockFile, 0640);
                $installSummary[] = "Permanently locked /install and /install.php for all visitors.";

                // 10. Record audit event
                try {
                    $ip = nic_client_ip();
                    $pdo->prepare("INSERT INTO audit_logs (admin_id, username, action, details, ip_address) VALUES (1, :u, 'System Installed', :d, :ip)")
                        ->execute([
                            ':u' => $formData['admin_username'],
                            ':d' => 'Completed web setup at ' . $normalizedUrl . ' and locked /install',
                            ':ip' => $ip,
                        ]);
                } catch (Throwable $ignore) {
                }

                $installedSiteUrl = $normalizedUrl . '/';
                $installedAdminUrl = $normalizedUrl . '/admin/login.php';
                $installedAdminUser = $formData['admin_username'];
                $installComplete = true;
            } catch (PDOException $e) {
                error_log('Installer PDO error: ' . $e->getMessage());
                $globalError = nic_friendly_db_error($e);
            } catch (Throwable $e) {
                error_log('Installer error: ' . $e->getMessage());
                $globalError = $e->getMessage();
            }
        }
    }
}

$formActionPath = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?') ?: 'install.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $installComplete ? 'Installation Complete' : 'Website Setup Installer' ?> | Nishad Inter College</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Newsreader:opsz,wght@6..72,500;6..72,600&display=swap" rel="stylesheet">
  <style>
    :root {
      --color-background: #F7F4EE;
      --color-surface: #FDFBF7;
      --color-card: #FFFFFF;
      --color-raised: #EFE9DF;
      --color-foreground: #1F1B16;
      --color-foreground-muted: #524B42;
      --color-subtle: #6E665B;
      --color-primary: #1A365D;
      --color-primary-hover: #142A4A;
      --color-secondary: #EFE9DF;
      --color-accent: #9A5B13;
      --color-border: rgba(31, 27, 22, 0.14);
      --color-border-strong: rgba(31, 27, 22, 0.24);
      --color-positive: #15803D;
      --color-positive-soft: #DCFCE7;
      --color-negative: #B91C1C;
      --color-negative-soft: #FEE2E2;
      --color-warning: #92400E;
      --color-warning-soft: #FEF3C7;
      --font-display: 'Newsreader', Georgia, serif;
      --font-body: 'Instrument Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, monospace;
      --radius-sm: 8px;
      --radius-md: 12px;
      --radius-lg: 16px;
      --shadow-md: 0 10px 30px rgba(31, 27, 22, 0.08);
    }

    *, *::before, *::after {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      padding: 32px 16px 56px;
      font-family: var(--font-body);
      background-color: var(--color-background);
      color: var(--color-foreground);
      line-height: 1.55;
      -webkit-font-smoothing: antialiased;
    }

    .installer-shell {
      max-width: 780px;
      margin: 0 auto;
    }

    .brand-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 24px;
      flex-wrap: wrap;
    }

    .brand-identity {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .brand-crest {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      background: var(--color-primary);
      color: #FFFFFF;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }

    .brand-title {
      font-family: var(--font-display);
      font-size: 1.5rem;
      font-weight: 600;
      margin: 0;
      line-height: 1.2;
      color: var(--color-foreground);
    }

    .brand-subtitle {
      margin: 2px 0 0;
      font-size: 0.88rem;
      color: var(--color-foreground-muted);
    }

    .step-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      border-radius: 999px;
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      font-size: 0.82rem;
      font-weight: 500;
      color: var(--color-foreground-muted);
    }

    .card {
      background: var(--color-card);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-md);
      overflow: hidden;
    }

    .card-section {
      padding: 24px 28px;
      border-bottom: 1px solid var(--color-border);
    }

    .card-section:last-child {
      border-bottom: none;
    }

    .section-heading {
      display: flex;
      align-items: center;
      gap: 10px;
      margin: 0 0 6px;
      font-family: var(--font-display);
      font-size: 1.25rem;
      font-weight: 600;
      color: var(--color-foreground);
    }

    .section-num {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 26px;
      height: 26px;
      border-radius: 999px;
      background: rgba(26, 54, 93, 0.1);
      color: var(--color-primary);
      font-family: var(--font-body);
      font-size: 0.82rem;
      font-weight: 700;
      flex-shrink: 0;
    }

    .section-desc {
      margin: 0 0 18px;
      font-size: 0.9rem;
      color: var(--color-foreground-muted);
    }

    .checks-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 10px;
    }

    .check-item {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      padding: 10px 12px;
      border-radius: var(--radius-sm);
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      font-size: 0.85rem;
    }

    .check-item.ok {
      border-color: rgba(21, 128, 61, 0.25);
      background: #F4FBF6;
    }

    .check-item.fail {
      border-color: rgba(185, 28, 28, 0.35);
      background: #FEF6F6;
    }

    .check-item.warn {
      border-color: rgba(146, 64, 14, 0.28);
      background: #FFFBEB;
    }

    .check-icon {
      margin-top: 2px;
      flex-shrink: 0;
    }

    .check-icon.ok { color: var(--color-positive); }
    .check-icon.fail { color: var(--color-negative); }
    .check-icon.warn { color: var(--color-warning); }

    .check-label {
      font-weight: 600;
      color: var(--color-foreground);
    }

    .check-help {
      font-size: 0.78rem;
      color: var(--color-foreground-muted);
      margin-top: 2px;
    }

    .form-grid-2 {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }

    .form-group {
      margin-bottom: 16px;
    }

    .form-group:last-child {
      margin-bottom: 0;
    }

    label {
      display: block;
      font-size: 0.88rem;
      font-weight: 600;
      margin-bottom: 6px;
      color: var(--color-foreground);
    }

    .req-mark {
      color: var(--color-negative);
      margin-left: 2px;
    }

    .input-wrap {
      position: relative;
      display: flex;
      align-items: center;
    }

    input[type="text"],
    input[type="url"],
    input[type="email"],
    input[type="number"],
    input[type="password"] {
      width: 100%;
      min-height: 44px;
      padding: 10px 14px;
      border-radius: var(--radius-sm);
      border: 1px solid var(--color-border-strong);
      background: #FFFFFF;
      color: var(--color-foreground);
      font-family: var(--font-body);
      font-size: 0.94rem;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    input.has-toggle {
      padding-right: 44px;
    }

    input:focus {
      outline: none;
      border-color: var(--color-primary);
      box-shadow: 0 0 0 3px rgba(26, 54, 93, 0.16);
    }

    input[aria-invalid="true"] {
      border-color: var(--color-negative);
      background: #FFF9F9;
    }

    .pw-toggle {
      position: absolute;
      right: 6px;
      width: 34px;
      height: 34px;
      border: none;
      background: transparent;
      color: var(--color-foreground-muted);
      border-radius: 6px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: background 0.15s ease, color 0.15s ease;
    }

    .pw-toggle:hover {
      background: var(--color-raised);
      color: var(--color-foreground);
    }

    .pw-toggle:focus-visible {
      outline: 2px solid var(--color-primary);
      outline-offset: 1px;
    }

    .field-hint {
      margin: 6px 0 0;
      font-size: 0.8rem;
      color: var(--color-subtle);
    }

    .field-hint code {
      font-family: var(--font-mono);
      font-size: 0.78rem;
      background: var(--color-raised);
      padding: 1px 5px;
      border-radius: 4px;
      color: var(--color-foreground);
    }

    .field-error {
      margin: 6px 0 0;
      font-size: 0.82rem;
      font-weight: 500;
      color: var(--color-negative);
    }

    .alert-box {
      padding: 14px 16px;
      border-radius: var(--radius-sm);
      font-size: 0.9rem;
      margin-bottom: 18px;
      border: 1px solid transparent;
    }

    .alert-error {
      background: var(--color-negative-soft);
      border-color: #FCA5A5;
      color: #7F1D1D;
    }

    .alert-error h2 {
      margin: 0 0 6px;
      font-size: 0.96rem;
      font-weight: 700;
    }

    .alert-error ul {
      margin: 6px 0 0 18px;
      padding: 0;
    }

    .alert-error a {
      color: #7F1D1D;
      font-weight: 600;
      text-decoration: underline;
    }

    .alert-success {
      background: var(--color-positive-soft);
      border-color: #86EFAC;
      color: #14532D;
    }

    .db-test-row {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-top: 16px;
    }

    .db-test-status {
      font-size: 0.86rem;
      font-weight: 500;
      min-height: 20px;
    }

    .db-test-status.ok { color: var(--color-positive); }
    .db-test-status.err { color: var(--color-negative); }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 44px;
      padding: 10px 18px;
      border-radius: var(--radius-sm);
      font-family: var(--font-body);
      font-size: 0.93rem;
      font-weight: 600;
      text-decoration: none;
      border: 1px solid transparent;
      cursor: pointer;
      transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.15s ease;
    }

    .btn:focus-visible {
      outline: 2px solid var(--color-primary);
      outline-offset: 2px;
    }

    .btn-primary {
      background: var(--color-primary);
      color: #FFFFFF;
    }

    .btn-primary:hover:not(:disabled) {
      background: var(--color-primary-hover);
    }

    .btn-primary:disabled {
      opacity: 0.65;
      cursor: not-allowed;
    }

    .btn-secondary {
      background: var(--color-secondary);
      color: var(--color-foreground);
      border-color: var(--color-border);
    }

    .btn-secondary:hover:not(:disabled) {
      background: #E5DDD0;
    }

    .submit-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
      background: var(--color-surface);
    }

    .security-note {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 0.84rem;
      color: var(--color-foreground-muted);
    }

    .summary-list {
      list-style: none;
      padding: 0;
      margin: 0 0 24px;
      display: grid;
      gap: 10px;
    }

    .summary-list li {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      padding: 10px 14px;
      border-radius: var(--radius-sm);
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      font-size: 0.9rem;
    }

    .summary-list li svg {
      color: var(--color-positive);
      flex-shrink: 0;
      margin-top: 2px;
    }

    .creds-box {
      padding: 16px 18px;
      border-radius: var(--radius-sm);
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      margin-bottom: 24px;
      font-size: 0.9rem;
    }

    .creds-box code {
      font-family: var(--font-mono);
      background: var(--color-raised);
      padding: 2px 6px;
      border-radius: 4px;
    }

    .action-row {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }

    .action-row .btn {
      flex: 1 1 200px;
    }

    @media (max-width: 680px) {
      .checks-grid,
      .form-grid-2 {
        grid-template-columns: 1fr;
      }
      .card-section {
        padding: 20px;
      }
      .submit-footer .btn-primary {
        width: 100%;
      }
    }

    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after {
        transition-duration: 0.01ms !important;
        animation-duration: 0.01ms !important;
      }
    }
  </style>
</head>
<body>
  <main class="installer-shell">
    <header class="brand-bar">
      <div class="brand-identity">
        <div class="brand-crest" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
            <path d="M6 12v5c3 3 9 3 12 0v-5"/>
          </svg>
        </div>
        <div>
          <h1 class="brand-title">Nishad Inter College</h1>
          <p class="brand-subtitle">One-Step Hosting &amp; Database Installer</p>
        </div>
      </div>
      <div class="step-pill">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <?php if ($installComplete): ?>
            <polyline points="20 6 9 17 4 12"/>
          <?php else: ?>
            <circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>
          <?php endif; ?>
        </svg>
        <span><?= $installComplete ? 'Ready &amp; Locked' : 'Fresh Setup' ?></span>
      </div>
    </header>

    <div class="card">
      <?php if ($installComplete): ?>
        <section class="card-section">
          <div class="alert-box alert-success" role="status">
            <strong>Installation Complete!</strong> Your website, database, and admin portal are installed and ready.
          </div>

          <h2 class="section-heading" style="margin-bottom: 14px;">What Was Configured</h2>
          <ul class="summary-list">
            <?php foreach ($installSummary as $item): ?>
              <li>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                <span><?= e($item) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>

          <div class="creds-box">
            <strong>Admin Login Details</strong><br>
            Portal URL: <code><?= e($installedAdminUrl) ?></code><br>
            Username: <code><?= e($installedAdminUser) ?></code><br>
            <span style="color: var(--color-foreground-muted); font-size: 0.84rem; display: inline-block; margin-top: 6px;">
              For security, <code>/install</code> and <code>/install.php</code> are now locked and cannot be opened again by anyone.
            </span>
          </div>

          <div class="action-row">
            <a href="<?= e($installedSiteUrl) ?>" class="btn btn-primary">
              Open Live Website
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
            <a href="<?= e($installedAdminUrl) ?>" class="btn btn-secondary">
              Open Admin Portal
            </a>
          </div>
        </section>
      <?php else: ?>
        <?php if ($globalError !== '' || !empty($fieldErrors)): ?>
          <div class="card-section" style="padding-bottom: 0; border-bottom: none;">
            <div id="errorSummary" class="alert-box alert-error" role="alert" tabindex="-1" aria-labelledby="errorSummaryTitle">
              <h2 id="errorSummaryTitle">Please fix the following before installing</h2>
              <?php if ($globalError !== ''): ?>
                <p style="margin: 4px 0 0;"><?= e($globalError) ?></p>
              <?php endif; ?>
              <?php if (!empty($fieldErrors)): ?>
                <ul>
                  <?php foreach ($fieldErrors as $fKey => $fMsg): ?>
                    <li><a href="#<?= e($fKey) ?>"><?= e($fMsg) ?></a></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <section class="card-section">
          <h2 class="section-heading">
            <span class="section-num">0</span>
            Server Readiness Check
          </h2>
          <p class="section-desc">Automatic hosting environment verification before writing configuration files.</p>
          <div class="checks-grid">
            <?php foreach ($checks as $chk):
              $cls = $chk['ok'] ? 'ok' : ($chk['required'] ? 'fail' : 'warn');
            ?>
              <div class="check-item <?= e($cls) ?>">
                <span class="check-icon <?= e($cls) ?>" aria-hidden="true">
                  <?php if ($chk['ok']): ?>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                  <?php else: ?>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                  <?php endif; ?>
                </span>
                <div>
                  <div class="check-label"><?= e($chk['label']) ?></div>
                  <?php if (!$chk['ok']): ?>
                    <div class="check-help"><?= e($chk['help']) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <form method="POST" action="<?= e($formActionPath) ?>" id="installerForm" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="install">

          <section class="card-section">
            <h2 class="section-heading">
              <span class="section-num">1</span>
              Website URL &amp; Title
            </h2>
            <p class="section-desc">Confirm the web address where this site is hosted. Subfolders and root domains are both supported automatically.</p>

            <div class="form-group">
              <label for="site_url">Website URL <span class="req-mark">*</span></label>
              <input
                type="url"
                id="site_url"
                name="site_url"
                value="<?= e($formData['site_url']) ?>"
                placeholder="https://yourdomain.com"
                required
                <?= isset($fieldErrors['site_url']) ? 'aria-invalid="true" aria-describedby="site_url_err"' : 'aria-describedby="site_url_hint"' ?>
              >
              <p id="site_url_hint" class="field-hint">
                No trailing slash. Detected path: <code id="detectedPathBadge"><?= e((parse_url($formData['site_url'], PHP_URL_PATH) ?: '/') ?: '/') ?></code>
              </p>
              <?php if (isset($fieldErrors['site_url'])): ?>
                <p id="site_url_err" class="field-error"><?= e($fieldErrors['site_url']) ?></p>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="site_name">College / Website Name <span class="req-mark">*</span></label>
              <input
                type="text"
                id="site_name"
                name="site_name"
                value="<?= e($formData['site_name']) ?>"
                required
                <?= isset($fieldErrors['site_name']) ? 'aria-invalid="true" aria-describedby="site_name_err"' : '' ?>
              >
              <?php if (isset($fieldErrors['site_name'])): ?>
                <p id="site_name_err" class="field-error"><?= e($fieldErrors['site_name']) ?></p>
              <?php endif; ?>
            </div>
          </section>

          <section class="card-section">
            <h2 class="section-heading">
              <span class="section-num">2</span>
              MySQL Database Details
            </h2>
            <p class="section-desc">Enter the database credentials from your hosting control panel (cPanel / Hostinger / Plesk) or local MySQL.</p>

            <div class="form-grid-2">
              <div class="form-group">
                <label for="db_host">Database Host <span class="req-mark">*</span></label>
                <input
                  type="text"
                  id="db_host"
                  name="db_host"
                  value="<?= e($formData['db_host']) ?>"
                  placeholder="localhost"
                  required
                  <?= isset($fieldErrors['db_host']) ? 'aria-invalid="true" aria-describedby="db_host_err"' : '' ?>
                >
                <?php if (isset($fieldErrors['db_host'])): ?>
                  <p id="db_host_err" class="field-error"><?= e($fieldErrors['db_host']) ?></p>
                <?php endif; ?>
              </div>

              <div class="form-group">
                <label for="db_port">Database Port <span class="req-mark">*</span></label>
                <input
                  type="number"
                  id="db_port"
                  name="db_port"
                  value="<?= e($formData['db_port']) ?>"
                  min="1"
                  max="65535"
                  required
                  <?= isset($fieldErrors['db_port']) ? 'aria-invalid="true" aria-describedby="db_port_err"' : '' ?>
                >
                <?php if (isset($fieldErrors['db_port'])): ?>
                  <p id="db_port_err" class="field-error"><?= e($fieldErrors['db_port']) ?></p>
                <?php endif; ?>
              </div>
            </div>

            <div class="form-grid-2" style="margin-top: 16px;">
              <div class="form-group">
                <label for="db_name">Database Name <span class="req-mark">*</span></label>
                <input
                  type="text"
                  id="db_name"
                  name="db_name"
                  value="<?= e($formData['db_name']) ?>"
                  placeholder="u123456_college"
                  required
                  <?= isset($fieldErrors['db_name']) ? 'aria-invalid="true" aria-describedby="db_name_err"' : '' ?>
                >
                <?php if (isset($fieldErrors['db_name'])): ?>
                  <p id="db_name_err" class="field-error"><?= e($fieldErrors['db_name']) ?></p>
                <?php endif; ?>
              </div>

              <div class="form-group">
                <label for="db_user">Database Username <span class="req-mark">*</span></label>
                <input
                  type="text"
                  id="db_user"
                  name="db_user"
                  value="<?= e($formData['db_user']) ?>"
                  placeholder="u123456_dbuser"
                  autocomplete="off"
                  required
                  <?= isset($fieldErrors['db_user']) ? 'aria-invalid="true" aria-describedby="db_user_err"' : '' ?>
                >
                <?php if (isset($fieldErrors['db_user'])): ?>
                  <p id="db_user_err" class="field-error"><?= e($fieldErrors['db_user']) ?></p>
                <?php endif; ?>
              </div>
            </div>

            <div class="form-group" style="margin-top: 16px;">
              <label for="db_pass">Database Password</label>
              <div class="input-wrap">
                <input
                  type="password"
                  id="db_pass"
                  name="db_pass"
                  class="has-toggle"
                  placeholder="Enter MySQL password (leave blank only for local XAMPP)"
                  autocomplete="new-password"
                >
                <button type="button" class="pw-toggle" data-toggle-pw="db_pass" aria-label="Show database password">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
              </div>
            </div>

            <div class="db-test-row">
              <button type="button" id="btnTestDb" class="btn btn-secondary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                Test Database Connection
              </button>
              <span id="dbTestStatus" class="db-test-status" aria-live="polite"></span>
            </div>
          </section>

          <section class="card-section">
            <h2 class="section-heading">
              <span class="section-num">3</span>
              Administrator Account
            </h2>
            <p class="section-desc">Create the superadmin login you will use to manage admissions, notices, students, and site settings.</p>

            <div class="form-grid-2">
              <div class="form-group">
                <label for="admin_username">Admin Username <span class="req-mark">*</span></label>
                <input
                  type="text"
                  id="admin_username"
                  name="admin_username"
                  value="<?= e($formData['admin_username']) ?>"
                  autocomplete="username"
                  required
                  <?= isset($fieldErrors['admin_username']) ? 'aria-invalid="true" aria-describedby="admin_username_err"' : '' ?>
                >
                <?php if (isset($fieldErrors['admin_username'])): ?>
                  <p id="admin_username_err" class="field-error"><?= e($fieldErrors['admin_username']) ?></p>
                <?php endif; ?>
              </div>

              <div class="form-group">
                <label for="admin_email">Admin Email <span class="req-mark">*</span></label>
                <input
                  type="email"
                  id="admin_email"
                  name="admin_email"
                  value="<?= e($formData['admin_email']) ?>"
                  autocomplete="email"
                  required
                  <?= isset($fieldErrors['admin_email']) ? 'aria-invalid="true" aria-describedby="admin_email_err"' : '' ?>
                >
                <?php if (isset($fieldErrors['admin_email'])): ?>
                  <p id="admin_email_err" class="field-error"><?= e($fieldErrors['admin_email']) ?></p>
                <?php endif; ?>
              </div>
            </div>

            <div class="form-grid-2" style="margin-top: 16px;">
              <div class="form-group">
                <label for="admin_password">Admin Password <span class="req-mark">*</span></label>
                <div class="input-wrap">
                  <input
                    type="password"
                    id="admin_password"
                    name="admin_password"
                    class="has-toggle"
                    minlength="8"
                    placeholder="Minimum 8 characters"
                    autocomplete="new-password"
                    required
                    <?= isset($fieldErrors['admin_password']) ? 'aria-invalid="true" aria-describedby="admin_password_err"' : '' ?>
                  >
                  <button type="button" class="pw-toggle" data-toggle-pw="admin_password" aria-label="Show admin password">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  </button>
                </div>
                <?php if (isset($fieldErrors['admin_password'])): ?>
                  <p id="admin_password_err" class="field-error"><?= e($fieldErrors['admin_password']) ?></p>
                <?php endif; ?>
              </div>

              <div class="form-group">
                <label for="admin_password_confirm">Confirm Password <span class="req-mark">*</span></label>
                <div class="input-wrap">
                  <input
                    type="password"
                    id="admin_password_confirm"
                    name="admin_password_confirm"
                    class="has-toggle"
                    minlength="8"
                    placeholder="Re-enter password"
                    autocomplete="new-password"
                    required
                    <?= isset($fieldErrors['admin_password_confirm']) ? 'aria-invalid="true" aria-describedby="admin_password_confirm_err"' : '' ?>
                  >
                  <button type="button" class="pw-toggle" data-toggle-pw="admin_password_confirm" aria-label="Show confirm password">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  </button>
                </div>
                <?php if (isset($fieldErrors['admin_password_confirm'])): ?>
                  <p id="admin_password_confirm_err" class="field-error"><?= e($fieldErrors['admin_password_confirm']) ?></p>
                <?php endif; ?>
              </div>
            </div>
          </section>

          <section class="card-section submit-footer">
            <div class="security-note">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <span><code>/install</code> automatically locks once installation finishes.</span>
            </div>
            <button type="submit" id="btnInstallNow" class="btn btn-primary"<?= $blockingFailure ? ' disabled' : '' ?>>
              Install Website &amp; Database
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </button>
          </section>
        </form>
      <?php endif; ?>
    </div>
  </main>

  <script>
    (function () {
      const errSummary = document.getElementById('errorSummary');
      if (errSummary) {
        errSummary.focus();
      }

      const siteUrlInput = document.getElementById('site_url');
      const pathBadge = document.getElementById('detectedPathBadge');
      if (siteUrlInput && pathBadge) {
        siteUrlInput.addEventListener('input', function () {
          try {
            const parsed = new URL(siteUrlInput.value.trim());
            const p = parsed.pathname.replace(/\/+$/, '');
            pathBadge.textContent = p || '/';
          } catch (_) {
            pathBadge.textContent = '/';
          }
        });
      }

      document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const targetId = btn.getAttribute('data-toggle-pw');
          const input = document.getElementById(targetId);
          if (!input) return;
          const isPw = input.type === 'password';
          input.type = isPw ? 'text' : 'password';
          btn.setAttribute('aria-label', isPw ? 'Hide password' : 'Show password');
        });
      });

      const testBtn = document.getElementById('btnTestDb');
      const testStatus = document.getElementById('dbTestStatus');
      const form = document.getElementById('installerForm');

      if (testBtn && testStatus && form) {
        testBtn.addEventListener('click', function () {
          testBtn.disabled = true;
          testStatus.className = 'db-test-status';
          testStatus.textContent = 'Testing connection...';

          const payload = new FormData();
          payload.append('action', 'test_db');
          payload.append('csrf_token', form.querySelector('input[name="csrf_token"]').value);
          payload.append('db_host', document.getElementById('db_host').value);
          payload.append('db_port', document.getElementById('db_port').value);
          payload.append('db_name', document.getElementById('db_name').value);
          payload.append('db_user', document.getElementById('db_user').value);
          payload.append('db_pass', document.getElementById('db_pass').value);

          fetch(form.getAttribute('action') || window.location.pathname, {
            method: 'POST',
            body: payload,
            credentials: 'same-origin'
          })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            testBtn.disabled = false;
            testStatus.className = 'db-test-status ' + (res.success ? 'ok' : 'err');
            testStatus.textContent = res.message || (res.success ? 'Connected.' : 'Connection failed.');
          })
          .catch(function () {
            testBtn.disabled = false;
            testStatus.className = 'db-test-status err';
            testStatus.textContent = 'Could not reach installer endpoint.';
          });
        });

        form.addEventListener('submit', function () {
          const submitBtn = document.getElementById('btnInstallNow');
          if (submitBtn && !submitBtn.disabled) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Installing Website & Database...';
          }
        });
      }
    })();
  </script>
</body>
</html>
