  <header class="dashboard_header">
    <div class="header__container pt20 pb20 pl30 pr30">
      <div class="row justify-between items-center">
        <div class="col-sm-4 col-xl-2 col-5">
          <div class="text-center text-lg-start d-flex mb15-520">
            <div class="fz20 me-3">
              <a href="#" class="dashboard_sidebar_toggle_icon text-thm1 vam pt5"><i class="fa-sharp fa-solid fa-bars-staggered"></i></a>
            </div>
            <div class="dashboard_header_logo">
              <a href="#" class="logo dashboard_sidebar_toggle_icon"><img style="height:25px" src="<?php echo $auth->generate_url('asset/img/logo.svg'); ?>" alt=""></a>
            </div>
          </div>
        </div>
        <div class="col-sm-3 col-xl-3 d-none d-md-block">
          <div class="header_search_widget mb15-520">
            <div class="input-group">
              <input type="text" class="form-control" placeholder="Looking for?" name="search-input">
              <div class="input-group-append">
                <button class="btn" type="button" id="searchBtn"><span class="fa fa-search"></span></button>
              </div>
            </div>
          </div>
        </div>
        <div class="col-sm-5 col-xl-6 col-7 offset-xl-1 d-md-block">
          <div class="text-center text-lg-end header_right_widgets">
            <ul class="mb0 d-flex justify-content-center justify-content-sm-end">
              <li class=""><a class="text-center" href="#"><span class="flaticon-mail-inbox-app"></span></a></li>
              <li class=""><a class="text-center" href="#"><span class="flaticon-notification"></span></a></li>
              <li class=" user_setting">
                <div class="dropdown">
                  <a id="photo-nav" class="btn dropdown-toggle" href="#" data-bs-toggle="dropdown">
                    <img onerror="this.onerror=null; this.src='<?php echo $auth->generate_url('asset/img/avatar.webp'); ?>'" style="height:45px;width:45px;border-radius:100%;" src="<?php echo $setting->generate_url('asset/img/user/'.$user_data["photo"]); ?>" alt="user image">
                  </a>
                  <div class="dropdown-menu">
                    <div class="user_setting_content">
                      <a class="dropdown-item" href="<?php echo $auth->site_url(); ?>"><i class="flaticon-house mr10"></i>Homepage</a>
                      
                      <a class="dropdown-item <?php echo @$nav_index; ?>" href="<?php echo $auth->generate_url('en/vendor'); ?>"><i class="flaticon-tv mr10"></i>Dashboard</a>

                      <a class="dropdown-item <?php echo @$nav_address; ?>" href="<?php echo $auth->generate_url('en/vendor/address'); ?>"><i class="flaticon-location mr10"></i>Address</a>

                      <a class="dropdown-item <?php echo @$nav_order; ?>" href="<?php echo $auth->generate_url('en/vendor/my-orders'); ?>"><i class="flaticon-checked-box mr10"></i>My Orders</a>

                      <a class="dropdown-item <?php echo @$nav_business; ?>" href="<?php echo $auth->generate_url('en/vendor/manage-business'); ?>"><i class="flaticon-shop mr10"></i>Business</a>

                      <a class="dropdown-item <?php echo @$nav_shop; ?>" href="<?php echo $auth->generate_url('en/vendor/manage-shop'); ?>"><i class="flaticon-location mr10"></i>Shop</a>

                      <a class="dropdown-item <?php echo @$nav_product; ?>" href="<?php echo $auth->generate_url('en/vendor/manage-product'); ?>"><i class="flaticon-cash-on-delivery mr10"></i>Products</a>

                      <a class="dropdown-item <?php echo @$nav_payment; ?>" href="<?php echo $auth->generate_url('en/vendor/manage-payment'); ?>"><i class="flaticon-wallet mr10"></i>Payments</a>

                      <a hidden class="dropdown-item <?php echo @$nav_shipping; ?>" href="<?php echo $auth->generate_url('en/vendor/manage-shipment'); ?>"><i class="flaticon-delivery-truck mr10"></i>Shipping</a>

                      <a class="dropdown-item <?php echo @$nav_orders; ?>" href="<?php echo $auth->generate_url('en/vendor/manage-orders'); ?>"><i class="flaticon-checked-box mr10"></i>Business Orders</a>

                      <a class="dropdown-item <?php echo @$nav_messages; ?>" href="<?php echo $auth->generate_url('en/vendor/messages'); ?>"><i class="flaticon-mail-inbox-app mr10"></i>Messages</a>

                      <!-- <a class="dropdown-item <?php echo @$nav_customers; ?>" href="<?php echo $auth->generate_url('en/vendor/manage-customers'); ?>"><i class="flaticon-growth mr10"></i>Customers</a> -->

                      <a class="dropdown-item <?php echo @$nav_settings; ?>" href="<?php echo $auth->generate_url('en/vendor/profile'); ?>"><i class="flaticon-settings mr10"></i>Settings</a>

                      <a class="dropdown-item <?php echo @$nav_support; ?>" href="<?php echo $auth->generate_url('en/vendor/contact-support'); ?>"><i class="flaticon-email mr10"></i>Support</a>

                      <a class="dropdown-item" id="log-out" href="#log-out"><i class="flaticon-exit mr10"></i>Logout</a>
                    </div>
                  </div>
                </div>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </header>
  <input type="hidden" id="session">