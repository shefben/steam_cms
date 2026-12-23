<?php
/**
 * Support Ticket Administration
 */

if (!defined('DOMAIN')) {
    require_once '../config.php';
}

require_once '../includes/functions.php';
require_once __DIR__ . '/includes/admin_nav.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    redirect('../index.php');
}

$adminId = (int) $_SESSION['user_id'];
$statusFilter = isset($_GET['status']) ? strtolower(trim((string) $_GET['status'])) : '';
$assignedFilter = isset($_GET['assigned']) ? trim((string) $_GET['assigned']) : '';
$selectedTicketId = isset($_GET['ticket']) ? (int) $_GET['ticket'] : null;
$perPage = 12;
$page = isset($_GET['page']) && ctype_digit((string) $_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}

// Load admin users for assignment options
$adminUsers = [];
$ticketStats = [
    'total' => 0,
    'open' => 0,
    'in_progress' => 0,
    'resolved' => 0,
    'closed' => 0,
    'unassigned' => 0,
];
try {
    $pdo = getDB();
    $stmt = $pdo->query('SELECT id, username, email FROM users WHERE is_admin = 1 ORDER BY username');
    $adminUsers = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $ticketStats = getSupportTicketStatistics();
} catch (Exception $e) {
    $adminUsers = [];
    $ticketStats = getSupportTicketStatistics();
}
$adminLookup = [];
foreach ($adminUsers as $adminUser) {
    $adminLookup[(int) $adminUser['id']] = $adminUser;
}
unset($adminUser);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $ticketId = isset($_POST['ticket_id']) ? (int) $_POST['ticket_id'] : null;
    $pageFromPost = $_POST['page'] ?? null;
    if ($pageFromPost !== null && ctype_digit((string) $pageFromPost)) {
        $page = max(1, (int) $pageFromPost);
    }

    $redirectParams = [];
    if ($statusFilter !== '' && $statusFilter !== 'all') {
        $redirectParams['status'] = $statusFilter;
    }
    if ($assignedFilter !== '' && $assignedFilter !== 'all') {
        $redirectParams['assigned'] = $assignedFilter;
    }
    if ($ticketId) {
        $redirectParams['ticket'] = $ticketId;
    } elseif ($selectedTicketId) {
        $redirectParams['ticket'] = $selectedTicketId;
    }
    if ($page > 1) {
        $redirectParams['page'] = $page;
    }

    $redirectUrl = 'support_tickets.php';
    if (!empty($redirectParams)) {
        $redirectUrl .= '?' . http_build_query($redirectParams);
    }

    $ticketExists = $ticketId ? getSupportTicketById($ticketId) : null;

    switch ($action) {
        case 'assign_ticket':
            if (!$ticketExists) {
                showMessage('Ticket not found.', 'error');
                redirect($redirectUrl);
            }

            $assigneeRaw = $_POST['assignee'] ?? '';
            $assigneeId = $assigneeRaw === '' ? null : (int) $assigneeRaw;
            if ($assigneeId !== null && !isset($adminLookup[$assigneeId])) {
                showMessage('Invalid assignee selected.', 'error');
                redirect($redirectUrl);
            }

            $result = assignSupportTicket($ticketId, $assigneeId, $adminId);
            $message = $result['success'] ? 'Ticket assignment updated successfully.' : ($result['message'] ?? 'Failed to update assignment.');
            showMessage($message, $result['success'] ? 'success' : 'error');
            redirect($redirectUrl);

        case 'update_status':
            if (!$ticketExists) {
                showMessage('Ticket not found.', 'error');
                redirect($redirectUrl);
            }

            $newStatus = $_POST['status'] ?? 'open';
            $result = updateSupportTicketStatus($ticketId, $newStatus, $adminId);
            $message = $result['success'] ? 'Ticket status updated successfully.' : ($result['message'] ?? 'Failed to update status.');
            showMessage($message, $result['success'] ? 'success' : 'error');
            redirect($redirectUrl);

        case 'add_reply':
            if (!$ticketExists) {
                showMessage('Ticket not found.', 'error');
                redirect($redirectUrl);
            }

            $replyMessage = trim((string) ($_POST['message'] ?? ''));
            $isInternal = isset($_POST['is_internal']) && $_POST['is_internal'] === '1';

            if ($replyMessage === '') {
                showMessage('Reply message cannot be empty.', 'error');
                redirect($redirectUrl);
            }

            $result = addSupportTicketMessage($ticketId, $adminId, 'admin', $replyMessage, $isInternal);
            $message = $result['success'] ? 'Response added successfully.' : ($result['message'] ?? 'Failed to add response.');
            showMessage($message, $result['success'] ? 'success' : 'error');
            redirect($redirectUrl);

        default:
            showMessage('Unsupported action requested.', 'error');
            redirect($redirectUrl);
    }
}

