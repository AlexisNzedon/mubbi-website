<?php
require_once '../asset/php/Auth.php';
$auth = new Auth();

if($_SERVER['REQUEST_METHOD'] == "POST"){

    // Handle "upload-product-images" action: upload images only, return filenames (no product_id yet)
    if (isset($_POST['action']) && $_POST['action'] === 'upload-product-images') {
        header('Content-Type: application/json');
        $user_id = isset($_POST['user_id']) ? trim($auth->XSS($_POST['user_id'])) : '';
        if (empty($user_id)) {
            echo json_encode(['error' => true, 'message' => 'User ID is required']);
            exit;
        }
        $uploadedFiles = null;
        $filesKey = isset($_FILES['images']) ? 'images' : (isset($_FILES['images[]']) ? 'images[]' : null);
        if ($filesKey !== null && is_array($_FILES[$filesKey]['name']) && !empty($_FILES[$filesKey]['name'][0])) {
            $uploadedFiles = $_FILES[$filesKey];
        } elseif ($filesKey !== null && is_string($_FILES[$filesKey]['name']) && $_FILES[$filesKey]['error'] === UPLOAD_ERR_OK) {
            $f = $_FILES[$filesKey];
            $uploadedFiles = array('name' => array($f['name']), 'type' => array($f['type']), 'tmp_name' => array($f['tmp_name']), 'error' => array($f['error']), 'size' => array($f['size']));
        }
        if ($uploadedFiles === null) {
            echo json_encode(['error' => true, 'message' => 'No images were uploaded']);
            exit;
        }
        $targetDir = __DIR__ . '/../asset/img/product/';
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        $filenames = array();
        $allowedTypes = array('jpg', 'jpeg', 'png', 'webp');
        $fileCount = is_array($uploadedFiles['name']) ? count($uploadedFiles['name']) : 0;
        for ($key = 0; $key < $fileCount; $key++) {
            if (!isset($uploadedFiles['tmp_name'][$key]) || $uploadedFiles['error'][$key] !== UPLOAD_ERR_OK) {
                continue;
            }
            $tmp_name = $uploadedFiles['tmp_name'][$key];
            $name = $uploadedFiles['name'][$key];
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedTypes)) {
                $ext = 'jpg';
            }
            $fileName = time() . '_' . $key . '_' . preg_replace('/[^a-z0-9._-]/', '', strtolower(pathinfo($name, PATHINFO_FILENAME))) . '.' . $ext;
            $targetFilePath = $targetDir . $fileName;
            if ($uploadedFiles['size'][$key] > 5000000) {
                continue;
            }
            if (move_uploaded_file($tmp_name, $targetFilePath)) {
                $filenames[] = $fileName;
            }
        }
        if (empty($filenames)) {
            echo json_encode(['error' => true, 'message' => 'Failed to upload any images. Check file type (JPG, PNG, WEBP) and size (max 5MB).']);
            exit;
        }
        echo json_encode(['error' => false, 'filenames' => $filenames]);
        exit;
    }

    if($_POST['action'] == "add-product"){
        // Parse pre-uploaded image filenames (from previous upload-product-images request)
        $uploaded_image_filenames = array();
        if (!empty($_POST['uploaded_image_filenames'])) {
            $decoded = json_decode($_POST['uploaded_image_filenames'], true);
            if (is_array($decoded)) {
                $uploaded_image_filenames = array_values($decoded);
            }
        }

        try {
            $user_id = $auth->XSS($_POST['user_id']);
            $name = $auth->XSS($_POST['name']);
            $price = $auth->XSS($_POST['price']);
            $quantity = $auth->XSS($_POST['quantity']);
            $cat_id = $auth->XSS($_POST['cat_id']);
            $subcat_id = isset($_POST['subcat_id']) ? $auth->XSS($_POST['subcat_id']) : '';
            $description = isset($_POST['description']) ? trim($auth->XSS($_POST['description'])) : '';
            $shop_id = $auth->XSS($_POST['shop_id']);
            $business_id = $auth->XSS($_POST['business_id']);
            
            if(empty($name) || strlen($name) < 3) {
                throw new Exception('Product name must be at least 3 characters');
            }
            
            if(!is_numeric($price) || $price <= 0) {
                throw new Exception('Invalid product price');
            }
            
            if(!is_numeric($quantity) || $quantity < 0) {
                throw new Exception('Invalid product quantity');
            }
            
            $product_id = 'PID-'.rand(11111111111,99999999999);
            
            // Fetch business slug
            $biz_slug = $auth->getData("slug", 'tbl_business', array('business' => $business_id));
            
            // Generate product slug from product name
            $product_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
            
            // Combine for full slug
            $base_slug = strtolower($biz_slug . "/" . $product_slug);
            $slug = $base_slug;
            
            // Check for duplicate slug and append random number if needed
            $attempt = 0;
            do {
                $check_slug = $auth->getData("slug", "tbl_product", array("user" => $user_id, "slug" => $slug));
                if ($check_slug !== false) {
                    // Slug exists, append random number
                    $attempt++;
                    $slug = $base_slug . '-' . rand(1000,9999);
                }
            } while ($check_slug !== false && $attempt < 10);
            
            if ($check_slug !== false) {
                throw new Exception("Unable to generate unique slug for product. Please try a different name.");
            }
            
            // Use subcategory ID if provided, otherwise use category ID
            $category_id = isset($_POST['category_id']) ? $auth->XSS($_POST['category_id']) : '';
            if (!empty($category_id)) {
                $subcat_id = $category_id;
            }
            $sub_cat = !empty($subcat_id) ? $subcat_id : $cat_id;
            $flag_fast_delivery = (int) ($_POST['flag_fast_delivery'] ?? 0);
            $flag_authentic = (int) ($_POST['flag_authentic'] ?? 0);
            $flag_verified = (int) ($_POST['flag_verified'] ?? 0);
            
            // Ensure description is not empty - use empty string if null or empty
            if(empty($description) || $description === null) {
                $description = '';
            }
            
            // Insert into tbl_product
            // Note: tbl_product uses 'sub_cat' column, not 'cat_id' or 'subcat_id'
            // Format: product(string), user(string), sub_cat(string), name(string), price(double), quantity(int), description(string), slug(string), status(int), created(int), updated(int)
            // Format string: s=string, d=double, i=integer
            // Status: 0=draft, 1=published/active - Products created by marketers are automatically published
            $conn = $auth->connect();
            $hasTrust = $conn && ($chk = $conn->query("SHOW COLUMNS FROM tbl_product LIKE 'flag_fast_delivery'")) && $chk->num_rows > 0;
            $hasBiz = $conn && ($chk2 = $conn->query("SHOW COLUMNS FROM tbl_product LIKE 'business'")) && $chk2->num_rows > 0;
            $now = time();

            if ($hasTrust && $hasBiz) {
                $sql = $auth->sqlInsert(
                    'INSERT INTO tbl_product(product,user,business,sub_cat,name,price,quantity,description,slug,status,flag_fast_delivery,flag_authentic,flag_verified,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    'sssssdissiiiiii',
                    $product_id, $user_id, $business_id, $sub_cat, $name, floatval($price), intval($quantity), $description, $slug, 1,
                    $flag_fast_delivery, $flag_authentic, $flag_verified, $now, $now
                );
            } elseif ($hasTrust) {
                $sql = $auth->sqlInsert(
                    'INSERT INTO tbl_product(product,user,sub_cat,name,price,quantity,description,slug,status,flag_fast_delivery,flag_authentic,flag_verified,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    'ssssdissiiiiii',
                    $product_id, $user_id, $sub_cat, $name, floatval($price), intval($quantity), $description, $slug, 1,
                    $flag_fast_delivery, $flag_authentic, $flag_verified, $now, $now
                );
            } else {
                $sql = $auth->sqlInsert('INSERT INTO tbl_product(product,user,sub_cat,name,price,quantity,description,slug,status,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                    'ssssdissiii',
                    $product_id, $user_id, $sub_cat, $name, floatval($price), intval($quantity), $description, $slug, 1, $now, $now
                );
            }
            
            if($sql === -1) {
                throw new Exception('Failed to create product');
            }

            if (!empty($_POST['specs_json'])) {
                $specs = json_decode($_POST['specs_json'], true);
                $specTable = $conn->query("SHOW TABLES LIKE 'tbl_product_spec'");
                if (is_array($specs) && $specTable && $specTable->num_rows > 0) {
                    $sort = 0;
                    foreach ($specs as $sp) {
                        if (empty($sp['label']) || empty($sp['value'])) continue;
                        $auth->sqlInsert(
                            'INSERT INTO tbl_product_spec(product,spec_label,spec_value,sort_order,created,updated) VALUES (?,?,?,?,?,?)',
                            'sssiii',
                            $product_id,
                            $auth->XSS($sp['label']),
                            $auth->XSS($sp['value']),
                            $sort++,
                            $now,
                            $now
                        );
                    }
                }
            }
            
            // Link product to shop and business
            $auth->sqlInsert('INSERT INTO tbl_product_shop(product,shop,business) VALUES (?,?,?)',
                'sss',
                $product_id, $shop_id, $business_id
            );
            
            // Process category inputs (specifications/field options) if any
            $arr = [];
            $inp = json_decode($auth->getData('inputs', 'tbl_category', ['id' => $sub_cat]), true);
            
            if (is_array($inp)) {
                foreach ($inp as $key => $value) {
                    $fieldName = $value["name"];
                    $fieldValue = isset($_POST[$fieldName]) ? $auth->XSS($_POST[$fieldName]) : '';
                    $arr[$fieldName] = [
                        'name' => $fieldValue,
                        'placeholder' => $value["placeholder"] ?? ''
                    ];
                }
            }
            
            // Insert category inputs (specifications) into tbl_product_details
            foreach ($arr as $key => $val) {
                if (is_array($val) && !array_key_exists('name', $val)) {
                    $val = implode(',', $val);
                }
                
                if (!is_array($val) && strlen($val) < 1) {
                    // Skip empty fields, but don't throw error (some fields might be optional)
                    continue;
                }
                
                $input_name = $key;
                $input_value = is_array($val) ? $val['name'] : $val;
                $placeholder = is_array($val) ? ($val['placeholder'] ?? null) : null;
                
                $auth->sqlInsert('INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, ?, ?, ?)',
                    'ssss',
                    $product_id, $input_name, $input_value, $placeholder
                );
            }
            
            // Handle video URL if provided
            if(isset($_POST['video_url']) && !empty(trim($_POST['video_url']))) {
                $video_url = $auth->XSS($_POST['video_url']);
                $auth->sqlInsert('INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, ?, ?, ?)',
                    'ssss',
                    $product_id, 'embed_video_link', $video_url, ''
                );
            }
            
            // Handle form fields if provided
            if(isset($_POST['form_fields']) && !empty($_POST['form_fields'])) {
                $form_fields = $_POST['form_fields'];
                
                // If form_fields is a string, decode it
                if(is_string($form_fields)) {
                    $form_fields = json_decode($form_fields, true);
                    if(json_last_error() !== JSON_ERROR_NONE) {
                        $form_fields = [];
                    }
                }
                
                // Insert each form field into tbl_product_details
                if(is_array($form_fields) && !empty($form_fields)) {
                    foreach($form_fields as $field_name => $field_value) {
                        if(!empty($field_value)) {
                            $field_name = $auth->XSS($field_name);
                            $field_value = is_array($field_value) ? json_encode($field_value) : $auth->XSS($field_value);
                            
                            $auth->sqlInsert('INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, ?, ?, ?)',
                                'ssss',
                                $product_id, $field_name, $field_value, ''
                            );
                        }
                    }
                }
            }

            // Insert pre-uploaded product images (input_name 0, 1, 2, ... in tbl_product_details)
            if (!empty($uploaded_image_filenames)) {
                foreach ($uploaded_image_filenames as $imageIndex => $fileName) {
                    $inputName = (string) $imageIndex;
                    $auth->sqlInsert('INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, ?, ?, ?)',
                        'ssss',
                        $product_id, $inputName, $fileName, ''
                    );
                }
            }
            
            echo json_encode(array('error' => false, 'message' => 'Product created successfully', 'product_id' => $product_id));
            
        } catch (Exception $e) {
            // Remove pre-uploaded image files from disk when product save fails
            if (!empty($uploaded_image_filenames)) {
                $imgDir = __DIR__ . '/../asset/img/product/';
                foreach ($uploaded_image_filenames as $fileName) {
                    $path = $imgDir . $fileName;
                    if (file_exists($path) && is_file($path)) {
                        @unlink($path);
                    }
                }
            }
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "list-products"){
        try {
            $shop_id = isset($_POST['shop_id']) ? $auth->XSS($_POST['shop_id']) : null;
            $user_id = isset($_POST['user_id']) ? $auth->XSS($_POST['user_id']) : null;
            
            if($shop_id) {
                $query = "SELECT p.*, ps.shop, ps.business 
                          FROM tbl_product p
                          INNER JOIN tbl_product_shop ps ON p.product = ps.product
                          WHERE ps.shop = ?
                          ORDER BY p.created DESC";
                $result = $auth->sqlSelect($query, 's', $shop_id);
            } else if($user_id) {
                $query = "SELECT p.*, ps.shop, ps.business 
                          FROM tbl_product p
                          LEFT JOIN tbl_product_shop ps ON p.product = ps.product
                          WHERE p.user = ?
                          ORDER BY p.created DESC";
                $result = $auth->sqlSelect($query, 's', $user_id);
            } else {
                throw new Exception('Either shop_id or user_id is required');
            }
            
            $products = array();
            if($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    // Get first product image from tbl_product_details
                    $imageUrl = '';
                    $product_id = $row['product'];
                    
                    // Try to get image from tbl_product_details where input_name='0' (first image)
                    $img_result = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=? LIMIT 1', 'ss', $product_id, '0');
                    if($img_result && $img_result->num_rows > 0) {
                        $img_row = $img_result->fetch_assoc();
                        if($img_row && isset($img_row['input_value']) && !empty($img_row['input_value'])) {
                            $image_filename = $img_row['input_value'];
                            // Add .jpg extension if missing
                            if(!pathinfo($image_filename, PATHINFO_EXTENSION)) {
                                $image_filename .= '.jpg';
                            }
                            $imageUrl = $auth->generate_url('asset/img/product/' . $image_filename);
                        }
                    }
                    
                    // Add image_url to product data
                    $row['image_url'] = $imageUrl;
                    $products[] = $row;
                }
            }
            
            echo json_encode(array('error' => false, 'products' => $products));
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "get-product-details"){
        try {
            $product_id = $auth->XSS($_POST['product_id']);
            
            $product = $auth->getData(false, "tbl_product", ["product" => $product_id]);
            
            if(!$product) {
                throw new Exception('Product not found');
            }
            
            // Get product shop info
            $product_shop = $auth->getData(false, "tbl_product_shop", ["product" => $product_id]);
            
            // Get product images from tbl_product_details (input_name as numbers: 0, 1, 2, ...)
            $all_details = $auth->getData(true, 'tbl_product_details', array('product_id' => $product_id));
            $images = array();
            if (is_array($all_details)) {
                $image_rows = array();
                foreach ($all_details as $row) {
                    if (isset($row['input_name']) && isset($row['input_value']) && preg_match('/^[0-9]+$/', $row['input_name']) && !empty(trim($row['input_value']))) {
                        $image_rows[] = $row;
                    }
                }
                usort($image_rows, function ($a, $b) { return (int)$a['input_name'] - (int)$b['input_name']; });
                foreach ($image_rows as $row) {
                    $filename = $row['input_value'];
                    if (!pathinfo($filename, PATHINFO_EXTENSION)) {
                        $filename .= '.jpg';
                    }
                    $images[] = array(
                        'input_name' => $row['input_name'],
                        'image' => $filename,
                        'image_url' => $auth->generate_url('asset/img/product/' . $filename)
                    );
                }
            }
            
            $product['shop_info'] = $product_shop;
            $product['images'] = $images;
            
            echo json_encode(array('error' => false, 'product' => $product));
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "update-product"){
        try {
            $product_id = $auth->XSS($_POST['product_id']);
            $name = $auth->XSS($_POST['name']);
            $price = $auth->XSS($_POST['price']);
            $quantity = $auth->XSS($_POST['quantity']);
            $cat_id = $auth->XSS($_POST['cat_id']);
            $subcat_id = $auth->XSS($_POST['subcat_id']);
            $description = $auth->XSS($_POST['description']);
            
            if(empty($name) || strlen($name) < 3) {
                throw new Exception('Product name must be at least 3 characters');
            }
            
            if(!is_numeric($price) || $price <= 0) {
                throw new Exception('Invalid product price');
            }
            
            // Use subcategory ID if provided, otherwise use category ID
            $sub_cat = !empty($subcat_id) ? $subcat_id : $cat_id;
            
            // Note: tbl_product uses 'sub_cat' column, not 'cat_id' or 'subcat_id'
            $sql = $auth->sqlUpdate('UPDATE tbl_product SET name=?, price=?, quantity=?, sub_cat=?, description=?, updated=? WHERE product=?',
                'sdissis',
                $name, floatval($price), intval($quantity), $sub_cat, $description, time(), $product_id
            );
            
            if($sql !== -1) {
                echo json_encode(array('error' => false, 'message' => 'Product updated successfully'));
            } else {
                throw new Exception('Failed to update product');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "request-delete-code"){
        try {
            $product_id = $auth->XSS($_POST['product_id']);
            
            // Get product details
            $product = $auth->getData(false, "tbl_product", ["product" => $product_id]);
            if(!$product) {
                throw new Exception('Product not found');
            }
            
            // Get shop and business details
            $product_shop = $auth->getData(false, "tbl_product_shop", ["product" => $product_id]);
            if(!$product_shop) {
                throw new Exception('Product shop link not found');
            }
            
            $shop = $auth->getData(false, "tbl_shop", ["shop" => $product_shop['shop']]);
            if(!$shop) {
                throw new Exception('Shop not found');
            }
            
            $business = $auth->getData(false, "tbl_business", ["business" => $product_shop['business']]);
            if(!$business) {
                throw new Exception('Business not found');
            }
            
            $merchant = $auth->getData(false, "tbl_user", ["unique_id" => $product['user']]);
            if(!$merchant) {
                throw new Exception('Merchant not found');
            }
            
            // Generate verification code
            $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $user_id = $product['user'];
            $business_id = $product_shop['business'];
            $shop_id = $product_shop['shop'];
            
            // Delete old unused codes for this user and type (table has no product_id)
            $auth->connect()->query("DELETE FROM tbl_verification_codes WHERE user_id='$user_id' AND code_type='delete_product' AND used=0");
            
            // Store code in database with 5-minute expiry (include business_id/shop_id to match table structure)
            $expires_at = time() + 300; // 5 minutes
            $sql = $auth->sqlInsert(
                'INSERT INTO tbl_verification_codes(business_id,shop_id,user_id,code,code_type,created_at,expires_at,used) VALUES (?,?,?,?,?,?,?,0)', 
                'sssssii', 
                $business_id, $shop_id, $user_id, $code, 'delete_product', time(), $expires_at
            );
            
            if($sql === -1) {
                throw new Exception('Failed to generate verification code');
            }
            
            // Send email
            $merchantName = $merchant['first_name'] . ' ' . $merchant['last_name'];
            $subject = "Product Deletion Verification Code";
            $message = "
                <h2>Product Deletion Request</h2>
                <p>A request has been made to delete your product: <strong>" . htmlspecialchars($product['name']) . "</strong></p>
                <p>Product ID: <strong>" . htmlspecialchars($product_id) . "</strong></p>
                <p>Business: <strong>" . htmlspecialchars($business['name']) . "</strong></p>
                <p>Your verification code is: <strong style='font-size: 24px; color: #6200EE;'>$code</strong></p>
                <p>This code will expire in 5 minutes.</p>
                <p>If you did not request this, please ignore this email.</p>
            ";
            
            $emailSent = $auth->sendEmail($merchant['email'], $merchantName, $subject, $message);
            
            if($emailSent) {
                echo json_encode(array('error' => false, 'message' => 'Verification code sent to your email'));
            } else {
                echo json_encode(array('error' => false, 'message' => 'Verification code generated. Email sending may have failed, but you can still use the code.'));
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "request-status-change-code"){
        try {
            $product_id = $auth->XSS($_POST['product_id']);
            $new_status = intval($_POST['new_status']);
            
            // Get product details
            $product = $auth->getData(false, "tbl_product", ["product" => $product_id]);
            if(!$product) {
                throw new Exception('Product not found');
            }
            
            // Get shop and business details
            $product_shop = $auth->getData(false, "tbl_product_shop", ["product" => $product_id]);
            if(!$product_shop) {
                throw new Exception('Product shop link not found');
            }
            
            $shop = $auth->getData(false, "tbl_shop", ["shop" => $product_shop['shop']]);
            if(!$shop) {
                throw new Exception('Shop not found');
            }
            
            $business = $auth->getData(false, "tbl_business", ["business" => $product_shop['business']]);
            if(!$business) {
                throw new Exception('Business not found');
            }
            
            $merchant = $auth->getData(false, "tbl_user", ["unique_id" => $product['user']]);
            if(!$merchant) {
                throw new Exception('Merchant not found');
            }
            
            // Generate verification code
            $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $user_id = $product['user'];
            $business_id = $product_shop['business'];
            $shop_id = $product_shop['shop'];
            
            // Delete old unused codes for this user and type (table has no product_id)
            $auth->connect()->query("DELETE FROM tbl_verification_codes WHERE user_id='$user_id' AND code_type='change_product_status' AND used=0");
            
            // Store code in database with 5-minute expiry (include business_id/shop_id to match table structure)
            $expires_at = time() + 300; // 5 minutes
            $sql = $auth->sqlInsert(
                'INSERT INTO tbl_verification_codes(business_id,shop_id,user_id,code,code_type,new_status,created_at,expires_at,used) VALUES (?,?,?,?,?,?,?,?,0)', 
                'sssssiii', 
                $business_id, $shop_id, $user_id, $code, 'change_product_status', $new_status, time(), $expires_at
            );
            
            if($sql === -1) {
                throw new Exception('Failed to generate verification code');
            }
            
            // Send email
            $action_text = $new_status == 1 ? "publish" : "unpublish";
            $merchantName = $merchant['first_name'] . ' ' . $merchant['last_name'];
            $subject = "Product Status Change Verification Code";
            $message = "
                <h2>Product Status Change Request</h2>
                <p>A request has been made to $action_text your product: <strong>" . htmlspecialchars($product['name']) . "</strong></p>
                <p>Product ID: <strong>" . htmlspecialchars($product_id) . "</strong></p>
                <p>Business: <strong>" . htmlspecialchars($business['name']) . "</strong></p>
                <p>Your verification code is: <strong style='font-size: 24px; color: #6200EE;'>$code</strong></p>
                <p>This code will expire in 5 minutes.</p>
                <p>If you did not request this, please ignore this email.</p>
            ";
            
            $emailSent = $auth->sendEmail($merchant['email'], $merchantName, $subject, $message);
            
            if($emailSent) {
                echo json_encode(array('error' => false, 'message' => 'Verification code sent to your email'));
            } else {
                echo json_encode(array('error' => false, 'message' => 'Verification code generated. Email sending may have failed, but you can still use the code.'));
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "delete-product"){
        try {
            $product_id = $auth->XSS($_POST['product_id']);
            $code = isset($_POST['code']) ? trim($auth->XSS($_POST['code'])) : '';
            
            if(empty($code)) {
                throw new Exception('Verification code is required');
            }
            
            // Get product to verify it exists and get user_id (table has no product_id)
            $product = $auth->getData(false, "tbl_product", ["product" => $product_id]);
            if(!$product) {
                throw new Exception('Product not found');
            }
            $user_id = $auth->connect()->real_escape_string($product['user']);
            $code_esc = $auth->connect()->real_escape_string($code);
            
            // Verify code by user_id, code, and type
            $code_check = $auth->connect()->query("SELECT * FROM tbl_verification_codes WHERE user_id='$user_id' AND code='$code_esc' AND code_type='delete_product' AND used=0 AND expires_at > " . time());
            
            if(!$code_check || $code_check->num_rows == 0) {
                throw new Exception('Invalid or expired verification code');
            }
            
            $code_data = $code_check->fetch_assoc();
            
            // Mark code as used
            $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $code_data['id']);
            
            // Delete product images from tbl_product_details (input_name as numbers)
            $images_result = $auth->connect()->query("SELECT input_value FROM tbl_product_details WHERE product_id = '$product_id' AND input_name REGEXP '^[0-9]+$'");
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
            
            // Delete product shop link
            $auth->connect()->query("DELETE FROM tbl_product_shop WHERE product='$product_id'");
            
            // Delete product details
            $auth->connect()->query("DELETE FROM tbl_product_details WHERE product_id='$product_id'");
            
            // Remove the used verification code row
            $auth->connect()->query("DELETE FROM tbl_verification_codes WHERE id=" . $code_data['id']);
            
            // Delete product
            $sql = $auth->connect()->query("DELETE FROM tbl_product WHERE product='$product_id'");
            
            if($sql) {
                echo json_encode(array('error' => false, 'message' => 'Product deleted successfully'));
            } else {
                throw new Exception('Failed to delete product');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "publish-product"){
        try {
            $product_id = $auth->XSS($_POST['product_id']);
            $status = intval($_POST['status']); // 0=draft, 1=published, 4=unpublished
            $code = isset($_POST['code']) ? trim($auth->XSS($_POST['code'])) : '';
            
            if(empty($code)) {
                throw new Exception('Verification code is required');
            }
            
            // Get product to get user_id (table has no product_id)
            $product = $auth->getData(false, "tbl_product", ["product" => $product_id]);
            if(!$product) {
                throw new Exception('Product not found');
            }
            $user_id = $auth->connect()->real_escape_string($product['user']);
            $code_esc = $auth->connect()->real_escape_string($code);
            
            // Verify code by user_id, code, type, and new_status
            $code_check = $auth->connect()->query("SELECT * FROM tbl_verification_codes WHERE user_id='$user_id' AND code='$code_esc' AND code_type='change_product_status' AND new_status=$status AND used=0 AND expires_at > " . time());
            
            if(!$code_check || $code_check->num_rows == 0) {
                throw new Exception('Invalid or expired verification code');
            }
            
            $code_data = $code_check->fetch_assoc();
            
            // Mark code as used
            $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $code_data['id']);
            
            $sql = $auth->sqlUpdate('UPDATE tbl_product SET status=? WHERE product=?', 'is', $status, $product_id);
            
            if($sql !== -1) {
                $message = $status == 1 ? 'Product published successfully' : 'Product unpublished successfully';
                echo json_encode(array('error' => false, 'message' => $message));
            } else {
                throw new Exception('Failed to update product status');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "upload-product-image"){
        try {
            $product_id = $auth->XSS($_POST['product_id']);
            $targetDir = "../asset/img/product/";
            
            if(!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $file = $_FILES['image'];
                
                if($file['size'] > 5100000) {
                    throw new Exception("File too large. Maximum size is 5MB.");
                }
                
                $allowedTypes = array('png', 'jpg', 'jpeg', 'webp');
                $fileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                
                if(!in_array($fileType, $allowedTypes)) {
                    throw new Exception("Invalid file type. Only JPG, JPEG, PNG & WEBP files are allowed.");
                }
                
                $fileName = 'product_' . time() . '_' . rand(1000,9999) . '.' . $fileType;
                $targetFilePath = $targetDir . $fileName;
                
                if(move_uploaded_file($file['tmp_name'], $targetFilePath)) {
                    $sql = $auth->sqlInsert('INSERT INTO tbl_product_image(product,image,created) VALUES (?,?,?)',
                        'ssi',
                        $product_id, $fileName, time()
                    );
                    
                    if($sql !== -1) {
                        $image_url = $auth->generate_url('asset/img/product/' . $fileName);
                        echo json_encode(array("error" => false, "message" => "Product image uploaded successfully", "image_url" => $image_url, "image_name" => $fileName));
                    } else {
                        @unlink($targetFilePath);
                        throw new Exception("Failed to save image in database.");
                    }
                } else {
                    throw new Exception("Failed to upload file.");
                }
            } else {
                throw new Exception("No file was uploaded or there was an upload error.");
            }
            
        } catch (Exception $e) {
            echo json_encode(array("error" => true, "message" => $e->getMessage()));
        }
        exit();
    }
}
?>

