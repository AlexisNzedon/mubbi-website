<?php
require_once '../asset/php/Auth.php';

if($_SERVER['REQUEST_METHOD'] == "POST"){

    if($_POST['action'] == "create-shop"){
        try {
            $business_id = $auth->XSS($_POST['business_id']);
            $user_id = $auth->XSS($_POST['user_id']);
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            $state = $auth->XSS($_POST['state']);
                $lga = $auth->XSS($_POST['lga']);
                $town = $auth->XSS($_POST['town']);
                $address = $auth->XSS($_POST['address']);
                $phone = isset($_POST['phone']) ? $auth->XSS($_POST['phone']) : '';
                $pay_on_delivery = isset($_POST['pay_on_delivery']) ? intval($_POST['pay_on_delivery']) : 0;
                $free_shipping = isset($_POST['free_shipping']) ? intval($_POST['free_shipping']) : 0;
                
                // Validation
            if (empty($business_id)) {
                throw new Exception('Business ID is required');
            }
            if (!preg_match("/^[a-zA-Z_ -]*$/", $state) || strlen($state) < 3) {
                throw new Exception('State: Invalid characters OR Too small (minimum 3 characters)');
            }
            if (!preg_match("/^[a-zA-Z_ -]*$/", $lga) || strlen($lga) < 3) {
                throw new Exception('LGA/City: Invalid characters OR Too small (minimum 3 characters)');
            }
            if (!preg_match("/^[a-zA-Z_ -]*$/", $town) || strlen($town) < 3) {
                throw new Exception('Town: Invalid characters OR Too small (minimum 3 characters)');
            }
            if (strlen($address) < 5) {
                throw new Exception('Address: Too small (minimum 5 characters)');
            }
            if (!empty($phone) && (!preg_match("/^[0-9 ]*$/", $phone) || strlen($phone) < 11)) {
                throw new Exception('Phone: Invalid characters OR Too small (minimum 11 digits)');
            }
            
            // Verify marketer has access to this merchant (must have at least one business)
            $verify = $auth->sqlSelect('SELECT * FROM tbl_marketer_referrals WHERE marketer_id=? AND merchant_user_id=? AND business_id IS NOT NULL', 'ss', $marketer_id, $user_id);
            if (!$verify || $verify->num_rows === 0) {
                throw new Exception('Access denied. You must create a business for this merchant first.');
            }
            
            // Verify business belongs to user
            $business = $auth->getData(false, 'tbl_business', array('business' => $business_id, 'user' => $user_id));
            if (!$business) {
                throw new Exception('Business not found or access denied');
            }
            
            // Generate unique shop ID
            $shop_id = 'SHP-'.str_shuffle(rand(11111111111,99999999999));
            
                    // Create shop
                    $sql = $auth->sqlInsert(
                        'INSERT INTO tbl_shop(shop,user,business,state,lga,town,address,phone,pay_on_delivery,free_shipping,status,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,1,?,?)', 
                        'ssssssssiiii', 
                        $shop_id, $user_id, $business_id, $state, $lga, $town, $address, $phone, $pay_on_delivery, $free_shipping, time(), time()
                    );
            
            if($sql !== -1) {
                echo json_encode(array('error' => false, 'message' => 'Shop created successfully', 'shop_id' => $shop_id));
            } else {
                throw new Exception('Failed to create shop');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "list-shops"){
        try {
            $business_id = $auth->XSS($_POST['business_id']);
            
            $shops = $auth->getData(true, "tbl_shop", ["business" => $business_id]);
            
            if($shops === false) {
                $shops = array();
            }
            
            echo json_encode(array('error' => false, 'shops' => $shops));
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "update-shop"){
        try {
            $shop_id = $auth->XSS($_POST['shop_id']);
            $shop_name = $auth->XSS($_POST['shop_name']);
            $address = $auth->XSS($_POST['address']);
            $state = $auth->XSS($_POST['state']);
            $lga = $auth->XSS($_POST['lga']);
            
            if(empty($shop_name) || strlen($shop_name) < 3) {
                throw new Exception('Shop name must be at least 3 characters');
            }
            
            $sql = $auth->sqlUpdate('UPDATE tbl_shop SET name=?, address=?, state=?, lga=? WHERE shop=?',
                'sssss',
                $shop_name, $address, $state, $lga, $shop_id
            );
            
            if($sql !== -1) {
                echo json_encode(array('error' => false, 'message' => 'Shop updated successfully'));
            } else {
                throw new Exception('Failed to update shop');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "delete-shop"){
        try {
            $shop_id = $auth->XSS($_POST['shop_id']);
            
            // Check if shop has products
            $product_count = $auth->connect()->query("SELECT COUNT(*) as count FROM tbl_product_shop WHERE shop='$shop_id'")->fetch_assoc()['count'];
            
            if($product_count > 0) {
                throw new Exception('Cannot delete shop with products. Please delete or move products first.');
            }
            
            $sql = $auth->connect()->query("DELETE FROM tbl_shop WHERE shop='$shop_id'");
            
            if($sql) {
                echo json_encode(array('error' => false, 'message' => 'Shop deleted successfully'));
            } else {
                throw new Exception('Failed to delete shop');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

            if($_POST['action'] == "get-shop-details"){
                try {
                    $shop_id = $auth->XSS($_POST['shop_id']);
                    
                    $shop = $auth->getData(false, "tbl_shop", ["shop" => $shop_id]);
                    
                    if(!$shop) {
                        throw new Exception('Shop not found');
                    }
                    
                    echo json_encode(array('error' => false, 'shop' => $shop));
                    
                } catch (Exception $e) {
                    echo json_encode(array('error' => true, 'message' => $e->getMessage()));
                }
                exit();
            }

            if($_POST['action'] == "request-status-change-code"){
                try {
                    $shop_id = $auth->XSS($_POST['shop_id']);
                    $new_status = intval($_POST['new_status']);
                    
                    // Get shop and business details
                    $shop = $auth->getData(false, "tbl_shop", ["shop" => $shop_id]);
                    if(!$shop) {
                        throw new Exception('Shop not found');
                    }
                    
                    $business = $auth->getData(false, "tbl_business", ["business" => $shop['business']]);
                    if(!$business) {
                        throw new Exception('Business not found');
                    }
                    
                    $merchant = $auth->getData(false, "tbl_user", ["unique_id" => $shop['user']]);
                    if(!$merchant) {
                        throw new Exception('Merchant not found');
                    }
                    
                    // Generate verification code
                    $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
                    
                    // Delete old codes for this shop
                    $auth->connect()->query("DELETE FROM tbl_verification_codes WHERE shop_id='$shop_id' AND code_type='change_shop_status'");
                    
                    // Store code in database with 5-minute expiry
                    $expires_at = time() + 300; // 5 minutes
                    $sql = $auth->sqlInsert(
                        'INSERT INTO tbl_verification_codes(shop_id,user_id,code,code_type,new_status,created_at,expires_at,used) VALUES (?,?,?,?,?,?,?,0)', 
                        'ssssiii', 
                        $shop_id, $shop['user'], $code, 'change_shop_status', $new_status, time(), $expires_at
                    );
                    
                    if($sql === -1) {
                        throw new Exception('Failed to generate verification code');
                    }
                    
                    // Send email
                    $action_text = $new_status == 1 ? "enable" : "disable";
                    $subject = "Shop Status Change Verification Code";
                    $message = "
                        <h2>Shop Status Change Request</h2>
                        <p>A request has been made to $action_text your shop for business: <strong>" . htmlspecialchars($business['name']) . "</strong></p>
                        <p>Shop ID: <strong>" . htmlspecialchars($shop_id) . "</strong></p>
                        <p>Your verification code is: <strong style='font-size: 24px; color: #6200EE;'>$code</strong></p>
                        <p>This code will expire in 5 minutes.</p>
                        <p>If you did not request this, please ignore this email.</p>
                    ";
                    
                    $auth->sendEmail($merchant['email'], $merchant['first_name'], $subject, $message);
                    
                    echo json_encode(array('error' => false, 'message' => 'Verification code sent to merchant email'));
                    
                } catch (Exception $e) {
                    echo json_encode(array('error' => true, 'message' => $e->getMessage()));
                }
                exit();
            }

            if($_POST['action'] == "change-shop-status"){
                try {
                    $shop_id = $auth->XSS($_POST['shop_id']);
                    $new_status = intval($_POST['new_status']);
                    $code = $auth->XSS($_POST['code']);
                    
                    // Get shop details
                    $shop = $auth->getData(false, "tbl_shop", ["shop" => $shop_id]);
                    if(!$shop) {
                        throw new Exception('Shop not found');
                    }
                    
                    // Verify code from database
                    $verification = $auth->connect()->query(
                        "SELECT * FROM tbl_verification_codes 
                        WHERE shop_id='$shop_id' 
                        AND code='$code' 
                        AND code_type='change_shop_status' 
                        AND used=0 
                        AND expires_at > " . time()
                    )->fetch_assoc();
                    
                    if(!$verification) {
                        throw new Exception('Invalid or expired verification code');
                    }
                    
                    // Verify the new_status matches
                    if($verification['new_status'] != $new_status) {
                        throw new Exception('Status mismatch');
                    }
                    
                    // Update shop status
                    $sql = $auth->sqlUpdate('UPDATE tbl_shop SET status=? WHERE shop=?', 'is', $new_status, $shop_id);
                    if(!$sql) {
                        throw new Exception('Failed to update shop status');
                    }
                    
                    // Mark code as used
                    $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $verification['id']);
                    
                    $status_text = $new_status == 1 ? "enabled" : "disabled";
                    echo json_encode(array('error' => false, 'message' => "Shop $status_text successfully"));
                    
                } catch (Exception $e) {
                    echo json_encode(array('error' => true, 'message' => $e->getMessage()));
                }
                exit();
            }

            if($_POST['action'] == "request-delete-code"){
                try {
                    $shop_id = $auth->XSS($_POST['shop_id']);
                    
                    // Get shop and business details
                    $shop = $auth->getData(false, "tbl_shop", ["shop" => $shop_id]);
                    if(!$shop) {
                        throw new Exception('Shop not found');
                    }
                    
                    $business = $auth->getData(false, "tbl_business", ["business" => $shop['business']]);
                    if(!$business) {
                        throw new Exception('Business not found');
                    }
                    
                    $merchant = $auth->getData(false, "tbl_user", ["unique_id" => $shop['user']]);
                    if(!$merchant) {
                        throw new Exception('Merchant not found');
                    }
                    
                    // Generate verification code
                    $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
                    
                    // Delete old codes for this shop
                    $auth->connect()->query("DELETE FROM tbl_verification_codes WHERE shop_id='$shop_id' AND code_type='delete_shop'");
                    
                    // Store code in database with 5-minute expiry
                    $expires_at = time() + 300; // 5 minutes
                    $sql = $auth->sqlInsert(
                        'INSERT INTO tbl_verification_codes(shop_id,user_id,code,code_type,created_at,expires_at,used) VALUES (?,?,?,?,?,?,0)', 
                        'ssssii', 
                        $shop_id, $shop['user'], $code, 'delete_shop', time(), $expires_at
                    );
                    
                    if($sql === -1) {
                        throw new Exception('Failed to generate verification code');
                    }
                    
                    // Send email
                    $subject = "Shop Deletion Verification Code";
                    $message = "
                        <h2>Shop Deletion Request</h2>
                        <p>A request has been made to delete your shop for business: <strong>" . htmlspecialchars($business['name']) . "</strong></p>
                        <p>Shop ID: <strong>" . htmlspecialchars($shop_id) . "</strong></p>
                        <p>Your verification code is: <strong style='font-size: 24px; color: #6200EE;'>$code</strong></p>
                        <p>This code will expire in 5 minutes.</p>
                        <p>If you did not request this, please ignore this email and contact support immediately.</p>
                    ";
                    
                    $auth->sendEmail($merchant['email'], $merchant['first_name'], $subject, $message);
                    
                    echo json_encode(array('error' => false, 'message' => 'Verification code sent to merchant email'));
                    
                } catch (Exception $e) {
                    echo json_encode(array('error' => true, 'message' => $e->getMessage()));
                }
                exit();
            }

            if($_POST['action'] == "delete-shop"){
                try {
                    $shop_id = $auth->XSS($_POST['shop_id']);
                    $code = $auth->XSS($_POST['code']);
                    
                    // Get shop details
                    $shop = $auth->getData(false, "tbl_shop", ["shop" => $shop_id]);
                    if(!$shop) {
                        throw new Exception('Shop not found');
                    }
                    
                    // Verify code from database
                    $verification = $auth->connect()->query(
                        "SELECT * FROM tbl_verification_codes 
                        WHERE shop_id='$shop_id' 
                        AND code='$code' 
                        AND code_type='delete_shop' 
                        AND used=0 
                        AND expires_at > " . time()
                    )->fetch_assoc();
                    
                    if(!$verification) {
                        throw new Exception('Invalid or expired verification code');
                    }
                    
                    // Check if shop has products
                    $product_count = $auth->connect()->query(
                        "SELECT COUNT(*) as count FROM tbl_product_shop WHERE shop='$shop_id'"
                    )->fetch_assoc()['count'];
                    
                    if($product_count > 0) {
                        throw new Exception('Cannot delete shop with products. Please remove all products first.');
                    }
                    
                    // Delete shop (soft delete by setting status to 3)
                    $sql = $auth->sqlUpdate('UPDATE tbl_shop SET status=3 WHERE shop=?', 'is', 3, $shop_id);
                    if(!$sql) {
                        throw new Exception('Failed to delete shop');
                    }
                    
                    // Mark code as used
                    $auth->connect()->query("UPDATE tbl_verification_codes SET used=1 WHERE id=" . $verification['id']);
                    
                    echo json_encode(array('error' => false, 'message' => 'Shop deleted successfully'));
                    
                } catch (Exception $e) {
                    echo json_encode(array('error' => true, 'message' => $e->getMessage()));
                }
                exit();
            }
        }
        ?>

