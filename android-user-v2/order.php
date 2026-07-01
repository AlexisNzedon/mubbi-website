<?php
require_once __DIR__ . '/api_bootstrap.php';

if($_SERVER['REQUEST_METHOD'] == "POST"){
    
	if($_POST['type'] == "order"){
		$user_id = $auth->XSS($_POST['user_id']);
		$orderArr = array();

		// List: active orders only. Single order by id: include cancelled (status 5), exclude deleted (3).
		if (isset($_POST['order_id']) && trim($_POST['order_id']) !== '') {
			$lookup_id = str_replace(array('OID-', '#'), '', $_POST['order_id']);
			$lookup_id = $auth->XSS($lookup_id);
			$sql = $auth->getData("table","tbl_order where user='$user_id' and order_id='OID-$lookup_id' and status<>3");
		} else {
			$sql = $auth->getData("table","tbl_order where user='$user_id' and status<>3 and status<>5 ORDER BY updated DESC, created DESC");
		}
		if($sql){foreach($sql as $order){
			$carts = $auth->getData("table","tbl_order_cart_item where order_id='".$order['order_id']."'");
			
			// Skip if no cart items found
			if(!$carts || empty($carts)){
				continue;
			}
			if($order['pay_on_delivery'] == 0){
				$stat = "Bank Transfer";
			}else if($order['pay_on_delivery'] == 1){
				$stat = "Pay on delivery";
			}else{
				$stat = "Online Payment";
			}
			if($order['status'] == 0){
			   if($order['paid'] == 2){
					$stat_pay = "Payment Successful";
			   }else{
					$stat_pay = "Pending";
			   }
			}else if($order['status'] == 1){
				if($order['paid'] == 2){
					$stat_pay = "Proof submitted — awaiting seller";
				}else if($order['paid'] == 1){
					$stat_pay = "Payment confirmed";
				}else{
					$stat_pay = "Order Accepted";
				}
			}else if($order['status'] == 2){
				$stat_pay = "Order has been shipped";
			}else if($order['status'] == 5){
				$stat_pay = "Cancelled";
			}else{
				$stat_pay = "Cancelled";
			}

			$order_pay = $order_confirm = $order_dispute = $order_cancel = 0;
			
			// Pay button: Show only when payment is not successful (paid != 1 and paid != 2)
			if($order['paid'] == 0){
	            $order_pay = 1;
	        }
	        
			// Confirm button: Only show when order is delivered/shipped (status == 2)
			if($order['status'] == 2){
	            $order_confirm = 1;
	        }
	        
	        // Dispute button: Show when order is not pending and not cancelled, and payment was made
	        if($order['status'] <> 0 && $order['status'] <> 4 && ($order['paid'] == 1 || $order['paid'] == 2)){
	        	$order_dispute = 1;
	        }
	        
	        // Cancel button: Show when buyer has NOT paid yet (regardless of seller's actions)
	        // Buyer can cancel anytime before payment, even if seller accepted or added shipping
	        if($order['paid'] == 0 && $order['status'] != 5){
	        	$order_cancel = 1;
	        }

			$pro_name = array();
			$shop = null;
			$biz = null;

			foreach ($carts as $cart_id) {
				$cart = $auth->getData(false,"tbl_cart",array("id"=>$cart_id['cart']));
				
				// Skip this cart item if it doesn't exist, but continue processing other items
				if(!$cart){
					continue;
				}
				
				// Get shop and business (only fetch once, use first valid one)
				if(!$shop){
					$shop = $auth->getData(false,"tbl_shop",array("shop"=>$cart['shop']));
				}
				if(!$biz && $shop){
					$biz = $auth->getData(false,"tbl_business",array("business"=>$shop['business']));
				}
				
				$product_name = $auth->getData('name','tbl_product',array('product'=>$cart["product"]));
				if($product_name){
					$pro_name[] = $product_name;
				}
			}
			
			// If no products found, use placeholder so order still shows
			if(empty($pro_name)){
				$pro_name[] = "Order Items";
			}
     	
     		// If shop or business not found, use defaults
			if(!$biz){
				$biz = array('name' => 'Unknown Business');
			}

     		$pro_name = implode(', ', $pro_name);


	      	// Check if shipping fee has been added (fees > 0 means shipping fee was added)
	      	$has_shipping_fee = ($order['fees'] > 0) ? 1 : 0;
	      	$shipping_fee_amount = $auth->naira($order['fees']);
	      	
	      	$order_ts = max((int)$order['created'], (int)$order['updated']);
	      	$res = array("order_id"=>"#".str_replace("OID-","",$order['order_id']),"order_date"=>$auth->getDate($order['created'],"unix"),"order_ts"=>$order_ts,"product_name"=>$pro_name,"biz_name"=>$biz['name'],"biz_id"=>isset($biz['business']) ? $biz['business'] : '',"bizVerified"=>function_exists('mubbi_biz_verified_from_row') ? mubbi_biz_verified_from_row($biz) : false,"amount"=>$auth->naira($order['amt']+$order['fees']),"pay_method"=>$stat,"payment_method"=>isset($order['payment_method']) ? $order['payment_method'] : '',"pay_status"=>$stat_pay,"ship_address"=>$order['address'],"order_pay"=>$order_pay,"order_confirm"=>$order_confirm,"order_dispute"=>$order_dispute,"order_cancel"=>$order_cancel,"shipping_fee"=>$shipping_fee_amount,"has_shipping_fee"=>$has_shipping_fee);
	      	array_push($orderArr,$res);
		}}


	    echo json_encode(array("order"=>$orderArr));
	    exit();
	}
	if($_POST['type'] == "make_payment"){
		$orderArr = array();
		$id = $auth->XSS($_POST['order_id']);
		$user_id = $auth->XSS($_POST['user_id']);
		$user_data = $auth->getData(false,'tbl_user',array('unique_id'=>$user_id));
		if($id == "All"){
		    $orders = $auth->getData(true,'tbl_order',array('user'=>$user_id,'status'=>0));
		}else{
		    $orders = $auth->getData(true,'tbl_order',array('user'=>$user_id,'order_id'=>"OID-".$id));
		}
		if ($orders !== false) {
			$cnt = 0;
			foreach ($orders as $order) {
				$prodArr = array();
				$cnt++;
				$shop = $auth->getData(false,'tbl_shop',array('shop'=>$order["shop"]));
				$business = $auth->getData(false,'tbl_business',array('business'=>$shop["business"]));

				$order_id = str_replace('OID-','',$order["order_id"]);
				$date = $auth->getDate($order["created"],'unix').' - '.$auth->getTime($order["created"],'unix');
				$vendor = $business["name"];
				$vendor_addr = $shop["address"].', '.$shop["lga"].', '.$shop["state"].'.';
				$due_date = $auth->getDate(($order["created"]+86340),'unix').' - '.$auth->getTime(($order["created"]+86340),'unix');
				$buyer = $user_data["first_name"].' '.$user_data["last_name"];
				$buyer_addr = $order["address"].', '.$order["lga"].', '.$order["state"].'.';

				$order_items = $auth->getData(true,'tbl_order_cart_item',array('order_id'=>$order["order_id"]));
				foreach ($order_items as $item) {
					$cart_item = $auth->getData(false,'tbl_cart',array('id'=>$item["cart"]));
					$product = $auth->getData(false,'tbl_product',array('product'=>$cart_item["product"]));

					$color = $cart_item["color"]==''?'':$cart_item["color"];
					$size = $cart_item["siz"]==''?'':' - '.$cart_item["siz"];
					$prod_name = $product["name"]." x ".$cart_item["quantity"]." ".$color." ".$size;
					$price = $auth->naira($product["price"]);

					$ship_fee = $auth->getData('price','tbl_shipment',array('shop'=>$order["shop"],'state'=>$order["state"]));
					$total_ship = $ship_fee*$cart_item["quantity"];
					$shipping = $auth->naira($total_ship);
					$total = $auth->naira(($cart_item["quantity"]*$product["price"])+$total_ship);
					$res = array("prod_name"=>$prod_name,"price"=>$price,"shipping"=>$shipping,"total"=>$total);
					array_push($prodArr,$res);
				}

				$totalAmt = $auth->naira($order["amt"]+$order["fees"]);
				if($order["payment_method"] == 'bank') {
					$method = false;
					if ($shop["payment_method"] != '') {
					  $method = $auth->getData(false,'tbl_payment_methods',array('method'=>$shop["payment_method"]));
					} else {
					  if ($business["payment_method"] != '') {
					    $method = $auth->getData(false,'tbl_payment_methods',array('method'=>$business["payment_method"]));
					  }
					}
					if ($method !== false) {
						$acc_name = $method["account_name"];
						$bank_name = $method["bank"];
						$acc_no = $method["account_number"];
					}else{
						$acc_name = "Click Here to send a message to seller for bank payment information.";
						$bank_name = "";
						$acc_no = "";
					}
				}else{
					$acc_name = "";
					$bank_name = "";
					$acc_no = "";
				}
				$contact = "+(234) 070 7722 2747";
				$get = array("order_id"=>$order_id, "order_date"=>$date, "vendor"=>$vendor, "vendor_address"=>$vendor_addr, "due_date"=>$due_date, "buyer"=>$buyer, "buyer_address"=>$buyer_addr, "total_amt"=>$totalAmt, "acc_name"=>$acc_name, "bank_name"=>$bank_name, "acc_no"=>$acc_no, "mubbi_contact"=>$contact,"products"=>$prodArr);
				array_push($orderArr,$get);
			}
		}

		echo json_encode(array("order_lists"=>$orderArr));
		exit();
	}
	if($_POST['type'] == "invoice"){
		$user_id = $auth->XSS($_POST['user_id']);
		$orderArr = array();

		$sql = $auth->getData("table","tbl_order where user='$user_id' and (status=3 or status=5 or status=4) ORDER BY updated DESC, created DESC");
		if($sql){foreach($sql as $order){
        	$carts = $auth->getData("table","tbl_order_cart_item where order_id='".$order['order_id']."'");
			$dispute_day = $order['updated'] + 86400*11;
			if($order['status'] == 3){
				$stat = "Delivered";
			}else if($order['status'] == 5){
				$stat = "Cancelled by Me";
			}else if($order['status'] == 4){
				$stat = "Dispute";
			}else{
				$stat = "Invalid Order";
			}

			$order_id = str_replace('OID-','',$order["order_id"]);

			$order_print = $order_confirm = $order_dispute = $order_cancel = 0;
			if($order['status'] == 3){ if(time() < $dispute_day){
	            $order_dispute = 1;
			}}
			if($order['status'] <> 5){
				$order_print = 1;
	        }

			$pro_name = array();

			foreach ($carts as $cart_id) {
				$cart = $auth->getData(false,"tbl_cart",array("id"=>$cart_id['cart']));
				$shop = $auth->getData(false,"tbl_shop",array("shop"=>$cart['shop']));
				$biz = $auth->getData(false,"tbl_business",array("business"=>$shop['business']));
	        	$pro_name[] = $auth->getData('name','tbl_product',array('product'=>$cart["product"]));
	     	}

	     	$pro_name = implode(', ', $pro_name);

			$res = array("invoice_id"=>"#".str_replace("OID-","",$order['order_id']),"invoice_date"=>$auth->getDate($order['updated'],"unix"),"product_name"=>$pro_name,"biz_name"=>$biz['name'],"amount"=>$auth->naira($order['amt']+$order['fees']),"status"=>$stat,"ship_address"=>$order['address'],"invoice_print"=>$order_print,"invoice_dispute"=>$order_dispute);
			array_push($orderArr,$res);
        }}

	    echo json_encode(array("order"=>$orderArr));
	    exit();
	}

	if($_POST['type'] == "invoice_print"){
		$invoiceArr = array();
		$id = $auth->XSS($_POST['order_id']);
		$user_id = $auth->XSS($_POST['user_id']);
		$user_data = $auth->getData(false,'tbl_user',array('unique_id'=>$user_id));
		$orders = $auth->getData(true,'tbl_order',array('user'=>$user_id,'order_id'=>"OID-".$id));
		if ($orders !== false) {
			$cnt = 0;
			foreach ($orders as $order) {
				$prodArr = array();
				$cnt++;
				$shop = $auth->getData(false,'tbl_shop',array('shop'=>$order["shop"]));
				$business = $auth->getData(false,'tbl_business',array('business'=>$shop["business"]));

				$order_id = str_replace('OID-','',$order["order_id"]);
				$date = $auth->getDate($order["created"],'unix').' - '.$auth->getTime($order["created"],'unix');
				$vendor = $business["name"];
				$vendor_addr = $shop["address"].', '.$shop["lga"].', '.$shop["state"].'.';
				$pay_date = $auth->getDate($order["updated"],'unix').' - '.$auth->getTime($order["updated"],'unix');
				$buyer = $user_data["first_name"].' '.$user_data["last_name"];
				$buyer_addr = $order["address"].', '.$order["lga"].', '.$order["state"].'.';

				$order_items = $auth->getData(true,'tbl_order_cart_item',array('order_id'=>$order["order_id"]));
				foreach ($order_items as $item) {
					$cart_item = $auth->getData(false,'tbl_cart',array('id'=>$item["cart"]));
					$product = $auth->getData(false,'tbl_product',array('product'=>$cart_item["product"]));

					$color = $cart_item["color"]==''?'':$cart_item["color"];
					$size = $cart_item["siz"]==''?'':' - '.$cart_item["siz"];
					$prod_name = $product["name"]." x ".$cart_item["quantity"]." ".$color." ".$size;
					$price = $auth->naira($product["price"]);

					$ship_fee = $auth->getData('price','tbl_shipment',array('shop'=>$order["shop"],'state'=>$order["state"]));
					$total_ship = $ship_fee*$cart_item["quantity"];
					$shipping = $auth->naira($total_ship);
					$total = $auth->naira(($cart_item["quantity"]*$product["price"])+$total_ship);
					$res = array("prod_name"=>$prod_name,"price"=>$price,"shipping"=>$shipping,"total"=>$total);
					array_push($prodArr,$res);
				}

				$totalAmt = $auth->naira($order["amt"]+$order["fees"]);
				$contact = "+(234) 070 7722 2747";
				$get = array("order_id"=>$order_id, "order_date"=>$date, "vendor"=>$vendor, "vendor_address"=>$vendor_addr, "payment_date"=>$pay_date, "buyer"=>$buyer, "buyer_address"=>$buyer_addr, "total_amt"=>$totalAmt, "mubbi_contact"=>$contact,"products"=>$prodArr);
				array_push($invoiceArr,$get);
			}
		}

		echo json_encode(array("invoice_lists"=>$invoiceArr));
		exit();
	}
	if($_POST['type'] == "order_confirm_cancel"){
		$user_id = $auth->XSS($_POST['user_id']);
		$order_id = "OID-".$auth->XSS($_POST['order_id']);
		$value = $auth->XSS($_POST['value']);
		$order_type = $auth->XSS($_POST['order_type']);

		if($order_type == "confirm"){
			$sql = $auth->sqlUpdate("UPDATE tbl_order set status=?, updated=? where order_id=?", "sss", 3,time(),$order_id);
			if ($sql !== -1) {
				$orderArr = array('error'=>false,"msg"=>"Order Delivery Confirmed");
			} else {
				$orderArr = array('error'=>true,"msg"=>"Order Confirmation has failed, try again later");
			}
			echo json_encode($orderArr);
			exit();
		}else{
			$order = $auth->getData(false,"tbl_order",array("order_id"=>$order_id));
			if($order['paid'] == 1 || $order['paid'] == 2){
				$orderArr = array('error'=>true,"msg"=>"Payment detected! Cannot cancel paid orders.");
				echo json_encode($orderArr);
				exit();
			}
			// Allow cancellation for pending (0) and accepted (1) orders
			if($order['status'] != 0 && $order['status'] != 1){
				$orderArr = array('error'=>true,"msg"=>"Order cannot be cancelled at this stage.");
				echo json_encode($orderArr);
				exit();
			}
			
			$order_carts = $auth->getData(true,"tbl_order_cart_item",array("order_id"=>$order_id));
			foreach($order_carts as $order_cart){
				$carts = $auth->getData(false,"tbl_cart", array("id"=>$order_cart['cart']));
				$auth->sqlUpdate("UPDATE tbl_product set quantity=quantity+'".$carts['quantity']."' where product=?", "s",$carts['product']);
			}

			$sql = $auth->sqlUpdate("UPDATE tbl_order set status=?, updated=? where order_id=?", "sss", 5,time(),$order_id);
			if ($sql !== -1) {
				$orderArr = array('error'=>false,"msg"=>"Order Cancelled!!!");
			} else {
				$orderArr = array('error'=>true,"msg"=>"Failed to Cancel Order!, Order Confirmation has failed, try again later");
			}
			echo json_encode($orderArr);
			exit();
		}
	}

	if($_POST['type'] == "have-paid-no-pop"){
		$popArr = array();
		$id = 'OID-'.$auth->XSS($_POST['order_id']);
		$sql = $auth->sqlUpdate('UPDATE tbl_order SET paid=2 WHERE order_id=?', 's', $id);
		if ($sql) {
			$popArr = array('error'=>false,"msg"=>"Seller will be notified of your payment.");
		} else {
			$popArr = array('error'=>true,"msg"=>"There was an error uploading your image, please try again.");
		}
		echo json_encode($popArr);
		exit();
	}

	if($_POST['type'] == "update_payment_status"){
		$popArr = array();
		$order_id = $auth->XSS($_POST['order_id']);
		$transaction_reference = $auth->XSS($_POST['transaction_reference']);
		$user_id = $auth->XSS($_POST['user_id']);
		
		// Remove # from order_id if present
		$clean_order_id = str_replace('#', '', $order_id);
		$id = 'OID-' . $clean_order_id;
		
		// Update order as paid (paid=1 for online payment)
		$sql = $auth->sqlUpdate('UPDATE tbl_order SET paid=1 WHERE order_id=? AND user=?', 'ss', $id, $user_id);
		if ($sql) {
			$popArr = array('error'=>false,"msg"=>"Order payment status updated successfully.");
		} else {
			$popArr = array('error'=>true,"msg"=>"Failed to update order payment status.");
		}
		echo json_encode($popArr);
		exit();
	}
}
