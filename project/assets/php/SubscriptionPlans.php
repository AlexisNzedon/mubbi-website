<?php
require_once('Auth.php');

class SubscriptionPlans extends Auth {
    
    /**
     * Get all subscription plans
     */
    public function getAllPlans() {
        try {
            $query = "SELECT * FROM tbl_subscription_plans ORDER BY display_order ASC, monthly_price ASC";
            $result = $this->sqlSelect($query);
            
            $plans = array();
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    // Get discounts for each plan
                    $discounts_query = $this->sqlQuery("SELECT * FROM tbl_subscription_discounts WHERE plan_id = '" . $this->escapeString($row['plan_id']) . "' ORDER BY duration_months ASC");
                    $discounts = array();
                    
                    if($discounts_query && $discounts_query->num_rows > 0) {
                        while($discount = $discounts_query->fetch_assoc()) {
                            $discounts[] = $discount;
                        }
                    }
                    
                    $row['discounts'] = $discounts;
                    $plans[] = $row;
                }
            }
            
            return $plans;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get a single plan by ID
     */
    public function getPlanById($plan_id) {
        try {
            $plan = $this->getData(false, 'tbl_subscription_plans', 'plan_id', $plan_id);
            
            if($plan) {
                // Get discounts
                $escaped_plan_id = $this->escapeString($plan_id);
                $discounts_query = $this->sqlQuery("SELECT * FROM tbl_subscription_discounts WHERE plan_id = '$escaped_plan_id' ORDER BY duration_months ASC");
                $discounts = array();
                
                if($discounts_query && $discounts_query->num_rows > 0) {
                    while($discount = $discounts_query->fetch_assoc()) {
                        $discounts[] = $discount;
                    }
                }
                
                $plan['discounts'] = $discounts;
            }
            
            return $plan;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Create a new subscription plan
     */
    public function createPlan($data) {
        try {
            $plan_id = isset($data['plan_id']) ? $this->XSS($data['plan_id']) : 'PLAN-' . rand(11111111111, 99999999999);
            $plan_name = $this->XSS($data['plan_name']);
            $monthly_price = floatval($data['monthly_price']);
            $contact_support_pricing = isset($data['contact_support_pricing']) ? intval($data['contact_support_pricing']) : 0;
            $num_businesses = intval($data['num_businesses']);
            $num_shops = intval($data['num_shops']);
            $max_products = intval($data['max_products']);
            $unpublish_access = isset($data['unpublish_access']) ? intval($data['unpublish_access']) : 0;
            $video_upload = isset($data['video_upload']) ? intval($data['video_upload']) : 0;
            $status = isset($data['status']) ? intval($data['status']) : 1;
            
            // Get the next display_order value
            $max_order_query = $this->sqlQuery("SELECT MAX(display_order) as max_order FROM tbl_subscription_plans");
            $max_order = 0;
            if($max_order_query && $max_order_query->num_rows > 0) {
                $row = $max_order_query->fetch_assoc();
                $max_order = intval($row['max_order']);
            }
            $display_order = $max_order + 1;
            
            // Check if contact_support_pricing column exists, if not, set to 0
            $column_check = $this->sqlQuery("SHOW COLUMNS FROM tbl_subscription_plans LIKE 'contact_support_pricing'");
            $has_column = ($column_check && $column_check->num_rows > 0);
            
            if($has_column) {
                $query = "INSERT INTO tbl_subscription_plans (plan_id, plan_name, monthly_price, contact_support_pricing, num_businesses, num_shops, max_products, unpublish_access, video_upload, status, display_order, created_at, updated_at) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $result = $this->sqlInsert($query, 'ssdiiiiiiiiii', 
                    $plan_id, $plan_name, $monthly_price, $contact_support_pricing, $num_businesses, $num_shops, $max_products, 
                    $unpublish_access, $video_upload, $status, $display_order, time(), time());
            } else {
                // Fallback if column doesn't exist yet
                $query = "INSERT INTO tbl_subscription_plans (plan_id, plan_name, monthly_price, num_businesses, num_shops, max_products, unpublish_access, video_upload, status, display_order, created_at, updated_at) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $result = $this->sqlInsert($query, 'ssdiiiiiiiii', 
                    $plan_id, $plan_name, $monthly_price, $num_businesses, $num_shops, $max_products, 
                    $unpublish_access, $video_upload, $status, $display_order, time(), time());
            }
            
            if($result !== -1) {
                // Handle discounts if provided
                if(isset($data['discounts']) && is_array($data['discounts'])) {
                    foreach($data['discounts'] as $discount) {
                        $this->createDiscountInternal($plan_id, $discount);
                    }
                }
                
                return array('status' => 'success', 'message' => 'Plan created successfully', 'plan_id' => $plan_id);
            } else {
                return array('status' => 'error', 'message' => 'Failed to create plan');
            }
        } catch (Exception $e) {
            return array('status' => 'error', 'message' => $e->getMessage());
        }
    }
    
