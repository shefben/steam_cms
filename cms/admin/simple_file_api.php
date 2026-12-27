<?php
/**
 * Lists the pictures of a folder for js/reliable-file-picker.js, which every admin
 * page loads. The pickers are on store pages; content pages pick pictures too.
 */
require_once __DIR__ . '/../admin_files.php';
cms_admin_guard(['manage_store', 'manage_pages'], true, true);
if (($_POST['action'] ?? $_GET['action'] ?? '') !== 'list') {
    cms_admin_refuse('Unknown action', true, 400);
}
try {
    $files = cms_admin_list_files($_POST['path'] ?? $_GET['path'] ?? 'images');
} catch (DomainException $e) {
    cms_admin_refuse($e->getMessage(), true, 400);
}
header('Content-Type: application/json');
echo json_encode(['success' => true, 'files' => array_map(fn(array $file): array => ['name' => $file['name'], 'path' => $file['path'], 'type' => 'file',
    'size' => $file['bytes'], 'url' => '/' . $file['path']], $files)], JSON_INVALID_UTF8_SUBSTITUTE);
