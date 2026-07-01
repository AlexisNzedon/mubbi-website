<?php
require_once'../asset/php/Auth.php';
if($_SERVER['REQUEST_METHOD'] == "POST"){
	//LOGIN ARRAY
	if($_POST['type'] == "wishlist"){
		$user_id = $auth->XSS($_POST['user_id']);
		$wisharray = array();
		$sql = $auth->getData("table","tbl_cart where type='wishlist' and user='$user_id'");
		if($sql){foreach($sql as $cart){
            $pro = $auth->getData(false,"tbl_product",array("product"=>$cart['product']));
            $prod = $auth->getData(false,"tbl_product_details",array("product_id"=>$cart['product']));
            $pImg = $auth->getData("tableAll","tbl_product_details where product_id='".$cart['product']."' and input_name='0'");
            $shop_id = $auth->getData(false,"tbl_product_shop",array("product"=>$cart['product']));
            $shop = $auth->getData(false,"tbl_shop",array("shop"=>$shop_id['shop']));
            $biz = $auth->getData(false,"tbl_business",array("business"=>$shop['business']));

	        $wishArr = array("wishID"=>$cart['id'], "bizID"=>$biz['business'], "bizSlug"=>$biz['slug'], "prodID"=>$pro['product'], "prodSlug"=>$pro['slug'], "product"=>$pro['name'], "biz"=>$biz['name'], "price"=>$auth->naira($pro['price']), "wishImg"=>$auth->generate_url('asset/img/product/'.$pImg['input_value']));
	        array_push($wisharray, $wishArr);
	    }}

	    echo json_encode(array("wish"=>$wisharray));
	    exit();
	}
	if($_POST['type'] == 'remove_wishlist'){
		$user_id = $auth->XSS($_POST['user_id']);
		$id = $auth->XSS($_POST['prodID']);
		$sql = $auth->sqlUpdate("DELETE from tbl_cart where product=? and user=? and type=?","sss",$id,$user_id,"wishlist");
		if ($sql !== -1) {
			$wishArr = array('error'=>false,"msg"=>"Item Removed From Wishlist","wish"=>"false");
		} else {
			$wishArr = array('error'=>true,"msg"=>"Failed to remove item from wishlist, try again later");
		}

		echo json_encode($wishArr);
		exit();
	}

	if($_POST['type'] == "wishAdd"){
		$user = $auth->XSS($_POST['user_id']);
		$prod_id = $auth->XSS($_POST['prodID']);
		$get_shop = $auth->getData('shop','tbl_product_shop',array('product'=>$prod_id));
		
        $sqlRow = $auth->sqlSelect('SELECT product FROM tbl_cart WHERE user=? AND product=? AND type=? AND status=1', 'sss', $user,$prod_id,'wishlist');
        if ($sqlRow->num_rows < 1) {
            $sql = $auth->sqlInsert('INSERT INTO tbl_cart VALUES(NULL,?,"wishlist",?,?,"","","",1,?)', 'ssss', $user,$prod_id,$get_shop,time());
            if($sql !== -1){
            	$wishArr = array("error"=>false,"msg"=>"Item has been added to wishlist","wish"=>"true");
            }else{
            	$wishArr = array("error"=>true, "msg"=>"Failed to add item to wishlist, please try again.");
            }
        }else{
        	$wishArr = array("error"=>true,"msg"=>"Item already added to wishlist!");
        }

        echo json_encode($wishArr);
        exit();
	}
}