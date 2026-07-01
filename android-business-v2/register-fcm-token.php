<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once dirname(__DIR__) . '/android-user-v2/lib/fcm_register.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

$userId = $auth->XSS($_POST['user_id'] ?? '');
$fcmToken = trim($_POST['fcm_token'] ?? $_POST['token'] ?? '');
$deviceType = $auth->XSS($_POST['device_type'] ?? 'android_merchant');

if ($userId === '' || $fcmToken === '') {
    echo json_encode(['error' => true, 'message' => 'user_id and fcm_token required']);
    exit;
}

$hadRows = $auth->sqlSelect(
    'SELECT id FROM tbl_fcm_tokens WHERE user_id=? AND device_type=? LIMIT 1',
    'ss',
    $userId,
    $deviceType
);
$existed = $hadRows && $hadRows->num_rows > 0;

$ok = mubbi_register_fcm_token($auth, $userId, $fcmToken, $deviceType);

echo json_encode([
    'error' => !$ok,
    'message' => $ok ? 'Registered' : 'Failed to register token',
    'action' => $existed ? 'updated' : 'created',
]);
