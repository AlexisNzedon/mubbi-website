<div class="row">
	<div class="col-lg-12">
		<div class="dashboard_navigationbar dn db-md mt50">
			<div class="dropdown">
				<button onclick="myFunction()" class="dropbtn"><i class="fas fa-bars pr10"></i> Dashboard Navigation</button>
				<ul id="myDropdown" class="dropdown-content">
					<li><a class="<?php echo @$sidebar_index; ?>" href="<?php echo $authed->generate_url('') ?>"><span class="flaticon-house"></span>Home</a></li>
					<li><a class="<?php echo @$sidebar_dash; ?>" href="<?php echo $authed->generate_url('en/account/dashboard') ?>"><span class="flaticon-tv"></span>Dashboard</a></li>
					<li><a class="<?php echo @$sidebar_order; ?>" href="<?php echo $authed->generate_url('en/account/order') ?>"><span class="flaticon-checked-box"></span>Order</a></li>
					<li><a class="<?php echo @$sidebar_addr; ?>" href="<?php echo $authed->generate_url('en/account/address') ?>"><span class="flaticon-location"></span>Address</a></li>
					<li><a class="<?php echo @$sidebar_wish; ?>" href="<?php echo $authed->generate_url('en/account/wishlist') ?>"><span class="flaticon-badge"></span>Wishlist</a></li>
					<li><a class="<?php echo @$sidebar_inv; ?>" href="<?php echo $authed->generate_url('en/account/invoice') ?>"><span class="flaticon-invoice"></span>Invoices</a></li>
					<li><a class="<?php echo @$sidebar_msg; ?>" href="<?php echo $authed->generate_url('en/account/chat') ?>"><span class="flaticon-mail-inbox-app"></span>Message</a></li>
					<li><a class="<?php echo @$sidebar_rpt; ?>" href="<?php echo $authed->generate_url('en/account/dispute') ?>"><span class="fas fa-exclamation-triangle"></span>Dispute</a></li>
					<li><a class="<?php echo @$sidebar_acc; ?>" href="<?php echo $authed->generate_url('en/account/account-details') ?>"><span class="flaticon-growth"></span>Account Details</a></li>
					<li><a class="<?php echo @$sidebar_supt; ?>" href="<?php echo $authed->generate_url('en/account/contact-support') ?>"><span class="flaticon-email"></span>Support</a></li>
					<li><a href="#" id="log-out"><span class="flaticon-exit"></span>Logout</a></li>
				</ul>
			</div>
		</div>
	</div>
</div>