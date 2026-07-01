<?php
require_once '../asset/php/Auth.php';

if($_SERVER['REQUEST_METHOD'] == "POST"){

    if($_POST['action'] == "get-marketer-stats"){
        try {
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            
            // Get total merchants referred
            $total_merchants = 0;
            $merchants_query = $auth->connect()->query("SELECT COUNT(DISTINCT merchant_user_id) as count FROM tbl_marketer_referrals WHERE marketer_id = '$marketer_id'");
            if ($merchants_query) {
                $total_merchants = $merchants_query->fetch_assoc()['count'] ?? 0;
            }

            // Get total businesses created
            $total_businesses = 0;
            $businesses_query = $auth->connect()->query("SELECT COUNT(DISTINCT business_id) as count FROM tbl_marketer_referrals WHERE marketer_id = '$marketer_id' AND business_id IS NOT NULL");
            if ($businesses_query) {
                $total_businesses = $businesses_query->fetch_assoc()['count'] ?? 0;
            }

            // Get total products
            $total_products = 0;
            $products_query = $auth->connect()->query("
                SELECT COUNT(DISTINCT p.product) as count 
                FROM tbl_product p
                INNER JOIN tbl_marketer_referrals mr ON p.user = mr.merchant_user_id
                WHERE mr.marketer_id = '$marketer_id'
            ");
            if ($products_query) {
                $total_products = $products_query->fetch_assoc()['count'] ?? 0;
            }

            // Get total orders from referred merchants
            $total_orders = 0;
            $orders_query = $auth->connect()->query("
                SELECT COUNT(DISTINCT o.id) as count 
                FROM tbl_order o
                INNER JOIN tbl_shop s ON o.shop = s.shop
                INNER JOIN tbl_marketer_referrals mr ON s.user = mr.merchant_user_id
                WHERE mr.marketer_id = '$marketer_id'
            ");
            if ($orders_query) {
                $total_orders = $orders_query->fetch_assoc()['count'] ?? 0;
            }

            // Get total revenue generated
            $total_revenue = 0;
            $revenue_query = $auth->connect()->query("
                SELECT COALESCE(SUM(o.amt), 0) as total 
                FROM tbl_order o
                INNER JOIN tbl_shop s ON o.shop = s.shop
                INNER JOIN tbl_marketer_referrals mr ON s.user = mr.merchant_user_id
                WHERE mr.marketer_id = '$marketer_id' AND o.status = 3
            ");
            if ($revenue_query) {
                $total_revenue = $revenue_query->fetch_assoc()['total'] ?? 0;
            }

            $response = [
                'error' => false,
                'stats' => [
                    'total_merchants' => $total_merchants,
                    'total_businesses' => $total_businesses,
                    'total_products' => $total_products,
                    'total_orders' => $total_orders,
                    'total_revenue' => $auth->naira($total_revenue),
                    'total_revenue_raw' => $total_revenue
                ]
            ];

            echo json_encode($response);
            
        } catch (Exception $e) {
            echo json_encode(['error' => true, 'message' => $e->getMessage()]);
        }
        exit();
    }

    if($_POST['action'] == "get-referral-list"){
        try {
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 50;
            $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
            
            $query = "SELECT mr.*, u.first_name, u.last_name, u.email, u.phone, u.date_created,
                      (SELECT COUNT(*) FROM tbl_business WHERE user = u.unique_id) as business_count
                      FROM tbl_marketer_referrals mr
                      INNER JOIN tbl_user u ON mr.merchant_user_id = u.unique_id
                      WHERE mr.marketer_id = ?
                      ORDER BY mr.created_at DESC
                      LIMIT ? OFFSET ?";
            
            $result = $auth->sqlSelect($query, 'sii', $marketer_id, $limit, $offset);
            
            $referrals = array();
            if($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $referrals[] = $row;
                }
            }
            
            // Get total count
            $count_query = $auth->connect()->query("SELECT COUNT(*) as total FROM tbl_marketer_referrals WHERE marketer_id = '$marketer_id'");
            $total = $count_query->fetch_assoc()['total'] ?? 0;
            
            echo json_encode(array(
                'error' => false,
                'referrals' => $referrals,
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset
            ));
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }
}
?>

