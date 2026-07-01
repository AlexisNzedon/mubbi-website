<?php
require_once '../asset/php/Auth.php';
header('Content-Type: application/json');

// Configuration
$upload_dir = '../asset/img/business/';
$temp_upload_dir = '../asset/img/business/temp/';
$allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
$max_size = 5 * 1024 * 1024; // 5MB

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Invalid request method']);
    exit;
}

// user_id is always required
if (!isset($_POST['user_id'])) {
    echo json_encode(['error' => true, 'message' => 'Missing user_id']);
    exit;
}

$user_id = $auth->XSS($_POST['user_id']);
$biz_id = isset($_POST['biz_id']) ? trim($auth->XSS($_POST['biz_id'])) : '';

// Check if file was uploaded
if (!isset($_FILES['image'])) {
    echo json_encode(['error' => true, 'message' => 'No file uploaded']);
    exit;
}

// Get file information
$image = $_FILES['image'];
$filename = $image['name'];
$filetype = $image['type'];
$filesize = $image['size'];
$temp_path = $image['tmp_name'];
$error = $image['error'];

// Validate file
if ($error !== UPLOAD_ERR_OK) {
    echo json_encode(['error' => true, 'message' => 'File upload failed']);
    exit;
}

if (!in_array($filetype, $allowed_types)) {
    echo json_encode(['error' => true, 'message' => 'Invalid file type']);
    exit;
}

if ($filesize > $max_size) {
    echo json_encode(['error' => true, 'message' => 'File too large (max 5MB)']);
    exit;
}

$timestamp = time();
$extension = pathinfo($filename, PATHINFO_EXTENSION);
if (empty($extension) || !preg_match('/^[a-z0-9]+$/i', $extension)) {
    $extension = 'jpg';
}
$extension = strtolower($extension);

// --- Temp upload (logo first, before business exists): no biz_id ---
if ($biz_id === '') {
    if (!file_exists($temp_upload_dir)) {
        mkdir($temp_upload_dir, 0777, true);
    }
    $temp_filename = 'temp_' . $user_id . '_' . $timestamp . '.' . $extension;
    $target_path = $temp_upload_dir . $temp_filename;
    if (move_uploaded_file($temp_path, $target_path)) {
        echo json_encode([
            'error' => false,
            'message' => 'Logo uploaded',
            'temp_logo_key' => $temp_filename
        ]);
    } else {
        echo json_encode(['error' => true, 'message' => 'Failed to save file']);
    }
    exit;
}

// --- Existing business logo update: biz_id provided ---
$biz = $auth->getData(false, 'tbl_business', array('business' => $biz_id, 'user' => $user_id));
if (!$biz) {
    echo json_encode(['error' => true, 'message' => 'Unauthorized access']);
    exit;
}

if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$new_filename = "business_" . $biz_id . "_" . $timestamp . "." . $extension;
$target_path = $upload_dir . $new_filename;

if (move_uploaded_file($temp_path, $target_path)) {
    $update = $auth->sqlUpdate('UPDATE tbl_business SET logo=? WHERE business=?', 'ss', $new_filename, $biz_id);
    if ($update !== -1) {
        $base_url = "https://" . $_SERVER['HTTP_HOST'];
        $image_url = $base_url . "/uploads/business/" . $new_filename;
        echo json_encode([
            'error' => false,
            'message' => 'Image uploaded successfully',
            'image_url' => $image_url
        ]);
    } else {
        echo json_encode(['error' => true, 'message' => 'Failed to update business logo in database']);
    }
} else {
    echo json_encode(['error' => true, 'message' => 'Failed to move uploaded file']);
}
?>
