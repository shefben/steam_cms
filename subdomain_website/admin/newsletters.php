<?php
/**
 * Email Campaign Management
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
$groups = getAdminGroupsSummary();
$activeGroups = array_values(array_filter($groups, function (array $group): bool {
    return !empty($group['is_active']);
}));
$canTargetGroups = !empty($activeGroups);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'send_campaign') {
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $isHtml = isset($_POST['is_html']) && $_POST['is_html'] === '1';
        $bodyHtml = $isHtml ? trim((string) ($_POST['body_html'] ?? '')) : '';
        $bodyTextFallback = trim((string) ($_POST['fallback_body_text'] ?? ''));
        $plainBodyText = trim((string) ($_POST['plain_body_text'] ?? ''));
        $targetType = ($_POST['target_type'] ?? 'all') === 'group' ? 'group' : 'all';
        $selectedGroups = $targetType === 'group' ? (array) ($_POST['target_groups'] ?? []) : [];
        $groupIds = array_values(array_unique(array_map('intval', $selectedGroups)));

        $errors = [];

        if ($subject === '') {
            $errors[] = 'Subject is required.';
        }

        if ($isHtml) {
            if ($bodyHtml === '') {
                $errors[] = 'HTML content cannot be empty when sending HTML emails.';
            }
            if ($bodyTextFallback === '') {
                $bodyTextFallback = strip_tags($bodyHtml);
            }
        } else {
            if ($plainBodyText === '') {
                $errors[] = 'Plain text content is required when HTML mode is disabled.';
            }
        }

        if ($targetType === 'group') {
            if (!$canTargetGroups) {
                $errors[] = 'There are no active groups available. Enable or create a group before targeting specific audiences.';
            } elseif (empty($groupIds)) {
                $errors[] = 'Please choose at least one group to target.';
            }
        }

        if (empty($errors)) {
            $finalBodyText = $isHtml ? $bodyTextFallback : $plainBodyText;
            $result = dispatchEmailCampaign($subject, $bodyHtml, $finalBodyText !== '' ? $finalBodyText : null, $isHtml, $targetType, $groupIds, $adminId);
            $message = $result['message'] ?? ($result['success'] ? 'Campaign dispatched.' : 'Failed to dispatch campaign.');
            showMessage($message, $result['success'] ? 'success' : 'error');
            redirect('newsletters.php');
        }

        foreach ($errors as $error) {
            showMessage($error, 'error');
        }
    }
}

$campaigns = getEmailCampaigns(25);

function formatCampaignStatus(string $status): string
{
    switch ($status) {
        case 'sending':
            return 'Sending';
        case 'sent':
            return 'Sent';
        case 'failed':
            return 'Failed';
        default:
            return ucfirst($status);
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Campaigns - <?= htmlspecialchars(getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" rel="stylesheet">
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
        .card.shadow-sm {
            border: none;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08) !important;
        }
        #editorContainer {
            height: 300px;
        }
        .ql-toolbar.ql-snow {
            border-top-left-radius: 0.75rem;
            border-top-right-radius: 0.75rem;
        }
        .ql-container.ql-snow {
            border-bottom-left-radius: 0.75rem;
            border-bottom-right-radius: 0.75rem;
        }
        .campaign-status-sent {
            color: #198754;
            font-weight: 600;
        }
        .campaign-status-failed {
            color: #dc3545;
            font-weight: 600;
        }
        .campaign-status-sending {
            color: #0d6efd;
            font-weight: 600;
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 admin-sidebar p-0">
            <?= renderAdminSidebar('newsletters'); ?>
        </div>
        <div class="col-md-9 col-lg-10 admin-content">
            <div class="p-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4 gap-3">
                    <div>
                        <h2 class="mb-0"><i class="fas fa-envelope-open-text me-2"></i>Email Campaigns</h2>
                        <p class="text-muted mb-0">Send announcements or updates to all users or specific access groups.</p>
                    </div>
                </div>

                <?php displayMessage(); ?>

                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-paper-plane me-2"></i>Create Campaign</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" id="campaignForm">
                                    <input type="hidden" name="action" value="send_campaign">
                                    <input type="hidden" name="body_html" id="bodyHtmlInput">
                                    <div class="mb-3">
                                        <label class="form-label">Subject</label>
                                        <input type="text" class="form-control" name="subject" placeholder="Exciting update for our community" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Target Audience</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="target_type" id="targetAll" value="all" checked>
                                            <label class="form-check-label" for="targetAll">All verified users</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="target_type" id="targetGroups" value="group" <?= $canTargetGroups ? '' : 'disabled' ?>>
                                            <label class="form-check-label" for="targetGroups">Specific access groups</label>
                                            <?php if (!$canTargetGroups): ?>
                                                <div class="text-muted small ms-4">Enable or create at least one active group to use this option.</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="mt-2" id="groupSelector" style="<?= $canTargetGroups ? 'display:none;' : '' ?>">
                                            <?php if (!$canTargetGroups): ?>
                                                <div class="alert alert-warning mb-0">No active groups available. Create or enable groups to target specific audiences.</div>
                                            <?php else: ?>
                                                <label class="form-label">Select groups</label>
                                                <select class="form-select" name="target_groups[]" multiple size="5">
                                                    <?php foreach ($activeGroups as $group): ?>
                                                        <option value="<?= (int) $group['id'] ?>">
                                                            <?= htmlspecialchars($group['group_name'] ?? ('Group #' . $group['id'])) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="form-text">Hold Ctrl (Cmd on macOS) to select multiple groups.</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Content Mode</label>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" id="htmlToggle" name="is_html" value="1" checked>
                                            <label class="form-check-label" for="htmlToggle">Use rich HTML editor (disable for plain-text campaigns)</label>
                                        </div>
                                    </div>
                                    <div class="mb-3" id="htmlEditorWrapper">
                                        <label class="form-label">HTML Content</label>
                                        <div id="editorContainer"></div>
                                        <div class="form-text">You can use <code>{{username}}</code> and <code>{{email}}</code> placeholders.</div>
                                    </div>
                                    <div class="mb-3" id="plainTextWrapper" style="display:none;">
                                        <label class="form-label">Plain Text Content</label>
                                        <textarea class="form-control" name="plain_body_text" rows="8" placeholder="Write your message..."></textarea>
                                        <div class="form-text">Placeholders <code>{{username}}</code> and <code>{{email}}</code> are supported.</div>
                                    </div>
                                    <div class="mb-3" id="htmlPlainTextHelper">
                                        <label class="form-label">Plain Text Fallback</label>
                                        <textarea class="form-control" name="fallback_body_text" rows="5" placeholder="Optional fallback text for HTML campaigns"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-share-square me-1"></i>Send Campaign
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Campaigns</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($campaigns)): ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-folder-open fa-3x mb-3"></i>
                                        <p class="mb-0">No campaigns have been sent yet.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead>
                                                <tr>
                                                    <th>Subject</th>
                                                    <th>Audience</th>
                                                    <th>Status</th>
                                                    <th>Sent</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($campaigns as $campaign): ?>
                                                    <?php
                                                        $statusClass = 'campaign-status-' . ($campaign['status'] ?? 'sending');
                                                        $statusLabel = formatCampaignStatus((string) ($campaign['status'] ?? 'sending'));
                                                        $audience = ($campaign['target_type'] ?? 'all') === 'group' ? 'Groups' : 'All Users';
                                                    ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?= htmlspecialchars($campaign['subject'] ?? 'Untitled') ?></strong><br>
                                                            <small class="text-muted">Created <?= $campaign['created_at'] ? date('M d, Y H:i', strtotime($campaign['created_at'])) : 'Unknown' ?></small>
                                                        </td>
                                                        <td><?= htmlspecialchars($audience) ?></td>
                                                        <td><span class="<?= htmlspecialchars($statusClass) ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
                                                        <td>
                                                            <?php if (!empty($campaign['sent_at'])): ?>
                                                                <?= date('M d, Y H:i', strtotime($campaign['sent_at'])) ?><br>
                                                                <small class="text-muted">Success: <?= (int) ($campaign['success_count'] ?? 0) ?> / <?= (int) ($campaign['total_recipients'] ?? 0) ?></small>
                                                            <?php else: ?>
                                                                <span class="text-muted">Pending</span>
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
                </div>

            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js"></script>
<script>
    const htmlToggle = document.getElementById('htmlToggle');
    const htmlEditorWrapper = document.getElementById('htmlEditorWrapper');
    const htmlPlainTextHelper = document.getElementById('htmlPlainTextHelper');
    const plainTextWrapper = document.getElementById('plainTextWrapper');
    const groupSelector = document.getElementById('groupSelector');
    const targetAll = document.getElementById('targetAll');
    const targetGroups = document.getElementById('targetGroups');
    const form = document.getElementById('campaignForm');
    const bodyHtmlInput = document.getElementById('bodyHtmlInput');

    const quill = new Quill('#editorContainer', {
        theme: 'snow',
        placeholder: 'Design your message...'
    });

    function toggleEditorMode() {
        if (htmlToggle.checked) {
            htmlEditorWrapper.style.display = '';
            htmlPlainTextHelper.style.display = '';
            plainTextWrapper.style.display = 'none';
        } else {
            htmlEditorWrapper.style.display = 'none';
            htmlPlainTextHelper.style.display = 'none';
            plainTextWrapper.style.display = '';
        }
    }

    function toggleGroupSelector() {
        if (targetGroups.disabled) {
            return;
        }

        groupSelector.style.display = targetGroups.checked ? '' : 'none';
    }

    htmlToggle.addEventListener('change', toggleEditorMode);
    targetAll.addEventListener('change', toggleGroupSelector);
    targetGroups.addEventListener('change', toggleGroupSelector);

    toggleEditorMode();
    toggleGroupSelector();

    form.addEventListener('submit', function () {
        if (htmlToggle.checked) {
            bodyHtmlInput.value = quill.root.innerHTML.trim();
        } else {
            bodyHtmlInput.value = '';
        }
    });
</script>
</body>
</html>
