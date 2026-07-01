<?php
  require_once'inc/header.php';
?>
<div class="wrapper">

  <div class="preloader"></div>

  <?php
    $nav_index = ' active';
    $sidebar_index = ' -is-active';
    require_once'inc/nav.php'; ?>

  <div class="dashboard_content_wrapper">
    <div class="dashboard dashboard_wrapper pr30 pr0-md">
      
      <?php require_once'inc/sidebar.php'; ?>

      <div class="dashboard__main pl0-md">
        <div class="dashboard__content bgc-gmart-gray">
          <div class="row pb30">
            <div class="col-lg-12">
              <div class="dashboard_title_area">
                <h2>Dashboard</h2>
                <p class="para">Account Overview, Notices, Actions & Statistics.</p>
              </div>
            </div>
          </div>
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
            $bizs = $authed->getData(true,'tbl_business',array('user'=>$user_data["unique_id"]));
            $biz_arr = array();
            if ($bizs !== false && count($bizs) > 0) {
              foreach ($bizs as $_biz) {
                $biz_arr[] = '"'.$_biz["business"].'"';
              }
            } else {
                $biz_arr[] = '"0"';
            }
          ?>
          <!-- Mubbi Associates Promotional Card -->
          <?php 
            require_once'../asset/php/Associate.php';
            $associate_check = new Associate();
            $user_associate = $associate_check->getAssociateByUserId($user_data["unique_id"]);
            if ($user_data["acc_type"] == 'business' && $user_associate === false):
          ?>
          <div class="row mb30">
            <div class="col-lg-12">
              <div class="card" style="background: linear-gradient(135deg, #041E42 0%, #F5C34B 100%); border: none;">
                <div class="card-body" style="color: white;">
                  <div class="row align-items-center">
                    <div class="col-md-8">
                      <h4 class="mb-2" style="color: white;"><i class="fa fa-handshake"></i> Become a Mubbi Associate</h4>
                      <p class="mb-0" style="color: white;">Earn <?php echo number_format($associate_check->getCommissionPercentage(), 0); ?>% commission when your referrals purchase subscriptions. Start earning today!</p>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                      <a href="<?php echo $auth->generate_url('become-an-associate'); ?>" class="btn btn-white">Join Now</a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <?php endif; ?>
          
          <div class="row">
            <div class="col-lg-6 col-xxl-3">
              <div class="d-flex justify-content-between statistics_funfact">
                <div class="details">
                  <?php
                    $total_sales = $pen_sales = 0;
                    $sql_sales = $authed->connect()->query('SELECT amt FROM tbl_order WHERE shop IN('.implode(',', $shop_arr).') AND status=3');
                    if ($sql_sales && $sql_sales->num_rows > 0) {
                      while ($sales = $sql_sales->fetch_assoc()) {
                        $total_sales += $sales["amt"];
                      }
                    }
                    $sql_pen_sales = $authed->connect()->query('SELECT amt FROM tbl_order WHERE shop IN('.implode(',', $shop_arr).') AND status<>3 AND status<>5');
                    if ($sql_pen_sales && $sql_pen_sales->num_rows > 0) {
                      while ($sales = $sql_pen_sales->fetch_assoc()) {
                        $pen_sales += $sales["amt"];
                      }
                    }
                  ?>
                  <div class="subtitle1">Total Sales</div>
                  <div class="title">
                    <?php echo $authed->naira($total_sales); ?> 
                    <!-- <span class="badge style1 text-center">
                      <img class="pr5" src="<?php echo $setting->generate_url('asset/images/resource/chart-up.png'); ?>" alt="chart-up">0%
                    </span> -->
                  </div>
                  <div class="subtitle2"><span><?php echo $authed->naira($pen_sales); ?></span> Pending Sales</div>
                </div>
                <div class="icon text-center mt-4"><i class="flaticon-money-bag"></i></div>
              </div>
            </div>
            <div class="col-lg-6 col-xxl-3">
              <div class="d-flex justify-content-between statistics_funfact">
                <div class="details">
                  <?php
                    $count_orders = $new_orders = 0;
                    $sql_count_orders = $authed->connect()->query('SELECT id FROM tbl_order WHERE shop IN('.implode(',', $shop_arr).') AND status<>4 AND status<>5');
                    if ($sql_count_orders && $sql_count_orders->num_rows > 0) {
                      $count_orders = $sql_count_orders->num_rows;
                    }

                    $count_new_orders = $authed->connect()->query('SELECT id FROM tbl_order WHERE shop IN('.implode(',', $shop_arr).') AND status=0');
                    if ($count_new_orders && $count_new_orders->num_rows > 0) {
                      $new_orders = $count_new_orders->num_rows;
                    }
                  ?>
                  <div class="subtitle1">Orders</div>
                  <div class="title"><?php echo $count_orders; ?></div>
                  <div class="subtitle2"><span><?php echo $new_orders; ?></span> New Order(s)</div>
                </div>
                <div class="icon text-center mt-4"><i class="flaticon-sent"></i></div>
              </div>
            </div>
            <div class="col-lg-6 col-xxl-3">
              <div class="d-flex justify-content-between statistics_funfact">
                <div class="details">
                  <?php
                    $count_customers = $new_msgs = 0;
                    $sql_count_customers = $authed->connect()->query('SELECT DISTINCT user FROM tbl_order WHERE shop IN('.implode(',', $shop_arr).')');
                    if ($sql_count_customers && $sql_count_customers->num_rows > 0) {
                      $count_customers = $sql_count_customers->num_rows;
                    }
                    $sql_new_msgs = $authed->connect()->query('SELECT id FROM tbl_chat WHERE business IN('.implode(',', $biz_arr).') AND b_read<>0 AND status=1');
                    if ($sql_new_msgs && $sql_new_msgs->num_rows > 0) {
                      $new_msgs = $sql_new_msgs->num_rows;
                    }
                  ?>
                  <div class="subtitle1">Customers</div>
                  <div class="title"><?php echo $count_customers; ?></div>
                  <div class="subtitle2"><span><?php echo $new_msgs; ?></span> New Message(s)</div>
                </div>
                <div class="icon text-center mt-4"><i class="flaticon-customer"></i></div>
              </div>
            </div>
            <div class="col-lg-6 col-xxl-3">
              <div class="d-flex justify-content-between statistics_funfact">
                <div class="details">
                  <?php
                    $count_prods = $tstock = 0;
                    $sql_count_prods = $authed->sqlSelect('SELECT quantity FROM tbl_product WHERE user=?','s',$user_data["unique_id"]);
                    if ($sql_count_prods->num_rows > 0) {
                      $count_prods = $sql_count_prods->num_rows;
                      while ($upd = $sql_count_prods->fetch_assoc()) {
                        $tstock += $upd["quantity"];
                      }
                    }
                  ?>
                  <div class="subtitle1">Inventory</div>
                  <div class="title">
                    <?php echo $count_prods; ?> 
                    <!-- <span class="badge style2 text-center">
                      <img class="pr5" src="<?php echo $setting->generate_url('asset/images/resource/chart-down.png'); ?>" alt="chart-up">0%
                    </span> -->
                  </div>
                  <div class="subtitle2"><span><?php echo $tstock ?></span> Total Stock</div>
                </div>
                <div class="icon text-center mt-4"><i class="flaticon-cash-on-delivery"></i></div>
              </div>
            </div>
          </div>

          <div class="row">
            <?php
              $todos = $authed->_achieve();
              if (count($todos) > 0) {
            ?>
            <div class="col-lg-6 col-md-6">
              <div class="recent_activity_widget alert alert-dismissible fade show">
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                <h4 class="title mb25"><i class="fa fa-warning"></i>&nbsp; Pending Actions</h4>
                <div class="bdrt1 mb20"></div>
                <div class="ui_kit_message_box">
                  <?php foreach($todos as $todo){ ?>
                  <div class="alert alart_style_three alert-dismissible fade show" role="alert" style="height:auto;line-height:30px;">
                    <i class="fab fa-bell"></i> <?php echo $todo; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                  </div>
                  <?php } ?>
                </div>
              </div>
            </div>
            <?php } ?>
            
            <?php
              $notices = $authed->_notice();
              $notice_exist = false;
              foreach ($notices as $notice) {
                if (count($notice) > 0) {
                  $notice_exist = true;
                }
              }
              if ($notice_exist !== false) {
            ?>
            <div class="col-lg-6 col-md-6">
              <div class="recent_activity_widget alert alert-dismissible fade show">
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                <h4 class="title mb25"><i class="fa fa-warning"></i>&nbsp; Important Notices</h4>
                <!-- update them about half done stuff for their businesses, or possible product, shop, shipment error -->
                <div class="bdrt1 mb20"></div>
                <div class="ui_kit_message_box">
                  <?php
                    foreach($notices as $notice){
                      foreach ($notice as $msg) {
                  ?>
                  <div class="alert alart_style_two alert-dismissible fade show bgc-alice-blue" role="alert" style="height:auto;line-height:30px;">
                    <i class="fab fa-bell"></i> <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"><span class="flaticon-close"></span></button>
                  </div>
                  <?php
                      }
                    }
                  ?>
                </div>
              </div>
            </div>
            <?php } ?>
          
            <div class="col-xl-6">
              <div class="recent_activity_widget alert alert-dismissible fade show">
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                <h4 class="title mb25">Achievements</h4>
                <?php
                  $achievements = $authed->_achieve(true);
                  if (count($achievements) > 0) {
                ?>
                <ul class="order_list list-style-type-check-circle">
                  <?php foreach($achievements as $achievement){ ?>
                  <li><a href="javascript:void(0)"><?php echo $achievement; ?></a></li>
                  <?php } ?>
                </ul>
                <?php } ?>
              </div>
            </div>

            <div class="col-xl-6" hidden>
              <div class="recent_activity_widget alert alert-dismissible fade show">
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                <h4 class="title mb25">Recent Activity</h4>
                <div class="dashboard-timeline-label">
                  <div class="timeline-item pb10">
                    <!--begin::Label-->
                    <div class="child-timeline-label">08:42</div>
                    <!--end::Label-->
                    <!--begin::Badge-->
                    <div class="timeline-badge">
                      <i class="fa fa-genderless"></i>
                    </div>
                    <!--end::Badge-->
                    <!--begin::Text-->
                    <div class="ra_pcontent pl10"><span class="title">Purchase by Ali Price</span> <br> <span class="subtitle">Product noise evolve smartwatch</span></div>
                    <!--end::Text-->
                  </div>
                </div>
                <div class="dashboard-timeline-label">
                  <div class="timeline-item pb10">
                    <!--begin::Label-->
                    <div class="child-timeline-label">10:00</div>
                    <!--end::Label-->
                    <!--begin::Badge-->
                    <div class="timeline-badge color2">
                      <i class="fa fa-genderless"></i>
                    </div>
                    <!--end::Badge-->
                    <!--begin::Text-->
                    <div class="ra_pcontent pl10">
                      <span class="title">Added new style collection</span><br>
                      <span class="subtitle mb10">By TFN Technologies</span>
                      <ul class="ra-img mb0 mt10">
                        <li class="list-inline-item"><img src="<?php echo $setting->generate_url('asset/images/resource/raimg1.png'); ?>" alt=""></li>
                        <li class="list-inline-item"><img src="<?php echo $setting->generate_url('asset/images/resource/raimg2.png'); ?>" alt=""></li>
                      </ul>
                    </div>
                    <!--end::Text-->
                  </div>
                </div>
                <div class="dashboard-timeline-label">
                  <div class="timeline-item pb10">
                    <!--begin::Label-->
                    <div class="child-timeline-label">14:37</div>
                    <!--end::Label-->
                    <!--begin::Badge-->
                    <div class="timeline-badge color3">
                      <i class="fa fa-genderless"></i>
                    </div>
                    <!--end::Badge-->
                    <!--begin::Text-->
                    <div class="ra_pcontent pl10">
                      <span class="title">Make deposit <span class="text-thm1 fw500">USD 700</span> to TFN</span>
                    </div>
                    <!--end::Text-->
                  </div>
                </div>
                <div class="dashboard-timeline-label">
                  <div class="timeline-item pb10">
                    <!--begin::Label-->
                    <div class="child-timeline-label">16:50</div>
                    <!--end::Label-->
                    <!--begin::Badge-->
                    <div class="timeline-badge color4">
                      <i class="fa fa-genderless"></i>
                    </div>
                    <!--end::Badge-->
                    <!--begin::Text-->
                    <div class="ra_pcontent pl10"><span class="title">Natasha Carey have liked the products</span> <br> <span class="subtitle">Allow users to like products in your WooCommerce store.</span></div>
                    <!--end::Text-->
                  </div>
                </div>
                <div class="dashboard-timeline-label">
                  <div class="timeline-item pb10">
                    <!--begin::Label-->
                    <div class="child-timeline-label">21:03</div>
                    <!--end::Label-->
                    <!--begin::Badge-->
                    <div class="timeline-badge color5">
                      <i class="fa fa-genderless"></i>
                    </div>
                    <!--end::Badge-->
                    <!--begin::Text-->
                    <div class="ra_pcontent pl10"><span class="title">Favoried Product</span> <br> <span class="subtitle">Esther James have favorited product.</span></div>
                    <!--end::Text-->
                  </div>
                </div>
                <div class="dashboard-timeline-label">
                  <div class="timeline-item">
                    <!--begin::Label-->
                    <div class="child-timeline-label">23:07</div>
                    <!--end::Label-->
                    <!--begin::Badge-->
                    <div class="timeline-badge color6">
                      <i class="fa fa-genderless"></i>
                    </div>
                    <!--end::Badge-->
                    <!--begin::Text-->
                    <div class="ra_pcontent pl10"><span class="title">Today offers by Digitech Galaxy</span> <br> <span class="subtitle">Offer is valid on orders of Rs.500 Or above for selected products only.</span></div>
                    <!--end::Text-->
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-xl-12" hidden>
              <div class="application_statics">
                <h4 class="title pl30 mb30">Recent Orders</h4>
                <div class="account_user_deails dashboard_page">
                  <div class="order_table table-responsive">
                    <table class="table">
                      <thead class="table-light">
                        <tr>
                          <th scope="col">ID</th>
                          <th scope="col">Product</th>
                          <th scope="col">Date</th>
                          <th scope="col">Payment</th>
                          <th scope="col">Status</th>
                          <th scope="col">Total</th>
                          <th scope="col">Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr>
                          <th scope="row">#1923</th>
                          <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>
                          <td>Aug 15, 2020</td>
                          <td>Paid</td>
                          <td class="status"><span class="style1">Delivered</span></td>
                          <td>$56.00</td>
                          <td class="action"><span class="details">...</span></td>
                        </tr>
                        <tr>
                          <th scope="row">#1923</th>
                          <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>
                          <td>Aug 15, 2020</td>
                          <td>Paid</td>
                          <td class="status"><span class="style2">Cancel</span></td>
                          <td>$56.00</td>
                          <td class="action"><span class="details">...</span></td>
                        </tr>
                        <tr>
                          <th scope="row">#1923</th>
                          <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>
                          <td>Aug 15, 2020</td>
                          <td>Paid</td>
                          <td class="status"><span class="style3">In Progress</span></td>
                          <td>$56.00</td>
                          <td class="action"><span class="details">...</span></td>
                        </tr>
                        <tr>
                          <th scope="row">#1923</th>
                          <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>
                          <td>Aug 15, 2020</td>
                          <td>Paid</td>
                          <td class="status"><span class="style1">Delivered</span></td>
                          <td>$56.00</td>
                          <td class="action"><span class="details">...</span></td>
                        </tr>
                        <tr>
                          <th scope="row">#1923</th>
                          <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>
                          <td>Aug 15, 2020</td>
                          <td>Paid</td>
                          <td class="status"><span class="style2">Cancel</span></td>
                          <td>$56.00</td>
                          <td class="action"><span class="details">...</span></td>
                        </tr>
                        <tr>
                          <th scope="row">#1923</th>
                          <td>Lenovo IdeaPad 3 15.6" Laptop - Sand</td>
                          <td>Aug 15, 2020</td>
                          <td>Paid</td>
                          <td class="status"><span class="style3">In Progress</span></td>
                          <td>$56.00</td>
                          <td class="action"><span class="details">...</span></td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

<?php
  require_once'inc/footer.php';
?>