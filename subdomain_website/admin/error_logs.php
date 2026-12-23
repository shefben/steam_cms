<?php
if (!defined('DOMAIN')) {
    require_once '../config.php';
}

require_once '../includes/functions.php';
require_once __DIR__ . '/includes/admin_nav.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$rawFilters = [
    'type' => $_GET['type'] ?? '',
    'search' => $_GET['search'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
];

$page = isset($_GET['page']) && ctype_digit((string) $_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}

$perPage = 20;
$filters = normalizeSystemErrorFilters($rawFilters);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $redirectQuery = array_filter([
        'type' => $rawFilters['type'] ?? '',
        'search' => $rawFilters['search'] ?? '',
        'date_from' => $rawFilters['date_from'] ?? '',
        'date_to' => $rawFilters['date_to'] ?? '',
    ], static function ($value) {
        return $value !== null && $value !== '';
    });

    $redirectUrl = 'error_logs.php';
    if (!empty($redirectQuery)) {
        $redirectUrl .= '?' . http_build_query($redirectQuery);
    }

    switch ($action) {
        case 'purge_all':
            $success = purgeSystemErrorLogs();
            showMessage($success ? 'All error logs were cleared successfully.' : 'Failed to clear error logs.', $success ? 'success' : 'error');
            redirect($redirectUrl);
            break;
        case 'purge_older':
            $daysRaw = $_POST['older_than_days'] ?? '30';
            $days = ctype_digit((string) $daysRaw) ? (int) $daysRaw : 30;
            if ($days < 1) {
                $days = 1;
            }

            $success = purgeSystemErrorLogs($days);
            $message = $success
                ? sprintf('Error logs older than %d day%s were removed.', $days, $days === 1 ? '' : 's')
                : 'Failed to prune older error logs.';
            showMessage($message, $success ? 'success' : 'error');
            redirect($redirectUrl);
            break;
        default:
            showMessage('Unsupported action.', 'error');
            redirect($redirectUrl);
    }
}

