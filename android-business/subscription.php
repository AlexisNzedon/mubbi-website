<?php
require_once '../asset/php/Auth.php';

// Initialize Auth instance
$auth = new Auth();

if($_SERVER['REQUEST_METHOD'] == "POST"){
    
    if($_POST['action'] == "get-plans"){
        try {
            // Get user_id if provided to check current subscription
            $user_id = isset($_POST['user_id']) ? $auth->XSS(trim($_POST['user_id'])) : null;
            $current_plan_id = null;
            $has_active_subscription = false;
            
            // Get user's current active subscription if user_id is provided
            if($user_id) {
                // Use the same query logic as get-user-subscription to ensure consistency
                $subscription_query = $auth->sqlSelect(
                    "SELECT plan_id, end_date FROM tbl_user_subscriptions 
                     WHERE user_id = ? AND status = 1 
                     ORDER BY created_at DESC LIMIT 1", 
                    's', 
                    $user_id
                );
                if($subscription_query && $subscription_query->num_rows > 0) {
                    $subscription = $subscription_query->fetch_assoc();
                    // Check if subscription is still valid (same logic as get-user-subscription)
                    $is_valid = true;
                    if($subscription['end_date'] !== null && $subscription['end_date'] < time()) {
                        $is_valid = false;
                    }
                    
                    if($is_valid) {
                        $current_plan_id = trim($subscription['plan_id']);
                        $has_active_subscription = true;
                    }
                }
            }
            
            // Get all active subscription plans ordered by display_order
            $plans_query = $auth->connect()->query("SELECT * FROM tbl_subscription_plans WHERE status = 1 ORDER BY display_order ASC, monthly_price ASC");
            
            // First pass: Find Basic plan (plan with monthly_price = 0, or first plan if none have price 0)
            $basic_plan_id = null;
            $all_plans = array();
            if($plans_query && $plans_query->num_rows > 0) {
                while($plan = $plans_query->fetch_assoc()) {
                    $all_plans[] = $plan;
                    // Identify Basic plan (first plan with monthly_price = 0)
                    if($basic_plan_id === null && (float)$plan['monthly_price'] == 0) {
                        $basic_plan_id = trim($plan['plan_id']);
                    }
                }
                // If no plan with price 0 found, use the first plan as Basic
                if($basic_plan_id === null && count($all_plans) > 0) {
                    $basic_plan_id = trim($all_plans[0]['plan_id']);
                }
            }
            
            // Second pass: Build plans array with current plan marking
            $plans = array();
            foreach($all_plans as $plan) {
                // Get discounts for this plan
                $discounts_query = $auth->connect()->query("SELECT * FROM tbl_subscription_discounts WHERE plan_id = '{$plan['plan_id']}' AND status = 1 ORDER BY duration_months ASC");
                $discounts = array();
                
                if($discounts_query && $discounts_query->num_rows > 0) {
                    while($discount = $discounts_query->fetch_assoc()) {
                        $discounts[] = array(
                            'duration_months' => (int)$discount['duration_months'],
                            'discount_percentage' => (float)$discount['discount_percentage'],
                            'discounted_price' => (float)$discount['discounted_price']
                        );
                    }
                }
                
                $plan_id_trimmed = trim($plan['plan_id']);
                
                // Determine if this is the current plan:
                // 1. If user has active subscription, mark that plan as current
                // 2. If no active subscription, mark Basic plan as current
                if($has_active_subscription) {
                    // Use case-insensitive comparison to handle any case mismatches
                    $is_current_plan = ($current_plan_id && strtolower($plan_id_trimmed) === strtolower($current_plan_id));
                } else {
                    // No active subscription - mark Basic plan as current
                    $is_current_plan = ($basic_plan_id && strtolower($plan_id_trimmed) === strtolower($basic_plan_id));
                }
                
                $plans[] = array(
                    'plan_id' => $plan['plan_id'],
                    'plan_name' => $plan['plan_name'],
                    'monthly_price' => (float)$plan['monthly_price'],
                    'is_current_plan' => $is_current_plan,
                    'contact_support_pricing' => isset($plan['contact_support_pricing']) ? (bool)$plan['contact_support_pricing'] : false,
                    'num_businesses' => (int)$plan['num_businesses'],
                    'num_shops' => (int)$plan['num_shops'],
                    'max_products' => (int)$plan['max_products'],
                    'unpublish_access' => (bool)$plan['unpublish_access'],
                    'video_upload' => (bool)$plan['video_upload'],
                    'ai_assistant_access' => isset($plan['ai_assistant_access']) ? (bool)$plan['ai_assistant_access'] : false,
                    'discounts' => $discounts
                );
            }
            
            echo json_encode(array(
                'error' => false,
                'plans' => $plans,
                'has_active_subscription' => $has_active_subscription
            ));
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => 'Failed to fetch subscription plans: ' . $e->getMessage()
            ));
        }
        exit();
    }
    
    if($_POST['action'] == "get-user-subscription"){
        try {
            if(!isset($_POST['user_id'])) {
                throw new Exception('User ID is required');
            }
            
            $user_id = $auth->XSS(trim($_POST['user_id']));
            
            // Get user's active subscription using prepared statement
            $subscription_query = $auth->sqlSelect("SELECT us.*, sp.plan_name, sp.monthly_price, sp.num_businesses, sp.num_shops, sp.max_products, sp.unpublish_access, sp.video_upload, sp.ai_assistant_access 
                FROM tbl_user_subscriptions us 
                INNER JOIN tbl_subscription_plans sp ON us.plan_id = sp.plan_id 
                WHERE us.user_id = ? AND us.status = 1 
                ORDER BY us.created_at DESC 
                LIMIT 1", 's', $user_id);
            
            if($subscription_query && $subscription_query->num_rows > 0) {
                $subscription = $subscription_query->fetch_assoc();
                
                // Check if subscription is still valid
                $is_valid = true;
                if($subscription['end_date'] !== null && $subscription['end_date'] < time()) {
                    $is_valid = false;
                }
                
                echo json_encode(array(
                    'error' => false,
                    'has_subscription' => true,
                    'subscription' => array(
                        'subscription_id' => $subscription['subscription_id'],
                        'plan_id' => $subscription['plan_id'],
                        'plan_name' => $subscription['plan_name'],
                        'duration_months' => (int)$subscription['duration_months'],
                        'original_price' => (float)$subscription['original_price'],
                        'discount_percentage' => (float)$subscription['discount_percentage'],
                        'final_price' => (float)$subscription['final_price'],
                        'start_date' => (int)$subscription['start_date'],
                        'end_date' => $subscription['end_date'] ? (int)$subscription['end_date'] : null,
                        'is_valid' => $is_valid,
                        'unpublish_access' => (bool)$subscription['unpublish_access'],
                        'video_upload' => (bool)$subscription['video_upload'],
                        'ai_assistant_access' => isset($subscription['ai_assistant_access']) ? (bool)$subscription['ai_assistant_access'] : false,
                        'num_businesses' => (int)$subscription['num_businesses'],
                        'num_shops' => (int)$subscription['num_shops'],
                        'max_products' => (int)$subscription['max_products']
                    )
                ));
            } else {
                // User has no subscription, default to plan with display_order = 1
                $default_plan_query = $auth->sqlSelect("SELECT * FROM tbl_subscription_plans WHERE display_order = 1 AND status = 1 ORDER BY monthly_price ASC LIMIT 1");
                
                if($default_plan_query && $default_plan_query->num_rows > 0) {
                    $default_plan = $default_plan_query->fetch_assoc();
                    
                    echo json_encode(array(
                        'error' => false,
                        'has_subscription' => false,
                        'subscription' => array(
                            'plan_id' => $default_plan['plan_id'],
                            'plan_name' => $default_plan['plan_name'],
                            'unpublish_access' => (bool)$default_plan['unpublish_access'],
                            'video_upload' => (bool)$default_plan['video_upload'],
                            'ai_assistant_access' => isset($default_plan['ai_assistant_access']) ? (bool)$default_plan['ai_assistant_access'] : false,
                            'num_businesses' => (int)$default_plan['num_businesses'],
                            'num_shops' => (int)$default_plan['num_shops'],
                            'max_products' => (int)$default_plan['max_products']
                        )
                    ));
                } else {
                    // If no plan with display_order = 1 found, try to get any active plan
                    $fallback_plan_query = $auth->sqlSelect("SELECT * FROM tbl_subscription_plans WHERE status = 1 ORDER BY display_order ASC, monthly_price ASC LIMIT 1");
                    
                    if($fallback_plan_query && $fallback_plan_query->num_rows > 0) {
                        $fallback_plan = $fallback_plan_query->fetch_assoc();
                        
                        echo json_encode(array(
                            'error' => false,
                            'has_subscription' => false,
                            'subscription' => array(
                                'plan_id' => $fallback_plan['plan_id'],
                                'plan_name' => $fallback_plan['plan_name'],
                                'unpublish_access' => (bool)$fallback_plan['unpublish_access'],
                                'video_upload' => (bool)$fallback_plan['video_upload'],
                                'ai_assistant_access' => isset($fallback_plan['ai_assistant_access']) ? (bool)$fallback_plan['ai_assistant_access'] : false,
                                'num_businesses' => (int)$fallback_plan['num_businesses'],
                                'num_shops' => (int)$fallback_plan['num_shops'],
                                'max_products' => (int)$fallback_plan['max_products']
                            )
                        ));
                    } else {
                        // If no plans found at all, return a default response
                        echo json_encode(array(
                            'error' => false,
                            'has_subscription' => false,
                            'subscription' => array(
                                'plan_id' => 'PLAN-STARTER',
                                'plan_name' => 'Starter',
                                'unpublish_access' => false,
                                'video_upload' => false,
                                'num_businesses' => 1,
                                'num_shops' => 1,
                                'max_products' => 10
                            )
                        ));
                    }
                }
            }
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => 'Failed to fetch user subscription: ' . $e->getMessage()
            ));
        }
        exit();
    }
    
    if($_POST['action'] == "calculate-price"){
        try {
            if(!isset($_POST['plan_id']) || !isset($_POST['duration_months'])) {
                throw new Exception('Plan ID and duration are required');
            }
            
            $plan_id = $auth->XSS(trim($_POST['plan_id']));
            $duration_months = intval($_POST['duration_months']);
            
            // Get plan details
            $plan = $auth->getData(false, 'tbl_subscription_plans', array('plan_id' => $plan_id));
            if(!$plan) {
                throw new Exception('Plan not found');
            }
            
            $monthly_price = floatval($plan['monthly_price']);
            $original_price = $monthly_price * $duration_months;
            
            // Check for discount
            $discount = $auth->getData(false, 'tbl_subscription_discounts', array(
                'plan_id' => $plan_id,
                'duration_months' => $duration_months
            ));
            
            $discount_percentage = 0.00;
            $final_price = $original_price;
            
            if($discount && $discount['status'] == 1) {
                $discount_percentage = floatval($discount['discount_percentage']);
                $final_price = floatval($discount['discounted_price']);
            }
            
            echo json_encode(array(
                'error' => false,
                'calculation' => array(
                    'monthly_price' => $monthly_price,
                    'duration_months' => $duration_months,
                    'original_price' => $original_price,
                    'discount_percentage' => $discount_percentage,
                    'discount_amount' => $original_price - $final_price,
                    'final_price' => $final_price
                )
            ));
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => 'Failed to calculate price: ' . $e->getMessage()
            ));
        }
        exit();
    }
    
    if($_POST['action'] == "get-subscription-history"){
        try {
            if(!isset($_POST['user_id'])) {
                throw new Exception('User ID is required');
            }
            
            $user_id = $auth->XSS(trim($_POST['user_id']));
            
            // Get all user subscriptions ordered by created_at DESC
            $subscriptions_query = $auth->sqlSelect(
                "SELECT us.*, sp.plan_name, sp.monthly_price 
                 FROM tbl_user_subscriptions us 
                 INNER JOIN tbl_subscription_plans sp ON us.plan_id = sp.plan_id 
                 WHERE us.user_id = ? 
                 ORDER BY us.created_at DESC", 
                's', 
                $user_id
            );
            
            $subscriptions = array();
            if($subscriptions_query && $subscriptions_query->num_rows > 0) {
                while($sub = $subscriptions_query->fetch_assoc()) {
                    // Calculate remaining days if subscription is active and has end_date
                    $remaining_days = null;
                    $is_active = false;
                    if($sub['status'] == 1) {
                        if($sub['end_date'] !== null) {
                            $current_time = time();
                            if($sub['end_date'] > $current_time) {
                                $remaining_days = ceil(($sub['end_date'] - $current_time) / (60 * 60 * 24));
                                $is_active = true;
                            } else {
                                $is_active = false;
                            }
                        } else {
                            // No end_date means unlimited
                            $is_active = true;
                            $remaining_days = null; // Unlimited
                        }
                    }
                    
                    $subscriptions[] = array(
                        'subscription_id' => $sub['subscription_id'],
                        'plan_id' => $sub['plan_id'],
                        'plan_name' => $sub['plan_name'],
                        'duration_months' => (int)$sub['duration_months'],
                        'original_price' => (float)$sub['original_price'],
                        'discount_percentage' => (float)$sub['discount_percentage'],
                        'final_price' => (float)$sub['final_price'],
                        'start_date' => (int)$sub['start_date'],
                        'end_date' => $sub['end_date'] ? (int)$sub['end_date'] : null,
                        'status' => (int)$sub['status'],
                        'is_active' => $is_active,
                        'remaining_days' => $remaining_days,
                        'created_at' => (int)$sub['created_at']
                    );
                }
            }
            
            echo json_encode(array(
                'error' => false,
                'subscriptions' => $subscriptions
            ));
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => 'Failed to fetch subscription history: ' . $e->getMessage()
            ));
        }
        exit();
    }
    
    if($_POST['action'] == "initialize-payment"){
        try {
            if(!isset($_POST['user_id']) || !isset($_POST['plan_id']) || !isset($_POST['duration_months']) || !isset($_POST['email'])) {
                throw new Exception('User ID, Plan ID, duration, and email are required');
            }
            
            $user_id = $auth->XSS(trim($_POST['user_id']));
            $plan_id = $auth->XSS(trim($_POST['plan_id']));
            $duration_months = intval($_POST['duration_months']);
            $email = $auth->XSS(trim($_POST['email']));
            
            // Verify user exists
            $user = $auth->getData(false, 'tbl_user', array('unique_id' => $user_id));
            if(!$user) {
                throw new Exception('User not found');
            }
            
            // Get plan details
            $plan = $auth->getData(false, 'tbl_subscription_plans', array('plan_id' => $plan_id));
            if(!$plan || $plan['status'] != 1) {
                throw new Exception('Plan not found or inactive');
            }
            
            // Calculate price
            $monthly_price = floatval($plan['monthly_price']);
            $original_price = $monthly_price * $duration_months;
            
            // Check for discount
            $discount = $auth->getData(false, 'tbl_subscription_discounts', array(
                'plan_id' => $plan_id,
                'duration_months' => $duration_months
            ));
            
            $discount_percentage = 0.00;
            $final_price = $original_price;
            
            if($discount && $discount['status'] == 1) {
                $discount_percentage = floatval($discount['discount_percentage']);
                $final_price = floatval($discount['discounted_price']);
            }
            
            // Validate minimum amount (Paystack minimum is 1 NGN = 100 kobo)
            $amount_kobo = (int)($final_price * 100);
            if ($amount_kobo < 100) {
                throw new Exception('Amount too small. Minimum amount is ₦1.00');
            }
            
            // Get Paystack secret key from PaystackKeys
            require_once('../project/assets/php/PaystackKeys.php');
            $paystackKeys = new PaystackKeys();
            $secretKeyResult = $paystackKeys->getSecretKey();
            $secret_key = $secretKeyResult['secret_key'];
            
            // Create transaction reference
            $reference = "SUB_" . $user_id . "_" . $plan_id . "_" . time();
            
            // Prepare data for Paystack with all available payment channels
            // Note: Available channels depend on your Paystack account settings
            // Visit https://dashboard.paystack.com/#/settings/preferences to enable channels
            $postdata = array(
                'email' => $email,
                'amount' => $amount_kobo,
                'reference' => $reference,
                'channels' => array('card', 'bank', 'ussd', 'bank_transfer', 'qr'),
                'metadata' => array(
                    'user_id' => $user_id,
                    'plan_id' => $plan_id,
                    'duration_months' => $duration_months,
                    'plan_name' => $plan['plan_name'],
                    'payment_for' => 'Subscription: ' . $plan['plan_name'] . ' (' . $duration_months . ' months)',
                    'custom_fields' => array(
                        array(
                            'display_name' => 'Plan',
                            'variable_name' => 'plan_name',
                            'value' => $plan['plan_name']
                        ),
                        array(
                            'display_name' => 'Duration',
                            'variable_name' => 'duration',
                            'value' => $duration_months . ' months'
                        )
                    )
                )
            );
            
            // Initialize cURL
            $curl = curl_init();
            
            curl_setopt_array($curl, array(
                CURLOPT_URL => "https://api.paystack.co/transaction/initialize",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => json_encode($postdata),
                CURLOPT_HTTPHEADER => array(
                    "Authorization: Bearer " . $secret_key,
                    "Cache-Control: no-cache",
                    "Content-Type: application/json",
                ),
            ));
            
            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);
            
            if ($err) {
                throw new Exception('cURL Error: ' . $err);
            }
            
            $result = json_decode($response, true);
            
            if($result && $result['status'] == true) {
                echo json_encode(array(
                    'error' => false,
                    'message' => 'Transaction initialized successfully',
                    'access_code' => $result['data']['access_code'],
                    'reference' => $result['data']['reference'],
                    'authorization_url' => $result['data']['authorization_url']
                ));
            } else {
                $error_message = 'Failed to initialize transaction';
                if ($result && isset($result['message'])) {
                    $error_message = $result['message'];
                }
                throw new Exception($error_message);
            }
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => 'Failed to initialize payment: ' . $e->getMessage()
            ));
        }
        exit();
    }
    
    if($_POST['action'] == "verify-payment"){
        try {
            if(!isset($_POST['reference'])) {
                throw new Exception('Payment reference is required');
            }
            
            $reference = $auth->XSS(trim($_POST['reference']));
            
            // Get Paystack secret key from PaystackKeys
            require_once('../project/assets/php/PaystackKeys.php');
            $paystackKeys = new PaystackKeys();
            $secretKeyResult = $paystackKeys->getSecretKey();
            $secret_key = $secretKeyResult['secret_key'];
            
            // Initialize cURL
            $curl = curl_init();
            
            curl_setopt_array($curl, array(
                CURLOPT_URL => "https://api.paystack.co/transaction/verify/" . $reference,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "GET",
                CURLOPT_HTTPHEADER => array(
                    "Authorization: Bearer " . $secret_key,
                    "Cache-Control: no-cache",
                ),
            ));
            
            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);
            
            if ($err) {
                throw new Exception('cURL Error: ' . $err);
            }
            
            $result = json_decode($response, true);
            
            if($result && $result['status'] == true && $result['data']['status'] == 'success') {
                // Payment verified successfully
                $metadata = $result['data']['metadata'];
                $user_id = $metadata['user_id'];
                $plan_id = $metadata['plan_id'];
                $duration_months = intval($metadata['duration_months']);
                
                // Get plan details
                $plan = $auth->getData(false, 'tbl_subscription_plans', array('plan_id' => $plan_id));
                if(!$plan) {
                    throw new Exception('Plan not found');
                }
                
                // Calculate price
                $monthly_price = floatval($plan['monthly_price']);
                $original_price = $monthly_price * $duration_months;
                
                // Check for discount
                $discount = $auth->getData(false, 'tbl_subscription_discounts', array(
                    'plan_id' => $plan_id,
                    'duration_months' => $duration_months
                ));
                
                $discount_percentage = 0.00;
                $final_price = $original_price;
                
                if($discount && $discount['status'] == 1) {
                    $discount_percentage = floatval($discount['discount_percentage']);
                    $final_price = floatval($discount['discounted_price']);
                }
                
                // Deactivate existing subscriptions
                $auth->connect()->query("UPDATE tbl_user_subscriptions SET status = 0 WHERE user_id = '$user_id' AND status = 1");
                
                // Create new subscription
                $subscription_id = 'SUB-' . rand(11111111111, 99999999999);
                $start_date = time();
                $end_date = $start_date + ($duration_months * 30 * 24 * 60 * 60); // Approximate months to seconds
                
                $sql = $auth->sqlInsert(
                    'INSERT INTO tbl_user_subscriptions(subscription_id, user_id, plan_id, duration_months, original_price, discount_percentage, final_price, status, start_date, end_date, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    'sssiidddiiii',
                    $subscription_id, $user_id, $plan_id, $duration_months, $original_price, $discount_percentage, $final_price, 1, $start_date, $end_date, time(), time()
                );
                
                if($sql === -1) {
                    throw new Exception('Failed to create subscription');
                }
                
                echo json_encode(array(
                    'error' => false,
                    'message' => 'Payment verified and subscription created successfully',
                    'subscription_id' => $subscription_id,
                    'reference' => $reference
                ));
            } else {
                throw new Exception('Payment verification failed');
            }
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => 'Failed to verify payment: ' . $e->getMessage()
            ));
        }
        exit();
    }
    
    if($_POST['action'] == "subscribe"){
        try {
            if(!isset($_POST['user_id']) || !isset($_POST['plan_id']) || !isset($_POST['duration_months'])) {
                throw new Exception('User ID, Plan ID, and duration are required');
            }
            
            $user_id = $auth->XSS(trim($_POST['user_id']));
            $plan_id = $auth->XSS(trim($_POST['plan_id']));
            $duration_months = intval($_POST['duration_months']);
            
            // Verify user exists
            $user = $auth->getData(false, 'tbl_user', array('unique_id' => $user_id));
            if(!$user) {
                throw new Exception('User not found');
            }
            
            // Get plan details
            $plan = $auth->getData(false, 'tbl_subscription_plans', array('plan_id' => $plan_id));
            if(!$plan || $plan['status'] != 1) {
                throw new Exception('Plan not found or inactive');
            }
            
            // Calculate price
            $monthly_price = floatval($plan['monthly_price']);
            $original_price = $monthly_price * $duration_months;
            
            // Check for discount
            $discount = $auth->getData(false, 'tbl_subscription_discounts', array(
                'plan_id' => $plan_id,
                'duration_months' => $duration_months
            ));
            
            $discount_percentage = 0.00;
            $final_price = $original_price;
            
            if($discount && $discount['status'] == 1) {
                $discount_percentage = floatval($discount['discount_percentage']);
                $final_price = floatval($discount['discounted_price']);
            }
            
            // Deactivate existing subscriptions
            $auth->connect()->query("UPDATE tbl_user_subscriptions SET status = 0 WHERE user_id = '$user_id' AND status = 1");
            
            // Create new subscription
            $subscription_id = 'SUB-' . rand(11111111111, 99999999999);
            $start_date = time();
            $end_date = $start_date + ($duration_months * 30 * 24 * 60 * 60); // Approximate months to seconds
            
            $sql = $auth->sqlInsert(
                'INSERT INTO tbl_user_subscriptions(subscription_id, user_id, plan_id, duration_months, original_price, discount_percentage, final_price, status, start_date, end_date, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'sssiidddiiiii',
                $subscription_id, $user_id, $plan_id, $duration_months, $original_price, $discount_percentage, $final_price, 1, $start_date, $end_date, time(), time()
            );
            
            if($sql === -1) {
                throw new Exception('Failed to create subscription');
            }
            
            echo json_encode(array(
                'error' => false,
                'message' => 'Subscription created successfully',
                'subscription_id' => $subscription_id
            ));
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => 'Failed to create subscription: ' . $e->getMessage()
            ));
        }
        exit();
    }
    
    // Invalid action
    echo json_encode(array(
        'error' => true,
        'message' => 'Invalid action'
    ));
    exit();
    
} else {
    echo json_encode(array(
        'error' => true,
        'message' => 'Invalid request method'
    ));
    exit();
}
?>

