<?php
require_once '../asset/php/Auth.php';

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

// Required fields
$required = ['name', 'phone'];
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
    // Generate business ID and slug
    $business_id = 'BUS-'.str_shuffle(rand(11111111111,99999999999));
    $slug = strtolower(str_replace(' ', '-', $name));
    
    // Check if business name/slug already exists
    $check_name = $auth->sqlSelect('SELECT business FROM tbl_business WHERE slug=?', 's', $slug);
    if ($check_name && $check_name->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Business name taken, please use another name']);
        exit;
    }
    
    // Get user ID
    $user_id = $_POST['userId'];
    if (!$user_id) {
        throw new Exception('User not authenticated'.$user_id);
    }
    
    // Check subscription limits for businesses
    $subscription_query = $auth->connect()->query("SELECT us.*, sp.num_businesses, sp.plan_name
        FROM tbl_user_subscriptions us 
        INNER JOIN tbl_subscription_plans sp ON us.plan_id = sp.plan_id 
        WHERE us.user_id = '$user_id' AND us.status = 1 
        AND (us.end_date IS NULL OR us.end_date > UNIX_TIMESTAMP())
        ORDER BY us.created_at DESC 
        LIMIT 1");
    
    $num_businesses_allowed = 1; // Default to Starter plan limit
    $plan_name = 'Starter';
    if($subscription_query && $subscription_query->num_rows > 0) {
        $subscription = $subscription_query->fetch_assoc();
        $num_businesses_allowed = (int)$subscription['num_businesses'];
        $plan_name = $subscription['plan_name'];
    } else {
        // No active subscription, get Starter plan limit
        $starter_plan = $auth->getData(false, 'tbl_subscription_plans', array('plan_id' => 'PLAN-STARTER'));
        if($starter_plan) {
            $num_businesses_allowed = (int)$starter_plan['num_businesses'];
            $plan_name = $starter_plan['plan_name'];
        }
    }
    
    // Count existing businesses for this user
    $existing_businesses = $auth->connect()->query("SELECT COUNT(*) as count FROM tbl_business WHERE user = '$user_id' AND status != 3");
    $business_count = 0;
    if($existing_businesses && $existing_businesses->num_rows > 0) {
        $row = $existing_businesses->fetch_assoc();
        $business_count = (int)$row['count'];
    }
    
    // Check app version - if provided, enforce restrictions for version code >= 2 (or your threshold)
    $app_version_code = isset($_POST['app_version_code']) ? intval($_POST['app_version_code']) : 0;
    $enforce_restrictions = ($app_version_code >= 2); // Adjust threshold as needed
    
    // Check if user has reached the limit (999999 means unlimited)
    if($num_businesses_allowed < 999999 && $business_count >= $num_businesses_allowed) {
        $error_message = "You have reached your $plan_name plan limit of $num_businesses_allowed business(es). ";
        $error_message .= "Please upgrade your subscription plan to create more businesses. Visit Subscription Plans in your account settings.";
        
        if($enforce_restrictions) {
            // Newer app versions: Strict enforcement
            echo json_encode([
                'status' => 'error',
                'message' => $error_message,
                'limit_reached' => true,
                'current_count' => $business_count,
                'limit' => $num_businesses_allowed,
                'plan_name' => $plan_name
            ]);
            exit;
        } else {
            // Older app versions: Show warning but allow creation (graceful degradation)
            // Log this for monitoring
            error_log("Subscription limit warning - User: $user_id, Businesses: $business_count/$num_businesses_allowed, Plan: $plan_name, App Version: $app_version_code");
        }
    }
    
    // Create business
    $sql = $auth->sqlInsert('INSERT INTO tbl_business(business,user,name,phone,phone2,email,slug,description,cart,status,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', 
        'ssssssssiiii', 
        $business_id, $user_id, $name, $phone, $phone2, $email, $slug, $desc, $add_to_cart, 1, time(), time()
    );
    
    if ($sql === -1) {
        throw new Exception('Failed to create business');
    }
    
    // Attach temp logo if provided (logo was uploaded first)
    $temp_logo_key = isset($_POST['temp_logo_key']) ? trim($auth->XSS($_POST['temp_logo_key'])) : '';
    if ($temp_logo_key !== '' && preg_match('/^temp_[a-zA-Z0-9_\-]+\.[a-z0-9]+$/', $temp_logo_key)) {
        $temp_dir = '../asset/img/business/temp/';
        $final_dir = '../asset/img/business/';
        $temp_path = $temp_dir . $temp_logo_key;
        if (file_exists($temp_path)) {
            $ext = strtolower(pathinfo($temp_logo_key, PATHINFO_EXTENSION));
            $new_filename = 'business_' . $business_id . '_' . time() . '.' . $ext;
            $final_path = $final_dir . $new_filename;
            if (rename($temp_path, $final_path)) {
                $auth->sqlUpdate('UPDATE tbl_business SET logo=? WHERE business=?', 'ss', $new_filename, $business_id);
            }
        }
    }
    
    // Prepare response
    $success_message = 'Business was successfully created';
    
    // Add warning to message for older app versions if limit was reached
    if(!$enforce_restrictions && $num_businesses_allowed < 999999 && $business_count >= $num_businesses_allowed) {
        $success_message .= '. ' . $error_message;
    }
    
    $response = [
        'status' => 'success',
        'message' => $success_message,
        'data' => [
            'business_id' => $business_id,
            'slug' => $slug
        ]
    ];
    
    // Add warning as separate field for newer app versions that can handle it
    if(!$enforce_restrictions && $num_businesses_allowed < 999999 && $business_count >= $num_businesses_allowed) {
        $response['warning'] = $error_message;
        $response['limit_info'] = [
            'current_count' => $business_count + 1, // +1 because we just created one
            'limit' => $num_businesses_allowed,
            'plan_name' => $plan_name
        ];
    }
    
    // Return success response
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to create business: ' . $e->getMessage()
    ]);
}