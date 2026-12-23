<?php
/**
 * Enhanced Admin Dashboard with Advanced Features
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once '../config.php';
}

require_once '../includes/functions.php';
require_once __DIR__ . '/includes/admin_nav.php';
require_once '../includes/enhanced_functions.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$pdo = getDB();

// Initialize enhanced classes
$systemHealth = new SystemHealthDashboard();
$userAnalytics = new UserAnalytics();
$auditLogger = new AuditLogger();
$backupExport = new BackupExport();
$notifications = new NotificationSystem();

// Get comprehensive statistics
$stats = [];
$stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['total_subdomains'] = $pdo->query("SELECT COUNT(*) FROM subdomains")->fetchColumn();
$stats['admin_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 1")->fetchColumn();
$stats['recent_registrations'] = $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
$stats['active_sessions'] = $pdo->query("SELECT COUNT(*) FROM user_sessions WHERE expires_at > NOW() AND is_active = 1")->fetchColumn();
$stats['failed_health_checks'] = $pdo->query("SELECT COUNT(*) FROM subdomains WHERE health_status = 'error'")->fetchColumn();
$stats['pending_notifications'] = $pdo->query("SELECT COUNT(*) FROM notifications WHERE status = 'pending'")->fetchColumn();
$stats['open_feedback'] = $pdo->query("SELECT COUNT(*) FROM user_feedback WHERE status = 'open'")->fetchColumn();

// Get system metrics
$metrics = $systemHealth->getSystemMetrics();

// Get recent activity summary
$recentActivity = $userAnalytics->getSystemActivitySummary(7);

// Get recent audit logs
$auditLogs = $auditLogger->getAuditLogs([], 10, 0);

// Handle admin actions
$message = '';
$messageType = '';

if ($_POST) {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'toggle_maintenance':
            $currentMode = getSystemSetting('maintenance_mode', 'false');
            $newMode = $currentMode === 'true' ? 'false' : 'true';
            if (setSystemSetting('maintenance_mode', $newMode, $_SESSION['user_id'])) {
                $auditLogger->log('maintenance_mode_' . ($newMode === 'true' ? 'enabled' : 'disabled'), 'system_settings', null, null, null, null, $_SESSION['user_id']);
                logActivity((int) $_SESSION['user_id'], 'maintenance_mode_' . ($newMode === 'true' ? 'enabled' : 'disabled'), 'system_settings', null, ['maintenance_mode' => $currentMode], ['maintenance_mode' => $newMode], (int) $_SESSION['user_id']);
                $message = 'Maintenance mode ' . ($newMode === 'true' ? 'enabled' : 'disabled');
                $messageType = 'success';
            }
            break;

        case 'send_system_notification':
            $title = sanitizeInput($_POST['notification_title']);
            $message_text = sanitizeInput($_POST['notification_message']);
            $priority = $_POST['notification_priority'];
            $user_ids = $_POST['user_ids'] ?? [];
            
            if (empty($user_ids)) {
                // Send to all users
                $stmt = $pdo->query("SELECT id FROM users WHERE is_admin = 0");
                $user_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }
            
            $sent_count = 0;
            foreach ($user_ids as $user_id) {
                if ($notifications->createNotification($user_id, 'system', $title, $message_text, $priority)) {
                    $sent_count++;
                }
            }

            $auditLogger->log('system_notification_sent', 'notifications', null, null, ['recipients' => count($user_ids), 'title' => $title], null, $_SESSION['user_id']);
            logActivity((int) $_SESSION['user_id'], 'system_notification_sent', 'notifications', null, null, ['recipients' => count($user_ids), 'title' => $title], (int) $_SESSION['user_id']);
            $message = "Notification sent to $sent_count users";
            $messageType = 'success';
            break;

        case 'create_backup':
            $backup_type = $_POST['backup_type'];
            $backup_path = $backupExport->createSystemBackup($backup_type, $_SESSION['user_id']);

            if ($backup_path) {
                $auditLogger->log('system_backup_created', 'config_backups', null, null, ['type' => $backup_type, 'path' => $backup_path], null, $_SESSION['user_id']);
                logActivity((int) $_SESSION['user_id'], 'system_backup_created', 'config_backups', null, null, ['type' => $backup_type], (int) $_SESSION['user_id']);
                $message = 'Backup created successfully';
                $messageType = 'success';
            } else {
                $message = 'Failed to create backup';
                $messageType = 'error';
            }
            break;
    }
}

// Get system settings for display
$maintenanceMode = getSystemSetting('maintenance_mode', 'false') === 'true';
$billingEnabled = getSystemSetting('billing_enabled', 'false') === 'true';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced Admin Dashboard - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --admin-primary: #2c3e50;
            --admin-secondary: #34495e;
            --admin-accent: #3498db;
            --admin-success: #27ae60;
            --admin-warning: #f39c12;
            --admin-danger: #e74c3c;
        }

        body {
            background: #ecf0f1;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .admin-sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--admin-primary) 0%, var(--admin-secondary) 100%);
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .admin-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .nav-link {
            color: rgba(255,255,255,0.8) !important;
            transition: all 0.3s ease;
            border-radius: 8px;
            margin: 2px 8px;
        }

        .nav-link:hover, .nav-link.active {
            color: white !important;
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }

        .stat-card {
            background: white;
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .stat-card .card-body {
            padding: 1.5rem;
        }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .metric-card {
            background: white;
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .metric-card:hover {
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
        }

        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }

        .status-good { background-color: var(--admin-success); }
        .status-warning { background-color: var(--admin-warning); }
        .status-critical { background-color: var(--admin-danger); }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 20px 0;
        }

        .quick-actions {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
        }

        .quick-action-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            margin-bottom: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
        }

        .quick-action-btn:hover {
            transform: scale(1.1);
        }

        .activity-timeline {
            max-height: 400px;
            overflow-y: auto;
        }

        .activity-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            transition: background-color 0.3s ease;
        }

        .activity-item:hover {
            background-color: #f8f9fa;
        }

        .maintenance-toggle {
            background: #2c3e50;
            border-color: #2c3e50;
            color: #fff;
        }

        .maintenance-toggle:hover {
            background: #1f2a36;
            border-color: #1f2a36;
            color: #fff;
        }

        .maintenance-toggle.maintenance-off {
            background: #4b5563;
            border-color: #4b5563;
        }

        .maintenance-toggle.maintenance-off:hover {
            background: #3a4250;
            border-color: #3a4250;
            color: #fff;
        }

        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--admin-danger);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        @media (max-width: 768px) {
            .admin-sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .admin-content {
                margin-left: 0;
            }
            
            .quick-actions {
                bottom: 10px;
                right: 10px;
            }
        }

        .alert-maintenance {
            background: linear-gradient(45deg, #f39c12, #e67e22);
            color: white;
            border: none;
        }

        .system-health-widget {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <?= renderAdminSidebar('enhanced_dashboard'); ?>
        </div>

        <!-- Main Content -->
        <div class="admin-content">
            <!-- Maintenance Mode Alert -->
            <?php if ($maintenanceMode): ?>
                <div class="alert alert-maintenance alert-dismissible fade show mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-tools fa-2x me-3"></i>
                        <div>
                            <h5 class="alert-heading mb-1">Maintenance Mode Active</h5>
                            <p class="mb-0">The system is currently in maintenance mode. Regular users cannot access the system.</p>
                        </div>
                        <form method="POST" class="ms-auto">
                            <input type="hidden" name="action" value="toggle_maintenance">
                            <button type="submit" class="btn btn-outline-light">
                                <i class="fas fa-toggle-off"></i> Disable
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType === 'error' ? 'danger' : $messageType ?> alert-dismissible fade show">
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Header -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="mb-1">Enhanced Admin Dashboard</h2>
                            <p class="text-muted mb-0">Comprehensive system management and monitoring</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            <button type="button" class="btn btn-outline-primary" onclick="refreshMetrics()">
                                <i class="fas fa-sync"></i> Refresh
                            </button>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#notificationModal">
                                <i class="fas fa-bell"></i> Send Notification
                            </button>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="toggle_maintenance">
                                <button type="submit" class="btn maintenance-toggle <?= $maintenanceMode ? 'maintenance-on' : 'maintenance-off' ?>">
                                    <i class="fas fa-<?= $maintenanceMode ? 'toggle-on' : 'toggle-off' ?>"></i>
                                    <?= $maintenanceMode ? 'ON' : 'OFF' ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- System Health Widget -->
            <div class="system-health-widget">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <div class="text-center">
                            <i class="fas fa-server fa-3x mb-2"></i>
                            <h5>System Health</h5>
                        </div>
                    </div>
                    <div class="col-md-9">
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <div class="status-indicator status-<?= $metrics['database']['connection_time']['status'] ?>"></div>
                                <span>Database: <?= $metrics['database']['connection_time']['value'] ?>ms</span>
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="status-indicator status-<?= $metrics['server']['memory_usage']['status'] ?>"></div>
                                <span>Memory: <?= $metrics['server']['memory_usage']['value'] ?>%</span>
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="status-indicator status-<?= $metrics['application']['failed_health_checks']['status'] ?>"></div>
                                <span>Health: <?= $stats['failed_health_checks'] ?> issues</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Statistics -->
            <div class="row mb-4">
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card stat-card text-center">
                        <div class="card-body">
                            <i class="fas fa-users stat-icon text-primary"></i>
                            <h4 class="card-title"><?= $stats['total_users'] ?></h4>
                            <p class="card-text text-muted">Total Users</p>
                            <small class="text-success">
                                <i class="fas fa-arrow-up"></i> <?= $stats['recent_registrations'] ?> this week
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card stat-card text-center">
                        <div class="card-body">
                            <i class="fas fa-sitemap stat-icon text-success"></i>
                            <h4 class="card-title"><?= $stats['total_subdomains'] ?></h4>
                            <p class="card-text text-muted">Total Subdomains</p>
                            <small class="text-info">
                                <i class="fas fa-heartbeat"></i> <?= $stats['total_subdomains'] - $stats['failed_health_checks'] ?> healthy
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card stat-card text-center">
                        <div class="card-body">
                            <i class="fas fa-user-shield stat-icon text-warning"></i>
                            <h4 class="card-title"><?= $stats['admin_users'] ?></h4>
                            <p class="card-text text-muted">Admin Users</p>
                            <small class="text-primary">
                                <i class="fas fa-clock"></i> <?= $stats['active_sessions'] ?> active sessions
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card stat-card text-center">
                        <div class="card-body">
                            <i class="fas fa-exclamation-triangle stat-icon text-danger"></i>
                            <h4 class="card-title"><?= $stats['failed_health_checks'] ?></h4>
                            <p class="card-text text-muted">Health Issues</p>
                            <small class="text-warning">
                                <i class="fas fa-bell"></i> <?= $stats['pending_notifications'] ?> pending alerts
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts and Analytics -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="card metric-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-chart-line me-2"></i>
                                System Activity (Last 7 Days)
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="activityChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card metric-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-clipboard-list me-2"></i>
                                Recent Audit Logs
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="activity-timeline">
                                <?php if (empty($auditLogs)): ?>
                                    <div class="text-center py-3">
                                        <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                        <p class="text-muted">No recent activity</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($auditLogs as $log): ?>
                                        <div class="activity-item">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1"><?= htmlspecialchars($log['action']) ?></h6>
                                                    <small class="text-muted">
                                                        by <?= htmlspecialchars($log['admin_username'] ?: $log['username'] ?: 'System') ?>
                                                    </small>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?= date('M j, H:i', strtotime($log['created_at'])) ?>
                                                    </small>
                                                </div>
                                                <span class="badge bg-primary">
                                                    <?= htmlspecialchars($log['table_name'] ?: 'system') ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <div class="text-center mt-3">
                                <a href="audit_logs.php" class="btn btn-sm btn-outline-primary">
                                    View All Logs
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- System Metrics -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card metric-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-server me-2"></i>
                                Server Metrics
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($metrics['server'] as $metric_name => $metric_data): ?>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <h6 class="mb-0"><?= ucwords(str_replace('_', ' ', $metric_name)) ?></h6>
                                        <small class="text-muted">Current value</small>
                                    </div>
                                    <div class="text-end">
                                        <h5 class="mb-0"><?= $metric_data['value'] ?> <?= $metric_data['unit'] ?></h5>
                                        <span class="badge bg-<?= $metric_data['status'] === 'good' ? 'success' : ($metric_data['status'] === 'warning' ? 'warning' : 'danger') ?>">
                                            <?= ucfirst($metric_data['status']) ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card metric-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-database me-2"></i>
                                Database Metrics
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($metrics['database'] as $metric_name => $metric_data): ?>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <h6 class="mb-0"><?= ucwords(str_replace('_', ' ', $metric_name)) ?></h6>
                                        <small class="text-muted">Current value</small>
                                    </div>
                                    <div class="text-end">
                                        <h5 class="mb-0"><?= $metric_data['value'] ?> <?= $metric_data['unit'] ?></h5>
                                        <span class="badge bg-<?= $metric_data['status'] === 'good' ? 'success' : ($metric_data['status'] === 'warning' ? 'warning' : 'danger') ?>">
                                            <?= ucfirst($metric_data['status']) ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row">
                <div class="col-12">
                    <div class="card metric-card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-bolt me-2"></i>
                                Quick Actions
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <button class="btn btn-outline-primary w-100" onclick="createBackup('full')">
                                        <i class="fas fa-database"></i>
                                        <br>Full Backup
                                    </button>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <button class="btn btn-outline-success w-100" onclick="refreshHealthChecks()">
                                        <i class="fas fa-heartbeat"></i>
                                        <br>Health Check
                                    </button>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <button class="btn btn-outline-warning w-100" data-bs-toggle="modal" data-bs-target="#notificationModal">
                                        <i class="fas fa-bell"></i>
                                        <br>Send Alert
                                    </button>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <a href="system_settings.php" class="btn btn-outline-info w-100">
                                        <i class="fas fa-cogs"></i>
                                        <br>Settings
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Notification Modal -->
    <div class="modal fade" id="notificationModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-bell"></i> Send System Notification
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="send_system_notification">
                        
                        <div class="mb-3">
                            <label class="form-label">Notification Title</label>
                            <input type="text" class="form-control" name="notification_title" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" name="notification_message" rows="4" required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Priority</label>
                            <select class="form-select" name="notification_priority">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="sendToAll" checked>
                                <label class="form-check-label" for="sendToAll">
                                    Send to all users
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Send Notification
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Quick Actions Floating Menu -->
    <div class="quick-actions">
        <button class="btn btn-primary quick-action-btn" data-bs-toggle="modal" data-bs-target="#notificationModal" title="Send Notification">
            <i class="fas fa-bell"></i>
        </button>
        <button class="btn btn-success quick-action-btn" onclick="refreshMetrics()" title="Refresh Metrics">
            <i class="fas fa-sync"></i>
        </button>
        <button class="btn btn-warning quick-action-btn" onclick="createBackup('full')" title="Create Backup">
            <i class="fas fa-database"></i>
        </button>
        <a href="../system_status.php" class="btn btn-info quick-action-btn" target="_blank" title="System Status">
            <i class="fas fa-chart-line"></i>
        </a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Activity Chart
        const activityData = <?= json_encode($recentActivity) ?>;
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        
        // Process data for chart
        const dates = [...new Set(activityData.map(item => item.date))].sort();
        const actions = [...new Set(activityData.map(item => item.action))];
        
        const datasets = actions.map((action, index) => {
            const data = dates.map(date => {
                const item = activityData.find(d => d.date === date && d.action === action);
                return item ? item.count : 0;
            });
            
            const colors = ['#3498db', '#e74c3c', '#2ecc71', '#f39c12', '#9b59b6', '#1abc9c'];
            
            return {
                label: action.replace('_', ' ').toUpperCase(),
                data: data,
                borderColor: colors[index % colors.length],
                backgroundColor: colors[index % colors.length] + '20',
                tension: 0.4
            };
        });

        new Chart(activityCtx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    },
                    title: {
                        display: true,
                        text: 'User Activity Trends'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        function refreshMetrics() {
            // Show loading state
            const btn = event.target;
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
            btn.disabled = true;
            
            // Refresh the page after a short delay
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }

        function createBackup(type) {
            if (!confirm(`Create ${type} backup? This may take a few minutes.`)) {
                return;
            }
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="create_backup">
                <input type="hidden" name="backup_type" value="${type}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function refreshHealthChecks() {
            // This would trigger a background health check
            fetch('ajax/trigger_health_check.php', {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Health checks initiated. Results will be updated shortly.');
                } else {
                    alert('Failed to trigger health checks.');
                }
            });
        }

        // Auto-refresh metrics every 5 minutes
        setInterval(function() {
            if (!document.hidden) {
                // Silently refresh system metrics
                fetch('ajax/get_system_metrics.php')
                .then(response => response.json())
                .then(data => {
                    // Update health indicators
                    updateHealthIndicators(data);
                });
            }
        }, 300000); // 5 minutes

        function updateHealthIndicators(data) {
            // Update health status indicators based on new data
            // This would update the UI without a full page refresh
        }

        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>
</body>
</html>
