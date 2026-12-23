<?php
/**
 * Admin Dashboard
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once '../config.php';
}

require_once '../includes/functions.php';
require_once __DIR__ . '/includes/admin_nav.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$pdo = getDB();

// Get statistics
$stats = [];
$stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['total_subdomains'] = $pdo->query("SELECT COUNT(*) FROM subdomains")->fetchColumn();
$stats['admin_users'] = $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 1")->fetchColumn();
$stats['recent_registrations'] = $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();

// Get recent activity
$recent_users = $pdo->query("
    SELECT username, email, created_at 
    FROM users 
    ORDER BY created_at DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$recent_subdomains = $pdo->query("
    SELECT s.subdomain, u.username, s.created_at, s.dns_type, s.dns_value
    FROM subdomains s 
    JOIN users u ON s.user_id = u.id 
    ORDER BY s.created_at DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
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
        .stat-card {
            transition: transform 0.3s ease;
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('dashboard'); ?>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
                        <div class="text-muted">
                            <i class="fas fa-clock"></i> Last updated: <?= date('Y-m-d H:i:s') ?>
                        </div>
                    </div>

                    <?php displayMessage(); ?>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card stat-card text-center">
                                <div class="card-body">
                                    <i class="fas fa-users fa-2x text-primary mb-2"></i>
                                    <h4><?= $stats['total_users'] ?></h4>
                                    <p class="text-muted mb-0">Total Users</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card text-center">
                                <div class="card-body">
                                    <i class="fas fa-sitemap fa-2x text-success mb-2"></i>
                                    <h4><?= $stats['total_subdomains'] ?></h4>
                                    <p class="text-muted mb-0">Total Subdomains</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card text-center">
                                <div class="card-body">
                                    <i class="fas fa-shield-alt fa-2x text-warning mb-2"></i>
                                    <h4><?= $stats['admin_users'] ?></h4>
                                    <p class="text-muted mb-0">Admin Users</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card stat-card text-center">
                                <div class="card-body">
                                    <i class="fas fa-user-plus fa-2x text-info mb-2"></i>
                                    <h4><?= $stats['recent_registrations'] ?></h4>
                                    <p class="text-muted mb-0">This Week</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Recent Users -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h5><i class="fas fa-users"></i> Recent Users</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_users)): ?>
                                        <p class="text-muted text-center py-3">No users yet</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Username</th>
                                                        <th>Email</th>
                                                        <th>Registered</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($recent_users as $user): ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars($user['username']) ?></td>
                                                            <td><?= htmlspecialchars($user['email']) ?></td>
                                                            <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="text-center">
                                            <a href="users.php" class="btn btn-primary btn-sm">
                                                <i class="fas fa-eye"></i> View All Users
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Subdomains -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header bg-success text-white">
                                    <h5><i class="fas fa-sitemap"></i> Recent Subdomains</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_subdomains)): ?>
                                        <p class="text-muted text-center py-3">No subdomains yet</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Subdomain</th>
                                                        <th>User</th>
                                                        <th>Type</th>
                                                        <th>Created</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($recent_subdomains as $subdomain): ?>
                                                        <tr>
                                                            <td>
                                                                <small><?= htmlspecialchars($subdomain['subdomain']) ?>.<?= DOMAIN ?></small>
                                                            </td>
                                                            <td><?= htmlspecialchars($subdomain['username']) ?></td>
                                                            <td>
                                                                <span class="badge bg-secondary"><?= $subdomain['dns_type'] ?></span>
                                                            </td>
                                                            <td><?= date('M d', strtotime($subdomain['created_at'])) ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="text-center">
                                            <a href="subdomains.php" class="btn btn-success btn-sm">
                                                <i class="fas fa-eye"></i> View All Subdomains
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header bg-info text-white">
                                    <h5><i class="fas fa-bolt"></i> Quick Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-md-3">
                                            <a href="users.php?action=create" class="btn btn-outline-primary btn-lg w-100 mb-2">
                                                <i class="fas fa-user-plus fa-2x d-block mb-2"></i>
                                                Create User
                                            </a>
                                        </div>
                                        <div class="col-md-3">
                                            <a href="subdomains.php?action=create" class="btn btn-outline-success btn-lg w-100 mb-2">
                                                <i class="fas fa-plus fa-2x d-block mb-2"></i>
                                                Create Subdomain
                                            </a>
                                        </div>
                                        <div class="col-md-3">
                                            <a href="users.php" class="btn btn-outline-warning btn-lg w-100 mb-2">
                                                <i class="fas fa-search fa-2x d-block mb-2"></i>
                                                Search Users
                                            </a>
                                        </div>
                                        <div class="col-md-3">
                                            <a href="subdomains.php" class="btn btn-outline-info btn-lg w-100 mb-2">
                                                <i class="fas fa-list fa-2x d-block mb-2"></i>
                                                View All Subdomains
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>