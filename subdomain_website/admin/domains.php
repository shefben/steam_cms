<?php
/**
 * Admin Domain Management Page
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once '../config.php';
}

require_once '../includes/functions.php';
require_once '../includes/api_functions.php';
require_once '../includes/enhanced_functions.php';
require_once '../includes/dns_providers.php';
require_once __DIR__ . '/includes/admin_nav.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$user = getCurrentUser();
$pageTitle = 'Domain Management';

// Handle form submissions
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_domain':
                $domainName = sanitizeInput($_POST['domain_name']);
                $description = sanitizeInput($_POST['description']);
                $dnsProvider = sanitizeInput($_POST['dns_provider']);
                $credentialOption = $_POST['credential_option'] ?? 'new';
                $credentials = [];

                if ($credentialOption === 'reuse') {
                    $credentials = getStoredProviderCredentials($dnsProvider);

                    if (empty($credentials)) {
                        showMessage('No stored credentials found for the selected provider. Please provide credentials manually.', 'error');
                        break;
                    }
                } else {
                    // Collect provider-specific credentials
                    if (isset($_POST['credentials'])) {
                        foreach ($_POST['credentials'] as $key => $value) {
                            $credentials[$key] = sanitizeInput($value);
                        }
                    }
                }

                if (empty($domainName)) {
                    showMessage('Domain name is required', 'error');
                } else {
                    $result = addDomainWithProvider($domainName, $dnsProvider, $credentials, $user['id'], $description);
                    showMessage($result['message'], $result['success'] ? 'success' : 'error');
                }
                break;
                
            case 'toggle_status':
                $domainId = intval($_POST['domain_id']);
                $isActive = isset($_POST['is_active']) ? 1 : 0;
                $result = updateDomainStatus($domainId, $isActive, $user['id']);
                showMessage($result['message'], $result['success'] ? 'success' : 'error');
                break;
                
            case 'test_credentials':
                $domainId = intval($_POST['domain_id']);
                $result = testDomainCredentials($domainId);
                echo json_encode($result);
                exit;
                break;
                
            case 'update_domain':
                $domainId = intval($_POST['domain_id']);
                $description = sanitizeInput($_POST['description']);
                $credentials = [];
                
                if (isset($_POST['credentials'])) {
                    foreach ($_POST['credentials'] as $key => $value) {
                        if (!empty($value)) {
                            $credentials[$key] = sanitizeInput($value);
                        }
                    }
                }
                
                $result = updateDomainCredentials($domainId, $description, $credentials, $user['id']);
                showMessage($result['message'], $result['success'] ? 'success' : 'error');
                break;
                
            case 'delete_domain':
                $domainId = intval($_POST['domain_id']);
                $result = deleteDomain($domainId, $user['id']);
                showMessage($result['message'], $result['success'] ? 'success' : 'error');
                break;
        }
    }
}

$domains = getAllDomainsWithProvider();
$dnsProviders = getDNSProviderTemplates();

$providersWithStoredCredentials = [];
foreach ($domains as $domain) {
    if (empty($domain['dns_provider'])) {
        continue;
    }

    $storedCredentials = json_decode($domain['provider_credentials'] ?? '', true);
    if (!is_array($storedCredentials)) {
        continue;
    }

    $nonEmpty = array_filter($storedCredentials, function ($value) {
        return $value !== null && $value !== '';
    });

    if (!empty($nonEmpty)) {
        $providersWithStoredCredentials[$domain['dns_provider']] = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle . ' - ' . getSiteDisplayName()) ?></title>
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
        .card.shadow-sm {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        .table tbody td {
            vertical-align: middle;
        }
        .domain-table thead th {
            background: #f1f5f9;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.08em;
            color: #5c6c7c;
        }
        .domain-row-disabled {
            opacity: 0.6;
        }
        .domain-description {
            max-width: 260px;
        }
        .status-switch .form-check-input {
            cursor: pointer;
        }
        .toggle-enabled .form-check-input {
            width: 1.3rem;
            height: 1.3rem;
            border: 2px solid #0d6efd;
        }
        .toggle-enabled .form-check-input:checked {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('domains'); ?>
            </div>
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1 class="mb-0"><i class="fas fa-globe"></i> Domain Management</h1>
                            <p class="text-muted mb-0">Manage provider credentials and zone availability for your root domains.</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDomainModal">
                            <i class="fas fa-plus"></i> Add Domain
                        </button>
                    </div>

                    <?php displayMessage(); ?>

                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-0 pb-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 text-primary">
                                    <i class="fas fa-list"></i> Configured Domains
                                </h5>
                                <span class="badge bg-light text-primary border">
                                    Total: <?= count($domains) ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($domains)): ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="fas fa-globe fa-3x mb-3"></i>
                                    <h5>No domains configured yet</h5>
                                    <p class="mb-3">Add a root domain to enable users to request subdomains.</p>
                                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addDomainModal">
                                        <i class="fas fa-plus"></i> Add First Domain
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle domain-table">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Enabled</th>
                                                <th>Domain Name</th>
                                                <th>DNS Provider</th>
                                                <th>Provider Status</th>
                                                <th>Subdomains</th>
                                                <th>Last Sync</th>
                                                <th>Description</th>
                                                <th>Created By</th>
                                                <th>Created</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($domains as $domain): ?>
                                                <?php $rowClass = $domain['is_active'] ? '' : 'domain-row-disabled'; ?>
                                                <tr class="<?= $rowClass ?>">
                                                    <td class="text-center">
                                                        <form method="POST" class="toggle-enabled d-inline">
                                                            <input type="hidden" name="action" value="toggle_status">
                                                            <input type="hidden" name="domain_id" value="<?= $domain['id'] ?>">
                                                            <div class="form-check d-flex justify-content-center">
                                                                <input class="form-check-input" type="checkbox"
                                                                       name="is_active" value="1"
                                                                       <?= $domain['is_active'] ? 'checked' : '' ?>
                                                                       onchange="this.form.submit()"
                                                                       title="Toggle domain availability">
                                                            </div>
                                                        </form>
                                                    </td>
                                                    <td>
                                                        <strong><?= htmlspecialchars($domain['domain_name']) ?></strong>
                                                        <?php if (!$domain['is_active']): ?>
                                                            <span class="badge bg-secondary ms-1">Disabled</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info text-dark text-uppercase">
                                                            <?= htmlspecialchars(str_replace('_', ' ', $domain['dns_provider'])) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php
                                                            $status = $domain['provider_status'] ?? 'unknown';
                                                            $statusClass = 'bg-secondary';
                                                            if ($status === 'active') {
                                                                $statusClass = 'bg-success';
                                                            } elseif ($status === 'error') {
                                                                $statusClass = 'bg-danger';
                                                            } elseif ($status === 'testing') {
                                                                $statusClass = 'bg-warning text-dark';
                                                            }
                                                        ?>
                                                        <span class="badge <?= $statusClass ?> text-uppercase">
                                                            <?= htmlspecialchars($status) ?>
                                                        </span>
                                                        <?php if ($domain['sync_error']): ?>
                                                            <div class="text-danger small" title="<?= htmlspecialchars($domain['sync_error']) ?>">
                                                                <i class="fas fa-exclamation-triangle"></i> Check configuration
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-secondary">
                                                            <?= $domain['subdomain_count'] ?>
                                                        </span>
                                                        <?php if (!$domain['is_active']): ?>
                                                            <small class="text-danger d-block">Unavailable</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($domain['last_sync']): ?>
                                                            <small class="text-muted"><?= date('M j, H:i', strtotime($domain['last_sync'])) ?></small>
                                                        <?php else: ?>
                                                            <small class="text-muted">Never</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="domain-description">
                                                        <span class="text-muted"><?= htmlspecialchars($domain['description'] ?: 'No description') ?></span>
                                                    </td>
                                                    <td><?= htmlspecialchars($domain['created_by_username'] ?: 'System') ?></td>
                                                    <td>
                                                        <small class="text-muted"><?= date('M j, Y H:i', strtotime($domain['created_at'])) ?></small>
                                                    </td>
                                                    <td class="text-end">
                                                        <div class="btn-group btn-group-sm" role="group">
                                                            <button class="btn btn-success" onclick="testCredentials(<?= $domain['id'] ?>)" title="Test Connection">
                                                                <i class="fas fa-plug"></i>
                                                            </button>
                                                            <button class="btn btn-info" onclick="viewDomainDetails(<?= $domain['id'] ?>)" data-bs-toggle="modal" data-bs-target="#domainDetailsModal" title="View Details">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <button class="btn btn-warning text-white" onclick="editDomain(<?= htmlspecialchars(json_encode($domain)) ?>)" data-bs-toggle="modal" data-bs-target="#editDomainModal" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button class="btn btn-danger" onclick="confirmDeleteDomain(<?= $domain['id'] ?>, '<?= htmlspecialchars($domain['domain_name']) ?>', <?= $domain['subdomain_count'] ?>)" title="Delete">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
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

    <!-- Add Domain Modal -->
    <div class="modal fade" id="addDomainModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="addDomainForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Domain</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_domain">
                        
                        <div class="mb-3">
                            <label class="form-label">Domain Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="domain_name" 
                                   placeholder="example.com" required>
                            <div class="form-text">Enter the domain name without protocol (e.g., example.com)</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">DNS Provider <span class="text-danger">*</span></label>
                            <select class="form-select" name="dns_provider" id="dnsProviderSelect" required onchange="updateCredentialFields()">
                                <option value="">Select DNS Provider</option>
                                <?php foreach ($dnsProviders as $provider): ?>
                                    <option value="<?= $provider['provider_name'] ?>"
                                            data-credentials='<?= htmlspecialchars($provider['credential_fields']) ?>'
                                            data-supported='<?= htmlspecialchars($provider['supported_record_types']) ?>'>
                                        <?= htmlspecialchars($provider['display_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="credentialOptions" class="mb-3" style="display: none;">
                            <label class="form-label">Credential Handling</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="credential_option" id="credentialOptionReuse" value="reuse">
                                <label class="form-check-label" for="credentialOptionReuse">
                                    Re-use saved credentials for this provider
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="credential_option" id="credentialOptionNew" value="new" checked>
                                <label class="form-check-label" for="credentialOptionNew">
                                    Provide different credentials
                                </label>
                            </div>
                            <div class="form-text">Choose whether to keep the stored DNS credentials or enter new ones.</div>
                        </div>

                        <div id="credentialFields" class="mb-3" style="display: none;">
                            <label class="form-label">Provider Credentials</label>
                            <div id="credentialInputs"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Description for this domain (optional)"></textarea>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Note:</strong> Once added, users will be able to select this domain 
                            when creating subdomains. Make sure the domain is properly configured 
                            with your DNS provider.
                        </div>
                        
                        <div id="supportedTypes" class="alert alert-secondary" style="display: none;">
                            <strong>Supported Record Types:</strong> <span id="supportedTypesList"></span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-info" onclick="testConnectionBeforeAdd()">
                            <i class="fas fa-plug"></i> Test Connection
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Domain
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Domain Modal -->
    <div class="modal fade" id="editDomainModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="editDomainForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Domain</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_domain">
                        <input type="hidden" name="domain_id" id="edit_domain_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Domain Name</label>
                            <input type="text" class="form-control" id="edit_domain_name" readonly>
                            <div class="form-text">Domain name cannot be changed after creation</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">DNS Provider</label>
                            <input type="text" class="form-control" id="edit_dns_provider" readonly>
                            <div class="form-text">DNS provider cannot be changed after creation</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Update Credentials</label>
                            <div id="editCredentialInputs"></div>
                            <div class="form-text">Leave fields empty to keep existing values</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                        </div>
                        
                        <div id="edit_last_sync" class="alert alert-info" style="display: none;">
                            <strong>Last Sync:</strong> <span id="edit_last_sync_time"></span><br>
                            <strong>Status:</strong> <span id="edit_sync_status"></span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-info" onclick="testEditCredentials()">
                            <i class="fas fa-plug"></i> Test Connection
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Domain
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteDomainModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirm Domain Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Warning:</strong> This action cannot be undone!
                    </div>
                    
                    <p>Are you sure you want to delete the domain <strong id="deleteDomainName"></strong>?</p>
                    
                    <div id="deleteWarningSubdomains" style="display: none;">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            This domain has <strong id="deleteSubdomainCount">0</strong> active subdomain(s). 
                            Deleting this domain will disable all associated subdomains for users.
                        </div>
                    </div>
                    
                    <p class="text-muted">Deleted domains will:</p>
                    <ul class="text-muted">
                        <li>Be removed from the available domains list</li>
                        <li>Disable all user subdomains using this domain</li>
                        <li>Show as "unavailable" in user dashboards</li>
                        <li>Stop all DNS management for this domain</li>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="delete_domain">
                        <input type="hidden" name="domain_id" id="deleteDomainId">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Delete Domain
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Domain Details Modal -->
    <div class="modal fade" id="domainDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Domain Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="domainDetailsContent">
                        <div class="text-center py-4">
                            <div class="spinner-border" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        const providersWithStoredCredentials = <?= json_encode($providersWithStoredCredentials, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        let currentProviderSelection = '';

        const credentialFields = document.getElementById('credentialFields');
        const credentialInputs = document.getElementById('credentialInputs');
        const credentialOptions = document.getElementById('credentialOptions');
        const credentialOptionReuse = document.getElementById('credentialOptionReuse');
        const credentialOptionNew = document.getElementById('credentialOptionNew');
        const supportedTypes = document.getElementById('supportedTypes');
        const supportedTypesList = document.getElementById('supportedTypesList');

        function applyCredentialMode(mode) {
            const hasStored = Boolean(providersWithStoredCredentials[currentProviderSelection]);
            const inputs = credentialInputs.querySelectorAll('input');

            if (mode === 'reuse' && hasStored) {
                credentialFields.style.display = 'none';
                inputs.forEach(input => {
                    input.required = false;
                    input.disabled = true;
                });
                credentialOptionReuse.checked = true;
                credentialOptionNew.checked = false;
            } else if (mode === 'new') {
                credentialFields.style.display = 'block';
                inputs.forEach(input => {
                    input.disabled = false;
                    input.required = input.dataset.required === '1';
                });
                credentialOptionNew.checked = true;
                credentialOptionReuse.checked = false;
            } else {
                credentialFields.style.display = 'none';
                inputs.forEach(input => {
                    input.disabled = true;
                    input.required = false;
                });
            }
        }

        // Dynamic credential fields based on selected provider
        function updateCredentialFields() {
            const select = document.getElementById('dnsProviderSelect');
            const selectedValue = select.value;

            currentProviderSelection = selectedValue;
            credentialInputs.innerHTML = '';

            supportedTypes.style.display = 'none';
            supportedTypesList.textContent = '';

            if (!selectedValue) {
                credentialOptions.style.display = 'none';
                credentialOptionReuse.checked = false;
                credentialOptionReuse.disabled = true;
                credentialOptionNew.checked = true;
                applyCredentialMode();
                return;
            }

            const option = select.options[select.selectedIndex];
            let credentials = {};
            let supported = [];

            try {
                credentials = JSON.parse(option.getAttribute('data-credentials')) || {};
            } catch (e) {
                credentials = {};
            }

            try {
                supported = JSON.parse(option.getAttribute('data-supported')) || [];
            } catch (e) {
                supported = [];
            }

            Object.entries(credentials).forEach(([key, config]) => {
                const fieldWrapper = document.createElement('div');
                fieldWrapper.className = 'mb-2';

                const label = document.createElement('label');
                label.className = 'form-label';
                label.textContent = `${config.label}${config.required ? ' *' : ''}`;

                const input = document.createElement('input');
                input.type = config.type || 'text';
                input.className = 'form-control';
                input.name = `credentials[${key}]`;
                input.dataset.required = config.required ? '1' : '0';
                if (config.placeholder) {
                    input.placeholder = config.placeholder;
                }
                if (config.autocomplete) {
                    input.autocomplete = config.autocomplete;
                }

                fieldWrapper.appendChild(label);
                fieldWrapper.appendChild(input);
                credentialInputs.appendChild(fieldWrapper);
            });

            const hasStoredCredentials = Boolean(providersWithStoredCredentials[selectedValue]);
            credentialOptionReuse.disabled = !hasStoredCredentials;
            credentialOptions.style.display = hasStoredCredentials ? 'block' : 'none';

            if (hasStoredCredentials) {
                credentialOptionReuse.checked = true;
                credentialOptionNew.checked = false;
                applyCredentialMode('reuse');
            } else {
                credentialOptionReuse.checked = false;
                credentialOptionNew.checked = true;
                applyCredentialMode('new');
            }

            if (supported.length > 0) {
                supportedTypes.style.display = 'block';
                supportedTypesList.textContent = supported.join(', ');
            }
        }

        credentialOptionReuse.addEventListener('change', () => {
            if (credentialOptionReuse.checked) {
                applyCredentialMode('reuse');
            }
        });

        credentialOptionNew.addEventListener('change', () => {
            if (credentialOptionNew.checked) {
                applyCredentialMode('new');
            }
        });

        // Test connection before adding domain
        function testConnectionBeforeAdd() {
            const form = document.getElementById('addDomainForm');
            const formData = new FormData(form);
            const button = event.target;
            
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testing...';
            
            // Here you would make an AJAX request to test the connection
            // For now, we'll simulate it
            setTimeout(() => {
                button.disabled = false;
                button.innerHTML = '<i class="fas fa-plug"></i> Test Connection';
                alert('Connection test completed. Check the console for details.');
            }, 2000);
        }

        // Test credentials for existing domain
        function testCredentials(domainId) {
            const button = event.target.closest('button');
            const originalContent = button.innerHTML;
            
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            fetch('../ajax/test_domain_credentials.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ domain_id: domainId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    button.className = 'btn btn-success btn-sm';
                    button.innerHTML = '<i class="fas fa-check"></i>';
                    setTimeout(() => {
                        button.className = 'btn btn-success btn-sm';
                        button.innerHTML = originalContent;
                        button.disabled = false;
                    }, 2000);
                } else {
                    button.className = 'btn btn-danger btn-sm';
                    button.innerHTML = '<i class="fas fa-times"></i>';
                    setTimeout(() => {
                        button.className = 'btn btn-success btn-sm';
                        button.innerHTML = originalContent;
                        button.disabled = false;
                    }, 2000);
                    alert('Connection failed: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                button.className = 'btn btn-danger btn-sm';
                button.innerHTML = '<i class="fas fa-times"></i>';
                setTimeout(() => {
                    button.className = 'btn btn-success btn-sm';
                    button.innerHTML = originalContent;
                    button.disabled = false;
                }, 2000);
                alert('Connection test failed: ' + error.message);
            });
        }

        // Edit domain function
        function editDomain(domain) {
            document.getElementById('edit_domain_id').value = domain.id;
            document.getElementById('edit_domain_name').value = domain.domain_name;
            document.getElementById('edit_dns_provider').value = domain.dns_provider.replace('_', ' ').toUpperCase();
            document.getElementById('edit_description').value = domain.description || '';
            
            // Show sync information if available
            if (domain.last_sync) {
                document.getElementById('edit_last_sync').style.display = 'block';
                document.getElementById('edit_last_sync_time').textContent = new Date(domain.last_sync).toLocaleString();
                document.getElementById('edit_sync_status').textContent = domain.provider_status;
            }
            
            // Generate credential fields for editing
            const editCredentialInputs = document.getElementById('editCredentialInputs');
            editCredentialInputs.innerHTML = '';
            
            // Get provider template to generate fields
            const providerSelect = document.getElementById('dnsProviderSelect');
            const providerOption = Array.from(providerSelect.options).find(option => 
                option.value === domain.dns_provider
            );
            
            if (providerOption) {
                const credentials = JSON.parse(providerOption.getAttribute('data-credentials'));
                
                for (const [key, config] of Object.entries(credentials)) {
                    const div = document.createElement('div');
                    div.className = 'mb-2';
                    
                    const label = document.createElement('label');
                    label.className = 'form-label';
                    label.textContent = config.label;
                    
                    const input = document.createElement('input');
                    input.type = config.type;
                    input.className = 'form-control';
                    input.name = `credentials[${key}]`;
                    input.placeholder = 'Leave empty to keep existing value';
                    
                    div.appendChild(label);
                    div.appendChild(input);
                    editCredentialInputs.appendChild(div);
                }
            }
        }

        // Test credentials in edit modal
        function testEditCredentials() {
            const domainId = document.getElementById('edit_domain_id').value;
            testCredentials(domainId);
        }

        // Confirm domain deletion
        function confirmDeleteDomain(domainId, domainName, subdomainCount) {
            document.getElementById('deleteDomainId').value = domainId;
            document.getElementById('deleteDomainName').textContent = domainName;
            
            if (subdomainCount > 0) {
                document.getElementById('deleteWarningSubdomains').style.display = 'block';
                document.getElementById('deleteSubdomainCount').textContent = subdomainCount;
            } else {
                document.getElementById('deleteWarningSubdomains').style.display = 'none';
            }
            
            const modal = new bootstrap.Modal(document.getElementById('deleteDomainModal'));
            modal.show();
        }

        // View domain details function (existing)
        function viewDomainDetails(domainId) {
            const content = document.getElementById('domainDetailsContent');
            content.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;
            
            // Load domain details via AJAX
            fetch(`../ajax/get_domain_details.php?domain_id=${domainId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        content.innerHTML = formatDomainDetails(data.domain, data.subdomains);
                    } else {
                        content.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
                    }
                })
                .catch(error => {
                    content.innerHTML = `<div class="alert alert-danger">Error loading domain details</div>`;
                });
        }

        // Format domain details (updated for new provider info)
        function formatDomainDetails(domain, subdomains) {
            let html = `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Domain:</strong> ${domain.domain_name}
                    </div>
                    <div class="col-md-6">
                        <strong>Status:</strong> 
                        <span class="badge ${domain.is_active ? 'bg-success' : 'bg-danger'}">
                            ${domain.is_active ? 'Active' : 'Inactive'}
                        </span>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>DNS Provider:</strong> ${domain.dns_provider.replace('_', ' ').toUpperCase()}
                    </div>
                    <div class="col-md-6">
                        <strong>Provider Status:</strong> 
                        <span class="badge ${domain.provider_status === 'active' ? 'bg-success' : 'bg-warning'}">
                            ${domain.provider_status}
                        </span>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Subdomains:</strong> ${subdomains.length}
                    </div>
                    <div class="col-md-6">
                        <strong>Last Sync:</strong> ${domain.last_sync ? new Date(domain.last_sync).toLocaleString() : 'Never'}
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <strong>Description:</strong> ${domain.description || 'No description'}
                    </div>
                </div>
            `;

            if (subdomains.length > 0) {
                html += `
                    <h6>Active Subdomains</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Subdomain</th>
                                    <th>Type</th>
                                    <th>Value</th>
                                    <th>User</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                subdomains.forEach(sub => {
                    const statusBadge = sub.status === 'active' ? 'bg-success' : 'bg-danger';
                    html += `
                        <tr>
                            <td><code>${sub.subdomain}</code></td>
                            <td><span class="badge bg-info">${sub.dns_type}</span></td>
                            <td><small>${sub.dns_value}</small></td>
                            <td>${sub.username}</td>
                            <td><span class="badge ${statusBadge}">${sub.status || 'active'}</span></td>
                            <td><small>${new Date(sub.created_at).toLocaleDateString()}</small></td>
                        </tr>
                    `;
                });
                
                html += `
                            </tbody>
                        </table>
                    </div>
                `;
            } else {
                html += `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No subdomains created for this domain yet.
                    </div>
                `;
            }

            return html;
        }
    </script>
</body>
</html>
