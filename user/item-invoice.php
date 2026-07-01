<?php
  require_once'inc/header.php';
  $sidebar_inv = 'active';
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
                <h2 class="title mb30">Invoice</h2>
                <div class="faq_according text-start">
                  <div class="accordion" id="accordionExample">
                    <div class="card">
                      <div class="card-header" id="headingOne">
                        <h2 class="mb-0">
                          <button class="btn btn-link text-start" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne"><i class="fa fa-cog"></i> INVOICE GUIDE</button>
                        </h2>
                      </div>
                      <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-parent="#accordionExample">
                        <div class="card-body">
                          <div class="ui_page_heading mb30">
                            <h4 class="mb25 short_code_title">Action buttons</h4>
                            <p>In the invoice table below, these buttons help you manage each item invoice.</p>
                            <ul class="order_list list-style-type-bullet">
                              <li style="list-style-type:none;">
                                <span style="font-size:20px;" class="fas fa-print"></span> &nbsp; <a>Print Invoice: Click this button to print a copy of the payment invoice (receipt) of the order/item(s) you purchased.</a>
                              </li>
                              <li style="list-style-type:none;">
                                <span style="font-size:20px;" class="fas fa-exclamation-triangle"></span> &nbsp; <a>Open a Dispute: This button will open a dispute between you and the seller. If you are unable to settle with the seller, please contact our support team with the 0rder ID. (<b>NB:</b> Active for 10 days after order delivery confirmation)</a>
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
                        <th scope="col">Invoice ID</th>
                        <th scope="col">Product</th>
                        <th scope="col">Business</th>
                        <th scope="col">Date</th>
                        <th scope="col">Total (Amount+Shipping)</th>
                        <th scope="col">Item Status</th>
                        <th scope="col">Shipping Address</th>
                        <th scope="col">Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php $sql = $authed->getData("table","tbl_order where user='".$_SESSION["loggedUser"]['userID']."' and status=3 or status=5 or status=4");if($sql){foreach($sql as $order){
                          $carts = $authed->getData("table","tbl_order_cart_item where order_id='".$order['order_id']."'");
                          $dispute_day = $order['updated'] + 86400*11;
                          if($order['status'] == 3){
                            $stat = "<span style='display:inline-block;' class='style4 text-center'>Delivered</span>";
                          }else if($order['status'] == 5){
                            $stat = "<span style='display:inline-block;' class='style3 text-center'>Cancelled by Me</span>";
                          }else if($order['status'] == 4){
                            $stat = "<span style='display:inline-block;' class='style2 text-center'>Dispute</span>";
                          }else{
                            $stat = "<span style='display:inline-block;' class='style2 text-center'>Invalid Order</span>";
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
                          <td class="status"><?php echo $stat ?></td>
                          <td><?php echo $order['address'] ?></td>
                          <td class="editing_list align-middle"><ul>
                            <?php if($order['status'] == 3){ if(time() < $dispute_day){ ?>
                              <a href="#" data-bs-toggle="tooltip" data-bs-placement="top" title="Open Dispute" data-bs-original-title="Open Dispute" aria-label="Open Dispute" name="<?php echo $order["order_id"]; ?>" id="disputeOrder"><li class="list-inline-item mb-1"><span class="fas fa-exclamation-triangle"></span></li></a>
                            <?php }} ?>
                            <?php if($order['status'] <> 5){ ?>
                              <a href="<?php echo $authed->generate_url('item-invoice/'. str_replace("OID-","",$order['order_id'])) ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="Print Invoice" data-bs-original-title="Print Invoice" aria-label="Print Invoice"><li class="list-inline-item mb-1"><span class="fas fa-print"></span></li></a>
                            <?php } ?>
                          </ul></td>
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