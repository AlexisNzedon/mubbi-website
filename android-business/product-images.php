<?php
require_once '../asset/php/Auth.php';

// Initialize response array
$response = ['success' => true, 'message' => '', 'data' => []];

try {
    // Check if the request method is POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Method not allowed. Only POST method is accepted.');
    }

    // Get action from request
    $action = isset($_POST['action']) ? trim($_POST['action']) : '';
    $user_id = isset($_POST['user_id']) ? trim($_POST['user_id']) : '';
    $product_id = isset($_POST['product_id']) ? trim($_POST['product_id']) : '';
    
    // Validate required parameters
    if (empty($action)) {
        throw new Exception('Action parameter is required');
    }
    if (empty($user_id)) {
        throw new Exception('User ID is required');
    }
    if (empty($product_id)) {
        throw new Exception('Product ID is required');
    }

    // Check if product exists
    $auth = new Auth();
    $product = $auth->getData(false, "tbl_product", ["product" => $product_id]);
    if (!$product || empty($product)) {
        throw new Exception('Product not found');
    }

    switch ($action) {
        case 'get-product-images':
            // Get all product details for this product
            $images = $auth->getData(true, "tbl_product_details", [
                "product_id" => $product_id
            ]);
            
            if (!is_array($images)) {
                $images = [];
            }
            
            if (empty($images)) {
                $response['data'] = [];
                $response['message'] = 'No images found for this product';
                break;
            }
            
            $imageUrls = [];
            // Get only image-related records (numeric input_name with non-null value)
            $imageRecords = array_filter($images, function($record) {
                if (is_array($record) && isset($record['input_name']) && isset($record['input_value'])) {
                    // Check if input_name is a number and input_value is not null
                    return is_numeric($record['input_name']) && $record['input_value'] !== 'null' && $record['input_value'] !== null;
                }
                return false;
            });
            
            foreach ($imageRecords as $image) {
                $filename = $image['input_value'];
                
                // Add .jpg extension if it's missing
                if (!pathinfo($filename, PATHINFO_EXTENSION)) {
                    $filename .= '.jpg';
                }
                
                $imageUrl = "../asset/img/product/" . $filename;
                $fullPath = __DIR__ . "/../asset/img/product/" . $filename;
                
                if (file_exists($fullPath)) {
                    $imageUrls[] = $auth->generate_url("asset/img/product/" . $filename);
                }
            }
            
            $response['data'] = $imageUrls;
            $response['message'] = 'Images retrieved successfully';
            break;

        case 'upload-product-images':
            // Handle file upload
            
            if (!isset($_FILES['images']) || empty($_FILES['images']['name'][0])) {
                throw new Exception('No images were uploaded');
            }

            $uploadedFiles = $_FILES['images'];
            $uploadedCount = 0;
            $errors = [];
            $targetDir = "../asset/img/product/";
            $imagePaths = [];
            $fileCount = count($uploadedFiles['name']);
            

            // Create directory if it doesn't exist
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            // Process each uploaded file
            foreach ($uploadedFiles['tmp_name'] as $key => $tmp_name) {
                $currentFile = $uploadedFiles['name'][$key];
                if ($uploadedFiles['error'][$key] !== UPLOAD_ERR_OK) {
                    $errors[] = 'Error uploading file: ' . $uploadedFiles['name'][$key];
                    continue;
                }

                // Generate unique filename
                $fileName = time() . '_' . $key . '_' . strtolower(str_replace(' ', '', $uploadedFiles['name'][$key]));
                $targetFilePath = $targetDir . $fileName;
                $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));

                // Check file size (5MB limit)
                if ($uploadedFiles['size'][$key] > 5000000) {
                    $errors[] = 'File too large (max 5MB): ' . $uploadedFiles['name'][$key];
                    continue;
                }

                // Allow certain file formats
                $allowedTypes = ['jpg', 'jpeg', 'png'];
                if (!in_array($fileType, $allowedTypes)) {
                    $errors[] = 'Only JPG, JPEG, and PNG files are allowed. File: ' . $uploadedFiles['name'][$key];
                    continue;
                }

                // Upload file
                if (move_uploaded_file($tmp_name, $targetFilePath)) {
                    // Save image path to database
                    $imagePath = $fileName;
                    $imageIndex = $key;
                    
                    // Check if this position already has an image
                    $existingImage = $auth->getData("id", "tbl_product_details", ["product_id" => $product_id, "input_name" => $imageIndex]);
                    
                    if ($existingImage && !empty($existingImage)) {
                        
                        // Update existing image
                        $auth->sqlUpdate("UPDATE tbl_product_details SET input_value = ? WHERE product_id = ? AND input_name = ?", 'sss', $imagePath, $product_id, $imageIndex);
                    } else {
                        // Insert new image
                        $auth->sqlInsert("INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, ?, ?, ?)", 'ssss', $product_id, $imageIndex, $imagePath, '');
                        
                    }
                    $imagePaths[] = $auth->generate_url("asset/img/product/" . $fileName);
                    $uploadedCount++;
                } else {
                    $errors[] = 'Error uploading file: ' . $uploadedFiles['name'][$key];
                }
            }

            if ($uploadedCount > 0) {
                
                $response['data'] = $imagePaths;
                $response['message'] = "Successfully uploaded product.";
                if (!empty($errors)) {
                    
                    $response['message'] .= ' Some files had errors: ' . implode(' ', $errors);
                }
            } else {
                throw new Exception('Failed to upload any images. ' . implode(' ', $errors));
            }
            break;

        case 'delete_product_image':
            $image_url = isset($_POST['image_url']) ? trim($_POST['image_url']) : '';
            if (empty($image_url)) {
                throw new Exception("Image URL is required");
            }

            // Extract filename from URL
            $filename = basename(parse_url($image_url, PHP_URL_PATH));
            $filePath = "../asset/img/product/" . $filename;

            if (file_exists($filePath)) {
                
                // Delete file from filesystem
                unlink($filePath);
                
                // Delete from database
                $result = $auth->sqlUpdate("DELETE FROM tbl_product_details WHERE product_id = ? AND input_value = ?", 
                    'ss', $product_id, $filename);
                
                if ($result !== false) {
                    
                    $response['message'] = 'Image deleted successfully';
                } else {
                    
                    throw new Exception('Failed to delete image from database');
                }
            } else {
                throw new Exception('Image file not found');
            }
            break;

        default:
            throw new Exception('Invalid action specified');
    }

} catch (Exception $e) {
    
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>
