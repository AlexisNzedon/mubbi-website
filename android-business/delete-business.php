<?php
require_once '../asset/php/Auth.php';

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'error' => true,
        'message' => 'Method not allowed. Only POST method is accepted.'
    ]);
    exit;
}

// Get and validate input
$business_id = isset($_POST['biz_id']) ? $auth->XSS($_POST['biz_id']) : '';

// Validate required field
if (empty($business_id)) {
    echo json_encode([
        'error' => true,
        'message' => 'Business ID is required.'
    ]);
    exit;
}

try {
    // Get user ID from POST data
    $user_id = isset($_POST['userId']) ? $auth->XSS($_POST['userId']) : '';
    if (empty($user_id)) {
        throw new Exception('User not authenticated');
    }

    // Verify the business exists and belongs to the user
    $business = $auth->sqlSelect('SELECT * FROM tbl_business WHERE business = ? AND user = ?', 'ss', $business_id, $user_id);
    if (!$business || $business->num_rows === 0) {
        echo json_encode([
            'error' => true,
            'message' => 'Business not found or access denied.'
        ]);
        exit;
    }
    
    // Update the business status to 3 (soft delete)
    $query = "UPDATE tbl_business SET status = ?, updated = ? WHERE business = ?";
    $result = $auth->sqlUpdate($query, 'iis', 3, time(), $business_id);
    
    if ($result === false) {
        throw new Exception('Failed to delete business in database');
    }
    
    // Return success response
    echo json_encode([
        'error' => false,
        'message' => 'Business was successfully removed'
    ]);
    
} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'error' => true,
        'message' => 'Failed to delete business: ' . $e->getMessage()
    ]);
}
