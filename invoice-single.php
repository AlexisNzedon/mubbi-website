<?php
  $id = $_GET['inv'];
  require_once'inc/header.php';
?>
<div class="wrapper ovh">
  <div class="preloader"></div>

  <?php
    require_once'inc/nav.php';
    require_once'inc/nav-cat.php';
  ?>

  <!-- Inner Page Breadcrumb -->
  <section class="inner_page_breadcrumb">
    <div class="container">
       <div class="row">
          <div class="col-xl-6">
             <div class="breadcrumb_content">
                <ol class="breadcrumb">
                   <li class="breadcrumb-item"><a href="<?php echo $auth->site_url(); ?>">Home</a></li>
                   <li class="breadcrumb-item"><a href="<?php echo $auth->generate_url('cart'); ?>">Cart</a></li>
                   <li class="breadcrumb-item active" aria-current="page"><a href="javascript:void(0)">Payment Invoice</a></li>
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
                  <button class="nav-link active" id="pills-contact-tab" data-bs-toggle="pill" data-bs-target="#pills-contact" type="button" role="tab" aria-controls="pills-contact" aria-selected="false"><i class="flaticon-invoice"></i> Print Invoice</button>
                </li>
              </ul>
              <!-- nav Pills Nav List End -->
              <!-- nav Pills Content Start -->
              <div class="tab-content pb30" id="pills-tabContent"> 
                <div class="tab-pane fade show active" id="pills-contact" role="tabpanel" aria-labelledby="pills-contact-tab">
                  Want a soft or hard copy of your invoice? Click the print invoice button.
                  <br>
                  You can save the invoice as a PDF document, OR you can print yourself a hard copy.
                </div>
              </div>
              <!-- nav Pills Content Start -->
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <form hidden id="proofForm" method="post" enctype="multipart/form-data" style="display:none;">
    <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
    <input type="file" name="file" id="fileInput" style="display:none;">
    <input type="hidden" hidden id="orderid" style="display:none;">
  </form>

  <?php
    if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
      $orders = $auth->getData(true,'tbl_order',array('user'=>$user_data["unique_id"],'order_id'=>"OID-".$id));
      if ($orders !== false) {
        $cnt = 0;
        foreach ($orders as $order) {
          $cnt++;
          $shop = $auth->getData(false,'tbl_shop',array('shop'=>$order["shop"]));
          $business = $auth->getData(false,'tbl_business',array('business'=>$shop["business"]));
   ?>
  <!-- Our Invoice Page -->
  <section class="our-invoice bgc-gmart-gray pb30 pt30">
    <div class="container">
      <div class="row mb10">
        <div class="col-lg-12">
          <div class="float-end">
            <a class="invoice_down_print btn-thm w-auto pl20 pr20 print-invoice ml10" name="printable<?php echo $cnt; ?>" href="javascript:void(0)"><i class="flaticon-invoice"></i> Print Invoice</a>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-lg-12">
          <div class="invoice_table" id="printable<?php echo $cnt; ?>">
            <div class="wrapper" style="padding:50px!important;">
              <div class="row mb20">
                <div class="col-lg-7">
                  <div class="main_logo"><span class="logo_title">Mubbi <span class="text-thm">NG</span></span></div>
                </div>
                <div class="col-lg-5">
                  <div class="invoice_deails">
                    <h3 class="float-start">Invoice #<?php echo str_replace('OID-','',$order["order_id"]); ?></h3>
                  </div>
                </div>
              </div>
              <div class="row mt30">
                <div class="col-sm-6 col-lg-7">
                  <div class="invoice_date mb30">
                    <div class="title">Invoice date:</div>
                    <h5 class="mb0"><?php echo $auth->getDate($order["created"],'unix').' - '.$auth->getTime($order["created"],'unix'); ?></h5>
                  </div>
                  <div class="invoice_address">
                    <h3 class="mb10">Vendor</h3>
                    <h5><?php echo $business["name"]; ?></h5>
                    <p><?php echo $shop["address"].', '.$shop["lga"].', '.$shop["state"].'.'; ?></p>
                  </div>
                </div>
                <div class="col-sm-6 col-lg-5">
                  <div class="invoice_date mb30">
                    <div class="title">Payment date:</div>
                    <h5 class="mb0"><?php echo $auth->getDate($order["updated"],'unix').' - '.$auth->getTime($order["updated"],'unix'); ?></h5>
                  </div>
                  <div class="invoice_address">
                    <h3 class="mb10">Buyer</h3>
                    <h5><?php echo $user_data["first_name"].' '.$user_data["last_name"]; ?></h5>
                    <p><?php echo $order["address"].', '.$order["lga"].', '.$order["state"].'.'; ?></p>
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
                      <li class="list-inline-item hvr_bdr1 p10"><a href="javascript:void(0)">contact@mubbi.com.ng</a></li>
                      <li class="list-inline-item hvr_bdr1 p10"><a href="javascript:void(0)">+(234) 070 7722 2747</a></li>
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
      }
    }
  } else {
?>
  <br><br><br><br>
  <div class="container ui_kit_message_box">
      <div class="alert alart_style_two alert-dismissible fade show" role="alert" style="height:auto;"> You need to be logged in to access the order invoice page.
         <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
      </div>
   </div>
  <br><br><br><br>
<?php
  }
  require_once'inc/footer.php';
?>