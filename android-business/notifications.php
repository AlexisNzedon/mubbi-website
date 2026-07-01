<?php
/**
 * Notifications API for Seller App
 * 
 * Handles notification and message board operations for sellers
 * - Get notifications
 * - Mark notification as read
 * - Get unread count
 * - Get active message board
 * - Dismiss message board
 */
require_once '../asset/php/Auth.php';
require_once '../asset/php/NotificationManager.php';
require_once '../asset/php/MessageBoardManager.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = isset($_POST['action']) ? trim($_POST['action']) : '';
    $user_id = isset($_POST['user_id']) ? trim($_POST['user_id']) : '';
    
    if (empty($action)) {
        echo json_encode(array(
            'error' => true,
            'message' => 'Action is required'
        ));
        exit;
    }
    
    if (empty($user_id) && $action !== 'get-message-board') {
        echo json_encode(array(
            'error' => true,
            'message' => 'User ID is required'
        ));
        exit;
    }
    
    $notificationManager = new NotificationManager();
    $messageBoardManager = new MessageBoardManager();
    
    try {
        switch ($action) {
            case 'get-notifications':
                // Get user's notifications with pagination
                $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
                $limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 20;
                $offset = ($page - 1) * $limit;
                
                $notifications = $notificationManager->getUserNotifications($user_id, $limit, $offset);
                
                // Format notifications for app
                $formatted_notifications = array();
                foreach ($notifications as $notif) {
                    $formatted_notifications[] = array(
                        'notification_id' => $notif['notification_id'],
                        'title' => $notif['title'],
                        'message' => $notif['message'],
                        'is_read' => (bool)$notif['is_read'],
                        'read_at' => $notif['read_at'],
                        'created_at' => $notif['created_at'],
                        'timestamp' => $notif['created_at']
                    );
                }
                
                echo json_encode(array(
                    'error' => false,
                    'notifications' => $formatted_notifications,
                    'page' => $page,
                    'limit' => $limit
                ));
                break;
                
            case 'mark-read':
                // Mark notification as read
                $notification_id = isset($_POST['notification_id']) ? trim($_POST['notification_id']) : '';
                
                if (empty($notification_id)) {
                    echo json_encode(array(
                        'error' => true,
                        'message' => 'Notification ID is required'
                    ));
                    exit;
                }
                
                $result = $notificationManager->markAsRead($notification_id, $user_id);
                
                echo json_encode(array(
                    'error' => !$result,
                    'message' => $result ? 'Notification marked as read' : 'Failed to mark notification as read'
                ));
                break;
                
            case 'get-unread-count':
                // Get count of unread notifications
                $count = $notificationManager->getUnreadCount($user_id);
                
                echo json_encode(array(
                    'error' => false,
                    'unread_count' => $count
                ));
                break;
                
            case 'get-message-board':
                // Get active message board for user
                if (empty($user_id)) {
                    $user_id = isset($_POST['user_id']) ? trim($_POST['user_id']) : '';
                }
                
                if (empty($user_id)) {
                    echo json_encode(array(
                        'error' => true,
                        'message' => 'User ID is required'
                    ));
                    exit;
                }
                
                $message_board = $messageBoardManager->getActiveMessageBoard($user_id);
                
                if ($message_board) {
                    echo json_encode(array(
                        'error' => false,
                        'has_message' => true,
                        'message_board' => array(
                            'message_id' => $message_board['message_id'],
                            'title' => $message_board['title'],
                            'content' => $message_board['content'],
                            'created_at' => $message_board['created_at']
                        )
                    ));
                } else {
                    echo json_encode(array(
                        'error' => false,
                        'has_message' => false,
                        'message_board' => null
                    ));
                }
                break;
                
            case 'dismiss-message-board':
                // Dismiss message board popup
                $message_id = isset($_POST['message_id']) ? trim($_POST['message_id']) : '';
                
                if (empty($message_id)) {
                    echo json_encode(array(
                        'error' => true,
                        'message' => 'Message ID is required'
                    ));
                    exit;
                }
                
                $result = $messageBoardManager->dismissMessageBoard($message_id, $user_id);
                
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(array(
                    'error' => true,
                    'message' => 'Invalid action'
                ));
                break;
        }
    } catch (Exception $e) {
        echo json_encode(array(
            'error' => true,
            'message' => 'Error: ' . $e->getMessage()
        ));
    }
} else {
    echo json_encode(array(
        'error' => true,
        'message' => 'Invalid request method'
    ));
}
?>

