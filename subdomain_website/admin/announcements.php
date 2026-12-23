<?php
/**
 * Admin Announcement Management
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

$user = getCurrentUser();
$settings = getAnnouncementSettings();
$activeAnnouncement = getActiveAnnouncement();
$currentFormat = $settings['content_format'] ?? 'html';
$currentRaw = $settings['content_raw'] ?? '';
$currentHtml = $settings['content_html'] ?? '';
$currentActive = !empty($settings['is_active']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_announcement') {
        $format = $_POST['content_format'] ?? 'html';
        $rawContent = $_POST['content_raw'] ?? '';
        $htmlContent = $_POST['content_html'] ?? '';
        $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1';

        $result = saveAnnouncement($rawContent, $htmlContent, $format, $isActive, (int) ($user['id'] ?? 0));
        showMessage($result['message'], $result['success'] ? 'success' : 'error');

        if ($result['success']) {
            $settings = getAnnouncementSettings();
            $activeAnnouncement = getActiveAnnouncement();
            $currentFormat = $settings['content_format'] ?? 'html';
            $currentRaw = $settings['content_raw'] ?? '';
            $currentHtml = $settings['content_html'] ?? '';
            $currentActive = !empty($settings['is_active']);
        }
    }
}

$pageTitle = 'Announcements';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle . ' - ' . getSiteDisplayName()) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/toastui-editor.min.css">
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
        .toastui-editor-defaultUI {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        .editor-toolbar-tip {
            font-size: 0.875rem;
        }
        .announcement-preview {
            max-height: 240px;
            overflow-y: auto;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 admin-sidebar p-0">
                <?= renderAdminSidebar('announcements'); ?>
            </div>
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1 class="mb-0"><i class="fas fa-bullhorn"></i> Announcements</h1>
                            <p class="text-muted mb-0">Create, preview, and publish system-wide announcements.</p>
                        </div>
                        <div>
                            <span class="badge <?= $activeAnnouncement ? 'bg-success' : 'bg-secondary' ?>">
                                <?= $activeAnnouncement ? 'Active announcement live' : 'No active announcement' ?>
                            </span>
                        </div>
                    </div>

                    <?php displayMessage(); ?>

                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="card shadow-sm border-0">
                                <div class="card-header bg-white border-0">
                                    <h5 class="mb-0 text-primary"><i class="fas fa-edit"></i> Compose Announcement</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" id="announcementForm">
                                        <input type="hidden" name="action" value="save_announcement">
                                        <input type="hidden" name="content_html" id="announcementHtmlInput">
                                        <input type="hidden" name="content_raw" id="announcementRawInput">

                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="announcementActive" name="is_active" value="1" <?= $currentActive ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="announcementActive">Display announcement to users</label>
                                        </div>

                                        <div class="row g-3 mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label">Content Format</label>
                                                <select class="form-select" name="content_format" id="announcementFormat">
                                                    <option value="html" <?= $currentFormat === 'html' ? 'selected' : '' ?>>HTML (WYSIWYG)</option>
                                                    <option value="markdown" <?= $currentFormat === 'markdown' ? 'selected' : '' ?>>Markdown</option>
                                                    <option value="text" <?= $currentFormat === 'text' ? 'selected' : '' ?>>Plain Text</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 d-flex align-items-end">
                                                <div class="form-text editor-toolbar-tip w-100">
                                                    Use the toolbar to style your announcement. Switching to Markdown mode is automatic when selected.
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Announcement Content</label>
                                            <div id="announcementEditor"></div>
                                        </div>

                                        <div class="alert alert-info editor-toolbar-tip">
                                            <i class="fas fa-lightbulb"></i>
                                            HTML announcements render exactly as composed. Markdown converts on save, and plain text strips formatting.
                                        </div>

                                        <div class="d-flex justify-content-end gap-2">
                                            <a href="../dashboard.php" class="btn btn-outline-secondary">
                                                <i class="fas fa-eye"></i> View User Dashboard
                                            </a>
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save"></i> Save Announcement
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card shadow-sm border-0 mb-4">
                                <div class="card-header bg-white border-0">
                                    <h5 class="mb-0 text-primary"><i class="fas fa-broadcast-tower"></i> Current Status</h5>
                                </div>
                                <div class="card-body">
                                    <?php if ($activeAnnouncement): ?>
                                        <p class="text-success"><i class="fas fa-check-circle"></i> Announcement is live for end users.</p>
                                        <?php if (!empty($activeAnnouncement['updated_at'])): ?>
                                            <p class="text-muted mb-1">Updated: <?= date('M j, Y H:i', strtotime($activeAnnouncement['updated_at'])) ?></p>
                                        <?php endif; ?>
                                        <div class="announcement-preview border p-3 bg-light">
                                            <?= $activeAnnouncement['content_html'] ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted mb-0">No announcement is currently active. Save and enable one to broadcast updates.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="card shadow-sm border-0">
                                <div class="card-header bg-white border-0">
                                    <h5 class="mb-0 text-primary"><i class="fas fa-history"></i> Last Saved Draft</h5>
                                </div>
                                <div class="card-body">
                                    <?php if ($settings): ?>
                                        <p class="mb-1"><strong>Format:</strong> <?= htmlspecialchars(strtoupper($currentFormat)) ?></p>
                                        <?php if (!empty($settings['updated_at'])): ?>
                                            <p class="text-muted">Last updated <?= date('M j, Y H:i', strtotime($settings['updated_at'])) ?></p>
                                        <?php endif; ?>
                                        <div class="announcement-preview border p-3 bg-light">
                                            <?= $currentHtml !== '' ? $currentHtml : nl2br(htmlspecialchars($currentRaw)) ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted mb-0">No drafts saved yet. Compose an announcement to get started.</p>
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
    <script src="https://uicdn.toast.com/editor/latest/toastui-editor-all.min.js"></script>
    <script>
        (function () {
            const formatSelect = document.getElementById('announcementFormat');
            const htmlInput = document.getElementById('announcementHtmlInput');
            const rawInput = document.getElementById('announcementRawInput');
            const initialFormat = <?= json_encode($currentFormat) ?>;
            const initialHtml = <?= json_encode($currentHtml, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            const initialRaw = <?= json_encode($currentRaw, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

            const editor = new toastui.Editor({
                el: document.querySelector('#announcementEditor'),
                height: '420px',
                initialEditType: initialFormat === 'markdown' ? 'markdown' : 'wysiwyg',
                previewStyle: 'vertical',
                initialValue: initialFormat === 'markdown' ? (initialRaw || '') : (initialHtml || initialRaw || ''),
                usageStatistics: false,
                hideModeSwitch: true
            });

            if (initialFormat === 'html' && initialHtml) {
                editor.setHTML(initialHtml);
            } else if (initialFormat === 'markdown' && initialRaw) {
                editor.setMarkdown(initialRaw);
            } else if (initialFormat === 'text' && initialRaw) {
                editor.setMarkdown(initialRaw);
            }

            function applyEditorMode(format) {
                if (format === 'html') {
                    editor.changeMode('wysiwyg', true);
                } else {
                    editor.changeMode('markdown', true);
                }
            }

            applyEditorMode(initialFormat);

            formatSelect.addEventListener('change', function () {
                applyEditorMode(this.value);
            });

            document.getElementById('announcementForm').addEventListener('submit', function () {
                const selectedFormat = formatSelect.value;
                let rawValue = '';
                let htmlValue = '';

                if (selectedFormat === 'html') {
                    htmlValue = editor.getHTML();
                    rawValue = htmlValue;
                } else if (selectedFormat === 'markdown') {
                    rawValue = editor.getMarkdown();
                    htmlValue = editor.getHTML();
                } else {
                    const temp = document.createElement('div');
                    temp.innerHTML = editor.getHTML();
                    rawValue = (temp.textContent || temp.innerText || '').trim();
                    htmlValue = '';
                }

                rawInput.value = rawValue.trim();
                htmlInput.value = htmlValue.trim();
            });
        })();
    </script>
</body>
</html>
