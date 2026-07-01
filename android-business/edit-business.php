<?php
require_once '../asset/php/Auth.php';

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

// Required fields
$required = ['bizId', 'name', 'phone'];
$missing = [];

foreach ($required as $field) {
    if (empty($_POST[$field])) {
        $missing[] = $field;
    }
}

if (!empty($missing)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required fields',
        'missing_fields' => $missing
    ]);
    exit;
}

// Get and sanitize input
$biz_id = $auth->XSS($_POST['bizId']);
$name = $auth->XSS($_POST['name']);
$phone = $auth->XSS($_POST['phone']);
$phone2 = isset($_POST['phone2']) ? $auth->XSS($_POST['phone2']) : '';
$email = isset($_POST['email']) ? $auth->XSS($_POST['email']) : '';
$desc = isset($_POST['desc']) ? $auth->XSS($_POST['desc']) : '';
$add_to_cart = isset($_POST['add_to_cart']) ? 0 : 1;

// Validate business name
if(!preg_match("/^[a-zA-Z0-9:._ -]*$/",$name) || strlen($name)<3){
    echo json_encode(['status' => 'error', 'message' => 'Check business name field: Too small OR contain invalid characters.']);
    exit;
}

// Validate phone
if(!preg_match("/^[0-9 ]*$/",$phone) || strlen($phone)<11){
    echo json_encode(['status' => 'error', 'message' => 'Check phone field: Only numbers are allowed.']);
    exit;
}

// Validate additional phone if provided
if(!empty($phone2) && !preg_match("/^[0-9 ]*$/",$phone2)){
    echo json_encode(['status' => 'error', 'message' => 'Check phone field: Only numbers are allowed.']);
    exit;
}

// Validate email if provided
if(!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Check email field: Enter a valid e-mail address']);
    exit;
}

try {
    // Get user ID
    $user_id = $_POST['userId'];
    if (!$user_id) {
        throw new Exception('User not authenticated');
    }
    
    // Check if business exists and belongs to user
    $business = $auth->sqlSelect('SELECT * FROM tbl_business WHERE business = ? AND user = ?', 'ss', $biz_id, $user_id);
    if (!$business || $business->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Business not found or access denied']);
        exit;
    }
    
    // Generate new slug if name has changed
    $current_business = $business->fetch_assoc();
    $slug = $current_business['slug'];
    
    if (strtolower($current_business['name']) !== strtolower($name)) {
        $slug = strtolower(str_replace(' ', '-', $name));
        
        // Check if new slug is already taken by another business
        $check_slug = $auth->sqlSelect('SELECT business FROM tbl_business WHERE slug = ? AND business != ?', 'ss', $slug, $biz_id);
        if ($check_slug && $check_slug->num_rows > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Business name is already taken']);
            exit;
        }
    }
    
    // Update business
    $query = "UPDATE tbl_business SET name = ?, phone = ?, phone2 = ?, email = ?, slug = ?, description = ?, cart = ?, updated = ? WHERE business = ?";
    $result = $auth->sqlUpdate($query, 'ssssssiis', 
        $name, $phone, $phone2, $email, $slug, $desc, $add_to_cart, time(), $biz_id
    );
    
    if ($result === false) {
        throw new Exception('Failed to update business');
    }
    
    // Return success response
    echo json_encode([
        'status' => 'success',
        'message' => 'Business was successfully updated',
        'data' => [
            'business_id' => $biz_id,
            'slug' => $slug
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to update business: ' . $e->getMessage()
    ]);
}
