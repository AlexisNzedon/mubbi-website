<?php
	require_once 'Auth.php';

	Class User extends Auth {

		function __construct(){
			$this->checkSession();
		}

		public function checkSession(){
			if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
				header("Location: ".$this->site_url()."/");
				exit;
			}
			if(isset($_SESSION['sessionLastTime'])) {
				if((time() - $_SESSION['sessionLastTime']) > 4800){
					session_destroy();
					header("Location: ".$this->site_url()."/");
					exit();
				}else{
					$_SESSION['sessionLastTime'] = time();
				}
			}
			header("refresh: 4805; ".$this->site_url()."/");
		}

		public function money_separator($money){
			$abbr = '₦';
			$fmt = new NumberFormatter('en_US',NumberFormatter::CURRENCY);
			return str_replace('$', $abbr, $fmt->formatCurrency($money, "USD"));
			// return '₦'.str_replace('$', $abbr, $fmt->formatCurrency($money, "USD"));
        }

		public function checkDataExist($data,$tb,$val){
			$sql = $this->sqlSelect('SELECT '.$data.' FROM '.$tb.' WHERE '.$data.'=?', 's', $val);
			if ($sql && $sql->num_rows > 0) {
				return true;
			} else {
				return false;
			}
		}

		public function paginate($page,$limit,$tbl,$con,$url,$sel,$query_string = ''){
			$initial_page = ($page-1) * $limit;
			$sql = $this->sqlSelect('SELECT '.$sel.' FROM '.$tbl.' '.$con);
			if ($sql && $sql->num_rows > 0) {
				$total_rows = $sql->num_rows;
				$total_pages = ceil($total_rows / $limit); 
				$sql1 = $this->sqlSelect("SELECT * FROM ".$tbl." ".$con." LIMIT ".$initial_page.",".$limit);
				$all = array();
			    while ($row = $sql1->fetch_assoc()) {
        			$all[] = $row;
        		}
        		$link = '<nav><ul class="pagination justify-content-center">';
        		if ($page != 1) {
        			$link .= '<li class="page-item"><a class="page-link" href="'.$url.($page-1).$query_string.'"><span class="ion-ios-arrow-thin-left"></span></a></li>';
			    } else {
			    	$link .= '<li class="page-item disabled"><a class="page-link" href="#"><span class="ion-ios-arrow-thin-left"></span></a></li>';
			    }
        		// Smart pagination: show condensed numbers like 1 2 3 ... 25 26 27
        		$show_pages = array();
        		$show_pages[] = 1; // Always show first page
        		
        		// Show pages around current page
        		$start_range = max(2, $page - 1);
        		$end_range = min($total_pages - 1, $page + 1);
        		
        		for($pg = $start_range; $pg <= $end_range; $pg++){
        			if(!in_array($pg, $show_pages)){
        				$show_pages[] = $pg;
        			}
        		}
        		
        		// Always show last page if different from first
        		if($total_pages > 1){
        			$show_pages[] = $total_pages;
        		}
        		
        		// Sort and remove duplicates
        		sort($show_pages);
        		$show_pages = array_unique($show_pages);
        		
        		// Generate pagination links with ellipsis
        		$prev_page = 0;
        		foreach($show_pages as $pg){
        			// Add ellipsis if there's a gap
        			if($pg - $prev_page > 1){
        				$link .= '<li class="page-item disabled"><a class="page-link" href="javascript:void()">...</a></li>';
        			}
        			if ($page == $pg) {
        				$link .= '<li class="page-item active"><a class="page-link" href="javascript:void()">'.$pg.'</a></li>';
        			} else {
				        $link .= '<li class="page-item"><a class="page-link" href="'.$url.$pg.$query_string.'">'.$pg.'</a></li>';
				    }
        			$prev_page = $pg;
        		}
			    if ($page ==  $total_pages) {
			    	$link .= '<li class="page-item disabled"><a class="page-link" href="javascript:void()"><span class="ion-ios-arrow-thin-right"></span></a></li>';
			    } else {
			    	$link .= '<li class="page-item"><a class="page-link" href="'.$url.($page+1).$query_string.'"><span class="ion-ios-arrow-thin-right"></span></a></li>';
			    }
			    $link .= '</ul></nav>';
				return array("links"=>$link,"content"=>$all);
			} else {
				return false;
			}
		}

		public function searchPaginate($page,$limit,$tbl,$con,$url,$sel){
			$initial_page = ($page-1) * $limit;
			$sql = $this->sqlSelect('SELECT '.$sel.' FROM '.$tbl.' '.$con);
			if ($sql && $sql->num_rows > 0) {
				$total_rows = $sql->num_rows;
				$total_pages = ceil($total_rows / $limit); 
				$sql1 = $this->sqlSelect("SELECT * FROM ".$tbl." ".$con." LIMIT ".$initial_page.",".$limit);
				$all = array();
			    while ($row = $sql1->fetch_assoc()) {
        			$all[] = $row;
        		}
        		$link = '<nav><ul class="pagination justify-content-center">';
        		if ($page != 1) {
        			$link .= '<li class="page-item"><a class="page-link" href="'.$url.($page-1).'"><span class="ion-ios-arrow-thin-left"></span></a></li>';
			    } else {
			    	$link .= '<li class="page-item disabled"><a class="page-link" href="#"><span class="ion-ios-arrow-thin-left"></span></a></li>';
			    }
        		// Smart pagination: show condensed numbers like 1 2 3 ... 25 26 27
        		$show_pages = array();
        		$show_pages[] = 1; // Always show first page
        		
        		// Show pages around current page
        		$start_range = max(2, $page - 1);
        		$end_range = min($total_pages - 1, $page + 1);
        		
        		for($pg = $start_range; $pg <= $end_range; $pg++){
        			if(!in_array($pg, $show_pages)){
        				$show_pages[] = $pg;
        			}
        		}
        		
        		// Always show last page if different from first
        		if($total_pages > 1){
        			$show_pages[] = $total_pages;
        		}
        		
        		// Sort and remove duplicates
        		sort($show_pages);
        		$show_pages = array_unique($show_pages);
        		
        		// Generate pagination links with ellipsis
        		$prev_page = 0;
        		foreach($show_pages as $pg){
        			// Add ellipsis if there's a gap
        			if($pg - $prev_page > 1){
        				$link .= '<li class="page-item disabled"><a class="page-link" href="javascript:void()">...</a></li>';
        			}
        			if ($page == $pg) {
        				$link .= '<li class="page-item active"><a class="page-link" href="javascript:void()">'.$pg.'</a></li>';
        			} else {
				        $link .= '<li class="page-item"><a class="page-link" href="'.$url.$pg.'">'.$pg.'</a></li>';
				    }
        			$prev_page = $pg;
        		}
			    if ($page ==  $total_pages) {
			    	$link .= '<li class="page-item disabled"><a class="page-link" href="javascript:void()"><span class="ion-ios-arrow-thin-right"></span></a></li>';
			    } else {
			    	$link .= '<li class="page-item"><a class="page-link" href="'.$url.($page+1).'"><span class="ion-ios-arrow-thin-right"></span></a></li>';
			    }
			    $link .= '</ul></nav>';
				return array("links"=>$link,"content"=>$all);
			} else {
				return false;
			}
		}

		public function Update(){
			$tbl = $this->XSS($_POST['tbl']);
			$id = $this->XSS($_POST['id']);
			$id_value = $this->XSS($_POST['id_value']);
			$data = $this->XSS($_POST['data']);
			$value = $this->XSS($_POST['value']);
			$sql = $this->sqlUpdate('UPDATE '.$tbl.' SET '.$data.'=? WHERE '.$id.'=?', 'ss', $value, $id_value);
			if($sql)
				return array('status'=>'success', 'msg'=>'Update was successful');
			else
				return array('status'=>'error', 'msg'=>'Failed to Update');
		}

		public function Update2(){
			$id = $this->XSS($_POST['id']);
			$id_value = $this->XSS($_POST['id_value']);
			$tbl = $this->XSS($_POST['tbl']);
			$data = $this->XSS($_POST['data']);
			$value = $this->XSS($_POST['value']);
			$data2 = $this->XSS($_POST['data2']);
			$value2 = $this->XSS($_POST['value2']);
			$sql = $this->sqlUpdate('UPDATE $tbl SET $data=? WHERE $id=?', 'ss', $value, $id_value);
			if($sql)
				return array('status'=>'success', 'msg'=>'Update was successful');
			else
				return array('status'=>'error', 'msg'=>'Failed to Update');
		}

		public function Update3(){
			$id = $this->XSS($_POST['id']);
			$id_value = $this->XSS($_POST['id_value']);
			$tbl = $this->XSS($_POST['tbl']);
			$data = $this->XSS($_POST['data']);
			$value = $this->XSS($_POST['value']);
			$data2 = $this->XSS($_POST['data2']);
			$value2 = $this->XSS($_POST['value2']);
			$data3 = $this->XSS($_POST['data3']);
			$value3 = $this->XSS($_POST['value3']);
			$sql = $this->_query("UPDATE ".$tbl." set $data = '$value', $data2 = '$value2', $data3 = '$value3' where $id = '$id_value'");
			if($sql)
				return array('status'=>'success', 'msg'=>'Updated was successful');
			else
				return array('status'=>'error', 'msg'=>'Failed to Update');
		}

		private function categoryAdmin() {
			static $admin = null;
			if ($admin === null) {
				require_once __DIR__ . '/CategoryAdmin.php';
				$admin = new CategoryAdmin();
			}
			return $admin;
		}

		private function verificationAdmin() {
			static $admin = null;
			if ($admin === null) {
				require_once __DIR__ . '/VerificationAdmin.php';
				$admin = new VerificationAdmin();
			}
			return $admin;
		}

		public function getVerificationConfig() {
			return $this->verificationAdmin()->getVerificationConfig();
		}

		public function saveVerificationConfig() {
			return $this->verificationAdmin()->saveVerificationConfig();
		}

		public function saveVerificationField() {
			return $this->verificationAdmin()->saveVerificationField();
		}

		public function deleteVerificationField() {
			return $this->verificationAdmin()->deleteVerificationField();
		}

		public function listVerificationRequests() {
			return $this->verificationAdmin()->listVerificationRequests();
		}

		public function getVerificationRequestDetail() {
			return $this->verificationAdmin()->getVerificationRequestDetail();
		}

		public function approveVerificationRequest() {
			return $this->verificationAdmin()->approveVerificationRequest();
		}

		public function rejectVerificationRequest() {
			return $this->verificationAdmin()->rejectVerificationRequest();
		}

		public function revokeBusinessVerification() {
			return $this->verificationAdmin()->revokeBusinessVerification();
		}

		public function newCategory() {
			return $this->categoryAdmin()->newCategory();
		}

		public function getCategory() {
			$this->categoryAdmin()->getCategory();
		}

		public function getAllCategoriesForList() {
			return $this->categoryAdmin()->getAllCategoriesForList();
		}

		public function updateCategory() {
			return $this->categoryAdmin()->updateCategory();
		}

		public function deleteCategory() {
			return $this->categoryAdmin()->deleteCategory();
		}

		public function createAdm(){
			$name = $this->XSS($_POST['name']);
			$email = $this->XSS($_POST['email']);
			$lvl = $this->XSS($_POST['lvl']);
			$id = 'ADM-'.str_shuffle(rand(11111111111,99999999999));
			$token = str_shuffle(rand(1111111,9999999));
			if(!$this->checkDataExist('owner_email','tbl_admin_owners',$email)){
				$sql = $this->sqlInsert("INSERT into tbl_admin_owners(owner_id,fullname,owner_email,lvl,token,created_by,created_at) VALUES(?,?,?,?,?,?,?)",'sssssss',$id,$name,$email,$lvl,$token, $_SESSION['admID'],time());
				if($sql!== -1){
					$_data = array("url"=>$this->generate_url('create-account/'.$token),"email"=>$email,"name"=>$name);
					$this->_new_admin($_data);
					return array('status'=>"success","msg"=>"Admin Created Successfully.");
				}else{
					return array('status'=>"error","msg"=>"Failed to create admin, please try again in 1 hour.");
				}
			}else{
				return array('status'=>"error","msg"=>"Admin email already exists.");
			}
		}

		public function getItems(){
			$search = $this->XSS($_POST['search']);
			$search = strtolower($search);
			if($search == 'all'){
				$sql = $this->sqlSelect("SELECT * from tbl_product where status=1 or status=4");
			}else{
				$sql = $this->sqlSelect("SELECT * from tbl_product where name LIKE '%$search%' and (status=1 or status=4)");
			}
			if ($sql && $sql->num_rows > 0) {
				while($item = $sql->fetch_assoc()){
					$sub = $this->getData(false,'tbl_category','id',$item['sub_cat']);
					$cat = $this->getData(false,'tbl_category','id',$sub['parent']);
					$prod_details = $this->getData('tableAll','tbl_product_details where product_id="'.$item['product'].'" and input_name="0"',false,false);
					if($item['status'] == 1){
						$stat = '<label class="label label-success">Active</label>';
						$btn = '<button class="btn btn-danger fa fa-ban" data-action="ban" data-table="tbl_product" data-id="product" data-id-value="'.$item['product'].'" data-value-data="status" data-value="4" data-qn="ban '.$item['name'].' product" data-refresh=".rehresf"> Ban</button>';
					}else{
						$stat = '<label class="label label-danger">Banned</label>';
						$btn = '<button class="btn btn-success fa fa-check-square-o" data-action="ban" data-table="tbl_product" data-id="product" data-id-value="'.$item['product'].'" data-value-data="status" data-value="1" data-qn="enable '.$item['name'].' product" data-refresh=".rehresf"> Enable</button>';
					}
					echo '
					<div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
						<div class="box box-body bg-hexagons-dark pull-up">
							<div class="flexbox align-items-center">
								'.$stat.'
								<label class="toggler toggler-yellow">
									'.$btn.'
								</label>
							</div>
							<div class="media align-items-center p-0">
								<div class="text-center">
									<img class="rounded my-10" width="180" src="'.$this->get_user_image('product',$prod_details['input_value']).'" alt="">
								</div>
								<div>
									<h3 class="no-margin text-bold">'.$item['name'].'</h3>
									<span><b>Shop:</b> '.$this->getData('last_name','tbl_user','unique_id',$item['user']).' '.$this->getData('first_name','tbl_user','unique_id',$item['user']).'</span><br>
									<span><b>Location:</b> '.$item['town'].', '.$item['lga'].', '.$item['state'].'</span>
								</div>
							</div>
							<div class="flexbox align-items-center mt-25">
								<div>
									<p class="no-margin font-weight-600"><span class="text-warning">Category</span></p>
									<p class="no-margin">'.$cat['name'].' ~ <b>'.$sub['name'].'</b>'.'</p>
								</div>
								<div class="text-right">
									<p class="no-margin font-weight-600"><span class="text-warning">Registered on</span></p>
									<p class="no-margin"><b>'.$this->getDate($item['created'],'unix').'</b></p>
								</div>
							</div>
						</div>
					</div>
					';
		   		}
	   		} else {
	   			echo '
	   			<div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
	   				<div class="box box-body bg-hexagons-dark pull-up">
	   				  <div class="media align-items-center p-0">
	   					<div class="text-center">
	   					  	<h2>No Item Found</h2>
	   					</div>
	   				  </div>
	   				</div>			
	   			  </div>
	   			';
	   		}
		}

		public function getBusiness(){
			$search = $this->XSS($_POST['search']);
			$search = strtolower($search);
			if($search == 'all'){
				$sql = $this->sqlSelect("SELECT * from tbl_business where status=1 or status=4");
			}else{
				$sql = $this->sqlSelect("SELECT DISTINCT tbl_business.* from tbl_business LEFT JOIN tbl_user ON tbl_business.user = tbl_user.unique_id where (tbl_business.name LIKE '%$search%' OR LOWER(tbl_user.first_name) LIKE '%$search%' OR LOWER(tbl_user.last_name) LIKE '%$search%' OR LOWER(CONCAT(tbl_user.first_name, ' ', tbl_user.last_name)) LIKE '%$search%') and (tbl_business.status=1 or tbl_business.status=4)");
			}
			if ($sql && $sql->num_rows > 0) {
				while($bus = $sql->fetch_assoc()){
					$user = $this->getData(false,"tbl_user","unique_id",$bus['user']);
					if($bus['status'] == 1){
						$stat = '<label class="label label-success">Active</label>';
						$btn = '<button class="btn btn-danger fa fa-ban" data-action="ban" data-table="tbl_business" data-id="business" data-id-value="'.$bus['business'].'" data-value-data="status" data-value="4" data-qn="ban '.$bus['name'].' business" data-refresh=".ico-filter"> Ban</button>';
					}else{
						$stat = '<label class="label label-danger">Banned</label>';
						$btn = '<button class="btn btn-success fa fa-check-square-o" data-action="ban" data-table="tbl_business" data-id="business" data-id-value="'.$bus['business'].'" data-value-data="status" data-value="1" data-qn="enable '.$bus['name'].' business" data-refresh=".ico-filter"> Enable</button>';
					}
					echo '
					<div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
						<div class="box box-body bg-hexagons-dark pull-up">
							<div class="flexbox align-items-center">
								'.$stat.'
								<label class="toggler toggler-yellow">
									'.$btn.'
								</label>
							</div>
							<a href="'.$this->generate_url("business-details/".str_replace('BUS-', '', $bus['business'])).'">
								<div class="media align-items-center p-0">
									<div class="text-center">
										<img class="rounded my-10" width="180" src="'.$this->get_user_image('business',$bus['logo']).'" alt="">
									</div>
									<div>
										<h3 class="no-margin text-bold">'.$bus['name'].'</h3>
										<span><b>Owner:</b> '.$user['last_name'].' '.$user['first_name'].'</span><br>
									</div>
								</div>
								<div class="flexbox align-items-center mt-25">
									<div>
										<p class="no-margin font-weight-600"><span class="text-warning">'.$this->countRows("SELECT * from tbl_shop where business='".$bus['business']."'").'</span></p>
										<p class="no-margin">No of Shops</p>
									</div>
									<div class="text-right">
										<p class="no-margin font-weight-600"><span class="text-warning">Registered on</span></p>
										<p class="no-margin"><b>'.$this->getDate($bus['created'],'unix').'</b></p>
									</div>
								</div>
							</a>
						</div>
					</div>
					';
		   		}
	   		} else {
	   			echo '
	   			<div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
	   				<div class="box box-body bg-hexagons-dark pull-up">
	   				  <div class="media align-items-center p-0">
	   					<div class="text-center">
	   					  	<h2>No Item Found</h2>
	   					</div>
	   				  </div>
	   				</div>			
	   			  </div>
	   			';
	   		}
		}

		public function getMembers(){
			$search = isset($_POST['search']) ? $this->XSS($_POST['search']) : '';
			$search = strtolower(trim($search));
			if($search == '' || $search == 'all'){
				$sql = $this->sqlSelect("SELECT DISTINCT unique_id,first_name,last_name,other_names,email,phone,gender,dob,state,lga,address,photo,referer,account_status,date_created FROM tbl_user");
			}else{
				$search_esc = $this->connect()->real_escape_string($search);
				$sql = $this->sqlSelect("SELECT DISTINCT unique_id,first_name,last_name,other_names,email,phone,gender,dob,state,lga,address,photo,referer,account_status,date_created FROM tbl_user WHERE LOWER(first_name) LIKE '%".$search_esc."%' OR LOWER(last_name) LIKE '%".$search_esc."%' OR LOWER(other_names) LIKE '%".$search_esc."%' OR LOWER(email) LIKE '%".$search_esc."%' OR phone LIKE '%".$search_esc."%'");
			}
			if ($sql && $sql->num_rows > 0) {
				while($user = $sql->fetch_assoc()){
					$bus = $this->getData(false,"tbl_business","user",$user['unique_id']);
					if($user['account_status'] == 0){
						$stat = '<span class="label label-warning">Pending</span>';
					}else if($user['account_status'] == 1){
						$stat = '<span class="label label-success">Active</span>';
					}else{
						$stat = '<span class="label label-danger">Disabled</span>';
					}
					if($bus){
						$biz_name = htmlspecialchars($bus['name'], ENT_QUOTES, 'UTF-8');
						$shops = $this->countRows("SELECT * from tbl_shop where business='".$this->connect()->real_escape_string($bus['business'])."'");
					}else{
						$biz_name = 'No Business';
						$shops = 0;
					}
					$display_name = htmlspecialchars($user['first_name'].' '.$user['last_name'], ENT_QUOTES, 'UTF-8');
					$qn_esc = htmlspecialchars('deactivate '.$user['first_name'].' '.$user['last_name'].' account', ENT_QUOTES, 'UTF-8');
					$qn_esc2 = htmlspecialchars('activate '.$user['first_name'].' '.$user['last_name'].' account', ENT_QUOTES, 'UTF-8');
					echo '
					<div class="col-12 col-md-6 col-lg-4 col-xl-3">
						<div class="box box-body pull-up">
							<div class="pt-3">
								<img class="rounded my-10" src="'.$this->get_user_image('user',$user['photo']).'" alt="">
								<h3 class="m-0"><a href="'.$this->generate_url('users-profile/'.str_replace('UID-', '', $user['unique_id'])).'">'.htmlspecialchars($user['first_name'].' '.$user['last_name'], ENT_QUOTES, 'UTF-8').'</a></h3>
								<span>'.htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8').'</span><br>
								<span>'.htmlspecialchars($user['phone'], ENT_QUOTES, 'UTF-8').'</span><br>
								<span><b>Business Name: </b>'.$biz_name.'</span><br>
								<span><b>Shops Owned: </b>'.$shops.'</span>
								<p><b>Date Registered: </b>'.$this->getDate($user['date_created'],'unix').'</p>
								<p><b>Account Status: </b>'.$stat.'</p>
								<div class="bt-1 py-10 mt-10">';
					if($user['account_status'] == 1){
						echo '<button class="btn btn-danger" onclick="update(\'tbl_user\', \'unique_id\', \''.$this->connect()->real_escape_string($user['unique_id']).'\', \'account_status\', 2, \''.$qn_esc.'\', \'#searchResult\')"><span class="fa fa-ban"></span> Deactivate</button>';
					}else{
						echo '<button class="btn btn-success" onclick="update(\'tbl_user\', \'unique_id\', \''.$this->connect()->real_escape_string($user['unique_id']).'\', \'account_status\', 1, \''.$qn_esc2.'\', \'#searchResult\')"><span class="fa fa-check-circle"></span> Activate</button>';
					}
					echo '
								</div>
							</div>
						</div>
					</div>
					';
				}
			} else {
				echo '<div class="col-12"><div class="alert alert-warning"><i class="fa fa-exclamation"></i> No members found.</div></div>';
			}
		}

		public function AccChange(){
			$full_name = $this->XSS($_POST['full_name']);
			$email = $this->XSS($_POST['email']);
			$user = $this->XSS($_POST['user']);
			$sql = $this->sqlUpdate('UPDATE tbl_admin_owners SET fullname=?,owner_email=?,user=? WHERE owner_id=?', 'ssss', $full_name, $email, $user,$_SESSION['admID']);
			if($sql!== -1)
				return array('status'=>"success","msg"=>"Details Updated Successfully.");
			else
				return array('status'=>'error', 'msg'=>'Failed to Update');
		}

		public function PassChange(){
			$old_pass = $this->XSS($_POST['old_pass']);
			$new_pass = $this->XSS($_POST['new_pass']);
			$cpass = $this->XSS($_POST['cpass']);
			if(password_verify($old_pass, $this->userData()['secret'])){
				if($new_pass == $cpass){
					$n_pass = password_hash($new_pass, PASSWORD_DEFAULT);
					$sql = $sql = $this->sqlUpdate('UPDATE tbl_admin_owners SET secret=? WHERE owner_id=?', 'ss', $n_pass,$_SESSION['admID']);
					if($sql!== -1)
						return array('status'=>'success', 'msg'=>'Details Updated Successfully');
					else
						return array('status'=>'error', 'msg'=>'Failed to Update');
				}else{
					return array('status'=>'warning', 'msg'=>'Password does not match');
				}
			}else{
				return array('status'=>'warning', 'msg'=>'Incorrect Old Password');
			}
		}

		public function openChat(){
			$id = $_POST['id'];
			$this->sqlUpdate('UPDATE tbl_support SET is_new=0,status=1 WHERE id=?', 's', $id);
			return true;
		}

		public function chatSupport(){
			$err = $msgarr = array();
			$chatid = $this->XSS($_POST["id"]);
			$msg = $this->XSS($_POST["msg"]);
			if (strlen($msg) < 2) {$err["error"][] = "Ticket message invalid.";}
			if (count($err) > 0) {
				return $err;exit();
			} else {
			    $msg_data = json_decode($this->getData('message','tbl_support','id',$chatid),true);
			    $msg_data[time()] = array("from"=>"admin","message"=>$msg);
			    $message = json_encode($msg_data);
		   		$sql = $this->sqlUpdate("UPDATE tbl_support SET message=?,updated=? WHERE id=?", 'sss', $message,time(),$chatid);
				if ($sql ) {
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

		public function updateEmail(){
			$err = array();
			$uid = $this->XSS($_POST["uid"]);
			$email = $this->XSS($_POST["email"]);
			if (strlen($email) < 5) {$err["error"][] = "Email address is invalid.";}
			if (count($err) > 0) {
				return $err;
			} else {
		   		$sql = $this->sqlUpdate("UPDATE tbl_user SET email=? WHERE unique_id=?", 'ss', $email,$uid);
				if ($sql) {
					return array('success'=>array('Email was updated successfully'));
				} else {
					return array('error'=>array('Failed to update email'));
				}  
			}
		}

		public function updatePassword(){
			$err = array();
			$uid = $this->XSS($_POST["uid"]);
			$pass = $this->XSS($_POST["pass"]);
			$cpass = $this->XSS($_POST["cpass"]);
			if (strlen($pass) < 5) {$err["error"][] = "Password is invalid.";}
			if ($pass !== $cpass) {$err["error"][] = "Password does not match.";}
			if (count($err) > 0) {
				return $err;
			} else {
		   		$sql = $this->sqlUpdate("UPDATE tbl_user SET password=? WHERE unique_id=?", 'ss', password_hash($pass, PASSWORD_DEFAULT),$uid);
				if ($sql) {
					return array('success'=>array('Password was updated successfully'));
				} else {
					return array('error'=>array('Failed to update password'));
				}  
			}
		}

		public function updateProfile(){
			$err = array();
			$uid = $this->XSS($_POST["uid"]);
			$fname = $this->XSS($_POST["fname"]);
			$lname = $this->XSS($_POST["lname"]);
			$other_name = $this->XSS($_POST["other_name"]);
			$phone = $this->XSS($_POST["phone"]);
			$dob = $this->XSS($_POST["dob"]);
			if (strlen($fname) < 2) {$err["error"][] = "First name is invalid.";}
			if (strlen($lname) < 2) {$err["error"][] = "Last name is invalid.";}
			if (strlen($phone) < 11) {$err["error"][] = "Phone number is invalid.";}
			if (count($err) > 0) {
				return $err;
			} else {
		   		$sql = $this->sqlUpdate("UPDATE tbl_user SET first_name=?,last_name=?,other_names=?,phone=?,dob=? WHERE unique_id=?", 'ssssss', $fname,$lname,$other_name,$phone,$dob,$uid);
				if ($sql) {
					return array('success'=>array('Profile was updated successfully'));
				} else {
					return array('error'=>array('Failed to update profile'));
				}  
			}
		}

		public function addVersion(){
			$err = array();
			$appType = $this->XSS($_POST["app_type"]);
			$versionName = $this->XSS($_POST["version_name"]);
			$versionCode = intval($_POST["version_code"]);
			$level = $this->XSS($_POST["level"]);
			$message = $this->XSS($_POST["message"]);
			$updateUrl = $this->XSS($_POST["update_url"]);
			$forceUpdate = isset($_POST["force_update"]) ? 1 : 0;
			
			if (strlen($appType) < 1) {$err["error"][] = "App type is required.";}
			if (strlen($versionName) < 1) {$err["error"][] = "Version name is required.";}
			if ($versionCode < 1) {$err["error"][] = "Version code must be greater than 0.";}
			if (strlen($message) < 1) {$err["error"][] = "Message is required.";}
			
			// Check if version code already exists for this app type
			$check = $this->sqlSelect("SELECT id FROM tbl_app_versions WHERE app_type=? AND version_code=?", 'si', $appType, $versionCode);
			if ($check && $check->num_rows > 0) {
				$err["error"][] = "Version code already exists for this app type.";
			}
			
			if (count($err) > 0) {
				return $err;
			} else {
				$sql = $this->sqlInsert("INSERT INTO tbl_app_versions (app_type, version_name, version_code, level, message, update_url, force_update, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)", 'ssisssi', $appType, $versionName, $versionCode, $level, $message, $updateUrl, $forceUpdate);
				if ($sql !== -1) {
					return array('success'=>array('Version was added successfully'));
				} else {
					return array('error'=>array('Failed to add version'));
				}  
			}
		}

		public function editVersion(){
			$err = array();
			$id = intval($_POST["version_id"]);
			$appType = $this->XSS($_POST["app_type"]);
			$versionName = $this->XSS($_POST["version_name"]);
			$versionCode = intval($_POST["version_code"]);
			$level = $this->XSS($_POST["level"]);
			$message = $this->XSS($_POST["message"]);
			$updateUrl = $this->XSS($_POST["update_url"]);
			$forceUpdate = isset($_POST["force_update"]) ? 1 : 0;
			
			if ($id < 1) {$err["error"][] = "Invalid version ID.";}
			if (strlen($appType) < 1) {$err["error"][] = "App type is required.";}
			if (strlen($versionName) < 1) {$err["error"][] = "Version name is required.";}
			if ($versionCode < 1) {$err["error"][] = "Version code must be greater than 0.";}
			if (strlen($message) < 1) {$err["error"][] = "Message is required.";}
			
			// Check if version code already exists for this app type (excluding current record)
			$check = $this->sqlSelect("SELECT id FROM tbl_app_versions WHERE app_type=? AND version_code=? AND id!=?", 'sii', $appType, $versionCode, $id);
			if ($check && $check->num_rows > 0) {
				$err["error"][] = "Version code already exists for this app type.";
			}
			
			if (count($err) > 0) {
				return $err;
			} else {
				$sql = $this->sqlUpdate("UPDATE tbl_app_versions SET app_type=?, version_name=?, version_code=?, level=?, message=?, update_url=?, force_update=? WHERE id=?", 'ssisssii', $appType, $versionName, $versionCode, $level, $message, $updateUrl, $forceUpdate, $id);
				if ($sql) {
					return array('success'=>array('Version was updated successfully'));
				} else {
					return array('error'=>array('Failed to update version'));
				}  
			}
		}

		public function deleteVersion(){
			$err = array();
			$id = intval($_POST["id"]);
			
			if ($id < 1) {$err["error"][] = "Invalid version ID.";}
			
			// Check if version is active
			$check = $this->sqlSelect("SELECT is_active FROM tbl_app_versions WHERE id=?", 'i', $id);
			if ($check && $check->num_rows > 0) {
				$row = $check->fetch_assoc();
				if ($row['is_active'] == 1) {
					$err["error"][] = "Cannot delete active version. Please deactivate it first.";
				}
			} else {
				$err["error"][] = "Version not found.";
			}
			
			if (count($err) > 0) {
				return $err;
			} else {
				$sql = $this->sqlUpdate("DELETE FROM tbl_app_versions WHERE id=?", 'i', $id);
				if ($sql) {
					return array('success'=>array('Version was deleted successfully'));
				} else {
					return array('error'=>array('Failed to delete version'));
				}  
			}
		}

	public function getVersions(){
		$search = $this->XSS($_POST['search']);
		$search = strtolower($search);
		
		if($search == 'all'){
			$sql = $this->sqlSelect("SELECT * FROM tbl_app_versions ORDER BY app_type, version_code DESC, created_at DESC");
		}else{
			$sql = $this->sqlSelect("SELECT * FROM tbl_app_versions WHERE (version_name LIKE '%$search%' OR message LIKE '%$search%' OR app_type LIKE '%$search%') ORDER BY app_type, version_code DESC, created_at DESC");
		}
		
		if ($sql && $sql->num_rows > 0) {
			while($version = $sql->fetch_assoc()){
				if($version['is_active'] == 1){
					$stat = '<label class="label label-success">Active</label>';
					$btn = '<button class="btn btn-danger fa fa-ban" data-action="update" data-table="tbl_app_versions" data-id="id" data-id-value="'.$version['id'].'" data-value-data="is_active" data-value="0" data-qn="deactivate '.$version['version_name'].' version" data-refresh=".version-filter"> Deactivate</button>';
				}else{
					$stat = '<label class="label label-danger">Inactive</label>';
					$btn = '<button class="btn btn-success fa fa-check-square-o" data-action="update" data-table="tbl_app_versions" data-id="id" data-id-value="'.$version['id'].'" data-value-data="is_active" data-value="1" data-qn="activate '.$version['version_name'].' version" data-refresh=".version-filter"> Activate</button>';
				}
				
				echo '
				<div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
					<div class="box box-body bg-hexagons-dark pull-up">
						<div class="flexbox align-items-center">
							<span class="label label-'.($version['app_type'] === 'user' ? 'success' : 'danger').'">
								<i class="fa fa-'.($version['app_type'] === 'user' ? 'user' : 'store').'"></i>
								'.ucfirst($version['app_type']).'
							</span>
							'.$stat.'
							<label class="toggler toggler-yellow">
								'.$btn.'
							</label>
						</div>
						<div class="media align-items-center p-0">
							<div class="text-center">
								<i class="fa fa-code-branch fa-3x text-primary"></i>
							</div>
							<div>
								<h3 class="no-margin text-bold">'.htmlspecialchars($version['version_name']).'</h3>
								<span><b>Version Code:</b> '.$version['version_code'].'</span><br>
								<span><b>Level:</b> 
									<span class="label label-'.(($version['level'] == 'warning') ? 'warning' : 'danger').'">
										'.ucfirst($version['level']).'
									</span>
								</span>
							</div>
						</div>
						<div class="flexbox align-items-center mt-25">
							<div>
								<p class="no-margin font-weight-600"><span class="text-warning">Message</span></p>
								<p class="no-margin">'.htmlspecialchars(substr($version['message'], 0, 50)).(strlen($version['message']) > 50 ? '...' : '').'</p>
							</div>
							<div class="text-right">
								<p class="no-margin font-weight-600"><span class="text-warning">Created</span></p>
								<p class="no-margin"><b>'.date('M j, Y', strtotime($version['created_at'])).'</b></p>
							</div>
						</div>
						<div class="bt-1 py-10 mt-10">
							<button class="btn btn-info btn-sm" onclick="editVersion('.htmlspecialchars(json_encode($version)).')">
								<i class="fa fa-edit"></i> Edit
							</button>';
							
				if($version['is_active'] != 1) {
					echo '<button class="btn btn-danger btn-sm" onclick="deleteVersion('.$version['id'].')">
								<i class="fa fa-trash"></i> Delete
							</button>';
				}
				
				echo '
						</div>
					</div>
				</div>
				';
			}
		} else {
			echo '
			<div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
				<div class="box box-body bg-hexagons-dark pull-up">
					<div class="media align-items-center p-0">
						<div class="text-center">
							<h2>No Versions Found</h2>
						</div>
					</div>
				</div>
			</div>
			';
		}
	}

	public function createMarketer(){
		$err = array();
		$firstname = $this->XSS($_POST['firstname']);
		$lastname = $this->XSS($_POST['lastname']);
		$email = $this->XSS($_POST['email']);
		$phone = $this->XSS($_POST['phone']);
		$password = $_POST['password'];
		$referral_code = strtoupper($this->XSS($_POST['referral_code']));
		
		// Validate
		if (strlen($firstname) < 2) {$err["error"][] = "First name must be at least 2 characters";}
		if (strlen($lastname) < 2) {$err["error"][] = "Last name must be at least 2 characters";}
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {$err["error"][] = "Invalid email address";}
		if (strlen($phone) < 11) {$err["error"][] = "Phone must be at least 11 digits";}
		if (strlen($password) < 6) {$err["error"][] = "Password must be at least 6 characters";}
		if (strlen($referral_code) < 3) {$err["error"][] = "Referral code must be at least 3 characters";}
		
		// Check if email exists
		$existing_user = $this->getData('unique_id', 'tbl_user', 'email', $email);
		if ($existing_user) {
			$err["error"][] = "Email already exists";
		}
		
		// Check if referral code exists
		$existing_code = $this->getData('marketer_id', 'tbl_marketer', 'referral_code', $referral_code);
		if ($existing_code) {
			$err["error"][] = "Referral code already exists";
		}
		
		if (count($err) > 0) {
			return $err;
		} else {
			$hashed = password_hash($password, PASSWORD_DEFAULT);
			$token = rand(111111, 999999);
			$user_id = 'UID-' . rand(11111111111, 99999999999);
			$marketer_id = 'MKT-' . rand(11111111111, 99999999999);
			
			// Create user account
			$sql = $this->sqlInsert(
				'INSERT INTO tbl_user(acc_type,unique_id,first_name,last_name,email,phone,token,password,account_status,date_created) VALUES (?,?,?,?,?,?,?,?,?,?)',
				'ssssssssii',
				'marketer', $user_id, $firstname, $lastname, $email, $phone, $token, $hashed, 1, time()
			);
			
			if ($sql !== -1) {
				// Create marketer record
				$marketer_sql = $this->sqlInsert(
					'INSERT INTO tbl_marketer(marketer_id,user_id,referral_code,status,created_at) VALUES (?,?,?,?,?)',
					'sssii',
					$marketer_id, $user_id, $referral_code, 1, time()
				);
				
				// Create preference record
				$this->sqlInsert('INSERT INTO tbl_preference VALUES(NULL,?,1,1,1,1,NULL,NULL,NULL,NULL)', 's', $user_id);
				
				if ($marketer_sql !== -1) {
					return array('success'=>array("Marketer account created successfully! Email: $email | Referral Code: $referral_code"));
				} else {
					return array('error'=>array('Failed to create marketer record'));
				}
			} else {
				return array('error'=>array('Failed to create user account'));
			}
		}
	}

	public function getMarketers(){
		$search = $this->XSS($_POST['search']);
		$search = strtolower($search);
		
		if($search == 'all'){
			$sql = $this->sqlSelect("SELECT m.*, u.first_name, u.last_name, u.email, u.phone, u.account_status, u.date_created,
									(SELECT COUNT(*) FROM tbl_marketer_referrals WHERE marketer_id = m.marketer_id) as total_referrals
									FROM tbl_marketer m
									INNER JOIN tbl_user u ON m.user_id = u.unique_id
									ORDER BY m.created_at DESC");
		}else{
			$sql = $this->sqlSelect("SELECT m.*, u.first_name, u.last_name, u.email, u.phone, u.account_status, u.date_created,
									(SELECT COUNT(*) FROM tbl_marketer_referrals WHERE marketer_id = m.marketer_id) as total_referrals
									FROM tbl_marketer m
									INNER JOIN tbl_user u ON m.user_id = u.unique_id
									WHERE (u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR u.email LIKE '%$search%' OR m.referral_code LIKE '%$search%')
									ORDER BY m.created_at DESC");
		}
		
		if ($sql && $sql->num_rows > 0) {
			while($marketer = $sql->fetch_assoc()){
				if($marketer['status'] == 1){
					$stat = '<label class="label label-success">Active</label>';
					$btn = '<button class="btn btn-danger fa fa-ban" data-action="update" data-table="tbl_marketer" data-id="marketer_id" data-id-value="'.$marketer['marketer_id'].'" data-value-data="status" data-value="0" data-qn="deactivate '.$marketer['first_name'].' '.$marketer['last_name'].' marketer" data-refresh=".marketer-filter"> Deactivate</button>';
				}else{
					$stat = '<label class="label label-danger">Inactive</label>';
					$btn = '<button class="btn btn-success fa fa-check-square-o" data-action="update" data-table="tbl_marketer" data-id="marketer_id" data-id-value="'.$marketer['marketer_id'].'" data-value-data="status" data-value="1" data-qn="activate '.$marketer['first_name'].' '.$marketer['last_name'].' marketer" data-refresh=".marketer-filter"> Activate</button>';
				}
				
				echo '
				<div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
					<div class="box box-body bg-hexagons-dark pull-up">
						<div class="flexbox align-items-center">
					'.$stat.'
					<label class="toggler toggler-yellow">
						'.$btn.'
					</label>
				</div>
				<a href="'.$this->generate_url("marketer-details/".$marketer['marketer_id']).'">
					<div class="media align-items-center p-0">
								<div class="text-center">
									<i class="fa fa-user-circle fa-5x text-primary"></i>
								</div>
								<div>
									<h3 class="no-margin text-bold">'.htmlspecialchars($marketer['first_name'].' '.$marketer['last_name']).'</h3>
									<span><b>Email:</b> '.htmlspecialchars($marketer['email']).'</span><br>
									<span><b>Phone:</b> '.htmlspecialchars($marketer['phone']).'</span><br>
									<span><b>Code:</b> <span class="badge badge-primary">'.htmlspecialchars($marketer['referral_code']).'</span></span>
								</div>
							</div>
							<div class="flexbox align-items-center mt-25">
								<div>
									<p class="no-margin font-weight-600"><span class="text-warning">Total Referrals</span></p>
									<p class="no-margin"><span class="badge badge-success">'.$marketer['total_referrals'].'</span></p>
								</div>
								<div class="text-right">
									<p class="no-margin font-weight-600"><span class="text-warning">Joined</span></p>
									<p class="no-margin"><b>'.date('M d, Y', $marketer['date_created']).'</b></p>
								</div>
							</div>
						</a>
					</div>
				</div>
				';
			}
		} else {
			echo '
			<div class="col-12 col-md-6 col-lg-4 mix realestate sponsored">
				<div class="box box-body bg-hexagons-dark pull-up">
					<div class="media align-items-center p-0">
						<div class="text-center">
							<h2>No Marketers Found</h2>
						</div>
					</div>
				</div>
			</div>
			';
		}
	}

	// Get filtered marketer referrals based on date range (with pagination)
	public function getMarketerReferralsFiltered(){
		$marketer_id = $this->XSS($_POST['marketer_id']);
		$filter_type = isset($_POST['filter_type']) ? trim($this->XSS($_POST['filter_type'])) : 'all';
		$start_date = isset($_POST['start_date']) ? $this->XSS($_POST['start_date']) : '';
		$end_date = isset($_POST['end_date']) ? $this->XSS($_POST['end_date']) : '';
		$page = isset($_POST['page']) ? max(1, (int)$_POST['page']) : 1;
		$per_page = 10;
		$offset = ($page - 1) * $per_page;
		
		// Validate filter type
		$valid_filters = ['all', 'last_7_days', 'last_30_days', 'last_90_days', 'this_week', 'this_month', 'last_month', 'custom'];
		if (!in_array($filter_type, $valid_filters)) {
			$filter_type = 'all';
		}
		
		$now = time();
		$date_start = 0;
		$date_end = $now;
		
		// Calculate date range based on filter type
		switch($filter_type){
			case 'last_7_days':
				$date_start = $now - (7 * 24 * 60 * 60);
				break;
			case 'last_30_days':
				$date_start = $now - (30 * 24 * 60 * 60);
				break;
			case 'last_90_days':
				$date_start = $now - (90 * 24 * 60 * 60);
				break;
			case 'this_week':
				$day_of_week = date('w', $now);
				// Convert Sunday (0) to 7, then calculate days to subtract to get to Monday
				if ($day_of_week == 0) {
					$day_of_week = 7;
				}
				$date_start = $now - (($day_of_week - 1) * 24 * 60 * 60);
				$date_start = mktime(0, 0, 0, date('n', $date_start), date('j', $date_start), date('Y', $date_start));
				break;
			case 'this_month':
				$date_start = mktime(0, 0, 0, date('n', $now), 1, date('Y', $now));
				break;
			case 'last_month':
				// Get first day of last month
				$last_month = date('n', $now) - 1;
				$last_month_year = date('Y', $now);
				if ($last_month == 0) {
					$last_month = 12;
					$last_month_year = date('Y', $now) - 1;
				}
				$date_start = mktime(0, 0, 0, $last_month, 1, $last_month_year);
				// Get last day of last month
				$date_end = mktime(23, 59, 59, $last_month, date('t', mktime(0, 0, 0, $last_month, 1, $last_month_year)), $last_month_year);
				break;
			case 'custom':
				if(!empty($start_date) && !empty($end_date)){
					// Set start date to beginning of day (00:00:00)
					$date_start = strtotime($start_date . ' 00:00:00');
					// Set end date to end of day (23:59:59)
					$date_end = strtotime($end_date . ' 23:59:59');
					// Validate that dates were parsed correctly
					if($date_start === false || $date_end === false){
						// If dates are invalid, fall back to all time
						$date_start = 0;
						$date_end = $now;
					}
				} else {
					// If custom is selected but dates are empty, use all time
					$date_start = 0;
					$date_end = $now;
				}
				break;
			case 'all':
			default:
				$date_start = 0;
				$date_end = $now;
				break;
		}
		
		// Count total referrals (same date filter) for pagination
		$count_query = "SELECT COUNT(*) as total FROM tbl_marketer_referrals mr
		                WHERE mr.marketer_id = ? AND mr.created_at >= ? AND mr.created_at <= ?";
		$count_result = $this->sqlSelect($count_query, 'sii', $marketer_id, $date_start, $date_end);
		$total_referrals_count = ($count_result && $count_result->num_rows > 0) ? (int)$count_result->fetch_assoc()['total'] : 0;
		$total_pages = $total_referrals_count > 0 ? (int)ceil($total_referrals_count / $per_page) : 0;

		// Build query with date filtering and pagination
		$referrals_query = "SELECT mr.*, u.first_name, u.last_name, u.email, u.phone,
		                    (SELECT COUNT(*) FROM tbl_business WHERE user = mr.merchant_user_id AND created >= ? AND created <= ?) as business_count
		                    FROM tbl_marketer_referrals mr
		                    INNER JOIN tbl_user u ON mr.merchant_user_id = u.unique_id
		                    WHERE mr.marketer_id = ? AND mr.created_at >= ? AND mr.created_at <= ?
		                    ORDER BY mr.created_at DESC
		                    LIMIT ?, ?";
		
		$referrals_result = $this->sqlSelect($referrals_query, 'iisiiii', $date_start, $date_end, $marketer_id, $date_start, $date_end, $offset, $per_page);
		$referrals = array();
		if ($referrals_result && $referrals_result->num_rows > 0) {
			while ($row = $referrals_result->fetch_assoc()) {
				$referrals[] = $row;
			}
		}
		
		// Statistics: total_businesses and total_products are for full filtered set (all pages)
		$total_businesses_result = $this->sqlSelect(
			"SELECT SUM((SELECT COUNT(*) FROM tbl_business b WHERE b.user = mr.merchant_user_id AND b.created >= ? AND b.created <= ?)) as total FROM tbl_marketer_referrals mr WHERE mr.marketer_id = ? AND mr.created_at >= ? AND mr.created_at <= ?",
			'iisii', $date_start, $date_end, $marketer_id, $date_start, $date_end
		);
		$total_businesses = ($total_businesses_result && $total_businesses_result->num_rows > 0) ? (int)$total_businesses_result->fetch_assoc()['total'] : 0;
		
		// Get total products using prepared statement
		$products_query_prepared = $this->connect()->prepare("
		    SELECT COUNT(DISTINCT p.product) as count 
		    FROM tbl_product p
		    INNER JOIN tbl_marketer_referrals mr ON p.user = mr.merchant_user_id
		    WHERE mr.marketer_id = ? AND p.created >= ? AND p.created <= ?
		");
		if ($products_query_prepared) {
			$products_query_prepared->bind_param('sii', $marketer_id, $date_start, $date_end);
			$products_query_prepared->execute();
			$products_result = $products_query_prepared->get_result();
			$total_products = $products_result ? $products_result->fetch_assoc()['count'] : 0;
			$products_query_prepared->close();
		} else {
			$total_products = 0;
		}
		
		// Build referrals table HTML
		$referrals_html = '<div class="table-responsive">
			<table class="table table-bordered table-striped">
				<thead>
					<tr>
						<th>Merchant Name</th>
						<th>Email</th>
						<th>Phone</th>
						<th>Businesses</th>
						<th>Referred Date</th>
						<th>Creation Location</th>
					</tr>
				</thead>
				<tbody>';
		
		if (empty($referrals)) {
			$referrals_html .= '<tr><td colspan="6" class="text-center text-muted">No referrals found for the selected period.</td></tr>';
		} else {
			foreach ($referrals as $referral) {
				$referrals_html .= '<tr>
					<td>'.htmlspecialchars($referral['first_name'] . ' ' . $referral['last_name']).'</td>
					<td>'.htmlspecialchars($referral['email']).'</td>
					<td>'.htmlspecialchars($referral['phone']).'</td>
					<td><span class="badge badge-info">'.$referral['business_count'].'</span></td>
					<td>'.date('M d, Y', $referral['created_at']).'</td>
					<td>';
				
				if (!empty($referral['creation_latitude']) && !empty($referral['creation_longitude'])) {
					$referrals_html .= '<div class="location-info">';
					if (!empty($referral['creation_address'])) {
						$referrals_html .= '<small class="text-muted d-block">'.htmlspecialchars($referral['creation_address']).'</small>';
					}
					$referrals_html .= '<small class="text-muted d-block">'.number_format($referral['creation_latitude'], 6).', '.number_format($referral['creation_longitude'], 6).'</small>';
					if (!empty($referral['creation_location_timestamp'])) {
						$referrals_html .= '<small class="text-muted d-block"><i class="fa fa-clock-o"></i> '.date('M d, Y H:i', $referral['creation_location_timestamp']).'</small>';
					}
					$referrals_html .= '<a href="https://www.google.com/maps?q='.urlencode($referral['creation_latitude'].','.$referral['creation_longitude']).'" target="_blank" class="btn btn-xs btn-primary mt-1"><i class="fa fa-map-marker"></i> View on Map</a></div>';
				} else {
					$referrals_html .= '<span class="text-muted">Not available</span>';
				}
				$referrals_html .= '</td></tr>';
			}
		}
		
		$referrals_html .= '</tbody></table></div>';
		
		$showing_from = $total_referrals_count === 0 ? 0 : $offset + 1;
		$showing_to = min($offset + $per_page, $total_referrals_count);
		
		// Return JSON response (include pagination info for AJAX)
		return json_encode(array(
			'status' => 'success',
			'stats' => array(
				'total_referrals' => $total_referrals_count,
				'total_businesses' => $total_businesses,
				'total_products' => $total_products
			),
			'referrals_html' => $referrals_html,
			'referrals_count' => $total_referrals_count,
			'pagination' => array(
				'current_page' => $page,
				'total_pages' => $total_pages,
				'per_page' => $per_page,
				'showing_from' => $showing_from,
				'showing_to' => $showing_to,
				'total_count' => $total_referrals_count
			)
		));
	}

	// Get payment status for periods
	public function getMarketerPaymentStatus(){
		$marketer_id = $this->XSS($_POST['marketer_id']);
		$period_type = isset($_POST['period_type']) ? $this->XSS($_POST['period_type']) : 'month';
		
		// Get all businesses created by this marketer's referrals
		$businesses_query = "SELECT b.created, b.business, mr.marketer_id
		                     FROM tbl_business b
		                     INNER JOIN tbl_marketer_referrals mr ON b.user = mr.merchant_user_id
		                     WHERE mr.marketer_id = ?
		                     ORDER BY b.created DESC";
		$businesses_result = $this->sqlSelect($businesses_query, 's', $marketer_id);
		
		$periods = array();
		$now = time();
		
		if ($businesses_result && $businesses_result->num_rows > 0) {
			while ($row = $businesses_result->fetch_assoc()) {
				$created = $row['created'];
				
				if ($period_type == 'week') {
					// Group by week (Monday to Sunday)
					$day_of_week = date('w', $created);
					if ($day_of_week == 0) {
						$day_of_week = 7; // Sunday becomes 7
					}
					$week_start = $created - (($day_of_week - 1) * 24 * 60 * 60);
					$week_start = mktime(0, 0, 0, date('n', $week_start), date('j', $week_start), date('Y', $week_start));
					$week_end = $week_start + (6 * 24 * 60 * 60) + (23 * 60 * 60) + (59 * 60) + 59;
					$period_key = date('Y-W', $week_start);
					$period_label = date('M d', $week_start) . ' - ' . date('M d, Y', $week_end);
				} else {
					// Group by month
					$month_start = mktime(0, 0, 0, date('n', $created), 1, date('Y', $created));
					$month_end = mktime(23, 59, 59, date('n', $created), date('t', $created), date('Y', $created));
					$period_key = date('Y-m', $month_start);
					$period_label = date('F Y', $month_start);
					$week_start = $month_start;
					$week_end = $month_end;
				}
				
				if (!isset($periods[$period_key])) {
					$periods[$period_key] = array(
						'label' => $period_label,
						'start' => $week_start,
						'end' => $week_end,
						'businesses' => array(),
						'count' => 0
					);
				}
				$periods[$period_key]['businesses'][] = $row['business'];
				$periods[$period_key]['count']++;
			}
		}
		
		// Check payment status for each period
		foreach ($periods as $key => &$period) {
			$payment_check = $this->sqlSelect(
				"SELECT * FROM tbl_marketer_payments WHERE marketer_id = ? AND period_start = ? AND period_end = ?",
				'sii', $marketer_id, $period['start'], $period['end']
			);
			
			if ($payment_check && $payment_check->num_rows > 0) {
				$payment = $payment_check->fetch_assoc();
				$period['paid'] = true;
				$period['paid_at'] = $payment['paid_at'];
				$period['paid_by'] = $payment['paid_by'];
			} else {
				$period['paid'] = false;
			}
		}
		
		return json_encode(array('status' => 'success', 'periods' => array_values($periods)));
	}

	// Mark a period as paid
	public function markMarketerPeriodPaid(){
		$marketer_id = $this->XSS($_POST['marketer_id']);
		$period_start = isset($_POST['period_start']) ? (int)$_POST['period_start'] : 0;
		$period_end = isset($_POST['period_end']) ? (int)$_POST['period_end'] : 0;
		$period_type = isset($_POST['period_type']) ? $this->XSS($_POST['period_type']) : 'month';
		
		if (empty($marketer_id) || $period_start == 0 || $period_end == 0) {
			return json_encode(array('status' => 'error', 'msg' => 'Invalid parameters'));
		}
		
		// Check if already paid
		$existing = $this->sqlSelect(
			"SELECT * FROM tbl_marketer_payments WHERE marketer_id = ? AND period_start = ? AND period_end = ?",
			'sii', $marketer_id, $period_start, $period_end
		);
		
		if ($existing && $existing->num_rows > 0) {
			return json_encode(array('status' => 'error', 'msg' => 'This period has already been marked as paid'));
		}
		
		// Create payment record
		$payment_id = 'PAY-' . rand(11111111111, 99999999999);
		$paid_at = time();
		$paid_by = isset($_SESSION['admID']) ? $_SESSION['admID'] : 'system';
		
		$result = $this->sqlInsert(
			"INSERT INTO tbl_marketer_payments (payment_id, marketer_id, period_start, period_end, period_type, paid_at, paid_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
			'ssiisssi', $payment_id, $marketer_id, $period_start, $period_end, $period_type, $paid_at, $paid_by, $paid_at
		);
		
		if ($result !== -1) {
			return json_encode(array('status' => 'success', 'msg' => 'Period marked as paid successfully'));
		} else {
			return json_encode(array('status' => 'error', 'msg' => 'Failed to mark period as paid'));
		}
	}

	// Get unpaid periods
	public function getUnpaidPeriods(){
		$marketer_id = $this->XSS($_POST['marketer_id']);
		$period_type = isset($_POST['period_type']) ? $this->XSS($_POST['period_type']) : 'month';
		
		// Get payment status which includes all periods
		$status = json_decode($this->getMarketerPaymentStatus(), true);
		$unpaid = array();
		
		if ($status['status'] == 'success') {
			foreach ($status['periods'] as $period) {
				if (!$period['paid']) {
					$unpaid[] = $period;
				}
			}
		}
		
		return json_encode(array('status' => 'success', 'periods' => $unpaid));
	}

	public function sendBulkEmail(){
		$err = array();
		$filter_type = $this->XSS($_POST['filter_type']);
		$email_subject = $this->XSS($_POST['email_subject']);
		$email_message = $_POST['email_message']; // Don't XSS filter HTML content
		
		// Validate inputs
		if (empty($filter_type)) {$err["error"][] = "Filter type is required.";}
		if (empty($email_subject)) {$err["error"][] = "Email subject is required.";}
		if (empty($email_message)) {$err["error"][] = "Email message is required.";}
		
		if (count($err) > 0) {
			return $err;
		}
		
		// Build query based on filter
		$whereClause = "";
		if ($filter_type == 'business') {
			$whereClause = "WHERE acc_type='business' AND email IS NOT NULL AND email != ''";
		} else if ($filter_type == 'user') {
			$whereClause = "WHERE acc_type='user' AND email IS NOT NULL AND email != ''";
		} else if ($filter_type == 'marketer') {
			$whereClause = "WHERE acc_type='marketer' AND email IS NOT NULL AND email != ''";
		} else {
			$whereClause = "WHERE email IS NOT NULL AND email != ''";
		}
		
		// Get users
		$sql = $this->sqlSelect("SELECT unique_id, first_name, last_name, email FROM tbl_user " . $whereClause);
		
		if (!$sql || $sql->num_rows == 0) {
			return array('status'=>'error', 'msg'=>'No users found matching the selected filter.');
		}
		
		$users = array();
		while ($row = $sql->fetch_assoc()) {
			$users[] = $row;
		}
		
		// Send emails
		$success_count = 0;
		$failed_count = 0;
		
		foreach ($users as $user) {
			// Personalize message
			$personalized_message = str_replace('{first_name}', $user['first_name'], $email_message);
			$personalized_message = str_replace('{last_name}', $user['last_name'], $personalized_message);
			$personalized_message = str_replace('{email}', $user['email'], $personalized_message);
			
			$toName = $user['first_name'] . ' ' . $user['last_name'];
			$result = $this->sendEmail($user['email'], $toName, $email_subject, $personalized_message);
			
			if ($result) {
				$success_count++;
			} else {
				$failed_count++;
			}
			
			// Small delay to avoid overwhelming the mail server
			usleep(100000); // 0.1 second delay
		}
		
		if ($success_count > 0) {
			return array(
				'status'=>'success',
				'msg'=>"Email sent successfully to {$success_count} users" . ($failed_count > 0 ? ". {$failed_count} emails failed to send." : ".")
			);
		} else {
			return array('status'=>'error', 'msg'=>'Failed to send emails to all recipients.');
		}
	}

	public function exportUsers(){
		$filter_type = $this->XSS($_POST['export_filter']);
		$format = $this->XSS($_POST['export_format']);
		
		// Build query based on filter
		$whereClause = "";
		if ($filter_type == 'business') {
			$whereClause = "WHERE acc_type='business'";
		} else if ($filter_type == 'user') {
			$whereClause = "WHERE acc_type='user'";
		} else if ($filter_type == 'marketer') {
			$whereClause = "WHERE acc_type='marketer'";
		} else {
			$whereClause = "";
		}
		
		// Get users and store in array (to avoid re-querying)
		$sql = $this->sqlSelect("SELECT unique_id, first_name, last_name, other_names, email, phone, acc_type, account_status, date_created FROM tbl_user " . $whereClause . " ORDER BY date_created DESC");
		
		if (!$sql || $sql->num_rows == 0) {
			header('Content-Type: application/json');
			echo json_encode(array('status'=>'error', 'msg'=>'No users found matching the selected filter.'));
			exit;
		}
		
		// Store all rows in array
		$users = array();
		while ($row = $sql->fetch_assoc()) {
			$users[] = $row;
		}
		
		if ($format == 'csv') {
			// CSV Export
			$filename = 'users_export_' . $filter_type . '_' . date('Y-m-d_His') . '.csv';
			
			header('Content-Type: text/csv; charset=utf-8');
			header('Content-Disposition: attachment; filename="' . $filename . '"');
			header('Pragma: no-cache');
			header('Expires: 0');
			
			// Output BOM for UTF-8
			echo "\xEF\xBB\xBF";
			
			// Open output stream
			$output = fopen('php://output', 'w');
			
			// Add headers
			fputcsv($output, array('Unique ID', 'First Name', 'Last Name', 'Other Names', 'Email', 'Phone', 'Account Type', 'Account Status', 'Date Created'));
			
			// Add data rows
			foreach ($users as $row) {
				$status_text = '';
				if ($row['account_status'] == 0) {
					$status_text = 'Pending';
				} else if ($row['account_status'] == 1) {
					$status_text = 'Active';
				} else {
					$status_text = 'Disabled';
				}
				
				fputcsv($output, array(
					$row['unique_id'],
					$row['first_name'],
					$row['last_name'],
					$row['other_names'] ? $row['other_names'] : '',
					$row['email'],
					$row['phone'] ? $row['phone'] : '',
					ucfirst($row['acc_type']),
					$status_text,
					date('Y-m-d H:i:s', $row['date_created'])
				));
			}
			
			fclose($output);
			exit;
			
		} else if ($format == 'xlsx') {
			// Excel Export using simple CSV (XLSX requires PhpSpreadsheet library)
			// For now, we'll use CSV format but with .xlsx extension
			// In production, you should install PhpSpreadsheet: composer require phpoffice/phpspreadsheet
			
			$filename = 'users_export_' . $filter_type . '_' . date('Y-m-d_His') . '.xlsx';
			
			// Since we don't have PhpSpreadsheet, we'll output as CSV but suggest installing the library
			// For proper XLSX, uncomment and install PhpSpreadsheet
			
			// For now, output as CSV (can be opened in Excel)
			header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
			header('Content-Disposition: attachment; filename="' . $filename . '"');
			header('Pragma: no-cache');
			header('Expires: 0');
			
			// Output BOM for UTF-8
			echo "\xEF\xBB\xBF";
			
			// Open output stream
			$output = fopen('php://output', 'w');
			
			// Add headers
			fputcsv($output, array('Unique ID', 'First Name', 'Last Name', 'Other Names', 'Email', 'Phone', 'Account Type', 'Account Status', 'Date Created'));
			
			// Add data rows
			foreach ($users as $row) {
				$status_text = '';
				if ($row['account_status'] == 0) {
					$status_text = 'Pending';
				} else if ($row['account_status'] == 1) {
					$status_text = 'Active';
				} else {
					$status_text = 'Disabled';
				}
				
				fputcsv($output, array(
					$row['unique_id'],
					$row['first_name'],
					$row['last_name'],
					$row['other_names'] ? $row['other_names'] : '',
					$row['email'],
					$row['phone'] ? $row['phone'] : '',
					ucfirst($row['acc_type']),
					$status_text,
					date('Y-m-d H:i:s', $row['date_created'])
				));
			}
			
			fclose($output);
			exit;
		} else {
			header('Content-Type: application/json');
			echo json_encode(array('status'=>'error', 'msg'=>'Invalid export format.'));
			exit;
		}
	}

	public function getAdverts(){
		// List all adverts for admin panel
		$adverts = $this->getData('table','tbl_adverts ORDER BY display_order ASC, created_at DESC',false,false);
		$advertArray = array();
		if ($adverts !== false) {
			foreach($adverts as $advert) {
				// Ensure image_url doesn't have leading slash
				$img_url = ltrim($advert['image_url'], '/');
				$advertItem = array(
					'id' => $advert['id'],
					'unique_id' => $advert['unique_id'],
					'image_url' => $img_url,
					'image_url_full' => $this->site_user_url.'/asset/img/adverts/'.$img_url,
					'title' => $advert['title'],
					'description' => $advert['description'],
					'button_text' => $advert['button_text'],
					'action_type' => $advert['action_type'],
					'action_value' => $advert['action_value'],
					'display_order' => (int)$advert['display_order'],
					'is_active' => (int)$advert['is_active'],
					'duration' => (int)$advert['duration'],
					'starts_at' => $advert['starts_at'],
					'expires_at' => $advert['expires_at'],
					'created_at' => $advert['created_at'],
					'updated_at' => $advert['updated_at']
				);
				array_push($advertArray, $advertItem);
			}
		}
		return array('success' => true, 'adverts' => $advertArray);
	}

	public function createAdvert(){
		$err = array();
		$unique_id = 'ADV-'.rand(11111111111,99999999999);
		$image_url = isset($_POST['image_url']) ? $this->XSS($_POST['image_url']) : '';
		// Remove any leading slashes from image_url
		$image_url = ltrim($image_url, '/');
		$title = isset($_POST['title']) ? $this->XSS($_POST['title']) : null;
		$description = isset($_POST['description']) ? $this->XSS($_POST['description']) : null;
		$button_text = isset($_POST['button_text']) ? $this->XSS($_POST['button_text']) : null;
		$action_type = isset($_POST['action_type']) ? $this->XSS($_POST['action_type']) : '';
		$action_value = isset($_POST['action_value']) ? $_POST['action_value'] : '';
		$display_order = isset($_POST['display_order']) ? (int)$_POST['display_order'] : 0;
		$is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
		$duration = isset($_POST['duration']) ? (int)$_POST['duration'] : 3000;
		$starts_at = isset($_POST['starts_at']) && !empty($_POST['starts_at']) ? strtotime($_POST['starts_at']) : null;
		$expires_at = isset($_POST['expires_at']) && !empty($_POST['expires_at']) ? strtotime($_POST['expires_at']) : null;
		$created_at = time();
		$updated_at = time();
		
		// Validate required fields
		if (empty($image_url)) {
			$err["error"][] = "Image URL is required.";
		}
		if (empty($action_type)) {
			$err["error"][] = "Action type is required.";
		}
		if (empty($action_value)) {
			$err["error"][] = "Action value is required.";
		}
		
		if($starts_at === false) $starts_at = null;
		if($expires_at === false) $expires_at = null;
		
		if (count($err) > 0) {
			return $err;
		}
		
		$sql = $this->sqlInsert("INSERT INTO tbl_adverts (unique_id, image_url, title, description, button_text, action_type, action_value, display_order, is_active, duration, starts_at, expires_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
			'sssssssiiiiiii', $unique_id, $image_url, $title, $description, $button_text, $action_type, $action_value, $display_order, $is_active, $duration, $starts_at, $expires_at, $created_at, $updated_at);
		
		if($sql !== -1){
			return array('success'=>array('Advert created successfully'));
		} else {
			return array('error'=>array('Failed to create advert'));
		}
	}

	public function updateAdvert(){
		$err = array();
		$unique_id = isset($_POST['unique_id']) ? $this->XSS($_POST['unique_id']) : '';
		$image_url = isset($_POST['image_url']) ? $this->XSS($_POST['image_url']) : '';
		// Remove any leading slashes from image_url
		$image_url = ltrim($image_url, '/');
		$title = isset($_POST['title']) ? $this->XSS($_POST['title']) : null;
		$description = isset($_POST['description']) ? $this->XSS($_POST['description']) : null;
		$button_text = isset($_POST['button_text']) ? $this->XSS($_POST['button_text']) : null;
		$action_type = isset($_POST['action_type']) ? $this->XSS($_POST['action_type']) : '';
		$action_value = isset($_POST['action_value']) ? $_POST['action_value'] : '';
		$display_order = isset($_POST['display_order']) ? (int)$_POST['display_order'] : 0;
		$is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
		$duration = isset($_POST['duration']) ? (int)$_POST['duration'] : 3000;
		$starts_at = isset($_POST['starts_at']) && !empty($_POST['starts_at']) ? strtotime($_POST['starts_at']) : null;
		$expires_at = isset($_POST['expires_at']) && !empty($_POST['expires_at']) ? strtotime($_POST['expires_at']) : null;
		$updated_at = time();
		
		// Validate required fields
		if (strlen($unique_id) < 5) {
			$err["error"][] = "Invalid advert ID.";
		}
		if (empty($image_url)) {
			$err["error"][] = "Image URL is required.";
		}
		if (empty($action_type)) {
			$err["error"][] = "Action type is required.";
		}
		if (empty($action_value)) {
			$err["error"][] = "Action value is required.";
		}
		
		if($starts_at === false) $starts_at = null;
		if($expires_at === false) $expires_at = null;
		
		if (count($err) > 0) {
			return $err;
		}
		
		$sql = $this->sqlUpdate("UPDATE tbl_adverts SET image_url=?, title=?, description=?, button_text=?, action_type=?, action_value=?, display_order=?, is_active=?, duration=?, starts_at=?, expires_at=?, updated_at=? WHERE unique_id=?", 
			'sssssssiiiiis', $image_url, $title, $description, $button_text, $action_type, $action_value, $display_order, $is_active, $duration, $starts_at, $expires_at, $updated_at, $unique_id);
		
		if($sql){
			return array('success'=>array('Advert updated successfully'));
		} else {
			return array('error'=>array('Failed to update advert'));
		}
	}

	public function deleteAdvert(){
		$err = array();
		$unique_id = $this->XSS($_POST['unique_id']);
		
		if (strlen($unique_id) < 5) {
			$err["error"][] = "Invalid advert ID.";
		}
		
		if (count($err) > 0) {
			return $err;
		}
		
		// Get advert data to delete image file
		$advert = $this->getData(false, 'tbl_adverts', 'unique_id', $unique_id);
		if($advert !== false && !empty($advert['image_url'])){
			// Path relative to project/assets/php/User.php
			$image_path = '../../../asset/img/adverts/'.$advert['image_url'];
			if(file_exists($image_path)){
				@unlink($image_path);
			}
		}
		
		// Delete advert from database using prepared statement
		$sql = $this->sqlUpdate("DELETE FROM tbl_adverts WHERE unique_id=?", 's', $unique_id);
		
		if ($sql) {
			return array('success'=>array('Advert deleted successfully'));
		} else {
			return array('error'=>array('Failed to delete advert'));
		}
	}

	public function reorderAdverts(){
		$err = array();
		$orders = isset($_POST['orders']) ? json_decode($_POST['orders'], true) : null;
		
		if (!is_array($orders)) {
			$err["error"][] = "Invalid order data.";
		}
		
		if (count($err) > 0) {
			return $err;
		}
		
		// Update display order
		foreach($orders as $order){
			$unique_id = $this->XSS($order['unique_id']);
			$display_order = (int)$order['display_order'];
			$this->sqlUpdate("UPDATE tbl_adverts SET display_order=?, updated_at=? WHERE unique_id=?", 'iis', $display_order, time(), $unique_id);
		}
		
		return array('success'=>array('Order updated successfully'));
	}

	public function uploadAdvertImage(){
		$err = array();
		
		if(!isset($_FILES['image']) || $_FILES['image']['error'] != 0){
			$err["error"][] = "No file uploaded or upload error.";
		}
		
		if (count($err) > 0) {
			return $err;
		}
		
		$allowed = array('jpg', 'jpeg', 'png', 'gif', 'webp');
		$filename = $_FILES['image']['name'];
		$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
		
		if(!in_array($ext, $allowed)){
			return array('error'=>array('Invalid file type. Allowed: jpg, jpeg, png, gif, webp'));
		}
		
		$new_filename = 'advert_'.time().'_'.rand(1000,9999).'.'.$ext;
		// Path relative to project/assets/php/User.php
		$upload_path = '../../../asset/img/adverts/'.$new_filename;
		
		// Create directory if it doesn't exist
		$upload_dir = '../../../asset/img/adverts/';
		if(!is_dir($upload_dir)){
			mkdir($upload_dir, 0755, true);
		}
		
		if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)){
			return array('success'=>array('Image uploaded successfully'), 'filename' => $new_filename, 'url' => $this->site_user_url.'/asset/img/adverts/'.$new_filename);
		} else {
			return array('error'=>array('Failed to upload image'));
		}
	}

	}

	$authed = new User;

	if (isset($_REQUEST["action"])) {
		if(isset($_POST['csrf_token']) && $authed->validateToken($_POST['csrf_token'])){

		if($_REQUEST["action"]=="newSub"){echo json_encode($authed->newCategory());}
		if($_REQUEST["action"]=="getCategory"){echo $authed->getCategory();}
		if($_REQUEST["action"]=="updateCategory"){echo json_encode($authed->updateCategory());}
		if($_REQUEST["action"]=="deleteCategory"){echo json_encode($authed->deleteCategory());}
		if($_REQUEST["action"]=="update"){echo json_encode($authed->Update());}
		if($_REQUEST["action"]=="update3"){echo json_encode($authed->Update3());}
		if($_REQUEST["action"]=="regADM"){echo json_encode($authed->createAdm());}
		if($_REQUEST["action"]=="getItems"){echo $authed->getItems();}
		if($_REQUEST["action"]=="getBusiness"){echo $authed->getBusiness();}
		if($_REQUEST["action"]=="getMembers"){echo $authed->getMembers();}
		if($_REQUEST["action"]=="AccChange"){echo json_encode($authed->AccChange());}
		if($_REQUEST["action"]=="PassChange"){echo json_encode($authed->PassChange());}
		if($_REQUEST["action"]=="open-chat"){echo json_encode($authed->openChat());}
		if($_REQUEST["action"]=="support-chat"){echo json_encode($authed->chatSupport());}
		if($_REQUEST["action"]=="update-email"){echo json_encode($authed->updateEmail());}
		if($_REQUEST["action"]=="update-password"){echo json_encode($authed->updatePassword());}
		if($_REQUEST["action"]=="update-profile"){echo json_encode($authed->updateProfile());}
		if($_REQUEST["action"]=="addVersion"){echo json_encode($authed->addVersion());}
		if($_REQUEST["action"]=="editVersion"){echo json_encode($authed->editVersion());}
		if($_REQUEST["action"]=="deleteVersion"){echo json_encode($authed->deleteVersion());}
		if($_REQUEST["action"]=="getVersions"){echo $authed->getVersions();}
		if($_REQUEST["action"]=="createMarketer"){echo json_encode($authed->createMarketer());}
		if($_REQUEST["action"]=="getMarketers"){echo $authed->getMarketers();}
		if($_REQUEST["action"]=="getMarketerReferralsFiltered"){echo $authed->getMarketerReferralsFiltered();}
		if($_REQUEST["action"]=="getMarketerPaymentStatus"){echo $authed->getMarketerPaymentStatus();}
		if($_REQUEST["action"]=="markPeriodPaid"){echo $authed->markMarketerPeriodPaid();}
		if($_REQUEST["action"]=="getUnpaidPeriods"){echo $authed->getUnpaidPeriods();}
		if($_REQUEST["action"]=="sendBulkEmail"){echo json_encode($authed->sendBulkEmail());}
		if($_REQUEST["action"]=="exportUsers"){$authed->exportUsers();}
		if($_REQUEST["action"]=="getAdverts"){echo json_encode($authed->getAdverts());}
		if($_REQUEST["action"]=="createAdvert"){echo json_encode($authed->createAdvert());}
		if($_REQUEST["action"]=="updateAdvert"){echo json_encode($authed->updateAdvert());}
		if($_REQUEST["action"]=="deleteAdvert"){echo json_encode($authed->deleteAdvert());}
		if($_REQUEST["action"]=="reorderAdverts"){echo json_encode($authed->reorderAdverts());}
		if($_REQUEST["action"]=="uploadAdvertImage"){echo json_encode($authed->uploadAdvertImage());}
		$verificationActions = array(
			'getVerificationConfig',
			'saveVerificationConfig',
			'saveVerificationField',
			'deleteVerificationField',
			'listVerificationRequests',
			'getVerificationRequestDetail',
			'approveVerificationRequest',
			'rejectVerificationRequest',
			'revokeBusinessVerification',
		);
		if (in_array($_REQUEST['action'], $verificationActions, true)) {
			try {
				$method = $_REQUEST['action'];
				echo json_encode($authed->$method());
			} catch (Throwable $e) {
				echo json_encode(array('status' => 'error', 'msg' => $e->getMessage()));
			}
		}

		}else {
			echo json_encode(array("status"=>"error","msg"=>"Invalid Request"));
		}
	}

?>