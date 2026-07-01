<?php
  $oid = $_GET["id"];
  require_once'inc/header.php';
?>
<div class="wrapper ovh">
  <div class="preloader"></div>

  <?php
    require_once'inc/nav.php';
  ?>
  <br><br><br><br>
  <!-- Inner Page Breadcrumb -->
  <section class="inner_page_breadcrumb">
    <div class="container">
       <div class="row">
          <div class="col-xl-6">
             <div class="breadcrumb_content">
                <ol class="breadcrumb">
                   <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
                   <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('en/vendor/'); ?>">My Account</a></li>
                   <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('en/vendor/manage-orders'); ?>">Manage Orders</a></li>
                   <li class="breadcrumb-item active" aria-current="page"><a href="javascript:void(0)">Customer Order</a></li>
                </ol>
             </div>
          </div>
       </div>
    </div>
  </section>

  <section class="our-invoice bgc-gmart-gray pb0 pt30">
    <div class="container">
      <div class="row">
        <div class="col-12">
          <div class="shortcode_widget_tab invoice_table">
            <div class="ui_kit_tab mt10 wrapper" style="padding:50px!important;"> 
              <!-- nav Pills Nav List Start -->
              <ul class="nav nav-pills" id="pills-tab" role="tablist">
                <li class="nav-item" role="presentation">
                  <a class="nav-link" href="<?php echo $auth->generate_url('en/vendor/manage-orders'); ?>"><i class="fa fa-reply"></i> Back To Orders</a>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link active" id="pills-home-tab" data-bs-toggle="pill" data-bs-target="#pills-home" type="button" role="tab" aria-controls="pills-home" aria-selected="true"><i class="flaticon-credit-card"></i> Order Invoice</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="pills-profile-tab" data-bs-toggle="pill" data-bs-target="#pills-profile" type="button" role="tab" aria-controls="pills-profile" aria-selected="false"><i class="flaticon-sent"></i> Confirm Payment</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="pills-contact-tab" data-bs-toggle="pill" data-bs-target="#pills-contact" type="button" role="tab" aria-controls="pills-contact" aria-selected="false"><i class="fa fa-file"></i> Proof of Payment</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="pills-contact1-tab" data-bs-toggle="pill" data-bs-target="#pills-contact1" type="button" role="tab" aria-controls="pills-contact1" aria-selected="false"><i class="flaticon-sent"></i> Confirm Shipment</button>
                </li>
              </ul>
              <!-- nav Pills Nav List End -->
              <!-- nav Pills Content Start -->
              <div class="tab-content pb30" id="pills-tabContent">
                <div class="tab-pane fade show active" id="pills-home" role="tabpanel" aria-labelledby="pills-home-tab">
                  You will find below the invoice of item(s) ordered from your business and the shop it was ordered from.
                  <br><br>
                </div>
                <div class="tab-pane fade" id="pills-profile" role="tabpanel" aria-labelledby="pills-profile-tab">
                  Once payment has been received, click the [Confirm Payment Received] button to accept the customers order.
                </div>
                <div class="tab-pane fade" id="pills-contact" role="tabpanel" aria-labelledby="pills-contact-tab">
                  Click the [View Proof of Payment] button to view customers payment proof. Please make sure you received funds before proceeding to ship item(s).
                </div>
                <div class="tab-pane fade" id="pills-contact1" role="tabpanel" aria-labelledby="pills-contact1-tab">
                  Click the [Confirm Item(s) Shipped] button once you have shipped all item(s) in this order
                </div>
              </div>
              <!-- nav Pills Content Start -->
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php
    $order = $auth->getData(false,'tbl_order',array('order_id'=>'OID-'.$authed->XSS($oid)));
    $shop = $auth->getData(false,'tbl_shop',array('shop'=>$order["shop"]));
    $business = $auth->getData(false,'tbl_business',array('business'=>$shop["business"]));
    $buyer = $authed->getData(false,'tbl_user',array('unique_id'=>$order["user"]));
   ?>
  <!-- Our Invoice Page -->
  <section class="our-invoice bgc-gmart-gray pb30 pt30">
    <div class="container">
      <div class="row mb10" id="orderbtns">
        <div class="col-lg-12">
          <?php if($order["paid"] == 2){ ?>
          <button class="btn btn-thm1 w-auto h50" img="<?php echo $auth->generate_url('asset/img/pop/'.$order["pop"]); ?>" id="showProof"><i class="fa fa-file"></i> View Proof Of Payment</button>
          <?php } if($order["paid"] == 1){ ?>
            <button class="btn btn-thm4 w-auto h50" order="<?php echo $oid; ?>" id="itemShipped"><i class="fa fa-check-circle"></i> Confirm Item(s) Shipped</button>
            <?php } if($order["status"] == 1 && $order['paid'] != 1){ ?>
              <button class="btn btn-thm4 w-auto h50" order="<?php echo $oid; ?>" id="confirmPayment"><i class="fa fa-check-circle"></i> Confirm Payment Received</button>
          <?php } ?>
          <div class="float-end">
            <a class="invoice_down_print btn-thm w-auto pl20 pr20 print-invoice ml10" name="printable" href="javascript:void(0)"><i class="flaticon-invoice"></i> Print Order</a>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-lg-12">
          <div class="invoice_table" id="printable">
            <div class="wrapper" style="padding:50px!important;">
              <div class="row mb20">
                <div class="col-12">
                  <div class="invoice_deails">
                    <h3 class="float-start">Order Information</h3>
                    <span class="float-end">#<?php echo str_replace('OID-','',$order["order_id"]); ?></span>
                  </div>
                </div>
              </div>
              <div class="row mt30">
                <div class="col-sm-6 col-lg-6">
                  <div class="invoice_date mb30">
                    <div class="title">Order date: <?php echo $auth->getDate($order["created"],'unix').' - '.$auth->getTime($order["created"],'unix'); ?></div>
                  </div>
                  <div class="invoice_address mb30">
                    <h3 class="mb10">Buyer: <?php echo $buyer["first_name"].' '.$buyer["last_name"]; ?></h3>
                    <h5>Phone: <?php echo $buyer["phone"]; ?></h5>
                    <p class="fw500">Address: <?php echo $order["address"].', '.$order["lga"].', '.$order["state"].'.'; ?></p>
                    <?php if($order["info"] != ''){ ?>
                    <p class="fw500">Additional Information: <?php echo $order["info"]; ?></p>
                    <?php } if($order["notes"] != ''){ ?>
                    <p class="fw500">Order Notes: <?php echo $order["notes"]; ?></p>
                    <?php } ?>
                  </div>
                  <div class="invoice_address">
                    <h3 class="mb10">Vendor Shop</h3>
                    <p><?php echo $shop["address"].', '.$shop["lga"].', '.$shop["state"].'.'; ?></p>
                  </div>
                </div>
              </div>
              <div class="row mt30">
                <div class="col-lg-12">
                  <div class="table-responsive invoice_table_list">
                    <table class="table">
                      <thead class="thead-light">
                        <tr class="tblh_row">
                          <th class="tbleh_title" scope="col">Item</th>
                          <th class="tbleh_title" scope="col">Price</th>
                          <th class="tbleh_title" scope="col">Shipping</th>
                          <th class="tbleh_title" scope="col">Total</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                          $order_items = $auth->getData(true,'tbl_order_cart_item',array('order_id'=>$order["order_id"]));
                          foreach ($order_items as $item) {
                            $cart_item = $auth->getData(false,'tbl_cart',array('id'=>$item["cart"]));
                            $product = $auth->getData(false,'tbl_product',array('product'=>$cart_item["product"]));
                        ?>
                        <tr class="bb1">
                          <th class="tbl_title" scope="row">
                            <?php echo $product["name"]; ?> x 
                            <?php echo $cart_item["quantity"]; ?><br>
                            <?php echo $cart_item["color"]==''?'':$cart_item["color"]; ?>
                            <?php echo $cart_item["siz"]==''?'':' - '.$cart_item["siz"]; ?>
                          </th>
                          <td class="tbl_title"><?php echo $auth->naira($product["price"]); ?></td>
                          <td class="tbl_title">
                            <?php
                              $ship_fee = $auth->getData('price','tbl_shipment',array('shop'=>$order["shop"],'state'=>$order["state"]));
                              $total_ship = $ship_fee*$cart_item["quantity"];
                              echo $auth->naira($total_ship);
                            ?>
                          </td>
                          <td class="tblpr_title"><?php echo $auth->naira(($cart_item["quantity"]*$product["price"])+$total_ship); ?></td>
                        </tr>
                        <?php } ?>
                        <tr>
                          <td></td>
                          <td></td>
                          <td class="tblp_title">Total Amount:</td>
                          <td class="tblp_title"><span class="bdr1 pt10 pb10 pl20 pr20"><?php echo $auth->naira($order["amt"]+$order["fees"]); ?></span></td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>

            <div class="invoice_footer">
              <div class="row justify-content-center">
                <div class="col-lg-8">
                  <div class="invoice_footer_content text-center">
                    <ul>
                      <li class="list-inline-item hvr_bdr1 p10"><a href="javascript:void(0)">www.mubbi.com.ng</a></li>
                      <li class="list-inline-item hvr_bdr1 p10"><a href="mailto:contact@mubbi.com.ng">contact@mubbi.com.ng</a></li>
                      <li class="list-inline-item hvr_bdr1 p10"><a href="tel:07077222747">+(234) 070 7722 2747</a></li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  
<?php
  require_once'inc/footer.php';
?>