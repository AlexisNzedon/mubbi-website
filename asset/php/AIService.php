<?php
// android-business-v2 bootstraps android-user-v2 Connection first; do not load asset Connection again.
if (!class_exists('Connection', false)) {
    require_once __DIR__ . '/Connection.php';
}

class AIService extends Connection {
    private $apiKey;
    private $model;
    private $baseUrl;
    private $cacheEnabled;
    private $cacheTTL;
    private $provider; // 'openai', 'gemini', or 'anthropic'
    /** @var array<string, array{apiKey:string,model:string,baseUrl:string}> */
    private $providerConfigs = [];

    public function __construct(array $providerOverride = []) {
        $this->initProviderConfigs();
        $overrideProvider = strtolower(trim((string) ($providerOverride['provider'] ?? '')));
        if (in_array($overrideProvider, ['gemini', 'openai', 'anthropic'], true)
            && !empty($providerOverride['apiKey']) && !empty($providerOverride['model'])) {
            $this->providerConfigs = [
                $overrideProvider => [
                    'apiKey' => (string) $providerOverride['apiKey'],
                    'model' => (string) $providerOverride['model'],
                    'baseUrl' => rtrim((string) ($providerOverride['baseUrl'] ?? ''), '/')
                        ?: ($overrideProvider === 'gemini'
                            ? 'https://generativelanguage.googleapis.com/v1beta'
                            : ($overrideProvider === 'anthropic' ? 'https://api.anthropic.com' : 'https://api.openai.com/v1')),
                ],
            ];
            $this->setActiveProvider($overrideProvider);
        }
        $this->cacheEnabled = defined('AI_CACHE_ENABLED') ? AI_CACHE_ENABLED : true;
        $this->cacheTTL = defined('AI_CACHE_TTL') ? AI_CACHE_TTL : 3600;

        $fallbackNote = (defined('AI_ENABLE_OPENAI_FALLBACK') && AI_ENABLE_OPENAI_FALLBACK && isset($this->providerConfigs['openai']))
            ? ' | OpenAI fallback: enabled'
            : '';
        $this->logAiEvent(
            'AI Service Initialized | Provider: ' . $this->provider . ' | Model: ' . $this->model . $fallbackNote
        );
    }

    /**
     * True if Gemini is configured.
     */
    public static function hasConfiguredProvider() {
        return defined('GEMINI_API_KEY') && GEMINI_API_KEY !== '';
    }

    /**
     * Mask API key for logs/responses (first 6 + last 4 chars).
     */
    private function maskApiKey($key) {
        $key = (string) $key;
        if (strlen($key) <= 12) {
            return '***';
        }
        return substr($key, 0, 6) . '…' . substr($key, -4);
    }

    /**
     * Check Gemini key + model without sending a chat message (does not use seller quota).
     *
     * @return array{ok:bool,model:string,key_hint:string,http_code?:int,code?:string,message?:string,hints?:string[]}
     */
    public function diagnoseGemini() {
        if (!self::hasConfiguredProvider()) {
            return [
                'ok' => false,
                'model' => defined('GEMINI_MODEL') ? GEMINI_MODEL : '',
                'key_hint' => '',
                'code' => 'AI_NOT_CONFIGURED',
                'message' => 'GEMINI_API_KEY is not set in ai-config.local.php',
                'hints' => [
                    'Add your paid Google AI Studio API key to asset/php/ai-config.local.php',
                ],
            ];
        }

        $this->setActiveProvider('gemini');
        $model = $this->model;
        $url = $this->baseUrl . '/models/' . rawurlencode($model) . '?key=' . urlencode($this->apiKey);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $base = [
            'model' => $model,
            'key_hint' => $this->maskApiKey($this->apiKey),
            'http_code' => $httpCode,
        ];

        if ($curlError !== '') {
            $this->logAiEvent('Gemini diagnose network error: ' . $curlError);
            return array_merge($base, [
                'ok' => false,
                'code' => 'NETWORK_ERROR',
                'message' => 'Could not reach Gemini API: ' . $curlError,
                'hints' => ['Check server outbound HTTPS and firewall rules'],
            ]);
        }

        if ($httpCode === 200) {
            $data = json_decode((string) $response, true);
            $displayName = is_array($data) ? ($data['displayName'] ?? $model) : $model;
            $this->logAiEvent('Gemini diagnose OK | Model: ' . $model . ' | Key: ' . $base['key_hint']);
            return array_merge($base, [
                'ok' => true,
                'code' => 'OK',
                'message' => 'Gemini API key and model are valid.',
                'display_name' => $displayName,
            ]);
        }

        $parsed = $this->parseGeminiHttpError($httpCode, (string) $response);
        $this->logAiEvent(
            'Gemini diagnose failed | HTTP ' . $httpCode . ' | ' . ($parsed['message'] ?? '') .
            ' | Key: ' . $base['key_hint']
        );
        return array_merge($base, [
            'ok' => false,
            'code' => $parsed['code'],
            'message' => $parsed['message'],
            'hints' => $parsed['hints'],
            'api_status' => $parsed['api_status'] ?? null,
        ]);
    }

    /**
     * @return array{code:string,message:string,hints:string[],api_status?:string,quota_exceeded?:bool,retry_after?:int}
     */
    private function parseGeminiHttpError($httpCode, $responseBody) {
        $errorData = json_decode($responseBody, true);
        $apiMessage = is_array($errorData) && isset($errorData['error']['message'])
            ? (string) $errorData['error']['message']
            : 'AI service error';
        $apiStatus = is_array($errorData) && isset($errorData['error']['status'])
            ? (string) $errorData['error']['status']
            : '';

        $retryAfter = 60;
        if (preg_match('/Please retry in ([\d.]+)s/i', $apiMessage, $matches)) {
            $retryAfter = (int) ceil((float) $matches[1]);
        }

        if ($httpCode === 429) {
            $isQuota = (
                stripos($apiMessage, 'quota') !== false ||
                stripos($apiMessage, 'limit: 0') !== false ||
                stripos($apiMessage, 'free_tier') !== false
            );
            if ($isQuota) {
                return [
                    'code' => 'QUOTA_EXCEEDED',
                    'message' => 'Gemini quota exceeded. Wait ' . ceil($retryAfter / 60) . ' minute(s) or check billing at https://ai.google.dev/gemini-api/docs/rate-limits',
                    'hints' => [
                        'Enable billing on your Google AI / Cloud project',
                        'Check usage at https://aistudio.google.com/',
                    ],
                    'api_status' => $apiStatus,
                    'quota_exceeded' => true,
                    'retry_after' => $retryAfter,
                ];
            }
            return [
                'code' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Gemini rate limit hit. Retry in about ' . ceil($retryAfter / 60) . ' minute(s).',
                'hints' => ['Reduce request frequency or upgrade quota'],
                'api_status' => $apiStatus,
                'retry_after' => $retryAfter,
            ];
        }

        if ($httpCode === 403 || $apiStatus === 'PERMISSION_DENIED') {
            return [
                'code' => 'GEMINI_ACCESS_DENIED',
                'message' => 'Gemini access denied: ' . $apiMessage,
                'hints' => [
                    'Confirm GEMINI_API_KEY in asset/php/ai-config.local.php is your paid key (not an old/revoked key)',
                    'In Google AI Studio, verify the project is active and billing is enabled',
                    'Ensure the Generative Language API is enabled for your project',
                    'Try a stable model name such as gemini-2.5-flash-lite or gemini-2.0-flash',
                    'If the message says "denied access", contact Google AI support for your project',
                ],
                'api_status' => $apiStatus,
            ];
        }

        if ($httpCode === 401 || $apiStatus === 'UNAUTHENTICATED') {
            return [
                'code' => 'GEMINI_INVALID_KEY',
                'message' => 'Invalid Gemini API key: ' . $apiMessage,
                'hints' => [
                    'Create a new API key at https://aistudio.google.com/apikey',
                    'Update asset/php/ai-config.local.php on the server and redeploy',
                ],
                'api_status' => $apiStatus,
            ];
        }

        if ($httpCode === 404 || $apiStatus === 'NOT_FOUND') {
            return [
                'code' => 'GEMINI_MODEL_NOT_FOUND',
                'message' => 'Gemini model not found or not available to your project: ' . (defined('GEMINI_MODEL') ? GEMINI_MODEL : 'unknown'),
                'hints' => [
                    'Set GEMINI_MODEL to a model your key can access (e.g. gemini-2.5-flash-lite)',
                    'Run action=ai-status on ai-assistant.php to verify after changing the model',
                ],
                'api_status' => $apiStatus,
            ];
        }

        return [
            'code' => 'AI_SERVICE_ERROR',
            'message' => $apiMessage,
            'hints' => ['See logs/ai_assistant_' . date('Y-m-d') . '.log for the full API response'],
            'api_status' => $apiStatus,
        ];
    }

