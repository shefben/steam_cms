<?php
/**
 * Background Tasks and Cron Jobs Handler
 * Author: MiniMax Agent
 * 
 * This script should be run periodically via cron for automated tasks
 * 
 * Cron setup examples:
 * # Every 5 minutes - Health checks and notifications
 * */5 * * * * php /path/to/subdomain-manager/cron.php health
 * 
 * # Every hour - System metrics and cleanup
 * 0 * * * * php /path/to/subdomain-manager/cron.php hourly
 * 
 * # Daily at 2 AM - Backups and maintenance
 * 0 2 * * * php /path/to/subdomain-manager/cron.php daily
 */

require_once 'includes/functions.php';
require_once 'includes/enhanced_functions.php';

// Set error reporting for cron environment
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Ensure this script is only run from command line or authorized web access
if (php_sapi_name() !== 'cli') {
    // Web access - check for authorization
    $auth_token = $_GET['token'] ?? '';
    $expected_token = getSystemSetting('cron_auth_token', '');
    
    if (empty($expected_token) || $auth_token !== $expected_token) {
        http_response_code(403);
        die('Unauthorized access');
    }
    
    // Set appropriate headers for web execution
    header('Content-Type: text/plain');
}

$task = $argv[1] ?? $_GET['task'] ?? 'health';
$start_time = microtime(true);

logCron("Starting cron task: $task");

try {
    switch ($task) {
        case 'health':
            runHealthChecks();
            sendPendingNotifications();
            break;
            
        case 'hourly':
            collectSystemMetrics();
            cleanupExpiredSessions();
            cleanupRateLimits();
            processScheduledNotifications();
            break;
            
        case 'daily':
            createAutoBackup();
            cleanupOldLogs();
            cleanupOldBackups();
            generateDailyReports();
            optimizeDatabase();
            break;
            
        case 'weekly':
            createWeeklyBackup();
            cleanupOldNotifications();
            generateWeeklyReports();
            break;
            
        case 'all':
            // Run all tasks (for manual execution)
            runHealthChecks();
            sendPendingNotifications();
            collectSystemMetrics();
            cleanupExpiredSessions();
            cleanupRateLimits();
            break;
            
        default:
            logCron("Unknown task: $task");
            exit(1);
    }
    
    $execution_time = round((microtime(true) - $start_time) * 1000, 2);
    logCron("Cron task '$task' completed successfully in {$execution_time}ms");
    
} catch (Exception $e) {
    logCron("ERROR in cron task '$task': " . $e->getMessage());
    
    // Send error notification to admins
    notifyAdminsOfError($task, $e->getMessage());
    
    exit(1);
}

function logCron($message) {
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] $message";
    
    echo $log_message . "\n";
    
    // Log to file if possible
    $log_file = sys_get_temp_dir() . '/subdomain_manager_cron.log';
    file_put_contents($log_file, $log_message . "\n", FILE_APPEND | LOCK_EX);
}

function runHealthChecks() {
    logCron("Running DNS health checks...");
    
    $healthMonitor = new DNSHealthMonitor();
    $healthMonitor->checkAllSubdomains();
    
    // Check for failed health checks and create notifications
    $pdo = getDB();
    $stmt = $pdo->query("
        SELECT s.id, s.subdomain, s.health_status, u.id as user_id, u.email 
        FROM subdomains s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.health_status = 'error' 
        AND s.last_health_check >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
    ");
    
    $failed_checks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($failed_checks)) {
        $notifications = new NotificationSystem();
        
        foreach ($failed_checks as $check) {
            $title = "DNS Health Check Failed";
            $message = "Your subdomain {$check['subdomain']} has failed its health check. Please verify your DNS configuration.";
            
            $notifications->createNotification(
                $check['user_id'],
                'email',
                $title,
                $message,
                'high'
            );
        }
        
        logCron("Created notifications for " . count($failed_checks) . " failed health checks");
    }
    
    logCron("Health checks completed");
}

function sendPendingNotifications() {
    logCron("Sending pending notifications...");
    
    $notifications = new NotificationSystem();
    $notifications->sendPendingNotifications();
    
    logCron("Pending notifications processed");
}

