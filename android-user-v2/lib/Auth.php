<?php
	require_once __DIR__ . '/Connection.php';

	class Auth extends Connection {

		public function subscribe(){
        	$email = $this->XSS($_POST['email']);
        	$id = 'SUB-'.rand(11111111111,99999999999);
        	if(!isset($_POST['email']) || strlen($_POST['email']) > 255 || !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        		return array('status'=>"error","msg"=>'Invalid email. (Enter a valid email address)');
        		exit();
        	}
        	if($this->countRows("SELECT * from tbl_subscribers where sub_email='$email'") > 0){
        		return array('status'=>"error","msg"=>"Email already subscribed");
        		exit();
        	}
        	$sql = $this->sqlInsert("INSERT into tbl_subscribers(sub_unqiue_id,sub_email,sub_date) values(?,?,?)", "sss", $id,$email,time());
        	if($sql !== -1){
        		$_data = array("email"=>$email);
        		$this->_subscribe($_data);
        		return array('status'=>"success","msg"=>"You will hear from us soon!");
        	}else{
        		return array('status'=>"error","msg"=>"Failed to subscribe to our newsletter, try again later");
        	}
        }

		public function checkLoggedSession(){
			if(isset($_SESSION["loggedUser"]['loggedin']) && $_SESSION["loggedUser"]['loggedin'] === true) {
				header("Location: ".$this->site_url()."/dashboard/");
				exit();
			}
		}

	public function getData($data,$tb,$col_id=array()){
		$C = $this->connect();
		if($C === false) {
			error_log("Database connection failed in getData");
			return false;
		}
		
		$cond = '';
		$num_colid = count($col_id);
		$cnt = 0;
		foreach ($col_id as $key => $value) {
			$cond .= $key."='".$value."'";
			if (++$cnt !== $num_colid) {
				$cond .= " AND ";
			}
		}
		
		try {
			if ($data === false) {
				$sql = $C->query("SELECT * FROM $tb WHERE $cond");
				if ($sql && $sql->num_rows > 0) {
					return $sql->fetch_assoc();
				}
			} else if ($data === true) {
				$sql = $C->query("SELECT * FROM $tb WHERE $cond");
				if ($sql && $sql->num_rows > 0) {
					$all = array();
				    while ($row = $sql->fetch_assoc()) {
	        			$all[] = $row;
	        		}
					return $all;
				}
			} else if ($data === 'tableAll') {
				$sql = $C->query("SELECT * FROM $tb");
				if ($sql && $sql->num_rows > 0) {
					return $sql->fetch_assoc();
				}
			} else if($data === 'table') {
				$sql = $C->query("SELECT * FROM $tb");
				if ($sql && $sql->num_rows > 0) {
					$all = array();
				    while ($row = $sql->fetch_assoc()) {
	        			$all[] = $row;
	        		}
					return $all;
				}
			} else {
				$sql = $C->query("SELECT $data FROM $tb WHERE $cond");
				if ($sql && $sql->num_rows > 0) {
					$row = $sql->fetch_assoc();
					return $row[$data];
				}
			}
		} catch (Exception $e) {
			error_log("getData query exception: " . $e->getMessage());
		}
		return false;
	}

		public function countRows($q){
			$sql = $this->sqlSelect($q);
			if ($sql && $sql->num_rows > 0) {
				return $sql->num_rows;
			}
			return 0;
		}

		public function register_user(){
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
				$errors["error"][] = 'Password must be be at least 6 characters';
			}
			if(!isset($_POST['cpass']) || $_POST['cpass'] !== $_POST['pass']) {
				$errors["error"][] = 'Passwords do not match';
			}
			if(!isset($_POST['type']) || $_POST['type'] !== 'business' && $_POST['type'] !== 'user') {
				$errors["error"][] = 'Account creation failed, invalid user.';
			}
			$hashed = password_hash($_POST['cpass'], PASSWORD_DEFAULT);
			$token = rand(111111,999999);
			$uid = 'UID-'.rand(11111111111,99999999999);
			$type = $_POST["type"];
			$c_email = $this->getData('email','tbl_user',array('email'=>$_POST["email"]));
			$c_phone = $this->getData('phone','tbl_user',array('phone'=>$_POST["phone"]));
			if($c_email !== false) {
				$errors["error"][] = 'Account with email already exists';
			}
			if($c_phone !== false) {
				$errors["error"][] = 'Account with phone number already exists';
			}
			if(count($errors) === 0) {
				$sql = $this->sqlInsert('INSERT INTO tbl_user(acc_type,unique_id,first_name,last_name,email,phone,token,password,account_status,date_created) VALUES (?,?,?,?,?,?,?,?,0,?)', 'sssssssss', $type,$uid,$_POST['firstname'],$_POST['lastname'],strtolower($_POST['email']),$_POST['phone'],$token,$hashed,time());
				if ($sql !== -1) {
					$this->sqlInsert('INSERT INTO tbl_preference VALUES(NULL,?,1,1,1,1,NULL,NULL,NULL,NULL)', 's', $uid);
					$res = $this->sqlSelect('SELECT * FROM tbl_user WHERE email=?', 's', $_POST['email']);
					if($res && $res->num_rows === 1) {
						$user = $res->fetch_assoc();
						$_SESSION["loggedUser"]['userID'] = $user['unique_id'];
						$_SESSION["loggedUser"]['loggedin'] = true;
						$_SESSION["loggedUser"]['sessionLastTime'] = time();
					}
					
					// Track referral if referral code is provided (from POST or session)
					$ref_code = null;
					if (isset($_POST['ref']) && !empty($_POST['ref'])) {
						$ref_code = $_POST['ref'];
					} elseif (isset($_SESSION['referral_code']) && !empty($_SESSION['referral_code'])) {
						$ref_code = $_SESSION['referral_code'];
					}
					
					if ($ref_code) {
						require_once __DIR__ . '/Associate.php';
						$associate = new Associate();
						$associate->trackReferral($uid, $ref_code);
						// Clear referral code from session after successful registration
						unset($_SESSION['referral_code']);
						unset($_SESSION['referral_code_set_at']);
					}
					
					$this->_registration(array("user_email"=>$_POST['email'],"token"=>$token,"firstname"=>$_POST['firstname']));
					return array('status'=>'success','msg'=>'Account created successfully.','type'=>$user["acc_type"]);
				} else {
					return array('status'=>'error','msg'=>'Failed to create your account, Try again later.');
				}
				$this->connect()->close();
			}
			return $errors;
		}

		public function login_user(){
			if(isset($_POST['email']) && isset($_POST['secret'])) {
				$email = $_POST['email'];
				$password = $_POST['secret'];
				$res = $this->sqlSelect('SELECT * FROM tbl_user WHERE email=?', 's', $email);
				if($res && $res->num_rows === 1) {
					$user = $res->fetch_assoc();
					if($user['account_status'] != 2) {
						if(password_verify($password, $user['password'])) {
							// Log user in
							$_data = array("user_email"=>$user["email"],"user_fullname"=>$user["first_name"].' '.$user["last_name"]);
							$_SESSION["loggedUser"]['userID'] = $user['unique_id'];
							$_SESSION["loggedUser"]['sessionType'] = $user["acc_type"];
							$_SESSION["loggedUser"]['loggedin'] = true;
							$_SESSION["loggedUser"]['sessionLastTime'] = time();
							// NEEDS ATTENTION: Login notification email commented out - $this->_login($_data); (template not created in Templates.php)
							return array('code'=>0,'type'=>$user["acc_type"]);
						} else {
							return array('code'=>1);
						}
					} else {
						$_SESSION["loggedUser"]['notLoggedEmail'] = $_POST['email'];
						return array('code'=>4);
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
			unset($_SESSION["loggedUser"]);
			return array('code'=>0);
		}

		public function changeToken($email){
			$token = $this->merchantSetPasswordResetToken($email);
			return $token !== false ? $token : false;
		}

		/**
		 * Store a 6-digit reset code for merchant/buyer apps. Returns code string or false.
		 */
		public function merchantSetPasswordResetToken($email) {
			$emailKey = strtolower(trim((string) $email));
			if ($emailKey === '') {
				return false;
			}
			$res = $this->sqlSelect(
				'SELECT id, unique_id, email, first_name FROM tbl_user WHERE LOWER(email)=? LIMIT 1',
				's',
				$emailKey
			);
			if (!$res || $res->num_rows !== 1) {
				return false;
			}
			$user = $res->fetch_assoc();
			$row = [];
			foreach ($user as $key => $value) {
				$row[strtolower((string) $key)] = $value;
			}
			$uid = trim((string) ($row['unique_id'] ?? ''));
			$userId = (int) ($row['id'] ?? 0);
			if ($uid === '' && $userId > 0) {
				$uid = 'UID-' . random_int(11111111111, 99999999999);
				$this->sqlUpdate('UPDATE tbl_user SET unique_id=? WHERE id=?', 'si', $uid, $userId);
			}
			if ($uid === '' && $userId <= 0) {
				return false;
			}
			$token = random_int(111111, 999999);
			if ($this->sqlUpdate('UPDATE tbl_user SET token=? WHERE LOWER(email)=?', 'is', $token, $emailKey) === true) {
				return (string) $token;
			}
			if ($uid !== '' && $this->sqlUpdate('UPDATE tbl_user SET token=? WHERE unique_id=?', 'is', $token, $uid) === true) {
				return (string) $token;
			}
			if ($userId > 0 && $this->sqlUpdate('UPDATE tbl_user SET token=? WHERE id=?', 'ii', $token, $userId) === true) {
				return (string) $token;
			}
			$C = $this->connect();
			if ($C !== false && $uid !== '') {
				$tokenEsc = (int) $token;
				$uidEsc = $C->real_escape_string($uid);
				if ($C->query("UPDATE tbl_user SET token={$tokenEsc} WHERE unique_id='{$uidEsc}'")) {
					return (string) $token;
				}
				error_log('merchantSetPasswordResetToken fallback failed: ' . $C->error);
			}
			return false;
		}

		public function passwordResetRequest(){
			if(!empty($_POST['email'])) {
				$row = $this->getData(false,'tbl_user',array('email'=>$_POST["email"]));
				if ($row !== false) {
					$token = $this->changeToken($row["email"]);
					// Send email with link to user
					$this->_reset_password(array("user_email"=>$_POST['email'],'firstname'=>$row["first_name"],"token"=>$token,'uid'=>str_replace('UID-','',$row["unique_id"])));
					return array('status'=>"success","msg"=>"Password reset link sent, please check your inbox");
				} else {
					return array('status'=>"error","msg"=>"No account associated with the email.");
				}
			}
		}

		public function resetPassword(){
			$err = array();
			$newpass = $this->XSS($_POST["newpass"]);
			$cnewpass = $this->XSS($_POST["cnewpass"]);
			$uid = $_POST['uid'];
			if ($newpass !== $cnewpass) {
				$err["error"][] = "New Passwords do not match.";
			} else {
				$password = $newpass;
				if (strlen($password) < 6) {$err["error"][] = "Password should contain 6 characters at least.";}
			}
			if (count($err) > 0) {
				return $err;
				exit();
			} else {
			    $hashed = password_hash($password, PASSWORD_DEFAULT);
			    $token = rand(111111,999999);
		        $sql = $this->sqlUpdate("UPDATE tbl_user SET token=?,password=?,last_seen=? WHERE unique_id=?", 'isss', $token,$hashed,time(),$uid);
				if ($sql) {
					return array('status'=>"success","msg"=>"Password reset was successful");
				} else {
					return array('status'=>"error","msg"=>"Failed to reset password, please contact support");
				}  
			}
		}

		public function setCart() {
			if ($_POST['type'] == 'wishlist') {
				if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION['loggedUser']["loggedin"] === true) {
					$user = $_SESSION["loggedUser"]['userID'];
					$_wishes = json_decode($_POST['wishes'],true);
					if (count($_wishes) > 0) {
		            	foreach ($_wishes as $wish) {
		            		$pid = 'PID-'.$wish["pid"];
		            		$shop = 'SHP-'.$wish["shop"];
			                $sqlRow = $this->sqlSelect('SELECT product FROM tbl_cart WHERE user=? AND product=? AND type=? AND status=1', 'sss', $user,$pid,'wishlist');
			                if ($sqlRow->num_rows < 1) {
			                    $this->sqlInsert('INSERT INTO tbl_cart VALUES(NULL,?,"wishlist",?,?,"","","",1,?)', 'ssss', $user,$pid,$shop,time());
			                }
			            }
		            }
				}
			}
			if($_POST['type'] == 'cart') {
				if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION['loggedUser']["loggedin"] === true) {
					$user = $_SESSION["loggedUser"]['userID'];
					$_products = json_decode($_POST['products'],true);
					if(count($_products) > 0) {
		            	foreach ($_products as $key => $product) {
		            		if (strlen($product["pid"]) > 3) {
			            		$pid = 'PID-'.$product["pid"];
			            		$shop = 'SHP-'.$product["shop"];
				                $color = $product["colr"];
				                $qty = $product["qty"];
				                $siz = $product["siz"];
				                $sqlRow = $this->sqlSelect('SELECT product FROM tbl_cart WHERE user=? AND product=? AND type=? AND color=? AND siz=? AND status=1', 'sssss', $user,$pid,'cart',$color,$siz);
				                if ($sqlRow->num_rows < 1) {
				                    $this->sqlInsert('INSERT INTO tbl_cart VALUES(NULL,?,"cart",?,?,?,?,?,1,?)', 'sssssss', $user,$pid,$shop,$color,$qty,$siz,time());
				                } else {
				                	if (isset($_POST['todo']) && $_POST['todo'] == "update") {
				                		$this->sqlUpdate('UPDATE tbl_cart SET shop=?,quantity='.$qty.' WHERE user=? AND product=? AND type="cart" AND color=? AND siz=? AND status=1', 'sssss', $shop,$user,$pid,$color,$siz);
				                	} else {
					                    $this->sqlUpdate('UPDATE tbl_cart SET shop=?,quantity=quantity+'.$qty.' WHERE user=? AND product=? AND type="cart" AND color=? AND siz=? AND status=1', 'sssss', $shop,$user,$pid,$color,$siz);
					                }
				                }
				            }
			            }
		            }
				}
			}
			return 1;
		}

	public function deleteCart() {
		$C = $this->connect();
		if($C === false) {
			error_log("Database connection failed in deleteCart");
			return 0;
		}
		
		try {
			if ($_POST['type'] == 'wishlist') {
				if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION['loggedUser']["loggedin"] === true) {
					$user = $_SESSION["loggedUser"]['userID'];
					$id = 'PID-'.$_POST['id'];
					$stmt = $C->prepare("DELETE FROM tbl_cart WHERE user=? AND type='wishlist' AND product=? AND status=1");
					if($stmt) {
						$stmt->bind_param('ss', $user, $id);
						$stmt->execute();
						$stmt->close();
					}
				}
			}
			if($_POST['type'] == 'cart') {
				if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION['loggedUser']["loggedin"] === true) {
					$user = $_SESSION["loggedUser"]['userID'];
					$id = 'PID-'.$_POST['id'];
					$color = $_POST['color'];
					$qty = $_POST['qty'];
					$siz = $_POST['siz'];
					$stmt = $C->prepare("DELETE FROM tbl_cart WHERE user=? AND product=? AND type='cart' AND color=? AND quantity=? AND siz=? AND status=1");
					if($stmt) {
						$stmt->bind_param('sssss', $user, $id, $color, $qty, $siz);
						$stmt->execute();
						$stmt->close();
					}
				}
			}
		} catch (Exception $e) {
			error_log("deleteCart exception: " . $e->getMessage());
			return 0;
		}
		return 1;
	}

		public function priceDiscount($old,$new) {
			$dis = 100 * ($old - $new) / $old;
			return intval($dis).'%';
		}

	public function search($kw){
		$C = $this->connect();
		if($C === false) {
			error_log("Database connection failed in search");
			return false;
		}
		
		$kws = explode(' ', $kw);
		$results = array();
		$b_query = "SELECT * FROM tbl_business WHERE ";
		$p_query = "SELECT * FROM tbl_product WHERE ";
		foreach ($kws as $w) {
			$b_query .= "name LIKE '%".$w."%'";
			$p_query .= "name LIKE '%".$w."%' OR ";
			$p_query .= "description LIKE '%".$w."%' OR ";
			$p_query .= "keywords LIKE '%".$w."%' OR ";
		}
		$p_query = substr($p_query, 0, strlen($p_query) - 4);

		try {
			$b_sql = $C->query($b_query);
			$p_sql = $C->query($p_query);
			
			if ($b_sql && $b_sql->num_rows > 0) {
				while ($row = $b_sql->fetch_assoc()) {
	        			$results['b'][] = $row;
	        		}
			}
			if ($p_sql && $p_sql->num_rows > 0) {
				while ($row = $p_sql->fetch_assoc()) {
	        			$results['p'][] = $row;
	        		}
			}
		} catch (Exception $e) {
			error_log("Search query exception: " . $e->getMessage());
			return false;
		}
		
		if (count($results) > 0) {
			return $results;
		}
		return false;
	}

		public function searchNow($searchTerm) {
		    $words = explode(" ", trim($searchTerm));
		    $whereClause = [];
		    $params = [];
		    $format = "";

		    foreach ($words as $word) {
		        $whereClause[] = "(p.name LIKE ? OR p.description LIKE ? OR p.keywords LIKE ? OR b.name LIKE ?)";
		        for ($i = 0; $i < 4; $i++) {
		            $params[] = "%$word%";
		            $format .= "s";
		        }
		    }

		    $query = "SELECT DISTINCT b.business
		              FROM tbl_product p
		              LEFT JOIN tbl_product_details pd ON p.product = pd.product_id
		              LEFT JOIN tbl_product_shop ps ON p.product = ps.product
		              LEFT JOIN tbl_business b ON ps.business = b.business
		              WHERE " . implode(" AND ", $whereClause);

		    $result = $this->sqlSelect($query, $format, ...$params);

		    // Fetch results
		    $businesses = [];
		    while ($row = $result->fetch_assoc()) {
		        $businesses[] = $row;
		    }

		    return $businesses;
		}

		public function searchBusinesses($searchTerm, $page = 1, $limit = 10) {
		    $offset = ($page - 1) * $limit; // Calculate starting point for pagination

		    $words = explode(" ", trim($searchTerm));
		    $whereClause = [];
		    $params = [];
		    $format = ""; // Format for bind_param

		    foreach ($words as $word) {
		        $whereClause[] = "(p.name LIKE ? OR p.description LIKE ? OR p.keywords LIKE ? OR pd.input_value LIKE ? OR b.name LIKE ?)";
		        for ($i = 0; $i < 5; $i++) { // 4 placeholders for each word
		            $params[] = "%$word%";
		            $format .= "s";
		        }
		    }

		    // Main query with LIMIT and OFFSET for pagination
		    $query = "SELECT DISTINCT b.business, b.name
		              FROM tbl_product p
		              LEFT JOIN tbl_product_details pd ON p.product = pd.product_id
		              LEFT JOIN tbl_product_shop ps ON p.product = ps.product
		              LEFT JOIN tbl_business b ON ps.business = b.business
		              WHERE b.status=1 AND " . implode(" AND ", $whereClause) . "
		              GROUP BY b.business
		              LIMIT ? OFFSET ?";

		    // Save a separate version of $format without 'ii' for the count query
		    $countFormat = $format;  
		    $countParams = $params; 

		    $params[] = $limit;
		    $params[] = $offset;
		    $format .= "ii"; // Adding integers for LIMIT & OFFSET

		    $results = $this->sqlSelect($query, $format, ...$params);
		    $businesses = [];
		    while ($row = $results->fetch_assoc()) {
		        $businesses[] = $row;
		    }

		    // Count total results (for pagination)
		    $countQuery = "SELECT COUNT(DISTINCT b.business) AS total
		                   FROM tbl_product p
		                   LEFT JOIN tbl_product_details pd ON p.product = pd.product_id
		                   LEFT JOIN tbl_product_shop ps ON p.product = ps.product
		                   LEFT JOIN tbl_business b ON ps.business = b.business
		                   WHERE b.status=1 AND " . implode(" AND ", $whereClause);

		    $totalResults = $this->sqlSelect($countQuery, $countFormat, ...$countParams)->fetch_assoc()['total'];

		    return [
		        'results' => $businesses,
		        'total' => $totalResults,
		        'page' => $page,
		        'limit' => $limit,
		        'total_pages' => ceil($totalResults / $limit)
		    ];
		}

		function truncateString($text, $maxLength = 144) {
		    // Decode HTML entities
		    $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

		    // Truncate if needed
		    if (mb_strlen($decoded) > $maxLength) {
		        return mb_substr($decoded, 0, $maxLength) . '...';
		    }

		    return $decoded;
		}


		

		
	}
	
	$auth = new Auth;

	if (isset($_REQUEST["action"]) && isset($_POST['csrf_token']) && $auth->validateToken($_POST['csrf_token'])) {

		if($_REQUEST["action"]=="subscribe") {$response = $auth->subscribe();echo json_encode($response);}
		if($_REQUEST["action"]=="reset-password") {$response = $auth->resetPassword();echo json_encode($response);}
		if($_REQUEST["action"]=="new-account") {$response = $auth->register_user();echo json_encode($response);}
		if($_REQUEST["action"]=="login-account") {$response = $auth->login_user();echo json_encode($response);}
		if($_REQUEST["action"]=="logout-user") {$response = $auth->logoutUser();echo json_encode($response);}
		// if($_REQUEST["action"] == "activate-user") {$auth->activate_user_account();}
		if($_REQUEST["action"] == "reset-pass") {$response = $auth->passwordResetRequest();echo json_encode($response);}
		// if($_REQUEST["action"] == "password-change") {$response = $auth->changePassword();echo json_encode($response);}
		// if($_REQUEST["action"] == "reg-check") {$response = $auth->validateRegCode();echo json_encode($response);}
		if($_REQUEST["action"]=="cart-data") {$response = $auth->setCart();echo json_encode($response);}
		if($_REQUEST["action"]=="delete-cart-data") {$response = $auth->deleteCart();echo json_encode($response);}

	} else {
		// return array('code'=>1);
	}

?>