$totalLogs = countSystemErrorLogs($filters);
$totalPages = max(1, (int) ceil($totalLogs / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$logs = fetchSystemErrorLogs($perPage, $offset, $filters);
$errorTypes = getSystemErrorLogTypes();

$userLookup = [];
$userIds = [];
foreach ($logs as $logEntry) {
    if (!empty($logEntry['session_user_id'])) {
        $userIds[] = (int) $logEntry['session_user_id'];
    }
}
$userIds = array_values(array_unique($userIds));

if (!empty($userIds)) {
    try {
        $pdo = getDB();
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE id IN (' . $placeholders . ')');
        $stmt->execute($userIds);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $userLookup[(int) $row['id']] = $row;
        }
    } catch (Throwable $e) {
        $userLookup = [];
    }
}

$fatalCount = countSystemErrorLogs(['type' => 'fatal_error']);
$databaseCount = countSystemErrorLogs(['type' => 'database_exception']);
$recent24h = countSystemErrorLogs(['date_from' => date('Y-m-d', strtotime('-1 day'))]);

function buildErrorLogQuery(array $base, array $overrides = []): string
{
    $merged = array_merge($base, $overrides);
    $filtered = array_filter($merged, static function ($value) {
        return $value !== null && $value !== '';
    });

    $query = http_build_query($filtered);

    return $query === '' ? '' : '?' . $query;
}

function summarizeMessage(string $message, int $length = 120): string
{
    if (function_exists('mb_strlen') && mb_strlen($message) > $length) {
        return rtrim(mb_substr($message, 0, $length)) . '…';
    }

    if (!function_exists('mb_strlen') && strlen($message) > $length) {
        return rtrim(substr($message, 0, $length)) . '…';
    }

    return $message;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error Logs - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .admin-sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
        }
        .admin-content {
            background: #f5f7fa;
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
        .card-metric {
            border: none;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.06);
        }
        .log-table tbody tr:hover {
            background: #f2f5ff;
        }
        .badge-type {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        pre.log-block {
            background: #101820;
            color: #f5f7fa;
            border-radius: 12px;
            padding: 16px;
            max-height: 320px;
            overflow: auto;
        }
        .filter-card {
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('error_logs'); ?>
            </div>
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
                        <div>
                            <h1 class="mb-1"><i class="fas fa-bug"></i> System Error Logs</h1>
                            <p class="text-muted mb-0">Monitor PHP, fatal, and database errors captured across the platform.</p>
                        </div>
                        <div class="text-muted"><i class="fas fa-clock"></i> <?= date('Y-m-d H:i') ?></div>
                    </div>

                    <?php displayMessage(); ?>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-metric text-white bg-gradient" style="background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="small text-uppercase text-white-50">Total logged events</div>
                                            <h3 class="mb-0"><?= number_format($totalLogs) ?></h3>
                                        </div>
                                        <i class="fas fa-database fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-metric text-white" style="background: linear-gradient(135deg, #ff512f 0%, #dd2476 100%);">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="small text-uppercase text-white-50">Fatal events</div>
                                            <h3 class="mb-0"><?= number_format($fatalCount) ?></h3>
                                        </div>
                                        <i class="fas fa-skull-crossbones fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-metric text-white" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="small text-uppercase text-white-50">Database issues</div>
                                            <h3 class="mb-0"><?= number_format($databaseCount) ?></h3>
                                        </div>
                                        <i class="fas fa-database fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-metric text-white" style="background: linear-gradient(135deg, #ff9966 0%, #ff5e62 100%);">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="small text-uppercase text-white-50">Last 24 hours</div>
                                            <h3 class="mb-0"><?= number_format($recent24h) ?></h3>
                                        </div>
                                        <i class="fas fa-history fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card filter-card mb-4">
                        <div class="card-body">
                            <form class="row g-3 align-items-end" method="GET">
                                <div class="col-md-3">
                                    <label class="form-label">Type</label>
                                    <select class="form-select" name="type">
                                        <option value="">All types</option>
                                        <?php foreach ($errorTypes as $typeKey => $typeLabel): ?>
                                            <option value="<?= htmlspecialchars($typeKey, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['type'] === $typeKey ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Search</label>
                                    <input type="text" class="form-control" name="search" placeholder="Reference code or message" value="<?= htmlspecialchars($rawFilters['search'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">From date</label>
                                    <input type="date" class="form-control" name="date_from" value="<?= htmlspecialchars($rawFilters['date_from'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">To date</label>
                                    <input type="date" class="form-control" name="date_to" value="<?= htmlspecialchars($rawFilters['date_to'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="col-md-2 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="fas fa-filter"></i> Apply</button>
                                    <a href="error_logs.php" class="btn btn-outline-secondary" title="Reset filters"><i class="fas fa-undo"></i></a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
                        <div class="text-muted">Showing <?= count($logs) ?> of <?= number_format($totalLogs) ?> events</div>
                        <div>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="purge_older">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fas fa-history"></i> Remove older than</span>
                                    <input type="number" min="1" class="form-control" name="older_than_days" value="30" style="max-width: 100px;">
                                    <span class="input-group-text">days</span>
                                    <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Remove older error logs?');">Prune</button>
                                </div>
                            </form>
                            <form method="POST" class="d-inline ms-2" onsubmit="return confirm('This will remove all stored error logs. Continue?');">
                                <input type="hidden" name="action" value="purge_all">
                                <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Clear all</button>
                            </form>
                        </div>
                    </div>

                    <?php $modalMarkup = ''; ?>

                    <div class="card shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 log-table">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">Reference</th>
                                        <th scope="col">Type</th>
                                        <th scope="col">Severity / Message</th>
                                        <th scope="col">User</th>
                                        <th scope="col">When</th>
                                        <th scope="col" class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($logs)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                <i class="fas fa-check-circle text-success me-2"></i>No error events match the selected filters.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($logs as $log): ?>
                                            <?php
                                                $typeLabel = $errorTypes[$log['error_type']] ?? ucwords(str_replace('_', ' ', (string) $log['error_type']));
                                                $reference = $log['reference_code'] ?? '—';
                                                $severity = $log['error_severity'] ?: '—';
                                                $message = summarizeMessage((string) $log['error_message']);
                                                $createdAt = $log['created_at'] ? date('Y-m-d H:i', strtotime($log['created_at'])) : '—';
                                                $userInfo = 'Guest';
                                                if (!empty($log['session_user_id']) && isset($userLookup[$log['session_user_id']])) {
                                                    $userRow = $userLookup[$log['session_user_id']];
                                                    $userInfo = sprintf('%s (%s)', $userRow['username'], $userRow['email']);
                                                } elseif (!empty($log['session_user_id'])) {
                                                    $userInfo = 'User #' . (int) $log['session_user_id'];
                                                }
                                                $modalId = 'errorLogModal' . (int) $log['id'];
                                            ?>
                                            <tr>
                                                <td><span class="badge bg-dark"><?= htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') ?></span></td>
                                                <td><span class="badge bg-secondary badge-type"><?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?></span></td>
                                                <td>
                                                    <div class="fw-semibold text-muted"><?= htmlspecialchars($severity, ENT_QUOTES, 'UTF-8') ?></div>
                                                    <div class="small"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
                                                </td>
                                                <td><?= htmlspecialchars($userInfo, ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8') ?></td>
                                                <td class="text-end">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#<?= htmlspecialchars($modalId, ENT_QUOTES, 'UTF-8') ?>">
                                                        <i class="fas fa-eye"></i> Details
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php
                                                ob_start();
                                            ?>
                                            <div class="modal fade" id="<?= htmlspecialchars($modalId, ENT_QUOTES, 'UTF-8') ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-dark text-white">
                                                            <h5 class="modal-title"><i class="fas fa-bug"></i> Error Details</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="mb-3">
                                                                <h6 class="text-uppercase text-muted">Summary</h6>
                                                                <dl class="row mb-0">
                                                                    <dt class="col-sm-3">Reference</dt>
                                                                    <dd class="col-sm-9"><?= htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') ?></dd>
                                                                    <dt class="col-sm-3">Type</dt>
                                                                    <dd class="col-sm-9"><?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?></dd>
                                                                    <dt class="col-sm-3">Severity</dt>
                                                                    <dd class="col-sm-9"><?= htmlspecialchars($severity, ENT_QUOTES, 'UTF-8') ?></dd>
                                                                    <dt class="col-sm-3">Occurred</dt>
                                                                    <dd class="col-sm-9"><?= htmlspecialchars($log['created_at'] ?? '—', ENT_QUOTES, 'UTF-8') ?></dd>
                                                                    <dt class="col-sm-3">Location</dt>
                                                                    <dd class="col-sm-9">
                                                                        <?= htmlspecialchars($log['error_file'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                                                        <?php if (!empty($log['error_line'])): ?>
                                                                            <span class="text-muted">:<?= (int) $log['error_line'] ?></span>
                                                                        <?php endif; ?>
                                                                    </dd>
                                                                    <dt class="col-sm-3">User</dt>
                                                                    <dd class="col-sm-9"><?= htmlspecialchars($userInfo, ENT_QUOTES, 'UTF-8') ?></dd>
                                                                </dl>
                                                            </div>

                                                            <div class="mb-3">
                                                                <h6 class="text-uppercase text-muted">Message</h6>
                                                                <pre class="log-block"><?= htmlspecialchars((string) $log['error_message'], ENT_QUOTES, 'UTF-8') ?></pre>
                                                            </div>

                                                            <div class="mb-3">
                                                                <h6 class="text-uppercase text-muted">Request context</h6>
                                                                <dl class="row mb-2">
                                                                    <dt class="col-sm-3">Method</dt>
                                                                    <dd class="col-sm-9"><?= htmlspecialchars($log['request_method'] ?? ($log['request_snapshot']['method'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                                                                    <dt class="col-sm-3">URL</dt>
                                                                    <dd class="col-sm-9"><code><?= htmlspecialchars($log['request_uri'] ?? ($log['request_snapshot']['uri'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></code></dd>
                                                                    <dt class="col-sm-3">IP address</dt>
                                                                    <dd class="col-sm-9"><?= htmlspecialchars($log['ip_address'] ?? ($log['context_details']['ip_address'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                                                                </dl>
                                                                <?php if (!empty($log['request_snapshot'])): ?>
                                                                    <pre class="log-block"><?= htmlspecialchars(json_encode($log['request_snapshot'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8') ?></pre>
                                                                <?php else: ?>
                                                                    <div class="text-muted small">No request payload captured.</div>
                                                                <?php endif; ?>
                                                            </div>

                                                            <div class="mb-3">
                                                                <h6 class="text-uppercase text-muted">Stack trace</h6>
                                                                <?php if (!empty($log['stack_trace'])): ?>
                                                                    <pre class="log-block"><?= htmlspecialchars((string) $log['stack_trace'], ENT_QUOTES, 'UTF-8') ?></pre>
                                                                <?php else: ?>
                                                                    <div class="text-muted small">No stack trace available for this event.</div>
                                                                <?php endif; ?>
                                                            </div>

                                                            <div>
                                                                <h6 class="text-uppercase text-muted">Additional context</h6>
                                                                <?php if (!empty($log['context_details'])): ?>
                                                                    <pre class="log-block"><?= htmlspecialchars(json_encode($log['context_details'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8') ?></pre>
                                                                <?php else: ?>
                                                                    <div class="text-muted small">No additional context captured.</div>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php $modalMarkup .= ob_get_clean(); ?>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <?= $modalMarkup ?>

                    <?php if ($totalPages > 1): ?>
                        <nav class="mt-3" aria-label="Error log pagination">
                            <ul class="pagination justify-content-end">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <?php
                                        $query = buildErrorLogQuery([
                                            'type' => $rawFilters['type'],
                                            'search' => $rawFilters['search'],
                                            'date_from' => $rawFilters['date_from'],
                                            'date_to' => $rawFilters['date_to'],
                                            'page' => $i,
                                        ]);
                                    ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="error_logs.php<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
