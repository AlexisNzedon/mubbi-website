<?php
/**
 * Mubbi Seller (android-business-v2) AI assistant — Gemini, quota, conversation history.
 */
require_once __DIR__ . '/lib/AiAssistantLog.php';
AiAssistantLog::init();
AiAssistantLog::registerHandlers();

// Load AI keys/model before user-v2 config so ai-config.local.php wins over defaults in config.php.
try {
    require_once dirname(__DIR__) . '/asset/php/ai-config.php';
    require_once __DIR__ . '/api_bootstrap.php';
    require_once __DIR__ . '/lib/MerchantHelpers.php';
    require_once __DIR__ . '/lib/MerchantAiHelpers.php';
    require_once dirname(__DIR__) . '/asset/php/AIService.php';
    AiAssistantLog::write('INFO', 'Bootstrap OK');
} catch (Throwable $e) {
    AiAssistantLog::write('ERROR', 'Bootstrap failed: ' . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
    ]);
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'error' => true,
        'message' => 'AI assistant failed to load. Check logs/ai_assistant_' . date('Y-m-d') . '.log',
        'code' => 'BOOTSTRAP_ERROR',
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed', 'code' => 'METHOD_NOT_ALLOWED']);
    exit;
}

$userId = $auth->XSS($_POST['user_id'] ?? '');
if ($userId === '') {
    echo json_encode(['error' => true, 'message' => 'User ID required', 'code' => 'INVALID_REQUEST']);
    exit;
}

$user = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
if (!$user) {
    echo json_encode(['error' => true, 'message' => 'User not found', 'code' => 'UNAUTHORIZED']);
    exit;
}

if (!AIService::hasConfiguredProvider()) {
    echo json_encode([
        'error' => true,
        'message' => 'AI assistant is not configured. Set GEMINI_API_KEY in asset/php/ai-config.local.php.',
        'code' => 'AI_NOT_CONFIGURED',
    ]);
    exit;
}

$helpers = new MerchantHelpers($auth, $setting ?? null);
$aiHelpers = new MerchantAiHelpers($auth, $helpers, $setting ?? null);
$aiService = new AIService();

$action = strtolower(trim(str_replace('-', '_', $_POST['action'] ?? $_POST['type'] ?? 'chat')));
$businessId = $auth->XSS($_POST['business_id'] ?? $_POST['business'] ?? '');
$businessId = $aiHelpers->resolveBusinessId($userId, $businessId);

AiAssistantLog::write('INFO', 'Request', [
    'action' => $action,
    'user_id' => $userId,
    'business_id' => $businessId,
]);

function ai_json_response(array $payload, int $httpCode = 200): void
{
    if ($httpCode !== 200) {
        http_response_code($httpCode);
    }
    echo json_encode($payload);
    exit;
}

function ai_verify_conversation($auth, $userId, $conversationId)
{
    if ($conversationId === '') {
        return false;
    }
    return $auth->getData(false, 'tbl_ai_conversations', [
        'conversation_id' => $conversationId,
        'user_id' => $userId,
    ]);
}

function ai_save_conversation_v2($aiService, $aiHelpers, $conversationId, $userId, $title, $businessId, array $history): void
{
    $ctx = $aiHelpers->conversationContextPayload($businessId, $history);
    $aiService->saveConversation($conversationId, $userId, $title, $ctx);
}

function ai_append_messages_to_history($aiService, $conversationId, $businessId, $aiHelpers, $userId, $title): array
{
    $history = $aiService->getConversationHistory($conversationId, 20);
    ai_save_conversation_v2($aiService, $aiHelpers, $conversationId, $userId, $title, $businessId, $history);
    return $history;
}

// Aliases
if ($action === 'get_conversations') {
    $action = 'list_conversations';
}

