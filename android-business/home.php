<?php
require_once'../asset/php/Auth.php';
if($_SERVER['REQUEST_METHOD'] == "POST"){
    if($_POST['action'] == "load-home"){
        $user_id = $auth->XSS($_POST['user_id']);
        $user_data = $auth->getData(false,'tbl_user',array('unique_id'=>$user_id));
        
        $bshops = $auth->getData(true,'tbl_shop',array('user'=>$user_id));
        $shop_arr = array();
        if($bshops !== false && count($bshops) > 0){
            foreach ($bshops as $bshop) {
            $shop_arr[] = '"'.$bshop["shop"].'"';
            }
        } else {
            $shop_arr[] = '"0"';
        }
        $bizs = $auth->getData(true,'tbl_business',array('user'=>$user_id));
        $biz_arr = array();
        if ($bizs !== false && count($bizs) > 0) {
            foreach ($bizs as $_biz) {
            $biz_arr[] = '"'.$_biz["business"].'"';
            }
        } else {
            $biz_arr[] = '"0"';
        }

        $total_sales = $pen_sales = 0;
        $sql_sales = $auth->connect()->query('SELECT amt FROM tbl_order WHERE shop IN('.implode(',', $shop_arr).') AND status=3');
        if ($sql_sales && $sql_sales->num_rows > 0) {
            while ($sales = $sql_sales->fetch_assoc()) {
            $total_sales += $sales["amt"];
            }
        }
        $sql_pen_sales = $auth->connect()->query('SELECT amt FROM tbl_order WHERE shop IN('.implode(',', $shop_arr).') AND status<>3 AND status<>5');
        if ($sql_pen_sales && $sql_pen_sales->num_rows > 0) {
            while ($sales = $sql_pen_sales->fetch_assoc()) {
            $pen_sales += $sales["amt"];
            }
        }

        $count_orders = $new_orders = 0;
        $sql_count_orders = $auth->connect()->query('SELECT id FROM tbl_order WHERE shop IN('.implode(',', $shop_arr).') AND status<>4 AND status<>5');
        if ($sql_count_orders && $sql_count_orders->num_rows > 0) {
            $count_orders = $sql_count_orders->num_rows;
        }

        $count_new_orders = $auth->connect()->query('SELECT id FROM tbl_order WHERE shop IN('.implode(',', $shop_arr).') AND status=0');
        if ($count_new_orders && $count_new_orders->num_rows > 0) {
            $new_orders = $count_new_orders->num_rows;
        }

        $count_customers = $new_msgs = 0;
        $sql_count_customers = $auth->connect()->query('SELECT DISTINCT user FROM tbl_order WHERE shop IN('.implode(',', $shop_arr).')');
        if ($sql_count_customers && $sql_count_customers->num_rows > 0) {
            $count_customers = $sql_count_customers->num_rows;
        }
        $sql_new_msgs = $auth->connect()->query('SELECT id FROM tbl_chat WHERE business IN('.implode(',', $biz_arr).') AND b_read<>0 AND status=1');
        if ($sql_new_msgs && $sql_new_msgs->num_rows > 0) {
            $new_msgs = $sql_new_msgs->num_rows;
        }

        $count_prods = $tstock = 0;
        $sql_count_prods = $auth->sqlSelect('SELECT quantity FROM tbl_product WHERE user=?','s',$user_id);
        if ($sql_count_prods->num_rows > 0) {
            $count_prods = $sql_count_prods->num_rows;
            while ($upd = $sql_count_prods->fetch_assoc()) {
            $tstock += $upd["quantity"];
            }
        }

        $statArr = array(
            'total_sales' => $auth->naira($total_sales), 
            'pen_sales' => $auth->naira($pen_sales), 
            'count_orders' => $count_orders, 
            'new_orders' => $new_orders, 
            'customers' => $count_customers, 
            'new_messages' => $new_msgs, 
            'products' => $count_prods, 
            'stock' => $tstock
        );

        //PENDING ACTIONS
        
        $achieved = $pending = $todo_arr = array();
        $type=false;
        $check_biz = $auth->getData('business','tbl_business',array('user'=>$user_id));
        if ($check_biz !== false) {
            $achieved[] = "Congrats ".$user_data["first_name"].", you successfully created a business on Mubbi.";
        } else {
            $pending[] = "Hello ".$user_data["first_name"].", Get started by setting up your business.";
        }
        $check_shp = $auth->getData(true,'tbl_shop',array('user'=>$user_id));
        $check_ship = false;
        if ($check_shp !== false && count($check_shp) > 0) {
            $achieved[] = "Congrats ".$user_data["first_name"].", you successfully created a shop for your business.";
            foreach ($check_shp as $key => $value) {
                $check_shipping = $auth->getData('price','tbl_shipment',array('shop'=>$value["shop"]));
                if ($check_shipping !== false) {
                    $check_ship = true;
                }
            }
        } else {
            $pending[] = "Hello ".$user_data["first_name"].", Add and setup locations where you have offices/shops for your business.";
        }
        if ($check_ship === true) {
            $achieved[] = "Congrats ".$user_data["first_name"].", you successfully added a shipping option for your business.";
        } else {
            $pending[] = "Hello ".$user_data["first_name"].", Add shipping options for your business.";
        }
        $check_pay = $auth->getData('type','tbl_payment_methods',array('user'=>$user_id));
        if ($check_pay !== false) {
            $achieved[] = "Congrats ".$user_data["first_name"].", you successfully added a payment option for your business.";
        } else {
            $pending[] = "Hello ".$user_data["first_name"].", Manage how your business receive payment.";
        }
        $check_prod = $auth->getData('sub_cat','tbl_product',array('user'=>$user_id));
        if ($check_prod !== false) {
            $achieved[] = "Congrats ".$user_data["first_name"].", you successfully uploaded your product on Mubbi.";
        } else {
            $pending[] = "Hello ".$user_data["first_name"].", Start building your online inventory by uploading items to your business.";
        }
        if ($type === true) {
            $todos = $achieved;
        } else {
            $todos = $pending;
        }

        if (count($todos) > 0) {
            foreach($todos as $todo){
                $todo_arr[] = $todo;
            }
        }
        $todoArr = array('todos' => $todo_arr);

        //NOTICES
        $b_arr = $s_arr = $m_arr = $p_arr = array();
        $bizs = $auth->getData('table','tbl_business WHERE user="'.$user_id.'" AND (status=0 OR status=1 OR status=2)');
        // check for biz without shop
        if ($bizs !== false) {
            foreach ($bizs as $biz) {
                // direct checks
                if ($biz["status"] == 0) {
                    $b_arr[] = "You successfully created your business: ".strtoupper($biz["name"]).", please publish now.";
                }
                if ($biz["status"] == 2) {
                    $b_arr[] = "You de-activated your business: ".strtoupper($biz["name"]).", please re-activate.";
                }
                if ($biz["logo"] == 'logo.jpg') {
                    $b_arr[] = "Please upload a logo for your business: ".strtoupper($biz["name"]).".";
                }
                if ($biz["banner"] == 'banner.webp') {
                    $b_arr[] = "Please upload a banner for your business: ".strtoupper($biz["name"]).".";
                }
                // children checks
                if ($auth->getData('shop','tbl_shop',array('business'=>$biz["business"])) === false) {
                    $b_arr[] = "You need to publish at least one shop for your business: ".strtoupper($biz["name"]).".";
                }
                $shops = $auth->getData('table','tbl_shop WHERE business="'.$biz["business"].'" AND (status=0 OR status=1 OR status=2)');
                // check for shops without shipping
                if ($shops !== false) {
                    foreach ($shops as $shop) {
                        if ($shop["status"] == 0) {
                            $s_arr[] = "Your shop: ".strtoupper($shop["town"])." ".$shop["lga"]." ".$shop["state"]." for this business: ".strtoupper($biz["name"])." is not active, please publish now.";
                        }
                        if ($shop["status"] == 2) {
                            $s_arr[] = "You de-activated your shop: ".strtoupper($shop["town"])." ".$shop["lga"]." ".$shop["state"]." in this business: ".strtoupper($biz["name"]).", please activate now.";
                        }
                        if ($auth->getData('status','tbl_shipment',array('shop'=>$shop["shop"],'status'=>1)) === false) {
                            $s_arr[] = "There are no active shipping options for your business: ".strtoupper($biz["name"]).", please add one now.";
                        }
                        if ($shop["payment_method"] == '') {
                            // check shop business
                            if ($auth->getData('payment_method','tbl_business',array('business'=>$biz["business"])) == '') {
                                $s_arr[] = "Setup a payment method for this shop: ".strtoupper($shop["town"].", ".$shop["lga"].", ".$shop["state"])." OR setup payment option for the business: ".strtoupper($biz["name"]).".";
                            }
                        }
                    }
                }
            }
        }
        $methods = $auth->getData(true,'tbl_payment_methods',array('user'=>$user_id,'status'=>2));
        if ($auth->getData(true,'tbl_payment_methods',array('user'=>$user_id,'status'=>1)) === false) {
            $m_arr[] = "You have no active Payment options on your business account.";
        }
        if ($methods !== false) {
            foreach ($methods as $method) {
                $m_arr[] = "You disabled the payment method with bank name: ".strtoupper($method["bank"])." and account number: ".strtoupper($method["account_number"]).".";
            }
        }

        $products = $auth->getData('table','tbl_product WHERE user="'.$user_id.'" AND (status=1 OR status=2)');
        // check productshoptb for products without a shop
        if ($products !== false) {
            foreach ($products as $product) {
                if ($product["status"] == 2) {
                    $p_arr[] = "You unpublished an item: ".strtoupper($product["name"]).", this item won't be available to buyers.";
                }
                if ($auth->getData(true,'tbl_product_shop',array('product'=>$product["product"], 'status'=>1)) === false) {
                    $p_arr[] = "You have no active selling location options[shop] for this item: ".strtoupper($product["name"]);
                }
            }
        }

        $notices[] = array('business'=>$b_arr,'shop'=>$s_arr,'method'=>$m_arr,'product'=>$p_arr);

        $notice_exist = false;
        foreach ($notices as $notice) {
            if (count($notice) > 0) {
                $notice_exist = true;
            }
        }
        if ($notice_exist !== false) {
            foreach($notices as $notice){
                foreach ($notice as $msg) {
                    $notice_arr[] = $msg;
                }
            }
        }
        // Restructure notices to be an array of arrays
        $formatted_notices = [];
        foreach ($notice_arr as $notice) {
            if (is_array($notice)) {
                $formatted_notices[] = $notice;
            } else {
                $formatted_notices[] = [$notice];
            }
        }
        $noticeArr = array('notices' => $formatted_notices);

        // BUSINESS NOTIFICATIONS - New structured format
        $notifications = [];
        
        // Get recent orders for order notifications
        $sql_recent_orders_notif = $auth->connect()->query('SELECT o.*, u.first_name, u.last_name 
            FROM tbl_order o 
            LEFT JOIN tbl_user u ON o.user = u.unique_id
            WHERE o.shop IN ('.implode(',', $shop_arr).') 
                AND FROM_UNIXTIME(o.updated) >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                ORDER BY o.updated DESC
            LIMIT 5');
        
            
        if ($sql_recent_orders_notif && $sql_recent_orders_notif->num_rows > 0) {
            while ($order = $sql_recent_orders_notif->fetch_assoc()) {
                    // Determine notification message based on both order status and payment status
                    $message = '';
                    $type = 'order';
                    
                    // Check payment status first for payment-related notifications
                    if ($order['paid'] == 1) {
                        // Calculate total amount including shipping fees
                        $base_amount = (float)$order['amt'];
                        $shipping_fees = (float)$order['fees'];
                        $total_amount = $base_amount + $shipping_fees;
                        
                        $message = 'Payment received for order #' . $order['order_id'] . ' from ' . $order['first_name'] . ' ' . $order['last_name'] . ' - ' . $auth->naira($total_amount);
                        $type = 'payment';
                    } elseif ($order['paid'] == 2) {
                        // Calculate total amount including shipping fees
                        $base_amount = (float)$order['amt'];
                        $shipping_fees = (float)$order['fees'];
                        $total_amount = $base_amount + $shipping_fees;
                        
                        $message = 'Payment sent for order #' . $order['order_id'] . ' from ' . $order['first_name'] . ' ' . $order['last_name'] . ' - ' . $auth->naira($total_amount);
                        $type = 'payment';
                    } elseif ($order['paid'] == 3) {
                        // Calculate total amount including shipping fees
                        $base_amount = (float)$order['amt'];
                        $shipping_fees = (float)$order['fees'];
                        $total_amount = $base_amount + $shipping_fees;
                        
                        $message = 'Payment rejected for order #' . $order['order_id'] . ' from ' . $order['first_name'] . ' ' . $order['last_name'] . ' - ' . $auth->naira($total_amount);
                        $type = 'payment';
                    } else {
                        // Use order status for non-payment notifications
                $status_map = [
                    '0' => 'New order received',
                    '1' => 'Order accepted for shipping',
                    '2' => 'Order shipped successfully',
                    '3' => 'Order delivered',
                    '4' => 'Order disputed',
                    '5' => 'Order cancelled',
                    '6' => 'Order paid'
                ];
                        $message = $status_map[$order['status']] . ' #' . $order['order_id'] . ' from ' . $order['first_name'] . ' ' . $order['last_name'];
                    }
                
                $notifications[] = [
                        'type' => $type,
                        'message' => $message,
                        'timestamp' => timeAgo($order['updated']) // Use updated field for timestamp
                ];
            }
        }
        
        // Get recent chat messages
        $sql_recent_chats = $auth->connect()->query('SELECT c.*, u.first_name, u.last_name, b.name as business_name
            FROM tbl_chat c
            LEFT JOIN tbl_user u ON c.user = u.unique_id
            LEFT JOIN tbl_business b ON c.business = b.business
            WHERE c.business IN ('.implode(',', $biz_arr).') 
            AND c.created >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ORDER BY c.created DESC
            LIMIT 3');
        
        if ($sql_recent_chats && $sql_recent_chats->num_rows > 0) {
            while ($chat = $sql_recent_chats->fetch_assoc()) {
                $notifications[] = [
                    'type' => 'chat',
                    'message' => 'New message from ' . $chat['first_name'] . ' ' . $chat['last_name'] . ' about ' . $chat['business_name'],
                    'timestamp' => timeAgo($chat['created'])
                ];
            }
        }
        
        // Get disputes
        $sql_disputes = $auth->connect()->query('SELECT o.*, u.first_name, u.last_name
            FROM tbl_order o
            LEFT JOIN tbl_user u ON o.user = u.unique_id
            WHERE o.shop IN ('.implode(',', $shop_arr).') 
            AND o.status = 4
            AND o.created >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY o.created DESC
            LIMIT 3');
        
        if ($sql_disputes && $sql_disputes->num_rows > 0) {
            while ($dispute = $sql_disputes->fetch_assoc()) {
                $notifications[] = [
                    'type' => 'dispute',
                    'message' => 'Dispute opened for order #' . $dispute['order_id'] . ' by ' . $dispute['first_name'] . ' ' . $dispute['last_name'],
                    'timestamp' => timeAgo($dispute['created'])
                ];
            }
        }
        
        // Get payment notifications
        $sql_payments = $auth->connect()->query('SELECT o.*, u.first_name, u.last_name
            FROM tbl_order o
            LEFT JOIN tbl_user u ON o.user = u.unique_id
            WHERE o.shop IN ('.implode(',', $shop_arr).') 
            AND o.status = 3
                AND FROM_UNIXTIME(o.updated) >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                ORDER BY o.updated DESC
            LIMIT 3');
        
            
        if ($sql_payments && $sql_payments->num_rows > 0) {
            while ($payment = $sql_payments->fetch_assoc()) {
                $notifications[] = [
                    'type' => 'payment',
                    'message' => 'Payment received for order #' . $payment['order_id'] . ' from ' . $payment['first_name'] . ' ' . $payment['last_name'] . ' - ' . $auth->naira($payment['amt']),
                    'timestamp' => timeAgo($payment['created'])
                ];
            }
        }
        
        // Get product-related notifications
        $sql_product_notifs = $auth->connect()->query('SELECT p.*, c.name as category_name
            FROM tbl_product p
            LEFT JOIN tbl_category c ON p.sub_cat = c.id
            WHERE p.user = "'.$user_id.'" 
            AND p.created >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY p.created DESC
            LIMIT 2');
        
        if ($sql_product_notifs && $sql_product_notifs->num_rows > 0) {
            while ($product = $sql_product_notifs->fetch_assoc()) {
                $notifications[] = [
                    'type' => 'product',
                    'message' => 'New product added: ' . $product['name'] . ' in ' . ($product['category_name'] ?? 'Uncategorized'),
                    'timestamp' => timeAgo($product['created'])
                ];
            }
        }
        
        // Limit to 10 most recent notifications
        $notifications = array_slice($notifications, 0, 10);

            // Fetch recent orders - using same structure as order.php
        $recent_orders = [];
        $sql_recent_orders = $auth->connect()->query('SELECT o.*, u.first_name, u.last_name, COUNT(oci.id) as item_count 
            FROM tbl_order o 
            LEFT JOIN tbl_user u ON o.user = u.unique_id
            LEFT JOIN tbl_order_cart_item oci ON o.order_id = oci.order_id
            WHERE o.shop IN ('.implode(',', $shop_arr).')
            GROUP BY o.order_id
                ORDER BY o.updated DESC
            LIMIT 2');
        
        if ($sql_recent_orders && $sql_recent_orders->num_rows > 0) {
            while ($order = $sql_recent_orders->fetch_assoc()) {
                    // Get business name (same as order.php)
                    $business_id = $auth->getData('business','tbl_shop',array('shop'=>$order["shop"]));
                    $business_name = $auth->getData('name','tbl_business',array('business'=>$business_id));
                    
                    // Store original numeric values for calculations (same as order.php)
                    $original_amt = (float)$order['amt'];
                    $original_fees = (float)$order['fees'];
                    
                    // Remove OID- prefix from order_id (same as order.php)
                    $oid = str_replace('OID-','',$order["order_id"]);
                    
                    // Map payment method to match order.php exactly
                    $payment_method = $order["payment_method"];
                    if ($payment_method == 'bank') {
                        $payment_method = 'Bank Transfer';
                    } elseif ($payment_method == 'cash') {
                        $payment_method = 'Pay On Delivery';
                    } elseif ($payment_method == 'online') {
                        $payment_method = 'Online Payment';
                    }
                    
                    // Map payment status to match order.php exactly
                    $paid_status = $order["paid"];
                    if ($paid_status == 0) {
                        $paid_status = 'Pending';
                    } elseif($paid_status == 1){
                        $paid_status = 'Paid';
                    } elseif ($paid_status == 2) {
                        $paid_status = 'Payment Sent';
                    } elseif ($paid_status == 3) {
                        $paid_status = 'Rejected shipping';
                    }
                    
                    // Map order status to match order.php exactly
                    $order_status = $order["status"];
                    if ($order_status == 0) {
                        $order_status = 'Pending';
                    } elseif ($order_status == 1) {
                        $order_status = 'Order Accepted';
                    } elseif ($order_status == 2) {
                        $order_status = 'Order Shipped';
                    } elseif ($order_status == 3) {
                        $order_status = 'Delivered';
                    } elseif ($order_status == 4) {
                        $order_status = 'Dispute';
                    } elseif ($order_status == 5) {
                        $order_status = 'Cancelled';
                    }
                    
                    // Format amounts for display (same as order.php)
                    $amt_formatted = $auth->naira($original_amt);
                    $fees_formatted = $auth->naira($original_fees);
                    
                    // Use same field structure as order.php
                $recent_orders[] = [
                        'order_id' => $oid,
                        'business' => $business_name,
                        'user' => $order['first_name'] . ' ' . $order['last_name'],
                        'paid' => $paid_status,
                        'status' => $order_status,
                        'amt' => $amt_formatted,
                        'shipping_fee' => $fees_formatted,
                        'payment_method' => $payment_method,
                        'created' => $auth->getDateTime($order['created'],'unix'),
                        'total_amount' => $auth->naira($original_amt + $original_fees),
                        'subtotal' => $amt_formatted,
                        'pop' => $order['pop'] ?? ''
                ];
            }
        }

        // Fetch popular products
        $popular_products = [];
        $sql_popular_products = $auth->connect()->query('SELECT p.*, c.name as category_name, 
            (SELECT COUNT(DISTINCT o.order_id) 
             FROM tbl_order_cart_item oci 
             JOIN tbl_order o ON oci.order_id = o.order_id
             JOIN tbl_cart cart ON oci.cart = cart.id
             WHERE cart.product = p.product AND o.status = 3) as sold_count
            FROM tbl_product p
            LEFT JOIN tbl_category c ON p.sub_cat = c.id
            WHERE p.user = "'.$user_id.'" AND p.status = 1
            ORDER BY p.views DESC, p.created DESC
            LIMIT 3');
        
        if ($sql_popular_products && $sql_popular_products->num_rows > 0) {
            while ($product = $sql_popular_products->fetch_assoc()) {
                // Get product image from tbl_product_details (same method as products.php)
                $image_url = '';
                $product_id = $product['product'];
                
                $stmt_result = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=? LIMIT 1', 'ss', $product_id, '0');
                if ($stmt_result) {
                    $pimg_details_row = $stmt_result->fetch_assoc();
                    if ($pimg_details_row && isset($pimg_details_row["input_value"]) && !empty($pimg_details_row["input_value"])) {
                        $image_url = $auth->site_url() . '/asset/img/product/' . $pimg_details_row["input_value"];
                    }
                }
                
                $popular_products[] = [
                    'product_id' => $product['product'],
                    'name' => $product['name'],
                    'price' => $auth->naira($product['price']),
                    'image_url' => $image_url,
                    'sold_count' => (int)$product['sold_count'],
                    'stock' => (int)$product['quantity'],
                    'category' => $product['category_name'] ?? 'Uncategorized'
                ];
            }
        }

        echo json_encode(array(
            "stat" => $statArr,
            "todo" => $todoArr,
            "notice" => $noticeArr,
            "notifications" => $notifications,
            "recent_orders" => $recent_orders,
            "popular_products" => $popular_products
        ));
        exit;
    }
}

// Helper function to format time ago
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) {
        return 'just now';
    } elseif ($time < 3600) {
        $minutes = floor($time / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($time < 86400) {
        $hours = floor($time / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($time < 2592000) {
        $days = floor($time / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($time < 31536000) {
        $months = floor($time / 2592000);
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    } else {
        $years = floor($time / 31536000);
        return $years . ' year' . ($years > 1 ? 's' : '') . ' ago';
    }
}