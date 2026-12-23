<?php
/**
 * Notifications System - API Endpoint
 * Author: MiniMax Agent
 */

require_once '../includes/functions.php';
require_once '../includes/enhanced_functions.php';

startSession();

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_notifications':
        $notifications = new NotificationSystem();
        $user_notifications = $notifications->getUserNotifications($user_id, false, 20);
        echo json_encode(['notifications' => $user_notifications]);
        break;
        
    case 'mark_read':
        $notification_id = (int)$_POST['notification_id'];
        $notifications = new NotificationSystem();
        $result = $notifications->markAsRead($notification_id, $user_id);
        echo json_encode(['success' => $result]);
        break;
        
    case 'get_unread_count':
        $notifications = new NotificationSystem();
        $unread = $notifications->getUserNotifications($user_id, true, 100);
        echo json_encode(['count' => count($unread)]);
        break;
        
    case 'create_test_notification':
        if (isAdmin()) {
            $notifications = new NotificationSystem();
            $result = $notifications->createNotification(
                $user_id,
                'system',
                'Test Notification',
                'This is a test notification to verify the system is working.',
                'medium'
            );
            echo json_encode(['success' => $result]);
        } else {
            echo json_encode(['error' => 'Admin only']);
        }
        break;
        
    default:
        echo json_encode(['error' => 'Invalid action']);
}
?>
