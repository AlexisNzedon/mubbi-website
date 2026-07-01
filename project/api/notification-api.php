<?php
/**
 * Admin Notification API
 * 
 * Handles admin operations for notifications and message boards
 * - Send notifications
 * - Create message boards
 * - Get users list for recipient selection
 * - Get notification statistics
 */
// Start output buffering to prevent any unwanted output
ob_start();

require_once '../../asset/php/Auth.php';
require_once '../../asset/php/NotificationManager.php';
require_once '../../asset/php/MessageBoardManager.php';

// Set JSON header
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in as admin
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    ob_end_clean(); // Clear any output
    echo json_encode(array(
        'error' => true,
        'message' => 'Unauthorized access'
    ));
    exit;
}

// Get admin user ID from session
$admin_id = isset($_SESSION['admID']) ? $_SESSION['admID'] : 'ADMIN';

// Initialize Auth object
$auth = new Auth();

$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

if (empty($action)) {
    ob_end_clean();
    echo json_encode(array(
        'error' => true,
        'message' => 'No action specified'
    ));
    exit;
}

$notificationManager = new NotificationManager();
$messageBoardManager = new MessageBoardManager();

try {
    switch ($action) {
        case 'send-notification':
            // Send push notification
            $title = isset($_POST['title']) ? trim($_POST['title']) : '';
            $message = isset($_POST['message']) ? trim($_POST['message']) : '';
            $target_type = isset($_POST['target_type']) ? trim($_POST['target_type']) : 'all';
            $target_users = isset($_POST['target_users']) ? $_POST['target_users'] : null;
            
            if (empty($title) || empty($message)) {
                ob_end_clean();
                echo json_encode(array(
                    'error' => true,
                    'message' => 'Title and message are required'
                ));
                exit;
            }
            
            $result = $notificationManager->sendNotification($title, $message, $target_type, $target_users, $admin_id);
            ob_end_clean(); // Clear any output before JSON
            echo json_encode($result);
            exit;
            break;
            
        case 'create-message-board':
            // Create message board announcement
            $title = isset($_POST['title']) ? trim($_POST['title']) : '';
            $content = isset($_POST['content']) ? trim($_POST['content']) : '';
            $target_type = isset($_POST['target_type']) ? trim($_POST['target_type']) : 'all';
            $target_users = isset($_POST['target_users']) ? $_POST['target_users'] : null;
            $expires_at = isset($_POST['expires_at']) ? trim($_POST['expires_at']) : null;
            
            if (empty($title) || empty($content)) {
                ob_end_clean();
                echo json_encode(array(
                    'error' => true,
                    'message' => 'Title and content are required'
                ));
                exit;
            }
            
            $result = $messageBoardManager->createMessageBoard($title, $content, $target_type, $target_users, $expires_at, $admin_id);
            ob_end_clean(); // Clear any output before JSON
            echo json_encode($result);
            exit;
            break;
            
        case 'get-users':
            // Get users list for recipient selection (with search)
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            $account_type = isset($_GET['account_type']) ? trim($_GET['account_type']) : '';
            $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
            $offset = ($page - 1) * $limit;
            
            $where = array('account_status != 2');
            $params = array();
            $types = '';
            
            if (!empty($search)) {
                $where[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
                $search_param = '%' . $search . '%';
                $params[] = $search_param;
                $params[] = $search_param;
                $params[] = $search_param;
                $params[] = $search_param;
                $types .= 'ssss';
            }
            
            if (!empty($account_type)) {
                if ($account_type === 'buyers') {
                    $where[] = "acc_type = 'user'";
                } elseif ($account_type === 'sellers') {
                    $where[] = "acc_type = 'business'";
                } elseif ($account_type === 'marketers') {
                    $where[] = "acc_type = 'marketer'";
                }
            }
            
            $where_clause = implode(' AND ', $where);
            $query = "SELECT unique_id, first_name, last_name, email, phone, acc_type FROM tbl_user WHERE $where_clause ORDER BY first_name, last_name LIMIT $limit OFFSET $offset";
            
            $users = array();
            $conn = $auth->connect();
            if (!$conn) {
                ob_end_clean();
                echo json_encode(array(
                    'error' => true,
                    'message' => 'Database connection failed'
                ));
                exit;
            }
            
            if (!empty($params)) {
                $stmt = $conn->prepare($query);
                if ($stmt) {
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    while ($row = $result->fetch_assoc()) {
                        $acc_type_display = 'seller';
                        if ($row['acc_type'] === 'user') {
                            $acc_type_display = 'buyer';
                        } elseif ($row['acc_type'] === 'marketer') {
                            $acc_type_display = 'marketer';
                        }
                        
                        $users[] = array(
                            'user_id' => $row['unique_id'],
                            'name' => $row['first_name'] . ' ' . $row['last_name'],
                            'email' => $row['email'],
                            'phone' => $row['phone'],
                            'account_type' => $acc_type_display
                        );
                    }
                    $stmt->close();
                }
            } else {
                $result = $conn->query($query);
                if ($result) {
                    while ($row = $result->fetch_assoc()) {
                        $acc_type_display = 'seller';
                        if ($row['acc_type'] === 'user') {
                            $acc_type_display = 'buyer';
                        } elseif ($row['acc_type'] === 'marketer') {
                            $acc_type_display = 'marketer';
                        }
                        
                        $users[] = array(
                            'user_id' => $row['unique_id'],
                            'name' => $row['first_name'] . ' ' . $row['last_name'],
                            'email' => $row['email'],
                            'phone' => $row['phone'],
                            'account_type' => $acc_type_display
                        );
                    }
                }
            }
            $conn->close();
            
            // Get total count
            $count_query = "SELECT COUNT(*) as total FROM tbl_user WHERE $where_clause";
            $total = 0;
            $count_conn = $auth->connect();
            if ($count_conn) {
                if (!empty($params)) {
                    $count_stmt = $count_conn->prepare($count_query);
                    if ($count_stmt) {
                        $count_stmt->bind_param($types, ...$params);
                        $count_stmt->execute();
                        $count_result = $count_stmt->get_result();
                        $count_row = $count_result->fetch_assoc();
                        $total = $count_row['total'];
                        $count_stmt->close();
                    }
                } else {
                    $count_result = $count_conn->query($count_query);
                    if ($count_result) {
                        $count_row = $count_result->fetch_assoc();
                        $total = $count_row['total'];
                    }
                }
                $count_conn->close();
            }
            
            ob_end_clean();
            echo json_encode(array(
                'error' => false,
                'users' => $users,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ));
            exit;
            break;
            
        case 'get-notification-stats':
            // Get notification statistics
            $notification_id = isset($_GET['notification_id']) ? trim($_GET['notification_id']) : '';
            
            if (empty($notification_id)) {
                ob_end_clean();
                echo json_encode(array(
                    'error' => true,
                    'message' => 'Notification ID is required'
                ));
                exit;
            }
            
            $stats = $notificationManager->getNotificationStats($notification_id);
            $notification = $notificationManager->getNotification($notification_id);
            
            ob_end_clean();
            echo json_encode(array(
                'error' => false,
                'notification' => $notification,
                'stats' => $stats
            ));
            exit;
            break;
            
        case 'get-notifications':
            // Get all notifications with filters
            $filters = array();
            if (isset($_GET['type'])) {
                $filters['type'] = $_GET['type'];
            }
            if (isset($_GET['status'])) {
                $filters['status'] = $_GET['status'];
            }
            if (isset($_GET['date_from'])) {
                $filters['date_from'] = $_GET['date_from'];
            }
            if (isset($_GET['date_to'])) {
                $filters['date_to'] = $_GET['date_to'];
            }
            if (isset($_GET['limit'])) {
                $filters['limit'] = (int)$_GET['limit'];
            }
            if (isset($_GET['offset'])) {
                $filters['offset'] = (int)$_GET['offset'];
            }
            
            $notifications = $notificationManager->getNotifications($filters);
            
            ob_end_clean();
            echo json_encode(array(
                'error' => false,
                'notifications' => $notifications
            ));
            exit;
            break;
            
        case 'get-message-boards':
            // Get all message boards with filters
            $filters = array();
            if (isset($_GET['status'])) {
                $filters['status'] = $_GET['status'];
            }
            if (isset($_GET['date_from'])) {
                $filters['date_from'] = $_GET['date_from'];
            }
            if (isset($_GET['date_to'])) {
                $filters['date_to'] = $_GET['date_to'];
            }
            if (isset($_GET['limit'])) {
                $filters['limit'] = (int)$_GET['limit'];
            }
            if (isset($_GET['offset'])) {
                $filters['offset'] = (int)$_GET['offset'];
            }
            
            $message_boards = $messageBoardManager->getMessageBoards($filters);
            
            ob_end_clean();
            echo json_encode(array(
                'error' => false,
                'message_boards' => $message_boards
            ));
            exit;
            break;
            
        case 'delete-notification':
            // Delete notification (soft delete)
            $notification_id = isset($_POST['notification_id']) ? trim($_POST['notification_id']) : '';
            
            if (empty($notification_id)) {
                ob_end_clean();
                echo json_encode(array(
                    'error' => true,
                    'message' => 'Notification ID is required'
                ));
                exit;
            }
            
            $result = $notificationManager->deleteNotification($notification_id);
            
            ob_end_clean();
            echo json_encode(array(
                'error' => !$result,
                'message' => $result ? 'Notification deleted successfully' : 'Failed to delete notification'
            ));
            exit;
            break;
            
        case 'delete-message-board':
            // Delete message board (soft delete)
            $message_id = isset($_POST['message_id']) ? trim($_POST['message_id']) : '';
            
            if (empty($message_id)) {
                ob_end_clean();
                echo json_encode(array(
                    'error' => true,
                    'message' => 'Message ID is required'
                ));
                exit;
            }
            
            $result = $messageBoardManager->deleteMessageBoard($message_id);
            
            ob_end_clean();
            echo json_encode(array(
                'error' => !$result,
                'message' => $result ? 'Message board deleted successfully' : 'Failed to delete message board'
            ));
            exit;
            break;
            
        default:
            ob_end_clean();
            echo json_encode(array(
                'error' => true,
                'message' => 'Invalid action'
            ));
            exit;
            break;
    }
} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(array(
        'error' => true,
        'message' => 'Error: ' . $e->getMessage()
    ));
    exit;
}
?>

