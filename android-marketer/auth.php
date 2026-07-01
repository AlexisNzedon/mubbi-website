<?php
require_once '../asset/php/Auth.php';

if($_SERVER['REQUEST_METHOD'] == "POST"){
    
    if($_POST['action'] == "login"){
        $email = $auth->XSS($_POST['email']);
        $password = $_POST['password'];
        
        $res = $auth->sqlSelect('SELECT * FROM tbl_user WHERE email=?', 's', $email);
        if($res && $res->num_rows === 1) {
            $user = $res->fetch_assoc();
            
            if($user['account_status'] != 2) {
                if(password_verify($password, $user['password'])) {
                    if($user['acc_type'] == "marketer") {
                        // Get marketer details
                        $marketer = $auth->getData(false, "tbl_marketer", array("user_id" => $user['unique_id']));
                        
                        if($marketer) {
                            // Check marketer status (1=active, 0=inactive)
                            $marketer_status = isset($marketer['status']) ? (int)$marketer['status'] : 1;
                            
                            // If marketer is deactivated, return error
                            if($marketer_status == 0) {
                                echo json_encode(array("error" => true, "message" => "Your account has been deactivated. Please contact support."));
                                exit();
                            }
                            
                            $_data = array(
                                "error" => false,
                                "message" => "Login Successful!!!",
                                "user_email" => $user["email"],
                                "user_firstname" => $user["first_name"],
                                "user_lastname" => $user["last_name"],
                                "user_phone" => $user['phone'],
                                "user_id" => $user['unique_id'],
                                "acc_status" => $user['account_status'],
                                "marketer_id" => $marketer['marketer_id'],
                                "referral_code" => $marketer['referral_code'],
                                "marketer_status" => $marketer_status,
                                "other_name" => $user['other_names'],
                                "state" => $user['state'],
                                "lga" => $user['lga'],
                                "address" => $user['address'],
                                "gender" => $user['gender'],
                                "dob" => $user['dob'],
                                "type" => "marketer"
                            );
                            echo json_encode($_data);
                            exit();
                        } else {
                            echo json_encode(array("error" => true, "message" => "Marketer account not found"));
                            exit();
                        }
                    } else {
                        echo json_encode(array("error" => true, "message" => "This account is not a marketer account"));
                        exit();
                    }
                } else {
                    echo json_encode(array("error" => true, "message" => "Incorrect login details"));
                    exit();
                }
            } else {
                echo json_encode(array("error" => true, "message" => "Account error, Please contact support."));
                exit();
            }
        } else {
            echo json_encode(array("error" => true, "message" => "No account found with these details"));
            exit();
        }
    }

    if($_POST['action'] == "update-profile"){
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
            
            // Validate required fields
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
                $response = array('error' => false, 'message' => 'Profile updated successfully');
            } else {
                $response = array('error' => true, 'message' => 'Failed to update profile. Please try again later.');
            }
            
        } catch (Exception $e) {
            $response = array('error' => true, 'message' => $e->getMessage());
        }
        
        echo json_encode($response);
        exit();
    }

    if($_POST['action'] == "password"){
        $user_id = $auth->XSS($_POST["user_id"]);
        $user = $auth->getData(false, "tbl_user", array("unique_id" => $user_id));
        $pass = $auth->XSS($_POST["old_pass"]);
        $npass = $auth->XSS($_POST["new_pass"]);
        
        if(!isset($_POST['new_pass']) || !preg_match('/^(?=.{6,})/', $_POST['new_pass'])) {
            $error = 1;
        }
        $hashed = password_hash($npass, PASSWORD_DEFAULT);
        if(password_verify($pass, $user['password'])) {
            $sql = $auth->sqlUpdate('UPDATE tbl_user SET password=? WHERE unique_id=?', 'ss', $hashed, $user_id);
            if ($sql !== -1) {
                $error = 0;
            } else {
                $error = 2;
            }
        } else {
            $error = 3;
        }

        if($error == 0){
            $proArr = array('error' => false, "msg" => "Password information was successfully changed");
        } else if($error == 1){
            $proArr = array("error" => true, "msg" => 'Password must be at least 6 characters');
        } else if($error == 2){
            $proArr = array('error' => true, "msg" => "Failed to change password information, try again later");
        } else {
            $proArr = array('error' => true, "msg" => "Invalid Password submitted, try again later");
        }

        echo json_encode($proArr);
        exit();
    }

    if($_POST['action'] == "upload-profile"){
        $user_id = $auth->XSS($_POST["user_id"]);
        $targetDir = "../asset/img/user/";
        
        if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $file = $_FILES['image'];
            
            if($file['size'] > 5100000) {
                echo json_encode(array("error" => true, "message" => "File too large. Maximum size is 5MB."));
                exit();
            }
            
            $allowedTypes = array('png', 'jpg', 'jpeg');
            $fileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if(!in_array($fileType, $allowedTypes)) {
                echo json_encode(array("error" => true, "message" => "Invalid file type. Only JPG, JPEG & PNG files are allowed."));
                exit();
            }
            
            $user = $auth->getData(false, "tbl_user", array("unique_id" => $user_id));
            if(!$user) {
                echo json_encode(array("error" => true, "message" => "User not found."));
                exit();
            }
            
            $fileName = 'profile_' . time() . '.' . $fileType;
            $targetFilePath = $targetDir . $fileName;
            
            if(move_uploaded_file($file['tmp_name'], $targetFilePath)) {
                $sql = $auth->sqlUpdate('UPDATE tbl_user SET photo = ? WHERE unique_id = ?', 'ss', $fileName, $user_id);
                
                if($sql) {
                    if(!empty($user['photo']) && $user['photo'] != 'avatar.webp' && file_exists($targetDir . $user['photo'])) {
                        @unlink($targetDir . $user['photo']);
                    }
                    
                    $photo_url = $auth->generate_url('asset/img/user/' . $fileName);
                    
                    $response = array("error" => false, "message" => "Profile picture updated successfully", "photo_url" => $photo_url);
                    echo json_encode($response);
                } else {
                    @unlink($targetFilePath);
                    $response = array("error" => true, "message" => "Failed to update profile in database. Please try again.");
                    echo json_encode($response);
                }
            } else {
                $response = array("error" => true, "message" => "Failed to upload file. Please try again.");
                echo json_encode($response);
            }
        } else {
            $error_code = isset($_FILES['image']['error']) ? $_FILES['image']['error'] : 'unknown';
            $response = array("error" => true, "message" => "No file was uploaded or there was an upload error.", "error_code" => $error_code);
            echo json_encode($response);
        }
        exit();
    }

    if($_POST['action'] == "get-profile-picture"){
        header('Content-Type: application/json');
        
        try {
            if (!isset($_POST['user_id']) || empty(trim($_POST['user_id']))) {
                throw new Exception('User ID is required');
            }
            
            $user_id = $auth->XSS(trim($_POST['user_id']));
            
            $user = $auth->getData(false, "tbl_user", ["unique_id" => $user_id]);
            if (!$user) {
                throw new Exception('User not found');
            }
            
            $photo = !empty($user['photo']) ? $user['photo'] : 'avatar.webp';
            $photoPath = "../asset/img/user/" . $photo;
            
            if (!file_exists($photoPath)) {
                $photo = 'avatar.webp';
                $photoPath = "../asset/img/user/" . $photo;
                if (!file_exists($photoPath)) {
                    throw new Exception('Default avatar not found');
                }
            }

            $imageUrl = $auth->generate_url('asset/img/user/' . $photo);
            
            $response = ['error' => false, 'photo_url' => $imageUrl, 'message' => 'Profile picture retrieved successfully'];
            
            echo json_encode($response);
            
        } catch (Exception $e) {
            http_response_code(404);
            $errorResponse = ['error' => true, 'message' => $e->getMessage(), 'photo_url' => null];
            echo json_encode($errorResponse);
        }
        exit();
    }

    if($_POST['action'] == "remove-profile-image"){
        header('Content-Type: application/json');
        try {
            if (!isset($_POST['user_id']) || empty(trim($_POST['user_id']))) {
                throw new Exception('User ID is required');
            }
            
            $user_id = $auth->XSS(trim($_POST['user_id']));
            
            $user = $auth->getData(false, "tbl_user", ["unique_id" => $user_id]);
            if (!$user) {
                throw new Exception('User not found');
            }

            if (empty($user['photo']) || $user['photo'] === 'avatar.webp') {
                $response = [
                    'error' => false,
                    'message' => 'Profile picture is already set to default',
                    'photo_url' => $auth->generate_url('asset/img/user/avatar.webp')
                ];
                echo json_encode($response);
                exit();
            }

            $oldPhotoPath = "../asset/img/user/" . $user['photo'];
            
            $sql = $auth->sqlUpdate('UPDATE tbl_user SET photo = ? WHERE unique_id = ?', 'ss', 'avatar.webp', $user_id);
            
            if ($sql) {
                if (file_exists($oldPhotoPath) && $user['photo'] !== 'avatar.webp') {
                    @unlink($oldPhotoPath);
                }
                
                $defaultUrl = $auth->generate_url('asset/img/user/avatar.webp');
                
                $response = ['error' => false, 'message' => 'Profile picture removed successfully', 'photo_url' => $defaultUrl];
                echo json_encode($response);
            } else {
                throw new Exception('Failed to update profile picture');
            }
            
        } catch (Exception $e) {
            http_response_code(400);
            $errorResponse = ['error' => true, 'message' => $e->getMessage(), 'photo_url' => null];
            echo json_encode($errorResponse);
        }
        exit();
    }

    if($_POST['action'] == "reset-password"){
        header('Content-Type: application/json');
        
        try {
            if(empty($_POST['email'])) {
                throw new Exception('Email is required');
            }
            
            $email = $auth->XSS($_POST['email']);
            
            $user = $auth->getData(false, 'tbl_user', array('email' => $email));
            if($user === false) {
                echo json_encode(array(
                    'error' => false,
                    'message' => 'If an account with this email exists, you will receive a password reset link shortly.'
                ));
                exit();
            }
            
            if($user['acc_type'] !== 'marketer') {
                echo json_encode(array(
                    'error' => true,
                    'message' => 'Password reset is only available for marketer accounts.'
                ));
                exit();
            }
            
            $result = $auth->passwordResetRequest();
            
            if($result && $result['status'] === 'success') {
                echo json_encode(array(
                    'error' => false,
                    'message' => 'Password reset link has been sent to your email address.'
                ));
            } else {
                $message = isset($result['msg']) ? $result['msg'] : 'Failed to send password reset email. Please try again later.';
                echo json_encode(array('error' => true, 'message' => $message));
            }
            
        } catch (Exception $e) {
            echo json_encode(array('error' => true, 'message' => $e->getMessage()));
        }
        exit();
    }

    if($_POST['action'] == "get-account-data"){
        try {
            if (!isset($_POST['user_id'])) {
                throw new Exception('User ID is required');
            }

            $user_id = $auth->XSS(trim($_POST['user_id']));
            
            $user = $auth->getData(false, "tbl_user", ["unique_id" => $user_id]);
            if (!$user) {
                throw new Exception('User not found');
            }

            $marketer = $auth->getData(false, "tbl_marketer", ["user_id" => $user_id]);
            if (!$marketer) {
                throw new Exception('Marketer account not found');
            }

            // Get total merchants referred
            $total_merchants = 0;
            $merchants_query = $auth->connect()->query("SELECT COUNT(DISTINCT merchant_user_id) as count FROM tbl_marketer_referrals WHERE marketer_id = '{$marketer['marketer_id']}'");
            if ($merchants_query) {
                $total_merchants = $merchants_query->fetch_assoc()['count'] ?? 0;
            }

            // Get total businesses created by referred merchants
            $total_businesses = 0;
            $businesses_query = $auth->connect()->query("SELECT COUNT(DISTINCT business_id) as count FROM tbl_marketer_referrals WHERE marketer_id = '{$marketer['marketer_id']}' AND business_id IS NOT NULL");
            if ($businesses_query) {
                $total_businesses = $businesses_query->fetch_assoc()['count'] ?? 0;
            }

            // Get total products from referred merchants
            $total_products = 0;
            $products_query = $auth->connect()->query("
                SELECT COUNT(DISTINCT p.product) as count 
                FROM tbl_product p
                INNER JOIN tbl_marketer_referrals mr ON p.user = mr.merchant_user_id
                WHERE mr.marketer_id = '{$marketer['marketer_id']}'
            ");
            if ($products_query) {
                $total_products = $products_query->fetch_assoc()['count'] ?? 0;
            }

            $response = [
                'error' => false,
                'firstname' => $user['first_name'],
                'referral_code' => $marketer['referral_code'],
                'stats' => [
                    'total_merchants' => number_format($total_merchants),
                    'total_businesses' => number_format($total_businesses),
                    'total_products' => number_format($total_products),
                    'referral_code' => $marketer['referral_code']
                ]
            ];

            echo json_encode($response);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => true, 'message' => $e->getMessage()]);
        }
        exit();
    }

    if($_POST['action'] == "check-marketer-status"){
        header('Content-Type: application/json');
        try {
            if (!isset($_POST['user_id'])) {
                throw new Exception('User ID is required');
            }

            $user_id = $auth->XSS(trim($_POST['user_id']));
            
            $user = $auth->getData(false, "tbl_user", ["unique_id" => $user_id]);
            if (!$user) {
                throw new Exception('User not found');
            }

            $marketer = $auth->getData(false, "tbl_marketer", ["user_id" => $user_id]);
            if (!$marketer) {
                throw new Exception('Marketer account not found');
            }

            $marketer_status = isset($marketer['status']) ? (int)$marketer['status'] : 1;

            $response = [
                'error' => false,
                'marketer_status' => $marketer_status,
                'is_active' => $marketer_status == 1
            ];

            echo json_encode($response);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => true, 'message' => $e->getMessage()]);
        }
        exit();
    }
}
?>

