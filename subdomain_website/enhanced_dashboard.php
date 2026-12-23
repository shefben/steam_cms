<?php
/**
 * Enhanced User Dashboard - Subdomain Management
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

// Check maintenance mode
if (isUserPanelLockedByInstaller()) {
    include 'maintenance.php';
    exit;
}

if (isMaintenanceMode() && !isAdmin()) {
    include 'maintenance.php';
    exit;
}

$user = getCurrentUser();
$availableDomains = getActiveRootDomains();
$userSubdomains = getUserSubdomains($user['id']);
$subdomainCount = getUserSubdomainCount($user['id']);
$subdomainLimit = getUserSubdomainLimit($user['id']);
$dnsRecordLimit = getUserDNSRecordLimit($user['id']);
$activeAnnouncement = getActiveAnnouncement();

// Initialize classes
$analytics = new UserAnalytics();
$healthMonitor = new DNSHealthMonitor();
$bulkOps = new BulkOperations();
$backupExport = new BackupExport();
$dnsHistory = new DNSHistory();
$rateLimiter = new RateLimiter();
$notifications = new NotificationSystem();

// Track page visit
$analytics->trackUserAction($user['id'], 'dashboard_view');

// Handle actions
$message = '';
$messageType = '';

if ($_POST) {
    // Rate limiting check
    $limitCheck = $rateLimiter->checkLimit('api_request', $user['id'], null, 20, 10);
    if (!$limitCheck['allowed']) {
        $message = 'Rate limit exceeded. Please try again later.';
        $messageType = 'error';
    } else {
        $rateLimiter->recordAttempt('api_request', $user['id']);
        
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'create_subdomain':
                $result = handleCreateSubdomain();
                break;
            case 'update_subdomain':
                $result = handleUpdateSubdomain();
                break;
            case 'delete_subdomain':
                $result = handleDeleteSubdomain();
                break;
            case 'bulk_update_ttl':
                $result = handleBulkUpdateTTL();
                break;
            case 'bulk_delete':
                $result = handleBulkDelete();
                break;
            case 'export_subdomains':
                $result = handleExportSubdomains();
                break;
            case 'rollback_subdomain':
                $result = handleRollbackSubdomain();
                break;
            case 'health_check':
                $result = handleHealthCheck();
                break;
        }
        
        if (isset($result)) {
            $message = $result['message'];
            $messageType = $result['type'];
            
            if ($result['type'] === 'success') {
                // Refresh subdomain data
                $userSubdomains = getUserSubdomains($user['id']);
                $subdomainCount = getUserSubdomainCount($user['id']);
            }
        }
    }
}

function handleCreateSubdomain() {
    global $user, $subdomainCount, $subdomainLimit, $dnsRecordLimit, $analytics;

    $subdomain = strtolower(sanitizeInput($_POST['subdomain']));
    $dns_type = $_POST['dns_type'];
    $dns_value = sanitizeInput($_POST['dns_value']);
    $ttl = intval($_POST['ttl'] ?? 3600);
    $is_wildcard = isset($_POST['is_wildcard']) ? 1 : 0;
    $domainId = isset($_POST['domain_id']) && $_POST['domain_id'] !== '' ? intval($_POST['domain_id']) : null;

    $errors = [];

    if (isUserBanned((int) $user['id'])) {
        $errors[] = 'Your account is banned from managing DNS records.';
    }

    if (!validateSubdomain($subdomain)) {
        $errors[] = 'Invalid subdomain format';
    }

    if ($subdomainCount >= $subdomainLimit) {
        $errors[] = "Maximum $subdomainLimit subdomains allowed per account";
    }

    if (!validateDNSRecordType($dns_type)) {
        $errors[] = 'Invalid DNS record type';
    }

    if (empty($errors) && !isRecordTypeAllowedForUser((int) $user['id'], $dns_type)) {
        $errors[] = 'Your group restrictions prevent updating to this DNS record type.';
    }

    if (!validateTTL($ttl)) {
        $errors[] = 'TTL must be between 60 and 86400 seconds';
    }

    try {
        $domainConfig = resolveDomainConfig($domainId);
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
    }

    if (empty($errors) && !isDomainAllowedForUser((int) $user['id'], $domainConfig['id'] ?? null)) {
        $errors[] = 'You are not allowed to use the selected root domain.';
    }

    if (empty($errors) && !isRecordTypeAllowedForUser((int) $user['id'], $dns_type)) {
        $errors[] = 'Your group restrictions prevent creating this DNS record type.';
    }

    if (empty($errors) && isSubdomainBlocked($subdomain, $domainConfig['id'] ?? null)) {
        $errors[] = 'This subdomain name is blocked by the administrator.';
    }

    switch ($dns_type) {
        case 'A':
            if (!validateIP($dns_value)) {
                $errors[] = 'Invalid IPv4 address';
            }
            break;
        case 'AAAA':
            if (!filter_var($dns_value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                $errors[] = 'Invalid IPv6 address';
            }
            break;
        case 'CNAME':
            if (!validateDomain($dns_value)) {
                $errors[] = 'Invalid domain for CNAME';
            }
            break;
        case 'REDIRECT':
            if (!filter_var($dns_value, FILTER_VALIDATE_URL)) {
                $errors[] = 'Invalid URL for redirect';
            }
            break;
    }

    if (!empty($errors)) {
        return ['message' => implode('. ', $errors), 'type' => 'error'];
    }

    $pdo = getDB();
    if (!empty($domainConfig['id'])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE subdomain = ? AND domain_id = ?");
        $stmt->execute([$subdomain, $domainConfig['id']]);
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE subdomain = ? AND domain_id IS NULL");
        $stmt->execute([$subdomain]);
    }

    if ($stmt->fetchColumn() > 0) {
        return ['message' => 'Subdomain already exists for the selected domain', 'type' => 'error'];
    }

    try {
        $pdo->beginTransaction();

        $adapter = createDnsProviderAdapter($domainConfig);

        if (!$adapter->isHostnameAvailable($subdomain, (bool) $is_wildcard)) {
            throw new Exception('Subdomain not available');
        }

        $result = $adapter->createRecord($subdomain, $dns_type, $dns_value, $ttl, (bool) $is_wildcard);
        if (!$result['success']) {
            $message = $result['error'] ?? 'DNS provider rejected the request';
            throw new Exception($message);
        }

        $providerRecordId = $result['record_id'] ?? null;
        $heRecordId = ($domainConfig['dns_provider'] ?? '') === 'hurricane_electric'
            ? $providerRecordId
            : null;

        $stmt = $pdo->prepare("
            INSERT INTO subdomains (user_id, domain_id, subdomain, dns_type, dns_value, ttl, is_wildcard, provider_record_id, he_record_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $user['id'],
            $domainConfig['id'] ?? null,
            $subdomain,
            $dns_type,
            $dns_value,
            $ttl,
            $is_wildcard,
            $providerRecordId,
            $heRecordId
        ]);

        $subdomain_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("
            INSERT INTO dns_history (subdomain_id, user_id, action, new_dns_type, new_dns_value, new_ttl)
            VALUES (?, ?, 'create', ?, ?, ?)
        ");
        $stmt->execute([$subdomain_id, $user['id'], $dns_type, $dns_value, $ttl]);

        $analytics->trackUserAction($user['id'], 'subdomain_create', 'subdomain', $subdomain_id);

        $pdo->commit();
        return ['message' => 'Subdomain created successfully!', 'type' => 'success'];

    } catch (Exception $e) {
        $pdo->rollback();
        return ['message' => $e->getMessage(), 'type' => 'error'];
    }
}

function handleUpdateSubdomain() {
    global $user, $analytics;

    $subdomain_id = intval($_POST['subdomain_id']);
    $dns_type = $_POST['dns_type'];
    $dns_value = sanitizeInput($_POST['dns_value']);
    $ttl = intval($_POST['ttl'] ?? 3600);

    $errors = [];

    if (isUserBanned((int) $user['id'])) {
        return ['message' => 'Your account is banned from managing DNS records.', 'type' => 'error'];
    }

    if (!validateDNSRecordType($dns_type)) {
        $errors[] = 'Invalid DNS record type';
    }
    
    if (!validateTTL($ttl)) {
        $errors[] = 'TTL must be between 60 and 86400 seconds';
    }
    
    // Type-specific validation
    switch ($dns_type) {
        case 'A':
            if (!validateIP($dns_value)) $errors[] = 'Invalid IPv4 address';
            break;
        case 'AAAA':
            if (!filter_var($dns_value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) $errors[] = 'Invalid IPv6 address';
            break;
        case 'CNAME':
            if (!validateDomain($dns_value)) $errors[] = 'Invalid domain for CNAME';
            break;
        case 'REDIRECT':
            if (!filter_var($dns_value, FILTER_VALIDATE_URL)) $errors[] = 'Invalid URL for redirect';
            break;
    }
    
    if (!empty($errors)) {
        return ['message' => implode('. ', $errors), 'type' => 'error'];
    }
    
    try {
        $pdo = getDB();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT s.*, ad.domain_name AS root_domain, ad.dns_provider AS root_dns_provider
            FROM subdomains s
            LEFT JOIN available_domains ad ON s.domain_id = ad.id
            WHERE s.id = ? AND s.user_id = ?
        ");
        $stmt->execute([$subdomain_id, $user['id']]);
        $subdomain_record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$subdomain_record) {
            throw new Exception('Subdomain not found or access denied');
        }

        $domainName = rtrim((string) ($subdomain_record['root_domain'] ?? (defined('DOMAIN') ? DOMAIN : '')), '.');
        if ($domainName === '') {
            throw new Exception('Domain configuration missing for this subdomain');
        }

        $subdomain_record['domain_name'] = $domainName;
        $subdomain_record['dns_provider'] = strtolower($subdomain_record['root_dns_provider'] ?? 'hurricane_electric');
        $subdomain_record['provider_record_id'] = $subdomain_record['provider_record_id'] ?? ($subdomain_record['he_record_id'] ?? null);

        $adapter = getDnsAdapterForSubdomain($subdomain_record);
        $result = $adapter->updateRecord(
            $subdomain_record['provider_record_id'],
            $subdomain_record['subdomain'],
            $dns_type,
            $dns_value,
            $ttl,
            !empty($subdomain_record['is_wildcard'])
        );

        if (!$result['success']) {
            $message = $result['error'] ?? 'DNS provider rejected the update';
            throw new Exception($message);
        }

        if (!empty($result['record_id'])) {
            $subdomain_record['provider_record_id'] = $result['record_id'];
        }

        $stmt = $pdo->prepare("
            INSERT INTO dns_history (subdomain_id, user_id, action, old_dns_type, old_dns_value, old_ttl, new_dns_type, new_dns_value, new_ttl)
            VALUES (?, ?, 'update', ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $subdomain_id, $user['id'],
            $subdomain_record['dns_type'], $subdomain_record['dns_value'], $subdomain_record['ttl'],
            $dns_type, $dns_value, $ttl
        ]);

        $updateStmt = $pdo->prepare("
            UPDATE subdomains
            SET dns_type = ?, dns_value = ?, ttl = ?, provider_record_id = ?, he_record_id = ?, updated_at = NOW()
            WHERE id = ? AND user_id = ?
        ");

        $heRecordId = $subdomain_record['dns_provider'] === 'hurricane_electric'
            ? $subdomain_record['provider_record_id']
            : ($subdomain_record['he_record_id'] ?? null);

        if (!$updateStmt->execute([
            $dns_type,
            $dns_value,
            $ttl,
            $subdomain_record['provider_record_id'],
            $heRecordId,
            $subdomain_id,
            $user['id']
        ])) {
            throw new Exception('Failed to update subdomain');
        }

        $analytics->trackUserAction($user['id'], 'subdomain_update', 'subdomain', $subdomain_id);

        $pdo->commit();
        return ['message' => 'Subdomain updated successfully!', 'type' => 'success'];

    } catch (Exception $e) {
        $pdo->rollback();
        return ['message' => $e->getMessage(), 'type' => 'error'];
    }
}

function handleDeleteSubdomain() {
    global $user, $analytics;

    $subdomain_id = intval($_POST['subdomain_id']);

    if (isUserBanned((int) $user['id'])) {
        return ['message' => 'Your account is banned from managing DNS records.', 'type' => 'error'];
    }

    try {
        $pdo = getDB();
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT s.*, ad.domain_name AS root_domain, ad.dns_provider AS root_dns_provider
            FROM subdomains s
            LEFT JOIN available_domains ad ON s.domain_id = ad.id
            WHERE s.id = ? AND s.user_id = ?
        ");
        $stmt->execute([$subdomain_id, $user['id']]);
        $subdomain_record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$subdomain_record) {
            throw new Exception('Subdomain not found or access denied');
        }

        $domainName = rtrim((string) ($subdomain_record['root_domain'] ?? (defined('DOMAIN') ? DOMAIN : '')), '.');
        if ($domainName === '') {
            throw new Exception('Domain configuration missing for this subdomain');
        }

        $subdomain_record['domain_name'] = $domainName;
        $subdomain_record['dns_provider'] = strtolower($subdomain_record['root_dns_provider'] ?? 'hurricane_electric');
        $subdomain_record['provider_record_id'] = $subdomain_record['provider_record_id'] ?? ($subdomain_record['he_record_id'] ?? null);

        $adapter = getDnsAdapterForSubdomain($subdomain_record);
        $fullDomain = buildFullDomainName(
            $subdomain_record['subdomain'],
            $domainName,
            !empty($subdomain_record['is_wildcard'])
        );

        $result = $adapter->deleteRecord(
            $subdomain_record['provider_record_id'],
            $fullDomain,
            $subdomain_record['dns_type']
        );

        if (!$result['success']) {
            $message = $result['error'] ?? 'DNS provider rejected the deletion';
            throw new Exception($message);
        }

        // Log history
        $stmt = $pdo->prepare("
            INSERT INTO dns_history (subdomain_id, user_id, action, old_dns_type, old_dns_value, old_ttl)
            VALUES (?, ?, 'delete', ?, ?, ?)
        ");
        $stmt->execute([
            $subdomain_id, $user['id'], 
            $subdomain_record['dns_type'], $subdomain_record['dns_value'], $subdomain_record['ttl']
        ]);
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM subdomains WHERE id = ? AND user_id = ?");
        if (!$stmt->execute([$subdomain_id, $user['id']])) {
            throw new Exception('Failed to delete subdomain');
        }
        
        // Track analytics
        $analytics->trackUserAction($user['id'], 'subdomain_delete', 'subdomain', $subdomain_id);
        
        $pdo->commit();
        return ['message' => 'Subdomain deleted successfully!', 'type' => 'success'];
        
    } catch (Exception $e) {
        $pdo->rollback();
        return ['message' => $e->getMessage(), 'type' => 'error'];
    }
}

function handleBulkUpdateTTL() {
    global $user, $bulkOps, $analytics;

    $subdomain_ids = $_POST['subdomain_ids'] ?? [];
    $new_ttl = intval($_POST['bulk_ttl']);

    if (isUserBanned((int) $user['id'])) {
        return ['message' => 'Your account is banned from managing DNS records.', 'type' => 'error'];
    }

    if (empty($subdomain_ids)) {
        return ['message' => 'No subdomains selected', 'type' => 'error'];
    }
    
    if (!validateTTL($new_ttl)) {
        return ['message' => 'Invalid TTL value', 'type' => 'error'];
    }
    
    if ($bulkOps->bulkUpdateTTL($subdomain_ids, $new_ttl, $user['id'])) {
        $analytics->trackUserAction($user['id'], 'bulk_ttl_update', 'subdomains', count($subdomain_ids));
        return ['message' => 'TTL updated for ' . count($subdomain_ids) . ' subdomains', 'type' => 'success'];
    } else {
        return ['message' => 'Failed to update TTL for selected subdomains', 'type' => 'error'];
    }
}

function handleBulkDelete() {
    global $user, $bulkOps, $analytics;

    $subdomain_ids = $_POST['subdomain_ids'] ?? [];

    if (isUserBanned((int) $user['id'])) {
        return ['message' => 'Your account is banned from managing DNS records.', 'type' => 'error'];
    }

    if (empty($subdomain_ids)) {
        return ['message' => 'No subdomains selected', 'type' => 'error'];
    }
    
    if ($bulkOps->bulkDelete($subdomain_ids, $user['id'])) {
        $analytics->trackUserAction($user['id'], 'bulk_delete', 'subdomains', count($subdomain_ids));
        return ['message' => 'Deleted ' . count($subdomain_ids) . ' subdomains', 'type' => 'success'];
    } else {
        return ['message' => 'Failed to delete selected subdomains', 'type' => 'error'];
    }
}

function handleExportSubdomains() {
    global $user, $backupExport, $analytics;
    
    $format = $_POST['export_format'] ?? 'json';
    
    $export_data = $backupExport->exportUserSubdomains($user['id'], $format);
    
    if ($export_data) {
        $filename = "subdomains_export_" . date('Y-m-d_H-i-s') . ".$format";
        
        header('Content-Type: application/' . ($format === 'json' ? 'json' : 'csv'));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($export_data));
        
        $analytics->trackUserAction($user['id'], 'export_subdomains', 'export', null);
        
        echo $export_data;
        exit;
    } else {
        return ['message' => 'Failed to export subdomains', 'type' => 'error'];
    }
}

function handleRollbackSubdomain() {
    global $user, $dnsHistory, $analytics;

    $subdomain_id = intval($_POST['subdomain_id']);
    $history_id = intval($_POST['history_id']);

    if (isUserBanned((int) $user['id'])) {
        return ['message' => 'Your account is banned from managing DNS records.', 'type' => 'error'];
    }

    if ($dnsHistory->rollbackToVersion($subdomain_id, $history_id, $user['id'])) {
        $analytics->trackUserAction($user['id'], 'subdomain_rollback', 'subdomain', $subdomain_id);
        return ['message' => 'Subdomain rolled back successfully!', 'type' => 'success'];
    } else {
        return ['message' => 'Failed to rollback subdomain', 'type' => 'error'];
    }
}

function handleHealthCheck() {
    global $user, $healthMonitor, $analytics;
    
    $subdomain_id = intval($_POST['subdomain_id']);
    
    // Verify ownership
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id FROM subdomains WHERE id = ? AND user_id = ?");
    $stmt->execute([$subdomain_id, $user['id']]);
    
    if (!$stmt->fetch()) {
        return ['message' => 'Subdomain not found or access denied', 'type' => 'error'];
    }
    
    $health_status = $healthMonitor->checkSubdomainHealth($subdomain_id);
    
    $analytics->trackUserAction($user['id'], 'health_check', 'subdomain', $subdomain_id);
    
    $status_messages = [
        'healthy' => 'Subdomain is healthy',
        'warning' => 'Subdomain has minor issues',
        'error' => 'Subdomain has serious issues'
    ];
    
    return [
        'message' => $status_messages[$health_status] ?? 'Health check completed',
        'type' => $health_status === 'healthy' ? 'success' : 'warning'
    ];
}

// Get user notifications
$userNotifications = $notifications->getUserNotifications($user['id'], true, 10);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#007bff">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
            --warning-gradient: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
            --danger-gradient: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .header-card {
            background: var(--primary-gradient);
            color: white;
            border: none;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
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

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .subdomain-card {
            background: white;
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }

        .subdomain-card:hover {
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
        }

        .health-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }

        .health-healthy { background-color: #4CAF50; }
        .health-warning { background-color: #ff9800; }
        .health-error { background-color: #f44336; }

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

        .bulk-operations {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            display: none;
        }

        .ttl-badge {
            background: #e3f2fd;
            color: #1976d2;
            font-size: 0.8rem;
            padding: 2px 6px;
            border-radius: 4px;
        }

        .wildcard-badge {
            background: #fff3e0;
            color: #f57c00;
            font-size: 0.8rem;
            padding: 2px 6px;
            border-radius: 4px;
        }

        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #dc3545;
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
            .quick-actions {
                bottom: 10px;
                right: 10px;
            }
            
            .quick-action-btn {
                width: 50px;
                height: 50px;
            }
        }

        .modal-header {
            background: var(--primary-gradient);
            color: white;
            border: none;
        }

        .btn-gradient {
            background: var(--primary-gradient);
            border: none;
            color: white;
        }

        .btn-gradient:hover {
            background: var(--primary-gradient);
            opacity: 0.9;
            color: white;
        }

        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .history-timeline {
            position: relative;
            padding-left: 30px;
        }

        .history-timeline::before {
            content: '';
            position: absolute;
            left: 8px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }

        .history-item {
            position: relative;
            padding: 10px 0;
        }

        .history-item::before {
            content: '';
            position: absolute;
            left: -26px;
            top: 15px;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #007bff;
        }

        .announcement-content p:last-child {
            margin-bottom: 0;
        }

        .announcement-content img {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>
<body>
    <?php if ($activeAnnouncement): ?>
        <div class="modal fade" id="announcementModal"
             data-announcement-id="<?= $activeAnnouncement['id'] ?>"
             data-announcement-updated="<?= htmlspecialchars($activeAnnouncement['updated_at'] ?? '') ?>"
             tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content shadow-lg">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-bullhorn me-2"></i>Announcement</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body announcement-content">
                        <?= $activeAnnouncement['content_html'] ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Got it</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="container-fluid mb-4">
        <div class="card header-card">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h2 class="mb-0">
                            <i class="fas fa-tachometer-alt me-2"></i>
                            Welcome, <?= htmlspecialchars($user['username']) ?>
                        </h2>
                        <p class="mb-0 opacity-75">Manage your subdomains with ease</p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <div class="btn-group">
                            <button class="btn btn-light" id="notificationsBtn" data-bs-toggle="modal" data-bs-target="#notificationsModal">
                                <i class="fas fa-bell"></i>
                                <?php if (!empty($userNotifications)): ?>
                                    <span class="notification-badge"><?= count($userNotifications) ?></span>
                                <?php endif; ?>
                            </button>
                            <button class="btn btn-light" onclick="toggleBulkMode()">
                                <i class="fas fa-tasks"></i> Bulk Actions
                            </button>
                            <a href="logout.php" class="btn btn-outline-light">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType === 'error' ? 'danger' : $messageType ?> alert-dismissible fade show">
                <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stat-card text-center">
                    <div class="card-body">
                        <i class="fas fa-sitemap stat-icon text-primary"></i>
                        <h4 class="card-title"><?= $subdomainCount ?>/<?= $subdomainLimit ?></h4>
                        <p class="card-text text-muted">Subdomains Used</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card text-center">
                    <div class="card-body">
                        <i class="fas fa-heartbeat stat-icon text-success"></i>
                        <h4 class="card-title">
                            <span id="healthySubdomainCount">
                                <?php
                                $healthSummary = $healthMonitor->getHealthSummary();
                                $healthyCount = 0;
                                foreach ($healthSummary as $status) {
                                    if ($status['health_status'] === 'healthy') {
                                        $healthyCount = $status['count'];
                                    }
                                }
                                echo $healthyCount;
                                ?>
                            </span>
                        </h4>
                        <p class="card-text text-muted">Healthy Subdomains</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card text-center">
                    <div class="card-body">
                        <i class="fas fa-clock stat-icon text-info"></i>
                        <h4 class="card-title">
                            <?php
                            $recentActivity = $analytics->getUserActivitySummary($user['id'], 7);
                            echo count($recentActivity);
                            ?>
                        </h4>
                        <p class="card-text text-muted">Recent Actions</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card text-center">
                    <div class="card-body">
                        <i class="fas fa-download stat-icon text-warning"></i>
                        <h4 class="card-title">
                            <button class="btn btn-sm btn-outline-primary" onclick="exportSubdomains('json')">
                                JSON
                            </button>
                            <button class="btn btn-sm btn-outline-success" onclick="exportSubdomains('csv')">
                                CSV
                            </button>
                        </h4>
                        <p class="card-text text-muted">Export Data</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bulk Operations -->
        <div id="bulkOperations" class="bulk-operations">
            <div class="row">
                <div class="col-md-4">
                    <div class="input-group">
                        <input type="number" class="form-control" id="bulkTTL" placeholder="TTL (seconds)" min="60" max="86400" value="3600">
                        <button class="btn btn-primary" onclick="bulkUpdateTTL()">
                            <i class="fas fa-clock"></i> Update TTL
                        </button>
                    </div>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-danger" onclick="bulkDelete()">
                        <i class="fas fa-trash"></i> Delete Selected
                    </button>
                </div>
                <div class="col-md-4">
                    <div class="text-end">
                        <span id="selectedCount">0</span> selected
                        <button class="btn btn-sm btn-outline-secondary" onclick="toggleBulkMode()">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Subdomains List -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-list"></i> Your Subdomains
                        </h5>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createSubdomainModal">
                            <i class="fas fa-plus"></i> Add Subdomain
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($userSubdomains)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No subdomains yet</h5>
                                <p class="text-muted">Create your first subdomain to get started!</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createSubdomainModal">
                                    <i class="fas fa-plus"></i> Create Subdomain
                                </button>
                            </div>
                        <?php else: ?>
                            <?php foreach ($userSubdomains as $subdomain): ?>
                                <div class="subdomain-card" data-subdomain-id="<?= (int) $subdomain['id'] ?>">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-1">
                                                <input type="checkbox" class="form-check-input bulk-checkbox" value="<?= $subdomain['id'] ?>" style="display: none;">
                                            </div>
                                            <div class="col-md-3">
                                                <?php
                                                $lastHealthCheck = $subdomain['last_health_check'] ?? null;
                                                $healthTitle = $lastHealthCheck
                                                    ? 'Last checked: ' . date('M j, Y H:i', strtotime($lastHealthCheck))
                                                    : 'Health check pending';
                                                ?>
                                                <h6 class="mb-1">
                                                    <span class="health-indicator health-<?= $subdomain['health_status'] ?>" title="<?= htmlspecialchars($healthTitle) ?>"></span>
                                                    <?= htmlspecialchars($subdomain['full_domain'] ?? buildFullDomainName($subdomain['subdomain'], $subdomain['domain_name'], !empty($subdomain['is_wildcard']))) ?>
                                                    <?php if (!empty($subdomain['is_wildcard'])): ?>
                                                        <span class="wildcard-badge">Wildcard</span>
                                                    <?php endif; ?>
                                                </h6>
                                                <small class="text-muted d-block">
                                                    Domain: <?= htmlspecialchars($subdomain['domain_name']) ?> • Provider: <?= strtoupper(htmlspecialchars($subdomain['dns_provider'])) ?>
                                                </small>
                                                <small class="text-muted">
                                                    Created: <?= date('M j, Y', strtotime($subdomain['created_at'])) ?>
                                                </small>
                                            </div>
                                            <div class="col-md-2">
                                                <span class="badge bg-primary"><?= $subdomain['dns_type'] ?></span>
                                            </div>
                                            <div class="col-md-3">
                                                <code class="text-break"><?= htmlspecialchars($subdomain['dns_value']) ?></code>
                                                <br>
                                                <span class="ttl-badge">TTL: <?= $subdomain['ttl'] ?>s</span>
                                            </div>
                                            <div class="col-md-3 text-end">
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary" onclick="editSubdomain(<?= htmlspecialchars(json_encode($subdomain)) ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-outline-info" onclick="viewHistory(<?= $subdomain['id'] ?>)">
                                                        <i class="fas fa-history"></i>
                                                    </button>
                                                    <button class="btn btn-outline-success" onclick="healthCheck(<?= $subdomain['id'] ?>, this)">
                                                        <i class="fas fa-heartbeat"></i>
                                                    </button>
                                                    <button class="btn btn-outline-danger" onclick="deleteSubdomain(<?= $subdomain['id'] ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <button class="btn btn-primary quick-action-btn" data-bs-toggle="modal" data-bs-target="#createSubdomainModal" title="Add Subdomain">
            <i class="fas fa-plus"></i>
        </button>
        <button class="btn btn-success quick-action-btn" onclick="refreshHealth()" title="Refresh Health">
            <i class="fas fa-sync"></i>
        </button>
        <?php if (isAdmin()): ?>
        <button class="btn btn-danger quick-action-btn" id="fullHealthCheckButton" onclick="runFullHealthCheck(this)" title="Run Full Health Check">
            <i class="fas fa-stethoscope"></i>
        </button>
        <?php endif; ?>
        <button class="btn btn-info quick-action-btn" onclick="showSystemStatus()" title="System Status">
            <i class="fas fa-chart-line"></i>
        </button>
    </div>

    <!-- Create Subdomain Modal -->
    <div class="modal fade" id="createSubdomainModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus"></i> Create New Subdomain
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_subdomain">
                        
                        <div class="mb-3">
                            <label class="form-label">Subdomain Name</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="subdomain" placeholder="subdomain" required pattern="[a-z0-9\-]+">
                                <span class="input-group-text">.</span>
                                <select class="form-select" name="domain_id" id="createDomainSelect" <?= empty($availableDomains) ? 'disabled' : '' ?>>
                                    <?php foreach ($availableDomains as $domain): ?>
                                        <option value="<?= htmlspecialchars($domain['id'] ?? '') ?>">
                                            <?= htmlspecialchars($domain['domain_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php if (empty($availableDomains)): ?>
                                <div class="form-text text-danger">No root domains available. Please contact an administrator.</div>
                            <?php else: ?>
                                <div class="form-text">Only lowercase letters, numbers, and hyphens allowed</div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">DNS Record Type</label>
                            <select class="form-select" name="dns_type" id="dnsType" onchange="updateDnsValuePlaceholder()">
                                <option value="A">A Record (IPv4)</option>
                                <option value="AAAA">AAAA Record (IPv6)</option>
                                <option value="CNAME">CNAME Record (Domain)</option>
                                <option value="REDIRECT">REDIRECT (URL)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">DNS Value</label>
                            <input type="text" class="form-control" name="dns_value" id="dnsValue" placeholder="192.168.1.1" required>
                            <div class="form-text" id="dnsValueHelp">Enter the target IP address</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">TTL (Time To Live)</label>
                            <select class="form-select" name="ttl">
                                <option value="300">5 minutes</option>
                                <option value="1800">30 minutes</option>
                                <option value="3600" selected>1 hour</option>
                                <option value="14400">4 hours</option>
                                <option value="86400">24 hours</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_wildcard" id="isWildcard">
                                <label class="form-check-label" for="isWildcard">
                                    Wildcard subdomain (*.subdomain)
                                </label>
                                <div class="form-text">Enables all subdomains under this subdomain</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gradient" <?= empty($availableDomains) ? 'disabled' : '' ?>>
                            <i class="fas fa-plus"></i> Create Subdomain
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Subdomain Modal -->
    <div class="modal fade" id="editSubdomainModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit"></i> Edit Subdomain
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_subdomain">
                        <input type="hidden" name="subdomain_id" id="editSubdomainId">
                        
                        <div class="mb-3">
                            <label class="form-label">Subdomain</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="editSubdomainName" readonly>
                                <span class="input-group-text" id="editDomainSuffix"></span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">DNS Record Type</label>
                            <select class="form-select" name="dns_type" id="editDnsType" onchange="updateEditDnsValuePlaceholder()">
                                <option value="A">A Record (IPv4)</option>
                                <option value="AAAA">AAAA Record (IPv6)</option>
                                <option value="CNAME">CNAME Record (Domain)</option>
                                <option value="REDIRECT">REDIRECT (URL)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">DNS Value</label>
                            <input type="text" class="form-control" name="dns_value" id="editDnsValue" required>
                            <div class="form-text" id="editDnsValueHelp">Enter the target value</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">TTL (Time To Live)</label>
                            <select class="form-select" name="ttl" id="editTtl">
                                <option value="300">5 minutes</option>
                                <option value="1800">30 minutes</option>
                                <option value="3600">1 hour</option>
                                <option value="14400">4 hours</option>
                                <option value="86400">24 hours</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gradient">
                            <i class="fas fa-save"></i> Update Subdomain
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- History Modal -->
    <div class="modal fade" id="historyModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-history"></i> DNS History
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="historyContent">
                        <div class="text-center">
                            <div class="spinner-border" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications Modal -->
    <div class="modal fade" id="notificationsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-bell"></i> Notifications
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if (empty($userNotifications)): ?>
                        <div class="text-center py-3">
                            <i class="fas fa-bell-slash fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No new notifications</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($userNotifications as $notification): ?>
                            <div class="notification-item mb-3 p-3 border rounded">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?= htmlspecialchars($notification['title']) ?></h6>
                                        <p class="mb-1 text-muted"><?= htmlspecialchars($notification['message']) ?></p>
                                        <small class="text-muted">
                                            <?= date('M j, Y H:i', strtotime($notification['created_at'])) ?>
                                        </small>
                                    </div>
                                    <span class="badge bg-<?= $notification['priority'] === 'high' ? 'danger' : ($notification['priority'] === 'medium' ? 'warning' : 'info') ?>">
                                        <?= $notification['priority'] ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Full Health Check Modal -->
    <div class="modal fade" id="healthCheckModal" tabindex="-1" aria-labelledby="healthCheckModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="healthCheckModalLabel">
                        <i class="fas fa-stethoscope"></i> System Health Check
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="healthCheckLoading" class="text-center py-4">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Running health checks...</span>
                        </div>
                        <p class="mt-3 text-muted">Running full system diagnostic...</p>
                    </div>
                    <div id="healthCheckError" class="alert alert-danger d-none" role="alert"></div>
                    <div id="healthCheckResults" class="d-none">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <span id="healthCheckOverallBadge" class="badge bg-success">Overall: Good</span>
                            <small class="text-muted" id="healthCheckTimestamp"></small>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <h6 class="text-uppercase text-muted">System</h6>
                                <ul class="list-group list-group-flush" id="healthCheckSystemList"></ul>
                            </div>
                            <div class="col-md-4">
                                <h6 class="text-uppercase text-muted">Performance</h6>
                                <ul class="list-group list-group-flush" id="healthCheckPerformanceList"></ul>
                            </div>
                            <div class="col-md-4">
                                <h6 class="text-uppercase text-muted">DNS</h6>
                                <ul class="list-group list-group-flush" id="healthCheckDNSList"></ul>
                            </div>
                        </div>
                        <div class="mt-4">
                            <h6 class="text-uppercase text-muted mb-2">Recent Health Events</h6>
                            <div id="healthCheckEvents" class="list-group small"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let bulkMode = false;
        let selectedSubdomains = [];

        function updateDnsValuePlaceholder() {
            const dnsType = document.getElementById('dnsType').value;
            const dnsValue = document.getElementById('dnsValue');
            const dnsValueHelp = document.getElementById('dnsValueHelp');

            switch(dnsType) {
                case 'A':
                    dnsValue.placeholder = '192.168.1.1';
                    dnsValueHelp.textContent = 'Enter the target IPv4 address';
                    break;
                case 'AAAA':
                    dnsValue.placeholder = '2001:db8::1';
                    dnsValueHelp.textContent = 'Enter the target IPv6 address';
                    break;
                case 'CNAME':
                    dnsValue.placeholder = 'example.com';
                    dnsValueHelp.textContent = 'Enter the target domain name';
                    break;
                case 'REDIRECT':
                    dnsValue.placeholder = 'https://example.com';
                    dnsValueHelp.textContent = 'Enter the target URL for redirect';
                    break;
            }
        }

        function updateEditDnsValuePlaceholder() {
            const dnsType = document.getElementById('editDnsType').value;
            const dnsValue = document.getElementById('editDnsValue');
            const dnsValueHelp = document.getElementById('editDnsValueHelp');

            switch(dnsType) {
                case 'A':
                    dnsValueHelp.textContent = 'Enter the target IPv4 address';
                    break;
                case 'AAAA':
                    dnsValueHelp.textContent = 'Enter the target IPv6 address';
                    break;
                case 'CNAME':
                    dnsValueHelp.textContent = 'Enter the target domain name';
                    break;
                case 'REDIRECT':
                    dnsValueHelp.textContent = 'Enter the target URL for redirect';
                    break;
            }
        }

        function toggleBulkMode() {
            bulkMode = !bulkMode;
            const bulkOperations = document.getElementById('bulkOperations');
            const checkboxes = document.querySelectorAll('.bulk-checkbox');
            
            if (bulkMode) {
                bulkOperations.style.display = 'block';
                checkboxes.forEach(cb => cb.style.display = 'block');
            } else {
                bulkOperations.style.display = 'none';
                checkboxes.forEach(cb => {
                    cb.style.display = 'none';
                    cb.checked = false;
                });
                selectedSubdomains = [];
                updateSelectedCount();
            }
        }

        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('bulk-checkbox')) {
                const subdomainId = parseInt(e.target.value);
                if (e.target.checked) {
                    selectedSubdomains.push(subdomainId);
                } else {
                    selectedSubdomains = selectedSubdomains.filter(id => id !== subdomainId);
                }
                updateSelectedCount();
            }
        });

        function updateSelectedCount() {
            document.getElementById('selectedCount').textContent = selectedSubdomains.length;
        }

        function bulkUpdateTTL() {
            if (selectedSubdomains.length === 0) {
                alert('Please select at least one subdomain');
                return;
            }

            const ttl = document.getElementById('bulkTTL').value;
            if (!ttl || ttl < 60 || ttl > 86400) {
                alert('Please enter a valid TTL (60-86400 seconds)');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="bulk_update_ttl">
                <input type="hidden" name="bulk_ttl" value="${ttl}">
                ${selectedSubdomains.map(id => `<input type="hidden" name="subdomain_ids[]" value="${id}">`).join('')}
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function bulkDelete() {
            if (selectedSubdomains.length === 0) {
                alert('Please select at least one subdomain');
                return;
            }

            if (!confirm(`Are you sure you want to delete ${selectedSubdomains.length} subdomain(s)? This action cannot be undone.`)) {
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="bulk_delete">
                ${selectedSubdomains.map(id => `<input type="hidden" name="subdomain_ids[]" value="${id}">`).join('')}
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function exportSubdomains(format) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="export_subdomains">
                <input type="hidden" name="export_format" value="${format}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function editSubdomain(subdomain) {
            document.getElementById('editSubdomainId').value = subdomain.id;
            document.getElementById('editSubdomainName').value = subdomain.subdomain;
            document.getElementById('editDomainSuffix').textContent = `.${subdomain.domain_name}`;
            document.getElementById('editDnsType').value = subdomain.dns_type;
            document.getElementById('editDnsValue').value = subdomain.dns_value;
            document.getElementById('editTtl').value = subdomain.ttl;
            
            updateEditDnsValuePlaceholder();
            
            new bootstrap.Modal(document.getElementById('editSubdomainModal')).show();
        }

        function deleteSubdomain(subdomainId) {
            if (!confirm('Are you sure you want to delete this subdomain? This action cannot be undone.')) {
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_subdomain">
                <input type="hidden" name="subdomain_id" value="${subdomainId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function viewHistory(subdomainId) {
            const modal = new bootstrap.Modal(document.getElementById('historyModal'));
            modal.show();
            
            // Load history via AJAX
            fetch('ajax/get_history.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `subdomain_id=${subdomainId}`
            })
            .then(response => response.json())
            .then(data => {
                let content = '<div class="history-timeline">';
                if (data.history && data.history.length > 0) {
                    data.history.forEach(entry => {
                        content += `
                            <div class="history-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong>${entry.action.toUpperCase()}</strong> by ${entry.username}
                                        <br>
                                        <small class="text-muted">${new Date(entry.created_at).toLocaleString()}</small>
                                        ${entry.action !== 'create' ? `
                                            <br>
                                            <small>
                                                ${entry.old_dns_type}:${entry.old_dns_value} → ${entry.new_dns_type}:${entry.new_dns_value}
                                            </small>
                                        ` : ''}
                                    </div>
                                    ${entry.action !== 'delete' ? `
                                        <button class="btn btn-sm btn-outline-primary" onclick="rollbackToVersion(${subdomainId}, ${entry.id})">
                                            <i class="fas fa-undo"></i> Rollback
                                        </button>
                                    ` : ''}
                                </div>
                            </div>
                        `;
                    });
                } else {
                    content += '<p class="text-muted">No history available</p>';
                }
                content += '</div>';
                document.getElementById('historyContent').innerHTML = content;
            })
            .catch(error => {
                document.getElementById('historyContent').innerHTML = '<p class="text-danger">Error loading history</p>';
            });
        }

        function rollbackToVersion(subdomainId, historyId) {
            if (!confirm('Are you sure you want to rollback to this version? This will overwrite the current configuration.')) {
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="rollback_subdomain">
                <input type="hidden" name="subdomain_id" value="${subdomainId}">
                <input type="hidden" name="history_id" value="${historyId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function healthCheck(subdomainId, button) {
            const triggerButton = button instanceof HTMLElement ? button : null;
            const originalHtml = triggerButton ? triggerButton.innerHTML : '';

            if (triggerButton) {
                triggerButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                triggerButton.disabled = true;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="health_check">
                <input type="hidden" name="subdomain_id" value="${subdomainId}">
            `;
            document.body.appendChild(form);
            form.submit();

            if (triggerButton) {
                setTimeout(() => {
                    triggerButton.innerHTML = originalHtml;
                    triggerButton.disabled = false;
                }, 8000);
            }
        }

        function runFullHealthCheck(button) {
            const triggerButton = button instanceof HTMLElement ? button : null;
            const modalEl = document.getElementById('healthCheckModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            const loadingEl = document.getElementById('healthCheckLoading');
            const resultsEl = document.getElementById('healthCheckResults');
            const errorEl = document.getElementById('healthCheckError');

            if (triggerButton) {
                triggerButton.dataset.originalContent = triggerButton.innerHTML;
                triggerButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                triggerButton.disabled = true;
            }

            loadingEl.classList.remove('d-none');
            resultsEl.classList.add('d-none');
            errorEl.classList.add('d-none');
            errorEl.textContent = '';
            modal.show();

            fetch('ajax/trigger_health_check.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(async response => {
                    let payload = null;
                    try {
                        payload = await response.json();
                    } catch (e) {
                        // Ignore JSON parse errors; will be handled below
                    }

                    if (!response.ok || !payload) {
                        const message = payload && payload.message ? payload.message : `Failed to run health check (${response.status})`;
                        throw new Error(message);
                    }

                    if (!payload.success) {
                        throw new Error(payload.message || 'Health check failed');
                    }

                    return payload;
                })
                .then(data => {
                    loadingEl.classList.add('d-none');
                    populateHealthCheckModal(data);
                    resultsEl.classList.remove('d-none');

                    if (data.dns) {
                        updateHealthySubdomainCount(data.dns);
                    }

                    refreshSubdomainHealthIndicators();
                })
                .catch(error => {
                    loadingEl.classList.add('d-none');
                    errorEl.textContent = error.message || 'Failed to run health check.';
                    errorEl.classList.remove('d-none');
                })
                .finally(() => {
                    if (triggerButton) {
                        triggerButton.innerHTML = triggerButton.dataset.originalContent || '<i class="fas fa-stethoscope"></i>';
                        triggerButton.disabled = false;
                        delete triggerButton.dataset.originalContent;
                    }
                });
        }

        function populateHealthCheckModal(data) {
            const health = data.health || {};
            const performance = data.performance || {};
            const dns = data.dns || {};
            const events = Array.isArray(data.recent_events) ? data.recent_events : [];

            const overallBadge = document.getElementById('healthCheckOverallBadge');
            if (overallBadge) {
                const overallStatus = health.overall_status || 'unknown';
                overallBadge.className = 'badge bg-' + statusToBadgeClass(overallStatus);
                overallBadge.textContent = 'Overall: ' + formatStatusLabel(overallStatus);
            }

            const timestampEl = document.getElementById('healthCheckTimestamp');
            if (timestampEl) {
                const timestamp = data.checked_at ? new Date(data.checked_at) : new Date();
                timestampEl.textContent = 'Checked at ' + timestamp.toLocaleString();
            }

            const systemList = document.getElementById('healthCheckSystemList');
            if (systemList) {
                systemList.innerHTML = '';
                systemList.appendChild(createListItem('Database', formatStatusLabel(health.database_status || 'unknown'), health.database_status || 'unknown'));
                if (typeof health.disk_space !== 'undefined') {
                    systemList.appendChild(createListItem('Disk Usage', `${health.disk_space}% used`, classifyPercentage(health.disk_space)));
                }
                if (typeof health.memory_usage !== 'undefined') {
                    systemList.appendChild(createListItem('Memory Usage', `${health.memory_usage}% used`, classifyPercentage(health.memory_usage)));
                }
                if (typeof health.cpu_usage !== 'undefined') {
                    systemList.appendChild(createListItem('CPU Usage', `${health.cpu_usage}%`, classifyPercentage(health.cpu_usage)));
                }
            }

            const performanceList = document.getElementById('healthCheckPerformanceList');
            if (performanceList) {
                performanceList.innerHTML = '';
                if (typeof performance.cpu_usage !== 'undefined') {
                    performanceList.appendChild(createListItem('CPU', `${performance.cpu_usage}%`, classifyPercentage(performance.cpu_usage)));
                }
                if (typeof performance.memory_usage !== 'undefined') {
                    performanceList.appendChild(createListItem('Memory', `${performance.memory_usage}%`, classifyPercentage(performance.memory_usage)));
                }
                if (typeof performance.disk_usage !== 'undefined') {
                    performanceList.appendChild(createListItem('Disk', `${performance.disk_usage}%`, classifyPercentage(performance.disk_usage)));
                }
                if (typeof performance.db_connections !== 'undefined') {
                    performanceList.appendChild(createListItem('DB Connections', String(performance.db_connections)));
                }
                if (typeof performance.avg_response_time !== 'undefined') {
                    performanceList.appendChild(createListItem('Avg Response', `${performance.avg_response_time} ms`));
                }
                if (performance.uptime) {
                    performanceList.appendChild(createListItem('Uptime', performance.uptime));
                }
                if (typeof performance.active_sessions !== 'undefined') {
                    performanceList.appendChild(createListItem('Active Sessions', String(performance.active_sessions)));
                }
                if (typeof performance.failed_logins_24h !== 'undefined') {
                    const status = performance.failed_logins_24h > 0 ? 'warning' : 'good';
                    performanceList.appendChild(createListItem('Failed Logins (24h)', String(performance.failed_logins_24h), status));
                }
            }

            const dnsList = document.getElementById('healthCheckDNSList');
            if (dnsList) {
                dnsList.innerHTML = '';
                const healthyCount = typeof dns.healthy === 'number' ? dns.healthy : 0;
                const warningCount = typeof dns.warning === 'number' ? dns.warning : 0;
                const errorCount = typeof dns.error === 'number' ? dns.error : 0;

                dnsList.appendChild(createListItem('Healthy', `${healthyCount} subdomain(s)`, healthyCount > 0 ? 'good' : 'warning'));
                dnsList.appendChild(createListItem('Warnings', `${warningCount} subdomain(s)`, warningCount > 0 ? 'warning' : 'good'));
                dnsList.appendChild(createListItem('Errors', `${errorCount} subdomain(s)`, errorCount > 0 ? 'critical' : 'good'));

                if (dns.last_check) {
                    const lastCheckItem = document.createElement('li');
                    lastCheckItem.className = 'list-group-item d-flex justify-content-between align-items-center';
                    const labelEl = document.createElement('span');
                    labelEl.textContent = 'Last DNS Check';
                    const valueEl = document.createElement('span');
                    valueEl.textContent = new Date(dns.last_check).toLocaleString();
                    lastCheckItem.appendChild(labelEl);
                    lastCheckItem.appendChild(valueEl);
                    dnsList.appendChild(lastCheckItem);
                }
            }

            const eventsContainer = document.getElementById('healthCheckEvents');
            if (eventsContainer) {
                eventsContainer.innerHTML = '';

                if (events.length === 0) {
                    const emptyState = document.createElement('div');
                    emptyState.className = 'list-group-item text-muted';
                    emptyState.textContent = 'No recent health events';
                    eventsContainer.appendChild(emptyState);
                } else {
                    events.forEach(event => {
                        const eventItem = document.createElement('div');
                        eventItem.className = 'list-group-item';

                        const header = document.createElement('div');
                        header.className = 'd-flex justify-content-between align-items-start';

                        const title = document.createElement('div');
                        title.className = 'fw-semibold text-capitalize';
                        title.textContent = formatStatusLabel(event.metric_name || 'health event');

                        const statusBadge = document.createElement('span');
                        statusBadge.className = 'badge bg-' + statusToBadgeClass(event.status || 'unknown');
                        statusBadge.textContent = formatStatusLabel(event.status || 'unknown');

                        header.appendChild(title);
                        header.appendChild(statusBadge);
                        eventItem.appendChild(header);

                        const details = document.createElement('div');
                        details.className = 'small text-muted mt-1';
                        const value = event.metric_value !== undefined && event.metric_value !== null ? String(event.metric_value) : 'N/A';
                        const unit = event.metric_unit ? ` ${event.metric_unit}` : '';
                        const timestamp = event.created_at ? ` • ${new Date(event.created_at).toLocaleString()}` : '';
                        details.textContent = `Metric value: ${value}${unit}${timestamp}`;
                        eventItem.appendChild(details);

                        eventsContainer.appendChild(eventItem);
                    });
                }
            }
        }

        function refreshHealth() {
            refreshSubdomainHealthIndicators();
        }

        function statusToBadgeClass(status) {
            switch (status) {
                case 'good':
                case 'healthy':
                case 'success':
                    return 'success';
                case 'warning':
                    return 'warning';
                case 'critical':
                case 'error':
                case 'danger':
                    return 'danger';
                default:
                    return 'secondary';
            }
        }

        function formatStatusLabel(status) {
            if (!status) {
                return 'Unknown';
            }
            return status.toString().replace(/_/g, ' ').replace(/\b\w/g, char => char.toUpperCase());
        }

        function classifyPercentage(value) {
            const numericValue = Number(value);
            if (Number.isNaN(numericValue)) {
                return 'unknown';
            }
            if (numericValue >= 90) {
                return 'critical';
            }
            if (numericValue >= 80) {
                return 'warning';
            }
            return 'good';
        }

        function createListItem(label, value, status) {
            const item = document.createElement('li');
            item.className = 'list-group-item d-flex justify-content-between align-items-center';

            const labelEl = document.createElement('span');
            labelEl.textContent = label;
            item.appendChild(labelEl);

            const valueWrapper = document.createElement('span');
            if (status) {
                const badge = document.createElement('span');
                badge.className = 'badge bg-' + statusToBadgeClass(status);
                badge.textContent = value;
                valueWrapper.appendChild(badge);
            } else {
                valueWrapper.textContent = value;
            }

            item.appendChild(valueWrapper);
            return item;
        }

        function updateHealthySubdomainCount(dnsSummary) {
            const healthyCountEl = document.getElementById('healthySubdomainCount');
            if (!healthyCountEl) {
                return;
            }

            if (typeof dnsSummary.healthy === 'number') {
                healthyCountEl.textContent = dnsSummary.healthy;
            }
        }

        function refreshSubdomainHealthIndicators() {
            fetch('ajax/get_health_status.php?scope=subdomains')
                .then(response => response.json())
                .then(data => {
                    if (!Array.isArray(data)) {
                        return;
                    }

                    const summary = { healthy: 0, warning: 0, error: 0 };

                    data.forEach(subdomain => {
                        const status = subdomain.health_status || 'healthy';
                        if (summary[status] !== undefined) {
                            summary[status] += 1;
                        }

                        const indicator = document.querySelector(`.subdomain-card[data-subdomain-id="${subdomain.id}"] .health-indicator`);
                        if (indicator) {
                            indicator.className = `health-indicator health-${status}`;
                            if (subdomain.last_health_check) {
                                const tooltipText = 'Last checked: ' + new Date(subdomain.last_health_check).toLocaleString();
                                indicator.setAttribute('title', tooltipText);
                                indicator.setAttribute('data-bs-original-title', tooltipText);
                                const tooltipInstance = bootstrap.Tooltip.getInstance(indicator);
                                if (tooltipInstance) {
                                    tooltipInstance.dispose();
                                    new bootstrap.Tooltip(indicator);
                                }
                            }
                        }
                    });

                    updateHealthySubdomainCount(summary);
                })
                .catch(() => {
                    // Silently ignore refresh errors
                });
        }

        function showSystemStatus() {
            // Open system status in a new tab/modal
            window.open('system_status.php', '_blank');
        }

        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        // Auto-refresh health status every 5 minutes
        setInterval(function() {
            if (!bulkMode) {
                refreshSubdomainHealthIndicators();
            }
        }, 300000); // 5 minutes
    </script>
    <?php if ($activeAnnouncement): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modalEl = document.getElementById('announcementModal');
            if (!modalEl) {
                return;
            }
            var announcementId = modalEl.getAttribute('data-announcement-id');
            var updatedAt = modalEl.getAttribute('data-announcement-updated') || '';
            var storageKey = 'sdm_announcement_' + announcementId + '_' + updatedAt;

            try {
                if (localStorage.getItem(storageKey) === 'dismissed') {
                    return;
                }
            } catch (e) {
                // ignore access errors
            }

            var modal = new bootstrap.Modal(modalEl, {backdrop: 'static'});
            modal.show();

            modalEl.addEventListener('hidden.bs.modal', function () {
                try {
                    localStorage.setItem(storageKey, 'dismissed');
                } catch (e) {
                    // ignore storage errors
                }
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
