<?php
/**
 * Firebase Cloud Messaging Helper Class
 * 
 * This class handles sending push notifications via Firebase Cloud Messaging (FCM)
 * 
 * Usage Example:
 * 
 * require_once 'FirebaseNotification.php';
 * $fcm = new FirebaseNotification();
 * 
 * // Send to single user
 * $fcm->sendToUser($user_id, "New Order", "You have a new order!", array('type'=>'new_order', 'order_id'=>'123'));
 * 
 * // Send to multiple users
 * $fcm->sendToMultipleUsers(array('user1', 'user2'), "Payment Received", "Payment confirmed!");
 * 
 * // Send to specific tokens
 * $fcm->sendToTokens(array('token1', 'token2'), "Update", "New update available");
 */

class FirebaseNotification {
    
    private $projectId;
    private $projectKey;
    private $serviceAccountPath;
    private $auth;
    private $accessToken = null;
    private $tokenExpiry = 0;
    
    /**
     * @param string $project 'market' = buyer app (mubbi-market), 'merchant' = merchant app (mubbi-merchant)
     */
    public function __construct($project = 'market') {
        global $auth;
        $this->auth = $auth;

        $this->projectKey = $project === 'merchant' ? 'merchant' : 'market';
        if ($this->projectKey === 'merchant') {
            $this->projectId = 'mubbi-merchant';
            $this->serviceAccountPath = __DIR__ . '/firebase-service-account-merchant.json';
        } else {
            $this->projectId = 'mubbi-market';
            $this->serviceAccountPath = __DIR__ . '/firebase-service-account.json';
        }
    }

    /** @return FirebaseNotification */
    public static function forMerchant() {
        return new self('merchant');
    }

    /** @return FirebaseNotification */
    public static function forMarket() {
        return new self('market');
    }

    private function merchantSenderReady() {
        if (!is_readable($this->serviceAccountPath)) {
            error_log('FirebaseNotification: missing service account at ' . $this->serviceAccountPath);
            return false;
        }
        return true;
    }
    
    /**
     * Send notification to a single user by user_id
     * @param string|null $app_type Optional: 'android_user' (buyer app) or 'android_merchant' (merchant app) to target only that app's tokens
     */
    public function sendToUser($user_id, $title, $body, $data = array(), $app_type = null) {
        if ($app_type === 'android_merchant' && $this->projectKey === 'market') {
            $merchant = self::forMerchant();
            if (!$merchant->merchantSenderReady()) {
                return false;
            }
            return $merchant->sendToUser($user_id, $title, $body, $data, 'android_merchant');
        }

        $tokens = $this->getUserTokens($user_id, $app_type);
        
        if (empty($tokens)) {
            return false;
        }
        
        return $this->sendToTokens($tokens, $title, $body, $data);
    }
    
    /**
     * Send notification to multiple users
     */
    public function sendToMultipleUsers($user_ids, $title, $body, $data = array()) {
        $tokens = array();
        
        foreach ($user_ids as $user_id) {
            $userTokens = $this->getUserTokens($user_id);
            if (!empty($userTokens)) {
                $tokens = array_merge($tokens, $userTokens);
            }
        }
        
        if (empty($tokens)) {
            error_log("FirebaseNotification: No FCM tokens found for users");
            return false;
        }
        
        // Remove duplicates
        $tokens = array_unique($tokens);
        
        return $this->sendToTokens($tokens, $title, $body, $data);
    }
    
    /**
     * Send notification to specific FCM tokens using FCM v1 API
     */
    public function sendToTokens($tokens, $title, $body, $data = array()) {
        if (empty($tokens)) {
            return false;
        }
        
        // Ensure tokens is an array
        if (!is_array($tokens)) {
            $tokens = array($tokens);
        }
        
        // Get OAuth access token
        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            return false;
        }
        
        // FCM v1 API sends to one token at a time
        $successCount = 0;
        $failCount = 0;
        
        foreach ($tokens as $token) {
            $result = $this->sendToSingleToken($token, $title, $body, $data, $accessToken);
            if ($result) {
                $successCount++;
            } else {
                $failCount++;
            }
        }

        if ($failCount > 0 && $successCount === 0) {
            error_log("FirebaseNotification: all {$failCount} token(s) failed project={$this->projectId}");
        }
        
