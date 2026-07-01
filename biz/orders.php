<?php
  require_once'inc/header.php';
?>
<div class="wrapper">

	<div class="preloader"></div>

  <?php
    $nav_orders = ' active';
    $sidebar_orders = ' -is-active';
    require_once'inc/nav.php';
  ?>

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">
      
      <?php require_once'inc/sidebar.php'; ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray">
          <div class="row pb30">
            <div class="col-lg-12">
              <div class="dashboard_title_area">
                <h2>Manage Orders</h2>
                <p class="para">Manage incoming orders from your businesses.</p>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col-xl-12">
              <div class="dashboard_product_list account_user_deails">
                <div id="shop-table" class="order_table table-responsive">
                  <table class="table">
                    <thead class="table-light">
                      <tr>
                        <th scope="col">#</th>
                        <th scope="col">Business</th>
                        <th scope="col">Buyer</th>
                        <th scope="col">Amount</th>
                        <th scope="col">Shipping</th>
                        <th scope="col">Payment</th>
                        <th scope="col">Action</th>
                        <th scope="col">Status</th>
                        <th scope="col">Date</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                        $bshops = $authed->getData(true,'tbl_shop',array('user'=>$user_data["unique_id"]));
                        $shop_arr = array();
                        if($bshops !== false && count($bshops) > 0){
                          foreach ($bshops as $bshop) {
                            $shop_arr[] = '"'.$bshop["shop"].'"';
                          }
                        } else {
                            $shop_arr[] = '"0"';
                        }
                        
                        $orders = $authed->getData('table','tbl_order WHERE shop IN('.implode(',', $shop_arr).') AND status<>3 AND status<>5');
                        if ($orders !== false) {
                          $cnt = 0;
                          foreach ($orders as $order) {
                            $cnt++;
                            $oid = str_replace('OID-','',$order["order_id"]);
                            $business_id = $authed->getData('business','tbl_shop',array('shop'=>$order["shop"]));
                            $user = $authed->getData(false,'tbl_user',array('unique_id'=>$order["user"]));                            
                      ?>
                      <tr>
                        <td><?php echo $cnt; ?></td>
                        <td>
                          <?php echo $authed->getData('name','tbl_business',array('business'=>$business_id)); ?>
                        </td>
                        <td>
                          <?php echo $user["first_name"].' '.$user["last_name"]; ?>
                        </td>
                        <td><?php echo $authed->naira($order["amt"]); ?></td>
                        <td><?php echo $authed->naira($order["fees"]); ?></td>
                        <td>
                          <?php
                            if ($order["payment_method"] == 'bank') {
                              echo 'Bank Transfer';
                            }
                            if ($order["payment_method"] == 'cash') {
                              echo 'Pay On Delivery';
                            }
                            if ($order["payment_method"] == 'online') {
                              echo 'Online Payment';
                            }
                          ?>
                        </td>
                                                  <td>
                          <a href="<?php echo $authed->generate_url('en/vendor/view-order/'.$oid); ?>" class="btn btn-thm1 m-1">View Order</a>
                          <?php if ($order["status"] == 0): ?>
                            <a href="javascript:void(0)" order="<?php echo $oid; ?>" class="btn btn-success m-1 acceptOrder">Accept Order</a>
                          <?php endif; ?>
                          <?php if ($order["status"] == 1 && ($order['paid'] == 0 || $order['paid'] == 3)): ?>
                            <a href="javascript:void(0)" order="<?php echo $oid; ?>" class="btn btn-warning m-1 updateShipping">Update Shipping</a>
                          <?php endif; ?>
                          <?php if ($order["status"] == 0 || $order['paid'] == 3): ?>
                            <a href="javascript:void(0)" order="<?php echo $oid; ?>" class="btn btn-danger m-1 rejectOrder">Reject Order</a>
                          <?php endif; ?>
                        </td>
                        <td class="status text-center">
                          <?php
                            if ($order["paid"] == 2) {
                              echo "<span style='display:inline-block;' class='style1 text-center mb5'>Payment Sent</span><br>";
                            }
                            if ($order["paid"] == 3) {
                              echo "<span style='display:inline-block;' class='style2 text-center mb5'>Rejected shipping</span><br>";
                            }
                            if ($order["paid"] == 1) {
                              echo "<span style='display:inline-block;' class='style4 text-center mb5'>Paid</span><br>";
                            }
                            if ($order["status"] == 0) {
                              echo "<span style='display:inline-block;' class='style3 text-center'>Pending</span>";
                            }
                            if ($order["status"] == 1) {
                              echo "<span style='display:inline-block;' class='style4 text-center'>Order Accepted</span>";
                            }
                            if ($order["status"] == 2) {
                              echo "
                                <span style='display:inline-block;' class='style1 text-center'>Payment Received</span>
                                <span style='display:inline-block;' class='style1 text-center'>Order Shipped</span>
                              ";
                            }
                            if ($order["status"] == 3) {
                              echo "<span style='display:inline-block;' class='style4 text-center'>Delivered</span>";
                            }
                            if ($order["status"] == 4) {
                              echo "<span style='display:inline-block;' class='style2 text-center'>Dispute</span>";
                            }
                            if ($order["status"] == 5) {
                              echo "<span style='display:inline-block;' class='style2 text-center'>Cancelled</span>";
                            }
                          ?>
                        </td>
                        <td>
                          <?php echo $authed->getDateTime($order["created"],'unix'); ?>
                        </td>
                      </tr>
                      <?php
                          }
                        }
                      ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

<!-- Shipping Price Modal -->
<div class="modal fade" id="shippingModal" tabindex="-1" aria-labelledby="shippingModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="shippingModalLabel">Set Shipping Price</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="shippingForm">
          <input type="hidden" id="orderIdInput">
          <div class="mb-3">
            <label for="shippingPrice" class="form-label">Enter Shipping Price (₦)</label>
            <input type="number" class="form-control" id="shippingPrice" min="0">
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="confirmShipping">Confirm</button>
      </div>
    </div>
  </div>
</div>

<?php
  require_once'inc/footer.php';
?>