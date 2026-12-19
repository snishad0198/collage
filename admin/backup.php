<?php
/**
 * MySQL Database Backup Exporter (CSRF-Protected POST)
 * Nishad Inter College Admin
 */

require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'download') {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    $sqlDump = "-- Nishad Inter College Database Backup\n";
    $sqlDump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
    $sqlDump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        $safeTable = str_replace('`', '``', $table);
        $createTableStmt = $pdo->query("SHOW CREATE TABLE `{$safeTable}`")->fetch(PDO::FETCH_NUM);
        $sqlDump .= "DROP TABLE IF EXISTS `{$safeTable}`;\n";
        $sqlDump .= $createTableStmt[1] . ";\n\n";

        $rows = $pdo->query("SELECT * FROM `{$safeTable}`")->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            foreach ($rows as $row) {
                $fields = array_map(fn($f) => '`' . str_replace('`', '``', $f) . '`', array_keys($row));
                $values = array_map(function ($v) use ($pdo) {
                    return $v === null ? 'NULL' : $pdo->quote($v);
                }, array_values($row));
                $sqlDump .= "INSERT INTO `{$safeTable}` (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ");\n";
            }
            $sqlDump .= "\n";
        }
    }

    $sqlDump .= "SET FOREIGN_KEY_CHECKS=1;\n";

    log_audit('Database Backup', 'Downloaded complete MySQL database SQL backup', $_SESSION['admin_id'], $_SESSION['admin_username']);

    $filename = 'nishad_college_backup_' . date('Y-m-d_His') . '.sql';
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($sqlDump));
    header('Cache-Control: no-store');
    echo $sqlDump;
    exit;
}

$adminPageTitle = "Database Backup";
require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card admin-card-pad" style="max-width: 620px; margin: 0 auto;">
  <h2 style="font-family: var(--font-serif); font-size: 1.5rem; font-weight: 500; margin-bottom: 8px;">Database Backup Export</h2>
  <p style="color: var(--admin-text-secondary); margin-bottom: 20px;">
    Generate a complete SQL dump of all 19 institution tables, including admissions, notices, articles, settings, and records.
  </p>

  <div class="admin-form-section">
    <h4>Backup Format</h4>
    <ul style="padding-left: 18px; color: var(--admin-text-secondary); line-height: 1.7;">
      <li>Standard MySQL <code>.sql</code> schema and data inserts</li>
      <li>UTF-8mb4 character set preserved</li>
      <li>Compatible with phpMyAdmin, MySQL Workbench, and CLI</li>
    </ul>
  </div>

  <form method="POST" action="<?= e(admin_url('backup.php')) ?>" style="padding: 0;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="download">
    <button type="submit" class="btn btn-primary btn-lg">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Download SQL Backup
    </button>
  </form>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
