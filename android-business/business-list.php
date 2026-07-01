<?php
require_once'../asset/php/Auth.php';
if($_SERVER['REQUEST_METHOD'] == "POST"){
    if($_POST['action'] == "load-business"){
        $user_id = $auth->XSS($_POST['user_id']);
        $bizs = $auth->getData('table','tbl_business WHERE user="'.$user_id.'" AND (status=0 OR status=1 OR status=2)');
        $biz_arr = array();
        if ($bizs !== false) {
            foreach ($bizs as $biz) {
                $shops = $auth->getData('table','tbl_shop WHERE business="'.$biz['business'].'" AND (status=0 OR status=1 OR status=2)');
                $shop_details = array(); // Initialize outside the if block
                if ($shops !== false) {
                    foreach ($shops as $shop) {
                        $shop_details[] = array('shopID'=>$shop['shop'], 'shopAddress'=>$shop['address'], 'shopLocation'=>$shop['town'].', '.$shop['lga'].', '.$shop['state'], 'shopPhone'=>$shop["phone"], 'pay_on_delivery'=>$shop["pay_on_delivery"], 'free_shipping'=>$shop["free_shipping"], 'payment_method'=>$shop["payment_method"], 'status'=>$shop["status"]);
                    }
                }
                $cart = ($biz['cart'] == 1) ? true : false;

                // Fetch business reviews and average rating
                $bizReviews = [];
                $bizAverageRating = null;
                $review_stmt = $auth->sqlSelect('SELECT rating, review FROM tbl_reviews WHERE type="business" AND review_id = ?', 's', $biz['business']);
                $total_rating = 0;
                $review_count = 0;
                if ($review_stmt) {
                    while ($row = $review_stmt->fetch_assoc()) {
                        $bizReviews[] = $row;
                        $total_rating += (float)$row['rating'];
                        $review_count++;
                    }
                }
                if ($review_count > 0) {
                    $bizAverageRating = $total_rating / $review_count;
                }

                $biz_arr[] = array(
                    'bizID'=>$biz['business'],
                    'bizName'=>$biz['name'],
                    'bizAddress'=>$biz['address'],
                    'bizEmail'=>$biz["email"],
                    'bizPhone'=>$biz["phone"],
                    'bizPhone2'=>$biz["phone2"],
                    'bizDesc'=>$biz["description"],
                    'bizAddToCart'=>$cart,
                    'bizSlug'=>$biz['slug'],
                    'bizLogo'=>$setting->generate_url('/asset/img/business/'.$biz['logo']),
                    'bizStatus'=>$biz['status'],
                    'shops'=>$shop_details,
                    'bizReviews'=>$bizReviews,
                    'bizAverageRating'=>$bizAverageRating
                );
            
            }
        }
        $bizList = array('error'=>false,'bizList'=>$biz_arr);
        echo json_encode($bizList);
    }
    
    // Handle load-shops action
    if($_POST['action'] == "load-shops"){
        try {
            $business_id = isset($_POST['business_id']) ? trim($auth->XSS($_POST['business_id'])) : '';
            $user_id = isset($_POST['user_id']) ? trim($auth->XSS($_POST['user_id'])) : '';
            
            if (empty($business_id)) {
                echo json_encode(['error' => true, 'message' => 'Business ID is required', 'shops' => []]);
                exit;
            }
            
            if (empty($user_id)) {
                echo json_encode(['error' => true, 'message' => 'User ID is required', 'shops' => []]);
                exit;
            }
            
            // Verify the business belongs to the user
            $business = $auth->getData(false, 'tbl_business', [
                'business' => $business_id,
                'user' => $user_id
            ]);
            
            if ($business === false) {
                echo json_encode(['error' => true, 'message' => 'Business not found or access denied', 'shops' => []]);
                exit;
            }
            
            // Get all active shops for the business
            $shops = $auth->getData('table', 'tbl_shop WHERE business = "' . 
                $auth->connect()->real_escape_string($business_id) . 
                '" AND (status = 0 OR status = 1 OR status = 2)');
            
            $formatted_shops = [];
            if ($shops !== false) {
                // Format the shops data
                foreach ($shops as $shop) {
                    $shopName = '';
                    // Try to get name from address or town
                    if (!empty($shop['address'])) {
                        $shopName = $shop['address'];
                    } elseif (!empty($shop['town'])) {
                        $shopName = $shop['town'];
                    } else {
                        $shopName = 'Shop ' . $shop['shop'];
                    }
                    
                    $formatted_shops[] = [
                        'shop_id' => $shop['shop'] ?? '',
                        'name' => $shopName,
                        'address' => $shop['address'] ?? '',
                        'town' => $shop['town'] ?? ''
                    ];
                }
            }
            
            echo json_encode([
                'error' => false,
                'shops' => $formatted_shops
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'error' => true,
                'message' => 'An error occurred: ' . $e->getMessage(),
                'shops' => []
            ]);
        }
        exit;
    }
}
