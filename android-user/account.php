<?php
require_once'../asset/php/Auth.php';
if($_SERVER['REQUEST_METHOD'] == "POST"){
	//LOGIN ARRAY
	if($_POST['type'] == "account"){
		$user_id = $auth->XSS($_POST['user_id']);

		$total=0;
      $sql = $auth->getData("table","tbl_order where user='$user_id' and paid=1");
      if($sql){ foreach($sql as $order){
	      $total += $order['amt'];
	    }}

	    $orders = $auth->countRows("SELECT * from tbl_order where  user='$user_id' and status <> 3 and status <> 5");
	    $cart = $auth->countRows("SELECT * from tbl_cart where  user='$user_id' and type='cart' and status=1");
	    $wish = $auth->countRows("SELECT * from tbl_cart where  user='$user_id' and type='wishlist'");

	    echo json_encode(array("amount"=>$auth->naira($total),"wish"=>$wish,"cart"=>$cart,"order"=>$orders));
	}
}