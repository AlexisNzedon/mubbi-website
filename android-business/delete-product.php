<?php
header('Content-Type: application/json');

// Include required files
require_once __DIR__ . '/../asset/php/Auth.php';

// Initialize response array
$response = [
    'error' => true,
    'message' => 'An error occurred'
];

// Check if required parameters are provided
if (!isset($_POST['product_id']) || !isset($_POST['user_id'])) {
    $response['message'] = 'Missing required parameters';
    echo json_encode($response);
    exit;
}

// Sanitize input
$product_id = trim($_POST['product_id']);
$user_id = trim($_POST['user_id']);

// Create database connection
$db = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE);

// Check connection
if ($db->connect_error) {
    $response['message'] = 'Database connection failed';
    echo json_encode($response);
    exit;
}

// First, verify the product belongs to the user and get its status
$result = $db->query("SELECT status FROM tbl_product WHERE product = '$product_id' AND user = '$user_id'");

if ($result && $result->num_rows > 0) {
    $product = $result->fetch_assoc();
    
    // Check if product has never been published (status 0)
    if ($product['status'] == 0) {
        // Delete product images from filesystem
        $images_result = $db->query("SELECT input_value FROM tbl_product_details WHERE product_id = '$product_id' AND input_name REGEXP '^[0-9]+$'");
        if ($images_result && $images_result->num_rows > 0) {
            $image_dir = __DIR__ . "/../asset/img/product/";
            while ($img = $images_result->fetch_assoc()) {
                if (!empty($img['input_value'])) {
                    $filename = $img['input_value'];
                    // Add .jpg extension if missing
                    if (!pathinfo($filename, PATHINFO_EXTENSION)) {
                        $filename .= '.jpg';
                    }
                    $file_path = $image_dir . $filename;
                    if (file_exists($file_path)) {
                        @unlink($file_path);
                    }
                }
            }
        }
        
        // Delete all product related info
        $db->query("DELETE FROM tbl_product WHERE product = '$product_id'");
        $db->query("DELETE FROM tbl_product_details WHERE product_id = '$product_id'");
        $db->query("DELETE FROM tbl_product_shop WHERE product = '$product_id'");
        
        $response['error'] = false;
        $response['message'] = 'Product was successfully removed';
    } else {
        // For published products, mark as deleted (status 3)
        // Also delete images when marking as deleted
        $images_result = $db->query("SELECT input_value FROM tbl_product_details WHERE product_id = '$product_id' AND input_name REGEXP '^[0-9]+$'");
        if ($images_result && $images_result->num_rows > 0) {
            $image_dir = __DIR__ . "/../asset/img/product/";
            while ($img = $images_result->fetch_assoc()) {
                if (!empty($img['input_value'])) {
                    $filename = $img['input_value'];
                    // Add .jpg extension if missing
                    if (!pathinfo($filename, PATHINFO_EXTENSION)) {
                        $filename .= '.jpg';
                    }
                    $file_path = $image_dir . $filename;
                    if (file_exists($file_path)) {
                        @unlink($file_path);
                    }
                }
            }
        }
        
        $sql = $db->query("UPDATE tbl_product SET status = 3 WHERE product = '$product_id'");
        
        if ($sql) {
            $response['error'] = false;
            $response['message'] = 'Product was successfully removed';
        } else {
            $response['error'] = true;
            $response['message'] = 'Failed to remove product, try again later';
        }
    }
} else {
    $response['error'] = true;
    $response['message'] = 'Product not found or you do not have permission to delete it';
}

// Close connection
$db->close();

// Return JSON response
echo json_encode($response);
