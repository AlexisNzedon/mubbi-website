<?php
/**
 * Send a test push via FCM v1 (same stack as chat notifications).
 *
 * Local (WAMP): http://localhost/WAJUC/Mubbi-Web/android-user-v2/test-fcm.php?project=merchant&user_id=YOUR_UID
 * Production: only if TEST_FCM_KEY in config matches ?key=...
 *
 * Params:
 *   project = merchant | market  (default merchant)
 *   user_id = tbl_user.unique_id (looks up token in tbl_fcm_tokens)
 *   token   = raw FCM device token (skips DB lookup)
 *   key     = must match TEST_FCM_KEY when ENVIRONMENT is production
 */
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/lib/FirebaseNotification.php';

header('Content-Type: application/json; charset=utf-8');

$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    || str_contains($host, 'localhost');
$testKey = defined('TEST_FCM_KEY') ? (string) TEST_FCM_KEY : '';
if (defined('ENVIRONMENT') && ENVIRONMENT === 'production' && !$isLocal) {
    if ($testKey === '' || ($_GET['key'] ?? $_POST['key'] ?? '') !== $testKey) {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'error' => 'Forbidden. Set TEST_FCM_KEY in lib/config.php and pass the same value as ?key=',
            'example' => 'test-fcm.php?key=YOUR_KEY&project=merchant&token=FCM_TOKEN',
        ]);
        exit;
    }
}

$project = strtolower(trim($_GET['project'] ?? $_POST['project'] ?? 'merchant'));
$userId = trim($_GET['user_id'] ?? $_POST['user_id'] ?? '');
$rawToken = trim($_GET['token'] ?? $_POST['token'] ?? '');

if ($project !== 'merchant' && $project !== 'market') {
    echo json_encode(['ok' => false, 'error' => 'project must be merchant or market']);
    exit;
}

$fcm = $project === 'merchant' ? FirebaseNotification::forMerchant() : FirebaseNotification::forMarket();
$appType = $project === 'merchant' ? 'android_merchant' : 'android_user';

$title = 'Mubbi test notification';
$body = 'If you see this, FCM is working (' . $project . ').';
$data = [
    'type' => 'test',
    'chat_id' => '0',
    'chat_type' => 'chat',
];

$sent = false;
$detail = '';

if ($rawToken !== '') {
    $sent = $fcm->sendToTokens([$rawToken], $title, $body, $data);
    $detail = 'sent to raw token';
} elseif ($userId !== '') {
    $sent = $fcm->notifyChatMessage($userId, 'Mubbi Test', $body, array_merge($data, ['sender_name' => 'Mubbi Test']), $appType);
    $detail = "sent to user_id={$userId} app_type={$appType}";
} else {
    echo json_encode([
        'ok' => false,
        'error' => 'Provide user_id (unique_id) or token',
        'example_merchant' => 'test-fcm.php?project=merchant&user_id=UID-12345678901',
        'example_market' => 'test-fcm.php?project=market&user_id=UID-12345678901',
        'example_token' => 'test-fcm.php?project=merchant&token=YOUR_FCM_DEVICE_TOKEN',
    ]);
    exit;
}

echo json_encode([
    'ok' => $sent,
    'project' => $project,
    'detail' => $detail,
    'hint' => $sent
        ? 'Check the phone (allow notifications, app logged in). Background the app to see system tray.'
        : 'Failed — check PHP error log, service account JSON, and tbl_fcm_tokens for this user.',
]);
