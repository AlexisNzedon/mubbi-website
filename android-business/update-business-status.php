<?php
require_once '../asset/php/Auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'message' => 'Invalid request method']);
    exit;
}

// Check required parameters
if (!isset($_POST['user_id']) || !isset($_POST['business_id']) || !isset($_POST['status'])) {
    echo json_encode(['error' => true, 'message' => 'Missing required parameters']);
    exit;
}

// XSS protection
$user_id = $auth->XSS($_POST['user_id']);
$biz_id = $auth->XSS($_POST['business_id']);
$status = $auth->XSS($_POST['status']);

// Validate status
$valid_statuses = [0, 1, 2]; // 0: inactive, 1: active, 2: pending
if (!in_array($status, $valid_statuses)) {
    echo json_encode(['error' => true, 'message' => 'Invalid status value']);
    exit;
}

// Verify business ownership
$biz = $auth->getData(false, 'tbl_business', array('business' => $biz_id, 'user' => $user_id));
if (!$biz) {
    echo json_encode(['error' => true, 'message' => 'Unauthorized access']);
    exit;
}

// Update business status
$update = $auth->sqlUpdate('UPDATE tbl_business SET status=?, updated=? WHERE business=?', 'iss', $status, time(), $biz_id);

if ($update !== -1) {
    echo json_encode([
        'error' => false,
        'message' => 'Business status updated successfully',
        'status' => $status
    ]);
} else {
    echo json_encode(['error' => true, 'message' => 'Failed to update business status']);
}
?>