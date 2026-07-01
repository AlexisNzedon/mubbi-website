<?php
/**
 * Chat API for Android Business App
 * Handles all chat and dispute related operations
 */
require_once '../asset/php/Auth.php';
require_once '../asset/php/Setting.php';
require_once '../asset/php/FirebaseNotification.php';

class BusinessChat {
    private $auth;
    private $setting;

    public function __construct() {
        $this->auth = new Auth();
        $this->setting = new Setting();
        $this->processRequest();
    }

    /**
     * Process incoming HTTP requests
     */
    private function processRequest() {
        header('Content-Type: application/json');
        
        try {
            // Check if action is provided
            if (!isset($_POST['action'])) {
                throw new Exception('No action specified');
            }
            
            $action = str_replace('-', '_', $_POST['action']);
            $methodName = 'handle' . str_replace('_', '', ucwords($action, '_'));
            
            // Check if the action method exists
            if (!method_exists($this, $methodName)) {
                throw new Exception('Invalid action: ' . $action);
            }
            
            // Call the appropriate handler
            $this->$methodName();
            
        } catch (Exception $e) {
            $this->sendResponse(500, [
                'error' => true,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    
    /**
     * Send JSON response
     */
    private function sendResponse($statusCode, $data) {
        http_response_code($statusCode);
        echo json_encode($data);
        exit;
    }
    
    /**
     * Check if required parameters are present
     */
    private function requireParams($params) {
        $missing = [];
        foreach ($params as $param) {
            if (!isset($_POST[$param]) || empty($_POST[$param])) {
                $missing[] = $param;
            }
        }
        
        if (!empty($missing)) {
            $this->sendResponse(400, [
                'error' => 'Missing required parameters',
                'missing' => $missing
            ]);
            return false;
        }
        return true;
    }
    
    /**
     * Handle chat list request
     */
    private function handleChatList() {
        $this->requireParams(['user_id']);
        $userId = $this->auth->XSS($_POST['user_id']);
        
        // Get all businesses owned by this user (include inactive so chats still show)
        $businesses = $this->auth->getData("table", "tbl_business WHERE user='$userId'");
        
        if ($businesses === false || empty($businesses)) {
            $this->sendResponse(200, ['chats' => []]);
            return;
        }
        
        $chats = [];
        foreach ($businesses as $business) {
            $businessId = $business['business'];
            $chatRecords = $this->auth->getData("table", "tbl_chat WHERE business='$businessId' AND status=1");
            
            if ($chatRecords !== false) {
                foreach ($chatRecords as $chat) {
                    $customer = $this->auth->getData(false, 'tbl_user', ['unique_id' => $chat['user']]);
                    if (!$customer) continue;
                    
                    $lastSeen = $this->auth->getData('last_seen', 'tbl_user', ['unique_id' => $chat['user']]);
                    $status = $this->getUserStatus($lastSeen);
                    
                    $chats[] = [
                        'chatId' => $chat['id'],
                        'businessId' => $businessId,
                        'businessName' => $business['name'],
                        'customerName' => trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')),
                        'customerPhone' => $customer['phone'] ?? '',
                        'customerEmail' => $customer['email'] ?? '',
                        'timeSent' => $this->auth->timeAgo($chat['updated']),
                        'unread' => (isset($chat['b_read']) && (int)$chat['b_read'] === 1 ? 0 : 1),
                        'customerOnline' => $status,
                        'businessLogo' => $this->getBusinessLogoUrl($businessId),
                        'lastMessage' => $this->getLastMessage($chat['message']),
                        'timestamp' => $chat['updated']
                    ];
                }
            }
        }
        
        // Sort by most recent
        usort($chats, function($a, $b) {
            return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
        });
        
        $this->sendResponse(200, ['chats' => $chats]);
    }
    
    /**
     * Handle dispute list request
     */
    private function handleDisputeList() {
        $this->requireParams(['user_id']);
        $userId = $this->auth->XSS($_POST['user_id']);
        
        // Get all businesses owned by this user
        $businesses = $this->auth->getData("table", "tbl_business WHERE user='$userId'");
        
        if ($businesses === false || empty($businesses)) {
            $this->sendResponse(200, ['chats' => []]);
            return;
        }
        
        $disputes = [];
        $businessIds = array_column($businesses, 'business');
        $placeholders = implode(',', array_fill(0, count($businessIds), '?'));
        $types = str_repeat('s', count($businessIds));
        
        $query = "SELECT d.*, b.name as business_name, u.first_name, u.last_name, u.phone, u.email 
                 FROM tbl_dispute d 
                 JOIN tbl_business b ON d.business = b.business 
                 JOIN tbl_user u ON d.user = u.unique_id 
                 WHERE d.business IN ($placeholders) AND d.status = 1";
        
        $params = [$types];
        foreach ($businessIds as $id) {
            $params[] = $id;
        }
        
        $disputeRecords = call_user_func_array([$this->auth, 'sqlSelect'], array_merge([$query], $params));
        
        if ($disputeRecords && $disputeRecords->num_rows > 0) {
            while ($dispute = $disputeRecords->fetch_assoc()) {
                $lastSeen = $this->auth->getData('last_seen', 'tbl_user', ['unique_id' => $dispute['user']]);
                $status = $this->getUserStatus($lastSeen);
                
                $disputes[] = [
                    'chatId' => $dispute['id'],
                    'orderId' => $dispute['order_id'],
                    'businessId' => $dispute['business'],
                    'businessName' => $dispute['business_name'],
                    'customerName' => trim(($dispute['first_name'] ?? '') . ' ' . ($dispute['last_name'] ?? '')),
                    'customerPhone' => $dispute['phone'] ?? '',
                    'customerEmail' => $dispute['email'] ?? '',
                    'timeSent' => $this->auth->timeAgo($dispute['updated']),
                    'unread' => (isset($dispute['b_read']) && (int)$dispute['b_read'] === 1 ? 0 : 1),
                    'customerOnline' => $status,
                    'lastMessage' => $this->getLastMessage($dispute['message']),
                    'timestamp' => $dispute['updated'],
                    'isDispute' => true
                ];
            }
            
            // Sort by most recent
            usort($disputes, function($a, $b) {
                return strtotime($b['timestamp']) <=> strtotime($a['timestamp']);
            });
        }
        
        $this->sendResponse(200, ['chats' => $disputes]);
    }
    
    /**
     * Handle chat message request with support for polling
     */
    private function handleChatMsg() {
        $this->requireParams(['chat_id', 'user_id', 'chat_type']);
        
        $chatId = $this->auth->XSS($_POST['chat_id']);
        $userId = $this->auth->XSS($_POST['user_id']);
        $chatType = $this->auth->XSS($_POST['chat_type']);
        $afterTime = isset($_POST['after_time']) ? (int)$_POST['after_time'] : 0;
        
        if (!in_array($chatType, ['chat', 'dispute'])) {
            $this->sendResponse(400, ['error' => 'Invalid chat type']);
            return;
        }
        
        $tableName = $chatType === 'chat' ? 'tbl_chat' : 'tbl_dispute';
        $chat = $this->auth->getData(false, $tableName, ['id' => $chatId]);
        
        if (!$chat) {
            $this->sendResponse(404, ['error' => ucfirst($chatType) . ' not found']);
            return;
        }
        
        // Verify access
        $business = $this->auth->getData(false, 'tbl_business', [
            'business' => $chat['business'],
            'user' => $userId
        ]);
        
        if (!$business) {
            $this->sendResponse(403, ['error' => 'Access denied']);
            return;
        }
        
        // Get other user's status
        $otherUserId = ($chat['user'] == $userId) ? $business['user'] : $chat['user'];
        $lastSeen = $this->auth->getData('last_seen', 'tbl_user', ['unique_id' => $otherUserId]);
        $status = $this->getUserStatus($lastSeen);
        
        // Process messages
        $messages = [];
        $messageData = json_decode($chat['message'] ?? '[]', true) ?: [];
        $hasNewMessages = false;
        $latestTimestamp = 0;
        
        foreach ($messageData as $timestamp => $msg) {
            if ($timestamp <= $afterTime) continue;
            
            $isUser = (isset($msg['from']) && $msg['from'] === 'user');
            $time = $this->auth->getDateTime($timestamp, 'unix');
            $content = $this->auth->XSS($msg['message'] ?? '');
            
            $messages[] = [
                'id' => $timestamp,
                'time' => $time,
                'timestamp' => (int)$timestamp,
                'msg' => $content,
                'type' => $isUser ? 'user' : 'business',
                'sender_id' => $isUser ? $chat['user'] : $business['user']
            ];
            
            $latestTimestamp = max($latestTimestamp, (int)$timestamp);
            $hasNewMessages = true;
        }
        
        // Mark as read when merchant opens the chat (initial load)
        if ($afterTime === 0) {
            $this->markMessagesAsRead($chatId, $chatType);
        }
        
        $this->sendResponse(200, [
            'success' => true,
            'messages' => $messages,
            'status' => $status,
            'has_more' => false,
            'latest_timestamp' => $latestTimestamp,
            'chat_id' => $chatId,
            'chat_type' => $chatType
        ]);
    }
    
    /**
     * Handle send message request
     */
    private function handleSendMsg() {
        $this->requireParams(['chat_id', 'msg', 'user_id', 'chat_type', 'msg_type']);
        
        $chatId = $this->auth->XSS($_POST['chat_id']);
        $message = $this->auth->XSS($_POST['msg']);
        $userId = $this->auth->XSS($_POST['user_id']);
        $chatType = $this->auth->XSS($_POST['chat_type']);
        $msgType = $this->auth->XSS($_POST['msg_type']);
        
        if (!in_array($chatType, ['chat', 'dispute']) || !in_array($msgType, ['business', 'user'])) {
            $this->sendResponse(400, ['error' => 'Invalid parameters']);
            return;
        }
        
        $tableName = $chatType === 'chat' ? 'tbl_chat' : 'tbl_dispute';
        
        // Get existing chat
        $chatRecord = $this->auth->sqlSelect(
            "SELECT id, message, business, `user` FROM $tableName WHERE id = ?",
            's',
            $chatId
        );
        
        if (!$chatRecord || $chatRecord->num_rows === 0) {
            $this->sendResponse(404, ['error' => ucfirst($chatType) . ' not found']);
            return;
        }
        
        $chatData = $chatRecord->fetch_assoc();
        $existingMessages = json_decode($chatData['message'] ?? '[]', true) ?: [];
        
        // Add new message
        $timestamp = time();
        $existingMessages[$timestamp] = [
            'from' => $msgType,
            'message' => $message
        ];
        
        $messageJson = json_encode($existingMessages);
        
        // Update chat
        $this->auth->sqlUpdate(
            "UPDATE $tableName SET message = ?, updated = ? WHERE id = ?",
            'sss',
            $messageJson,
            $timestamp,
            $chatId
        );
        
        // Notify the buyer (recipient)
        $recipientUserId = $chatData['user'];
        $business = $this->auth->getData(false, 'tbl_business', ['business' => $chatData['business']]);
        $senderName = $business ? ($business['name'] ?? 'Store') : 'Store';
        $GLOBALS['auth'] = $this->auth;
        try {
            $fcm = new FirebaseNotification();
            $fcm->notifyChatMessage($recipientUserId, $senderName, $message, [
                'chat_id' => $chatId,
                'chat_type' => $chatType,
                'biz_name' => $senderName,
                'biz_status' => 'offline'
            ], 'android_user');
        } catch (Exception $e) { /* ignore FCM errors */ }
        
        $this->sendResponse(200, [
            'error' => false,
            'message' => 'Message sent successfully',
            'timestamp' => $timestamp,
            'chat_id' => $chatId,
            'chat_type' => $chatType
        ]);
    }
    
    /**
     * Mark messages as read for a chat or dispute
     */
    private function markMessagesAsRead($chatId, $chatType) {
        $tableName = $chatType === 'chat' ? 'tbl_chat' : 'tbl_dispute';
        $this->auth->sqlUpdate(
            "UPDATE $tableName SET b_read = 1, updated = ? WHERE id = ?",
            'ss',
            time(),
            $chatId
        );
    }
    
    /**
     * Get the last message from message JSON
     */
    private function getLastMessage($message) {
        if (empty($message)) return 'No messages yet';
        
        $decoded = json_decode($message, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && !empty($decoded)) {
            $lastMsg = end($decoded);
            return is_array($lastMsg) ? ($lastMsg['message'] ?? '') : $lastMsg;
        }
        return $message;
    }
    
    /**
     * Get user online status based on last seen time
     */
    private function getUserStatus($lastSeen) {
        if (empty($lastSeen)) return 'offline';
        $lastSeenTime = strtotime($lastSeen);
        return (time() - $lastSeenTime < 300) ? 'online' : 'offline';
    }
    
    /**
     * Get business logo URL
     */
    private function getBusinessLogoUrl($businessId) {
        $business = $this->auth->getData(false, 'tbl_business', ['business' => $businessId]);
        if ($business && !empty($business['logo'])) {
            // Use the site URL from settings or fallback to a default
            $siteUrl = isset($this->setting->siteUrl) ? $this->setting->siteUrl : '';
            return rtrim($siteUrl, '/') . '/uploads/business/' . $business['logo'];
        }
        return '';
    }
}

// Initialize and run the application
try {
    new BusinessChat();
} catch (Exception $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Internal server error',
        'debug' => $e->getMessage()
    ]);
}

// Remove any closing PHP tag to prevent output issues
// and potential "headers already sent" errors
