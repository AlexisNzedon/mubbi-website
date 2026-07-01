<?php
  require_once'inc/header.php';
  $sidebar_order = 'active';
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
                <h2 class="title mb30">Order</h2>
                <div class="faq_according text-start">
                  <div class="accordion" id="accordionExample">
                    <div class="card">
                      <div class="card-header" id="headingOne">
                        <h2 class="mb-0">
                          <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne"><i class="fa fa-cog"></i> ORDER GUIDE</button>
                        </h2>
                      </div>
                      <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordionExample">
                        <div class="card-body">
                          <div class="ui_page_heading mb30">
                            <h4 class="mb25 short_code_title">Action buttons</h4>
                            <p>In the order table below, these buttons help you manage each order.</p>
                            <ul class="order_list list-style-type-bullet">
                              <li style="list-style-type:none;">
                                <span style="font-size:20px;" class="flaticon-money-bag"></span> &nbsp; <a>Make Payment: Click this button to navigate to a page where you can see the payment details for the order you want to purchase. Each business payment information is accessible through this button.</a>
                              </li>
                              <li style="list-style-type:none;">
                                <span style="font-size:20px;" class="fas fa-gift"></span> &nbsp; <a>Confirm Delivery: Click this button to confirm the delivery of the item you order. You can still dispute the order within 15 days of delivery confirmation</a>
                              </li>
                              <li style="list-style-type:none;">
                                <span style="font-size:20px;" class="fas fa-exclamation-triangle"></span> &nbsp; <a>Open a Dispute: This button will open a dispute between you and the seller. If you are unable to settle with the seller, please contact our support team with the 0rder ID.</a>
                              </li>
                              <li style="list-style-type:none;">
                                <span style="font-size:20px;" class="fas fa-close"></span> &nbsp; <a>Cancel Order: Click this button to cancel the purchase. (<b>NB:</b> you can only cancel orders that are yet to be paid or yet to be accepted by the seller)</a>
                              </li>
                            </ul>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <br><br>
                <div class="order_table table-responsive">
                  <table class="table">
                    <thead class="table-light">
                      <tr>
                        <th scope="col">Order ID</th>
                        <th scope="col">Product</th>
                        <th scope="col">Business</th>
                        <th scope="col">Date</th>
                        <th scope="col">Total (Amount+Shipping)</th>
                        <th scope="col">Payment Method</th>
                        <th scope="col">Payment/Item Status</th>
                        <th scope="col">Shipping Address</th>
                        <th scope="col">Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php $sql = $authed->getData("table","tbl_order where user='".$_SESSION["loggedUser"]['userID']."' and status<>3 and status<>5 and status<>4");if($sql){foreach($sql as $order){
                          $carts = $authed->getData("table","tbl_order_cart_item where order_id='".$order['order_id']."'");
                          if($order['pay_on_delivery'] == 0){
                            $stat = "<span>Bank Transfer</span>";
                          }else if($order['pay_on_delivery'] == 1){
                            $stat = "<span>Pay on delivery</span>";
                          }else{
                            $stat = "<span>Online Payment</span>";
                          }
                          if($order['status'] == 0){
                              if($order['paid'] == 2){
                                  $stat_pay = "<span style='display:inline-block;' class='style3 text-center'>Payment Successful</span>";
                              }else{
                                $stat_pay = "<span style='display:inline-block;' class='style3 text-center'>Pending</span>";
                              }
                          }else if($order['status'] == 1){
                            $stat_pay = "<span style='display:inline-block;' class='style1 text-center'>Order Accepted</span>";
                          }else if($order['status'] == 2){
                            $stat_pay = "<span style='display:inline-block;' class='style4 text-center'>Order has been shipped</span>";
                          }else{
                            $stat_pay = "<span style='display:inline-block;' class='style1 text-center'>Cancelled</span>";
                          }
                        ?>
                        <tr>
                          <th scope="row">#<?php echo str_replace("OID-","",$order['order_id']) ?></th>
                          <td>
                            <?php
                              foreach ($carts as $cart_id) {
                                $cart = $authed->getData(false,"tbl_cart",array("id"=>$cart_id['cart']));
                                $shop = $authed->getData(false,"tbl_shop",array("shop"=>$cart['shop']));
                                $biz = $authed->getData(false,"tbl_business",array("business"=>$shop['business']));
                              ?>
                                <a href="<?php echo $authed->generate_url('product/'.str_replace('PID-','',$authed->getData('product','tbl_product',array('product'=>$cart["product"])))) ?>" class="btn-link">
                                  <?php echo $authed->getData('name','tbl_product',array('product'=>$cart["product"])).';'; ?>
                                </a>
                              <?php } ?>
                          </td>
                          <td><a href="<?php echo $authed->generate_url('business/'.$biz['slug']) ?>"><?php echo $biz['name'] ?></a></td>
                          <td><?php echo $authed->getDate($order['created'],"unix") ?></td>
                          <td><span><?php echo $authed->naira($order['amt']+$order['fees']); ?></span></td>
                          <td><?php echo $stat ?></td>
                          <td class="status"><?php echo $stat_pay ?></td>
                          <td><?php echo $order['address'] ?></td>
                          <td class="editing_list align-middle">
                            <ul>
                              <?php if($order['status'] == 0){ ?>
                                <a href="<?php echo $authed->generate_url('invoice-item/'.str_replace("OID-","",$order['order_id'])) ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="Make Payment" data-bs-original-title="Make Payment" aria-label="Make Payment"><li class="list-inline-item mb-1"><span class="flaticon-money-bag"></span></li></a>
                              <?php }
                              if($order['status'] == 1 || $order['status'] == 2){ ?>
                                <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Confirm Delivery" data-bs-original-title="Confirm Delivery" aria-label="Confirm Delivery" name="<?php echo $order["order_id"]; ?>" id="confirmOrder"><li class="list-inline-item mb-1"><span class="fas fa-gift"></span></li></a>
                              <?php }
                              if($order['status'] <> 0 && $order['status'] <> 4){ ?>
                                <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Open Dispute" data-bs-original-title="Open Dispute" aria-label="Open Dispute" name="<?php echo $order["order_id"]; ?>" id="disputeOrder"><li class="list-inline-item mb-1"><span class="fas fa-exclamation-triangle"></span></li></a>
                              <?php }
                              if($order['status'] == 0 && $order['paid'] == 0){ ?>
                                  <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Cancel Order" data-bs-original-title="Cancel Order" aria-label="Cancel Order" name="<?php echo $order["order_id"]; ?>" id="cancelOrder"><li class="list-inline-item mb-1"><span class="fas fa-close"></span></li></a>
                              <?php } ?>
                            </ul>
                          </td>
                        </tr>
                      <?php }} ?>
                    </tbody>
                  </table>
                </div>
              </div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>
  
  <?php require_once'inc/footer.php'; ?>