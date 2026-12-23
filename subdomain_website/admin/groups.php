<?php
/**
 * Access Group Management - Admin Panel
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
$groups = getAdminGroupsSummary();

$selectedGroupId = isset($_GET['group']) ? (int) $_GET['group'] : null;
if ($selectedGroupId === 0 && !empty($groups)) {
    $selectedGroupId = (int) $groups[0]['id'];
}

$selectedGroup = $selectedGroupId ? getAdminGroup($selectedGroupId) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'create_group':
            $name = trim($_POST['group_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1';
            $result = createAdminGroup($name, $description, $isActive, $adminId);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            if (!empty($result['group_id'])) {
                header('Location: groups.php?group=' . (int) $result['group_id']);
                exit;
            }
            break;

        case 'update_group':
            $groupId = (int) $_POST['group_id'];
            $name = trim($_POST['group_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1';
            $result = updateAdminGroup($groupId, $name, $description, $isActive, $adminId);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            if ($result['success']) {
                header('Location: groups.php?group=' . $groupId);
                exit;
            }
            break;

        case 'update_members':
            $groupId = (int) $_POST['group_id'];
            $members = $_POST['members'] ?? [];
            $result = syncGroupMembers($groupId, $members, $adminId);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            header('Location: groups.php?group=' . $groupId);
            exit;

        case 'update_domains':
            $groupId = (int) $_POST['group_id'];
            $allow = $_POST['allow_domains'] ?? [];
            $deny = $_POST['deny_domains'] ?? [];
            $result = syncGroupDomainRules($groupId, $allow, $deny, $adminId);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            header('Location: groups.php?group=' . $groupId);
            exit;

        case 'update_dns':
            $groupId = (int) $_POST['group_id'];
            $allow = $_POST['allow_types'] ?? [];
            $deny = $_POST['deny_types'] ?? [];
            $result = syncGroupDnsRules($groupId, $allow, $deny, $adminId);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            header('Location: groups.php?group=' . $groupId);
            exit;

        case 'delete_group':
            $groupId = (int) $_POST['group_id'];
            $result = deleteAdminGroup($groupId, $adminId);
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            header('Location: groups.php');
            exit;
    }
}

$users = [];
try {
    $pdo = getDB();
    $stmt = $pdo->query('SELECT id, username, email FROM users ORDER BY username');
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    $users = [];
}

$domainOptions = getAllRootDomains();
$dnsTypes = getAllowedDnsRecordTypes();
$dnsTypes = array_values(array_unique(array_map('strtoupper', $dnsTypes)));
$dnsTypeLabels = [
    'A' => 'A (IPv4)',
    'AAAA' => 'AAAA (IPv6)',
    'CNAME' => 'CNAME (Alias)',
    'REDIRECT' => 'REDIRECT (URL Forwarding)',
    'TXT' => 'TXT',
    'MX' => 'MX',
    'NS' => 'NS',
    'SRV' => 'SRV',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Groups - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .admin-sidebar { min-height: 100vh; background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%); }
        .admin-sidebar .nav-link {
            color: rgba(255, 255, 255, 0.85) !important;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.2s ease;
        }
        .admin-sidebar .nav-link i { width: 1.25rem; text-align: center; }
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link:focus { color: #fff !important; background: rgba(255, 255, 255, 0.12); }
        .admin-sidebar .nav-link.active { color: #fff !important; background: rgba(255, 255, 255, 0.2); }
        .admin-sidebar hr { border-color: rgba(255, 255, 255, 0.2); }
        .admin-content { background: #f8f9fa; min-height: 100vh; }
        .group-list .list-group-item.active { background: #34495e; border-color: #34495e; }
        .settings-card { border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.08); border-radius: 12px; }
        select[multiple] { min-height: 200px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('groups'); ?>
            </div>
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1 class="mb-0"><i class="fas fa-layer-group"></i> Access Groups</h1>
                            <p class="text-muted mb-0">Control domain and DNS permissions through reusable groups.</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createGroupModal">
                            <i class="fas fa-plus"></i> Create Group
                        </button>
                    </div>

                    <?php displayMessage(); ?>

                    <div class="row g-4">
                        <div class="col-lg-4">
                            <div class="card settings-card">
                                <div class="card-header bg-secondary text-white">
                                    <h5 class="mb-0"><i class="fas fa-list"></i> Groups</h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="list-group group-list">
                                        <?php if (empty($groups)): ?>
                                            <div class="p-3 text-muted">No groups defined yet.</div>
                                        <?php else: ?>
                                            <?php foreach ($groups as $group): ?>
                                                <a class="list-group-item list-group-item-action<?= $selectedGroupId === (int) $group['id'] ? ' active text-white' : '' ?>" href="groups.php?group=<?= (int) $group['id'] ?>">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span><?= htmlspecialchars($group['group_name']) ?></span>
                                                        <span class="badge bg-light text-dark"><?= (int) $group['member_count'] ?></span>
                                                    </div>
                                                    <small class="text-muted<?= $selectedGroupId === (int) $group['id'] ? ' text-white-50' : '' ?>">
                                                        <?= $group['allowed_domains'] ?> allow / <?= $group['denied_domains'] ?> deny
                                                    </small>
                                                </a>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-8">
                            <?php if (!$selectedGroup): ?>
                                <div class="alert alert-info">Select a group to manage its permissions.</div>
                            <?php else: ?>
                                <div class="card settings-card mb-4">
                                    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0"><i class="fas fa-sliders-h"></i> Group Details</h5>
                                        <form method="POST" onsubmit="return confirm('Delete this group?');">
                                            <input type="hidden" name="action" value="delete_group">
                                            <input type="hidden" name="group_id" value="<?= (int) $selectedGroup['id'] ?>">
                                            <button class="btn btn-outline-light btn-sm"><i class="fas fa-trash"></i> Delete</button>
                                        </form>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST" class="row g-3">
                                            <input type="hidden" name="action" value="update_group">
                                            <input type="hidden" name="group_id" value="<?= (int) $selectedGroup['id'] ?>">

                                            <div class="col-md-6">
                                                <label class="form-label">Group Name</label>
                                                <input type="text" class="form-control" name="group_name" value="<?= htmlspecialchars($selectedGroup['group_name']) ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Status</label>
                                                <div class="form-check form-switch mt-2">
                                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" <?= !empty($selectedGroup['is_active']) ? 'checked' : '' ?>>
                                                    <label class="form-check-label">Active</label>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label">Description</label>
                                                <textarea class="form-control" name="description" rows="2" placeholder="Internal notes for administrators"><?= htmlspecialchars($selectedGroup['description'] ?? '') ?></textarea>
                                            </div>
                                            <div class="col-12">
                                                <button class="btn btn-dark"><i class="fas fa-save"></i> Save Details</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div class="card settings-card mb-4">
                                    <div class="card-header bg-primary text-white">
                                        <h5 class="mb-0"><i class="fas fa-users"></i> Members</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST" class="row g-3">
                                            <input type="hidden" name="action" value="update_members">
                                            <input type="hidden" name="group_id" value="<?= (int) $selectedGroup['id'] ?>">
                                            <div class="col-12">
                                                <label class="form-label">Select users</label>
                                                <select class="form-select" multiple name="members[]">
                                                    <?php foreach ($users as $user): ?>
                                                        <option value="<?= (int) $user['id'] ?>" <?= in_array((int) $user['id'], $selectedGroup['member_ids'], true) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['email']) ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="form-text">Hold Ctrl/Command to select multiple users.</div>
                                            </div>
                                            <div class="col-12">
                                                <button class="btn btn-primary"><i class="fas fa-save"></i> Update Members</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div class="card settings-card mb-4">
                                    <div class="card-header bg-success text-white">
                                        <h5 class="mb-0"><i class="fas fa-globe"></i> Domain Access</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST" class="row g-3">
                                            <input type="hidden" name="action" value="update_domains">
                                            <input type="hidden" name="group_id" value="<?= (int) $selectedGroup['id'] ?>">

                                            <div class="col-md-6">
                                                <label class="form-label">Allow creation on</label>
                                                <select class="form-select" multiple name="allow_domains[]">
                                                    <?php foreach ($domainOptions as $domain): ?>
                                                        <option value="<?= (int) $domain['id'] ?>" <?= in_array((int) $domain['id'], $selectedGroup['allow_domains'], true) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($domain['domain_name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label">Explicitly deny</label>
                                                <select class="form-select" multiple name="deny_domains[]">
                                                    <?php foreach ($domainOptions as $domain): ?>
                                                        <option value="<?= (int) $domain['id'] ?>" <?= in_array((int) $domain['id'], $selectedGroup['deny_domains'], true) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($domain['domain_name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="col-12">
                                                <div class="form-text">Leave both lists empty to inherit global defaults.</div>
                                                <button class="btn btn-success mt-2"><i class="fas fa-save"></i> Save Domain Rules</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div class="card settings-card">
                                    <div class="card-header bg-info text-white">
                                        <h5 class="mb-0"><i class="fas fa-network-wired"></i> DNS Record Types</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST" class="row g-3">
                                            <input type="hidden" name="action" value="update_dns">
                                            <input type="hidden" name="group_id" value="<?= (int) $selectedGroup['id'] ?>">

                                            <div class="col-md-6">
                                                <label class="form-label">Allow types</label>
                                                <select class="form-select" multiple name="allow_types[]">
                                                    <?php foreach ($dnsTypes as $type): ?>
                                                        <option value="<?= htmlspecialchars($type) ?>" <?= in_array($type, $selectedGroup['allow_dns_types'], true) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($dnsTypeLabels[$type] ?? $type) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Deny types</label>
                                                <select class="form-select" multiple name="deny_types[]">
                                                    <?php foreach ($dnsTypes as $type): ?>
                                                        <option value="<?= htmlspecialchars($type) ?>" <?= in_array($type, $selectedGroup['deny_dns_types'], true) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($dnsTypeLabels[$type] ?? $type) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-12">
                                                <div class="form-text">If no types are selected the user inherits the platform defaults.</div>
                                                <button class="btn btn-info mt-2"><i class="fas fa-save"></i> Save DNS Rules</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="createGroupModal" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="POST">
                <input type="hidden" name="action" value="create_group">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Create Group</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Group Name</label>
                        <input type="text" class="form-control" name="group_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="2"></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                        <label class="form-check-label">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
