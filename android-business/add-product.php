<?php
require_once '../asset/php/Auth.php';
$auth = new Auth();

// Initialize response array
$response = ['error' => false, 'message' => ''];
$errors = array();

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $errors['error'][] = 'Method not allowed. Only POST method is accepted.';
    echo json_encode(['error' => true, 'message' => $errors['error'][0]]);
    exit;
}

// Handle "upload-product-images" action: upload images only, return filenames (no product_id yet)
$action = isset($_POST['action']) ? trim($auth->XSS($_POST['action'])) : 'add-product';
if ($action === 'upload-product-images') {
    header('Content-Type: application/json');
    $user_id = isset($_POST['user_id']) ? trim($auth->XSS($_POST['user_id'])) : '';
    if (empty($user_id)) {
        echo json_encode(['error' => true, 'message' => 'User ID is required']);
        exit;
    }
    if (!isset($_FILES['images']) || empty($_FILES['images']['name'][0])) {
        echo json_encode(['error' => true, 'message' => 'No images were uploaded']);
        exit;
    }
    $targetDir = __DIR__ . '/../asset/img/product/';
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    $filenames = [];
    $uploadedFiles = $_FILES['images'];
    $fileCount = is_array($uploadedFiles['name']) ? count($uploadedFiles['name']) : 0;
    for ($key = 0; $key < $fileCount; $key++) {
        if (!isset($uploadedFiles['tmp_name'][$key]) || $uploadedFiles['error'][$key] !== UPLOAD_ERR_OK) {
            continue;
        }
        $tmp_name = $uploadedFiles['tmp_name'][$key];
        $name = $uploadedFiles['name'][$key];
        $fileName = time() . '_' . $key . '_' . strtolower(str_replace(' ', '', $name));
        $targetFilePath = $targetDir . $fileName;
        $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
        if ($uploadedFiles['size'][$key] > 5000000) {
            continue;
        }
        $allowedTypes = ['jpg', 'jpeg', 'png'];
        if (!in_array($fileType, $allowedTypes)) {
            continue;
        }
        if (move_uploaded_file($tmp_name, $targetFilePath)) {
            $filenames[] = $fileName;
        }
    }
    if (empty($filenames)) {
        echo json_encode(['error' => true, 'message' => 'Failed to upload any images. Check file type (JPG, PNG) and size (max 5MB).']);
        exit;
    }
    echo json_encode(['error' => false, 'filenames' => $filenames]);
    exit;
}

// Sanitize input
$product = 'PID-'.str_shuffle(rand(11111111111,99999999999));
$user = isset($_POST['user_id']) ? $auth->XSS($_POST['user_id']) : '';
$biz_id = isset($_POST['business_id']) ? $auth->XSS($_POST['business_id']) : '';
$shop = isset($_POST['shop_id']) ? (is_array($_POST['shop_id']) ? $_POST['shop_id'] : [$_POST['shop_id']]) : [];
$cat = isset($_POST['category_id']) ? $auth->XSS($_POST['category_id']) : '';
$name = isset($_POST['name']) ? $auth->XSS($_POST['name']) : '';
$price = isset($_POST['price']) ? $auth->XSS(str_replace(',', '', $_POST['price'])) : '';
$old_price = 0;
$qty = isset($_POST['quantity']) ? $auth->XSS($_POST['quantity']) : 1;
if ($qty === '' || $qty === 0) {
    $qty = 1;
}
$desc = isset($_POST['description']) ? $auth->XSS($_POST['description']) : '';

