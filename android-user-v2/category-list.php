<?php
require_once __DIR__ . '/api_bootstrap.php';

if($_SERVER['REQUEST_METHOD'] == "POST"){

	//BUSINESS DETAILS ARRAY
	if($_POST['type'] == "business"){
		$bizArray = array();

		$cat1 = $_POST['catID'];
		$cat = $auth->getData(false,'tbl_category',array('id'=>$auth->XSS($cat1)));
		$_subs = array();
		if ($cat !== false) {
			$subs = $auth->getData(true,'tbl_category',array('parent'=>$cat["id"]));
			if ($subs !== false) {
				foreach ($subs as $sub) {
					$_subs[] = $sub["id"];
				}
			}
			$query = "SELECT product FROM tbl_product WHERE ";
			foreach ($_subs as $w) {
				$query .= "sub_cat='".$w."' OR ";
			}
			$query = substr($query, 0, strlen($query) - 4);
			$sql = $auth->sqlSelect($query);
		}

		$biz_ids = array();
		if ($sql && $sql->num_rows > 0) {
			while ($row = $sql->fetch_assoc()) {
				$bz = $auth->getData('business','tbl_product_shop',array('product'=>$row["product"]));
				if ($bz !== false) {
					if (!in_array($bz, $biz_ids)) {
						$biz_ids[] = $bz;
					}
				}
			}
		}

		if (count($biz_ids) > 0) {
            foreach ($biz_ids as $biz_id) {
	    		$biz = $auth->getData(false,'tbl_business',array('business'=>$biz_id,'status'=>1));
	    		if($biz && $biz!=null){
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
		    
		    		$get = array();
		    		// Get all shop locations for this business
		    		$shop_locations = array();
		    		$shops = $auth->getData(true, 'tbl_shop', array('business'=>$biz["business"],'status'=>1));
		    		if ($shops !== false) {
		    			foreach ($shops as $shop) {
		    				$location = $shop["lga"].', '.$shop["state"];
		    				if (!in_array($location, $shop_locations)) {
		    					array_push($shop_locations, $location);
		    				}
		    			}
		    		}
		    		if (empty($shop_locations)) {
		    			$shop_locations = array("Location Not Found");
		    		}
		    		
		    		// Create a single address string from the first location for backward compatibility
		    		$single_address = !empty($shop_locations) ? $shop_locations[0] : "Address Not Found";
		    		
		    		$get = array("error"=>false, "bizID"=>$biz['business'], 'bizSlug'=>$biz['slug'], 'bizName'=>$biz['name'], 'bizAddress'=>$single_address, 'bizLocations'=>$shop_locations, 'bizEmail'=>$biz["email"],'bizPhone'=>$biz["phone"],'bizReview'=>$rt_cnt.' review(s)','bizRating'=>$b_rating,'bizLogo'=>mubbi_business_logo_url($setting, $biz['logo']),'bizBanner'=>mubbi_business_banner_url($auth, $setting, $biz),'bizDescription'=>$biz['description'],'bizVerified'=>function_exists('mubbi_biz_verified_from_row') ? mubbi_biz_verified_from_row($biz) : false);
		    		array_push($bizArray, $get);
		    	}else{
		    		$err = array("error"=>true,"message"=>"No products were found for this category.");
		    		array_push($bizArray,$err);
		    	}
	    	}
		}else{
		    $err = array("error"=>true,"message"=>"No products were found for this category.");
		    array_push($bizArray,$err);
		}

		echo json_encode(array("result"=>$bizArray));
	}

	if($_POST['type'] == "business-sub"){
		$bizArray = array();

		$cat = $_POST['catID'];
		$_subs = array();
		$subs = $auth->getData(true,'tbl_category',array('id'=>$cat));
		if ($subs !== false) {
			foreach ($subs as $sub) {
				$_subs[] = $sub["id"];
			}
		}
		$query = "SELECT product FROM tbl_product WHERE ";
		foreach ($_subs as $w) {
			$query .= "sub_cat='".$w."' OR ";
		}
		$query = substr($query, 0, strlen($query) - 4);
		$sql = $auth->sqlSelect($query);

		$biz_ids = array();
		if ($sql && $sql->num_rows > 0) {
			while ($row = $sql->fetch_assoc()) {
				$bz = $auth->getData('business','tbl_product_shop',array('product'=>$row["product"]));
				if ($bz !== false) {
					if (!in_array($bz, $biz_ids)) {
						$biz_ids[] = $bz;
					}
				}
			}
		}

		if (count($biz_ids) > 0) {
            foreach ($biz_ids as $biz_id) {
	    		$biz = $auth->getData(false,'tbl_business',array('business'=>$biz_id,'status'=>1));
	    		if($biz && $biz!=null){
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
		    
		    		$get = array();
		    		// Get all shop locations for this business
		    		$shop_locations = array();
		    		$shops = $auth->getData(true, 'tbl_shop', array('business'=>$biz["business"],'status'=>1));
		    		if ($shops !== false) {
		    			foreach ($shops as $shop) {
		    				$location = $shop["lga"].', '.$shop["state"];
		    				if (!in_array($location, $shop_locations)) {
		    					array_push($shop_locations, $location);
		    				}
		    			}
		    		}
		    		if (empty($shop_locations)) {
		    			$shop_locations = array("Location Not Found");
		    		}
		    		
		    		// Create a single address string from the first location for backward compatibility
		    		$single_address = !empty($shop_locations) ? $shop_locations[0] : "Address Not Found";
		    		
		    		$get = array("error"=>false, "bizID"=>$biz['business'], 'bizSlug'=>$biz['slug'], 'bizName'=>$biz['name'], 'bizAddress'=>$single_address, 'bizLocations'=>$shop_locations, 'bizEmail'=>$biz["email"],'bizPhone'=>$biz["phone"],'bizReview'=>$rt_cnt.' review(s)','bizRating'=>$b_rating,'bizLogo'=>mubbi_business_logo_url($setting, $biz['logo']),'bizBanner'=>mubbi_business_banner_url($auth, $setting, $biz),'bizDescription'=>$biz['description'],'bizVerified'=>function_exists('mubbi_biz_verified_from_row') ? mubbi_biz_verified_from_row($biz) : false);
		    		array_push($bizArray, $get);
		    	}else{
		    		$err = array("error"=>true,"message"=>"No products were found for this category.");
		    		array_push($bizArray,$err);
		    	}
	    	}
		}else{
		    $err = array("error"=>true,"message"=>"No products were found for this category.");
		    array_push($bizArray,$err);
		}

		echo json_encode(array("result"=>$bizArray));
	}


	//BUSINESS PRODUCTS
	
	if($_POST['type'] == "sub-category"){
		$cat1 = $_POST['catID'];
      $cat = $auth->getData(false,'tbl_category',array('id'=>$auth->XSS($cat1),'status'=>1));
      $_subs = array();
      if ($cat !== false) {
         $subs = $auth->getData(true,'tbl_category',array('parent'=>$cat["id"]));
         if ($subs !== false) {
           foreach ($subs as $sub) {
              $get = array("error"=>false,"cat_name"=>str_replace('&amp;','&',$cat['name']),"sub_name"=>str_replace('&amp;','&',$sub['name']),"sub_id"=>$sub["id"]);
              array_push($_subs,$get);
           }
         }
      }

      echo json_encode(array("result"=>$_subs));
	}
	
	//BUSINESS PRODUCTS
	if($_POST['type'] == "productBiz"){
		$biz_id = $_POST['biz_id'];
		$current_page = isset($_POST['current_page']) ? (int)$_POST['current_page'] : 1;
		$user_id = isset($_POST['user_id']) ? $_POST['user_id'] : "";
		$limit = 10; // Products per page
		$offset = ($current_page - 1) * $limit;
		
		$prdArray = array();
		
		// Get products for this business with pagination
		$products = $auth->getData(true, 'tbl_product', array('business'=>$biz_id, 'status'=>1), "ORDER BY created DESC LIMIT $limit OFFSET $offset");
		
		if ($products !== false) {
			foreach ($products as $product) {
				// Get product image
				$pimg = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=?', 'ss', $product["product"], 0);
				$product_image = "";
				if ($pimg && $pimg->num_rows > 0) {
					$img_row = $pimg->fetch_assoc();
					$product_image = $setting->generate_url('asset/img/product/'.$img_row["input_value"]);
				}
				
				// Get product rating and review count
				$reviews = $auth->getData(true, 'tbl_review', array('product'=>$product["product"]));
				$rt_cnt = 0;
				$total = 0;
				$p_rating = 0;
				
				if ($reviews !== false) {
					$rt_cnt = count($reviews);
					foreach ($reviews as $rev) {
						$total += $rev["rating"];
					}
					if ($rt_cnt > 0) {
						$p_rating = round($total / $rt_cnt, 2);
					}
				}
				
				// Check if product is in user's wishlist
				$wish = "false";
				if (!empty($user_id)) {
					$wishlist_check = $auth->getData(false, 'tbl_wishlist', array('user'=>$user_id, 'product'=>$product["product"]));
					if ($wishlist_check !== false) {
						$wish = "true";
					}
				}
				
				$get = array(
					"proID" => $product["product"],
					"proSlug" => $product["slug"],
					"proName" => $product["name"],
					"proPrice" => $auth->naira($product["price"]),
					"proOldPrice" => $product["old_price"] ? $auth->naira($product["old_price"]) : "",
					"proImg" => $product_image,
					"p_review" => $rt_cnt . " review(s)",
					"p_rating" => $p_rating,
					"wish" => $wish
				);
				array_push($prdArray, $get);
			}
		}
		
		echo json_encode(array("result" => $prdArray));
	}
}
