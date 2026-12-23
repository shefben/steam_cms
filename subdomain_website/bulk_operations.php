<?php
/**
 * Bulk Operations - Subdomain Management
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

// Handle bulk operations
if ($_POST && isset($_POST['action'])) {
    $selected_subdomains = isset($_POST['selected_subdomains']) ? $_POST['selected_subdomains'] : [];
    $action = $_POST['action'];
    
    if (empty($selected_subdomains)) {
        showMessage('No subdomains selected', 'error');
    } else {
        $success_count = 0;
        $error_count = 0;
        
        switch ($action) {
            case 'bulk_delete':
                foreach ($selected_subdomains as $subdomain_id) {
                    if (deleteSubdomain($subdomain_id, $user['id'])) {
                        $success_count++;
                        logAuditEvent('bulk_subdomain_deleted', 'subdomains', $subdomain_id);
                    } else {
                        $error_count++;
                    }
                }
                showMessage("Deleted {$success_count} subdomains. {$error_count} errors.", 
                          $error_count > 0 ? 'warning' : 'success');
                break;
                
            case 'bulk_update_ttl':
                $new_ttl = (int)$_POST['bulk_ttl'];
                if (validateTTL($new_ttl)) {
                    foreach ($selected_subdomains as $subdomain_id) {
                        if (updateSubdomainTTL($subdomain_id, $user['id'], $new_ttl)) {
                            $success_count++;
                            logAuditEvent('bulk_ttl_updated', 'subdomains', $subdomain_id, null, ['ttl' => $new_ttl]);
                        } else {
                            $error_count++;
                        }
                    }
                    showMessage("Updated TTL for {$success_count} subdomains. {$error_count} errors.", 
                              $error_count > 0 ? 'warning' : 'success');
                } else {
                    showMessage('Invalid TTL value', 'error');
                }
                break;
                
            case 'bulk_export':
                $export_data = [];
                foreach ($selected_subdomains as $subdomain_id) {
                    $subdomain = getSubdomainById($subdomain_id, $user['id']);
                    if ($subdomain) {
                        $export_data[] = $subdomain;
                    }
                }
                
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="subdomains_export_' . date('Y-m-d_H-i-s') . '.json"');
                echo json_encode($export_data, JSON_PRETTY_PRINT);
                exit;
                break;
                
            case 'bulk_health_check':
                $health_monitor = new DNSHealthMonitor();
                foreach ($selected_subdomains as $subdomain_id) {
                    if ($health_monitor->checkSubdomainHealth($subdomain_id)) {
                        $success_count++;
                    } else {
                        $error_count++;
                    }
                }
                showMessage("Health check completed for {$success_count} subdomains. {$error_count} errors.", 
                          $error_count > 0 ? 'warning' : 'success');
                break;
        }
        
        // Refresh subdomain list
        $userSubdomains = getUserSubdomains($user['id']);
    }
}

// Handle CSV import
if ($_POST && isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
    $csv_content = file_get_contents($_FILES['csv_file']['tmp_name']);
    $lines = explode("\n", $csv_content);
    $imported = 0;
    $errors = [];
    
    foreach ($lines as $line_num => $line) {
        $line = trim($line);
        if (empty($line) || $line_num === 0) continue; // Skip header
        
        $data = str_getcsv($line);
        if (count($data) >= 3) {
            $subdomain = sanitizeInput($data[0]);
            $dns_type = $data[1];
            $dns_value = sanitizeInput($data[2]);
            $ttl = isset($data[3]) ? (int)$data[3] : 3600;
            
            if (validateSubdomain($subdomain) && validateDNSRecordType($dns_type) && validateTTL($ttl)) {
                if (createSubdomain($user['id'], $subdomain, $dns_type, $dns_value, $ttl)) {
                    $imported++;
                    logAuditEvent('csv_subdomain_imported', 'subdomains', null, null, [
                        'subdomain' => $subdomain,
                        'dns_type' => $dns_type
                    ]);
                }
            } else {
                $errors[] = "Line " . ($line_num + 1) . ": Invalid data";
            }
        }
    }
    
    $message = "Imported {$imported} subdomains.";
    if (!empty($errors)) {
        $message .= " Errors: " . implode(', ', array_slice($errors, 0, 5));
    }
    showMessage($message, empty($errors) ? 'success' : 'warning');
    
    $userSubdomains = getUserSubdomains($user['id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Operations - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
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
        }
        .bulk-actions {
            position: sticky;
            top: 20px;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .subdomain-row {
            transition: all 0.3s ease;
        }
        .subdomain-row:hover {
            background-color: #f8f9fa;
        }
        .subdomain-row.selected {
            background-color: #e3f2fd;
            border-left: 4px solid #2196f3;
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
                <a class="nav-link" href="backup_export.php">
                    <i class="fas fa-download"></i> Backup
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
            <h1><i class="fas fa-layer-group"></i> Bulk Operations</h1>
            <p class="mb-0">Manage multiple subdomains simultaneously</p>
        </div>
    </div>

    <div class="container mt-4">
        <?php displayMessage(); ?>
        
        <div class="row">
            <!-- Bulk Actions Panel -->
            <div class="col-lg-4">
                <div class="bulk-actions">
                    <h5><i class="fas fa-tools"></i> Bulk Actions</h5>
                    <p class="text-muted">Select subdomains and choose an action below</p>
                    
                    <form id="bulkForm" method="POST">
                        <div class="mb-3">
                            <label class="form-label">Action</label>
                            <select name="action" id="bulkAction" class="form-select" required>
                                <option value="">Select action...</option>
                                <option value="bulk_delete">Delete Selected</option>
                                <option value="bulk_update_ttl">Update TTL</option>
                                <option value="bulk_export">Export Selected</option>
                                <option value="bulk_health_check">Health Check</option>
                            </select>
                        </div>
                        
                        <div id="ttlField" class="mb-3" style="display: none;">
                            <label class="form-label">New TTL (seconds)</label>
                            <input type="number" name="bulk_ttl" class="form-control" min="60" max="86400" value="3600">
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="button" id="selectAll" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-check-square"></i> Select All
                            </button>
                            <button type="button" id="selectNone" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-square"></i> Select None
                            </button>
                            <button type="submit" class="btn btn-primary" disabled id="executeAction">
                                <i class="fas fa-play"></i> Execute Action
                            </button>
                        </div>
                    </form>
                    
                    <hr>
                    
                    <!-- CSV Import -->
                    <h6><i class="fas fa-file-csv"></i> CSV Import</h6>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                            <div class="form-text">
                                Format: subdomain,type,value,ttl<br>
                                Example: test,A,192.168.1.1,3600
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100">
                            <i class="fas fa-upload"></i> Import CSV
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Subdomain List -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-list"></i> Your Subdomains</h5>
                        <span class="badge bg-primary"><?= count($userSubdomains) ?> subdomains</span>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($userSubdomains)): ?>
                        <div class="text-center p-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5>No subdomains found</h5>
                            <p class="text-muted">Create your first subdomain to get started.</p>
                            <a href="dashboard.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Create Subdomain
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="40">
                                            <input type="checkbox" id="masterCheckbox" class="form-check-input">
                                        </th>
                                        <th>Subdomain</th>
                                        <th>Type</th>
                                        <th>Value</th>
                                        <th>TTL</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($userSubdomains as $subdomain): ?>
                                    <tr class="subdomain-row" data-id="<?= $subdomain['id'] ?>">
                                        <td>
                                            <input type="checkbox" name="selected_subdomains[]" 
                                                   value="<?= $subdomain['id'] ?>" 
                                                   class="form-check-input subdomain-checkbox">
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($subdomain['subdomain']) ?></strong>
                                            <?php if ($subdomain['is_wildcard']): ?>
                                                <span class="badge bg-info ms-1">*</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary"><?= $subdomain['dns_type'] ?></span>
                                        </td>
                                        <td>
                                            <code class="text-muted"><?= htmlspecialchars($subdomain['dns_value']) ?></code>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?= $subdomain['ttl'] ?>s</small>
                                        </td>
                                        <td>
                                            <?php
                                            $status_color = 'success';
                                            $status_icon = 'check-circle';
                                            $status_text = 'Active';
                                            
                                            if ($subdomain['health_status'] === 'warning') {
                                                $status_color = 'warning';
                                                $status_icon = 'exclamation-triangle';
                                                $status_text = 'Warning';
                                            } elseif ($subdomain['health_status'] === 'error') {
                                                $status_color = 'danger';
                                                $status_icon = 'times-circle';
                                                $status_text = 'Error';
                                            }
                                            ?>
                                            <span class="badge bg-<?= $status_color ?>">
                                                <i class="fas fa-<?= $status_icon ?>"></i> <?= $status_text ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?= date('M d, Y', strtotime($subdomain['created_at'])) ?>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const bulkForm = document.getElementById('bulkForm');
            const bulkAction = document.getElementById('bulkAction');
            const ttlField = document.getElementById('ttlField');
            const executeBtn = document.getElementById('executeAction');
            const masterCheckbox = document.getElementById('masterCheckbox');
            const subdomainCheckboxes = document.querySelectorAll('.subdomain-checkbox');
            const selectAllBtn = document.getElementById('selectAll');
            const selectNoneBtn = document.getElementById('selectNone');
            
            // Handle action change
            bulkAction.addEventListener('change', function() {
                ttlField.style.display = this.value === 'bulk_update_ttl' ? 'block' : 'none';
                updateExecuteButton();
            });
            
            // Handle master checkbox
            masterCheckbox.addEventListener('change', function() {
                subdomainCheckboxes.forEach(cb => {
                    cb.checked = this.checked;
                    updateRowSelection(cb);
                });
                updateExecuteButton();
            });
            
            // Handle individual checkboxes
            subdomainCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    updateRowSelection(this);
                    updateMasterCheckbox();
                    updateExecuteButton();
                });
            });
            
            // Select all/none buttons
            selectAllBtn.addEventListener('click', function() {
                subdomainCheckboxes.forEach(cb => {
                    cb.checked = true;
                    updateRowSelection(cb);
                });
                masterCheckbox.checked = true;
                updateExecuteButton();
            });
            
            selectNoneBtn.addEventListener('click', function() {
                subdomainCheckboxes.forEach(cb => {
                    cb.checked = false;
                    updateRowSelection(cb);
                });
                masterCheckbox.checked = false;
                updateExecuteButton();
            });
            
            // Form submission with confirmation
            bulkForm.addEventListener('submit', function(e) {
                const action = bulkAction.value;
                const selectedCount = document.querySelectorAll('.subdomain-checkbox:checked').length;
                
                if (selectedCount === 0) {
                    e.preventDefault();
                    alert('Please select at least one subdomain.');
                    return;
                }
                
                let confirmMessage = `Are you sure you want to ${action.replace('bulk_', '').replace('_', ' ')} ${selectedCount} subdomain(s)?`;
                
                if (action === 'bulk_delete') {
                    confirmMessage = `WARNING: This will permanently delete ${selectedCount} subdomain(s). This action cannot be undone. Continue?`;
                }
                
                if (!confirm(confirmMessage)) {
                    e.preventDefault();
                }
            });
            
            function updateRowSelection(checkbox) {
                const row = checkbox.closest('.subdomain-row');
                if (checkbox.checked) {
                    row.classList.add('selected');
                } else {
                    row.classList.remove('selected');
                }
            }
            
            function updateMasterCheckbox() {
                const checkedCount = document.querySelectorAll('.subdomain-checkbox:checked').length;
                const totalCount = subdomainCheckboxes.length;
                
                masterCheckbox.checked = checkedCount === totalCount && totalCount > 0;
                masterCheckbox.indeterminate = checkedCount > 0 && checkedCount < totalCount;
            }
            
            function updateExecuteButton() {
                const hasAction = bulkAction.value !== '';
                const hasSelection = document.querySelectorAll('.subdomain-checkbox:checked').length > 0;
                
                executeBtn.disabled = !(hasAction && hasSelection);
            }
        });
    </script>
</body>
</html>