// Function to extract video info from URL (similar to the JavaScript version)
function extractVideoInfo($url)
{
    $videoInfo = [
        'platform' => null,
        'embedUrl' => null,
        'originalUrl' => $url,
        'videoId' => null
    ];

    // Clean the URL first - handle any URL shorteners or redirects
    $url = preg_replace('/^https?:\/\/(www\.)?(bit\.ly|t\.co|goo\.gl|tinyurl\.com|tiny\.cc)\/\w+/', '', $url);

    // YouTube - Handle all formats including shorts, shared, and mobile links
    $youtubeRegex = '/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|shorts\/|embed\/|v\/|attribution_link\?(?:.*&)?v=)|youtu\.be\/|youtube\.com\/clip\/)([\w-]{11})/i';
    preg_match($youtubeRegex, $url, $youtubeMatch);

    // Instagram - Handle all formats including shared links from stories and DMs
    $instagramRegex = '/(?:instagram\.com\/(?:p|reel|reels|tv|stories)\/|instagram\.com\/(?:[^\/]+)\/(?:p|reel|reels|tv|stories)\/)([\w-]+)(?:\/|\?|$|\s)/i';
    preg_match($instagramRegex, $url, $instagramMatch);

    // TikTok - Handle all possible shared link formats
    $tiktokPatterns = [
        '/tiktok\.com\/@[\w.-]+\/video\/(\d+)/i',
        '/vm\.tiktok\.com\/([\w]+)/i',
        '/vt\.tiktok\.com\/([\w]+)/i',
        '/tiktok\.com\/t\/([\w]+)/i',
        '/tiktok\.com\/v\/(\d+)/i',
        '/tiktok\.com\/share\/v\/(\d+)/i',
        '/snaptik\.app\/(?:.*?)(?:video|v)\/(\d+)/i',
        '/[?&]video_id=(\d+)/i'
    ];

    // Check YouTube
    if (!empty($youtubeMatch[1])) {
        $videoInfo['platform'] = 'youtube';
        $videoInfo['embedUrl'] = 'https://www.youtube.com/embed/' . $youtubeMatch[1];
        $videoInfo['videoId'] = $youtubeMatch[1];
    }
    // Check Instagram
    elseif (!empty($instagramMatch[1])) {
        $videoInfo['platform'] = 'instagram';
        $videoInfo['embedUrl'] = 'https://www.instagram.com/p/' . $instagramMatch[1] . '/embed';
        $videoInfo['videoId'] = $instagramMatch[1];
    }
    // Check TikTok
    else {
        foreach ($tiktokPatterns as $pattern) {
            if (preg_match($pattern, $url, $tiktokMatch)) {
                $videoInfo['platform'] = 'tiktok';
                $videoInfo['videoId'] = $tiktokMatch[1];
                $videoInfo['embedUrl'] = 'https://www.tiktok.com/embed/v2/' . $tiktokMatch[1];
                break;
            }
        }
    }

    return $videoInfo;
}

// Process video URL if provided
$video_platform = '';
$original_video_link = '';
$embed_video_link = '';

if (!empty($_POST['video_url'])) {
    $video_url = $auth->XSS($_POST['video_url']);
    $video_info = extractVideoInfo($video_url);
    $video_platform = $video_info['platform'];
    $embed_video_link = $video_info['embedUrl'];
    $original_video_link = $video_info['originalUrl'];
}

// Input validation
if (!preg_match("/^[a-zA-Z0-9-]*$/", $biz_id)) {
    $errors["error"][] = "Business ID is invalid";
}
if (!preg_match("/^[a-zA-Z0-9,-]*$/", implode(',', $shop))) {
    $errors["error"][] = "Shop ID is invalid";
}
if (!preg_match("/^[0-9]*$/", $cat) || strlen($cat) < 1) {
    $errors["error"][] = "Category ID is invalid";
}
if (!preg_match("/^[a-zA-Z0-9_+ -:]*$/", $name) || strlen($name) < 1) {
    $errors["error"][] = "Please check product name for characters";
}
if (!preg_match("/^[0-9 ]*$/", $price) || strlen($price) < 1) {
    $errors["error"][] = "Please check product price";
}
if (!preg_match("/^[0-9 ]*$/", $qty) || strlen($qty) < 1) {
    $errors["error"][] = "Please check product quantity";
}

// Check for duplicate product name in the same business

// Fetch business slug
$biz_slug = $auth->getData("slug", 'tbl_business', array('business' => $biz_id));

// Generate product slug from product name
$product_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

// Combine for full slug
$base_slug = strtolower($biz_slug . "/" . $product_slug);
$pslug = $base_slug;

$attempt = 0;
do {
    $check_slug = $auth->getData("slug", "tbl_product", array("user" => $user, "slug" => $pslug));
    if ($check_slug !== false) {
        // Slug exists, append random number
        $attempt++;
        $pslug = $base_slug . '-' . rand(1000,9999);
    }
} while ($check_slug !== false && $attempt < 10);
if ($check_slug !== false) {
    $errors["error"][] = "Unable to generate unique slug for product. Please try a different name.";
}

// Return errors if any validation failed
if (!empty($errors['error'])) {
    echo json_encode(['error' => true, 'message' => implode(' ', $errors['error'])]);
    exit;
}

// Parse pre-uploaded image filenames (from previous upload-product-images request)
$uploaded_image_filenames = [];
if (!empty($_POST['uploaded_image_filenames'])) {
    $decoded = json_decode($_POST['uploaded_image_filenames'], true);
    if (is_array($decoded)) {
        $uploaded_image_filenames = array_values($decoded);
    }
}

