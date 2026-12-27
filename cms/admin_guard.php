<?php
/**
 * Start of an admin page or endpoint, before it does anything:
 *
 *     require_once __DIR__ . '/../admin_guard.php';
 *     cms_admin_guard(['manage_store']);
 *     require_once 'admin_header.php';
 *
 * Refusals are JSON for scripts, else a page of the panel.
 */
require_once __DIR__ . '/community_bridge.php';

/**
 * Ends the request unless an administrator with one of the permissions is logged
 * in ([]: every administrator), and a POST comes from a page of the panel.
 * $json: for files that always answer with JSON. $readsByPost: for files whose
 * scripts also read by POST; they call cms_admin_check_token() for changes.
 */
function cms_admin_guard(array $permissions, bool $json = false, bool $readsByPost = false): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $script = $json || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    cms_admin_check_size($script);
    try {
        if ($script && !cms_current_admin() && !cms_validate_admin_token((string)($_COOKIE['cms_admin_token'] ?? ''))) {
            cms_admin_refuse('Please log in again.', true, 401);
        }
        // Logs in by cookie, or goes to the login page.
        require_once __DIR__ . '/admin/admin_auth.php';

        if ($permissions && !array_filter($permissions, 'cms_has_permission')) {
            try {
                cms_admin_log('Access denied: ' . basename($_SERVER['SCRIPT_NAME'] ?? ''));
            } catch (PDOException $e) {
                error_log('Could not log a refused admin page: ' . basename($_SERVER['SCRIPT_NAME'] ?? ''));
            }
            cms_admin_refuse('Access denied.', $script);
        }
    } catch (PDOException $e) {
        cms_database_unavailable($script);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$readsByPost) {
        cms_admin_check_token($script);
    }
    if ($permissions) {
        cms_after_permission(null, true);
    }
}

/**
 * Ends the request when more was sent than PHP takes: it then drops all of it, and
 * a page would look as if there was nothing to save. Pages with uploads that do not
 * use cms_admin_guard() call this first.
 */
function cms_admin_check_size(?bool $script = null): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > ini_parse_quantity((string)ini_get('post_max_size'))
        && ini_parse_quantity((string)ini_get('post_max_size')) > 0) {
        cms_admin_refuse('This was too large, so nothing was saved. At most ' . ini_get('post_max_size') . ' can be sent at once.',
            $script ?? strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest', 413);
    }
}

/** Ends the request unless it was sent by a page of the panel. */
function cms_admin_check_token(bool $script): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !cms_verify_csrf($token)) {
        cms_admin_refuse('This page is out of date, so nothing was changed. Please reload it.', $script);
    }
}

function cms_admin_refuse(string $message, bool $script, int $status = 403): never
{
    if (!$script) {
        cms_community_refuse($message, false, $status);
    }
    http_response_code($status);
    header('Content-Type: application/json');
    // Both spellings: the scripts of the panel differ in what they read.
    echo json_encode(['ok' => false, 'success' => false, 'message' => $message, 'error' => $message]);
    exit;
}

/** The token as a field of a form. */
function cms_admin_token_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(cms_get_csrf_token()) . '">';
}
