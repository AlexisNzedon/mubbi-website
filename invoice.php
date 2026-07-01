<?php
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
                  <button class="nav-link active" id="pills-home-tab" data-bs-toggle="pill" data-bs-target="#pills-home" type="button" role="tab" aria-controls="pills-home" aria-selected="true"><i class="flaticon-credit-card"></i> Order Invoice</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="pills-profile-tab" data-bs-toggle="pill" data-bs-target="#pills-profile" type="button" role="tab" aria-controls="pills-profile" aria-selected="false"><i class="flaticon-sent"></i> I Have Paid</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="pills-contact-tab" data-bs-toggle="pill" data-bs-target="#pills-contact" type="button" role="tab" aria-controls="pills-contact" aria-selected="false"><i class="flaticon-invoice"></i> Print Invoice</button>
                </li>
              </ul>
              <!-- nav Pills Nav List End -->
              <!-- nav Pills Content Start -->
              <div class="tab-content pb30" id="pills-tabContent">
                <div class="tab-pane fade show active" id="pills-home" role="tabpanel" aria-labelledby="pills-home-tab">
                  You will find below the payment invoice for your orders.
                  <br><br>
                  If you are purchasing from different shops, you will be required to make separate payments for each orders accordingly.
                  <br>
                  Depending on your payment method, you will find attached the payment information of the vendor you are purchasing from.
                  <br><br>
                  You also have the option to save or print a copy of any invoice generated on this page.
                  <br>
                  You might be required to notify the vendor of your payment depending on the payment method you selected.
                </div>
                <div class="tab-pane fade" id="pills-profile" role="tabpanel" aria-labelledby="pills-profile-tab">
                  Each invoice has a dedicated [I Have Paid] button, click on the button only after you have completed the payment.
                  <br>
                  Depending on your payment method, you might be required to upload proof of payment to complete your order.
                </div>
                <div class="tab-pane fade" id="pills-contact" role="tabpanel" aria-labelledby="pills-contact-tab">
                  Want a soft or hard copy of your invoice? Click the print invoice button.
                  <br>
                  You can save the invoice as a PDF document, OR you can print a hard copy.
                </div>
              </div>
              <!-- nav Pills Content Start -->
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <form hidden id="proofForm" enctype="multipart/form-data" style="display:none;">
    <input hidden type="hidden" style="display:none;" name="csrf_token" value="<?php echo $csrf; ?>">
    <input type="file" name="pop" id="fileInput" style="display:none;">
    <input type="hidden" name="id" hidden id="orderid" style="display:none;">
  </form>

  <?php
    if (isset($_SESSION["loggedUser"]["loggedin"]) && $_SESSION["loggedUser"]["loggedin"] === true) {
      $orders = $auth->getData(true,'tbl_order',array('user'=>$user_data["unique_id"]));
      if ($orders !== false) {
        $cnt = 0;
        foreach ($orders as $order) {
          if ($order["paid"] == 1 && $order["status"] == 3) {
            continue;
          }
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
            <?php if($order["payment_method"] == 'bank' && $order["paid"] != 1) { ?>
            <a href="javascript:void(0)" id="<?php echo str_replace('OID-','',$order["order_id"])?>" class="btn-thm w-auto pl20 pr20 invoice_down_print i-have-paid mr10"><i class="flaticon-sent"></i> I have Paid</a>
            <?php } ?>
            <a class="invoice_down_print btn-thm w-auto pl20 pr20 print-invoice ml10" name="printable<?php echo $cnt; ?>" href="javascript:void(0)"><i class="flaticon-invoice"></i> Print Invoice #<?php echo $cnt; ?></a>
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
                    <h3 class="float-start">Invoice #<?php echo $cnt; ?></h3>
                    <span class="float-end"><?php echo str_replace('OID-','',$order["order_id"]); ?></span>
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
                    <div class="title">Due date:</div>
                    <h5 class="mb0"><?php echo $auth->getDate(($order["created"]+86340),'unix').' - '.$auth->getTime(($order["created"]+86340),'unix'); ?></h5>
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
                              // $ship_fee = $auth->getData('price','tbl_shipment',array('shop'=>$order["shop"],'state'=>$order["state"]));
                              // $total_ship = $ship_fee*$cart_item["quantity"];
                              $total_ship = 0;
                              echo $auth->naira($total_ship);
                            ?>
                          </td>
                          <td class="tblpr_title"><?php echo $auth->naira(($cart_item["quantity"]*$product["price"])+$total_ship); ?></td>
                        </tr>
                        <?php } ?>
                        <tr>
                          <td></td>
                          <td></td>
                          <td class="tblp_title">Order shipment:</td>
                          <td class="tblp_title"><span><?php echo $auth->naira($order["fees"]); ?></span></td>
                        </tr>
                        <tr>
                          <td></td>
                          <td></td>
                          <td class="tblp_title">Total amount:</td>
                          <td class="tblp_title"><span class="bdr1 pt10 pb10 pl20 pr20"><?php echo $auth->naira($order["amt"]+$order["fees"]); ?></span></td>
                        </tr>
                        <?php if($order["payment_method"] == 'bank' && $order["paid"] != 1) { ?>
                        <tr class="tblh_row">
                          <td class="tbl_title">Payment Information:</td>
                          <td colspan="3" class="tbl_title">
                            <?php
                              $method = false;
                              if ($shop["payment_method"] != '') {
                                $method = $auth->getData(false,'tbl_payment_methods',array('method'=>$shop["payment_method"]));
                              } else {
                                if ($business["payment_method"] != '') {
                                  $method = $auth->getData(false,'tbl_payment_methods',array('method'=>$business["payment_method"]));
                                }
                              }
                              if ($method !== false) {
                            ?>
                            <table>
                              <tr>
                                <td class="pt0 pb0 text-center">Account name<br><i class="fa fa-caret-down"></i><br><?php echo $method["account_name"]; ?></td>
                                <td class="pt0 pb0 text-center">Bank name<br><i class="fa fa-caret-down"></i><br><?php echo $method["bank"]; ?></td>
                                <td class="pt0 pb0 text-center">Account number<br><i class="fa fa-caret-down"></i><br><?php echo $method["account_number"]; ?></td>
                              </tr>
                            </table>
                            <hr>
                            <p class="fz16 fw600">Please ensure to transfer the exact amount [ <?php echo $auth->naira($order["amt"]+$order["fees"]); ?> ] to the seller's account as provided above.</p>
                            <hr>
                            <?php
                              } else {
                                echo 'Please send a message to seller for bank payment information.';
                              }
                            ?>
                          </td>
                        </tr>
                        <?php
                          }
                          if($order["payment_method"] == 'cash' && $order["paid"] != 1) {
                        ?>
                        <tr class="tblh_row">
                          <td class="tbl_title">Payment Information:</td>
                          <td colspan="3" class="tbl_title">
                            Payment for this Order is to be made on delivery on Delivery.
                          </td>
                        </tr>
                        <?php
                          }
                          if($order["paid"] != 1) {
                            // Check if business is in subaccount table
                            $subaccount = $auth->getData(false, 'tbl_sub_accounts', array('user' => $order['user'], 'business' => $business['business']));
                            if($subaccount !== false) {
                              $split_code = $subaccount['sub_acc_id'];
                              $split_amount = $order['amt'] + $order['fees']; // Total amount for vendor
                              $platform_fee = 100; // Platform fee in kobo (1 NGN = 100 kobo)
                              $total_amount = $split_amount + $platform_fee;
                              $split_percentage = ($platform_fee / $total_amount) * 100;
                        ?>
                        <tr class="tblh_row">
                          <td class="tbl_title">Payment Method:</td>
                          <td colspan="3" class="tbl_title">
                            <button 
                              class="btn btn-thm btn-lg paystack-pay-btn" 
                              data-email="<?php echo htmlspecialchars($user_data['email']); ?>" 
                              data-amount="<?php echo $total_amount; ?>" 
                              data-split-amount="<?php echo $split_amount; ?>"
                              data-split-code="<?php echo htmlspecialchars($split_code); ?>"
                              data-orderid="<?php echo htmlspecialchars(str_replace('OID-', '', $order['order_id'])); ?>"
                              data-customer="<?php echo htmlspecialchars($user_data['unique_id']); ?>"
                              data-split-percentage="<?php echo $split_percentage; ?>"
                            >
                              Make Payment Now
                            </button>
                            <br><br>
                            <p>Click the button above to pay securely online.</p>
                          </td>
                        </tr>
                        <?php }
                          }
                        ?>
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
?>
<script src="https://js.paystack.co/v2/inline.js"></script>

<?php
  require_once'inc/footer.php';
?>

<script>
document.addEventListener('DOMContentLoaded', function() {

  document.querySelectorAll('.paystack-pay-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var email = btn.getAttribute('data-email');
      var amount = btn.getAttribute('data-amount');
      var splitAmount = btn.getAttribute('data-split-amount');
      var splitCode = btn.getAttribute('data-split-code');
      var orderid = btn.getAttribute('data-orderid');
      var customer = btn.getAttribute('data-customer');
      var splitPercentage = btn.getAttribute('data-split-percentage');
      
      let handler = PaystackPop.setup({
        key: '<?php echo PAYSTACK_PUBLIC_KEY; ?>',
        email: email,
        amount: parseInt(amount, 10) * 100, // Total amount in kobo
        currency: "NGN",
        ref: orderid + Math.random().toString(36).substring(2, 8),
        split_code: splitCode, // Subaccount code for split payment
        split: {
          type: "percentage",
          bearer_type: "account",
          subaccounts: [
            {
              id: splitCode,
              transaction_charge_type: "percentage",
              transaction_charge: splitPercentage // 0=Vendor gets full amount, 100=Platform gets full amount
            }
          ]
        },
        callback: function(response){
          let tref = response.reference;
          $.ajax({
            type: "POST", 
            url: site.url+"/asset/php/User.php?action=paystack-verify",
            data: {
              csrf_token: $('meta[name="csrf_token"]').attr('content'),
              reference: tref
            },
            cache: false,
            dataType: "JSON",
            success: function (response) {
              if (response.status == "error") {
                swal({type:'error',title:'Payment Failed!',text:response.msg});
              }
              if (response.status == "success") {
                swal({type:'success',title:'Payment Successful!',text:response.msg});
                setTimeout(function() {
                  window.location.reload();
                }, 2000);
              }
            }
          });
        },
        onClose: function(){
          swal({type:'error', title:'Payment Cancelled', text:'Transaction was not completed, window closed.'});
        }
      });
      handler.openIframe();
    });
  });

});
</script>