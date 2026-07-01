<?php
require_once '../asset/php/Auth.php';

if($_SERVER['REQUEST_METHOD'] == "POST"){
    if($_POST['action'] == "add-shipping-fee"){
        $user_id = $auth->XSS($_POST['user_id']);
        $order_id = $auth->XSS($_POST['order_id']);
        $shipping_fee = $auth->XSS($_POST['shipping_fee']);
        
        // Validate input
        if(empty($order_id) || !is_numeric($shipping_fee) || $shipping_fee < 0) {
            echo json_encode(array('error' => true, 'message' => 'Invalid input parameters'));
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
        
        // Allow shipping fee updates for all payment methods (not just online)
        // This makes the feature more accessible for merchants
        
        // Check if order is still pending or accepted
        if($order['status'] > 1) {
            echo json_encode(array('error' => true, 'message' => 'Cannot modify shipping fee for shipped/delivered orders'));
            exit;
        }
        
        // Update the order with new shipping fee (don't modify the original amt)
        $update_sql = $auth->sqlUpdate(
            'UPDATE tbl_order SET fees = ?, updated = ?, paid=0,status=1 WHERE order_id = ?', 
            'iss', 
            $shipping_fee, 
            time(), 
            'OID-'.$order_id
        );
        
        if($update_sql) {
            // Log the shipping fee update
            $log_message = "Shipping fee updated to ₦" . $auth->naira($shipping_fee) . " for order " . $order_id;
            
            echo json_encode(array(
                'error' => false, 
                'message' => 'Shipping fee updated successfully',
                'shipping_fee' => $shipping_fee,
                'new_total' => $order['amt'] + $shipping_fee, // Calculate new total dynamically
                'formatted_shipping' => $auth->naira($shipping_fee),
                'formatted_total' => $auth->naira($order['amt'] + $shipping_fee)
            ));
        } else {
            echo json_encode(array('error' => true, 'message' => 'Failed to update shipping fee'));
        }
    }
    
    elseif($_POST['action'] == "get-shipping-info"){
        $user_id = $auth->XSS($_POST['user_id']);
        $order_id = $auth->XSS($_POST['order_id']);
        
        if(empty($order_id)) {
            echo json_encode(array('error' => true, 'message' => 'Order ID is required'));
            exit;
        }
        
        // Get order details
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
        
        // Get business name
        $business_name = $auth->getData('name', 'tbl_business', array('business' => $shop['business']));
        
        // Get user details
        $user = $auth->getData(false, 'tbl_user', array('unique_id' => $order['user']));
        $customer_name = $user ? $user['first_name'] . ' ' . $user['last_name'] : 'Unknown Customer';
        
        echo json_encode(array(
            'error' => false,
            'order_id' => $order_id,
            'business_name' => $business_name,
            'customer_name' => $customer_name,
            'current_shipping_fee' => $order['fees'],
            'order_amount' => $order['amt'], // Original amount without shipping
            'total_amount' => $order['amt'] + $order['fees'], // Calculate total dynamically
            'payment_method' => $order['payment_method'],
            'order_status' => $order['status'],
            'can_modify' => ($order['status'] <= 1) // Allow modification for all payment methods if status is pending or accepted
        ));
    }
    
    else {
        echo json_encode(array('error' => true, 'message' => 'Invalid action'));
    }
} else {
    echo json_encode(array('error' => true, 'message' => 'Invalid request method'));
}
?>