    /**
     * Update an existing plan
     */
    public function updatePlan($plan_id, $data) {
        try {
            $plan_name = $this->XSS($data['plan_name']);
            $monthly_price = floatval($data['monthly_price']);
            $contact_support_pricing = isset($data['contact_support_pricing']) ? intval($data['contact_support_pricing']) : 0;
            $num_businesses = intval($data['num_businesses']);
            $num_shops = intval($data['num_shops']);
            $max_products = intval($data['max_products']);
            $unpublish_access = isset($data['unpublish_access']) ? intval($data['unpublish_access']) : 0;
            $video_upload = isset($data['video_upload']) ? intval($data['video_upload']) : 0;
            $status = isset($data['status']) ? intval($data['status']) : 1;
            
            // Check if contact_support_pricing column exists
            $column_check = $this->sqlQuery("SHOW COLUMNS FROM tbl_subscription_plans LIKE 'contact_support_pricing'");
            $has_column = ($column_check && $column_check->num_rows > 0);
            
            if($has_column) {
                $query = "UPDATE tbl_subscription_plans SET plan_name = ?, monthly_price = ?, contact_support_pricing = ?, num_businesses = ?, num_shops = ?, max_products = ?, unpublish_access = ?, video_upload = ?, status = ?, updated_at = ? WHERE plan_id = ?";
                
                $result = $this->sqlUpdate($query, 'sdiiiiiiiis', 
                    $plan_name, $monthly_price, $contact_support_pricing, $num_businesses, $num_shops, $max_products, 
                    $unpublish_access, $video_upload, $status, time(), $plan_id);
            } else {
                // Fallback if column doesn't exist yet
                $query = "UPDATE tbl_subscription_plans SET plan_name = ?, monthly_price = ?, num_businesses = ?, num_shops = ?, max_products = ?, unpublish_access = ?, video_upload = ?, status = ?, updated_at = ? WHERE plan_id = ?";
                
                $result = $this->sqlUpdate($query, 'sdiiiiiiis', 
                    $plan_name, $monthly_price, $num_businesses, $num_shops, $max_products, 
                    $unpublish_access, $video_upload, $status, time(), $plan_id);
            }
            
            if($result) {
                // Handle discounts if provided
                if(isset($data['discounts']) && is_array($data['discounts'])) {
                    // Delete existing discounts
                    $escaped_plan_id = $this->escapeString($plan_id);
                    $this->sqlQuery("DELETE FROM tbl_subscription_discounts WHERE plan_id = '$escaped_plan_id'");
                    
                    // Insert new discounts
                    foreach($data['discounts'] as $discount) {
                        $this->createDiscountInternal($plan_id, $discount);
                    }
                }
                
                return array('status' => 'success', 'message' => 'Plan updated successfully');
            } else {
                return array('status' => 'error', 'message' => 'Failed to update plan');
            }
        } catch (Exception $e) {
            return array('status' => 'error', 'message' => $e->getMessage());
        }
    }
    
    /**
     * Delete a plan
     */
    public function deletePlan($plan_id) {
        try {
            // Check if plan is being used by any subscriptions
            $escaped_plan_id = $this->escapeString($plan_id);
            $subscriptions_query = $this->sqlQuery("SELECT subscription_id FROM tbl_user_subscriptions WHERE plan_id = '$escaped_plan_id' LIMIT 1");
            $subscriptions = ($subscriptions_query && $subscriptions_query->num_rows > 0);
            
            if($subscriptions) {
                return array('status' => 'error', 'message' => 'Cannot delete plan that is being used by active subscriptions');
            }
            
            // Delete discounts first (foreign key constraint)
            $this->sqlQuery("DELETE FROM tbl_subscription_discounts WHERE plan_id = '$escaped_plan_id'");
            
            // Delete plan
            $query = "DELETE FROM tbl_subscription_plans WHERE plan_id = ?";
            $result = $this->sqlUpdate($query, 's', $plan_id);
            
            if($result) {
                return array('status' => 'success', 'message' => 'Plan deleted successfully');
            } else {
                return array('status' => 'error', 'message' => 'Failed to delete plan');
            }
        } catch (Exception $e) {
            return array('status' => 'error', 'message' => $e->getMessage());
        }
    }
    
