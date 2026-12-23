<?php
/**
 * Get Domain Details AJAX Endpoint
 * Author: MiniMax Agent
 */

header('Content-Type: application/json');

require_once '../includes/functions.php';
require_once '../includes/api_functions.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$domainId = intval($_GET['domain_id'] ?? 0);

if (!$domainId) {
    echo json_encode(['success' => false, 'message' => 'Domain ID required']);
    exit;
}

try {
    $pdo = getDB();
    
    // Get domain details
    $stmt = $pdo->prepare("
        SELECT ad.*, u.username as created_by_username
        FROM available_domains ad
        LEFT JOIN users u ON ad.created_by = u.id
        WHERE ad.id = ?
    ");
    $stmt->execute([$domainId]);
    $domain = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$domain) {
        echo json_encode(['success' => false, 'message' => 'Domain not found']);
        exit;
    }
    
    // Get subdomains for this domain
    $stmt = $pdo->prepare("
        SELECT s.*, u.username
        FROM subdomains s
        JOIN users u ON s.user_id = u.id
        WHERE s.domain_id = ?
        ORDER BY s.created_at DESC
    ");
    $stmt->execute([$domainId]);
    $subdomains = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'domain' => $domain,
        'subdomains' => $subdomains
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error loading domain details']);
}
?>
