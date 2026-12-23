<?php
/**
 * User Dashboard - Subdomain Management
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once 'config.php';
}

require_once 'includes/functions.php';
require_once 'includes/api_functions.php';

startSession();

if (!isLoggedIn()) {
    redirect('index.php');
}

if (isUserPanelLockedByInstaller()) {
    include 'maintenance.php';
    exit;
}

$user = getCurrentUser();
$userSubdomains = getUserSubdomainsWithDomains($user['id']);
$subdomainCount = getUserSubdomainCount($user['id']);
$availableDomains = getAvailableDomains();
$activeAnnouncement = getActiveAnnouncement();
$allowedRecordTypes = getAllowedDnsRecordTypes();
$allowedRecordTypes = array_values(array_unique(array_map('strtoupper', $allowedRecordTypes)));
$dnsRecordTypeLabels = [
    'A' => 'A (IPv4)',
    'AAAA' => 'AAAA (IPv6)',
    'CNAME' => 'CNAME (Alias)',
    'REDIRECT' => 'REDIRECT (URL Forwarding)',
    'TXT' => 'TXT (Text)',
    'MX' => 'MX (Mail Exchange)',
    'NS' => 'NS (Name Server)',
    'SRV' => 'SRV (Service)',
];
$dnsRecordTypeHelp = [
    'A' => 'IPv4 address (e.g. 198.51.100.10)',
    'AAAA' => 'IPv6 address (e.g. 2001:db8::1)',
    'CNAME' => 'Hostname alias (e.g. example.com)',
    'REDIRECT' => 'URL forwarding destination (e.g. https://example.com)',
    'TXT' => 'Free-form text value',
    'MX' => 'Mail server hostname (e.g. mail.example.com)',
    'NS' => 'Authoritative name server hostname',
    'SRV' => 'Service record target (priority weight port host)',
];
$requiresEmailVerification = isEmailVerificationRequired();
$emailVerificationPending = $requiresEmailVerification && empty($user['email_verified']);

// Handle subdomain creation
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'create_subdomain') {
    $subdomain = strtolower(sanitizeInput($_POST['subdomain']));
    $dns_type = $_POST['dns_type'];
    $dns_value = sanitizeInput($_POST['dns_value']);
    $domain_id = intval($_POST['domain_id']);
    $ttl = isset($_POST['ttl']) ? (int)$_POST['ttl'] : 3600;
    $is_wildcard = isset($_POST['is_wildcard']) ? 1 : 0;
    
    $errors = [];
    
    // Validation
    if (!validateSubdomain($subdomain)) {
        $errors[] = 'Invalid subdomain format';
    }
    
    // Validate TTL
    if (!validateTTL($ttl)) {
        $errors[] = 'TTL must be between 60 and 86400 seconds';
    }
    
    if ($subdomainCount >= 3) {
        $errors[] = 'Maximum 3 subdomains allowed per account';
    }

    // Validate DNS type - enforce system configuration
    if (!validateDNSRecordType($dns_type)) {
        $errors[] = 'Invalid DNS type. Allowed types: ' . implode(', ', $allowedRecordTypes);
    }

    if (!isDnsTypeAllowedForUser($user['id'], $dns_type)) {
        $errors[] = 'This DNS record type is not allowed for your account.';
    }

    if ($dns_type === 'A' && !validateIP($dns_value)) {
        $errors[] = 'Invalid IPv4 address';
    } elseif ($dns_type === 'AAAA' && !filter_var($dns_value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $errors[] = 'Invalid IPv6 address';
    } elseif ($dns_type === 'CNAME' && !validateDomain($dns_value)) {
        $errors[] = 'Invalid domain for CNAME';
    }
    
    // Validate domain selection
    if (!$domain_id) {
        $errors[] = 'Please select a domain';
    }
    
    // Check if can add more records to this domain
    if (!canAddDnsRecord($user['id'], $domain_id)) {
        $errors[] = 'Maximum 3 DNS records allowed per domain';
    }
    
    // Check if subdomain already exists for this domain
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM subdomains WHERE subdomain = ? AND domain_id = ?");
    $stmt->execute([$subdomain, $domain_id]);
    
    if ($stmt->fetchColumn() > 0) {
        $errors[] = 'Subdomain already exists for this domain';
    }
    
    // Get domain information including DNS provider
    $stmt = $pdo->prepare("SELECT * FROM available_domains WHERE id = ? AND is_active = 1");
    $stmt->execute([$domain_id]);
    $domainInfo = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$domainInfo) {
        $errors[] = 'Selected domain is not available';
    }

    if (!isDomainAllowedForUser($user['id'], $domain_id)) {
        $errors[] = 'You are not allowed to create records for the selected domain.';
    }

    if (isSubdomainBlocked($subdomain, $domain_id)) {
        $errors[] = 'This subdomain name has been blocked by an administrator.';
    }

    if (empty($errors)) {
        try {
            // Use the appropriate DNS provider
            require_once 'includes/dns_providers.php';
            
            $credentials = json_decode($domainInfo['provider_credentials'], true);
            $dnsProvider = DNSProviderFactory::create(
                $domainInfo['dns_provider'], 
                $credentials, 
                $domainInfo['domain_name'],
                $domain_id
            );
            
            $result = $dnsProvider->createRecord($subdomain, $dns_type, $dns_value, $ttl);
            
            if ($result['success']) {
                $stmt = $pdo->prepare("
                    INSERT INTO subdomains (user_id, domain_id, subdomain, dns_type, dns_value, ttl, is_wildcard, provider_record_id, provider_sync_status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'synced')
                ");
                
                if ($stmt->execute([$user['id'], $domain_id, $subdomain, $dns_type, $dns_value, $ttl, $is_wildcard, $result['record_id']])) {
                    $subdomain_id = $pdo->lastInsertId();
                    
                    // Log audit event
                    logAuditEvent('subdomain_created', 'subdomains', $subdomain_id, null, [
                        'subdomain' => $subdomain,
                        'domain_id' => $domain_id,
                        'dns_type' => $dns_type,
                        'dns_value' => $dns_value,
                        'ttl' => $ttl,
                        'is_wildcard' => $is_wildcard,
                        'dns_provider' => $domainInfo['dns_provider']
                    ]);

                    logActivity($user['id'], 'subdomain_created', 'subdomains', $subdomain_id, null, [
                        'subdomain' => $subdomain,
                        'domain_id' => $domain_id,
                        'dns_type' => $dns_type,
                    ]);

                    if ((int) $domain_id > 0) {
                        $cacheDomainId = (int) $domain_id;
                        refreshDnsCacheForDomain($cacheDomainId, function () use ($dnsProvider) {
                            return $dnsProvider->listRecords();
                        });
                    }

                    showMessage('Subdomain created successfully!', 'success');
                    redirect('dashboard.php');
                } else {
                    $errors[] = 'Database error occurred';
                }
            } else {
                $errors[] = 'Failed to create DNS record: ' . ($result['error'] ?? 'Unknown error');
            }
        } catch (Exception $e) {
            $errors[] = 'DNS Provider error: ' . $e->getMessage();
        }
    }
    
    foreach ($errors as $error) {
        showMessage($error, 'error');
    }
}

// Handle subdomain update
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'update_subdomain') {
    $subdomain_id = $_POST['subdomain_id'];
    $dns_type = $_POST['dns_type'];
    $dns_value = sanitizeInput($_POST['dns_value']);
    $ttl = isset($_POST['ttl']) ? (int)$_POST['ttl'] : 3600;
    $is_wildcard = isset($_POST['is_wildcard']) ? 1 : 0;
    
    $errors = [];
    
    // Validation
    if (!validateDNSRecordType($dns_type)) {
        $errors[] = 'Invalid DNS type. Allowed types: ' . implode(', ', $allowedRecordTypes);
    }

    if ($dns_type === 'A' && !validateIP($dns_value)) {
        $errors[] = 'Invalid IPv4 address';
    } elseif ($dns_type === 'AAAA' && !filter_var($dns_value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $errors[] = 'Invalid IPv6 address';
    } elseif ($dns_type === 'CNAME' && !validateDomain($dns_value)) {
        $errors[] = 'Invalid domain for CNAME';
    }
    
    // Validate TTL
    if (!validateTTL($ttl)) {
        $errors[] = 'TTL must be between 60 and 86400 seconds';
    }
    
    // Verify ownership and get domain info
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT s.*, ad.* 
        FROM subdomains s 
        JOIN available_domains ad ON s.domain_id = ad.id 
        WHERE s.id = ? AND s.user_id = ?
    ");
    $stmt->execute([$subdomain_id, $user['id']]);
    $subdomain_record = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$subdomain_record) {
        $errors[] = 'Subdomain not found or access denied';
    }
    
    if (!$subdomain_record['is_active']) {
        $errors[] = 'Cannot update subdomain - domain is disabled';
    }

    if ($subdomain_record && !isDomainAllowedForUser($user['id'], $subdomain_record['domain_id'] ?? null)) {
        $errors[] = 'You are not allowed to modify this domain.';
    }

    if (!isDnsTypeAllowedForUser($user['id'], $dns_type)) {
        $errors[] = 'This DNS record type is not allowed for your account.';
    }

    if ($subdomain_record && isSubdomainBlocked($subdomain_record['subdomain'], $subdomain_record['domain_id'] ?? null)) {
        $errors[] = 'This subdomain has been blocked by the administrator.';
    }

    if (empty($errors)) {
        try {
            // Use the appropriate DNS provider
            require_once 'includes/dns_providers.php';
            
            $credentials = json_decode($subdomain_record['provider_credentials'], true);
            $dnsProvider = DNSProviderFactory::create(
                $subdomain_record['dns_provider'], 
                $credentials, 
                $subdomain_record['domain_name'],
                $subdomain_record['domain_id']
            );
            
            $result = $dnsProvider->updateRecord(
                $subdomain_record['provider_record_id'], 
                $subdomain_record['subdomain'], 
                $dns_type, 
                $dns_value, 
                $ttl
            );
            
            if ($result['success']) {
                $stmt = $pdo->prepare("
                    UPDATE subdomains 
                    SET dns_type = ?, dns_value = ?, ttl = ?, is_wildcard = ?, last_provider_sync = NOW(), provider_sync_status = 'synced'
                    WHERE id = ?
                ");
                
                if ($stmt->execute([$dns_type, $dns_value, $ttl, $is_wildcard, $subdomain_id])) {
                    // Log audit event
                    logAuditEvent('subdomain_updated', 'subdomains', $subdomain_id, [
                        'dns_type' => $subdomain_record['dns_type'],
                        'dns_value' => $subdomain_record['dns_value'],
                        'ttl' => $subdomain_record['ttl'],
                        'is_wildcard' => $subdomain_record['is_wildcard']
                    ], [
                        'dns_type' => $dns_type,
                        'dns_value' => $dns_value,
                        'ttl' => $ttl,
                        'is_wildcard' => $is_wildcard,
                        'dns_provider' => $subdomain_record['dns_provider']
                    ]);

                    logActivity($user['id'], 'subdomain_updated', 'subdomains', $subdomain_id, [
                        'dns_type' => $subdomain_record['dns_type'],
                        'dns_value' => $subdomain_record['dns_value'],
                        'domain_id' => $subdomain_record['domain_id'],
                    ], [
                        'dns_type' => $dns_type,
                        'dns_value' => $dns_value,
                        'domain_id' => $subdomain_record['domain_id'],
                    ]);

                    if (!empty($subdomain_record['domain_id'])) {
                        $cacheDomainId = (int) $subdomain_record['domain_id'];
                        refreshDnsCacheForDomain($cacheDomainId, function () use ($dnsProvider) {
                            return $dnsProvider->listRecords();
                        });
                    }

                    showMessage('Subdomain updated successfully!', 'success');
                    redirect('dashboard.php');
                } else {
                    $errors[] = 'Database update failed';
                }
            } else {
                $errors[] = 'Failed to update DNS record: ' . ($result['error'] ?? 'Unknown error');
            }
        } catch (Exception $e) {
            $errors[] = 'DNS Provider error: ' . $e->getMessage();
        }
    }
    
    foreach ($errors as $error) {
        showMessage($error, 'error');
    }
}

// Handle subdomain deletion
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'delete_subdomain') {
    $subdomain_id = $_POST['subdomain_id'];
    
    // Verify ownership and get domain info
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT s.*, ad.* 
        FROM subdomains s 
        JOIN available_domains ad ON s.domain_id = ad.id 
        WHERE s.id = ? AND s.user_id = ?
    ");
    $stmt->execute([$subdomain_id, $user['id']]);
    $subdomain_record = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($subdomain_record) {
        try {
            // Use the appropriate DNS provider
            require_once 'includes/dns_providers.php';
            
            $credentials = json_decode($subdomain_record['provider_credentials'], true);
            $dnsProvider = DNSProviderFactory::create(
                $subdomain_record['dns_provider'], 
                $credentials, 
                $subdomain_record['domain_name'],
                $subdomain_record['domain_id']
            );
            
            $result = $dnsProvider->deleteRecord($subdomain_record['provider_record_id']);
            
            if ($result['success'] || !$subdomain_record['is_active']) {
                // Delete from database even if DNS deletion fails for disabled domains
                $stmt = $pdo->prepare("DELETE FROM subdomains WHERE id = ?");
                
                    if ($stmt->execute([$subdomain_id])) {
                        if (!empty($subdomain_record['domain_id'])) {
                            $cacheDomainId = (int) $subdomain_record['domain_id'];
                            refreshDnsCacheForDomain($cacheDomainId, function () use ($dnsProvider) {
                                return $dnsProvider->listRecords();
                            });
                        }
                        // Log audit event
                        logAuditEvent('subdomain_deleted', 'subdomains', $subdomain_id, [
                            'subdomain' => $subdomain_record['subdomain'],
                            'domain_name' => $subdomain_record['domain_name'],
                            'dns_type' => $subdomain_record['dns_type'],
                            'dns_value' => $subdomain_record['dns_value'],
                            'dns_provider' => $subdomain_record['dns_provider']
                        ], null);

                        logActivity($user['id'], 'subdomain_deleted', 'subdomains', $subdomain_id, [
                            'dns_type' => $subdomain_record['dns_type'],
                            'dns_value' => $subdomain_record['dns_value'],
                            'domain_id' => $subdomain_record['domain_id'],
                        ]);

                        showMessage('Subdomain deleted successfully!', 'success');
                    } else {
                        showMessage('Database deletion failed', 'error');
                    }
            } else {
                showMessage('Failed to delete DNS record: ' . ($result['error'] ?? 'Unknown error'), 'error');
            }
        } catch (Exception $e) {
            // If domain is disabled, allow deletion from database
            if (!$subdomain_record['is_active']) {
                $stmt = $pdo->prepare("DELETE FROM subdomains WHERE id = ?");
                if ($stmt->execute([$subdomain_id])) {
                    if (!empty($subdomain_record['domain_id'])) {
                        refreshDnsCacheForDomain((int) $subdomain_record['domain_id']);
                    }
                    showMessage('Subdomain deleted from database (domain was disabled)', 'success');
                } else {
                    showMessage('Database deletion failed', 'error');
                }
            } else {
                showMessage('DNS Provider error: ' . $e->getMessage(), 'error');
            }
        }
    } else {
        showMessage('Subdomain not found or access denied', 'error');
    }
    
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_support_ticket') {
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    $priority = $_POST['priority'] ?? 'normal';

    $result = createSupportTicket((int) $user['id'], $subject, $message, $priority);

    if ($result['success']) {
        showMessage('Support ticket created successfully!', 'success');
    } else {
        $errorMessage = $result['message'] ?? 'Failed to create support ticket.';
        showMessage($errorMessage, 'error');
    }

    redirect('dashboard.php#supportTickets');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply_support_ticket') {
    $ticketId = isset($_POST['ticket_id']) ? (int) $_POST['ticket_id'] : 0;
    $replyMessage = trim((string) ($_POST['message'] ?? ''));

    $ticket = $ticketId > 0 ? getSupportTicketById($ticketId) : null;
    if (!$ticket || (int) $ticket['user_id'] !== (int) $user['id']) {
        showMessage('Support ticket not found.', 'error');
        redirect('dashboard.php#supportTickets');
    }

    if ($replyMessage === '') {
        showMessage('Please enter a message before replying.', 'error');
        redirect('dashboard.php#supportTickets');
    }

    $result = addSupportTicketMessage($ticketId, (int) $user['id'], 'user', $replyMessage);
    showMessage($result['success'] ? 'Reply sent successfully.' : ($result['message'] ?? 'Failed to send reply.'), $result['success'] ? 'success' : 'error');
    redirect('dashboard.php#supportTickets');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'close_support_ticket') {
    $ticketId = isset($_POST['ticket_id']) ? (int) $_POST['ticket_id'] : 0;

    $result = closeSupportTicketByUser($ticketId, (int) $user['id']);
    showMessage($result['success'] ? 'Ticket closed successfully.' : ($result['message'] ?? 'Failed to close ticket.'), $result['success'] ? 'success' : 'error');
    redirect('dashboard.php#supportTickets');
}

$supportTickets = getUserSupportTickets((int) $user['id']);
$supportTicketMessages = [];
foreach ($supportTickets as $supportTicket) {
    $supportTicketMessages[$supportTicket['id']] = getSupportTicketMessages($supportTicket['id']);
}
$supportStatusLabels = [
    'open' => 'Open',
    'in_progress' => 'In Progress',
    'resolved' => 'Resolved',
    'closed' => 'Closed',
];
$supportPriorityLabels = [
    'low' => 'Low',
    'normal' => 'Normal',
    'high' => 'High',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Professional subdomain management with DNS integration">
    <meta name="theme-color" content="#667eea">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="icons/icon-192x192.png">
    <title>Dashboard - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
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
        .subdomain-card {
            transition: transform 0.3s ease;
        }
        .subdomain-card:hover {
            transform: translateY(-2px);
        }
        .badge-custom {
            font-size: 0.8em;
        }
        .quick-actions {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }
        .quick-actions .btn-group-vertical .btn {
            margin-bottom: 5px;
            border-radius: 50px;
            padding: 10px 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }
        .quick-actions .btn:hover {
            transform: scale(1.1);
        }
        .mobile-optimized {
            display: none;
        }
        @media (max-width: 768px) {
            .quick-actions {
                bottom: 20px;
                right: 20px;
            }
            .mobile-optimized {
                display: block;
            }
            .desktop-only {
                display: none;
            }
        }

        .announcement-content p:last-child {
            margin-bottom: 0;
        }

        .announcement-content img {
            max-width: 100%;
            height: auto;
        }
        .support-ticket-actions {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .support-ticket-actions form {
            width: 100%;
        }
        .w-md-auto {
            width: 100%;
        }
        @media (min-width: 768px) {
            .support-ticket-actions {
                flex-direction: row;
                align-items: center;
            }
            .support-ticket-actions form {
                width: auto;
            }
            .w-md-auto {
                width: auto !important;
            }
        }
    </style>
</head>
<body class="bg-light">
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
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard.php">
                <i class="fas fa-globe"></i> <?= htmlspecialchars(getSiteDisplayName()) ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="bulk_operations.php">
                    <i class="fas fa-layer-group"></i> Bulk Operations
                </a>
                <a class="nav-link" href="backup_export.php">
                    <i class="fas fa-download"></i> Backup
                </a>
                <a class="nav-link" href="feedback.php">
                    <i class="fas fa-comments"></i> Feedback
                </a>
                <a class="nav-link" href="api_management.php">
                    <i class="fas fa-key"></i> API Keys
                </a>
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?= htmlspecialchars($user['username']) ?>
                </span>
                <?php if (isAdmin()): ?>
                <a class="nav-link" href="admin/dashboard.php">
                    <i class="fas fa-shield-alt"></i> Admin Panel
                </a>
                <?php endif; ?>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container">
            <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
            <p class="mb-0">Manage your subdomains for <?= DOMAIN ?></p>
        </div>
    </div>

    <div class="container mt-4">
        <?php displayMessage(); ?>
        <?php if ($emailVerificationPending): ?>
            <div class="alert alert-warning d-flex align-items-center" role="alert">
                <i class="fas fa-envelope me-2"></i>
                <div>
                    Please verify your email address before logging in for the first time. <a class="alert-link" href="resend_verification.php">Resend verification email</a>
                    if you did not receive it.
                </div>
            </div>
        <?php endif; ?>

        <!-- Stats Row -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-sitemap fa-2x text-primary mb-2"></i>
                        <h5><?= $subdomainCount ?>/3</h5>
                        <small class="text-muted">Subdomains Used</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-user fa-2x text-success mb-2"></i>
                        <h5><?= htmlspecialchars($user['username']) ?></h5>
                        <small class="text-muted">Username</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="fas fa-calendar fa-2x text-info mb-2"></i>
                        <h5><?= date('M d, Y', strtotime($user['created_at'])) ?></h5>
                        <small class="text-muted">Member Since</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Create Subdomain Form -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5><i class="fas fa-plus"></i> Create Subdomain</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($subdomainCount < 3): ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="create_subdomain">
                                <div class="mb-3">
                                    <label class="form-label">Domain</label>
                                    <select class="form-select" name="domain_id" required>
                                        <option value="">Select a domain</option>
                                        <?php foreach ($availableDomains as $domain): ?>
                                            <option value="<?= $domain['id'] ?>">
                                                <?= htmlspecialchars($domain['domain_name']) ?>
                                                <?php if ($domain['description']): ?>
                                                    - <?= htmlspecialchars($domain['description']) ?>
                                                <?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Subdomain</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="subdomain" placeholder="mysite" required>
                                        <span class="input-group-text" id="selectedDomain">[domain]</span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Record Type</label>
                                    <select class="form-select" name="dns_type" required>
                                        <?php foreach ($allowedRecordTypes as $typeOption): ?>
                                            <option value="<?= htmlspecialchars($typeOption) ?>">
                                                <?= htmlspecialchars($dnsRecordTypeLabels[$typeOption] ?? $typeOption) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Value</label>
                                    <input type="text" class="form-control" name="dns_value" placeholder="192.168.1.1 or example.com" required>
                                    <?php
                                        $hasRecordHelp = false;
                                        foreach ($allowedRecordTypes as $typeOption) {
                                            if (!empty($dnsRecordTypeHelp[$typeOption])) {
                                                $hasRecordHelp = true;
                                                break;
                                            }
                                        }
                                    ?>
                                    <?php if ($hasRecordHelp): ?>
                                        <div class="form-text">
                                            <?php foreach ($allowedRecordTypes as $typeOption): ?>
                                                <?php if (!empty($dnsRecordTypeHelp[$typeOption])): ?>
                                                    <strong><?= htmlspecialchars($typeOption) ?>:</strong>
                                                    <?= htmlspecialchars($dnsRecordTypeHelp[$typeOption]) ?><br>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">TTL (seconds)</label>
                                    <select class="form-select" name="ttl">
                                        <option value="300">5 minutes (300)</option>
                                        <option value="1800">30 minutes (1800)</option>
                                        <option value="3600" selected>1 hour (3600)</option>
                                        <option value="7200">2 hours (7200)</option>
                                        <option value="14400">4 hours (14400)</option>
                                        <option value="86400">24 hours (86400)</option>
                                    </select>
                                    <div class="form-text">Time-to-live for DNS caching</div>
                                </div>
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_wildcard" id="wildcard">
                                        <label class="form-check-label" for="wildcard">
                                            Wildcard subdomain (*.subdomain)
                                        </label>
                                        <div class="form-text">Matches all subdomains under this name</div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-plus"></i> Create
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                You have reached the maximum of 3 subdomains. Delete a subdomain to create a new one.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Subdomains List -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5><i class="fas fa-list"></i> Your Subdomains</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($userSubdomains)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No subdomains yet</h5>
                                <p class="text-muted">Create your first subdomain to get started!</p>
                            </div>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($userSubdomains as $subdomain): ?>
                                    <div class="col-12">
                                        <div class="card subdomain-card <?= (!$subdomain['domain_active'] || $subdomain['subdomain_status'] === 'inactive') ? 'border-danger' : '' ?>">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="card-title">
                                                            <i class="fas fa-external-link-alt"></i>
                                                            <?= htmlspecialchars($subdomain['subdomain']) ?>.<?= htmlspecialchars($subdomain['domain_name'] ?: DOMAIN) ?>
                                                            <?php if ($subdomain['is_wildcard'] ?? false): ?>
                                                                <span class="badge bg-info ms-1">*</span>
                                                            <?php endif; ?>
                                                            
                                                            <?php if (!$subdomain['domain_active'] || $subdomain['subdomain_status'] === 'inactive'): ?>
                                                                <span class="badge bg-danger ms-1">Disabled</span>
                                                            <?php endif; ?>
                                                        </h6>
                                                        <p class="card-text">
                                                            <span class="badge bg-secondary badge-custom me-2"><?= $subdomain['dns_type'] ?></span>
                                                            <?= htmlspecialchars($subdomain['dns_value']) ?>
                                                            
                                                            <?php if ($subdomain['dns_provider'] && $subdomain['dns_provider'] !== 'hurricane_electric'): ?>
                                                                <span class="badge bg-info ms-2"><?= ucfirst(str_replace('_', ' ', $subdomain['dns_provider'])) ?></span>
                                                            <?php endif; ?>
                                                        </p>
                                                        
                                                        <?php if (!$subdomain['domain_active']): ?>
                                                            <div class="alert alert-danger py-2 mb-2">
                                                                <i class="fas fa-exclamation-triangle"></i>
                                                                <strong>Domain Unavailable:</strong> This domain has been disabled by administrators and is no longer working.
                                                            </div>
                                                        <?php elseif ($subdomain['provider_status'] === 'error'): ?>
                                                            <div class="alert alert-warning py-2 mb-2">
                                                                <i class="fas fa-exclamation-triangle"></i>
                                                                <strong>DNS Issues:</strong> There may be connectivity issues with the DNS provider.
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <small class="text-muted">
                                                            TTL: <?= $subdomain['ttl'] ?? 3600 ?>s | 
                                                            Created: <?= date('M d, Y H:i', strtotime($subdomain['created_at'])) ?>
                                                            <?php if ($subdomain['domain_name']): ?>
                                                                | Domain: <?= htmlspecialchars($subdomain['domain_name']) ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                    <div class="btn-group">
                                                        <?php if ($subdomain['domain_active'] && $subdomain['subdomain_status'] !== 'inactive'): ?>
                                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $subdomain['id'] ?>">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                        <?php else: ?>
                                                            <button class="btn btn-sm btn-outline-secondary" disabled title="Cannot edit disabled subdomain">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                        
                                                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $subdomain['id'] ?>">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Edit Modal -->
                                    <div class="modal fade" id="editModal<?= $subdomain['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Subdomain</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="action" value="update_subdomain">
                                                        <input type="hidden" name="subdomain_id" value="<?= $subdomain['id'] ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label">Subdomain</label>
                                                            <input type="text" class="form-control" value="<?= htmlspecialchars($subdomain['subdomain']) ?>.<?= DOMAIN ?>" readonly>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Record Type</label>
                                                            <?php
                                                                $editRecordTypes = $allowedRecordTypes;
                                                                $currentType = strtoupper((string) ($subdomain['dns_type'] ?? ''));
                                                                if ($currentType !== '' && !in_array($currentType, $editRecordTypes, true)) {
                                                                    $editRecordTypes[] = $currentType;
                                                                }
                                                            ?>
                                                            <select class="form-select" name="dns_type" required>
                                                                <?php foreach ($editRecordTypes as $typeOption): ?>
                                                                    <option value="<?= htmlspecialchars($typeOption) ?>" <?= $currentType === $typeOption ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($dnsRecordTypeLabels[$typeOption] ?? $typeOption) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Value</label>
                                                            <input type="text" class="form-control" name="dns_value" value="<?= htmlspecialchars($subdomain['dns_value']) ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">TTL (seconds)</label>
                                                            <select class="form-select" name="ttl">
                                                                <option value="300" <?= ($subdomain['ttl'] ?? 3600) == 300 ? 'selected' : '' ?>>5 minutes (300)</option>
                                                                <option value="1800" <?= ($subdomain['ttl'] ?? 3600) == 1800 ? 'selected' : '' ?>>30 minutes (1800)</option>
                                                                <option value="3600" <?= ($subdomain['ttl'] ?? 3600) == 3600 ? 'selected' : '' ?>>1 hour (3600)</option>
                                                                <option value="7200" <?= ($subdomain['ttl'] ?? 3600) == 7200 ? 'selected' : '' ?>>2 hours (7200)</option>
                                                                <option value="14400" <?= ($subdomain['ttl'] ?? 3600) == 14400 ? 'selected' : '' ?>>4 hours (14400)</option>
                                                                <option value="86400" <?= ($subdomain['ttl'] ?? 3600) == 86400 ? 'selected' : '' ?>>24 hours (86400)</option>
                                                            </select>
                                                        </div>
                                                        <div class="mb-3">
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox" name="is_wildcard" id="wildcard<?= $subdomain['id'] ?>" <?= ($subdomain['is_wildcard'] ?? 0) ? 'checked' : '' ?>>
                                                                <label class="form-check-label" for="wildcard<?= $subdomain['id'] ?>">
                                                                    Wildcard subdomain (*.subdomain)
                                                                </label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary">Update</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Delete Modal -->
                                    <div class="modal fade" id="deleteModal<?= $subdomain['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Delete Subdomain</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Are you sure you want to delete <strong><?= htmlspecialchars($subdomain['subdomain']) ?>.<?= DOMAIN ?></strong>?</p>
                                                    <div class="alert alert-warning">
                                                        <i class="fas fa-exclamation-triangle"></i>
                                                        This action cannot be undone!
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="delete_subdomain">
                                                        <input type="hidden" name="subdomain_id" value="<?= $subdomain['id'] ?>">
                                                        <button type="submit" class="btn btn-danger">Delete</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Support Tickets -->
    <div class="row mt-4" id="supportTickets">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-life-ring me-2"></i>Support Center</h5>
                    <span class="text-white-50 small">Need help? Open a ticket and our team will respond shortly.</span>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-lg-5">
                            <h6 class="text-uppercase text-muted">Create a Ticket</h6>
                            <form method="POST" class="mt-3">
                                <input type="hidden" name="action" value="create_support_ticket">
                                <div class="mb-3">
                                    <label class="form-label">Subject</label>
                                    <input type="text" class="form-control" name="subject" placeholder="Describe your issue" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Priority</label>
                                    <select class="form-select" name="priority">
                                        <option value="normal" selected>Normal</option>
                                        <option value="low">Low</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Message</label>
                                    <textarea class="form-control" name="message" rows="5" placeholder="Provide as many details as possible" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-info text-white w-100">
                                    <i class="fas fa-paper-plane me-1"></i>Submit Ticket
                                </button>
                            </form>
                        </div>
                        <div class="col-lg-7">
                            <h6 class="text-uppercase text-muted">Your Tickets</h6>
                            <?php if (empty($supportTickets)): ?>
                                <div class="alert alert-light border mt-3">
                                    <i class="fas fa-check-circle text-success me-2"></i>You have no support tickets. If you run into an issue, let us know!
                                </div>
                            <?php else: ?>
                                <div class="accordion mt-3" id="ticketAccordion">
                                    <?php foreach ($supportTickets as $index => $ticket): ?>
                                        <?php
                                            $ticketId = (int) $ticket['id'];
                                            $collapseId = 'ticket' . $ticketId . 'Body';
                                            $headerId = 'ticket' . $ticketId . 'Header';
                                            $messages = $supportTicketMessages[$ticketId] ?? [];
                                            $isOpen = $index === 0;
                                        ?>
                                        <div class="accordion-item">
                                            <h2 class="accordion-header" id="<?= htmlspecialchars($headerId) ?>">
                                                <button class="accordion-button <?= $isOpen ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?= htmlspecialchars($collapseId) ?>" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>" aria-controls="<?= htmlspecialchars($collapseId) ?>">
                                                    <div class="w-100">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <strong><?= htmlspecialchars($ticket['subject']) ?></strong>
                                                            <span class="badge bg-secondary text-uppercase"><?= htmlspecialchars($supportStatusLabels[$ticket['status']] ?? ucfirst($ticket['status'])) ?></span>
                                                        </div>
                                                        <div class="d-flex justify-content-between text-muted small mt-1">
                                                            <span><i class="fas fa-clock me-1"></i><?= $ticket['updated_at'] ? date('M d, Y H:i', strtotime($ticket['updated_at'])) : 'Awaiting update' ?></span>
                                                            <span>Priority: <?= htmlspecialchars($supportPriorityLabels[$ticket['priority']] ?? ucfirst($ticket['priority'])) ?></span>
                                                        </div>
                                                    </div>
                                                </button>
                                            </h2>
                                            <div id="<?= htmlspecialchars($collapseId) ?>" class="accordion-collapse collapse <?= $isOpen ? 'show' : '' ?>" aria-labelledby="<?= htmlspecialchars($headerId) ?>" data-bs-parent="#ticketAccordion">
                                                <div class="accordion-body">
                                                    <div class="mb-3">
                                                        <strong>Status:</strong> <?= htmlspecialchars($supportStatusLabels[$ticket['status']] ?? ucfirst($ticket['status'])) ?><br>
                                                        <strong>Assigned to:</strong> <?= $ticket['assigned_username'] ? htmlspecialchars($ticket['assigned_username']) : 'Unassigned' ?><br>
                                                        <?php if (!empty($ticket['closed_at'])): ?>
                                                            <strong>Closed:</strong> <?= date('M d, Y H:i', strtotime($ticket['closed_at'])) ?><br>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="mb-3">
                                                        <?php
                                                            $visibleMessages = array_filter($messages, function ($message) {
                                                                return empty($message['is_internal']);
                                                            });
                                                        ?>
                                                        <?php if (empty($visibleMessages)): ?>
                                                            <div class="alert alert-light border">No replies yet. Our team will get back to you soon.</div>
                                                        <?php else: ?>
                                                            <?php foreach ($visibleMessages as $message): ?>
                                                                <?php
                                                                    $authorType = $message['author_type'] ?? 'user';
                                                                    $authorId = isset($message['author_id']) ? (int) $message['author_id'] : 0;
                                                                    if ($authorType === 'admin') {
                                                                        $authorLabel = !empty($message['username']) ? $message['username'] : 'Support Team';
                                                                        $bubbleClass = 'bg-light border-start border-info border-3';
                                                                    } elseif ($authorType === 'system') {
                                                                        $authorLabel = 'System';
                                                                        $bubbleClass = 'bg-light border-start border-warning border-3';
                                                                    } else {
                                                                        $authorLabel = $authorId === (int) $user['id'] ? 'You' : (!empty($message['username']) ? $message['username'] : 'User');
                                                                        $bubbleClass = 'bg-light';
                                                                    }
                                                                ?>
                                                                <div class="p-3 mb-3 rounded <?= $bubbleClass ?>">
                                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                                        <strong><?= htmlspecialchars($authorLabel) ?></strong>
                                                                        <small class="text-muted"><i class="fas fa-clock me-1"></i><?= $message['created_at'] ? date('M d, Y H:i', strtotime($message['created_at'])) : 'Unknown' ?></small>
                                                                    </div>
                                                                    <div><?= nl2br(htmlspecialchars($message['message'])) ?></div>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                    <form method="POST" class="mb-3">
                                                        <input type="hidden" name="action" value="reply_support_ticket">
                                                        <input type="hidden" name="ticket_id" value="<?= (int) $ticketId ?>">
                                                        <div class="mb-2">
                                                            <label class="form-label">Add a reply</label>
                                                            <textarea class="form-control" name="message" rows="3" placeholder="Write a reply..." required></textarea>
                                                        </div>
                                                        <div class="d-flex flex-column flex-md-row gap-2 align-items-md-center">
                                                            <button type="submit" class="btn btn-primary btn-sm w-100 w-md-auto">
                                                                <i class="fas fa-reply me-1"></i>Send Reply
                                                            </button>
                                                        </div>
                                                    </form>
                                                    <div class="support-ticket-actions mt-2">
                                                        <?php if ($ticket['status'] !== 'closed'): ?>
                                                            <form method="POST" class="d-grid d-md-inline-flex" onsubmit="return confirm('Close this support ticket?');">
                                                                <input type="hidden" name="action" value="close_support_ticket">
                                                                <input type="hidden" name="ticket_id" value="<?= (int) $ticketId ?>">
                                                                <button type="submit" class="btn btn-outline-secondary btn-sm w-100 w-md-auto">
                                                                    <i class="fas fa-lock me-1"></i>Mark as Closed
                                                                </button>
                                                            </form>
                                                        <?php else: ?>
                                                            <div class="text-muted small"><i class="fas fa-lock me-1"></i>This ticket is closed.</div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions Menu -->
    <div class="quick-actions">
        <div class="btn-group-vertical" role="group">
            <button type="button" class="btn btn-primary" title="Add Subdomain" onclick="showCreateForm()">
                <i class="fas fa-plus"></i><span class="desktop-only ms-2">Add</span>
            </button>
            <a href="bulk_operations.php" class="btn btn-info" title="Bulk Operations">
                <i class="fas fa-layer-group"></i><span class="desktop-only ms-2">Bulk</span>
            </a>
            <a href="backup_export.php" class="btn btn-success" title="Backup">
                <i class="fas fa-download"></i><span class="desktop-only ms-2">Backup</span>
            </a>
            <button type="button" class="btn btn-warning" title="Health Check" onclick="runHealthCheck()">
                <i class="fas fa-heartbeat"></i><span class="desktop-only ms-2">Health</span>
            </button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showCreateForm() {
            // Scroll to create form
            document.querySelector('.card-header.bg-primary').scrollIntoView({ 
                behavior: 'smooth' 
            });
        }
        
        function runHealthCheck() {
            // Simple health check implementation
            const btn = event.target.closest('button');
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            btn.disabled = true;
            
            // Simulate health check
            setTimeout(() => {
                btn.innerHTML = '<i class="fas fa-check text-success"></i>';
                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                }, 1000);
            }, 2000);
        }
        
        // Domain selection functionality
        document.addEventListener('DOMContentLoaded', function() {
            const domainSelect = document.querySelector('select[name="domain_id"]');
            const domainDisplay = document.getElementById('selectedDomain');
            
            if (domainSelect && domainDisplay) {
                domainSelect.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];
                    if (selectedOption.value) {
                        const domainName = selectedOption.text.split(' - ')[0];
                        domainDisplay.textContent = '.' + domainName;
                    } else {
                        domainDisplay.textContent = '[domain]';
                    }
                });
            }
        });
        
        // PWA Registration
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js')
                .then(registration => console.log('SW registered'))
                .catch(error => console.log('SW registration failed'));
        }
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
                // ignore storage access issues
            }

            var modal = new bootstrap.Modal(modalEl, {backdrop: 'static'});
            modal.show();

            modalEl.addEventListener('hidden.bs.modal', function () {
                try {
                    localStorage.setItem(storageKey, 'dismissed');
                } catch (e) {
                    // ignore storage access issues
                }
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