$statusOptions = [
    'all' => 'All Tickets',
    'open' => 'Open',
    'in_progress' => 'In Progress',
    'resolved' => 'Resolved',
    'closed' => 'Closed',
];
$priorityLabels = [
    'low' => 'Low',
    'normal' => 'Normal',
    'high' => 'High',
];
$statusLabels = [
    'open' => 'Open',
    'in_progress' => 'In Progress',
    'resolved' => 'Resolved',
    'closed' => 'Closed',
];

$normalizedStatus = ($statusFilter === '' || $statusFilter === 'all') ? null : normalizeSupportTicketStatus($statusFilter);
$assignedForQuery = null;
if ($assignedFilter === 'me') {
    $assignedForQuery = $adminId;
} elseif ($assignedFilter !== '' && $assignedFilter !== 'all' && $assignedFilter !== 'unassigned') {
    if (ctype_digit($assignedFilter)) {
        $assignedForQuery = (int) $assignedFilter;
    }
}

$onlyUnassigned = $assignedFilter === 'unassigned';
$totalTickets = countSupportTickets($normalizedStatus, $assignedForQuery, $onlyUnassigned);
$totalPages = max(1, (int) ceil($totalTickets / max(1, $perPage)));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;
$tickets = getAllSupportTickets($normalizedStatus, $assignedForQuery, $perPage, $offset, $onlyUnassigned);
$paginationBaseParams = [];
if ($statusFilter !== '' && $statusFilter !== 'all') {
    $paginationBaseParams['status'] = $statusFilter;
}
if ($assignedFilter !== '' && $assignedFilter !== 'all') {
    $paginationBaseParams['assigned'] = $assignedFilter;
}

if (!$selectedTicketId && !empty($tickets)) {
    $selectedTicketId = (int) $tickets[0]['id'];
}

$selectedTicket = $selectedTicketId ? getSupportTicketById($selectedTicketId) : null;
$ticketMessages = $selectedTicket ? getSupportTicketMessages($selectedTicketId) : [];

