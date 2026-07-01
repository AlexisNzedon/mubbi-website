<?php
  require_once'inc/header.php';
  $sidebar_dash = 'active';
  require_once'../inc/nav.php';
  require_once'../inc/nav-cat.php';
?>

  <!-- Our Dashbord -->
  <section class="our-dashbord dashbord pb90">
    <div class="container">
      <div class="row">
        <div class="col-lg-3 col-xl-2 dn-md">
          <?php require_once'inc/sidebar.php'; ?>
        </div>
        <div class="col-lg-9 col-xl-10">
          <?php require_once'inc/sidebar-mobile.php'; ?>
          <div class="row">
            <div class="col-xl-10">
              <div class="account_user_deails pl40 pl0-lg">
                <div class="row">
                  <div class="row pb50">
                    <div class="col-lg-12">
                      <div class="dashboard_title_area">
                        <h2>Dashboard</h2>
                        <p class="para">Account Overview, Notices, Actions & Statistics.</p>
                        <p class="para">To become a seller, click on "<b><a href="<?php echo $authed->generate_url('en/account/account-details') ?>">Account Details</a></b>" and then click on "<b>Become a Seller</b>".</p>
                      </div>
                    </div>
                  </div>
                  <div class="row">
                    <div class="col-lg-6 col-xxl-3">
                      <div class="d-flex justify-content-between statistics_funfact">
                        <div class="details">
                          <div class="subtitle1">Amount Spent</div>
                          <div class="title">
                            <?php $total=0;
                              $sql = $authed->getData("table","tbl_order where user='".$_SESSION["loggedUser"]['userID']."' and paid=1");if($sql){foreach($sql as $order){
                              $total += $order['amt'];
                            } }echo $authed->naira($total);  ?></div>
                        </div>
                        <div class="icon text-center mt-4"><i class="flaticon-money-bag"></i></div>
                      </div>
                    </div>
                    <div class="col-lg-6 col-xxl-3">
                      <a href="<?php echo $authed->generate_url('en/account/order') ?>">
                        <div class="d-flex justify-content-between statistics_funfact">
                          <div class="details">
                            <div class="subtitle1">Orders</div>
                            <div class="title"><?php echo $authed->countRows("SELECT * from tbl_order where  user='".$_SESSION["loggedUser"]['userID']."' and status <> 3 and status <> 5"); ?></div>
                          </div>
                          <div class="icon text-center mt-4"><i class="flaticon-sent"></i></div>
                        </div>
                      </a>
                    </div>
                    <div class="col-lg-6 col-xxl-3">
                      <a href="<?php echo $authed->generate_url('cart') ?>">
                        <div class="d-flex justify-content-between statistics_funfact">
                          <div class="details">
                            <div class="subtitle1">Items in Cart</div>
                            <div class="title"><?php echo $authed->countRows("SELECT * from tbl_cart where  user='".$_SESSION["loggedUser"]['userID']."' and type='cart' and status=1"); ?></div>
                          </div>
                          <div class="icon text-center mt-4"><i class="fas fa-shopping-cart"></i></div>
                        </div>
                      </a>
                    </div>
                    <div class="col-lg-6 col-xxl-3">
                      <a href="<?php echo $authed->generate_url('en/account/wishlist') ?>">
                        <div class="d-flex justify-content-between statistics_funfact">
                          <div class="details">
                            <div class="subtitle1">Wishlists</div>
                            <div class="title"><?php echo $authed->countRows("SELECT * from tbl_cart where  user='".$_SESSION["loggedUser"]['userID']."' and type='wishlist'"); ?></div>
                          </div>
                          <div class="icon text-center mt-4"><i class="flaticon-badge"></i></div>
                        </div>
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          
        </div>
      </div>
    </div>
  </section>
  
  <?php require_once'inc/footer.php'; ?>