<?php
/**
 * Idempotent Database Schema Initializer for Analytics, Security WAF & School CRM
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

function ensure_crm_schema(PDO $pdo): void {
    static $initialized = false;
    if ($initialized) {
        return;
    }
    $initialized = true;

    try {
        // Fast probe: if all key new tables exist and admissions has counselor_name column, skip DDL
        $check = $pdo->query("SHOW TABLES LIKE 'student_attendance'")->fetchColumn();
        $colCheck = $pdo->query("SHOW COLUMNS FROM `admissions` LIKE 'counselor_name'")->fetchColumn();
        if ($check && $colCheck) {
            return;
        }
    } catch (Throwable $e) {
        return;
    }

    $ddl = [
        "CREATE TABLE IF NOT EXISTS `analytics_visits` (
            `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
            `visitor_hash` VARCHAR(64) NOT NULL,
            `session_id` VARCHAR(64) NOT NULL,
            `page_path` VARCHAR(255) NOT NULL,
            `page_title` VARCHAR(200) DEFAULT '',
            `referrer_url` VARCHAR(500) DEFAULT '',
            `referrer_source` VARCHAR(80) DEFAULT 'Direct',
            `utm_source` VARCHAR(80) DEFAULT '',
            `utm_medium` VARCHAR(80) DEFAULT '',
            `device_type` ENUM('Desktop','Mobile','Tablet','Bot') DEFAULT 'Desktop',
            `browser` VARCHAR(60) DEFAULT 'Other',
            `os` VARCHAR(60) DEFAULT 'Other',
            `timezone_str` VARCHAR(80) DEFAULT '',
            `language_str` VARCHAR(32) DEFAULT '',
            `screen_res` VARCHAR(32) DEFAULT '',
            `ip_address` VARCHAR(45) NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `last_seen` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_vis_created` (`created_at`),
            INDEX `idx_vis_lastseen` (`last_seen`),
            INDEX `idx_vis_hash` (`visitor_hash`),
            INDEX `idx_vis_page` (`page_path`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `analytics_events` (
            `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
            `visitor_hash` VARCHAR(64) NOT NULL,
            `session_id` VARCHAR(64) NOT NULL,
            `event_type` VARCHAR(40) NOT NULL,
            `event_category` VARCHAR(60) DEFAULT 'Interaction',
            `element_label` VARCHAR(200) DEFAULT '',
            `target_url` VARCHAR(300) DEFAULT '',
            `page_path` VARCHAR(255) NOT NULL,
            `meta_json` TEXT DEFAULT NULL,
            `ip_address` VARCHAR(45) NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_evt_type` (`event_type`),
            INDEX `idx_evt_created` (`created_at`),
            INDEX `idx_evt_page` (`page_path`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `security_threats` (
            `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
            `ip_address` VARCHAR(45) NOT NULL,
            `threat_type` VARCHAR(60) NOT NULL,
            `severity` ENUM('CRITICAL','HIGH','MEDIUM','LOW') DEFAULT 'HIGH',
            `request_method` VARCHAR(10) DEFAULT 'GET',
            `request_uri` VARCHAR(400) NOT NULL,
            `param_name` VARCHAR(80) DEFAULT '',
            `payload_snippet` VARCHAR(500) DEFAULT '',
            `user_agent` VARCHAR(255) DEFAULT '',
            `action_taken` VARCHAR(40) DEFAULT 'Blocked',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_sec_created` (`created_at`),
            INDEX `idx_sec_ip` (`ip_address`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `blocked_ips` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `ip_address` VARCHAR(45) NOT NULL UNIQUE,
            `reason` VARCHAR(255) DEFAULT 'Suspicious Activity / Security Violation',
            `blocked_by` VARCHAR(60) DEFAULT 'system',
            `expires_at` DATETIME DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `crm_activities` (
            `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
            `lead_type` ENUM('admission','inquiry','student') NOT NULL DEFAULT 'admission',
            `lead_id` INT NOT NULL,
            `activity_type` ENUM('Call','WhatsApp','Email','Visit','Counseling','Note','Stage Change','Payment') NOT NULL DEFAULT 'Note',
            `summary` VARCHAR(200) NOT NULL,
            `details` TEXT DEFAULT NULL,
            `next_followup` DATE DEFAULT NULL,
            `priority` ENUM('Normal','Warm','Hot') DEFAULT 'Warm',
            `counselor_name` VARCHAR(80) DEFAULT '',
            `created_by` VARCHAR(60) DEFAULT 'admin',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_crm_lead` (`lead_type`, `lead_id`),
            INDEX `idx_crm_followup` (`next_followup`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `students` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `admission_id` INT DEFAULT NULL,
            `roll_no` VARCHAR(40) NOT NULL UNIQUE,
            `student_name` VARCHAR(150) NOT NULL,
            `father_name` VARCHAR(150) DEFAULT '',
            `mother_name` VARCHAR(150) DEFAULT '',
            `dob` DATE DEFAULT NULL,
            `gender` VARCHAR(20) DEFAULT 'Not Specified',
            `phone` VARCHAR(20) NOT NULL,
            `email` VARCHAR(100) DEFAULT '',
            `class_name` VARCHAR(100) NOT NULL,
            `stream` VARCHAR(60) DEFAULT 'General',
            `section` VARCHAR(10) DEFAULT 'A',
            `transport_mode` VARCHAR(50) DEFAULT 'Day Scholar',
            `address` TEXT DEFAULT NULL,
            `scholarship_pct` INT DEFAULT 0,
            `annual_fee` DECIMAL(10,2) DEFAULT 7800.00,
            `status` ENUM('Active','Suspended','TC Issued','Alumni') DEFAULT 'Active',
            `admitted_date` DATE DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_stu_class` (`class_name`),
            INDEX `idx_stu_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `fee_payments` (
            `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
            `receipt_no` VARCHAR(40) NOT NULL UNIQUE,
            `student_id` INT DEFAULT NULL,
            `admission_id` INT DEFAULT NULL,
            `payer_name` VARCHAR(150) NOT NULL,
            `class_name` VARCHAR(100) DEFAULT '',
            `fee_type` VARCHAR(80) NOT NULL DEFAULT 'Monthly Tuition',
            `fee_month` VARCHAR(50) DEFAULT '',
            `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `net_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `payment_mode` ENUM('Cash','UPI','Bank Transfer','Cheque','Card') DEFAULT 'Cash',
            `reference_no` VARCHAR(80) DEFAULT '',
            `notes` VARCHAR(255) DEFAULT '',
            `collected_by` VARCHAR(60) DEFAULT 'admin',
            `paid_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_fee_paid` (`paid_at`),
            INDEX `idx_fee_stu` (`student_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS `student_attendance` (
            `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
            `student_id` INT NOT NULL,
            `attendance_date` DATE NOT NULL,
            `status` ENUM('Present','Absent','Late','Leave') DEFAULT 'Present',
            `remarks` VARCHAR(200) DEFAULT '',
            `marked_by` VARCHAR(60) DEFAULT 'admin',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_student_att` (`student_id`, `attendance_date`),
            INDEX `idx_att_date` (`attendance_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];

    foreach ($ddl as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            error_log('CRM schema DDL notice: ' . $e->getMessage());
        }
    }

    // Safely enrich admissions table with CRM metadata columns if missing
    $admCols = [
        'father_name' => "ALTER TABLE `admissions` ADD COLUMN `father_name` VARCHAR(150) DEFAULT NULL AFTER `student_name`",
        'dob' => "ALTER TABLE `admissions` ADD COLUMN `dob` DATE DEFAULT NULL AFTER `father_name`",
        'gender' => "ALTER TABLE `admissions` ADD COLUMN `gender` VARCHAR(20) DEFAULT 'Not Specified' AFTER `dob`",
        'previous_school' => "ALTER TABLE `admissions` ADD COLUMN `previous_school` VARCHAR(180) DEFAULT NULL AFTER `class_applied`",
        'percentage' => "ALTER TABLE `admissions` ADD COLUMN `percentage` VARCHAR(30) DEFAULT NULL AFTER `previous_school`",
        'lead_source' => "ALTER TABLE `admissions` ADD COLUMN `lead_source` VARCHAR(60) DEFAULT 'Online Portal' AFTER `transport_mode`",
        'priority' => "ALTER TABLE `admissions` ADD COLUMN `priority` ENUM('Normal','Warm','Hot') DEFAULT 'Warm' AFTER `status`",
        'counselor_name' => "ALTER TABLE `admissions` ADD COLUMN `counselor_name` VARCHAR(80) DEFAULT '' AFTER `priority`",
        'next_followup' => "ALTER TABLE `admissions` ADD COLUMN `next_followup` DATE DEFAULT NULL AFTER `counselor_name`"
    ];

    foreach ($admCols as $col => $alterSql) {
        try {
            $exists = $pdo->query("SHOW COLUMNS FROM `admissions` LIKE " . $pdo->quote($col))->fetchColumn();
            if (!$exists) {
                $pdo->exec($alterSql);
            }
        } catch (Throwable $e) {
            error_log('Admissions CRM alter notice: ' . $e->getMessage());
        }
    }

    // Ensure default WAF shield mode is active ('block')
    try {
        $stmt = $pdo->prepare("INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES ('waf_mode', 'block')");
        $stmt->execute();
    } catch (Throwable $e) {
    }
}
