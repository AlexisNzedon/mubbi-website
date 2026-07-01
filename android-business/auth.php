<?php
require_once'../asset/php/Auth.php';


if($_SERVER['REQUEST_METHOD'] == "POST"){
    if($_POST['action'] == "create-account"){
        
		$errors = array();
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
		if(!isset($_POST['cpass']) || $_POST['cpass'] !== $_POST['pass']) {
			$errors["error"][] = 'Passwords do not match';
		}
		$hashed = password_hash($_POST['cpass'], PASSWORD_DEFAULT);
		$token = rand(111111,999999);
		$uid = 'UID-'.rand(11111111111,99999999999);
		$type = $_POST["type"];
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
		$sql = $auth->sqlInsert('INSERT INTO tbl_user(acc_type,unique_id,first_name,last_name,email,phone,token,password,account_status,date_created) VALUES (?,?,?,?,?,?,?,?,?,?)', 'ssssssssii', $type,$uid,$_POST['firstname'],$_POST['lastname'],strtolower($_POST['email']),$_POST['phone'],$token,$hashed,0,time());
		if ($sql !== -1) {

			
			$prefResult = $auth->sqlInsert('INSERT INTO tbl_preference VALUES(NULL,?,1,1,1,1,NULL,NULL,NULL,NULL)', 's', $uid);

			
			$res = $auth->sqlSelect('SELECT * FROM tbl_user WHERE email=?', 's', $_POST['email']);
			if($res && $res->num_rows === 1) {
				$user = $res->fetch_assoc();
				$_SESSION["loggedUser"]['userID'] = $user['unique_id'];
				$_SESSION["loggedUser"]['loggedin'] = true;
				$_SESSION["loggedUser"]['sessionLastTime'] = time();
			
			}
			
			// Handle referral code if provided
			if(isset($_POST['referral_code']) && !empty(trim($_POST['referral_code']))) {
				$referral_code = $auth->XSS(trim($_POST['referral_code']));
				
				// Get marketer by referral code
				$marketer = $auth->getData(false, 'tbl_marketer', ['referral_code' => $referral_code, 'status' => 1]);
				
				if($marketer && !empty($marketer['marketer_id'])) {
					// Create referral tracking entry (no location data for merchant app self-registration)
					$referral_sql = $auth->sqlInsert(
						'INSERT INTO tbl_marketer_referrals(marketer_id,merchant_user_id,created_at) VALUES (?,?,?)', 
						'ssi', 
						$marketer['marketer_id'], 
						$uid, 
						time()
					);
					
					// Note: If referral entry creation fails, we don't fail the account creation
					// The account is still created, just without referral tracking
				}
			}
			
			$emailResult = $auth->_registration(array("user_email"=>$_POST['email'],"token"=>$token,"firstname"=>$_POST['firstname']));

			
			echo json_encode(array('error'=>false,'message'=>'Account created successfully.','type'=>$user["acc_type"],'user_id'=>$user["unique_id"]));
			exit;
		} else {
			echo json_encode(array('error'=>true,'message'=>'Failed to create your account, Try again later.'));
			exit;
		}
	}

    if($_POST['action'] == "login"){
		$email = $auth->XSS($_POST['email']);
		$password = $_POST['password'];
		// $password = $auth->XSS($_POST['password']);
		
		$res = $auth->sqlSelect('SELECT * FROM tbl_user WHERE email=?', 's', $email);
		if($res && $res->num_rows === 1) {
			$user = $res->fetch_assoc();

			
			if($user['account_status'] != 2) {
				if(password_verify($password, $user['password'])) {
					if($user['acc_type'] == "business") {
					
					// Log user in
					$_data = array(
						"error"=>false,
						"message"=>"Login Successful!!!",
							"user_email"=>$user["email"],
							"user_firstname"=>$user["first_name"],
							"user_lastname"=>$user["last_name"],
							"user_phone"=>$user['phone'],
							"user_id"=>$user['unique_id'],
							"acc_status"=>$user['account_status'],
							"other_name"=>$user['other_names'],
							"state"=>$user['state'],
							"lga"=>$user['lga'],
							"address"=>$user['address'],
							"gender"=>$user['gender'],
							"dob"=>$user['dob'],
							"type" => "business"
						);
						echo json_encode($_data);
						exit();
					}else{
						$_data = array(
							"error"=>false,
							"message"=>"Personal account detected, Please upgrade your account.",
							"user_email"=>$user["email"],
							"user_id"=>$user['unique_id'],
							"firstname"=>$user["first_name"],
							"lastname"=>$user["last_name"],
							"type" => "personal"
						);
						echo json_encode($_data);
						exit();
					}
				} else {
					echo json_encode(array("error"=>true,"message"=>"Incorrect login details"));
					exit();
				}
			} else {
				echo json_encode(array("error"=>true,"message"=>"Account error, Please contact support."));
				exit();
			}
		} else {
			echo json_encode(array("error"=>true,"message"=>"No account found with these details"));
			exit();
		}
	}

	if($_POST['action'] == "convert"){
		$user_id = $auth->XSS($_POST['user_id']);
		$email = $auth->XSS($_POST['email']);	

		$sql = $auth->sqlUpdate('UPDATE tbl_user SET acc_type=? WHERE unique_id=? AND email=?', 'sss', 'business', $user_id, $email);
		if ($sql !== -1) {
			$user = $auth->getData(false,"tbl_user",array("unique_id"=>$user_id));
			$_data = array(
				"error"=>false,
				"message"=>"Account converted successfully!!!",
				"user_email"=>$email,
				"user_firstname"=>$user["first_name"],
				"user_lastname"=>$user["last_name"],
				"user_phone"=>$user['phone'],
				"user_id"=>$user['unique_id'],
				"acc_status"=>$user['account_status'],
				"other_name"=>$user['other_names'],
				"state"=>$user['state'],
				"lga"=>$user['lga'],
				"address"=>$user['address'],
				"gender"=>$user['gender'],
				"dob"=>$user['dob']
			);
			echo json_encode($_data);
			exit();
		} else {
			echo json_encode(array("error"=>true,"message"=>"Failed to convert account, Please try again later."));
			exit();
		}
	}

	if($_POST['action'] == "update"){
		$user_id = $auth->XSS($_POST["user_id"]);
		$fname = $auth->XSS($_POST["firstname"]);
		$lname = $auth->XSS($_POST["lastname"]);
		$phone = $auth->XSS($_POST["phone"]);
		if((!preg_match("/^[a-zA-Z0-9:._ -]*$/",$lname) || strlen($lname)<3) || (!preg_match("/^[a-zA-Z0-9:._ -]*$/",$fname) || strlen($fname)<3)){
			$proArr = array('error'=>true,"msg"=>"Check firstname & lastname field: Too small OR contain invalid characters.");
			echo json_encode($proArr);
			exit();
		}
		if(!preg_match("/^[0-9 ]*$/",$phone) || strlen($phone)<11){
			$proArr = array('error'=>true,"msg"=>"Check phone field: Only numbers are allowed.");
			echo json_encode($proArr);
			exit();
		}
   		$sql = $auth->sqlUpdate('UPDATE tbl_user SET first_name=?,last_name=?,phone=? WHERE unique_id=?', 'ssss', $fname,$lname,$phone,$user_id);
		if ($sql !== -1) {
			$proArr = array('error'=>false,"msg"=>"Account information was successfully changed");
		} else {
			$proArr = array('error'=>true,"msg"=>"Failed to change account information, try again later");
		}

		echo json_encode($proArr);
		exit();
	}

	if($_POST['action'] == "password"){
		$user_id = $auth->XSS($_POST["user_id"]);
		$user = $auth->getData(false,"tbl_user",array("unique_id"=>$user_id));
		$pass = $auth->XSS($_POST["old_pass"]);
		$npass = $auth->XSS($_POST["new_pass"]);
		if(!isset($_POST['new_pass']) || !preg_match('/^(?=.{6,})/', $_POST['new_pass'])) {
			$error = 1;
		}
		$hashed = password_hash($npass, PASSWORD_DEFAULT);
		if(password_verify($pass, $user['password'])) {
	   		$sql = $auth->sqlUpdate('UPDATE tbl_user SET password=? WHERE unique_id=?', 'ss', $hashed,$user_id);
			if ($sql !== -1) {
				$error = 0;
			} else {
				$error = 2;
			}
		}else{
			$error = 3;
		}

		if($error == 0){
			$proArr = array('error'=>false,"msg"=>"Password information was successfully changed");
		}else if($error == 1){
			$proArr = array("error"=>true,"msg"=>'Password must be be at least 6 characters');
		}else if($error == 2){
			$proArr =  array('error'=>true,"msg"=>"Failed to change password information, try again later");
		}else{
			$proArr = array('error'=>true,"msg"=>"Invalid Password submitted, try again later");
		}

		echo json_encode($proArr);
		exit();
	}
	
	if($_POST['action'] == "notify"){
		$user_id = $_POST['user_id'];
		$login = $orders = $offer = $news = '0';
		$prefs = $auth->getData(false,'tbl_preference',array('user'=>$user_id));
		if ($prefs["login"] == 1) {$login = '1';}
		if ($prefs["orders"] == 1) {$orders = '1';}
		if ($prefs["offer"] == 1) {$offer = '1';}
		if ($prefs["newsletter"] == 1) {$news = '1';}
		$proArr = array("error"=>false,"login"=>$login, "order"=>$orders, "offer"=>$offer, "newsletter"=>$news);
		echo json_encode($proArr);
		exit();
	}

	if($_POST['action'] == "notifySave"){
		$user_id = $_POST['user_id'];

		$login = $_POST['login'];
		$order = $_POST['order'];
		$offer = $_POST['offer'];
		$new = $_POST['newsletter'];

		$sql = $auth->sqlSelect('SELECT user FROM tbl_preference WHERE user=?', 's', $user_id);
		if ($sql && $sql->num_rows == 0) {
			$auth->sqlInsert('INSERT INTO tbl_preference VALUES(NULL,?,1,1,1,1,NULL,NULL,NULL,NULL)', 's', $user_id);
		}
		$sql = $auth->sqlUpdate('UPDATE tbl_preference SET login=?,orders=?,offer=?,newsletter=? WHERE user=?', 'iiiis', $login,$order,$offer,$new,$user_id);
		if ($sql ) {
			$logins = $orders = $offers = $news = "0";
			$prefs = $auth->getData(false,'tbl_preference',array('user'=>$user_id));
			if ($prefs["login"] == 1) {$logins = '1';}
			if ($prefs["orders"] == 1) {$orders = '1';}
			if ($prefs["offer"] == 1) {$offers = '1';}
			if ($prefs["newsletter"] == 1) {$news = '1';}
			$proArr = array('error'=>true, "msg"=>'Preferences successfully set', "login"=>$logins, "order"=>$orders, "offer"=>$offers, "newsletter"=>$news);
		} else {
			$proArr = array('error'=>true, "msg"=>'Failed to set preferences');
		}

		echo json_encode($proArr);
		exit();
	}

	if($_POST['action'] == "resend-token"){
		$user_id = $_POST['user_id'];
		$users = $auth->getData(false,"tbl_user", array("unique_id"=>$user_id));
		$uemail = $users["email"];
		$token = $users["token"];
		$fname = $users["first_name"];
		$auth->_activation_code(array("user_email"=>$uemail,"token"=>$token,"firstname"=>$fname));
		echo json_encode(array("error"=>false,"msg"=> "Activation code has been sent to your inbox."));
	}

	if($_POST['action'] == "activate-account"){
		$user_id = $_POST["user_id"];
		$token = $_POST['token'];
		$user = $auth->getData(false,"tbl_user", array("unique_id"=>$user_id));
		if ($auth->getData('token','tbl_user',array('unique_id'=>$user_id)) == $token) {
			$sql = $auth->sqlUpdate("UPDATE tbl_user SET account_status=1 WHERE unique_id=?", "s", $user_id);
			if ($sql) {
				$_data = array("error"=>false,"user_email"=>$user["email"],"user_firstname"=>$user["first_name"],"user_lastname"=>$user["last_name"], "user_phone"=>$user['phone'],"user_id"=>$user['unique_id'],"msg"=>"You successfully activated your account.","acc_status"=>$user['account_status']);
				echo json_encode($_data);
				exit;
			}
		} else{
			echo json_encode(array('error'=>true,'msg'=>'Activation code does not match, please enter correct code.'));
			exit;
		}
	}

	if($_POST['action'] == "close-account"){
		$user_id = $auth->XSS($_POST["user_id"]);
		$password = $auth->XSS($_POST["password"]);
		
		// Verify user's password
		$user = $auth->getData(false, "tbl_user", array("unique_id" => $user_id));
		if(!$user) {
			echo json_encode(array("error" => true, "message" => "User not found."));
			exit();
		}
		
		if(!password_verify($password, $user['password'])) {
			echo json_encode(array("error" => true, "message" => "Incorrect password. Please try again."));
			exit();
		}
		
		// Deactivate the account (set account_status to 2)
		$sql = $auth->sqlUpdate('UPDATE tbl_user SET account_status = 2 WHERE unique_id = ?', 's', $user_id);
		
		if($sql) {
			echo json_encode(array(
				"error" => false, 
				"message" => "Your account has been successfully closed. We're sorry to see you go!"
			));
		} else {
			echo json_encode(array(
				"error" => true, 
				"message" => "Failed to close account. Please try again later."
			));
		}
		exit();
	}

	if($_POST['action'] == "upload-profile"){
		// Log the incoming request
		
		$user_id = $auth->XSS($_POST["user_id"]);
		$targetDir = "../asset/img/user/";
		
		// Check if file was uploaded without errors
		if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
			$file = $_FILES['image'];
			
			// Validate file size (5MB max)
			if($file['size'] > 5100000) {
				echo json_encode(array("error" => true, "message" => "File too large. Maximum size is 5MB."));
				exit();
			}
			
			// Validate file type
			$allowedTypes = array('png', 'jpg', 'jpeg');
			$fileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
			
			if(!in_array($fileType, $allowedTypes)) {
				echo json_encode(array("error" => true, "message" => "Invalid file type. Only JPG, JPEG & PNG files are allowed."));
				exit();
			}
			
			// Get user's current photo to delete it later
			$user = $auth->getData(false, "tbl_user", array("unique_id" => $user_id));
			if(!$user) {
				echo json_encode(array("error" => true, "message" => "User not found."));
				exit();
			}
			
			// Generate unique filename
			$fileName = 'profile_' . time() . '.' . $fileType;
			$targetFilePath = $targetDir . $fileName;
			
			// Upload file
			if(move_uploaded_file($file['tmp_name'], $targetFilePath)) {
				// Update user's photo in database
				$sql = $auth->sqlUpdate('UPDATE tbl_user SET photo = ? WHERE unique_id = ?', 'ss', $fileName, $user_id);
				
				if($sql) {
					// Delete old photo if it exists and is not the default avatar
					if(!empty($user['photo']) && $user['photo'] != 'avatar.webp' && file_exists($targetDir . $user['photo'])) {
						@unlink($targetDir . $user['photo']);
					}
					
					$photo_url = $auth->generate_url('asset/img/user/' . $fileName);
					
					$response = array(
						"error" => false, 
						"message" => "Profile picture updated successfully",
						"photo_url" => $photo_url
					);
					echo json_encode($response);
				} else {
					// If database update fails, delete the uploaded file
					@unlink($targetFilePath);
					
					$response = array(
						"error" => true, 
						"message" => "Failed to update profile in database. Please try again."
					);
					echo json_encode($response);
				}
			} else {
				$response = array(
					"error" => true, 
					"message" => "Failed to upload file. Please try again."
				);
				echo json_encode($response);
			}
		} else {
			$error_code = isset($_FILES['image']['error']) ? $_FILES['image']['error'] : 'unknown';
			$response = array(
				"error" => true, 
				"message" => "No file was uploaded or there was an upload error.",
				"error_code" => $error_code
			);
			echo json_encode($response);
		}
		exit();
	}

	if($_POST['action'] == "get-profile-picture"){
		// Log the incoming request
		
		header('Content-Type: application/json');
		
		try {
			// Validate user_id
			if (!isset($_POST['user_id']) || empty(trim($_POST['user_id']))) {
				throw new Exception('User ID is required');
			}
			
			$user_id = $auth->XSS(trim($_POST['user_id']));
			
			// Get user data
			$user = $auth->getData(false, "tbl_user", ["unique_id" => $user_id]);
			if (!$user) {
				throw new Exception('User not found');
			}
			
			// Set default photo if not set
			$photo = !empty($user['photo']) ? $user['photo'] : 'avatar.webp';
			$photoPath = "../asset/img/user/" . $photo;
			
			// Check if file exists
			if (!file_exists($photoPath)) {
				// Use default avatar if photo doesn't exist
				$photo = 'avatar.webp';
				$photoPath = "../asset/img/user/" . $photo;
				if (!file_exists($photoPath)) {
					throw new Exception('Default avatar not found');
				}
			}

			// Construct the full image URL
			$imageUrl = $auth->generate_url('asset/img/user/' . $photo);
			
			// Prepare response data
			$response = [
				'error' => false,
				'photo_url' => $imageUrl,
				'message' => 'Profile picture retrieved successfully'
			];
			
			echo json_encode($response);
			
		} catch (Exception $e) {
			http_response_code(404);
			$errorResponse = [
				'error' => true,
				'message' => $e->getMessage(),
				'photo_url' => null
			];
			
			echo json_encode($errorResponse);
		}
		exit();
	}

	if($_POST['action'] == "remove-profile-image"){
		// Log the incoming request
		
		header('Content-Type: application/json');
		try {
			// Validate user_id
			if (!isset($_POST['user_id']) || empty(trim($_POST['user_id']))) {
				throw new Exception('User ID is required');
			}
			
			$user_id = $auth->XSS(trim($_POST['user_id']));
			
			// Get user's current photo
			$user = $auth->getData(false, "tbl_user", ["unique_id" => $user_id]);
			if (!$user) {
				throw new Exception('User not found');
			}

			// Skip if already using default avatar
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
			
			// Update user's photo to default in database
			$sql = $auth->sqlUpdate('UPDATE tbl_user SET photo = ? WHERE unique_id = ?', 'ss', 'avatar.webp', $user_id);
			
			if ($sql) {
				// Delete the old photo file if it exists and is not the default avatar
				if (file_exists($oldPhotoPath) && $user['photo'] !== 'avatar.webp') {
					@unlink($oldPhotoPath);
				}
				
				$defaultUrl = $auth->generate_url('asset/img/user/avatar.webp');
				
				$response = [
					'error' => false,
					'message' => 'Profile picture removed successfully',
					'photo_url' => $defaultUrl
				];
				echo json_encode($response);
			} else {
				throw new Exception('Failed to update profile picture');
			}
			
		} catch (Exception $e) {
			http_response_code(400);
			$errorResponse = [
				'error' => true,
				'message' => $e->getMessage(),
				'photo_url' => null
			];
			echo json_encode($errorResponse);
		}
		exit();
	}

    if($_POST['action'] == "get-account-data"){
        try {
            if (!isset($_POST['user_id'])) {
                throw new Exception('User ID is required');
            }

            $user_id = $auth->XSS(trim($_POST['user_id']));
            
            // Get user's first name
            $user = $auth->getData(false, "tbl_user", ["unique_id" => $user_id]);
            if (!$user) {
                throw new Exception('User not found');
            }

            // Get user's shops
            $shops = $auth->getData(true, 'tbl_shop', ['user' => $user_id]);
            $shop_ids = array_map(function($shop) {
                return "'" . $shop['shop'] . "'";
            }, $shops ?: []);
            $shop_ids_str = !empty($shop_ids) ? implode(',', $shop_ids) : "''";

            // Get total sales
            $total_sales = 0;
            $sales_query = $auth->connect()->query("SELECT COALESCE(SUM(amt), 0) as total FROM tbl_order WHERE shop IN ($shop_ids_str) AND status = 3");
            if ($sales_query) {
                $total_sales = $sales_query->fetch_assoc()['total'] ?? 0;
            }

            // Get total orders
            $total_orders = 0;
            $orders_query = $auth->connect()->query("SELECT COUNT(id) as count FROM tbl_order WHERE shop IN ($shop_ids_str)");
            if ($orders_query) {
                $total_orders = $orders_query->fetch_assoc()['count'] ?? 0;
            }

            // Get total customers
            $total_customers = 0;
            $customers_query = $auth->connect()->query("SELECT COUNT(DISTINCT user) as count FROM tbl_order WHERE shop IN ($shop_ids_str)");
            if ($customers_query) {
                $total_customers = $customers_query->fetch_assoc()['count'] ?? 0;
            }

            // Get total inventory (sum of quantities of all products)
            $total_inventory = 0;
            $inventory_query = $auth->connect()->query("SELECT COALESCE(SUM(quantity), 0) as total FROM tbl_product WHERE user = '$user_id' AND status = 1");
            if ($inventory_query) {
                $total_inventory = $inventory_query->fetch_assoc()['total'] ?? 0;
            }

            // Prepare response
            $response = [
                'error' => false,
                'firstname' => $user['first_name'],
                'stats' => [
                    'total_sales' => $auth->naira($total_sales),
                    'total_orders' => number_format($total_orders),
                    'total_customers' => number_format($total_customers),
                    'total_inventory' => number_format($total_inventory)
                ]
            ];

            echo json_encode($response);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'error' => true,
                'message' => $e->getMessage()
            ]);
        }
        exit();
    }

    if($_POST['action'] == "update-profile"){
        // Log the incoming request
        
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
            
            // Update the user profile with existing database fields only
            // Note: city is mapped to lga in the database, birth_date is mapped to dob
            $sql = $auth->sqlUpdate(
                'UPDATE tbl_user SET first_name=?, last_name=?, phone=?, email=?, other_names=?, state=?, lga=?, gender=?, dob=?, address=? WHERE unique_id=?', 
                'sssssssssss', 
                $firstname, $lastname, $phone, $email, $other_names, $state, $city, $gender, $birth_date, $address, $user_id
            );
            
            if ($sql !== -1) {
                $response = array(
                    'error' => false,
                    'message' => 'Profile updated successfully'
                );
            } else {
                $response = array(
                    'error' => true,
                    'message' => 'Failed to update profile. Please try again later.'
                );
            }
            
        } catch (Exception $e) {
            $response = array(
                'error' => true,
                'message' => $e->getMessage()
            );
        }
        
        // Log the response being sent to client
        echo json_encode($response);
        exit();
    }

    if($_POST['action'] == "reset-password"){
        header('Content-Type: application/json');
        
        try {
            if(empty($_POST['email'])) {
                throw new Exception('Email is required');
            }
            
            $email = $auth->XSS($_POST['email']);
            
            // Check if email exists
            $user = $auth->getData(false, 'tbl_user', array('email' => $email));
            if($user === false) {
                // Don't reveal if email doesn't exist for security reasons
                echo json_encode(array(
                    'error' => false,
                    'message' => 'If an account with this email exists, you will receive a password reset link shortly.'
                ));
                exit();
            }
            
            // Only send reset email for business accounts
            if($user['acc_type'] !== 'business') {
                echo json_encode(array(
                    'error' => true,
                    'message' => 'Password reset is only available for business accounts.'
                ));
                exit();
            }
            
            // Generate new token and send reset email
            $result = $auth->passwordResetRequest();
            
            if($result && $result['status'] === 'success') {
                echo json_encode(array(
                    'error' => false,
                    'message' => 'Password reset link has been sent to your email address.'
                ));
            } else {
                $message = isset($result['msg']) ? $result['msg'] : 'Failed to send password reset email. Please try again later.';
                echo json_encode(array(
                    'error' => true,
                    'message' => $message
                ));
            }
            
        } catch (Exception $e) {
            echo json_encode(array(
                'error' => true,
                'message' => $e->getMessage()
            ));
        }
        exit();
    }

    if($_POST['action'] == "get-merchant-referral-code"){
        header('Content-Type: application/json');
        
        try {
            if (!isset($_POST['user_id']) || empty(trim($_POST['user_id']))) {
                throw new Exception('User ID is required');
            }
            
            $user_id = $auth->XSS(trim($_POST['user_id']));
            
            // Verify user exists and is a business account
            $user = $auth->getData(false, 'tbl_user', ['unique_id' => $user_id]);
            if (!$user) {
                throw new Exception('User not found');
            }
            
            if ($user['acc_type'] !== 'business') {
                throw new Exception('This endpoint is only available for business accounts');
            }
            
            // Get marketer referral entry for this merchant
            $referral_query = $auth->sqlSelect(
                'SELECT marketer_id FROM tbl_marketer_referrals WHERE merchant_user_id=? ORDER BY created_at DESC LIMIT 1',
                's',
                $user_id
            );
            
            if (!$referral_query || $referral_query->num_rows === 0) {
                // No referral found - return empty referral code
                echo json_encode(array(
                    'error' => false,
                    'referral_code' => null,
                    'message' => 'No referral code found for this merchant'
                ));
                exit();
            }
            
            $referral_data = $referral_query->fetch_assoc();
            $marketer_id = $referral_data['marketer_id'];
            
            // Get referral code from marketer table
            $marketer = $auth->getData(false, 'tbl_marketer', ['marketer_id' => $marketer_id]);
            
            if (!$marketer || empty($marketer['referral_code'])) {
                echo json_encode(array(
                    'error' => false,
                    'referral_code' => null,
                    'message' => 'Referral code not available'
                ));
                exit();
            }
            
            // Return referral code
            echo json_encode(array(
                'error' => false,
                'referral_code' => $marketer['referral_code'],
                'marketer_id' => $marketer_id
            ));
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(array(
                'error' => true,
                'message' => $e->getMessage(),
                'referral_code' => null
            ));
        }
        exit();
    }

    if ($_POST['action'] == "ping-online") {
        header('Content-Type: application/json');
        $user_id = isset($_POST['user_id']) ? trim($auth->XSS($_POST['user_id'])) : '';
        if (empty($user_id)) {
            echo json_encode(array('status' => false, 'msg' => 'user_id required'));
            exit;
        }
        $user = $auth->getData(false, 'tbl_user', array('unique_id' => $user_id));
        if ($user === false) {
            echo json_encode(array('status' => false, 'msg' => 'Invalid user'));
            exit;
        }
        $auth->sqlUpdate('UPDATE tbl_user SET last_seen=? WHERE unique_id=?', 'ss', time(), $user_id);
        echo json_encode(array('status' => true));
        exit;
    }

}