<?php
/**
 * AJAX Endpoint - Get DNS History
 * Author: MiniMax Agent
 */

require_once '../includes/functions.php';
require_once '../includes/enhanced_functions.php';

header('Content-Type: application/json');

startSession();

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$user = getCurrentUser();
$subdomain_id = intval($_POST['subdomain_id'] ?? 0);

if (!$subdomain_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid subdomain ID']);
    exit;
}

// Verify ownership
$pdo = getDB();
$stmt = $pdo->prepare("SELECT id FROM subdomains WHERE id = ? AND user_id = ?");
$stmt->execute([$subdomain_id, $user['id']]);

if (!$stmt->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

try {
    $dnsHistory = new DNSHistory();
    $history = $dnsHistory->getSubdomainHistory($subdomain_id, 20);
    
    echo json_encode([
        'success' => true,
        'history' => $history
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load history']);
}
?>