// Check subscription limits for products
$subscription_query = $auth->connect()->query("SELECT us.*, sp.max_products, sp.plan_name
    FROM tbl_user_subscriptions us 
    INNER JOIN tbl_subscription_plans sp ON us.plan_id = sp.plan_id 
    WHERE us.user_id = '$user' AND us.status = 1 
    AND (us.end_date IS NULL OR us.end_date > UNIX_TIMESTAMP())
    ORDER BY us.created_at DESC 
    LIMIT 1");

$max_products_allowed = 10; // Default to Starter plan limit
$plan_name = 'Starter';
if($subscription_query && $subscription_query->num_rows > 0) {
    $subscription = $subscription_query->fetch_assoc();
    $max_products_allowed = (int)$subscription['max_products'];
    $plan_name = $subscription['plan_name'];
} else {
    // No active subscription, get Starter plan limit
    $starter_plan = $auth->getData(false, 'tbl_subscription_plans', array('plan_id' => 'PLAN-STARTER'));
    if($starter_plan) {
        $max_products_allowed = (int)$starter_plan['max_products'];
        $plan_name = $starter_plan['plan_name'];
    }
}

// Count existing products for this user
$existing_products = $auth->connect()->query("SELECT COUNT(*) as count FROM tbl_product WHERE user = '$user' AND status != 3");
$product_count = 0;
if($existing_products && $existing_products->num_rows > 0) {
    $row = $existing_products->fetch_assoc();
    $product_count = (int)$row['count'];
}

// Check app version - if provided, enforce restrictions for version code >= 2 (or your threshold)
$app_version_code = isset($_POST['app_version_code']) ? intval($_POST['app_version_code']) : 0;
$enforce_restrictions = ($app_version_code >= 6); // Adjust threshold as needed

// Check if user has reached the limit (999999 means unlimited)
if($max_products_allowed < 999999 && $product_count >= $max_products_allowed) {
    $error_message = "You have reached your $plan_name plan limit of $max_products_allowed product(s). ";
    $error_message .= "Please upgrade your subscription plan to add more products. Visit Subscription Plans in your account settings.";
    
    if($enforce_restrictions) {
        // Newer app versions: Strict enforcement
        echo json_encode([
            'error' => true,
            'message' => $error_message,
            'limit_reached' => true,
            'current_count' => $product_count,
            'limit' => $max_products_allowed,
            'plan_name' => $plan_name
        ]);
        exit;
    } else {
        // Older app versions: Show warning but allow creation (graceful degradation)
        // Log this for monitoring
        error_log("Subscription limit warning - User: $user, Products: $product_count/$max_products_allowed, Plan: $plan_name, App Version: $app_version_code");
    }
}

// Process category inputs if any
$arr = [];
$inp = json_decode($auth->getData('inputs', 'tbl_category', ['id' => $cat]), true);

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

// Start transaction
$conn = $auth->connect();
$conn->begin_transaction();

try {
    // First, insert the main product record
    $product_stmt = $conn->prepare("INSERT INTO tbl_product (product, user, sub_cat, name, price, old_price, quantity, description, slug, status, created, updated) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)");
    if ($product_stmt === false) {
        throw new Exception('Failed to prepare product statement: ' . $conn->error);
    }
    
    $current_time = time();
    
    $product_stmt->bind_param("ssssiisssss", 
        $product, 
        $user, 
        $cat, 
        $name, 
        $price, 
        $old_price, 
        $qty, 
        $desc, 
        $pslug,
        $current_time,
        $current_time
    );
    
    if (!$product_stmt->execute()) {
        throw new Exception('Failed to insert product: ' . $product_stmt->error);
    }
    $product_stmt->close();
    
    // Insert product details using prepared statements
    $detail_stmt = $conn->prepare("INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, ?, ?, ?)");
    if ($detail_stmt === false) {
        throw new Exception('Failed to prepare product details statement: ' . $conn->error);
    }

    // Process each product detail
    foreach ($arr as $key => $val) {
        if (is_array($val) && !array_key_exists('name', $val)) {
            $val = implode(',', $val);
        }

        if (!is_array($val) && strlen($val) < 1) {
            $errors["error"][] = "Please check the [ " . $key . " ] field";
            continue;
        }

        // Set parameters for the prepared statement
        $input_name = $key;
        $input_value = is_array($val) ? $val['name'] : $val;
        $placeholder = is_array($val) ? $val['placeholder'] : null;

        $detail_stmt->bind_param("ssss", $product, $input_name, $input_value, $placeholder);

        if (!$detail_stmt->execute()) {
            throw new Exception('Failed to insert product detail: ' . $detail_stmt->error);
        }
    }

    $detail_stmt->close();

    // Add video data using prepared statements if we have video information
    if (!empty($video_platform) || !empty($original_video_link) || !empty($embed_video_link)) {
        $video_stmt = $conn->prepare("INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, ?, ?, ?)");
        if ($video_stmt === false) {
            throw new Exception('Failed to prepare video details statement: ' . $conn->error);
        }

        // Insert video platform
        $input_name = "video_platform";
        $input_value = $video_platform;
        $placeholder = "";
        $video_stmt->bind_param("ssss", $product, $input_name, $input_value, $placeholder);
        if (!$video_stmt->execute()) {
            throw new Exception('Failed to insert video platform: ' . $video_stmt->error);
        }

        // Insert original video link
        $input_name = "original_video_link";
        $input_value = $original_video_link;
        $video_stmt->bind_param("ssss", $product, $input_name, $input_value, $placeholder);
        if (!$video_stmt->execute()) {
            throw new Exception('Failed to insert original video link: ' . $video_stmt->error);
        }

        // Insert embed video link
        $input_name = "embed_video_link";
        $input_value = $embed_video_link;
        $video_stmt->bind_param("ssss", $product, $input_name, $input_value, $placeholder);
        if (!$video_stmt->execute()) {
            throw new Exception('Failed to insert embed video link: ' . $video_stmt->error);
        }

        $video_stmt->close();
    }

    // Insert product shop relations using prepared statements
    if (!empty($shop)) {
        $shop_stmt = $conn->prepare("INSERT INTO tbl_product_shop (product, business, shop, status, created, updated) VALUES (?, ?, ?, 1, ?, ?)");
        if ($shop_stmt === false) {
            throw new Exception('Failed to prepare shop statement: ' . $conn->error);
        }

        $current_time = time();
        $status = 1;

        foreach ($shop as $shop_id) {
            $shop_stmt->bind_param("sssii", $product, $biz_id, $shop_id, $current_time, $current_time);
            if (!$shop_stmt->execute()) {
                throw new Exception('Failed to insert shop relation: ' . $shop_stmt->error);
            }
        }

        $shop_stmt->close();
    }

    // Process form fields if any
    if (isset($_POST['form_fields'])) {
        $form_fields = $_POST['form_fields'];
        // If form_fields is a string, decode it
        if (is_string($form_fields)) {
            $decoded = json_decode($form_fields, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $decoded = [];
            }
            $form_fields = $decoded;
        }
        if (is_array($form_fields) && !empty($form_fields)) {
        $field_stmt = $conn->prepare("INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, ?, ?, NULL)");

        if ($field_stmt === false) {
            throw new Exception('Failed to prepare form fields statement: ' . $conn->error);
        }

        // Bind parameters inside the loop
        $field_stmt->bind_param("sss", $product, $field_name, $field_value);

        foreach ($form_fields as $field_name => $field_value) {
            // Execute the insert for each form field
            if (!$field_stmt->execute()) {
                // Continue with other fields even if one fails
                continue;
            }
        }

        $field_stmt->close();
        }
    }

    // Insert pre-uploaded product images (input_name 0, 1, 2, ... in tbl_product_details)
    if (!empty($uploaded_image_filenames)) {
        $img_detail_stmt = $conn->prepare("INSERT INTO tbl_product_details (product_id, input_name, input_value, placeholder) VALUES (?, ?, ?, '')");
        if ($img_detail_stmt === false) {
            throw new Exception('Failed to prepare product image details statement: ' . $conn->error);
        }
        foreach ($uploaded_image_filenames as $imageIndex => $fileName) {
            $inputName = (string) $imageIndex;
            $img_detail_stmt->bind_param("sss", $product, $inputName, $fileName);
            if (!$img_detail_stmt->execute()) {
                throw new Exception('Failed to insert product image detail: ' . $img_detail_stmt->error);
            }
        }
        $img_detail_stmt->close();
    }
    
    // If we got this far, commit the transaction
    $conn->commit();
    
    $success_message = 'Product added successfully';
    
    // Add warning to message for older app versions if limit was reached
    if(!$enforce_restrictions && $max_products_allowed < 999999 && $product_count >= $max_products_allowed) {
        $success_message .= '. ' . $error_message;
    }
    
    $response = [
        'error' => false,
        'message' => $success_message,
        'product_id' => $product,
        'business_id' => $biz_id
    ];
    
    // Add warning as separate field for newer app versions that can handle it
    if(!$enforce_restrictions && $max_products_allowed < 999999 && $product_count >= $max_products_allowed) {
        $response['warning'] = $error_message;
        $response['limit_info'] = [
            'current_count' => $product_count + 1, // +1 because we just created one
            'limit' => $max_products_allowed,
            'plan_name' => $plan_name
        ];
    }
    
} catch (Exception $e) {
    // Something went wrong, rollback the transaction
    if (isset($conn)) {
        $conn->rollback();
    }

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
    
    http_response_code(500);
    $response = [
        'error' => true,
        'message' => 'Failed to create product: ' . $e->getMessage()
    ];
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
