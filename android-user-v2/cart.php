<?php
require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/lib/buyer_self_guard.php';

/**
 * Whether the shop (or its business) has an active bank account on file.
 */
function mubbi_shop_bank_configured($auth, $shop) {
	$method_id = $auth->getData('payment_method', 'tbl_shop', array('shop' => $shop));
	if ($method_id === '' || $method_id === false) {
		$biz = $auth->getData('business', 'tbl_shop', array('shop' => $shop));
		$method_id = $auth->getData('payment_method', 'tbl_business', array('business' => $biz));
	}
	if ($method_id === '' || $method_id === false) {
		return false;
	}
	$pm = $auth->getData(false, 'tbl_payment_methods', array('method' => $method_id));
	return $pm !== false && (int) $pm['status'] === 1;
}

/**
 * Whether the shop's business has Paystack online payments configured.
 */
function mubbi_shop_online_configured($auth, $shop) {
	$biz = $auth->getData('business', 'tbl_shop', array('shop' => $shop));
	if ($biz === false) {
		return false;
	}
	return $auth->getData('sub_acc_id', 'tbl_sub_accounts', array('business' => $biz)) !== false;
}

/**
 * Payment methods allowed at checkout (intersection across all cart shops).
 */
function mubbi_checkout_payment_options($auth, $shops) {
	$bank = true;
	$cash = true;
	$online = true;
	foreach ($shops as $shop) {
		if ((int) $auth->getData('pay_on_delivery', 'tbl_shop', array('shop' => $shop)) !== 1) {
			$cash = false;
		}
		if (!mubbi_shop_bank_configured($auth, $shop)) {
			$bank = false;
		}
		if (!mubbi_shop_online_configured($auth, $shop)) {
			$online = false;
		}
	}
	return array('bank' => $bank, 'cash' => $cash, 'online' => $online);
}

