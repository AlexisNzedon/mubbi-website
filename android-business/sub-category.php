<?php
require_once '../asset/php/Auth.php';

// Initialize response array
$response = [
    'error' => true,
    'message' => 'Invalid request',
    'subcategories' => []
];

try {
    // Check if the request is POST and has the required action
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $action = $_POST['action'];
        
        // Handle load-subcategories action
        if ($action === 'load-subcategories') {
            // Get and validate category_id
            $category_id = isset($_POST['category_id']) ? trim($_POST['category_id']) : '';
            
            if (empty($category_id)) {
                $response['message'] = 'Category ID is required';
                echo json_encode($response);
                exit;
            }
            
            // Get all active subcategories for the given category
            $subcategories = $auth->getData('table', 'tbl_category WHERE parent = '.$auth->connect()->real_escape_string($category_id).' AND status = 1 ORDER BY name ASC');
            
            if ($subcategories !== false) {
                // Format the subcategories data
                $formatted_subcategories = [];
                foreach ($subcategories as $subcategory) {
                    $formatted_subcategories[] = [
                        'id' => $subcategory['id'],
                        'subcategory_name' => $subcategory['name'] ?? ''
                    ];
                }
                
                $response = [
                    'error' => false,
                    'subcategories' => $formatted_subcategories
                ];
            } else {
                $response['message'] = 'No subcategories found for this category';
                $response['subcategories'] = [];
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
