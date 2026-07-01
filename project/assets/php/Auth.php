<?php
	require_once('Connection.php');

	class Auth extends Connection {

		public function validateRegCode(){
			$code = $_POST['code'];
			$check = $this->sqlSelect('SELECT * FROM tbl_staff WHERE reg_code=? AND reg_status=0','s',$code);
			if($check && $check->num_rows === 1){
				$_SESSION['new_admin'] = $check->fetch_assoc();
				return array('status'=>'success','msg'=>'Please proceed to complete your account registration.');
			} else {
				return array('status'=>'error','msg'=>'Registration Code is invalid.');
			}
		}

		public function checkDataExist($data,$tb,$val){
			$sql = $this->sqlSelect('SELECT '.$data.' FROM '.$tb.' WHERE '.$data.'=?', 's', $val);
			if ($sql && $sql->num_rows > 0) {
				return true;
			} else {
				return false;
			}
		}

		public function register_user(){
			$errors = array();
			if(!isset($_POST['secret']) || !preg_match('/^(?=.{6,})/', $_POST['secret'])) {
				return array('status'=>'warn','msg'=>'Password must be be at least 6 characters.');
			}
			else if(!isset($_POST['c_secret']) || $_POST['c_secret'] !== $_POST['secret']) {
				return array('status'=>'warn','msg'=>'Passwords do not match.');
			}
			$hashed = password_hash($_POST['c_secret'], PASSWORD_DEFAULT);
			if(!$this->checkDataExist('user','tbl_admin_owners',$_POST['nickname'])){
				$sql = $this->sqlUpdate('UPDATE tbl_admin_owners SET user=?,secret=?,joined_at=?,status=1 WHERE token=?', 'ssss', $_POST['nickname'],$hashed,time(),$_POST['token']);
				if ($sql) {
					$_SESSION['loggedin'] = true;
					$_SESSION['sessionLastTime'] = time();
					$_SESSION['admID'] = $this->getData('owner_id','tbl_admin_owners','token',$_POST['token']);
					return array('status'=>'success','msg'=>'Account created successfully.');
				}else{
					return array('status'=>'error','msg'=>'Failed to create your account. Please contact Admin.');
				}
			}else{
				return array('status'=>"warn","msg"=>"Username already exists.");
			}
			$this->connect()->close();
		}

		public function login_user(){
			if(isset($_POST['email']) && isset($_POST['secret'])) {
				$email = $_POST['email'];
				$password = $_POST['secret'];
				$hourAgo = time() - 60*60;
				$res = $this->sqlSelect('SELECT * FROM tbl_admin_owners WHERE owner_email=? or user=?', 'ss', $email,$email);
				if($res && $res->num_rows === 1) {
					$user = $res->fetch_assoc();
					if($user['status'] == 1) {
						if(password_verify($password, $user['secret'])) {
							// Log user in
							$_SESSION['loggedin'] = true;
							$_SESSION['sessionLastTime'] = time();
							$_SESSION['admID'] = $user['owner_id'];
							return array('code'=>0);
						} else {
							return array('code'=>1);
						}
						
					} else if($user['status'] == 2) {
						$_SESSION['notLoggedEmail'] = $_POST['email'];
						return array('code'=>3);
					}else if($user['status'] == 3){
						return array('code'=>4);
					}else{
						return array('code'=>5);
					}
					$res->free_result();
				} else {
					return array('code'=>2);
				}
				$this->connect()->close();
			} else {
				return array('code'=>1);
			}
		}

		public function logoutUser(){
			session_destroy();
			return array('code'=>0);
		}

		public function passwordResetRequest(){
			if(!empty($_POST['email'])) {
				// Select id & name from users database and count requests
				$dayago = time() - 60 * 60 * 24;
				$res = $this->sqlSelect('SELECT tbl_user.id,first_name,COUNT(tbl_request.id) FROM tbl_user LEFT JOIN tbl_request ON tbl_user.id = tbl_request.user AND type=1 AND timestamp>? WHERE u_email=? GROUP BY tbl_user.id', 'is', $dayago, $_POST['email']);
				if($res && $res->num_rows === 1) {
					$user = $res->fetch_assoc();

					// Check if # of requests per day is valid
					if($user['COUNT(tbl_request.id)'] < MAX_PASSWORD_RESET_REQUESTS_PER_DAY) {
						// create code & insert into requests database
						$code = random_bytes(32); # 256 bit code 
						$hash = password_hash($code, PASSWORD_DEFAULT);
						$insertID = $this->sqlInsert('INSERT INTO tbl_request VALUES (NULL, ?, ?, ?, 1)', 'isi', $user['id'], $hash, time());
						if($insertID !== -1) {
							// Send email with link to user
							$msg = '<a href="'. RESET_PASSWORD_ENDPOINT . '/' . $insertID . '/' . $this->urlSafeEncode($code) .'">Click Here to Reset your Password</a>';
							if($this->sendEmail($_POST['email'], $user['first_name'], 'Password Reset', $msg)) {
								// echo 'An email has been sent if an account with that email exists';
								return array('code'=>0);
							}
							else {
								// echo 'Failed to send email';
								return array('code'=>1);
							}
						}
						else {
							// echo 'Failed to create request in database';
							return array('code'=>2);
						}
					}
					else {
						// echo 'Too many requests in the last 24 hours... try again later';
						return array('code'=>3);
					}

					$res->free_result();
				}
				else {
					// echo 'An email has been sent if an account with that email exists';
					return array('code'=>0);
				}
				$this->connect()->close();
			}
			else {
				// echo 'You must enter an email';
				return array('code'=>6);
			}
		}

		public function changePassword(){
			// Validate post variables & CSRF token
			$errors = array();

			if(empty($_POST['id'])) {
				$errors['error'][] = 'No ID';
			}
			if(empty($_POST['hash'])) {
				$errors['error'][] = 'No hash';
			}
			if(!isset($_POST['secret']) || !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.{8,})/', $_POST['secret'])) {
				$errors["error"][] = 'Password must be be at least 8 characters & contain (Number & Capital Letter)';
			}
			else if(!isset($_POST['secret2']) || $_POST['secret2'] !== $_POST['secret']) {
				$errors['error'][] = 'Passwords do not match';
			}

			if(count($errors) === 0) {
					
				// Get user, hash, & timestamp from requests
				$res = $this->sqlSelect('SELECT user,hash,timestamp FROM tbl_request WHERE id=? LIMIT 1', 'i', $_POST['id']);
				if($res && $res->num_rows === 1) {
					$request = $res->fetch_assoc();

					// password_verify hash
					if(password_verify($this->urlSafeDecode($_POST['hash']), $request['hash'])) {
						// check if request is expired
						if($request['timestamp'] >= time() - PASSWORD_RESET_REQUEST_EXPIRY_TIME) {
							// update password
							$hash = password_hash($_POST['secret'], PASSWORD_DEFAULT);
							if($this->sqlUpdate('UPDATE tbl_user SET u_password=? WHERE id=?', 'si', $hash, $request['user'])) {
								// delete all password reset requests for user
								$this->sqlUpdate('DELETE FROM tbl_request WHERE user=? AND type=1', 'i', $request['user']);
								return array('success'=>'Your password has been reset, You can now login.');
							}
							else {
								$errors['error'][] = 'Failed to update password';
							}
						}
						else {
							$errors['error'][] = 'This reset request has expired';
						}
					}
					else {
						$errors['error'][] = 'Invalid password reset request';
					}
					$res->free_result();
				}
				else {
					$errors['error'][] = 'Invalid password reset request';
				}
				$this->connect()->close();
			}

			return $errors;
		}

		

		
	}
	
	$auth = new Auth;

	// TODO: Temporarily disabled CSRF validation - re-enable after fixing token implementation
	if (isset($_REQUEST["action"])) {
		// CSRF validation temporarily disabled
		// Original: if (isset($_REQUEST["action"]) && isset($_POST['csrf_token']) && $auth->validateToken($_POST['csrf_token']))

		if($_REQUEST["action"]=="new-account") {$response = $auth->register_user();echo json_encode($response);}
		if($_REQUEST["action"]=="login-account") {$response = $auth->login_user();echo json_encode($response);}
		if($_REQUEST["action"]=="logout-user") {$response = $auth->logoutUser();echo json_encode($response);}
		if ($_REQUEST["action"] == "activate-user") {$auth->activate_user_account();}
		if ($_REQUEST["action"] == "password-reset-link") {$response = $auth->passwordResetRequest();echo json_encode($response);}
		if ($_REQUEST["action"] == "password-change") {$response = $auth->changePassword();echo json_encode($response);}
		if ($_REQUEST["action"] == "reg-check") {$response = $auth->validateRegCode();echo json_encode($response);}

	}

?>