<?php
require_once '../asset/php/Auth.php';

// Initialize response array
$response = [
    'error' => true,
    'message' => 'Invalid request',
    'data' => null
];

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Initialize Auth
    $auth = new Auth();
    
    // Get and sanitize input parameters
    $orderId = isset($_POST['order_id']) ? $auth->XSS(trim($_POST['order_id'])) : '';
    $userId = isset($_POST['user_id']) ? $auth->XSS(trim($_POST['user_id'])) : '';
    
    // Add OID- prefix only if not already present
    if (!empty($orderId) && strpos($orderId, 'OID-') !== 0) {
        $orderId = 'OID-' . $orderId;
    }
    

    
    // Validate required parameters
    if (empty($orderId) || empty($userId)) {
        $response['message'] = 'Missing required parameters';
        echo json_encode($response);
        exit;
    }
    
    try {
        // Get the order from database
        $order = $auth->getData(false, 'tbl_order', array('order_id' => $orderId));
        
        if (!$order) {
            $response['message'] = 'Order not found';
            echo json_encode($response);
            exit;
        }
        
        // Verify the user has access to this order
        $shop = $auth->getData(false, 'tbl_shop', array('shop' => $order['shop']));
        
        if (!$shop || $shop['user'] !== $userId) {
            $response['message'] = 'You do not have permission to view this order';
            echo json_encode($response);
            exit;
        }
        
        // Get buyer information
        $buyer = $auth->getData(false, 'tbl_user', array('unique_id' => $order['user']));
        $buyerInfo = [];
        if ($buyer) {
            $buyerInfo = [
                'id' => $buyer['unique_id'],
                'name' => trim($buyer['first_name'] . ' ' . $buyer['last_name']),
                'email' => $buyer['email'] ?? '',
                'phone' => $buyer['phone'] ?? ''
            ];
            
            // Get user's default shipping address if available
            $shippingAddress = $auth->getData(false, 'tbl_address', [
                'user' => $buyer['unique_id'],
                'status' => 1
            ]);
            
            if ($shippingAddress) {
                $buyerInfo['shipping_address'] = [
                    'address' => $shippingAddress['address'] ?? '',
                    'city' => $shippingAddress['city'] ?? '',
                    'state' => $shippingAddress['state'] ?? '',
                    'country' => $shippingAddress['country'] ?? '',
                    'postal_code' => $shippingAddress['postal_code'] ?? ''
                ];
            }
        }
        
        // Format order status
        $statusCode = (int)$order['status'];
        $statusText = [
            0 => 'Pending',
            1 => 'Order Accepted',
            2 => 'Shipped',
            3 => 'Delivered',
            4 => 'Dispute',
            5 => 'Cancelled'
        ][$statusCode] ?? 'Unknown';
        
        // Format payment method based on pay_on_delivery field
        $paymentMethod = [
            0 => 'Bank Transfer',
            1 => 'Pay on Delivery',
            2 => 'Online Payment'
        ][$order['pay_on_delivery'] ?? 0] ?? 'Unknown';
        
        // Get business information
        $business = [];
        if ($shop) {
            $business = $auth->getData(false, 'tbl_business', array('business' => $shop['business']));
        }
        
        // Get order items with variations
        $items = [];
        $cartItems = $auth->getData(true, 'tbl_order_cart_item', array('order_id' => $order['order_id']));
        $subtotal = 0;
        $shippingTotal = 0;
        
        if ($cartItems) {
            foreach ($cartItems as $cartItem) {
                $cart = $auth->getData(false, 'tbl_cart', array('id' => $cartItem['cart']));
                if ($cart) {
                    $product = $auth->getData(false, 'tbl_product', array('product' => $cart['product']));
                    if ($product) {
                        // Calculate shipping for this item
                        $shippingFee = (float)$auth->getData('price', 'tbl_shipment', array(
                            'shop' => $order['shop'],
                            'state' => $order['state']
                        )) ?? 0;
                        $itemShipping = $shippingFee * $cart['quantity'];
                        $itemSubtotal = $product['price'] * $cart['quantity'];
                        
                        $items[] = [
                            'id' => $product['product'],
                            'name' => $product['name'],
                            'quantity' => (int)$cart['quantity'],
                            'price' => (float)$product['price'],
                            'price_formatted' => $auth->naira($product['price']),
                            'total' => $itemSubtotal,
                            'total_formatted' => $auth->naira($itemSubtotal),
                            'shipping_fee' => $itemShipping,
                            'shipping_fee_formatted' => $auth->naira($itemShipping)
                        ];
                        
                        $subtotal += $itemSubtotal;
                        $shippingTotal += $itemShipping;
                    }
                }
            }
        }
        
        // Calculate totals (use order values as source of truth)
        $subtotal = (float)$order['amt'];
        $shipping = (float)$order['fees'];
        $total = $subtotal + $shipping;
        
        // Get payment status
        $paymentStatus = 'Pending';
        if ($order['paid'] == 1) {
            $paymentStatus = 'Paid';
        } elseif ($order['paid'] == 2) {
            $paymentStatus = 'Payment Proof Uploaded';
        }
        
        // Get proof of payment if exists
        $proofOfPayment = null;
        if (!empty($order['pop'])) {
            $proofOfPayment = $auth->generate_url('asset/img/pop/'.$order['pop']);
        }
        
        // Format dates
        $created = date('F j, Y, g:i a', $order['created']);
        
        // Determine available actions based on order status
        $canCancel = in_array($statusCode, [0, 1]);
        $canContactSeller = true;
        $canTrack = in_array($statusCode, [1, 2]);
        $canRate = $statusCode === 3;
        $canConfirmPayment = $statusCode === 0 && $order['paid'] == 2; // Pending with proof uploaded
        $canMarkShipped = $statusCode === 1 && $order['paid'] == 1; // Order accepted and paid
        
        // Build response data
        $response = [
            'error' => false,
            'message' => 'Order details retrieved successfully',
            'data' => [
                // Order Information
                'order_id' => str_replace('OID-', '', $order['order_id']),
                'order_number' => $order['order_id'],
                'date_created' => $created,
                'date_created_timestamp' => (int)$order['created'],
                
                // Status Information
                'status' => [
                    'code' => $statusCode,
                    'text' => $statusText,
                    'is_completed' => $statusCode === 3,
                    'is_cancelled' => $statusCode === 5,
                    'is_disputed' => $statusCode === 4
                ],
                
                // Payment Information
                'payment' => [
                    'method' => $paymentMethod,
                    'status' => $paymentStatus,
                    'is_paid' => $order['paid'] == 1,
                    'proof_of_payment' => $proofOfPayment
                ],
                
                // Shipping Information
                'shipping' => [
                    'address' => [
                        'full' => $order['info'] ?? 'Not specified',
                        'details' => $order['address'] ?? null,
                        'state' => $order['state'] ?? '',
                        'lga' => $order['lga'] ?? ''
                    ]
                ],
                
                // Business Information
                'business' => [
                    'id' => $business['business'] ?? '',
                    'name' => $business['name'] ?? 'Unknown Business',
                    'logo' => !empty($business['logo']) ? $auth->generate_url('asset/img/'.$business['logo']) : $auth->generate_url('asset/img/default-business.jpg'),
                    'contact' => [
                        'phone' => $shop['phone'] ?? $business['phone'] ?? '',
                        'email' => $business['email'] ?? ''
                    ],
                    'address' => [
                        'address' => $shop['address'] ?? '',
                        'town' => $shop['town'] ?? '',
                        'state' => $shop['state'] ?? ''
                    ]
                ],
                
                // Buyer Information
                'buyer' => $buyerInfo,
                
                // Order Items
                'items' => $items,
                
                // Order Totals
                'totals' => [
                    'subtotal' => [
                        'amount' => $subtotal,
                        'formatted' => $auth->naira($subtotal)
                    ],
                    'shipping' => [
                        'amount' => $shipping,
                        'formatted' => $auth->naira($shipping)
                    ],
                    'total' => [
                        'amount' => $total,
                        'formatted' => $auth->naira($total)
                    ]
                ],
                
                // Available Actions
                'actions' => [
                    'can_cancel' => $canCancel,
                    'can_contact_seller' => $canContactSeller,
                    'can_track' => $canTrack,
                    'can_rate' => $canRate,
                    'can_confirm_payment' => $canConfirmPayment,
                    'can_mark_shipped' => $canMarkShipped
                ],
            ]
        ];
        
    } catch (Exception $e) {
        $response['message'] = 'An error occurred: ' . $e->getMessage();
    }
} else {
    $response['message'] = 'Invalid request method';
}

// Set JSON content type header
header('Content-Type: application/json');
echo json_encode($response);
