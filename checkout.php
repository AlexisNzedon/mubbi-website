<?php
   require_once'inc/header.php';
?>
<div class="wrapper">
   <div class="preloader"></div>
   <?php
      require_once'inc/nav.php';
   ?>
   <script src="https://js.paystack.co/v1/inline.js"></script>
   
   <!-- Inner Page Breadcrumb -->
   <section class="inner_page_breadcrumb">
      <div class="container">
         <div class="row">
            <div class="col-xl-6">
               <div class="breadcrumb_content">
                  <ol class="breadcrumb">
                     <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
                     <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('cart'); ?>">Cart</a></li>
                     <li class="breadcrumb-item active" aria-current="page"><a href="#">Checkout</a></li>
                  </ol>
               </div>
            </div>
         </div>
      </div>
   </section>

   <?php
      if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
         $sql = $auth->sqlSelect('SELECT * FROM tbl_cart WHERE user="'.$_SESSION['loggedUser']["userID"].'" AND type="cart" AND status=1');
         if ($sql && $sql->num_rows > 0) {
             $carts = $sql;
         } else {
            require'500.php';
            die();
         }
      } else {
         require'500.php';
         die();
      }
   ?>

   <!-- Shop Checkouts Content -->
   <section class="shop-checkouts pt30">
      <div class="container">
         <div class="row">
            <div class="col-sm-6 col-lg-4 m-auto">
               <div class="main-title text-center mb50">
                  <h2 class="title">Checkout</h2>
               </div>
            </div>
         </div>
         <div class="row">
            <div class="col-lg-8 col-xl-8">
               <div class="checkout_form style2">
                  <h4 class="title mb20"><i class="flaticon-truck"></i>&nbsp; Shipping information</h4>
                  <div class="checkout_coupon ui_kit_button">
                     <form id="orderForm" class="form2">
                        <input type="hidden" hidden name="payment" value="bank">
                        <div class="row">
                           <div class="col-12">
                              <div class="form-group">
                                 <label class="form-label">Ship to address</label>
                                 <div class="checkout_country_form actegory">
                                    <select name="shipto" class="selectpicker">
                                       <option value="">Choose Address</option>
                                        <?php
                                          $addresses = $auth->getData('table','tbl_address WHERE user="'.$_SESSION["loggedUser"]["userID"].'" AND status=0 OR status=1');
                                          if ($addresses !== false) {
                                             foreach ($addresses as $address) {
                                        ?>
                                        <option state="<?php echo $address["state"]; ?>" value="<?php echo $address["id"]; ?>"><?php echo $address["address"].', '.$address["lga"].', '.$address["state"]; ?></option>
                                        <?php } } ?>
                                    </select>
                                 </div>
                              </div>

                              <div class="shortcode_widget_accprdons px-0 mb0">
                                 <div class="faq_according text-start">
                                    <div class="accordion" id="accordionExample">
                                       <div class="card mb-0">
                                          <div class="card-header" id="headingOne">
                                             <h2 class="mb-0">
                                                <button style="width:auto!important;" class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne"><span class="fas fa-edit"></span> Ship to different address?</button>
                                             </h2>
                                          </div>
                                          <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordionExample">
                                             <div class="card-body">
                                                <div class="bb1 mb20 pb10 pt10">
                                                   <label>Your items will be shipped using your billing address. If you want your items to be shipped to a different address, Click on the checkbox below</label>
                                                   <div class="ui_kit_checkbox mt20">
                                                      <label class="custom_checkbox"><u>Ship to a different address?</u>
                                                         <input type="checkbox" id="switch-address-div" name="overrideshipto">
                                                         <span class="checkmark"></span>
                                                      </label>
                                                   </div>
                                                </div>

                                                <div id="address-div" style="display:none;">
                                                   <div class="bb1 mb30 pb20">
                                                      <span>
                                                         Note: Special characters are not allowed.
                                                         <br>
                                                         Fields with <span class="text-thm3">*</span> are required.
                                                      </span>
                                                   </div>

                                                   <div class="row">
                                                      <div class="col-lg-6 col-xl-6 col-sm-6 col-12">
                                                         <div class="form-group">
                                                            <label class="form-label">State <span class="text-thm3">*</span></label>
                                                            <div class="checkout_country_form actegory">
                                                               <select name="state" id="pState0" class="selectpicker">
                                                                  <option value="">Select state</option>
                                                                  <?php
                                                                     $state_city = json_decode($auth->cities,true);
                                                                     foreach ($state_city as $state => $city) {
                                                                  ?>
                                                                  <option state="<?php echo $state; ?>" value="<?php echo $state; ?>"><?php echo $state; ?></option>
                                                                  <?php } ?>
                                                               </select>
                                                            </div>
                                                         </div>
                                                      </div>

                                                      <div class="col-lg-6 col-xl-6 col-sm-6 col-12">
                                                         <div class="form-group">
                                                            <label class="form-label">City <span class="text-thm3">*</span></label>
                                                            <div class="checkout_country_form actegory">
                                                               <select name="lga" id="pCity0" class="selectpicker">
                                                                  <option value="">Select city</option>
                                                               </select>
                                                            </div>
                                                         </div>
                                                      </div>

                                                   </div>

                                                   <div class="col-12">
                                                      <div class="form-group">
                                                         <label class="form-label">Address <span class="text-thm3">*</span></label>
                                                         <input name="address" class="form-control form_control" type="text" placeholder="Enter address">
                                                      </div>
                                                   </div>

                                                   <div class="col-12">
                                                      <div class="form-group">
                                                         <label class="form-label">Additional information</label>
                                                         <input name="info" class="form-control form_control" type="text" placeholder="Enter more information for shipping">
                                                      </div>
                                                   </div>
                                                </div>

                                             </div>
                                          </div>
                                        </div>
                                     </div>
                                  </div>
                              </div>

                              <div class="form-group mb0">
                                 <label class="ai_title">Order notes</label>
                                 <textarea name="notes" class="form-control" rows="4" placeholder="Write a short note"></textarea>
                              </div>
                           </div>
                        </div>
                     </form>
                  </div>
               </div>
            </div>
            <div class="col-lg-4 col-xl-4">
               <div class="order_sidebar_widget checkout_page mb30 mb30">
                  <h4 class="title">Order Summary</h4>
                  <ul>
                     <?php
                        $item_shops = array();
                        $cart_total = $shipping = $cnt = 0;
                        while ($cart = $carts->fetch_assoc()) {
                           $cnt++;
                           $product = $auth->getData(false,'tbl_product',array('product'=>$cart["product"]));
                           $cart_total += $cart["quantity"]*$product["price"];
                           if (!in_array($cart['shop'], $item_shops)) {
                              $item_shops[] = $cart["shop"];
                           }
                     ?>
                     <li>
                        <p class="product_name_qnt mb40">
                           <?php echo $product["name"] ?>
                           <br>
                           <?php if($cart["color"] != ''){ ?>
                           <span style="font-size:14px;">Color: <?php echo $cart["color"]; ?></span><br>
                           <?php } if($cart["siz"] != ''){ ?>
                           <span style="font-size:14px;">Size: <?php echo $cart["siz"]; ?></span>
                           <?php } ?>
                           <span style="font-size:14px;">
                              from: 
                              <?php
                                 // get this business from shop in cart tb
                                 $get_shop = $auth->getData('business','tbl_shop',array('shop'=>$cart["shop"]));
                                 echo $auth->getData('name','tbl_business',array('business'=>$get_shop));
                              ?>
                               - 
                              <?php echo $auth->getData('state','tbl_shop',array('shop'=>$cart["shop"])); ?>
                              <br>
                              <!-- shipping fee: <span class="text-thm3 shipfee">address empty</span> -->
                           </span> 
                        </p>
                        <span class="price">
                           <?php echo $auth->naira($product["price"]); ?>
                           <br>
                           x <?php echo $cart["quantity"]; ?>
                        </span>
                        <!-- find where to list destinations wher this shop the user selected ships to and get it with js -->
                        <input type="hidden" class="input-shop-id" hidden value="<?php echo $cart["shop"]; ?>">
                     </li>
                     <?php } ?>
                     <li class="subtitle"><p>Sub Total <span class="float-end totals"><?php echo $auth->naira($cart_total); ?></span></p></li>
                     <li class="subtitle"><p>Shipping <span class="float-end totals"><?php echo $auth->naira($shipping); ?></span></p></li>
                     <li class="subtitle" id="priceAmount" amt="<?= $cart_total; ?>"><p>Total <span class="float-end totals"><?php echo $auth->naira($cart_total+$shipping); ?></span></p></li>
                  </ul>
               </div>

               <?php
                  $shop_locs = array();
                  $pay_on_delivery = true;
                  foreach ($item_shops as $shop) {
                     $sql = $auth->getData(true,'tbl_shipment',array('shop'=>$shop,'status'=>1));
                     if ($sql !== false) {
                        foreach ($sql as $row) {
                           $biz_id = $auth->getData('business','tbl_shop',array('shop'=>$shop));
                           $biz_name = $auth->getData('name','tbl_business',array('business'=>$biz_id));
                           $shop_locs[$biz_name][] = $row["state"];
                        }
                     }
                     if ($auth->getData('pay_on_delivery','tbl_shop',array('shop'=>$shop)) != 1) {
                        $pay_on_delivery = false;
                     }
                  }
               ?>
               <div id="showLocError" style="display:none;">
                  <div class="order_sidebar_widget checkout_page mb30 mb30" id="ship-check" value='<?php echo json_encode($shop_locs); ?>'>
                  </div>
               </div>

               <div class="order_sidebar_widget checkout_page mb30 mb30">
                  <div class="payment_method">
                     <div class="ui_kit_radiobox pm_content">
                        <div class="radio mb10">
                           <input id="radio_one2" name="method" value="online" type="radio" user="<?= $user_data['email']; ?>" checked>
                           <label class="pmtitle" for="radio_one2"><span class="radio-label"></span> Online Payment [Credit Card]</label>
                        </div>
                     </div>
                     <div class="ui_kit_radiobox pm_content mt20 bt1 pt30">
                        <div class="radio mb10">
                           <input id="radio_one" name="method" value="bank" type="radio">
                           <label class="pmtitle" for="radio_one"><span class="radio-label"></span> Direct bank transfer</label>
                        </div>
                        <div class="pm_details">
                           <p>Make your payment directly into seller's bank account. Please use your Order ID as the payment reference. Your order will not be shipped until the funds have been received by seller.</p>
                        </div>
                     </div>
                     <?php if($pay_on_delivery === true){ ?>
                     <div class="ui_kit_radiobox pm_content mt20 bt1 pt30">
                        <div class="radio mb10">
                           <input id="radio_one3" name="method" value="cash" type="radio">
                           <label class="pmtitle" for="radio_one3"><span class="radio-label"></span> Cash on Delivery</label>
                        </div>
                     </div>
                     <?php } ?>
                  </div>
               </div>
               <div class="ui_kit_checkbox checkout_pm">
                  <label class="custom_checkbox pl10 pr10">Your personal data will be used to process your order, support your experience throughout this website, and for other purposes described in our privacy policy.
                  </label>
               </div>
               <div class="ui_kit_button payment_widget_btn">
                  <button type="button" class="btn btn-thm btn-block" id="place-order"><i class="fa fa-check-circle"></i>&nbsp; Place Order</button>
                  <div class="mt20 mb20"></div>
                  <a href="<?php echo $auth->generate_url("cart"); ?>" class="btn btn-thm4 btn-block pt15"><i class="fa fa-reply"></i>&nbsp; Back To Cart</a>
               </div>
            </div>
         </div>
      </div>
   </section>
   <?php
      require_once'inc/footer.php';
   ?>