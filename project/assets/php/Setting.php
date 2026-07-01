<?php
	require_once('Templates.php');

	class Setting extends Templates {
		
		public $site_name = "Mubbi Administrator";
		public $site_url = 'https://mubbi.com.ng/Project';
		public $site_user_url = 'https://mubbi.com.ng';
		public $site_aff_url = 'https://mubbi.com.ng/affiliate';
		public $user_tb = 'tbl_users';
		public $owner_tb = 'tbl_project_owners';
		public $ref_tb = 'tbl_affiliate';
		public $cat_tb = 'tbl_category';
		public $sub_tb = 'tbl_sub_category';
		public $shop_tb = 'tbl_shop';
		public $set_tb = 'tbl_settings';
		public $bal_tb = 'tbl_balance';
		
		public function site_name(){
			return $this->site_name;
		}

		public function site_url(){
			return $this->site_url;
		}

		public function generate_url($url=''){
			if (empty($url) || $url == "") {
				return $this->site_url();
			} else {
				return $this->site_url().'/'.$url;
			}
		}

		public function file_url($url=''){
			if (empty($url) || $url == "") {
				return $this->site_url();
			} else {
				return $this->site_url().'/'.$url.'?v=4';
			}
		}

		public function site_icon(){
			return $this->site_url().'/assets/images/default/favicon.png';
		}

		public function site_logo(){
			return $this->site_url().'/assets/images/default/logo.png';
		}

		public function get_image($dir, $img){
			if ($dir !== false) {
				return $this->site_url().'/assets/images/'.$dir.'/'.$img;
			} else {
				return $this->site_url().'/assets/images/'.$img;
			}
		}

		public function get_user_image($dir, $img){
			if ($dir !== false) {
				return $this->site_user_url.'/asset/img/'.$dir.'/'.$img;
			} else {
				return $this->site_user_url.'/asset/img/'.$img;
			}
		}

		public function get_aff_image($dir, $img){
			if ($dir !== false) {
				return $this->site_aff_url.'/assets/images/'.$dir.'/'.$img;
			} else {
				return $this->site_aff_url.'/assets/images/'.$img;
			}
		}

		public function getDate($tm,$format) {
			if ($format == 'unix') {
				return date('M jS, Y', $tm);
				exit();
			}
			return date('M jS Y', strtotime($tm));
		}

		public function getTime($tm,$format) {
			if ($format == 'unix') {
				return date('g:i A', $tm);
				exit();
			}
			return date('g:i A', strtotime($tm));
		}

		public function getDateTime($tm,$format) {
			if ($format == 'unix') {
				return date('M j, Y, g:i A', $tm);
				exit();
			}
			return date('M j, Y, g:i A', strtotime($tm));
		}

		public function userData(){
			$sql = $this->sqlSelect('SELECT * FROM tbl_admin_owners WHERE owner_id=?', 's', $_SESSION['admID']);
			if ($sql && $sql->num_rows === 1) {
				return $sql->fetch_assoc();
			} else {
				return false;
			}
		}

		public function getData($data,$tb,$col,$id){
			if ($data == false) {
				$sql = $this->connect()->query("SELECT * FROM $tb WHERE $col='$id'");
				if ($sql && $sql->num_rows > 0) {
					return $sql->fetch_assoc();
				}
			}else if ($data == 'tableAll') {
				$sql = $this->connect()->query("SELECT * FROM $tb");
				if ($sql && $sql->num_rows > 0) {
					return $sql->fetch_assoc();
				}
			} else if($data == 'table') {
				$sql = $this->connect()->query("SELECT * FROM $tb");
				if ($sql && $sql->num_rows > 0) {
					$all = array();
				    while ($row = $sql->fetch_assoc()) {
	        			$all[] = $row;
	        		}
					return $all;
				}
			} else {
				$sql = $this->connect()->query("SELECT $data FROM $tb WHERE $col='$id'");
				if ($sql && $sql->num_rows > 0) {
					$row = $sql->fetch_assoc();
					return $row[$data];
				}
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
		
		public function timeAgo($time){
		    $time_difference = time() - $time;

		    if( $time_difference < 1 ) { return 'less than 1 second ago'; }
		    $condition = array( 12 * 30 * 24 * 60 * 60 =>  'year',
		                30 * 24 * 60 * 60       =>  'month',
		                24 * 60 * 60            =>  'day',
		                60 * 60                 =>  'hour',
		                60                      =>  'minute',
		                1                       =>  'second'
		    );

		    foreach( $condition as $secs => $str )
		    {
		        $d = $time_difference / $secs;

		        if( $d >= 1 )
		        {
		            $t = round( $d );
		            return $t . ' ' . $str . ( $t > 1 ? 's' : '' ) . ' ago';
		        }
		    }
		}
		
	}

	$setting = new Setting;
?>