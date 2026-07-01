<?php
require_once '../asset/php/Auth.php';
require_once '../asset/php/FirebaseNotification.php';
if($_SERVER['REQUEST_METHOD'] == "POST"){
	//LOGIN ARRAY
	if($_POST['type'] == "chat_list"){
		$chatArr = array();
		$user_id = $auth->XSS($_POST['user_id']);
        $customers = $auth->getData("table", "tbl_chat WHERE user='$user_id' AND status=1");
        if ($customers !== false) {
			foreach ($customers as $chat) {
				$biz = $auth->getData(false,'tbl_business',array('business'=>$chat["business"]));
				$last_seen = $auth->getData('last_seen','tbl_user',array('unique_id'=>$biz["user"]));

				$stt = 'online';
				if (time() - $last_seen > 600) {
					$stt = 'busy';
				} else if (time() - $last_seen > 300) {
					$stt = 'away';
				}

				$res = array("bizName"=>$biz['name'], "timeSent"=>$auth->timeAgo($last_seen), "unread"=> (isset($chat['b_read']) && (int)$chat['b_read'] === 1 ? 0 : 1), "online"=>$stt, "chatID"=>$chat["id"], "bizImg"=>$setting->generate_url('asset/img/business/'.$auth->getData('logo','tbl_business',array('business'=>$biz["business"]))));
				array_push($chatArr, $res);
        	}
        }

        echo json_encode(array("chats"=>$chatArr));
        exit();
	}
	if($_POST['type'] == "dispute_list"){
		$chatArr = array();
		$user_id = $auth->XSS($_POST['user_id']);
        $customers = $auth->getData("table", "tbl_dispute WHERE user='$user_id' AND status=1");
        if ($customers !== false) {
			foreach ($customers as $chat) {
				$biz = $auth->getData(false,'tbl_business',array('business'=>$chat["business"]));
				$last_seen = $auth->getData('last_seen','tbl_user',array('unique_id'=>$biz["user"]));

				$stt = 'online';
				if (time() - $last_seen > 600) {
					$stt = 'busy';
				} else if (time() - $last_seen > 300) {
					$stt = 'away';
				}

				$res = array("bizName"=>$biz['name'], "timeSent"=>$auth->timeAgo($last_seen), "unread"=> (isset($chat['b_read']) && (int)$chat['b_read'] === 1 ? 0 : 1), "online"=>$stt, "chatID"=>$chat["id"], "bizImg"=>$setting->generate_url('asset/img/business/'.$auth->getData('logo','tbl_business',array('business'=>$biz["business"]))));
				array_push($chatArr, $res);
        	}
        }

        echo json_encode(array("chats"=>$chatArr));
        exit();
	}
	if($_POST['type'] == "open_dispute"){
		$chatArr = array();
		$user_id = $auth->XSS($_POST['user_id']);
		$user = $auth->getData(false,"tbl_user",array("unique_id"=>$user_id));
        $order_id = 'OID-'.$auth->XSS($_POST['order_id']);
        $reason = $auth->XSS($_POST['reason']);

        $order = $auth->getData(false,"tbl_order",array("order_id"=>$order_id));
        $shop = $auth->getData(false,"tbl_shop",array("shop"=>$order['shop']));
        $biz = $auth->getData(false,"tbl_business",array("business"=>$shop['business']));

        $msgarr = array();
        $bizid = $shop['business'];
        $chatid = false;
        $msg = "The Customer: ".$user['first_name']." opened a dispute for this order with ID: ".str_replace('OID-','',$order_id)." and reason: ".$reason;
        $id = 'DID-'.str_shuffle(rand(11111111111,99999999999));
        
        $check_chat = $auth->sqlSelect('SELECT chat from tbl_dispute WHERE user=? AND business=?','ss',$user_id,$bizid);
        if ($check_chat && $check_chat->num_rows < 1) {
            $msgarr[time()] = array("from"=>"user","message"=>$msg);
            $message = json_encode($msgarr);
        } else {
        	$chatid = $check_chat->fetch_assoc()["chat"];
            $msg_data = json_decode($auth->getData('message','tbl_dispute',array('chat'=>$chatid)),true);
            $msg_data[time()] = array("from"=>"user","message"=>$msg);
            $message = json_encode($msg_data);
        }
        $sql_update = $auth->sqlUpdate("UPDATE tbl_order set status=? where order_id=?","ss",4,$order_id);
        if($sql_update !== -1){
            $sql = $auth->sqlInsert('INSERT INTO tbl_dispute(chat,user,business,order_id,message,created,updated) VALUES(?,?,?,?,?,?,?)', 'sssssss', $id,$user_id,$bizid,$order_id,$message,time(),time());
            
        	if ($sql !== -1) {
        		$disputeArr = array('error'=>false,"msg"=>"Message sent successfully","chatid"=>$auth->getData("id","tbl_dispute",array("chat"=>$id)));
        	} else {
        		$auth->sqlUpdate("UPDATE tbl_order set status=? where order_id=?","ss",3,$order_id);
        		$disputeArr = array('error'=>true,"msg"=>"Message failed to send");
        	}
        }else{
        	$disputeArr = array('error'=>true,"msg"=>"Message failed to send");
        }

        echo json_encode($disputeArr);
        exit();
	}

	if($_POST['type'] == "openChat"){
		$user_id = $_POST['user_id'];
		$msgarr = array();
		$biz = $auth->getData(false,"tbl_business",array("business"=>$auth->XSS($_POST["biz_id"])));
		$bizid = $biz['business'];
		$chatid = false;
		$msg = $auth->XSS($_POST["msg"]);
		$id = 'CID-'.str_shuffle(rand(11111111111,99999999999));
		
		$check_chat = $auth->sqlSelect('SELECT chat from tbl_chat WHERE user=? AND business=?','ss',$user_id,$bizid);
		if ($check_chat && $check_chat->num_rows < 1) {
		    $msgarr[time()] = array("from"=>"user","message"=>$msg);
		    $message = json_encode($msgarr);
		} else {
			$chatid = $check_chat->fetch_assoc()["chat"];
		    $msg_data = json_decode($auth->getData('message','tbl_chat',array('chat'=>$chatid)),true);
		    $msg_data[time()] = array("from"=>"user","message"=>$msg);
		    $message = json_encode($msg_data);
		}
	    if ($chatid !== false) {
	   		$sql = $auth->sqlUpdate("UPDATE tbl_chat SET message=?,updated=? WHERE chat=?", 'sss', $message,time(),$chatid);
	    } else {
	    	$sql = $auth->sqlInsert('INSERT INTO tbl_chat(chat,user,business,message,created,updated) VALUES(?,?,?,?,?,?)', 'ssssss', $id,$user_id,$bizid,$message,time(),time());
	    }
		if ($sql !== -1) {
			$numericChatId = ($chatid !== false) ? $auth->getData('id','tbl_chat',array('chat'=>$chatid)) : $sql;
			$merchantUserId = $biz['user'];
			$buyer = $auth->getData(false,'tbl_user',array('unique_id'=>$user_id));
			$senderName = trim(($buyer['first_name']??'').' '.($buyer['last_name']??'')) ?: 'A customer';
			try {
				$fcm = new FirebaseNotification();
				$fcm->notifyChatMessage($merchantUserId, $senderName, $msg, array('chat_id'=>(string)$numericChatId,'chat_type'=>'chat','user_name'=>$senderName), 'android_merchant');
			} catch (Exception $e) { /* ignore FCM errors */ }
			echo json_encode(array('error'=>false, "msg"=>"Message sent successfully","chat_id"=>$chatid));
			exit();
		} else {
			echo json_encode(array('error'=>true, "msg"=>'Message failed to send'));
			exit();
		}
	}
	if($_POST['type'] == "chat_msg"){
		$chatArr = array();
		$_chatid = $_POST['chat_id'];
		$_bid = $auth->getData("business",'tbl_chat',array('id'=>$_chatid));
		$_uid = $auth->getData("user",'tbl_business',array('business'=>$_bid));
		$msg = $auth->getData('message','tbl_chat',array('id'=>$_chatid));

		if(time() - $auth->getData('last_seen','tbl_user',array('unique_id'=>$_uid)) > 600) {
			$status = 'Offline';
		} else if(time() - $auth->getData('last_seen','tbl_user',array('unique_id'=>$_uid)) > 300) {
			$status = 'Away';
		} else {
			$status = 'Online';
		}
		if ($msg !== false) {
			$msgs = json_decode($msg,true);
			foreach ($msgs as $when => $msg) {
				if ($msg["from"] == 'business') {
					$time = $auth->getDateTime($when,'unix');
					$msg = $auth->XSS($msg["message"]);
					$type = false;
				} else {
					$time = $auth->getDateTime($when,'unix');
					$msg = $auth->XSS($msg["message"]);
					$type = true;
				}
				$get = array("time"=>$time,"msg"=>$msg,"type"=>$type);
				array_push($chatArr,$get);
			}
		}
		echo json_encode(array("chats"=>$chatArr));
		exit();
	}
	if($_POST['type'] == "send-msg"){
		$msgarr = array();
		$id = $_POST['chat_id'];
		$msg = $auth->XSS($_POST["msg"]);

		$check_chat = $auth->sqlSelect('SELECT chat from tbl_chat WHERE id=?','s',$id);
		if ($check_chat && $check_chat->num_rows > 0) {
			$chatid = $check_chat->fetch_assoc()["chat"];
		    $msg_data = json_decode($auth->getData('message','tbl_chat',array('chat'=>$chatid)),true);
		    $msg_data[time()] = array("from"=>"user","message"=>$msg);
		    $message = json_encode($msg_data);
		}else{
			echo json_encode(array("error"=>true,"msg"=>"Invalid Chat!"));
			exit();
		}
	   	$sql = $auth->sqlUpdate("UPDATE tbl_chat SET message=?,updated=? WHERE chat=?", 'sss', $message,time(),$chatid);
	    
		if ($sql !== -1) {
			$chatRow = $auth->getData(false,'tbl_chat',array('id'=>$id));
			if ($chatRow) {
				$biz = $auth->getData(false,'tbl_business',array('business'=>$chatRow['business']));
				$buyer = $auth->getData(false,'tbl_user',array('unique_id'=>$chatRow['user']));
				$senderName = trim(($buyer['first_name']??'').' '.($buyer['last_name']??'')) ?: 'A customer';
				try {
					$fcm = new FirebaseNotification();
					$fcm->notifyChatMessage($biz['user'], $senderName, $msg, array('chat_id'=>(string)$id,'chat_type'=>'chat','user_name'=>$senderName), 'android_merchant');
				} catch (Exception $e) { /* ignore FCM errors */ }
			}
			$msgarr = array('error'=>false,"msg"=>'Message sent successfully');
		} else {
			$msgarr = array('error'=>true,"msg"=>'Message failed to send');
		}
		echo json_encode($msgarr);
		exit();
	}
}