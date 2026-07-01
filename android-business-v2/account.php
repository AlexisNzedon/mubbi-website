<?php
require_once __DIR__ . '/api_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Method not allowed']);
    exit;
}

$type = $_POST['type'] ?? $_POST['action'] ?? '';
$userId = $auth->XSS($_POST['user_id'] ?? '');

if ($type === 'update' || $type === 'profile') {
    $fname = $auth->XSS($_POST['firstname'] ?? $_POST['first_name'] ?? '');
    $lname = $auth->XSS($_POST['lastname'] ?? $_POST['last_name'] ?? '');
    $phone = $auth->XSS($_POST['phone'] ?? '');
    $ok = $auth->sqlUpdate(
        'UPDATE tbl_user SET first_name=?,last_name=?,phone=? WHERE unique_id=?',
        'ssss',
        $fname,
        $lname,
        $phone,
        $userId
    );
    echo json_encode(['error' => $ok === -1, 'msg' => $ok === -1 ? 'Update failed' : 'Profile updated']);
    exit;
}

if ($type === 'password') {
    $user = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
    $old = $_POST['old_pass'] ?? '';
    $new = $_POST['new_pass'] ?? '';
    if (!password_verify($old, $user['password'])) {
        echo json_encode(['error' => true, 'msg' => 'Current password incorrect']);
        exit;
    }
    $hashed = password_hash($new, PASSWORD_DEFAULT);
    $ok = $auth->sqlUpdate('UPDATE tbl_user SET password=? WHERE unique_id=?', 'ss', $hashed, $userId);
    echo json_encode(['error' => $ok === -1, 'msg' => $ok === -1 ? 'Failed' : 'Password changed']);
    exit;
}

if ($type === 'closeAccount' || $type === 'delete-account') {
    $password = $_POST['password'] ?? '';
    $user = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
    if ($user === false || !password_verify($password, $user['password'])) {
        echo json_encode(['error' => true, 'msg' => 'Invalid password.']);
        exit;
    }
    $ok = $auth->sqlUpdate('UPDATE tbl_user SET account_status=2 WHERE unique_id=?', 's', $userId);
    echo json_encode(['error' => $ok === -1, 'msg' => $ok === -1 ? 'Failed to close account.' : 'Account closed successfully.']);
    exit;
}

if ($type === 'upload-profile') {
    $targetDir = dirname(__DIR__) . '/asset/img/user/';
    if (!isset($_FILES['image']) || $_FILES['image']['error'] != 0) {
        echo json_encode(['error' => true, 'msg' => 'No image uploaded.']);
        exit;
    }
    $file = $_FILES['image'];
    if ($file['size'] > 5100000) {
        echo json_encode(['error' => true, 'msg' => 'File too large (max 5MB).']);
        exit;
    }
    $allowedTypes = ['png', 'jpg', 'jpeg', 'webp'];
    $fileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileType, $allowedTypes, true)) {
        echo json_encode(['error' => true, 'msg' => 'Only JPG, PNG or WEBP allowed.']);
        exit;
    }
    $user = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
    if ($user === false) {
        echo json_encode(['error' => true, 'msg' => 'User not found.']);
        exit;
    }
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }
    $fileName = 'profile_' . time() . '.' . $fileType;
    if (!move_uploaded_file($file['tmp_name'], $targetDir . $fileName)) {
        echo json_encode(['error' => true, 'msg' => 'Upload failed.']);
        exit;
    }
    $ok = $auth->sqlUpdate('UPDATE tbl_user SET photo=? WHERE unique_id=?', 'ss', $fileName, $userId);
    if ($ok === -1) {
        @unlink($targetDir . $fileName);
        echo json_encode(['error' => true, 'msg' => 'Database update failed.']);
        exit;
    }
    if (!empty($user['photo']) && $user['photo'] !== 'avatar.webp' && file_exists($targetDir . $user['photo'])) {
        @unlink($targetDir . $user['photo']);
    }
    echo json_encode([
        'error' => false,
        'msg' => 'Profile photo updated',
        'photo_url' => $auth->generate_url('asset/img/user/' . $fileName),
    ]);
    exit;
}

if ($type === 'remove-profile-image') {
    $user = $auth->getData(false, 'tbl_user', ['unique_id' => $userId]);
    if ($user === false) {
        echo json_encode(['error' => true, 'msg' => 'User not found.']);
        exit;
    }
    $targetDir = dirname(__DIR__) . '/asset/img/user/';
    $ok = $auth->sqlUpdate('UPDATE tbl_user SET photo=? WHERE unique_id=?', 'ss', 'avatar.webp', $userId);
    if ($ok !== -1 && !empty($user['photo']) && $user['photo'] !== 'avatar.webp') {
        $old = $targetDir . $user['photo'];
        if (file_exists($old)) {
            @unlink($old);
        }
    }
    echo json_encode([
        'error' => false,
        'msg' => 'Photo removed',
        'photo_url' => $auth->generate_url('asset/img/user/avatar.webp'),
    ]);
    exit;
}

echo json_encode(['error' => true, 'msg' => 'Unknown type']);
