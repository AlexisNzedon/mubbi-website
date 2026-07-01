<?php
   require_once'inc/header.php';
?>
<div class="wrapper">
  <div class="preloader"></div>

  <?php
      require_once'inc/nav.php';
   ?>
  
  <!-- Inner Page Breadcrumb -->
  <section class="inner_page_breadcrumb">
    <div class="container">
      <div class="row">
        <div class="col-xl-6">
          <div class="breadcrumb_content">
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page"><a href="#">Wishlist</a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php
    if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
  ?>

	<!-- Shop Checkouts Content -->
	<section class="shop-cart pt30 shopping_cart_area">
		<div class="container">
      <div class="row mt15">
        <div class="col-xl-12">
          <div class="account_user_deails pl40 pl0-lg">
            <h2 class="title mb30">Wishlist</h2>
            <div class="row" id="wishList">
              <?php $sql = $auth->getData("table","tbl_cart where type='wishlist' and user='".$user_data['unique_id']."'");if($sql !== false){foreach($sql as $cart){
                $pro = $auth->getData(false,"tbl_product",array("product"=>$cart['product']));
                $prod = $auth->getData(false,"tbl_product_details",array("product_id"=>$cart['product']));
                $pImg = $auth->getData("tableAll","tbl_product_details where product_id='".$cart['product']."' and input_name='0'");
                $shop_id = $auth->getData(false,"tbl_product_shop",array("product"=>$cart['product']));
                $shop = $auth->getData(false,"tbl_shop",array("shop"=>$shop_id['shop']));
                $biz = $auth->getData(false,"tbl_business",array("business"=>$shop['business']));
                ?>
              <div class="col-sm-3 col-lg-3 col-x1 p0">
                <div class="shop_item bdr1 wishlist_style">
                  <div class="close_list" style="z-index: 9999;" id="wishClose" name="<?php echo $cart['id'] ?>"><span class="flaticon-close"></span></div>
                  <div class="thumb pb30">
                    <a href="<?php echo $auth->generate_url("product/".$pro['slug']) ?>"><img src="<?php echo $auth->generate_url('asset/img/product/'.$pImg['input_value']); ?>" alt="<?php echo $pro['name'] ?> Image"></a>
                  </div>
                  <div class="details">
                    <div class="sub_title"><a href="<?php echo $auth->generate_url("business/".$biz['slug']) ?>"><?php echo $biz['name'] ?></a></div>
                    <div class="title"><a href="<?php echo $auth->generate_url("product/".$pro['slug']) ?>"><?php echo $pro['name'] ?></a></div>
                    <div class="si_footer">
                      <div class="price"><?php echo  $auth->naira($pro['price']) ?> <small><del><?php echo $auth->naira($pro['old_price']) ?></del></small></div>
                    </div>
                  </div>
                </div>
              </div>
            <?php }} else { ?>
              <br><br><br><br>
              <div class="container ui_kit_message_box">
                  <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> You do not have any items on your wishlist.
                     <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                  </div>
               </div>
              <br><br><br><br>
              <?php } ?>
            </div>
          </div>
        </div>
      </div>
		</div>
	</section>
  <?php } else { ?>
    <br><br><br><br>
    <div class="container ui_kit_message_box">
        <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> You need to be logged in to access the wishlist page.
           <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
        </div>
     </div>
    <br><br><br><br>
  <?php } ?>

<?php
   require_once'inc/footer.php';
?>