    private function initProviderConfigs() {
        if (defined('GEMINI_API_KEY') && GEMINI_API_KEY !== '') {
            $this->providerConfigs['gemini'] = [
                'apiKey' => GEMINI_API_KEY,
                'model' => defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-2.0-flash-exp',
                'baseUrl' => defined('GEMINI_BASE_URL') ? GEMINI_BASE_URL : 'https://generativelanguage.googleapis.com/v1beta',
            ];
        }
        if (defined('ANTHROPIC_API_KEY') && ANTHROPIC_API_KEY !== '') {
            $this->providerConfigs['anthropic'] = [
                'apiKey' => ANTHROPIC_API_KEY,
                'model' => defined('ANTHROPIC_MODEL') && ANTHROPIC_MODEL !== '' ? ANTHROPIC_MODEL : 'claude-haiku-5-5',
                'baseUrl' => defined('ANTHROPIC_BASE_URL') ? ANTHROPIC_BASE_URL : 'https://api.anthropic.com',
            ];
        }
        $openAiSelected = defined('AI_PROVIDER') && strtolower((string) AI_PROVIDER) === 'openai';
        if (($openAiSelected || (defined('AI_ENABLE_OPENAI_FALLBACK') && AI_ENABLE_OPENAI_FALLBACK))
            && defined('OPENAI_API_KEY') && OPENAI_API_KEY !== '') {
            $this->providerConfigs['openai'] = [
                'apiKey' => OPENAI_API_KEY,
                'model' => defined('OPENAI_MODEL') ? OPENAI_MODEL : 'gpt-3.5-turbo',
                'baseUrl' => defined('OPENAI_BASE_URL') ? OPENAI_BASE_URL : 'https://api.openai.com/v1',
            ];
        }
        if (defined('AI_DATABASE_PROVIDER_CONFIG') && is_array(AI_DATABASE_PROVIDER_CONFIG)) {
            $dbConfig = AI_DATABASE_PROVIDER_CONFIG;
            $dbProvider = strtolower((string) ($dbConfig['provider'] ?? ''));
            if (in_array($dbProvider, ['gemini', 'openai', 'anthropic'], true)
                && !empty($dbConfig['apiKey'])) {
                $defaultModel = $dbProvider === 'anthropic' ? 'claude-haiku-5-5'
                    : ($dbProvider === 'gemini' ? 'gemini-2.5-flash-lite' : 'gpt-3.5-turbo');
                $defaultBaseUrl = $dbProvider === 'anthropic' ? 'https://api.anthropic.com'
                    : ($dbProvider === 'gemini' ? 'https://generativelanguage.googleapis.com/v1beta' : 'https://api.openai.com/v1');
                $this->providerConfigs[$dbProvider] = [
                    'apiKey' => (string) $dbConfig['apiKey'],
                    'model' => trim((string) ($dbConfig['model'] ?? '')) ?: $defaultModel,
                    'baseUrl' => rtrim(trim((string) ($dbConfig['baseUrl'] ?? '')), '/') ?: $defaultBaseUrl,
                ];
            }
        }

        $preferredProvider = defined('AI_PROVIDER') ? strtolower((string) AI_PROVIDER) : '';
        if ($preferredProvider !== '' && isset($this->providerConfigs[$preferredProvider])) {
            $this->setActiveProvider($preferredProvider);
        } elseif (isset($this->providerConfigs['gemini'])) {
            $this->setActiveProvider('gemini');
        } elseif (isset($this->providerConfigs['anthropic'])) {
            $this->setActiveProvider('anthropic');
        } elseif (isset($this->providerConfigs['openai'])) {
            $this->setActiveProvider('openai');
        } else {
            $this->provider = 'openai';
            $this->apiKey = '';
            $this->model = 'gpt-3.5-turbo';
            $this->baseUrl = 'https://api.openai.com/v1';
        }
    }

    private function setActiveProvider($name) {
        if (!isset($this->providerConfigs[$name])) {
            return;
        }
        $c = $this->providerConfigs[$name];
        $this->provider = $name;
        $this->apiKey = $c['apiKey'];
        $this->model = $c['model'];
        $this->baseUrl = $c['baseUrl'];
    }

    public function isConfigured(): bool {
        return $this->apiKey !== '' && $this->model !== '';
    }

