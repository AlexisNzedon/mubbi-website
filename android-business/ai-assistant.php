<?php
// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set error log to logs folder with date-based filename
$logsDir = dirname(__DIR__) . '/logs';
if (!is_dir($logsDir)) {
    @mkdir($logsDir, 0755, true);
}
$errorLogFile = $logsDir . '/ai_assistant_' . date('Y-m-d') . '.log';
ini_set('error_log', $errorLogFile);

/**
 * Custom error logging function
 */
function logError($message, $context = []) {
    $logsDir = dirname(__DIR__) . '/logs';
    if (!is_dir($logsDir)) {
        @mkdir($logsDir, 0755, true);
    }
    
    $logFile = $logsDir . '/ai_assistant_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' | Context: ' . json_encode($context) : '';
    $logMessage = "[{$timestamp}] {$message}{$contextStr}" . PHP_EOL;
    
    @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

require_once '../asset/php/ai-config.php';
require_once '../asset/php/Auth.php';
require_once '../asset/php/AIService.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit();
}

try {
    $auth = new Auth();
    $aiService = new AIService();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Failed to initialize services: ' . $e->getMessage(),
        'code' => 'INIT_ERROR'
    ]);
    exit();
}

// Verify user authentication
if (!isset($_POST['user_id'])) {
    echo json_encode(['error' => true, 'message' => 'User ID required', 'code' => 'INVALID_REQUEST']);
    exit();
}

$userId = $auth->XSS($_POST['user_id']);

// Check if user has AI assistant access
$hasAccess = checkAIAccess($auth, $userId);
if (!$hasAccess) {
    echo json_encode([
        'error' => true, 
        'message' => 'AI Assistant is only available for Enterprise and Custom subscription plans. Please upgrade your subscription to access this feature.',
        'code' => 'SUBSCRIPTION_REQUIRED',
        'requires_upgrade' => true
    ]);
    exit();
}

// Verify user exists
$user = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
if (!$user) {
    echo json_encode(['error' => true, 'message' => 'User not found', 'code' => 'UNAUTHORIZED']);
    exit();
}

$action = isset($_POST['action']) ? $auth->XSS(strtolower(trim($_POST['action']))) : 'chat';