switch ($action) {
    case 'ai_settings':
    case 'ai-settings':
        $_ai_rows = [];
        try {
            $_ai_db = $auth->connect();
            if ($_ai_db) {
                $_ai_res = $_ai_db->query("SELECT setting_key, setting_value FROM tbl_ai_settings");
                if ($_ai_res) {
                    while ($_ai_row = $_ai_res->fetch_assoc()) {
                        $_ai_rows[$_ai_row['setting_key']] = $_ai_row['setting_value'];
                    }
                }
            }
        } catch (\Throwable $e) {
            // Table may not exist yet — return defaults
        }
        ai_json_response([
            'error' => false,
            'provider' => $_ai_rows['provider'] ?? 'gemini',
            'model' => $_ai_rows['model'] ?? '',
            'show_floating_button' => ($_ai_rows['show_floating_button'] ?? '1') === '1',
            'daily_quota' => isset($_ai_rows['daily_quota']) ? (int) $_ai_rows['daily_quota'] : 5,
            'has_api_key' => !empty($_ai_rows['api_key']),
        ]);

    case 'quota':
        ai_json_response([
            'error' => false,
            'quota' => $aiHelpers->getQuota($userId),
        ]);

    case 'ai_status':
    case 'ai-status':
        $diag = $aiService->diagnoseGemini();
        AiAssistantLog::write($diag['ok'] ? 'INFO' : 'WARN', 'AI status check', $diag);
        ai_json_response([
            'error' => !$diag['ok'],
            'diagnostics' => $diag,
            'message' => $diag['message'] ?? '',
            'code' => $diag['code'] ?? ($diag['ok'] ? 'OK' : 'AI_SERVICE_ERROR'),
        ]);

    case 'list_conversations':
        $conversations = $aiService->getUserConversationsWithPreview($userId, 30);
        ai_json_response([
            'error' => false,
            'conversations' => $conversations,
        ]);

    case 'get_conversation':
        $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');
        if ($conversationId === '') {
            ai_json_response(['error' => true, 'message' => 'Conversation ID is required', 'code' => 'INVALID_REQUEST']);
        }
        $conversation = ai_verify_conversation($auth, $userId, $conversationId);
        if ($conversation === false) {
            ai_json_response(['error' => true, 'message' => 'Conversation not found', 'code' => 'NOT_FOUND']);
        }
        $messages = $aiService->getConversationHistory($conversationId, 100);
        ai_json_response([
            'error' => false,
            'conversation_id' => $conversationId,
            'title' => $conversation['title'] ?? '',
            'messages' => $messages,
            'quota' => $aiHelpers->getQuota($userId),
        ]);

    case 'delete_conversation':
        $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');
        if ($conversationId === '') {
            ai_json_response(['error' => true, 'message' => 'Conversation ID is required', 'code' => 'INVALID_REQUEST']);
        }
        if (ai_verify_conversation($auth, $userId, $conversationId) === false) {
            ai_json_response(['error' => true, 'message' => 'Conversation not found', 'code' => 'NOT_FOUND']);
        }
        $conn = $auth->connect();
        $cid = $conn->real_escape_string($conversationId);
        $uid = $conn->real_escape_string($userId);
        $conn->query("DELETE FROM tbl_ai_conversations WHERE conversation_id=\"$cid\" AND user_id=\"$uid\"");
        ai_json_response(['error' => false, 'message' => 'Conversation deleted']);

    case 'new_conversation':
        $conversationId = 'CONV-' . str_shuffle((string) rand(11111111111, 99999999999));
        ai_save_conversation_v2($aiService, $aiHelpers, $conversationId, $userId, 'New chat', $businessId, []);
        ai_json_response([
            'error' => false,
            'conversation_id' => $conversationId,
            'quota' => $aiHelpers->getQuota($userId),
        ]);

    case 'chat':
        $query = trim((string) ($_POST['query'] ?? ''));
        $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');
        if ($query === '') {
            ai_json_response(['error' => true, 'message' => 'Query is required', 'code' => 'INVALID_REQUEST']);
        }
        $quotaCheck = $aiHelpers->checkQuotaAvailable($userId);
        if (!$quotaCheck['ok']) {
            ai_json_response([
                'error' => true,
                'message' => $quotaCheck['message'],
                'code' => $quotaCheck['code'],
                'quota' => $quotaCheck['quota'],
            ], 429);
        }

        if ($conversationId === '') {
            $conversationId = 'CONV-' . str_shuffle((string) rand(11111111111, 99999999999));
        } elseif (ai_verify_conversation($auth, $userId, $conversationId) === false) {
            ai_json_response(['error' => true, 'message' => 'Conversation not found', 'code' => 'NOT_FOUND']);
        }

        $title = mb_substr($query, 0, 50);
        $history = $aiService->getConversationHistory($conversationId, 20);
        $accountContext = $aiHelpers->buildAccountContext($userId, $businessId);
        $context = ['history' => $history];
        try {
            $result = $aiService->processMerchantChatV2($query, $context, $userId, $accountContext);
        } catch (Throwable $e) {
            AiAssistantLog::write('ERROR', 'Chat failed: ' . $e->getMessage(), [
                'user_id' => $userId,
                'conversation_id' => $conversationId,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            ai_json_response([
                'error' => true,
                'message' => 'AI service error. Please try again shortly.',
                'code' => 'SERVER_ERROR',
                'quota' => $aiHelpers->getQuota($userId),
            ]);
        }

        if (!empty($result['error'])) {
            AiAssistantLog::write('WARN', 'Chat LLM error', [
                'user_id' => $userId,
                'code' => $result['code'] ?? '',
                'message' => $result['message'] ?? '',
                'http_code' => $result['http_code'] ?? null,
            ]);
            $payload = array_merge($result, ['quota' => $aiHelpers->getQuota($userId)]);
            ai_json_response($payload);
        }

        $responseMessage = trim((string) ($result['message'] ?? ''));
        if ($responseMessage === '' && isset($result['data']['response'])) {
            $responseMessage = trim((string) $result['data']['response']);
        }
        $actionType = (string) ($result['action'] ?? 'chat');
        $preview = isset($result['preview']) && is_array($result['preview']) ? $result['preview'] : null;

        if ($actionType === 'product-insights-marker' && $businessId !== '') {
            $insightsResult = $aiService->generateProductInsights($userId, $businessId, null, 'month');
            if (empty($insightsResult['error'])) {
                $responseMessage = $insightsResult['insights'] ?? $insightsResult['message'] ?? $responseMessage;
                $actionType = 'chat';
                $preview = null;
            }
        }
        if ($responseMessage === '' && $preview !== null) {
            $responseMessage = $aiService->formatActionPreviewMessage($actionType, $preview);
        }
        if ($responseMessage === '') {
            AiAssistantLog::write('WARN', 'Chat empty AI response', [
                'user_id' => $userId,
                'conversation_id' => $conversationId,
            ]);
            ai_json_response([
                'error' => true,
                'message' => 'I couldn\'t generate a response. Please try again or rephrase your message.',
                'code' => 'AI_EMPTY_RESPONSE',
                'quota' => $aiHelpers->getQuota($userId),
            ]);
        }

        $quotaConsumed = $aiHelpers->consumeQuota($userId);
        $quota = $quotaConsumed['quota'];

        $aiService->saveMessage($conversationId, 'user', $query);
        $assistantMeta = null;
        if ($actionType !== 'chat' && $preview !== null) {
            $assistantMeta = [
                'action' => $actionType,
                'preview' => $preview,
                'status' => 'pending',
            ];
        }
        $aiService->saveMessage($conversationId, 'assistant', $responseMessage, $assistantMeta);
        ai_save_conversation_v2($aiService, $aiHelpers, $conversationId, $userId, $title, $businessId, $history);

        $payload = [
            'error' => false,
            'conversation_id' => $conversationId,
            'action' => $actionType,
            'message' => $responseMessage,
            'quota' => $quota,
        ];
        if ($preview !== null) {
            $payload['preview'] = $preview;
            $payload['requires_confirmation'] = true;
        }
        ai_json_response($payload);

    case 'product_insights':
        if ($businessId === '') {
            ai_json_response(['error' => true, 'message' => 'Business ID is required', 'code' => 'INVALID_REQUEST']);
        }
        $productId = $auth->XSS($_POST['product_id'] ?? $_POST['product'] ?? '');
        $productId = $productId !== '' ? $productId : null;
        $timeframe = $auth->XSS($_POST['timeframe'] ?? 'month');
        $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');

        $quotaCheck = $aiHelpers->consumeQuota($userId);
        if (!$quotaCheck['ok']) {
            ai_json_response([
                'error' => true,
                'message' => $quotaCheck['message'],
                'code' => $quotaCheck['code'],
                'quota' => $quotaCheck['quota'],
            ], 429);
        }
        $quota = $quotaCheck['quota'];

        $result = $aiService->generateProductInsights($userId, $businessId, $productId, $timeframe);
        if (!empty($result['error'])) {
            ai_json_response(array_merge($result, ['quota' => $quota]));
        }
        $message = $result['insights'] ?? $result['message'] ?? '';
        if ($conversationId !== '' && ai_verify_conversation($auth, $userId, $conversationId) !== false) {
            $userLine = $productId ? 'Product insights request' : 'Product insights for my shop';
            $aiService->saveMessage($conversationId, 'user', $userLine);
            $aiService->saveMessage($conversationId, 'assistant', $message, ['type' => 'product_insights']);
            ai_append_messages_to_history($aiService, $conversationId, $businessId, $aiHelpers, $userId, $userLine);
        }
        ai_json_response([
            'error' => false,
            'action' => 'product-insights',
            'message' => $message,
            'insights' => $message,
            'quota' => $quota,
        ]);

    case 'business_insights':
        if ($businessId === '') {
            ai_json_response(['error' => true, 'message' => 'Business ID is required', 'code' => 'INVALID_REQUEST']);
        }
        $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');

        $quotaCheck = $aiHelpers->consumeQuota($userId);
        if (!$quotaCheck['ok']) {
            ai_json_response([
                'error' => true,
                'message' => $quotaCheck['message'],
                'code' => $quotaCheck['code'],
                'quota' => $quotaCheck['quota'],
            ], 429);
        }
        $quota = $quotaCheck['quota'];

        $accountContext = $aiHelpers->buildAccountContext($userId, $businessId);
        $result = $aiService->generateBusinessInsights($userId, $businessId, $accountContext);
        if (!empty($result['error'])) {
            ai_json_response(array_merge($result, ['quota' => $quota]));
        }
        $message = $result['insights'] ?? $result['message'] ?? '';
        if ($conversationId !== '' && ai_verify_conversation($auth, $userId, $conversationId) !== false) {
            $userLine = 'Business insights request';
            $aiService->saveMessage($conversationId, 'user', $userLine);
            $aiService->saveMessage($conversationId, 'assistant', $message, ['type' => 'business_insights']);
            ai_append_messages_to_history($aiService, $conversationId, $businessId, $aiHelpers, $userId, $userLine);
        }
        ai_json_response([
            'error' => false,
            'action' => 'business-insights',
            'message' => $message,
            'insights' => $message,
            'quota' => $quota,
        ]);

    case 'suggest_review_reply':
        $rowId = $auth->XSS($_POST['id'] ?? $_POST['review_row_id'] ?? $_POST['review_id'] ?? '');
        $conversationId = $auth->XSS($_POST['conversation_id'] ?? '');
        if ($rowId === '') {
            ai_json_response(['error' => true, 'message' => 'Review id required', 'code' => 'INVALID_REQUEST']);
        }

        $row = $auth->getData(false, 'tbl_reviews', ['id' => $rowId]);
        if ($row === false) {
            ai_json_response(['error' => true, 'message' => 'Review not found', 'code' => 'NOT_FOUND']);
        }

        $targetId = $row['review_id'] ?? '';
        $type = strtolower(trim((string) ($row['type'] ?? '')));
        $targetName = 'Your shop';
        if ($type === 'product') {
            $product = $auth->getData(false, 'tbl_product', ['product' => $targetId]);
            if ($product === false) {
                ai_json_response(['error' => true, 'message' => 'Product not found', 'code' => 'NOT_FOUND']);
            }
            $owned = $helpers->businessIdsForUser($userId);
            $ok = ($product['user'] ?? '') === $userId;
            if (!$ok && !empty($product['business']) && in_array($product['business'], $owned, true)) {
                $ok = true;
            }
            if (!$ok) {
                ai_json_response(['error' => true, 'message' => 'You cannot access this review', 'code' => 'FORBIDDEN']);
            }
            $targetName = $product['name'] ?? 'Product';
        } else {
            $biz = $auth->getData(false, 'tbl_business', ['business' => $targetId, 'user' => $userId]);
            if ($biz === false) {
                ai_json_response(['error' => true, 'message' => 'You cannot access this review', 'code' => 'FORBIDDEN']);
            }
            $targetName = $biz['name'] ?? 'Your shop';
        }

        $quotaCheck = $aiHelpers->consumeQuota($userId);
        if (!$quotaCheck['ok']) {
            ai_json_response([
                'error' => true,
                'message' => $quotaCheck['message'],
                'code' => $quotaCheck['code'],
                'quota' => $quotaCheck['quota'],
            ], 429);
        }
        $quota = $quotaCheck['quota'];

        $reviewText = (string) ($row['review'] ?? '');
        $rating = (int) ($row['rating'] ?? 5);
        $result = $aiService->suggestReviewReply($reviewText, $rating, $targetName, $type ?: 'business');
        if (!empty($result['error'])) {
            ai_json_response(array_merge($result, ['quota' => $quota]));
        }
        $suggested = $result['suggested_reply'] ?? $result['message'] ?? '';
        if ($conversationId !== '' && ai_verify_conversation($auth, $userId, $conversationId) !== false) {
            $userLine = 'Suggest reply for review';
            $aiService->saveMessage($conversationId, 'user', $userLine, ['type' => 'review_reply', 'review_id' => $rowId]);
            $aiService->saveMessage($conversationId, 'assistant', $suggested, ['type' => 'review_reply', 'review_id' => $rowId]);
            ai_append_messages_to_history($aiService, $conversationId, $businessId, $aiHelpers, $userId, $userLine);
        }
        ai_json_response([
            'error' => false,
            'suggested_reply' => $suggested,
            'message' => $suggested,
            'quota' => $quota,
        ]);

    default:
        ai_json_response(['error' => true, 'message' => 'Invalid action', 'code' => 'INVALID_REQUEST']);
}
