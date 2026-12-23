<?php
/**
 * Manage blocked subdomain patterns.
 */

if (!defined('DOMAIN')) {
    require_once '../config.php';
}

require_once '../includes/functions.php';
require_once '../includes/enhanced_functions.php';
require_once __DIR__ . '/includes/admin_nav.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$pdo = getDB();
$adminId = (int) ($_SESSION['user_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'add_pattern':
            $pattern = trim((string) ($_POST['pattern'] ?? ''));
            $patternType = $_POST['pattern_type'] ?? 'wildcard';
            $scope = $_POST['scope'] ?? 'global';
            $reason = trim((string) ($_POST['reason'] ?? ''));
            $domainId = $scope === 'global' ? null : (int) $scope;

            $result = addBlockedSubdomainPattern($pattern, $domainId, $reason, $adminId, $patternType);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            redirect('banned_subdomains.php');
            break;

        case 'update_pattern':
            $patternId = (int) ($_POST['pattern_id'] ?? 0);
            $pattern = trim((string) ($_POST['pattern'] ?? ''));
            $patternType = $_POST['pattern_type'] ?? 'wildcard';
            $scope = $_POST['scope'] ?? 'global';
            $reason = trim((string) ($_POST['reason'] ?? ''));
            $domainId = $scope === 'global' ? null : (int) $scope;

            $result = updateBlockedSubdomainPattern($patternId, $pattern, $domainId, $reason, $adminId, $patternType);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            redirect('banned_subdomains.php');
            break;

        case 'toggle_pattern':
            $patternId = (int) ($_POST['pattern_id'] ?? 0);
            $isActive = ($_POST['is_active'] ?? '0') === '1';
            $result = setBlockedSubdomainPatternStatus($patternId, $isActive, $adminId);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            redirect('banned_subdomains.php');
            break;

        case 'delete_pattern':
            $patternId = (int) ($_POST['pattern_id'] ?? 0);
            $result = deleteBlockedSubdomainPattern($patternId, $adminId);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            redirect('banned_subdomains.php');
            break;
    }
}

$blockedPatterns = getBlockedSubdomainPatternsForAdmin();
$rootDomains = getAllRootDomains(true);

