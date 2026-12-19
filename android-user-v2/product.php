<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/follow_helpers.php';
require_once __DIR__ . '/lib/review_helpers.php';
require_once __DIR__ . '/lib/view_helpers.php';
require_once __DIR__ . '/lib/business_policy_helpers.php';

/**
 * Whitelist product list sort keys from client (`sort` POST field).
 * @return string one of: trending, newest, price_asc, price_desc, rating
 */
function mubbi_normalize_product_sort($raw) {
	$allowed = array('trending', 'newest', 'price_asc', 'price_desc', 'rating');
	$key = strtolower(trim((string)$raw));
	return in_array($key, $allowed, true) ? $key : 'trending';
}

/**
 * ORDER BY clause for tbl_product alias `p` (no rating join).
 */
function mubbi_product_order_sql($sort) {
	switch ($sort) {
		case 'newest':
			return 'p.created DESC, p.views DESC, p.name ASC';
		case 'price_asc':
			return 'p.price ASC, p.name ASC';
		case 'price_desc':
			return 'p.price DESC, p.name ASC';
		case 'trending':
		default:
			return 'p.views DESC, p.created DESC, p.name ASC';
	}
}

$prdImgArr = $prdDetails = $prdSpecs = $prdReview = $prdRelated= array();
if($_SERVER['REQUEST_METHOD'] == "POST"){
	if($_POST['type'] == "productDetails"){
		$product_id = $auth->XSS($_POST['prdID']);
		$pageProduct = $auth->getData(false,'tbl_product',array('product'=>$product_id));
		
		// Check if product exists and is active
		if (!$pageProduct || $pageProduct['status'] != 1) {
			echo json_encode(array('error'=>true,'msg'=>'Product not available'));
			exit();
		}
		
		$_biz_id = $auth->getData('business','tbl_product_shop',array('product'=>$pageProduct["product"]));
		$pageBiz = $auth->getData(false,'tbl_business',array('business'=>$_biz_id));
		$pageSubCat = $auth->getData(false,'tbl_category',array('id'=>$pageProduct["sub_cat"]));
		$pageProductInfo = $auth->getData(true,'tbl_product_details',array('product_id'=>$product_id));
		$infoArr = array();
		if (is_array($pageProductInfo)) {
			foreach ($pageProductInfo as $detail) {
				if (isset($detail['input_name'], $detail['input_value']) && $detail['input_value'] !== 'null') {
					$infoArr[$detail['input_name']] = $detail['input_value'];
				}
			}
		}
		// New seller uploads use tbl_product_image; keep compatibility with old detail rows.
		try {
			$imageRows = $auth->sqlSelect('SELECT sort_order,file_name FROM tbl_product_image WHERE product=? ORDER BY sort_order ASC', 's', $product_id);
			if ($imageRows) {
				while ($image = $imageRows->fetch_assoc()) {
					$slot = (int) ($image['sort_order'] ?? 0);
					if (!empty($image['file_name']) && !in_array(strtolower(basename($image['file_name'])), ['mubbi.jpg', 'logo.jpg', 'logo.webp', 'banner.jpg', 'banner.webp'], true)) {
						$infoArr[$slot] = $image['file_name'];
					}
				}
			}
		} catch (Throwable $e) {
			// Older installations may not have the normalized image table yet.
		}
		if (empty($infoArr[0])) $infoArr[0] = 'Mubbi.jpg';
		$pageCat = $auth->getData(false,'tbl_category',array('id'=>$pageSubCat["parent"]));
		$colors = false;
		if (array_key_exists('color', $infoArr)) {
		    $colors = explode(',', $infoArr["color"]);
		}
		$sizes = false;
		if (array_key_exists('siz', $infoArr)) {
		    $sizes = explode(',', $infoArr["siz"]);
		}
		$p_rating_stars = $p_rating = $r_cnt = $one = $two = $three = $four = $five = 0;
		$item_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$product_id));
		if ($item_reviews !== false) {
		  $total = 0;
		  $r_cnt = count($item_reviews);
		  foreach ($item_reviews as $rev) {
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
			  $p_rating = round($total/$r_cnt,2);
			  $p_rating_stars = round($total/$r_cnt);

			  $name = "BY: ".$_user["first_name"].' '.$_user["last_name"];
 			  $date = $auth->getDate($rev["date_created"],'unix').' '.$auth->getTime($rev["date_created"],'unix');
 			  $userImg = $auth->generate_url('asset/img/user/'.$_user["photo"]);
 			  $rating = $rev["rating"];

			  $reviewArr = array_merge(
			      array(
			          "rating"=>$rev["rating"],
			          "review_cnt"=>$r_cnt." review(s)",
			          "review_title"=>repairApiText($auth, $rev["title"] ?? ''),
			          "reviewer"=>$name,
			          "review_date"=>$date,
			          "user_profile"=>$userImg,
			          "review"=>repairApiText($auth, $rev["review"] ?? ''),
			      ),
			      reviewSellerReplyFields($auth, $rev)
			  );
			  array_push($prdReview,$reviewArr);
		  }
			$onee = round(($one/($r_cnt ?: 1))*100, 0);
			$twoo = round(($two/($r_cnt ?: 1))*100, 0);
			$threee = round(($three/($r_cnt ?: 1))*100, 0);
			$fourr = round(($four/($r_cnt ?: 1))*100, 0);
			$fivee = round(($five/($r_cnt ?: 1))*100, 0);
			$prdRev = array("error"=>false,'review_no'=>$r_cnt." Review(s) For This Product",'rating'=>$p_rating,'progress1'=>$onee,"progress2"=>$twoo,"progress3"=>$threee,"progress4"=>$fourr,"progress5"=>$fivee,'rate1'=>$onee."%","rate2"=>$twoo."%","rate3"=>$threee."%","rate4"=>$fourr."%","rate5"=>$fivee."%");
		}else{
			$prdRev = array("error"=>true);
		}

	$business_slug = $auth->getData('slug','tbl_business',array('business'=>$pageBiz["business"]));
	$product_slug = $pageProduct["slug"];
	$seller_phone = isset($pageBiz["phone"]) && trim($pageBiz["phone"]) !== '' ? $pageBiz["phone"] : '';
	$cart_enabled = isset($pageBiz["cart"]) ? (int)$pageBiz["cart"] : 1;
	$user_id = $auth->XSS($_POST['user_id'] ?? '');
	$biz_followers = follow_count_for_business($auth, $pageBiz['business']);
	$is_following = $user_id !== '' && follow_user_follows($auth, $user_id, $pageBiz['business']);
	$seller_user_id = $pageBiz['user'] ?? $pageProduct['user'] ?? '';
	$prdViews = mubbi_product_views($pageProduct);
	$bizViews = mubbi_business_views($auth, $pageBiz['business'], $pageBiz);
	$trustFlags = mubbi_product_trust_flags_from_row($auth, $pageProduct);
	$prdDetails = array_merge(
		array(
			"product_id"=>$pageProduct["product"],
			"rating"=>$p_rating_stars,
			"review"=>$r_cnt." review(s)",
			"views"=>$prdViews,
			"bizViews"=>$bizViews,
			"stock"=>$pageProduct["quantity"],
			"prdName"=>$pageProduct["name"],
			"price"=>$auth->naira($pageProduct["price"]),
			"category"=>$pageCat["name"],
			"business"=>strtoupper($auth->getData('name','tbl_business',array('business'=>$pageBiz["business"]))),
			"b_id"=>$pageBiz["business"],
			"color"=>$colors,
			"size"=>$sizes,
			"desc"=>$auth->repairQuotedText($pageProduct["description"] ?? ''),
			"business_slug"=>$business_slug,
			"product_slug"=>$product_slug,
			"seller_phone"=>$seller_phone,
			"seller_user_id"=>$seller_user_id,
			"cart"=>$cart_enabled,
			"bizFollowers"=>$biz_followers,
			"isFollowing"=>$is_following,
			"bizPolicies"=>mubbi_business_policies_list($auth, $pageBiz["business"]),
		),
		$trustFlags
	);

		$prdImgArr = array("img0" => $auth->generate_url('asset/img/product/'.$infoArr[0]));

		for ($i = 1; $i <= 5; $i++) {
		    if (array_key_exists((string)$i, $infoArr)) {
		        $prdImgArr["img$i"] = $auth->generate_url('asset/img/product/'.$infoArr[$i]);
		    }
		}

		// Add video data if available
		if (array_key_exists('embed_video_link', $infoArr) && !empty($infoArr['embed_video_link'])) {
		    $prdImgArr["video"] = $infoArr['embed_video_link'];
		}

		foreach ($infoArr as $key => $value){
			$get = array();
			if ($key == 'brand') {
				continue;
			}
			if ($key == 'video_platform') {
				continue;
			}
			if ($key == 'original_video_link') {
				continue;
			}
			if ($key == 'embed_video_link') {
				continue;
			}
			if (is_int($key)) {
				continue;
			}
			$placeh = $auth->getData('placeholder','tbl_product_details',array('product_id'=>$product_id,'input_name'=>$key));
         if (empty($placeh)) {
           $get["key"] = ucwords($key);
         } else {
           $get["key"] = ucwords($placeh);
         }
         $get["value"] = ucwords($value);

         array_push($prdSpecs,$get);
		}

		try {
			$specRows = $auth->sqlSelect('SELECT spec_label,spec_value FROM tbl_product_spec WHERE product=? ORDER BY sort_order ASC', 's', $product_id);
			if ($specRows) {
				while ($spec = $specRows->fetch_assoc()) {
					$label = trim((string) ($spec['spec_label'] ?? ''));
					$value = trim((string) ($spec['spec_value'] ?? ''));
					if ($label !== '' && $value !== '') {
						$prdSpecs[] = ['key' => ucwords($label), 'value' => ucwords($value)];
					}
				}
			}
		} catch (Throwable $e) {
			// Existing detail fields still render if the normalized specs table is absent.
		}

		$_shops = $auth->sqlSelect('SELECT shop FROM tbl_shop WHERE business=? AND status=?', 'si', $_biz_id,1);
        $shops = array();
        if ($_shops && $_shops->num_rows > 0) {
           while ($row = $_shops->fetch_assoc()) {
               $shops[] = '"'.$row["shop"].'"';
           }
        }
        if (count($shops) > 0) {
          $products = $auth->sqlSelect('SELECT DISTINCT product FROM tbl_product_shop WHERE shop IN('.implode(',', $shops).') AND status=1 order by rand() LIMIT 10');
          if ($products && $products->num_rows > 0) {
          	while ($product_id = $products->fetch_assoc()) {
                $product = $auth->getData(false,'tbl_product',array('product'=>$product_id["product"]));
                
                // Double-check product status (must be active)
                if ($product && is_array($product) && $product['status'] == 1) {
                    $subCat = $auth->getData(false,'tbl_category',array('id'=>$product["sub_cat"]));
                    $cat = $auth->getData(false,'tbl_category',array('id'=>$subCat["parent"]));
                    $pimgUrl = mubbi_product_cover_image_url($auth, $setting, $product["product"]);
                    
                    // Get business information for related product
                    $prod_biz_id = $auth->getData('business','tbl_product_shop',array('product'=>$product["product"]));
                    $prod_business = $auth->getData(false,'tbl_business',array('business'=>$prod_biz_id));
                    $prodBizName = $prod_business ? $prod_business["name"] : "Unknown Business";
                    
                    $p_rating = $rt_cnt = 0;
                    $p_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$product["product"]));
                     if ($p_reviews !== false) {
                     $total = 0;
                     $rt_cnt = count($p_reviews);
                     foreach ($p_reviews as $rev) {
                       $total += $rev["rating"];
                     }
                     $p_rating = round($total/$rt_cnt);
                     }

                     $prdArr = array("proID"=>$product["product"],"proSlug"=>$product["slug"],"prdImg"=>$pimgUrl,"p_name"=>$product["name"],"bizName"=>$prodBizName,"review_cnt"=>$rt_cnt." review(s)","rating"=>$p_rating,"price"=>$auth->naira($product["price"]),"old_price"=>$auth->naira($product["old_price"]),"proViews"=>mubbi_product_views($product));
                     array_push($prdRelated,$prdArr);
                }
              }
          }
       }


		echo json_encode(array("prdImg"=>$prdImgArr,"prdDetails"=>$prdDetails,"prdSpecs"=>$prdSpecs,"prdReview"=>$prdReview,"prdReviewStat"=>$prdRev,"prdRelated"=>$prdRelated));
		exit();
	}

	//ALL PRODUCTS WITH PAGINATION
	if($_POST['type'] == "productAll"){
		$prdArray = array();
		$page = isset($_POST['current_page']) ? (int)$_POST['current_page'] : 1;
		$limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 20;
		if ($page < 1) { $page = 1; }
		if ($limit < 1) { $limit = 20; }
		if ($limit > 50) { $limit = 50; }
		$offset = ($page - 1) * $limit;
		$sort = mubbi_normalize_product_sort(isset($_POST['sort']) ? $_POST['sort'] : 'trending');

		$catWhere = '';
		if (isset($_POST['subCatID']) && $_POST['subCatID'] !== '') {
			$subId = $auth->XSS($_POST['subCatID']);
			$subInt = (int) $subId;
			$catWhere = " AND (p.sub_cat='".$subId."' OR p.category_id=".$subInt.")";
		} elseif (isset($_POST['catID']) && $_POST['catID'] !== '' && $_POST['catID'] !== 'all') {
			$cat1 = $auth->XSS($_POST['catID']);
			$cat = $auth->getData(false,'tbl_category',array('id'=>$cat1));
			$_subs = array();
			$_subInts = array();
			if ($cat !== false) {
				$subs = $auth->getData(true,'tbl_category',array('parent'=>$cat["id"]));
				if ($subs !== false) {
					foreach ($subs as $sub) {
						$sid = $auth->XSS($sub["id"]);
						$_subs[] = "'".$sid."'";
						$_subInts[] = (int) $sid;
					}
				}
			}
			if (count($_subs) > 0) {
				$catWhere = ' AND (p.sub_cat IN ('.implode(',', $_subs).') OR p.category_id IN ('.implode(',', $_subInts).'))';
			} else {
				echo json_encode(array("result"=>$prdArray));
				exit();
			}
		}
		
		if ($sort === 'rating') {
			$products = $auth->sqlSelect(
				"SELECT p.product FROM tbl_product p
				LEFT JOIN (
					SELECT review_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
					FROM tbl_reviews GROUP BY review_id
				) r ON p.product = r.review_id
				WHERE p.status=1".$catWhere."
				ORDER BY COALESCE(r.avg_rating, 0) DESC, COALESCE(r.review_count, 0) DESC, p.views DESC, p.created DESC
				LIMIT $limit OFFSET $offset"
			);
		} else {
			$orderBy = mubbi_product_order_sql($sort);
			$products = $auth->sqlSelect(
				"SELECT p.product FROM tbl_product p WHERE p.status=1".$catWhere." ORDER BY ".$orderBy." LIMIT $limit OFFSET $offset"
			);
		}
		
		if ($products && $products->num_rows > 0) {
			while ($product_row = $products->fetch_assoc()) {
				$product = $auth->getData(false,'tbl_product',array('product'=>$product_row["product"]));
				
				// Double-check product status (must be active)
				if ($product && is_array($product) && $product['status'] == 1) {
					// Get product image
					$pimgUrl = mubbi_product_cover_image_url($auth, $setting, $product["product"]);
					
					// Get business information
					$_biz_id = $auth->getData('business','tbl_product_shop',array('product'=>$product["product"]));
					$business = $auth->getData(false,'tbl_business',array('business'=>$_biz_id));
					$bizName = $business ? $business["name"] : "Unknown Business";
					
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
					
					// Check if user has wishlisted (if user_id is provided)
					$wish = false;
					if (isset($_POST['user_id']) && !empty($_POST['user_id'])) {
						$wishlist = $auth->getData(false,'tbl_cart',array('product'=>$product["product"],"type"=>"wishlist","user"=>$_POST['user_id']));
						$wish = $wishlist ? true : false;
					}
					
					$pro = array(
						"proID"=>$product["product"],
						"proSlug"=>$product["slug"],
						"proName"=>$product["name"],
						"proPrice"=>$auth->naira($product["price"]),
						"proOldPrice"=>$auth->naira($product["old_price"]),
						"proImg"=>$pimgUrl,
						"bizName"=>$bizName,
						"p_rating"=>$p_rating,
						"p_review"=>$rt_cnt." review(s)",
						"proViews"=>mubbi_product_views($product),
						"wish"=>$wish
					);
					array_push($prdArray, $pro);
				}
			}
		}
		
		echo json_encode(array("result"=>$prdArray));
		exit();
	}

	//BUSINESS DETAILS PRODUCTS
		
	if($_POST['type'] == "productBiz"){
		$prdArray = array();
		$sort = mubbi_normalize_product_sort(isset($_POST['sort']) ? $_POST['sort'] : 'trending');
		$biz = $auth->getData("business",'tbl_business',array('business'=>$_POST['biz_id']));
        $_shops = $auth->sqlSelect('SELECT shop FROM tbl_shop WHERE business=? AND status=?', 'si', $biz,1);
        $shops = array();
        if ($_shops && $_shops->num_rows > 0) {
            while ($row = $_shops->fetch_assoc()) {
                $shops[] = '"'.$row["shop"].'"';
            }
        }
        
        $totalCount = 0;
        if (count($shops) > 0) {
            $page = isset($_POST['current_page']) ? (int)$_POST['current_page'] : 1;
            if ($page < 1) { $page = 1; }
            $limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 8;
            if ($limit < 1) { $limit = 8; }
            if ($limit > 48) { $limit = 48; }
            $offset = ($page - 1) * $limit;
            $shopIn = implode(',', $shops);
            $countRow = $auth->sqlSelect(
            	"SELECT COUNT(DISTINCT ps.product) AS cnt FROM tbl_product_shop ps
            	 INNER JOIN tbl_product p ON ps.product = p.product
            	 WHERE ps.shop IN(".$shopIn.") AND ps.status=1 AND p.status=1"
            );
            if ($countRow && $countRow->num_rows > 0) {
            	$totalCount = (int)$countRow->fetch_assoc()['cnt'];
            }
            if ($sort === 'rating') {
            	$products = $auth->sqlSelect(
            		"SELECT DISTINCT ps.product FROM tbl_product_shop ps
            		INNER JOIN tbl_product p ON ps.product = p.product
            		LEFT JOIN (
            			SELECT review_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count
            			FROM tbl_reviews GROUP BY review_id
            		) r ON p.product = r.review_id
            		WHERE ps.shop IN(".$shopIn.") AND ps.status=1 AND p.status=1
            		ORDER BY COALESCE(r.avg_rating, 0) DESC, COALESCE(r.review_count, 0) DESC, p.views DESC, p.created DESC
            		LIMIT $limit OFFSET $offset"
            	);
            } else {
            	$orderBy = mubbi_product_order_sql($sort);
            	$products = $auth->sqlSelect(
            		"SELECT DISTINCT ps.product FROM tbl_product_shop ps
            		INNER JOIN tbl_product p ON ps.product = p.product
            		WHERE ps.shop IN(".$shopIn.") AND ps.status=1 AND p.status=1
            		ORDER BY ".$orderBy."
            		LIMIT $limit OFFSET $offset"
            	);
            }
            if ($products && $products->num_rows > 0) {
            	while ($product_id = $products->fetch_assoc()) {
            		$product = $auth->getData(false,'tbl_product',array('product'=>$product_id["product"]));
            		
            		// Double-check product status (must be active)
            		if ($product && is_array($product) && $product['status'] == 1) {
            		    $wishlist = $auth->getData(false,'tbl_cart',array('product'=>$product_id["product"],"type"=>"wishlist","user"=>$_POST['user_id']));
            		    $subCat = $auth->getData(false,'tbl_category',array('id'=>$product["sub_cat"]));
            		    $cat = $auth->getData(false,'tbl_category',array('id'=>$subCat["parent"]));
				$pimgUrl = mubbi_product_cover_image_url($auth, $setting, $product["product"]);
        		        $p_rating = $rt_cnt = $one = $two = $three = $four = $five = 0;
        		        $p_reviews = $auth->getData(true,'tbl_reviews',array('review_id'=>$product["product"]));
        			if ($p_reviews !== false) {
	        			$total = 0;
	        			$rt_cnt = count($p_reviews);
	        			foreach ($p_reviews as $rev) {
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
	        			$p_rating = round($total/$rt_cnt,2);
	        		}

	        		if($wishlist){
	        			$wish = true;
	        		}else{
	        			$wish = false;
	        		}

				$pro = array("proID"=>$product["product"],"proSlug"=>$product["slug"],"proName"=>$product["name"],"proPrice"=>$auth->naira($product["price"]),"proOldPrice"=>$auth->naira($product["old_price"]),"proImg"=>$pimgUrl,"p_rating"=>$p_rating,"p_review"=>$rt_cnt." review(s)", "proViews"=>mubbi_product_views($product), "wish"=>$wish);
        			array_push($prdArray, $pro);
        		    }
            	}
            }
        }

        echo json_encode(array("result"=>$prdArray, "total_count"=>$totalCount));
        exit();
	}

	if($_POST['type'] == "product-review"){
		$user_id = $_POST['user_id'];
		$id = $_POST['prod_id'];
		$rating = $auth->XSS($_POST["rating"]);
		$title = $auth->XSS($_POST["title"]);
		$review = $auth->XSS($_POST["review"]);
		$type = "product";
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

	// TRACK PRODUCT VIEW
	if($_POST['type'] == "trackView"){
		$product_id = $auth->XSS($_POST['product_id']);
		if (mubbi_increment_product_view($auth, $product_id)) {
			$updated = $auth->getData(false,'tbl_product',array('product'=>$product_id));
			$views = is_array($updated) ? mubbi_product_views($updated) : 0;
			echo json_encode(array('success'=>true,'msg'=>'View tracked','views'=>$views));
		} else {
			echo json_encode(array('success'=>false,'msg'=>'Product not found'));
		}
		exit();
	}
}
?>
