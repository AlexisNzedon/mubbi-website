<?php
require_once'../asset/php/Auth.php';

if($_SERVER['REQUEST_METHOD'] == "POST"){
    
    // Get shops for a business
    if($_POST['action'] == "get-shops"){
        header('Content-Type: application/json');
        
        try {
            if (!isset($_POST['business_id']) || empty($_POST['business_id'])) {
                throw new Exception('Business ID is required');
            }
            
            $business_id = $auth->XSS($_POST['business_id']);
            $user_id = $auth->XSS($_POST['user_id']);
            
            // Verify user owns this business
            $business = $auth->getData(false, 'tbl_business', array('business' => $business_id, 'user' => $user_id));
            if (!$business) {
                throw new Exception('Business not found or you do not have permission to access it');
            }
            
            // Get shops for this business
            $shops = $auth->getData(true, 'tbl_shop', array('business' => $business_id));
            $shop_list = array();
            
            if ($shops !== false) {
                foreach ($shops as $shop) {
                    $shop_list[] = array(
                        'shop_id' => $shop['shop'],
                        'id' => $shop['id'],
                        'address' => $shop['address'],
                        'state' => $shop['state'],
                        'lga' => $shop['lga'],
                        'town' => $shop['town'],
                        'phone' => $shop['phone'],
                        'pay_on_delivery' => $shop['pay_on_delivery'],
                        'free_shipping' => $shop['free_shipping'],
                        'payment_method' => $shop['payment_method'],
                        'status' => $shop['status'],
                        'created' => date('Y-m-d H:i:s', $shop['created']),
                        'updated' => date('Y-m-d H:i:s', $shop['updated'])
                    );
                }
            }
            
            echo json_encode(array(
                'error' => false,
                'message' => 'Shops retrieved successfully',
                'shops' => $shop_list,
                'business_name' => $business['name']
            ));
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => $e->getMessage()
            ));
        }
        exit();
    }
    
    // Create new shop
    if($_POST['action'] == "create-shop"){
        header('Content-Type: application/json');
        
        try {
            $user_id = $auth->XSS($_POST['user_id']);
            $business_id = $auth->XSS($_POST['business_id']);
            $state = $auth->XSS($_POST['state']);
            $lga = $auth->XSS($_POST['lga']);
            $town = $auth->XSS($_POST['town']);
            $address = $auth->XSS($_POST['address']);
            $phone = isset($_POST['phone']) ? $auth->XSS($_POST['phone']) : '';
            
            // Validation
            if (empty($business_id)) {
                throw new Exception('Business ID is required');
            }
            if (!preg_match("/^[a-zA-Z_ -]*$/", $state) || strlen($state) < 3) {
                throw new Exception('State field: Invalid characters OR Too small (minimum 3 characters)');
            }
            if (!preg_match("/^[a-zA-Z_ -]*$/", $lga) || strlen($lga) < 3) {
                throw new Exception('City field: Invalid characters OR Too small (minimum 3 characters)');
            }
            if (!preg_match("/^[a-zA-Z_ -]*$/", $town) || strlen($town) < 3) {
                throw new Exception('Town field: Invalid characters OR Too small (minimum 3 characters)');
            }
            if (strlen($address) < 5) {
                throw new Exception('Address field: Too small (minimum 5 characters)');
            }
            if (!empty($phone) && (!preg_match("/^[0-9 ]*$/", $phone) || strlen($phone) < 11)) {
                throw new Exception('Phone field: Invalid characters OR Too small (minimum 11 digits)');
            }
            
            // Verify user owns this business
            $business = $auth->getData(false, 'tbl_business', array('business' => $business_id, 'user' => $user_id));
            if (!$business) {
                throw new Exception('Business not found or you do not have permission to access it');
            }
            
            // Check subscription limits for shops
            $subscription_query = $auth->connect()->query("SELECT us.*, sp.num_shops, sp.plan_name
                FROM tbl_user_subscriptions us 
                INNER JOIN tbl_subscription_plans sp ON us.plan_id = sp.plan_id 
                WHERE us.user_id = '$user_id' AND us.status = 1 
                AND (us.end_date IS NULL OR us.end_date > UNIX_TIMESTAMP())
                ORDER BY us.created_at DESC 
                LIMIT 1");
            
            $num_shops_allowed = 1; // Default to Starter plan limit
            $plan_name = 'Starter';
            if($subscription_query && $subscription_query->num_rows > 0) {
                $subscription = $subscription_query->fetch_assoc();
                $num_shops_allowed = (int)$subscription['num_shops'];
                $plan_name = $subscription['plan_name'];
            } else {
                // No active subscription, get Starter plan limit
                $starter_plan = $auth->getData(false, 'tbl_subscription_plans', array('plan_id' => 'PLAN-STARTER'));
                if($starter_plan) {
                    $num_shops_allowed = (int)$starter_plan['num_shops'];
                    $plan_name = $starter_plan['plan_name'];
                }
            }
            
            // Count existing shops for this user
            $existing_shops = $auth->connect()->query("SELECT COUNT(*) as count FROM tbl_shop WHERE user = '$user_id' AND status != 3");
            $shop_count = 0;
            if($existing_shops && $existing_shops->num_rows > 0) {
                $row = $existing_shops->fetch_assoc();
                $shop_count = (int)$row['count'];
            }
            
            // Check app version - if provided, enforce restrictions for version code >= 2 (or your threshold)
            $app_version_code = isset($_POST['app_version_code']) ? intval($_POST['app_version_code']) : 0;
            $enforce_restrictions = ($app_version_code >= 6); // Adjust threshold as needed
            
            // Check if user has reached the limit (999999 means unlimited)
            if($num_shops_allowed < 999999 && $shop_count >= $num_shops_allowed) {
                $error_message = "You have reached your $plan_name plan limit of $num_shops_allowed shop(s). ";
                $error_message .= "Please upgrade your subscription plan to create more shops. Visit Subscription Plans in your account settings.";
                
                if($enforce_restrictions) {
                    // Newer app versions: Strict enforcement
                    throw new Exception($error_message);
                } else {
                    // Older app versions: Show warning but allow creation (graceful degradation)
                    // Log this for monitoring
                    error_log("Subscription limit warning - User: $user_id, Shops: $shop_count/$num_shops_allowed, Plan: $plan_name, App Version: $app_version_code");
                }
            }
            
            // Generate unique shop ID
            $shop_id = 'SHP-'.str_shuffle(rand(11111111111,99999999999));
            
            // Create shop
            $sql = $auth->sqlInsert(
                'INSERT INTO tbl_shop(shop,user,business,state,lga,town,address,phone,status,created,updated) VALUES (?,?,?,?,?,?,?,?,1,?,?)', 
                'ssssssssii', 
                $shop_id, $user_id, $business_id, $state, $lga, $town, $address, $phone, time(), time()
            );
            
            if ($sql !== -1) {
                $success_message = 'Shop created successfully';
                
                // Add warning to message for older app versions if limit was reached
                if(!$enforce_restrictions && $num_shops_allowed < 999999 && $shop_count >= $num_shops_allowed) {
                    $success_message .= '. ' . $error_message;
                }
                
                $response = array(
                    'error' => false,
                    'message' => $success_message,
                    'shop_id' => $shop_id
                );
                
                // Add warning as separate field for newer app versions that can handle it
                if(!$enforce_restrictions && $num_shops_allowed < 999999 && $shop_count >= $num_shops_allowed) {
                    $response['warning'] = $error_message;
                    $response['limit_info'] = array(
                        'current_count' => $shop_count + 1, // +1 because we just created one
                        'limit' => $num_shops_allowed,
                        'plan_name' => $plan_name
                    );
                }
                
                echo json_encode($response);
            } else {
                throw new Exception('Failed to create shop, please try again');
            }
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => $e->getMessage()
            ));
        }
        exit();
    }
    
    // Update shop
    if($_POST['action'] == "update-shop"){
        header('Content-Type: application/json');
        
        try {
            $user_id = $auth->XSS($_POST['user_id']);
            $shop_id = $auth->XSS($_POST['shop_id']);
            $state = $auth->XSS($_POST['state']);
            $lga = $auth->XSS($_POST['lga']);
            $town = $auth->XSS($_POST['town']);
            $address = $auth->XSS($_POST['address']);
            $phone = isset($_POST['phone']) ? $auth->XSS($_POST['phone']) : '';
            
            // Validation
            if (empty($shop_id)) {
                throw new Exception('Shop ID is required');
            }
            if (!preg_match("/^[a-zA-Z_ -]*$/", $state) || strlen($state) < 3) {
                throw new Exception('State field: Invalid characters OR Too small (minimum 3 characters)');
            }
            if (!preg_match("/^[a-zA-Z_ -]*$/", $lga) || strlen($lga) < 3) {
                throw new Exception('City field: Invalid characters OR Too small (minimum 3 characters)');
            }
            if (!preg_match("/^[a-zA-Z_ -]*$/", $town) || strlen($town) < 3) {
                throw new Exception('Town field: Invalid characters OR Too small (minimum 3 characters)');
            }
            if (strlen($address) < 5) {
                throw new Exception('Address field: Too small (minimum 5 characters)');
            }
            if (!empty($phone) && (!preg_match("/^[0-9 ]*$/", $phone) || strlen($phone) < 11)) {
                throw new Exception('Phone field: Invalid characters OR Too small (minimum 11 digits)');
            }
            
            // Verify user owns this shop
            $shop = $auth->getData(false, 'tbl_shop', array('shop' => $shop_id, 'user' => $user_id));
            if (!$shop) {
                throw new Exception('Shop not found or you do not have permission to access it');
            }
            
            // Update shop
            $sql = $auth->sqlUpdate(
                'UPDATE tbl_shop SET state=?,lga=?,town=?,address=?,phone=?,updated=? WHERE shop=? AND user=?', 
                'sssssiis', 
                $state, $lga, $town, $address, $phone, time(), $shop_id, $user_id
            );
            
            if ($sql !== -1) {
                echo json_encode(array(
                    'error' => false,
                    'message' => 'Shop updated successfully'
                ));
            } else {
                throw new Exception('Failed to update shop, please try again');
            }
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => $e->getMessage()
            ));
        }
        exit();
    }
    
    // Delete shop
    if($_POST['action'] == "delete-shop"){
        header('Content-Type: application/json');
        
        try {
            $user_id = $auth->XSS($_POST['user_id']);
            $shop_id = $auth->XSS($_POST['shop_id']);
            
            if (empty($shop_id)) {
                throw new Exception('Shop ID is required');
            }
            
            // Verify user owns this shop
            $shop = $auth->getData(false, 'tbl_shop', array('shop' => $shop_id, 'user' => $user_id));
            if (!$shop) {
                throw new Exception('Shop not found or you do not have permission to access it');
            }
            
            // Check if shop has active orders or products
            $active_orders = $auth->connect()->query("SELECT COUNT(*) as count FROM tbl_order WHERE shop='$shop_id' AND status NOT IN (3,5)");
            if ($active_orders && $active_orders->fetch_assoc()['count'] > 0) {
                throw new Exception('Cannot delete shop with active orders. Please complete all orders first.');
            }
            
            // Soft delete shop (set status to 3)
            $sql = $auth->sqlUpdate(
                'UPDATE tbl_shop SET status=3,updated=? WHERE shop=? AND user=?', 
                'iss', 
                time(), $shop_id, $user_id
            );
            
            if ($sql !== -1) {
                echo json_encode(array(
                    'error' => false,
                    'message' => 'Shop deleted successfully'
                ));
            } else {
                throw new Exception('Failed to delete shop, please try again');
            }
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => $e->getMessage()
            ));
        }
        exit();
    }
    
    // Toggle shop status
    if($_POST['action'] == "toggle-shop-status"){
        header('Content-Type: application/json');
        
        try {
            $user_id = $auth->XSS($_POST['user_id']);
            $shop_id = $auth->XSS($_POST['shop_id']);
            $status = intval($_POST['status']); // 0 = inactive, 1 = active
            
            if (empty($shop_id)) {
                throw new Exception('Shop ID is required');
            }
            
            if (!in_array($status, [0, 1])) {
                throw new Exception('Invalid status value');
            }
            
            // Verify user owns this shop
            $shop = $auth->getData(false, 'tbl_shop', array('shop' => $shop_id, 'user' => $user_id));
            if (!$shop) {
                throw new Exception('Shop not found or you do not have permission to access it');
            }
            
            // Update shop status
            $sql = $auth->sqlUpdate(
                'UPDATE tbl_shop SET status=?,updated=? WHERE shop=? AND user=?', 
                'iiss', 
                $status, time(), $shop_id, $user_id
            );
            
            if ($sql !== -1) {
                $status_text = $status == 1 ? 'activated' : 'deactivated';
                echo json_encode(array(
                    'error' => false,
                    'message' => "Shop $status_text successfully",
                    'new_status' => $status
                ));
            } else {
                throw new Exception('Failed to update shop status, please try again');
            }
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => $e->getMessage()
            ));
        }
        exit();
    }
    
    // Get Nigerian states and LGAs
    if($_POST['action'] == "get-location-data"){
        header('Content-Type: application/json');
        
        // Simple Nigerian states and some major cities/LGAs
        $location_data = array(
            'states' => array(
                'Abia', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa', 'Benue', 'Borno',
                'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu', 'Gombe', 'Imo',
                'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi', 'Kwara', 'Lagos',
                'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo', 'Plateau', 'Rivers',
                'Sokoto', 'Taraba', 'Yobe', 'Zamfara', 'FCT'
            ),
            'cities' => array(
                'Lagos' => array('Ikeja', 'Victoria Island', 'Lekki', 'Surulere', 'Yaba', 'Ikoyi', 'Festac', 'Ajah', 'Alaba'),
                'Abuja' => array('Garki', 'Wuse', 'Maitama', 'Asokoro', 'Gwarinpa', 'Kubwa', 'Nyanya', 'Karu'),
                'Kano' => array('Fagge', 'Dala', 'Gwale', 'Kano Municipal', 'Nassarawa', 'Tarauni'),
                'Oyo' => array('Ibadan North', 'Ibadan South-West', 'Egbeda', 'Akinyele', 'Lagelu', 'Oluyole'),
                'Rivers' => array('Port Harcourt', 'Obio-Akpor', 'Eleme', 'Ikwerre', 'Oyigbo', 'Okrika'),
                'Kaduna' => array('Kaduna North', 'Kaduna South', 'Chikun', 'Zaria', 'Sabon Gari', 'Igabi'),
                'Default' => array('Central', 'North', 'South', 'East', 'West')
            )
        );
        
        echo json_encode(array(
            'error' => false,
            'data' => $location_data
        ));
        exit();
    }
}

// Invalid request
echo json_encode(array(
    'error' => true,
    'message' => 'Invalid request'
));
?>
