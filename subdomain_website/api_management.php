<?php
/**
 * API Key Management Page
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once 'config.php';
}

require_once 'includes/functions.php';
require_once 'includes/api_functions.php';
require_once 'includes/enhanced_functions.php';

startSession();

if (!isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'API Management';

if (isUserPanelLockedByInstaller()) {
    include 'maintenance.php';
    exit;
}

$user = getCurrentUser();
$defaultExpiry = getSystemSetting('api_key_default_expiry', 'forever');
$expiryOptions = [
    '1_day' => '1 Day',
    '1_month' => '1 Month',
    '6_months' => '6 Months',
    '1_year' => '1 Year',
    'forever' => 'Never Expires',
];
$newApiSecret = null;
$newSecretHint = null;
$newApiExpiry = null;

// Handle form submissions
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_key':
                $keyName = sanitizeInput($_POST['key_name']);
                $expiryChoice = $_POST['expiry'] ?? $defaultExpiry;
                if (!array_key_exists($expiryChoice, $expiryOptions)) {
                    $expiryChoice = $defaultExpiry;
                }
                if (empty($keyName)) {
                    showMessage('Key name is required', 'error');
                } else {
                    $result = createApiKey($user['id'], $keyName, $expiryChoice);
                    if ($result['success']) {
                        showMessage($result['message'], 'success');
                        $newApiKey = $result['api_key'];
                        $newApiSecret = $result['secret_key'];
                        $newSecretHint = $result['secret_hint'];
                        $newApiExpiry = $result['expires_at'];
                    } else {
                        showMessage($result['message'], 'error');
                    }
                }
                break;
                
            case 'revoke_key':
                $keyId = intval($_POST['key_id']);
                $result = revokeApiKey($user['id'], $keyId);
                showMessage($result['message'], $result['success'] ? 'success' : 'error');
                break;
        }
    }
}

$apiKeys = getUserApiKeys($user['id']);
$hasActiveKey = false;
foreach ($apiKeys as $apiKeyRow) {
    if (!empty($apiKeyRow['is_active']) && empty($apiKeyRow['is_expired'])) {
        $hasActiveKey = true;
        break;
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
    <link href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.24.1/themes/prism.min.css" rel="stylesheet">
    <style>
        .api-key-display {
            background: #f8f9fa;
            border: 2px dashed #28a745;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            text-align: center;
        }
        .api-key-value {
            font-family: 'Courier New', monospace;
            font-size: 14px;
            color: #28a745;
            word-break: break-all;
            background: white;
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #28a745;
        }
        .api-secret-value {
            background: #212529;
            color: #f8f9fa;
            border-color: #212529;
        }
        .code-example {
            background: #f8f9fa;
            border-left: 4px solid #007bff;
            padding: 15px;
            margin: 15px 0;
        }
        .endpoint-card {
            border-left: 4px solid #28a745;
        }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-server"></i> <?= htmlspecialchars(getSiteDisplayName()) ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php displayMessage(); ?>

        <div class="row">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="fas fa-key"></i> API Key Management</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($newApiKey)): ?>
                            <div class="api-key-display">
                                <h5 class="text-success"><i class="fas fa-check-circle"></i> API Credentials Generated</h5>
                                <p class="mb-3"><strong>⚠️ IMPORTANT:</strong> The secret is only shown once. Store both values in a secure password manager.</p>
                                <div class="row g-3 align-items-start">
                                    <div class="col-md-6">
                                        <h6 class="text-uppercase text-muted">API Key</h6>
                                        <div class="api-key-value" id="newApiKey"><?= htmlspecialchars($newApiKey) ?></div>
                                        <div class="mt-2 d-flex gap-2 flex-wrap">
                                            <button type="button" class="btn btn-success btn-sm" onclick="copyToClipboard('newApiKey')">
                                                <i class="fas fa-copy"></i> Copy Key
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="text-uppercase text-muted">Secret Key <span class="badge bg-warning text-dark">Shown Once</span></h6>
                                        <div class="api-key-value api-secret-value" id="newApiSecret"><?= htmlspecialchars($newApiSecret) ?></div>
                                        <div class="mt-2 d-flex gap-2 flex-wrap">
                                            <button type="button" class="btn btn-dark btn-sm" onclick="copyToClipboard('newApiSecret')">
                                                <i class="fas fa-copy"></i> Copy Secret
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-3 d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-info btn-sm" onclick="downloadApiKey('<?= htmlspecialchars($newApiKey) ?>', '<?= htmlspecialchars($newApiSecret) ?>')">
                                        <i class="fas fa-download"></i> Download Credentials
                                    </button>
                                    <?php if ($newApiExpiry): ?>
                                        <span class="badge bg-secondary align-self-center">
                                            Expires <?= date('M j, Y H:i', strtotime($newApiExpiry)) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary align-self-center">Never Expires</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($apiKeys) || !array_filter($apiKeys, fn($key) => $key['is_active'])): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-key fa-3x text-muted mb-3"></i>
                                <h5>No Active API Keys</h5>
                                <p class="text-muted">Create an API key to start using the DNS management API</p>
                            </div>
                        <?php endif; ?>

                        <!-- Create API Key Form -->
                        <form method="POST" class="mb-4">
                            <input type="hidden" name="action" value="create_key">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-6">
                                    <label class="form-label">Key Name</label>
                                    <input type="text" class="form-control" name="key_name"
                                           placeholder="e.g., My App API Key" required>
                                    <div class="form-text">Give your API key a descriptive name to identify its purpose.</div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Expiration</label>
                                    <select class="form-select" name="expiry">
                                        <?php foreach ($expiryOptions as $value => $label): ?>
                                            <option value="<?= $value ?>" <?= $value === $defaultExpiry ? 'selected' : '' ?>><?= $label ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">Auto-disable keys after the selected duration.</div>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary d-block w-100"
                                            <?= $hasActiveKey ? 'disabled' : '' ?>>
                                        <i class="fas fa-plus"></i> Create API Key
                                    </button>
                                    <?php if ($hasActiveKey): ?>
                                        <div class="form-text text-danger">Revoke or let your current key expire before creating a new one.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="form-text mt-2">A secret key is generated alongside your API key and is required for authentication.</div>
                        </form>

                        <!-- Existing API Keys -->
                        <?php if (!empty($apiKeys)): ?>
                            <h6>Your API Keys</h6>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Key Name</th>
                                            <th>Secret Hint</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Expires</th>
                                            <th>Last Used</th>
                                            <th>Usage Count</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($apiKeys as $key): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= htmlspecialchars($key['key_name']) ?></strong>
                                                </td>
                                                <td>
                                                    <?= $key['secret_key_hint'] ? 'Ends with ' . htmlspecialchars($key['secret_key_hint']) : '<span class="text-muted">n/a</span>' ?>
                                                </td>
                                                <td>
                                                    <?php if (!$key['is_active']): ?>
                                                        <span class="badge bg-danger">Revoked</span>
                                                    <?php elseif (!empty($key['is_expired'])): ?>
                                                        <span class="badge bg-secondary">Expired</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= date('M j, Y', strtotime($key['created_at'])) ?></td>
                                                <td>
                                                    <?php if ($key['expires_at']): ?>
                                                        <?= date('M j, Y H:i', strtotime($key['expires_at'])) ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Never</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?= $key['last_used'] ? date('M j, Y H:i', strtotime($key['last_used'])) : 'Never' ?>
                                                </td>
                                                <td><?= number_format($key['usage_count']) ?></td>
                                                <td>
                                                    <?php if ($key['is_active']): ?>
                                                        <form method="POST" style="display: inline;"
                                                              onsubmit="return confirm('Are you sure you want to revoke this API key? This action cannot be undone.')">
                                                            <input type="hidden" name="action" value="revoke_key">
                                                            <input type="hidden" name="key_id" value="<?= $key['id'] ?>">
                                                            <button type="submit" class="btn btn-danger btn-sm">
                                                                <i class="fas fa-times"></i> Revoke
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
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

            <div class="col-md-4">
                <div class="card shadow">
                    <div class="card-header bg-info text-white">
                        <h6><i class="fas fa-info-circle"></i> API Information</h6>
                    </div>
                    <div class="card-body">
                        <h6>Base URL</h6>
                        <div class="code-example">
                            <code><?= (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) ?>/api/</code>
                        </div>

                        <h6>Authentication</h6>
                        <p class="small">Include both the API key and secret in your request headers:</p>
                        <div class="code-example">
                            <code>
X-API-Key: your_api_key_here<br>
X-API-Secret: your_api_secret_here
                            </code>
                        </div>

                        <h6>Rate Limits</h6>
                        <ul class="small">
                            <li>100 requests per hour per key</li>
                            <li>10 requests per minute per key</li>
                        </ul>

                        <h6>Security Notes</h6>
                        <ul class="small">
                            <li>Keep your API key secure</li>
                            <li>Only one active key per account</li>
                            <li>Revoke compromised keys immediately</li>
                            <li>Use HTTPS for all API requests</li>
                        </ul>
                    </div>
                </div>

                <div class="card shadow mt-3">
                    <div class="card-header bg-success text-white">
                        <h6><i class="fas fa-code"></i> Quick Examples</h6>
                    </div>
                    <div class="card-body">
                        <h6>List Subdomains</h6>
                        <div class="code-example">
                            <pre><code class="language-bash">curl -X GET \
  <?= (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) ?>/api/subdomains \
  -H "X-API-Key: your_api_key" \
  -H "X-API-Secret: your_api_secret"</code></pre>
                        </div>

                        <h6>Create Subdomain</h6>
                        <div class="code-example">
                            <pre><code class="language-bash">curl -X POST \
  <?= (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) ?>/api/subdomains \
  -H "X-API-Key: your_api_key" \
  -H "X-API-Secret: your_api_secret" \
  -H "Content-Type: application/json" \
  -d '{
    "subdomain": "test",
    "dns_type": "A",
    "dns_value": "192.168.1.1",
    "domain_id": 1,
    "ttl": 3600
  }'</code></pre>
                        </div>

                        <a href="#" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#apiDocsModal">
                            <i class="fas fa-book"></i> Full API Documentation
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- API Documentation Modal -->
    <div class="modal fade" id="apiDocsModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">API Documentation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="alert alert-warning">
                                <i class="fas fa-lock me-2"></i>
                                All requests must include both <code>X-API-Key</code> and <code>X-API-Secret</code> headers. Secrets cannot be retrieved after creation.
                            </div>

                            <!-- Subdomains Endpoints -->
                            <div class="card endpoint-card mb-3">
                                <div class="card-header">
                                    <h6><i class="fas fa-globe"></i> Subdomains Management</h6>
                                </div>
                                <div class="card-body">
                                    <h6>GET /api/subdomains</h6>
                                    <p class="small">List all your subdomains</p>
                                    
                                    <h6>GET /api/subdomains/{id}</h6>
                                    <p class="small">Get specific subdomain details</p>
                                    
                                    <h6>POST /api/subdomains</h6>
                                    <p class="small">Create a new subdomain</p>
                                    <div class="code-example">
                                        <code>
{<br>
  &nbsp;&nbsp;"subdomain": "test",<br>
  &nbsp;&nbsp;"dns_type": "A|AAAA|CNAME|REDIRECT",<br>
  &nbsp;&nbsp;"dns_value": "192.168.1.1",<br>
  &nbsp;&nbsp;"domain_id": 1,<br>
  &nbsp;&nbsp;"ttl": 3600<br>
}
                                        </code>
                                    </div>
                                    
                                    <h6>PUT /api/subdomains/{id}</h6>
                                    <p class="small">Update an existing subdomain</p>
                                    
                                    <h6>DELETE /api/subdomains/{id}</h6>
                                    <p class="small">Delete a subdomain</p>
                                </div>
                            </div>

                            <!-- Domains Endpoints -->
                            <div class="card endpoint-card mb-3">
                                <div class="card-header">
                                    <h6><i class="fas fa-list"></i> Available Domains</h6>
                                </div>
                                <div class="card-body">
                                    <h6>GET /api/domains</h6>
                                    <p class="small">List all available domains you can use</p>
                                </div>
                            </div>

                            <!-- Health Endpoints -->
                            <div class="card endpoint-card mb-3">
                                <div class="card-header">
                                    <h6><i class="fas fa-heartbeat"></i> Health Check</h6>
                                </div>
                                <div class="card-body">
                                    <h6>GET /api/health</h6>
                                    <p class="small">Check API health and authentication</p>
                                </div>
                            </div>

                            <!-- Response Formats -->
                            <div class="card mb-3" style="border-left: 4px solid #ffc107;">
                                <div class="card-header">
                                    <h6><i class="fas fa-file-code"></i> Response Format</h6>
                                </div>
                                <div class="card-body">
                                    <h6>Success Response</h6>
                                    <div class="code-example">
                                        <code>
{<br>
  &nbsp;&nbsp;"success": true,<br>
  &nbsp;&nbsp;"message": "Operation completed",<br>
  &nbsp;&nbsp;"data": {...},<br>
  &nbsp;&nbsp;"processing_time": "45.2ms"<br>
}
                                        </code>
                                    </div>
                                    
                                    <h6>Error Response</h6>
                                    <div class="code-example">
                                        <code>
{<br>
  &nbsp;&nbsp;"error": "Error description",<br>
  &nbsp;&nbsp;"processing_time": "12.1ms"<br>
}
                                        </code>
                                    </div>
                                </div>
                            </div>

                            <!-- Limitations -->
                            <div class="card" style="border-left: 4px solid #dc3545;">
                                <div class="card-header">
                                    <h6><i class="fas fa-exclamation-triangle"></i> Limitations</h6>
                                </div>
                                <div class="card-body">
                                    <ul>
                                        <li>Maximum 3 subdomains per account</li>
                                        <li>Maximum 3 DNS records per domain</li>
                                        <li>Allowed DNS types: A, AAAA, CNAME, REDIRECT</li>
                                        <li>Rate limited: 100 requests/hour, 10 requests/minute</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.24.1/components/prism-core.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.24.1/plugins/autoloader/prism-autoloader.min.js"></script>
    
    <script>
        function copyToClipboard(elementId) {
            const element = document.getElementById(elementId);
            const text = element.textContent;

            navigator.clipboard.writeText(text).then(function() {
                // Show success feedback
                const btn = event.target.closest('button');
                const originalText = btn.innerHTML;
                const originalClass = btn.className;
                btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
                btn.classList.add('btn-secondary');

                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.className = originalClass;
                }, 2000);
            });
        }

        function downloadApiKey(apiKey, secretKey = null) {
            const element = document.createElement('a');
            let content = `API Key: ${apiKey}\n`;
            if (secretKey) {
                content += `Secret Key: ${secretKey}\n`;
            }
            content += '\nIMPORTANT: Store these credentials securely. The secret key cannot be retrieved once you leave this page.';
            const file = new Blob([content], {type: 'text/plain'});
            element.href = URL.createObjectURL(file);
            element.download = 'api-key.txt';
            document.body.appendChild(element);
            element.click();
            document.body.removeChild(element);
        }
    </script>
</body>
</html>
