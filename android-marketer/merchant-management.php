<?php
require_once '../asset/php/Auth.php';

if($_SERVER['REQUEST_METHOD'] == "POST"){

    if($_POST['action'] == "create-merchant"){
        $errors = array("error" => array());
        
        if(!isset($_POST['firstname']) || strlen($_POST['firstname']) > 255 || !preg_match('/^[a-zA-Z ]+$/', $_POST['firstname'])) {
            $errors["error"][] = 'Invalid first name. (Use letters only)';
        }
        if(!isset($_POST['lastname']) || strlen($_POST['lastname']) > 255 || !preg_match('/^[a-zA-Z ]+$/', $_POST['lastname'])) {
            $errors["error"][] = 'Invalid last name. (Use letters only)';
        }
        if(!isset($_POST['phone']) || strlen($_POST['phone']) > 11 || !preg_match('/^[0-9]+$/', $_POST['phone'])) {
            $errors["error"][] = 'Invalid phone number. (Use numbers only)';
        }
        if(!isset($_POST['email']) || strlen($_POST['email']) > 255 || !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $errors["error"][] = 'Invalid email. (Enter a valid email address)';
        }
        if(!isset($_POST['pass']) || !preg_match('/^(?=.{6,})/', $_POST['pass'])) {
            $errors["error"][] = 'Password must be at least 6 characters';
        }
        
        $hashed = password_hash($_POST['pass'], PASSWORD_DEFAULT);
        $token = rand(111111,999999);
        $uid = 'UID-'.rand(11111111111,99999999999);
        $type = "business";
        $marketer_id = $auth->XSS($_POST['marketer_id']);
        
        // Location data (required for merchant creation)
        $latitude = isset($_POST['latitude']) ? trim($_POST['latitude']) : '';
        $longitude = isset($_POST['longitude']) ? trim($_POST['longitude']) : '';
        $address = isset($_POST['address']) ? $auth->XSS($_POST['address']) : null;
        
        // Validate location data (required for merchant creation)
        $location_timestamp = null;
        $location_valid = false;
        // Check if latitude and longitude are provided (not empty strings, allow "0" as valid coordinate)
        if ($latitude !== '' && $longitude !== '' && $latitude !== null && $longitude !== null) {
            $latitude = floatval($latitude);
            $longitude = floatval($longitude);
            
            // Validate latitude range (-90 to 90)
            if ($latitude < -90 || $latitude > 90) {
                $errors["error"][] = 'Invalid latitude value (must be between -90 and 90)';
            } elseif ($longitude < -180 || $longitude > 180) {
                // Validate longitude range (-180 to 180)
                $errors["error"][] = 'Invalid longitude value (must be between -180 and 180)';
            } else {
                // Location is valid
                $location_valid = true;
                $location_timestamp = time();
            }
        } else {
            // Location is required - add to errors if not provided
            $errors["error"][] = 'Location data (latitude and longitude) is required';
        }
        
        $c_email = $auth->getData('email','tbl_user',array('email'=>$_POST["email"]));
        $c_phone = $auth->getData('phone','tbl_user',array('phone'=>$_POST["phone"]));
        
        if($c_email !== false) {
            echo json_encode(array('error'=>true,'message'=>'Account with email already exists'));
            exit;
        }
        if($c_phone !== false) {
            echo json_encode(array('error'=>true,'message'=>'Account with phone number already exists'));
            exit;
        }
        
        if(empty($errors["error"]) || count($errors["error"]) === 0) {
            $sql = $auth->sqlInsert('INSERT INTO tbl_user(acc_type,unique_id,first_name,last_name,email,phone,token,password,account_status,date_created) VALUES (?,?,?,?,?,?,?,?,?,?)', 'ssssssssii', $type,$uid,$_POST['firstname'],$_POST['lastname'],strtolower($_POST['email']),$_POST['phone'],$token,$hashed,1,time());
            
            if ($sql !== -1) {
                $prefResult = $auth->sqlInsert('INSERT INTO tbl_preference VALUES(NULL,?,1,1,1,1,NULL,NULL,NULL,NULL)', 's', $uid);
                
                // Create referral tracking entry with location data
                if ($location_valid && $latitude !== null && $longitude !== null) {
                    $referral_sql = $auth->sqlInsert(
                        'INSERT INTO tbl_marketer_referrals(marketer_id,merchant_user_id,created_at,creation_latitude,creation_longitude,creation_address,creation_location_timestamp) VALUES (?,?,?,?,?,?,?)', 
                        'ssiddsi', 
                        $marketer_id, 
                        $uid, 
                        time(),
                        $latitude,
                        $longitude,
                        $address,
                        $location_timestamp
                    );
                } else {
                    // Should not reach here if validation is correct, but fallback just in case
                    $referral_sql = $auth->sqlInsert('INSERT INTO tbl_marketer_referrals(marketer_id,merchant_user_id,created_at) VALUES (?,?,?)', 'ssi', $marketer_id, $uid, time());
                }
                
                $res = $auth->sqlSelect('SELECT * FROM tbl_user WHERE email=?', 's', $_POST['email']);
                if($res && $res->num_rows === 1) {
                    $user = $res->fetch_assoc();
                }
                
                $emailResult = $auth->_registration(array("user_email"=>$_POST['email'],"token"=>$token,"firstname"=>$_POST['firstname']));
                
                echo json_encode(array('error'=>false,'message'=>'Merchant account created successfully.','user_id'=>$user["unique_id"]));
                exit;
            } else {
                echo json_encode(array('error'=>true,'message'=>'Failed to create merchant account, Try again later.'));
                exit;
            }
        } else {
            // Format errors consistently
            $error_messages = isset($errors["error"]) ? $errors["error"] : array('Validation failed');
            $error_message = is_array($error_messages) ? implode('. ', $error_messages) : $error_messages;
            echo json_encode(array('error'=>true,'message'=>$error_message));
            exit;
        }
    }

    if($_POST['action'] == "list-merchants"){
        try {
            $marketer_id = $auth->XSS($_POST['marketer_id']);
            
            // Get all merchants referred by this marketer
            $query = "SELECT DISTINCT u.unique_id, u.first_name, u.last_name, u.email, u.phone, u.account_status, u.date_created,
                      (SELECT COUNT(*) FROM tbl_business WHERE user = u.unique_id) as business_count
                      FROM tbl_user u
                      INNER JOIN tbl_marketer_referrals mr ON u.unique_id = mr.merchant_user_id
                      WHERE mr.marketer_id = ?
                      ORDER BY u.date_created DESC";
            
            $result = $auth->sqlSelect($query, 's', $marketer_id);
            
            $merchants = array();
            if($result && $result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $merchants[] = $row;
                }
            }
            
            echo json_encode(array('error' => false, 'merchants' => $merchants));
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "get-merchant-details"){
        try {
            $user_id = $auth->XSS($_POST['user_id']);
            
            $user = $auth->getData(false, "tbl_user", ["unique_id" => $user_id]);
            if (!$user) {
                throw new Exception('Merchant not found');
            }
            
            // Get business count
            $business_count = $auth->connect()->query("SELECT COUNT(*) as count FROM tbl_business WHERE user = '$user_id'")->fetch_assoc()['count'];
            
            // Get product count
            $product_count = $auth->connect()->query("SELECT COUNT(*) as count FROM tbl_product WHERE user = '$user_id'")->fetch_assoc()['count'];
            
            $response = array(
                'error' => false,
                'merchant' => array(
                    'user_id' => $user['unique_id'],
                    'firstname' => $user['first_name'],
                    'lastname' => $user['last_name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'],
                    'other_names' => $user['other_names'],
                    'state' => $user['state'],
                    'lga' => $user['lga'],
                    'address' => $user['address'],
                    'gender' => $user['gender'],
                    'dob' => $user['dob'],
                    'account_status' => $user['account_status'],
                    'business_count' => $business_count,
                    'product_count' => $product_count
                )
            );
            
            echo json_encode($response);
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "update-merchant"){
        try {
            $user_id = $auth->XSS($_POST["user_id"]);
            $firstname = $auth->XSS($_POST["firstname"]);
            $lastname = $auth->XSS($_POST["lastname"]);
            $phone = $auth->XSS($_POST["phone"]);
            $email = $auth->XSS($_POST["email"]);
            $other_names = $auth->XSS($_POST["other_names"] ?? '');
            $state = $auth->XSS($_POST["state"] ?? '');
            $city = $auth->XSS($_POST["city"] ?? '');
            $gender = $auth->XSS($_POST["gender"] ?? '');
            $birth_date = $auth->XSS($_POST["birth_date"] ?? '');
            $address = $auth->XSS($_POST["address"] ?? '');
            
            if(empty($firstname) || strlen($firstname) < 2) {
                throw new Exception("First name is required and must be at least 2 characters");
            }
            if(empty($lastname) || strlen($lastname) < 2) {
                throw new Exception("Last name is required and must be at least 2 characters");
            }
            if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Valid email is required");
            }
            if(empty($phone) || strlen($phone) < 11) {
                throw new Exception("Phone number is required and must be at least 11 digits");
            }
            
            $sql = $auth->sqlUpdate(
                'UPDATE tbl_user SET first_name=?, last_name=?, phone=?, email=?, other_names=?, state=?, lga=?, gender=?, dob=?, address=? WHERE unique_id=?', 
                'sssssssssss', 
                $firstname, $lastname, $phone, $email, $other_names, $state, $city, $gender, $birth_date, $address, $user_id
            );
            
            if ($sql !== -1) {
                $response = array('error' => false, 'message' => 'Merchant details updated successfully');
            } else {
                $response = array('error' => true, 'message' => 'Failed to update merchant details. Please try again later.');
            }
            
        } catch (Exception $e) {
            $response = array('error' => true, 'message' => $e->getMessage());
        }
        
        echo json_encode($response);
        exit();
    }

    if($_POST['action'] == "send-verification-code"){
        try {
            $email = $auth->XSS($_POST['email']);
            
            $user = $auth->getData(false, 'tbl_user', array('email' => $email));
            if($user === false) {
                throw new Exception('No merchant account found with this email');
            }
            
            if($user['acc_type'] !== 'business') {
                throw new Exception('This email is not associated with a merchant account');
            }
            
            // Generate and save new token
            $token = rand(111111, 999999);
            $auth->sqlUpdate('UPDATE tbl_user SET token=? WHERE unique_id=?', 'is', $token, $user['unique_id']);
            
            // Send verification code email
            $auth->_reset_password(array(
                "user_email" => $email,
                'firstname' => $user["first_name"],
                "token" => $token,
                'uid' => str_replace('UID-', '', $user["unique_id"])
            ));
            
            echo json_encode(array('error' => false, 'message' => 'Verification code sent to merchant email'));
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "verify-code"){
        try {
            $email = $auth->XSS($_POST['email']);
            $code = $auth->XSS($_POST['code']);
            
            $user = $auth->getData(false, 'tbl_user', array('email' => $email));
            if($user === false) {
                throw new Exception('No merchant account found');
            }
            
            if($user['token'] == $code) {
                echo json_encode(array('error' => false, 'message' => 'Verification code is valid', 'user_id' => $user['unique_id']));
            } else {
                throw new Exception('Invalid verification code');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "reset-merchant-password"){
        try {
            $user_id = $auth->XSS($_POST['user_id']);
            $new_password = $auth->XSS($_POST['new_password']);
            
            if(strlen($new_password) < 6) {
                throw new Exception('Password must be at least 6 characters');
            }
            
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $token = rand(111111, 999999); // Generate new token to invalidate old one
            
            $sql = $auth->sqlUpdate('UPDATE tbl_user SET password=?, token=? WHERE unique_id=?', 'sis', $hashed, $token, $user_id);
            
            if($sql !== -1) {
                echo json_encode(array('error' => false, 'message' => 'Merchant password reset successfully'));
            } else {
                throw new Exception('Failed to reset password');
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }
}
?>

