<?php
/**
 * Message Board Manager Class
 * 
 * Handles message board announcement creation, targeting, and dismissal tracking
 */
require_once __DIR__ . '/Auth.php';

class MessageBoardManager {
    private $auth;
    
    public function __construct() {
        global $auth;
        $this->auth = $auth;
    }
    
    /**
     * Generate unique message ID
     */
    private function generateMessageId() {
        return 'MSG-' . rand(11111111111, 99999999999);
    }
    
    /**
     * Get target user IDs based on target type
     */
    private function getTargetUserIds($target_type, $target_users = null) {
        $user_ids = array();
        
        switch ($target_type) {
            case 'all':
                // Get all users
                $users = $this->auth->getData('table', 'tbl_user WHERE account_status != 2',false,false);
                if ($users && is_array($users)) {
                    foreach ($users as $user) {
                        $user_ids[] = $user['unique_id'];
                    }
                }
                break;
                
            case 'buyers':
                // Get only buyers (user accounts)
                $users = $this->auth->getData('table', "tbl_user WHERE acc_type='user' AND account_status != 2",false,false);
                if ($users && is_array($users)) {
                    foreach ($users as $user) {
                        $user_ids[] = $user['unique_id'];
                    }
                }
                break;
                
            case 'sellers':
                // Get only sellers (business accounts)
                $users = $this->auth->getData('table', "tbl_user WHERE acc_type='business' AND account_status != 2",false,false);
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
     * Create message board announcement
     */
    public function createMessageBoard($title, $content, $target_type, $target_users = null, $expires_at = null, $created_by = null) {
        try {
            // Generate message ID
            $message_id = $this->generateMessageId();
            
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
            
            // Convert expires_at to timestamp if provided as date string
            $expires_timestamp = null;
            if ($expires_at) {
                if (is_numeric($expires_at)) {
                    $expires_timestamp = (int)$expires_at;
                } else {
                    $expires_timestamp = strtotime($expires_at);
                }
            }
            
            $now = time();
            
            // Create message board record
            $message_result = $this->auth->sqlInsert(
                'INSERT INTO tbl_message_board (message_id, title, content, target_type, target_users, created_by, created_at, updated_at, expires_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'ssssssiiii',
                $message_id,
                $title,
                $content,
                $target_type,
                $target_users_json,
                $created_by,
                $now,
                $now,
                $expires_timestamp,
                1
            );
            
            if ($message_result === -1) {
                return array(
                    'error' => true,
                    'message' => 'Failed to create message board record'
                );
            }
            
            // Create a single notification record for tracking
            $notification_id = 'NOTIF-' . rand(11111111111, 99999999999);
            
            // Create notification record
            $notif_result = $this->auth->sqlInsert(
                'INSERT INTO tbl_admin_notifications (notification_id, title, message, type, target_type, target_users, created_by, created_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'sssssssii',
                $notification_id,
                $title,
                $content,
                'message_board',
                $target_type,
                $target_users_json,
                $created_by,
                $now,
                1
            );
            
            // Create recipient records for tracking dismissals
            $recipient_count = 0;
            if ($notif_result !== -1) {
                foreach ($user_ids as $user_id) {
                    // Create recipient record
                    $recipient_result = $this->auth->sqlInsert(
                        'INSERT INTO tbl_notification_recipients (notification_id, user_id, created_at) VALUES (?, ?, ?)',
                        'ssi',
                        $notification_id,
                        $user_id,
                        $now
                    );
                    
                    if ($recipient_result !== -1) {
                        $recipient_count++;
                    }
                }
            }
            
            return array(
                'error' => false,
                'message' => 'Message board created successfully',
                'message_id' => $message_id,
                'total_recipients' => count($user_ids),
                'recipient_records_created' => $recipient_count
            );
            
        } catch (Exception $e) {
            return array(
                'error' => true,
                'message' => 'Error creating message board: ' . $e->getMessage()
            );
        }
    }
    
    /**
     * Get active message board for a user
     */
    public function getActiveMessageBoard($user_id) {
        try {
            $now = time();
            $conn = $this->auth->connect();
            
            // First, get all active message boards that haven't expired
            $query = "SELECT * FROM tbl_message_board 
                      WHERE status = 1 
                      AND (expires_at IS NULL OR expires_at > ?)
                      ORDER BY created_at DESC
                      LIMIT 1";
            
            $stmt = $conn->prepare($query);
            if (!$stmt) {
                return null;
            }
            
            $stmt->bind_param('i', $now);
            $stmt->execute();
            $result = $stmt->get_result();
            $message_board = $result->fetch_assoc();
            $stmt->close();
            
            if (!$message_board) {
                return null;
            }
            
            // Check if user is in target audience
            $target_type = $message_board['target_type'];
            $target_users = $message_board['target_users'];
            
            $is_target = false;
            
            if ($target_type === 'all') {
                $is_target = true;
            } elseif ($target_type === 'buyers') {
                // Get user's account type using prepared statement
                $user_query = "SELECT acc_type FROM tbl_user WHERE unique_id = ? LIMIT 1";
                $user_stmt = $conn->prepare($user_query);
                if ($user_stmt) {
                    $user_stmt->bind_param('s', $user_id);
                    $user_stmt->execute();
                    $user_result = $user_stmt->get_result();
                    $user_row = $user_result->fetch_assoc();
                    $user_stmt->close();
                    
                    if ($user_row && $user_row['acc_type'] === 'user') {
                        $is_target = true;
                    }
                }
            } elseif ($target_type === 'sellers') {
                // Get user's account type using prepared statement
                $user_query = "SELECT acc_type FROM tbl_user WHERE unique_id = ? LIMIT 1";
                $user_stmt = $conn->prepare($user_query);
                if ($user_stmt) {
                    $user_stmt->bind_param('s', $user_id);
                    $user_stmt->execute();
                    $user_result = $user_stmt->get_result();
                    $user_row = $user_result->fetch_assoc();
                    $user_stmt->close();
                    
                    if ($user_row && $user_row['acc_type'] === 'business') {
                        $is_target = true;
                    }
                }
            } elseif ($target_type === 'specific') {
                if ($target_users) {
                    $target_user_ids = json_decode($target_users, true);
                    if (is_array($target_user_ids) && in_array($user_id, $target_user_ids)) {
                        $is_target = true;
                    }
                }
            }
            
            if (!$is_target) {
                return null;
            }
            
            // Check if user has already dismissed this message
            // Find the notification_id associated with this message board
            $notif_query = "SELECT notification_id FROM tbl_admin_notifications 
                           WHERE type = 'message_board' 
                           AND title = ? 
                           AND created_at = ?
                           LIMIT 1";
            
            $notif_stmt = $conn->prepare($notif_query);
            if ($notif_stmt) {
                $notif_stmt->bind_param('si', $message_board['title'], $message_board['created_at']);
                $notif_stmt->execute();
                $notif_result = $notif_stmt->get_result();
                $notif_row = $notif_result->fetch_assoc();
                $notif_stmt->close();
                
                if ($notif_row) {
                    $notification_id = $notif_row['notification_id'];
                    
                    // Check if dismissed using prepared statement
                    $dismissed_query = "SELECT dismissed FROM tbl_notification_recipients 
                                        WHERE notification_id = ? AND user_id = ? LIMIT 1";
                    $dismissed_stmt = $conn->prepare($dismissed_query);
                    if ($dismissed_stmt) {
                        $dismissed_stmt->bind_param('ss', $notification_id, $user_id);
                        $dismissed_stmt->execute();
                        $dismissed_result = $dismissed_stmt->get_result();
                        $dismissed_row = $dismissed_result->fetch_assoc();
                        $dismissed_stmt->close();
                        
                        if ($dismissed_row && $dismissed_row['dismissed'] == 1) {
                            return null; // User has already dismissed this message
                        }
                    }
                }
            }
            
            return $message_board;
        } catch (Exception $e) {
            error_log("Error in getActiveMessageBoard: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Dismiss message board for a user
     */
    public function dismissMessageBoard($message_id, $user_id) {
        try {
            $conn = $this->auth->connect();
            
            // Find the notification_id associated with this message board
            $msg_query = "SELECT title, created_at FROM tbl_message_board WHERE message_id = ? LIMIT 1";
            $msg_stmt = $conn->prepare($msg_query);
            if (!$msg_stmt) {
                return array(
                    'error' => true,
                    'message' => 'Database error'
                );
            }
            
            $msg_stmt->bind_param('s', $message_id);
            $msg_stmt->execute();
            $msg_result = $msg_stmt->get_result();
            $message_board = $msg_result->fetch_assoc();
            $msg_stmt->close();
            
            if (!$message_board) {
                return array(
                    'error' => true,
                    'message' => 'Message board not found'
                );
            }
            
            // Find notification record
            $notif_query = "SELECT notification_id FROM tbl_admin_notifications 
                           WHERE type = 'message_board' 
                           AND title = ? 
                           AND created_at = ?
                           LIMIT 1";
            
            $notif_stmt = $conn->prepare($notif_query);
            if (!$notif_stmt) {
                return array(
                    'error' => true,
                    'message' => 'Database error'
                );
            }
            
            $notif_stmt->bind_param('si', $message_board['title'], $message_board['created_at']);
            $notif_stmt->execute();
            $notif_result = $notif_stmt->get_result();
            $notif_row = $notif_result->fetch_assoc();
            $notif_stmt->close();
            
            if ($notif_row) {
                $notification_id = $notif_row['notification_id'];
                $dismissed_at = time();
                
                // Update dismissal status using prepared statement
                $update_query = "UPDATE tbl_notification_recipients SET dismissed=1, dismissed_at=? WHERE notification_id=? AND user_id=?";
                $update_stmt = $conn->prepare($update_query);
                if ($update_stmt) {
                    $update_stmt->bind_param('iss', $dismissed_at, $notification_id, $user_id);
                    $update_result = $update_stmt->execute();
                    $update_stmt->close();
                    
                    if ($update_result) {
                        return array(
                            'error' => false,
                            'message' => 'Message board dismissed successfully'
                        );
                    }
                }
            }
            
            return array(
                'error' => true,
                'message' => 'Failed to dismiss message board'
            );
        } catch (Exception $e) {
            error_log("Error in dismissMessageBoard: " . $e->getMessage());
            return array(
                'error' => true,
                'message' => 'Error dismissing message board'
            );
        }
    }
    
    /**
     * Get message board by ID
     */
    public function getMessageBoard($message_id) {
        return $this->auth->getData(false, 'tbl_message_board', 'message_id', $message_id);
    }
    
    /**
     * Get all message boards with filters
     */
    public function getMessageBoards($filters = array()) {
        $where = array('1=1');
        $params = array();
        $types = '';
        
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
            $params[] = strtotime($filters['date_to']) + 86400;
            $types .= 'i';
        }
        
        $where_clause = implode(' AND ', $where);
        $order_by = isset($filters['order_by']) ? $filters['order_by'] : 'created_at DESC';
        $limit = isset($filters['limit']) ? (int)$filters['limit'] : 50;
        $offset = isset($filters['offset']) ? (int)$filters['offset'] : 0;
        
        $query = "SELECT * FROM tbl_message_board WHERE $where_clause ORDER BY $order_by LIMIT $limit OFFSET $offset";
        
        if (!empty($params)) {
            $stmt = $this->auth->connect()->prepare($query);
            if ($stmt) {
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
                $message_boards = array();
                while ($row = $result->fetch_assoc()) {
                    $message_boards[] = $row;
                }
                $stmt->close();
                return $message_boards;
            }
        }
        
        return $this->auth->getData('table', "tbl_message_board WHERE $where_clause ORDER BY $order_by LIMIT $limit OFFSET $offset",false,false);
    }
    
    /**
     * Update message board
     */
    public function updateMessageBoard($message_id, $title, $content, $expires_at = null, $status = null) {
        $updates = array();
        $params = array();
        $types = '';
        
        if ($title !== null) {
            $updates[] = 'title = ?';
            $params[] = $title;
            $types .= 's';
        }
        
        if ($content !== null) {
            $updates[] = 'content = ?';
            $params[] = $content;
            $types .= 's';
        }
        
        if ($expires_at !== null) {
            $expires_timestamp = is_numeric($expires_at) ? (int)$expires_at : strtotime($expires_at);
            $updates[] = 'expires_at = ?';
            $params[] = $expires_timestamp;
            $types .= 'i';
        }
        
        if ($status !== null) {
            $updates[] = 'status = ?';
            $params[] = $status;
            $types .= 'i';
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $updates[] = 'updated_at = ?';
        $params[] = time();
        $types .= 'i';
        
        $params[] = $message_id;
        $types .= 's';
        
        $update_clause = implode(', ', $updates);
        $query = "UPDATE tbl_message_board SET $update_clause WHERE message_id = ?";
        
        $stmt = $this->auth->connect()->prepare($query);
        if ($stmt) {
            $stmt->bind_param($types, ...$params);
            $result = $stmt->execute();
            $stmt->close();
            return $result;
        }
        
        return false;
    }
    
    /**
     * Delete message board (soft delete)
     */
    public function deleteMessageBoard($message_id) {
        $result = $this->auth->sqlUpdate(
            'UPDATE tbl_message_board SET status=0, updated_at=? WHERE message_id=?',
            'is',
            time(),
            $message_id
        );
        
        return $result !== false;
    }
}
