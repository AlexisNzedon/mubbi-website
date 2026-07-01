<?php
	require_once('Auth.php');

	Class User extends Auth {

		function __construct(){

			$this->checkSession();


			if (!isset($_REQUEST["action"])) {

				$this->checkSide();

				if ($this->userData()["account_status"] == 0) {
					// header("refresh: 0; ".$this->generate_url('en/vendor/auth/'));
					echo "<script>window.location.href='".$this->generate_url('en/vendor/auth/')."';</script>";
					die();
				}
			}

		}

		public function resendActivationCode(){
			$uemail = $this->userData()["email"];
			$token = $this->userData()["token"];
			$fname = $this->userData()["first_name"];
			$this->_activation_code(array("user_email"=>$uemail,"token"=>$token,"firstname"=>$fname));
			return array('status'=>'success','msg'=>'Activation code has been sent to your inbox.');
		}

		public function activation(){
			$token = $_POST['code'];
			if ($this->getData('token','tbl_user',array('unique_id'=>$this->userData()["unique_id"])) == $token) {
				$sql = $this->sqlUpdate('UPDATE tbl_user SET account_status=1 WHERE unique_id=?', 's', $this->userData()["unique_id"]);
				if ($sql) {
					return array('status'=>'success','msg'=>'You successfully activated your account.');
				}
			} else{
				return array('status'=>'error','msg'=>'Activation code does not match, please enter correct code.');
			}
		}

		public function _notice(){
			$user = $this->userData()["unique_id"];
			$b_arr = $s_arr = $m_arr = $p_arr = array();
			$bizs = $this->getData('table','tbl_business WHERE user="'.$user.'" AND (status=0 OR status=1 OR status=2)');
			// check for biz without shop
			if ($bizs !== false) {
				foreach ($bizs as $biz) {
					// direct checks
					if ($biz["status"] == 0) {
						$b_arr[] = "You successfully created your business: <b>".$biz["name"]."</b>, please publish now.";
					}
					if ($biz["status"] == 2) {
						$b_arr[] = "You de-activated your business: <b>".$biz["name"]."</b>, please re-activate.";
					}
					if ($biz["logo"] == 'logo.jpg') {
						$b_arr[] = "Please upload a logo for your business: <b>".$biz["name"]."</b>.";
					}
					if ($biz["banner"] == 'banner.webp') {
						$b_arr[] = "Please upload a banner for your business: <b>".$biz["name"]."</b>.";
					}
					// children checks
					if ($this->getData('shop','tbl_shop',array('business'=>$biz["business"])) === false) {
						$b_arr[] = "You need to publish at least one shop for your business: <b>".$biz["name"]."</b>.";
					}
					$shops = $this->getData('table','tbl_shop WHERE business="'.$biz["business"].'" AND (status=0 OR status=1 OR status=2)');
					
				}
			}
			$methods = $this->getData(true,'tbl_payment_methods',array('user'=>$user,'status'=>2));
			if ($this->getData(true,'tbl_payment_methods',array('user'=>$user,'status'=>1)) === false) {
				$m_arr[] = "You have no active Payment options on your business account.";
			}
			if ($methods !== false) {
				foreach ($methods as $method) {
					$m_arr[] = "You disabled the payment method with bank name: <b>".$method["bank"]."</b> and account number: <b>".$method["account_number"]."</b>.";
				}
			}

			$products = $this->getData('table','tbl_product WHERE user="'.$user.'" AND (status=1 OR status=2)');
			// check productshoptb for products without a shop
			if ($products !== false) {
				foreach ($products as $product) {
					if ($product["status"] == 2) {
						$p_arr[] = "You unpublished an item: <b>".$product["name"]."</b>, this item won't be available to buyers.";
					}
					if ($this->getData(true,'tbl_product_shop',array('product'=>$product["product"],'status'=>1)) === false) {
						$p_arr[] = "You have no active selling location options[shop] for this item: <b>".$product["name"]."</b>.";
					}
				}
			}

			return array('business'=>$b_arr,'shop'=>$s_arr,'method'=>$m_arr,'product'=>$p_arr);
		}

		public function _achieve($type=false){
			$user = $this->userData()["unique_id"];
			$achieved = $pending = array();
			$check_biz = $this->getData('business','tbl_business',array('user'=>$user));
			if ($check_biz !== false) {
				$achieved[] = "Congrats ".$this->userData()["first_name"].", you successfully created a business on Mubbi.";
			} else {
				$pending[] = "Hello ".$this->userData()["first_name"].", Get started by setting up your business <a href='".$this->generate_url('en/vendor/manage-business')."' class='text-thm6'><i class='fab fa-link'></i> here</a>.";
			}
			$check_shp = $this->getData(true,'tbl_shop',array('user'=>$user));
			
			if ($check_shp !== false && count($check_shp) > 0) {
				$achieved[] = "Congrats ".$this->userData()["first_name"].", you successfully created a shop for your business.";
				foreach ($check_shp as $key => $value) {
					$check_shipping = $this->getData('price','tbl_shipment',array('shop'=>$value["shop"]));
				}
			} else {
				$pending[] = "Hello ".$this->userData()["first_name"].", Add and setup locations where you have offices/shops for your business <a href='".$this->generate_url('en/vendor/manage-shop')."' class='text-thm6'><i class='fab fa-link'></i> here</a>.";
			}
			
			$check_pay = $this->getData('type','tbl_payment_methods',array('user'=>$user));
			if ($check_pay !== false) {
				$achieved[] = "Congrats ".$this->userData()["first_name"].", you successfully added a payment option for your business.";
			} else {
				$pending[] = "Hello ".$this->userData()["first_name"].", Manage how your business receive payment by clicking <a href='".$this->generate_url('en/vendor/manage-payment')."' class='text-thm6'><i class='fab fa-link'></i> here</a>.";
			}
			$check_prod = $this->getData('sub_cat','tbl_product',array('user'=>$user));
			if ($check_prod !== false) {
				$achieved[] = "Congrats ".$this->userData()["first_name"].", you successfully uploaded your product on Mubbi.";
			} else {
				$pending[] = "Hello ".$this->userData()["first_name"].", Start building your online inventory by uploading items to your business, <a href='".$this->generate_url('en/vendor/manage-product')."' class='text-thm6'><i class='fab fa-link'></i> click here</a>.";
			}
			if ($type === true) {
				return $achieved;
			} else {
				return $pending;
			}
		}

		public function checkSide(){
			$url = explode('/', "$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]");
			$indx = array_search('en', $url)+1;
			$u_type = $this->userData()["acc_type"];
			if ($u_type == 'user' && $url[$indx] !== 'account') {
				unset($_SESSION["loggedUser"]);
				header("Location: ".$this->site_url().'/log-in/');
				exit();	
			}
			if ($u_type == 'business' && $url[$indx] !== 'vendor') {
				unset($_SESSION["loggedUser"]);
				header("Location: ".$this->site_url().'/log-in/');
				exit();	
			}
		}

		public function checkSession(){
			if(!isset($_SESSION["loggedUser"]['loggedin']) || $_SESSION["loggedUser"]['loggedin'] !== true) {
				unset($_SESSION["loggedUser"]);
				header("Location: ".$this->site_url().'/log-in/');
				exit();
			}
			if(isset($_SESSION["loggedUser"]['sessionLastTime'])) {
				if((time() - $_SESSION["loggedUser"]['sessionLastTime']) > 4800){
					unset($_SESSION["loggedUser"]);
					header("Location: ".$this->site_url().'/log-in/');
					exit();
				}else{
					unset($_SESSION["loggedUser"]['sessionLastTime']);
					$_SESSION["loggedUser"]['sessionLastTime'] = time();
				}
			} else {
				unset($_SESSION["loggedUser"]);
				header("refresh: 4805; ".$this->site_url().'/log-in/');
				exit();
			}
		}

		public function money_separator($money){
			$abbr = '₦';
			$fmt = new NumberFormatter('en_US',NumberFormatter::CURRENCY);
			return str_replace('$', $abbr, $fmt->formatCurrency($money, "USD"));
			// return '₦'.str_replace('$', $abbr, $fmt->formatCurrency($money, "USD"));
        }

        public function userData(){
			$sql = $this->sqlSelect('SELECT * FROM tbl_user WHERE unique_id=?', 's', $_SESSION["loggedUser"]['userID']);
			if ($sql && $sql->num_rows === 1) {
				return $sql->fetch_assoc();
			} else {
				return false;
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

		public function switchAccount(){
			$id = $this->userData()["unique_id"];
			$db_email = $this->userData()["email"];
			$email = $_POST["email"];
			if (strtolower($db_email) === strtolower($email)) {
				$sql = $this->sqlUpdate('UPDATE tbl_user SET acc_type="business" WHERE unique_id=?', 's', $id);
				if ($sql) {
					return array('status'=>'success','msg'=>'You successfully switched to a business account.');
				}
			} else {
				return array('status'=>'error','msg'=>'Account email does not match, please enter correct account email.');
			}
		}

	public function newBusiness() {
		$user = $this->userData()["unique_id"];
		
		// Check subscription limits
		require_once 'Subscription.php';
		$subscription = new Subscription();
		$app_version_code = isset($_POST['app_version_code']) ? intval($_POST['app_version_code']) : 999;
		$can_create = $subscription->canCreateBusiness($user, $app_version_code);
		if($can_create['allowed'] === false) {
			return $can_create;
		}
		
		$name = $this->XSS($_POST["name"]);
		$phone = $this->XSS($_POST["phone"]);
		$phone2 = $this->XSS($_POST["phone2"]);
		$email = $this->XSS($_POST["email"]);
		$desc = $this->XSS($_POST["desc"]);
		$add_to_cart = 0;
		if (isset($_POST["add_to_cart"]) && $_POST["add_to_cart"] == 1) {
			$add_to_cart = 1;
		}
		if(!preg_match("/^[a-zA-Z0-9:._ -]*$/",$name) || strlen($name)<3){
			return array('status'=>"error","msg"=>"Check business name field: Too small OR contain invalid characters.");
		}
		if(!preg_match("/^[0-9 ]*$/",$phone) || strlen($phone)<11){
			return array('status'=>"error","msg"=>"Check phone field: Only numbers are allowed.");
		}
		if(!empty($phone2) && !preg_match("/^[0-9 ]*$/",$phone2)){
			return array('status'=>"error","msg"=>"Check phone field: Only numbers are allowed.");
		}
		if(!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			return array('status'=>"error","msg"=>"Check email field: Enter a valid e-mail address");
		}
   		$id = 'BUS-'.str_shuffle(rand(11111111111,99999999999));
   		$slug = strtolower(str_replace(' ', '-', $name));
   		$check_name = $this->sqlSelect('SELECT business FROM tbl_business WHERE slug=?','s',$slug);
   		if ($check_name && $check_name->num_rows > 0) {
   			return array('status'=>"error","msg"=>"Business name taken, please use another name");
   		}
   		$sql = $this->sqlInsert('INSERT INTO tbl_business(business,user,name,phone,phone2,email,slug,description,cart,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?)', 'ssssssssiss', $id,$user,$name,$phone,$phone2,$email,$slug,$desc,$add_to_cart,time(),time());
		if ($sql !== -1) {
			// NEEDS ATTENTION: Missing welcome/congratulations email when business is created
			// Send welcome email
			$user_data = $this->getData(false,'tbl_user',array('unique_id'=>$user));
			if ($user_data !== false) {
				$this->_business_created(array(
					"seller_email" => $user_data['email'],
					"seller_name" => $user_data['first_name'].' '.$user_data['last_name'],
					"business_name" => $name,
					"business_slug" => $slug
				));
			}
   			return array('status'=>"success","msg"=>"Business was successfully created");
   		} else {
   			return array('status'=>"error","msg"=>"Failed to create business, try again");
   		}
	}

		public function editBusiness() {
			$user = $this->userData()["unique_id"];
			$biz = $this->XSS($_POST["biz"]);
			$name = $this->XSS($_POST["name"]);
			$phone = $this->XSS($_POST["phone"]);
			$phone2 = $this->XSS($_POST["phone2"]);
			$email = $this->XSS($_POST["email"]);
			$desc = $this->XSS($_POST["desc"]);
			$add_to_cart = 0;
			if (isset($_POST["add_to_cart"]) && $_POST["add_to_cart"] == 1) {
				$add_to_cart = 1;
			}
			if(!preg_match("/^[a-zA-Z0-9:._ -]*$/",$name) || strlen($name)<3){
				return array('status'=>"error","msg"=>"Check business name field: Too small OR contain invalid characters.");
			}
			if(!preg_match("/^[0-9 ]*$/",$phone) || strlen($phone)<11){
				return array('status'=>"error","msg"=>"Check phone field: Only numbers are allowed.");
			}
			if(!empty($phone2) && !preg_match("/^[0-9 ]*$/",$phone2)){
				return array('status'=>"error","msg"=>"Check phone field: Only numbers are allowed.");
			}
			if(!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
				return array('status'=>"error","msg"=>"Check email field: Enter a valid e-mail address");
			}
	   		$sql = $this->sqlUpdate('UPDATE tbl_business SET name=?,phone=?,phone2=?,email=?,description=?,cart=? WHERE business=? AND user=?', 'sssssiss', $name,$phone,$phone2,$email,$desc,$add_to_cart,$biz,$user);
			if ($sql) {
				return array('status'=>"success","msg"=>array("Business information was successfully changed"));
			} else {
				return array('status'=>"error","msg"=>array("Failed to change business information, try again later"));
			}
		}

		public function newBizLogo(){
			$targetDir = "../img/business/";
			$id = 'BUS-'.$this->XSS($_POST['id']);
			$oldimg = $this->getData('logo','tbl_business',array('business'=>$id));
			if(isset($_FILES['photo']['name']) && $_FILES['photo']['size'] > 0 && $_FILES['photo']['size'] < 5100000) {
				$allowedTypes = array('png','jpg','jpeg');
				$fileType = strtolower(pathinfo(basename($_FILES['photo']['name']),PATHINFO_EXTENSION));
	            if(in_array($fileType, $allowedTypes)){
					$fileName = time().'_'.strtolower(str_replace(' ', '', preg_replace('/[^\w\s_]/', '', basename($_FILES['photo']['name']))));
			      	$targetFilePath = $targetDir . $fileName;
				   	if(move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFilePath)){
				   		$sql = $this->sqlUpdate('UPDATE tbl_business SET logo=? WHERE business=?', 'ss', $fileName,$id);
						if ($sql) {
							if ($oldimg != 'logo.jpg') {
								@unlink($targetDir.$oldimg);
							}
				   			return array('status'=>"success","msg"=>"Business logo was successfully updated");
				   		} else {
				   			@unlink($targetDir.$fileName);
				   			return array('status'=>"error","msg"=>"Failed to update Business logo, try again later");
				   		}
				   	} else {
				   		return array('status'=>"error","msg"=>"Failed to upload Business logo, try again later");
				   	}
				} else {
					return array('status'=>'error','msg'=>'File type not allowed, try another image');
				}
			} else {
				return array('status'=>'error','msg'=>'File too large(5MB). Please try again');
			}
		}

		public function newBizBanner(){
			$targetDir = "../img/business/";
			$id = 'BUS-'.$this->XSS($_POST['id']);
			$oldimg = $this->getData('banner','tbl_business',array('business'=>$id));
			if(isset($_FILES['photo']['name']) && $_FILES['photo']['size'] > 0 && $_FILES['photo']['size'] < 5100000) {
				$allowedTypes = array('png','jpg','jpeg');
				$fileType = strtolower(pathinfo(basename($_FILES['photo']['name']),PATHINFO_EXTENSION));
	            if(in_array($fileType, $allowedTypes)){
					$fileName = time().'_'.strtolower(str_replace(' ', '', preg_replace('/[^\w\s_]/', '', basename($_FILES['photo']['name']))));
			      	$targetFilePath = $targetDir . $fileName;
				   	if(move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFilePath)){
				   		$sql = $this->sqlUpdate('UPDATE tbl_business SET banner=? WHERE business=?', 'ss', $fileName,$id);
						if ($sql) {
							if ($oldimg != 'banner.webp') {
								@unlink($targetDir.$oldimg);
							}
				   			return array('status'=>"success","msg"=>"Business banner was successfully updated");
				   		} else {
				   			@unlink($targetDir.$fileName);
				   			return array('status'=>"error","msg"=>"Failed to update Business banner, try again later");
				   		}
				   	} else {
				   		return array('status'=>"error","msg"=>"Failed to upload Business banner, try again later");
				   	}
				} else {
					return array('status'=>'error','msg'=>'File type not allowed, try another image');
				}
			} else {
				return array('status'=>'error','msg'=>'File too large(5MB). Please try again');
			}
		}

	public function newShop() {
		$user = $this->userData()["unique_id"];
		
		// Check subscription limits
		require_once 'Subscription.php';
		$subscription = new Subscription();
		$app_version_code = isset($_POST['app_version_code']) ? intval($_POST['app_version_code']) : 999;
		$can_create = $subscription->canCreateShop($user, null, $app_version_code);
		if($can_create['allowed'] === false) {
			return $can_create;
		}
		
		$biz_id = $this->XSS($_POST["biz"]);
		$state = $this->XSS($_POST["state"]);
		$lga = $this->XSS($_POST["lga"]);
		$town = $this->XSS($_POST["town"]);
		$address = $this->XSS($_POST["address"]);
		// $phone = $this->XSS($_POST["phone"]);
		if(!preg_match("/^[a-zA-Z0-9_ -]*$/",$biz_id) || strlen($biz_id)<5){
			return array('status'=>"error","msg"=>"Business ID is invalid.");
		}
			if(!preg_match("/^[a-zA-Z_ -]*$/",$state) || strlen($state)<3){
				return array('status'=>"error","msg"=>"Check State field: Invalid characters OR Too small.");
			}
			if(!preg_match("/^[a-zA-Z_ -]*$/",$lga) || strlen($lga)<3){
				return array('status'=>"error","msg"=>"Check City field: Invalid characters OR Too small.");
			}
			if(!preg_match("/^[a-zA-Z_ -]*$/",$town) || strlen($town)<3){
				return array('status'=>"error","msg"=>"Check Town field: Invalid characters OR Too small.");
			}
			// if(!preg_match("/^[0-9 ]*$/",$phone) || strlen($phone)<11){
			// 	return array('status'=>"error","msg"=>"Check Phone field: Invalid characters OR Too small.");
			// }
			if(strlen($address)<3){
				return array('status'=>"error","msg"=>"Check Address field: Invalid characters OR Too small.");
			}
		$id = 'SHP-'.str_shuffle(rand(11111111111,99999999999));
   		$sql = $this->sqlInsert('INSERT INTO tbl_shop(shop,user,business,state,lga,town,address,created,updated) VALUES (?,?,?,?,?,?,?,?,?)', 'sssssssss', $id,$user,$biz_id,$state,$lga,$town,$address,time(),time());
		if ($sql !== -1) {
   			return array('status'=>"success","msg"=>"Business Location was successfully created");
   		} else {
   			return array('status'=>"error","msg"=>"Failed to create new business location, try again later");
   		}
	}

		public function editShop() {
			$shop = $this->XSS($_POST["shop"]);
			$state = $this->XSS($_POST["state"]);
			$lga = $this->XSS($_POST["lga"]);
			$town = $this->XSS($_POST["town"]);
			$address = $this->XSS($_POST["address"]);
			// $phone = $this->XSS($_POST["phone"]);
			if(!preg_match("/^[a-zA-Z_ -]*$/",$state) || strlen($state)<3){
				return array('status'=>"error","msg"=>"Check State field: Invalid characters OR Too small.");
			}
			if(!preg_match("/^[a-zA-Z_ -]*$/",$lga) || strlen($lga)<3){
				return array('status'=>"error","msg"=>"Check City field: Invalid characters OR Too small.");
			}
			if(!preg_match("/^[a-zA-Z_ -]*$/",$town) || strlen($town)<3){
				return array('status'=>"error","msg"=>"Check Town field: Invalid characters OR Too small.");
			}
			// if(!preg_match("/^[0-9 ]*$/",$phone) || strlen($phone)<11){
			// 	return array('status'=>"error","msg"=>"Check Phone field: Invalid characters OR Too small.");
			// }
			if(strlen($address)<3){
				return array('status'=>"error","msg"=>"Check Address field: Invalid characters OR Too small.");
			}
			$sql = $this->sqlUpdate('UPDATE tbl_shop SET state=?,lga=?,town=?,address=?,updated=? WHERE shop=?', 'ssssss', $state,$lga,$town,$address,time(),$shop);
			if ($sql) {
	   			return array('status'=>"success","msg"=>"Shop changes were successfully saved");
	   		} else {
	   			return array('status'=>"error","msg"=>"Failed to save shop changes, try again later");
	   		}
		}

	public function newProduct() {
		$errors = array();

		$product = 'PID-'.str_shuffle(rand(11111111111,99999999999));
		$user = $this->userData()["unique_id"];
		
		// Check subscription limits
		require_once 'Subscription.php';
		$subscription = new Subscription();
		$app_version_code = isset($_POST['app_version_code']) ? intval($_POST['app_version_code']) : 999;
		
		// Check if video is being uploaded
		$has_video = isset($_POST["video_link"]) && !empty($_POST["video_link"]);
		
		// Count images being uploaded
		$image_count = 0;
		if (isset($_FILES["images"]) && is_array($_FILES["images"]["name"])) {
			$image_count = count(array_filter($_FILES["images"]["name"]));
		}
		
		$can_create = $subscription->canCreateProduct($user, $has_video, $image_count, $app_version_code);
		if($can_create['allowed'] === false) {
			return $can_create;
		}
		
		// Get max images allowed for this user
		$max_images_allowed = $subscription->getUserMaxImages($user);
		
		$biz_id = $this->XSS($_POST["business"]);
		$shop = implode(',', $_POST["shop"]);
		$cat = $this->XSS($_POST["cat"]);
		$name = $this->XSS($_POST["name"]);
		$price = $this->XSS(str_replace(',', '', $_POST["price"]));
		$old_price = 0;
		$qty = $this->XSS($_POST["quantity"]);
		if ($qty === '' || $qty === 0) {$qty = 1;}
		$desc = $this->XSS($_POST["description"]);
		// input validation
		if(!preg_match("/^[a-zA-Z0-9-]*$/",$biz_id)){$errors["error"][] = "Business ID is invalid";}
		if(!preg_match("/^[a-zA-Z0-9,-]*$/",$shop)){$errors["error"][] = "Shop ID is invalid".$shop;}
		if(!preg_match("/^[0-9]*$/",$cat) || strlen($cat)<1){$errors["error"][] = "Categoty ID is invalid";}
		if(!preg_match("/^[a-zA-Z0-9_+ -:]*$/",$name) || strlen($name)<1){$errors["error"][] = "Please check product name for characters";}
		if(!preg_match("/^[0-9 ]*$/",$price) || strlen($price)<1){$errors["error"][] = "Please check product price";}
		if(!preg_match("/^[0-9 ]*$/",$qty) || strlen($qty)<1){$errors["error"][] = "Please check product quantity";}
		// if(!empty($desc) && strlen($desc)<5){$errors["error"][] = "Please check product description";}

		// Get business name for watermark
		$business_data = $this->getData(false, 'tbl_business', array('business' => $biz_id));
		$business_name = ($business_data !== false && isset($business_data['name'])) ? $business_data['name'] : '';

		$biz_slug = $this->getData("slug",'tbl_business',array('business'=>$biz_id));
		$pslug = strtolower($biz_slug."/".str_replace(' ','-',$name));
		$check_slug = $this->getData("slug","tbl_product",array("user"=>$user,"slug"=>$pslug));
		if($check_slug !== false){
			$errors["error"][] = "A product in your selected business already uses that Item name.<br>Please modify the Item name to continue.";
		}

		// Validate image count against subscription limit
		if ($image_count > $max_images_allowed && $max_images_allowed < 999999) {
			$plan_name = $subscription->getUserActiveSubscription($user) !== false ? $subscription->getUserActiveSubscription($user)['plan_name'] : 'Basic';
			$errors["error"][] = "You can only upload up to $max_images_allowed image(s) per product on your $plan_name plan. Please upgrade to upload more images.";
		}

		if (count($errors) > 0) {
			return $errors;
		}

		// Create image array based on max_images_allowed (or default to 10 if unlimited)
		$max_array_size = ($max_images_allowed >= 999999) ? 20 : min($max_images_allowed, 20);
		$upImgArr = array_fill(0, $max_array_size, 'null');
		$targetDir = "../img/product/";
		$uploadedFiles = $_FILES["images"];
		
		// Loop through each file
		// file validation
			for ($i = 0; $i < count($uploadedFiles["name"]); $i++) {
				$fileName = time().'_'.$i.'_'.strtolower(str_replace(' ', '', basename($uploadedFiles["name"][$i])));
				$targetFilePath = $targetDir . $fileName;
				$fileType = strtolower(pathinfo(basename($uploadedFiles["name"][$i]),PATHINFO_EXTENSION));
				// Check if file already exists
				if (file_exists($targetFilePath)) {
					$errors["error"][] = 'A file with name '.$fileName.' already exists';
				} else {
					// Check file size (5MB limit)
					if ($uploadedFiles["size"][$i] > 5000000) {
						$errors["error"][] = 'This file: '.$fileName.' is too large';
					} else {
						// Allow certain file formats
						$allowedTypes = array("png","jpg","jpeg");
						if (in_array($fileType, $allowedTypes)) {
							// Check if target directory exists and is writable
							if (!is_dir($targetDir) || !is_writable($targetDir)) {
								$errors["error"][] = 'Upload directory is not accessible. Please contact support.';
							} else {
								// Upload file
								if (move_uploaded_file($uploadedFiles["tmp_name"][$i], $targetFilePath)) {
									// Verify file was actually written
									if (file_exists($targetFilePath)) {
										// Apply watermark to the uploaded image with business name
										$this->applyWatermark($targetFilePath, $business_name);
										$upImgArr[$i] = $fileName;
									} else {
										$errors["error"][] = 'File upload verification failed for '.$fileName;
									}
								} else {
									$errors["error"][] = 'There was an error uploading '.$fileName.', please reload the page and try again';
								}
							}
						} else {
							$errors["error"][] = 'Only JPG, JPEG and PNG files are allowed.';
						}
					}
				}
			}
			if (count($errors) > 0) {
				for ($i=0; $i < count($upImgArr); $i++) { 
					if($upImgArr[$i] != "null"){
						@unlink($targetDir.$upImgArr[$i]);
					}
				}
				return $errors;
			} else {
				$arr = array();
				$inp = json_decode($this->getData('inputs','tbl_category',array('id'=>$cat)), true);
				foreach ($inp as $key => $value) {
					$arr[$value["name"]] = array('name'=>$_POST["".$value["name"]],'placeholder'=>$value["placeholder"]);
				}
				foreach ($upImgArr as $key => $value) {
					$arr[$key] = $value;
				}
				$query = 'INSERT INTO tbl_product_details VALUES ';
				$numItems = count($arr);
				$b = 0;
				foreach ($arr as $key => $val) {
					if (is_array($val) && !array_key_exists('name', $val)) { $val = implode(',', $val); }
					if(!is_array($val) && strlen($val)<1){$errors["error"][] = "Please check the [ ".$key." ] field";}
					if(++$b === $numItems) {
						if (is_array($val)) {
							$query .= '(NULL,"'.$product.'","'.$key.'","'.$val["name"].'","'.$val["placeholder"].'")';
						} else {
							$query .= '(NULL,"'.$product.'","'.$key.'","'.$val.'",NULL)';
						}
					} else {
						if (is_array($val)) {
							$query .= '(NULL,"'.$product.'","'.$key.'","'.$val["name"].'","'.$val["placeholder"].'"),';
						} else {
							$query .= '(NULL,"'.$product.'","'.$key.'","'.$val.'",NULL),';
						}
					}
				}
				// for the video data
				$query .= ',(NULL,"'.$product.'","video_platform","'.$_POST["video_platform"].'","")';
				$query .= ',(NULL,"'.$product.'","original_video_link","'.mysqli_real_escape_string($this->connect(), $_POST["original_video_link"]).'","")';
				$query .= ',(NULL,"'.$product.'","embed_video_link","'.mysqli_real_escape_string($this->connect(), $_POST["video_link"]).'","")';
				
				$query2 = 'INSERT INTO tbl_product_shop VALUES ';
				$numshops = count($_POST['shop']);
				$c = 0;
				foreach ($_POST['shop'] as $val) {
					if(++$c === $numshops) {
						$query2 .= '(NULL,"'.$product.'","'.$biz_id.'","'.$val.'","1","'.time().'","'.time().'")';
					} else {
						$query2 .= '(NULL,"'.$product.'","'.$biz_id.'","'.$val.'","1","'.time().'","'.time().'"),';
					}
				}
				if (count($errors) > 0) {
					for ($i=0; $i < count($upImgArr); $i++) {
						if($upImgArr[$i] != "null"){
							@unlink($targetDir.$upImgArr[$i]);
						}
					}
					return $errors;
				} else {
					$sql = $this->sqlInsert('INSERT INTO tbl_product(product,user,sub_cat,name,price,old_price,quantity,description,slug,created,updated) VALUES (?,?,?,?,?,?,?,?,?,?,?)', 'ssssiiissss', $product,$user,$cat,$name,$price,$old_price,$qty,$desc,$pslug,time(),time());
					if ($sql !== -1) {
						$sql1 = $this->sqlInsert($query);
						if ($sql1 !== -1) {
							$sql2 = $this->sqlInsert($query2);
							if ($sql2 !== -1) {
								return array('status'=>"success","msg"=>"Product was successfully uploaded");
							} else {
								// Rollback: delete product details
								$C = $this->connect();
								if($C !== false) {
									$stmt = $C->prepare("DELETE FROM tbl_product_details WHERE product_id=?");
									if($stmt) {
										$stmt->bind_param('s', $product);
										$stmt->execute();
										$stmt->close();
									}
								}
							}
						} else {
							// Rollback: delete product
							$C = $this->connect();
							if($C !== false) {
								$stmt = $C->prepare("DELETE FROM tbl_product WHERE product=?");
								if($stmt) {
									$stmt->bind_param('s', $product);
									$stmt->execute();
									$stmt->close();
								}
							}
						}
			   		}
		   			for ($i=0; $i < count($upImgArr); $i++) { 
		   				if($upImgArr[$i] != "null"){
							@unlink($targetDir.$upImgArr[$i]);
						}
					}
		   			return array('status'=>"error","msg"=>"Failed to create product, try again later");
			   	}
			}
		}

		public function editProduct() {
			$errors = array();
			$user = $this->userData()["unique_id"];
			
			// Get business name for watermark
			$product_id = isset($_POST["product"]) ? $this->XSS($_POST["product"]) : '';
			$business_name = '';
			if (!empty($product_id)) {
				// Get business from product_shop table
				$product_shop = $this->getData(false, 'tbl_product_shop', array('product' => $product_id, 'status' => 1));
				if ($product_shop !== false && isset($product_shop['business'])) {
					$business_data = $this->getData(false, 'tbl_business', array('business' => $product_shop['business']));
					if ($business_data !== false && isset($business_data['name'])) {
						$business_name = $business_data['name'];
					}
				}
			}
			
			// Check subscription limits for images
			require_once 'Subscription.php';
			$subscription = new Subscription();
			$max_images_allowed = $subscription->getUserMaxImages($user);
			
			$targetDir = "../img/product/";
			$uploadedFiles = $_FILES["images"];
			$oldimages = json_decode($_POST["oldimages"],true);
			
			// Count total images (new + old)
			$new_image_count = isset($uploadedFiles["name"]) ? count(array_filter($uploadedFiles["name"])) : 0;
			$old_image_count = is_array($oldimages) ? count(array_filter($oldimages, function($img) { return $img !== 'null' && !empty($img); })) : 0;
			
			// Calculate total images after edit
			$total_images = $new_image_count;
			
			// Validate image count against subscription limit
			if ($total_images > $max_images_allowed && $max_images_allowed < 999999) {
				$plan_name = $subscription->getUserActiveSubscription($user) !== false ? $subscription->getUserActiveSubscription($user)['plan_name'] : 'Basic';
				$errors["error"][] = "You can only upload up to $max_images_allowed image(s) per product on your $plan_name plan. Please upgrade to upload more images.";
			}
			
			// Create image array based on max_images_allowed (or default to 10 if unlimited)
			$max_array_size = ($max_images_allowed >= 999999) ? 20 : min($max_images_allowed, 20);
			$upImgArr = array_fill(0, $max_array_size, 'null');
			
			// Loop through each file
			// file validation
			if (count($uploadedFiles["name"]) < count($oldimages)) {
				$diff = count($oldimages)-count($uploadedFiles["name"]);
				$errors["error"][] = 'Please select ['.$diff.'] more image(s) to continue.';
				return $errors;
			}
			
			if (count($errors) > 0) {
				return $errors;
			}
			for ($i = 0; $i < count($uploadedFiles["name"]); $i++) {
				$fileName = time().'_'.$i.'_'.strtolower(str_replace(' ', '', basename($uploadedFiles["name"][$i])));
				$targetFilePath = $targetDir . $fileName;
				$fileType = strtolower(pathinfo(basename($uploadedFiles["name"][$i]),PATHINFO_EXTENSION));
				// Check if file already exists
				if (file_exists($targetFilePath)) {
					$errors["error"][] = 'A file with name '.$fileName.' already exists';
				} else {
					// Check file size (5MB limit)
					if ($uploadedFiles["size"][$i] > 5000000) {
						echo "File " . $fileName . " is too large. ";
						$errors["error"][] = 'This file: '.$fileName.' is too large';
					} else {
						// Allow certain file formats
						$allowedTypes = array("png","jpg","jpeg");
						if (in_array($fileType, $allowedTypes)) {
							// Check if target directory exists and is writable
							if (!is_dir($targetDir) || !is_writable($targetDir)) {
								$errors["error"][] = 'Upload directory is not accessible. Please contact support.';
							} else {
								// Upload file
								if (move_uploaded_file($uploadedFiles["tmp_name"][$i], $targetFilePath)) {
									// Verify file was actually written
									if (file_exists($targetFilePath)) {
										// Apply watermark to the uploaded image with business name
										$this->applyWatermark($targetFilePath, $business_name);
										$upImgArr[$i] = $fileName;
									} else {
										$errors["error"][] = 'File upload verification failed for '.$fileName;
									}
								} else {
									$errors["error"][] = 'There was an error uploading '.$fileName.', please reload the page and try again';
								}
							}
						} else {
							$errors["error"][] = 'Only JPG, JPEG and PNG files are allowed.';
						}
					}
				}
			}
			if (count($errors) > 0) {
				for ($i=0; $i < count($upImgArr); $i++) { 
					if($upImgArr[$i] != "null"){
						@unlink($targetDir.$upImgArr[$i]);
					}
				}
				return $errors;
			} else {
				$product = $this->XSS($_POST["product"]);;
				$user = $this->userData()["unique_id"];
				$shop = implode(',', $_POST["shop"]);
				$cat = $this->XSS($_POST["cat"]);
				$name = $this->XSS($_POST["name"]);
				$price = $this->XSS(str_replace(',', '', $_POST["price"]));
				$newprice = 0;
				if (str_replace(',', '', $_POST["newprice"]) > 0) { $newprice = $price; $price = $this->XSS(str_replace(',', '', $_POST["newprice"])); } //put newprice in old_price nd price in price
				if (str_replace(',', '', $_POST["newprice"]) > 0 && $price >= $newprice) {
					$errors["error"][] = "Discount Price must be less than original product price";
				}
				$qty = $this->XSS($_POST["quantity"]);
				if ($qty === '' || $qty === 0) {$qty = 1;}
				$desc = $this->XSS($_POST["description"]);
				// input validation
				if(!preg_match("/^[a-zA-Z0-9, -]*$/",$shop)){$errors["error"][] = "Shop ID is invalid";}
				if(!preg_match("/^[0-9 ]*$/",$cat) || strlen($cat)<1){$errors["error"][] = "Categoty ID is invalid";}
				if(!preg_match("/^[a-zA-Z0-9_+ -:]*$/",$name) || strlen($name)<1){$errors["error"][] = "Please check product name for characters";}
				if(!preg_match("/^[0-9 ]*$/",$price) || strlen($price)<1){$errors["error"][] = "Please check product price";}
				if(!preg_match("/^[0-9 ]*$/",$newprice)){$errors["error"][] = "Please check product discount price";}
				if(!preg_match("/^[0-9 ]*$/",$qty) || strlen($qty)<1){$errors["error"][] = "Please check product quantity";}
				// if(strlen($desc)<5){$errors["error"][] = "Please check product description";}

				$arr = array();
				$inp = json_decode($this->getData('inputs','tbl_category',array('id'=>$cat)), true);
				foreach ($inp as $key => $value) {
					$arr[$value["name"]] = $_POST["".$value["name"]];
				}
				foreach ($upImgArr as $key => $value) {
					$arr[$key] = $value;
				}
				if (count($errors) > 0) {
					for ($i=0; $i < count($upImgArr); $i++) { 
						if($upImgArr[$i] != "null"){
							@unlink($targetDir.$upImgArr[$i]);
						}
					}
					return $errors;
				} else {
					$sql = $this->sqlUpdate('UPDATE tbl_product SET name=?,price=?,old_price=?,quantity=?,description=?,updated=? WHERE product=?', 'siiisss', $name,$price,$newprice,$qty,$desc,time(),$product);
					if ($sql) {
						$cnt = 0;
						foreach ($arr as $key => $val) {
							if (is_array($val)) { $val = implode(',', $val); }
							$cnt++;
							$result = $this->sqlUpdate('UPDATE tbl_product_details SET input_value=? WHERE product_id=? AND input_name=?', 'sss', $val,$product,$key);
							if ($this->connect()->affected_rows === 0) {
								$this->sqlInsert('INSERT INTO tbl_product_details VALUES (NULL,?,?,?,NULL)', 'sss', $product, $key, $val);
							}
						}

						// for the video data
						$res1 = $this->sqlUpdate('UPDATE tbl_product_details SET input_value=? WHERE product_id=? AND input_name=?', 'sss', $_POST["video_platform"],$product,'video_platform');
						if ($this->connect()->affected_rows === 0) {
							$this->sqlInsert('INSERT INTO tbl_product_details VALUES (NULL,?,?,?,NULL)', 'sss', $product, 'video_platform', $_POST["video_platform"]);
						}

						$res2 = $this->sqlUpdate('UPDATE tbl_product_details SET input_value=? WHERE product_id=? AND input_name=?', 'sss', mysqli_real_escape_string($this->connect(), $_POST["original_video_link"]),$product,'original_video_link');
						if ($this->connect()->affected_rows === 0) {
							$this->sqlInsert('INSERT INTO tbl_product_details VALUES (NULL,?,?,?,NULL)', 'sss', $product, 'original_video_link', mysqli_real_escape_string($this->connect(), $_POST["original_video_link"]));
						}

						$res3 = $this->sqlUpdate('UPDATE tbl_product_details SET input_value=? WHERE product_id=? AND input_name=?', 'sss', mysqli_real_escape_string($this->connect(), $_POST["video_link"]),$product,'embed_video_link');
						if ($this->connect()->affected_rows === 0) {
							$this->sqlInsert('INSERT INTO tbl_product_details VALUES (NULL,?,?,?,NULL)', 'sss', $product, 'embed_video_link', mysqli_real_escape_string($this->connect(), $_POST["video_link"]));
						}

						if ($cnt == count($arr)) {
							$this->sqlUpdate("UPDATE tbl_product_shop SET status=? WHERE product=?", "is", 0,$product);
							$cntt = 0;
							$C = $this->connect();
							if($C === false) {
								return array('status'=>"error","msg"=>"Database connection failed");
							}
							foreach ($_POST['shop'] as $value) {
								$shop_biz = $this->getData("business",'tbl_shop',array('shop'=>$value));
								$stmt = $C->prepare("SELECT status FROM tbl_product_shop WHERE product=? AND shop=?");
								if($stmt) {
									$stmt->bind_param('ss', $product, $value);
									$stmt->execute();
									$row_check = $stmt->get_result();
									$stmt->close();
									$cntt++;
									if ($row_check && $row_check->num_rows > 0) {
										$update_time = time();
										$stmt2 = $C->prepare("UPDATE tbl_product_shop SET status=1,updated=? WHERE product=? AND shop=?");
										if($stmt2) {
											$stmt2->bind_param('iss', $update_time, $product, $value);
											$stmt2->execute();
											$stmt2->close();
										}
									} else {
										$this->sqlInsert('INSERT INTO tbl_product_shop VALUES(NULL,?,?,?,1,?,?)', 'sssss', $product,$shop_biz,$value,time(),time());
									}
								}
							}
							if ($cntt == count($_POST['shop'])) {
								for ($i=0; $i < count($oldimages); $i++) {
									@unlink($targetDir.$oldimages[$i]);
								}
							}
							return array('status'=>"success","msg"=>"Product changes were successfully saved");
						}
			   		}
		   			for ($i=0; $i < count($upImgArr); $i++) { 
		   				if($upImgArr[$i] != "null"){
							@unlink($targetDir.$upImgArr[$i]);
						}
					}
		   			return array('status'=>"error","msg"=>"Failed to save product changes, try again later");
			   	}
			}
		}

		public function actionBiz(){
			$type = $_POST["type"];
			$biz_id = $_POST['id'];
			if ($type == 'publish') {
				$sql = $this->sqlUpdate('UPDATE tbl_business SET status=? WHERE business=?', 'ss', 1,$biz_id);
				if ($sql) {
					return array('status'=>"success","msg"=>array("Business was successfully published"));
				} else {
					return array('status'=>"error","msg"=>array("Failed to publish business, try again later"));
				}
			} else if ($type == 'unpublish') {
				$sql = $this->sqlUpdate('UPDATE tbl_business SET status=? WHERE business=?', 'ss', 2,$biz_id);
				if ($sql) {
					return array('status'=>"success","msg"=>array("Business was successfully unpublished"));
				} else {
					return array('status'=>"error","msg"=>array("Failed to unpublish business, try again later"));
				}
			} else if ($type == 'delete') {
				$sql = $this->sqlUpdate('UPDATE tbl_business SET status=? WHERE business=?', 'ss', 3,$biz_id);
				if ($sql) {
					return array('status'=>"success","msg"=>array("Business was successfully removed"));
				} else {
					return array('status'=>"error","msg"=>array("Failed to remove business, try again later"));
				}
			} else if ($type == 'link') {
				$slug = $this->XSS($_POST["link"]);
				$slug = str_replace(' ','-',$slug);
				$sql = $this->sqlUpdate('UPDATE tbl_business SET slug=? WHERE business=?', 'ss', $slug,$biz_id);
				if ($sql) {
					return array('status'=>"success","msg"=>array("Business link changed successfully"));
				} else {
					return array('status'=>"error","msg"=>array("Failed to change business link, try again later"));
				}
			}
		}

		public function actionShop(){
			$type = $_POST["type"];
			$shopid = $_POST['id'];
			if ($type == 'publish') {
				$sql = $this->sqlUpdate('UPDATE tbl_shop SET status=? WHERE shop=?', 'ss', 1,$shopid);
				if ($sql) {
					return array('status'=>"success","msg"=>array("Shop was successfully published"));
				} else {
					return array('status'=>"error","msg"=>array("Failed to publish shop, try again later"));
				}
			} else if ($type == 'unpublish') {
				$sql = $this->sqlUpdate('UPDATE tbl_shop SET status=? WHERE shop=?', 'ss', 2,$shopid);
				if ($sql) {
					return array('status'=>"success","msg"=>array("Shop was successfully unpublished"));
				} else {
					return array('status'=>"error","msg"=>array("Failed to unpublish shop, try again later"));
				}
			} else if ($type == 'delete') {
				$sql = $this->sqlUpdate('UPDATE tbl_shop SET status=? WHERE shop=?', 'ss', 3,$shopid);
				if ($sql) {
					return array('status'=>"success","msg"=>array("Shop was successfully removed"));
				} else {
					return array('status'=>"error","msg"=>array("Failed to remove shop, try again later"));
				}
			}
		}

		public function switchShop(){
			$val = $_POST["new_value"];
			$shop_id = $_POST['sid'];
			$product_id = $_POST['pid'];
			$sql = $this->sqlUpdate('UPDATE tbl_product_shop SET status=? WHERE product=? AND shop=?', 'iss', $val,$product_id,$shop_id);
			if ($sql) {
				if ($val == 1) {
					return array('status'=>"success","msg"=>array("Product has been added to this shop."));
				} else {
					return array('status'=>"success","msg"=>array("Product has been removed from this shop."));
				}
			} else {
				return array('status'=>"error","msg"=>array("Failed to update pay on delivery, try again later"));
			}
		}

		public function switchDelivery(){
			$status = $_POST["status"];
			$shop_id = 'SHP-'.$_POST['id'];
			if ($status == 1) {
				$status = 0;
			} else {
				$status = 1;
			}
			$sql = $this->sqlUpdate('UPDATE tbl_shop SET pay_on_delivery=? WHERE shop=?', 'ss', $status,$shop_id);
			if ($sql) {
				if ($status === 1) {
					return array('status'=>"success","msg"=>array("Pay on delivery activated"));
				} else {
					return array('status'=>"success","msg"=>array("Pay on delivery de-activated"));
				}
			} else {
				return array('status'=>"error","msg"=>array("Failed to update pay on delivery, try again later"));
			}
		}

		public function switchShipping(){
			$status = $_POST["status"];
			$shop_id = 'SHP-'.$_POST['id'];
			if ($status == 1) {
				$status = 0;
			} else {
				$status = 1;
			}
			$sql = $this->sqlUpdate('UPDATE tbl_shop SET free_shipping=? WHERE shop=?', 'ss', $status,$shop_id);
			if ($sql) {
				if ($status === 1) {
					return array('status'=>"success","msg"=>array("Free shipping activated"));
				} else {
					return array('status'=>"success","msg"=>array("Free shipping de-activated"));
				}
			} else {
				return array('status'=>"error","msg"=>array("Failed to update free shipping, try again later"));
			}
		}

	public function actionProduct(){
		$type = $_POST["type"];
		$prod_id = $_POST['id'];
		if ($type == 'publish') {
			$sql = $this->sqlUpdate('UPDATE tbl_product SET status=? WHERE product=?', 'ss', 1,$prod_id);
			if ($sql) {
				return array('status'=>"success","msg"=>array("Product was successfully published"));
			} else {
				return array('status'=>"error","msg"=>array("Failed to publish product, try again later"));
			}
		} else if ($type == 'unpublish') {
			// Check if user has unpublish access based on subscription plan
			require_once 'Subscription.php';
			$subscription = new Subscription();
			
			// Get current user
			$user_data = $this->userData();
			if ($user_data === false) {
				return array('status'=>"error","msg"=>array("User not found"));
			}
			$user_id = $user_data["unique_id"];
			
			// Get user's active subscription or default plan
			$current_subscription = $subscription->getUserActiveSubscription($user_id);
			$unpublish_access = false;
			
			if ($current_subscription !== false) {
				$unpublish_access = (int)$current_subscription['unpublish_access'] == 1;
			} else {
				// No active subscription, check default plan (Basic/Starter)
				$default_limits = $subscription->getDefaultPlanLimits();
				$unpublish_access = isset($default_limits['unpublish_access']) ? (int)$default_limits['unpublish_access'] == 1 : false;
			}
			
			// Check if user has unpublish access
			if (!$unpublish_access) {
				$plan_name = $current_subscription !== false ? $current_subscription['plan_name'] : 'Basic';
				return array(
					'status'=>"error",
					'msg'=>array("Unpublish access is not available on your $plan_name plan. Please upgrade your subscription to unpublish products.")
				);
			}
			
			$sql = $this->sqlUpdate('UPDATE tbl_product SET status=? WHERE product=?', 'ss', 2,$prod_id);
			if ($sql) {
				return array('status'=>"success","msg"=>array("Product was successfully unpublished"));
			} else {
				return array('status'=>"error","msg"=>array("Failed to unpublish product, try again later"));
			}
		} else if ($type == 'delete') {
				// also check if product has any pending orders
				if ($this->getData('status','tbl_product',array('product'=>$prod_id)) == 0) {
					// delete all product related info as it has neva been published
					$C = $this->connect();
					if($C === false) {
						return array('status'=>"error","msg"=>array("Database connection failed"));
					}
					try {
						$stmt1 = $C->prepare("DELETE FROM tbl_product WHERE product=?");
						$stmt2 = $C->prepare("DELETE FROM tbl_product_details WHERE product_id=?");
						$stmt3 = $C->prepare("DELETE FROM tbl_product_shop WHERE product=?");
						
						if($stmt1 && $stmt2 && $stmt3) {
							$stmt1->bind_param('s', $prod_id);
							$stmt2->bind_param('s', $prod_id);
							$stmt3->bind_param('s', $prod_id);
							
							$stmt1->execute();
							$stmt2->execute();
							$stmt3->execute();
							
							$stmt1->close();
							$stmt2->close();
							$stmt3->close();
							
							return array('status'=>"success","msg"=>array("Product was successfully removed"));
						}
					} catch (Exception $e) {
						error_log("Product delete exception: " . $e->getMessage());
						return array('status'=>"error","msg"=>array("Failed to delete product"));
					}
				} else {
					$sql = $this->sqlUpdate('UPDATE tbl_product SET status=? WHERE product=?', 'ss', 3,$prod_id);
					if ($sql) {
						return array('status'=>"success","msg"=>array("Product was successfully removed"));
					} else {
						return array('status'=>"error","msg"=>array("Failed to remove product, try again later"));
					}
				}
			}
		}

		public function setProfileImage(){
			$targetDir = "../img/user/";
			$oldimg = $this->userData()["photo"];
			if(isset($_FILES['photo']['name']) && $_FILES['photo']['size'] > 0 && $_FILES['photo']['size'] < 5100000) {
				$allowedTypes = array('png','jpg','jpeg');
				$fileType = strtolower(pathinfo(basename($_FILES['photo']['name']),PATHINFO_EXTENSION));
	            if(in_array($fileType, $allowedTypes)){
					$fileName = time().'_'.strtolower(str_replace(' ', '', basename($_FILES['photo']['name'])));
			      	$targetFilePath = $targetDir . $fileName;
				   	if(move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFilePath)){
				   		$sql = $this->sqlUpdate('UPDATE tbl_user SET photo=? WHERE unique_id=?', 'ss', $fileName,$this->userData()["unique_id"]);
						if ($sql) {
							if ($oldimg != 'avatar.webp') {
								@unlink($targetDir.$oldimg);
							}
				   			return array('status'=>"success","msg"=>"Profile picture was successfully updated");
				   		} else {
				   			@unlink($targetDir.$fileName);
				   			return array('status'=>"error","msg"=>"Failed to update profile picture, try again later");
				   		}
				   	} else {
				   		return array('status'=>"error","msg"=>"Failed to upload profile picture, try again later");
				   	}
				} else {
					return array('status'=>'error','msg'=>'File type not allowed, try another image');
				}
			} else {
				return array('status'=>'error','msg'=>'File too large(5MB). Please try again');
			}
		}

		public function deleteProfileImage(){
			$targetDir = "../img/user/";
			$oldimg = $this->userData()["photo"];
			$sql = $this->sqlUpdate('UPDATE tbl_user SET photo="avatar.webp" WHERE unique_id=?', 's', $this->userData()["unique_id"]);
			if ($sql) {
				if ($oldimg != 'avatar.webp') {
					@unlink($targetDir.$oldimg);
				}
	   			return array('status'=>"success","msg"=>"Profile picture was successfully deleted");
	   		}
   			return array('status'=>"error","msg"=>"Failed to delete profile picture, try again later");
		}

		public function changeAccountInfo(){
			$errors = array();
			$first = $this->XSS($_POST["first"]);
			$last = $this->XSS($_POST["last"]);
			$other = $this->XSS($_POST["other"]);
			$phone = $this->XSS($_POST["phone"]);
			$dob = $this->XSS($_POST["dob"]);
			$state = $this->XSS($_POST["state"]);
			$lga = $this->XSS($_POST["lga"]);
			$address = $this->XSS($_POST["address"]);
			$gender = $this->XSS($_POST["gender"]);
			if(!preg_match("/^[a-zA-Z ]*$/",$first) || strlen($first)<2){$errors["error"][] = "First name too short or has invalid characters";}
			if(!preg_match("/^[a-zA-Z ]*$/",$last) || strlen($last)<2){$errors["error"][] = "Last name too short or has invalid characters";}
			if(!preg_match("/^[a-zA-Z ]*$/",$other)){$errors["error"][] = "Other names too short or has invalid characters";}
			if(!preg_match("/^[0-9 ]*$/",$phone) || strlen($phone)<11){$errors["error"][] = "Phone number too short or has invalid characters";}
			if(!preg_match("/^[0-9 -]*$/",$dob) || strlen($dob)<8){$errors["error"][] = "Date of birth has invalid characters";}
			if(!preg_match("/^[a-z]*$/",$gender) || strlen($gender)<1){$errors["error"][] = "Gender has invalid characters";}
			if(!preg_match("/^[a-zA-Z -]*$/",$state) || strlen($state)<3){$errors["error"][] = "State has invalid characters";}
			if(!preg_match("/^[a-zA-Z -]*$/",$lga) || strlen($lga)<3){$errors["error"][] = "L.G.A has invalid characters";}
			if(!preg_match("/^[a-zA-Z0-9.,:; -]*$/",$address) || strlen($address)<10){$errors["error"][] = "Address too short or has invalid characters";}
			if (count($errors) > 0) {
				return $errors;exit();
			} else {
				$sql = $this->sqlUpdate('UPDATE tbl_user SET first_name=?,last_name=?,other_names=?,phone=?,gender=?,dob=?,state=?,lga=?,address=? WHERE unique_id=?', 'ssssssssss', $first,$last,$other,$phone,$gender,$dob,$state,$lga,$address,$this->userData()["unique_id"]);
				if ($sql) {
		   			return array('status'=>"success","msg"=>"Profile information was successfully updated");
		   		} else {
		   			return array('status'=>"error","msg"=>"Failed to update profile information, try again later");
		   		}
			}
		}

		public function socialHandle(){
			$errors = array();
			$user_id = $this->userData()["unique_id"];
			$facebook = $this->XSS($_POST["facebook"]);
			$twitter = $this->XSS($_POST["twitter"]);
			$instagram = $this->XSS($_POST["instagram"]);
			$tiktok = $this->XSS($_POST["tiktok"]);
			if(!preg_match("/^[a-zA-Z0-9@._ -]*$/",$facebook)){$errors["error"][] = "Facebook handle has invalid characters";}
			if(!preg_match("/^[a-zA-Z0-9@._ -]*$/",$twitter)){$errors["error"][] = "Twitter handle has invalid characters";}
			if(!preg_match("/^[a-zA-Z0-9@._ -]*$/",$instagram)){$errors["error"][] = "Instagram handle has invalid characters";}
			if(!preg_match("/^[a-zA-Z0-9@._ -]*$/",$tiktok)){$errors["error"][] = "Tiktok handle has invalid characters";}
			if (count($errors) > 0) {
				return $errors;exit();
			} else {
				if ($this->checkDataExist('user','tbl_preference',$user_id) === false) {
					$this->sqlInsert('INSERT INTO tbl_preference VALUES(NULL,?,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL)', 's', $user_id);
				}
				$sql = $this->sqlUpdate('UPDATE tbl_preference SET facebook=?,instagram=?,twitter=?,tiktok=? WHERE user=?', 'sssss', $facebook,$instagram,$twitter,$tiktok,$user_id);
				if ($sql) {
		   			return array('status'=>"success","msg"=>"Social handle was successfully updated");
		   		} else {
		   			return array('status'=>"error","msg"=>"Failed to update social handle, try again later");
		   		}
			}
		}

		public function changeAccountPassword(){
			$err = array();
			$pass = $this->XSS($_POST["pass"]);
			$newpass = $this->XSS($_POST["newpass"]);
			$cnewpass = $this->XSS($_POST["cnewpass"]);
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
			    if(password_verify($pass, $this->userData()['password'])) {
			        $sql = $this->sqlUpdate("UPDATE tbl_user SET password=? WHERE unique_id=?", 'ss', $hashed,$this->userData()["unique_id"]);
    				if ($sql) {
    					return array('status'=>"success","msg"=>"Password change was successful");
    				} else {
    					return array('status'=>"error","msg"=>"Failed to change password, please contact support");
    				}  
			    } else {
                    return array('error'=>array('Current Password is incorrect'));
			    }
			}
		}

		public function newTicket(){
			$err = $msgarr = array();
			$subject = $this->XSS($_POST["sub"]);
			$msg = $this->XSS($_POST["msg"]);
			if (strlen($subject) < 5) {$err["error"][] = "Subject for support ticket too small.";}
			if (strlen($msg) < 10) {$err["error"][] = "Message for support ticket too small.";}
			if (count($err) > 0) {
				return $err;exit();
			} else {
	    $id = 'TID-'.str_shuffle(rand(11111111111,99999999999));
	    $msgarr[time()] = array("from"=>"user","message"=>$msg);
	    $message = json_encode($msgarr);
   		$sql = $this->sqlInsert('INSERT INTO tbl_support VALUES (NULL,?,?,?,?,0,1,0,?,?)', 'ssssss', $id,$this->userData()["unique_id"],$subject,$message,time(),time());
		if ($sql !== -1) {
			// NEEDS ATTENTION: Missing admin notification email when support ticket is created
			// Notify admin
			$user = $this->userData();
			$this->_support_ticket_created(array(
				"user_name" => $user['first_name'].' '.$user['last_name'],
				"user_email" => $user['email'],
				"ticket_id" => $id,
				"subject" => $subject
			));
   			return array('status'=>"success","msg"=>"Support ticket was successfully created");
   		} else {
   			return array('status'=>"error","msg"=>"Failed to create support ticket, try again later");
   		}
	}
}

		public function getTicket(){
			$err = $msgarr = array();
			$tkid = 'TID-'.$this->XSS($_POST["id"]);
			if(!preg_match("/^[0-9]*$/",$_POST['id']) || strlen($_POST['id']) < 5){$errors["error"][] = "Failed to retrieve ticket.";}
			if (count($err) > 0) {
				return $err;exit();
			} else {
				$sql = $this->sqlSelect('SELECT * FROM tbl_support WHERE ticket=?','s',$tkid);
				if ($sql && $sql->num_rows === 1) {
					$this->sqlUpdate('UPDATE tbl_support SET is_read=0 WHERE ticket=?','s',$tkid);
					return array('success'=>$sql->fetch_assoc());
				}
			}
		}

		public function ticketMessage(){
			$err = array();
			$id = $this->XSS($_POST["id"]);
			$msg = $this->XSS($_POST["msg"]);
			if (strlen($id) < 10) {$err["error"][] = "Ticket ID error.";}
			if (strlen($msg) < 2) {$err["error"][] = "Ticket message invalid.";}
			if (count($err) > 0) {
				return $err;exit();
			} else {
			    $id = 'TID-'.$id;
			    $msg_data = json_decode($this->getData('message','tbl_support',array('ticket'=>$id)),true);
	    $msg_data[time()] = array("from"=>"user","message"=>$msg);
	    $message = json_encode($msg_data);
   		$sql = $this->sqlUpdate("UPDATE tbl_support SET message=?,is_new=1,updated=? WHERE ticket=?", 'sss', $message,time(),$id);
		if ($sql) {
			// NEEDS ATTENTION: Missing admin notification email when ticket message is sent
			// Notify admin
			$ticket = $this->getData(false,'tbl_support',array('ticket'=>$id));
			if ($ticket !== false) {
				$user = $this->getData(false,'tbl_user',array('unique_id'=>$ticket['user']));
				if ($user !== false) {
					$this->_new_message(array(
						"recipient_email" => $this->site_contact_mail,
						"recipient_name" => "Admin",
						"sender_name" => $user['first_name'].' '.$user['last_name'],
						"message" => $message,
						"chat_link" => $this->site_url.'/admin/tickets.php?id='.$id
					));
				}
			}
			return array('success'=>array('Ticket message sent successfully'));
		} else {
			return array('error'=>array('Ticket message failed to send'));
		}  
	}
}

		public function chatBiz(){
			$err = $msgarr = array();
			$user_id = $this->userData()["unique_id"];
			$bizid = $this->XSS($_POST["id"]);
			$chatid = false;
			// Use htmlspecialchars for messages to preserve slashes in URLs while still preventing XSS
			$msg = htmlspecialchars(trim($_POST["msg"]), ENT_QUOTES, 'UTF-8');
			$id = 'CID-'.str_shuffle(rand(11111111111,99999999999));
			if (strlen($bizid) < 10) {$err["error"][] = "Ticket ID error.";}
			if (strlen($msg) < 2) {$err["error"][] = "Ticket message invalid.";}
			if (count($err) > 0) {
				return $err;exit();
			} else {
				$check_chat = $this->sqlSelect('SELECT chat from tbl_chat WHERE user=? AND business=?','ss',$user_id,$bizid);
				if ($check_chat && $check_chat->num_rows < 1) {
				    $msgarr[time()] = array("from"=>"user","message"=>$msg);
				    $message = json_encode($msgarr);
				} else {
					$chatid = $check_chat->fetch_assoc()["chat"];
				    $msg_data = json_decode($this->getData('message','tbl_chat',array('chat'=>$chatid)),true);
				    $msg_data[time()] = array("from"=>"user","message"=>$msg);
				    $message = json_encode($msg_data);
				}
			    if ($chatid !== false) {
			   		$sql = $this->sqlUpdate("UPDATE tbl_chat SET message=?,updated=? WHERE chat=?", 'sss', $message,time(),$chatid);
	    } else {
	    	$sql = $this->sqlInsert('INSERT INTO tbl_chat(chat,user,business,message,created,updated) VALUES(?,?,?,?,?,?)', 'ssssss', $id,$user_id,$bizid,$message,time(),time());
	    }
		if ($sql !== -1) {
			// NEEDS ATTENTION: Missing seller notification email when customer sends message
			// Get business and seller information
			$biz_data = $this->getData(false,'tbl_business',array('business'=>$bizid));
			if ($biz_data !== false) {
				$seller = $this->getData(false,'tbl_user',array('unique_id'=>$biz_data['user']));
				$customer = $this->getData(false,'tbl_user',array('unique_id'=>$user_id));
				if ($seller !== false && $customer !== false) {
					$this->_new_message(array(
						"recipient_email" => $seller['email'],
						"recipient_name" => $seller['first_name'].' '.$seller['last_name'],
						"sender_name" => $customer['first_name'].' '.$customer['last_name'],
						"message" => $message,
						"chat_link" => $this->site_url.'/biz/message.php'
					));
				}
			}
			return array('success'=>array('Message sent successfully'));
		} else {
			return array('error'=>array('Message failed to send'));
		}  
	}
}

		public function chatUser(){
			$err = $msgarr = array();
			$user_id = $this->userData()["unique_id"];
			$chatid = $this->XSS($_POST["id"]);
			$msg = $this->XSS($_POST["msg"]);
			if (strlen($msg) < 2) {$err["error"][] = "Ticket message invalid.";}
			if (count($err) > 0) {
				return $err;exit();
			} else {
			    $msg_data = json_decode($this->getData('message','tbl_chat',array('id'=>$chatid)),true);
			    $msg_data[time()] = array("from"=>"business","message"=>$msg);
	    $message = json_encode($msg_data);
   		$sql = $this->sqlUpdate("UPDATE tbl_chat SET message=?,updated=? WHERE id=?", 'sss', $message,time(),$chatid);
		if ($sql ) {
			// NEEDS ATTENTION: Missing customer notification email when seller responds to message
			// Get chat information
			$chat = $this->getData(false,'tbl_chat',array('id'=>$chatid));
			if ($chat !== false) {
				$customer = $this->getData(false,'tbl_user',array('unique_id'=>$chat['user']));
				$biz_data = $this->getData(false,'tbl_business',array('business'=>$chat['business']));
				if ($biz_data !== false) {
					$seller = $this->getData(false,'tbl_user',array('unique_id'=>$biz_data['user']));
					if ($customer !== false && $seller !== false) {
						$this->_new_message(array(
							"recipient_email" => $customer['email'],
							"recipient_name" => $customer['first_name'].' '.$customer['last_name'],
							"sender_name" => $seller['first_name'].' '.$seller['last_name'],
							"message" => $message,
							"chat_link" => $this->site_url.'/biz.php?id='.$biz_data['slug'].'#message'
						));
					}
				}
			}
			return array('success'=>array('Message sent successfully'));
		} else {
			return array('error'=>array('Message failed to send'));
		}  
	}
}

		public function closeTicket(){
			$err = array();
			$id = $this->XSS($_POST["id"]);
			if (strlen($id) < 10) {$err["error"][] = "Ticket ID error.";}
			if (count($err) > 0) {
				return $err;exit();
			} else {
			    $id = 'TID-'.$id;
		   		$sql = $this->sqlUpdate("UPDATE tbl_support SET status=2,updated=? WHERE ticket=?", 'ss', time(),$id);
				if ($sql) {
					return array('success'=>array('Ticket was closed successfully'));
				} else {
					return array('error'=>array('Failed to close ticket'));
				}  
			}
		}

		public function userPreference(){
			$user_id = $this->userData()["unique_id"];
			$login = $orders = $offer = $news = 0;
			if (isset($_POST['login_optin'])) {
				$login = $_POST['login_optin'];
			}
			if (isset($_POST['order_optin'])) {
				$orders = $_POST['order_optin'];
			}
			if (isset($_POST['offer_optin'])) {
				$offer = $_POST['offer_optin'];
			}
			if (isset($_POST['news_optin'])) {
				$news = $_POST['news_optin'];
			}
			if ($this->checkDataExist('user','tbl_preference',$user_id) === false) {
				$this->sqlInsert('INSERT INTO tbl_preference VALUES(NULL,?,1,1,1,1,NULL,NULL,NULL,NULL)', 's', $user_id);
			}
			$sql = $this->sqlUpdate('UPDATE tbl_preference SET login=?,orders=?,offer=?,newsletter=? WHERE user=?', 'iiiis', $login,$orders,$offer,$news,$user_id);
			if ($sql ) {
				return array('success'=>array('Preferences successfully set'));
			} else {
				return array('error'=>array('Failed to set preferences'));
			}
		}

		public function addAddress(){
			$errors = array();
			$state = $this->XSS($_POST["state"]);
			$lga = $this->XSS($_POST["lga"]);
			$address = $this->XSS($_POST["address"]);
			$info = $this->XSS($_POST["info"]);
			$address = str_replace(':','.',$address);
			$address = str_replace(';','.',$address);
			if(!preg_match("/^[a-zA-Z -]*$/",$state) || strlen($state)<3){$errors["error"][] = "State has invalid characters";}
			if(!preg_match("/^[a-zA-Z -]*$/",$lga) || strlen($lga)<3){$errors["error"][] = "L.G.A has invalid characters";}
			if(!preg_match("/^[a-zA-Z0-9:;., -]*$/",$address) || strlen($address)<10){$errors["error"][] = "Address too short or has invalid characters";}
			if(!preg_match("/^[a-zA-Z0-9:;., -]*$/",$info)){$errors["error"][] = "Additional information too short or has invalid characters";}
			if (count($errors) > 0) {
				return $errors;exit();
			} else {
				$sql = $this->sqlInsert('INSERT INTO tbl_address VALUES (NULL,?,?,?,?,?,0)', 'sssss', $this->userData()["unique_id"],$state,$lga,$address,$info);
				if ($sql !== -1) {
		   			return array('status'=>"success","msg"=>"New address was successfully added");
		   		} else {
		   			return array('error'=>array('Failed to add new address'));
		   		}
			}
		}

		public function editAddress(){
			$err = array();
			$id = $this->XSS($_POST["id"]);
			$state = $this->XSS($_POST["state"]);
			$lga = $this->XSS($_POST["lga"]);
			$address = $this->XSS($_POST["address"]);
			$info = $this->XSS($_POST["info"]);
			if(!preg_match("/^[a-zA-Z -]*$/",$state) || strlen($state)<3){$err["error"][] = "State has invalid characters";}
			if(!preg_match("/^[a-zA-Z -]*$/",$lga) || strlen($lga)<3){$err["error"][] = "L.G.A has invalid characters";}
			if(!preg_match("/^[a-zA-Z0-9:;., -]*$/",$address) || strlen($address)<10){$err["error"][] = "Address too short or has invalid characters";}
			if(!preg_match("/^[a-zA-Z0-9:;., -]*$/",$info)){$err["error"][] = "Additional information too short or has invalid characters";}
			if (strlen($id) < 1) {$err["error"][] = "Ticket ID error.";}
			if (count($err) > 0) {
				return $err;exit();
			} else {
		   		$sql = $this->sqlUpdate("UPDATE tbl_address SET state=?,lga=?,address=?,info=? WHERE id=? AND user=?", 'ssssss', $state,$lga,$address,$info,$id,$this->userData()["unique_id"]);
				if ($sql) {
					return array('status'=>"success","msg"=>"Address changes saved successfully");
				} else {
					return array('status'=>"error","msg"=>"Failed to save address changes");
				}
			}
		}

		public function deleteAddress(){
			$err = array();
			$id = $this->XSS($_POST["id"]);
			if (strlen($id) < 1) {$err["error"][] = "Ticket ID error.";}
			if (count($err) > 0) {
				return $err;exit();
			} else {
		   		$sql = $this->sqlUpdate("UPDATE tbl_address SET status=2 WHERE id=?", 's', $id);
				if ($sql) {
					return array('success'=>array('Address deleted successfully'));
				} else {
					return array('error'=>array('Failed to delete address'));
				}  
			}
		}
		
		public function processOrder(){
			$user_id = $this->userData()["unique_id"];
			$type = $this->XSS($_POST['payment']);
			$pay_type = '';
			if ($type == 'bank') {$pay_type = 0;}
			if ($type == 'cash') {$pay_type = 1;}
			if ($type == 'online') {$pay_type = 2;}
			if (isset($_POST['overrideshipto']) && $_POST['overrideshipto'] == 'on') {
				$state = $this->XSS($_POST['state']);
				$lga = $this->XSS($_POST['lga']);
				$address = $this->XSS($_POST['address']);
				$info = $this->XSS($_POST['info']);
				if (empty($state) || empty($lga) || empty($address)) {
					return array('status'=>"error","msg"=>"State, City and Address are required, please try again");
				}
				if(!preg_match("/^[a-zA-Z0-9.,:; -]*$/",$address) || strlen($address)<10){
					return array('status'=>"error","msg"=>"Special characters are not allowed in address, please try again");
				}
			} else {
				// get details from address tb nd override those var
				$shipto = $_POST['shipto'];
				$_address = $this->getData(false,'tbl_address',array('id'=>$shipto));
				if ($_address !== false && $_address["user"] == $user_id) {
					$state = $_address['state'];
					$lga = $_address['lga'];
					$address = $_address['address'];
					$info = $_address['info'];
				} else {
					return array('status'=>"error","msg"=>"Please select your delivery address to continue.");
				}
			}
			$notes =$this->XSS($_POST['notes']);
			$cart_total = $shipping = 0;
			// get all shop id and store in arr
			$cart_sql = $this->sqlSelect('SELECT * FROM tbl_cart WHERE user=? AND type=? AND status=1', 'ss', $user_id,'cart');
            if ($cart_sql && $cart_sql->num_rows > 0) {
            	$orders = array();
            	while ($cart = $cart_sql->fetch_assoc()) {
                    $each_price = $this->getData('price','tbl_product',array('product'=>$cart["product"]));
                    // $ship_price = $this->sqlSelect('SELECT price FROM tbl_shipment WHERE shop=? AND state=?', 'ss', $cart["shop"],$state)->fetch_assoc();
                    // if (!is_null($ship_price)) {
					// 	$shipping = $cart["quantity"]*$ship_price["price"];
                    // } else {
                    // 	return array('status'=>"error","msg"=>"Failed, Seller does not ship to an item in your order.");
                    // 	exit();
                    // }
                    $cart_total = $cart["quantity"]*$each_price;
        			$orders[$cart["shop"]][] = array("cart"=>$cart["id"],"amount"=>$cart_total,"fee"=>$shipping,"qty"=>$cart["quantity"],"prod"=>$cart["product"]);
            	}

				// now we have all orders in $orders array, we can now insert into tbl_order and tbl_order_cart_item
				foreach ($orders as $shop => $order_data) {
					$ogOrderID = str_shuffle(rand(11111111111,99999999999));
					$order_id = 'OID-'.$ogOrderID;
					$total_price = 0;
					$total_fee = 0;
					foreach ($order_data as $_data) {
						$total_price += $_data["amount"];
						$total_fee += $_data["fee"];
						$order_cart_sql = $this->sqlInsert('INSERT INTO tbl_order_cart_item(order_id,cart) VALUES(?,?)','ss',$order_id,$_data["cart"]);
						if ($order_cart_sql !== -1) {
							$this->sqlUpdate("UPDATE tbl_cart SET status=2 WHERE id=?", "s", $_data["cart"]);
							$this->sqlUpdate("UPDATE tbl_product SET quantity=quantity-".$_data['qty']." WHERE product=?", "s", $_data['prod']);
						}
					}
				$order_sql = $this->sqlInsert('INSERT INTO tbl_order(order_id,shop,user,state,lga,address,info,notes,amt,fees,pay_on_delivery,payment_method,created,updated) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)','ssssssssiiisss',$order_id,$shop,$user_id,$state,$lga,$address,$info,$notes,$total_price,$total_fee,$pay_type,$type,time(),time());
				if ($order_sql !== -1) {
					$this->_order_creation(array("order_uid"=>$ogOrderID,"user_email"=>$this->userData()["email"],"firstname"=>$this->userData()["first_name"]));
					// NEEDS ATTENTION: Missing seller notification email - should call _seller_new_order_alert()
					// Get seller information
					$shop_data = $this->getData(false,'tbl_shop',array('shop'=>$shop));
					if ($shop_data !== false) {
						$seller_data = $this->getData(false,'tbl_user',array('unique_id'=>$shop_data['user']));
						if ($seller_data !== false) {
							$this->_seller_new_order_alert(array(
								"seller_email" => $seller_data['email'],
								"seller_name" => $seller_data['first_name'].' '.$seller_data['last_name'],
								"order_uid" => $ogOrderID,
								"buyer_name" => $this->userData()["first_name"].' '.$this->userData()["last_name"]
							));
						}
					}
				}
				}
				return array('status'=>"success","msg"=>"Your order was successfully placed");
            } else {
            	return array('status'=>"error","msg"=>"Failed to create your order, no items found in cart.");
            }
		}

	public function review() {
		$user_id = $this->userData()["unique_id"];
		$id = $this->XSS($_POST["id"]);
		$rating = $this->XSS($_POST["rating"]);
		$title = $this->XSS($_POST["title"]);
		$review = $this->XSS($_POST["review"]);
		$type = $this->XSS($_POST["type"]);
		if ($this->getData('user','tbl_reviews',array('user'=>$user_id,'review_id'=>$id)) === false) {
	   		$sql = $this->sqlInsert('INSERT INTO tbl_reviews(type,review_id,user,title,rating,review,date_created) VALUES (?,?,?,?,?,?,?)', 'sssssss', $type,$id,$user_id,$title,$rating,$review,time());
			if ($sql !== -1) {
				// NEEDS ATTENTION: Missing seller notification email when customer posts a review
				// Get reviewer and seller information
				$reviewer = $this->getData(false,'tbl_user',array('unique_id'=>$user_id));
				if ($reviewer !== false) {
					if ($type == "product") {
						$product = $this->getData(false,'tbl_product',array('product'=>$id));
						if ($product !== false) {
							$seller = $this->getData(false,'tbl_user',array('unique_id'=>$product['user']));
							if ($seller !== false) {
								$this->_new_review_posted(array(
									"seller_email" => $seller['email'],
									"seller_name" => $seller['first_name'].' '.$seller['last_name'],
									"reviewer_name" => $reviewer['first_name'].' '.$reviewer['last_name'],
									"type" => "product",
									"rating" => $rating,
									"review_title" => $title,
									"review_text" => $review,
									"review_link" => $this->site_url.'/item.php?id='.$product['slug']
								));
							}
						}
					} else if ($type == "business") {
						$business = $this->getData(false,'tbl_business',array('business'=>$id));
						if ($business !== false) {
							$seller = $this->getData(false,'tbl_user',array('unique_id'=>$business['user']));
							if ($seller !== false) {
								$this->_new_review_posted(array(
									"seller_email" => $seller['email'],
									"seller_name" => $seller['first_name'].' '.$seller['last_name'],
									"reviewer_name" => $reviewer['first_name'].' '.$reviewer['last_name'],
									"type" => "business",
									"rating" => $rating,
									"review_title" => $title,
									"review_text" => $review,
									"review_link" => $this->site_url.'/business/'.$business['slug']
								));
							}
						}
					}
				}
	   			return array('status'=>"success","msg"=>"Your review has been successfully published");
	   		} else {
	   			return array('status'=>"error","msg"=>"Failed to publish your review, try again later");
	   		}
	   	} else {
	   		return array('status'=>"error","msg"=>"We already received your review for this business.");
	   	}
	}

		public function getRow(){
			$id = $this->XSS($_POST["id"]);
			$tb = $this->XSS($_POST["tb"]);
			$col = $this->XSS($_POST["col"]);
			$row = $this->getData(false,$tb,array($col=>$id));
			if ($row !== false) {
				return array('status'=>"success","data"=>$row);
			} else {
				return array('status'=>"error","msg"=>"Failed to get shop information, try again later");
			}
		}

		public function newPayment() {
			$errors = array();
			$method = 'MID-'.str_shuffle(rand(11111111111,99999999999));
			$user = $this->userData()["unique_id"];
			$type = $this->XSS($_POST["type"]);
			$bank_code = $this->XSS($_POST["bank"]);
			$bank = $this->getData('bank_name','tbl_banks',array('bank_code'=>$bank_code));
			if ($bank === false) {
				$errors["error"][] = "Invalid bank code, please try again.";
			}
			$acc_name = $this->XSS($_POST["acc_name"]);
			$acc_number = $this->XSS($_POST["acc_number"]);
			if(!preg_match("/^[a-z]*$/",$type) || strlen($type)<4 && ($type !== 'bank' || $type !== 'online')){$errors["error"][] = "Manipulation: Form cannot be submitted";}
			if(!preg_match("/^[a-zA-Z0-9 ]*$/",$bank) || strlen($bank)<1){$errors["error"][] = "Please check your bank name for characters";}
			if(!preg_match("/^[a-zA-Z ]*$/",$acc_name) || strlen($acc_name)<1){$errors["error"][] = "Please check your account name for characters";}
			if(!preg_match("/^[0-9 ]*$/",$acc_number) || strlen($acc_number)<10){$errors["error"][] = "Please check your account number";}
			if (count($errors) > 0) {
				return $errors;
			} else {
				$sql = $this->sqlInsert('INSERT INTO tbl_payment_methods(method,type,user,account_name,bank,bank_code,account_number,created,updated) VALUES (?,?,?,?,?,?,?,?,?)', 'sssssssss', $method,$type,$user,$acc_name,$bank,$bank_code,$acc_number,time(),time());
				if ($sql !== -1) {
					return array('status'=>"success","msg"=>"Payment method was successfully created");
		   		}
	   			return array('status'=>"error","msg"=>"Failed to create payment method, try again later");
		   	}
		}

		public function editMethod() {
			$method = $this->XSS($_POST["method"]);
			$errors = array();
			$type = $this->XSS($_POST["type"]);
			$bank_code = $this->XSS($_POST["bank"]);
			$bank = $this->getData('bank_name','tbl_banks',array('bank_code'=>$bank_code));
			if ($bank === false) {
				$errors["error"][] = "Invalid bank code, please try again.";
			}
			$acc_name = $this->XSS($_POST["acc_name"]);
			$acc_number = $this->XSS($_POST["acc_number"]);
			if(!preg_match("/^[a-z]*$/",$type) || strlen($type)<4 && ($type !== 'bank' || $type !== 'online')){$errors["error"][] = "Manipulation: Form cannot be submitted";}
			if(!preg_match("/^[a-zA-Z0-9 ]*$/",$bank) || strlen($bank)<1){$errors["error"][] = "Please check your bank name for characters";}
			if(!preg_match("/^[a-zA-Z ]*$/",$acc_name) || strlen($acc_name)<1){$errors["error"][] = "Please check your account name for characters";}
			if(!preg_match("/^[0-9 ]*$/",$acc_number) || strlen($acc_number)<10){$errors["error"][] = "Please check your account number";}
			if (count($errors) > 0) {
				return $errors;
			} else {
				$sql = $this->sqlUpdate('UPDATE tbl_payment_methods SET account_name=?,bank=?,bank_code=?,account_number=?,updated=? WHERE method=? AND type=?', 'sssssss', $acc_name,$bank,$bank_code,$acc_number,time(),$method,$type);
				if ($sql) {
		   			return array('status'=>"success","msg"=>"Payment method changes were successfully saved");
		   		}
	   			return array('status'=>"error","msg"=>"Failed to save payment method changes, try again later");
		   	}
		}

		public function actionMethod(){
			$type = $_POST["type"];
			$mid = $_POST['id'];
			if ($type == 'publish') {
				$sql = $this->sqlUpdate('UPDATE tbl_payment_methods SET status=? WHERE method=?', 'ss', 1,$mid);
				if ($sql) {
					return array('status'=>"success","msg"=>array("Payment method was successfully published"));
				} else {
					return array('status'=>"error","msg"=>array("Failed to publish payment method, try again later"));
				}
			} else if ($type == 'unpublish') {
				$sql = $this->sqlUpdate('UPDATE tbl_payment_methods SET status=? WHERE method=?', 'ss', 2,$mid);
				if ($sql) {
					return array('status'=>"success","msg"=>array("Payment method was successfully unpublished"));
				} else {
					return array('status'=>"error","msg"=>array("Failed to unpublish payment method, try again later"));
				}
			} else if ($type == 'delete') {
				$sql = $this->sqlUpdate('UPDATE tbl_payment_methods SET status=? WHERE method=?', 'ss', 3,$mid);
				if ($sql) {
					return array('status'=>"success","msg"=>array("Payment method was successfully removed"));
				} else {
					return array('status'=>"error","msg"=>array("Failed to remove payment method, try again later"));
				}
			}
		}

		public function bindPayment(){
			$user = $this->userData()["unique_id"];
			$type = $_POST['type'];
			$mid = $_POST["mid"];
			if(!preg_match("/^[A-Z0-9 -]*$/",$mid) || strlen($mid)<5){
				return array('status'=>"error","msg"=>"Payment Method ID is invalid.");
			}
			if ($type == 'shop') {
				$shop_arr = array();
				if(isset($_POST['sid']) && is_array($_POST['sid'])){
					$shop_arr = $_POST['sid'];
				}
				$this->sqlUpdate('UPDATE tbl_shop SET payment_method=NULL WHERE payment_method=? AND user=?', 'ss', $mid,$user);
				foreach ($shop_arr as $shop) {
					if(!preg_match("/^[A-Z0-9 -]*$/",$shop) || strlen($shop)<5){
						return array('status'=>"error","msg"=>"Shop ID is invalid.");
					}
					$this->sqlUpdate('UPDATE tbl_shop SET payment_method=? WHERE shop=?', 'ss', $mid,$shop);
				}
				return array('status'=>"success","msg"=>array("Shop payment method binded successfully"));
			}
			if ($type == 'business') {
				$biz_arr = array();
				if(isset($_POST['bid']) && is_array($_POST['bid'])){
					$biz_arr = $_POST['bid'];
				}
				$this->sqlUpdate('UPDATE tbl_business SET payment_method=NULL WHERE payment_method=? AND user=?', 'ss', $mid,$user);
				foreach ($biz_arr as $business) {
					if(!preg_match("/^[A-Z0-9 -]*$/",$business) || strlen($business)<5){
						return array('status'=>"error","msg"=>"Business ID is invalid.");
					}
					$this->sqlUpdate('UPDATE tbl_business SET payment_method=? WHERE business=?', 'ss', $mid,$business);
				}
				return array('status'=>"success","msg"=>array("Business payment method binded successfully"));
			}
			return array('status'=>"error","msg"=>array("No business/shop selected."));
		}

		public function ping(){
			$user = $this->userData()["unique_id"];
			$this->sqlUpdate('UPDATE tbl_user SET last_seen=? WHERE unique_id=?', 'ss', time(),$user);
			return true;
		}

		public function openChat(){
			$id = $_POST['id'];
			$this->sqlUpdate('UPDATE tbl_chat SET b_read=0 WHERE id=?', 's', $id);
			return true;
		}

		// public function shipping(){
		// 	$price = intval($_POST["price"]);
		// 	$sid = $_POST["sid"];
		// 	$locs = $_POST["locs"];
		// 	if (!is_int($price)) {
		// 		return array('status'=>"error","msg"=>"Invalid price amount.");
		// 	}
		// 	if (!is_array($locs) && count($locs) < 1) {
		// 		return array('status'=>"error","msg"=>"No shipping destinations selected.");
		// 	}
		// 	$this->connect()->query("UPDATE tbl_shipment SET status=0 WHERE shop='$sid'");
		// 	foreach ($locs as $value) {
		// 		$row_check = $this->connect()->query("SELECT status FROM tbl_shipment WHERE shop='$sid' AND state='$value'");
		// 		if ($row_check->num_rows > 0) {
		// 			$this->connect()->query("UPDATE tbl_shipment SET price=".$price.",status=1 WHERE shop='$sid' AND state='$value'");
		// 		} else {
		// 			$this->sqlInsert('INSERT INTO tbl_shipment(shop,state,price) VALUES(?,?,?)', 'sss', $sid,$value,$price);
		// 		}
		// 	}
		// 	return array('status'=>"success","msg"=>"Shipping destination prices successfully set.");
		// }

		public function shipping(){
			$sid = $_POST["sid"];
			$locs = $_POST["locs"];
			if (!is_array($locs) && count($locs) < 1) {
				return array('status'=>"error","msg"=>"No shipping destinations selected.");
			}
			$C = $this->connect();
			if($C === false) {
				return array('status'=>"error","msg"=>"Database connection failed");
			}
			try {
				$stmt = $C->prepare("UPDATE tbl_shipment SET status=0 WHERE shop=?");
				if($stmt) {
					$stmt->bind_param('s', $sid);
					$stmt->execute();
					$stmt->close();
				}
				foreach ($locs as $value) {
					$stmt = $C->prepare("SELECT status FROM tbl_shipment WHERE shop=? AND state=?");
					if($stmt) {
						$stmt->bind_param('ss', $sid, $value);
						$stmt->execute();
						$row_check = $stmt->get_result();
						$stmt->close();
						if ($row_check && $row_check->num_rows > 0) {
							$stmt2 = $C->prepare("UPDATE tbl_shipment SET status=1 WHERE shop=? AND state=?");
							if($stmt2) {
								$stmt2->bind_param('ss', $sid, $value);
								$stmt2->execute();
								$stmt2->close();
							}
						} else {
							$this->sqlInsert('INSERT INTO tbl_shipment(shop,state) VALUES(?,?)', 'ss', $sid,$value);
						}
					}
				}
				return array('status'=>"success","msg"=>"Shipping destination successfully set.");
			} catch (Exception $e) {
				error_log("Shipping destination exception: " . $e->getMessage());
				return array('status'=>"error","msg"=>"Failed to set shipping destination");
			}
		}

		public function shippingPrice(){
			$price = intval($_POST["price"]);
			$days = intval($_POST["days"]);
			$shop = $_POST["shop"];
			$state = $_POST["state"];
			if (!is_int($price)) {
				return array('status'=>"error","msg"=>"Invalid price amount.");
			}
			if (!is_int($days)) {
				return array('status'=>"error","msg"=>"Invalid shipping period.");
			}
			$C = $this->connect();
			if($C === false) {
				return array('status'=>"error","msg"=>"Database connection failed");
			}
			try {
				$stmt = $C->prepare("UPDATE tbl_shipment SET price=?,eta=? WHERE shop=? AND state=?");
				if($stmt) {
					$stmt->bind_param('iiss', $price, $days, $shop, $state);
					if($stmt->execute()) {
						$stmt->close();
						return array('status'=>"success","msg"=>"Shipping price successfully set.");
					} else {
						error_log("Shipping price update failed: " . $stmt->error);
						$stmt->close();
					}
				}
			} catch (Exception $e) {
				error_log("Shipping price exception: " . $e->getMessage());
			}
			return array('status'=>"error","msg"=>"Failed to set shipping price & period, try again later.");
		}

		public function uploadProof() {
			$errors = array();
			$targetDir = "../img/pop/";
			$id = 'OID-'.$this->XSS($_POST['id']);
			$uploadedFiles = $_FILES["pop"];
			if(isset($_FILES['pop']['name']) && $_FILES['pop']['size'] > 0) {
				if ($_FILES['pop']['size'] > 5100000) {
					return array('status'=>"error","msg"=>"File size must not be more than 5MB.");
				}
				$fileName = time().'_'.strtolower(str_replace(' ', '', basename($uploadedFiles["name"])));
				$targetFilePath = $targetDir . $fileName;
				$fileType = strtolower(pathinfo(basename($uploadedFiles["name"]),PATHINFO_EXTENSION));
				// Check if file already exists
				if (file_exists($targetFilePath)) {
					return array('status'=>"error","msg"=>"A file with same name already exists.");
				} else {
					$allowedTypes = array("png","jpg","jpeg");
					if (in_array($fileType, $allowedTypes)) {
					// Check if target directory exists and is writable
					if (!is_dir($targetDir) || !is_writable($targetDir)) {
						return array('status'=>"error","msg"=>"Upload directory is not accessible. Please contact support.");
					}
					// Upload file
					if (move_uploaded_file($uploadedFiles["tmp_name"], $targetFilePath)) {
						// Verify file was actually written
						if (!file_exists($targetFilePath)) {
							return array('status'=>"error","msg"=>"File upload verification failed. Please try again.");
						}
						$sql = $this->sqlUpdate('UPDATE tbl_order SET pop=?,paid=2 WHERE order_id=?', 'ss', $fileName,$id);
						if ($sql) {
							// NEEDS ATTENTION: Missing seller notification email when customer uploads proof of payment
							// Get order and seller information
							$order = $this->getData(false,'tbl_order',array('order_id'=>$id));
							if ($order !== false) {
								$shop_data = $this->getData(false,'tbl_shop',array('shop'=>$order['shop']));
								if ($shop_data !== false) {
									$seller = $this->getData(false,'tbl_user',array('unique_id'=>$shop_data['user']));
									$customer = $this->getData(false,'tbl_user',array('unique_id'=>$order['user']));
									if ($seller !== false && $customer !== false) {
										$this->_proof_of_payment_uploaded(array(
											"seller_email" => $seller['email'],
											"seller_name" => $seller['first_name'].' '.$seller['last_name'],
											"buyer_name" => $customer['first_name'].' '.$customer['last_name'],
											"order_uid" => str_replace('OID-','',$id)
										));
									}
								}
							}
				   			return array('status'=>"success","msg"=>"Your proof of payment has been uploaded.");
				   		} else {
				   			@unlink($targetDir.$fileName);
				   			return array('status'=>"error","msg"=>"There was an error uploading your image, please try again.");
				   		}
					} else {
							return array('status'=>"error","msg"=>"There was an error uploading your image, please try again.");
						}
					} else {
						return array('status'=>"error","msg"=>"Only JPG, JPEG and PNG files are allowed.");
					}
				}
			}
			$sql = $this->sqlUpdate('UPDATE tbl_order SET paid=2 WHERE order_id=?', 's', $id);
			if ($sql) {
	   			return array('status'=>"success","msg"=>"Seller will be notified of your payment.");
	   		} else {
	   			return array('status'=>"error","msg"=>"There was an error uploading your image, please try again.");
	   		}

		}

	public function acceptOrder(){
		$oid = "OID-".$_POST['id'];
		$price = floatval($_POST['price']);
		// Update order status to 1 (Payment Received)
		$sql = $this->sqlUpdate('UPDATE tbl_order SET fees=?,paid=0,status=1 WHERE order_id=?', 'is', $price,$oid);
		if ($sql) {
			// NEEDS ATTENTION: Missing customer notification email - should call _order_accepted()
			// Get order and customer information
			$order = $this->getData(false,'tbl_order',array('order_id'=>$oid));
			if ($order !== false) {
				$customer = $this->getData(false,'tbl_user',array('unique_id'=>$order['user']));
				if ($customer !== false) {
					$this->_order_accepted(array(
						"user_email" => $customer['email'],
						"firstname" => $customer['first_name'],
						"order_uid" => str_replace('OID-','',$oid)
					));
				}
			}
			return array('status'=>"success","msg"=>"Order accepted successfully.");
		} else {
			return array('status'=>"error","msg"=>"Failed to accept order, please try again.");
		}
	}

	public function rejectOrder(){
		$oid = "OID-".$_POST['id'];
		// Update order status to 1 (Payment Received)
		$sql = $this->sqlUpdate('UPDATE tbl_order SET status=5 WHERE order_id=?', 's', $oid);
		if ($sql) {
			// NEEDS ATTENTION: Missing customer notification email when seller rejects/cancels order
			// Get order and customer information
			$order = $this->getData(false,'tbl_order',array('order_id'=>$oid));
			if ($order !== false) {
				$customer = $this->getData(false,'tbl_user',array('unique_id'=>$order['user']));
				if ($customer !== false) {
					$this->_order_rejected(array(
						"user_email" => $customer['email'],
						"firstname" => $customer['first_name'],
						"order_uid" => str_replace('OID-','',$oid)
					));
				}
			}
			return array('status'=>"success","msg"=>"Order cancelled successfully.");
		} else {
			return array('status'=>"error","msg"=>"Failed to cancel order, please try again.");
		}
	}

		public function rejectShippingFee(){
			$oid = "OID-".$_POST['id'];
			$status = $_POST['status'];
			// Update order status to 1 (Payment Received)
			$sql = $this->sqlUpdate('UPDATE tbl_order SET paid=? WHERE order_id=?', 'is', $status,$oid);
			if ($sql) {
				return array('status'=>"success","msg"=>"Shipping fee rejected successfully.");
			} else {
				return array('status'=>"error","msg"=>"Failed to reject shipping fee, please try again.");
			}
		}

	public function orderConfirmation(){
		$oid = "OID-".$_POST['id'];
		$sql = $this->sqlUpdate('UPDATE tbl_order SET paid=1 WHERE order_id=?', 's', $oid);
		if ($sql) {
			// NEEDS ATTENTION: Missing notification emails - should call _order_paid() for customer and _seller_payment_alert() for seller
			// Get order information
			$order = $this->getData(false,'tbl_order',array('order_id'=>$oid));
			if ($order !== false) {
				// Customer notification
				$customer = $this->getData(false,'tbl_user',array('unique_id'=>$order['user']));
				if ($customer !== false) {
					$this->_order_paid(array(
						"user_email" => $customer['email'],
						"firstname" => $customer['first_name'],
						"order_uid" => str_replace('OID-','',$oid)
					));
				}
				// Seller notification
				$shop_data = $this->getData(false,'tbl_shop',array('shop'=>$order['shop']));
				if ($shop_data !== false) {
					$seller = $this->getData(false,'tbl_user',array('unique_id'=>$shop_data['user']));
					if ($seller !== false) {
						$this->_seller_payment_alert(array(
							"seller_email" => $seller['email'],
							"seller_name" => $seller['first_name'].' '.$seller['last_name'],
							"order_uid" => str_replace('OID-','',$oid),
							"buyer_name" => $customer['first_name'].' '.$customer['last_name']
						));
					}
				}
			}
   			return array('status'=>"success","msg"=>"Order confirmed, proceed to ship item to customer.");
   		} else {
   			return array('status'=>"error","msg"=>"Order confirmation failed, please try again.");
   		}
	}

	public function confirmShipment(){
		$oid = "OID-".$_POST['id'];
		$sql = $this->sqlUpdate('UPDATE tbl_order SET status=2 WHERE order_id=?', 's', $oid);
		if ($sql) {
			// NEEDS ATTENTION: Missing customer notification email when order is shipped
			// Get order and customer information
			$order = $this->getData(false,'tbl_order',array('order_id'=>$oid));
			if ($order !== false) {
				$customer = $this->getData(false,'tbl_user',array('unique_id'=>$order['user']));
				if ($customer !== false) {
					$this->_order_shipped(array(
						"user_email" => $customer['email'],
						"firstname" => $customer['first_name'],
						"order_uid" => str_replace('OID-','',$oid)
					));
				}
			}
   			return array('status'=>"success","msg"=>"Order shipment confirmed, customer will be notified.");
   		} else {
   			return array('status'=>"error","msg"=>"Shipment confirmation failed, please try again.");
   		}
	}

		public function paystackSubAccount() {
			$url = "https://api.paystack.co/subaccount";
			$method_id = $this->XSS($_POST['method']);
			$user_id = $this->userData()["unique_id"];
			
			$bank_info = $this->getData(false,'tbl_payment_methods',array('method'=>$method_id));
			if ($bank_info === false) {
				return array('status'=>"error","msg"=>"Payment method not found.");
			}

			$biz_info = $this->getData(false,'tbl_business',array('business'=>$this->XSS($_POST['business'])));
			if ($biz_info === false) {
				return array('status'=>"error","msg"=>"Business not found.");
			}

			// Check if user already has a subaccount
			$existing_subaccount = $this->getData('sub_acc_id', 'tbl_sub_accounts', array('business' => $biz_info['business']));
			if ($existing_subaccount !== false) {
				return array('status'=>"error","msg"=>"You already have an online payment gateway set up for this business.");
			}
			
			$fields = [
				'business_name' => $biz_info['name'],
				'settlement_bank' => $bank_info['bank_code'],
				'account_number' => $bank_info['account_number'],
				'percentage_charge' => 0
			];
			$fields_string = http_build_query($fields);
			//open connection
			$ch = curl_init();
			//set the url, number of POST vars, POST data
			curl_setopt($ch,CURLOPT_URL, $url);
			curl_setopt($ch,CURLOPT_POST, true);
			curl_setopt($ch,CURLOPT_POSTFIELDS, $fields_string);
			curl_setopt($ch, CURLOPT_HTTPHEADER, array(
				"Authorization: Bearer " . PAYSTACK_SECRET_KEY,
				"Cache-Control: no-cache",
			));
			//So that curl_exec returns the contents of the cURL; rather than echoing it
			curl_setopt($ch,CURLOPT_RETURNTRANSFER, true); 
			// SSL verification - automatically set based on environment
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, CURL_VERIFY_SSL);
			//execute post
			$response = curl_exec($ch);
			$err = curl_error($ch);
			curl_close($ch);
			// Handle response
			if ($err) {
				return array('status'=>"error","msg"=>"cURL Error #: " . $err);
			} else {
				$result = json_decode($response, true);
				if ($result['status']) {
					// insert into tbl_sub_accounts
					$sub_id = $result['data']['subaccount_code'];
					
					$sql = $this->sqlInsert('INSERT INTO tbl_sub_accounts(user, business, payment_method, sub_acc_id, created_at) VALUES (?, ?, ?, ?, ?)', 'sssss', $user_id, $biz_info['business'], $method_id, $sub_id, time());
					
					if ($sql !== -1) {
						return array('status'=>"success","msg"=>"Your online payment gateway was successfully set up.");
					} else {
						return array('status'=>"error","msg"=>"Failed to save subaccount data to database.");
					}
				} else {
					return array('status'=>"error","msg"=>"Error: " . $result['message']);
				}
			}
		}

		public function getSubAccountInfo() {
			$user_id = $this->userData()["unique_id"];
			$subaccounts = $this->getData(true, 'tbl_sub_accounts', array('user' => $user_id));
			
			if ($subaccounts !== false) {
				$result = array();
				foreach ($subaccounts as $subaccount) {
					// Get payment method details
					$payment_method = $this->getData(false, 'tbl_payment_methods', array('method' => $subaccount['payment_method']));
					// Get business details
					$business = $this->getData(false, 'tbl_business', array('business' => $subaccount['business']));
					
					$result[] = array(
						'subaccount' => $subaccount,
						'payment_method' => $payment_method,
						'business' => $business
					);
				}
				
				return array(
					'status' => 'success',
					'data' => $result
				);
			} else {
				return array('status' => 'error', 'msg' => 'No subaccounts found for this user.');
			}
		}

		public function deleteSubAccount() {
			$user_id = $this->userData()["unique_id"];
			$business = $this->XSS($_POST['business']);
			
			// Get subaccount info for specific business
			$subaccount = $this->getData(false, 'tbl_sub_accounts', array('user' => $user_id, 'business' => $business));
			
			if ($subaccount === false) {
				return array('status' => 'error', 'msg' => 'No subaccount found for this business.');
			}
			
			// Delete from database
			$sql = $this->sqlUpdate('DELETE FROM tbl_sub_accounts WHERE user=? AND business=?', 'ss', $user_id, $business);
			
			if ($sql) {				
				return array('status' => 'success', 'msg' => 'Subaccount deleted successfully.');
			} else {
				return array('status' => 'error', 'msg' => 'Failed to delete subaccount.');
			}
		}

		public function payOnline() {			
			$reference = $_POST['reference'];
			$oid = "OID-" . substr($reference, 0, -6);
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, CURL_VERIFY_SSL);
			curl_setopt($ch, CURLOPT_URL, "https://api.paystack.co/transaction/verify/" . $reference);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($ch, CURLOPT_HTTPHEADER,["Authorization: Bearer " . PAYSTACK_SECRET_KEY]);
			$result = curl_exec($ch);
			$response = json_decode($result, true);
		
			if ($response && $response['status'] && $response['data']['status'] == 'success') {
				// Payment was successful
				// Update your database, mark order as paid, etc.
				$sql = $this->sqlUpdate('UPDATE tbl_order SET paid=1 WHERE order_id=?', 's', $oid);
				// NEEDS ATTENTION: Missing notification emails after online payment - should call _order_paid() and _seller_payment_alert()
				if ($sql) {
					// Get order information
					$order = $this->getData(false,'tbl_order',array('order_id'=>$oid));
					if ($order !== false) {
						// Customer notification
						$customer = $this->getData(false,'tbl_user',array('unique_id'=>$order['user']));
						if ($customer !== false) {
							$this->_order_paid(array(
								"user_email" => $customer['email'],
								"firstname" => $customer['first_name'],
								"order_uid" => str_replace('OID-','',$oid)
							));
						}
						// Seller notification
						$shop_data = $this->getData(false,'tbl_shop',array('shop'=>$order['shop']));
						if ($shop_data !== false) {
							$seller = $this->getData(false,'tbl_user',array('unique_id'=>$shop_data['user']));
							if ($seller !== false && $customer !== false) {
								$this->_seller_payment_alert(array(
									"seller_email" => $seller['email'],
									"seller_name" => $seller['first_name'].' '.$seller['last_name'],
									"order_uid" => str_replace('OID-','',$oid),
									"buyer_name" => $customer['first_name'].' '.$customer['last_name']
								));
							}
						}
					}
				}
				return array('status' => 'success', 'msg' => 'Payment verification was successful.');
				if ($sql) {
					return array('status' => 'success', 'msg' => 'Payment verification was successful.');
				} else {
					return array('status' => 'error', 'msg' => 'Failed to update order status.');
				}
			} else {
				return array('status' => 'error', 'msg' => 'Payment verification failed!.');
			}
		}




		//MY NEW CODES

		public function editAccount() {
			$user = $this->userData()["unique_id"];
			$fname = $this->XSS($_POST["fName"]);
			$lname = $this->XSS($_POST["lName"]);
			$phone = $this->XSS($_POST["phone"]);
			$email = $this->XSS($_POST["email"]);
			if((!preg_match("/^[a-zA-Z0-9:._ -]*$/",$lname) || strlen($lname)<3) || (!preg_match("/^[a-zA-Z0-9:._ -]*$/",$fname) || strlen($fname)<3)){
				return array('status'=>"error","msg"=>"Check business name field: Too small OR contain invalid characters.");
			}
			if(!preg_match("/^[0-9 ]*$/",$phone) || strlen($phone)<11){
				return array('status'=>"error","msg"=>"Check phone field: Only numbers are allowed.");
			}
			if(!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
				return array('status'=>"error","msg"=>"Check email field: Enter a valid e-mail address");
			}
	   		$sql = $this->sqlUpdate('UPDATE tbl_user SET first_name=?,last_name=?,phone=?,email=? WHERE unique_id=?', 'sssss', $fname,$lname,$phone,$email,$user);
			if ($sql !== -1) {
				return array('status'=>"success","msg"=>array("Account information was successfully changed"));
			} else {
				return array('status'=>"error","msg"=>array("Failed to change account information, try again later"));
			}
		}

		public function editPass() {
			$user = $this->userData()["unique_id"];
			$pass = $this->XSS($_POST["pass"]);
			$npass = $this->XSS($_POST["npass"]);
			$cnpass = $this->XSS($_POST["cnpass"]);
			if(!isset($_POST['npass']) || !preg_match('/^(?=.{6,})/', $_POST['npass'])) {
				$errors["error"][] = 'Password must be be at least 6 characters';
			}
			if(!isset($_POST['cnpass']) || !preg_match('/^(?=.{6,})/', $_POST['cnpass'])) {
				$errors["error"][] = 'Password must be be at least 6 characters';
			}
			if(!isset($_POST['cnpass']) || $_POST['cnpass'] !== $_POST['npass']) {
				$errors["error"][] = 'Passwords do not match';
			}
			$hashed = password_hash($npass, PASSWORD_DEFAULT);
			if(password_verify($pass, $this->userData()['password'])) {
		   		$sql = $this->sqlUpdate('UPDATE tbl_user SET password=? WHERE unique_id=?', 'ss', $hashed,$user);
				if ($sql !== -1) {
					return array('status'=>"success","msg"=>array("Password information was successfully changed"));
				} else {
					return array('status'=>"error","msg"=>array("Failed to change password information, try again later"));
				}
			}else{
				return array('status'=>"error","msg"=>array("Invalid Password submitted, try again later"));
			}
		}

		public function convertAccount(){
			$user = $this->userData()['unique_id'];
			$sql = $this->sqlUpdate("UPDATE tbl_user set acc_type=? where unique_id=?","ss","business",$user);
			if ($sql !== -1) {
				return array('status'=>"success","msg"=>array("Login again to view your new dashboard"));
			} else {
				return array('status'=>"error","msg"=>array("Failed to convert account, try again later"));
			}
		}

		public function removeWishlist(){
			$user = $this->userData()['unique_id'];
			$id = $this->XSS($_POST['id']);
			$sql = $this->sqlUpdate("DELETE from tbl_cart where id=? and user=? and type=?","sss",$id,$user,"wishlist");
			if ($sql !== -1) {
				return array('status'=>"success","msg"=>array("Item Removed From Wishlist"));
			} else {
				return array('status'=>"error","msg"=>array("Failed to remove item from wishlist, try again later"));
			}
		}

	public function orderConfirm(){
		$order_id = $this->XSS($_POST['id']);
		$sql = $this->sqlUpdate("UPDATE tbl_order set status=?, updated=? where order_id=?", "sss", 3,time(),$order_id);
		if ($sql !== -1) {
			// NEEDS ATTENTION: Missing seller notification email when customer confirms delivery
			// Get order and seller information
			$order = $this->getData(false,'tbl_order',array('order_id'=>$order_id));
			if ($order !== false) {
				$shop_data = $this->getData(false,'tbl_shop',array('shop'=>$order['shop']));
				if ($shop_data !== false) {
					$seller = $this->getData(false,'tbl_user',array('unique_id'=>$shop_data['user']));
					$customer = $this->getData(false,'tbl_user',array('unique_id'=>$order['user']));
					if ($seller !== false && $customer !== false) {
						$this->_delivery_confirmed(array(
							"seller_email" => $seller['email'],
							"seller_name" => $seller['first_name'].' '.$seller['last_name'],
							"buyer_name" => $customer['first_name'].' '.$customer['last_name'],
							"order_uid" => str_replace('OID-','',$order_id)
						));
					}
				}
			}
			return array('status'=>"success","msg"=>array("Order Delivery Confirmed"));
		} else {
			return array('status'=>"error","msg"=>array("Order Confirmation has failed, try again later"));
		}
	}

		public function orderCancel(){
			$order_id = $this->XSS($_POST['id']);

			$order = $this->getData(false,"tbl_order",array("order_id"=>$order_id));
			if($order['paid'] == 1 || $order['paid'] == 2){
				return array('status'=>"error","type"=>"warning","title"=>"Payment for this order detected!!!","msg"=>array("Cannot cancel paid orders, check the order and try again"));
				exit();
			}
			if($order['status'] <> 0){
				return array('status'=>"error","type"=>"error","title"=>"Order Cancellation Failed!!!","msg"=>array("Only pending orders can be cancelled, check the order and try again"));
				exit();
			}
			
			$order_carts = $this->getData(true,"tbl_order_cart_item",array("order_id"=>$order_id));
			foreach($order_carts as $order_cart){
				$carts = $this->getData(false,"tbl_cart", array("id"=>$order_cart['cart']));
				$this->sqlUpdate("UPDATE tbl_product set quantity=quantity+'".$carts['quantity']."' where product=?", "s",$carts['product']);
			}

	$sql = $this->sqlUpdate("UPDATE tbl_order set status=? where order_id=?", "ss", 5,$order_id);
	if ($sql !== -1) {
		// NEEDS ATTENTION: Missing seller notification email when customer cancels order
		// Get order and seller information
		$order = $this->getData(false,'tbl_order',array('order_id'=>$order_id));
		if ($order !== false) {
			$shop_data = $this->getData(false,'tbl_shop',array('shop'=>$order['shop']));
			if ($shop_data !== false) {
				$seller = $this->getData(false,'tbl_user',array('unique_id'=>$shop_data['user']));
				$customer = $this->getData(false,'tbl_user',array('unique_id'=>$order['user']));
				if ($seller !== false && $customer !== false) {
					$this->_order_cancelled_by_customer(array(
						"seller_email" => $seller['email'],
						"seller_name" => $seller['first_name'].' '.$seller['last_name'],
						"buyer_name" => $customer['first_name'].' '.$customer['last_name'],
						"order_uid" => str_replace('OID-','',$order_id)
					));
				}
			}
		}
		return array('status'=>"success","msg"=>array("Order Cancelled"));
	} else {
			return array('status'=>"error","type"=>"error","title"=>"Failed to Cancel Order!","msg"=>array("Order Confirmation has failed, try again later"));
		}
	}

		public function openDispute(){
			$order_id = $this->XSS($_POST['order_id']);
			$reason = $this->XSS($_POST['reason']);

			$order = $this->getData(false,"tbl_order",array("order_id"=>$order_id));
			$shop = $this->getData(false,"tbl_shop",array("shop"=>$order['shop']));
			$biz = $this->getData(false,"tbl_business",array("business"=>$shop['business']));

			$msgarr = array();
			$user_id = $this->userData()["unique_id"];
			$bizid = $shop['business'];
			$chatid = false;
			$msg = "The Customer: ".$this->userData()['first_name']." opened a dispute for this order with ID: ".str_replace('OID-','',$order_id)." and reason: ".$reason;
			$id = 'DID-'.str_shuffle(rand(11111111111,99999999999));
			
			$check_chat = $this->sqlSelect('SELECT chat from tbl_dispute WHERE user=? AND business=?','ss',$user_id,$bizid);
			if ($check_chat && $check_chat->num_rows < 1) {
			    $msgarr[time()] = array("from"=>"user","message"=>$msg);
			    $message = json_encode($msgarr);
			} else {
				$chatid = $check_chat->fetch_assoc()["chat"];
			    $msg_data = json_decode($this->getData('message','tbl_dispute',array('chat'=>$chatid)),true);
			    $msg_data[time()] = array("from"=>"user","message"=>$msg);
			    $message = json_encode($msg_data);
			}
			$sql_update = $this->sqlUpdate("UPDATE tbl_order set status=? where order_id=?","ss",4,$order_id);
			if($sql_update !== -1){
		    $sql = $this->sqlInsert('INSERT INTO tbl_dispute(chat,user,business,order_id,message,created,updated) VALUES(?,?,?,?,?,?,?)', 'sssssss', $id,$user_id,$bizid,$order_id,$message,time(),time());
		    
			if ($sql !== -1) {
				// NEEDS ATTENTION: Missing seller and admin notification emails when dispute is opened
				// Get order and parties information
				$order = $this->getData(false,'tbl_order',array('order_id'=>$order_id));
				if ($order !== false) {
					$customer = $this->getData(false,'tbl_user',array('unique_id'=>$user_id));
					// Notify seller
					$biz_data = $this->getData(false,'tbl_business',array('business'=>$bizid));
					if ($biz_data !== false) {
						$seller = $this->getData(false,'tbl_user',array('unique_id'=>$biz_data['user']));
						if ($seller !== false && $customer !== false) {
							$this->_dispute_opened(array(
								"recipient_email" => $seller['email'],
								"recipient_name" => $seller['first_name'].' '.$seller['last_name'],
								"order_uid" => str_replace('OID-','',$order_id),
								"buyer_name" => $customer['first_name'].' '.$customer['last_name'],
								"reason" => $message,
								"dispute_link" => $this->site_url.'/biz/order-single.php?id='.str_replace('OID-','',$order_id)
							));
						}
					}
					// Notify admin (if site_contact_mail is set)
					if (isset($this->site_contact_mail) && !empty($this->site_contact_mail)) {
						$this->_dispute_opened(array(
							"recipient_email" => $this->site_contact_mail,
							"recipient_name" => "Admin",
							"order_uid" => str_replace('OID-','',$order_id),
							"buyer_name" => $customer['first_name'].' '.$customer['last_name'],
							"reason" => $message,
							"dispute_link" => $this->site_url.'/admin/disputes.php?id='.$id
						));
					}
				}
				return array('status'=>"success","msg"=>array("Message sent successfully"),"chatid"=>$this->getData("id","tbl_dispute",array("chat"=>$id)));
			} else {
				$this->sqlUpdate("UPDATE tbl_order set status=? where order_id=?","ss",3,$order_id);
				return array('status'=>"error","msg"=>array("Message failed to send"));
			}
		}else{
			return array('status'=>"error","msg"=>array("Message failed to send"));
		}
	}


		public function chatBizDispute(){
			$err = $msgarr = array();
			$user_id = $this->userData()["unique_id"];
			$bizid = $this->XSS($_POST["id"]);
			$chatid = false;
			$msg = $this->XSS($_POST["msg"]);
			if (strlen($bizid) < 10) {$err["error"][] = "Dispute ID error.";}
			if (strlen($msg) < 2) {$err["error"][] = "Dispute message invalid.";}
			if (count($err) > 0) {
				return $err;exit();
			} else {
				$check_chat = $this->sqlSelect('SELECT chat from tbl_dispute WHERE user=? AND business=?','ss',$user_id,$bizid);
				if ($check_chat && $check_chat->num_rows < 1) {
				    $msgarr[time()] = array("from"=>"user","message"=>$msg);
				    $message = json_encode($msgarr);
				} else {
					$chatid = $check_chat->fetch_assoc()["chat"];
				    $msg_data = json_decode($this->getData('message','tbl_dispute',array('chat'=>$chatid)),true);
				    $msg_data[time()] = array("from"=>"user","message"=>$msg);
				    $message = json_encode($msg_data);
				}
				$sql = $this->sqlUpdate("UPDATE tbl_dispute SET message=?,updated=? WHERE chat=?", 'sss', $message,time(),$chatid);
				if ($sql !== -1) {
					// NEEDS ATTENTION: Missing seller notification email when customer sends dispute message
					// Get dispute information
					$dispute = $this->getData(false,'tbl_dispute',array('chat'=>$chatid));
					if ($dispute !== false) {
						$biz_data = $this->getData(false,'tbl_business',array('business'=>$dispute['business']));
						if ($biz_data !== false) {
							$seller = $this->getData(false,'tbl_user',array('unique_id'=>$biz_data['user']));
							$customer = $this->getData(false,'tbl_user',array('unique_id'=>$dispute['user']));
							if ($seller !== false && $customer !== false) {
								$this->_new_message(array(
									"recipient_email" => $seller['email'],
									"recipient_name" => $seller['first_name'].' '.$seller['last_name'],
									"sender_name" => $customer['first_name'].' '.$customer['last_name'],
									"message" => $message,
									"chat_link" => $this->site_url.'/biz/order-single.php?id='.str_replace('OID-','',$dispute['order_id'])
								));
							}
						}
					}
					return array('success'=>array('Message sent successfully'));
				} else {
					return array('error'=>array('Message failed to send'));
				}  
			}
		}


	/**
	 * Apply watermark to product images with business name and "Mubbi NG"
	 * @param string $imagePath Full path to the image file
	 * @param string $businessName Business name to display on first line
	 * @return bool True on success, false on failure
	 */
	private function applyWatermark($imagePath, $businessName = '') {
		// Check if GD library is available
		if (!function_exists('imagecreatefromjpeg') && !function_exists('imagecreatefrompng')) {
			return false;
		}

		// Get image info
		$imageInfo = @getimagesize($imagePath);
		if ($imageInfo === false) {
			return false;
		}

		$width = $imageInfo[0];
		$height = $imageInfo[1];
		$mimeType = $imageInfo['mime'];

		// Create image resource based on type
		$image = null;
		switch ($mimeType) {
			case 'image/jpeg':
				$image = @imagecreatefromjpeg($imagePath);
				break;
			case 'image/png':
				$image = @imagecreatefrompng($imagePath);
				break;
			default:
				return false;
		}

		if ($image === false) {
			return false;
		}

		// Enable alpha blending for PNG transparency
		imagealphablending($image, true);
		imagesavealpha($image, true);

		// Watermark text - two lines
		$line1 = !empty($businessName) ? strtoupper($businessName) : '';
		$line2 = "MUBBI NG";
		
		// Calculate font size based on image width (approximately 8-10% of image width for large watermark)
		$fontSize = max(24, min(72, (int)($width * 0.08)));
		
		// Try to use TrueType font for larger text
		// Use system fonts that should be available on Windows/Linux
		$fontPath = null;
		$ttfFonts = array(
			'C:/Windows/Fonts/arial.ttf',           // Windows
			'C:/Windows/Fonts/arialbd.ttf',         // Windows Arial Bold
			'/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf', // Linux
			'/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', // Linux
		);
		
		foreach ($ttfFonts as $font) {
			if (file_exists($font)) {
				$fontPath = $font;
				break;
			}
		}
		
		// Light grey semi-transparent text color (like in the reference image)
		// Alpha: 0 = fully opaque, 127 = fully transparent
		// Using higher alpha value (70) for more transparency like the reference image
		$textColor = imagecolorallocatealpha($image, 200, 200, 200, 70); // Light grey with high transparency
		
		if ($fontPath && function_exists('imagettftext')) {
			// Use TrueType font for larger, better quality text
			$angle = 0;
			
			// Calculate text bounding box for both lines
			$bbox1 = !empty($line1) ? imagettfbbox($fontSize, $angle, $fontPath, $line1) : false;
			$bbox2 = imagettfbbox($fontSize, $angle, $fontPath, $line2);
			
			// Get text dimensions
			$line1Width = $bbox1 ? abs($bbox1[4] - $bbox1[0]) : 0;
			$line2Width = abs($bbox2[4] - $bbox2[0]);
			
			// For imagettftext, Y coordinate is the baseline
			// bbox[1] is the bottom Y coordinate (baseline descent)
			$line1Descent = $bbox1 ? abs($bbox1[1]) : 0;
			$line2Descent = abs($bbox2[1]);
			$line1Height = $bbox1 ? abs($bbox1[7] - $bbox1[1]) : 0;
			$line2Height = abs($bbox2[7] - $bbox2[1]);
			
			// Line spacing
			$lineSpacing = (int)($fontSize * 0.4);
			
			// Position at bottom center with padding
			$padding = (int)($height * 0.05); // 5% padding from bottom
			
			// Calculate X positions (centered)
			$x1 = !empty($line1) ? (int)(($width - $line1Width) / 2) : 0;
			$x2 = (int)(($width - $line2Width) / 2);
			
			// Calculate Y positions (baseline coordinates for imagettftext)
			// bbox[1] is negative (below baseline), so we add it to position correctly
			// Position from bottom: height - padding - descent
			$y2_baseline = $height - $padding - $line2Descent; // Bottom line baseline
			$y1_baseline = !empty($line1) ? $y2_baseline - $line2Height - $lineSpacing : $y2_baseline; // Top line baseline
			
			// Draw first line (business name) if available
			if (!empty($line1)) {
				imagettftext($image, $fontSize, $angle, $x1, $y1_baseline, $textColor, $fontPath, $line1);
			}
			// Draw second line ("MUBBI NG")
			imagettftext($image, $fontSize, $angle, $x2, $y2_baseline, $textColor, $fontPath, $line2);
		} else {
			// Fallback to built-in font if TTF not available
			$font = 5;
			$fontWidth = imagefontwidth($font);
			$fontHeight = imagefontheight($font);
			
			// Calculate text dimensions
			$line1Width = !empty($line1) ? strlen($line1) * $fontWidth : 0;
			$line2Width = strlen($line2) * $fontWidth;
			
			$lineSpacing = 10;
			$totalTextHeight = !empty($line1) ? ($fontHeight * 2) + $lineSpacing : $fontHeight;
			
			// Position at bottom center with padding
			$padding = 30;
			$x1 = !empty($line1) ? (int)(($width - $line1Width) / 2) : 0;
			$x2 = (int)(($width - $line2Width) / 2);
			$y1 = $height - $padding - $fontHeight; // Bottom line
			$y2 = !empty($line1) ? $y1 - $fontHeight - $lineSpacing : $y1; // Top line
			
			// Draw text
			if (!empty($line1)) {
				imagestring($image, $font, $x1, $y2, $line1, $textColor);
			}
			imagestring($image, $font, $x2, $y1, $line2, $textColor);
		}

		// Save the watermarked image
		$result = false;
		switch ($mimeType) {
			case 'image/jpeg':
				$result = @imagejpeg($image, $imagePath, 90); // 90% quality
				break;
			case 'image/png':
				imagealphablending($image, false);
				imagesavealpha($image, true);
				$result = @imagepng($image, $imagePath, 9); // Compression level 9
				break;
		}

		// Free memory
		imagedestroy($image);

		return $result !== false;
	}


	}

	$authed = new User;

	if (isset($_REQUEST["action"])) {

		if(isset($_POST['csrf_token']) && $authed->validateToken($_POST['csrf_token'])){

			if($_REQUEST["action"]=="activate"){echo json_encode($authed->activation());}
			if($_REQUEST["action"]=="new-shop"){echo json_encode($authed->newShop());}
			if($_REQUEST["action"]=="review"){echo json_encode($authed->review());}
			if($_REQUEST["action"]=="switch-account"){echo json_encode($authed->switchAccount());}
			if($_REQUEST["action"]=="new-biz"){echo json_encode($authed->newBusiness());}
			if($_REQUEST["action"]=="edit-biz"){echo json_encode($authed->editBusiness());}
			if($_REQUEST["action"]=="biz-logo"){echo json_encode($authed->newBizLogo());}
			if($_REQUEST["action"]=="biz-banner"){echo json_encode($authed->newBizBanner());}
			if($_REQUEST["action"]=="edit-shop"){echo json_encode($authed->editShop());}
			if($_REQUEST["action"]=="new-product"){echo json_encode($authed->newProduct());}
			if($_REQUEST["action"]=="edit-product"){echo json_encode($authed->editProduct());}
			if($_REQUEST["action"]=="action-biz"){echo json_encode($authed->actionBiz());}
			if($_REQUEST["action"]=="action-shop"){echo json_encode($authed->actionShop());}
			if($_REQUEST["action"]=="switch-shop"){echo json_encode($authed->switchShop());}
			if($_REQUEST["action"]=="switch-delivery"){echo json_encode($authed->switchDelivery());}
			if($_REQUEST["action"]=="switch-shipping"){echo json_encode($authed->switchShipping());}
			if($_REQUEST["action"]=="action-product"){echo json_encode($authed->actionProduct());}
			if($_REQUEST["action"]=="profile-image"){echo json_encode($authed->setProfileImage());}
			if($_REQUEST["action"]=="delete-photo"){echo json_encode($authed->deleteProfileImage());}
			if($_REQUEST["action"]=="account-info"){echo json_encode($authed->changeAccountInfo());}
			if($_REQUEST["action"]=="social-handle"){echo json_encode($authed->socialHandle());}
			if($_REQUEST["action"]=="change-password"){echo json_encode($authed->changeAccountPassword());}
			if($_REQUEST["action"]=="new-ticket"){echo json_encode($authed->newTicket());}
			if($_REQUEST["action"]=="get-ticket"){echo json_encode($authed->getTicket());}
			if($_REQUEST["action"]=="ticket-message"){echo json_encode($authed->ticketMessage());}
			if($_REQUEST["action"]=="close-ticket"){echo json_encode($authed->closeTicket());}
			if($_REQUEST["action"]=="user-pref"){echo json_encode($authed->userPreference());}
			if($_REQUEST["action"]=="new-address"){echo json_encode($authed->addAddress());}
			if($_REQUEST["action"]=="edit-address"){echo json_encode($authed->editAddress());}
			if($_REQUEST["action"]=="delete-address"){echo json_encode($authed->deleteAddress());}
			if($_REQUEST["action"]=="place-order"){echo json_encode($authed->processOrder());}
			if($_REQUEST["action"]=="biz-chat"){echo json_encode($authed->chatBiz());}
			if($_REQUEST["action"]=="user-chat"){echo json_encode($authed->chatUser());}
			if($_REQUEST["action"]=="get-row"){echo json_encode($authed->getRow());}
			if($_REQUEST["action"]=="new-payment"){echo json_encode($authed->newPayment());}
			if($_REQUEST["action"]=="edit-method"){echo json_encode($authed->editMethod());}
			if($_REQUEST["action"]=="action-method"){echo json_encode($authed->actionMethod());}
			if($_REQUEST["action"]=="bind-payment"){echo json_encode($authed->bindPayment());}
			if($_REQUEST["action"]=="ping-online"){echo json_encode($authed->ping());}
			if($_REQUEST["action"]=="open-chat"){echo json_encode($authed->openChat());}
			if($_REQUEST["action"]=="shipping"){echo json_encode($authed->shipping());}
			if($_REQUEST["action"]=="shipping-price"){echo json_encode($authed->shippingPrice());}
			if($_REQUEST["action"]=="proof"){echo json_encode($authed->uploadProof());}
			if($_REQUEST["action"]=="accept-order"){echo json_encode($authed->acceptOrder());}
			if($_REQUEST["action"]=="reject-order"){echo json_encode($authed->rejectOrder());}
			if($_REQUEST["action"]=="reject-shipping-fee"){echo json_encode($authed->rejectShippingFee());}
			if($_REQUEST["action"]=="confirm-order"){echo json_encode($authed->orderConfirmation());}
			if($_REQUEST["action"]=="confirm-shipment"){echo json_encode($authed->confirmShipment());}
			if($_REQUEST["action"]=="resend-activation-code"){echo json_encode($authed->resendActivationCode());}
			if($_REQUEST["action"]=="bind-online-payment"){echo json_encode($authed->paystackSubAccount());}
			if($_REQUEST["action"]=="delete-subaccount"){echo json_encode($authed->deleteSubAccount());}
			if($_REQUEST["action"]=="paystack-verify"){echo json_encode($authed->payOnline());}

			// MY NEW CODES FROM HERE
    		if($_REQUEST["action"]=="edit-account"){echo json_encode($authed->editAccount());}
    		if($_REQUEST["action"]=="edit-pass"){echo json_encode($authed->editPass());}
    		if($_REQUEST["action"]=="convert-account"){echo json_encode($authed->convertAccount());}
    		if($_REQUEST["action"]=="remove-wishlist"){echo json_encode($authed->removeWishlist());}
    		if($_REQUEST["action"]=="confirm-orda"){echo json_encode($authed->orderConfirm());}
    		if($_REQUEST["action"]=="cancel-order"){echo json_encode($authed->orderCancel());}
    		if($_REQUEST["action"]=="open-dispute"){echo json_encode($authed->openDispute());}
    		if($_REQUEST["action"]=="biz-chat-dispute"){echo json_encode($authed->chatBizDispute());}

		} else {
			echo json_encode(array("status"=>"error","msg"=>"Invalid"));
		}

	}

?>