<?php
/**
 * Banned Subdomain Management - Admin Panel
 */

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

$adminId = (int) $_SESSION['user_id'];
$domains = getAllRootDomains();
$editRecord = null;

if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM blocked_subdomains WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editRecord = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'add':
            $pattern = trim($_POST['pattern'] ?? '');
            $matchType = $_POST['match_type'] ?? 'wildcard';
            $domainId = $_POST['domain_scope'] ?? '';
            $reason = trim($_POST['reason'] ?? '');

            $domainId = $domainId === '' ? null : (int) $domainId;
            $result = addBlockedSubdomainPattern($pattern, $domainId, $reason, $adminId, $matchType);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            if ($result['success']) {
                header('Location: blocked_subdomains.php');
                exit;
            }
            break;

        case 'update':
            $patternId = (int) $_POST['pattern_id'];
            $pattern = trim($_POST['pattern'] ?? '');
            $matchType = $_POST['match_type'] ?? 'wildcard';
            $domainId = $_POST['domain_scope'] ?? '';
            $reason = trim($_POST['reason'] ?? '');

            $domainId = $domainId === '' ? null : (int) $domainId;
            $result = updateBlockedSubdomainPattern($patternId, $pattern, $matchType, $domainId, $reason, $adminId);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            if ($result['success']) {
                header('Location: blocked_subdomains.php');
                exit;
            }
            break;

        case 'toggle':
            $patternId = (int) $_POST['pattern_id'];
            $status = $_POST['target_status'] ?? 'enable';
            $result = setBlockedSubdomainPatternStatus($patternId, $status === 'enable', $adminId);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            if ($result['success']) {
                header('Location: blocked_subdomains.php');
                exit;
            }
            break;

        case 'delete':
            $patternId = (int) $_POST['pattern_id'];
            $result = deleteBlockedSubdomainPattern($patternId, $adminId);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            if ($result['success']) {
                header('Location: blocked_subdomains.php');
                exit;
            }
            break;
    }
}

