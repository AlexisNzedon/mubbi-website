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

// Get and sanitize input
$business_id = isset($_POST['business_id']) ? $auth->XSS($_POST['business_id']) : '';
$slug = isset($_POST['slug']) ? strtolower(trim($auth->XSS($_POST['slug']))) : '';

// Validate required fields
if (empty($business_id) || empty($slug)) {
    echo json_encode([
        'error' => true,
        'message' => 'Both business ID and slug are required.'
    ]);
    exit;
}

// Validate slug format (alphanumeric, dashes, and underscores only)
if (!preg_match('/^[a-z0-9_-]+$/', $slug)) {
    echo json_encode([
        'error' => true,
        'message' => 'Slug can only contain lowercase letters, numbers, dashes, and underscores.'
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
    
    // Check if the slug is already taken by another business
    $existing = $auth->sqlSelect('SELECT business FROM tbl_business WHERE slug = ? AND business != ?', 'ss', $slug, $business_id);
    if ($existing && $existing->num_rows > 0) {
        echo json_encode([
            'error' => true,
            'message' => 'Slug is already in use by another business.'
        ]);
        exit;
    }
    
    // Update the business slug
    $query = "UPDATE tbl_business SET slug = ?, updated = ? WHERE business = ?";
    $result = $auth->sqlUpdate($query, 'sis', $slug, time(), $business_id);
    
    if ($result === false) {
        throw new Exception('Failed to update business slug in database');
    }
    
    // Return success response
    echo json_encode([
        'error' => false,
        'message' => 'Business slug updated successfully'
    ]);
    
} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'error' => true,
        'message' => 'Failed to update business slug: ' . $e->getMessage()
    ]);
}
