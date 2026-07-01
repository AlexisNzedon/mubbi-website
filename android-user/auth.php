<?php
require_once'../asset/php/Auth.php';
if($_SERVER['REQUEST_METHOD'] == "POST"){
	$authArr = array();
	if($_POST['type'] == "create-account"){
		$errors = array();
		if(!isset($_POST['firstname']) || strlen($_POST['firstname']) > 255 || !preg_match('/^[a-zA-Z ]+$/', $_POST['firstname'])) {
			$errors["error"][] = 'Invalid first name. (Use letters only)';
		}
		if(!isset($_POST['lastname']) || strlen($_POST['lastname']) > 255 || !preg_match('/^[a-zA-Z ]+$/', $_POST['lastname'])) {
			echo json_encode(["error"=>true, "message"=>'Invalid last name. (Use letters only)']);
			exit;
		}
		if(!isset($_POST['email']) || strlen($_POST['email']) > 255 || !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
			echo json_encode(["error"=>true, "message"=>'Invalid email. (Enter a valid email address)']);
			exit;
		}
		if(!isset($_POST['pass']) || !preg_match('/^(?=.{6,})/', $_POST['pass'])) {
			echo json_encode(["error"=>true, "message"=>'Password must be be at least 6 characters']);
			exit;
		}
		if(!isset($_POST['cpass']) || $_POST['cpass'] !== $_POST['pass']) {
			echo json_encode(["error"=>true, "message"=>'Passwords do not match']);
			exit;
		}
		$hashed = password_hash($_POST['cpass'], PASSWORD_DEFAULT);
		$token = rand(111111,999999);
		$uid = 'UID-'.rand(11111111111,99999999999);
		$type = "user"; // Customer app users are always "user" type
		$c_email = $auth->getData('email','tbl_user',array('email'=>$_POST["email"]));
		if($c_email !== false) {
			echo json_encode(["error"=>true, "message"=>'Account with email already exists']);
			exit;
		}
		if(count($errors) === 0) {
			$sql = $auth->sqlInsert('INSERT INTO tbl_user(acc_type,unique_id,first_name,last_name,email,phone,token,password,account_status,date_created) VALUES (?,?,?,?,?,?,?,?,0,?)', 'sssssssss', $type,$uid,$_POST['firstname'],$_POST['lastname'],strtolower($_POST['email']),$_POST['phone'],$token,$hashed,time());
			if ($sql !== -1) {
				$auth->sqlInsert('INSERT INTO tbl_preference VALUES(NULL,?,1,1,1,1,NULL,NULL,NULL,NULL)', 's', $uid);
				$auth->_registration(array("user_email"=>$_POST['email'],"token"=>$token,"firstname"=>$_POST['firstname']));
				echo json_encode(array('error'=>false,'message'=>'Account created successfully.','type'=>$type));
				exit;
			} else {
				echo json_encode(array('error'=>true,'message'=>'Failed to create your account, Try again later.'));
				exit;
			}
		}
	}
	
	//LOGIN ARRAY
	if($_POST['type'] == "login"){
		$email = $auth->XSS($_POST['email']);
		//$password = $auth->XSS($_POST['password']);
		$password = $_POST['password'];

		$res = $auth->sqlSelect('SELECT * FROM tbl_user WHERE email=?', 's', $email);
		if($res && $res->num_rows === 1) {
			$user = $res->fetch_assoc();
			if($user['account_status'] != 2) {
				if(password_verify($password, $user['password'])) {
					// Log user in
					$_data = array("error"=>false,"user_email"=>$user["email"],"user_firstname"=>$user["first_name"],"user_lastname"=>$user["last_name"], "user_phone"=>$user['phone'],"user_id"=>$user['unique_id'],"msg"=>"Login Successful!","acc_status"=>$user['account_status']);
					echo json_encode($_data);
					exit();
				} else {
					echo json_encode(array("error"=>true,"msg"=>"Incorrect username or password."));
					exit();
				}
			} else {
				echo json_encode(array("error"=>true,"msg"=>"Account error, Please contact support."));
				exit();
			}
		} else {
			echo json_encode(array("error"=>true,"msg"=>"Account not found. Please check your email."));
			exit();
		}
	}

	if($_POST['type'] == "update"){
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

	if($_POST['type'] == "password"){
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
	
	if($_POST['type'] == "notify"){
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

	if($_POST['type'] == "notifySave"){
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

	if($_POST['type'] == "resend-token"){
		$user_id = $_POST['user_id'];
		$users = $auth->getData(false,"tbl_user", array("unique_id"=>$user_id));
		$uemail = $users["email"];
		$token = $users["token"];
		$fname = $users["first_name"];
		$auth->_activation_code(array("user_email"=>$uemail,"token"=>$token,"firstname"=>$fname));
		echo json_encode(array("error"=>false,"msg"=> "Activation code has been sent to your inbox."));
	}

	if($_POST['type'] == "activate-account"){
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
}