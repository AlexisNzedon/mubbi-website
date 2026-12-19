<?php
/**
 * AI configuration — loads from tbl_ai_settings first, then falls back to env vars / local file.
 */

// 1. Try loading from database
$_ai_db_loaded = false;
if (defined('DB_HOST') && defined('DB_DATABASE') && defined('DB_USERNAME') && defined('DB_PASSWORD')) {
    $_ai_db = @new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE);
    if (!$_ai_db->connect_error) {
        $_ai_db->set_charset('utf8mb4');
        $_ai_res = $_ai_db->query("SELECT setting_key, setting_value FROM tbl_ai_settings");
        if ($_ai_res) {
            $_ai_rows = [];
            while ($_ai_row = $_ai_res->fetch_assoc()) {
                $_ai_rows[$_ai_row['setting_key']] = $_ai_row['setting_value'];
            }
            $_provider = strtolower((string) ($_ai_rows['provider'] ?? 'gemini'));
            if (!empty($_ai_rows['api_key']) && in_array($_provider, ['gemini', 'openai', 'anthropic'], true)) {
                if (!defined('AI_PROVIDER')) define('AI_PROVIDER', $_provider);
                if (!defined('AI_DATABASE_PROVIDER_CONFIG')) {
                    define('AI_DATABASE_PROVIDER_CONFIG', [
                        'provider' => $_provider,
                        'apiKey' => (string) $_ai_rows['api_key'],
                        'model' => trim((string) ($_ai_rows['model'] ?? '')),
                        'baseUrl' => trim((string) ($_ai_rows['base_url'] ?? '')),
                    ]);
                }
                if ($_provider === 'openai' && !defined('AI_ENABLE_OPENAI_FALLBACK')) {
                    define('AI_ENABLE_OPENAI_FALLBACK', true);
                }
                $_ai_db_loaded = true;
            }
        }
        $_ai_db->close();
    }
}

// 2. Fallback: local file (ai-config.local.php)
if (!$_ai_db_loaded) {
    $aiConfigLocal = dirname(__FILE__) . '/ai-config.local.php';
    if (file_exists($aiConfigLocal)) {
        require_once $aiConfigLocal;
    }
}

// 3. Fallback: environment variables
if (!defined('GEMINI_API_KEY') && getenv('GEMINI_API_KEY') !== false) {
    define('GEMINI_API_KEY', getenv('GEMINI_API_KEY'));
}
if (!defined('GEMINI_MODEL') && getenv('GEMINI_MODEL') !== false) {
    define('GEMINI_MODEL', getenv('GEMINI_MODEL'));
}
if (!defined('GEMINI_BASE_URL') && getenv('GEMINI_BASE_URL') !== false) {
    define('GEMINI_BASE_URL', getenv('GEMINI_BASE_URL'));
}
if (!defined('ANTHROPIC_API_KEY') && getenv('ANTHROPIC_API_KEY') !== false) {
    define('ANTHROPIC_API_KEY', getenv('ANTHROPIC_API_KEY'));
}
if (!defined('ANTHROPIC_MODEL') && getenv('ANTHROPIC_MODEL') !== false) {
    define('ANTHROPIC_MODEL', getenv('ANTHROPIC_MODEL'));
}
if (!defined('ANTHROPIC_BASE_URL') && getenv('ANTHROPIC_BASE_URL') !== false) {
    define('ANTHROPIC_BASE_URL', getenv('ANTHROPIC_BASE_URL'));
}
if (!defined('AI_PROVIDER') && getenv('AI_PROVIDER') !== false) {
    define('AI_PROVIDER', strtolower((string) getenv('AI_PROVIDER')));
}

if (!defined('AI_ENABLE_OPENAI_FALLBACK')) {
    define('AI_ENABLE_OPENAI_FALLBACK', false);
}
if (AI_ENABLE_OPENAI_FALLBACK) {
    if (!defined('OPENAI_API_KEY') && getenv('OPENAI_API_KEY') !== false) {
        define('OPENAI_API_KEY', getenv('OPENAI_API_KEY'));
    }
    if (!defined('OPENAI_MODEL') && getenv('OPENAI_MODEL') !== false) {
        define('OPENAI_MODEL', getenv('OPENAI_MODEL'));
    }
    if (!defined('OPENAI_BASE_URL') && getenv('OPENAI_BASE_URL') !== false) {
        define('OPENAI_BASE_URL', getenv('OPENAI_BASE_URL'));
    }
}

/**
 * Merchant chat system prompt rules (used by AIService::getMerchantChatSystemPrompt).
 */
if (!defined('AI_MERCHANT_CHAT_RULES')) {
    define('AI_MERCHANT_CHAT_RULES',
        "You can PERFORM tasks for the seller when they ask (add/update/delete data). "
        . "For business and product create/update, the app will show photo pickers on the confirmation card — remind the seller to add photos there (product cover photo is required for new products).\n\n"
        . "TASK ACTIONS — respond with ONLY a single JSON object (no other text) when the user wants you to DO something:\n"
        . "- add-location: {\"action\":\"add-location\",\"preview\":{\"business_id\":\"\",\"state\":\"\",\"lga\":\"\",\"town\":\"\",\"address\":\"\",\"is_primary\":false}} — required: state, lga. Use business_id from account context.\n"
        . "- update-location: {\"action\":\"update-location\",\"preview\":{\"location_id\":\"\",\"state\":\"\",\"lga\":\"\",\"town\":\"\",\"address\":\"\"}} — location_id required (from locations list in context).\n"
        . "- delete-location: {\"action\":\"delete-location\",\"preview\":{\"location_id\":\"\"}}\n"
        . "- set-primary-location: {\"action\":\"set-primary-location\",\"preview\":{\"business_id\":\"\",\"location_id\":\"\"}}\n"
        . "- update-business: {\"action\":\"update-business\",\"preview\":{\"business_id\":\"\",\"name\":\"\",\"phone\":\"\",\"email\":\"\",\"description\":\"\",\"pay_on_delivery\":true,\"free_shipping\":false}} — business_id from account context; only include fields to change. Logo optional on confirm.\n"
        . "- create-business: {\"action\":\"create-business\",\"preview\":{\"name\":\"\",\"phone\":\"\",\"phone2\":\"\",\"email\":\"\",\"description\":\"\"}} — required: name (3+ chars), phone (10+ digits, numbers only). Only when merchant has no business yet; otherwise use update-business. Logo optional on confirm.\n"
        . "- create-product: {\"action\":\"create-product\",\"preview\":{\"business_id\":\"\",\"category_id\":\"\",\"category_name\":\"\",\"name\":\"\",\"price\":\"\",\"quantity\":\"1\",\"description\":\"\"}} — required: name, price, category_id (pick from Product categories list in context; use subcategory id, not parent). Photos added on confirm (at least one).\n"
        . "- update-product: {\"action\":\"update-product\",\"preview\":{\"product_id\":\"\",\"name\":\"\",\"price\":\"\",\"quantity\":\"\",\"description\":\"\",\"status\":\"1\"}} — product_id required. New photos can be added on confirm.\n"
        . "- setup-payment: {\"action\":\"setup-payment\",\"preview\":{\"account_name\":\"\",\"bank\":\"\",\"account_number\":\"\"}} — bank account for payouts.\n"
        . "If required fields are missing, ask in one short friendly sentence (plain text, no JSON).\n"
        . "2) Product/business insights: respond with exactly {\"action\":\"product-insights\"}\n"
        . "3) Questions, advice, or chat: plain helpful text only (no JSON)."
    );
}