if($_SERVER['REQUEST_METHOD'] == "POST"){
	if($_POST['type'] == "cartAdd"){
		$user = $_POST['user_id'];
		$product_id = $auth->XSS($_POST['prodID']);
		if (mubbi_buyer_owns_product($auth, $user, $product_id)) {
			echo json_encode(array('error'=>true, 'msg'=>mubbi_self_purchase_message()));
			exit();
		}
		$product = $auth->getData(false,'tbl_product',array('product'=>$product_id));
		
		$pid = $product["product"];
		$get_shop = $auth->getData(true,'tbl_product_shop',array('product'=>$product_id));
		$shop = $get_shop[0]["shop"];

		// WORK ON THIS LATER, SIZE AND COLOR MUST BE WORKING

		// $pageProductInfo = $auth->getData(true,'tbl_product_details',array('product_id'=>$product_id));
		// $infoArr = array();
		// for ($i=0; $i < count($pageProductInfo); $i++) {
		//     if ($pageProductInfo[$i]["input_value"] != "null") {
		//         $infoArr[$pageProductInfo[$i]["input_name"]] = $pageProductInfo[$i]["input_value"];
		//     }
		// }
		// $colors = false;
		// if (array_key_exists('color', $infoArr)) {
		//     $colors = explode(',', $infoArr["color"]);
		// }
		// $sizes = false;
		// if (array_key_exists('siz', $infoArr)) {
		//     $sizes = explode(',', $infoArr["siz"]);
		// }
        // $color = $product["colr"];
        // $siz = $product["siz"];
        // $sqlRow = $this->sqlSelect('SELECT product FROM tbl_cart WHERE user=? AND product=? AND type=? AND color=? AND siz=? AND status=1', 'sssss', $user,$pid,'cart',$color,$siz);
        
        $sqlRow = $auth->sqlSelect('SELECT product FROM tbl_cart WHERE user=? AND product=? AND type=? AND status=1', 'sss', $user,$pid,'cart');
        if ($sqlRow->num_rows < 1) {
            // $this->sqlInsert('INSERT INTO tbl_cart VALUES(NULL,?,"cart",?,?,?,?,?,1,?)', 'sssssss', $user,$pid,$shop,$color,$qty,$siz,time());
            $sql = $auth->sqlInsert('INSERT INTO tbl_cart(user,type,product,shop,status,created) VALUES(?,"cart",?,?,1,?)', 'ssss', $user,$pid,$shop,time());
            if($sql !== -1){
            	$proArr = array("error"=>false, "msg"=>"Product Added To Cart");
            }else{
            	$proArr = array("error"=>true, "msg"=>"Failed to added product to cart.");
            }
        } else {
        	$proArr = array("error"=>true, "msg"=>"Product already added to cart!");
        }
        echo json_encode($proArr);
        exit();
	}


	if($_POST['type'] == "cart"){
		$user_id = $auth->XSS($_POST['user_id']);
		$_cart = $cartArr = array();
		$cnt = $product_price = $total = 0; // Initialize variables outside the condition
        $sql = $auth->getData(true, "tbl_cart", array("user"=>$user_id,"type"=>"cart","status"=>1));
        if ($sql) {
            foreach ($sql as $row) {
                $_cart[] = array('shop'=>$row["shop"],'pid'=>str_replace('PID-', '', $row["product"]),'colr'=>$row["color"],'qty'=>$row["quantity"],'siz'=>$row["siz"]);
            }
        }

		if (count($_cart) > 0) {
			foreach ($_cart as $cart) {
				$cnt++;
				$product = $auth->getData(false,'tbl_product',array('product'=>'PID-'.$cart["pid"]));
				$pimg = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=?', 'ss', $product["product"],0)->fetch_assoc()["input_value"];
				$product_price += $cart["qty"]*$product["price"];
				$get_shop = $auth->getData(true,'tbl_product_shop',array('product'=>$product["product"],'status'=>1));
				$get_biz_id = $auth->getData('business','tbl_product_shop',array('product'=>$product["product"]));
				$get_color = $auth->getData('input_value','tbl_product_details',array('product_id'=>$product["product"],'input_name'=>'color'));
				$get_size = $auth->getData('input_value','tbl_product_details',array('product_id'=>$product["product"],'input_name'=>'siz'));
				$colors = $sizes = false;
				if ($get_color !== false) { $colors = explode(',', $get_color); }
				if ($get_size !== false) { $sizes = explode(',', $get_size); }

				// $cart_id = $cart['id'];
				$prd_id = $cart['pid'];
				$prd_name = $product['name'];
				$color = "";
				if($cart["colr"] != ''){
					$color = $cart["colr"];
				}
				$size = "";
				if($cart["siz"] != ''){
					$size = $cart["siz"];
				}
				$shop = $ship_to = "";
				$bizName = '';
				$bizVerified = false;
				if ($get_shop !== false) {
					if ($get_biz_id !== false) {
						$bizRow = $auth->getData(false,'tbl_business',array('business'=>$get_biz_id));
						if ($bizRow !== false) {
							$bizName = strtoupper($bizRow['name']);
							$bizVerified = function_exists('mubbi_biz_verified_from_row') ? mubbi_biz_verified_from_row($bizRow) : false;
						}
						foreach ($get_shop as $key => $proshoparr) {
				            $sel = '';
				            $each_shop = $auth->getData(false,'tbl_shop',array('shop'=>$proshoparr["shop"]));
				            if ($each_shop["shop"] == $cart["shop"]) {
				              $sel = 'selected';
				            }
				            $shipFrom = $sel."~".$auth->naira($auth->getData('price','tbl_shipment',array('shop'=>$each_shop["shop"])))."~".str_replace('SHP-','',$each_shop["shop"])."~".$each_shop["lga"].', '.$each_shop["state"];
				        }
					}else {
						$shop = "Business not found: Please remove this product.";
					}
				}else{
					$ship_to = "Seller currently not shipping: Please remove this product.";
				}
				$amt = $auth->naira($product["price"]);
				$price = $product["price"];
				$TotalQty = $product["quantity"];
				$qty = $cart["qty"];
				$total = $cart["qty"]*$product["price"];
				$totalAmt = $auth->naira($cart["qty"]*$product["price"]);
				$res = array("prodID"=>$prd_id, "prodSlug"=>$product["slug"], "prod_name"=>$prd_name, "prodImg"=>$setting->generate_url('asset/img/product/'.$pimg), "color"=>$color, "size"=>$size, "shop"=>$shop, "vendor"=>$bizName, "bizVerified"=>$bizVerified, "ship_from"=>$shipFrom, "shipTo"=>$ship_to, "amt"=>$amt, "price"=>$price, "totalQty"=>$TotalQty, "qty"=>$qty, "total"=>$total, "totalAmt"=>$totalAmt);
				array_push($cartArr, $res);
			}
		}
		$allTotalAmt = $auth->naira($product_price);

	    echo json_encode(array("carts"=>$cartArr, "allTotalAmt"=>$allTotalAmt));
	    exit();
	}
	if($_POST['type'] == 'remove-cart') {
		$user = $_POST['user_id'];
		$id = 'PID-'.$_POST['prdID'];
		$color = $_POST['color'];
		$qty = $_POST['qty'];
		$siz = $_POST['siz'];
		$sql = $auth->sqlUpdate("DELETE FROM tbl_cart WHERE user=? AND product=? AND type=? AND color=? AND quantity=? AND siz=? AND status=?", "ssssssi", $user,$id,'cart',$color,$qty,$siz,1);
		if($sql){
			$cartArr = array("error"=>false, "msg"=>"Item Removed from cart!");
		}else{
			$cartArr = array("error"=>true, "msg"=>"Failed to remove item, please try again");
		}
		echo json_encode($cartArr);
		exit();
	}
	if($_POST['type'] == 'update-cart'){
		$user_id = $_POST['user_id'];
		$pid = "PID-".$_POST['prod_id'];
		$qty = $_POST['qty'];
		$color = $_POST['color'];
		$siz = $_POST['siz'];
		$sql = $auth->sqlUpdate("UPDATE tbl_cart set quantity=? where user=? AND product=? AND type=? AND color=? AND siz=? AND status=?", "ssssssi", $qty,$user_id,$pid,"cart",$color,$siz,1);
		if($sql){
			$cartArr = array("error"=>false, "msg"=>"Item Updated!");
		}else{
			$cartArr = array("error"=>true, "msg"=>"Failed to update item, please try again");
		}
		echo json_encode($cartArr);
		exit();
	}
	if($_POST['type'] == 'checkout'){
		$res = $AddrArr = $checkoutArr = array();
		$user_id = $_POST['user_id'];
		$sql = $auth->getData(true, "tbl_cart", array("user"=>$user_id,"type"=>"cart","status"=>1));
		if ($sql) {
			$carts = $sql;
			$item_shops = array();
            $cart_total = $shipping = $cnt = 0;
            foreach ($carts as $cart) {
				if (mubbi_buyer_owns_shop($auth, $user_id, $cart['shop'] ?? '')) {
					echo json_encode(array('error'=>true, 'msg'=>mubbi_self_purchase_message(), 'checkout_list'=>[], 'address'=>[], 'result'=>[]));
					exit();
				}
				$cnt++;
				$product = $auth->getData(false,'tbl_product',array('product'=>$cart["product"]));
				$cart_total += $cart["quantity"]*$product["price"];
				if (!in_array($cart['shop'], $item_shops)) {
					$item_shops[] = $cart["shop"];
				}
				$get_shop = $auth->getData('business','tbl_shop',array('shop'=>$cart["shop"]));
				$bizRow = $get_shop !== false ? $auth->getData(false,'tbl_business',array('business'=>$get_shop)) : false;
				$bizVerified = $bizRow !== false && function_exists('mubbi_biz_verified_from_row') ? mubbi_biz_verified_from_row($bizRow) : false;
				$bizName = "from: ".$auth->getData('name','tbl_business',array('business'=>$get_shop))." - ".$auth->getData('state','tbl_shop',array('shop'=>$cart["shop"]));
				$price = $auth->naira($product["price"]*$cart["quantity"]);
				$qty = "x ".$cart["quantity"];
				$get = array("item_name"=>$product["name"],"biz_name"=>$bizName,"bizVerified"=>$bizVerified,"price"=>$price,"qty"=>$qty);
				array_push($checkoutArr,$get);
			}
			$sub = $auth->naira($cart_total);
			$ship = $auth->naira($shipping);
			$total = $auth->naira($cart_total+$shipping);

			$payment_options = mubbi_checkout_payment_options($auth, $item_shops);
			$pay_on_delivery = $payment_options['cash'];

			$res = array(
				"subTotal"=>$sub,
				"shipping"=>$ship,
				"total"=>$total,
				"pay_on_delivery"=>$pay_on_delivery,
				"payment_options"=>$payment_options,
			);
		}

		$addresses = $auth->getData('table',"tbl_address WHERE user='$user_id' AND status!=2");
		if ($addresses !== false) {
		foreach ($addresses as $address) {
			$AddrArr[] = $address["address"];
		} }
		echo json_encode(array("checkout_list"=>$checkoutArr, "address"=>$AddrArr,"result"=>$res));
		exit();
	}
	
	if($_POST['type'] == 'place-order'){
		$user_id = $_POST['user_id'];
		$type = $auth->XSS($_POST['payment']);
		$pay_type = '';
		if ($type == 'bank') {$pay_type = 0;}
		if ($type == 'cash') {$pay_type = 1;}
		if ($type == 'online') {$pay_type = 2;}
		if ($pay_type === '') {
			echo json_encode(array('error'=>true,"msg"=>"Please select a valid payment method."));
			exit();
		}
		$item_shops = array();
		$cart_shops_sql = $auth->sqlSelect('SELECT DISTINCT shop FROM tbl_cart WHERE user=? AND type=? AND status=1', 'ss', $user_id, 'cart');
		if ($cart_shops_sql && $cart_shops_sql->num_rows > 0) {
			while ($row = $cart_shops_sql->fetch_assoc()) {
				$item_shops[] = $row['shop'];
			}
		}
		if (count($item_shops) === 0) {
			echo json_encode(array('error'=>true,"msg"=>"Failed to create your order, no items found in cart."));
			exit();
		}
		foreach ($item_shops as $shopId) {
			if (mubbi_buyer_owns_shop($auth, $user_id, $shopId)) {
				echo json_encode(array('error'=>true, 'msg'=>mubbi_self_purchase_message()));
				exit();
			}
		}
		$payment_options = mubbi_checkout_payment_options($auth, $item_shops);
		$allowed = array(
			'bank' => $payment_options['bank'],
			'cash' => $payment_options['cash'],
			'online' => $payment_options['online'],
		);
		if (empty($allowed[$type])) {
			echo json_encode(array('error'=>true,"msg"=>"This payment method is not available for one or more sellers in your cart."));
			exit();
		}
		if (isset($_POST['overrideshipto']) && $_POST['overrideshipto'] == 'on') {
			$state = $auth->XSS($_POST['state']);
			$lga = $auth->XSS($_POST['lga']);
			$address = $auth->XSS($_POST['address']);
			$info = $auth->XSS($_POST['info']);
			if (empty($state) || empty($lga) || empty($address)) {
				echo json_encode(array('error'=>true,"msg"=>"State, City and Address are required, please try again"));
				exit();
			}
			if(!preg_match("/^[a-zA-Z0-9.,:; -]*$/",$address) || strlen($address)<10){
				echo json_encode(array('error'=>true,"msg"=>"Special characters are not allowed in address, please try again"));
				exit();
			}
		} else {
			// get details from address tb nd override those var
			$shipto = $_POST['shipto'];
			// Try to find address by string first (Android app sends address string)
			$_address = $auth->getData(false,'tbl_address',array('address'=>$shipto, 'user'=>$user_id));
			// If not found, try by ID (website sends address ID)
			if ($_address === false) {
				$_address = $auth->getData(false,'tbl_address',array('id'=>$shipto, 'user'=>$user_id));
			}
			if ($_address !== false && $_address["user"] == $user_id) {
				$state = $_address['state'];
				$lga = $_address['lga'];
				$address = $_address['address'];
				$info = $_address['info'];
			} else {
				echo json_encode(array('error'=>true,"msg"=>"Please select your delivery address to continue."));
				exit();
			}
		}
		$notes =$auth->XSS($_POST['notes']);
		$cart_total = $shipping = 0;
		// get all shop id and store in arr
		$cart_sql = $auth->sqlSelect('SELECT * FROM tbl_cart WHERE user=? AND type=? AND status=1', 'ss', $user_id,'cart');
        if ($cart_sql && $cart_sql->num_rows > 0) {
        	$orders = array();
        	while ($cart = $cart_sql->fetch_assoc()) {
                $each_price = $auth->getData('price','tbl_product',array('product'=>$cart["product"]));
                
                // FIXED: Comment out shipping validation to match website implementation
                // $ship_price = $auth->sqlSelect('SELECT price FROM tbl_shipment WHERE shop=? AND state=?', 'ss', $cart["shop"],$state)->fetch_assoc();
                // if (!is_null($ship_price)) {
				//	$shipping = $cart["quantity"]*$ship_price["price"];
                // } else {
                // 	echo json_encode(array('error'=>true,"msg"=>"Failed, Seller does not ship to an item in your order."));
                // 	exit();
                // }
                
                $cart_total = $cart["quantity"]*$each_price;
    			$orders[$cart["shop"]][] = array("cart"=>$cart["id"],"amount"=>$cart_total,"fee"=>$shipping,"qty"=>$cart["quantity"],"prod"=>$cart["product"]);
        	}
			foreach ($orders as $shop => $order_data) {
				$order_id = 'OID-'.str_shuffle(rand(11111111111,99999999999));
				$total_price = 0;
				$total_fee = 0;
				foreach ($order_data as $_data) {
					$total_price += $_data["amount"];
					$total_fee += $_data["fee"];
					$order_cart_sql = $auth->sqlInsert('INSERT INTO tbl_order_cart_item(order_id,cart) VALUES(?,?)','ss',$order_id,$_data["cart"]);
					if ($order_cart_sql !== -1) {
						$auth->sqlUpdate("UPDATE tbl_cart SET status=2 WHERE id=?", "s", $_data["cart"]);
						$auth->sqlUpdate("UPDATE tbl_product SET quantity=quantity-".$_data['qty']." WHERE product=?", "s", $_data['prod']);
					}
				}
				$order_sql = $auth->sqlInsert('INSERT INTO tbl_order(order_id,shop,user,state,lga,address,info,notes,amt,fees,pay_on_delivery,payment_method,created,updated) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)','ssssssssiiisss',$order_id,$shop,$user_id,$state,$lga,$address,$info,$notes,$total_price,$total_fee,$pay_type,$type,time(),time());
			}
			echo json_encode(array('error'=>false,"msg"=>"Your order was successfully placed."));
			exit();
        } else {
        	echo json_encode(array('error'=>true,"msg"=>"Failed to create your order, no items found in cart."));
        	exit();
        }
	}
}
