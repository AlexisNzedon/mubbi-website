<?php
require_once __DIR__ . '/api_bootstrap.php';

$uploadDir = dirname(__DIR__) . '/asset/img/business/';
$tempDir = $uploadDir . 'temp/';
$allowed = ['image/jpeg', 'image/png', 'image/webp'];
$maxSize = 5 * 1024 * 1024;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Invalid method']);
    exit;
}
if (!isset($_POST['user_id']) || !isset($_FILES['image'])) {
    echo json_encode(['error' => true, 'message' => 'Missing user_id or image']);
    exit;
}

$userId = $auth->XSS($_POST['user_id']);
$bizId = trim($auth->XSS($_POST['biz_id'] ?? $_POST['business'] ?? ''));
$file = $_FILES['image'];
if ($file['error'] !== UPLOAD_ERR_OK || !in_array($file['type'], $allowed, true) || $file['size'] > $maxSize) {
    echo json_encode(['error' => true, 'message' => 'Invalid file']);
    exit;
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) ?: 'jpg';
$filename = ($bizId === '' ? 'temp_' . $userId . '_' : $bizId . '_') . time() . '.' . $ext;

if ($bizId === '') {
    if (!is_dir($tempDir)) {
        mkdir($tempDir, 0777, true);
    }
    $target = $tempDir . $filename;
} else {
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    $target = $uploadDir . $filename;
}

if (!move_uploaded_file($file['tmp_name'], $target)) {
    echo json_encode(['error' => true, 'message' => 'Upload failed']);
    exit;
}

if ($bizId !== '') {
    $auth->sqlUpdate('UPDATE tbl_business SET logo=?,updated=? WHERE business=? AND user=?', 'siss', $filename, time(), $bizId, $userId);
}

echo json_encode([
    'error' => false,
    'message' => 'Uploaded',
    'filename' => $filename,
    'temp_logo_key' => $bizId === '' ? $filename : null,
    'logo_url' => $auth->generate_url('asset/img/business/' . ($bizId === '' ? 'temp/' : '') . $filename),
]);
