<?php
/**
 * Trigger a full system health check (admin only).
 */

require_once '../includes/functions.php';
require_once '../includes/enhanced_functions.php';

header('Content-Type: application/json');

startSession();

if (!isLoggedIn() || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $dnsMonitor = new DNSHealthMonitor();
    $dnsMonitor->checkAllSubdomains();

    $systemMonitor = new SystemHealthMonitor();

    $response = [
        'success' => true,
        'health' => $systemMonitor->getSystemHealth(),
        'performance' => $systemMonitor->getPerformanceMetrics(),
        'dns' => $systemMonitor->getDNSHealthSummary(),
        'recent_events' => $systemMonitor->getRecentHealthEvents(10),
        'checked_at' => date('c'),
    ];

    if (class_exists('AuditLogger')) {
        $logger = new AuditLogger();
        $logger->log(
            'system_health_triggered',
            'system_health',
            null,
            null,
            ['initiated_by' => $_SESSION['user_id'] ?? null],
            null,
            $_SESSION['user_id'] ?? null
        );
    }

    echo json_encode($response);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to trigger health checks',
        'error' => $e->getMessage(),
    ]);
}
