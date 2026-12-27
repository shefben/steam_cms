<?php
/** A picture for a capsule of the 2005 front page (storefront_main.php). Answers JSON. */
require_once __DIR__ . '/../admin_guard.php';
cms_admin_guard(['manage_store'], true);
require_once __DIR__ . '/../store_capsules.php';

header('Content-Type: application/json');
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new DomainException('No file uploaded');
    }
    $image = cms_store_capsule_upload($_FILES['file'] ?? null, $_POST['position'] ?? '', $_POST['appid'] ?? 0);
    cms_admin_log('Uploaded front page capsule ' . $image);
    echo json_encode(['ok' => true, 'image' => $image]);
} catch (DomainException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    cms_log_php_error('exception', $e->getMessage(), $e->getFile(), $e->getLine());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'The picture could not be stored.']);
}
