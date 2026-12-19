<?php
/**
 * Database Connection Handler using PDO
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            if (php_sapi_name() !== 'cli' && !defined('IS_INSTALLER') && !defined('IS_ERROR_PAGE') && !is_app_installed()) {
                $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
                if (str_contains($scriptName, '/api/')) {
                    http_response_code(503);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => false, 'error' => 'Application setup is not completed yet. Open /install to configure.']);
                    exit;
                }
                $target = (php_sapi_name() === 'cli-server')
                    ? rtrim(SITE_BASE_URL, '/') . '/install.php'
                    : rtrim(SITE_BASE_URL, '/') . '/install';
                header('Location: ' . $target);
                exit;
            }

            try {
                if (!preg_match('/^[a-zA-Z0-9_-]+$/', DB_NAME)) {
                    throw new PDOException("Invalid database name configuration.");
                }
                $port = ctype_digit((string)DB_PORT) && (int)DB_PORT >= 1 && (int)DB_PORT <= 65535 ? (string)DB_PORT : '3306';
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                ];

                $dsn = "mysql:host=" . DB_HOST . ";port=" . $port . ";dbname=" . DB_NAME . ";charset=utf8mb4";
                try {
                    self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                } catch (PDOException $dbErr) {
                    $driverCode = (int)($dbErr->errorInfo[1] ?? 0);
                    if ($driverCode !== 1049) {
                        throw $dbErr;
                    }
                    // Database does not exist yet — create it if the MySQL account has privileges
                    $dsnWithoutDb = "mysql:host=" . DB_HOST . ";port=" . $port . ";charset=utf8mb4";
                    $pdoInitial = new PDO($dsnWithoutDb, DB_USER, DB_PASS, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                    ]);
                    $safeDb = str_replace('`', '``', DB_NAME);
                    $pdoInitial->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                }
            } catch (PDOException $e) {
                error_log("Database Connection Error: " . $e->getMessage());
                if (defined('IS_ERROR_PAGE') || defined('IS_INSTALLER')) {
                    throw $e;
                }
                http_response_code(503);
                die("<div style='font-family:sans-serif;padding:28px;max-width:560px;margin:48px auto;background:#FDFBF7;border:1px solid #D6CFC3;border-radius:12px;color:#1F1B16;line-height:1.6;'>
                    <h3 style='margin-top:0;'>Service Temporarily Unavailable</h3>
                    <p style='margin-bottom:0;color:#524B42;'>We are unable to connect to the institution database right now. Please try again shortly or contact the college office.</p>
                </div>");
            }
        }
        return self::$instance;
    }
}

if (php_sapi_name() !== 'cli') {
    require_once __DIR__ . '/../includes/security_shield.php';
    if (!defined('SKIP_SECURITY_SHIELD') && !defined('IS_INSTALLER') && is_app_installed()) {
        nic_run_security_shield();
    }
}
