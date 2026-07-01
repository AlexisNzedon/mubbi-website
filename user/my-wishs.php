<?php
  require_once'inc/header.php';
  $sidebar_wish = 'active';
  require_once'../inc/nav.php';
  require_once'../inc/nav-cat.php';
?>
	<!-- Our Dashbord -->
	<section class="our-dashbord dashbord pb80">
    <div class="container">
      <div class="row">
        <div class="col-lg-3 col-xl-2 dn-md">
          <?php require_once'inc/sidebar.php'; ?>
        </div>
        <div class="col-lg-9 col-xl-10">
          <?php require_once'inc/sidebar-mobile.php'; ?>
          <div class="row">
            <div class="col-xl-12">
              <div class="account_user_deails pl40 pl0-lg">
                <h2 class="title mb30">Wishlist</h2>
                <div class="row" id="wishList">
                  <?php $sql = $authed->getData("table","tbl_cart where type='wishlist' and user='".$user_data['unique_id']."'");if($sql){foreach($sql as $cart){
                    $pro = $authed->getData(false,"tbl_product",array("product"=>$cart['product']));
                    $prod = $authed->getData(false,"tbl_product_details",array("product_id"=>$cart['product']));
                    $pImg = $authed->getData("tableAll","tbl_product_details where product_id='".$cart['product']."' and input_name='0'");
                    $shop_id = $authed->getData(false,"tbl_product_shop",array("product"=>$cart['product']));
                    $shop = $authed->getData(false,"tbl_shop",array("shop"=>$shop_id['shop']));
                    $biz = $authed->getData(false,"tbl_business",array("business"=>$shop['business']));
                    ?>
                  <div class="col-sm-3 col-lg-3 col-x1 p0">
                    <div class="shop_item bdr1 wishlist_style">
                      <div class="close_list" style="z-index: 9999;" id="wishClose" name="<?php echo $cart['id'] ?>"><span class="flaticon-close"></span></div>
                      <div class="thumb pb30">
                        <a href="<?php echo $authed->generate_url("product/".str_replace("PID-", "", $pro['product'])) ?>"><img src="<?php echo $authed->generate_url('asset/img/product/'.$pImg['input_value']); ?>" alt="<?php echo $pro['name'] ?> Image"></a>
                      </div>
                      <div class="details">
                        <div class="sub_title"><a href="<?php echo $authed->generate_url("business/".$biz['slug']) ?>"><?php echo $biz['name'] ?></a></div>
                        <div class="title"><a href="<?php echo $authed->generate_url("product/".str_replace("PID-", "", $pro['product'])) ?>"><?php echo $pro['name'] ?></a></div>
                        <div class="si_footer">
                          <div class="price"><?php echo  $authed->naira($pro['price']) ?> <small><del><?php echo $authed->naira($pro['old_price']) ?></del></small></div>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php }} ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  
  <?php require_once'inc/footer.php'; ?>