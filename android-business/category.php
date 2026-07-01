<?php
require_once'../asset/php/Auth.php';

// Initialize response array
$response = [
    'error' => true,
    'message' => 'Invalid request',
    'categories' => []
];

try {
    // Check if the request is POST and has the required action
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $action = $_POST['action'];
        
        // Handle load-categories action
        if ($action === 'load-categories') {
            
            // Get all active categories
            $categories = $auth->getData('table', 'tbl_category WHERE status=1 ORDER BY parent ASC, name ASC');
            
            if ($categories !== false) {
                // Format the categories data
                $formatted_categories = [];
                foreach ($categories as $category) {
                    $formatted_categories[] = [
                        'id' => $category['id'] ?? '',
                        'name' => $category['name'] ?? '',
                        'parent_id' => !empty($category['parent']) ? $category['parent'] : null
                    ];
                }
                
                $response = [
                    'error' => false,
                    'categories' => $formatted_categories
                ];
            } else {
                $response['message'] = 'No categories found';
            }
        }
    }
} catch (Exception $e) {
    $response['message'] = 'An error occurred: ' . $e->getMessage();
}

echo json_encode($response);
?>