    /**
     * Get discounts for a plan
     */
    public function getPlanDiscounts($plan_id) {
        try {
            $query = "SELECT * FROM tbl_subscription_discounts WHERE plan_id = ? ORDER BY duration_months ASC";
            $result = $this->sqlSelect($query, 's', $plan_id);
            
            $discounts = array();
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $discounts[] = $row;
                }
            }
            
            return $discounts;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Create a discount for a plan
     */
    public function createDiscount($plan_id, $discount_data) {
        try {
            $discount_id = isset($discount_data['discount_id']) ? $this->XSS($discount_data['discount_id']) : 'DISC-' . rand(11111111111, 99999999999);
            $duration_months = intval($discount_data['duration_months']);
            $discount_percentage = floatval($discount_data['discount_percentage']);
            $discounted_price = floatval($discount_data['discounted_price']);
            $status = isset($discount_data['status']) ? intval($discount_data['status']) : 1;
            
            // Check if discount already exists for this plan and duration
            $escaped_plan_id = $this->escapeString($plan_id);
            $escaped_duration = intval($duration_months);
            $existing_query = $this->sqlQuery("SELECT * FROM tbl_subscription_discounts WHERE plan_id = '$escaped_plan_id' AND duration_months = '$escaped_duration' LIMIT 1");
            $existing = ($existing_query && $existing_query->num_rows > 0) ? $existing_query->fetch_assoc() : false;
            
            if($existing) {
                return array('status' => 'error', 'message' => 'Discount for this duration already exists');
            }
            
            $query = "INSERT INTO tbl_subscription_discounts (discount_id, plan_id, duration_months, discount_percentage, discounted_price, status, created_at, updated_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $result = $this->sqlInsert($query, 'ssiddiii', 
                $discount_id, $plan_id, $duration_months, $discount_percentage, $discounted_price, $status, time(), time());
            
            if($result !== -1) {
                return array('status' => 'success', 'message' => 'Discount created successfully', 'discount_id' => $discount_id);
            } else {
                return array('status' => 'error', 'message' => 'Failed to create discount');
            }
        } catch (Exception $e) {
            return array('status' => 'error', 'message' => $e->getMessage());
        }
    }
    
    /**
     * Update a discount
     */
    public function updateDiscount($discount_id, $discount_data) {
        try {
            $duration_months = intval($discount_data['duration_months']);
            $discount_percentage = floatval($discount_data['discount_percentage']);
            $discounted_price = floatval($discount_data['discounted_price']);
            $status = isset($discount_data['status']) ? intval($discount_data['status']) : 1;
            
            $query = "UPDATE tbl_subscription_discounts SET duration_months = ?, discount_percentage = ?, discounted_price = ?, status = ?, updated_at = ? WHERE discount_id = ?";
            
            $result = $this->sqlUpdate($query, 'iddiis', 
                $duration_months, $discount_percentage, $discounted_price, $status, time(), $discount_id);
            
            if($result) {
                return array('status' => 'success', 'message' => 'Discount updated successfully');
            } else {
                return array('status' => 'error', 'message' => 'Failed to update discount');
            }
        } catch (Exception $e) {
            return array('status' => 'error', 'message' => $e->getMessage());
        }
    }
    
    /**
     * Delete a discount
     */
    public function deleteDiscount($discount_id) {
        try {
            $query = "DELETE FROM tbl_subscription_discounts WHERE discount_id = ?";
            $result = $this->sqlUpdate($query, 's', $discount_id);
            
            if($result) {
                return array('status' => 'success', 'message' => 'Discount deleted successfully');
            } else {
                return array('status' => 'error', 'message' => 'Failed to delete discount');
            }
        } catch (Exception $e) {
            return array('status' => 'error', 'message' => $e->getMessage());
        }
    }
    
    /**
     * Create a discount for a plan (private method for internal use)
     */
    private function createDiscountInternal($plan_id, $discount_data) {
        try {
            $discount_id = isset($discount_data['discount_id']) ? $this->XSS($discount_data['discount_id']) : 'DISC-' . rand(11111111111, 99999999999);
            $duration_months = intval($discount_data['duration_months']);
            $discount_percentage = floatval($discount_data['discount_percentage']);
            $discounted_price = floatval($discount_data['discounted_price']);
            $status = isset($discount_data['status']) ? intval($discount_data['status']) : 1;
            
            $query = "INSERT INTO tbl_subscription_discounts (discount_id, plan_id, duration_months, discount_percentage, discounted_price, status, created_at, updated_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $result = $this->sqlInsert($query, 'ssiddiii', 
                $discount_id, $plan_id, $duration_months, $discount_percentage, $discounted_price, $status, time(), time());
            
            return $result !== -1;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get all user subscriptions
     */
    public function getUserSubscriptions($user_id = null) {
        try {
            if($user_id) {
                $query = "SELECT us.*, sp.plan_name, u.first_name, u.last_name, u.email 
                         FROM tbl_user_subscriptions us 
                         INNER JOIN tbl_subscription_plans sp ON us.plan_id = sp.plan_id 
                         INNER JOIN tbl_user u ON us.user_id = u.unique_id 
                         WHERE us.user_id = ? 
                         ORDER BY us.created_at DESC";
                $result = $this->sqlSelect($query, 's', $user_id);
            } else {
                $query = "SELECT us.*, sp.plan_name, u.first_name, u.last_name, u.email 
                         FROM tbl_user_subscriptions us 
                         INNER JOIN tbl_subscription_plans sp ON us.plan_id = sp.plan_id 
                         INNER JOIN tbl_user u ON us.user_id = u.unique_id 
                         ORDER BY us.created_at DESC";
                $result = $this->sqlSelect($query);
            }
            
            $subscriptions = array();
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $subscriptions[] = $row;
                }
            }
            
            return $subscriptions;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Handle plan creation (for form submission)
     */
    public function createPlanAction() {
        $result = $this->createPlan($_POST);
        return $result;
    }
    
    /**
     * Handle plan update (for form submission)
     */
    public function updatePlanAction() {
        if(!isset($_POST['plan_id'])) {
            return array('status' => 'error', 'message' => 'Plan ID is required');
        }
        $result = $this->updatePlan($_POST['plan_id'], $_POST);
        return $result;
    }
    
    /**
     * Handle plan deletion (for form submission)
     */
    public function deletePlanAction() {
        if(!isset($_POST['plan_id'])) {
            return array('status' => 'error', 'message' => 'Plan ID is required');
        }
        $result = $this->deletePlan($_POST['plan_id']);
        return $result;
    }
    
    /**
     * Handle discount creation (for form submission)
     */
    public function createDiscountAction() {
        if(!isset($_POST['plan_id'])) {
            return array('status' => 'error', 'message' => 'Plan ID is required');
        }
        $result = $this->createDiscount($_POST['plan_id'], $_POST);
        return $result;
    }
    
    /**
     * Handle discount update (for form submission)
     */
    public function updateDiscountAction() {
        if(!isset($_POST['discount_id'])) {
            return array('status' => 'error', 'message' => 'Discount ID is required');
        }
        $result = $this->updateDiscount($_POST['discount_id'], $_POST);
        return $result;
    }
    
    /**
     * Handle discount deletion (for form submission)
     */
    public function deleteDiscountAction() {
        if(!isset($_POST['discount_id'])) {
            return array('status' => 'error', 'message' => 'Discount ID is required');
        }
        $result = $this->deleteDiscount($_POST['discount_id']);
        return $result;
    }
    
    /**
     * Update plan display order
     */
    public function updatePlanOrder($plan_orders) {
        try {
            $this->connect()->autocommit(false);
            
            foreach($plan_orders as $plan_id => $display_order) {
                $plan_id = $this->XSS($plan_id);
                $display_order = intval($display_order);
                
                $query = "UPDATE tbl_subscription_plans SET display_order = ?, updated_at = ? WHERE plan_id = ?";
                $stmt = $this->connect()->prepare($query);
                if(!$stmt) {
                    throw new Exception("Failed to prepare statement: " . $this->connect()->error);
                }
                
                $updated_at = time();
                $stmt->bind_param("iis", $display_order, $updated_at, $plan_id);
                
                if(!$stmt->execute()) {
                    throw new Exception("Failed to update plan order: " . $stmt->error);
                }
                $stmt->close();
            }
            
            $this->connect()->commit();
            $this->connect()->autocommit(true);
            
            return array('status' => 'success', 'message' => 'Plan order updated successfully');
        } catch (Exception $e) {
            $this->connect()->rollback();
            $this->connect()->autocommit(true);
            return array('status' => 'error', 'message' => $e->getMessage());
        }
    }
    
    /**
     * Search users by email or name (for admin)
     */
    public function searchUsers($search_term) {
        try {
            // Check if admin is logged in
            if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
                return array();
            }
            
            $search_term = $this->XSS($search_term);
            $escaped_search = $this->escapeString($search_term);
            
            $query = "SELECT unique_id, first_name, last_name, email, phone, account_status 
                     FROM tbl_user 
                     WHERE email LIKE '%$escaped_search%' 
                     OR first_name LIKE '%$escaped_search%' 
                     OR last_name LIKE '%$escaped_search%'
                     OR unique_id LIKE '%$escaped_search%'
                     ORDER BY first_name, last_name 
                     LIMIT 20";
            
            $result = $this->sqlQuery($query);
            
            $users = array();
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $users[] = $row;
                }
            }
            
            return $users;
        } catch (Exception $e) {
            return array();
        }
    }
    
    /**
     * Create a subscription for a user (admin only - no payment required)
     */
    public function createUserSubscription($user_id, $plan_id, $duration_months) {
        try {
            // Check if admin is logged in
            if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
                return array('status' => 'error', 'message' => 'Admin authentication required');
            }
            
            $user_id = $this->XSS(trim($user_id));
            $plan_id = $this->XSS(trim($plan_id));
            $duration_months = intval($duration_months);
            
            if($duration_months <= 0) {
                return array('status' => 'error', 'message' => 'Duration must be greater than 0');
            }
            
            // Verify user exists - use sqlSelect for better safety
            $user_query = $this->sqlSelect("SELECT * FROM tbl_user WHERE unique_id = ? LIMIT 1", 's', $user_id);
            if(!$user_query || $user_query->num_rows == 0) {
                return array('status' => 'error', 'message' => 'User not found');
            }
            $user = $user_query->fetch_assoc();
            
            // Get plan details - use sqlSelect for better safety
            $plan_query = $this->sqlSelect("SELECT * FROM tbl_subscription_plans WHERE plan_id = ? AND status = 1 LIMIT 1", 's', $plan_id);
            if(!$plan_query || $plan_query->num_rows == 0) {
                return array('status' => 'error', 'message' => 'Plan not found or inactive');
            }
            $plan = $plan_query->fetch_assoc();
            
            // Calculate price
            $monthly_price = floatval($plan['monthly_price']);
            $original_price = $monthly_price * $duration_months;
            
            // Check for discount - use sqlSelect for better safety
            $discount_query = $this->sqlSelect(
                "SELECT * FROM tbl_subscription_discounts WHERE plan_id = ? AND duration_months = ? AND status = 1 LIMIT 1", 
                'si', 
                $plan_id, 
                $duration_months
            );
            
            $discount_percentage = 0.00;
            $final_price = $original_price;
            
            if($discount_query && $discount_query->num_rows > 0) {
                $discount = $discount_query->fetch_assoc();
                $discount_percentage = floatval($discount['discount_percentage']);
                $final_price = floatval($discount['discounted_price']);
            }
            
            // Deactivate existing subscriptions
            $escaped_user_id = $this->escapeString($user_id);
            $this->sqlQuery("UPDATE tbl_user_subscriptions SET status = 0 WHERE user_id = '$escaped_user_id' AND status = 1");
            
            // Create new subscription
            $subscription_id = 'SUB-' . rand(11111111111, 99999999999);
            $start_date = time();
            $end_date = $start_date + ($duration_months * 30 * 24 * 60 * 60); // Approximate months to seconds
            
            $sql = $this->sqlInsert(
                'INSERT INTO tbl_user_subscriptions(subscription_id, user_id, plan_id, duration_months, original_price, discount_percentage, final_price, status, start_date, end_date, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'sssiidddiiii',
                $subscription_id, $user_id, $plan_id, $duration_months, $original_price, $discount_percentage, $final_price, 1, $start_date, $end_date, time(), time()
            );
            
            if($sql === -1) {
                return array('status' => 'error', 'message' => 'Failed to create subscription');
            }
            
            return array('status' => 'success', 'message' => 'Subscription created successfully', 'subscription_id' => $subscription_id);
            
        } catch (Exception $e) {
            return array('status' => 'error', 'message' => $e->getMessage());
        }
    }
}

