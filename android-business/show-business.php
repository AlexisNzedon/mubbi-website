<?php
require_once '../asset/php/Auth.php';

// Initialize response array
$response = [
    'error' => true,
    'message' => 'Invalid request',
    'businesses' => [],
    'shops' => []
];

try {
    // Check if the request is POST and has the required action
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $action = $_POST['action'];
        
        // Handle load-businesses action
        if ($action === 'load-businesses') {
            // Get and validate user_id
            $user_id = isset($_POST['user_id']) ? trim($_POST['user_id']) : '';
            
            if (empty($user_id)) {
                $response['message'] = 'User ID is required';
                echo json_encode($response);
                exit;
            }
            
            // Get businesses for the user
            $businesses = $auth->getData('table','tbl_business WHERE user="'.$user_id.'" AND (status=0 OR status=1 OR status=2)');
            
            if ($businesses !== false) {
                // Add shops to each business
                foreach ($businesses as &$business) {
                    $shops = $auth->getData('table','tbl_shop WHERE business="'.$business['business'].'" AND (status=0 OR status=1 OR status=2)');
                    $business['shops'] = ($shops !== false) ? $shops : [];
                }
                unset($business); // Break the reference with the last element
                
                $response = [
                    'error' => false,
                    'businesses' => $businesses
                ];
            } else {
                $response['message'] = 'No businesses found';
                $response['businesses'] = [];
            }
        }
        // Handle load-shops action
        elseif ($action === 'load-shops') {
            // Get and validate business_id and user_id
            $business_id = isset($_POST['business_id']) ? trim($_POST['business_id']) : '';
            $user_id = isset($_POST['user_id']) ? trim($_POST['user_id']) : '';
            
            if (empty($business_id)) {
                $response['message'] = 'Business ID is required';
                echo json_encode($response);
                exit;
            }
            
            if (empty($user_id)) {
                $response['message'] = 'User ID is required';
                echo json_encode($response);
                exit;
            }
            
            // Verify the business belongs to the user
            $business = $auth->getData(false, 'tbl_business', [
                'business' => $business_id,
                'user' => $user_id
            ]);
            
            if ($business === false) {
                $response['message'] = 'Business not found or access denied';
                echo json_encode($response);
                exit;
            }
            
            // Get all active shops for the business
            $shops = $auth->getData('table', 'tbl_shop WHERE business = "' . 
                $auth->connect()->real_escape_string($business_id) . 
                '" AND (status = 0 OR status = 1 OR status = 2)');
            
            if ($shops !== false) {
                // Format the shops data
                $formatted_shops = [];
                foreach ($shops as $shop) {
                    $formatted_shops[] = [
                        'shop_id' => $shop['shop'] ?? '',
                        'address' => $shop['address'] ?? '',
                        'town' => $shop['town'] ?? ''
                    ];
                }
                
                $response = [
                    'error' => false,
                    'shops' => $formatted_shops
                ];
            } else {
                $response['message'] = 'No shops found for this business';
                $response['shops'] = [];
            }
        }
    }
} catch (Exception $e) {
    $response['message'] = 'An error occurred: ' . $e->getMessage();
}

// Set the content type to JSON
header('Content-Type: application/json');
echo json_encode($response);
?>