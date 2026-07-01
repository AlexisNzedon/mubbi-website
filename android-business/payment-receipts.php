<?php
require_once '../asset/php/Auth.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => 'Invalid request',
    'data' => null
];

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Initialize Auth
$auth = new Auth();

// Helper function to send JSON response
function sendResponse($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Helper function to format currency
function formatCurrency($amount) {
    return number_format($amount, 2);
}

try {
    // Only allow GET requests
    if ($method !== 'GET') {
        $response['message'] = 'Method not allowed';
        http_response_code(405);
        sendResponse($response);
    }

    // Validate required parameters
    if (!isset($_GET['user_id']) || !isset($_GET['business_id'])) {
        $response['message'] = 'User ID and Business ID are required';
        http_response_code(400);
        sendResponse($response);
    }

    $userId = $auth->XSS(trim($_GET['user_id']));
    $businessId = $auth->XSS(trim($_GET['business_id']));
    $period = isset($_GET['period']) ? $auth->XSS(trim($_GET['period'])) : 'month';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $offset = ($page - 1) * $limit;
    
    // Validate period
    if (!in_array($period, ['today', 'week', 'month', 'year'])) {
        $period = 'month';
    }
    
    // Get date range
    $now = time();
    $today = strtotime('today');
    
    switch ($period) {
        case 'today':
            $startDate = $today;
            $endDate = $now;
            break;
        case 'week':
            $startDate = strtotime('monday this week');
            $endDate = $now;
            break;
        case 'month':
            $startDate = strtotime('first day of this month');
            $endDate = $now;
            break;
        case 'year':
            $startDate = strtotime('first day of january this year');
            $endDate = $now;
            break;
        default:
            $startDate = strtotime('-30 days');
            $endDate = $now;
            break;
    }
    
    // Get business details
    $business = $auth->getData(false, 'tbl_business', ['business' => $businessId]);
    if (!$business) {
        $response['message'] = 'Business not found';
        http_response_code(404);
        sendResponse($response);
    }
    
    // Get total earnings for the period (using actual database structure)
    $earningsQuery = "SELECT SUM(o.amt) as total_earnings FROM tbl_order o 
                      JOIN tbl_shop s ON o.shop = s.shop
                      WHERE s.business = ? AND o.paid = 1 AND o.status IN (1,2,3)
                      AND o.created BETWEEN ? AND ?";
    $earningsResult = $auth->sqlSelect($earningsQuery, 'sii', $businessId, $startDate, $endDate);
    $totalEarnings = $earningsResult ? $earningsResult->fetch_assoc()['total_earnings'] : 0;
    
    // Get total orders for the period
    $ordersQuery = "SELECT COUNT(*) as total_orders FROM tbl_order o 
                    JOIN tbl_shop s ON o.shop = s.shop
                    WHERE s.business = ? AND o.created BETWEEN ? AND ?";
    $ordersResult = $auth->sqlSelect($ordersQuery, 'sii', $businessId, $startDate, $endDate);
    $totalOrders = $ordersResult ? $ordersResult->fetch_assoc()['total_orders'] : 0;
    
    // Get completed orders for the period (paid and accepted/shipped/confirmed)
    $completedOrdersQuery = "SELECT COUNT(*) as completed_orders FROM tbl_order o 
                             JOIN tbl_shop s ON o.shop = s.shop
                             WHERE s.business = ? AND o.paid = 1 AND o.status IN (1,2,3)
                             AND o.created BETWEEN ? AND ?";
    $completedOrdersResult = $auth->sqlSelect($completedOrdersQuery, 'sii', $businessId, $startDate, $endDate);
    $completedOrders = $completedOrdersResult ? $completedOrdersResult->fetch_assoc()['completed_orders'] : 0;
    
    // Get pending orders for the period (not paid or pending)
    $pendingOrdersQuery = "SELECT COUNT(*) as pending_orders FROM tbl_order o 
                           JOIN tbl_shop s ON o.shop = s.shop
                           WHERE s.business = ? AND (o.paid = 0 OR o.status = 0)
                           AND o.created BETWEEN ? AND ?";
    $pendingOrdersResult = $auth->sqlSelect($pendingOrdersQuery, 'sii', $businessId, $startDate, $endDate);
    $pendingOrders = $pendingOrdersResult ? $pendingOrdersResult->fetch_assoc()['pending_orders'] : 0;
    
    // Get payment receipts (completed orders) with customer details
    // Using the actual database structure: tbl_order (orders), tbl_shop (shops), tbl_product_shop (product-shop relationship)
    $receiptsQuery = "SELECT o.*, u.firstname, u.lastname, u.phone, u.email, 
                             p.name as product_name, p.slug as product_slug, p.price as product_price,
                             s.shop as shop_id, s.address as shop_address
                      FROM tbl_order o 
                      JOIN tbl_user u ON o.user = u.unique_id 
                      JOIN tbl_shop s ON o.shop = s.shop
                      JOIN tbl_product_shop ps ON s.shop = ps.shop
                      JOIN tbl_product p ON ps.product = p.product 
                      WHERE s.business = ? AND o.paid = 1 AND o.status IN (1,2,3)
                      AND o.created BETWEEN ? AND ? 
                      ORDER BY o.created DESC 
                      LIMIT ? OFFSET ?";
    $receiptsResult = $auth->sqlSelect($receiptsQuery, 'siiii', $businessId, $startDate, $endDate, $limit, $offset);
    
    $paymentReceipts = [];
    if ($receiptsResult) {
        while ($row = $receiptsResult->fetch_assoc()) {
            // Get product image from product_details table
            $productImage = $auth->getData('input_value', 'tbl_product_details', [
                'product_id' => $row['product'],
                'input_name' => 0
            ]);
            
            $receipts = [
                'order_id' => $row['order_id'],
                'product_name' => $row['product_name'],
                'product_slug' => $row['product_slug'],
                'product_image' => $productImage ?: 'default.jpg',
                'amount' => (float)$row['amt'],
                'quantity' => 1, // Default quantity since it's not stored in orders table
                'status' => $row['status'],
                'payment_method' => $row['payment_method'] ?? 'Unknown',
                'customer' => [
                    'name' => $row['firstname'] . ' ' . $row['lastname'],
                    'phone' => $row['phone'],
                    'email' => $row['email']
                ],
                'order_date' => date('Y-m-d H:i:s', $row['created']),
                'timestamp' => $row['created'],
                'shop_address' => $row['shop_address'] ?? '',
                'delivery_address' => $row['address'] ?? ''
            ];
            
            $paymentReceipts[] = $receipts;
        }
    }
    
    // Get total count for pagination
    $totalCountQuery = "SELECT COUNT(*) as total FROM tbl_order o 
                        JOIN tbl_shop s ON o.shop = s.shop
                        WHERE s.business = ? AND o.paid = 1 AND o.status IN (1,2,3)
                        AND o.created BETWEEN ? AND ?";
    $totalCountResult = $auth->sqlSelect($totalCountQuery, 'sii', $businessId, $startDate, $endDate);
    $totalCount = $totalCountResult ? $totalCountResult->fetch_assoc()['total'] : 0;
    
    // Calculate conversion rate
    $conversionRate = $totalOrders > 0 ? ($completedOrders / $totalOrders) * 100 : 0;
    
    // Calculate average order value
    $averageOrderValue = $completedOrders > 0 ? $totalEarnings / $completedOrders : 0;
    
    // Get current balance (calculate from completed orders)
    $currentBalance = $totalEarnings;
    
    // Prepare response data
    $receiptsData = [
        'period' => $period,
        'date_range' => [
            'start' => date('Y-m-d', $startDate),
            'end' => date('Y-m-d', $endDate)
        ],
        'summary' => [
            'total_earnings' => formatCurrency($totalEarnings),
            'total_orders' => $totalOrders,
            'completed_orders' => $completedOrders,
            'pending_orders' => $pendingOrders,
            'conversion_rate' => round($conversionRate, 2),
            'average_order_value' => formatCurrency($averageOrderValue),
            'current_balance' => formatCurrency($currentBalance)
        ],
        'payment_receipts' => $paymentReceipts,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => ceil($totalCount / $limit),
            'total_items' => $totalCount,
            'items_per_page' => $limit
        ]
    ];
    
    $response = [
        'success' => true,
        'message' => 'Payment receipts retrieved successfully',
        'data' => $receiptsData
    ];
    
} catch (Exception $e) {
    $response['message'] = 'An error occurred: ' . $e->getMessage();
    http_response_code(500);
}

// Send JSON response
sendResponse($response);
