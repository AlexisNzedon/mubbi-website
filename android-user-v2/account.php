<?php
require_once __DIR__ . '/api_bootstrap.php';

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
	    $reviews = $auth->countRows("SELECT * from tbl_reviews where user='$user_id'");

	    echo json_encode(array("amount"=>$auth->naira($total),"wish"=>$wish,"cart"=>$cart,"order"=>$orders,"reviews"=>$reviews));
	    exit();
	}

	if ($_POST['type'] == 'closeAccount') {
		$user_id = $auth->XSS($_POST['user_id']);
		$password = $_POST['password'] ?? '';
		$user = $auth->getData(false, 'tbl_user', ['unique_id' => $user_id]);
		if ($user === false || !password_verify($password, $user['password'])) {
			echo json_encode(['error' => true, 'msg' => 'Invalid password.']);
			exit();
		}
		$ok = $auth->sqlUpdate('UPDATE tbl_user SET account_status=2 WHERE unique_id=?', 's', $user_id);
		if ($ok) {
			echo json_encode(['error' => false, 'msg' => 'Account closed successfully.']);
		} else {
			echo json_encode(['error' => true, 'msg' => 'Failed to close account.']);
		}
		exit();
	}
}
