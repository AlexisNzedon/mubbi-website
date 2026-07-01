<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/lib/view_helpers.php';

$busArray = $catArray = $proArray = array();
if($_SERVER['REQUEST_METHOD'] == "GET"){
	//BUSINESS LIST ARRAY

	// Get pagination parameters
	$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
	$limit = 12;
	$offset = ($current_page - 1) * $limit;
	
	// Get businesses with consistent ordering (newest first, then by business ID)
	$bizs = $auth->getData('table','tbl_business WHERE status=1 ORDER BY rand() LIMIT '.$limit.' OFFSET '.$offset);
	
	if ($bizs && is_array($bizs)) {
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

		// Get all shop locations for this business
		$all_shops = $auth->getData(true,'tbl_shop',array('business'=>$biz["business"],'status'=>1));
		$shop_locations = array();
		
		if ($all_shops !== false) {
			foreach($all_shops as $shop) {
				$location = $shop["lga"].', '.$shop["state"];
				if (!in_array($location, $shop_locations)) {
					$shop_locations[] = $location;
				}
			}
		}
		
		// If no shops found, use a default
		if (empty($shop_locations)) {
			$shop_locations = array("Location Not Found");
		}

		$get = array();
		// Create a single address string from the first location for backward compatibility
		$single_address = !empty($shop_locations) ? $shop_locations[0] : "Address Not Found";
		
		$bizVerified = function_exists('mubbi_biz_verified_from_row') ? mubbi_biz_verified_from_row($biz) : false;
		$get = array('bizID'=>$biz['business'], 'bizSlug'=>$biz['slug'], 'bizName'=>$biz['name'], 'bizAddress'=>$single_address, 'bizLocations'=>$shop_locations, 'bizEmail'=>$biz["email"],'bizPhone'=>$biz["phone"],'bizReview'=>$rt_cnt.' review(s)','bizRating'=>$b_rating,'bizViews'=>mubbi_business_views($auth, $biz['business'], $biz),'bizLogo'=>mubbi_business_logo_url($setting, $biz['logo']),'bizBanner'=>mubbi_business_banner_url($auth, $setting, $biz),'bizDescription'=>$biz['description'],'bizCreated'=>isset($biz['created']) ? (int)$biz['created'] : 0,'bizVerified'=>$bizVerified);
		array_push($busArray, $get);
	}

	//CATEGORY LIST ARRAY

	$cats = $auth->getData('table','tbl_category WHERE status=1 and parent=0 ORDER BY name ASC');
	if ($cats !== false) {
		foreach ($cats as $c) {
		    $cat_name = str_replace('&amp;','&',$c["name"]);
			$catIcon = trim((string)($c['icon'] ?? ''));
			$cat = array("catName"=>$cat_name,"catID"=>$c['id'],"catIcon"=>$catIcon);
			array_push($catArray, $cat);
		}
	}

	//PRODUCT LIST ARRAY
	$featured_products = $auth->getData('table','tbl_product WHERE status=1 order by rand() LIMIT 12');
	if($featured_products !== false) {
		foreach($featured_products as $product) {
			$pimg = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=?', 'ss', $product["product"],0)->fetch_assoc()["input_value"];
			
			// Get business information
			$_prod_biz_id = $auth->getData('business','tbl_product_shop',array('product'=>$product["product"]));
			$prod_business = $auth->getData(false,'tbl_business',array('business'=>$_prod_biz_id));
			$prodBizName = $prod_business ? $prod_business["name"] : "Unknown Business";
			
			// Get product rating and reviews
			$p_rating = $rt_cnt = 0;
			$p_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$product["product"]));
			if ($p_reviews !== false) {
				$total = 0;
				$rt_cnt = count($p_reviews);
				foreach ($p_reviews as $rev) {
					$total += $rev["rating"];
				}
				$p_rating = round($total/$rt_cnt,2);
			}
			
			$pro = array("proID"=>$product["product"],"proSlug"=>$product["slug"],"proName"=>$product["name"],"proPrice"=>$auth->naira($product["price"]), "proImg"=>$setting->generate_url('asset/img/product/'.$pimg),"bizName"=>$prodBizName,"p_rating"=>$p_rating,"p_review"=>$rt_cnt." review(s)","proViews"=>mubbi_product_views($product));
			array_push($proArray, $pro);
		}
	}
	} else {
		error_log("Home.php: No businesses found or getData returned false");
	}
	
	//ADVERTS ARRAY
	$advertArray = array();
	$current_time = time();
	$adverts = $auth->getData('table','tbl_adverts WHERE is_active=1 AND (starts_at IS NULL OR starts_at <= '.$current_time.') AND (expires_at IS NULL OR expires_at >= '.$current_time.') ORDER BY display_order ASC');
	if ($adverts !== false) {
		foreach($adverts as $advert) {
			$advertItem = array(
				'advertId' => $advert['unique_id'],
				'imageUrl' => $setting->generate_url('/asset/img/adverts/'.$advert['image_url']),
				'title' => $advert['title'],
				'description' => $advert['description'],
				'buttonText' => $advert['button_text'],
				'actionType' => $advert['action_type'],
				'actionValue' => $advert['action_value'],
				'duration' => (int)$advert['duration']
			);
			array_push($advertArray, $advertItem);
		}
	}
	
}
$result = array('business'=>$busArray,"category"=>$catArray,"product"=>$proArray,"adverts"=>$advertArray);
echo json_encode($result);
?>
