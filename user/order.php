<?php
  require_once'inc/header.php';
?>
<div class="wrapper">
	<div class="preloader"></div>

  <!-- header middle -->
  <?php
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
                <div class="order_table table-responsive">
                  <table class="table">
                    <thead class="table-light">
                      <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Product</th>
                        <th scope="col">Date</th>
                        <th scope="col">Total</th>
                        <th scope="col">Payment</th>
                        <th scope="col">Status</th>
                        <th scope="col">Shipping Address</th>
                        <th scope="col">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php $sql = $authed->getData("table","tbl_order where user='".$_SESSION["loggedUser"]['userID']."'",false,false);if($sql){foreach($sql as $order){
                        $addr = $authed->getData(false,"tbl_address","id",$order['address']);
                        if($order['pay_on_delivery'] == 0){
                          $stat = "<span class='style1'>Paid</span>";
                        }else{
                          $stat = "<span class='style4'>Pay on delivery</span>";
                        }
                        $ids = explode(',',$order['products']);
                        ?>
                        <tr>
                          <th scope="row">#<?php echo str_replace("OID-","",$order['order_id']) ?></th>
                          <td>
                            <?php if(count($ids) > 0){
                              foreach ($ids as $cart_id) {
                                $cart = $authed->getData(false,"tbl_cart","id",$cart_id);
                                ?>
                                <a href="#">
                                  <?php echo $authed->getData('name','tbl_product','product',$cart["product"]).';'; ?>
                                </a>
                              <?php } } ?>
                          </td>
                          <td><?php echo $authed->getDate($order['created'],"unix") ?></td>
                          <td>
                            <?php $total=0; if(count($ids) > 0){
                              foreach ($ids as $cart_id) {
                                $cart = $authed->getData(false,"tbl_cart","id",$cart_id);
                                $total += $authed->getData('price','tbl_product','product',$cart["product"]);
                              } } ?>
                                <span>
                                  <?php echo $authed->naira($total); ?>
                                </span>
                          </td>
                          <td><?php echo $stat ?></td>
                          <td class="status"><span class="style1">Delivered</span></td>
                          <td><?php echo $addr['address'] ?></td>
                          <td class="action"><span class="details">...</span></td>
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