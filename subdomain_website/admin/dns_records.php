<?php
/**
 * Admin DNS Records Management
 */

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

$allowedRecordTypes = getAllowedDnsRecordTypes();
$allowedRecordTypes = array_values(array_unique(array_map('strtoupper', $allowedRecordTypes)));
$dnsRecordTypeLabels = [
    'A' => 'A (IPv4)',
    'AAAA' => 'AAAA (IPv6)',
    'CNAME' => 'CNAME (Alias)',
    'REDIRECT' => 'REDIRECT (URL Forwarding)',
    'TXT' => 'TXT',
    'MX' => 'MX',
    'NS' => 'NS',
    'SRV' => 'SRV',
];

function loadDomainProvider($domainId) {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM available_domains WHERE id = ?');
    $stmt->execute([$domainId]);
    $domain = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$domain) {
        throw new Exception('Domain not found');
    }

    $credentials = json_decode($domain['provider_credentials'] ?? '[]', true) ?? [];
    $provider = DNSProviderFactory::create(
        $domain['dns_provider'],
        $credentials,
        $domain['domain_name'],
        $domain['id']
    );

    return [$domain, $provider];
}

function normalizeRecordNameForDisplay($name) {
    return $name === '' ? '@' : $name;
}

function formatIntervalForDisplay(int $seconds): string
{
    $seconds = abs($seconds);

    if ($seconds < 60) {
        return $seconds . 's';
    }

    if ($seconds < 3600) {
        $minutes = (int) floor($seconds / 60);
        $remaining = $seconds % 60;

        return $remaining > 0 ? $minutes . 'm ' . $remaining . 's' : $minutes . 'm';
    }

    if ($seconds < 86400) {
        $hours = (int) floor($seconds / 3600);
        $minutes = (int) floor(($seconds % 3600) / 60);

        return $minutes > 0 ? $hours . 'h ' . $minutes . 'm' : $hours . 'h';
    }

    $days = (int) floor($seconds / 86400);
    $hours = (int) floor(($seconds % 86400) / 3600);

    return $hours > 0 ? $days . 'd ' . $hours . 'h' : $days . 'd';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $domainId = isset($_POST['domain_id']) ? (int) $_POST['domain_id'] : 0;

    try {
        [$domainInfo, $provider] = loadDomainProvider($domainId);
        $redirectUrl = 'dns_records.php';

        switch ($action) {
            case 'create_record':
                $name = trim($_POST['record_name'] ?? '');
                $type = strtoupper(trim($_POST['record_type'] ?? ''));
                $content = trim($_POST['record_content'] ?? '');
                $ttl = isset($_POST['record_ttl']) ? (int) $_POST['record_ttl'] : 3600;

                if ($name === '@') {
                    $name = '';
                }

                if (!in_array($type, $allowedRecordTypes, true)) {
                    showMessage('Invalid record type. Allowed: ' . implode(', ', $allowedRecordTypes), 'error');
                    redirect($redirectUrl);
                }

                if (!validateTTL($ttl)) {
                    showMessage('TTL must be between 60 and 86400 seconds.', 'error');
                    redirect($redirectUrl);
                }

                $result = $provider->createRecord($name, $type, $content, $ttl);
                if ($result['success']) {
                    refreshDnsCacheForDomain($domainId, function () use ($provider) {
                        return $provider->listRecords();
                    });
                    showMessage('DNS record created successfully.', 'success');
                } else {
                    $error = $result['error'] ?? 'Failed to create DNS record.';
                    showMessage($error, 'error');
                }
                redirect($redirectUrl);
                break;

            case 'update_record':
                $recordId = $_POST['record_id'] ?? '';
                $name = trim($_POST['record_name'] ?? '');
                $type = strtoupper(trim($_POST['record_type'] ?? ''));
                $content = trim($_POST['record_content'] ?? '');
                $ttl = isset($_POST['record_ttl']) ? (int) $_POST['record_ttl'] : 3600;

                if ($name === '@') {
                    $name = '';
                }

                if (!in_array($type, $allowedRecordTypes, true)) {
                    showMessage('Invalid record type. Allowed: ' . implode(', ', $allowedRecordTypes), 'error');
                    redirect($redirectUrl);
                }

                if (!validateTTL($ttl)) {
                    showMessage('TTL must be between 60 and 86400 seconds.', 'error');
                    redirect($redirectUrl);
                }

                $result = $provider->updateRecord($recordId, $name, $type, $content, $ttl);
                if ($result['success']) {
                    refreshDnsCacheForDomain($domainId, function () use ($provider) {
                        return $provider->listRecords();
                    });
                    showMessage('DNS record updated successfully.', 'success');
                } else {
                    $error = $result['error'] ?? 'Failed to update DNS record.';
                    showMessage($error, 'error');
                }
                redirect($redirectUrl);
                break;

            case 'delete_record':
                $recordId = $_POST['record_id'] ?? '';
                $result = $provider->deleteRecord($recordId);
                if ($result['success']) {
                    refreshDnsCacheForDomain($domainId, function () use ($provider) {
                        return $provider->listRecords();
                    });
                    showMessage('DNS record deleted successfully.', 'success');
                } else {
                    $error = $result['error'] ?? 'Failed to delete DNS record.';
                    showMessage($error, 'error');
                }
                redirect($redirectUrl);
                break;

            case 'refresh_cache':
                try {
                    refreshDnsRecordCache($domainId, function () use ($provider) {
                        return $provider->listRecords();
                    });
                    showMessage('DNS cache refreshed for ' . ($domainInfo['domain_name'] ?? 'domain'), 'success');
                } catch (Exception $cacheException) {
                    showMessage('Failed to refresh DNS cache: ' . $cacheException->getMessage(), 'error');
                }
                redirect($redirectUrl);
                break;
        }
    } catch (Exception $e) {
        showMessage('Error: ' . $e->getMessage(), 'error');
        redirect('dns_records.php');
    }
}

