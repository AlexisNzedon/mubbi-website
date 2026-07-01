<div class="users_account_details extra-dashboard-menu">
  <div class="account_details_user d-flex pb10 bb1 mb10">
    <img onerror="this.onerror=null; this.src='<?php echo $authed->generate_url('asset/img/user/avatar.webp'); ?>'" class="me-3" src="<?php echo $auth->generate_url('asset/img/user/'.$user_data['photo']) ?>" alt="<?php echo $user_data['first_name'].' Avatar' ?>">
    <div class="content_details text-start">
      <h5 class="title"><?php echo $user_data['last_name'].' '.$user_data['first_name'] ?></h5>
      <p class="stitle"><?php echo $authed->maskEmail($user_data['email']) ?></p>
    </div>
  </div>
  <div class="ed_menu_list">
    <ul>
      <li><a href="<?php echo $authed->generate_url('') ?>"><span class="flaticon-house"></span>Home</a></li>
      <li><a class="active" href="<?php echo $authed->generate_url('en/account/dashboard') ?>"><span class="flaticon-tv"></span>Dashboard</a></li>
      <li><a href="<?php echo $authed->generate_url('en/account/order') ?>"><span class="flaticon-checked-box"></span>Order</a></li>
      <li><a href="<?php echo $authed->generate_url('en/account/address') ?>"><span class="flaticon-location"></span>Address</a></li>
      <li><a href="<?php echo $authed->generate_url('en/account/wishlist') ?>"><span class="flaticon-badge"></span>Wishlist</a></li>
      <li><a href="<?php echo $authed->generate_url('en/account/invoice') ?>"><span class="flaticon-invoice"></span>Invoices</a></li>
      <li><a href="<?php echo $authed->generate_url('en/account/chat') ?>"><span class="flaticon-mail-inbox-app"></span>Message</a></li>
      <li><a href="<?php echo $authed->generate_url('en/account/dispute') ?>"><span class="fas fa-exclamation-triangle"></span>Dispute</a></li>
      <li><a href="<?php echo $authed->generate_url('en/account/account-details') ?>"><span class="flaticon-growth"></span>Account Details</a></li>
      <li><a href="<?php echo $authed->generate_url('en/account/contact-support') ?>"><span class="flaticon-email"></span>Support</a></li>
      <li><a href="#" id="log-out"><span class="flaticon-exit"></span>Logout</a></li>
    </ul>
  </div>
</div>