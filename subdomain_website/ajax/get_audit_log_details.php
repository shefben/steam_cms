<?php
/**
 * AJAX Endpoint - Get Audit Log Details
 * Author: MiniMax Agent
 */

require_once '../includes/functions.php';

startSession();

header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid log ID']);
    exit;
}

$log_id = (int)$_GET['id'];
$pdo = getDB();

try {
    $stmt = $pdo->prepare("
        SELECT al.*, 
               u.username as user_username, 
               u.email as user_email,
               au.username as admin_username
        FROM audit_logs al
        LEFT JOIN users u ON al.user_id = u.id
        LEFT JOIN users au ON al.admin_user_id = au.id
        WHERE al.id = ?
    ");
    $stmt->execute([$log_id]);
    $log = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$log) {
        echo json_encode(['success' => false, 'error' => 'Log entry not found']);
        exit;
    }
    
    $html = '<div class="row">';
    
    // Basic Information
    $html .= '<div class="col-md-6">';
    $html .= '<h6>Basic Information</h6>';
    $html .= '<table class="table table-sm">';
    $html .= '<tr><td><strong>Timestamp:</strong></td><td>' . date('Y-m-d H:i:s', strtotime($log['created_at'])) . '</td></tr>';
    $html .= '<tr><td><strong>Action:</strong></td><td>' . htmlspecialchars($log['action']) . '</td></tr>';
    $html .= '<tr><td><strong>Table:</strong></td><td>' . htmlspecialchars($log['table_name'] ?: 'N/A') . '</td></tr>';
    $html .= '<tr><td><strong>Record ID:</strong></td><td>' . htmlspecialchars($log['record_id'] ?: 'N/A') . '</td></tr>';
    $html .= '<tr><td><strong>IP Address:</strong></td><td><code>' . htmlspecialchars($log['ip_address']) . '</code></td></tr>';
    
    if ($log['user_username']) {
        $html .= '<tr><td><strong>User:</strong></td><td>' . htmlspecialchars($log['user_username']) . ' (' . htmlspecialchars($log['user_email']) . ')</td></tr>';
    }
    
    if ($log['admin_username']) {
        $html .= '<tr><td><strong>Admin User:</strong></td><td>' . htmlspecialchars($log['admin_username']) . '</td></tr>';
    }
    
    $html .= '</table>';
    $html .= '</div>';
    
    // User Agent
    $html .= '<div class="col-md-6">';
    $html .= '<h6>User Agent</h6>';
    $html .= '<p class="small text-muted font-monospace">' . htmlspecialchars($log['user_agent'] ?: 'N/A') . '</p>';
    $html .= '</div>';
    
    $html .= '</div>';
    
    // Changes Information
    if ($log['old_values'] || $log['new_values']) {
        $html .= '<hr>';
        $html .= '<div class="row">';
        
        if ($log['old_values']) {
            $html .= '<div class="col-md-6">';
            $html .= '<h6>Old Values</h6>';
            $old_values = json_decode($log['old_values'], true);
            if ($old_values) {
                $html .= '<pre class="bg-light p-2 rounded"><code>' . htmlspecialchars(json_encode($old_values, JSON_PRETTY_PRINT)) . '</code></pre>';
            } else {
                $html .= '<p class="text-muted">No old values</p>';
            }
            $html .= '</div>';
        }
        
        if ($log['new_values']) {
            $html .= '<div class="col-md-6">';
            $html .= '<h6>New Values</h6>';
            $new_values = json_decode($log['new_values'], true);
            if ($new_values) {
                $html .= '<pre class="bg-light p-2 rounded"><code>' . htmlspecialchars(json_encode($new_values, JSON_PRETTY_PRINT)) . '</code></pre>';
            } else {
                $html .= '<p class="text-muted">No new values</p>';
            }
            $html .= '</div>';
        }
        
        $html .= '</div>';
    }
    
    echo json_encode(['success' => true, 'html' => $html]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>
