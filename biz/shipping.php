<?php
  require_once'inc/header.php';
?>
<div class="wrapper">
  
	<div class="preloader"></div>

  <?php
    $nav_shipping = ' active';
    $sidebar_shipping = ' -is-active';
    require_once'inc/nav.php';

    $bizs = $authed->getData('table','tbl_business WHERE user="'.$user_data["unique_id"].'" AND status<>3 AND status<>4');
  ?>

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">
      
      <?php require_once'inc/sidebar.php'; ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray">
          <div class="row pb30">
            <div class="col-lg-12">
              <div class="dashboard_title_area">
                <h2>Manage Product Shipping</h2>
                <p class="para">Manage your Business shipping & delivery fees to customers.</p>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-xl-12">
              <div class="dashboard_product_list account_user_deails">
                <div class="row d-block d-sm-flex justify-content-center justify-content-sm-between">

                  <!-- accordin here if needed -->

                </div>

                <section id="ship-table" class="save-bundle pt0" style="border:1px solid #ebebeb;border-radius:3px;">
                  <div class="row">
                    <div class="col-xl-12">
                      <?php
                        $shops = $authed->getData('table','tbl_shop WHERE user="'.$user_data["unique_id"].'" AND status<>3 AND status<>4 ORDER BY id DESC');
                        if ($shops !== false) {
                          foreach ($shops as $shop) {
                            $biz_id = $shop["business"];
                            if($authed->getData('user','tbl_business',array('business'=>$biz_id)) == $user_data["unique_id"]){
                              $payment_method = $shop["payment_method"];
                              $shop_ship = $authed->getData(true,'tbl_shipment',array('shop'=>$shop["shop"]));
                              $states = array();
                              if($shop_ship !== false && count($shop_ship) > 0){
                                foreach ($shop_ship as $shpshop) {
                                  if ($shpshop["status"] == 1) {
                                    $states[] = $shpshop["state"];
                                  }
                                }
                              }
                              $p_chk = $f_chk = '';
                              if ($shop["pay_on_delivery"] == 1) {$p_chk = 'checked';}
                              if ($shop["free_shipping"] == 1) {$f_chk = 'checked';}
                      ?>
                      <div class="cart_list_home5_style pb30" style="border-bottom:5px solid #444;">
                        <div class="row">
                          <div id="" class="col-12 col-lg-6 col-md-6" style="padding-right:0;">

                            <div class="cart_list_home5_style" style="background-color:#f8f9fa;padding:25px 10px;">
                              <span class="title">Business / Location</span>
                            </div>

                            <div style="padding:10px;margin-top:20px;">
                              <span class="title">
                                Business: <?php echo $authed->getData('name','tbl_business',array('business'=>$biz_id)); ?>
                                
                                <br style="display:inline-block;margin-bottom:20px;">
                                
                                Shop: <?php echo $shop["town"] ?>, <?php echo $shop["lga"] ?>, <?php echo $shop["state"] ?>
                                
                                <br style="display:inline-block;margin-bottom:20px;">
                                
                                <span style="margin-right:10px;font-size:14px;background-color:#E8FFF3;border-radius:5px;color:#50CD89;padding:10px 20px;margin-top:10px;margin-bottom:15px;display: inline-block;">
                                Free shipping: 
                                <div class="ui_kit_whitchbox checker<?php echo $shop["id"]; ?>" style="margin-left:15px;">
                                  <div class="form-check form-switch">
                                    <input class="form-check-input switch-free-shipping" id="<?php echo $shop["id"]; ?>" value="<?php echo $shop["free_shipping"]; ?>" name="<?php echo str_replace('SHP-','',$shop["shop"]); ?>" <?php echo $f_chk; ?> type="checkbox">
                                  </div>
                                </div>
                                </span>
                              </span>
                              
                            </div>
                          </div>

                          <div class="col-12 col-lg-6 col-md-6" style="padding-left:0;">

                            <div class="cart_list_home5_style" style="background-color:#f8f9fa;padding:25px 10px;">
                              <span class="title">Destination / Price / Delivery</span>
                            </div>

                            <div style="padding:10px;margin-top:20px;">
                              <span class="title">
                                <div class="ui_kit_select_search">
                                  <h5 class="short_code_title">Choose locations this shop ships to...</h5>
                                  <div class="search_select_box">
                                    <select class="selectpicker" id="locs<?php echo $shop["id"]; ?>" title="Select destinations" multiple data-actions-box="true">
                                      <option disabled value="">Select destinations</option>
                                      <?php
                                        $state_city = json_decode($authed->cities,true);
                                        foreach ($state_city as $state => $city) {
                                          $sel = '';
                                          if (in_array($state,$states)) {
                                            $sel = 'selected';
                                          }
                                      ?>
                                      <option <?php echo $sel; ?> value="<?php echo $state; ?>"><?php echo $state; ?></option>
                                      <?php } ?>
                                    </select>
                                  </div>
                                </div>
                                <div class="ui_kit_button mb25">
                                  <button sid="<?php echo $shop["shop"]; ?>" id="<?php echo $shop["id"]; ?>" type="button" style="margin:0;width:100%;" class="btn btn-lg btn-thm save-shipping">Save Destinations</button>
                                </div>

                                <br class="d-none d-sm-block">

                                <?php // if($authed->getData('state','tbl_shipment',array('shop'=>$shop["shop"])) !== false){ ?>
                                <!-- <div class="ui_kit_select_search">
                                  <h5 class="short_code_title">Setup individual prices & delivery period...</h5>
                                  <div class="search_select_box">
                                    <select class="selectpicker ship-price">
                                      <option value="">Select state & set price</option>
                                      <?php
                                        // foreach ($states as $state) {
                                        //   $shpd = $authed->connect()->query("SELECT price,eta FROM tbl_shipment WHERE shop='".$shop["shop"]."' AND state='$state'");
                                        //   $det = $shpd->fetch_assoc();
                                        //   $price = $det["price"];
                                        //   $eta = $det["eta"];
                                      ?>
                                      <option shop="<?php //echo $shop["shop"]; ?>" value="<?php //echo $state; ?>"><?php //echo $state; ?> [<?php //echo $authed->naira($price); ?>] [<?php //echo $eta; ?> Day(s)]</option>
                                      <?php //} ?>
                                    </select>
                                  </div>
                                </div> -->
                                <?php //} ?>
                                
                              </span>
                            </div>
                          </div>

                        </div>
                      </div>
                      <?php
                            }
                          }
                        } else {
                      ?>
                      <div class="ui_kit_message_box">
                        <div class="alert alert-dismissible fade show bgc-alice-blue" role="alert" style="height:auto;">
                          No Shop found, click the [ Add New ] button above to create a shop and start setting up your products.
                          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                        </div>
                      </div>
                      <?php } ?>
                    </div>
                  </div>
                </section>

              </div>
            </div>
          </div>
        </div>

<?php
  require_once'inc/footer.php';
?>