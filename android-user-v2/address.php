<?php
require_once __DIR__ . '/api_bootstrap.php';

if($_SERVER['REQUEST_METHOD'] == "POST"){
	if($_POST['type'] == "load"){
		$user_id = $auth->XSS($_POST['user_id']);
	   $AddrArr = array();

		$sql = $auth->getData("table","tbl_address where user='$user_id' and status!=2");if($sql){foreach($sql as $addr){
			$res = array("addr_id"=>$addr['id'], "info"=>$addr['info'], "details"=>$addr['address'], "lga"=>$addr['lga'], "state"=>$addr['state']);
			array_push($AddrArr, $res);
		}}


	    echo json_encode(array("address"=>$AddrArr));
	    exit();
	}

	if($_POST['type'] == "address"){
		$id = $auth->XSS($_POST["addressID"]);
		$user_id = $auth->XSS($_POST["user_id"]);
		$state = $auth->XSS($_POST["state"]);
		$lga = $auth->XSS($_POST["city"]);
		$address = $auth->XSS($_POST["details"]);
		$info = $auth->XSS($_POST["info"]);
		$address = str_replace(':','.',$address);
		$address = str_replace(';','.',$address);
		if(!preg_match("/^[a-zA-Z0-9:;., -]*$/",$address) || strlen($address)<10){
			$AddrArr = array("error"=>true,"msg"=>"Address too short or has invalid characters");
			echo json_encode($AddrArr);
			exit();
		}else {
			if($auth->XSS($_POST['addr_type']) == "update"){
				$msg = "Address has been updated";
				$sql = $auth->sqlUpdate("UPDATE tbl_address SET state=?,lga=?,address=?,info=? WHERE id=? AND user=?", 'ssssss', $state,$lga,$address,$info,$id,$user_id);
			}else{
				$msg = "New address was successfully added";
				$sql = $auth->sqlInsert('INSERT INTO tbl_address VALUES (NULL,?,?,?,?,?,0)', 'sssss', $user_id,$state,$lga,$address,$info);
			}
			if ($sql !== -1) {
	   			$AddrArr = array('error'=>false,"msg"=>$msg);
	   		} else {
	   			$AddrArr = array('error'=>true,"msg"=>'Failed to add new address');
	   		}
		}

		echo json_encode($AddrArr);
		exit();
	}

	if($_POST['type'] == "delete"){
		$id = $auth->XSS($_POST["address_id"]);
   		$sql = $auth->sqlUpdate("UPDATE tbl_address SET status=2 WHERE id=?", 's', $id);
		if ($sql) {
			$AddrArr = array('error'=>false, "msg"=>'Address deleted successfully');
		} else {
			$AddrArr = array('error'=>true, "msg"=>"Failed to delete address");
		}

		echo json_encode($AddrArr);
		exit();
	}
}