$domains = getAllDomainsWithProvider();
$recordsByDomain = [];

foreach ($domains as $domain) {
    try {
        $credentials = json_decode($domain['provider_credentials'] ?? '[]', true) ?? [];
        $provider = DNSProviderFactory::create(
            $domain['dns_provider'],
            $credentials,
            $domain['domain_name'],
            $domain['id']
        );
        $servedFromCache = false;
        $records = fetchDnsRecordsWithCache((int) $domain['id'], function () use ($provider) {
            return $provider->listRecords();
        }, null, $servedFromCache, true);
        $cacheMeta = fetchDnsRecordCacheEntry((int) $domain['id']);
        $recordsByDomain[$domain['id']] = [
            'records' => $records,
            'error' => null,
            'cache' => $cacheMeta,
            'served_from_cache' => $servedFromCache,
        ];
    } catch (Exception $e) {
        $cacheMeta = fetchDnsRecordCacheEntry((int) $domain['id']);
        $recordsByDomain[$domain['id']] = [
            'records' => $cacheMeta['records'] ?? [],
            'error' => $e->getMessage(),
            'cache' => $cacheMeta,
            'served_from_cache' => !empty($cacheMeta['records'] ?? []),
        ];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DNS Records - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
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
        .card.shadow {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08) !important;
        }
        .card-header {
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .record-table td, .record-table th {
            vertical-align: middle;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 admin-sidebar p-0">
            <?= renderAdminSidebar('dns_records'); ?>
        </div>
        <div class="col-md-9 col-lg-10 admin-content">
            <div class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-database"></i> DNS Records</h1>
                    <div class="text-muted">
                        <i class="fas fa-clock"></i> Updated <?= date('Y-m-d H:i:s') ?>
                    </div>
                </div>

                <?php displayMessage(); ?>

                <?php if (empty($domains)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No domains are configured yet. Add a domain to begin managing DNS records.
                    </div>
                <?php endif; ?>

                <?php foreach ($domains as $domain): ?>
                    <?php
                        $domainRecords = $recordsByDomain[$domain['id']] ?? ['records' => [], 'error' => '', 'cache' => null];
                        $cacheInfo = $domainRecords['cache'] ?? null;
                        $cacheTimestamp = null;
                        if (is_array($cacheInfo)) {
                            $cacheTimestamp = $cacheInfo['last_refreshed'] ?? $cacheInfo['cached_at'] ?? null;
                        }
                        $cacheServed = !empty($domainRecords['served_from_cache']);
                        $cacheReference = $cacheTimestamp ? strtotime($cacheTimestamp) : null;
                        $cacheAgeSeconds = $cacheReference ? time() - $cacheReference : null;
                        $cacheBadgeClass = $cacheServed
                            ? 'bg-success'
                            : 'bg-light text-primary';
                        $cacheBadgeLabel = $cacheServed ? 'Cached' : 'Live fetch';
                        $cacheTimingNote = '';
                        if ($cacheReference && $cacheAgeSeconds !== null && $cacheAgeSeconds >= 0) {
                            if ($cacheAgeSeconds < 5) {
                                $cacheTimingNote = $cacheServed
                                    ? 'Cached moments ago'
                                    : 'Cache refreshed moments ago';
                            } else {
                                $descriptor = $cacheServed ? 'Cached copy refreshed ' : 'Cached copy updated ';
                                $cacheTimingNote = $descriptor . formatIntervalForDisplay($cacheAgeSeconds) . ' ago';
                            }
                        }
                    ?>
                    <div class="card shadow mb-4">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0">
                                    <i class="fas fa-globe"></i> <?= htmlspecialchars($domain['domain_name']) ?>
                                    <span class="badge bg-light text-primary ms-2 text-uppercase">
                                        <?= htmlspecialchars(str_replace('_', ' ', $domain['dns_provider'])) ?>
                                    </span>
                                </h5>
                                <small class="text-white-50">Provider status: <?= htmlspecialchars($domain['provider_status']) ?></small><br>
                                <small class="text-white-50">Cache updated: <?= $cacheTimestamp ? date('M d, Y H:i', strtotime($cacheTimestamp)) : 'Not cached yet' ?></small>
                                <div class="mt-2 d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge <?= htmlspecialchars($cacheBadgeClass) ?>"><?= htmlspecialchars($cacheBadgeLabel) ?></span>
                                    <?php if ($cacheTimingNote): ?>
                                        <small class="text-white-50"><?= htmlspecialchars($cacheTimingNote) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="refresh_cache">
                                    <input type="hidden" name="domain_id" value="<?= $domain['id'] ?>">
                                    <button type="submit" class="btn btn-outline-light btn-sm">
                                        <i class="fas fa-sync-alt"></i> Refresh Cache
                                    </button>
                                </form>
                                <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addRecordModal<?= $domain['id'] ?>">
                                    <i class="fas fa-plus"></i> Add Record
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($domainRecords['error'])): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($domainRecords['error']) ?>
                                </div>
                                <?php if (!empty($domainRecords['records'])): ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-history me-2"></i>Showing cached records due to provider error.
                                    </div>
                                <?php endif; ?>
                            <?php elseif ($cacheServed): ?>
                                <div class="alert alert-secondary">
                                    <i class="fas fa-database me-2"></i>Records loaded from cache to speed up management.
                                </div>
                            <?php endif; ?>

                            <?php if (empty($domainRecords['records'])): ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="fas fa-database fa-2x mb-3"></i>
                                    <p class="mb-0">No DNS records were found for this domain.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover record-table">
                                        <thead class="table-light">
                                        <tr>
                                            <th>Name</th>
                                            <th>Type</th>
                                            <th>Content</th>
                                            <th>TTL</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($domainRecords['records'] as $index => $record): ?>
                                            <?php
                                                $recordType = strtoupper((string) ($record['type'] ?? ''));
                                                $recordTypeLabel = $dnsRecordTypeLabels[$recordType] ?? $recordType;
                                            ?>
                                            <tr>
                                                <td><span class="badge bg-secondary"><?= htmlspecialchars(normalizeRecordNameForDisplay($record['name'] ?? '')) ?></span></td>
                                                <td><span class="badge bg-info text-dark"><?= htmlspecialchars($recordTypeLabel) ?></span></td>
                                                <td><?= htmlspecialchars($record['content'] ?? '') ?></td>
                                                <td><?= htmlspecialchars($record['ttl'] ?? '') ?></td>
                                                <td class="text-end">
                                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editRecordModal<?= $domain['id'] ?>_<?= $index ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this DNS record?');">
                                                        <input type="hidden" name="action" value="delete_record">
                                                        <input type="hidden" name="domain_id" value="<?= $domain['id'] ?>">
                                                        <input type="hidden" name="record_id" value="<?= htmlspecialchars($record['id'] ?? '') ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>

                                            <div class="modal fade" id="editRecordModal<?= $domain['id'] ?>_<?= $index ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form method="POST">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Edit DNS Record</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <input type="hidden" name="action" value="update_record">
                                                                <input type="hidden" name="domain_id" value="<?= $domain['id'] ?>">
                                                                <input type="hidden" name="record_id" value="<?= htmlspecialchars($record['id'] ?? '') ?>">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Name</label>
                                                                    <input type="text" class="form-control" name="record_name" value="<?= htmlspecialchars(normalizeRecordNameForDisplay($record['name'] ?? '')) ?>" placeholder="@ for root">
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Type</label>
                                                                    <?php
                                                                        $modalRecordTypes = $allowedRecordTypes;
                                                                        if ($recordType !== '' && !in_array($recordType, $modalRecordTypes, true)) {
                                                                            $modalRecordTypes[] = $recordType;
                                                                        }
                                                                    ?>
                                                                    <select class="form-select" name="record_type" required>
                                                                        <?php foreach ($modalRecordTypes as $typeOption): ?>
                                                                            <option value="<?= htmlspecialchars($typeOption) ?>" <?= $recordType === $typeOption ? 'selected' : '' ?>>
                                                                                <?= htmlspecialchars($dnsRecordTypeLabels[$typeOption] ?? $typeOption) ?>
                                                                            </option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Content</label>
                                                                    <input type="text" class="form-control" name="record_content" value="<?= htmlspecialchars($record['content'] ?? '') ?>" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">TTL</label>
                                                                    <input type="number" class="form-control" name="record_ttl" value="<?= htmlspecialchars($record['ttl'] ?? 3600) ?>" min="60" max="86400" required>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" class="btn btn-primary">Save Changes</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="modal fade" id="addRecordModal<?= $domain['id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Add DNS Record</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="action" value="create_record">
                                        <input type="hidden" name="domain_id" value="<?= $domain['id'] ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Name</label>
                                            <input type="text" class="form-control" name="record_name" placeholder="@ for root">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Type</label>
                                            <select class="form-select" name="record_type" required>
                                                <?php foreach ($allowedRecordTypes as $typeOption): ?>
                                                    <option value="<?= htmlspecialchars($typeOption) ?>">
                                                        <?= htmlspecialchars($dnsRecordTypeLabels[$typeOption] ?? $typeOption) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Content</label>
                                            <input type="text" class="form-control" name="record_content" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">TTL</label>
                                            <input type="number" class="form-control" name="record_ttl" value="3600" min="60" max="86400" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Create Record</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
