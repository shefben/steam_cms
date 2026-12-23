<?php
/**
 * AJAX Endpoint - Get Health Status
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

$user = getCurrentUser();
$scope = $_GET['scope'] ?? null;
$forceSubdomainScope = $scope === 'subdomains';

try {
    if (isAdmin() && !$forceSubdomainScope) {
        $monitor = new SystemHealthMonitor();
        $response = [
            'system' => $monitor->getSystemHealth(),
            'performance' => $monitor->getPerformanceMetrics(),
            'dns' => $monitor->getDNSHealthSummary(),
            'events' => $monitor->getRecentHealthEvents(10),
        ];
        echo json_encode($response);
        exit;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT id, subdomain, health_status, last_health_check
        FROM subdomains
        WHERE user_id = ? AND status = 'active'
        ORDER BY subdomain
    ");
    $stmt->execute([$user['id']]);
    $subdomains = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($subdomains);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load health status']);
}
?>