$blockedPatterns = getBlockedSubdomainPatternsForAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banned Subdomains - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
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
        }
        .nav-link.active {
            color: white !important;
            background: rgba(255,255,255,0.2);
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('blocked_subdomains'); ?>
            </div>
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1 class="mb-0"><i class="fas fa-ban"></i> Banned Subdomains</h1>
                            <p class="text-muted mb-0">Manage wildcard, regex, and keyword filters that block new subdomain registrations.</p>
                        </div>
                        <a href="blocked_subdomains.php" class="btn btn-outline-secondary"><i class="fas fa-sync"></i> Refresh</a>
                    </div>

                    <?php displayMessage(); ?>

                    <div class="row g-4">
                        <div class="col-lg-5">
                            <div class="card shadow-sm">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Add New Filter</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="add">

                                        <div class="mb-3">
                                            <label class="form-label">Pattern</label>
                                            <input type="text" class="form-control" name="pattern" required placeholder="e.g. admin* or ^test[0-9]+$">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Match Type</label>
                                            <select class="form-select" name="match_type">
                                                <option value="wildcard">Wildcard (*.example)</option>
                                                <option value="regex">Regular Expression</option>
                                                <option value="contains">Contains Keyword</option>
                                                <option value="exact">Exact Match</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Scope</label>
                                            <select class="form-select" name="domain_scope">
                                                <option value="">All domains</option>
                                                <?php foreach ($domains as $domain): ?>
                                                    <option value="<?= $domain['id'] ?>"><?= htmlspecialchars($domain['domain_name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="form-text">Choose a specific root domain or apply globally.</div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Reason (optional)</label>
                                            <input type="text" class="form-control" name="reason" placeholder="Internal note">
                                        </div>

                                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Filter</button>
                                    </form>
                                </div>
                            </div>

                            <?php if ($editRecord): ?>
                            <div class="card shadow-sm mt-4">
                                <div class="card-header bg-dark text-white">
                                    <h5 class="mb-0"><i class="fas fa-edit"></i> Edit Filter</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="pattern_id" value="<?= (int) $editRecord['id'] ?>">

                                        <div class="mb-3">
                                            <label class="form-label">Pattern</label>
                                            <input type="text" class="form-control" name="pattern" required value="<?= htmlspecialchars($editRecord['pattern']) ?>">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Match Type</label>
                                            <select class="form-select" name="match_type">
                                                <?php foreach (['wildcard' => 'Wildcard', 'regex' => 'Regex', 'contains' => 'Contains', 'exact' => 'Exact'] as $value => $label): ?>
                                                    <option value="<?= $value ?>" <?= ($editRecord['match_type'] ?? 'wildcard') === $value ? 'selected' : '' ?>><?= $label ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Scope</label>
                                            <select class="form-select" name="domain_scope">
                                                <option value="" <?= $editRecord['domain_id'] === null ? 'selected' : '' ?>>All domains</option>
                                                <?php foreach ($domains as $domain): ?>
                                                    <option value="<?= $domain['id'] ?>" <?= (int) $editRecord['domain_id'] === (int) $domain['id'] ? 'selected' : '' ?>><?= htmlspecialchars($domain['domain_name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Reason</label>
                                            <input type="text" class="form-control" name="reason" value="<?= htmlspecialchars($editRecord['reason'] ?? '') ?>">
                                        </div>

                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-dark"><i class="fas fa-save"></i> Update Filter</button>
                                            <a href="blocked_subdomains.php" class="btn btn-outline-secondary">Cancel</a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="col-lg-7">
                            <div class="card shadow-sm">
                                <div class="card-header bg-secondary text-white">
                                    <h5 class="mb-0"><i class="fas fa-table"></i> Active Filters</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($blockedPatterns)): ?>
                                        <p class="text-muted mb-0">No blocked patterns defined.</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle">
                                                <thead>
                                                    <tr>
                                                        <th>Pattern</th>
                                                        <th>Type</th>
                                                        <th>Scope</th>
                                                        <th>Status</th>
                                                        <th>Reason</th>
                                                        <th class="text-end">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($blockedPatterns as $pattern): ?>
                                                        <tr>
                                                            <td><code><?= htmlspecialchars($pattern['pattern']) ?></code></td>
                                                            <td><?= htmlspecialchars(ucfirst($pattern['match_type'] ?? 'wildcard')) ?></td>
                                                            <td><?= $pattern['domain_name'] ? htmlspecialchars($pattern['domain_name']) : 'All domains' ?></td>
                                                            <td>
                                                                <span class="badge bg-<?= !empty($pattern['is_active']) ? 'success' : 'secondary' ?>">
                                                                    <?= !empty($pattern['is_active']) ? 'Active' : 'Disabled' ?>
                                                                </span>
                                                            </td>
                                                            <td><?= htmlspecialchars($pattern['reason'] ?? '-') ?></td>
                                                            <td class="text-end">
                                                                <div class="btn-group">
                                                                    <a href="blocked_subdomains.php?edit=<?= (int) $pattern['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                                        <i class="fas fa-edit"></i>
                                                                    </a>
                                                                    <form method="POST" class="d-inline">
                                                                        <input type="hidden" name="action" value="toggle">
                                                                        <input type="hidden" name="pattern_id" value="<?= (int) $pattern['id'] ?>">
                                                                        <input type="hidden" name="target_status" value="<?= !empty($pattern['is_active']) ? 'disable' : 'enable' ?>">
                                                                        <button type="submit" class="btn btn-sm btn-outline-warning">
                                                                            <i class="fas fa-toggle-on"></i>
                                                                        </button>
                                                                    </form>
                                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this filter?');">
                                                                        <input type="hidden" name="action" value="delete">
                                                                        <input type="hidden" name="pattern_id" value="<?= (int) $pattern['id'] ?>">
                                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                            <i class="fas fa-trash"></i>
                                                                        </button>
                                                                    </form>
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
