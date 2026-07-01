<?php
require_once __DIR__ . '/api_bootstrap.php';

$uploadDir = dirname(__DIR__) . '/asset/img/product/';
$allowed = ['image/jpeg', 'image/png', 'image/webp'];
$maxSize = 5 * 1024 * 1024;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['image'])) {
    echo json_encode(['error' => true, 'message' => 'Invalid request']);
    exit;
}

$userId = $auth->XSS($_POST['user_id'] ?? '');
$productId = $auth->XSS($_POST['product'] ?? $_POST['product_id'] ?? '');
$sortOrder = (int) ($_POST['sort_order'] ?? 0);
$file = $_FILES['image'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) ?: 'jpg';
$extOk = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
$mimeOk = in_array($file['type'], $allowed, true);
if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > $maxSize || (!$mimeOk && !$extOk)) {
    echo json_encode(['error' => true, 'message' => 'Invalid file']);
    exit;
}

$p = $auth->getData(false, 'tbl_product', ['product' => $productId, 'user' => $userId]);
if ($p === false) {
    echo json_encode(['error' => true, 'message' => 'Product not found']);
    exit;
}

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}
if ($ext === 'jpeg') {
    $ext = 'jpg';
}
$filename = $productId . '_' . time() . '.' . $ext;
$target = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $target)) {
    echo json_encode(['error' => true, 'message' => 'Upload failed']);
    exit;
}

$now = time();
$auth->sqlInsert(
    'INSERT INTO tbl_product_image(product,sort_order,file_name,created) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE file_name=VALUES(file_name)',
    'sisi',
    $productId,
    $sortOrder,
    $filename,
    $now
);
if ($sortOrder === 0) {
    $auth->sqlUpdate('UPDATE tbl_product SET cover_image=?,updated=? WHERE product=?', 'sis', $filename, $now, $productId);
}

echo json_encode([
    'error' => false,
    'file_name' => $filename,
    'url' => $auth->generate_url('asset/img/product/' . $filename),
]);