        return $successCount > 0;
    }
    
    /**
     * Send notification to a single FCM token using FCM v1 API
     */
    private function sendToSingleToken($token, $title, $body, $data, $accessToken) {
        $url = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";
        $channelId = $this->projectKey === 'merchant' ? 'mubbi_merchant_messages' : 'mubbi_market_messages';
        
        // Add title and body to data payload for better handling
        $data['title'] = $title;
        $data['body'] = $body;
        
        // Ensure all data values are strings (FCM v1 requirement)
        foreach ($data as $key => $value) {
            if (!is_string($value)) {
                $data[$key] = (string)$value;
            }
        }
        
        // FCM v1 message format
        $message = array(
            'message' => array(
                'token' => $token,
                'notification' => array(
                    'title' => $title,
                    'body' => $body
                ),
                'data' => $data,
                'android' => array(
                    'priority' => 'high',
                    'notification' => array(
                        'sound' => 'default',
                        'default_sound' => true,
                        'channel_id' => $channelId
                    )
                )
            )
        );
        
        $headers = array(
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json'
        );
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
        
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode != 200) {
            error_log("FirebaseNotification FCM HTTP {$httpCode} project={$this->projectId}: " . substr((string) $result, 0, 500));
            return false;
        }
        return true;
    }
    
    /**
     * Get OAuth 2.0 access token for FCM v1 API
     */
    private function getAccessToken() {
        // Check if we have a valid cached token
        if ($this->accessToken && time() < $this->tokenExpiry) {
            return $this->accessToken;
        }
        
        // Check if service account file exists
        if (!file_exists($this->serviceAccountPath)) {
            return false;
        }
        
        // Load service account
        $serviceAccount = json_decode(file_get_contents($this->serviceAccountPath), true);
        if (!$serviceAccount) {
            return false;
        }
        
        // Create JWT
        $now = time();
        $expiry = $now + 3600; // Token valid for 1 hour
        
        $header = array(
            'alg' => 'RS256',
            'typ' => 'JWT'
        );
        
        $payload = array(
            'iss' => $serviceAccount['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $expiry
        );
        
        $segments = array();
        $segments[] = $this->base64UrlEncode(json_encode($header));
        $segments[] = $this->base64UrlEncode(json_encode($payload));
        $signing_input = implode('.', $segments);
        
        $signature = '';
        openssl_sign($signing_input, $signature, $serviceAccount['private_key'], 'SHA256');
        $segments[] = $this->base64UrlEncode($signature);
        
        $jwt = implode('.', $segments);
        
        // Exchange JWT for access token
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array(
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt
        )));
        
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode == 200) {
            $response = json_decode($result, true);
            if (isset($response['access_token'])) {
                $this->accessToken = $response['access_token'];
                $this->tokenExpiry = $now + 3000; // Cache for 50 minutes
                return $this->accessToken;
            }
        }
        
        return false;
    }
    
    /**
     * Base64 URL encode
     */
    private function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    /**
     * Get FCM tokens for a user, filtered by target app (android_user vs android_merchant).
     * Same user_id may have up to two rows (Market + Merchant); never mix types when sending.
     *
     * @param string $user_id User unique_id
     * @param string|null $app_type android_merchant | android_user
     */
    private function getUserTokens($user_id, $app_type = null) {
        $tokens = array();
        $canonical = 'android_user';
        if ($app_type === 'android_merchant') {
            $canonical = 'android_merchant';
        } elseif ($app_type === 'android_user') {
            $canonical = 'android_user';
        } elseif ($app_type !== null && $app_type !== '') {
            if (in_array($app_type, ['merchant'], true)) {
                $canonical = 'android_merchant';
            } else {
                $canonical = 'android_user';
            }
        }

        if ($app_type !== null && $app_type !== '') {
            $res = $this->auth->sqlSelect(
                'SELECT fcm_token FROM tbl_fcm_tokens WHERE user_id=? AND device_type=? LIMIT 1',
                'ss',
                $user_id,
                $canonical
            );
        } else {
            $res = $this->auth->sqlSelect(
                "SELECT fcm_token FROM tbl_fcm_tokens WHERE user_id=? AND device_type IN ('android_user','android_merchant')",
                's',
                $user_id
            );
        }

        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                $t = trim((string) ($row['fcm_token'] ?? ''));
                if ($t !== '') {
                    $tokens[] = $t;
                }
            }
        }

        $tokens = array_values(array_unique($tokens));

        if (count($tokens) > 1) {
            error_log("FirebaseNotification: duplicate token rows for user_id={$user_id} app_type=" . ($app_type ?? 'all') . ' — run migrations/012_fcm_tokens_unique.sql');
        }

        if (empty($tokens) && $app_type !== null && $app_type !== '') {
            error_log("FirebaseNotification: no tokens for user_id={$user_id} app_type={$app_type}");
        }

        return $tokens;
    }
    
    /**
     * Notify merchant about new order
     */
    public function notifyNewOrder($merchant_id, $order_id, $customer_name, $amount) {
        $title = "🛍️ New Order Received!";
        $body = "Order #" . $order_id . " from " . $customer_name . " - " . $amount;
        $data = array(
            'type' => 'new_order',
            'order_id' => $order_id,
            'customer_name' => $customer_name
        );

        $merchant = self::forMerchant();
        if (!$merchant->merchantSenderReady()) {
            return false;
        }
        return $merchant->sendToUser($merchant_id, $title, $body, $data, 'android_merchant');
    }
    
    /**
     * Notify merchant about payment received
     */
    public function notifyPaymentReceived($merchant_id, $order_id, $customer_name, $amount) {
        $title = "💰 Payment Received!";
        $body = "Payment of " . $amount . " received for Order #" . $order_id . " from " . $customer_name;
        $data = array(
            'type' => 'payment_received',
            'order_id' => $order_id,
            'customer_name' => $customer_name
        );

        $merchant = self::forMerchant();
        if (!$merchant->merchantSenderReady()) {
            return false;
        }
        return $merchant->sendToUser($merchant_id, $title, $body, $data, 'android_merchant');
    }
    
    /**
     * Notify recipient about new chat message (buyer or merchant)
     *
     * @param string $recipient_user_id User unique_id to receive the notification (buyer or merchant)
     * @param string $sender_name Display name of who sent the message
     * @param string $message_preview Short preview of the message
     * @param array $data Optional: chat_id, chat_type ('chat'|'dispute'), biz_name, etc. for opening the chat
     * @param string|null $recipient_app_type 'android_merchant' when notifying merchant, 'android_user' when notifying buyer (so notification goes to correct app)
     */
    /**
     * Notify a buyer that a followed shop listed a new product.
     */
    public function notifyFollowedShopNewProduct($recipient_user_id, $shop_name, $product_name, $price_display = '', $data = array()) {
        $shop = trim((string) $shop_name);
        $product = trim((string) $product_name);
        $title = $shop !== '' ? 'New at ' . $shop : 'New product from a shop you follow';
        $body = $product !== '' ? $product : 'Tap to view';
        $price = trim((string) $price_display);
        if ($price !== '') {
            $body .= ' · ' . $price;
        }
        $data['type'] = 'followed_shop_product';
        if ($shop !== '') {
            $data['shop_name'] = $shop;
        }
        return $this->sendToUser($recipient_user_id, $title, $body, $data, 'android_user');
    }

    public function notifyChatMessage($recipient_user_id, $sender_name, $message_preview, $data = array(), $recipient_app_type = null) {
        $title = "New message from " . $sender_name;
        $body = strlen($message_preview) > 80 ? substr($message_preview, 0, 77) . '...' : $message_preview;
        $data['type'] = 'chat_message';
        $data['sender_name'] = $sender_name;
        // So the correct app shows the notification even if the same FCM token is registered for both apps
        if ($recipient_app_type !== null && $recipient_app_type !== '') {
            $data['target_app'] = $recipient_app_type;
        }
        if ($recipient_app_type === 'android_merchant') {
            $merchant = self::forMerchant();
            if (!$merchant->merchantSenderReady()) {
                return false;
            }
            return $merchant->sendToUser($recipient_user_id, $title, $body, $data, 'android_merchant');
        }
        return self::forMarket()->sendToUser($recipient_user_id, $title, $body, $data, $recipient_app_type);
    }

    /**
     * Notify customer about order update
     */
    public function notifyOrderUpdate($customer_id, $order_id, $status, $business_name) {
        $statusMessages = array(
            '0' => '📦 Your order has been placed',
            '1' => '✅ Your order has been confirmed',
            '2' => '🚚 Your order is out for delivery',
            '3' => '🎉 Your order has been delivered',
            '4' => '❌ Your order has been cancelled'
        );
        
        $title = isset($statusMessages[$status]) ? $statusMessages[$status] : "Order Update";
        $body = "Order #" . $order_id . " from " . $business_name;
        $data = array(
            'type' => 'order_update',
            'order_id' => $order_id,
            'status' => $status
        );
        
        return $this->sendToUser($customer_id, $title, $body, $data);
    }
}
