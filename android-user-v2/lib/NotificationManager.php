<?php
/**
 * Notification Manager Class
 * 
 * Handles admin notification creation, sending, and recipient targeting
 * Integrates with FirebaseNotification for push notifications
 */
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/FirebaseNotification.php';

class NotificationManager {
    private $auth;
    private $fcm;
    
    public function __construct() {
        global $auth;
        $this->auth = $auth;
        $this->fcm = new FirebaseNotification();
    }
    
    /**
     * Generate unique notification ID
     */
    private function generateNotificationId() {
        return 'NOTIF-' . rand(11111111111, 99999999999);
    }
    
    /**
     * Get target user IDs based on target type
     */
    private function getTargetUserIds($target_type, $target_users = null) {
        $user_ids = array();
        
        switch ($target_type) {
            case 'all':
                // Get all users
                $users = $this->auth->getData('table', 'tbl_user WHERE account_status != 2');
                if ($users && is_array($users)) {
                    foreach ($users as $user) {
                        $user_ids[] = $user['unique_id'];
                    }
                }
                break;
                
            case 'buyers':
                // Get only buyers (user accounts)
                $users = $this->auth->getData('table', "tbl_user WHERE acc_type='user' AND account_status != 2");
                if ($users && is_array($users)) {
                    foreach ($users as $user) {
                        $user_ids[] = $user['unique_id'];
                    }
                }
                break;
                
            case 'sellers':
                // Get only sellers (business accounts)
                $users = $this->auth->getData('table', "tbl_user WHERE acc_type='business' AND account_status != 2");
                if ($users && is_array($users)) {
                    foreach ($users as $user) {
                        $user_ids[] = $user['unique_id'];
                    }
                }
                break;
                
            case 'specific':
                // Use provided user IDs
                if ($target_users) {
                    if (is_string($target_users)) {
                        $target_users = json_decode($target_users, true);
                    }
                    if (is_array($target_users)) {
                        $user_ids = $target_users;
                    }
                }
                break;
        }
        
        return array_unique($user_ids);
    }
    
