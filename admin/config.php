<?php
/**
 * Admin Dedicated Configuration Bridge
 * Enables admin portal to be hosted on its own standalone domain / vhost / port.
 */

if (!defined('APP_ROOT')) {
    // If running in standalone mode where admin is the root, resolve parent root
    if (file_exists(dirname(__DIR__) . '/config/config.php')) {
        define('APP_ROOT', dirname(__DIR__));
        require_once dirname(__DIR__) . '/config/config.php';
    } else {
        // If deployed completely independently into a dedicated folder
        define('APP_ROOT', __DIR__);
        // Load fallback config
        require_once __DIR__ . '/includes/standalone-config.php';
    }
}