    /** Generate a product listing from image bytes using the active, feature-specific provider. */
    public function generateProductListingDraft(array $images, string $note, array $categories, string $pricingContext = ''): array {
        if (!$this->isConfigured()) {
            return ['error' => true, 'message' => 'Product listing AI is not configured.', 'code' => 'AI_NOT_CONFIGURED'];
        }
        $categoryText = '';
        foreach ($categories as $category) {
            if (is_array($category) && !empty($category['name'])) {
                $categoryText .= '- ' . (int) ($category['id'] ?? 0) . ': ' . trim((string) $category['name']) . "\n";
            }
        }
        $prompt = "Analyze these product photos and create an accurate online product listing. Do not invent facts not visible or provided. Return only JSON with keys title, description, category_id, category_name, specs (array of {label,value}), suggested_price (integer in NGN, zero if unavailable). Choose category_id/name only from this list; use 0/empty if no match. Suggest a price only when seller-provided pricing context below supports it; never guess a price from photos alone.\nCategories:\n" . $categoryText;
        if ($note !== '') $prompt .= "\nSeller notes: " . $note;
        if ($pricingContext !== '') $prompt .= "\nSeller-provided cost or target price range (NGN): " . $pricingContext . "\nUse that context to offer a cautious suggested selling price.";

        if ($this->provider === 'anthropic') {
            $content = [['type' => 'text', 'text' => $prompt]];
            foreach ($images as $image) {
                $content[] = ['type' => 'image', 'source' => [
                    'type' => 'base64', 'media_type' => $image['mime'], 'data' => $image['data'],
                ]];
            }
            $payload = [
                'model' => $this->model,
                'max_tokens' => 1800,
                'messages' => [['role' => 'user', 'content' => $content]],
                'output_config' => ['format' => [
                    'type' => 'json_schema',
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => ['type' => 'string'],
                            'description' => ['type' => 'string'],
                            'category_id' => ['type' => 'integer'],
                            'category_name' => ['type' => 'string'],
                            'specs' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                                'label' => ['type' => 'string'], 'value' => ['type' => 'string'],
                            ], 'required' => ['label', 'value'], 'additionalProperties' => false]],
                            'suggested_price' => ['type' => 'integer'],
                        ],
                        'required' => ['title', 'description', 'category_id', 'category_name', 'specs', 'suggested_price'],
                        'additionalProperties' => false,
                    ],
                ]],
            ];
            $url = $this->baseUrl . '/v1/messages';
        } elseif ($this->provider === 'gemini') {
            $parts = [['text' => $prompt]];
            foreach ($images as $image) {
                $parts[] = ['inline_data' => ['mime_type' => $image['mime'], 'data' => $image['data']]];
            }
            $payload = [
                'contents' => [['role' => 'user', 'parts' => $parts]],
                'generationConfig' => ['temperature' => 0.2, 'responseMimeType' => 'application/json', 'maxOutputTokens' => 2048],
            ];
            $url = $this->baseUrl . '/models/' . rawurlencode($this->model) . ':generateContent?key=' . urlencode($this->apiKey);
        } else {
            $content = [['type' => 'text', 'text' => $prompt]];
            foreach ($images as $image) {
                $content[] = ['type' => 'image_url', 'image_url' => ['url' => 'data:' . $image['mime'] . ';base64,' . $image['data']]];
            }
            $payload = [
                'model' => $this->model,
                'messages' => [['role' => 'user', 'content' => $content]],
                'temperature' => 0.2,
                'response_format' => ['type' => 'json_object'],
            ];
            $url = $this->baseUrl . '/chat/completions';
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $this->apiKey],
            CURLOPT_TIMEOUT => 75,
        ]);
        // Gemini uses the key query parameter; no bearer auth is required.
        if ($this->provider === 'gemini') curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        if ($this->provider === 'anthropic') curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json', 'x-api-key: ' . $this->apiKey, 'anthropic-version: 2026-10-21',
        ]);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        if ($response === false) {
            return ['error' => true, 'message' => 'Could not reach AI provider: ' . $curlError, 'code' => 'NETWORK_ERROR'];
        }
        $decoded = json_decode((string) $response, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $message = $decoded['error']['message'] ?? 'AI provider returned an error.';
            return ['error' => true, 'message' => (string) $message, 'code' => 'AI_PROVIDER_ERROR', 'http_code' => $httpCode];
        }
        if ($this->provider === 'gemini') {
            $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
        } elseif ($this->provider === 'anthropic') {
            // Claude may return thinking, redacted_thinking, and text blocks in
            // the same response. The generated JSON is in a text block, which
            // is not guaranteed to be content[0].
            $textBlocks = [];
            foreach (($decoded['content'] ?? []) as $block) {
                if (is_array($block) && ($block['type'] ?? '') === 'text'
                    && isset($block['text']) && is_string($block['text'])) {
                    $textBlocks[] = $block['text'];
                }
            }
            $text = implode("\n", $textBlocks);
        } else {
            $text = $decoded['choices'][0]['message']['content'] ?? '';
        }
        if (is_array($text)) $text = $this->normalizeAIContent($text);
        $text = trim((string) $text);
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text);
        $draft = json_decode($text, true);
        if (!is_array($draft)) {
            return ['error' => true, 'message' => 'AI returned an unreadable product draft. Please try again.', 'code' => 'INVALID_RESPONSE'];
        }
        $specs = [];
        foreach (($draft['specs'] ?? []) as $spec) {
            if (!is_array($spec)) continue;
            $label = trim((string) ($spec['label'] ?? ''));
            $value = trim((string) ($spec['value'] ?? ''));
            if ($label !== '' && $value !== '') $specs[] = ['label' => $label, 'value' => $value];
        }
        return ['error' => false, 'draft' => [
            'title' => trim((string) ($draft['title'] ?? '')),
            'description' => trim((string) ($draft['description'] ?? '')),
            'category_id' => isset($draft['category_id']) ? (int) $draft['category_id'] : null,
            'category_name' => trim((string) ($draft['category_name'] ?? '')),
            'specs' => $specs,
            'suggested_price' => max(0, (int) ($draft['suggested_price'] ?? 0)),
        ]];
    }

    /**
     * Call Gemini chat API. OpenAI fallback only when AI_ENABLE_OPENAI_FALLBACK is true.
     */
    private function callChatAPI($query, $systemPrompt, $conversationHistory = []) {
        if (!$this->providerConfigs) {
            return [
                'error' => true,
                'message' => 'AI service is not configured. Set a provider API key in AI settings.',
                'code' => 'AI_NOT_CONFIGURED',
            ];
        }

        $preferredProvider = defined('AI_PROVIDER') ? strtolower((string) AI_PROVIDER) : '';
        if (!isset($this->providerConfigs[$preferredProvider])) {
            $preferredProvider = isset($this->providerConfigs['gemini']) ? 'gemini'
                : (isset($this->providerConfigs['anthropic']) ? 'anthropic' : 'openai');
        }
        $this->setActiveProvider($preferredProvider);
        if ($preferredProvider === 'anthropic') {
            return $this->callAnthropicAPI($query, $systemPrompt, $conversationHistory);
        }
        if ($preferredProvider === 'openai') {
            return $this->callOpenAIAPI($query, $systemPrompt, $conversationHistory);
        }
        $response = $this->callGeminiAPI($query, $systemPrompt, $conversationHistory);

        if (!$response['error']) {
            return $response;
        }

        $fallbackEnabled = defined('AI_ENABLE_OPENAI_FALLBACK') && AI_ENABLE_OPENAI_FALLBACK;
        if ($fallbackEnabled && isset($this->providerConfigs['openai']) && $this->shouldFallbackToOpenAI($response)) {
            $this->logAiEvent(
                'Gemini failed; falling back to OpenAI. Code: ' . ($response['code'] ?? 'unknown')
            );
            $this->setActiveProvider('openai');
            $fallback = $this->callOpenAIAPI($query, $systemPrompt, $conversationHistory);
            if (!$fallback['error']) {
                $fallback['provider_used'] = 'openai';
                $fallback['fallback_from'] = 'gemini';
            }
            return $fallback;
        }

        return $response;
    }

    /**
     * Whether a failed Gemini response should retry via OpenAI/OpenRouter.
     */
    private function shouldFallbackToOpenAI(array $response) {
        if (!empty($response['quota_exceeded'])) {
            return true;
        }
        $code = $response['code'] ?? '';
        $fallbackCodes = [
            'RATE_LIMIT_EXCEEDED',
            'QUOTA_EXCEEDED',
            'AI_NOT_CONFIGURED',
            'NETWORK_ERROR',
            'AI_SERVICE_ERROR',
            'INVALID_RESPONSE',
        ];
        if (in_array($code, $fallbackCodes, true)) {
            return true;
        }
        $http = (int) ($response['http_code'] ?? 0);
        if (in_array($http, [429, 500, 502, 503], true)) {
            return true;
        }
        $msg = strtolower((string) ($response['message'] ?? ''));
        if (strpos($msg, 'quota') !== false || strpos($msg, 'resource exhausted') !== false) {
            return true;
        }
        return false;
    }

    private function logAiEvent($message) {
        $logsDir = dirname(__DIR__) . '/../logs';
        if (!is_dir($logsDir)) {
            @mkdir($logsDir, 0755, true);
        }
        $logFile = $logsDir . '/ai_assistant_' . date('Y-m-d') . '.log';
        $timestamp = date('Y-m-d H:i:s');
        @file_put_contents($logFile, "[{$timestamp}] {$message}" . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    /** Call Anthropic Messages API for chat using the independently selected chat provider. */
    private function callAnthropicAPI($query, $systemPrompt, $conversationHistory = []) {
        if (empty($this->apiKey)) {
            return ['error' => true, 'message' => 'AI service is not configured. Set an Anthropic API key in AI settings.', 'code' => 'AI_NOT_CONFIGURED'];
        }

        $messages = [];
        foreach ($conversationHistory as $msg) {
            if (!is_array($msg) || !isset($msg['content'])) continue;
            $messages[] = [
                'role' => ($msg['role'] ?? '') === 'user' ? 'user' : 'assistant',
                'content' => (string) $msg['content'],
            ];
        }
        $messages[] = ['role' => 'user', 'content' => (string) $query];
        $payload = [
            'model' => $this->model,
            'system' => $systemPrompt,
            'messages' => $messages,
            'max_tokens' => 2048,
        ];
        // DB-backed chat history can contain malformed UTF-8. Without this
        // flag json_encode returns false and cURL sends an empty request body.
        $requestBody = json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
        if ($requestBody === false) {
            return ['error' => true, 'message' => 'Could not prepare the chat request. Please try again.', 'code' => 'REQUEST_ENCODING_ERROR'];
        }

        $url = rtrim($this->baseUrl, '/') . '/v1/messages';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $requestBody,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-api-key: ' . $this->apiKey,
                'anthropic-version: 2026-10-21',
            ],
            CURLOPT_TIMEOUT => 60,
        ]);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return ['error' => true, 'message' => 'Network error: ' . $curlError, 'code' => 'NETWORK_ERROR'];
        }
        $data = json_decode((string) $response, true);
        if ($httpCode < 200 || $httpCode >= 300) {
            $errorMessage = (string) ($data['error']['message'] ?? 'Anthropic API returned an error.');
            $lowerMessage = strtolower($errorMessage);
            if ($httpCode === 429) {
                $isQuota = strpos($lowerMessage, 'quota') !== false || strpos($lowerMessage, 'credit') !== false
                    || strpos($lowerMessage, 'billing') !== false;
                return [
                    'error' => true,
                    'message' => $isQuota ? 'Anthropic API quota or billing limit reached. Check the Anthropic account billing.' : 'Anthropic is busy. Please try again shortly.',
                    'code' => $isQuota ? 'QUOTA_EXCEEDED' : 'RATE_LIMIT_EXCEEDED',
                    'http_code' => $httpCode,
                    'quota_exceeded' => $isQuota,
                ];
            }
            return ['error' => true, 'message' => $errorMessage, 'code' => 'AI_SERVICE_ERROR', 'http_code' => $httpCode];
        }

        $textBlocks = [];
        foreach (($data['content'] ?? []) as $block) {
            if (is_array($block) && ($block['type'] ?? '') === 'text' && isset($block['text'])) {
                $textBlocks[] = (string) $block['text'];
            }
        }
        $aiResponse = trim(implode("\n", $textBlocks));
        if ($aiResponse === '') {
            return ['error' => true, 'message' => 'Invalid response from Anthropic AI service.', 'code' => 'INVALID_RESPONSE'];
        }
        return [
            'error' => false,
            'message' => 'Success',
            'data' => [
                'response' => $aiResponse,
                'usage' => $data['usage'] ?? [],
            ],
        ];
    }
    
    /**
     * Main query processor
     */
    public function processQuery($query, $context = [], $appType = 'seller') {
        // Check cache first
        $cacheKey = $this->generateCacheKey($query, $context);
        if ($this->cacheEnabled) {
            $cached = $this->getCachedResponse($cacheKey);
            if ($cached !== false) {
                return $cached;
            }
        }
        
        // Build prompt based on context and app type
        $systemPrompt = $this->getSystemPrompt($appType);
        $conversationHistory = isset($context['history']) ? $context['history'] : [];
        
        $response = $this->callChatAPI($query, $systemPrompt, $conversationHistory);
        
        // Cache response
        if ($this->cacheEnabled && $response['error'] === false) {
            $this->cacheResponse($cacheKey, $response);
        }
        
        return $response;
    }
    
    /**
     * Call OpenAI API
     */
    private function callOpenAIAPI($query, $systemPrompt, $conversationHistory = []) {
        if (empty($this->apiKey)) {
            return [
                'error' => true,
                'message' => 'AI service not configured. Please set OPENAI_API_KEY.',
                'code' => 'AI_NOT_CONFIGURED'
            ];
        }
        
        // Build messages array for OpenAI format
        $messages = [];
        
        // Add system message
        $messages[] = [
            'role' => 'system',
            'content' => $systemPrompt
        ];
        
        // Add conversation history
        foreach ($conversationHistory as $msg) {
            $role = $msg['role'] === 'user' ? 'user' : 'assistant';
            $messages[] = [
                'role' => $role,
                'content' => $msg['content']
            ];
        }
        
        // Add current query
        $messages[] = [
            'role' => 'user',
            'content' => $query
        ];
        
        // Prepare request payload
        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'temperature' => 0.7,
            'max_tokens' => 2048
        ];
        
        $url = $this->baseUrl . '/chat/completions';
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ]);
        // Free-tier APIs (e.g. OpenRouter) can be slow; allow 60s
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            // Log network error to logs folder
            $logsDir = dirname(__DIR__) . '/../logs';
            if (!is_dir($logsDir)) {
                @mkdir($logsDir, 0755, true);
            }
            $logFile = $logsDir . '/ai_assistant_' . date('Y-m-d') . '.log';
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[{$timestamp}] OpenAI API Network Error | Error: {$curlError} | URL: {$url}" . PHP_EOL;
            @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
            
            return [
                'error' => true,
                'message' => 'Network error: ' . $curlError,
                'code' => 'NETWORK_ERROR'
            ];
        }
        
        if ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            $errorMessage = 'AI service error';
            $retryAfter = 60; // Default retry time
            
            if (isset($errorData['error']['message'])) {
                $errorMessage = $errorData['error']['message'];
            }
            
            // Log API error to logs folder
            $logsDir = dirname(__DIR__) . '/../logs';
            if (!is_dir($logsDir)) {
                @mkdir($logsDir, 0755, true);
            }
            $logFile = $logsDir . '/ai_assistant_' . date('Y-m-d') . '.log';
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[{$timestamp}] OpenAI API Error | HTTP Code: {$httpCode} | Message: {$errorMessage} | Response: " . substr($response, 0, 500) . PHP_EOL;
            @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
            
            // Handle rate limiting and quota errors
            if ($httpCode === 429) {
                // Check for retry-after header
                $retryAfterHeader = curl_getinfo($ch, CURLINFO_HEADER_OUT);
                if (preg_match('/retry-after: (\d+)/i', $response, $matches)) {
                    $retryAfter = (int)$matches[1];
                }
                
                // Check if it's a quota issue (insufficient_quota)
                $isQuotaExceeded = (
                    isset($errorData['error']['code']) && $errorData['error']['code'] === 'insufficient_quota' ||
                    isset($errorData['error']['type']) && $errorData['error']['type'] === 'insufficient_quota' ||
                    stripos($errorMessage, 'quota') !== false ||
                    stripos($errorMessage, 'billing') !== false
                );
                
                if ($isQuotaExceeded) {
                    $logMessage = "[{$timestamp}] OpenAI Quota Exceeded | HTTP 429 | Insufficient Quota - No credits available" . PHP_EOL;
                    @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
                    
                    return [
                        'error' => true,
                        'message' => 'OpenAI API quota exceeded. Your account has no credits available. Please add credits to your OpenAI account at https://platform.openai.com/account/billing or use a different API key.',
                        'code' => 'QUOTA_EXCEEDED',
                        'retry_after' => 0,
                        'quota_exceeded' => true,
                        'requires_billing' => true
                    ];
                } else {
                    $logMessage = "[{$timestamp}] Rate Limit Exceeded | HTTP 429 | Retry After: {$retryAfter}s" . PHP_EOL;
                    @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
                    
                    return [
                        'error' => true,
                        'message' => 'AI service is currently busy. Please wait ' . ceil($retryAfter / 60) . ' minute(s) and try again.',
                        'code' => 'RATE_LIMIT_EXCEEDED',
                        'retry_after' => $retryAfter
                    ];
                }
            }
            
            return [
                'error' => true,
                'message' => $errorMessage,
                'code' => 'AI_SERVICE_ERROR',
                'http_code' => $httpCode
            ];
        }
        
        $data = json_decode($response, true);
        
        $content = isset($data['choices'][0]['message']['content']) ? $data['choices'][0]['message']['content'] : null;
        if ($content === null) {
            return [
                'error' => true,
                'message' => 'Invalid response from AI service',
                'code' => 'INVALID_RESPONSE'
            ];
        }
        // OpenRouter and some providers return content as string or as array of parts
        $aiResponse = $this->normalizeAIContent($content);
        
        return [
            'error' => false,
            'message' => 'Success',
            'data' => [
                'response' => $aiResponse,
                'usage' => isset($data['usage']) ? $data['usage'] : []
            ]
        ];
    }
    
    /**
     * Normalize AI response content: string or array of parts (OpenRouter-style) to plain string.
     */
    private function normalizeAIContent($content) {
        if (is_string($content)) {
            return $content;
        }
        if (is_array($content)) {
            $text = '';
            foreach ($content as $part) {
                if (isset($part['text'])) {
                    $text .= $part['text'];
                } elseif (isset($part['content'])) {
                    $text .= is_string($part['content']) ? $part['content'] : $this->normalizeAIContent($part['content']);
                }
            }
            return $text;
        }
        return '';
    }
    
    /**
     * Call Gemini API
     */
    private function callGeminiAPI($query, $systemPrompt, $conversationHistory = []) {
        if (empty($this->apiKey)) {
            return [
                'error' => true,
                'message' => 'AI service not configured. Please set GEMINI_API_KEY.',
                'code' => 'AI_NOT_CONFIGURED'
            ];
        }
        
        // Build messages array
        $contents = [];
        
        // Add conversation history
        foreach ($conversationHistory as $msg) {
            $role = $msg['role'] === 'user' ? 'user' : 'model';
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => $msg['content']]]
            ];
        }
        
        // Add current query
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $query]]
        ];
        
        // Prepare request payload
        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]]
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.7,
                'topK' => 40,
                'topP' => 0.95,
                'maxOutputTokens' => 2048,
            ]
        ];
        
        $url = $this->baseUrl . '/models/' . $this->model . ':generateContent?key=' . $this->apiKey;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            // Log network error to logs folder
            $logsDir = dirname(__DIR__) . '/../logs';
            if (!is_dir($logsDir)) {
                @mkdir($logsDir, 0755, true);
            }
            $logFile = $logsDir . '/ai_assistant_' . date('Y-m-d') . '.log';
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[{$timestamp}] Gemini API Network Error | Error: {$curlError} | URL: {$url}" . PHP_EOL;
            @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
            
            return [
                'error' => true,
                'message' => 'Network error: ' . $curlError,
                'code' => 'NETWORK_ERROR'
            ];
        }
        
        if ($httpCode !== 200) {
            $parsed = $this->parseGeminiHttpError($httpCode, (string) $response);
            $errorMessage = $parsed['message'];

            $logsDir = dirname(__DIR__) . '/../logs';
            if (!is_dir($logsDir)) {
                @mkdir($logsDir, 0755, true);
            }
            $logFile = $logsDir . '/ai_assistant_' . date('Y-m-d') . '.log';
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[{$timestamp}] Gemini API Error | HTTP {$httpCode} | Code: {$parsed['code']} | Message: {$errorMessage} | Response: " . substr((string) $response, 0, 500) . PHP_EOL;
            @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);

            $result = [
                'error' => true,
                'message' => $errorMessage,
                'code' => $parsed['code'],
                'http_code' => $httpCode,
            ];
            if (!empty($parsed['hints'])) {
                $result['hints'] = $parsed['hints'];
            }
            if (!empty($parsed['quota_exceeded'])) {
                $result['quota_exceeded'] = true;
            }
            if (isset($parsed['retry_after'])) {
                $result['retry_after'] = $parsed['retry_after'];
            }
            return $result;
        }
        
        $data = json_decode($response, true);
        
        if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            return [
                'error' => true,
                'message' => 'Invalid response from AI service',
                'code' => 'INVALID_RESPONSE'
            ];
        }
        
        $aiResponse = $data['candidates'][0]['content']['parts'][0]['text'];
        
        return [
            'error' => false,
            'message' => 'Success',
            'data' => [
                'response' => $aiResponse,
                'usage' => isset($data['usageMetadata']) ? $data['usageMetadata'] : []
            ]
        ];
    }
    
    /**
     * Get system prompt based on app type
     */
    private function getSystemPrompt($appType) {
        if ($appType === 'buyer') {
            return "You are a helpful shopping assistant for Mubbi, an e-commerce platform. Help users find products, compare prices, and complete orders. Be concise and helpful.";
        } else {
            return "You are a helpful business assistant for Mubbi merchants. Help sellers set up their businesses, manage products, and grow their sales. Provide actionable advice. When users ask to create businesses, shops, products, or setup payment methods, extract the relevant information and respond in JSON format with an 'action' field indicating the type (create-business, create-shop, create-product, setup-payment) and a 'preview' field with the extracted data. For product insights or sales analysis, always respond in plain, friendly language only—no JSON, no code, no raw data—so the merchant can read it like a short report.";
        }
    }

    /**
     * Intent-aware merchant chat: single AI call, parse for create/insights/plain, return action+preview or message.
     * Used by ai-assistant.php chat case so natural language can trigger creation previews or product insights.
     */
    public function processMerchantChat($query, $context, $userId) {
        $conversationHistory = isset($context['history']) ? $context['history'] : [];
        $userBusinesses = $this->getUserBusinessesForContext($userId);
        $systemPrompt = $this->getMerchantChatSystemPrompt($userBusinesses);
        $response = $this->callChatAPI($query, $systemPrompt, $conversationHistory);
        if ($response['error']) {
            return $response;
        }
        $aiText = trim($response['data']['response']);
        if (empty($aiText)) {
            return ['error' => false, 'action' => 'chat', 'message' => 'I didn\'t get that. Could you rephrase?'];
        }
        $parsed = $this->parseMerchantChatResponse($aiText);
        if ($parsed['type'] === 'product-insights') {
            $firstBusinessId = null;
            if (!empty($userBusinesses)) {
                $firstBusinessId = $userBusinesses[0]['business'];
            }
            if (!$firstBusinessId) {
                return [
                    'error' => false,
                    'action' => 'chat',
                    'message' => 'Create a business and add some products first. Then I can give you product insights and visibility recommendations.'
                ];
            }
            $insightsResult = $this->generateProductInsights($userId, $firstBusinessId, null, 'month');
            if ($insightsResult['error']) {
                return [
                    'error' => false,
                    'action' => 'chat',
                    'message' => $insightsResult['message'] ?? 'No products found to analyze. Add products to your business first.'
                ];
            }
            return [
                'error' => false,
                'action' => 'chat',
                'message' => $insightsResult['insights']
            ];
        }
        if ($parsed['type'] === 'task' && isset($parsed['action'], $parsed['preview'])) {
            $action = $parsed['action'];
            if ($action === 'create-shop') {
                $action = 'add-location';
            }
            return [
                'error' => false,
                'action' => $action,
                'preview' => $parsed['preview'],
                'message' => $this->formatActionPreviewMessage($action, $parsed['preview']),
                'requires_confirmation' => true,
            ];
        }
        return [
            'error' => false,
            'action' => 'chat',
            'message' => $aiText
        ];
    }

    /**
     * Get user's businesses for context (business id and name).
     * Tolerates both 'business' and 'business_id' column names so it works across schema variants.
     */
    private function getUserBusinessesForContext($userId) {
        try {
            $res = $this->sqlSelect('SELECT business, name FROM tbl_business WHERE user = ? AND (status = 0 OR status = 1 OR status = 2) ORDER BY created ASC LIMIT 20', 's', $userId);
            if ($res && $res->num_rows > 0) {
                $list = [];
                while ($row = $res->fetch_assoc()) {
                    $list[] = ['business' => $row['business'], 'name' => $row['name']];
                }
                return $list;
            }
            $res = $this->sqlSelect('SELECT business_id, name FROM tbl_business WHERE user = ? AND (status = 0 OR status = 1 OR status = 2) ORDER BY created ASC LIMIT 20', 's', $userId);
            if ($res && $res->num_rows > 0) {
                $list = [];
                while ($row = $res->fetch_assoc()) {
                    $list[] = ['business' => $row['business_id'], 'name' => $row['name']];
                }
                return $list;
            }
        } catch (\Throwable $e) {
            $logsDir = dirname(__DIR__) . '/../logs';
            if (is_dir($logsDir) || @mkdir($logsDir, 0755, true)) {
                @file_put_contents($logsDir . '/ai_assistant_' . date('Y-m-d') . '.log', '[' . date('Y-m-d H:i:s') . '] getUserBusinessesForContext: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        }
        return [];
    }

    /**
     * System prompt for processMerchantChat: create (JSON with action+preview), product-insights (marker), or plain text.
     * Rules text is defined in ai-config.php (AI_MERCHANT_CHAT_RULES).
     */
    private function getMerchantChatSystemPrompt(array $userBusinesses) {
        $businessContext = '';
        if (!empty($userBusinesses)) {
            $parts = [];
            foreach ($userBusinesses as $b) {
                $parts[] = $b['business'] . ' (' . $b['name'] . ')';
            }
            $businessContext = "User's businesses: " . implode('; ', $parts) . ".\n";
        } else {
            $businessContext = "User has no businesses yet.\n";
        }
        $rules = defined('AI_MERCHANT_CHAT_RULES') ? AI_MERCHANT_CHAT_RULES : '';
        return "You are a helpful business assistant for Mubbi merchants. The user is a seller.\n" . $businessContext . "\n" . $rules;
    }

    /** @return list<string> */
    public static function executableActions(): array
    {
        return [
            'add-location',
            'update-location',
            'delete-location',
            'set-primary-location',
            'update-business',
            'create-business',
            'create-product',
            'update-product',
            'setup-payment',
            'create-shop',
        ];
    }

    /**
     * Parse AI response: task JSON, product-insights marker, or plain chat.
     */
    private function parseMerchantChatResponse($aiText) {
        $aiText = trim($aiText);
        if (preg_match('/\{\s*"action"\s*:\s*"product-insights"\s*\}/i', $aiText)) {
            return ['type' => 'product-insights'];
        }
        $json = $this->extractFirstJsonObject($aiText);
        if ($json !== null && isset($json['action']) && is_array($json['preview'] ?? null)) {
            $action = (string) $json['action'];
            if (in_array($action, self::executableActions(), true)) {
                return [
                    'type' => 'task',
                    'action' => $action,
                    'preview' => $json['preview'],
                    'message' => $aiText,
                ];
            }
        }
        return ['type' => 'plain'];
    }

    public function formatActionPreviewMessage(string $action, array $preview): string
    {
        switch ($action) {
            case 'add-location':
                return 'Add location: ' . trim(($preview['state'] ?? '') . ', ' . ($preview['lga'] ?? '') . ' ' . ($preview['town'] ?? ''));
            case 'update-location':
                return 'Update location ' . ($preview['location_id'] ?? '') . ' to ' . trim(($preview['state'] ?? '') . ', ' . ($preview['lga'] ?? ''));
            case 'delete-location':
                return 'Remove location ' . ($preview['location_id'] ?? '');
            case 'set-primary-location':
                return 'Set primary location to ' . ($preview['location_id'] ?? '');
            case 'update-business':
                return 'Update business profile' . (isset($preview['name']) ? ': ' . $preview['name'] : '') . '. You can add a logo on confirm.';
            case 'create-business':
                return 'Create business: ' . ($preview['name'] ?? '') . '. You can add a logo on confirm.';
            case 'create-product':
                return 'Add product: ' . ($preview['name'] ?? '') . ' at ' . ($preview['price'] ?? '') . '. Add at least one photo on confirm.';
            case 'update-product':
                return 'Update product ' . ($preview['product_id'] ?? '') . '. You can add or replace photos on confirm.';
            case 'setup-payment':
                return 'Add bank account: ' . ($preview['bank'] ?? '') . ' — ' . ($preview['account_number'] ?? '');
            case 'create-shop':
                return 'Add location: ' . trim(($preview['state'] ?? '') . ', ' . ($preview['lga'] ?? ''));
            default:
                return 'I prepared this action for you. Please review and confirm.';
        }
    }

    /**
     * Extract first JSON object from string (handles nested braces).
     */
    private function extractFirstJsonObject($str) {
        $start = strpos($str, '{');
        if ($start === false) {
            return null;
        }
        $depth = 0;
        $len = strlen($str);
        for ($i = $start; $i < $len; $i++) {
            $c = $str[$i];
            if ($c === '{') {
                $depth++;
            } elseif ($c === '}') {
                $depth--;
                if ($depth === 0) {
                    $json = json_decode(substr($str, $start, $i - $start + 1), true);
                    return is_array($json) ? $json : null;
                }
            }
        }
        return null;
    }
    
    /**
     * Setup business - extract data from user query
     */
    public function setupBusiness($query, $userId, $context = []) {
        $systemPrompt = "You are helping a seller create a business on Mubbi. Extract the following information from the user's message: business name, phone number, optional phone2, optional email, optional description. Respond ONLY with valid JSON in this format: {\"action\":\"create-business\",\"preview\":{\"name\":\"Business Name\",\"phone\":\"08012345678\",\"phone2\":\"\",\"email\":\"\",\"description\":\"\"}}. If any required field (name, phone) is missing, ask the user for it in a friendly way.";
        
        $conversationHistory = isset($context['history']) ? $context['history'] : [];
        $response = $this->callChatAPI($query, $systemPrompt, $conversationHistory);

        if ($response['error']) {
            return $response;
        }

        // Try to parse JSON from response
        $aiText = $response['data']['response'];
        $jsonMatch = [];
        if (preg_match('/\{[^{}]*"action"[^{}]*\}/s', $aiText, $jsonMatch)) {
            $previewData = json_decode($jsonMatch[0], true);
            if ($previewData && isset($previewData['action']) && $previewData['action'] === 'create-business') {
                return [
                    'error' => false,
                    'action' => 'create-business',
                    'preview' => $previewData['preview'] ?? [],
                    'message' => $aiText,
                    'requires_confirmation' => true
                ];
            }
        }
        
        // If no JSON found, return as regular chat response
        return [
            'error' => false,
            'action' => 'chat',
            'message' => $aiText
        ];
    }
    
    /**
     * Create shop - extract data from user query
     */
    public function createShop($query, $userId, $context = []) {
        $systemPrompt = "You are helping a seller create a shop on Mubbi. Extract the following information from the user's message: business_id (required), state, lga (city), town, address, optional phone. Respond ONLY with valid JSON in this format: {\"action\":\"create-shop\",\"preview\":{\"business_id\":\"BUS-123\",\"state\":\"Lagos\",\"lga\":\"Ikeja\",\"town\":\"Ikeja\",\"address\":\"123 Main Street\",\"phone\":\"\"}}. If business_id is missing, ask the user which business this shop belongs to.";
        
        $conversationHistory = isset($context['history']) ? $context['history'] : [];
        $response = $this->callChatAPI($query, $systemPrompt, $conversationHistory);

        if ($response['error']) {
            return $response;
        }

        $aiText = $response['data']['response'];
        $jsonMatch = [];
        if (preg_match('/\{[^{}]*"action"[^{}]*\}/s', $aiText, $jsonMatch)) {
            $previewData = json_decode($jsonMatch[0], true);
            if ($previewData && isset($previewData['action']) && $previewData['action'] === 'create-shop') {
                return [
                    'error' => false,
                    'action' => 'create-shop',
                    'preview' => $previewData['preview'] ?? [],
                    'message' => $aiText,
                    'requires_confirmation' => true
                ];
            }
        }
        
        return [
            'error' => false,
            'action' => 'chat',
            'message' => $aiText
        ];
    }
    
    /**
     * Create product - extract data from user query
     */
    public function createProduct($query, $userId, $context = []) {
        $systemPrompt = "You are helping a seller create a product on Mubbi. Extract the following information from the user's message: business_id (required), category_id, name, price, quantity, description, optional shop_id (array). Respond ONLY with valid JSON in this format: {\"action\":\"create-product\",\"preview\":{\"business_id\":\"BUS-123\",\"category_id\":\"CAT-123\",\"name\":\"Product Name\",\"price\":\"5000\",\"quantity\":\"10\",\"description\":\"Product description\",\"shop_id\":[]}}. If required fields are missing, ask the user for them.";
        
        $conversationHistory = isset($context['history']) ? $context['history'] : [];
        $response = $this->callChatAPI($query, $systemPrompt, $conversationHistory);

        if ($response['error']) {
            return $response;
        }

        $aiText = $response['data']['response'];
        $jsonMatch = [];
        if (preg_match('/\{[^{}]*"action"[^{}]*\}/s', $aiText, $jsonMatch)) {
            $previewData = json_decode($jsonMatch[0], true);
            if ($previewData && isset($previewData['action']) && $previewData['action'] === 'create-product') {
                return [
                    'error' => false,
                    'action' => 'create-product',
                    'preview' => $previewData['preview'] ?? [],
                    'message' => $aiText,
                    'requires_confirmation' => true
                ];
            }
        }
        
        return [
            'error' => false,
            'action' => 'chat',
            'message' => $aiText
        ];
    }
    
    /**
     * Setup payment - extract data from user query
     */
    public function setupPayment($query, $userId, $context = []) {
        $systemPrompt = "You are helping a seller setup payment information on Mubbi. Extract the following information from the user's message: type (bank or mobile), account_name, bank (bank name), account_number. Respond ONLY with valid JSON in this format: {\"action\":\"setup-payment\",\"preview\":{\"type\":\"bank\",\"account_name\":\"John Doe\",\"bank\":\"Access Bank\",\"account_number\":\"1234567890\"}}. If required fields are missing, ask the user for them.";
        
        $conversationHistory = isset($context['history']) ? $context['history'] : [];
        $response = $this->callChatAPI($query, $systemPrompt, $conversationHistory);

        if ($response['error']) {
            return $response;
        }

        $aiText = $response['data']['response'];
        $jsonMatch = [];
        if (preg_match('/\{[^{}]*"action"[^{}]*\}/s', $aiText, $jsonMatch)) {
            $previewData = json_decode($jsonMatch[0], true);
            if ($previewData && isset($previewData['action']) && $previewData['action'] === 'setup-payment') {
                return [
                    'error' => false,
                    'action' => 'setup-payment',
                    'preview' => $previewData['preview'] ?? [],
                    'message' => $aiText,
                    'requires_confirmation' => true
                ];
            }
        }
        
        return [
            'error' => false,
            'action' => 'chat',
            'message' => $aiText
        ];
    }
    
    /**
     * Generate product insights: which products to focus on, poor performers, and buyer visibility recommendations.
     * Supports two schemas: (1) products linked to business via tbl_product_shop (no business column on tbl_product),
     * (2) tbl_product has business or business_id column. tbl_shop uses business or business_id.
     */
    public function generateProductInsights($userId, $businessId, $productId = null, $timeframe = 'month') {
        $products = [];
        $shopList = [];

        foreach (['via_product_shop', 'business_id', 'business'] as $mode) {
            try {
                if ($mode === 'via_product_shop') {
                    if ($productId) {
                        $res = $this->sqlSelect(
                            'SELECT p.* FROM tbl_product p INNER JOIN tbl_product_shop ps ON p.product = ps.product WHERE p.product = ? AND ps.business = ? AND ps.status IN (1,2) AND p.status IN (1,2)',
                            'ss', $productId, $businessId
                        );
                    } else {
                        $res = $this->sqlSelect(
                            'SELECT p.* FROM tbl_product p INNER JOIN tbl_product_shop ps ON p.product = ps.product WHERE ps.business = ? AND ps.status IN (1,2) AND p.status IN (1,2) ORDER BY p.created DESC LIMIT 50',
                            's', $businessId
                        );
                    }
                } else {
                    $col = $mode;
                    if ($productId) {
                        $res = $this->sqlSelect("SELECT * FROM tbl_product WHERE product = ? AND {$col} = ?", 'ss', $productId, $businessId);
                    } else {
                        $res = $this->sqlSelect("SELECT * FROM tbl_product WHERE {$col} = ? ORDER BY created DESC LIMIT 50", 's', $businessId);
                    }
                }
                if ($res && $res->num_rows > 0) {
                    while ($row = $res->fetch_assoc()) {
                        $products[] = $row;
                    }
                }
                break;
            } catch (\Throwable $e) {
                if ($mode === 'business') {
                    throw $e;
                }
            }
        }

        foreach (['business', 'business_id'] as $shopCol) {
            try {
                $shopRes = $this->sqlSelect("SELECT shop FROM tbl_shop WHERE {$shopCol} = ?", 's', $businessId);
                if ($shopRes && $shopRes->num_rows > 0) {
                    while ($r = $shopRes->fetch_assoc()) {
                        $shopList[] = $this->connect()->real_escape_string($r['shop']);
                    }
                }
                break;
            } catch (\Throwable $e) {
                if ($shopCol === 'business_id') {
                    break;
                }
            }
        }

        if (empty($products)) {
            return [
                'error' => true,
                'message' => 'No products found',
                'code' => 'NO_PRODUCTS'
            ];
        }
        $timeframeSeconds = $timeframe === 'week' ? 604800 : ($timeframe === 'month' ? 2592000 : 7776000);
        $startTime = time() - $timeframeSeconds;
        $orders = [];
        $ordersPerProduct = [];
        if (!empty($shopList)) {
            $shopIds = "'" . implode("','", $shopList) . "'";
            $orderResult = $this->connect()->query("SELECT order_id FROM tbl_order WHERE shop IN ($shopIds) AND created >= $startTime");
            if ($orderResult && $orderResult->num_rows > 0) {
                while ($row = $orderResult->fetch_assoc()) {
                    $orders[] = $row;
                }
            }
            if (count($orders) > 0) {
                $orderIds = array_map(function ($o) {
                    return $this->connect()->real_escape_string($o['order_id']);
                }, $orders);
                $orderIdsStr = "'" . implode("','", $orderIds) . "'";
                $ociRes = @$this->connect()->query("SELECT c.product, COUNT(*) as cnt FROM tbl_order_cart_item oci JOIN tbl_cart c ON oci.cart = c.id WHERE oci.order_id IN ($orderIdsStr) GROUP BY c.product");
                if ($ociRes && $ociRes->num_rows > 0) {
                    while ($r = $ociRes->fetch_assoc()) {
                        $ordersPerProduct[$r['product']] = (int) $r['cnt'];
                    }
                }
            }
        }
        $productSummary = [];
        foreach (array_slice($products, 0, 15) as $p) {
            $pid = $p['product'] ?? '';
            $productSummary[] = [
                'product' => $pid,
                'name' => $p['name'] ?? '',
                'price' => $p['price'] ?? '',
                'quantity' => $p['quantity'] ?? 0,
                'orders_in_period' => $ordersPerProduct[$pid] ?? 0
            ];
        }
        $contextData = [
            'products' => $productSummary,
            'orders_count' => count($orders),
            'timeframe' => $timeframe
        ];
        $prompt = "You are helping a Mubbi merchant understand their product performance and how to get more buyers. ";
        $prompt .= "Analyze the following products and sales data (timeframe: last " . $timeframe . "). ";
        $prompt .= "Respond in plain, friendly language only: no JSON, no code, no raw data structures. Write as if you are talking to the seller in a short report.\n\n";
        $prompt .= "Cover these points in clear paragraphs or short bullet points:\n";
        $prompt .= "1) Which products they should focus on or that have potential (if any).\n";
        $prompt .= "2) Which products are doing poorly or have very low sales—list the product names in a readable way.\n";
        $prompt .= "3) Practical recommendations to get more buyers: better titles, images, descriptions, categories, and pricing—explain each in one or two sentences.\n\n";
        $prompt .= "Data:\n" . json_encode($contextData);
        $response = $this->processQuery($prompt, ['history' => []], 'seller');
        if ($response['error']) {
            return $response;
        }
        $rawInsights = $response['data']['response'] ?? '';
        $insights = $this->formatProductInsightsForUser($rawInsights);
        return [
            'error' => false,
            'action' => 'product-insights',
            'insights' => $insights,
            'timeframe' => $timeframe,
            'products_analyzed' => count($products),
            'orders_count' => count($orders)
        ];
    }

    /**
     * Ensure product insights are shown as readable text, not raw JSON/code.
     * If the model returned JSON, convert it to natural language.
     */
    private function formatProductInsightsForUser($text) {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return 'I couldn\'t generate insights this time. Try again in a moment.';
        }
        $decoded = @json_decode($trimmed, true);
        if (!is_array($decoded)) {
            return $trimmed;
        }
        $parts = [];
        if (!empty($decoded['insights'])) {
            $i = $decoded['insights'];
            if (!empty($i['very_poorly_performing']) && is_array($i['very_poorly_performing'])) {
                $parts[] = 'Products that need the most attention: ' . implode(', ', $i['very_poorly_performing']) . '.';
            }
            if (!empty($i['underperforming_fixable']) && is_array($i['underperforming_fixable'])) {
                $parts[] = 'Products with room to improve: ' . implode(', ', $i['underperforming_fixable']) . '.';
            }
            if (!empty($i['high_potential']) && is_array($i['high_potential'])) {
                $parts[] = 'Products with good potential: ' . implode(', ', $i['high_potential']) . '.';
            }
        }
        if (!empty($decoded['recommendations']) && is_array($decoded['recommendations'])) {
            $parts[] = "\n\nRecommendations:\n";
            foreach ($decoded['recommendations'] as $key => $value) {
                if (is_string($value) && $value !== '') {
                    $label = ucfirst(str_replace('_', ' ', $key));
                    $parts[] = '• ' . $label . ': ' . trim($value);
                }
            }
        }
        return $parts ? implode("\n", $parts) : $trimmed;
    }
    
    /**
     * Save conversation
     */
    public function saveConversation($conversationId, $userId, $title = null, $context = null) {
        try {
            $contextJson = $context ? json_encode($context) : null;
            $currentTime = time();
            
            // Check if conversation exists using sqlSelect
            $existing = $this->sqlSelect(
                'SELECT * FROM tbl_ai_conversations WHERE conversation_id = ?',
                's',
                $conversationId
            );
            
            if ($existing && $existing->num_rows > 0) {
                // Update existing
                $this->sqlUpdate(
                    'UPDATE tbl_ai_conversations SET title = ?, context = ?, updated = ? WHERE conversation_id = ?',
                    'ssis',
                    $title,
                    $contextJson,
                    $currentTime,
                    $conversationId
                );
            } else {
                // Create new
                $this->sqlInsert(
                    'INSERT INTO tbl_ai_conversations (conversation_id, user_id, title, context, created, updated) VALUES (?, ?, ?, ?, ?, ?)',
                    'ssssii',
                    $conversationId,
                    $userId,
                    $title,
                    $contextJson,
                    $currentTime,
                    $currentTime
                );
            }
            
            return true;
        } catch (Exception $e) {
            // Log error but don't fail - conversation saving is not critical
            $logsDir = dirname(__DIR__) . '/../logs';
            if (!is_dir($logsDir)) {
                @mkdir($logsDir, 0755, true);
            }
            $logFile = $logsDir . '/ai_assistant_' . date('Y-m-d') . '.log';
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[{$timestamp}] Error saving conversation: {$e->getMessage()} | Conversation ID: {$conversationId}" . PHP_EOL;
            @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
            error_log('Error saving conversation: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Save message
     */
    public function saveMessage($conversationId, $role, $content, $metadata = null) {
        try {
            $messageId = 'MSG-' . str_shuffle(rand(11111111111, 99999999999));
            $metadataJson = $metadata ? json_encode($metadata) : null;
            $currentTime = time();
            
            $this->sqlInsert(
                'INSERT INTO tbl_ai_messages (message_id, conversation_id, role, content, metadata, created) VALUES (?, ?, ?, ?, ?, ?)',
                'sssssi',
                $messageId,
                $conversationId,
                $role,
                $content,
                $metadataJson,
                $currentTime
            );
            
            return $messageId;
        } catch (Exception $e) {
            // Log error but don't fail - message saving is not critical
            $logsDir = dirname(__DIR__) . '/../logs';
            if (!is_dir($logsDir)) {
                @mkdir($logsDir, 0755, true);
            }
            $logFile = $logsDir . '/ai_assistant_' . date('Y-m-d') . '.log';
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[{$timestamp}] Error saving message: {$e->getMessage()} | Conversation ID: {$conversationId}" . PHP_EOL;
            @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
            error_log('Error saving message: ' . $e->getMessage());
            return 'MSG-ERROR';
        }
    }
    
    /**
     * Get conversation history
     */
    public function getConversationHistory($conversationId, $limit = 50) {
        try {
            $result = $this->sqlSelect(
                'SELECT * FROM tbl_ai_messages WHERE conversation_id = ? ORDER BY created ASC LIMIT ?',
                'si',
                $conversationId,
                $limit
            );
            
            $messages = [];
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $messages[] = [
                        'role' => $row['role'],
                        'content' => $row['content'],
                        'metadata' => $row['metadata'] ? json_decode($row['metadata'], true) : null,
                        'created' => (int)$row['created']
                    ];
                }
            }
            
            return $messages;
        } catch (Exception $e) {
            // Log error but return empty array - conversation history is not critical
            $logsDir = dirname(__DIR__) . '/../logs';
            if (!is_dir($logsDir)) {
                @mkdir($logsDir, 0755, true);
            }
            $logFile = $logsDir . '/ai_assistant_' . date('Y-m-d') . '.log';
            $timestamp = date('Y-m-d H:i:s');
            $logMessage = "[{$timestamp}] Error getting conversation history: {$e->getMessage()} | Conversation ID: {$conversationId}" . PHP_EOL;
            @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
            error_log('Error getting conversation history: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get user conversations
     */
    public function getUserConversations($userId, $limit = 20) {
        $result = $this->sqlSelect(
            'SELECT * FROM tbl_ai_conversations WHERE user_id = ? ORDER BY updated DESC LIMIT ?',
            'si',
            $userId,
            $limit
        );
        
        $conversations = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $conversations[] = [
                    'conversation_id' => $row['conversation_id'],
                    'title' => $row['title'],
                    'updated' => (int)$row['updated'],
                    'created' => (int)$row['created']
                ];
            }
        }
        
        return $conversations;
    }
    
    /**
     * Generate cache key
     */
    private function generateCacheKey($query, $context) {
        $data = $query . json_encode($context);
        return md5($data);
    }
    
    /**
     * Get cached response
     */
    private function getCachedResponse($cacheKey) {
        try {
            $result = $this->sqlSelect(
                'SELECT response FROM tbl_ai_cache WHERE cache_key = ? AND expires_at > ?',
                'si',
                $cacheKey,
                time()
            );
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                // Update hit count
                try {
                    $this->connect()->query(
                        "UPDATE tbl_ai_cache SET hit_count = hit_count + 1 WHERE cache_key = '$cacheKey'"
                    );
                } catch (Exception $e) {
                    // Ignore update errors
                }
                return json_decode($row['response'], true);
            }
        } catch (Exception $e) {
            // Table doesn't exist or other error - just return false (no cache)
            error_log('Cache read error (table may not exist): ' . $e->getMessage());
        }
        
        return false;
    }
    
    /**
     * Cache response
     */
    private function cacheResponse($cacheKey, $response) {
        try {
            $expiresAt = time() + $this->cacheTTL;
            $responseJson = json_encode($response);
            
            // Check if cache entry exists using sqlSelect
            $result = $this->sqlSelect(
                'SELECT * FROM tbl_ai_cache WHERE cache_key = ?',
                's',
                $cacheKey
            );
            
            if ($result && $result->num_rows > 0) {
                $this->sqlUpdate(
                    'UPDATE tbl_ai_cache SET response = ?, expires_at = ? WHERE cache_key = ?',
                    'sis',
                    $responseJson,
                    $expiresAt,
                    $cacheKey
                );
            } else {
                $this->sqlInsert(
                    'INSERT INTO tbl_ai_cache (cache_key, response, created, expires_at, hit_count) VALUES (?, ?, ?, ?, ?)',
                    'ssiii',
                    $cacheKey,
                    $responseJson,
                    time(),
                    $expiresAt,
                    0
                );
            }
        } catch (Exception $e) {
            // Table doesn't exist or other error - just skip caching (not critical)
            error_log('Cache write error (table may not exist): ' . $e->getMessage());
        }
    }

    /**
     * Mubbi-Seller v2 chat: account context, task actions (JSON), insights, or plain text.
     */
    public function processMerchantChatV2($query, $context, $userId, $accountContext = '') {
        $conversationHistory = isset($context['history']) ? $context['history'] : [];
        $userBusinesses = $this->getUserBusinessesForContext($userId);
        $systemPrompt = $this->getMerchantChatV2SystemPrompt($userBusinesses, $accountContext);
        $response = $this->callChatAPI($query, $systemPrompt, $conversationHistory);
        if ($response['error']) {
            return $response;
        }
        $aiText = trim($response['data']['response'] ?? '');
        if ($aiText === '') {
            return ['error' => false, 'action' => 'chat', 'message' => 'I didn\'t get that. Could you rephrase?'];
        }
        $parsed = $this->parseMerchantChatResponse($aiText);
        if ($parsed['type'] === 'product-insights') {
            return ['error' => false, 'action' => 'product-insights-marker', 'message' => $aiText];
        }
        if ($parsed['type'] === 'task' && isset($parsed['action'], $parsed['preview'])) {
            $action = $parsed['action'];
            if ($action === 'create-shop') {
                $action = 'add-location';
            }
            return [
                'error' => false,
                'action' => $action,
                'preview' => $parsed['preview'],
                'message' => $this->formatActionPreviewMessage($action, $parsed['preview']),
                'requires_confirmation' => true,
            ];
        }
        return ['error' => false, 'action' => 'chat', 'message' => $aiText];
    }

    private function getMerchantChatV2SystemPrompt(array $userBusinesses, $accountContext) {
        $businessContext = '';
        if (!empty($userBusinesses)) {
            $parts = [];
            foreach ($userBusinesses as $b) {
                $parts[] = $b['business'] . ' (' . $b['name'] . ')';
            }
            $businessContext = "User's businesses: " . implode('; ', $parts) . ".\n";
        } else {
            $businessContext = "User has no businesses yet.\n";
        }
        $ctx = trim((string) $accountContext);
        $accountBlock = $ctx !== '' ? "\n--- Account data (use for accurate answers and task previews) ---\n" . $ctx . "\n---\n" : '';
        $rules = defined('AI_MERCHANT_CHAT_RULES') ? AI_MERCHANT_CHAT_RULES : '';
        return "You are a helpful business assistant for Mubbi merchants using the Mubbi Seller app. "
            . "You can answer questions AND perform account tasks (locations, products, business profile, bank details) when asked.\n"
            . $businessContext
            . $accountBlock
            . "\n"
            . $rules;
    }

    /**
     * Business-level insights for v2 (dashboard-style).
     */
    public function generateBusinessInsights($userId, $businessId, $accountContext = '') {
        $prompt = "You are helping a Mubbi merchant understand how their business is doing and how to improve visibility and sales. ";
        $prompt .= "Use ONLY the account data below. Respond in plain, friendly language: short paragraphs or bullet points. No JSON.\n\n";
        $prompt .= "Cover: (1) overall performance, (2) strengths, (3) areas to improve, (4) practical tips for more buyers (titles, photos, pricing, reviews).\n\n";
        $prompt .= "Account data:\n" . $accountContext;
        $response = $this->processQuery($prompt, ['history' => []], 'seller');
        if ($response['error']) {
            return $response;
        }
        $insights = trim($response['data']['response'] ?? '');
        if ($insights === '') {
            $insights = 'I couldn\'t generate insights this time. Try again in a moment.';
        }
        return [
            'error' => false,
            'action' => 'business-insights',
            'insights' => $insights,
            'message' => $insights,
        ];
    }

    /**
     * Suggest a seller reply to a review.
     */
    public function suggestReviewReply($reviewText, $rating, $targetName, $targetType = 'business') {
        $rating = (int) $rating;
        $reviewText = trim((string) $reviewText);
        $targetName = trim((string) $targetName);
        $prompt = "You are helping a Mubbi seller write a professional reply to a customer review. ";
        $prompt .= "Target: {$targetType} \"{$targetName}\". Rating: {$rating}/5. Review: \"{$reviewText}\". ";
        $prompt .= "Write a concise, warm reply (max 500 characters). Use Nigerian English tone. ";
        $prompt .= "Thank the customer; address concerns if rating is low; do not promise refunds or discounts unless implied. ";
        $prompt .= "Output ONLY the reply text, no quotes or labels.";
        $response = $this->processQuery($prompt, ['history' => []], 'seller');
        if ($response['error']) {
            return $response;
        }
        $reply = trim($response['data']['response'] ?? '');
        if (mb_strlen($reply) > 1000) {
            $reply = mb_substr($reply, 0, 1000);
        }
        return [
            'error' => false,
            'suggested_reply' => $reply,
            'message' => $reply,
        ];
    }

    /**
     * Last message preview for conversation list.
     */
    public function getConversationPreview($conversationId, $maxLen = 80) {
        try {
            $result = $this->sqlSelect(
                'SELECT content, role FROM tbl_ai_messages WHERE conversation_id = ? ORDER BY created DESC LIMIT 1',
                's',
                $conversationId
            );
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $text = trim((string) ($row['content'] ?? ''));
                if (mb_strlen($text) > $maxLen) {
                    $text = mb_substr($text, 0, $maxLen) . '…';
                }
                return $text;
            }
        } catch (\Throwable $e) {
            // ignore
        }
        return '';
    }

    /**
     * Conversations with preview for list UI.
     */
    public function getUserConversationsWithPreview($userId, $limit = 30) {
        $list = $this->getUserConversations($userId, $limit);
        foreach ($list as &$c) {
            $c['preview'] = $this->getConversationPreview($c['conversation_id']);
        }
        unset($c);
        return $list;
    }
}