function collectSystemMetrics() {
    logCron("Collecting system metrics...");
    
    $systemHealth = new SystemHealthDashboard();
    $metrics = $systemHealth->getSystemMetrics();
    
    // Check for critical metrics and alert admins
    $critical_metrics = [];
    
    foreach ($metrics as $category => $category_metrics) {
        foreach ($category_metrics as $metric_name => $metric_data) {
            if ($metric_data['status'] === 'critical') {
                $critical_metrics[] = "$category.$metric_name: {$metric_data['value']} {$metric_data['unit']}";
            }
        }
    }
    
    if (!empty($critical_metrics)) {
        notifyAdminsOfCriticalMetrics($critical_metrics);
    }
    
    logCron("System metrics collected");
}

function cleanupExpiredSessions() {
    logCron("Cleaning up expired sessions...");
    
    $pdo = getDB();
    $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE expires_at < NOW()");
    $stmt->execute();
    
    $deleted_count = $stmt->rowCount();
    logCron("Cleaned up $deleted_count expired sessions");
}

function cleanupRateLimits() {
    logCron("Cleaning up old rate limit records...");
    
    $pdo = getDB();
    $stmt = $pdo->prepare("
        DELETE FROM rate_limits 
        WHERE window_start < DATE_SUB(NOW(), INTERVAL 24 HOUR) 
        AND blocked_until IS NULL
    ");
    $stmt->execute();
    
    $deleted_count = $stmt->rowCount();
    logCron("Cleaned up $deleted_count old rate limit records");
}

function processScheduledNotifications() {
    logCron("Processing scheduled notifications...");
    
    $pdo = getDB();
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET status = 'pending' 
        WHERE status = 'pending' 
        AND scheduled_at IS NOT NULL 
        AND scheduled_at <= NOW()
    ");
    $stmt->execute();
    
    $updated_count = $stmt->rowCount();
    if ($updated_count > 0) {
        logCron("Released $updated_count scheduled notifications");
        sendPendingNotifications();
    }
}

function createAutoBackup() {
    logCron("Creating automatic backup...");
    
    if (getSystemSetting('auto_backup_enabled', 'true') === 'true') {
        $backupExport = new BackupExport();
        $backup_path = $backupExport->createSystemBackup('full', null);
        
        if ($backup_path) {
            logCron("Automatic backup created: $backup_path");
        } else {
            logCron("ERROR: Failed to create automatic backup");
        }
    } else {
        logCron("Automatic backups disabled");
    }
}

function cleanupOldLogs() {
    logCron("Cleaning up old logs...");
    
    $pdo = getDB();
    $retention_days = intval(getSystemSetting('log_retention_days', '90'));
    
    // Clean up old audit logs
    $stmt = $pdo->prepare("
        DELETE FROM audit_logs 
        WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
    ");
    $stmt->execute([$retention_days]);
    $audit_deleted = $stmt->rowCount();
    
    // Clean up old user analytics
    $stmt = $pdo->prepare("
        DELETE FROM user_analytics 
        WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
    ");
    $stmt->execute([$retention_days]);
    $analytics_deleted = $stmt->rowCount();
    
    // Clean up old system health records
    $stmt = $pdo->prepare("
        DELETE FROM system_health 
        WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
    ");
    $stmt->execute([$retention_days]);
    $health_deleted = $stmt->rowCount();
    
    logCron("Cleaned up $audit_deleted audit logs, $analytics_deleted analytics records, $health_deleted health records");
}

function cleanupOldBackups() {
    logCron("Cleaning up old backups...");
    
    $pdo = getDB();
    $retention_days = intval(getSystemSetting('backup_retention_days', '30'));
    
    // Get old backup records
    $stmt = $pdo->prepare("
        SELECT file_path FROM config_backups 
        WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
    ");
    $stmt->execute([$retention_days]);
    $old_backups = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $deleted_files = 0;
    foreach ($old_backups as $file_path) {
        if (file_exists($file_path)) {
            if (unlink($file_path)) {
                $deleted_files++;
            }
        }
    }
    
    // Remove backup records
    $stmt = $pdo->prepare("
        DELETE FROM config_backups 
        WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
    ");
    $stmt->execute([$retention_days]);
    $deleted_records = $stmt->rowCount();
    
    logCron("Cleaned up $deleted_files backup files and $deleted_records backup records");
}

function generateDailyReports() {
    logCron("Generating daily reports...");
    
    $pdo = getDB();
    
    // Get daily statistics
    $stats = [];
    $stats['new_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $stats['new_subdomains'] = $pdo->query("SELECT COUNT(*) FROM subdomains WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $stats['failed_health_checks'] = $pdo->query("SELECT COUNT(*) FROM subdomains WHERE health_status = 'error'")->fetchColumn();
    $stats['active_sessions'] = $pdo->query("SELECT COUNT(*) FROM user_sessions WHERE expires_at > NOW() AND is_active = 1")->fetchColumn();
    
    // Store daily report
    $report_data = json_encode($stats);
    $stmt = $pdo->prepare("
        INSERT INTO system_settings (setting_key, setting_value, setting_type, description) 
        VALUES (?, ?, 'json', 'Daily system report') 
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
    ");
    $stmt->execute(['daily_report_' . date('Y_m_d'), $report_data]);
    
    logCron("Daily report generated with stats: " . json_encode($stats));
}

function optimizeDatabase() {
    logCron("Optimizing database...");
    
    $pdo = getDB();
    
    // Get list of tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        try {
            $pdo->exec("OPTIMIZE TABLE `$table`");
        } catch (Exception $e) {
            logCron("Warning: Could not optimize table $table: " . $e->getMessage());
        }
    }
    
    logCron("Database optimization completed");
}

function createWeeklyBackup() {
    logCron("Creating weekly backup...");
    
    $backupExport = new BackupExport();
    $backup_path = $backupExport->createSystemBackup('full', null);
    
    if ($backup_path) {
        // Mark as weekly backup
        $pdo = getDB();
        $stmt = $pdo->prepare("
            UPDATE config_backups 
            SET backup_type = 'weekly' 
            WHERE file_path = ?
        ");
        $stmt->execute([$backup_path]);
        
        logCron("Weekly backup created: $backup_path");
    } else {
        logCron("ERROR: Failed to create weekly backup");
    }
}

function cleanupOldNotifications() {
    logCron("Cleaning up old notifications...");
    
    $pdo = getDB();
    $retention_days = intval(getSystemSetting('notification_retention_days', '60'));
    
    $stmt = $pdo->prepare("
        DELETE FROM notifications 
        WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY) 
        AND status IN ('sent', 'read', 'failed')
    ");
    $stmt->execute([$retention_days]);
    
    $deleted_count = $stmt->rowCount();
    logCron("Cleaned up $deleted_count old notifications");
}

function generateWeeklyReports() {
    logCron("Generating weekly reports...");
    
    $pdo = getDB();
    
    // Get weekly statistics
    $stats = [];
    $stats['new_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
    $stats['new_subdomains'] = $pdo->query("SELECT COUNT(*) FROM subdomains WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
    $stats['total_actions'] = $pdo->query("SELECT COUNT(*) FROM user_analytics WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
    $stats['avg_health_score'] = $pdo->query("SELECT AVG(CASE WHEN health_status = 'healthy' THEN 100 WHEN health_status = 'warning' THEN 50 ELSE 0 END) FROM subdomains")->fetchColumn();
    
    // Store weekly report
    $report_data = json_encode($stats);
    $stmt = $pdo->prepare("
        INSERT INTO system_settings (setting_key, setting_value, setting_type, description) 
        VALUES (?, ?, 'json', 'Weekly system report') 
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
    ");
    $stmt->execute(['weekly_report_' . date('Y_W'), $report_data]);
    
    logCron("Weekly report generated with stats: " . json_encode($stats));
}

function notifyAdminsOfError($task, $error_message) {
    try {
        $pdo = getDB();
        $stmt = $pdo->query("SELECT id FROM users WHERE is_admin = 1");
        $admin_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $notifications = new NotificationSystem();
        
        foreach ($admin_ids as $admin_id) {
            $notifications->createNotification(
                $admin_id,
                'email',
                "Cron Job Error: $task",
                "The cron job '$task' failed with error: $error_message",
                'urgent'
            );
        }
    } catch (Exception $e) {
        logCron("Failed to notify admins of error: " . $e->getMessage());
    }
}

function notifyAdminsOfCriticalMetrics($metrics) {
    try {
        $pdo = getDB();
        $stmt = $pdo->query("SELECT id FROM users WHERE is_admin = 1");
        $admin_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $notifications = new NotificationSystem();
        $message = "Critical system metrics detected:\n\n" . implode("\n", $metrics);
        
        foreach ($admin_ids as $admin_id) {
            $notifications->createNotification(
                $admin_id,
                'email',
                "Critical System Alert",
                $message,
                'urgent'
            );
        }
    } catch (Exception $e) {
        logCron("Failed to notify admins of critical metrics: " . $e->getMessage());
    }
}

// Set exit code for cron monitoring
exit(0);
?>
