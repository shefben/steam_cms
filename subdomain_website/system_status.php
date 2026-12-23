<?php
/**
 * System Status Page
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once 'config.php';
}

require_once 'includes/functions.php';
require_once 'includes/enhanced_functions.php';

startSession();

if (!isLoggedIn()) {
    redirect('index.php');
}

$user = getCurrentUser();
$systemHealth = new SystemHealthDashboard();
$userAnalytics = new UserAnalytics();

// Get system metrics
$metrics = $systemHealth->getSystemMetrics();

// Get recent activity
$recentActivity = $userAnalytics->getUserActivitySummary($user['id'], 7);

// Get DNS health summary
$healthMonitor = new DNSHealthMonitor();
$healthSummary = $healthMonitor->getHealthSummary();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Status - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .status-card {
            background: white;
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }

        .status-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .metric-card {
            border-left: 4px solid;
            padding: 1rem;
            margin-bottom: 1rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .metric-good { border-left-color: #4CAF50; }
        .metric-warning { border-left-color: #ff9800; }
        .metric-critical { border-left-color: #f44336; }

        .status-indicator {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }

        .status-good { background-color: #4CAF50; }
        .status-warning { background-color: #ff9800; }
        .status-critical { background-color: #f44336; }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 20px 0;
        }

        .activity-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            transition: background-color 0.3s ease;
        }

        .activity-item:hover {
            background-color: #f8f9fa;
        }

        .activity-item:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card status-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h2 class="mb-0">
                                    <i class="fas fa-chart-line text-primary me-2"></i>
                                    System Status
                                </h2>
                                <p class="text-muted mb-0">Real-time system monitoring and analytics</p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <a href="<?= isAdmin() ? 'admin/dashboard.php' : 'dashboard.php' ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Metrics Overview -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="status-card">
                    <div class="card-body text-center">
                        <div class="status-indicator status-<?= $metrics['database']['connection_time']['status'] ?>"></div>
                        <h5>Database</h5>
                        <h3><?= $metrics['database']['connection_time']['value'] ?>ms</h3>
                        <p class="text-muted mb-0">Connection Time</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="status-card">
                    <div class="card-body text-center">
                        <div class="status-indicator status-<?= $metrics['server']['memory_usage']['status'] ?>"></div>
                        <h5>Memory Usage</h5>
                        <h3><?= $metrics['server']['memory_usage']['value'] ?>%</h3>
                        <p class="text-muted mb-0">Server Memory</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="status-card">
                    <div class="card-body text-center">
                        <div class="status-indicator status-<?= $metrics['application']['failed_health_checks']['status'] ?>"></div>
                        <h5>Failed Health Checks</h5>
                        <h3><?= $metrics['application']['failed_health_checks']['value'] ?></h3>
                        <p class="text-muted mb-0">Subdomains</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detailed Metrics -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="status-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-server me-2"></i>
                            Server Metrics
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($metrics['server'] as $metric_name => $metric_data): ?>
                            <div class="metric-card metric-<?= $metric_data['status'] ?>">
                                <div class="d-flex justify-content-between align-items-center">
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
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="status-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-database me-2"></i>
                            Database Metrics
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($metrics['database'] as $metric_name => $metric_data): ?>
                            <div class="metric-card metric-<?= $metric_data['status'] ?>">
                                <div class="d-flex justify-content-between align-items-center">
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
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- DNS Health Status -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="status-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-heartbeat me-2"></i>
                            DNS Health Summary
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="healthChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="status-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-activity me-2"></i>
                            Your Recent Activity
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentActivity)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                <p class="text-muted">No recent activity</p>
                            </div>
                        <?php else: ?>
                            <div class="activity-list">
                                <?php foreach (array_slice($recentActivity, 0, 10) as $activity): ?>
                                    <div class="activity-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-0"><?= ucwords(str_replace('_', ' ', $activity['action'])) ?></h6>
                                                <small class="text-muted"><?= $activity['date'] ?></small>
                                            </div>
                                            <span class="badge bg-primary"><?= $activity['count'] ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Application Metrics -->
        <div class="row">
            <div class="col-12">
                <div class="status-card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>
                            Application Metrics
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($metrics['application'] as $metric_name => $metric_data): ?>
                                <div class="col-md-3 mb-3">
                                    <div class="metric-card metric-<?= $metric_data['status'] ?>">
                                        <div class="text-center">
                                            <h4><?= $metric_data['value'] ?> <?= $metric_data['unit'] ?></h4>
                                            <h6 class="mb-0"><?= ucwords(str_replace('_', ' ', $metric_name)) ?></h6>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // DNS Health Chart
        const healthData = <?= json_encode($healthSummary) ?>;
        const healthCtx = document.getElementById('healthChart').getContext('2d');
        
        const healthLabels = healthData.map(item => item.health_status.charAt(0).toUpperCase() + item.health_status.slice(1));
        const healthCounts = healthData.map(item => item.count);
        const healthColors = healthData.map(item => {
            switch(item.health_status) {
                case 'healthy': return '#4CAF50';
                case 'warning': return '#ff9800';
                case 'error': return '#f44336';
                default: return '#6c757d';
            }
        });

        new Chart(healthCtx, {
            type: 'doughnut',
            data: {
                labels: healthLabels,
                datasets: [{
                    data: healthCounts,
                    backgroundColor: healthColors,
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    title: {
                        display: true,
                        text: 'DNS Health Distribution'
                    }
                }
            }
        });

        // Auto-refresh every 30 seconds
        setInterval(function() {
            // Only refresh if tab is visible
            if (!document.hidden) {
                location.reload();
            }
        }, 30000);

        // Page visibility API to pause refresh when tab is not visible
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                console.log('Page hidden - pausing auto-refresh');
            } else {
                console.log('Page visible - resuming auto-refresh');
            }
        });
    </script>
</body>
</html>
