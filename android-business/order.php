<?php
ob_start();
require_once '../asset/php/Auth.php';
if($_SERVER['REQUEST_METHOD'] == "POST"){
    if($_POST['action'] == "load-order"){
        $user_id = $auth->XSS($_POST['user_id']);
        $bshops = $auth->getData(true,'tbl_shop',array('user'=>$user_id));
        $shop_arr = array();
        if($bshops !== false && count($bshops) > 0){
            foreach ($bshops as $bshop) {
            $shop_arr[] = '"'.$bshop["shop"].'"';
            }
        } else {
            // No shops found, add a dummy value to prevent SQL syntax error
            $shop_arr[] = '"0"';
        }
        
        $orders = $auth->getData('table','tbl_order WHERE shop IN('.implode(',', $shop_arr).')');
        $cnt = 0; // Initialize counter
        if ($orders !== false) {
            foreach ($orders as &$order) {
                $cnt++;
                $oid = str_replace('OID-','',$order["order_id"]);
                $business_id = $auth->getData('business','tbl_shop',array('shop'=>$order["shop"]));
                $user = $auth->getData(false,'tbl_user',array('unique_id'=>$order["user"]));
                $item = $auth->getData(true,'tbl_order',array('order_id'=>$order["order_id"]));
                $item_cnt = 0;
                if ($item !== false) {
                    $item_cnt = count($item);
                }
                
                // Store original numeric values for calculations
                $original_amt = (float)$order['amt'];
                $original_fees = (float)$order['fees'];
                
                $order['order_id'] = $oid;
                $order['item_count'] = 'x '.$item_cnt.' Items(s)';
                $order['business'] = $auth->getData('name','tbl_business',array('business'=>$business_id));
                $order['user'] = $user["first_name"].' '.$user["last_name"];
                $order['created'] = $auth->getDateTime($order['created'],'unix');
                
                // Map payment method to match web version exactly
                if ($order["payment_method"] == 'bank') {
                    $order['payment_method'] = 'Bank Transfer';
                } elseif ($order["payment_method"] == 'cash') {
                    $order['payment_method'] = 'Pay On Delivery';
                } elseif ($order["payment_method"] == 'online') {
                    $order['payment_method'] = 'Online Payment';
                }
                
                // Map payment status to match web version exactly
                if ($order["paid"] == 0) {
                    $order['paid'] = 'Pending';
                } elseif($order["paid"] == 1){
                    $order['paid'] = 'Paid';
                } elseif ($order["paid"] == 2) {
                    $order['paid'] = 'Payment Sent';
                } elseif ($order["paid"] == 3) {
                    $order['paid'] = 'Rejected shipping';
                }
                
                // Map order status to match web version exactly
                if ($order["status"] == 0) {
                    $order['status'] = 'Pending';
                } elseif ($order["status"] == 1) {
                    $order['status'] = 'Order Accepted';
                } elseif ($order["status"] == 2) {
                    $order['status'] = 'Order Shipped';
                } elseif ($order["status"] == 3) {
                    $order['status'] = 'Delivered';
                } elseif ($order["status"] == 4) {
                    $order['status'] = 'Dispute';
                } elseif ($order["status"] == 5) {
                    $order['status'] = 'Cancelled';
                }
                
                // Format amounts for display only at the end
                $order['amt'] = $auth->naira($original_amt);
                $order['fees'] = $auth->naira($original_fees);
                
                // Add additional fields for shipping fee management (calculate total dynamically)
                $order['shipping_fee'] = $auth->naira($original_fees);
                $order['total_amount'] = $auth->naira($original_amt + $original_fees); // Calculate total as amt + fees
                $order['subtotal'] = $auth->naira($original_amt); // Original amount without shipping
            }
        }
        if ($cnt > 0) {
            $ordersList = array('error'=>false,'orders'=>$orders);
            echo json_encode($ordersList);
        } else {
            $ordersList = array('error'=>true,'message'=>'No orders found');
            echo json_encode($ordersList);
        }
    }
    
    elseif($_POST['action'] == "get-shipping-info"){
        $user_id = $auth->XSS($_POST['user_id']);
        $order_id = $auth->XSS($_POST['order_id']);
        

        
        // Validate input
        if(empty($order_id)) {
            echo json_encode(array('error' => true, 'message' => 'Order ID is required'));
            exit;
        }
        
        // Add OID- prefix only if not already present
        if (strpos($order_id, 'OID-') !== 0) {
            $order_id = 'OID-' . $order_id;
        }

        
        // Check if user owns this order
        $order = $auth->getData(false, 'tbl_order', array('order_id' => $order_id));
        if(!$order) {
            echo json_encode(array('error' => true, 'message' => 'Order not found'));
            exit;
        }
        
        // Get shop details to verify ownership
        $shop = $auth->getData(false, 'tbl_shop', array('shop' => $order['shop']));
        if(!$shop || $shop['user'] != $user_id) {
            echo json_encode(array('error' => true, 'message' => 'Unauthorized access to this order'));
            exit;
        }
        
        // Get business details
        $business = $auth->getData(false, 'tbl_business', array('business' => $shop['business']));
        $business_name = $business ? $business['name'] : 'Unknown Business';
        
        // Get customer details
        $customer = $auth->getData(false, 'tbl_user', array('unique_id' => $order['user']));
        $customer_name = $customer ? $customer['first_name'] . ' ' . $customer['last_name'] : 'Unknown Customer';
        
        // Return order shipping info
        echo json_encode(array(
            'error' => false,
            'business_name' => $business_name,
            'customer_name' => $customer_name,
            'current_shipping_fee' => (int)$order['fees'],
            'order_amount' => (int)$order['amt'],
            'total_amount' => (int)($order['amt'] + $order['fees']),
            'payment_method' => $order['payment_method'],
            'order_status' => (int)$order['status'],
            'can_modify' => ($order['status'] == 0 || $order['status'] == 1) // Can modify pending or accepted orders
        ));
    }
    
    elseif($_POST['action'] == "add-shipping-fee"){
        $user_id = $auth->XSS($_POST['user_id']);
        $order_id = $auth->XSS($_POST['order_id']);
        $shipping_fee = (int)$auth->XSS($_POST['shipping_fee']);
        
        // Validate input
        if(empty($order_id)) {
            echo json_encode(array('error' => true, 'message' => 'Order ID is required'));
            exit;
        }
        
        if($shipping_fee < 0) {
            echo json_encode(array('error' => true, 'message' => 'Shipping fee cannot be negative'));
            exit;
        }
        
        // Add OID- prefix only if not already present
        if (strpos($order_id, 'OID-') !== 0) {
            $order_id = 'OID-' . $order_id;
        }
        
        // Check if user owns this order
        $order = $auth->getData(false, 'tbl_order', array('order_id' => $order_id));
        if(!$order) {
            echo json_encode(array('error' => true, 'message' => 'Order not found'));
            exit;
        }
        
        // Get shop details to verify ownership
        $shop = $auth->getData(false, 'tbl_shop', array('shop' => $order['shop']));
        if(!$shop || $shop['user'] != $user_id) {
            echo json_encode(array('error' => true, 'message' => 'Unauthorized access to this order'));
            exit;
        }
        
        // Check if order can be modified (only pending or accepted orders)
        if($order['status'] > 1) {
            echo json_encode(array('error' => true, 'message' => 'Cannot modify shipped/delivered orders'));
            exit;
        }
        
        // Update shipping fee and set status to accepted (1)
        $new_total = (int)$order['amt'] + $shipping_fee;
        $update_sql = $auth->sqlUpdate(
            'UPDATE tbl_order SET fees = ?, status = ?, updated = ? WHERE order_id = ?', 
            'iiss', 
            $shipping_fee,
            1, // Set status to accepted
            time(), 
            $order_id
        );
        
        if($update_sql) {
            echo json_encode(array(
                'error' => false,
                'message' => 'Order accepted and shipping fee updated successfully',
                'shipping_fee' => $shipping_fee,
                'new_total' => $new_total
            ));
        } else {
            echo json_encode(array('error' => true, 'message' => 'Failed to update shipping fee, please try again'));
        }
    }
        
    elseif($_POST['action'] == "reject-order"){
        $user_id = $auth->XSS($_POST['user_id']);
        $order_id = $auth->XSS($_POST['order_id']);
        
        // Validate input
        if(empty($order_id)) {
            echo json_encode(array('error' => true, 'message' => 'Order ID is required'));
            exit;
        }
        
        // Check if user owns this order
        $order = $auth->getData(false, 'tbl_order', array('order_id' => 'OID-'.$order_id));
        if(!$order) {
            echo json_encode(array('error' => true, 'message' => 'Order not found'));
            exit;
        }
        
        // Get shop details to verify ownership
        $shop = $auth->getData(false, 'tbl_shop', array('shop' => $order['shop']));
        if(!$shop || $shop['user'] != $user_id) {
            echo json_encode(array('error' => true, 'message' => 'Unauthorized access to this order'));
            exit;
        }
        
        // Check if order can be rejected (only pending or accepted orders)
        if($order['status'] > 1) {
            echo json_encode(array('error' => true, 'message' => 'Cannot reject shipped/delivered orders'));
            exit;
        }
        
        // Update order status to cancelled (status = 5)
        $update_sql = $auth->sqlUpdate(
            'UPDATE tbl_order SET status = ?, updated = ? WHERE order_id = ?', 
            'iss', 
            5, // Cancelled status
            time(), 
            'OID-'.$order_id
        );
        
        if($update_sql) {
            echo json_encode(array(
                'error' => false, 
                'message' => 'Order rejected successfully'
            ));
        } else {
            echo json_encode(array('error' => true, 'message' => 'Failed to reject order, please try again'));
        }
    }
    
    elseif($_POST['action'] == "mark-shipped"){
        $user_id = $auth->XSS($_POST['user_id']);
        $order_id = $auth->XSS($_POST['order_id']);
        
        // Validate input
        if(empty($order_id)) {
            echo json_encode(array('error' => true, 'message' => 'Order ID is required'));
            exit;
        }
        
        // Check if user owns this order
        $order = $auth->getData(false, 'tbl_order', array('order_id' => 'OID-'.$order_id));
        if(!$order) {
            echo json_encode(array('error' => true, 'message' => 'Order not found'));
            exit;
        }
        
        // Get shop details to verify ownership
        $shop = $auth->getData(false, 'tbl_shop', array('shop' => $order['shop']));
        if(!$shop || $shop['user'] != $user_id) {
            echo json_encode(array('error' => true, 'message' => 'Unauthorized access to this order'));
            exit;
        }
        
        // Check if order can be marked as shipped (only accepted orders)
        if($order['status'] != 1) {
            echo json_encode(array('error' => true, 'message' => 'Only accepted orders can be marked as shipped'));
            exit;
        }
        
        // Update order status to shipped (status = 2)
        $update_sql = $auth->sqlUpdate(
            'UPDATE tbl_order SET status = ?, updated = ? WHERE order_id = ?', 
            'iss', 
            2, // Shipped status
            time(), 
            'OID-'.$order_id
        );
        
        if($update_sql) {
            echo json_encode(array(
                'error' => false, 
                'message' => 'Order marked as shipped successfully'
            ));
        } else {
            echo json_encode(array('error' => true, 'message' => 'Failed to mark order as shipped, please try again'));
        }
    }
    
    elseif($_POST['action'] == "delete-order"){
        $user_id = $auth->XSS($_POST['user_id']);
        $order_id = $auth->XSS($_POST['order_id']);
        
        // Validate input
        if(empty($order_id)) {
            if(ob_get_level() > 0) {
                ob_end_clean();
            }
            echo json_encode(array('error' => true, 'message' => 'Order ID is required'));
            exit;
        }
        
        // Add OID- prefix only if not already present
        if (strpos($order_id, 'OID-') !== 0) {
            $order_id = 'OID-' . $order_id;
        }
        
        // Check if user owns this order
        $order = $auth->getData(false, 'tbl_order', array('order_id' => $order_id));
        if(!$order) {
            if(ob_get_level() > 0) {
                ob_end_clean();
            }
            echo json_encode(array('error' => true, 'message' => 'Order not found'));
            exit;
        }
        
        // Get shop details to verify ownership
        $shop = $auth->getData(false, 'tbl_shop', array('shop' => $order['shop']));
        if(!$shop || $shop['user'] != $user_id) {
            if(ob_get_level() > 0) {
                ob_end_clean();
            }
            echo json_encode(array('error' => true, 'message' => 'Unauthorized access to this order'));
            exit;
        }
        
        // Check that the order status is 5 (Cancelled)
        if($order['status'] != 5) {
            if(ob_get_level() > 0) {
                ob_end_clean();
            }
            echo json_encode(array('error' => true, 'message' => 'Only cancelled orders can be deleted'));
            exit;
        }
        
        // Get database connection
        $conn = $auth->connect();
        
        // Check if connection is valid
        if($conn === false) {
            if(ob_get_level() > 0) {
                ob_end_clean();
            }
            echo json_encode(array('error' => true, 'message' => 'Database connection failed, please try again'));
            exit;
        }
        
        // Escape order_id for SQL query
        $escaped_order_id = $conn->real_escape_string($order_id);
        
        // Delete related order cart items first
        $delete_cart_items = $conn->query("DELETE FROM tbl_order_cart_item WHERE order_id = '" . $escaped_order_id . "'");
        
        // Perform hard delete of the order
        $delete_order = $conn->query("DELETE FROM tbl_order WHERE order_id = '" . $escaped_order_id . "'");
        
        // Clean output buffer before sending JSON
        if(ob_get_level() > 0) {
            ob_end_clean();
        }
        
        // Check if deletion was successful
        if($delete_order !== false) {
            // Check affected rows to confirm deletion
            if($conn->affected_rows > 0) {
                echo json_encode(array(
                    'error' => false, 
                    'message' => 'Order deleted successfully'
                ));
            } else {
                // No rows were deleted (order might not exist)
                echo json_encode(array('error' => true, 'message' => 'Order not found or already deleted'));
            }
        } else {
            // SQL error occurred
            $error_msg = !empty($conn->error) ? $conn->error : 'Failed to delete order, please try again';
            echo json_encode(array('error' => true, 'message' => $error_msg));
        }
        exit;
    }
}
?>
