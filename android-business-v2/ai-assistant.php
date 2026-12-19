<?php
/**
 * Mubbi Seller (android-business-v2) AI assistant — Gemini, quota, conversation history.
 */
require_once __DIR__ . '/lib/AiAssistantLog.php';
AiAssistantLog::init();
AiAssistantLog::registerHandlers();

// Load database configuration first, then apply the provider selected in admin AI settings.
try {
    require_once __DIR__ . '/api_bootstrap.php';
    require_once dirname(__DIR__) . '/asset/php/ai-config.php';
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

$helpers = new MerchantHelpers($auth, $setting ?? null);
$aiHelpers = new MerchantAiHelpers($auth, $helpers, $setting ?? null);
$aiService = new AIService();

$action = strtolower(trim(str_replace('-', '_', $_POST['action'] ?? $_POST['type'] ?? 'chat')));
$businessId = $auth->XSS($_POST['business_id'] ?? $_POST['business'] ?? '');
$businessId = $aiHelpers->resolveBusinessId($userId, $businessId);

if (!in_array($action, ['ai_settings', 'ai-settings', 'quota', 'generate_product_listing'], true)
    && !$aiService->isConfigured()) {
    ai_json_response([
        'error' => true,
        'message' => 'AI assistant is not configured. Set an AI provider key in admin settings.',
        'code' => 'AI_NOT_CONFIGURED',
    ], 503);
}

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
            'listing_enabled' => ($_ai_rows['listing_enabled'] ?? '0') === '1',
            'listing_daily_quota' => isset($_ai_rows['listing_daily_quota']) ? (int) $_ai_rows['listing_daily_quota'] : 15,
            'listing_provider' => $_ai_rows['listing_provider'] ?? 'anthropic',
            'listing_model' => $_ai_rows['listing_model'] ?? 'claude-haiku-5-5',
            'listing_base_url' => $_ai_rows['listing_base_url'] ?? 'https://api.anthropic.com',
            'listing_high_accuracy_model' => $_ai_rows['listing_high_accuracy_model'] ?? 'claude-sonnet-5-5',
            'has_listing_api_key' => !empty($_ai_rows['listing_api_key']),
        ]);

    case 'quota':
        ai_json_response([
            'error' => false,
            'quota' => $aiHelpers->getQuota($userId),
            'listing_quota' => $aiHelpers->getListingQuota($userId),
        ]);

    case 'generate_product_listing':
        $settingsConn = $auth->connect();
        $listingSettings = [];
        if ($settingsConn) {
            $settingsRes = $settingsConn->query("SELECT setting_key, setting_value FROM tbl_ai_settings WHERE setting_key LIKE 'listing_%'");
            if ($settingsRes) while ($settingsRow = $settingsRes->fetch_assoc()) $listingSettings[$settingsRow['setting_key']] = $settingsRow['setting_value'];
        }
        if (($listingSettings['listing_enabled'] ?? '0') !== '1') {
            ai_json_response(['error' => true, 'message' => 'AI product generation is currently disabled.', 'code' => 'FEATURE_DISABLED'], 403);
        }
        $requestedBusinessId = trim((string) ($_POST['business_id'] ?? ''));
        $ownedBusinesses = $helpers->businessIdsForUser($userId);
        if ($requestedBusinessId !== '' && !in_array($requestedBusinessId, $ownedBusinesses, true)) {
            ai_json_response(['error' => true, 'message' => 'You cannot generate listings for this business.', 'code' => 'FORBIDDEN'], 403);
        }
        if ($businessId === '') {
            ai_json_response(['error' => true, 'message' => 'A business is required.', 'code' => 'INVALID_REQUEST'], 400);
        }
        $files = $_FILES['images'] ?? null;
        if (!$files || !isset($files['tmp_name']) || !is_array($files['tmp_name']) || count($files['tmp_name']) !== 3) {
            ai_json_response(['error' => true, 'message' => 'Select exactly 3 product photos.', 'code' => 'INVALID_PHOTO_COUNT'], 400);
        }
        $images = [];
        foreach ($files['tmp_name'] as $index => $tmpName) {
            if (($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($tmpName)) {
                ai_json_response(['error' => true, 'message' => 'One or more product photos could not be uploaded.', 'code' => 'INVALID_IMAGE'], 400);
            }
            $size = (int) ($files['size'][$index] ?? 0);
            if ($size <= 0 || $size > 8 * 1024 * 1024) ai_json_response(['error' => true, 'message' => 'Each photo must be smaller than 8 MB.', 'code' => 'INVALID_IMAGE'], 400);
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) ai_json_response(['error' => true, 'message' => 'Use JPEG, PNG, or WebP product photos.', 'code' => 'INVALID_IMAGE'], 400);
            $images[] = ['mime' => $mime, 'data' => base64_encode((string) file_get_contents($tmpName))];
        }
        $listingQuota = $aiHelpers->getListingQuota($userId);
        if ($listingQuota['remaining'] <= 0) {
            ai_json_response(['error' => true, 'message' => 'Daily AI product generation limit reached. Try again ' . $listingQuota['resets_at_label'] . '.', 'code' => 'DAILY_LIMIT_REACHED', 'listing_quota' => $listingQuota], 429);
        }
        $provider = strtolower(trim((string) ($listingSettings['listing_provider'] ?? 'anthropic')));
        $listingKey = (string) ($listingSettings['listing_api_key'] ?? '');
        $listingModel = trim((string) ($listingSettings['listing_model'] ?? ''));
        if (!in_array($provider, ['gemini', 'openai', 'anthropic'], true) || $listingKey === '' || $listingModel === '') {
            ai_json_response(['error' => true, 'message' => 'AI product generation is not configured. Ask an administrator to finish its settings.', 'code' => 'AI_NOT_CONFIGURED', 'listing_quota' => $listingQuota], 503);
        }
        $highAccuracy = $provider === 'anthropic' && ($_POST['quality'] ?? '') === 'high_accuracy';
        $selectedModel = $highAccuracy
            ? trim((string) ($listingSettings['listing_high_accuracy_model'] ?? ''))
            : $listingModel;
        if ($selectedModel === '') {
            ai_json_response(['error' => true, 'message' => 'The higher accuracy Claude model is not configured.', 'code' => 'AI_NOT_CONFIGURED', 'listing_quota' => $listingQuota], 503);
        }
        // Reserve quota before calling the provider so concurrent requests cannot overspend the daily cap.
        try {
            $consumed = $aiHelpers->consumeListingQuota($userId);
        } catch (Throwable $e) {
            AiAssistantLog::write('ERROR', 'Could not reserve product listing quota: ' . $e->getMessage(), ['user_id' => $userId]);
            ai_json_response(['error' => true, 'message' => 'Could not check the AI product generation limit. Please try again.', 'code' => 'QUOTA_CHECK_FAILED'], 500);
        }
        if (!$consumed['ok']) ai_json_response(['error' => true, 'message' => $consumed['message'], 'code' => $consumed['code'], 'listing_quota' => $consumed['quota']], 429);
        $listingAi = new AIService([
            'provider' => $provider,
            'apiKey' => $listingKey,
            'model' => $selectedModel,
            'baseUrl' => (string) ($listingSettings['listing_base_url'] ?? 'https://api.anthropic.com'),
        ]);
        $categories = json_decode((string) ($_POST['categories_json'] ?? '[]'), true);
        if (!is_array($categories)) $categories = [];
        $note = trim(substr((string) ($_POST['note'] ?? ''), 0, 1000));
        try {
            $pricingContext = trim(substr((string) ($_POST['pricing_context'] ?? ''), 0, 200));
            $generation = $listingAi->generateProductListingDraft($images, $note, $categories, $pricingContext);
        } catch (Throwable $e) {
            AiAssistantLog::write('ERROR', 'Product listing generation failed: ' . $e->getMessage(), ['user_id' => $userId]);
            ai_json_response(['error' => true, 'message' => 'Could not generate product details. Please try again.', 'code' => 'SERVER_ERROR', 'listing_quota' => $consumed['quota']], 500);
        }
        if (!empty($generation['error'])) {
            ai_json_response(['error' => true, 'message' => $generation['message'] ?? 'AI generation failed.', 'code' => $generation['code'] ?? 'AI_SERVICE_ERROR', 'listing_quota' => $consumed['quota']], 502);
        }
        ai_json_response(['error' => false, 'draft' => $generation['draft'], 'listing_quota' => $consumed['quota']]);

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