// Handle actions before instantiating (to avoid session check for AJAX)
if (isset($_REQUEST["action"])) {
    // Create instance - session check will be skipped for AJAX requests
    $subscriptionPlans = new SubscriptionPlans();
    
    // Handle GET actions (AJAX requests)
    if(isset($_GET['action'])) {
        // Clean any output that might have been sent
        while(ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json');
        
        if($_GET['action'] == 'get_plan' && isset($_GET['plan_id'])) {
            $plan = $subscriptionPlans->getPlanById($_GET['plan_id']);
            if($plan) {
                echo json_encode(array('error' => false, 'plan' => $plan));
            } else {
                echo json_encode(array('error' => true, 'message' => 'Plan not found'));
            }
            exit();
        }
        
        if($_GET['action'] == 'get_discounts' && isset($_GET['plan_id'])) {
            $discounts = $subscriptionPlans->getPlanDiscounts($_GET['plan_id']);
            if($discounts !== false) {
                echo json_encode(array('error' => false, 'discounts' => $discounts));
            } else {
                echo json_encode(array('error' => true, 'message' => 'Failed to load discounts', 'discounts' => array()));
            }
            exit();
        }
        
        if($_GET['action'] == 'search_users' && isset($_GET['search'])) {
            $users = $subscriptionPlans->searchUsers($_GET['search']);
            echo json_encode(array('error' => false, 'users' => $users));
            exit();
        }
    }
    
    // Handle POST actions
    if(isset($_POST['csrf_token']) && $subscriptionPlans->validateToken($_POST['csrf_token'])){
        try {
            if($_REQUEST["action"] == "create") {
                echo json_encode($subscriptionPlans->createPlanAction());
            }
            if($_REQUEST["action"] == "update") {
                echo json_encode($subscriptionPlans->updatePlanAction());
            }
            if($_REQUEST["action"] == "delete") {
                echo json_encode($subscriptionPlans->deletePlanAction());
            }
            if($_REQUEST["action"] == "create-discount") {
                echo json_encode($subscriptionPlans->createDiscountAction());
            }
            if($_REQUEST["action"] == "update-discount") {
                echo json_encode($subscriptionPlans->updateDiscountAction());
            }
            if($_REQUEST["action"] == "delete-discount") {
                echo json_encode($subscriptionPlans->deleteDiscountAction());
            }
            if($_REQUEST["action"] == "update-order") {
                if(isset($_POST['plan_orders'])) {
                    $plan_orders = json_decode($_POST['plan_orders'], true);
                    if(is_array($plan_orders)) {
                        echo json_encode($subscriptionPlans->updatePlanOrder($plan_orders));
                    } else {
                        echo json_encode(array('status' => 'error', 'message' => 'Invalid plan orders data'));
                    }
                } else {
                    echo json_encode(array('status' => 'error', 'message' => 'Plan orders data is required'));
                }
            }
            if($_REQUEST["action"] == "create-user-subscription") {
                if(!isset($_POST['user_id']) || !isset($_POST['plan_id']) || !isset($_POST['duration_months'])) {
                    echo json_encode(array('status' => 'error', 'message' => 'User ID, Plan ID, and duration are required'));
                } else {
                    $result = $subscriptionPlans->createUserSubscription($_POST['user_id'], $_POST['plan_id'], $_POST['duration_months']);
                    echo json_encode($result);
                }
            }
        } catch (Exception $e) {
            $errorMessage = $e->getMessage();
            // Check if it's a MySQL error
            if(strpos($errorMessage, 'MySQL server has gone away') !== false || 
               strpos($errorMessage, 'Lost connection') !== false ||
               strpos($errorMessage, '2006') !== false ||
               strpos($errorMessage, '2013') !== false) {
                echo json_encode(array('status' => 'error', 'message' => 'Database connection error. Please try again.'));
            } else {
                echo json_encode(array('status' => 'error', 'message' => 'An error occurred. Please try again.'));
            }
        } catch (Error $e) {
            echo json_encode(array('status' => 'error', 'message' => 'An error occurred. Please try again.'));
        }
        
    } else {
        echo json_encode(array("status"=>"error","msg"=>"Invalid Request"));
    }
    exit();
}

// Instantiate for page use (not AJAX)
$subscriptionPlans = new SubscriptionPlans();

?>