    /**
     * Create and send notification
     */
    public function sendNotification($title, $message, $target_type, $target_users = null, $created_by = null) {
        try {
            // Generate notification ID
            $notification_id = $this->generateNotificationId();
            
            // Get target user IDs
            $user_ids = $this->getTargetUserIds($target_type, $target_users);
            
            if (empty($user_ids)) {
                return array(
                    'error' => true,
                    'message' => 'No users found for the selected target type'
                );
            }
            
            // Get admin user ID if not provided
            if (!$created_by) {
                global $authed;
                if (isset($authed) && method_exists($authed, 'userData')) {
                    $admin_data = $authed->userData();
                    $created_by = isset($admin_data['unique_id']) ? $admin_data['unique_id'] : 'ADMIN';
                } else {
                    $created_by = 'ADMIN';
                }
            }
            
            // Store target_users as JSON
            $target_users_json = null;
            if ($target_type === 'specific' && $target_users) {
                if (is_array($target_users)) {
                    $target_users_json = json_encode($target_users);
                } else {
                    $target_users_json = $target_users;
                }
            }
            
            // Create notification record
            $notification_result = $this->auth->sqlInsert(
                'INSERT INTO tbl_admin_notifications (notification_id, title, message, type, target_type, target_users, created_by, created_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'sssssssii',
                $notification_id,
                $title,
                $message,
                'notification',
                $target_type,
                $target_users_json,
                $created_by,
                time(),
                1
            );
            
            if ($notification_result === -1) {
                return array(
                    'error' => true,
                    'message' => 'Failed to create notification record'
                );
            }
            
            // Batch insert recipient records using a single connection
            $now = time();
            $conn = $this->auth->connect();
            if (!$conn) {
                return array(
                    'error' => true,
                    'message' => 'Database connection failed'
                );
            }
            
            // Insert recipients in chunks to avoid query size limits
            $chunk_size = 500;
            $user_chunks = array_chunk($user_ids, $chunk_size);
            $inserted_count = 0;
            
            foreach ($user_chunks as $chunk) {
                $values = array();
                foreach ($chunk as $user_id) {
                    $escaped_notif_id = $conn->real_escape_string($notification_id);
                    $escaped_user_id = $conn->real_escape_string($user_id);
                    $values[] = "('$escaped_notif_id', '$escaped_user_id', $now)";
                }
                
                $query = 'INSERT INTO tbl_notification_recipients (notification_id, user_id, created_at) VALUES ' . implode(', ', $values);
                
                if ($conn->query($query)) {
                    $inserted_count += count($chunk);
                }
            }
            $conn->close();
            
            // Send push notifications in batches
            $sent_count = 0;
            $failed_count = 0;
            $data = array(
                'type' => 'admin_notification',
                'notification_id' => $notification_id
            );
            
            // Send notifications in batches of 100 to avoid overwhelming FCM
            $fcm_batch_size = 100;
            $fcm_batches = array_chunk($user_ids, $fcm_batch_size);
            
            foreach ($fcm_batches as $batch) {
                $send_result = $this->fcm->sendToMultipleUsers($batch, $title, $message, $data);
                if ($send_result) {
                    $sent_count += count($batch);
                } else {
                    $failed_count += count($batch);
                }
            }
            
            return array(
                'error' => false,
                'message' => 'Notification sent successfully',
                'notification_id' => $notification_id,
                'total_recipients' => count($user_ids),
                'sent_count' => $sent_count,
                'failed_count' => $failed_count
            );
            
        } catch (Exception $e) {
            return array(
                'error' => true,
                'message' => 'Error sending notification: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Get notification by ID
     */
    public function getNotification($notification_id) {
        return $this->auth->getData(false, 'tbl_admin_notifications', array('notification_id' => $notification_id));
    }
    
    /**
     * Get all notifications with filters
     */
    public function getNotifications($filters = array()) {
        $where = array('1=1');
        $params = array();
        $types = '';
        
        if (isset($filters['type']) && $filters['type'] !== '') {
            $where[] = 'type = ?';
            $params[] = $filters['type'];
            $types .= 's';
        }
        
        if (isset($filters['status']) && $filters['status'] !== '') {
            $where[] = 'status = ?';
            $params[] = $filters['status'];
            $types .= 'i';
        }
        
        if (isset($filters['date_from']) && $filters['date_from'] !== '') {
            $where[] = 'created_at >= ?';
            $params[] = strtotime($filters['date_from']);
            $types .= 'i';
        }
        
        if (isset($filters['date_to']) && $filters['date_to'] !== '') {
            $where[] = 'created_at <= ?';
            $params[] = strtotime($filters['date_to']) + 86400; // Add 24 hours to include full day
            $types .= 'i';
        }
        
        $where_clause = implode(' AND ', $where);
        $order_by = isset($filters['order_by']) ? $filters['order_by'] : 'created_at DESC';
        $limit = isset($filters['limit']) ? (int)$filters['limit'] : 50;
        $offset = isset($filters['offset']) ? (int)$filters['offset'] : 0;
        
        $query = "SELECT * FROM tbl_admin_notifications WHERE $where_clause ORDER BY $order_by LIMIT $limit OFFSET $offset";
        
        if (!empty($params)) {
            $stmt = $this->auth->connect()->prepare($query);
            if ($stmt) {
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
                $notifications = array();
                while ($row = $result->fetch_assoc()) {
                    $notifications[] = $row;
                }
                $stmt->close();
                return $notifications;
            }
        }
        
        return $this->auth->getData('table', "tbl_admin_notifications WHERE $where_clause ORDER BY $order_by LIMIT $limit OFFSET $offset");
    }
    
    /**
     * Get notification statistics
     */
    public function getNotificationStats($notification_id) {
        $stats = array(
            'total_recipients' => 0,
            'read_count' => 0,
            'unread_count' => 0,
            'read_rate' => 0
        );
        
        // Get total recipients
        $total = $this->auth->countRows("SELECT * FROM tbl_notification_recipients WHERE notification_id='$notification_id'");
        $stats['total_recipients'] = $total;
        
        // Get read count
        $read = $this->auth->countRows("SELECT * FROM tbl_notification_recipients WHERE notification_id='$notification_id' AND is_read=1");
        $stats['read_count'] = $read;
        
        // Get unread count
        $unread = $this->auth->countRows("SELECT * FROM tbl_notification_recipients WHERE notification_id='$notification_id' AND is_read=0");
        $stats['unread_count'] = $unread;
        
        // Calculate read rate
        if ($total > 0) {
            $stats['read_rate'] = round(($read / $total) * 100, 2);
        }
        
        return $stats;
    }
    
    /**
     * Mark notification as read for a user
     */
    public function markAsRead($notification_id, $user_id) {
        $result = $this->auth->sqlUpdate(
            'UPDATE tbl_notification_recipients SET is_read=1, read_at=? WHERE notification_id=? AND user_id=? AND is_read=0',
            'iss',
            time(),
            $notification_id,
            $user_id
        );
        
        return $result !== false;
    }
    
    /**
     * In-app notification for a single user (e.g. followed shop new product).
     */
    public function createInAppNotificationForUser($user_id, $title, $message, $type = 'followed_product', $created_by = 'SYSTEM') {
        $user_id = trim((string) $user_id);
        if ($user_id === '') {
            return false;
        }
        $notification_id = $this->generateNotificationId();
        $now = time();
        $result = $this->auth->sqlInsert(
            'INSERT INTO tbl_admin_notifications (notification_id, title, message, type, target_type, target_users, created_by, created_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'sssssssii',
            $notification_id,
            $title,
            $message,
            $type,
            'specific',
            json_encode([$user_id]),
            $created_by,
            $now,
            1
        );
        if ($result === -1) {
            return false;
        }
        $recipient = $this->auth->sqlInsert(
            'INSERT INTO tbl_notification_recipients (notification_id, user_id, created_at) VALUES (?, ?, ?)',
            'ssi',
            $notification_id,
            $user_id,
            $now
        );
        return $recipient !== -1 ? $notification_id : false;
    }

    /**
     * Get user notifications
     */
    public function getUserNotifications($user_id, $limit = 20, $offset = 0) {
        $query = "SELECT n.*, r.is_read, r.read_at, r.dismissed, r.dismissed_at 
                  FROM tbl_admin_notifications n
                  INNER JOIN tbl_notification_recipients r ON n.notification_id = r.notification_id
                  WHERE r.user_id = ? AND n.status = 1 AND n.type IN ('notification', 'followed_product')
                  ORDER BY n.created_at DESC
                  LIMIT ? OFFSET ?";
        
        $stmt = $this->auth->connect()->prepare($query);
        if ($stmt) {
            $stmt->bind_param('sii', $user_id, $limit, $offset);
            $stmt->execute();
            $result = $stmt->get_result();
            $notifications = array();
            while ($row = $result->fetch_assoc()) {
                $notifications[] = $row;
            }
            $stmt->close();
            return $notifications;
        }
        
        return array();
    }
    
    /**
     * Get unread notification count for user
     */
    public function getUnreadCount($user_id) {
        $count = $this->auth->countRows(
            "SELECT * FROM tbl_notification_recipients r
             INNER JOIN tbl_admin_notifications n ON r.notification_id = n.notification_id
             WHERE r.user_id='$user_id' AND r.is_read=0 AND n.status=1 AND n.type IN ('notification', 'followed_product')"
        );
        return $count;
    }
    
    /**
     * Delete notification (soft delete)
     */
    public function deleteNotification($notification_id) {
        $result = $this->auth->sqlUpdate(
            'UPDATE tbl_admin_notifications SET status=0 WHERE notification_id=?',
            's',
            $notification_id
        );
        
        return $result !== false;
    }
}
