<?php
require_once '../asset/php/Auth.php';

if($_SERVER['REQUEST_METHOD'] == "POST"){

    if($_POST['action'] == "create-business"){
        $required = ['name', 'phone', 'userId', 'marketer_id'];
        $missing = [];
        
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $missing[] = $field;
            }
        }
        
        if (!empty($missing)) {
            echo json_encode(['status' => 'error', 'message' => 'Missing required fields', 'missing_fields' => $missing]);
            exit;
        }
        
        $name = $auth->XSS($_POST['name']);
        $phone = $auth->XSS($_POST['phone']);
        $phone2 = isset($_POST['phone2']) ? $auth->XSS($_POST['phone2']) : '';
        $email = isset($_POST['email']) ? $auth->XSS($_POST['email']) : '';
        $desc = isset($_POST['desc']) ? $auth->XSS($_POST['desc']) : '';
        $cart = isset($_POST['cart']) ? intval($_POST['cart']) : 1; // Default to enabled
        $user_id = $auth->XSS($_POST['userId']);
        $marketer_id = $auth->XSS($_POST['marketer_id']);
        
        // Seller-style location (state + LGA required)
        $state = isset($_POST['state']) ? trim($auth->XSS($_POST['state'])) : '';
        $lga = isset($_POST['lga']) ? trim($auth->XSS($_POST['lga'])) : '';
        $town = isset($_POST['town']) ? trim($auth->XSS($_POST['town'])) : '';
        $streetAddress = isset($_POST['address']) ? trim($auth->XSS($_POST['address'])) : '';
        $pay_on_delivery = isset($_POST['pay_on_delivery']) ? (int) $_POST['pay_on_delivery'] : 0;
        $free_shipping = isset($_POST['free_shipping']) ? (int) $_POST['free_shipping'] : 0;

        // Legacy GPS audit (optional)
        $latitude = isset($_POST['latitude']) ? trim($_POST['latitude']) : null;
        $longitude = isset($_POST['longitude']) ? trim($_POST['longitude']) : null;
        $gpsAddress = isset($_POST['gps_address']) ? $auth->XSS($_POST['gps_address']) : null;
        
        if(!preg_match("/^[a-zA-Z0-9:._ -]*$/",$name) || strlen($name)<3){
            echo json_encode(['status' => 'error', 'message' => 'Check business name field: Too small OR contain invalid characters.']);
            exit;
        }
        
        if(!preg_match("/^[0-9 ]*$/",$phone) || strlen($phone)<11){
            echo json_encode(['status' => 'error', 'message' => 'Check phone field: Only numbers are allowed.']);
            exit;
        }
        
        if(!empty($phone2) && !preg_match("/^[0-9 ]*$/",$phone2)){
            echo json_encode(['status' => 'error', 'message' => 'Check phone field: Only numbers are allowed.']);
            exit;
        }
        
        if(!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Check email field: Enter a valid e-mail address']);
            exit;
        }

        if ($state === '' || strlen($state) < 2) {
            echo json_encode(['status' => 'error', 'message' => 'Select a valid state']);
            exit;
        }
        if ($lga === '' || strlen($lga) < 2) {
            echo json_encode(['status' => 'error', 'message' => 'Select a valid LGA / city area']);
            exit;
        }
        
        // Validate GPS location data if provided (legacy)
        $location_timestamp = null;
        if (!empty($latitude) && !empty($longitude)) {
            $latitude = floatval($latitude);
            $longitude = floatval($longitude);
            
            // Validate latitude range (-90 to 90)
            if ($latitude < -90 || $latitude > 90) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid latitude value']);
                exit;
            }
            
            // Validate longitude range (-180 to 180)
            if ($longitude < -180 || $longitude > 180) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid longitude value']);
                exit;
            }
            
            $location_timestamp = time();
        } else {
            $latitude = null;
            $longitude = null;
            $gpsAddress = null;
        }
        
        try {
            // Set JSON response header
            header('Content-Type: application/json');
            
            $business_id = 'BUS-'.str_shuffle(rand(11111111111,99999999999));
            $slug = strtolower(str_replace(' ', '-', $name));
            
            $check_name = $auth->sqlSelect('SELECT business FROM tbl_business WHERE slug=?', 's', $slug);
            if ($check_name && $check_name->num_rows > 0) {
                echo json_encode(['status' => 'error', 'message' => 'Business name taken, please use another name']);
                exit;
            }
            
            if (!$user_id) {
                throw new Exception('User not authenticated');
            }
            
            // Validate marketer_id exists
            $marketer_check = $auth->getData(false, 'tbl_marketer', ['marketer_id' => $marketer_id]);
            if (!$marketer_check) {
                throw new Exception('Invalid marketer ID');
            }
            
            $sql = $auth->sqlInsert('INSERT INTO tbl_business(business,user,name,phone,phone2,email,slug,description,cart,status,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', 
                'ssssssssiiii', 
                $business_id, $user_id, $name, $phone, $phone2, $email, $slug, $desc, $cart, 1, time(), time()
            );
            
            if ($sql === -1) {
                throw new Exception('Failed to create business');
            }
            
            // Check if referral entry already exists with this business_id (avoid duplicates)
            $existing_business_referral = $auth->sqlSelect(
                'SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id=?', 
                'sss', 
                $marketer_id, 
                $user_id,
                $business_id
            );
            
            if ($existing_business_referral && $existing_business_referral->num_rows > 0) {
                // Referral entry already exists with this business_id, skip creation
                $referral_sql = true;
            } else {
                // Create or update referral tracking entry for this business
                // First check if there's an existing referral with NULL business_id (from merchant creation)
                $existing_referral = $auth->sqlSelect(
                    'SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NULL', 
                    'ss', 
                    $marketer_id, 
                    $user_id
                );
                
                if ($existing_referral && $existing_referral->num_rows > 0) {
                    // Update the existing row with the business_id and location data
                    if ($latitude !== null && $longitude !== null) {
                        $referral_sql = $auth->sqlUpdate(
                            'UPDATE tbl_marketer_referrals SET business_id=?, creation_latitude=?, creation_longitude=?, creation_address=?, creation_location_timestamp=? WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NULL', 
                            'sddsiss', 
                            $business_id,
                            $latitude,
                            $longitude,
                            $gpsAddress,
                            $location_timestamp,
                            $marketer_id, 
                            $user_id
                        );
                    } else {
                        $referral_sql = $auth->sqlUpdate(
                            'UPDATE tbl_marketer_referrals SET business_id=? WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NULL', 
                            'sss', 
                            $business_id, 
                            $marketer_id, 
                            $user_id
                        );
                    }
                } else {
                    // Create a new referral entry with location data
                    if ($latitude !== null && $longitude !== null) {
                        $referral_sql = $auth->sqlInsert(
                            'INSERT INTO tbl_marketer_referrals(marketer_id,merchant_user_id,business_id,created_at,creation_latitude,creation_longitude,creation_address,creation_location_timestamp) VALUES (?,?,?,?,?,?,?,?)', 
                            'sssiddsi', 
                            $marketer_id, 
                            $user_id, 
                            $business_id, 
                            time(),
                            $latitude,
                            $longitude,
                            $gpsAddress,
                            $location_timestamp
                        );
                    } else {
                        $referral_sql = $auth->sqlInsert(
                            'INSERT INTO tbl_marketer_referrals(marketer_id,merchant_user_id,business_id,created_at) VALUES (?,?,?,?)', 
                            'sssi', 
                            $marketer_id, 
                            $user_id, 
                            $business_id, 
                            time()
                        );
                    }
                }
                
                if ($referral_sql === -1 || $referral_sql === false) {
                    // This is critical - rollback business creation and throw exception
                    $auth->connect()->query("DELETE FROM tbl_business WHERE business='$business_id'");
                    throw new Exception('Failed to create referral tracking for business');
                }
            }

            // Primary storefront location + default shop (Seller parity — products link to shop)
            $shopTown = $town !== '' ? $town : $lga;
            $shopAddress = $streetAddress !== '' ? $streetAddress : ($state . ', ' . $lga);
            $shop_id = 'SHP-' . str_shuffle((string) rand(11111111111, 99999999999));
            $now = time();
            $shopSql = $auth->sqlInsert(
                'INSERT INTO tbl_shop(shop,user,business,state,lga,town,address,phone,pay_on_delivery,free_shipping,status,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,1,?,?)',
                'ssssssssiiii',
                $shop_id,
                $user_id,
                $business_id,
                $state,
                $lga,
                $shopTown,
                $shopAddress,
                $phone,
                $pay_on_delivery,
                $free_shipping,
                $now,
                $now
            );
            if ($shopSql === -1) {
                $auth->connect()->query("DELETE FROM tbl_business WHERE business='" . $auth->connect()->real_escape_string($business_id) . "'");
                throw new Exception('Failed to create default shop for business');
            }

            $conn = $auth->connect();
            $locTable = $conn->query("SHOW TABLES LIKE 'tbl_business_location'");
            if ($locTable && $locTable->num_rows > 0) {
                $locId = 'LOC-' . $now;
                if ($shopTown === '') {
                    $stmt = $conn->prepare(
                        'INSERT INTO tbl_business_location(location,business,state,lga,town,address,status,created,updated) VALUES (?,?,?,?,NULL,?,1,?,?)'
                    );
                    if ($stmt) {
                        $stmt->bind_param('sssssii', $locId, $business_id, $state, $lga, $shopAddress, $now, $now);
                        $stmt->execute();
                        $stmt->close();
                    }
                } else {
                    $stmt = $conn->prepare(
                        'INSERT INTO tbl_business_location(location,business,state,lga,town,address,status,created,updated) VALUES (?,?,?,?,?,?,1,?,?)'
                    );
                    if ($stmt) {
                        $stmt->bind_param('ssssssii', $locId, $business_id, $state, $lga, $shopTown, $shopAddress, $now, $now);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Business was successfully created',
                'data' => [
                    'business_id' => $business_id,
                    'shop_id' => $shop_id,
                    'slug' => $slug
                ]
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to create business: ' . $e->getMessage()]);
        }
        exit();
    }

    if($_POST['action'] == "list-businesses"){
        try {
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            $merchant_id = isset($_POST['merchant_id']) ? $auth->XSS($_POST['merchant_id']) : null;
            
            if($merchant_id) {
                // List businesses for specific merchant
                $query = "SELECT b.*, u.first_name, u.last_name, u.email 
                          FROM tbl_business b
                          INNER JOIN tbl_user u ON b.user = u.unique_id
                          WHERE b.user = ?
                          ORDER BY b.created DESC";
                $result = $auth->sqlSelect($query, 's', $merchant_id);
            } else {
                // List all businesses from referred merchants
                $query = "SELECT b.*, u.first_name, u.last_name, u.email 
                          FROM tbl_business b
                          INNER JOIN tbl_user u ON b.user = u.unique_id
                          INNER JOIN tbl_marketer_referrals mr ON b.user = mr.merchant_user_id
                          WHERE mr.marketer_id = ?
                          ORDER BY b.created DESC";
                $result = $auth->sqlSelect($query, 's', $marketer_id);
            }
            
            $businesses = array();
            if($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $businesses[] = $row;
                }
            }
            
            echo json_encode(array('error' => false, 'businesses' => $businesses));
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "get-business-details"){
        try {
            $business_id = $auth->XSS($_POST['business_id']);
            
            $business = $auth->getData(false, "tbl_business", ["business" => $business_id]);
            if (!$business) {
                throw new Exception('Business not found');
            }
            
            $user = $auth->getData(false, "tbl_user", ["unique_id" => $business['user']]);
            
            $response = array(
                'error' => false,
                'business' => array(
                    'business_id' => $business['business'],
                    'name' => $business['name'],
                    'phone' => $business['phone'],
                    'phone2' => $business['phone2'],
                    'email' => $business['email'],
                    'slug' => $business['slug'],
                    'description' => $business['description'],
                    'logo' => $business['logo'],
                    'cart' => $business['cart'],
                    'status' => $business['status'],
                    'user_id' => $business['user'],
                    'owner_name' => $user['first_name'] . ' ' . $user['last_name'],
                    'owner_email' => $user['email']
                )
            );
            
            echo json_encode($response);
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "update-business"){
        try {
            $business_id = $auth->XSS($_POST['business_id']);
            $name = $auth->XSS($_POST['name']);
            $phone = $auth->XSS($_POST['phone']);
            $phone2 = isset($_POST['phone2']) ? $auth->XSS($_POST['phone2']) : '';
            $email = isset($_POST['email']) ? $auth->XSS($_POST['email']) : '';
            $desc = isset($_POST['desc']) ? $auth->XSS($_POST['desc']) : '';
            
            if(!preg_match("/^[a-zA-Z0-9:._ -]*$/",$name) || strlen($name)<3){
                throw new Exception('Check business name field: Too small OR contain invalid characters.');
            }
            
            if(!preg_match("/^[0-9 ]*$/",$phone) || strlen($phone)<11){
                throw new Exception('Check phone field: Only numbers are allowed.');
            }
            
            if(!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Check email field: Enter a valid e-mail address');
            }
            
            $sql = $auth->sqlUpdate(
                'UPDATE tbl_business SET name=?, phone=?, phone2=?, email=?, description=?, updated=? WHERE business=?',
                'sssssis',
                $name, $phone, $phone2, $email, $desc, time(), $business_id
            );
            
            if($sql !== -1) {
                echo json_encode(array('status' => 'success', 'message' => 'Business updated successfully'));
            } else {
                throw new Exception('Failed to update business');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('status' => 'error', 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "delete-business"){
        try {
            $business_id = $auth->XSS($_POST['business_id']);
            
            $business = $auth->getData(false, "tbl_business", ["business" => $business_id]);
            if (!$business) {
                throw new Exception('Business not found');
            }
            
            // Delete business logo if exists
            if(!empty($business['logo']) && file_exists("../asset/img/business/" . $business['logo'])) {
                @unlink("../asset/img/business/" . $business['logo']);
            }
            
            $sql = $auth->connect()->query("DELETE FROM tbl_business WHERE business='$business_id'");
            
            if($sql) {
                echo json_encode(array('status' => 'success', 'message' => 'Business deleted successfully'));
            } else {
                throw new Exception('Failed to delete business');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('status' => 'error', 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "upload-business-logo"){
        try {
            $business_id = $auth->XSS($_POST['business_id']);
            $user_id = isset($_POST['user_id']) ? $auth->XSS($_POST['user_id']) : null;
            $marketer_id = isset($_POST['marketer_id']) ? $auth->XSS($_POST['marketer_id']) : null;
            $targetDir = "../asset/img/business/";
            
            if(!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            if(isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
                $file = $_FILES['logo'];
                
                if($file['size'] > 5100000) {
                    throw new Exception("File too large. Maximum size is 5MB.");
                }
                
                $allowedTypes = array('png', 'jpg', 'jpeg', 'webp');
                $fileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                
                if(!in_array($fileType, $allowedTypes)) {
                    throw new Exception("Invalid file type. Only JPG, JPEG, PNG & WEBP files are allowed.");
                }
                
                // If user_id provided, enforce ownership
                if(!empty($user_id)) {
                    $business = $auth->getData(false, "tbl_business", ["business" => $business_id, "user" => $user_id]);
                } else {
                    $business = $auth->getData(false, "tbl_business", ["business" => $business_id]);
                }
                if(!$business) {
                    throw new Exception("Business not found.");
                }

                // If marketer_id provided, enforce marketer->merchant relationship
                if(!empty($marketer_id) && !empty($user_id)) {
                    $verify = $auth->sqlSelect(
                        'SELECT 1 FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? LIMIT 1',
                        'ss',
                        $marketer_id,
                        $user_id
                    );
                    if(!$verify || $verify->num_rows === 0) {
                        throw new Exception("Access denied.");
                    }
                }
                
                $fileName = 'business_' . time() . '.' . $fileType;
                $targetFilePath = $targetDir . $fileName;
                
                if(move_uploaded_file($file['tmp_name'], $targetFilePath)) {
                    $sql = $auth->sqlUpdate('UPDATE tbl_business SET logo = ? WHERE business = ?', 'ss', $fileName, $business_id);
                    
                    if($sql) {
                        if(!empty($business['logo']) && file_exists($targetDir . $business['logo'])) {
                            @unlink($targetDir . $business['logo']);
                        }
                        
                        $logo_url = $auth->generate_url('asset/img/business/' . $fileName);
                        
                        echo json_encode(array("error" => false, "message" => "Business logo updated successfully", "logo_url" => $logo_url));
                    } else {
                        @unlink($targetFilePath);
                        throw new Exception("Failed to update logo in database.");
                    }
                } else {
                    throw new Exception("Failed to upload file.");
                }
            } else {
                $error_code = isset($_FILES['logo']['error']) ? $_FILES['logo']['error'] : 'unknown';
                throw new Exception("No file was uploaded or there was an upload error. Code: " . $error_code);
            }
            
        } catch (Exception $e) {
            echo json_encode(array("error" => true, "message" => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "update-business-status"){
        try {
            $business_id = $auth->XSS($_POST['business_id']);
            $status = $auth->XSS($_POST['status']);
            
            $sql = $auth->sqlUpdate('UPDATE tbl_business SET status=? WHERE business=?', 'is', $status, $business_id);
            
            if($sql !== -1) {
                echo json_encode(array('status' => 'success', 'message' => 'Business status updated successfully'));
            } else {
                throw new Exception('Failed to update business status');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('status' => 'error', 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "list-businesses"){
        try {
            $user_id = $auth->XSS($_POST['user_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            
            if (empty($user_id)) {
                echo json_encode(['error' => true, 'message' => 'User ID is required']);
                exit;
            }
            
            if (empty($marketer_id)) {
                echo json_encode(['error' => true, 'message' => 'Marketer ID is required']);
                exit;
            }
            
            // Verify marketer has access to this merchant (can have NULL business_id for newly created merchants)
            $verify = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=?', 'ss', $marketer_id, $user_id);
            if (!$verify || $verify->num_rows === 0) {
                echo json_encode(['error' => true, 'message' => 'Access denied. This merchant is not associated with you.']);
                exit;
            }
            
            // Get all businesses for this merchant user (include logo for display/update)
            $stmt = $auth->connect()->prepare("SELECT DISTINCT business, user, name, phone, phone2, email, slug, description, status, created, updated, logo FROM tbl_business WHERE user = ? GROUP BY business ORDER BY created DESC");
            $stmt->bind_param('s', $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $businesses = array();
            $seen_business_ids = array(); // Track seen business IDs to prevent duplicates
            
            if($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    // Ensure no duplicates and correct owner
                    if ($row['user'] === $user_id && !in_array($row['business'], $seen_business_ids)) {
                        $seen_business_ids[] = $row['business'];
                        $businesses[] = $row;
                    }
                }
            }
            
            echo json_encode(['error' => false, 'businesses' => $businesses, 'count' => count($businesses)]);
            
        } catch (Exception $e) {
            echo json_encode(['error' => true, 'message' => $e->getMessage()]);
        }
        exit();
    }

    if($_POST['action'] == "request-delete-code"){
        try {
            $business_id = $auth->XSS($_POST['business_id']);
            $user_id = $auth->XSS($_POST['user_id']);
            $email = $auth->XSS($_POST['email']);
            
            // Generate 6-digit code
            $code = rand(100000, 999999);
            
            // Get business details
            $business = $auth->getData(false, 'tbl_business', ['business' => $business_id]);
            if (!$business) {
                throw new Exception('Business not found');
            }
            
            // Store code in database with 5-minute expiry
            $created_at = time();
            $expires_at = $created_at + 300; // 5 minutes = 300 seconds
            
            // Delete any existing unused codes for this business and type
            $auth->connect()->query("DELETE FROM tbl_verification_codes WHERE business_id='$business_id' AND code_type='delete_business' AND used=0");
            
            // Insert new code
            $insert = $auth->connect()->query("INSERT INTO tbl_verification_codes (business_id, user_id, code, code_type, created_at, expires_at, used) VALUES ('$business_id', '$user_id', '$code', 'delete_business', $created_at, $expires_at, 0)");
            
            if (!$insert) {
                throw new Exception('Failed to store verification code');
            }
            
            // Get merchant name
            $merchant = $auth->getData(false, 'tbl_user', ['unique_id' => $user_id]);
            $merchantName = $merchant ? ($merchant['first_name'] . ' ' . $merchant['last_name']) : 'Merchant';
            
            // Send email with code
            $subject = "Business Deletion Verification Code";
            $message = "
                <h2>Business Deletion Request</h2>
                <p>A request has been made to delete your business: <strong>" . htmlspecialchars($business['name']) . "</strong></p>
                <p>Your verification code is: <strong style='font-size: 24px; color: #6200EE;'>$code</strong></p>
                <p>This code will expire in 5 minutes.</p>
                <p>If you did not request this, please ignore this email.</p>
            ";
            
            // Use your email sending function (4 parameters: to, toName, subject, message)
            $emailSent = $auth->sendEmail($email, $merchantName, $subject, $message);
            
            if ($emailSent) {
                echo json_encode(['status' => 'success', 'message' => 'Verification code sent to email']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to send email']);
            }
            
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        exit();
    }

    if($_POST['action'] == "delete-business"){
        try {
            $business_id = $auth->XSS($_POST['business_id']);
            $user_id = $auth->XSS($_POST['user_id']);
            $verification_code = $auth->XSS($_POST['verification_code']);
            
            // Get verification code from database
            $current_time = time();
            $code_result = $auth->connect()->query("SELECT * FROM tbl_verification_codes WHERE business_id='$business_id' AND user_id='$user_id' AND code='$verification_code' AND code_type='delete_business' AND used=0 ORDER BY created_at DESC LIMIT 1");
            
            if (!$code_result || $code_result->num_rows === 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid or expired verification code. Please request a new code.']);
                exit;
            }
            
            $code_data = $code_result->fetch_assoc();
            
            // Check if code expired (5 minutes)
            if ($current_time > $code_data['expires_at']) {
                // Mark code as used/expired
                $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $code_data['id']);
                echo json_encode(['status' => 'error', 'message' => 'Verification code expired. Please request a new code.']);
                exit;
            }
            
            // Verify business belongs to user
            $business = $auth->getData(false, 'tbl_business', ['business' => $business_id, 'user' => $user_id]);
            if (!$business) {
                echo json_encode(['status' => 'error', 'message' => 'Business not found or access denied']);
                exit;
            }
            
            // Mark code as used
            $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $code_data['id']);
            
            // Delete business
            $delete = $auth->connect()->query("DELETE FROM tbl_business WHERE business='$business_id' AND user='$user_id'");
            
            if ($delete) {
                echo json_encode(['status' => 'success', 'message' => 'Business deleted successfully']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to delete business']);
            }
            
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        exit();
    }

    if($_POST['action'] == "request-status-change-code"){
        try {
            $business_id = $auth->XSS($_POST['business_id']);
            $user_id = $auth->XSS($_POST['user_id']);
            $email = $auth->XSS($_POST['email']);
            $new_status = intval($_POST['new_status']);
            
            // Generate 6-digit code
            $code = rand(100000, 999999);
            
            // Get business details
            $business = $auth->getData(false, 'tbl_business', ['business' => $business_id]);
            if (!$business) {
                throw new Exception('Business not found');
            }
            
            // Store code in database with 5-minute expiry
            $created_at = time();
            $expires_at = $created_at + 300; // 5 minutes = 300 seconds
            
            // Delete any existing unused codes for this business and type
            $auth->connect()->query("DELETE FROM tbl_verification_codes WHERE business_id='$business_id' AND code_type='change_status' AND used=0");
            
            // Insert new code with new_status
            $insert = $auth->connect()->query("INSERT INTO tbl_verification_codes (business_id, user_id, code, code_type, new_status, created_at, expires_at, used) VALUES ('$business_id', '$user_id', '$code', 'change_status', $new_status, $created_at, $expires_at, 0)");
            
            if (!$insert) {
                throw new Exception('Failed to store verification code');
            }
            
            $action = $new_status == 1 ? 'enable' : 'disable';
            $actionText = $new_status == 1 ? 'Enable' : 'Disable';
            
            // Get merchant name
            $merchant = $auth->getData(false, 'tbl_user', ['unique_id' => $user_id]);
            $merchantName = $merchant ? ($merchant['first_name'] . ' ' . $merchant['last_name']) : 'Merchant';
            
            // Send email with code
            $subject = "Business Status Change Verification Code";
            $message = "
                <h2>Business Status Change Request</h2>
                <p>A request has been made to $action your business: <strong>" . htmlspecialchars($business['name']) . "</strong></p>
                <p>Your verification code is: <strong style='font-size: 24px; color: #6200EE;'>$code</strong></p>
                <p>This code will expire in 5 minutes.</p>
                <p>If you did not request this, please ignore this email.</p>
            ";
            
            // Use your email sending function (4 parameters: to, toName, subject, message)
            $emailSent = $auth->sendEmail($email, $merchantName, $subject, $message);
            
            if ($emailSent) {
                echo json_encode(['status' => 'success', 'message' => 'Verification code sent to email']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to send email']);
            }
            
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        exit();
    }

    if($_POST['action'] == "change-business-status"){
        try {
            $business_id = $auth->XSS($_POST['business_id']);
            $user_id = $auth->XSS($_POST['user_id']);
            $verification_code = $auth->XSS($_POST['verification_code']);
            $new_status = intval($_POST['new_status']);
            
            // Get verification code from database
            $current_time = time();
            $code_result = $auth->connect()->query("SELECT * FROM tbl_verification_codes WHERE business_id='$business_id' AND user_id='$user_id' AND code='$verification_code' AND code_type='change_status' AND used=0 ORDER BY created_at DESC LIMIT 1");
            
            if (!$code_result || $code_result->num_rows === 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid or expired verification code. Please request a new code.']);
                exit;
            }
            
            $code_data = $code_result->fetch_assoc();
            
            // Check if code expired (5 minutes)
            if ($current_time > $code_data['expires_at']) {
                // Mark code as used/expired
                $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $code_data['id']);
                echo json_encode(['status' => 'error', 'message' => 'Verification code expired. Please request a new code.']);
                exit;
            }
            
            // Verify status matches what was requested
            if ($new_status != $code_data['new_status']) {
                echo json_encode(['status' => 'error', 'message' => 'Status mismatch. Please request a new code.']);
                exit;
            }
            
            // Verify business belongs to user
            $business = $auth->getData(false, 'tbl_business', ['business' => $business_id, 'user' => $user_id]);
            if (!$business) {
                echo json_encode(['status' => 'error', 'message' => 'Business not found or access denied']);
                exit;
            }
            
            // Mark code as used
            $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $code_data['id']);
            
            // Update business status
            $update = $auth->connect()->query("UPDATE tbl_business SET status='$new_status', updated=" . time() . " WHERE business='$business_id' AND user='$user_id'");
            
            if ($update) {
                $action = $new_status == 1 ? 'enabled' : 'disabled';
                echo json_encode(['status' => 'success', 'message' => 'Business status changed successfully']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to update business status']);
            }
            
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        exit();
    }
}
?>