function formatPatternScope(?string $domainName): string
{
    if (!$domainName) {
        return '<span class="badge bg-info">Global</span>';
    }
    return '<span class="badge bg-secondary">' . htmlspecialchars($domainName) . '</span>';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blocked Subdomain Patterns - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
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
        .nav-link:hover,
        .nav-link.active {
            color: white !important;
            background: rgba(255,255,255,0.2);
            border-radius: 5px;
        }
        .pattern-card {
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            background: white;
        }
        code.pattern-example {
            background: rgba(0,0,0,0.04);
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('blocked_patterns'); ?>
            </div>
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1 class="mb-0"><i class="fas fa-ban"></i> Blocked Subdomain Patterns</h1>
                            <p class="text-muted mb-0">Prevent unwanted subdomain registrations using wildcards, keywords, or regular expressions.</p>
                        </div>
                    </div>

                    <?php displayMessage(); ?>

                    <div class="pattern-card p-4 mb-4">
                        <h5 class="mb-3"><i class="fas fa-plus-circle text-primary"></i> Add Blocked Pattern</h5>
                        <form method="POST" class="row g-3 align-items-end">
                            <input type="hidden" name="action" value="add_pattern">
                            <div class="col-md-4">
                                <label class="form-label" for="pattern">Pattern</label>
                                <input type="text" class="form-control" id="pattern" name="pattern" placeholder="admin*" required>
                                <small class="text-muted">Supports wildcards (<code class="pattern-example">*</code>), contains and regex rules.</small>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="pattern_type">Match Type</label>
                                <select class="form-select" id="pattern_type" name="pattern_type">
                                    <option value="wildcard">Wildcard (admin*)</option>
                                    <option value="literal">Exact Match (admin)</option>
                                    <option value="contains">Contains Keyword</option>
                                    <option value="regex">Regular Expression</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="scope">Scope</label>
                                <select class="form-select" id="scope" name="scope">
                                    <option value="global">All Domains</option>
                                    <?php foreach ($rootDomains as $domain): ?>
                                        <option value="<?= (int) $domain['id'] ?>"><?= htmlspecialchars($domain['domain_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="reason">Reason</label>
                                <input type="text" class="form-control" id="reason" name="reason" placeholder="Optional note">
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add Pattern
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="pattern-card p-4">
                        <h5 class="mb-3"><i class="fas fa-table text-secondary"></i> Current Restrictions</h5>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Pattern</th>
                                        <th>Match Type</th>
                                        <th>Scope</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($blockedPatterns)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                <i class="fas fa-check-circle fa-2x mb-2"></i><br>
                                                No blocked patterns configured yet.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                    <?php foreach ($blockedPatterns as $pattern): ?>
                                        <tr>
                                            <td><code><?= htmlspecialchars($pattern['pattern_display']) ?></code></td>
                                            <td><?= ucfirst($pattern['pattern_type']) ?></td>
                                            <td><?= formatPatternScope($pattern['domain_name']) ?></td>
                                            <td><?= $pattern['reason'] ? htmlspecialchars($pattern['reason']) : '<span class="text-muted">—</span>' ?></td>
                                            <td>
                                                <?php if ($pattern['is_active']): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Disabled</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $pattern['created_at'] ? date('Y-m-d H:i', strtotime($pattern['created_at'])) : '—' ?></td>
                                            <td class="text-end">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="toggle_pattern">
                                                    <input type="hidden" name="pattern_id" value="<?= (int) $pattern['id'] ?>">
                                                    <input type="hidden" name="is_active" value="<?= $pattern['is_active'] ? '0' : '1' ?>">
                                                    <button type="submit" class="btn btn-sm <?= $pattern['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                                        <i class="fas fa-power-off"></i>
                                                    </button>
                                                </form>
                                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editPattern<?= (int) $pattern['id'] ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this blocked pattern?');">
                                                    <input type="hidden" name="action" value="delete_pattern">
                                                    <input type="hidden" name="pattern_id" value="<?= (int) $pattern['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>

                                        <div class="modal fade" id="editPattern<?= (int) $pattern['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form method="POST">
                                                        <input type="hidden" name="action" value="update_pattern">
                                                        <input type="hidden" name="pattern_id" value="<?= (int) $pattern['id'] ?>">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Pattern</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="mb-3">
                                                                <label class="form-label" for="pattern-<?= (int) $pattern['id'] ?>">Pattern</label>
                                                                <input type="text" class="form-control" id="pattern-<?= (int) $pattern['id'] ?>" name="pattern"
                                                                       value="<?= htmlspecialchars($pattern['pattern_display']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label" for="pattern-type-<?= (int) $pattern['id'] ?>">Match Type</label>
                                                                <select class="form-select" id="pattern-type-<?= (int) $pattern['id'] ?>" name="pattern_type">
                                                                    <?php foreach (['wildcard' => 'Wildcard', 'literal' => 'Literal', 'contains' => 'Contains', 'regex' => 'Regex'] as $value => $label): ?>
                                                                        <option value="<?= $value ?>" <?= $pattern['pattern_type'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label" for="scope-<?= (int) $pattern['id'] ?>">Scope</label>
                                                                <select class="form-select" id="scope-<?= (int) $pattern['id'] ?>" name="scope">
                                                                    <option value="global" <?= $pattern['domain_id'] ? '' : 'selected' ?>>All Domains</option>
                                                                    <?php foreach ($rootDomains as $domain): ?>
                                                                        <option value="<?= (int) $domain['id'] ?>" <?= (int) $pattern['domain_id'] === (int) $domain['id'] ? 'selected' : '' ?>><?= htmlspecialchars($domain['domain_name']) ?></option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label" for="reason-<?= (int) $pattern['id'] ?>">Reason</label>
                                                                <input type="text" class="form-control" id="reason-<?= (int) $pattern['id'] ?>" name="reason"
                                                                       value="<?= htmlspecialchars($pattern['reason'] ?? '') ?>" placeholder="Optional note">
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
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
