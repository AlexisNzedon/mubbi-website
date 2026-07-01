      <div class="dashboard__sidebar">
        <div class="dashboard_sidebar_list">
          <div class="sidebar_list_item">
            <a href="<?php echo $auth->site_url(); ?>" class="items-center"><i style="margin-top:5px;" class="flaticon-house mr15"></i>Homepage</a>
          </div>
          <div class="sidebar_list_item">
            <a href="<?php echo $auth->generate_url('en/vendor'); ?>" class="items-center <?php echo @$sidebar_index; ?>"><i style="margin-top:5px;" class="flaticon-tv mr15"></i>Dashboard</a>
          </div>
          <div class="sidebar_list_item">
            <a href="<?php echo $auth->generate_url('en/vendor/address'); ?>" class="items-center <?php echo @$sidebar_address; ?>"><i style="margin-top:5px;" class="flaticon-location mr15"></i>Address</a>
          </div>
          <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/manage-business'); ?>" class="items-center <?php echo @$sidebar_business; ?>"><i style="margin-top:4px;" class="flaticon-shop mr15"></i>Business</a>
          </div>
          <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/manage-shop'); ?>" class="items-center <?php echo @$sidebar_shop; ?>"><i style="margin-top:4px;" class="flaticon-location mr15"></i>Shop</a>
          </div>
          <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/manage-product'); ?>" class="items-center <?php echo @$sidebar_product; ?>"><i style="margin-top:5px;" class="flaticon-cash-on-delivery mr15"></i>Products</a>
          </div>
          <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/manage-payment'); ?>" class="items-center <?php echo @$sidebar_payment; ?>"><i style="margin-top:5px;" class="flaticon-wallet mr15"></i>Payments</a>
          </div>
          <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/subscription'); ?>" class="items-center <?php echo @$sidebar_subscription; ?>"><i style="margin-top:5px;" class="flaticon-wallet mr15"></i>Subscription</a>
          </div>
          <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/associates'); ?>" class="items-center <?php echo @$sidebar_associates; ?>"><i style="margin-top:5px;" class="flaticon-money-bag mr15"></i>Associates</a>
          </div>
          <div class="sidebar_list_item " hidden>
            <a href="<?php echo $auth->generate_url('en/vendor/manage-shipment'); ?>" class="items-center <?php echo @$sidebar_shipping; ?>"><i style="margin-top:5px;" class="flaticon-delivery-truck mr15"></i>Shippping</a>
          </div>
          <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/my-orders'); ?>" class="items-center <?php echo @$sidebar_order; ?>"><i style="margin-top:5px;" class="flaticon-checked-box mr15"></i>My Orders</a>
          </div>
          <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/manage-orders'); ?>" class="items-center <?php echo @$sidebar_orders; ?>"><i style="margin-top:5px;" class="flaticon-checked-box mr15"></i>Business Orders</a>
          </div>
          <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/messages'); ?>" class="items-center <?php echo @$sidebar_messages; ?>"><i style="margin-top:5px;" class="flaticon-mail-inbox-app mr15"></i>Messages</a>
          </div>
          <!-- <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/manage-customers'); ?>" class="items-center <?php echo @$sidebar_customers; ?>"><i style="margin-top:5px;" class="flaticon-growth mr15"></i>Customers</a>
          </div> -->
          <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/profile'); ?>" class="items-center <?php echo @$sidebar_settings; ?>"><i style="margin-top:5px;" class="flaticon-settings mr15"></i>Settings</a>
          </div>
          <div class="sidebar_list_item ">
            <a href="<?php echo $auth->generate_url('en/vendor/contact-support'); ?>" class="items-center <?php echo @$sidebar_support; ?>"><i style="margin-top:5px;" class="flaticon-email mr15"></i>Support</a>
          </div>
          <div class="sidebar_list_item ">
            <a href="#" id="log-out" class="items-center"><i style="margin-top:5px;" class="flaticon-exit mr15"></i>Logout</a>
          </div>
        </div>
      </div>