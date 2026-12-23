<?php
/**
 * System Health Dashboard - Admin Panel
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

// Get system health metrics
$health_monitor = new SystemHealthMonitor();
$health_data = $health_monitor->getSystemHealth();

// Get performance metrics
$performance_metrics = $health_monitor->getPerformanceMetrics();

// Get DNS health status
$dns_health = $health_monitor->getDNSHealthSummary();

// Get recent health events
$recent_events = $health_monitor->getRecentHealthEvents(20);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Health - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .admin-sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
        }
        .admin-content {
            background: #f8f9fa;
            min-height: 100vh;
        }
        .nav-link {
            color: rgba(255,255,255,0.8) !important;
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            color: white !important;
            background: rgba(255,255,255,0.1);
            border-radius: 5px;
        }
        .nav-link.active {
            color: white !important;
            background: rgba(255,255,255,0.2);
            border-radius: 5px;
        }
        .health-card {
            transition: transform 0.3s ease;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .health-card:hover {
            transform: translateY(-2px);
        }
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        .status-good { background-color: #28a745; }
        .status-warning { background-color: #ffc107; }
        .status-critical { background-color: #dc3545; }
        .metric-value {
            font-size: 2rem;
            font-weight: bold;
        }
        .progress-container {
            position: relative;
        }
        .progress-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-weight: bold;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('system_health'); ?>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1><i class="fas fa-heartbeat"></i> System Health Dashboard</h1>
                        <div>
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="refreshHealth()">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        </div>
                    </div>

                    <?php displayMessage(); ?>

                    <!-- Overall Health Status -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card health-card">
                                <div class="card-body text-center">
                                    <h3>
                                        <span class="status-indicator status-<?= $health_data['overall_status'] ?>" id="overallStatusIndicator"></span>
                                        System Status:
                                        <span class="text-capitalize text-<?=
                                            $health_data['overall_status'] === 'good' ? 'success' :
                                            ($health_data['overall_status'] === 'warning' ? 'warning' : 'danger')
                                        ?>" id="overallStatusLabel">
                                            <?= ucfirst($health_data['overall_status']) ?>
                                        </span>
                                    </h3>
                                    <p class="text-muted mb-0" id="overallStatusTimestamp">Last updated: <?= date('Y-m-d H:i:s') ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- System Metrics -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card health-card text-center">
                                <div class="card-body">
                                    <i class="fas fa-microchip fa-2x text-primary mb-2"></i>
                                    <h5>CPU Usage</h5>
                                    <div class="metric-value text-primary" data-metric="cpu">
                                        <?= number_format($performance_metrics['cpu_usage'], 1) ?>%
                                    </div>
                                    <div class="progress progress-container mt-2">
                                        <div class="progress-bar" role="progressbar" data-progress="cpu"
                                             style="width: <?= $performance_metrics['cpu_usage'] ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card health-card text-center">
                                <div class="card-body">
                                    <i class="fas fa-memory fa-2x text-success mb-2"></i>
                                    <h5>Memory Usage</h5>
                                    <div class="metric-value text-success" data-metric="memory">
                                        <?= number_format($performance_metrics['memory_usage'], 1) ?>%
                                    </div>
                                    <div class="progress progress-container mt-2">
                                        <div class="progress-bar bg-success" role="progressbar" data-progress="memory"
                                             style="width: <?= $performance_metrics['memory_usage'] ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card health-card text-center">
                                <div class="card-body">
                                    <i class="fas fa-hdd fa-2x text-warning mb-2"></i>
                                    <h5>Disk Usage</h5>
                                    <div class="metric-value text-warning" data-metric="disk">
                                        <?= number_format($performance_metrics['disk_usage'], 1) ?>%
                                    </div>
                                    <div class="progress progress-container mt-2">
                                        <div class="progress-bar bg-warning" role="progressbar" data-progress="disk"
                                             style="width: <?= $performance_metrics['disk_usage'] ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card health-card text-center">
                                <div class="card-body">
                                    <i class="fas fa-database fa-2x text-info mb-2"></i>
                                    <h5>Database</h5>
                                    <div class="metric-value text-<?= $health_data['database_status'] === 'healthy' ? 'success' : 'danger' ?>" data-metric="database-status">
                                        <?= ucfirst($health_data['database_status']) ?>
                                    </div>
                                    <small class="text-muted" data-metric="db-connections">
                                        Connections: <?= $performance_metrics['db_connections'] ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- DNS Health Summary -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card health-card">
                                <div class="card-header">
                                    <h5><i class="fas fa-globe"></i> DNS Health Summary</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-4">
                                            <div class="metric-value text-success" data-dns-metric="healthy">
                                                <?= $dns_health['healthy'] ?>
                                            </div>
                                            <small class="text-muted">Healthy</small>
                                        </div>
                                        <div class="col-4">
                                            <div class="metric-value text-warning" data-dns-metric="warning">
                                                <?= $dns_health['warning'] ?>
                                            </div>
                                            <small class="text-muted">Warning</small>
                                        </div>
                                        <div class="col-4">
                                            <div class="metric-value text-danger" data-dns-metric="error">
                                                <?= $dns_health['error'] ?>
                                            </div>
                                            <small class="text-muted">Error</small>
                                        </div>
                                    </div>
                                    <hr>
                                          <div class="text-center">
                                              <?php
                                                  $lastCheckRaw = $dns_health['last_check'] ?? null;
                                                  $lastCheckLabel = 'Never';
                                                  if (!empty($lastCheckRaw)) {
                                                      $timestamp = strtotime($lastCheckRaw);
                                                      if ($timestamp !== false) {
                                                          $lastCheckLabel = date('Y-m-d H:i:s', $timestamp);
                                                      }
                                                  }
                                              ?>
                                              <small class="text-muted" data-dns-metric="last-check">
                                                  Last health check: <?= htmlspecialchars($lastCheckLabel) ?>
                                              </small>
                                          </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card health-card">
                                <div class="card-header">
                                    <h5><i class="fas fa-chart-line"></i> Performance Metrics</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6">
                                            <small class="text-muted">Response Time</small>
                                            <div class="fw-bold" data-performance="response-time"><?= number_format($performance_metrics['avg_response_time'], 2) ?>ms</div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">Uptime</small>
                                            <div class="fw-bold" data-performance="uptime"><?= $performance_metrics['uptime'] ?></div>
                                        </div>
                                        <div class="col-6 mt-2">
                                            <small class="text-muted">Active Sessions</small>
                                            <div class="fw-bold" data-performance="active-sessions"><?= $performance_metrics['active_sessions'] ?></div>
                                        </div>
                                        <div class="col-6 mt-2">
                                            <small class="text-muted">Failed Logins (24h)</small>
                                            <div class="fw-bold text-danger" data-performance="failed-logins"><?= $performance_metrics['failed_logins_24h'] ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Health Events -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-exclamation-triangle"></i> Recent Health Events</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_events)): ?>
                            <div class="text-center text-muted">
                                <i class="fas fa-check-circle fa-3x mb-3"></i>
                                <h5>No recent health events</h5>
                                <p>System is running smoothly</p>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover" data-health-events>
                                    <thead>
                                        <tr>
                                            <th>Timestamp</th>
                                            <th>Metric</th>
                                            <th>Status</th>
                                            <th>Value</th>
                                            <th>Description</th>
                                        </tr>
                                    </thead>
                                    <tbody id="healthEventsBody">
                                        <?php foreach ($recent_events as $event): ?>
                                        <tr>
                                            <td>
                                                <small class="text-muted">
                                                    <?= date('M d, Y H:i', strtotime($event['created_at'])) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($event['metric_name']) ?></strong>
                                            </td>
                                            <td>
                                                <span class="status-indicator status-<?= $event['status'] ?>"></span>
                                                <span class="text-capitalize"><?= $event['status'] ?></span>
                                            </td>
                                            <td>
                                                <?= number_format($event['metric_value'], 2) ?>
                                                <?= htmlspecialchars($event['metric_unit']) ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    Health check event for <?= htmlspecialchars($event['metric_name']) ?>
                                                </small>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function refreshHealth() {
            fetchHealthData();
        }

        function fetchHealthData() {
            fetch('../ajax/get_health_status.php')
                .then(response => response.json())
                .then(updateHealthIndicators)
                .catch(error => console.error('Health check error:', error));
        }

        // Auto-refresh every 30 seconds
        setInterval(fetchHealthData, 30000);
        document.addEventListener('DOMContentLoaded', fetchHealthData);

        function updateHealthIndicators(data) {
            if (data.system) {
                updateSystemStatus(data.system);
            }

            if (data.performance) {
                updatePerformanceMetrics(data.performance);
            }

            if (data.dns) {
                updateDnsMetrics(data.dns);
            }

            if (Array.isArray(data.events)) {
                renderHealthEvents(data.events);
            }
        }

        function updateSystemStatus(system) {
            const indicator = document.getElementById('overallStatusIndicator');
            const label = document.getElementById('overallStatusLabel');
            const timestamp = document.getElementById('overallStatusTimestamp');

            if (indicator && system.overall_status) {
                indicator.className = 'status-indicator status-' + system.overall_status;
            }

            if (label && system.overall_status) {
                const statusClass = system.overall_status === 'good' ? 'success' : (system.overall_status === 'warning' ? 'warning' : 'danger');
                label.className = 'text-capitalize text-' + statusClass;
                label.textContent = system.overall_status.charAt(0).toUpperCase() + system.overall_status.slice(1);
            }

            if (timestamp) {
                timestamp.textContent = 'Last updated: ' + new Date().toISOString().replace('T', ' ').split('.')[0];
            }

            if (system.database_status) {
                const dbStatus = document.querySelector('[data-metric="database-status"]');
                if (dbStatus) {
                    const statusClass = system.database_status === 'healthy' ? 'text-success' : 'text-danger';
                    dbStatus.className = 'metric-value ' + statusClass;
                    dbStatus.textContent = system.database_status.charAt(0).toUpperCase() + system.database_status.slice(1);
                }
            }
        }

        function updatePerformanceMetrics(performance) {
            const metrics = {
                cpu: performance.cpu_usage,
                memory: performance.memory_usage,
                disk: performance.disk_usage
            };

            Object.entries(metrics).forEach(([key, value]) => {
                if (value === undefined || value === null) {
                    return;
                }
                const metricEl = document.querySelector('[data-metric="' + key + '"]');
                if (metricEl) {
                    metricEl.textContent = parseFloat(value).toFixed(1) + '%';
                }
                const progressEl = document.querySelector('[data-progress="' + key + '"]');
                if (progressEl) {
                    progressEl.style.width = parseFloat(value).toFixed(1) + '%';
                }
            });

            const connections = document.querySelector('[data-metric="db-connections"]');
            if (connections && performance.db_connections !== undefined) {
                connections.textContent = 'Connections: ' + performance.db_connections;
            }

            const performanceMap = {
                'response-time': performance.avg_response_time ? parseFloat(performance.avg_response_time).toFixed(2) + 'ms' : null,
                'uptime': performance.uptime || null,
                'active-sessions': performance.active_sessions !== undefined ? performance.active_sessions : null,
                'failed-logins': performance.failed_logins_24h !== undefined ? performance.failed_logins_24h : null
            };

            Object.entries(performanceMap).forEach(([key, text]) => {
                const el = document.querySelector('[data-performance="' + key + '"]');
                if (el && text !== null) {
                    el.textContent = text;
                }
            });
        }

        function updateDnsMetrics(dns) {
            ['healthy', 'warning', 'error'].forEach(status => {
                const el = document.querySelector('[data-dns-metric="' + status + '"]');
                if (el && dns[status] !== undefined) {
                    el.textContent = dns[status];
                }
            });

            const lastCheckEl = document.querySelector('[data-dns-metric="last-check"]');
            if (lastCheckEl && dns.last_check) {
                const formatted = new Date(dns.last_check).toISOString().replace('T', ' ').split('.')[0];
                lastCheckEl.textContent = 'Last health check: ' + formatted;
            }
        }

        function renderHealthEvents(events) {
            const tbody = document.getElementById('healthEventsBody');
            if (!tbody) {
                return;
            }

            if (!events.length) {
                return;
            }

            tbody.innerHTML = '';

            events.forEach(event => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td><small class="text-muted">${new Date(event.created_at).toLocaleString()}</small></td>
                    <td><strong>${event.metric_name || 'Metric'}</strong></td>
                    <td>
                        <span class="status-indicator status-${event.status}"></span>
                        <span class="text-capitalize">${event.status || 'n/a'}</span>
                    </td>
                    <td>${event.metric_value !== undefined ? Number(event.metric_value).toFixed(2) : 'n/a'} ${event.metric_unit || ''}</td>
                    <td><small class="text-muted">${event.description || 'Health check event for ' + (event.metric_name || 'metric')}</small></td>
                `;
                tbody.appendChild(row);
            });
        }
    </script>
</body>
</html>
