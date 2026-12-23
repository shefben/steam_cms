<?php
/**
 * Audit Logs - Admin Panel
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

// Handle search and filtering
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$action_filter = isset($_GET['action']) ? sanitizeInput($_GET['action']) : '';
$user_filter = isset($_GET['user']) ? sanitizeInput($_GET['user']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(action LIKE ? OR ip_address LIKE ? OR user_agent LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($action_filter)) {
    $where_conditions[] = "action = ?";
    $params[] = $action_filter;
}

if (!empty($user_filter)) {
    $where_conditions[] = "(u.username LIKE ? OR u.email LIKE ?)";
    $params[] = "%$user_filter%";
    $params[] = "%$user_filter%";
}

if (!empty($date_from)) {
    $where_conditions[] = "al.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
}

if (!empty($date_to)) {
    $where_conditions[] = "al.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_query = "
    SELECT COUNT(*)
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.id
    LEFT JOIN users au ON al.admin_user_id = au.id
    $where_clause
";

$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_logs = $count_stmt->fetchColumn();
$total_pages = ceil($total_logs / $per_page);

// Get audit logs
$query = "
    SELECT 
        al.*,
        u.username as user_username,
        u.email as user_email,
        au.username as admin_username
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.id
    LEFT JOIN users au ON al.admin_user_id = au.id
    $where_clause
    ORDER BY al.created_at DESC
    LIMIT $per_page OFFSET $offset
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$audit_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique actions for filter
$actions_query = "SELECT DISTINCT action FROM audit_logs ORDER BY action";
$actions = $pdo->query($actions_query)->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Logs - Admin Panel</title>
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
        .log-entry {
            transition: all 0.3s ease;
        }
        .log-entry:hover {
            background-color: #f8f9fa;
        }
        .action-badge {
            font-size: 0.8em;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('audit_logs'); ?>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1><i class="fas fa-history"></i> Audit Logs</h1>
                        <div class="text-muted">
                            Total: <?= number_format($total_logs) ?> entries
                        </div>
                    </div>

                    <?php displayMessage(); ?>

                    <!-- Search and Filter Form -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-search"></i> Search & Filter</h5>
                        </div>
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Search</label>
                                    <input type="text" class="form-control" name="search" 
                                           value="<?= htmlspecialchars($search) ?>" 
                                           placeholder="Search action, IP, user agent...">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Action</label>
                                    <select class="form-select" name="action">
                                        <option value="">All Actions</option>
                                        <?php foreach ($actions as $action): ?>
                                        <option value="<?= htmlspecialchars($action) ?>" 
                                                <?= $action_filter === $action ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($action) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">User</label>
                                    <input type="text" class="form-control" name="user" 
                                           value="<?= htmlspecialchars($user_filter) ?>" 
                                           placeholder="Username or email">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Date From</label>
                                    <input type="date" class="form-control" name="date_from" 
                                           value="<?= htmlspecialchars($date_from) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Date To</label>
                                    <input type="date" class="form-control" name="date_to" 
                                           value="<?= htmlspecialchars($date_to) ?>">
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label">&nbsp;</label>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Audit Logs Table -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5><i class="fas fa-list"></i> Audit Log Entries</h5>
                            <div>
                                <button class="btn btn-sm btn-outline-primary" onclick="exportLogs()">
                                    <i class="fas fa-download"></i> Export
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($audit_logs)): ?>
                            <div class="text-center p-4">
                                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                <h5>No audit logs found</h5>
                                <p class="text-muted">Try adjusting your search criteria.</p>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Timestamp</th>
                                            <th>User</th>
                                            <th>Action</th>
                                            <th>Table</th>
                                            <th>Record ID</th>
                                            <th>IP Address</th>
                                            <th>Details</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($audit_logs as $log): ?>
                                        <tr class="log-entry">
                                            <td>
                                                <small class="text-muted">
                                                    <?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if ($log['user_username']): ?>
                                                    <span class="badge bg-primary">
                                                        <?= htmlspecialchars($log['user_username']) ?>
                                                    </span>
                                                <?php elseif ($log['admin_username']): ?>
                                                    <span class="badge bg-danger">
                                                        <?= htmlspecialchars($log['admin_username']) ?> (Admin)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">System</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $action_color = 'secondary';
                                                if (strpos($log['action'], 'create') !== false) $action_color = 'success';
                                                elseif (strpos($log['action'], 'update') !== false) $action_color = 'warning';
                                                elseif (strpos($log['action'], 'delete') !== false) $action_color = 'danger';
                                                elseif (strpos($log['action'], 'login') !== false) $action_color = 'info';
                                                ?>
                                                <span class="badge bg-<?= $action_color ?> action-badge">
                                                    <?= htmlspecialchars($log['action']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($log['table_name'] ?: '-') ?>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($log['record_id'] ?: '-') ?>
                                            </td>
                                            <td>
                                                <small class="text-muted font-monospace">
                                                    <?= htmlspecialchars($log['ip_address']) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if ($log['old_values'] || $log['new_values']): ?>
                                                <button class="btn btn-sm btn-outline-secondary" 
                                                        onclick="showLogDetails(<?= $log['id'] ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php else: ?>
                                                <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                        <div class="card-footer">
                            <nav aria-label="Audit logs pagination">
                                <ul class="pagination pagination-sm mb-0 justify-content-center">
                                    <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                            <i class="fas fa-chevron-left"></i> Previous
                                        </a>
                                    </li>
                                    <?php endif; ?>

                                    <?php
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);
                                    
                                    for ($i = $start_page; $i <= $end_page; $i++):
                                    ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                    <?php endfor; ?>

                                    <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                            Next <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Log Details Modal -->
    <div class="modal fade" id="logDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Audit Log Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="logDetailsBody">
                    <!-- Content loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showLogDetails(logId) {
            fetch(`../ajax/get_audit_log_details.php?id=${logId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('logDetailsBody').innerHTML = data.html;
                        new bootstrap.Modal(document.getElementById('logDetailsModal')).show();
                    } else {
                        alert('Error loading log details: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading log details');
                });
        }

        function exportLogs() {
            const params = new URLSearchParams(window.location.search);
            params.set('export', '1');
            window.location.href = '../ajax/export_audit_logs.php?' + params.toString();
        }
    </script>
</body>
</html>