function buildTicketLink(array $params): string
{
    $query = http_build_query(array_filter($params, function ($value) {
        return $value !== null && $value !== '';
    }));

    return 'support_tickets.php' . ($query ? '?' . $query : '');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Tickets - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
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
            color: rgba(255, 255, 255, 0.8) !important;
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 5px;
        }
        .nav-link.active {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 5px;
        }
        .ticket-list .list-group-item {
            border: none;
            border-radius: 10px;
            margin-bottom: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .ticket-list .list-group-item.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            box-shadow: 0 6px 18px rgba(102, 126, 234, 0.4);
        }
        .message-bubble {
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 12px;
        }
        .message-admin {
            background: rgba(102, 126, 234, 0.1);
            border: 1px solid rgba(102, 126, 234, 0.2);
        }
        .message-user {
            background: rgba(46, 204, 113, 0.1);
            border: 1px solid rgba(46, 204, 113, 0.2);
        }
        .message-internal {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
        }
        .message-meta {
            font-size: 0.85rem;
            color: #6c757d;
        }
        .ticket-pagination .page-link {
            border-radius: 8px;
        }
        .w-md-auto {
            width: 100%;
        }
        @media (min-width: 768px) {
            .w-md-auto {
                width: auto !important;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 admin-sidebar p-0">
            <?= renderAdminSidebar('support_tickets'); ?>
        </div>
        <div class="col-md-9 col-lg-10 admin-content">
            <div class="p-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4 gap-3">
                    <div>
                        <h2 class="mb-0"><i class="fas fa-life-ring me-2"></i>Support Tickets</h2>
                        <p class="text-muted mb-0">Manage user support requests, assignments, and responses.</p>
                    </div>
                    <form class="d-flex flex-wrap gap-2" method="GET">
                        <select class="form-select" name="status" onchange="this.form.submit()">
                            <?php foreach ($statusOptions as $key => $label): ?>
                                <option value="<?= htmlspecialchars($key) ?>" <?= ($statusFilter === $key || ($statusFilter === '' && $key === 'all')) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select class="form-select" name="assigned" onchange="this.form.submit()">
                            <option value="all" <?= $assignedFilter === '' || $assignedFilter === 'all' ? 'selected' : '' ?>>All assignments</option>
                            <option value="me" <?= $assignedFilter === 'me' ? 'selected' : '' ?>>Assigned to me</option>
                            <option value="unassigned" <?= $assignedFilter === 'unassigned' ? 'selected' : '' ?>>Unassigned</option>
                            <?php foreach ($adminUsers as $adminUser): ?>
                                <option value="<?= (int) $adminUser['id'] ?>" <?= (string) $assignedFilter === (string) $adminUser['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($adminUser['username']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($selectedTicketId): ?>
                            <input type="hidden" name="ticket" value="<?= (int) $selectedTicketId ?>">
                        <?php endif; ?>
                    </form>
                </div>

                <div class="row g-3 mb-4">
                    <?php
                    $statCards = [
                        ['label' => 'Total', 'value' => $ticketStats['total'] ?? 0, 'icon' => 'fa-ticket', 'class' => 'primary'],
                        ['label' => 'Open', 'value' => $ticketStats['open'] ?? 0, 'icon' => 'fa-inbox', 'class' => 'success'],
                        ['label' => 'In Progress', 'value' => $ticketStats['in_progress'] ?? 0, 'icon' => 'fa-spinner', 'class' => 'warning'],
                        ['label' => 'Resolved', 'value' => $ticketStats['resolved'] ?? 0, 'icon' => 'fa-check-circle', 'class' => 'info'],
                        ['label' => 'Closed', 'value' => $ticketStats['closed'] ?? 0, 'icon' => 'fa-lock', 'class' => 'secondary'],
                        ['label' => 'Unassigned', 'value' => $ticketStats['unassigned'] ?? 0, 'icon' => 'fa-user-clock', 'class' => 'danger'],
                    ];
                    ?>
                    <?php foreach ($statCards as $card): ?>
                        <div class="col-6 col-md-4 col-xl-2">
                            <div class="card shadow-sm border-0 h-100">
                                <div class="card-body text-center">
                                    <div class="text-<?= htmlspecialchars($card['class']) ?> mb-2">
                                        <i class="fas <?= htmlspecialchars($card['icon']) ?> fa-lg"></i>
                                    </div>
                                    <h5 class="fw-bold mb-0"><?= (int) $card['value'] ?></h5>
                                    <div class="text-muted small text-uppercase"><?= htmlspecialchars($card['label']) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php displayMessage(); ?>

                <div class="row g-4">
                    <div class="col-lg-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Ticket Queue</h5>
                            </div>
                            <div class="card-body ticket-list">
                                <?php if (empty($tickets)): ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p class="mb-0">No tickets match the selected filters.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($tickets as $ticket): ?>
                                            <?php
                                                $linkParams = [
                                                    'ticket' => (int) $ticket['id'],
                                                ];
                                                if ($statusFilter !== '' && $statusFilter !== 'all') {
                                                    $linkParams['status'] = $statusFilter;
                                                }
                                                if ($assignedFilter !== '' && $assignedFilter !== 'all') {
                                                    $linkParams['assigned'] = $assignedFilter;
                                                }
                                                if ($page > 1) {
                                                    $linkParams['page'] = $page;
                                                }
                                            ?>
                                            <a class="list-group-item list-group-item-action<?= (int) $ticket['id'] === (int) $selectedTicketId ? ' active' : '' ?>"
                                               href="<?= htmlspecialchars(buildTicketLink($linkParams)) ?>">
                                                <div class="d-flex w-100 justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1"><?= htmlspecialchars($ticket['subject']) ?></h6>
                                                        <small class="text-muted">#<?= (int) $ticket['id'] ?> &middot; <?= htmlspecialchars($ticket['user_name'] ?? 'Unknown user') ?></small>
                                                    </div>
                                                    <span class="badge bg-secondary text-uppercase"><?= htmlspecialchars($statusLabels[$ticket['status']] ?? ucfirst($ticket['status'])) ?></span>
                                                </div>
                                                <div class="d-flex justify-content-between mt-2">
                                                    <small class="text-muted">
                                                        <i class="fas fa-clock me-1"></i><?= $ticket['updated_at'] ? date('M d, Y H:i', strtotime($ticket['updated_at'])) : 'Unknown' ?>
                                                    </small>
                                                    <?php if (!empty($ticket['priority'])): ?>
                                                        <small class="text-muted text-uppercase">Priority: <?= htmlspecialchars($priorityLabels[$ticket['priority']] ?? ucfirst($ticket['priority'])) ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if ($totalPages > 1): ?>
                                        <?php
                                            $prevParams = $paginationBaseParams;
                                            if ($page > 2) {
                                                $prevParams['page'] = $page - 1;
                                            }
                                            $nextParams = $paginationBaseParams;
                                            if ($page < $totalPages) {
                                                $nextParams['page'] = $page + 1;
                                            }
                                            $startPage = max(1, $page - 2);
                                            $endPage = min($totalPages, $page + 2);
                                        ?>
                                        <nav aria-label="Ticket pagination" class="ticket-pagination mt-3">
                                            <ul class="pagination pagination-sm justify-content-center mb-0">
                                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                                    <a class="page-link" href="<?= $page <= 1 ? '#' : htmlspecialchars(buildTicketLink($prevParams)) ?>" tabindex="<?= $page <= 1 ? '-1' : '0' ?>">Prev</a>
                                                </li>
                                                <?php if ($startPage > 1): ?>
                                                    <?php
                                                        $firstParams = $paginationBaseParams;
                                                        unset($firstParams['page']);
                                                    ?>
                                                    <li class="page-item <?= $page === 1 ? 'active' : '' ?>">
                                                        <a class="page-link" href="<?= htmlspecialchars(buildTicketLink($firstParams)) ?>">1</a>
                                                    </li>
                                                    <?php if ($startPage > 2): ?>
                                                        <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                <?php for ($p = $startPage; $p <= $endPage; $p++): ?>
                                                    <?php
                                                        if ($p === 1 && $startPage === 1) {
                                                            $pageParams = $paginationBaseParams;
                                                        } else {
                                                            $pageParams = $paginationBaseParams;
                                                            if ($p > 1) {
                                                                $pageParams['page'] = $p;
                                                            }
                                                        }
                                                    ?>
                                                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                                        <a class="page-link" href="<?= htmlspecialchars(buildTicketLink($pageParams)) ?>"><?= $p ?></a>
                                                    </li>
                                                <?php endfor; ?>
                                                <?php if ($endPage < $totalPages): ?>
                                                    <?php if ($endPage < $totalPages - 1): ?>
                                                        <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                                                    <?php endif; ?>
                                                    <?php
                                                        $lastParams = $paginationBaseParams;
                                                        if ($totalPages > 1) {
                                                            $lastParams['page'] = $totalPages;
                                                        }
                                                    ?>
                                                    <li class="page-item <?= $page === $totalPages ? 'active' : '' ?>">
                                                        <a class="page-link" href="<?= htmlspecialchars(buildTicketLink($lastParams)) ?>"><?= $totalPages ?></a>
                                                    </li>
                                                <?php endif; ?>
                                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                                    <a class="page-link" href="<?= $page >= $totalPages ? '#' : htmlspecialchars(buildTicketLink($nextParams)) ?>" tabindex="<?= $page >= $totalPages ? '-1' : '0' ?>">Next</a>
                                                </li>
                                            </ul>
                                        </nav>
                                        <div class="text-center text-muted small mt-2">Showing page <?= $page ?> of <?= $totalPages ?> (<?= $totalTickets ?> tickets)</div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="mb-1">Ticket Details</h5>
                                    <?php if ($selectedTicket): ?>
                                        <div class="text-muted small">Created <?= $selectedTicket['created_at'] ? date('M d, Y H:i', strtotime($selectedTicket['created_at'])) : 'Unknown' ?></div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($selectedTicket): ?>
                                    <span class="badge bg-primary text-uppercase"><?= htmlspecialchars($statusLabels[$selectedTicket['status']] ?? ucfirst($selectedTicket['status'])) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <?php if (!$selectedTicket): ?>
                                    <div class="text-center text-muted py-5">
                                        <i class="fas fa-headset fa-3x mb-3"></i>
                                        <p class="mb-0">Select a ticket from the queue to view its details.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="mb-4">
                                        <h4><?= htmlspecialchars($selectedTicket['subject']) ?></h4>
                                        <div class="row g-3 small">
                                            <div class="col-md-6">
                                                <strong>Submitted by:</strong> <?= htmlspecialchars($selectedTicket['user_name'] ?? 'Unknown user') ?>
                                                <?php if (!empty($selectedTicket['user_email'])): ?>
                                                    <br><a href="mailto:<?= htmlspecialchars($selectedTicket['user_email']) ?>"><?= htmlspecialchars($selectedTicket['user_email']) ?></a>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-6">
                                                <strong>Priority:</strong> <?= htmlspecialchars($priorityLabels[$selectedTicket['priority']] ?? ucfirst($selectedTicket['priority'])) ?><br>
                                                <strong>Assigned:</strong>
                                                <?= $selectedTicket['assigned_username'] ? htmlspecialchars($selectedTicket['assigned_username']) : '<span class="text-muted">Unassigned</span>' ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <h6 class="text-uppercase text-muted mb-3">Conversation</h6>
                                        <?php if (empty($ticketMessages)): ?>
                                            <div class="alert alert-info">No messages yet.</div>
                                        <?php else: ?>
                                            <?php foreach ($ticketMessages as $message): ?>
                                                <?php
                                                    $authorType = $message['author_type'] ?? 'user';
                                                    $classes = ['message-bubble'];
                                                    if (!empty($message['is_internal'])) {
                                                        $classes[] = 'message-internal';
                                                    } elseif ($authorType === 'admin') {
                                                        $classes[] = 'message-admin';
                                                    } else {
                                                        $classes[] = 'message-user';
                                                    }
                                                    $authorLabel = $authorType === 'admin' ? 'Admin' : 'User';
                                                    if (!empty($message['username'])) {
                                                        $authorLabel = $message['username'];
                                                    }
                                                ?>
                                                <div class="<?= implode(' ', $classes) ?>">
                                                    <div class="message-meta mb-1">
                                                        <strong><?= htmlspecialchars($authorLabel) ?></strong>
                                                        <?php if (!empty($message['is_internal'])): ?>
                                                            <span class="badge bg-warning text-dark ms-2">Internal</span>
                                                        <?php endif; ?>
                                                        <span class="ms-2">
                                                            <i class="fas fa-clock me-1"></i><?= $message['created_at'] ? date('M d, Y H:i', strtotime($message['created_at'])) : 'Unknown' ?>
                                                        </span>
                                                    </div>
                                                    <div><?= nl2br(htmlspecialchars($message['message'])) ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>

                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <div class="card border-0 shadow-sm">
                                                <div class="card-body">
                                                    <h6 class="text-uppercase text-muted mb-3">Assignment</h6>
                                                    <form method="POST">
                                                        <input type="hidden" name="action" value="assign_ticket">
                                                        <input type="hidden" name="ticket_id" value="<?= (int) $selectedTicket['id'] ?>">
                                                        <input type="hidden" name="page" value="<?= $page ?>">
                                                        <div class="mb-3">
                                                            <select class="form-select" name="assignee">
                                                                <option value="">Unassigned</option>
                                                                <?php foreach ($adminUsers as $adminUser): ?>
                                                                    <option value="<?= (int) $adminUser['id'] ?>" <?= (int) $selectedTicket['assigned_to'] === (int) $adminUser['id'] ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($adminUser['username']) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <button type="submit" class="btn btn-outline-primary w-100 w-md-auto">
                                                            <i class="fas fa-user-plus me-1"></i>Update Assignment
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card border-0 shadow-sm">
                                                <div class="card-body">
                                                    <h6 class="text-uppercase text-muted mb-3">Status</h6>
                                                    <form method="POST">
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="ticket_id" value="<?= (int) $selectedTicket['id'] ?>">
                                                        <input type="hidden" name="page" value="<?= $page ?>">
                                                        <div class="mb-3">
                                                            <select class="form-select" name="status">
                                                                <?php foreach ($statusLabels as $key => $label): ?>
                                                                    <option value="<?= htmlspecialchars($key) ?>" <?= $selectedTicket['status'] === $key ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($label) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <button type="submit" class="btn btn-outline-success w-100 w-md-auto">
                                                            <i class="fas fa-clipboard-check me-1"></i>Update Status
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card border-0 shadow-sm mt-4">
                                        <div class="card-body">
                                            <h6 class="text-uppercase text-muted mb-3">Post a Response</h6>
                                            <form method="POST">
                                                <input type="hidden" name="action" value="add_reply">
                                                <input type="hidden" name="ticket_id" value="<?= (int) $selectedTicket['id'] ?>">
                                                <input type="hidden" name="page" value="<?= $page ?>">
                                                <div class="mb-3">
                                                    <label class="form-label" for="replyMessage">Message</label>
                                                    <textarea class="form-control" name="message" id="replyMessage" rows="4" placeholder="Write your response..." required></textarea>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" name="is_internal" value="1" id="internalNote">
                                                    <label class="form-check-label" for="internalNote">Mark as internal note (hidden from user)</label>
                                                </div>
                                                <button type="submit" class="btn btn-primary w-100 w-md-auto">
                                                    <i class="fas fa-paper-plane me-1"></i>Send Response
                                                </button>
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
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
