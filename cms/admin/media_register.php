<?php
/** Enters a file of the media folder into the media library, for js/file-picker.js. */
require_once __DIR__ . '/../media_files.php';
cms_admin_guard(['manage_pages'], true);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    cms_admin_refuse('No filename provided', true, 405);
}
try {
    [$id, $new] = cms_media_register($_POST['filename'] ?? null);
} catch (DomainException $e) {
    cms_admin_refuse($e->getMessage(), true, 400);
} catch (RuntimeException $e) {
    cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
    cms_admin_refuse('This did not work. Please try again later.', true, 500);
}
header('Content-Type: application/json');
echo json_encode(['success' => true, 'error' => '', 'message' => $new ? 'File registered successfully' : 'File already registered', 'id' => $id]);
