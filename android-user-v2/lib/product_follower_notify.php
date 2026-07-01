<?php
/**
 * Notify buyers who follow a shop when a new product is listed.
 */
require_once __DIR__ . '/FirebaseNotification.php';
require_once __DIR__ . '/NotificationManager.php';
require_once dirname(__DIR__) . '/follow_helpers.php';

/**
 * @param Auth $auth
 * @param array{
 *   business_id: string,
 *   product_id: string,
 *   product_name: string,
 *   product_slug?: string,
 *   business_slug?: string,
 *   price_display?: string,
 *   seller_user_id?: string
 * } $params
 */
function mubbi_notify_followers_new_product($auth, array $params) {
    $businessId = trim((string) ($params['business_id'] ?? ''));
    $productId = trim((string) ($params['product_id'] ?? ''));
    $productName = trim((string) ($params['product_name'] ?? ''));
    if ($businessId === '' || $productId === '' || $productName === '') {
        return;
    }

    $biz = $auth->getData(false, 'tbl_business', ['business' => $businessId]);
    if ($biz === false) {
        return;
    }
    $shopName = trim((string) ($biz['name'] ?? 'A shop you follow'));
    $businessSlug = trim((string) ($params['business_slug'] ?? $biz['slug'] ?? ''));
    $productSlug = trim((string) ($params['product_slug'] ?? ''));
    $priceDisplay = trim((string) ($params['price_display'] ?? ''));
    $sellerUserId = trim((string) ($params['seller_user_id'] ?? $biz['user'] ?? ''));

    $followers = follow_follower_user_ids($auth, $businessId);
    if (count($followers) === 0) {
        return;
    }

    $title = 'New at ' . $shopName;
    $body = $productName;
    if ($priceDisplay !== '') {
        $body .= ' · ' . $priceDisplay;
    }

    $fcmData = [
        'type' => 'followed_shop_product',
        'business_id' => $businessId,
        'product_id' => $productId,
        'business_slug' => $businessSlug,
        'product_slug' => $productSlug,
        'shop_name' => $shopName,
    ];

    $fcm = FirebaseNotification::forMarket();
    $notifManager = new NotificationManager();
    $inAppMessage = $shopName . ' added a new product: ' . $productName
        . ($priceDisplay !== '' ? ' (' . $priceDisplay . ')' : '') . '.';

    foreach ($followers as $followerId) {
        if ($followerId === $sellerUserId) {
            continue;
        }

        try {
            $notifManager->createInAppNotificationForUser(
                $followerId,
                $title,
                $inAppMessage,
                'followed_product',
                $sellerUserId !== '' ? $sellerUserId : 'SYSTEM'
            );
        } catch (Throwable $e) {
            error_log('followed product in-app notify failed user=' . $followerId . ': ' . $e->getMessage());
        }

        try {
            if (!$fcm->notifyFollowedShopNewProduct($followerId, $shopName, $productName, $priceDisplay, $fcmData)) {
                error_log('followed product FCM failed user=' . $followerId);
            }
        } catch (Throwable $e) {
            error_log('followed product FCM exception user=' . $followerId . ': ' . $e->getMessage());
        }

        if (!follow_user_wants_shop_offer_email($auth, $followerId)) {
            continue;
        }
        $user = $auth->getData(false, 'tbl_user', ['unique_id' => $followerId]);
        if ($user === false) {
            continue;
        }
        $email = trim((string) ($user['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }
        if (!method_exists($auth, '_followed_shop_new_product_email')) {
            continue;
        }
        try {
            if (!$auth->_followed_shop_new_product_email([
                'user_email' => $email,
                'firstname' => trim((string) ($user['first_name'] ?? '')),
                'shop_name' => $shopName,
                'product_name' => $productName,
                'price_display' => $priceDisplay,
                'product_id' => $productId,
                'business_slug' => $businessSlug,
                'product_slug' => $productSlug,
            ])) {
                error_log('followed product email failed user=' . $followerId);
            }
        } catch (Throwable $e) {
            error_log('followed product email exception user=' . $followerId . ': ' . $e->getMessage());
        }
    }
}
