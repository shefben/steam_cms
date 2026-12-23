<?php
/**
 * Admin Users Management
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once '../config.php';
}

require_once '../includes/functions.php';
require_once __DIR__ . '/includes/admin_nav.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$pdo = getDB();

// Handle user actions
if ($_POST) {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create_user':
            $username = sanitizeInput($_POST['username']);
            $email = sanitizeInput($_POST['email']);
            $password = $_POST['password'];
            $is_admin = isset($_POST['is_admin']) ? 1 : 0;
            $ip_address = getClientIP();
            
            $errors = [];
            
            if (strlen($username) < 3 || strlen($username) > 50) {
                $errors[] = 'Username must be 3-50 characters long';
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Invalid email address';
            }
            
            if (strlen($password) < 6) {
                $errors[] = 'Password must be at least 6 characters long';
            }
            
            // Check for existing username/email
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'Username or email already exists';
            }
            
            if (empty($errors)) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, ip_address, is_admin) VALUES (?, ?, ?, ?, ?)");
                
                if ($stmt->execute([$username, $email, $password_hash, $ip_address, $is_admin])) {
                    showMessage('User created successfully!', 'success');
                } else {
                    $errors[] = 'Failed to create user';
                }
            }
            
            foreach ($errors as $error) {
                showMessage($error, 'error');
            }
            break;
            
        case 'update_user':
            $user_id = $_POST['user_id'];
            $username = sanitizeInput($_POST['username']);
            $email = sanitizeInput($_POST['email']);
            $is_admin = isset($_POST['is_admin']) ? 1 : 0;
            
            $errors = [];
            
            if (strlen($username) < 3 || strlen($username) > 50) {
                $errors[] = 'Username must be 3-50 characters long';
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Invalid email address';
            }
            
            // Check for existing username/email (excluding current user)
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$username, $email, $user_id]);
            
            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'Username or email already exists';
            }
            
            if (empty($errors)) {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, is_admin = ? WHERE id = ?");
                
                if ($stmt->execute([$username, $email, $is_admin, $user_id])) {
                    showMessage('User updated successfully!', 'success');
                } else {
                    $errors[] = 'Failed to update user';
                }
            }
            
            foreach ($errors as $error) {
                showMessage($error, 'error');
            }
            break;
            
        case 'reset_password':
            $user_id = $_POST['user_id'];
            $new_password = $_POST['new_password'];

            if (strlen($new_password) >= 6) {
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");

                if ($stmt->execute([$password_hash, $user_id])) {
                    showMessage('Password reset successfully!', 'success');
                } else {
                    showMessage('Failed to reset password', 'error');
                }
            } else {
                showMessage('Password must be at least 6 characters long', 'error');
            }
            break;

        case 'toggle_ban':
            $user_id = intval($_POST['user_id'] ?? 0);
            $targetBanned = isset($_POST['is_banned']) && $_POST['is_banned'] === '1';

            if ($user_id === intval($_SESSION['user_id'])) {
                showMessage('You cannot ban your own account', 'error');
                break;
            }

            $result = setUserBannedStatus($user_id, $targetBanned, intval($_SESSION['user_id'] ?? 0));
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            break;

        case 'update_restrictions':
            $user_id = intval($_POST['user_id'] ?? 0);
            $allowed = $_POST['allowed_domains'] ?? [];
            if (!is_array($allowed)) {
                $allowed = [];
            }

            $result = updateUserDomainRestrictions($user_id, $allowed, intval($_SESSION['user_id'] ?? 0));
            showMessage($result['message'], $result['success'] ? 'success' : 'error');
            break;

        case 'delete_user':
            $user_id = $_POST['user_id'];

            // Don't allow deleting yourself
            if ($user_id == $_SESSION['user_id']) {
                showMessage('You cannot delete your own account', 'error');
            } else {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                
                if ($stmt->execute([$user_id])) {
                    showMessage('User deleted successfully!', 'success');
                } else {
                    showMessage('Failed to delete user', 'error');
                }
            }
            break;
    }
}

// Search functionality
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_clause = '';
$params = [];

if ($search) {
    $where_clause = "WHERE username LIKE ? OR email LIKE ?";
    $params = ["%$search%", "%$search%"];
}

// Get total count
$count_sql = "SELECT COUNT(*) FROM users $where_clause";
$total_users = $pdo->prepare($count_sql);
$total_users->execute($params);
$total_count = $total_users->fetchColumn();
$total_pages = ceil($total_count / $limit);

// Get users
$sql = "SELECT * FROM users $where_clause ORDER BY created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$allDomains = array_values(array_filter(getAllRootDomains(true), static function ($domain) {
    return !empty($domain['id']);
}));
$domainOptionsForJs = array_map(static function ($domain) {
    return [
        'id' => $domain['id'],
        'name' => $domain['domain_name'],
        'provider' => $domain['dns_provider'],
        'is_active' => $domain['is_active'],
    ];
}, $allDomains);
$domainOptionsJson = json_encode($domainOptionsForJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$restrictionDetails = !empty($users)
    ? getUserDomainRestrictionsDetails(array_column($users, 'id'))
    : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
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
        .badge-status {
            font-size: 0.75rem;
            letter-spacing: 0.05em;
        }
        .toggle-ban .form-check-input {
            width: 1.2rem;
            height: 1.2rem;
            border: 2px solid #dc3545;
            cursor: pointer;
        }
        .toggle-ban .form-check-input:checked {
            background-color: #dc3545;
            border-color: #dc3545;
        }
        .domain-access-badges .badge {
            margin-right: 0.25rem;
            margin-bottom: 0.25rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('users'); ?>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1><i class="fas fa-users"></i> Manage Users</h1>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
                            <i class="fas fa-user-plus"></i> Create User
                        </button>
                    </div>

                    <?php displayMessage(); ?>

                    <!-- Search and Stats -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <form method="GET" class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Search users..." value="<?= htmlspecialchars($search) ?>">
                                <button class="btn btn-outline-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                                <?php if ($search): ?>
                                    <a href="users.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-times"></i>
                                    </a>
                                <?php endif; ?>
                            </form>
                        </div>
                        <div class="col-md-6 text-end">
                            <span class="text-muted">
                                Showing <?= count($users) ?> of <?= $total_count ?> users
                            </span>
                        </div>
                    </div>

                    <!-- Users Table -->
                    <div class="card">
                        <div class="card-body">
                            <?php if (empty($users)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No users found</h5>
                                    <?php if ($search): ?>
                                        <p>Try adjusting your search criteria</p>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>ID</th>
                                                <th>Username</th>
                                                <th>Email</th>
                                                <th>IP Address</th>
                                                <th>Admin</th>
                                                <th>Subdomains</th>
                                                <th>Account Status</th>
                                                <th>Domain Access</th>
                                                <th>Created</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($users as $user): ?>
                                                <?php
                                                $subdomain_count = getUserSubdomainCount($user['id']);
                                                $userRestrictions = $restrictionDetails[$user['id']] ?? [];
                                                $allowedIds = array_values(array_filter(array_map(static function ($row) {
                                                    return isset($row['domain_id']) ? (int) $row['domain_id'] : null;
                                                }, $userRestrictions), static function ($value) {
                                                    return $value !== null && $value > 0;
                                                }));
                                                $allowedJson = htmlspecialchars(json_encode($allowedIds), ENT_QUOTES, 'UTF-8');
                                                ?>
                                                <tr>
                                                    <td><?= $user['id'] ?></td>
                                                    <td>
                                                        <strong><?= htmlspecialchars($user['username']) ?></strong>
                                                        <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                            <span class="badge bg-info">You</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                                    <td><code><?= htmlspecialchars($user['ip_address']) ?></code></td>
                                                    <td>
                                                        <?php if ($user['is_admin']): ?>
                                                            <span class="badge bg-warning">Admin</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">User</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-primary"><?= $subdomain_count ?>/3</span>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <?php if (!empty($user['is_banned'])): ?>
                                                                <span class="badge bg-danger badge-status">BANNED</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-success badge-status">ACTIVE</span>
                                                            <?php endif; ?>
                                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                                <form method="POST" class="form-check form-switch toggle-ban mb-0">
                                                                    <input type="hidden" name="action" value="toggle_ban">
                                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                                    <input class="form-check-input" type="checkbox" name="is_banned" value="1"
                                                                           <?= !empty($user['is_banned']) ? 'checked' : '' ?>
                                                                           onchange="this.form.submit()"
                                                                           title="Toggle ban status">
                                                                </form>
                                                            <?php else: ?>
                                                                <small class="text-muted">Protected</small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="domain-access-badges">
                                                            <?php if (empty($userRestrictions)): ?>
                                                                <span class="badge bg-success">All domains</span>
                                                            <?php else: ?>
                                                                <?php foreach ($userRestrictions as $index => $restriction): ?>
                                                                    <?php
                                                                    $label = $restriction['domain_name'] ?: ('Domain #' . $restriction['domain_id']);
                                                                    if ($index < 3):
                                                                    ?>
                                                                        <span class="badge bg-primary"><?= htmlspecialchars($label) ?></span>
                                                                    <?php endif; ?>
                                                                <?php endforeach; ?>
                                                                <?php if (count($userRestrictions) > 3): ?>
                                                                    <span class="text-muted small">+<?= count($userRestrictions) - 3 ?> more</span>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                        </div>
                                                        <button type="button"
                                                                class="btn btn-outline-secondary btn-sm mt-2 manage-restrictions"
                                                                data-user-id="<?= $user['id'] ?>"
                                                                data-username="<?= htmlspecialchars($user['username']) ?>"
                                                                data-allowed='<?= $allowedJson ?>'
                                                                <?= empty($allDomains) ? 'disabled' : '' ?>
                                                                title="Manage root domain access">
                                                            <i class="fas fa-sliders"></i> Manage Access
                                                        </button>
                                                    </td>
                                                    <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal<?= $user['id'] ?>">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#resetPasswordModal<?= $user['id'] ?>">
                                                                <i class="fas fa-key"></i>
                                                            </button>
                                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteUserModal<?= $user['id'] ?>">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>

                                                <!-- Edit User Modal -->
                                                <div class="modal fade" id="editUserModal<?= $user['id'] ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Edit User</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form method="POST">
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="action" value="update_user">
                                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Username</label>
                                                                        <input type="text" class="form-control" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Email</label>
                                                                        <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="checkbox" name="is_admin" <?= $user['is_admin'] ? 'checked' : '' ?>>
                                                                        <label class="form-check-label">Admin User</label>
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

                                                <!-- Reset Password Modal -->
                                                <div class="modal fade" id="resetPasswordModal<?= $user['id'] ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Reset Password</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form method="POST">
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="action" value="reset_password">
                                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                                    <p>Reset password for <strong><?= htmlspecialchars($user['username']) ?></strong></p>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">New Password</label>
                                                                        <input type="password" class="form-control" name="new_password" required>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <button type="submit" class="btn btn-warning">Reset Password</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Delete User Modal -->
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <div class="modal fade" id="deleteUserModal<?= $user['id'] ?>" tabindex="-1">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Delete User</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <p>Are you sure you want to delete user <strong><?= htmlspecialchars($user['username']) ?></strong>?</p>
                                                                    <div class="alert alert-danger">
                                                                        <i class="fas fa-exclamation-triangle"></i>
                                                                        This will also delete all their subdomains!
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <form method="POST" class="d-inline">
                                                                        <input type="hidden" name="action" value="delete_user">
                                                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                                        <button type="submit" class="btn btn-danger">Delete User</button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Pagination -->
                                <?php if ($total_pages > 1): ?>
                                    <nav class="mt-3">
                                        <ul class="pagination justify-content-center">
                                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                                    <a class="page-link" href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?>"><?= $i ?></a>
                                                </li>
                                            <?php endfor; ?>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Domain Restrictions Modal -->
    <div class="modal fade" id="domainRestrictionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="domainRestrictionForm">
                    <div class="modal-header">
                        <h5 class="modal-title">Manage Domain Access for <span id="restrictionUserName"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_restrictions">
                        <input type="hidden" name="user_id" id="restrictionUserId">
                        <?php if (empty($allDomains)): ?>
                            <div class="alert alert-warning mb-0">
                                No managed root domains are configured yet. Add a domain before applying restrictions.
                            </div>
                        <?php else: ?>
                            <p class="text-muted small">
                                Select the root domains this user may manage. Leaving all unchecked grants access to every available domain.
                            </p>
                            <div class="row" id="domainRestrictionList"></div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <div class="me-auto">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="selectAllDomains">Select All</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="clearAllDomains">Clear All</button>
                        </div>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" <?= empty($allDomains) ? 'disabled' : '' ?>>Save Access</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Create User Modal -->
    <div class="modal fade" id="createUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_user">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_admin">
                            <label class="form-check-label">Admin User</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const domainOptions = <?= $domainOptionsJson ?: '[]' ?>;
            const restrictionModalEl = document.getElementById('domainRestrictionModal');
            const restrictionForm = document.getElementById('domainRestrictionForm');
            const restrictionList = document.getElementById('domainRestrictionList');
            const restrictionUserName = document.getElementById('restrictionUserName');
            const restrictionUserId = document.getElementById('restrictionUserId');
            const selectAllBtn = document.getElementById('selectAllDomains');
            const clearAllBtn = document.getElementById('clearAllDomains');

            if (!restrictionModalEl || !restrictionForm) {
                return;
            }

            document.querySelectorAll('.manage-restrictions').forEach(function (button) {
                if (button.hasAttribute('disabled')) {
                    return;
                }

                button.addEventListener('click', function () {
                    const allowed = JSON.parse(button.dataset.allowed || '[]');
                    restrictionUserId.value = button.dataset.userId || '';
                    restrictionUserName.textContent = button.dataset.username || '';

                    if (restrictionList) {
                        restrictionList.innerHTML = '';

                        if (domainOptions.length === 0) {
                            restrictionList.innerHTML = '<div class="col-12"><div class="alert alert-warning mb-0">No managed domains available.</div></div>';
                        } else {
                            domainOptions.forEach(function (domain) {
                                const col = document.createElement('div');
                                col.className = 'col-sm-6';

                                const formCheck = document.createElement('div');
                                formCheck.className = 'form-check';

                                const input = document.createElement('input');
                                input.type = 'checkbox';
                                input.className = 'form-check-input';
                                input.name = 'allowed_domains[]';
                                input.value = domain.id;
                                if (allowed.includes(domain.id)) {
                                    input.checked = true;
                                }

                                const label = document.createElement('label');
                                label.className = 'form-check-label';
                                label.textContent = domain.name + ' (' + (domain.provider || '').replace(/_/g, ' ') + ')';

                                if (!domain.is_active) {
                                    const badge = document.createElement('span');
                                    badge.className = 'badge bg-secondary ms-2';
                                    badge.textContent = 'Disabled';
                                    label.appendChild(badge);
                                }

                                formCheck.appendChild(input);
                                formCheck.appendChild(label);
                                col.appendChild(formCheck);
                                restrictionList.appendChild(col);
                            });
                        }
                    }

                    if (selectAllBtn) {
                        selectAllBtn.onclick = function () {
                            restrictionList.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
                                checkbox.checked = true;
                            });
                        };
                    }

                    if (clearAllBtn) {
                        clearAllBtn.onclick = function () {
                            restrictionList.querySelectorAll('input[type="checkbox"]').forEach(function (checkbox) {
                                checkbox.checked = false;
                            });
                        };
                    }

                    const modal = new bootstrap.Modal(restrictionModalEl);
                    modal.show();
                });
            });
        })();
    </script>
</body>
</html>
