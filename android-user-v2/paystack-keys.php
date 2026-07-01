<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/lib/PaystackKeys.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$keys = new PaystackKeys();
$result = $keys->getPublicKey();
echo json_encode($result);
exit;
