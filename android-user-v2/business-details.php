<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/follow_helpers.php';
require_once __DIR__ . '/lib/review_helpers.php';
require_once __DIR__ . '/lib/view_helpers.php';
require_once __DIR__ . '/lib/business_policy_helpers.php';

$busArray = $prdArray = $reviewArr = array();
if($_SERVER['REQUEST_METHOD'] == "POST"){

	//BUSINESS DETAILS ARRAY
	if($_POST['type'] == "details"){
		$business_id = follow_resolve_business_id($auth, $_POST['biz_id'] ?? '');
		if ($business_id === false) {
			echo json_encode([['error' => true, 'message' => 'Invalid Business ID']]);
			exit();
		}
		$biz = $auth->getData(false, 'tbl_business', ['business' => $auth->XSS($business_id), 'status' => 1]);
		if ($biz && is_array($biz)) {
			$bizs = [$biz];
	    	foreach($bizs as $biz){
	    		$first_shop = $auth->getData(false,'tbl_shop',array('business'=>$biz["business"]));
	    		$b_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
	    		$b_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$biz["business"]));
	    		if ($b_reviews !== false) {
	    			$total = 0;
	    			$rt_cnt = count($b_reviews);
	    			foreach ($b_reviews as $rev) {
	    			  $total += $rev["rating"];
	    			  if ($rev["rating"] == 5) {
	    			    $five++;
	    			  }
	    			  if ($rev["rating"] == 4) {
	    			    $four++;
	    			  }
	    			  if ($rev["rating"] == 3) {
	    			    $three++;
	    			  }
	    			  if ($rev["rating"] == 2) {
	    			    $two++;
	    			  }
	    			  if ($rev["rating"] == 1) {
	    			    $one++;
	    			  }
	    			}
	    			$b_rating = round($total/$rt_cnt,2);
	    		}
	    		
	    		if ($first_shop !== false) {
                    $shop = $first_shop["address"].', '.$first_shop["lga"].', '.$first_shop["state"].'.';
                } else {
                    $shop = "Address Not Found.";
                }
	    
	    		$created = isset($biz['created']) ? (int)$biz['created'] : 0;
	    		$user_id = $auth->XSS($_POST['user_id'] ?? '');
	    		$bizFollowers = follow_count_for_business($auth, $biz['business']);
	    		$isFollowing = $user_id !== '' && follow_user_follows($auth, $user_id, $biz['business']);
	    		$get = array(
	    			"error"=>false,
	    			'bizName'=>$biz['name'],
	    			'bizSlug'=>$biz['slug'],
	    			'bizAddress'=>$shop,
	    			'bizEmail'=>$biz["email"],
	    			'bizPhone'=>$biz["phone"],
	    			'bizReview'=>$rt_cnt,
	    			'bizRating'=>$b_rating,
	    			'bizViews'=>mubbi_business_views($auth, $biz['business'], $biz),
	    			'bizLogo'=>mubbi_business_logo_url($setting, $biz['logo']),
	    			'bizBanner'=>mubbi_business_banner_url($auth, $setting, $biz),
	    			'bizDescription'=>$biz['description'] ?? '',
	    			'bizCreated'=>$created,
	    			'bizFollowers'=>$bizFollowers,
	    			'isFollowing'=>$isFollowing,
	    			'bizOwnerId'=>$biz['user'] ?? '',
	    			'bizPolicies'=>mubbi_business_policies_list($auth, $biz['business']),
	    			'bizVerified'=>function_exists('mubbi_biz_verified_from_row') ? mubbi_biz_verified_from_row($biz) : false,
	    		);
	    		array_push($busArray, $get);
	    	}
		}else{
		    $get = array("error"=>true,"message"=>"Invalid Business ID");
		    array_push($busArray, $get);
		}

		echo json_encode($busArray);
	}

	if($_POST['type'] == "bizAbout"){
		$biz = $auth->getData(false,'tbl_business',array('business'=>$auth->XSS($_POST['bizID']), "status"=>1));
		if ($biz && is_array($biz)) {
			$last_seen = $auth->getData('last_seen','tbl_user',array('unique_id'=>$biz["user"]));

			$stt = 'online';
			if (time() - $last_seen > 600) {
				$stt = 'busy';
			} else if (time() - $last_seen > 300) {
				$stt = 'away';
			}
			$bizArr = array('about_us' => $biz['description'],"biz_name"=>$biz['name'],"status"=>$stt,"biz_img"=>$setting->generate_url('/asset/img/business/'.$biz['logo']));
			echo json_encode($bizArr);
		} else {
			echo json_encode(array('error'=>true,'message'=>'Business not found'));
		}
	}

	if($_POST['type'] == "bizReview"){
		$biz = $auth->getData(false,'tbl_business', array("business"=>$_POST['bizID'],"status"=>1));
		if($biz){
    		$first_shop = $auth->getData(false,'tbl_shop',array('business'=>$biz["business"]));
    		$b_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
    		$b_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$biz["business"]));
    		if ($b_reviews !== false) {
    			$total = 0;
    			$rt_cnt = count($b_reviews);
    			foreach ($b_reviews as $rev) {
    			  $_user = $auth->getData(false,'tbl_user',array('unique_id'=>$rev["user"]));
    			  $total += $rev["rating"];
    			  if ($rev["rating"] == 5) {
    			    $five++;
    			  }
    			  if ($rev["rating"] == 4) {
    			    $four++;
    			  }
    			  if ($rev["rating"] == 3) {
    			    $three++;
    			  }
    			  if ($rev["rating"] == 2) {
    			    $two++;
    			  }
    			  if ($rev["rating"] == 1) {
    			    $one++;
    			  }

    			  $name = "BY: ".$_user["first_name"].' '.$_user["last_name"];
    			  $date = $auth->getDate($rev["date_created"],'unix').' '.$auth->getTime($rev["date_created"],'unix');
    			  $review = $rev["review"];
    			  $userImg = $auth->generate_url('asset/img/user/'.$_user["photo"]);
    			  $rating = $rev["rating"];

    			  $get = array_merge(
    			          array(
    			              "reviewer"=>$name,
    			              "review_date"=>$date,
    			              "review"=>repairApiText($auth, $review),
    			              "user_profile"=>$userImg,
    			              "rating"=>$rating,
    			          ),
    			          reviewSellerReplyFields($auth, $rev)
    			      );
    			  array_push($reviewArr, $get);
    			}
    			$b_rating = round($total/$rt_cnt,2);
    		}

    		$onee = round(($one/($rt_cnt ?: 1))*100, 0);
    		$twoo = round(($two/($rt_cnt ?: 1))*100, 0);
    		$threee = round(($three/($rt_cnt ?: 1))*100, 0);
    		$fourr = round(($four/($rt_cnt ?: 1))*100, 0);
    		$fivee = round(($five/($rt_cnt ?: 1))*100, 0);
    		$bizRev = array("error"=>false, 'review_no'=>$rt_cnt." Review(s) For This Business",'rating'=>$b_rating,'progress1'=>$onee,"progress2"=>$twoo,"progress3"=>$threee,"progress4"=>$fourr,"progress5"=>$fivee,'rate1'=>$onee."%","rate2"=>$twoo."%","rate3"=>$threee."%","rate4"=>$fourr."%","rate5"=>$fivee."%");
		}else{
		    $bizRev = array("error"=>true,"message"=>"Invalid Business ID");
		}
		echo json_encode(array("busReview"=>$bizRev, "result"=>$reviewArr));
		exit();
	}

	if($_POST['type'] == "review-submit"){
		$user_id = $_POST['user_id'];
		$biz = $auth->getData(false,"tbl_business",array("business"=>$auth->XSS($_POST["biz_id"])));
		$id = $biz["business"];
		$rating = $auth->XSS($_POST["rating"]);
		$title = $auth->XSS($_POST["title"]);
		$review = $auth->XSS($_POST["review"]);
		$type = "business";
		if ($auth->getData('user','tbl_reviews',array('user'=>$user_id,'review_id'=>$id)) === false) {
	   		$sql = $auth->sqlInsert('INSERT INTO tbl_reviews(type,review_id,user,title,rating,review,date_created) VALUES (?,?,?,?,?,?,?)', 'sssssss', $type,$id,$user_id,$title,$rating,$review,time());
			if ($sql !== -1) {
   			$reviewArr = array('error'=>false,"msg"=>"Your review has been successfully published");
   		} else {
   			$reviewArr = array('error'=>true,"msg"=>"Failed to publish your review, try again later");
   		}
   	} else {
   		$reviewArr = array('error'=>true,"msg"=>"We already received your review for this business.");
   	}
   	echo json_encode($reviewArr);
   	exit();
	}

	if ($_POST['type'] === 'trackView') {
		$business_id = follow_resolve_business_id($auth, $_POST['biz_id'] ?? $_POST['business_id'] ?? '');
		if ($business_id === false) {
			echo json_encode(['success' => false, 'msg' => 'Invalid Business ID']);
			exit();
		}
		if (mubbi_increment_business_view($auth, $business_id)) {
			$views = mubbi_business_views($auth, $business_id);
			echo json_encode(['success' => true, 'msg' => 'View tracked', 'views' => $views]);
		} else {
			echo json_encode(['success' => false, 'msg' => 'Business not found']);
		}
		exit();
	}
}
