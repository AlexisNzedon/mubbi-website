<?php
require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

$userId = $auth->XSS($_POST['user_id'] ?? '');
if ($userId === '') {
    echo json_encode(['error' => true, 'message' => 'user_id required']);
    exit;
}

$helpers = new MerchantHelpers($auth, $setting);
$status = $helpers->setupStatus($userId);
echo json_encode(array_merge(['error' => false], $status));
