<?php
/**
 * AJAX Endpoint - Export Audit Logs
 * Author: MiniMax Agent
 */

require_once '../includes/functions.php';

startSession();

if (!isLoggedIn() || !isAdmin()) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Unauthorized access';
    exit;
}

$pdo = getDB();

// Handle search and filtering (same as audit_logs.php)
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$action_filter = isset($_GET['action']) ? sanitizeInput($_GET['action']) : '';
$user_filter = isset($_GET['user']) ? sanitizeInput($_GET['user']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(action LIKE ? OR ip_address LIKE ? OR user_agent LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($action_filter)) {
    $where_conditions[] = "action = ?";
    $params[] = $action_filter;
}

if (!empty($user_filter)) {
    $where_conditions[] = "(u.username LIKE ? OR u.email LIKE ?)";
    $params[] = "%$user_filter%";
    $params[] = "%$user_filter%";
}

if (!empty($date_from)) {
    $where_conditions[] = "al.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
}

if (!empty($date_to)) {
    $where_conditions[] = "al.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get audit logs
$query = "
    SELECT 
        al.id,
        al.created_at,
        al.action,
        al.table_name,
        al.record_id,
        al.ip_address,
        al.user_agent,
        u.username as user_username,
        u.email as user_email,
        au.username as admin_username,
        al.old_values,
        al.new_values
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.id
    LEFT JOIN users au ON al.admin_user_id = au.id
    $where_clause
    ORDER BY al.created_at DESC
    LIMIT 10000
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$audit_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Determine export format
$format = isset($_GET['format']) ? $_GET['format'] : 'csv';

if ($format === 'json') {
    // Export as JSON
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="audit_logs_' . date('Y-m-d_H-i-s') . '.json"');
    
    $export_data = [
        'export_timestamp' => date('c'),
        'total_records' => count($audit_logs),
        'filters_applied' => [
            'search' => $search,
            'action_filter' => $action_filter,
            'user_filter' => $user_filter,
            'date_from' => $date_from,
            'date_to' => $date_to
        ],
        'logs' => $audit_logs
    ];
    
    echo json_encode($export_data, JSON_PRETTY_PRINT);
    
} else {
    // Export as CSV
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="audit_logs_' . date('Y-m-d_H-i-s') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV Header
    fputcsv($output, [
        'ID',
        'Timestamp',
        'User',
        'Admin User',
        'Action',
        'Table',
        'Record ID',
        'IP Address',
        'User Agent',
        'Old Values',
        'New Values'
    ]);
    
    // CSV Data
    foreach ($audit_logs as $log) {
        fputcsv($output, [
            $log['id'],
            $log['created_at'],
            $log['user_username'] ?: 'System',
            $log['admin_username'] ?: '',
            $log['action'],
            $log['table_name'] ?: '',
            $log['record_id'] ?: '',
            $log['ip_address'],
            $log['user_agent'],
            $log['old_values'],
            $log['new_values']
        ]);
    }
    
    fclose($output);
}

exit;
?>
