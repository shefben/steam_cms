<?php
/**
 * Backup & Export - Subdomain Management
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
$userSubdomains = getUserSubdomains($user['id']);

// Handle export requests
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $format = isset($_GET['format']) ? $_GET['format'] : 'json';
    
    switch ($action) {
        case 'export_all':
            exportSubdomains($userSubdomains, $format, 'all_subdomains');
            break;
            
        case 'export_history':
            $history_data = getDNSHistory($user['id']);
            exportData($history_data, $format, 'dns_history');
            break;
            
        case 'export_analytics':
            if (class_exists('UserAnalytics')) {
                $analytics = new UserAnalytics();
                $analytics_data = $analytics->getUserAnalytics($user['id']);
                exportData($analytics_data, $format, 'user_analytics');
            }
            break;
    }
}

function exportSubdomains($subdomains, $format, $filename) {
    $timestamp = date('Y-m-d_H-i-s');
    $full_filename = "{$filename}_{$timestamp}";
    
    if ($format === 'csv') {
        header('Content-Type: text/csv');
        header("Content-Disposition: attachment; filename=\"{$full_filename}.csv\"");
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Subdomain', 'DNS Type', 'DNS Value', 'TTL', 'Is Wildcard', 'Status', 'Health Status', 'Created At', 'Updated At']);
        
        foreach ($subdomains as $subdomain) {
            fputcsv($output, [
                $subdomain['subdomain'],
                $subdomain['dns_type'],
                $subdomain['dns_value'],
                $subdomain['ttl'],
                $subdomain['is_wildcard'] ? 'Yes' : 'No',
                $subdomain['status'],
                $subdomain['health_status'],
                $subdomain['created_at'],
                $subdomain['updated_at']
            ]);
        }
        
        fclose($output);
    } else {
        // JSON format
        header('Content-Type: application/json');
        header("Content-Disposition: attachment; filename=\"{$full_filename}.json\"");
        
        $export_data = [
            'export_info' => [
                'exported_at' => date('c'),
                'total_records' => count($subdomains),
                'user_id' => $_SESSION['user_id'],
                'format_version' => '1.0'
            ],
            'subdomains' => $subdomains
        ];
        
        echo json_encode($export_data, JSON_PRETTY_PRINT);
    }
    exit;
}

function exportData($data, $format, $filename) {
    $timestamp = date('Y-m-d_H-i-s');
    $full_filename = "{$filename}_{$timestamp}";
    
    if ($format === 'csv' && is_array($data) && !empty($data)) {
        header('Content-Type: text/csv');
        header("Content-Disposition: attachment; filename=\"{$full_filename}.csv\"");
        
        $output = fopen('php://output', 'w');
        
        // Use first row keys as headers
        fputcsv($output, array_keys($data[0]));
        
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        fclose($output);
    } else {
        // JSON format
        header('Content-Type: application/json');
        header("Content-Disposition: attachment; filename=\"{$full_filename}.json\"");
        
        $export_data = [
            'export_info' => [
                'exported_at' => date('c'),
                'total_records' => count($data),
                'user_id' => $_SESSION['user_id'],
                'format_version' => '1.0'
            ],
            'data' => $data
        ];
        
        echo json_encode($export_data, JSON_PRETTY_PRINT);
    }
    exit;
}

function getDNSHistory($user_id) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT dh.*, s.subdomain 
        FROM dns_history dh 
        LEFT JOIN subdomains s ON dh.subdomain_id = s.id 
        WHERE dh.user_id = ? 
        ORDER BY dh.created_at DESC
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get backup statistics
$backup_stats = [
    'total_subdomains' => count($userSubdomains),
    'active_subdomains' => count(array_filter($userSubdomains, function($s) { return $s['status'] === 'active'; })),
    'last_backup' => null // Could be tracked in database
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup & Export - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
        }
        .card {
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .card:hover {
            transform: translateY(-2px);
        }
        .export-option {
            padding: 20px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .export-option:hover {
            border-color: #007bff;
            background-color: #f8f9fa;
        }
        .format-selector {
            margin-top: 15px;
        }
        .backup-stats {
            background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard.php">
                <i class="fas fa-globe"></i> <?= htmlspecialchars(getSiteDisplayName()) ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a class="nav-link" href="bulk_operations.php">
                    <i class="fas fa-layer-group"></i> Bulk Operations
                </a>
                <?php if (isAdmin()): ?>
                <a class="nav-link" href="admin/dashboard.php">
                    <i class="fas fa-shield-alt"></i> Admin Panel
                </a>
                <?php endif; ?>
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?= htmlspecialchars($user['username']) ?>
                </span>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="dashboard-header">
        <div class="container">
            <h1><i class="fas fa-download"></i> Backup & Export</h1>
            <p class="mb-0">Export your subdomain configurations and data</p>
        </div>
    </div>

    <div class="container mt-4">
        <?php displayMessage(); ?>
        
        <div class="row">
            <!-- Backup Statistics -->
            <div class="col-lg-4 mb-4">
                <div class="backup-stats">
                    <h5><i class="fas fa-chart-bar"></i> Backup Statistics</h5>
                    <div class="row text-center mt-3">
                        <div class="col-6">
                            <h3><?= $backup_stats['total_subdomains'] ?></h3>
                            <small>Total Subdomains</small>
                        </div>
                        <div class="col-6">
                            <h3><?= $backup_stats['active_subdomains'] ?></h3>
                            <small>Active Subdomains</small>
                        </div>
                    </div>
                    <hr class="my-3" style="border-color: rgba(255,255,255,0.3);">
                    <div class="text-center">
                        <small>
                            <i class="fas fa-info-circle"></i> 
                            Regular backups help protect your DNS configurations
                        </small>
                    </div>
                </div>
            </div>
            
            <!-- Export Options -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-file-export"></i> Export Options</h5>
                    </div>
                    <div class="card-body">
                        <!-- Subdomain Configuration Export -->
                        <div class="export-option">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6><i class="fas fa-sitemap text-primary"></i> Subdomain Configurations</h6>
                                    <p class="text-muted mb-0">
                                        Export all your subdomain settings including DNS records, TTL values, and status
                                    </p>
                                </div>
                                <div class="format-selector">
                                    <div class="btn-group" role="group">
                                        <a href="?action=export_all&format=json" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-code"></i> JSON
                                        </a>
                                        <a href="?action=export_all&format=csv" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-file-csv"></i> CSV
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- DNS History Export -->
                        <div class="export-option">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6><i class="fas fa-history text-warning"></i> DNS Change History</h6>
                                    <p class="text-muted mb-0">
                                        Export complete history of DNS changes including old and new values
                                    </p>
                                </div>
                                <div class="format-selector">
                                    <div class="btn-group" role="group">
                                        <a href="?action=export_history&format=json" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-code"></i> JSON
                                        </a>
                                        <a href="?action=export_history&format=csv" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-file-csv"></i> CSV
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Analytics Export -->
                        <div class="export-option">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6><i class="fas fa-chart-line text-info"></i> Usage Analytics</h6>
                                    <p class="text-muted mb-0">
                                        Export your usage patterns and activity analytics
                                    </p>
                                </div>
                                <div class="format-selector">
                                    <div class="btn-group" role="group">
                                        <a href="?action=export_analytics&format=json" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-code"></i> JSON
                                        </a>
                                        <a href="?action=export_analytics&format=csv" class="btn btn-outline-success btn-sm">
                                            <i class="fas fa-file-csv"></i> CSV
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Import/Restore Section -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5><i class="fas fa-upload"></i> Import & Restore</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Import from Backup:</strong> 
                            You can import subdomain configurations from CSV files using the 
                            <a href="bulk_operations.php" class="alert-link">Bulk Operations</a> page.
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Supported Import Formats:</h6>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-check text-success"></i> CSV files</li>
                                    <li><i class="fas fa-check text-success"></i> JSON backup files</li>
                                    <li><i class="fas fa-times text-muted"></i> XML files (planned)</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>CSV Format:</h6>
                                <code class="small">
                                    subdomain,type,value,ttl<br>
                                    test,A,192.168.1.1,3600<br>
                                    www,CNAME,example.com,7200
                                </code>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Current Subdomains Preview -->
        <?php if (!empty($userSubdomains)): ?>
        <div class="card mt-4">
            <div class="card-header">
                <h5><i class="fas fa-eye"></i> Current Subdomains Preview</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Subdomain</th>
                                <th>Type</th>
                                <th>Value</th>
                                <th>TTL</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($userSubdomains, 0, 5) as $subdomain): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($subdomain['subdomain']) ?></strong>
                                    <?php if ($subdomain['is_wildcard']): ?>
                                        <span class="badge bg-info ms-1">*</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-secondary"><?= $subdomain['dns_type'] ?></span></td>
                                <td><code><?= htmlspecialchars($subdomain['dns_value']) ?></code></td>
                                <td><?= $subdomain['ttl'] ?>s</td>
                                <td>
                                    <span class="badge bg-<?= $subdomain['status'] === 'active' ? 'success' : 'secondary' ?>">
                                        <?= ucfirst($subdomain['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y', strtotime($subdomain['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (count($userSubdomains) > 5): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    ... and <?= count($userSubdomains) - 5 ?> more subdomains
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add click handlers for export options
        document.querySelectorAll('.export-option').forEach(option => {
            option.addEventListener('click', function(e) {
                if (!e.target.closest('.btn-group')) {
                    // If not clicking on buttons, highlight the option
                    this.style.borderColor = '#007bff';
                    this.style.backgroundColor = '#f8f9fa';
                    
                    setTimeout(() => {
                        this.style.borderColor = '#e9ecef';
                        this.style.backgroundColor = '';
                    }, 1000);
                }
            });
        });
        
        // Track download events (for analytics)
        document.querySelectorAll('a[href*="action=export"]').forEach(link => {
            link.addEventListener('click', function() {
                // Could send analytics event here
                console.log('Export initiated:', this.href);
            });
        });
    </script>
</body>
</html>