try {
    switch ($action) {
        case 'chat':
            $query = $auth->XSS($_POST['query'] ?? '');
            $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');
            
            if (empty($query)) {
                echo json_encode(['error' => true, 'message' => 'Query is required', 'code' => 'INVALID_REQUEST']);
                exit();
            }
            
            // Get or create conversation
            if (empty($conversationId)) {
                $conversationId = 'CONV-' . str_shuffle(rand(11111111111, 99999999999));
                // Try to save conversation, but don't fail if it doesn't work
                try {
                    $aiService->saveConversation($conversationId, $userId, null, []);
                } catch (Exception $e) {
                    logError('Warning: Could not save conversation', ['error' => $e->getMessage(), 'conversation_id' => $conversationId]);
                }
            }
            
            // Get conversation history (empty array if fails)
            $history = [];
            try {
                $history = $aiService->getConversationHistory($conversationId, 20);
            } catch (Exception $e) {
                logError('Warning: Could not get conversation history', ['error' => $e->getMessage(), 'conversation_id' => $conversationId]);
            }
            $context = ['history' => $history];
            
            // Save user message (don't fail if it doesn't work)
            try {
                $aiService->saveMessage($conversationId, 'user', $query);
            } catch (Exception $e) {
                logError('Warning: Could not save user message', ['error' => $e->getMessage(), 'conversation_id' => $conversationId]);
            }
            
            // Intent-aware merchant chat: returns action+preview for create intents or message for chat/insights
            $result = $aiService->processMerchantChat($query, $context, $userId);
            
            if ($result['error']) {
                echo json_encode($result);
                exit();
            }
            
            $responseMessage = isset($result['message']) ? trim((string) $result['message']) : '';
            if ($responseMessage === '' && isset($result['insights'])) {
                $responseMessage = $result['insights'];
            }
            if ($responseMessage === '') {
                $responseMessage = 'I couldn\'t generate a response. Please try again or rephrase your message.';
            }
            if ($responseMessage !== '') {
                try {
                    $aiService->saveMessage($conversationId, 'assistant', $responseMessage);
                } catch (Exception $e) {
                    logError('Warning: Could not save assistant message', ['error' => $e->getMessage(), 'conversation_id' => $conversationId]);
                }
            }
            try {
                $aiService->saveConversation($conversationId, $userId, substr($query, 0, 50), $context);
            } catch (Exception $e) {
                logError('Warning: Could not update conversation', ['error' => $e->getMessage(), 'conversation_id' => $conversationId]);
            }
            
            $payload = [
                'error' => false,
                'conversation_id' => $conversationId,
                'action' => isset($result['action']) ? $result['action'] : 'chat',
                'message' => $responseMessage
            ];
            if (isset($result['preview']) && in_array($payload['action'], ['create-business', 'create-shop', 'create-product', 'setup-payment'], true)) {
                $payload['preview'] = $result['preview'];
                if (isset($result['requires_confirmation'])) {
                    $payload['requires_confirmation'] = $result['requires_confirmation'];
                }
            }
            echo json_encode($payload);
            break;
            
        case 'setup-business':
            $query = $auth->XSS($_POST['query'] ?? '');
            $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');
            
            if (empty($query)) {
                echo json_encode(['error' => true, 'message' => 'Query is required', 'code' => 'INVALID_REQUEST']);
                exit();
            }
            
            // Get conversation history
            $history = [];
            if (!empty($conversationId)) {
                $history = $aiService->getConversationHistory($conversationId, 20);
            }
            $context = ['history' => $history];
            
            // Save user message
            if (!empty($conversationId)) {
                $aiService->saveMessage($conversationId, 'user', $query);
            }
            
            $result = $aiService->setupBusiness($query, $userId, $context);
            echo json_encode($result);
            break;
            
        case 'create-shop':
            $query = $auth->XSS($_POST['query'] ?? '');
            $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');
            
            if (empty($query)) {
                echo json_encode(['error' => true, 'message' => 'Query is required', 'code' => 'INVALID_REQUEST']);
                exit();
            }
            
            // Get conversation history
            $history = [];
            if (!empty($conversationId)) {
                $history = $aiService->getConversationHistory($conversationId, 20);
            }
            $context = ['history' => $history];
            
            // Save user message
            if (!empty($conversationId)) {
                $aiService->saveMessage($conversationId, 'user', $query);
            }
            
            $result = $aiService->createShop($query, $userId, $context);
            echo json_encode($result);
            break;
            
        case 'create-product':
            $query = $auth->XSS($_POST['query'] ?? '');
            $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');
            
            if (empty($query)) {
                echo json_encode(['error' => true, 'message' => 'Query is required', 'code' => 'INVALID_REQUEST']);
                exit();
            }
            
            // Get conversation history
            $history = [];
            if (!empty($conversationId)) {
                $history = $aiService->getConversationHistory($conversationId, 20);
            }
            $context = ['history' => $history];
            
            // Save user message
            if (!empty($conversationId)) {
                $aiService->saveMessage($conversationId, 'user', $query);
            }
            
            $result = $aiService->createProduct($query, $userId, $context);
            echo json_encode($result);
            break;
            
        case 'setup-payment':
            $query = $auth->XSS($_POST['query'] ?? '');
            $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');
            
            if (empty($query)) {
                echo json_encode(['error' => true, 'message' => 'Query is required', 'code' => 'INVALID_REQUEST']);
                exit();
            }
            
            // Get conversation history
            $history = [];
            if (!empty($conversationId)) {
                $history = $aiService->getConversationHistory($conversationId, 20);
            }
            $context = ['history' => $history];
            
            // Save user message
            if (!empty($conversationId)) {
                $aiService->saveMessage($conversationId, 'user', $query);
            }
            
            $result = $aiService->setupPayment($query, $userId, $context);
            echo json_encode($result);
            break;
            
        case 'product-insights':
            $businessId = $auth->XSS($_POST['business_id'] ?? '');
            $productId = isset($_POST['product_id']) ? $auth->XSS($_POST['product_id']) : null;
            $timeframe = $auth->XSS($_POST['timeframe'] ?? 'month');
            
            if (empty($businessId)) {
                echo json_encode(['error' => true, 'message' => 'Business ID is required', 'code' => 'INVALID_REQUEST']);
                exit();
            }
            
            $result = $aiService->generateProductInsights($userId, $businessId, $productId, $timeframe);
            echo json_encode($result);
            break;
            
        case 'get-conversations':
            $conversations = $aiService->getUserConversations($userId, 20);
            echo json_encode([
                'error' => false,
                'conversations' => $conversations
            ]);
            break;
            
        case 'get-conversation':
            $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');
            
            if (empty($conversationId)) {
                echo json_encode(['error' => true, 'message' => 'Conversation ID is required', 'code' => 'INVALID_REQUEST']);
                exit();
            }
            
            // Verify conversation belongs to user
            $conversation = $auth->getData(false, 'tbl_ai_conversations', ['conversation_id' => $conversationId, 'user_id' => $userId]);
            if (!$conversation) {
                echo json_encode(['error' => true, 'message' => 'Conversation not found', 'code' => 'NOT_FOUND']);
                exit();
            }
            
            $messages = $aiService->getConversationHistory($conversationId, 100);
            echo json_encode([
                'error' => false,
                'conversation_id' => $conversationId,
                'title' => $conversation['title'],
                'messages' => $messages
            ]);
            break;
            
        case 'delete-conversation':
            $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');
            
            if (empty($conversationId)) {
                echo json_encode(['error' => true, 'message' => 'Conversation ID is required', 'code' => 'INVALID_REQUEST']);
                exit();
            }
            
            // Verify conversation belongs to user
            $conversation = $auth->getData(false, 'tbl_ai_conversations', ['conversation_id' => $conversationId, 'user_id' => $userId]);
            if (!$conversation) {
                echo json_encode(['error' => true, 'message' => 'Conversation not found', 'code' => 'NOT_FOUND']);
                exit();
            }
            
            // Delete conversation (cascade will delete messages)
            $auth->connect()->query("DELETE FROM tbl_ai_conversations WHERE conversation_id = '$conversationId' AND user_id = '$userId'");
            
            echo json_encode([
                'error' => false,
                'message' => 'Conversation deleted successfully'
            ]);
            break;
            
        default:
            echo json_encode(['error' => true, 'message' => 'Invalid action', 'code' => 'INVALID_REQUEST']);
    }
} catch (Exception $e) {
    // Log the full error to logs folder
    $errorDetails = [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
        'request' => [
            'action' => $_POST['action'] ?? 'unknown',
            'user_id' => $_POST['user_id'] ?? 'unknown'
        ]
    ];
    
    logError('AI Assistant Fatal Error', $errorDetails);
    error_log('AI Assistant Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
    
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => 'Server error: ' . $e->getMessage(),
        'code' => 'SERVER_ERROR',
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}

/**
 * Check if user has AI assistant access based on their subscription
 */
function checkAIAccess($auth, $userId) {
    // Get user's active subscription
    $subscription_query = $auth->sqlSelect(
        "SELECT sp.ai_assistant_access 
         FROM tbl_user_subscriptions us 
         INNER JOIN tbl_subscription_plans sp ON us.plan_id = sp.plan_id 
         WHERE us.user_id = ? AND us.status = 1 
         AND (us.end_date IS NULL OR us.end_date > ?)
         ORDER BY us.created_at DESC 
         LIMIT 1",
        'si',
        $userId,
        time()
    );
    
    if ($subscription_query && $subscription_query->num_rows > 0) {
        $subscription = $subscription_query->fetch_assoc();
        return (bool)$subscription['ai_assistant_access'];
    }
    
    // No active subscription = no access
    return false;
}

