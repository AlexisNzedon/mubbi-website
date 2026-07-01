<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/lib/fcm_register.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$fcmToken = trim($_POST['fcm_token'] ?? $_POST['token'] ?? '');
$userId = trim($_POST['user_id'] ?? '');
$deviceType = trim($_POST['device_type'] ?? 'android_user');
if ($deviceType === 'android') {
    $deviceType = 'android_user';
}

if ($fcmToken === '' || $userId === '') {
    echo json_encode(['success' => false, 'message' => 'FCM token and user ID are required']);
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
    'success' => $ok,
    'message' => $ok ? 'FCM token registered successfully' : 'Failed to register FCM token',
    'action' => $existed ? 'updated' : 'created',
]);
