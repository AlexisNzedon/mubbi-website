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
              <li class="breadcrumb-item active" aria-current="page"><a href="#">Cart</a></li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php
    $_cart = array();
    if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
        $sql = $auth->sqlSelect('SELECT * FROM tbl_cart WHERE user="'.$_SESSION['loggedUser']["userID"].'" AND type="cart" AND status=1');
        if ($sql && $sql->num_rows > 0) {
            while ($row = $sql->fetch_assoc()) {
                $_cart[] = array('shop'=>$row["shop"],'pid'=>str_replace('PID-', '', $row["product"]),'colr'=>$row["color"],'qty'=>$row["quantity"],'siz'=>$row["siz"]);
            }
        }
  ?>

	<!-- Shop Checkouts Content -->
	<section class="shop-cart pt30 shopping_cart_area">
		<div class="container">
      <div class="row mt15">
        <div class="col-lg-8 col-xl-9">
          <div class="shopping_cart_table table-responsive">
            <table class="table table-borderless">
              <thead>
                <tr>
                  <th scope="col">PRODUCT</th>
                  <th scope="col">PRICE</th>
                  <th scope="col">QUANTITY</th>
                  <th scope="col">TOTAL</th>
                  <th scope="col">REMOVE</th>
                </tr>
              </thead>
              <tbody class="table_body">
                <?php
                  if (count($_cart) > 0) {
                      $cnt = $product_price = $total = 0;
                      foreach ($_cart as $cart) {
                          $cnt++;
                          $product = $auth->getData(false,'tbl_product',array('product'=>'PID-'.$cart["pid"]));
                          $pimg = $auth->sqlSelect('SELECT input_value FROM tbl_product_details WHERE product_id=? AND input_name=?', 'ss', $product["product"],0)->fetch_assoc()["input_value"];
                          $product_price += $cart["qty"]*$product["price"];
                          $get_shop = $auth->getData(true,'tbl_product_shop',array('product'=>$product["product"],'status'=>1));
                          $get_biz = $auth->getData('business','tbl_product_shop',array('product'=>$product["product"]));
                          $get_color = $auth->getData('input_value','tbl_product_details',array('product_id'=>$product["product"],'input_name'=>'color'));
                          $get_size = $auth->getData('input_value','tbl_product_details',array('product_id'=>$product["product"],'input_name'=>'siz'));
                          $colors = $sizes = false;
                          if ($get_color !== false) { $colors = explode(',', $get_color); }
                          if ($get_size !== false) { $sizes = explode(',', $get_size); }
                ?>
                <input type="hidden" style="display:none;" hidden name="cart-update-input" class="<?php echo 'hinput'.$cnt;?>" sid="<?php echo str_replace('SHP-', '', @$get_shop[0]["shop"]); ?>" id="<?php echo $cart["pid"]; ?>" colr="<?php echo $cart["colr"]; ?>" qty="<?php echo $cart["qty"]; ?>" siz="<?php echo $cart["siz"]; ?>">
                <tr id="rw<?php echo $cnt; ?>">
                  <th scope="row">
                    <ul class="cart_list d-block d-xl-flex">
                      <li class="ps-1 ps-sm-4 pe-1 pe-sm-4">
                        <a href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>">
                          <img width="100px" height="100px" onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/404.webp'); ?>'" src="<?php echo $setting->generate_url('asset/img/product/'.$pimg); ?>" alt="<?php echo $product["name"]; ?>">
                        </a>
                      </li>
                      <li class="ms-2 ms-md-3">
                        <a class="cart_title" href="<?php echo $setting->generate_url('product/'.$product["slug"]); ?>">
                          <span class="fz16"><?php echo $product["name"]; ?></span> <br>
                          <?php if($cart["colr"] != ''){ ?>
                          <span class="fz14"><span class="fw500">Color: </span> <?php echo $cart["colr"]; ?></span><br>
                          <?php } if($cart["siz"] != ''){ ?>
                          <span class="fz14"><span class="fw500">Size: </span> <?php echo $cart["siz"]; ?></span>
                          <?php } ?>
                        </a>

                        <?php
                          if ($get_shop !== false) {
                        ?>
                        <h6 class="mt-2 fz14">
                          Seller: 
                          <?php
                            // this will get the first shop it saw and get the business.
                            if ($get_biz !== false) {
                              echo strtoupper($auth->getData('name','tbl_business',array('business'=>$get_biz)));
                          ?>
                          <?php
                            } else {
                              echo "<span class='text-thm3'>Business not found: Please remove this product.</span>";
                            }
                          ?>
                        </h6>
                        <?php } else { ?>
                          <h6 class="text-thm3">Seller currently not shipping: Please remove this product.</h6>
                        <?php } ?>

                      </li>
                    </ul>
                  </th>
                  <td>
                    <?php echo $auth->naira($product["price"]); ?>
                  </td>
                  <td>
                    <?php if($product["quantity"] > 0){ ?>
                    <div class="cart_btn">
                      <div class="quantity-block">
                        <button class="quantity-arrow-minus inner_page"> <span class="fa fa-minus"></span> </button>
                        <input class="quantity-num inner_page cart-quantity" type="number" name="qty" counter="<?php echo $cnt; ?>" price="<?php echo 'qty-price'.$cnt; ?>" amt="<?php echo $product["price"]; ?>" min="1" max="<?php echo $product["quantity"]; ?>" value="<?php echo $cart["qty"] ?>">
                        <button class="quantity-arrow-plus inner_page"> <span class="fas fa-plus"></span> </button>
                      </div>
                    </div>
                    <?php } else { ?>
                      <span class="color-red bb1 bt1 bl1 br1 p10 fz16">OUT OF STOCK</span>
                    <?php } ?>
                  </td>
                  <td val="<?php echo $cart["qty"]*$product["price"]; ?>" class="<?php echo 'qty-price'.$cnt; ?>">
                    <?php echo $auth->naira($cart["qty"]*$product["price"]); ?>
                  </td>
                  <td><span class="flaticon-close delete-cart-item" siz="<?php echo $cart["siz"]; ?>" name="<?php echo $cart["pid"]; ?>" qty="<?php echo $cart["qty"] ?>" colr="<?php echo $cart["colr"] ?>" delid="<?php echo 'rw'.$cnt; ?>"></span></td>
                </tr>
                <?php
                      }
                  } else {
                ?>
                <tr>
                  <td colspan="5">
                    <div class="ui_kit_message_box">
                      <div class="alert alert-dismissible fade show bgc-alice-blue" role="alert" style="height:auto;">
                        No items found on your cart.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                      </div>
                    </div>
                  </td>
                </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
            <?php
              if (count($_cart) > 0) {
            ?>
            <div class="checkout_form mt30">
              <div class="checkout_coupon posr d-block d-xl-flex">
                <form class="form_one posr mb10-lg" onsubmit="return false;">
                  <input id="cupon-code" class="form-control coupon_input" type="search" placeholder="Coupon code" aria-label="Search">
                  <a class="btn apply_count_btn" id="apply-cupon" href="javascript:void(0)">Apply Coupon</a>
                </form>
                <form class="form_two">
                  <button type="button" id="updateCart" class="btn btn_cart btn3 btn-thm">Update Cart</button>
                </form>
              </div>
            </div>
            <?php } ?>
          
        </div>
        <div class="col-lg-4 col-xl-3">
          <div class="order_sidebar_widget style2">
            <h4 class="title">Cart Summary</h4>
            <?php
              if (count($_cart) > 0) {
            ?>
            <ul>
              <li class="subtitle"><p>Cart Subtotal <span id="cartSubTotal" class="float-end"><?php echo $auth->naira($product_price); ?></span></p></li>
              <!-- use coupon -->
              <li class="subtitle"><p>Order Discounts <span class="float-end"><?php echo $auth->naira(0); ?></span></p></li>
              <li class="subtitle"><hr></li>
              <li class="subtitle totals"><p>Total <span id="cartTotal" class="float-end"><?php echo $auth->naira($product_price); ?></span></p></li>
            </ul>
            <div class="ui_kit_button payment_widget_btn">
              <button type="button" id="gotoCheckout" class="btn btn-thm btn-block">Proceed to checkout</button>
            </div>
            <?php } ?>
          </div>
        </div>
      </div>
		</div>
	</section>
  <?php } else { ?>
    <br><br><br><br>
    <div class="container ui_kit_message_box">
        <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> You need to be logged in to access the cart page.
           <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
        </div>
     </div>
    <br><br><br><br>
  <?php } ?>

<?php
   require_once'inc/footer.php';
?>