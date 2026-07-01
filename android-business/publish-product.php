<?php
require_once '../asset/php/Auth.php';

// Initialize Auth instance
$auth = new Auth();

try {
    // Check if required parameters are provided
    if (!isset($_POST['product_id']) || !isset($_POST['user_id']) || !isset($_POST['action'])) {
        throw new Exception('Missing required parameters');
    }

    // Sanitize input
    $product_id = $auth->XSS(trim($_POST['product_id']));
    $user_id = $auth->XSS(trim($_POST['user_id']));
    $action = $auth->XSS(trim($_POST['action']));

    // Validate action
    if (!in_array($action, ['publish', 'unpublish'])) {
        throw new Exception('Invalid action. Use "publish" or "unpublish"');
    }

    // Check if product exists and belongs to user
    $product = $auth->getData(false, 'tbl_product', [
        'product' => $product_id,
        'user' => $user_id
    ]);

    if (!$product) {
        throw new Exception('Product not found or access denied');
    }

    // Check subscription for unpublish action
    if ($action === 'unpublish') {
        // Get user's active subscription
        $subscription_query = $auth->connect()->query("SELECT us.*, sp.plan_name, sp.unpublish_access 
            FROM tbl_user_subscriptions us 
            INNER JOIN tbl_subscription_plans sp ON us.plan_id = sp.plan_id 
            WHERE us.user_id = '$user_id' AND us.status = 1 
            ORDER BY us.created_at DESC 
            LIMIT 1");
        
        $has_unpublish_access = false;
        
        if($subscription_query && $subscription_query->num_rows > 0) {
            $subscription = $subscription_query->fetch_assoc();
            // Check if subscription is still valid
            $is_valid = true;
            if($subscription['end_date'] !== null && $subscription['end_date'] < time()) {
                $is_valid = false;
            }
            
            if($is_valid && $subscription['unpublish_access'] == 1) {
                $has_unpublish_access = true;
            }
        } else {
            // No subscription found, check default Starter plan
            $starter_plan = $auth->getData(false, 'tbl_subscription_plans', array('plan_id' => 'PLAN-STARTER'));
            if($starter_plan && $starter_plan['unpublish_access'] == 1) {
                $has_unpublish_access = true;
            }
        }
        
        if(!$has_unpublish_access) {
            throw new Exception('Unpublish access is not available on the Starter plan. Please upgrade to continue.');
        }
    }

    // Set status based on action (1 = published, 2 = unpublished)
    $new_status = ($action === 'publish') ? 1 : 2;
    
    // Update the product status using Auth's sqlUpdate method
    $query = "UPDATE tbl_product SET status = ?, updated = ? WHERE product = ?";
    $result = $auth->sqlUpdate($query, 'iis', $new_status, time(), $product_id);
    
    if ($result === false) {
        throw new Exception('Failed to update product status');
    }

    $action_text = ($action === 'publish') ? 'published' : 'unpublished';
    $response = [
        'error' => false,
        'status' => 'success',
        'message' => "Product was successfully $action_text"
    ];

} catch (Exception $e) {
    $response = [
        'error' => true,
        'status' => 'error',
        'message' => $e->getMessage()
    ];
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
