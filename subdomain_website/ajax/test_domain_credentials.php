<?php
/**
 * Test Domain Credentials AJAX Endpoint
 * Author: MiniMax Agent
 */

header('Content-Type: application/json');

require_once '../includes/functions.php';
require_once '../includes/api_functions.php';
require_once '../includes/dns_providers.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

$domainId = intval($data['domain_id'] ?? 0);

if (!$domainId) {
    echo json_encode(['success' => false, 'message' => 'Domain ID required']);
    exit;
}

try {
    $result = testDomainCredentials($domainId);
    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error testing credentials: ' . $e->getMessage()]);
}
?>
