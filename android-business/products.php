<?php
require_once '../asset/php/Auth.php';
if ($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case "load-products":
            $user_id = $auth->XSS($_POST['user_id']);
            $products = $auth->getData('table','tbl_product WHERE user="'.$user_id.'" AND status<>3 ORDER BY status DESC, created DESC');
            if ($products !== false) {
                foreach ($products as $key => $product_item) {
                    $pimg_value = null;
                    if (isset($product_item["product"])) { 
                        $stmt_result = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=? LIMIT 1', 'ss', $product_item["product"], '0');
                        if ($stmt_result) {
                            $pimg_details_row = $stmt_result->fetch_assoc();
                            if ($pimg_details_row && isset($pimg_details_row["input_value"])) {
                                $pimg_value = $auth->generate_url('asset/img/product/'.$pimg_details_row["input_value"]);
                            }
                        }
                    }

                    $current_business_name = null;
                    if (isset($product_item["product"])) { 
                        $shop_stmt = $auth->sqlSelect('SELECT business FROM tbl_product_shop WHERE product = ? LIMIT 1', 's', $product_item["product"]);
                        if ($shop_stmt) {
                            $shop_row = $shop_stmt->fetch_assoc();
                            if ($shop_row && isset($shop_row['business'])) {
                                $business_id_from_shop = $shop_row['business'];
                                $biz_stmt = $auth->sqlSelect('SELECT name FROM tbl_business WHERE business = ? LIMIT 1', 's', $business_id_from_shop); 
                                if ($biz_stmt) {
                                    $biz_row = $biz_stmt->fetch_assoc();
                                    if ($biz_row && isset($biz_row['name'])) {
                                        $current_business_name = $biz_row['name'];
                                    }
                                }
                            }
                        }
                    }

                    $products[$key]['price'] = $auth->naira($product_item['price']);
                    $products[$key]['pimg'] = $pimg_value;
                    $products[$key]['business_name'] = $current_business_name;
                    $products[$key]['old_price'] = $auth->naira($product_item['old_price']);
                }
                $productsList = array('error'=>false,'productsList'=>$products);
            } else {
                // No products found, return empty array
                $productsList = array('error'=>false,'productsList'=>array());
            }
            echo json_encode($productsList);
            break;

        case "get-product-details":
            if (!isset($_POST['product_id'])) {
                echo json_encode(['error' => true, 'message' => 'Missing product_id']);
                exit;
            }
            $product_id = $auth->XSS($_POST['product_id']);
            $response = ['error' => false, 'data' => []];

            // Fetch from tbl_product
            $product_stmt = $auth->sqlSelect('SELECT * FROM tbl_product WHERE product = ? LIMIT 1', 's', $product_id);
            if ($product_stmt && $product_stmt->num_rows > 0) {
                $response['data']['product'] = $product_stmt->fetch_assoc();
            } else {
                $response['error'] = true;
                $response['message'] = 'Product not found';
                echo json_encode($response);
                exit;
            }

            // Fetch all details from tbl_product_details
            $details_stmt = $auth->sqlSelect('SELECT input_name, input_value, placeholder FROM tbl_product_details WHERE product_id = ?', 's', $product_id);
            $details = [];
            if ($details_stmt) {
                while ($row = $details_stmt->fetch_assoc()) {
                    $details[] = $row;
                }
            }
            $response['data']['product_details'] = $details;

            // Fetch all shop relations from tbl_product_shop
            $shop_stmt = $auth->sqlSelect('SELECT * FROM tbl_product_shop WHERE product = ?', 's', $product_id);
            $shops = [];
            if ($shop_stmt) {
                while ($row = $shop_stmt->fetch_assoc()) {
                    $shops[] = $row;
                }
            }
            $response['data']['product_shops'] = $shops;

            // Fetch business name via tbl_product_shop -> tbl_business
            $business_name = null;
            $shop_stmt = $auth->sqlSelect('SELECT business FROM tbl_product_shop WHERE product = ? LIMIT 1', 's', $product_id);
            if ($shop_stmt) {
                $shop_row = $shop_stmt->fetch_assoc();
                if ($shop_row && isset($shop_row['business'])) {
                    $business_id = $shop_row['business'];
                    $biz_stmt = $auth->sqlSelect('SELECT name FROM tbl_business WHERE business = ? LIMIT 1', 's', $business_id);
                    if ($biz_stmt) {
                        $biz_row = $biz_stmt->fetch_assoc();
                        if ($biz_row && isset($biz_row['name'])) {
                            $business_name = $biz_row['name'];
                        }
                    }
                }
            }
            $response['data']['business_name'] = $business_name;

            // Fetch product reviews and average rating, including reviewer name and picture
            $reviews = [];
            $average_rating = null;
            $review_stmt = $auth->sqlSelect('SELECT rating, review, user, date_created FROM tbl_reviews WHERE type="product" AND review_id = ?', 's', $product_id);
            $total_rating = 0;
            $review_count = 0;
            if ($review_stmt) {
                while ($row = $review_stmt->fetch_assoc()) {
                    // Fetch reviewer name and picture
                    $reviewer_name = null;
                    $reviewer_picture = 'avatar.png';
                    $user_id = $row['user'];
                    $user_stmt = $auth->sqlSelect('SELECT first_name, last_name, photo FROM tbl_user WHERE unique_id = ? LIMIT 1', 's', $user_id);
                    if ($user_stmt) {
                        $user_row = $user_stmt->fetch_assoc();
                        if ($user_row) {
                            $reviewer_name = trim($user_row['first_name'] . ' ' . $user_row['last_name']);
                            $reviewer_picture = !empty($user_row['photo']) ? $user_row['photo'] : 'avatar.png';
                        }
                    }
                    // Generate full URL for the picture
                    $reviewer_picture_url = $setting->generate_url('asset/img/user/' . $reviewer_picture);

                    $reviews[] = [
                        'rating' => $row['rating'],
                        'review' => $row['review'],
                        'reviewer_name' => $reviewer_name,
                        'reviewer_picture' => $reviewer_picture_url,
                        'review_date' => $setting->getDateTime($row['date_created'],"unix")
                    ];
                    $total_rating += (float)$row['rating'];
                    $review_count++;
                }
            }
            if ($review_count > 0) {
                $average_rating = $total_rating / $review_count;
            }
            $response['data']['reviews'] = $reviews;
            $response['data']['average_rating'] = $average_rating;

            echo json_encode($response);
            break;

        case "update-product":
            try {
                $product_id = isset($_POST['product_id']) ? $auth->XSS($_POST['product_id']) : '';
                $user_id = isset($_POST['user_id']) ? $auth->XSS($_POST['user_id']) : '';
                $name = isset($_POST['name']) ? $auth->XSS($_POST['name']) : '';
                $price = isset($_POST['price']) ? $auth->XSS(str_replace(',', '', $_POST['price'])) : '';
                $quantity = isset($_POST['quantity']) ? $auth->XSS($_POST['quantity']) : '';
                $description = isset($_POST['description']) ? trim($auth->XSS($_POST['description'])) : '';
                $business_id = isset($_POST['business_id']) ? $auth->XSS($_POST['business_id']) : '';
                $shop_id = isset($_POST['shop_id']) ? $auth->XSS($_POST['shop_id']) : '';
                $video_url = isset($_POST['video_url']) ? $auth->XSS($_POST['video_url']) : '';
                
                // Validation
                if (empty($product_id)) {
                    throw new Exception('Product ID is required');
                }
                
                if (empty($user_id)) {
                    throw new Exception('User ID is required');
                }
                
                // Verify product belongs to user
                $product_check = $auth->getData(false, 'tbl_product', ['product' => $product_id, 'user' => $user_id]);
                if ($product_check === false) {
                    throw new Exception('Product not found or access denied');
                }
                
                if (empty($name) || strlen($name) < 3) {
                    throw new Exception('Product name must be at least 3 characters');
                }
                
                if (!is_numeric($price) || $price <= 0) {
                    throw new Exception('Invalid product price');
                }
                
                if (!is_numeric($quantity) || $quantity < 0) {
                    throw new Exception('Invalid product quantity');
                }
                
                // Start transaction
                $conn = $auth->connect();
                $conn->begin_transaction();
                
                try {
                    // Update product basic info
                    $update_stmt = $conn->prepare("UPDATE tbl_product SET name=?, price=?, quantity=?, description=?, updated=? WHERE product=?");
                    if ($update_stmt === false) {
                        throw new Exception('Failed to prepare update statement: ' . $conn->error);
                    }
                    
                    $current_time = time();
                    $update_stmt->bind_param("sdisis", $name, $price, $quantity, $description, $current_time, $product_id);
                    
                    if (!$update_stmt->execute()) {
                        throw new Exception('Failed to update product: ' . $update_stmt->error);
                    }
                    $update_stmt->close();
                    
                    // Update product_shop relationship if shop_id and business_id provided
                    if (!empty($shop_id) && !empty($business_id)) {
                        // Delete existing shop relations for this product
                        $delete_shop_stmt = $conn->prepare("DELETE FROM tbl_product_shop WHERE product=?");
                        if ($delete_shop_stmt === false) {
                            throw new Exception('Failed to prepare delete shop statement: ' . $conn->error);
                        }
                        $delete_shop_stmt->bind_param("s", $product_id);
                        $delete_shop_stmt->execute();
                        $delete_shop_stmt->close();
                        
                        // Insert new shop relation
                        $insert_shop_stmt = $conn->prepare("INSERT INTO tbl_product_shop (product, business, shop, status, created, updated) VALUES (?, ?, ?, 1, ?, ?)");
                        if ($insert_shop_stmt === false) {
                            throw new Exception('Failed to prepare insert shop statement: ' . $conn->error);
                        }
                        $insert_shop_stmt->bind_param("sssii", $product_id, $business_id, $shop_id, $current_time, $current_time);
                        if (!$insert_shop_stmt->execute()) {
                            throw new Exception('Failed to insert shop relation: ' . $insert_shop_stmt->error);
                        }
                        $insert_shop_stmt->close();
                    }
                    
                    // Update video URL if provided
                    if (!empty($video_url)) {
                        // Check if video_platform exists, if not create it
                        $video_platform = 'youtube'; // Default
                        if (strpos($video_url, 'youtube.com') !== false || strpos($video_url, 'youtu.be') !== false) {
                            $video_platform = 'youtube';
                        } elseif (strpos($video_url, 'instagram.com') !== false) {
                            $video_platform = 'instagram';
                        } elseif (strpos($video_url, 'tiktok.com') !== false) {
                            $video_platform = 'tiktok';
                        }
                        
                        // Update or insert video_platform
                        $video_platform_update = $conn->prepare("UPDATE tbl_product_details SET input_value=? WHERE product_id=? AND input_name='video_platform'");
                        $video_platform_insert = $conn->prepare("INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, 'video_platform', ?, NULL)");
                        if ($video_platform_update && $video_platform_insert) {
                            $video_platform_update->bind_param("ss", $video_platform, $product_id);
                            $video_platform_update->execute();
                            if ($conn->affected_rows === 0) {
                                $video_platform_insert->bind_param("ss", $product_id, $video_platform);
                                $video_platform_insert->execute();
                            }
                            $video_platform_update->close();
                            $video_platform_insert->close();
                        }
                        
                        // Update or insert original_video_link
                        $original_video_update = $conn->prepare("UPDATE tbl_product_details SET input_value=? WHERE product_id=? AND input_name='original_video_link'");
                        $original_video_insert = $conn->prepare("INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, 'original_video_link', ?, NULL)");
                        if ($original_video_update && $original_video_insert) {
                            $original_video_update->bind_param("ss", $video_url, $product_id);
                            $original_video_update->execute();
                            if ($conn->affected_rows === 0) {
                                $original_video_insert->bind_param("ss", $product_id, $video_url);
                                $original_video_insert->execute();
                            }
                            $original_video_update->close();
                            $original_video_insert->close();
                        }
                        
                        // Update or insert embed_video_link (same as original for now)
                        $embed_video_update = $conn->prepare("UPDATE tbl_product_details SET input_value=? WHERE product_id=? AND input_name='embed_video_link'");
                        $embed_video_insert = $conn->prepare("INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, 'embed_video_link', ?, NULL)");
                        if ($embed_video_update && $embed_video_insert) {
                            $embed_video_update->bind_param("ss", $video_url, $product_id);
                            $embed_video_update->execute();
                            if ($conn->affected_rows === 0) {
                                $embed_video_insert->bind_param("ss", $product_id, $video_url);
                                $embed_video_insert->execute();
                            }
                            $embed_video_update->close();
                            $embed_video_insert->close();
                        }
                    }
                    
                    // Update form fields if provided
                    if (isset($_POST['form_fields']) && !empty($_POST['form_fields'])) {
                        $form_fields = $_POST['form_fields'];
                        // If form_fields is a string, decode it
                        if (is_string($form_fields)) {
                            $decoded = json_decode($form_fields, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                $form_fields = $decoded;
                            } else {
                                $form_fields = [];
                            }
                        }
                        
                        if (is_array($form_fields) && !empty($form_fields)) {
                            $update_field_stmt = $conn->prepare("UPDATE tbl_product_details SET input_value=? WHERE product_id=? AND input_name=?");
                            $insert_field_stmt = $conn->prepare("INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, ?, ?, NULL)");
                            
                            if ($update_field_stmt === false || $insert_field_stmt === false) {
                                throw new Exception('Failed to prepare form fields statements: ' . $conn->error);
                            }
                            
                            foreach ($form_fields as $field_name => $field_value) {
                                // Try to update first
                                $update_field_stmt->bind_param("sss", $field_value, $product_id, $field_name);
                                $update_field_stmt->execute();
                                
                                // If no rows affected, insert new record
                                if ($conn->affected_rows === 0) {
                                    $insert_field_stmt->bind_param("sss", $product_id, $field_name, $field_value);
                                    if (!$insert_field_stmt->execute()) {
                                        // Log error but continue with other fields
                                        error_log("Failed to insert form field: $field_name");
                                    }
                                }
                            }
                            
                            $update_field_stmt->close();
                            $insert_field_stmt->close();
                        }
                    }
                    
                    // Commit transaction
                    $conn->commit();
                    
                    echo json_encode(['error' => false, 'message' => 'Product updated successfully']);
                    
                } catch (Exception $e) {
                    // Rollback transaction on error
                    $conn->rollback();
                    throw $e;
                }
                
            } catch (Exception $e) {
                echo json_encode(['error' => true, 'message' => $e->getMessage()]);
            }
            break;

        // Add more actions here as needed

        default:
            echo json_encode(['error' => true, 'message' => 'Unknown action']);
            break;
    }
}